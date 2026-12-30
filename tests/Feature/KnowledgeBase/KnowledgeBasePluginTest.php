<?php

namespace Tests\Feature\KnowledgeBase;

use App\Core\Access\PermissionNaming;
use App\Core\Accounts\AuditLog;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Extensions\Plugins\PluginEnablement;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Cache;
use Plugins\KnowledgeBase\KnowledgeBaseAbilities;
use Plugins\KnowledgeBase\KnowledgeBaseAudit;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;

class KnowledgeBasePluginTest extends KnowledgeBaseTestCase
{
    public function test_the_plugin_installs_and_can_be_switched_off_and_on(): void
    {
        $admin = $this->admin();
        KnowledgeBaseArticle::factory()->published()->create();
        $enablement = app(PluginEnablement::class);

        $this->assertTrue($enablement->isEnabled('apes-cic', 'knowledge-base'));
        $this->actingAs($admin)->get(route('admin.knowledge-base.index'))->assertOk();

        $liveChat = ModuleInstallation::query()
            ->where('sub_core_key', 'apes-cic')
            ->where('module_key', 'live-chat')
            ->firstOrFail();
        $enablement->disable($admin, 'apes-cic', 'live-chat', (int) $liveChat->lock_version);

        $disabled = $enablement->disable($admin, 'apes-cic', 'knowledge-base', (int) $this->installation()->lock_version);
        $this->assertFalse($enablement->isEnabled('apes-cic', 'knowledge-base'));
        $this->actingAs($admin)->get(route('admin.knowledge-base.index'))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.index'))
            ->assertOk()
            ->assertDontSee(route('admin.knowledge-base.index'), false);

        Cache::forget(SitemapController::CACHE_KEY);
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('help-centre.index'), $sitemap);

        $enablement->enable($admin, 'apes-cic', 'knowledge-base', (int) $disabled->lock_version);
        $this->assertTrue($enablement->isEnabled('apes-cic', 'knowledge-base'));
        $this->actingAs($admin)->get(route('admin.knowledge-base.index'))->assertOk();
        $this->assertSame(1, KnowledgeBaseArticle::query()->count());
    }

    public function test_only_managers_can_open_the_admin_knowledge_base(): void
    {
        $this->assertTrue(PermissionNaming::isPluginScoped(KnowledgeBaseAbilities::MANAGE));

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.index'))
            ->assertOk()
            ->assertSee(route('admin.knowledge-base.index'), false);
        $this->actingAs($admin)->get(route('admin.knowledge-base.index'))
            ->assertOk()
            ->assertSeeText(__('knowledge_base::plugin.name'));

        $staff = $this->staff();
        $this->assertTrue($staff->can(KnowledgeBaseAbilities::VIEW));
        $this->assertFalse($staff->can(KnowledgeBaseAbilities::MANAGE));
        $this->actingAs($staff)->get(route('admin.knowledge-base.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('dashboard'))
            ->assertDontSee(route('admin.knowledge-base.index'), false);
    }

    public function test_article_changes_are_recorded_in_the_audit_log(): void
    {
        $admin = $this->admin();
        $article = KnowledgeBaseArticle::factory()->create(['title' => 'Signing in']);

        app(KnowledgeBaseAudit::class)->article('updated', $article, $admin, ['changed' => ['title']]);

        $entry = AuditLog::query()->where('event', 'knowledge_base.article.updated')->sole();
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame('knowledge_base_article', $entry->auditable_type);
        $this->assertSame('Signing in', $entry->context['title']);
    }
}
