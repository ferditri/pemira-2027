<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
