<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Forms\DefaultFormInstaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\Models\RecruitmentRole;

/**
 * Create, publish, pause and resume volunteer forms on the shared Forms hub (#1102).
 */
class AdminFormRecruitmentFormController extends Controller
{
    public function __construct(
        private readonly FormHubAudit $formAudit,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'recruitment_role_id' => [
                'required',
                'integer',
                Rule::exists('recruitment_roles', 'id')->where(static function ($query): void {
                    $query->where('status', RecruitmentRole::STATUS_OPEN)
                        ->where('category', 'volunteer');
                }),
            ],
        ], [
            'recruitment_role_id.exists' => __('admin.forms.volunteer.not_open'),
        ]);

        $form = RecruitmentForm::query()->create([
            'name' => $validated['name'],
            'kind' => RecruitmentForm::KIND_VOLUNTEER,
            'public_key' => RecruitmentForm::newPublicKey(),
            'signing_secret' => RecruitmentForm::newSigningSecret(),
            'status' => RecruitmentForm::STATUS_DRAFT,
            'embedding_enabled' => false,
            'allowed_origins' => [],
            'honeypot_enabled' => true,
            'min_fill_enabled' => true,
            'recruitment_role_id' => (int) $validated['recruitment_role_id'],
            'created_by' => $request->user()->id,
        ]);

        $this->formAudit->record('admin.forms.recruitment_form_created', $request->user(), [
            'form_key' => $form->registryKey(),
            'recruitment_form_id' => $form->id,
            'recruitment_role_id' => $form->recruitment_role_id,
            'name' => $form->name,
        ]);

        return redirect()
            ->route('admin.forms.show', $form->registryKey())
            ->with('status', __('admin.forms.volunteer.created', ['name' => $form->name]));
    }

    public function publish(Request $request, string $form): RedirectResponse
    {
        $record = $this->requireForm($form);
        abort_unless($record->status === RecruitmentForm::STATUS_DRAFT, 404);

        $role = $record->recruitmentRole;
        if ($role === null || ! $role->isOpen() || $role->category !== 'volunteer') {
            return back()->withErrors([
                'recruitment_role_id' => __('admin.forms.volunteer.not_open'),
            ]);
        }

        $alreadyLive = RecruitmentForm::query()
            ->where('recruitment_role_id', $role->id)
            ->where('status', RecruitmentForm::STATUS_LIVE)
            ->whereKeyNot($record->id)
            ->exists();
        if ($alreadyLive) {
            return back()->withErrors([
                'recruitment_role_id' => __('admin.forms.volunteer.already_live'),
            ]);
        }

        $before = $record->status;
        $record->forceFill(['status' => RecruitmentForm::STATUS_LIVE])->save();

        $this->formAudit->record('admin.forms.recruitment_form_published', $request->user(), [
            'form_key' => $record->registryKey(),
            'recruitment_form_id' => $record->id,
            'recruitment_role_id' => $record->recruitment_role_id,
            'before_status' => $before,
            'status' => $record->status,
        ]);

        return redirect()
            ->route('admin.forms.show', $record->registryKey())
            ->with('status', __('admin.forms.volunteer.published', ['name' => $record->name]));
    }

    public function pause(Request $request, string $form): RedirectResponse
    {
        $record = $this->requireForm($form);
        abort_unless(in_array($record->status, [
            RecruitmentForm::STATUS_LIVE,
            RecruitmentForm::STATUS_PAUSED,
        ], true), 404);

        $before = $record->status;
        $next = $record->status === RecruitmentForm::STATUS_LIVE
            ? RecruitmentForm::STATUS_PAUSED
            : RecruitmentForm::STATUS_LIVE;

        if ($next === RecruitmentForm::STATUS_LIVE) {
            $role = $record->recruitmentRole;
            $isDefault = app(DefaultFormInstaller::class)->isDefaultKey($form);
            if (! $isDefault && ($role === null || ! $role->isOpen() || $role->category !== 'volunteer')) {
                return back()->withErrors([
                    'recruitment_role_id' => __('admin.forms.volunteer.not_open'),
                ]);
            }
        }

        $record->forceFill(['status' => $next])->save();
        $live = $record->status === RecruitmentForm::STATUS_LIVE;

        $this->formAudit->record(
            $live ? 'admin.forms.recruitment_form_resumed' : 'admin.forms.recruitment_form_paused',
            $request->user(),
            [
                'form_key' => $record->registryKey(),
                'recruitment_form_id' => $record->id,
                'before_status' => $before,
                'status' => $record->status,
            ],
        );

        return redirect()
            ->route('admin.forms.show', $record->registryKey())
            ->with('status', __($live
                ? 'admin.forms.volunteer.resumed'
                : 'admin.forms.volunteer.paused', ['name' => $record->name]));
    }

    private function requireForm(string $formKey): RecruitmentForm
    {
        abort_unless(str_starts_with($formKey, 'recruitment.form.'), 404);
        $id = (int) substr($formKey, strlen('recruitment.form.'));

        return RecruitmentForm::query()->findOrFail($id);
    }
}
