<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\CustomForm;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubAuthorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\TicketServiceConfiguration;

/**
 * Three-step form create wizard (#1151).
 */
class AdminFormCreateController extends Controller
{
    /** @var list<string> */
    private const CREATABLE = [
        FormDefinition::TYPE_TICKET,
        FormDefinition::TYPE_BOOKINGS,
        FormDefinition::TYPE_RECRUITMENT,
        FormDefinition::TYPE_CUSTOM,
    ];

    public function __construct(
        private readonly FormHubAuthorization $formsAccess,
        private readonly FormHubAudit $formAudit,
        private readonly FormRegistry $registry,
    ) {}

    public function create(Request $request, TicketServiceConfiguration $ticketServices): View
    {
        abort_unless($this->formsAccess->canAccess($request->user()), 403);

        $step = (int) $request->query('step', 1);
        $type = (string) $request->query('type', '');
        $start = (string) $request->query('start', '');
        $source = (string) $request->query('source', '');

        if ($step >= 2 && ! in_array($type, self::CREATABLE, true)) {
            $step = 1;
        }
        if ($step >= 3 && ! in_array($start, ['default', 'copy', 'blank'], true)) {
            $step = 2;
        }
        $step = max(1, min(3, $step));

        return view('admin.forms.create', [
            'step' => $step,
            'type' => $type,
            'start' => $start,
            'source' => $source,
            'types' => self::CREATABLE,
            'sources' => $this->sourcesFor($type),
            'defaultSource' => $this->defaultSource($type),
            'ticketServices' => $this->ticketServiceOptions($ticketServices),
            'volunteerRoles' => RecruitmentRole::query()->open()->where('category', 'volunteer')->orderBy('title')->get(),
        ]);
    }

    public function storeType(Request $request): RedirectResponse
    {
        abort_unless($this->formsAccess->canAccess($request->user()), 403);

        $type = (string) $request->input('type', '');
        if ($type === FormDefinition::TYPE_SYSTEM) {
            throw ValidationException::withMessages([
                'type' => __('admin.forms.create.errors.system'),
            ]);
        }

        $request->validate([
            'type' => ['required', Rule::in(self::CREATABLE)],
        ], [
            'type.required' => __('admin.forms.create.errors.type'),
            'type.in' => __('admin.forms.create.errors.type'),
        ]);

        return redirect()->route('admin.forms.create', [
            'step' => 2,
            'type' => $type,
        ]);
    }

    public function storeStart(Request $request): RedirectResponse
    {
        abort_unless($this->formsAccess->canAccess($request->user()), 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(self::CREATABLE)],
            'start' => ['required', Rule::in(['default', 'copy', 'blank'])],
            'source' => ['nullable', 'string', 'max:80'],
        ], [
            'type.required' => __('admin.forms.create.errors.type'),
            'type.in' => __('admin.forms.create.errors.type'),
            'start.required' => __('admin.forms.create.errors.start'),
            'start.in' => __('admin.forms.create.errors.start'),
        ]);

        $source = '';
        if ($validated['start'] === 'default') {
            $source = $this->defaultSource($validated['type']);
        } elseif ($validated['start'] === 'copy') {
            $source = trim((string) ($validated['source'] ?? ''));
            if ($source === '' || ! $this->sourceMatches($validated['type'], $source)) {
                throw ValidationException::withMessages([
                    'source' => __('admin.forms.create.errors.source'),
                ]);
            }
        }

        return redirect()->route('admin.forms.create', array_filter([
            'step' => 3,
            'type' => $validated['type'],
            'start' => $validated['start'],
            'source' => $source !== '' ? $source : null,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->formsAccess->canAccess($request->user()), 403);

        $type = (string) $request->input('type', '');
        if ($type === FormDefinition::TYPE_SYSTEM) {
            throw ValidationException::withMessages([
                'type' => __('admin.forms.create.errors.system'),
            ]);
        }

        $rules = [
            'type' => ['required', Rule::in(self::CREATABLE)],
            'start' => ['required', Rule::in(['default', 'copy', 'blank'])],
            'source' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:120'],
            'confirmation_text' => ['nullable', 'string', 'max:2000'],
            'service' => ['nullable', 'string', 'max:120'],
        ];
        if ($type === FormDefinition::TYPE_TICKET) {
            $rules['enabled_services'] = ['required', 'array', 'min:1'];
            $rules['enabled_services.*'] = ['string', Rule::in(TicketEmbedForm::DEFAULT_SERVICES)];
        }
        if ($type === FormDefinition::TYPE_RECRUITMENT) {
            $rules['recruitment_role_id'] = [
                'nullable',
                'integer',
                Rule::exists('recruitment_roles', 'id')->where(static function ($query): void {
                    $query->where('status', RecruitmentRole::STATUS_OPEN)->where('category', 'volunteer');
                }),
            ];
        }

        $validated = $request->validate($rules, [
            'type.required' => __('admin.forms.create.errors.type'),
            'type.in' => __('admin.forms.create.errors.type'),
            'name.required' => __('validation.required', ['attribute' => __('admin.forms.create.name')]),
            'enabled_services.required' => __('validation.required', ['attribute' => __('admin.forms.create.services')]),
            'enabled_services.min' => __('validation.required', ['attribute' => __('admin.forms.create.services')]),
        ]);

        $key = match ($validated['type']) {
            FormDefinition::TYPE_TICKET => $this->createTicket($request, $validated),
            FormDefinition::TYPE_RECRUITMENT => $this->createRecruitment($request, $validated),
            default => $this->createCustom($request, $validated),
        };

        $this->formAudit->record('admin.forms.wizard_created', $request->user(), [
            'form_key' => $key,
            'type' => $validated['type'],
            'start' => $validated['start'],
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('admin.forms.show', $key)
            ->with('status', __('admin.forms.create.created', ['name' => $validated['name']]));
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createTicket(Request $request, array $validated): string
    {
        $source = $this->ticketSource((string) ($validated['source'] ?? ''));
        $copy = TicketEmbedForm::query()->create([
            'name' => $validated['name'],
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => false,
            'status' => TicketEmbedForm::STATUS_DRAFT,
            'enabled_services' => array_values(array_unique($validated['enabled_services'])),
            'allowed_origins' => $source?->allowed_origins ?? $this->defaultOrigins(),
            'confirmation_text' => $validated['confirmation_text'] ?? $source?->confirmation_text,
            'created_by' => $request->user()->id,
        ]);

        return 'tickets.embed.'.$copy->id;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createRecruitment(Request $request, array $validated): string
    {
        $source = $this->recruitmentSource((string) ($validated['source'] ?? ''));
        $form = RecruitmentForm::query()->create([
            'name' => $validated['name'],
            'kind' => RecruitmentForm::KIND_VOLUNTEER,
            'public_key' => RecruitmentForm::newPublicKey(),
            'signing_secret' => RecruitmentForm::newSigningSecret(),
            'status' => RecruitmentForm::STATUS_DRAFT,
            'embedding_enabled' => true,
            'allowed_origins' => $source?->allowed_origins ?? [],
            'honeypot_enabled' => $source?->honeypot_enabled ?? true,
            'min_fill_enabled' => $source?->min_fill_enabled ?? true,
            'consent_text' => $source?->consent_text,
            'confirmation_text' => $validated['confirmation_text'] ?? $source?->confirmation_text,
            'recruitment_role_id' => $validated['recruitment_role_id'] ?? $source?->recruitment_role_id,
            'created_by' => $request->user()->id,
        ]);

        return $form->registryKey();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createCustom(Request $request, array $validated): string
    {
        $source = $this->customSource((string) ($validated['source'] ?? ''));
        $form = CustomForm::query()->create([
            'name' => $validated['name'],
            'form_type' => $validated['type'] === FormDefinition::TYPE_BOOKINGS
                ? CustomForm::TYPE_BOOKINGS
                : CustomForm::TYPE_CUSTOM,
            'service' => $validated['service'] ?? $source?->service,
            'status' => CustomForm::STATUS_DRAFT,
            'is_default' => false,
            'public_key' => CustomForm::newPublicKey(),
            'allowed_origins' => $source?->allowed_origins ?? [],
            'confirmation_text' => $validated['confirmation_text'] ?? $source?->confirmation_text,
            'consent_text' => $source?->consent_text,
            'created_by' => $request->user()->id,
        ]);
        foreach ($source?->fields ?? [] as $field) {
            $form->fields()->create($field->only([
                'type', 'label', 'name', 'help_text', 'required', 'options', 'sort_order',
            ]));
        }

        return 'custom.form.'.$form->id;
    }

    /**
     * @return list<FormDefinition>
     */
    private function sourcesFor(string $type): array
    {
        if (! in_array($type, self::CREATABLE, true)) {
            return [];
        }

        return array_values(array_filter(
            $this->registry->all(),
            static fn (FormDefinition $form): bool => $form->type === $type,
        ));
    }

    private function defaultSource(string $type): string
    {
        return match ($type) {
            FormDefinition::TYPE_TICKET => 'tickets.open-a-ticket',
            FormDefinition::TYPE_BOOKINGS => 'core.bookings',
            FormDefinition::TYPE_CUSTOM => 'custom.contact-us',
            FormDefinition::TYPE_RECRUITMENT => $this->defaultRecruitmentKey(),
            default => '',
        };
    }

    private function defaultRecruitmentKey(): string
    {
        foreach ($this->registry->all() as $form) {
            if ($form->type === FormDefinition::TYPE_RECRUITMENT && $form->isDefault) {
                return $form->key;
            }
        }

        return '';
    }

    private function sourceMatches(string $type, string $source): bool
    {
        $form = $this->registry->find($source);

        return $form !== null && $form->type === $type;
    }

    private function ticketSource(string $source): ?TicketEmbedForm
    {
        if ($source === 'tickets.open-a-ticket') {
            return TicketEmbedForm::openTicketEmbed();
        }

        if (! str_starts_with($source, 'tickets.embed.')) {
            return null;
        }

        return TicketEmbedForm::query()->find((int) substr($source, strlen('tickets.embed.')));
    }

    private function recruitmentSource(string $source): ?RecruitmentForm
    {
        if (! str_starts_with($source, 'recruitment.form.')) {
            return null;
        }

        return RecruitmentForm::query()->find((int) substr($source, strlen('recruitment.form.')));
    }

    private function customSource(string $source): ?CustomForm
    {
        if ($source === 'custom.contact-us') {
            return CustomForm::query()->where('is_default', true)->orderBy('id')->first();
        }
        if (! str_starts_with($source, 'custom.form.')) {
            return null;
        }

        return CustomForm::query()->find((int) substr($source, strlen('custom.form.')));
    }

    /**
     * @return array<string, string>
     */
    private function ticketServiceOptions(TicketServiceConfiguration $ticketServices): array
    {
        $out = [];
        foreach (TicketEmbedForm::DEFAULT_SERVICES as $key) {
            try {
                $out[$key] = $ticketServices->for($key)->serviceName;
            } catch (\Throwable) {
                $out[$key] = $key;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function defaultOrigins(): array
    {
        $app = rtrim((string) config('app.url'), '/');

        return array_values(array_unique(array_filter([
            $app,
            'https://myapes-account.test',
            'http://myapes-account.test',
            'https://www.apes.org.uk',
            'https://apes.org.uk',
        ])));
    }
}
