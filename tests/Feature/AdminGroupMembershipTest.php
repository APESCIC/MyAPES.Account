<?php

namespace Tests\Feature;

use App\Core\Accounts\DirectoryGroup;
use App\Core\Accounts\User;
use App\Jobs\RunDirectorySync;
use App\Support\UkDateTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

// LDAP group membership tests removed in v0.86.0 (#1036). Only OIDC (app roles) mode.
class AdminGroupMembershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['myapes.directory.source' => 'oidc']);
    }

    public function test_groups_tab_shows_clickable_member_counts_and_last_sync_as_of(): void
    {
        $superAdmin = $this->userWithAccess(User::ROLE_ADMIN);
        foreach (['one', 'two', 'three'] as $index) {
            User::factory()
                ->accessLevel(User::ROLE_STAFF)
                ->cloudronIdentity('oidc-staff-count-'.$index)
                ->create([
                    'email' => "staff.count.{$index}@example.test",
                ]);
        }
        $syncedAt = now()->subMinutes(12)->seconds(0);
        $group = DirectoryGroup::query()
            ->where('name', 'myapesaccount.staff')
            ->firstOrFail();
        $group->forceFill([
            'member_count' => 99,
            'last_synced_at' => $syncedAt,
        ])->save();

        $asOf = app(UkDateTime::class)->format($syncedAt);

        $this->actingAs($superAdmin)
            ->get('/admin/access?tab=groups')
            ->assertOk()
            ->assertSee('as of '.$asOf, false)
            ->assertSee(
                'href="'.route('admin.groups.show', $group).'"',
                false,
            )
            ->assertSee('>3</a>', false);
    }

    public function test_membership_view_lists_app_role_holders_in_oidc_mode(): void
    {
        Queue::fake();
        $superAdmin = $this->userWithAccess(User::ROLE_ADMIN);
        User::factory()
            ->accessLevel(User::ROLE_STAFF)
            ->cloudronIdentity('oidc-staff-member')
            ->create([
                'name' => 'Oidc Staff Member',
                'email' => 'oidc.staff@example.test',
            ]);
        $group = DirectoryGroup::query()
            ->where('name', 'myapesaccount.staff')
            ->firstOrFail();
        $group->forceFill(['member_count' => 99])->save();

        $this->actingAs($superAdmin)
            ->get(route('admin.groups.show', $group))
            ->assertOk()
            ->assertSee('Oidc Staff Member')
            ->assertSee('oidc.staff@example.test')
            ->assertSee(__('admin.access.membership_from_app_roles_after_cloudron_sign_in'))
            ->assertDontSee('Sync from Cloudron');

        $group->refresh();
        $this->assertSame(1, $group->member_count);
        Queue::assertNothingPushed();
        Queue::assertNotPushed(RunDirectorySync::class);
    }

    public function test_membership_view_requires_groups_view_permission(): void
    {
        $staff = $this->userWithAccess(User::ROLE_STAFF);
        $group = DirectoryGroup::query()
            ->where('name', 'myapesaccount.staff')
            ->firstOrFail();

        $this->actingAs($staff)
            ->get(route('admin.groups.show', $group))
            ->assertForbidden();
    }

    public function test_unmanaged_directory_groups_are_not_exposed(): void
    {
        $superAdmin = $this->userWithAccess(User::ROLE_ADMIN);
        $unmanaged = DirectoryGroup::query()->create([
            'name' => 'myapes.case-reviewers',
            'status' => DirectoryGroup::STATUS_PRESENT,
            'member_count' => 4,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.groups.show', $unmanaged))
            ->assertNotFound();
    }

    public function test_oidc_source_replaces_sync_button_with_cloudron_note(): void
    {
        Queue::fake();
        $superAdmin = $this->userWithAccess(User::ROLE_ADMIN);

        $this->actingAs($superAdmin)
            ->get('/admin/access?tab=groups')
            ->assertOk()
            ->assertSee(__('admin.access.oidc_membership_managed_in_cloudron'))
            ->assertDontSee(__('admin.access.sync_from_cloudron'));

        $this->actingAs($superAdmin)
            ->post(route('admin.access.sync'))
            ->assertRedirect()
            ->assertSessionHasErrors('authorization');

        Queue::assertNothingPushed();
    }

    private function userWithAccess(string $accessLevel): User
    {
        return User::factory()
            ->accessLevel($accessLevel)
            ->create()
            ->refresh();
    }
}
