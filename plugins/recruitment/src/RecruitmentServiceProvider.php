<?php

namespace Plugins\Recruitment;

use App\Core\Accounts\ClientRecords\ClientRecordType;
use App\Core\Embed\CompositeEmbedFormLocator;
use App\Core\Embed\CompositeEmbedFormRepository;
use App\Core\Extensions\Navigation\PublicNavigationItem;
use App\Core\Extensions\Navigation\PublicNavigationRegistry;
use App\Core\Extensions\Navigation\StaffPluginNavigationItem;
use App\Core\Extensions\Navigation\StaffPluginNavigationRegistry;
use App\Core\Extensions\Plugins\PluginAbilityFactory;
use App\Core\Extensions\Plugins\PluginManifest;
use App\Core\Extensions\Plugins\PluginMenuAction;
use App\Core\Extensions\Plugins\PluginNavigationItem;
use App\Core\Extensions\Plugins\PluginServiceProvider;
use App\Core\Extensions\Plugins\PluginSettingsSchema;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubDetailsRegistry;
use App\Core\Forms\FormRegistry;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use Illuminate\Support\Facades\View;
use Plugins\Recruitment\Embed\RecruitmentEmbedFormLocator;
use Plugins\Recruitment\Embed\RecruitmentFormRepository;
use Plugins\Recruitment\Forms\RecruitmentFormDetailsProvider;
use Plugins\Recruitment\Forms\RecruitmentJobApplicationFormDetailsProvider;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\PluginExtensions\CatalogueFixtureExtension;
use Plugins\Recruitment\PluginExtensions\RecruitmentFormsExtension;
use App\Core\Mail\MailCategory;
use App\Core\Mail\MailTemplate;
use App\Core\Search\RecordSearchRegistry;
use App\Services\ModuleCatalogueProjection;
use App\Services\ModuleSettingsService;
use Illuminate\Support\Facades\Gate;
use Plugins\Recruitment\Dashboard\RecruitmentActiveRecordDetector;
use Plugins\Recruitment\Dashboard\RecruitmentApplicationAttentionProvider;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Recruitment\Navigation\RecruitmentPrimaryNav;
use Plugins\Recruitment\Notifications\RecruitmentApplicationReceivedNotification;
use Plugins\Recruitment\Notifications\RecruitmentApplicationStatusNotification;
use Plugins\Recruitment\Policies\RecruitmentApplicationPolicy;
use Plugins\Recruitment\Policies\RecruitmentRolePolicy;
use Plugins\Recruitment\Search\ApplicationsRecordSearchProvider;

class RecruitmentServiceProvider extends PluginServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->singleton(RecruitmentEmbedFormLocator::class);
        $this->app->singleton(RecruitmentFormRepository::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'recruitment');

        $this->app->make(RecordSearchRegistry::class)->contribute(
            fn (): array => [$this->app->make(ApplicationsRecordSearchProvider::class)],
        );

        Gate::policy(RecruitmentRole::class, RecruitmentRolePolicy::class);
        Gate::policy(RecruitmentApplication::class, RecruitmentApplicationPolicy::class);

        $this->registerPublicNavigation();
        $this->registerStaffNavigation();

        $this->app->booted(function (): void {
            $this->registerForms($this->app->make(FormRegistry::class));
        });

        $this->app->make(CompositeEmbedFormLocator::class)
            ->register($this->app->make(RecruitmentEmbedFormLocator::class));
        $this->app->make(CompositeEmbedFormRepository::class)
            ->register($this->app->make(RecruitmentFormRepository::class));

        $this->app->afterResolving(FormHubDetailsRegistry::class, static function (FormHubDetailsRegistry $registry): void {
            $registry->register(app(RecruitmentJobApplicationFormDetailsProvider::class));
            $registry->register(app(RecruitmentFormDetailsProvider::class));
        });

        View::composer(
            ['admin.forms.index', 'admin.plugins.forms'],
            function (\Illuminate\View\View $view): void {
                $plugin = request()->route('plugin');
                $type = request()->query('type');
                $show = $plugin === 'recruitment' || $type === 'recruitment';
                $view->with('showCreateVolunteerForm', $show);
                $view->with('openVolunteerRoles', $show
                    ? RecruitmentRole::query()->open()->where('category', 'volunteer')->orderBy('title')->get(['id', 'title'])
                    : collect());
            },
        );

        $this->app->afterResolving(PluginExtensionRegistry::class, static function (PluginExtensionRegistry $registry): void {
            $registry->register(
                CatalogueFixtureExtension::definition(),
                RecruitmentFormsExtension::definition(),
            );
        });
    }

    private function registerForms(FormRegistry $registry): void
    {
        $registry->register('recruitment.job-application', static fn (): FormDefinition => new FormDefinition(
            key: 'recruitment.job-application',
            name: __('recruitment::forms.job_application'),
            type: FormDefinition::TYPE_RECRUITMENT,
            ownerModule: 'apes-cic',
            ownerPlugin: 'recruitment',
            publicUrl: route('recruitment.index'),
            status: FormDefinition::STATUS_LIVE,
            submissionsUrl: route('apes-cic.recruitment.applications.index'),
            submissionsCount: static fn (): int => RecruitmentApplication::query()
                ->where('created_at', '>=', now()->subDays(30))
                ->count(),
        ));

        $registry->contribute(static function (): array {
            return RecruitmentForm::query()
                ->with('recruitmentRole')
                ->orderBy('name')
                ->get()
                ->map(static function (RecruitmentForm $form): FormDefinition {
                    $formId = $form->id;

                    return new FormDefinition(
                        key: 'recruitment.form.'.$formId,
                        name: $form->name,
                        type: FormDefinition::TYPE_RECRUITMENT,
                        ownerModule: 'apes-cic',
                        ownerPlugin: 'recruitment',
                        publicUrl: $form->publicUrl(),
                        status: $form->status,
                        submissionsUrl: route('apes-cic.recruitment.applications.index'),
                        embeddable: true,
                        submissionsCount: static fn (): int => RecruitmentApplication::query()
                            ->where('recruitment_form_id', $formId)
                            ->where('created_at', '>=', now()->subDays(30))
                            ->count(),
                    );
                })
                ->all();
        });
    }

    protected function clientRecords(): array
    {
        return [new ClientRecordType('recruitment-applications', 'Job applications', RecruitmentApplication::class)];
    }

    protected function manifest(): PluginManifest
    {
        $a = PluginAbilityFactory::class;

        return PluginManifest::make(
            slug: 'recruitment',
            name: 'Recruitment',
            description: 'Staff, volunteering, and student roles for APES CIC.',
            version: '1.0.0',
            requiresCore: '^0.37.0',
            compatibleModules: ['apes-cic'],
            shippedModules: ['apes-cic'],
            permissions: [
                $a::applicant('view-own', 'View own recruitment items'),
                $a::manage('create', 'Create recruitment roles'),
                $a::manage('view-all', 'View all recruitment roles'),
                $a::manage('update', 'Update recruitment roles'),
                $a::manage('delete', 'Delete recruitment roles'),
                $a::manage('review-applications', 'Review recruitment applications'),
            ],
            navigation: [
                new PluginNavigationItem(
                    'Recruitment',
                    'apes-cic.recruitment.index',
                    'clipboard-list',
                    30,
                    requiredAbility: 'view-all',
                    moduleSlug: 'apes-cic',
                ),
            ],
            menuActions: [
                new PluginMenuAction(
                    'Open roles',
                    'recruitment.index',
                    'briefcase-business',
                    10,
                    PluginMenuAction::AUDIENCE_PUBLIC,
                    'apes-cic',
                    visibleWhen: static fn ($user): bool => ! app(RecruitmentAudience::class)->denies($user),
                ),
                new PluginMenuAction(
                    'My applications',
                    'recruitment.applications.index',
                    'clipboard-list',
                    20,
                    PluginMenuAction::AUDIENCE_PUBLIC,
                    'apes-cic',
                    'view-own',
                    visibleWhen: static fn ($user): bool => ! app(RecruitmentAudience::class)->denies($user),
                ),
                new PluginMenuAction(
                    'Applications',
                    'apes-cic.recruitment.applications.index',
                    'clipboard-list',
                    25,
                    PluginMenuAction::AUDIENCE_STAFF,
                    'apes-cic',
                    'review-applications',
                ),
            ],
            settingsByModule: [
                'apes-cic' => new PluginSettingsSchema(
                    supportsSettings: true,
                    schema: PluginSettingsSchema::SCHEMA_RECRUITMENT_BOARD,
                ),
            ],
            translationNamespace: 'recruitment',
            searchKeywordsKey: 'recruitment::plugin.keywords',
            activeRecordDetector: RecruitmentActiveRecordDetector::class,
            attentionProvider: RecruitmentApplicationAttentionProvider::class,
            migrationsPath: dirname(__DIR__).'/database/migrations',
            publicRouteFiles: [
                dirname(__DIR__).'/routes/public.php',
                dirname(__DIR__).'/routes/public-auth.php',
            ],
            staffRouteFiles: [
                dirname(__DIR__).'/routes/apes-cic.php',
            ],
        );
    }

    protected function mailTemplates(): array
    {
        return [
            new MailTemplate(
                key: 'recruitment.application_received',
                notification: RecruitmentApplicationReceivedNotification::class,
                category: MailCategory::Service,
                labelKey: 'recruitment::mail.templates.application_received.name',
                descriptionKey: 'recruitment::mail.templates.application_received.description',
                sample: static fn (): RecruitmentApplicationReceivedNotification => new RecruitmentApplicationReceivedNotification(
                    self::sampleApplication(RecruitmentApplication::STATUS_SUBMITTED),
                ),
                owner: 'recruitment',
                subjectKey: 'recruitment::mail.received.subject',
                introKey: 'recruitment::mail.received.line_received',
            ),
            new MailTemplate(
                key: 'recruitment.application_status',
                notification: RecruitmentApplicationStatusNotification::class,
                category: MailCategory::Optional,
                labelKey: 'recruitment::mail.templates.application_status.name',
                descriptionKey: 'recruitment::mail.templates.application_status.description',
                sample: static fn (): RecruitmentApplicationStatusNotification => new RecruitmentApplicationStatusNotification(
                    self::sampleApplication(RecruitmentApplication::STATUS_SHORTLISTED),
                    RecruitmentApplication::STATUS_SHORTLISTED,
                ),
                owner: 'recruitment',
            ),
        ];
    }

    private static function sampleApplication(string $status): RecruitmentApplication
    {
        return (new RecruitmentApplication)
            ->forceFill(['id' => 64, 'status' => $status])
            ->setRelation('recruitmentRole', (new RecruitmentRole)->forceFill(['title' => 'Sample volunteer role']));
    }

    private function registerPublicNavigation(): void
    {
        app(PublicNavigationRegistry::class)->contribute(function (): array {
            $enabled = false;

            try {
                $enabled = app(ModuleSettingsService::class)->recruitmentPublicBoardEnabled();
            } catch (\Throwable) {
                $enabled = false;
            }

            return [
                new PublicNavigationItem(
                    label: 'Recruitment',
                    routeName: 'recruitment.index',
                    icon: 'briefcase',
                    order: 40,
                    routeIsPattern: 'recruitment.*',
                    enabled: $enabled,
                    visibleToSignedIn: static fn (): bool => false,
                ),
            ];
        });
    }

    private function registerStaffNavigation(): void
    {
        app(StaffPluginNavigationRegistry::class)->contribute(function (): array {
            $enabled = false;

            try {
                $enabled = in_array(
                    'apes-cic:recruitment',
                    app(ModuleCatalogueProjection::class)->enabledInstanceKeys(),
                    true,
                );
            } catch (\Throwable) {
                $enabled = false;
            }

            return [
                new StaffPluginNavigationItem(
                    label: 'Recruitment',
                    icon: 'briefcase',
                    order: 35,
                    routeIsPattern: ['apes-cic.recruitment.*', 'recruitment.*'],
                    abilities: [],
                    enabled: $enabled,
                    homeRouteName: 'apes-cic.recruitment.index',
                    destination: static fn ($user): ?string => app(RecruitmentPrimaryNav::class)->destinationFor($user),
                ),
            ];
        });
    }
}
