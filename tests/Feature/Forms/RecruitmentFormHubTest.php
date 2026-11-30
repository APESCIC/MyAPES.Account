<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Recruitment\Models\RecruitmentRoleQuestion;
use Tests\TestCase;

/**
 * Recruitment questions on the Forms hub (#996).
 */
class RecruitmentFormHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_job_application_page_lists_open_vacancy_questions(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $role = RecruitmentRole::query()->create([
            'title' => 'Volunteer mentor',
            'category' => 'volunteer',
            'status' => RecruitmentRole::STATUS_OPEN,
            'description' => 'Help students.',
        ]);

        $role->questions()->create([
            'label' => 'Why do you want to mentor?',
            'answer_type' => RecruitmentRoleQuestion::TYPE_SHORT,
            'required' => true,
            'position' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.forms.show', ['form' => 'recruitment.job-application', 'tab' => 'fields']))
            ->assertOk()
            ->assertSeeText('Volunteer mentor')
            ->assertSeeText('Why do you want to mentor?')
            ->assertSee('href="'.route('apes-cic.recruitment.show', $role).'"', false);
    }
}