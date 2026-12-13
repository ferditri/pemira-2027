<?php

namespace Tests\Feature;

use App\Models\Ballot;
use App\Models\BallotDetail;
use App\Models\Candidate;
use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserVerification;
use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function makeUser(string $type = 'voter', string $major = '20', string $year = '25'): User
    {
        $this->seq++;
        $npm = $year . $major . '0' . str_pad((string) (7000 + $this->seq), 5, '0', STR_PAD_LEFT);

        return User::create([
            'npm' => $npm,
            'email' => $npm . '@student.upnjatim.ac.id',
            'major' => $major,
            'year' => $year,
            'name' => 'User ' . $npm,
            'type' => $type,
        ]);
    }

    private function makeOrg(?string $major = null, bool $open = false): Organization
    {
        $this->seq++;

        return Organization::create([
            'name' => 'Org ' . $this->seq,
            'logo' => 'logo.webp',
            'major' => $major,
            'ordering' => $this->seq,
            'is_open' => $open,
        ]);
    }

    // ---------- AUTHZ-01 ----------

    public function test_committee_cannot_open_or_close_organization_without_major(): void
    {
        $committee = $this->makeUser('committee');
        $closed = $this->makeOrg(null, false);
        $open = $this->makeOrg(null, true);

        $this->actingAs($committee)
            ->post(route('organizations.open', ['organization' => $closed->id]))
            ->assertRedirect(route('organizations.dashboard', ['organization' => $closed->id]));
        $this->assertFalse((bool) $closed->fresh()->is_open);

        $this->actingAs($committee)
            ->post(route('organizations.close', ['organization' => $open->id]))
            ->assertRedirect(route('organizations.dashboard', ['organization' => $open->id]));
        $this->assertTrue((bool) $open->fresh()->is_open);
    }

    public function test_committee_of_matching_major_cannot_open_or_close_organization(): void
    {
        $committee = $this->makeUser('committee', '20');
        $closed = $this->makeOrg('20', false);
        $open = $this->makeOrg('20', true);

        $this->actingAs($committee)
            ->post(route('organizations.open', ['organization' => $closed->id]))
            ->assertRedirect();
        $this->assertFalse((bool) $closed->fresh()->is_open);

        $this->actingAs($committee)
            ->post(route('organizations.close', ['organization' => $open->id]))
            ->assertRedirect();
        $this->assertTrue((bool) $open->fresh()->is_open);
    }

    public function test_admin_can_open_and_close_organization(): void
    {
        $admin = $this->makeUser('admin');
        $org = $this->makeOrg(null, false);

        $this->actingAs($admin)->post(route('organizations.open', ['organization' => $org->id]));
        $this->assertTrue((bool) $org->fresh()->is_open);

        $this->actingAs($admin)->post(route('organizations.close', ['organization' => $org->id]));
        $this->assertFalse((bool) $org->fresh()->is_open);
    }

    /**
     * @return array{0: User, 1: Organization, 2: Group, 3: Candidate}
     */
    private function votingFixture(bool $open = true): array
    {
        $voter = $this->makeUser('voter');
        UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/a.jpg',
            'verification' => 'verifications/a.jpg',
            'status' => 'approved',
            'is_active' => true,
        ]);
        $org = $this->makeOrg(null, $open);
        $group = Group::create(['organization_id' => $org->id, 'name' => 'BEM', 'ordering' => 1, 'min_candidates' => 1]);
        $candidate = Candidate::create(['organization_id' => $org->id, 'group_id' => $group->id, 'name_1' => 'A', 'vision' => 'v', 'mission' => 'm', 'picture' => '/a.jpg']);

        return [$voter, $org, $group, $candidate];
    }

    // ---------- VOTE-03 ----------

    public function test_voting_outside_schedule_is_rejected_and_nothing_is_written(): void
    {
        [$voter, $org, $group, $candidate] = $this->votingFixture();
        $ballot = Ballot::create(['organization_id' => $org->id, 'user_id' => $voter->id]);

        $windows = [
            'deadline passed' => ['2020-01-01T00:00:00+07:00', '2020-01-02T00:00:00+07:00'],
            'not started yet' => ['2090-01-01T00:00:00+07:00', '2090-01-02T00:00:00+07:00'],
            'invalid config' => ['bukan-tanggal', 'bukan-tanggal'],
            'empty config' => ['', ''],
            'null config' => [null, null],
        ];

        foreach ($windows as $label => [$start, $end]) {
            config(['pemira.voting_start' => $start, 'pemira.voting_deadline' => $end]);

            $this->actingAs($voter)->get(route('vote.organization', ['organization' => $org->id]))
                ->assertRedirect(route('index'));

            $this->actingAs($voter)
                ->post(route('vote.group.store', ['organization' => $org->id, 'group' => $group->id]), ['candidate_ids' => [$candidate->id]])
                ->assertRedirect(route('index'))
                ->assertSessionHas('flash.message', 'Pemungutan suara hanya dapat dilakukan sesuai jadwal resmi.');

            $this->actingAs($voter)
                ->post(route('vote.result.confirm', ['organization' => $org->id]))
                ->assertRedirect(route('index'));

            $this->assertSame(0, BallotDetail::count(), $label);
            $this->assertEquals(0, $ballot->fresh()->is_confirmed, $label);
        }
    }

    public function test_voting_inside_schedule_works(): void
    {
        [$voter, $org, $group, $candidate] = $this->votingFixture();
        config([
            'pemira.voting_start' => now()->subHour()->toIso8601String(),
            'pemira.voting_deadline' => now()->addHour()->toIso8601String(),
        ]);
        $ballot = Ballot::create(['organization_id' => $org->id, 'user_id' => $voter->id]);

        $this->actingAs($voter)
            ->post(route('vote.group.store', ['organization' => $org->id, 'group' => $group->id]), ['candidate_ids' => [$candidate->id]])
            ->assertRedirect(route('vote.result', ['organization' => $org->id]));
        $this->assertSame(1, BallotDetail::count());

        $this->actingAs($voter)
            ->post(route('vote.result.confirm', ['organization' => $org->id]))
            ->assertRedirect(route('index'));
        $this->assertEquals(1, $ballot->fresh()->is_confirmed);
    }

    public function test_voting_schedule_boundaries_are_start_inclusive_end_exclusive(): void
    {
        config([
            'pemira.voting_start' => '2026-12-17T00:00:00+07:00',
            'pemira.voting_deadline' => '2026-12-18T23:59:00+07:00',
        ]);

        $this->assertFalse(\App\Support\VotingSchedule::isOpen(\Carbon\CarbonImmutable::parse('2026-12-16T23:59:59+07:00')));
        $this->assertTrue(\App\Support\VotingSchedule::isOpen(\Carbon\CarbonImmutable::parse('2026-12-17T00:00:00+07:00')));
        $this->assertFalse(\App\Support\VotingSchedule::isOpen(\Carbon\CarbonImmutable::parse('2026-12-18T23:59:00+07:00')));
    }

    // ---------- AVAIL-01 ----------

    public function test_oauth_limiter_allows_300_per_minute_keyed_by_ip(): void
    {
        $request = Request::create('/auth/callback', 'GET', [], [], [], ['REMOTE_ADDR' => '10.1.2.3']);
        $limit = RateLimiter::limiter('oauth')($request);

        $this->assertSame(300, $limit->maxAttempts);
        $this->assertSame(60, $limit->decaySeconds);
        $this->assertSame('oauth|10.1.2.3', $limit->key);
    }

    public function test_oauth_callback_is_not_throttled_for_25_requests_from_same_ip(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->get('/auth/callback')->assertRedirect(route('login'));
        }
    }

    public function test_oauth_throttle_returns_friendly_429_page(): void
    {
        RateLimiter::for('oauth', fn (Request $request) => Limit::perMinute(2)->by('oauth|' . $request->ip()));

        $this->get('/auth/callback')->assertRedirect(route('login'));
        $this->get('/auth/callback')->assertRedirect(route('login'));

        $this->get('/auth/callback')
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan', false)
            ->assertSee(route('landing'), false);
    }

    // ---------- VOTE-02 ----------

    public function test_ballot_details_has_ballot_group_composite_index(): void
    {
        $names = collect(Schema::getIndexes('ballot_details'))->pluck('name')->all();

        $this->assertContains('ballot_details_ballot_group_index', $names);
    }

    private function deadlockException(): QueryException
    {
        return new QueryException(
            'sqlite',
            'insert into ballot_details',
            [],
            new \PDOException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction')
        );
    }

    public function test_store_group_returns_busy_flash_when_deadlock_retries_are_exhausted(): void
    {
        [$voter, $org, $group, $candidate] = $this->votingFixture();
        $ballot = Ballot::create(['organization_id' => $org->id, 'user_id' => $voter->id]);

        // Catatan: RefreshDatabase membungkus test dalam transaksi, sehingga Laravel melempar
        // DeadlockException tanpa retry. Retry 3x di produksi dicakup oleh k6.
        BallotDetail::creating(function () {
            throw $this->deadlockException();
        });
        Log::spy();

        $this->actingAs($voter)
            ->from(route('vote.group', ['organization' => $org->id, 'group' => $group->id]))
            ->post(route('vote.group.store', ['organization' => $org->id, 'group' => $group->id]), ['candidate_ids' => [$candidate->id]])
            ->assertRedirect(route('vote.group', ['organization' => $org->id, 'group' => $group->id]))
            ->assertSessionHas('flash.message', 'Sistem sedang sibuk. Silakan kirim ulang pilihanmu.')
            ->assertSessionHas('flash.type', 'destructive');

        $this->assertSame(0, BallotDetail::count());
        Log::shouldHaveReceived('warning')->with('vote.concurrency_retry_exhausted', [
            'user_id' => $voter->id,
            'organization_id' => $org->id,
        ])->once();
    }

    public function test_confirm_result_returns_busy_flash_when_deadlock_retries_are_exhausted(): void
    {
        [$voter, $org, $group, $candidate] = $this->votingFixture();
        $ballot = Ballot::create(['organization_id' => $org->id, 'user_id' => $voter->id]);
        $ballot->details()->create(['organization_id' => $org->id, 'group_id' => $group->id, 'candidate_id' => $candidate->id]);

        Ballot::updating(function () {
            throw $this->deadlockException();
        });

        $this->actingAs($voter)
            ->from(route('vote.result', ['organization' => $org->id]))
            ->post(route('vote.result.confirm', ['organization' => $org->id]))
            ->assertRedirect(route('vote.result', ['organization' => $org->id]))
            ->assertSessionHas('flash.message', 'Sistem sedang sibuk. Silakan kirim ulang pilihanmu.');

        $this->assertEquals(0, $ballot->fresh()->is_confirmed);
    }

    // ---------- RESULT-01 ----------

    public function test_admin_cannot_view_recap_result_while_voting_is_open(): void
    {
        $admin = $this->makeUser('admin');
        $org = $this->makeOrg(null, true);
        $dashboardUrl = route('organizations.dashboard', ['organization' => $org->id]);

        $this->actingAs($admin)
            ->get(route('organizations.recap.result', ['organization' => $org->id]))
            ->assertRedirect($dashboardUrl)
            ->assertSessionHas('flash.message', 'Hasil rekap baru dapat dilihat setelah pemilihan ditutup.');

        $org->update(['is_open' => false]);

        $this->actingAs($admin)
            ->get(route('organizations.recap.result', ['organization' => $org->id]))
            ->assertOk();
    }

    // ---------- CONF-01 ----------

    /**
     * Evaluasi config/pemira.php secara terisolasi dengan env tertentu.
     */
    private function allowAnyEmailFor(?string $flag, ?string $appEnv, ?string $appUrl): bool
    {
        $vars = ['AUTH_ALLOW_ANY_EMAIL' => $flag, 'APP_ENV' => $appEnv, 'APP_URL' => $appUrl];
        $backup = [];

        foreach ($vars as $key => $value) {
            $backup[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
                'putenv' => getenv($key),
            ];
            if ($value === null) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($key);
            } else {
                $_ENV[$key] = $_SERVER[$key] = $value;
                putenv("{$key}={$value}");
            }
        }

        try {
            $config = require base_path('config/pemira.php');

            return $config['auth_allow_any_email'];
        } finally {
            foreach ($backup as $key => $old) {
                if ($old['env'] === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $old['env'];
                }
                if ($old['server'] === null) {
                    unset($_SERVER[$key]);
                } else {
                    $_SERVER[$key] = $old['server'];
                }
                $old['putenv'] === false ? putenv($key) : putenv("{$key}={$old['putenv']}");
            }
        }
    }

    public function test_auth_allow_any_email_requires_flag_local_env_and_local_host(): void
    {
        $this->assertFalse($this->allowAnyEmailFor('true', 'production', 'http://localhost'));
        $this->assertFalse($this->allowAnyEmailFor('true', 'staging', 'http://localhost'));
        $this->assertFalse($this->allowAnyEmailFor('true', null, 'http://localhost'));
        $this->assertFalse($this->allowAnyEmailFor('true', 'local', 'https://pemira.example.com'));
        $this->assertFalse($this->allowAnyEmailFor('true', 'local', 'https://localhost.example.com'));
        $this->assertFalse($this->allowAnyEmailFor('false', 'local', 'http://localhost'));
        $this->assertFalse($this->allowAnyEmailFor(null, 'local', 'http://localhost'));

        $this->assertTrue($this->allowAnyEmailFor('true', 'local', 'http://localhost:8000'));
        $this->assertTrue($this->allowAnyEmailFor('true', ' Local ', 'http://127.0.0.1:8000'));
        $this->assertTrue($this->allowAnyEmailFor('true', 'testing', 'http://[::1]:8000'));
        $this->assertTrue($this->allowAnyEmailFor('true', 'local', 'http://pemira.test'));
        $this->assertTrue($this->allowAnyEmailFor('true', 'local', 'http://app.localhost'));
    }

    public function test_app_debug_is_forced_off_outside_local_and_testing(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true]);
        Log::spy();

        (new AppServiceProvider($this->app))->boot();

        $this->assertFalse(config('app.debug'));
        Log::shouldHaveReceived('critical')->with('config.debug_forced_off', ['env' => 'production'])->once();
    }

    public function test_app_debug_is_untouched_in_testing_environment(): void
    {
        config(['app.debug' => true]);

        (new AppServiceProvider($this->app))->boot();

        $this->assertTrue(config('app.debug'));
    }

    // ---------- ADMIN-02 ----------

    private function reviewFixture(bool $orgOpen, array $ballotAttrs): array
    {
        $admin = $this->makeUser('admin');
        $voter = $this->makeUser('voter');
        $org = $this->makeOrg(null, $orgOpen);
        $verification = UserVerification::create([
            'user_id' => $voter->id,
            'ktm' => 'ktms/a.jpg',
            'verification' => 'verifications/a.jpg',
            'status' => 'pending',
            'is_active' => true,
        ]);
        $ballot = Ballot::create(array_merge([
            'organization_id' => $org->id,
            'user_id' => $voter->id,
            'is_confirmed' => 1,
            'confirmed_at' => now(),
        ], $ballotAttrs));

        return [$admin, $verification, $ballot];
    }

    public function test_review_syncs_ballot_in_open_organization(): void
    {
        config(['pemira.allow_verification_retake' => true]);

        [$admin, $verification, $ballot] = $this->reviewFixture(true, ['is_verified' => true, 'verified_at' => now()]);

        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $verification->id]), ['status' => 'retake'])
            ->assertRedirect();

        $this->assertFalse((bool) $ballot->fresh()->is_verified);
    }

    public function test_review_does_not_change_validated_ballot_in_closed_organization(): void
    {
        $verifiedAt = now()->subDay()->startOfSecond();
        [$admin, $verification, $ballot] = $this->reviewFixture(false, ['is_verified' => true, 'verified_at' => $verifiedAt]);

        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $verification->id]), ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('flash.message', fn ($m) => str_contains($m, 'tidak diubah'));

        $fresh = $ballot->fresh();
        $this->assertTrue((bool) $fresh->is_verified);
        $this->assertEquals($verifiedAt->toDateTimeString(), substr((string) $fresh->verified_at, 0, 19));
    }

    public function test_review_verifies_unvalidated_ballot_in_closed_organization(): void
    {
        [$admin, $verification, $ballot] = $this->reviewFixture(false, ['is_verified' => null, 'verified_at' => null]);

        $this->actingAs($admin)
            ->post(route('admin.verifications.review', ['verification' => $verification->id]), ['status' => 'approved'])
            ->assertRedirect();

        $fresh = $ballot->fresh();
        $this->assertTrue((bool) $fresh->is_verified);
        $this->assertNotNull($fresh->verified_at);
    }

    public function test_welcome_page_exposes_closed_schedule_state_outside_official_window_and_open_inside_window(): void
    {
        [$voter] = $this->votingFixture(true);

        config([
            'pemira.voting_start' => now()->addDay()->toIso8601String(),
            'pemira.voting_deadline' => now()->addDays(2)->toIso8601String(),
        ]);

        $this->actingAs($voter)
            ->get(route('index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('vote/index')
                ->where('schedule.is_open', false)
                ->where('schedule.not_open_yet', true)
            );

        config([
            'pemira.voting_start' => now()->subHour()->toIso8601String(),
            'pemira.voting_deadline' => now()->addHour()->toIso8601String(),
        ]);

        $this->actingAs($voter)
            ->get(route('index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('vote/index')
                ->where('schedule.is_open', true)
                ->where('schedule.not_open_yet', false)
            );
    }

    public function test_database_seeder_refuses_to_run_in_production_environment(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, Organization::count());
        $this->assertSame(0, User::count());
    }

    public function test_production_forces_https_scheme_when_app_url_is_https(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://pemira.upnjatim.ac.id']);

        try {
            (new AppServiceProvider($this->app))->boot();

            $this->assertStringStartsWith('https://', url('/login'));
        } finally {
            URL::forceScheme(null);
        }
    }
}
