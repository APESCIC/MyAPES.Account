<?php

namespace Tests\Feature\KnowledgeBase;

use Illuminate\Support\Facades\Schema;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticleStat;
use Plugins\KnowledgeBase\Services\ArticleStatsRecorder;

class KnowledgeBaseFeedbackTest extends KnowledgeBaseTestCase
{
    public function test_visitor_can_answer_yes_or_no_once_per_article_per_visit(): void
    {
        $article = KnowledgeBaseArticle::factory()->published()->create();

        $this->get(route('help-centre.articles.show', $article->slug))->assertOk();

        $this->post(route('help-centre.articles.feedback', $article->slug), ['helpful' => 'yes'])
            ->assertRedirect();

        $this->assertSame(1, KnowledgeBaseArticleStat::query()->sum('helpful_yes'));

        $this->post(route('help-centre.articles.feedback', $article->slug), ['helpful' => 'no'])
            ->assertRedirect();

        $this->assertSame(1, KnowledgeBaseArticleStat::query()->sum('helpful_yes'));
        $this->assertSame(0, KnowledgeBaseArticleStat::query()->sum('helpful_no'));
    }

    public function test_stats_store_no_personal_data_columns(): void
    {
        $columns = Schema::getColumnListing('knowledge_base_article_stats');

        $this->assertContains('views', $columns);
        $this->assertNotContains('user_id', $columns);
        $this->assertNotContains('ip_address', $columns);
        $this->assertNotContains('user_agent', $columns);
    }

    public function test_admins_see_view_counts_per_article(): void
    {
        $admin = $this->admin();
        $article = KnowledgeBaseArticle::factory()->published()->create(['title' => 'Counted article']);
        app(ArticleStatsRecorder::class)->recordView((int) $article->id);

        $this->actingAs($admin)
            ->get(route('admin.knowledge-base.index'))
            ->assertOk()
            ->assertSee('Counted article', false)
            ->assertSee('1', false);
    }
}