<?php

namespace Plugins\KnowledgeBase;

use App\Core\Extensions\Plugins\PluginAbilityFactory;
use App\Core\Extensions\Plugins\PluginManifest;
use App\Core\Extensions\Plugins\PluginServiceProvider;
use App\Core\Extensions\Plugins\PluginSettingsSchema;
use App\Support\Navigation\AdminPluginNavigationItem;
use App\Support\Navigation\AdminPluginNavigationRegistry;
use Illuminate\Support\Facades\View;
use Plugins\KnowledgeBase\Contracts\PublishedArticleLookup;
use Plugins\KnowledgeBase\Dashboard\KnowledgeBaseActiveRecordDetector;
use Plugins\KnowledgeBase\Support\ArticlePublishedLookup;
use Plugins\KnowledgeBase\Support\KnowledgeBaseState;
use Plugins\KnowledgeBase\View\HelpSearchSuggestionsComposer;
use Plugins\KnowledgeBase\View\OpenTicketSuggestionsComposer;
use Plugins\KnowledgeBase\View\TicketReplyKnowledgeBaseComposer;

class KnowledgeBaseServiceProvider extends PluginServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->singleton(PublishedArticleLookup::class, ArticlePublishedLookup::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'knowledge_base');

        $this->registerAdminNavigation();
        $this->registerTicketReplyTools();
        $this->registerSubjectSuggestions();
    }

    protected function manifest(): PluginManifest
    {
        $a = PluginAbilityFactory::class;

        return PluginManifest::make(
            slug: 'knowledge-base',
            name: 'Knowledge base',
            description: 'Help articles for the public and for staff replies.',
            version: '1.0.0',
            requiresCore: '^0.37.0',
            compatibleModules: ['apes-cic'],
            shippedModules: ['apes-cic'],
            permissions: [
                $a::staff('view', 'Use knowledge base articles in replies'),
                $a::manage('manage', 'Manage knowledge base articles'),
            ],
            settingsByModule: [
                'apes-cic' => new PluginSettingsSchema(supportsSettings: false),
            ],
            translationNamespace: 'knowledge_base',
            searchKeywordsKey: 'knowledge_base::plugin.keywords',
            activeRecordDetector: KnowledgeBaseActiveRecordDetector::class,
            migrationsPath: dirname(__DIR__).'/database/migrations',
            staffRouteFiles: [
                dirname(__DIR__).'/routes/admin.php',
            ],
        );
    }

    private function registerTicketReplyTools(): void
    {
        View::composer('tickets::tickets.show', TicketReplyKnowledgeBaseComposer::class);
    }

    private function registerSubjectSuggestions(): void
    {
        View::composer(
            ['tickets::public.index', 'tickets::tickets.index'],
            OpenTicketSuggestionsComposer::class,
        );
        View::composer('legal.help', HelpSearchSuggestionsComposer::class);
    }

    private function registerAdminNavigation(): void
    {
        $this->app->make(AdminPluginNavigationRegistry::class)->contribute(function (): array {
            if (! $this->app->make(KnowledgeBaseState::class)->enabled()) {
                return [];
            }

            return [
                new AdminPluginNavigationItem(
                    key: 'knowledge-base',
                    label: __('knowledge_base::plugin.name'),
                    routeName: 'admin.knowledge-base.index',
                    icon: 'book-open',
                    abilities: [KnowledgeBaseAbilities::MANAGE],
                    patterns: ['admin.knowledge-base.*'],
                    keywords: $this->manifest()->keywords(),
                ),
            ];
        });
    }
}
