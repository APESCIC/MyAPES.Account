<?php

namespace Tests\Unit\Navigation;

use App\Contracts\ModuleNavigationProvider;
use App\Core\Accounts\User;
use App\Core\Extensions\Plugins\PluginMenuAction;
use App\Support\Navigation\ModuleMegaMenuBuilder;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Module mega menu builder (#1051): four top menus, For you / Staff groups.
 */
class ModuleMegaMenuBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_top_menus_with_for_you_and_staff_groups(): void
    {
        $admin = User::factory()->protectedRole('administrator')->create();
        $this->actingAs($admin);

        $menu = app(WorkspaceNavigation::class)->forRequest($admin, request());

        $keys = array_map(static fn ($item) => $item->key, $menu->topItems);
        $this->assertSame(
            [
                'module.apes-cic',
                'module.shelter-rescue',
                'module.pet-care-clinic',
                'account.my',
            ],
            $keys,
            'Organisations then My Account appear as the four top items',
        );
        $this->assertNotContains('staff.clients', $keys);
        $this->assertNotContains('staff.admin', $keys);
        $this->assertNotContains('staff.forms', $keys);

        foreach (array_slice($menu->topItems, 0, 3) as $top) {
            $this->assertSame($top->label, $top->title());
            $groupKeys = array_map(static fn ($group) => $group->key, $top->groups);
            $this->assertContains('for_you', $groupKeys, $top->label.' should have a For you group');
            $this->assertContains('staff', $groupKeys, $top->label.' should have a Staff group for administrators');
            $this->assertSame('for_you', $groupKeys[0]);
        }

        $myAccount = $menu->topItems[3];
        $this->assertSame('account.my', $myAccount->key);
        $myGroups = array_map(static fn ($group) => $group->key, $myAccount->groups);
        $this->assertSame('account', $myGroups[0]);
        $this->assertContains('staff_tools', $myGroups);
        $this->assertContains('admin', $myGroups);
    }

    public function test_public_account_sees_for_you_only_in_organisation_menus(): void
    {
        $client = User::factory()->protectedRole('service-user')->create();
        $this->actingAs($client);

        $menu = app(WorkspaceNavigation::class)->forRequest($client, request());
        $keys = array_map(static fn ($item) => $item->key, $menu->topItems);
        $this->assertSame(
            [
                'module.apes-cic',
                'module.shelter-rescue',
                'module.pet-care-clinic',
                'account.my',
            ],
            $keys,
        );

        foreach (array_slice($menu->topItems, 0, 3) as $top) {
            $groupKeys = array_map(static fn ($group) => $group->key, $top->groups);
            $this->assertSame(['for_you'], $groupKeys, $top->label.' should only expose For you for public accounts');
        }

        $myGroups = array_map(static fn ($group) => $group->key, $menu->topItems[3]->groups);
        $this->assertSame(['account'], $myGroups);
    }

    public function test_builder_exposes_no_duplicate_action_urls_per_module(): void
    {
        $admin = User::factory()->protectedRole('administrator')->create();
        $builder = app(ModuleMegaMenuBuilder::class);
        $modules = app(ModuleNavigationProvider::class)->forUser($admin);

        $tops = $builder->forAudience($admin, $modules, PluginMenuAction::AUDIENCE_STAFF);

        foreach ($tops as $top) {
            $urls = [];
            foreach ($top->items() as $item) {
                $this->assertArrayNotHasKey($item->url, $urls, "Duplicate action URL {$item->url} in {$top->label}");
                $urls[$item->url] = $item->key;
            }
        }
    }
}
