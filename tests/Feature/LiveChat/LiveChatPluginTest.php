<?php

namespace Tests\Feature\LiveChat;

use App\Core\Access\PermissionNaming;
use App\Core\Accounts\AuditLog;
use App\Core\Extensions\Plugins\PluginEnablement;
use Plugins\LiveChat\LiveChatAbilities;
use Plugins\LiveChat\Support\LiveChatSettings;

class LiveChatPluginTest extends LiveChatTestCase
{
    public function test_the_plugin_installs_and_can_be_switched_off_and_on(): void
    {
        $admin = $this->admin();
        $enablement = app(PluginEnablement::class);

        $this->assertTrue($enablement->isEnabled('apes-cic', 'live-chat'));
        $this->actingAs($admin)->get(route('admin.live-chat.index'))->assertOk();

        $disabled = $enablement->disable($admin, 'apes-cic', 'live-chat', (int) $this->installation()->lock_version);
        $this->assertFalse($enablement->isEnabled('apes-cic', 'live-chat'));
        $this->actingAs($admin)->get(route('admin.live-chat.index'))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.index'))
            ->assertOk()
            ->assertDontSee(route('admin.live-chat.index'), false);
        $this->get('/embed/chat')->assertNotFound();

        $enablement->enable($admin, 'apes-cic', 'live-chat', (int) $disabled->lock_version);
        $this->assertTrue($enablement->isEnabled('apes-cic', 'live-chat'));
        $this->actingAs($admin)->get(route('admin.live-chat.index'))->assertOk();
        $this->assertTrue(app(LiveChatSettings::class)->current()->widget_enabled);
    }

    public function test_settings_save_and_are_used_by_the_widget(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.live-chat.update'), [
            'widget_enabled' => '1',
            'welcome_message' => 'Welcome to APES chat.',
            'offline_message' => 'Chat is closed.',
            'ask_name' => '1',
            'ask_email' => '1',
            'allowed_origins' => "https://www.apes.org.uk\n",
            'retention_months' => 12,
            'hours' => [
                'mon' => ['open' => '09:00', 'close' => '17:00'],
                'tue' => ['open' => '09:00', 'close' => '17:00'],
                'wed' => ['open' => '09:00', 'close' => '17:00'],
                'thu' => ['open' => '09:00', 'close' => '17:00'],
                'fri' => ['open' => '09:00', 'close' => '17:00'],
                'sat' => ['closed' => '1', 'open' => '09:00', 'close' => '17:00'],
                'sun' => ['closed' => '1', 'open' => '09:00', 'close' => '17:00'],
            ],
        ])->assertRedirect(route('admin.live-chat.index'));

        $settings = app(LiveChatSettings::class)->current()->fresh();
        $this->assertSame('Welcome to APES chat.', $settings->welcome_message);
        $this->assertSame(['https://www.apes.org.uk'], $settings->allowed_origins);

        $this->get('/embed/chat', ['Referer' => 'https://www.apes.org.uk/help'])
            ->assertOk()
            ->assertSee('Welcome to APES chat.', false);

        $entry = AuditLog::query()->where('event', 'live_chat.settings.updated')->sole();
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame('live_chat_setting', $entry->auditable_type);
    }

    public function test_only_allowed_websites_can_load_the_widget(): void
    {
        $this->saveSettings(['allowed_origins' => ['https://www.apes.org.uk']]);

        $this->getJson('/embed/chat/config', ['Origin' => 'https://www.apes.org.uk'])
            ->assertOk()
            ->assertJson(['available' => true, 'welcome_message' => 'Hello. How can we help you today?']);

        $this->getJson('/embed/chat/config', ['Origin' => 'https://evil.example'])
            ->assertForbidden()
            ->assertJson(['available' => false]);

        $this->get('/embed/chat', ['Origin' => 'https://evil.example'])
            ->assertForbidden();

        $this->get('/embed/chat/loader.js')->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8');
    }

    public function test_only_users_with_the_right_permission_can_change_settings(): void
    {
        $this->assertTrue(PermissionNaming::isPluginScoped(LiveChatAbilities::MANAGE));
        $this->assertTrue(PermissionNaming::isPluginScoped(LiveChatAbilities::ANSWER));

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee(route('admin.live-chat.index'), false);
        $this->actingAs($admin)->get(route('admin.live-chat.index'))
            ->assertOk()
            ->assertSeeText(__('live_chat::plugin.name'));

        $staff = $this->staff();
        $this->assertTrue($staff->can(LiveChatAbilities::ANSWER));
        $this->assertFalse($staff->can(LiveChatAbilities::MANAGE));
        $this->actingAs($staff)->get(route('admin.live-chat.index'))->assertForbidden();
        $this->actingAs($staff)->put(route('admin.live-chat.update'), [
            'welcome_message' => 'Nope',
            'offline_message' => 'Nope',
            'retention_months' => 12,
            'hours' => [],
        ])->assertForbidden();
        $this->actingAs($staff)->get(route('dashboard'))
            ->assertDontSee(route('admin.live-chat.index'), false);
    }
}
