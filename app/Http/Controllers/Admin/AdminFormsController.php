<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\CustomForm;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAuthorization;
use App\Services\Admin\FormHubHistoryService;
use App\Services\Admin\FormHubListService;
use App\Services\Admin\FormHubPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\TicketServiceConfiguration;

/**
 * Admin → Forms hub (#990 / #991).
 */
class AdminFormsController extends Controller
{
    public function __construct(
        private readonly FormHubAuthorization $formsAccess,
        private readonly FormHubListService $list,
    ) {}

    public function index(Request $request, FormRegistry $registry): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:40'],
            'module' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'max:20'],
            'embedding' => ['nullable', 'string', 'in:yes,no,external'],
        ]);

        $forms = $this->list->filtered($registry, $request->user(), $filters);

        return view('admin.forms.index', [
            'forms' => $forms,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'type' => $filters['type'] ?? '',
                'module' => $filters['module'] ?? '',
                'status' => $filters['status'] ?? '',
                'embedding' => $filters['embedding'] ?? '',
            ],
            'types' => FormDefinition::TYPES,
            'statuses' => [
                FormDefinition::STATUS_LIVE,
                FormDefinition::STATUS_PAUSED,
                FormDefinition::STATUS_DRAFT,
            ],
            'modules' => $this->list->ownerLabels($registry),
            'canCreateForm' => $this->formsAccess->canAccess($request->user()),
        ]);
    }

    public function show(
        Request $request,
        FormRegistry $registry,
        FormHubPresenter $presenter,
        FormHubHistoryService $history,
        TicketServiceConfiguration $ticketServices,
        string $form,
        ?string $tab = null,
    ): View|RedirectResponse {
        if (FormHubListService::isHiddenFromHub($form)) {
            return redirect()->route('admin.forms.index');
        }

        $definition = $registry->find($form);
        abort_if($definition === null, 404);

        $requestedTab = $tab ?? $request->query('tab');
        $requestedTab = is_string($requestedTab) ? $requestedTab : null;
        $activeTab = $presenter->resolveTab($definition, $requestedTab);
        $user = $request->user();
        $embedModel = $presenter->embedForm($definition);
        $websiteFilter = trim((string) $request->query('website', ''));
        $submissionWebsites = collect();
        $customRecord = $this->customRecord($definition->key);
        $customSubmissions = null;
        $customSubmissionQuery = trim((string) $request->query('q', ''));
        if ($customRecord !== null && $activeTab === 'submissions') {
            $customSubmissions = $customRecord->submissions()
                ->when($customSubmissionQuery !== '', function ($query) use ($customSubmissionQuery): void {
                    $query->where('answers', 'like', '%'.$customSubmissionQuery.'%');
                })
                ->latest('submitted_at')
                ->limit(50)
                ->get();
        }

        $embedSubmissions = null;
        if ($embedModel !== null && $activeTab === 'submissions' && str_starts_with($definition->key, 'tickets.embed.')) {
            $base = SupportTicket::query()->where('embed_form_id', $embedModel->id);
            $submissionWebsites = (clone $base)
                ->whereNotNull('embed_source_website')
                ->where('embed_source_website', '!=', '')
                ->distinct()
                ->orderBy('embed_source_website')
                ->pluck('embed_source_website');
            $embedSubmissions = (clone $base)
                ->when($websiteFilter !== '', fn ($query) => $query->where('embed_source_website', $websiteFilter))
                ->latest('id')
                ->limit(50)
                ->get();
        }

        return view('admin.forms.show', [
            'form' => $definition,
            'tab' => $activeTab,
            'tabs' => $presenter->tabsFor($definition),
            'fields' => $presenter->fields($definition),
            'spam' => $presenter->spamSettings($definition),
            'privacy' => $presenter->privacySettings($definition),
            'submissionsCount' => $definition->submissionsInLast30Days(),
            'embedForm' => $embedModel,
            'submissionWebsites' => $submissionWebsites,
            'submissionWebsite' => $websiteFilter,
            'embedSubmissions' => $embedSubmissions,
            'customRecord' => $customRecord,
            'customSubmissions' => $customSubmissions,
            'customSubmissionQuery' => $customSubmissionQuery,
            'canManageTicketCopy' => $definition->key === 'tickets.open-a-ticket'
                || str_starts_with($definition->key, 'tickets.embed.'),
            'canFormsAdmin' => $this->formsAccess->canUseFullFormsAdmin($user),
            'canRotateEmbedKey' => $this->formsAccess->canUseFullFormsAdmin($user),
            'ticketServiceOptions' => $this->ticketServiceOptions($ticketServices),
            'historyEntries' => $history->forForm($definition->key),
            'recruitmentRoles' => $definition->key === 'recruitment.job-application'
                ? RecruitmentRole::query()->open()->with('questions')->orderBy('title')->get()
                : collect(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function customRecord(string $key): ?CustomForm
    {
        if ($key === 'custom.contact-us') {
            return CustomForm::query()->where('is_default', true)->with('fields')->orderBy('id')->first();
        }
        if (! str_starts_with($key, 'custom.form.')) {
            return null;
        }

        return CustomForm::query()->with('fields')->find((int) substr($key, strlen('custom.form.')));
    }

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
}
