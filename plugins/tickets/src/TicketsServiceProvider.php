<?php

namespace Plugins\Tickets;

use App\Core\Accounts\ClientRecords\ClientRecordType;
use App\Core\Accounts\User;
use App\Core\Embed\CompositeEmbedFormLocator;
use App\Core\Embed\CompositeEmbedFormRepository;
use App\Core\Extensions\Navigation\PublicNavigationItem;
use App\Core\Extensions\Navigation\PublicNavigationRegistry;
use App\Core\Extensions\Plugins\PluginAbilityFactory;
use App\Core\Extensions\Plugins\PluginManifest;
use App\Core\Extensions\Plugins\PluginMenuAction;
use App\Core\Extensions\Plugins\PluginNavigationItem;
use App\Core\Extensions\Plugins\PluginServiceProvider;
use App\Core\Extensions\Plugins\PluginSettingsSchema;
use App\Core\Extensions\Settings\ManagedListDefinition;
use App\Core\Extensions\Settings\ManagedListRegistry;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubDetailsRegistry;
use App\Core\Forms\FormRegistry;
use App\Core\Mail\MailCategory;
use App\Core\Mail\MailTemplate;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Core\Push\PushRouteServiceLabelRegistry;
use App\Core\Search\RecordSearchRegistry;
use App\Core\Webhooks\WebhookEvents;
use App\Core\Webhooks\WebhookSources;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Plugins\Tickets\Contracts\ChatTicketWriter;
use Plugins\Tickets\Dashboard\SupportTicketActiveRecordDetector;
use Plugins\Tickets\Dashboard\SupportTicketAnalyticsProvider;
use Plugins\Tickets\Dashboard\SupportTicketAttentionProvider;
use Plugins\Tickets\Dashboard\SupportTicketRecentActivityProvider;
use Plugins\Tickets\Dashboard\SupportTicketSummaryProvider;
use Plugins\Tickets\Embed\TicketEmbedFormLocator;
use Plugins\Tickets\Embed\TicketEmbedFormRepository;
use Plugins\Tickets\Forms\TicketEmbedFormDetailsProvider;
use Plugins\Tickets\Forms\TicketOpenFormDetailsProvider;
use Plugins\Tickets\Inbound\TicketEmailReplyHandler;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\Notifications\TicketUpdatedNotification;
use Plugins\Tickets\PluginExtensions\TicketsFormsExtension;
use Plugins\Tickets\Policies\SupportTicketPolicy;
use Plugins\Tickets\Push\TicketsPushRouteServiceLabels;
use Plugins\Tickets\Search\TicketsRecordSearchProvider;
use Plugins\Tickets\Support\ChatTicketWriterService;

class TicketsServiceProvider extends PluginServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->singleton(TicketEmbedFormLocator::class);
        $this->app->singleton(TicketEmbedFormRepository::class);
        $this->app->singleton(ChatTicketWriter::class, ChatTicketWriterService::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'tickets');

        TicketsPushRouteServiceLabels::register(app(PushRouteServiceLabelRegistry::class));

        Gate::policy(SupportTicket::class, SupportTicketPolicy::class);
        app(RecordSearchRegistry::class)->contribute(static fn (): array => [
            app(TicketsRecordSearchProvider::class),
        ]);
        WebhookSources::changes(SupportTicket::class, WebhookEvents::TICKET_CREATED, WebhookEvents::TICKET_UPDATED, 'ticket_id', static fn (SupportTicket $ticket): string => $ticket->sub_core_key);

        foreach (['apes-cic', 'shelter-rescue', 'pet-care-clinic'] as $module) {
            app(ManagedListRegistry::class)->register($module, 'tickets', 'service_areas', static fn (): ManagedListDefinition => new ManagedListDefinition(
                subCoreKey: $module,
                moduleKey: 'tickets',
                listKey: 'service_areas',
                label: __('tickets::settings.managed_list_label'),
                usageCount: static fn (string $key): int => SupportTicket::query()
                    ->where('sub_core_key', $module)
                    ->where('service_area', $key)
                    ->count(),
                newItemDefaults: $module === 'apes-cic' ? ['subcategories' => [
                    ['key' => 'general', 'label' => 'General', 'requires_website' => false, 'allows_attachments' => false],
                ]] : [],
            ));
        }

        app(PublicNavigationRegistry::class)->contribute(static fn (): array => [
            new PublicNavigationItem(
                label: __('tickets::public.nav'),
                routeName: 'tickets.public.index',
                icon: 'ticket',
                order: 30,
                routeIsPattern: 'tickets.public.*',
                enabled: true,
                visibleToSignedIn: static fn (): bool => false,
            ),
        ]);

        $this->app->booted(function (): void {
            $this->registerForms($this->app->make(FormRegistry::class));
        });

        $this->app->make(CompositeEmbedFormLocator::class)
            ->register($this->app->make(TicketEmbedFormLocator::class));
        $this->app->make(CompositeEmbedFormRepository::class)
            ->register($this->app->make(TicketEmbedFormRepository::class));

        $this->app->afterResolving(FormHubDetailsRegistry::class, static function (FormHubDetailsRegistry $registry): void {
            $registry->register(app(TicketOpenFormDetailsProvider::class));
            $registry->register(app(TicketEmbedFormDetailsProvider::class));
        });

        $this->app->afterResolving(PluginExtensionRegistry::class, static function (PluginExtensionRegistry $registry): void {
            $registry->register(TicketsFormsExtension::definition());
        });
    }

    private function registerForms(FormRegistry $registry): void
    {
        $registry->register('tickets.open-a-ticket', static fn (): FormDefinition => new FormDefinition(
            key: 'tickets.open-a-ticket',
            name: __('tickets::forms.open_a_ticket'),
            type: FormDefinition::TYPE_TICKET,
            ownerPlugin: 'tickets',
            publicUrl: route('tickets.public.index'),
            status: FormDefinition::STATUS_LIVE,
            submissionsUrl: route('apes-cic.tickets.index'),
            embeddable: true,
            submissionsCount: static fn (): int => SupportTicket::query()
                ->whereNull('embed_form_id')
                ->where('created_at', '>=', now()->subDays(30))
                ->count(),
        ));

        $registry->contribute(static function (): array {
            $query = TicketEmbedForm::query()
                ->orderBy('name')
                ->whereNull('deleted_at');
            if (Schema::hasColumn('ticket_embed_forms', 'hub_form_key')) {
                $query->where(function ($forms): void {
                    $forms->whereNull('hub_form_key')
                        ->orWhere('hub_form_key', '!=', 'tickets.open-a-ticket');
                });
            }

            return $query
                ->get()
                ->map(static function (TicketEmbedForm $form): FormDefinition {
                    $formId = $form->id;
                    $count = static function () use ($formId): int {
                        return SupportTicket::query()
                            ->where('embed_form_id', $formId)
                            ->where('created_at', '>=', now()->subDays(30))
                            ->count();
                    };

                    return new FormDefinition(
                        key: 'tickets.embed.'.$formId,
                        name: __('tickets::forms.embed_copy', ['name' => $form->name]),
                        type: FormDefinition::TYPE_TICKET,
                        ownerPlugin: 'tickets',
                        publicUrl: route('tickets.public.index'),
                        status: $form->status,
                        submissionsUrl: route('apes-cic.tickets.index'),
                        embeddable: true,
                        submissionsCount: $count,
                    );
                })
                ->all();
        });
    }

    protected function mailTemplates(): array
    {
        return [
            new MailTemplate(
                key: 'tickets.ticket_updated',
                notification: TicketUpdatedNotification::class,
                category: MailCategory::Service,
                labelKey: 'tickets::mail.templates.ticket_updated.name',
                descriptionKey: 'tickets::mail.templates.ticket_updated.description',
                sample: static fn (User $recipient): TicketUpdatedNotification => new TicketUpdatedNotification(
                    (new SupportTicket)->forceFill([
                        'id' => 1024,
                        'subject' => 'Sample support request',
                        'status' => 'open',
                        'priority' => 'medium',
                    ]),
                    $recipient,
                    'updated',
                    'apes-cic',
                    'apes-cic.tickets.show',
                    'APES CIC',
                ),
                owner: 'tickets',
                subjectKey: 'mail.ticket_updated.subject',
                introKey: 'mail.ticket_updated.line_body',
            ),
        ];
    }

    protected function inboundReplyHandlers(): array
    {
        return [TicketEmailReplyHandler::class];
    }

    protected function clientRecords(): array
    {
        return [new ClientRecordType('tickets', 'Tickets', SupportTicket::class)];
    }

    protected function manifest(): PluginManifest
    {
        $a = PluginAbilityFactory::class;

        return PluginManifest::make(
            slug: 'tickets',
            name: 'Tickets',
            description: 'Support requests and threaded responses.',
            version: '1.0.0',
            requiresCore: '^0.37.0',
            compatibleModules: ['apes-cic', 'shelter-rescue', 'pet-care-clinic'],
            shippedModules: ['apes-cic', 'shelter-rescue', 'pet-care-clinic'],
            permissions: [
                $a::client('view-own', 'View own tickets'),
                $a::client('create', 'Create tickets'),
                $a::public('comment-own', 'Comment on own tickets'),
                $a::staff('view-all', 'View all tickets'),
                $a::staff('update-all', 'Update all tickets'),
                $a::staff('assign', 'Assign tickets'),
                $a::staff('close', 'Close tickets'),
                $a::staffDelete('delete', 'Delete tickets'),
            ],
            navigation: [
                new PluginNavigationItem('Tickets', 'apes-cic.tickets.index', 'ticket', 10, moduleSlug: 'apes-cic'),
                new PluginNavigationItem('Tickets', 'shelter.tickets.index', 'ticket', 20, moduleSlug: 'shelter-rescue'),
                new PluginNavigationItem('Tickets', 'petcare.tickets.index', 'ticket', 20, moduleSlug: 'pet-care-clinic'),
            ],
            menuActions: [
                new PluginMenuAction('Open a ticket', 'apes-cic.tickets.index', 'circle-plus', 10, PluginMenuAction::AUDIENCE_PUBLIC, 'apes-cic', 'create', '#create'),
                new PluginMenuAction('View my tickets', 'apes-cic.tickets.index', 'ticket', 20, PluginMenuAction::AUDIENCE_PUBLIC, 'apes-cic', 'view-own'),
                new PluginMenuAction('Open a ticket', 'shelter.tickets.index', 'circle-plus', 10, PluginMenuAction::AUDIENCE_PUBLIC, 'shelter-rescue', 'create', '#create'),
                new PluginMenuAction('View my tickets', 'shelter.tickets.index', 'ticket', 20, PluginMenuAction::AUDIENCE_PUBLIC, 'shelter-rescue', 'view-own'),
                new PluginMenuAction('Open a ticket', 'petcare.tickets.index', 'circle-plus', 10, PluginMenuAction::AUDIENCE_PUBLIC, 'pet-care-clinic', 'create', '#create'),
                new PluginMenuAction('View my tickets', 'petcare.tickets.index', 'ticket', 20, PluginMenuAction::AUDIENCE_PUBLIC, 'pet-care-clinic', 'view-own'),
            ],
            settingsByModule: [
                'apes-cic' => new PluginSettingsSchema(
                    supportsSettings: true,
                    schema: PluginSettingsSchema::SCHEMA_WEBSITES_CATEGORIES,
                    groupKey: 'service_areas',
                    groupLabel: 'Service areas',
                ),
                'shelter-rescue' => new PluginSettingsSchema(
                    supportsSettings: true,
                    schema: PluginSettingsSchema::SCHEMA_SERVICE_AREAS,
                    groupKey: 'service_areas',
                    groupLabel: 'Service areas',
                ),
                'pet-care-clinic' => new PluginSettingsSchema(
                    supportsSettings: true,
                    schema: PluginSettingsSchema::SCHEMA_SERVICE_AREAS,
                    groupKey: 'service_areas',
                    groupLabel: 'Service areas',
                ),
            ],
            translationNamespace: 'tickets',
            searchKeywordsKey: 'tickets::plugin.keywords',
            activeRecordDetector: SupportTicketActiveRecordDetector::class,
            summaryProvider: SupportTicketSummaryProvider::class,
            recentActivityProvider: SupportTicketRecentActivityProvider::class,
            analyticsProvider: SupportTicketAnalyticsProvider::class,
            attentionProvider: SupportTicketAttentionProvider::class,
            migrationsPath: dirname(__DIR__).'/database/migrations',
            staffRouteFiles: [
                dirname(__DIR__).'/routes/apes-cic.php',
                dirname(__DIR__).'/routes/shelter.php',
                dirname(__DIR__).'/routes/petcare.php',
            ],
        );
    }
}
