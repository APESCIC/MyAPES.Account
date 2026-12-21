<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use App\Core\Embed\Contracts\EmbedFormLocator;
use App\Core\Embed\Contracts\EmbedFormRepository;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Embed\EmbedSubmitToken;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Recruitment\Models\RecruitmentRoleQuestion;
use Tests\TestCase;

/**
 * Volunteer application forms on the shared Forms hub (#1102).
 */
class RecruitmentVolunteerFormTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'https://www.apes.org.uk';

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);
    }

    public function test_a_volunteer_form_can_be_drafted_published_and_submitted_on_the_public_page(): void
    {
        $role = $this->openVolunteerRole();
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.plugins.forms.index', 'recruitment'))
            ->assertOk()
            ->assertSee('data-create-volunteer-form', false)
            ->assertSeeText($role->title);

        $this->actingAs($admin)
            ->get(route('admin.forms.index', ['type' => 'recruitment']))
            ->assertOk()
            ->assertSee('data-create-volunteer-form', false);

        $this->actingAs($admin)
            ->post(route('admin.forms.recruitment.store'), [
                'name' => 'Weekend dog walking',
                'recruitment_role_id' => $role->id,
            ])
            ->assertRedirect();

        $form = RecruitmentForm::query()->where('name', 'Weekend dog walking')->firstOrFail();
        $this->assertSame(RecruitmentForm::STATUS_DRAFT, $form->status);
        $this->assertSame('volunteer', $form->kind);
        $this->assertStringStartsWith('ref_', $form->public_key);
        $this->assertFalse($form->embeddingIsEnabled());

        $definition = app(FormRegistry::class)->find($form->registryKey());
        $this->assertNotNull($definition);
        $this->assertSame(FormDefinition::STATUS_DRAFT, $definition->status);
        $this->assertTrue($definition->embeddable);
        $this->assertSame('recruitment', $definition->ownerPlugin);
        $this->assertSame('apes-cic', $definition->ownerModule);
        $this->assertNull($definition->publicUrl);
        $this->assertNotNull(app(FormRegistry::class)->find('recruitment.job-application'));

        $created = AuditLog::query()->where('event', 'admin.forms.recruitment_form_created')->first();
        $this->assertNotNull($created);
        $this->assertSame('administrator', $created->context['actor_capacity'] ?? null);
        $this->assertSame($form->registryKey(), $created->context['form_key'] ?? null);

        $this->actingAs($admin)
            ->get(route('admin.forms.show', $form->registryKey()))
            ->assertOk()
            ->assertSeeText(__('admin.forms.volunteer.publish'));

        $this->actingAs($admin)
            ->post(route('admin.forms.recruitment.publish', $form->registryKey()))
            ->assertRedirect(route('admin.forms.show', $form->registryKey()));

        $form->refresh();
        $this->assertSame(RecruitmentForm::STATUS_LIVE, $form->status);

        $live = app(FormRegistry::class)->find($form->registryKey());
        $this->assertSame(FormDefinition::STATUS_LIVE, $live?->status);
        $this->assertSame(route('recruitment.show', $role), $live?->publicUrl);

        $published = AuditLog::query()->where('event', 'admin.forms.recruitment_form_published')->first();
        $this->assertNotNull($published);
        $this->assertSame('administrator', $published->context['actor_capacity'] ?? null);

        $this->get(route('recruitment.show', $role))
            ->assertOk()
            ->assertSeeText($role->title);

        $this->actingAs($admin)
            ->put(route('admin.forms.privacy.update', $form->registryKey()), [
                'consent_text' => 'I agree that APES CIC may use this application to consider me for the role.',
                'policy_version' => '2026-11',
                'privacy_notice_url' => 'https://myapes-account.test/privacy',
            ])
            ->assertRedirect();

        $privacy = AuditLog::query()->where('event', 'admin.forms.privacy_updated')->latest('id')->first();
        $this->assertNotNull($privacy);
        $this->assertSame($form->registryKey(), $privacy->context['form_key'] ?? null);
        $this->assertSame('2026-11', $privacy->context['after']['policy_version'] ?? null);

        $applicant = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();

        $this->actingAs($applicant)
            ->get(route('recruitment.show', $role))
            ->assertOk()
            ->assertSee('id="registration_consent"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);

        $this->actingAs($applicant)
            ->from(route('recruitment.show', $role))
            ->post(route('recruitment.apply', $role), [
                'statement' => 'I would like to help walk the dogs.',
                'answers' => [$role->questions->first()->id => 'Saturdays'],
            ])
            ->assertSessionHasErrors('registration_consent');

        $this->assertSame(0, RecruitmentApplication::query()->count());

        $this->actingAs($applicant)
            ->post(route('recruitment.apply', $role), [
                'statement' => 'I would like to help walk the dogs.',
                'answers' => [$role->questions->first()->id => 'Saturdays'],
                'registration_consent' => '1',
            ])
            ->assertRedirect();

        $application = RecruitmentApplication::query()->where('user_id', $applicant->id)->firstOrFail();
        $this->assertSame($form->id, $application->recruitment_form_id);
        $this->assertSame('I would like to help walk the dogs.', $application->statement);

        $consent = AuditLog::query()
            ->where('event', 'recruitment.application.consent_recorded')
            ->where('auditable_id', $application->id)
            ->first();
        $this->assertNotNull($consent);
        $this->assertSame($form->registryKey(), $consent->context['form_key'] ?? null);
        $this->assertSame('2026-11', $consent->context['policy_version'] ?? null);
    }

    public function test_a_live_volunteer_form_can_be_embedded_and_pause_stops_it(): void
    {
        $role = $this->openVolunteerRole();
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $question = $role->questions->first();

        $this->actingAs($admin)
            ->post(route('admin.forms.recruitment.store'), [
                'name' => 'Kennel volunteer',
                'recruitment_role_id' => $role->id,
            ])
            ->assertRedirect();

        $form = RecruitmentForm::query()->where('name', 'Kennel volunteer')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.forms.recruitment.publish', $form->registryKey()))
            ->assertRedirect();

        $this->actingAs($admin)
            ->put(route('admin.forms.embedding.update', $form->registryKey()), [
                'embedding_enabled' => '1',
                'allowed_origins' => self::ORIGIN,
            ])
            ->assertRedirect(route('admin.forms.show', [
                'form' => $form->registryKey(),
                'tab' => 'embedding',
            ]));

        $form->refresh();
        $this->assertTrue($form->acceptsSubmissions());
        $this->assertNotNull(app(EmbedFormLocator::class)->findByPublicKey($form->public_key));
        $this->assertSame(
            $form->id,
            app(EmbedFormRepository::class)->findByFormKey($form->registryKey())?->getEmbedFormId(),
        );

        $this->actingAs($admin)
            ->get(route('admin.forms.show.tab', [
                'form' => $form->registryKey(),
                'tab' => 'embedding',
            ]))
            ->assertOk()
            ->assertSee('data-myapes-form-embed', false)
            ->assertSee('/embed/forms/'.$form->public_key, false);

        $token = EmbedSessionToken::mint($form, self::ORIGIN);
        $this->app['auth']->logout();

        $this->withHeader('Origin', self::ORIGIN)
            ->get(route('embed.forms.show', [
                'publicKey' => $form->public_key,
                'token' => $token,
                'parent_origin' => self::ORIGIN,
            ]))
            ->assertOk()
            ->assertSee('id="registration_consent"', false)
            ->assertSee('APES CIC', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSeeText(__('recruitment::embed.sign_in_to_send'));

        $applicant = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();
        $payload = [
            'statement' => 'I can help in the kennels on Saturdays.',
            'answers' => [$question->id => 'Saturdays'],
            'parent_origin' => self::ORIGIN,
            'embed_token' => EmbedSessionToken::mint($form, self::ORIGIN),
            'embed_submit_token' => EmbedSubmitToken::mint($form, self::ORIGIN),
        ];

        $this->actingAs($applicant)
            ->withHeader('Origin', self::ORIGIN)
            ->post(route('embed.forms.store', $form->public_key), $payload)
            ->assertStatus(422)
            ->assertSee(__('recruitment::public.validation.consent'), false)
            ->assertSee('href="#registration_consent"', false);

        $this->assertSame(0, RecruitmentApplication::query()->count());

        $payload['registration_consent'] = '1';
        $payload['embed_token'] = EmbedSessionToken::mint($form, self::ORIGIN);
        $payload['embed_submit_token'] = EmbedSubmitToken::mint($form, self::ORIGIN);

        $this->actingAs($applicant)
            ->withHeader('Origin', self::ORIGIN)
            ->post(route('embed.forms.store', $form->public_key), $payload)
            ->assertOk()
            ->assertSeeText(__('recruitment::embed.success_heading'));

        $application = RecruitmentApplication::query()->where('user_id', $applicant->id)->firstOrFail();
        $this->assertSame($form->id, $application->recruitment_form_id);
        $this->assertSame('I can help in the kennels on Saturdays.', $application->statement);
        $this->assertSame('Saturdays', $application->answers[0]['answer'] ?? null);

        $consent = AuditLog::query()->where('event', 'recruitment.application.consent_recorded')->first();
        $this->assertNotNull($consent);
        $this->assertSame($form->registryKey(), $consent->context['form_key'] ?? null);

        $this->actingAs($admin)
            ->post(route('admin.forms.recruitment.pause', $form->registryKey()))
            ->assertRedirect();

        $form->refresh();
        $this->assertSame(RecruitmentForm::STATUS_PAUSED, $form->status);
        $this->assertSame(
            FormDefinition::STATUS_PAUSED,
            app(FormRegistry::class)->find($form->registryKey())?->status,
        );

        $paused = AuditLog::query()->where('event', 'admin.forms.recruitment_form_paused')->first();
        $this->assertNotNull($paused);

        $this->withHeader('Origin', self::ORIGIN)
            ->get(route('embed.forms.show', $form->public_key))
            ->assertForbidden()
            ->assertSeeText(__('recruitment::embed.inactive'));
    }

    public function test_core_does_not_import_the_recruitment_forms_extension(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(base_path('app/Core')),
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());
            $this->assertStringNotContainsString('RecruitmentFormsExtension', $contents, $file->getPathname());
            $this->assertStringNotContainsString('use Plugins\\Recruitment\\', $contents, $file->getPathname());
        }

        foreach ([
            'app/Services/Admin/FormHubSettingsService.php',
            'app/Services/Admin/FormHubPresenter.php',
        ] as $relative) {
            $contents = (string) file_get_contents(base_path($relative));
            $this->assertStringNotContainsString('Plugins\\Recruitment', $contents, $relative);
            $this->assertStringNotContainsString('Plugins\\Tickets', $contents, $relative);
        }
    }

    private function openVolunteerRole(): RecruitmentRole
    {
        $role = RecruitmentRole::factory()->open()->category('volunteer')->create([
            'title' => 'Dog walking volunteer',
        ]);

        $role->questions()->create([
            'label' => 'When can you help?',
            'help_text' => 'A day of the week is enough.',
            'answer_type' => RecruitmentRoleQuestion::TYPE_SHORT,
            'required' => true,
            'position' => 1,
        ]);

        return $role->load('questions');
    }
}
