<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Embed\EmbedSessionToken;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Recruitment\Models\RecruitmentRoleQuestion;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Forms hub WCAG 2.2 AA structure (#1000).
 */
class FormsAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_list_page_has_table_headers_and_labelled_filters(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-forms-hub', $html);
        $this->assertStringContainsString('data-forms-filters', $html);
        $this->assertStringContainsString('for="forms-q"', $html);
        $this->assertStringContainsString('<th scope="col">', $html);
        $this->assertStringContainsString('id="forms-results-heading"', $html);
    }

    public function test_list_create_and_embedding_controls_are_labelled(): void
    {
        $list = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(__('admin.forms.new_form'), $list);
        $this->assertStringContainsString('aria-label="'.__('admin.forms.filters.type_chips').'"', $list);
        $this->assertStringContainsString('data-forms-type-chips', $list);

        $wizard = $this->actingAs($this->admin)
            ->get(route('admin.forms.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<legend>'.__('admin.forms.create.step_type').'</legend>', $wizard);
        $this->assertStringContainsString('name="type"', $wizard);

        $embedding = $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'tickets.open-a-ticket', 'tab' => 'embedding']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('for="allowed-origins"', $embedding);
        $this->assertStringContainsString('id="allowed-origins-help"', $embedding);
        $this->assertStringNotContainsString('name="embedding_enabled"', $embedding);
        $this->assertStringContainsString('id="embed-code-heading"', $embedding);
    }

    public function test_show_page_has_subnav_and_section_headings(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'A11y copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'tickets.embed.'.$embed->id))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('aria-label="'.__('admin.forms.tabs.label').'"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('id="form-overview-heading"', $html);
        $this->assertStringContainsString('for="copy-name"', $html);
    }

    public function test_plugin_forms_list_uses_the_content_gutter_and_a_labelled_table(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.plugins.forms.index', 'recruitment'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('class="sg-content"', $html);
        $this->assertStringContainsString('data-forms-hub', $html);
        $this->assertStringContainsString('id="plugin-forms-heading"', $html);
        $this->assertStringContainsString('<th scope="col">', $html);
        $this->assertStringContainsString('data-create-volunteer-form', $html);
        $this->assertStringContainsString('id="create-volunteer-form-heading"', $html);
        $this->assertDoesNotMatchRegularExpression('/overflow(?:-x|-y)?:\s*(auto|scroll)/i', $html);
        $this->assertDoesNotMatchRegularExpression('/max-width:\s*(40rem|70rem)/i', $html);
    }

    public function test_volunteer_create_and_overview_controls_are_labelled(): void
    {
        $role = RecruitmentRole::factory()->open()->category('volunteer')->create([
            'title' => 'Accessibility volunteer',
        ]);

        $list = $this->actingAs($this->admin)
            ->get(route('admin.plugins.forms.index', 'recruitment'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('for="volunteer-form-name"', $list);
        $this->assertStringContainsString('for="volunteer-form-role"', $list);
        $this->assertStringContainsString('class="muted"', $list);
        $this->assertStringContainsString(e(__('admin.forms.volunteer.create_help')), $list);
        $this->assertStringContainsString(e(__('admin.forms.volunteer.role_placeholder')), $list);
        $this->assertStringContainsString('class="stacked-form"', $list);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.recruitment.store'), [
                'name' => 'Accessible volunteer form',
                'recruitment_role_id' => $role->id,
            ])
            ->assertRedirect();

        $form = RecruitmentForm::query()->where('name', 'Accessible volunteer form')->firstOrFail();

        $overview = $this->actingAs($this->admin)
            ->get(route('admin.forms.show', $form->registryKey()))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('class="sg-content"', $overview);
        $this->assertStringContainsString('id="form-overview-heading"', $overview);
        $this->assertStringContainsString('id="recruitment-form-manage-heading"', $overview);
        $this->assertStringContainsString(e(__('admin.forms.volunteer.manage_help')), $overview);
        $this->assertStringContainsString('class="muted"', $overview);
        $this->assertStringContainsString(e(__('admin.forms.volunteer.publish')), $overview);
        $this->assertDoesNotMatchRegularExpression('/overflow(?:-x|-y)?:\s*(auto|scroll)/i', $overview);
    }

    public function test_recruitment_embed_is_full_width_with_labels_and_help(): void
    {
        $role = RecruitmentRole::factory()->open()->category('volunteer')->create([
            'title' => 'Embed accessibility volunteer',
        ]);
        $question = $role->questions()->create([
            'label' => 'When can you help?',
            'help_text' => 'A day of the week is enough.',
            'answer_type' => RecruitmentRoleQuestion::TYPE_SHORT,
            'required' => true,
            'position' => 1,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.recruitment.store'), [
                'name' => 'Embed accessibility form',
                'recruitment_role_id' => $role->id,
            ])
            ->assertRedirect();

        $form = RecruitmentForm::query()->where('name', 'Embed accessibility form')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.forms.recruitment.publish', $form->registryKey()))
            ->assertRedirect();

        $origin = 'https://www.apes.org.uk';
        $this->actingAs($this->admin)
            ->put(route('admin.forms.embedding.update', $form->registryKey()), [
                'embedding_enabled' => '1',
                'allowed_origins' => $origin,
            ])
            ->assertRedirect();

        $form->refresh();
        $token = EmbedSessionToken::mint($form, $origin);
        $this->app['auth']->logout();

        $html = $this->withHeader('Origin', $origin)
            ->get(route('embed.forms.show', [
                'publicKey' => $form->public_key,
                'token' => $token,
                'parent_origin' => $origin,
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-recruitment-embed', $html);
        $this->assertStringContainsString('sg-embed-ticket__main sg-content', $html);
        $this->assertStringContainsString('class="stacked-form"', $html);
        $this->assertStringContainsString('for="statement"', $html);
        $this->assertStringContainsString('for="answer_'.$question->id.'"', $html);
        $this->assertStringContainsString('id="answer_'.$question->id.'_help"', $html);
        $this->assertStringContainsString('class="muted"', $html);
        $this->assertStringContainsString('A day of the week is enough.', $html);
        $this->assertStringContainsString('<h1>', $html);
        $this->assertStringContainsString('ResizeObserver', $html);
        $this->assertDoesNotMatchRegularExpression('/max-width:\s*40rem/i', $html);
        $this->assertDoesNotMatchRegularExpression('/overflow(?:-x|-y)?:\s*(auto|scroll)/i', $html);
    }
}
