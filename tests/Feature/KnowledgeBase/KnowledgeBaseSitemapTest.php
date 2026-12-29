<?php

namespace Tests\Feature\KnowledgeBase;

use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Cache;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;

class KnowledgeBaseSitemapTest extends KnowledgeBaseTestCase
{
    public function test_sitemap_lists_help_centre_urls_when_the_plugin_is_enabled(): void
    {
        Cache::forget(SitemapController::CACHE_KEY);

        $article = KnowledgeBaseArticle::factory()->published()->create();

        $body = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString(route('help-centre.index'), $body);
        $this->assertStringContainsString(route('help-centre.articles.show', $article->slug), $body);
    }

}