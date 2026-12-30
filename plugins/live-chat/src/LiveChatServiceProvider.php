<?php

namespace Plugins\LiveChat;

use App\Core\Extensions\Navigation\StaffPluginNavigationItem;
use App\Core\Extensions\Navigation\StaffPluginNavigationRegistry;
use App\Core\Extensions\Plugins\PluginAbilityFactory;
use App\Core\Extensions\Plugins\PluginDependency;
use App\Core\Extensions\Plugins\PluginManifest;
use App\Core\Extensions\Plugins\PluginServiceProvider;
use App\Core\Extensions\Plugins\PluginSettingsSchema;
use App\Support\Navigation\AdminPluginNavigationItem;
use App\Support\Navigation\AdminPluginNavigationRegistry;
use Plugins\LiveChat\Console\PruneLiveChatTranscriptsCommand;
use Plugins\LiveChat\Dashboard\LiveChatActiveRecordDetector;
use Plugins\LiveChat\Support\LiveChatState;

class LiveChatServiceProvider extends PluginServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'live_chat');

        $this->registerAdminNavigation();
        $this->registerStaffNavigation();

        if ($this->app->runningInConsole()) {
            $this->commands([PruneLiveChatTranscriptsCommand::class]);
        }
    }

    protected function manifest(): PluginManifest
    {
        $a = PluginAbilityFactory::class;

        return PluginManifest::make(
            slug: 'live-chat',
            name: 'Live chat',
            description: 'Embeddable chat for APES websites, answered from MyAPES Account.',
            version: '1.0.0',
            requiresCore: '^0.37.0',
            compatibleModules: ['apes-cic'],
            shippedModules: ['apes-cic'],
            permissions: [
                $a::staff('answer', 'Answer live chats'),
                $a::manage('manage', 'Manage live chat settings'),
            ],
            dependencies: [
                new PluginDependency('knowledge-base'),
                new PluginDependency('tickets'),
            ],
            settingsByModule: [
                'apes-cic' => new PluginSettingsSchema(supportsSettings: false),
            ],
            translationNamespace: 'live_chat',
            searchKeywordsKey: 'live_chat::plugin.keywords',
            activeRecordDetector: LiveChatActiveRecordDetector::class,
            migrationsPath: dirname(__DIR__).'/database/migrations',
        );
    }

    private function registerAdminNavigation(): void
    {
        $this->app->make(AdminPluginNavigationRegistry::class)->contribute(function (): array {
            if (! $this->app->make(LiveChatState::class)->enabled()) {
                return [];
            }

            return [
                new AdminPluginNavigationItem(
                    key: 'live-chat',
                    label: __('live_chat::plugin.name'),
                    routeName: 'admin.live-chat.index',
                    icon: 'messages-square',
                    abilities: [LiveChatAbilities::MANAGE],
                    patterns: ['admin.live-chat.*'],
                    keywords: $this->manifest()->keywords(),
                ),
            ];
        });
    }

    private function registerStaffNavigation(): void
    {
        $this->app->make(StaffPluginNavigationRegistry::class)->contribute(function (): array {
            return [
                new StaffPluginNavigationItem(
                    label: __('live_chat::plugin.name'),
                    icon: 'messages-square',
                    order: 36,
                    routeIsPattern: ['live-chat.*'],
                    abilities: [LiveChatAbilities::ANSWER],
                    enabled: $this->app->make(LiveChatState::class)->enabled(),
                    homeRouteName: 'live-chat.index',
                    homeAbility: LiveChatAbilities::ANSWER,
                ),
            ];
        });
    }
}
