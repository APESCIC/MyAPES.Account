<?php

namespace Tests\Feature\Navigation;

use App\Core\Accounts\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Four-menu chrome keeps keyboard/ARIA affordances (#1058).
 */
class FourMenuAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_mega_menus_announce_group_headings_and_triggers(): void
    {
        $staff = User::factory()->protectedRole('staff')->create();

        $html = $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-workspace-mega-trigger', $html);
        $this->assertStringContainsString('aria-haspopup="true"', $html);
        $this->assertStringContainsString('aria-controls="workspace-mega-', $html);
        $this->assertStringContainsString('sg-mega__heading', $html);
        $this->assertStringContainsString(__('workspace.groups.for_you'), $html);
        $this->assertStringContainsString(__('workspace.groups.staff'), $html);
        $this->assertStringContainsString('data-workspace-user-menu-trigger', $html);
        $this->assertStringContainsString('aria-haspopup="menu"', $html);
    }

    public function test_appearance_mode_toggle_is_labelled(): void
    {
        $user = User::factory()->protectedRole('staff')->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-appearance-mode-toggle', false);
    }
}
