<?php

namespace App\Core\Providers;

use App\Core\Accounts\ClientRecords\ClientRecordRegistry;
use App\Core\Addons\AddonRegistry;
use App\Core\Attachments\Scanning\ClamdScanner;
use App\Core\Attachments\Scanning\DisabledScanner;
use App\Core\Attachments\Scanning\FakeScanner;
use App\Core\Attachments\Scanning\VirusScanner;
use App\Core\Eloquent\MorphMap;
use App\Core\Embed\CompositeEmbedFormLocator;
use App\Core\Embed\CompositeEmbedFormRepository;
use App\Core\Embed\Contracts\EmbedFormLocator;
use App\Core\Embed\Contracts\EmbedFormRepository;
use App\Core\Embed\CustomFormRepository;
use App\Core\Forms\CoreFormRegistrations;
use App\Core\Forms\CustomFormDetailsProvider;
use App\Core\Forms\FormHubDetailsRegistry;
use App\Core\Forms\FormRegistry;
use App\Core\Forms\Providers\CoreRegisterFormDetailsProvider;
use App\Core\Integrations\CoreIntegrations;
use App\Core\Integrations\IntegrationRegistry;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Core\Search\Providers\UsersRecordSearchProvider;
use App\Core\Search\RecordSearch;
use App\Core\Search\RecordSearchRegistry;
use App\Core\Settings\AppSettings;
use App\Core\Settings\GeneralSettings;
use App\Core\Settings\SecuritySettings;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ClientRecordRegistry::class);
        $this->app->singleton(AppSettings::class);
        $this->app->afterResolving(AppSettings::class, static function (AppSettings $settings): void {
            $settings->define(...GeneralSettings::definitions());
            $settings->define(...SecuritySettings::definitions());
        });
        $this->app->singleton(IntegrationRegistry::class);
        $this->app->afterResolving(IntegrationRegistry::class, static fn (IntegrationRegistry $registry) => $registry->register(...CoreIntegrations::all()));
        $this->app->singleton(AddonRegistry::class);
        $this->app->afterResolving(AddonRegistry::class, static function (AddonRegistry $registry): void {
            $registry->defineEnablementSettings();
        });
        $this->app->singleton(PluginExtensionRegistry::class);
        $this->app->singleton(CompositeEmbedFormRepository::class);
        $this->app->singleton(EmbedFormRepository::class, static fn ($app): EmbedFormRepository => $app->make(CompositeEmbedFormRepository::class));
        $this->app->singleton(CompositeEmbedFormLocator::class);
        $this->app->singleton(EmbedFormLocator::class, static fn ($app): EmbedFormLocator => $app->make(CompositeEmbedFormLocator::class));
        $this->app->singleton(RecordSearchRegistry::class);
        $this->app->singleton(RecordSearch::class);
        $this->app->afterResolving(
            RecordSearchRegistry::class,
            static function (RecordSearchRegistry $registry): void {
                $registry->contribute(static fn (): array => [
                    app(UsersRecordSearchProvider::class),
                ]);
            },
        );
        $this->app->singleton(VirusScanner::class, static fn (): VirusScanner => match (config('myapes.attachments.scanner')) {
            'clamd' => new ClamdScanner(
                (string) config('myapes.attachments.clamd.host', ''),
                (int) config('myapes.attachments.clamd.port', 3310),
                (int) config('myapes.attachments.clamd.timeout', 30),
            ),
            'fake' => new FakeScanner,
            default => new DisabledScanner,
        });
    }

    public function boot(): void
    {
        MorphMap::enforce();

        $this->app->afterResolving(FormRegistry::class, static function (FormRegistry $registry): void {
            CoreFormRegistrations::register($registry);
        });

        $this->app->afterResolving(FormHubDetailsRegistry::class, static function (FormHubDetailsRegistry $registry): void {
            $registry->register(app(CoreRegisterFormDetailsProvider::class));
            $registry->register(app(CustomFormDetailsProvider::class));
        });

        $customForms = $this->app->make(CustomFormRepository::class);
        $this->app->make(CompositeEmbedFormRepository::class)->register($customForms);
        $this->app->make(CompositeEmbedFormLocator::class)->register($customForms);
    }
}
