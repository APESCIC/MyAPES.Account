<?php

namespace Tests\Feature\KnowledgeBase;

use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;

class KnowledgeBaseArticlesAdminTest extends KnowledgeBaseTestCase
{
    public function test_an_admin_can_create_edit_publish_and_archive_an_article(): void
    {
        $admin = $this->admin();
        $category = KnowledgeBaseCategory::factory()->create(['name' => 'Accounts']);

        $create = $this->actingAs($admin)->post(route('admin.knowledge-base.articles.store'), [
            'title' => 'Reset your password',
            'summary' => 'Step-by-step password reset',
            'body' => '<p>Open <strong>Account</strong> settings.</p>',
            'keywords' => 'password, login',
            'service' => 'apes-cic',
            'knowledge_base_category_id' => $category->id,
            'sort_order' => 1,
        ]);
        $create->assertRedirect();
        $article = KnowledgeBaseArticle::query()->where('title', 'Reset your password')->firstOrFail();
        $this->assertSame(KnowledgeBaseArticle::STATUS_DRAFT, $article->status);

        $this->actingAs($admin)->put(route('admin.knowledge-base.articles.update', $article), [
            'title' => 'Reset your password',
            'summary' => 'Updated summary',
            'body' => '<p>Updated body</p>',
            'keywords' => 'password',
            'service' => 'apes-cic',
            'knowledge_base_category_id' => $category->id,
            'sort_order' => 1,
        ])->assertRedirect();

        $this->assertSame('Updated summary', $article->fresh()->summary);

        $this->actingAs($admin)->post(route('admin.knowledge-base.articles.publish', $article))
            ->assertRedirect();
        $this->assertTrue($article->fresh()->isPublished());

        $this->actingAs($admin)->post(route('admin.knowledge-base.articles.archive', $article))
            ->assertRedirect();
        $this->assertSame(KnowledgeBaseArticle::STATUS_ARCHIVED, $article->fresh()->status);
    }

    public function test_draft_and_archived_articles_are_not_public(): void
    {
        KnowledgeBaseArticle::factory()->create(['title' => 'Draft only']);
        $published = KnowledgeBaseArticle::factory()->published()->create(['title' => 'Live article']);
        KnowledgeBaseArticle::factory()->archived()->create(['title' => 'Old article']);

        $publicIds = KnowledgeBaseArticle::query()->published()->orderBy('id')->pluck('id')->all();

        $this->assertSame([$published->id], $publicIds);
    }

    public function test_articles_can_be_grouped_by_category_and_ordered(): void
    {
        $admin = $this->admin();
        $category = KnowledgeBaseCategory::factory()->create(['name' => 'Getting started', 'sort_order' => 1]);
        $first = KnowledgeBaseArticle::factory()->create([
            'knowledge_base_category_id' => $category->id,
            'title' => 'First',
            'sort_order' => 1,
        ]);
        $second = KnowledgeBaseArticle::factory()->create([
            'knowledge_base_category_id' => $category->id,
            'title' => 'Second',
            'sort_order' => 2,
        ]);

        $this->actingAs($admin)->post(route('admin.knowledge-base.articles.move', $second), [
            'direction' => 'up',
        ])->assertRedirect();

        $ordered = KnowledgeBaseArticle::query()
            ->where('knowledge_base_category_id', $category->id)
            ->ordered()
            ->pluck('title')
            ->all();

        $this->assertSame(['Second', 'First'], $ordered);

        $this->actingAs($admin)->get(route('admin.knowledge-base.index', ['category' => $category->id]))
            ->assertOk()
            ->assertSee('First', false)
            ->assertSee('Second', false);
    }

    public function test_new_categories_receive_the_next_sort_order(): void
    {
        $admin = $this->admin();
        KnowledgeBaseCategory::factory()->create(['sort_order' => 2]);
        KnowledgeBaseCategory::factory()->create(['sort_order' => 5]);

        $this->actingAs($admin)->post(route('admin.knowledge-base.categories.store'), [
            'name' => 'Billing',
            'description' => 'Payments',
        ])->assertRedirect();

        $billing = KnowledgeBaseCategory::query()->where('name', 'Billing')->firstOrFail();
        $this->assertSame(6, $billing->sort_order);
        $this->assertNotEmpty($billing->slug);
    }

    public function test_categories_with_tied_sort_order_can_still_be_moved(): void
    {
        $admin = $this->admin();
        $first = KnowledgeBaseCategory::factory()->create(['name' => 'Alpha', 'sort_order' => 0]);
        $second = KnowledgeBaseCategory::factory()->create(['name' => 'Beta', 'sort_order' => 0]);

        $this->actingAs($admin)->post(route('admin.knowledge-base.categories.move', $second), [
            'direction' => 'up',
        ])->assertRedirect();

        $ordered = KnowledgeBaseCategory::query()->ordered()->pluck('name')->all();
        $this->assertSame(['Beta', 'Alpha'], $ordered);
    }

    public function test_new_articles_without_sort_order_are_appended_in_the_category(): void
    {
        $admin = $this->admin();
        $category = KnowledgeBaseCategory::factory()->create();
        KnowledgeBaseArticle::factory()->create([
            'knowledge_base_category_id' => $category->id,
            'sort_order' => 3,
        ]);

        $this->actingAs($admin)->post(route('admin.knowledge-base.articles.store'), [
            'title' => 'New tail article',
            'summary' => null,
            'body' => '<p>Body</p>',
            'keywords' => null,
            'service' => 'apes-cic',
            'knowledge_base_category_id' => $category->id,
        ])->assertRedirect();

        $article = KnowledgeBaseArticle::query()->where('title', 'New tail article')->firstOrFail();
        $this->assertSame(4, $article->sort_order);
    }

    public function test_articles_with_tied_sort_order_can_still_be_moved(): void
    {
        $admin = $this->admin();
        $category = KnowledgeBaseCategory::factory()->create();
        $first = KnowledgeBaseArticle::factory()->create([
            'knowledge_base_category_id' => $category->id,
            'title' => 'First tied',
            'sort_order' => 0,
        ]);
        $second = KnowledgeBaseArticle::factory()->create([
            'knowledge_base_category_id' => $category->id,
            'title' => 'Second tied',
            'sort_order' => 0,
        ]);

        $this->actingAs($admin)->post(route('admin.knowledge-base.articles.move', $second), [
            'direction' => 'up',
        ])->assertRedirect();

        $ordered = KnowledgeBaseArticle::query()
            ->where('knowledge_base_category_id', $category->id)
            ->ordered()
            ->pluck('title')
            ->all();

        $this->assertSame(['Second tied', 'First tied'], $ordered);
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_rich_text_is_sanitised_on_save_and_display(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.knowledge-base.articles.store'), [
            'title' => 'Safety check',
            'summary' => null,
            'body' => '<p>Safe <strong>text</strong></p><script>alert(1)</script>',
            'keywords' => null,
            'service' => 'apes-cic',
            'knowledge_base_category_id' => '',
        ])->assertRedirect();

        $article = KnowledgeBaseArticle::query()->where('title', 'Safety check')->firstOrFail();
        $stored = $article->getRawOriginal('body');
        $this->assertStringContainsString('<strong>text</strong>', $stored);
        $this->assertStringNotContainsString('<script', $stored);

        $page = $this->actingAs($admin)->get(route('admin.knowledge-base.articles.edit', $article))->assertOk();
        $page->assertSee('Safe', false)->assertSee('text</strong>', false);
        $this->assertStringNotContainsString('alert(1)', (string) $page->getContent());
    }
}