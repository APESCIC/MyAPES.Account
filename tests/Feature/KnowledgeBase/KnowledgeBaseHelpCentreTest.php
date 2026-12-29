<?php

namespace Tests\Feature\KnowledgeBase;

use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;

class KnowledgeBaseHelpCentreTest extends KnowledgeBaseTestCase
{
    public function test_help_centre_lists_categories_and_published_articles_without_signing_in(): void
    {
        $category = KnowledgeBaseCategory::factory()->create(['name' => 'Accounts', 'sort_order' => 1]);
        $published = KnowledgeBaseArticle::factory()->published()->create([
            'title' => 'Sign in help',
            'knowledge_base_category_id' => $category->id,
        ]);
        KnowledgeBaseArticle::factory()->create([
            'title' => 'Hidden draft',
            'knowledge_base_category_id' => $category->id,
        ]);

        $this->get(route('help-centre.index'))
            ->assertOk()
            ->assertSee('Accounts', false)
            ->assertSee('Sign in help', false)
            ->assertDontSee('Hidden draft', false);

        $this->get(route('help-centre.categories.show', $category->slug))
            ->assertOk()
            ->assertSee('Sign in help', false);

        $this->get(route('help-centre.articles.show', $published->slug))
            ->assertOk()
            ->assertSee('Sign in help', false);
    }

    public function test_search_finds_published_articles_by_title_keywords_and_text(): void
    {
        KnowledgeBaseArticle::factory()->published()->create([
            'title' => 'Volunteer onboarding',
            'keywords' => 'volunteer, induction',
            'body' => '<p>Welcome pack</p>',
        ]);

        $this->get(route('help-centre.search', ['q' => 'volunteer']))
            ->assertOk()
            ->assertSee('Volunteer onboarding', false);

        $this->get(route('help-centre.search', ['q' => 'induction']))
            ->assertOk()
            ->assertSee('Volunteer onboarding', false);

        $this->get(route('help-centre.search', ['q' => 'welcome']))
            ->assertOk()
            ->assertSee('Volunteer onboarding', false);
    }

    public function test_drafts_and_archived_articles_never_appear_on_help_centre_or_search(): void
    {
        $draft = KnowledgeBaseArticle::factory()->create(['title' => 'Secret draft']);
        $archived = KnowledgeBaseArticle::factory()->archived()->create(['title' => 'Old archive']);

        $this->get(route('help-centre.articles.show', $draft->slug))->assertNotFound();
        $this->get(route('help-centre.articles.show', $archived->slug))->assertNotFound();

        $this->get(route('help-centre.search', ['q' => 'Secret']))
            ->assertOk()
            ->assertDontSee('Secret draft', false);
    }

    public function test_help_links_to_help_centre(): void
    {
        $this->get(route('help'))
            ->assertOk()
            ->assertSee(route('help-centre.index'), false);
    }
}