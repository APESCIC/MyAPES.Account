<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAuthorization;
use App\Services\Admin\FormHubHistoryService;
use App\Services\Admin\FormHubPresenter;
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

        $canSeeDrafts = $this->formsAccess->canUseFullFormsAdmin($request->user());

        $forms = collect($registry->all())
            ->filter(static function (FormDefinition $form) use ($filters, $canSeeDrafts): bool {
                if ($form->status === FormDefinition::STATUS_DRAFT && ! $canSeeDrafts) {
                    return false;
                }
                $q = trim((string) ($filters['q'] ?? ''));
                if ($q !== '' && ! str_contains(mb_strtolower($form->name), mb_strtolower($q))
                    && ! str_contains(mb_strtolower($form->key), mb_strtolower($q))) {
                    return false;
                }

                if (($filters['type'] ?? '') !== '' && $form->type !== $filters['type']) {
                    return false;
                }

                if (($filters['module'] ?? '') !== '') {
                    $owner = $form->ownerModule ?? $form->ownerPlugin ?? 'core';
                    if ($owner !== $filters['module']) {
                        return false;
                    }
                }

                if (($filters['status'] ?? '') !== '' && $form->status !== $filters['status']) {
                    return false;
                }

                $embedding = $filters['embedding'] ?? '';
                if ($embedding === 'yes' && ! $form->embeddable) {
                    return false;
                }
                if ($embedding === 'no' && ($form->embeddable || $form->external)) {
                    return false;
                }
                if ($embedding === 'external' && ! $form->external) {
                    return false;
                }

                return true;
            })
            ->values();

        $modules = collect($registry->all())
            ->map(static fn (FormDefinition $form): string => $form->ownerModule ?? $form->ownerPlugin ?? 'core')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('admin.forms.index', [
            'forms' => $forms,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'type' => $filters['type'] ?? '',
                'module' => $filters['module'] ?? '',
                'status' => $filters['status'] ?? '',
                'embedding' => $filters['embedding'] ?? '',
            ],
            'types' => [
                FormDefinition::TYPE_TICKET,
                FormDefinition::TYPE_ACCOUNT,
                FormDefinition::TYPE_RECRUITMENT,
                FormDefinition::TYPE_EXTERNAL,
            ],
            'statuses' => [
                FormDefinition::STATUS_LIVE,
                FormDefinition::STATUS_PAUSED,
                FormDefinition::STATUS_DRAFT,
            ],
            'modules' => $modules,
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
    ): View {
        $definition = $registry->find($form);
        abort_if($definition === null, 404);

        $requestedTab = $tab ?? $request->query('tab');
        $requestedTab = is_string($requestedTab) ? $requestedTab : null;
        $activeTab = $presenter->resolveTab($definition, $requestedTab);
        $user = $request->user();
        $embedModel = $presenter->embedForm($definition);
        $websiteFilter = trim((string) $request->query('website', ''));
        $submissionWebsites = collect();
        $embedSubmissions = null;
        if ($embedModel !== null && $activeTab === 'submissions') {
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
