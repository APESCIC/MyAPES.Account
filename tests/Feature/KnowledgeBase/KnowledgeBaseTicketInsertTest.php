<?php

namespace Tests\Feature\KnowledgeBase;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\Tickets\Models\SupportTicket;

class KnowledgeBaseTicketInsertTest extends KnowledgeBaseTestCase
{
    public function test_staff_search_returns_only_published_articles_with_public_urls(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $published = KnowledgeBaseArticle::factory()->published()->create(['title' => 'Password reset guide']);
        KnowledgeBaseArticle::factory()->create(['title' => 'Password reset draft']);

        $this->actingAs($staff)
            ->getJson(route('knowledge-base.staff.articles.search', ['q' => 'Password']))
            ->assertOk()
            ->assertJsonPath('articles.0.title', 'Password reset guide')
            ->assertJsonPath('articles.0.url', route('help-centre.articles.show', $published->slug))
            ->assertJsonMissing(['title' => 'Password reset draft']);
    }

    public function test_insert_article_tools_appear_on_staff_ticket_reply(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $owner = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();
        $ticket = SupportTicket::query()->create([
            'sub_core_key' => 'apes-cic',
            'user_id' => $owner->id,
            'service_area' => 'it_systems',
            'subject' => 'Cannot sign in',
            'priority' => 'medium',
            'status' => 'open',
            'description' => '<p>Help</p>',
        ]);
        KnowledgeBaseArticle::factory()->published()->create(['title' => 'Sign in help']);

        $this->actingAs($staff)
            ->get(route('apes-cic.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('data-kb-insert-article', false)
            ->assertSee(__('knowledge_base::ui.staff.insert_article'), false);
    }
}