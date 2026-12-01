<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Core\Embed\AllowedOriginValidator;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Make embeddable, allowed websites and pause (#1005).
 */
class FormEmbeddingSettingsTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Website form',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
    }

    public function test_staff_without_forms_manage_cannot_change_embedding_settings(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $key = $this->key();

        $this->actingAs($staff)
            ->put(route('admin.forms.embedding.update', $key), [
                'embedding_enabled' => '0',
                'allowed_origins' => 'https://example.org',
            ])
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('admin.forms.embedding.pause', $key))
            ->assertForbidden();

        $this->embed->refresh();
        $this->assertTrue($this->embed->embeddingIsEnabled());
        $this->assertSame(TicketEmbedForm::STATUS_LIVE, $this->embed->status);
        $this->assertSame(['https://www.apes.org.uk'], $this->embed->allowed_origins);
    }

    public function test_forms_manager_and_admin_can_switch_embedding_off_and_on(): void
    {
        $key = $this->key();
        $origins = "https://www.apes.org.uk\nhttps://example.org";

        $this->actingAs($this->formsHolder())
            ->put(route('admin.forms.embedding.update', $key), [
                'embedding_enabled' => '0',
                'allowed_origins' => $origins,
            ])
            ->assertRedirect(route('admin.forms.show', ['form' => $key, 'tab' => 'embedding']));

        $this->embed->refresh();
        $this->assertFalse($this->embed->embeddingIsEnabled());
        $this->assertSame(
            ['https://www.apes.org.uk', 'https://example.org'],
            $this->embed->allowed_origins,
        );
        $this->assertFalse($this->embed->acceptsSubmissions());

        $this->get(route('embed.forms.show', $this->embed->public_key))
            ->assertForbidden()
            ->assertSeeText(__('tickets::embed.inactive'));

        $this->actingAs($this->administrator())
            ->put(route('admin.forms.embedding.update', $key), [
                'embedding_enabled' => '1',
                'allowed_origins' => $origins,
            ])
            ->assertRedirect();

        $this->embed->refresh();
        $this->assertTrue($this->embed->embeddingIsEnabled());
        $this->assertTrue($this->embed->acceptsSubmissions());
    }

    public function test_invalid_origins_are_refused_with_clear_messages(): void
    {
        $admin = $this->administrator();
        $key = $this->key();
        $before = $this->embed->allowed_origins;

        $cases = [
            'https://*.apes.org.uk' => __('admin.forms.embedding.origin_wildcard', ['origin' => 'https://*.apes.org.uk']),
            'https://www.apes.org.uk/contact' => __('admin.forms.embedding.origin_path', ['origin' => 'https://www.apes.org.uk/contact']),
            'http://www.apes.org.uk' => __('admin.forms.embedding.origin_http_local_only', ['origin' => 'http://www.apes.org.uk']),
            'www.apes.org.uk' => __('admin.forms.embedding.origin_invalid', ['origin' => 'www.apes.org.uk']),
            '' => __('admin.forms.embedding.origins_required'),
        ];

        foreach ($cases as $origins => $message) {
            $this->actingAs($admin)
                ->put(route('admin.forms.embedding.update', $key), [
                    'embedding_enabled' => '1',
                    'allowed_origins' => $origins,
                ])
                ->assertInvalid(['allowed_origins' => $message]);
        }

        $tooMany = implode("\n", array_map(
            static fn (int $i): string => 'https://site'.$i.'.example',
            range(1, AllowedOriginValidator::MAX_ORIGINS + 1),
        ));

        $this->actingAs($admin)
            ->put(route('admin.forms.embedding.update', $key), [
                'embedding_enabled' => '1',
                'allowed_origins' => $tooMany,
            ])
            ->assertInvalid([
                'allowed_origins' => __('admin.forms.embedding.origins_too_many', [
                    'max' => AllowedOriginValidator::MAX_ORIGINS,
                ]),
            ]);

        $this->embed->refresh();
        $this->assertSame($before, $this->embed->allowed_origins);
    }

    public function test_http_origin_is_allowed_only_on_local_herd(): void
    {
        // APP_ENV=local turns http addresses on, and also turns the CSRF check
        // back on (the test runner only skips it while the env is "testing").
        $this->app['env'] = 'local';

        $this->actingAs($this->formsHolder())
            ->withSession(['_token' => 'embed-test-token'])
            ->put(route('admin.forms.embedding.update', $this->key()), [
                '_token' => 'embed-test-token',
                'embedding_enabled' => '1',
                'allowed_origins' => "https://www.apes.org.uk\nhttp://myapes-account.test",
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->embed->refresh();
        $this->assertSame(
            ['https://www.apes.org.uk', 'http://myapes-account.test'],
            $this->embed->allowed_origins,
        );
    }

    public function test_paused_embed_keeps_settings_and_shows_the_closed_message(): void
    {
        $this->embed->forceFill([
            'allowed_origins' => ['https://www.apes.org.uk', 'https://example.org'],
            'confirmation_text' => 'Thanks for writing.',
            'embedding_enabled' => true,
        ])->save();

        $this->actingAs($this->formsHolder())
            ->post(route('admin.forms.embedding.pause', $this->key()))
            ->assertRedirect();

        $this->embed->refresh();
        $this->assertSame(TicketEmbedForm::STATUS_PAUSED, $this->embed->status);
        $this->assertFalse($this->embed->acceptsSubmissions());
        $this->assertTrue($this->embed->embeddingIsEnabled());
        $this->assertSame(
            ['https://www.apes.org.uk', 'https://example.org'],
            $this->embed->allowed_origins,
        );
        $this->assertSame('Thanks for writing.', $this->embed->confirmation_text);

        $this->get(route('embed.forms.show', $this->embed->public_key))
            ->assertForbidden()
            ->assertSeeText(__('tickets::embed.inactive'));
    }

    public function test_non_embeddable_form_says_not_embeddable_yet(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin)
            ->get(route('admin.forms.show', ['form' => 'tickets.open-a-ticket', 'tab' => 'embedding']))
            ->assertOk()
            ->assertSeeText(__('admin.forms.embedding.not_yet'))
            ->assertDontSee('name="allowed_origins"', false);

        $this->actingAs($admin)
            ->get(route('admin.forms.show', ['form' => $this->key(), 'tab' => 'embedding']))
            ->assertOk()
            ->assertSeeText(__('admin.forms.embedding.make_embeddable'))
            ->assertDontSeeText(__('admin.forms.embedding.not_yet'));
    }

    private function key(): string
    {
        return 'tickets.embed.'.$this->embed->id;
    }

    private function administrator(): User
    {
        return User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
    }

    private function formsHolder(): User
    {
        $administrator = $this->administrator();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'forms-holder-'.uniqid(),
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
        app(AuthorizationRoleMaterializer::class)->grant(
            $staff,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $administrator,
        );

        return $staff->fresh();
    }
}
