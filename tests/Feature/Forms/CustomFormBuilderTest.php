<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\CustomForm;
use App\Core\Forms\CustomFormField;
use App\Core\Forms\CustomFormSubmission;
use App\Services\Forms\DefaultFormInstaller;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Custom form builder, public submit and CSV export (#1153).
 */
class CustomFormBuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        app(DefaultFormInstaller::class)->install();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_admin_can_add_edit_reorder_remove_and_require_each_field_type(): void
    {
        $form = $this->draftForm();
        $key = 'custom.form.'.$form->id;

        foreach (CustomFormField::TYPES as $index => $type) {
            $this->actingAs($this->admin)
                ->post(route('admin.forms.custom.fields.store', $key), [
                    'type' => $type,
                    'label' => 'Field '.$type,
                    'help_text' => 'Help for '.$type,
                    'options_text' => "Yes\nNo",
                    'required' => $index === 0 ? '1' : '0',
                ])
                ->assertRedirect();
        }

        $this->assertSame(count(CustomFormField::TYPES), $form->fields()->count());
        $first = $form->fields()->orderBy('sort_order')->first();
        $this->assertNotNull($first);
        $this->assertTrue($first->required);

        $this->actingAs($this->admin)
            ->put(route('admin.forms.custom.fields.update', [$key, $first->id]), [
                'type' => CustomFormField::TYPE_SHORT_TEXT,
                'label' => 'Updated name',
                'help_text' => 'Please use your full name',
                'required' => '1',
            ])
            ->assertRedirect();
        $this->assertSame('Updated name', $first->fresh()->label);

        $second = $form->fields()->orderBy('sort_order')->skip(1)->first();
        $this->actingAs($this->admin)
            ->post(route('admin.forms.custom.fields.move', [$key, $second->id]), ['direction' => 'up'])
            ->assertRedirect();
        $this->assertSame($second->id, $form->fields()->orderBy('sort_order')->first()?->id);

        $this->actingAs($this->admin)
            ->delete(route('admin.forms.custom.fields.destroy', [$key, $first->id]))
            ->assertRedirect();
        $this->assertNull($first->fresh());
    }

    public function test_live_preview_shows_the_saved_fields(): void
    {
        $form = $this->draftForm();
        $form->fields()->create([
            'type' => CustomFormField::TYPE_EMAIL,
            'label' => 'Your email address',
            'name' => 'your_email_address',
            'required' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'custom.form.'.$form->id, 'tab' => 'fields']))
            ->assertOk()
            ->assertSeeText(__('admin.forms.custom.preview'))
            ->assertSeeText('Your email address');
    }

    public function test_a_visitor_can_submit_a_live_custom_form_and_required_fields_are_enforced(): void
    {
        $form = $this->liveForm();

        $this->get(route('custom-forms.show', $form->public_key))
            ->assertOk()
            ->assertSeeText('Your name');

        $this->from(route('custom-forms.show', $form->public_key))
            ->post(route('custom-forms.submit', $form->public_key), [])
            ->assertRedirect()
            ->assertSessionHasErrors(['your_name', 'email', 'message']);

        $this->post(route('custom-forms.submit', $form->public_key), [
            'your_name' => 'Sam Taylor',
            'email' => 'sam@example.test',
            'message' => 'Please call me about a visit.',
        ])->assertRedirect(route('custom-forms.show', $form->public_key));

        $this->assertSame(1, CustomFormSubmission::query()->where('custom_form_id', $form->id)->count());
    }

    public function test_submissions_appear_on_the_tab_and_export_as_csv(): void
    {
        $form = $this->liveForm();
        CustomFormSubmission::query()->create([
            'custom_form_id' => $form->id,
            'answers' => [
                'your_name' => 'Sam Taylor',
                'email' => 'sam@example.test',
                'message' => 'Hello from the clinic',
            ],
            'submitter_email' => 'sam@example.test',
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'custom.form.'.$form->id, 'tab' => 'submissions']))
            ->assertOk()
            ->assertSeeText('Hello from the clinic')
            ->assertSeeText(__('admin.forms.custom.export'));

        $csv = $this->actingAs($this->admin)
            ->get(route('admin.forms.custom.export', 'custom.form.'.$form->id))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Sam Taylor', $csv);
        $this->assertStringContainsString('Hello from the clinic', $csv);
    }

    public function test_draft_custom_forms_are_not_public(): void
    {
        $form = $this->draftForm();
        $form->fields()->create([
            'type' => CustomFormField::TYPE_SHORT_TEXT,
            'label' => 'Your name',
            'name' => 'your_name',
            'required' => true,
            'sort_order' => 1,
        ]);

        $this->get(route('custom-forms.show', $form->public_key))->assertNotFound();
        $this->post(route('custom-forms.submit', $form->public_key), [
            'your_name' => 'Sam Taylor',
        ])->assertNotFound();
    }

    private function draftForm(): CustomForm
    {
        return CustomForm::query()->create([
            'name' => 'Clinic enquiry draft',
            'form_type' => CustomForm::TYPE_CUSTOM,
            'status' => CustomForm::STATUS_DRAFT,
            'is_default' => false,
            'public_key' => CustomForm::newPublicKey(),
        ]);
    }

    private function liveForm(): CustomForm
    {
        $form = CustomForm::query()->create([
            'name' => 'Clinic enquiry',
            'form_type' => CustomForm::TYPE_CUSTOM,
            'status' => CustomForm::STATUS_LIVE,
            'is_default' => false,
            'public_key' => CustomForm::newPublicKey(),
            'confirmation_text' => 'Thank you. We will reply soon.',
        ]);
        app(DefaultFormInstaller::class)->install();
        foreach ([
            ['type' => 'short_text', 'label' => 'Your name', 'name' => 'your_name'],
            ['type' => 'email', 'label' => 'Email', 'name' => 'email'],
            ['type' => 'long_message', 'label' => 'Message', 'name' => 'message'],
        ] as $index => $field) {
            $form->fields()->create($field + ['required' => true, 'sort_order' => $index + 1]);
        }

        return $form->fresh(['fields']);
    }
}
