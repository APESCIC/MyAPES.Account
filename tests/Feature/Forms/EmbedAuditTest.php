<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use App\Support\Theme\EmbedTheme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Audit entries for embedding changes, without keys or preview noise (#1015).
 */
class EmbedAuditTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Audit embed',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
            'theme_skin' => EmbedTheme::DEFAULT_SKIN,
            'theme_mode' => EmbedTheme::MODE_MATCH,
        ]);
    }

    public function test_switching_embedding_records_before_and_after_for_an_administrator(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.forms.embedding.update', $this->key()), [
                'embedding_enabled' => '0',
                'allowed_origins' => 'https://www.apes.org.uk',
            ])
            ->assertRedirect();

        $entry = $this->latest('admin.forms.embedding_switched');
        $this->assertSame('administrator', $entry->context['actor_capacity']);
        $this->assertTrue($entry->context['before']['embedding_enabled']);
        $this->assertFalse($entry->context['after']['embedding_enabled']);
        $this->assertNull($this->latestOrNull('admin.forms.embedding_allowlist_updated'));
    }

    public function test_a_forms_manager_allowlist_change_records_their_capacity(): void
    {
        $this->actingAs($this->formsHolder())
            ->put(route('admin.forms.embedding.update', $this->key()), [
                'embedding_enabled' => '1',
                'allowed_origins' => "https://www.apes.org.uk\nhttps://www.example.org",
            ])
            ->assertRedirect();

        $entry = $this->latest('admin.forms.embedding_allowlist_updated');
        $this->assertSame('forms_manager', $entry->context['actor_capacity']);
        $this->assertSame(['https://www.apes.org.uk'], $entry->context['before']['allowed_origins']);
        $this->assertSame(
            ['https://www.apes.org.uk', 'https://www.example.org'],
            $entry->context['after']['allowed_origins'],
        );
    }

    public function test_pause_records_the_status_change(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.forms.embedding.pause', $this->key()))
            ->assertRedirect();

        $entry = $this->latest('admin.forms.embedding_paused');
        $this->assertSame('administrator', $entry->context['actor_capacity']);
        $this->assertSame(TicketEmbedForm::STATUS_LIVE, $entry->context['before']['status']);
        $this->assertSame(TicketEmbedForm::STATUS_PAUSED, $entry->context['after']['status']);
    }

    public function test_key_rotation_and_theme_changes_are_logged_without_secrets(): void
    {
        $secret = $this->embed->signing_secret;
        $previousKey = $this->embed->public_key;

        $this->actingAs($this->admin)
            ->post(route('admin.forms.embed-key.rotate', $this->key()))
            ->assertRedirect();

        $this->embed->refresh();
        $rotated = $this->latest('admin.forms.embed_key_rotated');
        $encoded = (string) json_encode($rotated->context);
        $this->assertSame('administrator', $rotated->context['actor_capacity']);
        $this->assertFalse($rotated->context['before']['key_rotated']);
        $this->assertTrue($rotated->context['after']['key_rotated']);
        $this->assertStringNotContainsString($secret, $encoded);
        $this->assertStringNotContainsString($previousKey, $encoded);
        $this->assertStringNotContainsString($this->embed->public_key, $encoded);
        $this->assertStringNotContainsString($this->embed->signing_secret, $encoded);

        $this->actingAs($this->formsHolder())
            ->put(route('admin.forms.embedding.theme', $this->key()), [
                'theme_skin' => EmbedTheme::DEFAULT_SKIN,
                'theme_mode' => EmbedTheme::MODE_DARK,
            ])
            ->assertRedirect();

        $theme = $this->latest('admin.forms.embed_theme_updated');
        $this->assertSame('forms_manager', $theme->context['actor_capacity']);
        $this->assertSame(EmbedTheme::MODE_MATCH, $theme->context['before']['theme_mode']);
        $this->assertSame(EmbedTheme::MODE_DARK, $theme->context['after']['theme_mode']);
    }

    public function test_opening_the_preview_is_not_logged(): void
    {
        $before = AuditLog::query()->pluck('id');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.embed-preview', $this->key()))
            ->assertOk();

        $events = AuditLog::query()->whereNotIn('id', $before)->pluck('event');
        $this->assertTrue($events->every(fn (mixed $event): bool => ! str_contains((string) $event, 'embed')));
    }

    private function key(): string
    {
        return 'tickets.embed.'.$this->embed->id;
    }

    private function latest(string $event): AuditLog
    {
        $entry = $this->latestOrNull($event);
        $this->assertNotNull($entry);

        return $entry;
    }

    private function latestOrNull(string $event): ?AuditLog
    {
        return AuditLog::query()->where('event', $event)->latest('id')->first();
    }

    private function formsHolder(): User
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'embed-audit-'.uniqid(),
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
        app(AuthorizationRoleMaterializer::class)->grant(
            $staff,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $this->admin,
        );

        return $staff->fresh();
    }
}
