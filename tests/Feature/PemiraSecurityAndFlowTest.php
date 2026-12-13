<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserVerification;
use App\Models\Whitelist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PemiraSecurityAndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_returns_ok_with_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
    }

    public function test_guest_is_redirected_from_vote_and_admin_routes(): void
    {
        $this->get(route('index'))->assertRedirect();
        $this->get(route('verification'))->assertRedirect();
        $this->get('/admin')->assertRedirect();
    }

    public function test_voter_cannot_access_admin_routes(): void
    {
        $voter = User::create([
            'npm' => '99082010999',
            'email' => '99082010999@student.upnjatim.ac.id',
            'major' => '08',
            'year' => '99',
            'name' => 'Test Voter',
            'type' => 'voter',
        ]);

        $response = $this->actingAs($voter)->get('/admin');

        $this->assertTrue(in_array($response->getStatusCode(), [302, 403], true));
    }

    public function test_non_admin_cannot_reset_organization_ballots(): void
    {
        $committee = User::create([
            'npm' => '99082010998',
            'email' => '99082010998@student.upnjatim.ac.id',
            'major' => '08',
            'year' => '99',
            'name' => 'Test Committee',
            'type' => 'committee',
        ]);

        $organization = Organization::create([
            'name' => 'Test Org',
            'logo' => 'test-logo.webp',
            'major' => null,
            'ordering' => 99,
        ]);

        $response = $this->actingAs($committee)
            ->post(route('organizations.reset', ['organization' => $organization->id]));

        $this->assertTrue(in_array($response->getStatusCode(), [302, 403], true));

        $recapResetResponse = $this->actingAs($committee)
            ->post(route('organizations.recap.reset', ['organization' => $organization->id]));

        $this->assertTrue(in_array($recapResetResponse->getStatusCode(), [302, 403], true));
    }

    public function test_super_admin_email_check_is_case_insensitive(): void
    {
        config(['pemira.admin_emails' => ['superadmin@student.upnjatim.ac.id']]);

        $superAdmin = new User(['email' => 'SuperAdmin@student.upnjatim.ac.id']);
        $regularAdmin = new User(['email' => 'other@student.upnjatim.ac.id']);

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($regularAdmin->isSuperAdmin());
    }

    public function test_voter_cannot_view_other_voters_private_verification_media(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ktms/sample.jpg', 'fake-image-bytes');

        $owner = User::create([
            'npm' => '25082010001',
            'email' => '25082010001@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Owner Voter',
            'type' => 'voter',
        ]);
        $otherVoter = User::create([
            'npm' => '25082010002',
            'email' => '25082010002@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Other Voter',
            'type' => 'voter',
        ]);
        $admin = User::create([
            'npm' => '25082010003',
            'email' => '25082010003@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin User',
            'type' => 'admin',
        ]);

        $verification = UserVerification::create([
            'user_id' => $owner->id,
            'ktm' => 'ktms/sample.jpg',
            'verification' => 'ktms/sample.jpg',
            'status' => 'pending',
            'is_active' => true,
        ]);

        $url = route('verifications.media', ['verification' => $verification->id, 'type' => 'ktm']);

        $this->get($url)->assertRedirect();
        $this->actingAs($otherVoter)->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($admin)->get($url)->assertOk();
    }

    public function test_voter_can_revote_after_admin_soft_delete_reset(): void
    {
        Storage::fake('local');

        $admin = User::create([
            'npm' => '25082010010',
            'email' => '25082010010@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Reset',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010011',
            'email' => '25082010011@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter Reset',
            'type' => 'voter',
        ]);
        $organization = Organization::create([
            'name' => 'BEM Test',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);

        Ballot::create([
            'organization_id' => $organization->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('organizations.reset', ['organization' => $organization->id]))
            ->assertRedirect();

        $newBallot = Ballot::create([
            'organization_id' => $organization->id,
            'user_id' => $voter->id,
            'is_confirmed' => 0,
        ]);

        $this->assertNotNull($newBallot->id);
        $this->assertSame(1, Ballot::where('organization_id', $organization->id)->where('user_id', $voter->id)->count());
        $this->assertSame(2, Ballot::withTrashed()->where('organization_id', $organization->id)->where('user_id', $voter->id)->count());
    }

    public function test_incomplete_ballot_is_blocked_and_approved_voter_auto_verified(): void
    {
        $voter = User::create([
            'npm' => '25082010020',
            'email' => '25082010020@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter Complete',
            'type' => 'voter',
        ]);
        UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/a.jpg',
            'verification' => 'verifications/a.jpg',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'name' => 'BEM & BLM',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);
        $g1 = Group::create(['organization_id' => $org->id, 'name' => 'BEM', 'ordering' => 1, 'min_candidates' => 1]);
        $g2 = Group::create(['organization_id' => $org->id, 'name' => 'BLM', 'ordering' => 2, 'min_candidates' => 1]);
        $c1 = Candidate::create(['organization_id' => $org->id, 'group_id' => $g1->id, 'name_1' => 'A', 'vision' => 'v', 'mission' => 'm', 'picture' => '/a.jpg']);
        $c2 = Candidate::create(['organization_id' => $org->id, 'group_id' => $g2->id, 'name_1' => 'B', 'vision' => 'v', 'mission' => 'm', 'picture' => '/b.jpg']);

        $ballot = Ballot::create(['organization_id' => $org->id, 'user_id' => $voter->id]);
        $ballot->details()->create(['organization_id' => $org->id, 'group_id' => $g1->id, 'candidate_id' => $c1->id]);

        // Attempt to confirm without voting in group 2 -> redirected back to group 2
        $this->actingAs($voter)
            ->post(route('vote.result.confirm', ['organization' => $org->id]))
            ->assertRedirect(route('vote.group', ['organization' => $org->id, 'group' => $g2->id]));

        $this->assertEquals(0, $ballot->fresh()->is_confirmed);

        // Now complete group 2 and confirm -> confirmed AND auto-verified because KTM was approved
        $ballot->details()->create(['organization_id' => $org->id, 'group_id' => $g2->id, 'candidate_id' => $c2->id]);

        $this->actingAs($voter)
            ->post(route('vote.result.confirm', ['organization' => $org->id]))
            ->assertRedirect(route('index'));

        $fresh = $ballot->fresh();
        $this->assertEquals(1, $fresh->is_confirmed);
        $this->assertTrue((bool) $fresh->is_verified);
    }

    public function test_unconfirmed_ballot_cannot_be_validated_in_recap(): void
    {
        $admin = User::create([
            'npm' => '25082010030',
            'email' => '25082010030@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Recap',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010031',
            'email' => '25082010031@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Draft Voter',
            'type' => 'voter',
        ]);
        $org = Organization::create([
            'name' => 'Recap Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => false,
        ]);
        $draftBallot = Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('organizations.recap.validate.store', ['organization' => $org->id]), [
                'ballot_id' => $draftBallot->id,
                'verified' => true,
            ])
            ->assertNotFound();
    }

    public function test_recap_is_blocked_for_committee_while_voting_is_open(): void
    {
        $committee = User::create([
            'npm' => '25082010040',
            'email' => '25082010040@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Committee Recap Guard',
            'type' => 'committee',
        ]);
        $org = Organization::create([
            'name' => 'Open Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);

        $dashboardUrl = route('organizations.dashboard', ['organization' => $org->id]);

        $this->actingAs($committee)
            ->get(route('organizations.recap.validate', ['organization' => $org->id]))
            ->assertRedirect($dashboardUrl);

        $this->actingAs($committee)
            ->get(route('organizations.recap.result', ['organization' => $org->id]))
            ->assertRedirect($dashboardUrl);
    }

    public function test_deleting_user_with_ballots_returns_flash_instead_of_500(): void
    {
        $admin = User::create([
            'npm' => '25082010050',
            'email' => '25082010050@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Delete Test',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010051',
            'email' => '25082010051@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter With Ballot',
            'type' => 'voter',
        ]);
        $org = Organization::create([
            'name' => 'Delete Guard Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => false,
        ]);
        Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.users.destroy', ['user' => $voter->id]));

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $voter->id]);
    }

    public function test_retake_invalidates_ballot_temporarily_blocks_double_vote_and_restores_single_vote_on_reapproval(): void
    {
        config(['pemira.allow_verification_retake' => true]);
        Storage::fake('local');

        $admin = User::create([
            'npm' => '25082010060',
            'email' => '25082010060@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Retake',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010061',
            'email' => '25082010061@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter Retake',
            'type' => 'voter',
        ]);
        $org = Organization::create([
            'name' => 'Retake Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);
        $group = Group::create(['organization_id' => $org->id, 'name' => 'BEM', 'ordering' => 1, 'min_candidates' => 1]);
        $candidate = Candidate::create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'name_1' => 'Calon 1',
            'vision' => 'v',
            'mission' => 'm',
            'picture' => '/a.jpg',
        ]);

        // 1. Initial verification & confirmed vote
        $v1 = UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/old.jpg',
            'verification' => 'verifications/old.jpg',
            'status' => 'approved',
            'is_active' => true,
        ]);
        $ballot = Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
            'is_verified' => true,
            'verified_at' => now(),
        ]);
        $ballot->details()->create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'candidate_id' => $candidate->id,
        ]);

        // 2. Admin requests retake -> ballot becomes unverified (not counted)
        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $v1->id]), [
                'status' => 'retake',
                'admin_note' => 'Foto buram',
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $ballot->fresh()->is_verified);

        // 3. Voter uploads retake photo -> old history archived in private, new record active
        $v1->update(['is_active' => false]);
        $v2 = UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/new.jpg',
            'verification' => 'verifications/new.jpg',
            'status' => 'pending',
            'is_active' => true,
        ]);

        // 4. Voter tries to vote again -> blocked, still only 1 ballot
        $this->actingAs($voter)
            ->get(route('vote.organization', ['organization' => $org->id]))
            ->assertRedirect(route('index'));

        $this->assertSame(1, Ballot::where('organization_id', $org->id)->where('user_id', $voter->id)->count());

        // 5. Admin approves new retake photo -> existing ballot becomes valid again, total counted = 1 (no double vote)
        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $v2->id]), [
                'status' => 'approved',
            ])
            ->assertRedirect();

        $this->assertTrue((bool) $ballot->fresh()->is_verified);
        $this->assertSame(1, Ballot::where('organization_id', $org->id)->where('is_confirmed', true)->where('is_verified', true)->count());
    }

    public function test_dev_login_route_is_not_registered(): void
    {
        $this->get('/dev/login/25082010001')->assertNotFound();
    }

    public function test_committee_cannot_overwrite_already_verified_ballot_in_recap(): void
    {
        $committee = User::create([
            'npm' => '25082010070',
            'email' => '25082010070@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Committee Overwrite Guard',
            'type' => 'committee',
        ]);
        $voter = User::create([
            'npm' => '25082010071',
            'email' => '25082010071@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Verified Voter',
            'type' => 'voter',
        ]);
        $org = Organization::create([
            'name' => 'Closed Recap Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => false,
        ]);
        $ballot = Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        $this->actingAs($committee)
            ->post(route('organizations.recap.validate.store', ['organization' => $org->id]), [
                'ballot_id' => $ballot->id,
                'verified' => false,
            ])
            ->assertRedirect(route('organizations.recap.validate', ['organization' => $org->id]));

        $this->assertTrue((bool) $ballot->fresh()->is_verified);
    }

    public function test_archived_verification_cannot_be_reviewed_or_overwrite_ballot(): void
    {
        $admin = User::create([
            'npm' => '25082010080',
            'email' => '25082010080@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Archive Review Guard',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010081',
            'email' => '25082010081@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter Archive Guard',
            'type' => 'voter',
        ]);
        $org = Organization::create([
            'name' => 'Archive Guard Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => false,
        ]);

        $oldVerification = UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/old.jpg',
            'verification' => 'verifications/old.jpg',
            'status' => 'retake',
            'is_active' => false,
        ]);
        UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/new.jpg',
            'verification' => 'verifications/new.jpg',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $ballot = Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $oldVerification->id]), [
                'status' => 'rejected',
            ])
            ->assertRedirect();

        $this->assertSame('retake', $oldVerification->fresh()->status);
        $this->assertTrue((bool) $ballot->fresh()->is_verified);
    }

    public function test_committee_media_access_is_scoped_to_closed_recap_active_verification(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ktms/old.jpg', 'old-bytes');
        Storage::disk('local')->put('ktms/active.jpg', 'active-bytes');

        $committee = User::create([
            'npm' => '25082010090',
            'email' => '25082010090@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Committee Media Scope',
            'type' => 'committee',
        ]);
        $voter = User::create([
            'npm' => '25082010091',
            'email' => '25082010091@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter Media Scope',
            'type' => 'voter',
        ]);
        $org = Organization::create([
            'name' => 'Media Scope Org',
            'logo' => 'logo.webp',
            'major' => '20',
            'ordering' => 1,
            'is_open' => true,
        ]);

        $archived = UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/old.jpg',
            'verification' => 'ktms/old.jpg',
            'status' => 'retake',
            'is_active' => false,
        ]);
        $active = UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/active.jpg',
            'verification' => 'ktms/active.jpg',
            'status' => 'pending',
            'is_active' => true,
        ]);
        Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
        ]);

        // While election is still open -> forbidden for committee
        $this->actingAs($committee)
            ->get(route('verifications.media', ['verification' => $active->id, 'type' => 'ktm']))
            ->assertForbidden();

        // Close election -> committee can access active verification, still blocked on archived history
        $org->update(['is_open' => false]);

        $this->actingAs($committee)
            ->get(route('verifications.media', ['verification' => $active->id, 'type' => 'ktm']))
            ->assertOk();
        $this->actingAs($committee)
            ->get(route('verifications.media', ['verification' => $archived->id, 'type' => 'ktm']))
            ->assertForbidden();
    }

    public function test_reset_backup_json_anonymizes_voter_choices(): void
    {
        Storage::fake('local');

        $admin = User::create([
            'npm' => '25082010100',
            'email' => '25082010100@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Reset Privacy',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010101',
            'email' => '25082010101@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Secret Voter',
            'type' => 'voter',
        ]);
        $org = Organization::create([
            'name' => 'Privacy Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => false,
        ]);
        $group = Group::create(['organization_id' => $org->id, 'name' => 'BEM', 'ordering' => 1, 'min_candidates' => 1]);
        $candidate = Candidate::create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'name_1' => 'Paslon 1',
            'vision' => 'v',
            'mission' => 'm',
            'picture' => '/a.jpg',
        ]);
        $ballot = Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
            'is_verified' => true,
            'verified_at' => now(),
        ]);
        $ballot->details()->create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'candidate_id' => $candidate->id,
        ]);

        $this->actingAs($admin)
            ->post(route('organizations.reset', ['organization' => $org->id]))
            ->assertRedirect();

        $files = Storage::disk('local')->files('reset-backups');
        $this->assertCount(1, $files);

        $json = Storage::disk('local')->get($files[0]);
        $this->assertStringNotContainsString('25082010101', $json);
        $this->assertStringNotContainsString('Secret Voter', $json);

        $decoded = json_decode($json, true);
        $this->assertArrayHasKey('aggregate_results', $decoded);
        $this->assertArrayHasKey('participation_summary', $decoded);
        $this->assertArrayNotHasKey('ballots', $decoded);
    }

    public function test_oauth_callback_blocks_npm_prefix_collision_with_different_email(): void
    {
        config([
            'pemira.allowed_email_domains' => ['student.upnjatim.ac.id', 'upnjatim.ac.id'],
            'pemira.auth_allow_any_email' => false,
            'pemira.admin_emails' => [],
        ]);

        $admin = User::create([
            'npm' => '25082010111',
            'email' => '25082010111@upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Original Admin',
            'type' => 'admin',
        ]);
        \App\Models\Whitelist::create(['npm' => '25082010111']);

        $mockGoogleUser = new class {
            public array $user = ['email_verified' => true];
            public function getEmail(): string { return '25082010111@student.upnjatim.ac.id'; }
            public function getId(): string { return 'attacker-google-id'; }
            public function getName(): string { return 'Attacker'; }
            public function getAvatar(): string { return 'https://example.com/a.png'; }
        };

        $mockDriver = \Mockery::mock();
        $mockDriver->shouldReceive('redirectUrl')->andReturnSelf();
        $mockDriver->shouldReceive('user')->once()->andReturn($mockGoogleUser);

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')
            ->with('google')
            ->once()
            ->andReturn($mockDriver);

        $this->get(route('auth.callback'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('25082010111@upnjatim.ac.id', $admin->fresh()->email);
        $this->assertNull($admin->fresh()->google_id);
    }

    public function test_landing_candidate_respects_person_and_custom_name_photo_overrides(): void
    {
        $org = Organization::create([
            'name' => 'BEM Test Landing',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => false,
        ]);
        $group = Group::create(['organization_id' => $org->id, 'name' => 'BEM', 'ordering' => 1, 'min_candidates' => 1]);
        $candidate = Candidate::create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'name_1' => 'Ketua Asli',
            'name_2' => 'Wakil Asli',
            'vision' => 'Visi Lama',
            'mission' => "Misi 1\nMisi 2",
            'picture' => '/storage/candidates/ketua.jpg',
            'picture_2' => '/storage/candidates/wakil.jpg',
        ]);

        // 1. person = 2 should resolve Wakil name & picture_2
        $wakilCard = \App\Models\LandingCandidate::create([
            'section' => 'bem',
            'candidate_id' => $candidate->id,
            'person' => 2,
            'role_label' => 'CALON WAKIL KETUA BEM',
            'name' => 'Wakil Asli',
            'name_custom' => false,
            'photo' => '/storage/candidates/wakil.jpg',
            'photo_custom' => false,
            'vision' => $candidate->vision,
            'mission' => ['Misi 1', 'Misi 2'],
            'sort_order' => 1,
        ]);

        $this->assertSame(2, $wakilCard->fresh()->person);
        $this->assertSame('Wakil Asli', $wakilCard->fresh()->name);
        $this->assertSame('/storage/candidates/wakil.jpg', $wakilCard->fresh()->photo);

        // 2. Name ALWAYS syncs from real Candidate data (person=2 -> name_2), while custom photo stays preserved
        $wakilCard->update([
            'photo' => '/storage/landing-candidates/custom.jpg',
            'photo_custom' => true,
        ]);

        $candidate->update([
            'name_2' => 'Wakil Baru Di Vote',
            'vision' => 'Visi Baru',
        ]);

        $freshCard = $wakilCard->fresh();
        $this->assertSame('Wakil Baru Di Vote', $freshCard->name);
        $this->assertSame('/storage/landing-candidates/custom.jpg', $freshCard->photo);
        $this->assertSame('Visi Baru', $freshCard->vision);

        // 3. Auto-detect person from role_label when modal does not send person field
        $admin = User::create([
            'npm' => '25082010205',
            'email' => '25082010205@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Landing Auto',
            'type' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.landing-candidates.store'), [
                'section' => 'bem',
                'candidate_id' => $candidate->id,
                'role_label' => 'CALON KETUA BEM',
            ])
            ->assertRedirect();
        $this->actingAs($admin)
            ->post(route('admin.landing-candidates.store'), [
                'section' => 'bem',
                'candidate_id' => $candidate->id,
                'role_label' => 'CALON WAKIL KETUA BEM',
            ])
            ->assertRedirect();
        $this->actingAs($admin)
            ->post(route('admin.landing-candidates.store'), [
                'section' => 'bem',
                'candidate_id' => $candidate->id,
                'role_label' => 'PASLON 1',
            ])
            ->assertRedirect();

        $ketuaAuto = \App\Models\LandingCandidate::where('role_label', 'CALON KETUA BEM')->latest('id')->firstOrFail();
        $wakilAuto = \App\Models\LandingCandidate::where('role_label', 'CALON WAKIL KETUA BEM')->latest('id')->firstOrFail();
        $paslonAuto = \App\Models\LandingCandidate::where('role_label', 'PASLON 1')->latest('id')->firstOrFail();

        $this->assertSame(1, $ketuaAuto->person);
        $this->assertSame('Ketua Asli', $ketuaAuto->name);
        $this->assertSame(2, $wakilAuto->person);
        $this->assertSame('Wakil Baru Di Vote', $wakilAuto->name);
        $this->assertNull($paslonAuto->person);
        $this->assertSame('Ketua Asli & Wakil Baru Di Vote', $paslonAuto->name);
    }

    public function test_admin_can_create_single_blank_box_and_voter_can_vote_kotak_kosong(): void
    {
        $admin = User::create([
            'npm' => '25082010200',
            'email' => '25082010200@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Blank Box',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010201',
            'email' => '25082010201@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter Blank Box',
            'type' => 'voter',
        ]);
        UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/v.jpg',
            'verification' => 'verifications/v.jpg',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'name' => 'BEM Blank Box Org',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);
        $group = Group::create(['organization_id' => $org->id, 'name' => 'Ketua & Wakil BEM', 'ordering' => 1, 'min_candidates' => 1]);
        Candidate::create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'name_1' => 'Calon Ketua 1',
            'name_2' => 'Calon Wakil 1',
            'vision' => 'Visi',
            'mission' => 'Misi',
            'picture' => '/storage/candidates/ketua1.jpg',
            'picture_2' => '/storage/candidates/wakil1.jpg',
            'is_blank_box' => false,
        ]);

        // 1. Admin creates Kotak Kosong without uploading photo or vision/mission
        $this->actingAs($admin)
            ->post(route('admin.organizations.groups.candidates.store', ['organization' => $org->id, 'group' => $group->id]), [
                'is_blank_box' => true,
                'name_1' => 'Kotak Kosong',
            ])
            ->assertRedirect();

        $blankBox = Candidate::where('group_id', $group->id)->where('is_blank_box', true)->first();
        $this->assertNotNull($blankBox);
        $this->assertSame('Kotak Kosong', $blankBox->name_1);
        $this->assertNull($blankBox->picture);

        // 2. Duplicate Kotak Kosong in same group is rejected
        $this->actingAs($admin)
            ->post(route('admin.organizations.groups.candidates.store', ['organization' => $org->id, 'group' => $group->id]), [
                'is_blank_box' => true,
                'name_1' => 'Kotak Kosong 2',
            ])
            ->assertSessionHasErrors('is_blank_box');

        // 3. Voter selects Kotak Kosong and confirms ballot -> valid & counted
        $this->actingAs($voter)
            ->get(route('vote.organization', ['organization' => $org->id]))
            ->assertRedirect(route('vote.group', ['organization' => $org->id, 'group' => $group->id]));

        $this->actingAs($voter)
            ->post(route('vote.group.store', ['organization' => $org->id, 'group' => $group->id]), [
                'candidate_ids' => [$blankBox->id],
            ])
            ->assertRedirect(route('vote.result', ['organization' => $org->id]));

        $this->actingAs($voter)
            ->post(route('vote.result.confirm', ['organization' => $org->id]))
            ->assertRedirect(route('index'));

        $this->assertSame(1, $blankBox->ballotDetails()->count());
        $this->assertSame(1, Ballot::where('organization_id', $org->id)->where('is_confirmed', true)->where('is_verified', true)->count());

        // 4. Converting a candidate to Kotak Kosong automatically removes it from landing_candidates
        $paslon = Candidate::where('group_id', $group->id)->where('is_blank_box', false)->firstOrFail();
        $lc = \App\Models\LandingCandidate::create([
            'section' => 'bem',
            'candidate_id' => $paslon->id,
            'person' => 1,
            'role_label' => 'CALON KETUA BEM',
            'name' => $paslon->name_1,
            'photo' => $paslon->picture,
            'vision' => $paslon->vision,
            'mission' => ['Misi'],
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('landing_candidates', ['id' => $lc->id]);

        $paslon->update(['is_blank_box' => true]);
        $this->assertDatabaseMissing('landing_candidates', ['id' => $lc->id]);
    }

    public function test_landing_page_includes_floating_navbar_countdown_and_consistent_fonts(): void
    {
        $response = $this->get(route('landing'));

        $response->assertOk();
        $response->assertSee('id="main-navbar"', false);
        $response->assertSee('id="pmCountdown"', false);
        $response->assertSee('fonts.googleapis.com/css2?family=Cinzel+Decorative', false);
        $response->assertSee('api.fontshare.com/v2/css?f[]=switzer', false);
        $response->assertDontSee('Montserrat');
        $response->assertDontSee('MedievalSharp');
        $response->assertDontSee('Playfair Display');
        $response->assertDontSee('Plus Jakarta Sans');
    }

    public function test_welcome_page_returns_voted_feedback_after_confirmed_ballot(): void
    {
        $voter = User::create([
            'npm' => '24081010077',
            'email' => '24081010077@student.upnjatim.ac.id',
            'major' => '08',
            'year' => '24',
            'name' => 'Voter Feedback',
            'type' => 'voter',
        ]);

        UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/ktm.jpg',
            'verification' => 'verifications/face.jpg',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $org = Organization::create([
            'name' => 'BEM FASILKOM 2027',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);

        Ballot::create([
            'user_id' => $voter->id,
            'organization_id' => $org->id,
            'is_confirmed' => 1,
            'is_verified' => 1,
        ]);

        $this->actingAs($voter)
            ->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('vote/index')
                ->where('allOpenVoted', true)
                ->has('votedBallots', 1)
                ->where('votedBallots.0.organization_id', $org->id)
                ->where('votedBallots.0.organization_name', $org->name)
            );
    }

    public function test_admin_dashboard_returns_enriched_stats(): void
    {
        $admin = User::create([
            'npm' => '99082010888',
            'email' => '99082010888@student.upnjatim.ac.id',
            'major' => '08',
            'year' => '99',
            'name' => 'Admin Dashboard Tester',
            'type' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/dashboard')
                ->has('stats.confirmed_ballots')
                ->has('stats.pending_verifications')
                ->has('stats.approved_verifications')
                ->has('stats.open_organizations')
            );
    }

    public function test_rejected_voter_cannot_reupload_verification_while_retake_voter_can(): void
    {
        Storage::fake('local');

        $rejectedVoter = User::create([
            'npm' => '24081010091',
            'email' => '24081010091@student.upnjatim.ac.id',
            'major' => '08',
            'year' => '24',
            'name' => 'Voter Rejected',
            'type' => 'voter',
        ]);

        UserVerification::create([
            'user_id' => $rejectedVoter->id,
            'ktm' => 'ktms/rej.jpg',
            'verification' => 'verifications/rej.jpg',
            'status' => 'rejected',
            'is_active' => true,
        ]);

        // Rejected voter is redirected from upload page and blocked from posting new verification
        $this->actingAs($rejectedVoter)
            ->get(route('verification'))
            ->assertRedirect(route('index'))
            ->assertSessionHas('flash.type', 'destructive');

        $this->actingAs($rejectedVoter)
            ->post(route('verification.store'), [
                'ktm' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
                    'ktm.jpg',
                    (string) file_get_contents(public_path('assets/images/panduan/contoh-ktm.jpg')),
                ),
                'verification' => \Illuminate\Http\UploadedFile::fake()->createWithContent(
                    'selfie.jpg',
                    (string) file_get_contents(public_path('assets/images/panduan/contoh-selfie-ktm.jpg')),
                ),
            ])
            ->assertRedirect(route('index'))
            ->assertSessionHas('flash.type', 'destructive');

        $this->assertSame(1, UserVerification::where('user_id', $rejectedVoter->id)->count());

        // Retake voter CAN access GET /verification
        $retakeVoter = User::create([
            'npm' => '24081010092',
            'email' => '24081010092@student.upnjatim.ac.id',
            'major' => '08',
            'year' => '24',
            'name' => 'Voter Retake Allowed',
            'type' => 'voter',
        ]);

        UserVerification::create([
            'user_id' => $retakeVoter->id,
            'ktm' => 'ktms/ret.jpg',
            'verification' => 'verifications/ret.jpg',
            'status' => 'retake',
            'is_active' => true,
        ]);

        $this->actingAs($retakeVoter)
            ->get(route('verification'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('vote/verification'));
    }

    public function test_default_verification_example_urls_exist_in_public_panduan(): void
    {
        Storage::fake('public');

        $examples = UserVerification::exampleUrls();

        $this->assertStringStartsWith('/assets/images/panduan/contoh-ktm.jpg', (string) ($examples['ktm'] ?? ''));
        $this->assertStringStartsWith('/assets/images/panduan/contoh-selfie-ktm.jpg', (string) ($examples['selfie'] ?? ''));
        $this->assertFalse($examples['ktm_is_custom']);
        $this->assertFalse($examples['selfie_is_custom']);
        $this->assertFileExists(public_path('assets/images/panduan/contoh-ktm.jpg'));
        $this->assertFileExists(public_path('assets/images/panduan/contoh-selfie-ktm.jpg'));
    }

    public function test_candidate_group_and_organization_deletion_respects_active_votes_and_succeeds_after_reset(): void
    {
        Storage::fake('local');

        $admin = User::create([
            'npm' => 'admin_del',
            'email' => 'admindel@example.com',
            'major' => '08',
            'year' => '24',
            'name' => 'Admin Delete',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '24081010099',
            'email' => '24081010099@student.upnjatim.ac.id',
            'major' => '08',
            'year' => '24',
            'name' => 'Voter Delete Guard',
            'type' => 'voter',
        ]);

        $org = Organization::create([
            'name' => 'Org Delete Test',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);
        $group = Group::create([
            'organization_id' => $org->id,
            'name' => 'Group Delete Test',
            'ordering' => 1,
            'min_candidates' => 1,
        ]);
        $candidate = Candidate::create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'name_1' => 'Kandidat Delete Test',
            'vision' => 'Visi',
            'mission' => 'Misi',
            'picture' => '/a.jpg',
        ]);
        $landing = \App\Models\LandingCandidate::create([
            'section' => 'bem',
            'candidate_id' => $candidate->id,
            'person' => 1,
            'role_label' => 'CALON KETUA BEM',
            'name' => $candidate->name_1,
            'photo' => $candidate->picture,
            'vision' => $candidate->vision,
            'mission' => ['Misi'],
            'sort_order' => 1,
        ]);

        $ballot = Ballot::create([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
            'is_verified' => true,
            'verified_at' => now(),
        ]);
        $detail = $ballot->details()->create([
            'organization_id' => $org->id,
            'group_id' => $group->id,
            'candidate_id' => $candidate->id,
        ]);

        // 1. Active votes must block deleting candidate, group, and organization
        $this->actingAs($admin)
            ->delete(route('admin.organizations.groups.candidates.destroy', [
                'organization' => $org->id,
                'group' => $group->id,
                'candidate' => $candidate->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'destructive');

        $this->actingAs($admin)
            ->delete(route('admin.organizations.groups.destroy', [
                'organization' => $org->id,
                'group' => $group->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'destructive');

        $this->actingAs($admin)
            ->delete(route('admin.organizations.destroy', [
                'organization' => $org->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'destructive');

        $this->assertDatabaseHas('candidates', ['id' => $candidate->id]);
        $this->assertDatabaseHas('groups', ['id' => $group->id]);
        $this->assertDatabaseHas('organizations', ['id' => $org->id]);
        $this->assertDatabaseHas('ballot_details', ['id' => $detail->id, 'deleted_at' => null]);

        // 2. Reset organization votes (soft-deletes ballot & details, stores backup JSON)
        $this->actingAs($admin)
            ->post(route('organizations.reset', ['organization' => $org->id]))
            ->assertRedirect(route('organizations.dashboard', ['organization' => $org->id]))
            ->assertSessionHas('flash.type', 'success');

        $this->assertSoftDeleted('ballots', ['id' => $ballot->id]);
        $this->assertSoftDeleted('ballot_details', ['id' => $detail->id]);

        // 3. After reset, deleting candidate, then group, then organization succeeds cleanly
        $this->actingAs($admin)
            ->delete(route('admin.organizations.groups.candidates.destroy', [
                'organization' => $org->id,
                'group' => $group->id,
                'candidate' => $candidate->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');

        $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);
        $this->assertDatabaseMissing('landing_candidates', ['id' => $landing->id]);
        $this->assertDatabaseMissing('ballot_details', ['id' => $detail->id]);

        $this->actingAs($admin)
            ->delete(route('admin.organizations.groups.destroy', [
                'organization' => $org->id,
                'group' => $group->id,
            ]))
            ->assertRedirect(route('admin.candidates.index', ['org' => $org->id]))
            ->assertSessionHas('flash.type', 'success');

        $this->assertDatabaseMissing('groups', ['id' => $group->id]);

        $this->actingAs($admin)
            ->delete(route('admin.organizations.destroy', [
                'organization' => $org->id,
            ]))
            ->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHas('flash.type', 'success');

        $this->assertDatabaseMissing('organizations', ['id' => $org->id]);
        $this->assertDatabaseMissing('ballots', ['id' => $ballot->id]);
    }

    public function test_admin_user_create_disallows_voter_and_blm_group_forces_single_candidate(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'npm' => 'admin_ux1',
            'email' => 'adminux@example.com',
            'major' => '08',
            'year' => '24',
            'name' => 'Admin UX',
            'type' => 'admin',
        ]);

        // 1. User creation only allows admin & committee (voter comes automatically from Whitelist)
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'type' => 'voter',
                'npm' => '24081010055',
                'name' => 'Pemilih Manual',
                'email' => '24081010055@student.upnjatim.ac.id',
            ])
            ->assertSessionHasErrors('type');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'type' => 'committee',
                'npm' => '24081010056',
                'name' => 'Panitia Valid',
                'email' => '24081010056@student.upnjatim.ac.id',
            ])
            ->assertRedirect(route('admin.users.index', ['type' => 'committee']))
            ->assertSessionHas('flash.type', 'success');

        $this->assertDatabaseHas('users', [
            'npm' => '24081010056',
            'type' => 'committee',
        ]);

        // 2. BLM group enables isSingleCandidate and ignores name_2, whereas BEM keeps both
        $org = Organization::create([
            'name' => 'BLM & BEM',
            'logo' => 'logo.webp',
            'major' => null,
            'ordering' => 1,
            'is_open' => true,
        ]);
        $blmGroup = Group::create([
            'organization_id' => $org->id,
            'name' => 'BLM Informatika',
            'ordering' => 1,
            'min_candidates' => 1,
        ]);
        $bemGroup = Group::create([
            'organization_id' => $org->id,
            'name' => 'Ketua & Wakil Ketua BEM',
            'ordering' => 2,
            'min_candidates' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.organizations.groups.candidates.create', [
                'organization' => $org->id,
                'group' => $blmGroup->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/organizations/groups/candidates/create')
                ->where('isSingleCandidate', true));

        $this->actingAs($admin)
            ->post(route('admin.organizations.groups.candidates.store', [
                'organization' => $org->id,
                'group' => $blmGroup->id,
            ]), [
                'name_1' => 'Calon BLM Tunggal',
                'name_2' => 'Seharusnya Kosong',
                'vision' => 'Visi BLM',
                'mission' => 'Misi BLM',
                'picture' => \Illuminate\Http\UploadedFile::fake()->create('blm.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('candidates', [
            'group_id' => $blmGroup->id,
            'name_1' => 'Calon BLM Tunggal',
            'name_2' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.organizations.groups.candidates.create', [
                'organization' => $org->id,
                'group' => $bemGroup->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/organizations/groups/candidates/create')
                ->where('isSingleCandidate', false));

        $this->actingAs($admin)
            ->post(route('admin.organizations.groups.candidates.store', [
                'organization' => $org->id,
                'group' => $bemGroup->id,
            ]), [
                'name_1' => 'Ketua BEM',
                'name_2' => 'Wakil BEM',
                'vision' => 'Visi BEM',
                'mission' => 'Misi BEM',
                'picture' => \Illuminate\Http\UploadedFile::fake()->create('ketua.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('candidates', [
            'group_id' => $bemGroup->id,
            'name_1' => 'Ketua BEM',
            'name_2' => 'Wakil BEM',
        ]);
    }

    public function test_retake_review_is_disabled_by_default_and_blocks_retake_status(): void
    {
        $this->assertFalse((bool) config('pemira.allow_verification_retake'));

        $admin = User::create([
            'npm' => '25082010200',
            'email' => '25082010200@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin No Retake',
            'type' => 'admin',
        ]);
        $voter = User::create([
            'npm' => '25082010201',
            'email' => '25082010201@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Voter No Retake',
            'type' => 'voter',
        ]);
        $verification = UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/test.jpg',
            'verification' => 'verifications/test.jpg',
            'status' => 'pending',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.verifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/verifications')
                ->where('allowRetake', false));

        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $verification->id]), [
                'status' => 'retake',
                'admin_note' => 'Ulangi',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $verification->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $verification->id]), [
                'status' => 'rejected',
                'admin_note' => 'KTM tidak sesuai',
            ])
            ->assertRedirect()
            ->assertSessionHas('flash.type', 'success');

        $this->assertSame('rejected', $verification->fresh()->status);
    }

    public function test_admin_users_whitelist_search_voter_promotion_and_role_filter_clamping(): void
    {
        $admin = User::create([
            'npm' => '25082010210',
            'email' => '25082010210@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Admin Users Test',
            'type' => 'admin',
        ]);

        Whitelist::create(['npm' => '25082010211']);
        Whitelist::create(['npm' => '25082010212']);
        Whitelist::create(['npm' => '25082010213']);

        $existingVoter = User::create([
            'npm' => '25082010212',
            'email' => '25082010212@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Pemilih Whitelist',
            'type' => 'voter',
        ]);
        $existingCommittee = User::create([
            'npm' => '25082010213',
            'email' => '25082010213@student.upnjatim.ac.id',
            'major' => '20',
            'year' => '25',
            'name' => 'Panitia Whitelist',
            'type' => 'committee',
        ]);

        // ?type=voter clamps to admin
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['type' => 'voter']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users')
                ->where('type', 'admin'));

        // Non-admin cannot search whitelist
        $this->actingAs($existingVoter)
            ->getJson(route('admin.users.whitelist-search', ['q' => '2508201021']))
            ->assertRedirect(route('index'));

        // Admin receives whitelisted NPMs with status and suggested email
        $response = $this->actingAs($admin)
            ->getJson(route('admin.users.whitelist-search', ['q' => '2508201021']))
            ->assertOk()
            ->assertJsonStructure([
                'items' => [['npm', 'name', 'email', 'existing_type']],
                'total_whitelist',
            ]);

        $items = collect($response->json('items'))->keyBy('npm');
        $this->assertNull($items['25082010211']['existing_type']);
        $this->assertSame('25082010211@student.upnjatim.ac.id', $items['25082010211']['email']);
        $this->assertSame('voter', $items['25082010212']['existing_type']);
        $this->assertSame('Pemilih Whitelist', $items['25082010212']['name']);
        $this->assertSame('committee', $items['25082010213']['existing_type']);

        // Promoting existing voter updates their account in place instead of failing unique npm
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'type' => 'committee',
                'npm' => '25082010212',
                'name' => 'Pemilih Jadi Panitia',
                'email' => '25082010212@student.upnjatim.ac.id',
            ])
            ->assertRedirect(route('admin.users.index', ['type' => 'committee']))
            ->assertSessionHas('flash.type', 'success');

        $this->assertSame(1, User::where('npm', '25082010212')->count());
        $this->assertSame('committee', $existingVoter->fresh()->type);
        $this->assertSame('Pemilih Jadi Panitia', $existingVoter->fresh()->name);

        // Already-committee NPM is blocked with clear validation error
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'type' => 'admin',
                'npm' => $existingCommittee->npm,
                'name' => 'Duplikat Panitia',
                'email' => '25082010213@student.upnjatim.ac.id',
            ])
            ->assertSessionHasErrors('npm');
    }
}
