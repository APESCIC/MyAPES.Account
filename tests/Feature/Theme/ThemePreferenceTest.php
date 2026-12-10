<?php

namespace Tests\Feature\Theme;

use App\Core\Accounts\User;
use App\Core\Settings\AppSettings;
use App\Core\Settings\GeneralSettings;
use App\Services\AuthorizationProfile;
use App\Support\Theme\ThemePreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Persisted workspace appearance (#977).
 */
class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_user_null_preferences_resolve_to_glassy(): void
    {
        $user = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'theme_skin' => null,
            'theme_mode' => null,
            'theme_calm' => null,
        ]);

        $appearance = app(ThemePreference::class)->resolve($user);

        $this->assertSame('glassy', $appearance['skin']);
        $this->assertSame('system', $appearance['mode']);
        $this->assertFalse($appearance['calm']);
    }

    public function test_saving_preferences_persists_and_follows_the_user(): void
    {
        $user = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();

        $this->actingAs($user)
            ->postJson(route('account.theme-preference.store'), [
                'skin' => 'jungle',
                'mode' => 'dark',
                'calm' => true,
            ])
            ->assertOk()
            ->assertJsonPath('appearance.skin', 'jungle')
            ->assertJsonPath('appearance.mode', 'dark')
            ->assertJsonPath('appearance.calm', true);

        $user->refresh();
        $this->assertSame('jungle', $user->theme_skin);
        $this->assertSame('dark', $user->theme_mode);
        $this->assertTrue($user->theme_calm);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-appearance-source="server"', false)
            ->assertSee('data-skin="jungle"', false)
            ->assertSee('data-appearance-mode="dark"', false)
            ->assertSee('data-theme="dark"', false)
            ->assertSee('data-calm="true"', false)
            ->assertSee("root.dataset.appearanceSource === 'server'", false);
    }

    public function test_changing_the_admin_default_only_affects_users_with_null_skin(): void
    {
        $unset = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'theme_skin' => null,
        ]);
        $chosen = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'theme_skin' => 'glassy',
        ]);

        app(AppSettings::class)->set(GeneralSettings::GROUP, ['default_theme_skin' => 'jungle']);

        $resolver = app(ThemePreference::class);

        $this->assertSame('jungle', $resolver->resolve($unset)['skin']);
        $this->assertSame('glassy', $resolver->resolve($chosen)['skin']);
    }

    public function test_guest_pages_use_layout_defaults_without_account_columns(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-skin="glassy"', false)
            ->assertSee('data-appearance-mode="system"', false)
            ->assertDontSee('data-appearance-source="server"', false)
            ->assertSee("localStorage.removeItem('myapes-appearance')", false)
            ->assertSee("localStorage.removeItem('myapes-theme')", false);

        app(AppSettings::class)->set(GeneralSettings::GROUP, ['default_theme_skin' => 'jungle']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-skin="glassy"', false)
            ->assertDontSee('data-appearance-source="server"', false);
    }

    public function test_server_sourced_layout_skips_guest_storage_rewrite(): void
    {
        $user = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'theme_skin' => 'jungle',
            'theme_mode' => 'dark',
            'theme_calm' => true,
        ]);

        $html = $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-appearance-source="server"', $html);
        $this->assertStringContainsString("if (root.dataset.appearanceSource === 'server')", $html);
        $this->assertMatchesRegularExpression(
            "/if \(root\.dataset\.appearanceSource === 'server'\)[\s\S]*?return;/",
            $html,
        );
    }

    public function test_guest_home_clears_leftover_client_storage_without_applying_it(): void
    {
        $html = $this->get(route('home'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('data-appearance-source="server"', $html);
        $this->assertStringContainsString("localStorage.removeItem('myapes-appearance')", $html);
        $this->assertStringContainsString("localStorage.removeItem('myapes-theme')", $html);
        $this->assertStringNotContainsString('localStorage.getItem(', $html);
    }

    public function test_guest_cookie_is_never_merged_on_login(): void
    {
        $user = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'theme_skin' => null,
            'theme_mode' => null,
            'theme_calm' => null,
        ]);

        $resolver = app(ThemePreference::class);
        $resolver->mergeGuestCookieOnce(
            $user,
            json_encode(['skin' => 'jungle', 'mode' => 'dark', 'calm' => false], JSON_THROW_ON_ERROR),
        );

        $user->refresh();
        $this->assertNull($user->theme_skin);
        $this->assertNull($user->theme_mode);
        $this->assertNull($user->theme_calm);
    }
}