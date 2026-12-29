<?php

namespace Tests\Feature\KnowledgeBase;

use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;

class KnowledgeBaseAccessibilityTest extends KnowledgeBaseTestCase
{
    public function test_admin_list_uses_labelled_filters_and_table_headers(): void
    {
        $admin = $this->admin();
        KnowledgeBaseCategory::factory()->create(['name' => 'Accounts']);
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Sign in']);

        $html = $this->actingAs($admin)
            ->get(route('admin.knowledge-base.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-kb-admin', $html);
        $this->assertStringContainsString('for="kb-q"', $html);
        $this->assertStringContainsString('<th scope="col">', $html);
        $this->assertStringContainsString('id="kb-articles-heading"', $html);
    }

    public function test_help_centre_pages_use_search_labels_and_headings(): void
    {
        $category = KnowledgeBaseCategory::factory()->create(['name' => 'Guides']);
        $article = KnowledgeBaseArticle::factory()->published()->create([
            'title' => 'Get started',
            'knowledge_base_category_id' => $category->id,
        ]);

        $home = $this->get(route('help-centre.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-help-centre', $home);
        $this->assertStringContainsString('for="kb-search-q"', $home);
        $this->assertStringContainsString('id="kb-home-categories"', $home);

        $articleHtml = $this->get(route('help-centre.articles.show', $article->slug))->assertOk()->getContent();
        $this->assertStringContainsString('id="kb-feedback-heading"', $articleHtml);
        $this->assertStringContainsString('aria-label="'.__('knowledge_base::ui.public.breadcrumbs').'"', $articleHtml);
    }
}