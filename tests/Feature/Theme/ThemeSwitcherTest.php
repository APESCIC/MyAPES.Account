<?php

namespace Tests\Feature\Theme;

use App\Core\Accounts\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Theme switcher chrome (#976, #1060).
 */
class ThemeSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_home_has_no_theme_switcher(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-theme-switcher', false)
            ->assertDontSee('theme-switcher--footer', false)
            ->assertDontSee('data-appearance-panel', false)
            ->assertSee('data-appearance-mode-toggle', false);
    }

    public function test_authenticated_dashboard_and_profile_render_theme_controls(): void
    {
        $user = User::factory()->accessLevel(User::ROLE_SERVICE_USER)->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-theme-switcher', false)
            ->assertSee('theme-switcher--menu', false)
            ->assertSee('data-appearance-mode-option', false)
            ->assertSee('data-appearance-skin', false)
            ->assertSee('data-appearance-mode-toggle', false);

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('id="appearance"', false)
            ->assertSee(__('workspace.theme.appearance_heading'), false)
            ->assertSee('theme-switcher--profile', false)
            ->assertSee('data-appearance-calm', false)
            ->assertSee('data-appearance-mode-toggle', false)
            ->assertDontSee('theme-switcher--footer', false);
    }

    public function test_authenticated_user_can_save_system_mode(): void
    {
        $user = User::factory()->accessLevel(User::ROLE_SERVICE_USER)->create();

        $this->actingAs($user)
            ->postJson(route('account.theme-preference.store'), [
                'skin' => 'glassy',
                'mode' => 'system',
                'calm' => false,
            ])
            ->assertOk()
            ->assertJsonPath('appearance.mode', 'system');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-appearance-mode="system"', false);
    }
}