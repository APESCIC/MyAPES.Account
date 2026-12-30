<?php

namespace Tests\Feature\LiveChat;

use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\LiveChat\Models\LiveChatConversation;

class LiveChatKnowledgeBaseTest extends LiveChatTestCase
{
    public function test_the_widget_suggests_up_to_three_published_articles_before_a_chat_starts(): void
    {
        $this->saveSettings();
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Reset your password']);
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Open a ticket']);
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Book an appointment']);
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Fourth published article']);
        KnowledgeBaseArticle::factory()->create(['title' => 'Draft article stays hidden']);
        KnowledgeBaseArticle::factory()->archived()->create(['title' => 'Archived article stays hidden']);

        $page = $this->get('/embed/chat')->assertOk();
        $page->assertSee(__('live_chat::ui.embed.suggestions'), false);
        $page->assertDontSee('Draft article stays hidden', false);
        $page->assertDontSee('Archived article stays hidden', false);

        $shown = collect([
            'Reset your password',
            'Open a ticket',
            'Book an appointment',
            'Fourth published article',
        ])->filter(fn (string $title): bool => str_contains($page->getContent(), $title));

        $this->assertCount(3, $shown);
    }

    public function test_an_agent_can_insert_a_published_article_into_a_chat_reply(): void
    {
        $this->saveSettings();
        $staff = $this->staff();
        $article = KnowledgeBaseArticle::factory()->published()->create([
            'title' => 'Reset your password',
        ]);

        $this->postJson('/embed/chat/conversations', [
            'message' => 'I cannot sign in.',
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();
        $conversation = LiveChatConversation::query()->firstOrFail();

        $this->actingAs($staff)
            ->get(route('live-chat.show', $conversation))
            ->assertOk()
            ->assertSee('Reset your password', false)
            ->assertSee(__('live_chat::ui.console.insert_article'), false);

        $this->actingAs($staff)
            ->from(route('live-chat.show', $conversation))
            ->post(route('live-chat.insert-article', $conversation), [
                'slug' => $article->slug,
            ])
            ->assertRedirect(route('live-chat.show', $conversation))
            ->assertSessionHasInput('message');

        $this->actingAs($staff)
            ->followingRedirects()
            ->post(route('live-chat.insert-article', $conversation), [
                'slug' => $article->slug,
            ])
            ->assertOk()
            ->assertSee($article->title, false)
            ->assertSee(route('help-centre.articles.show', $article->slug), false);
    }

    public function test_only_published_articles_are_shown_or_inserted(): void
    {
        $this->saveSettings();
        $staff = $this->staff();
        $draft = KnowledgeBaseArticle::factory()->create(['title' => 'Draft only']);
        $archived = KnowledgeBaseArticle::factory()->archived()->create(['title' => 'Archived only']);
        $published = KnowledgeBaseArticle::factory()->published()->create(['title' => 'Published only']);

        $this->get('/embed/chat')
            ->assertOk()
            ->assertSee('Published only', false)
            ->assertDontSee('Draft only', false)
            ->assertDontSee('Archived only', false);

        $this->postJson('/embed/chat/conversations', [
            'message' => 'Hello.',
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();
        $conversation = LiveChatConversation::query()->firstOrFail();

        $this->actingAs($staff)
            ->post(route('live-chat.insert-article', $conversation), ['slug' => $draft->slug])
            ->assertNotFound();
        $this->actingAs($staff)
            ->post(route('live-chat.insert-article', $conversation), ['slug' => $archived->slug])
            ->assertNotFound();
        $this->actingAs($staff)
            ->post(route('live-chat.insert-article', $conversation), ['slug' => $published->slug])
            ->assertRedirect(route('live-chat.show', $conversation));
    }
}
