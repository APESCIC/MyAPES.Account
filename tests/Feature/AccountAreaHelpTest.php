<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccountAreaHelpTest extends TestCase
{
    public function test_public_help_matches_the_account_area(): void
    {
        $this->get(route('help'))
            ->assertOk()
            ->assertSee(__('help.account_settings.account'), false)
            ->assertSee(__('help.account_settings.requests'), false)
            ->assertSee(__('help.account_settings.consents'), false)
            ->assertSee(__('help.account_settings.download'), false)
            ->assertSee(__('help.account_settings.privacy'), false);
    }

    public function test_content_width_uses_the_page_gutter_and_wrapping_tabs(): void
    {
        $workspace = file_get_contents(resource_path('css/workspace.css'));
        $app = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($workspace);
        $this->assertIsString($app);
        $this->assertStringContainsString('--sg-content-gutter: 1rem', $workspace);
        $this->assertStringContainsString('--sg-content-gutter: 1.5rem', $workspace);
        $this->assertStringContainsString('flex-wrap: wrap', $app);
    }
}
