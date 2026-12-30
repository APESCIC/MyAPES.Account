<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Extensions\Plugins\PluginEnablement;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;
use Plugins\LiveChat\Models\LiveChatSavedReply;
use Plugins\Tickets\Models\TicketEmbedForm;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class NonAdminRolesAdminRouteDenialTest extends TestCase
{
    use RefreshDatabase;

    private int $denialMatrixEmbedId;

    private int $denialMatrixArticleId;

    private int $denialMatrixCategoryId;

    private int $denialMatrixSavedReplyId;

    protected function setUp(): void
    {
        parent::setUp();

        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->enableKnowledgeBasePlugin();
        $this->seedKnowledgeBaseDenialMatrixRecords();
        $this->seedLiveChatDenialMatrixRecords();

        $this->denialMatrixEmbedId = TicketEmbedForm::query()->create([
            'name' => 'Denial matrix embed',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://example.org'],
            'spam_score_threshold' => 0.5,
            'confirmation_text' => 'Thanks',
        ])->id;
    }

    /**
     * Every /admin and legacy /superadmin route. A new admin route must raise
     * this number so it is covered by the denial matrix below.
     */
    private const ADMIN_ROUTE_COUNT = 180;

    /**
     * @var array<string, string>
     */
    private const PARAMETER_VALUES = [
        'template' => 'auth.verify',
        'subCoreKey' => 'apes-cic',
        'moduleKey' => 'tickets',
        'slug' => 'apes-cic',
        'listKey' => 'service_areas',
        'itemKey' => 'other',
        'tab' => 'integrations',
        'form' => 'tickets.open-a-ticket',
    ];

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonAdminRoles(): array
    {
        return [
            'staff' => [User::ROLE_STAFF],
            'volunteer' => [User::ROLE_VOLUNTEER],
            'student' => [User::ROLE_STUDENT],
        ];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_role_is_forbidden_on_every_admin_route(string $accessLevel): void
    {
        $this->assertFalse(app()->isDownForMaintenance());
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->actingAs(User::factory()->accessLevel($accessLevel)->create());

        foreach ($this->adminRequests() as [$method, $uri]) {
            $status = $this->call($method, $uri)->getStatusCode();

            $this->assertSame(
                403,
                $status,
                "{$accessLevel} {$method} /{$uri} returned {$status}, expected 403.",
            );
        }
    }

    #[DataProvider('nonAdminRoles')]
    public function test_role_holds_no_admin_permission(string $accessLevel): void
    {
        $user = User::factory()->accessLevel($accessLevel)->create();
        $this->actingAs($user);
        $adminPermissions = Permission::query()
            ->where('name', 'like', 'admin.%')
            ->pluck('name');

        $this->assertNotEmpty($adminPermissions);

        foreach ($adminPermissions as $permission) {
            $this->assertFalse(
                $user->can($permission),
                "{$accessLevel} unexpectedly holds {$permission}.",
            );
        }
    }

    public function test_admin_route_inventory_is_pinned(): void
    {
        $this->assertCount(self::ADMIN_ROUTE_COUNT, $this->adminRoutes());
    }

    /**
     * @return list<RoutingRoute>
     */
    private function adminRoutes(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            static fn (RoutingRoute $route): bool => preg_match('#^(admin|superadmin)(/|$)#', $route->uri()) === 1,
        ));
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function adminRequests(): array
    {
        $requests = [];

        foreach ($this->adminRoutes() as $route) {
            $uri = preg_replace_callback(
                '/\{(\w+)\??\}/',
                fn (array $match): string => match ($match[1]) {
                    'article' => (string) $this->denialMatrixArticleId,
                    'category' => (string) $this->denialMatrixCategoryId,
                    'savedReply' => (string) $this->denialMatrixSavedReplyId,
                    default => self::PARAMETER_VALUES[$match[1]] ?? '1',
                },
                $route->uri(),
            );

            if (preg_match('#^admin/forms/[^/]+/tab/#', $uri) === 1) {
                $uri = str_replace('/tab/integrations', '/tab/overview', $uri);
            }

            $formPattern = $route->wheres['form'] ?? null;
            if (is_string($formPattern) && preg_match('#'.$formPattern.'#', 'tickets.open-a-ticket') !== 1) {
                $replacement = 'tickets.embed.'.$this->denialMatrixEmbedId;
                if (preg_match('#'.$formPattern.'#', 'custom.form.1') === 1) {
                    $replacement = 'custom.form.1';
                } elseif (preg_match('#'.$formPattern.'#', 'recruitment.form.1') === 1) {
                    $replacement = 'recruitment.form.1';
                }
                $uri = str_replace('tickets.open-a-ticket', $replacement, $uri);
            }

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $requests[] = [$method, $uri];
            }
        }

        return $requests;
    }

    private function seedKnowledgeBaseDenialMatrixRecords(): void
    {
        $category = KnowledgeBaseCategory::factory()->create(['name' => 'Denial matrix category']);
        $article = KnowledgeBaseArticle::factory()->create([
            'knowledge_base_category_id' => $category->id,
            'title' => 'Denial matrix article',
        ]);

        $this->denialMatrixCategoryId = $category->id;
        $this->denialMatrixArticleId = $article->id;
    }

    private function seedLiveChatDenialMatrixRecords(): void
    {
        $this->denialMatrixSavedReplyId = LiveChatSavedReply::query()->create([
            'title' => 'Denial matrix reply',
            'body' => 'Thanks for waiting.',
            'sort_order' => 1,
        ])->id;
    }

    private function enableKnowledgeBasePlugin(): void
    {
        $enablement = app(PluginEnablement::class);

        if ($enablement->isEnabled('apes-cic', 'knowledge-base')) {
            return;
        }

        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $installation = ModuleInstallation::query()
            ->where('sub_core_key', 'apes-cic')
            ->where('module_key', 'knowledge-base')
            ->firstOrFail();

        $enablement->enable($admin, 'apes-cic', 'knowledge-base', (int) $installation->lock_version);
    }
}
