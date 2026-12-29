<?php

namespace Tests\Feature\KnowledgeBase;

use App\Core\Accounts\User;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class KnowledgeBaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    protected function admin(): User
    {
        return User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    protected function staff(): User
    {
        return User::factory()->accessLevel(User::ROLE_STAFF)->create();
    }

    protected function installation(): ModuleInstallation
    {
        return ModuleInstallation::query()
            ->where('sub_core_key', 'apes-cic')
            ->where('module_key', 'knowledge-base')
            ->firstOrFail();
    }
}
