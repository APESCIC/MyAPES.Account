<?php

namespace Tests\Feature\KnowledgeBase;

use App\Core\Accounts\AuditLog;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;

class KnowledgeBaseSuggestionsTest extends KnowledgeBaseTestCase
{
    public function test_suggestions_return_up_to_three_published_articles_only(): void
    {
        foreach (['One', 'Two', 'Three', 'Four'] as $index => $word) {
            KnowledgeBaseArticle::factory()->published()->create([
                'title' => "Sign in {$word}",
                'sort_order' => $index,
            ]);
        }
        KnowledgeBaseArticle::factory()->create(['title' => 'Sign in draft']);

        $this->postJson(route('help-centre.suggest'), ['q' => 'Sign in'])
            ->assertOk()
            ->assertJsonCount(3, 'articles')
            ->assertJsonMissing(['title' => 'Sign in draft']);
    }

    public function test_suggestions_are_not_written_to_the_audit_log(): void
    {
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Volunteer handbook']);

        $before = AuditLog::query()->count();

        $this->postJson(route('help-centre.suggest'), ['q' => 'Volunteer'])->assertOk();

        $this->assertSame($before, AuditLog::query()->count());
    }

    public function test_open_ticket_form_exposes_subject_suggestion_hooks(): void
    {
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Account access']);

        $this->get(route('tickets.public.index'))
            ->assertOk()
            ->assertSee('data-kb-subject-suggest', false)
            ->assertSee(route('help-centre.suggest'), false);
    }
}