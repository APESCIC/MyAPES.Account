<?php

namespace Tests\Unit\Navigation;

use App\Core\Accounts\User;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * My Account top mega (#1052): account items, Staff tools, global Admin.
 */
class MyAccountMenuBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_reaches_core_account_destinations_from_my_account(): void
    {
        foreach (['service-user', 'volunteer', 'staff', 'administrator'] as $persona) {
            $user = User::factory()->protectedRole($persona)->create();
            $this->actingAs($user);
            $menu = app(WorkspaceNavigation::class)->forRequest($user, request());
            $my = collect($menu->topItems)->first(static fn ($top) => $top->key === 'account.my');
            $this->assertNotNull($my, "{$persona} should see My Account");

            $labels = collect($my->groups[0]->items)->map(static fn ($item) => $item->label)->all();
            foreach (['Home', 'Profile', 'Security', 'Privacy', 'Notifications', 'Help', 'Change log'] as $label) {
                $this->assertContains($label, $labels, "{$persona} missing {$label}");
            }

            $groupKeys = array_map(static fn ($group) => $group->key, $my->groups);
            $this->assertSame('account', $groupKeys[0]);
            foreach ($my->items() as $item) {
                $this->assertStringStartsWith('account.', $item->key);
            }
        }
    }

    public function test_public_clients_see_only_account_group(): void
    {
        $user = User::factory()->protectedRole('service-user')->create();
        $this->actingAs($user);
        $my = collect(app(WorkspaceNavigation::class)->forRequest($user, request())->topItems)
            ->first(static fn ($top) => $top->key === 'account.my');
        $this->assertSame(['account'], array_map(static fn ($group) => $group->key, $my->groups));
    }

    public function test_staff_and_admin_see_tools_then_admin_after_account(): void
    {
        $staff = User::factory()->protectedRole('staff')->create();
        $this->actingAs($staff);
        $staffGroups = array_map(
            static fn ($group) => $group->key,
            collect(app(WorkspaceNavigation::class)->forRequest($staff, request())->topItems)
                ->first(static fn ($top) => $top->key === 'account.my')
                ->groups,
        );
        $this->assertSame(['account', 'staff_tools'], $staffGroups);

        $admin = User::factory()->protectedRole('administrator')->create();
        $this->actingAs($admin);
        $adminGroups = array_map(
            static fn ($group) => $group->key,
            collect(app(WorkspaceNavigation::class)->forRequest($admin, request())->topItems)
                ->first(static fn ($top) => $top->key === 'account.my')
                ->groups,
        );
        $this->assertSame(['account', 'staff_tools', 'admin'], $adminGroups);
    }
}
