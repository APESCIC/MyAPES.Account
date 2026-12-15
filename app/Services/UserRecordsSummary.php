<?php

namespace App\Services;

use App\Core\Accounts\User;
use App\Core\Attachments\SupportAttachment;
use App\Core\Extensions\Plugins\PluginEnablement;
use App\Services\AuthorizationProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Plugins\Cases\CasesArea;
use Plugins\Cases\Models\ShelterCase;
use Plugins\Consultations\Models\PetCareConsultation;
use Plugins\PetProfiles\Models\PetProfile;
use Plugins\PetProfiles\PetProfilesArea;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\TicketsArea;

/**
 * Per-type record lists for a managed user's profile hub (#519).
 */
final class UserRecordsSummary
{
    private const PER_PAGE = 10;

    /** @var list<string> */
    private const TICKET_MODULES = ['apes-cic', 'shelter-rescue', 'pet-care-clinic'];

    /** @var list<string> */
    private const CASE_MODULES = ['apes-cic', 'shelter-rescue'];

    /** @var list<string> */
    private const PET_MODULES = ['shelter-rescue', 'pet-care-clinic'];

    public function __construct(
        private readonly PluginEnablement $plugins,
    ) {}

    /**
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     * @return array{
     *     tickets: ?LengthAwarePaginator,
     *     pets: ?LengthAwarePaginator,
     *     cases: ?LengthAwarePaginator,
     *     consultations: ?LengthAwarePaginator,
     *     applications: ?LengthAwarePaginator,
     *     documents: ?LengthAwarePaginator,
     * }
     */
    public function forViewer(User $subject, User $viewer, int $page = 1, array $filters = []): array
    {
        return [
            'tickets' => $this->tickets($subject, $viewer, $page, $filters),
            'pets' => $this->pets($subject, $viewer, $page, $filters),
            'cases' => $this->cases($subject, $viewer, $page, $filters),
            'consultations' => $this->consultations($subject, $viewer, $page, $filters),
            'applications' => $this->applications($subject, $viewer, $page, $filters),
            'documents' => $this->documents($subject, $viewer, $page, $filters),
        ];
    }

    /**
     * Contact preference channels and latest consent events for the person 360 (#1111).
     *
     * @return array{
     *     channels: array<string, bool>,
     *     changed_at: array<string, ?string>,
     *     policy_version: ?string,
     *     confirmed_at: ?string,
     * }
     */
    public function contactConsents(User $subject): array
    {
        $subject->loadMissing('contactPreference');
        $preference = $subject->contactPreference;

        $channels = [];
        foreach (ContactPreferenceUpdater::CHANNELS as $channel) {
            $channels[$channel] = (bool) ($preference?->{$channel} ?? false);
        }

        $latest = $subject->contactConsentEvents()
            ->selectRaw('channel, max(recorded_at) as changed_at')
            ->groupBy('channel')
            ->pluck('changed_at', 'channel');

        return [
            'channels' => $channels,
            'changed_at' => collect(ContactPreferenceUpdater::CHANNELS)
                ->mapWithKeys(static fn (string $channel): array => [
                    $channel => isset($latest[$channel])
                        ? (string) $latest[$channel]
                        : null,
                ])
                ->all(),
            'policy_version' => $preference?->policy_version,
            'confirmed_at' => $preference?->confirmed_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array{key: string, label: string, url: string}>
     */
    public function modulesInUse(User $subject, User $viewer): array
    {
        $links = [];

        foreach ([
            'tickets' => __('admin.users.hub.records.tickets'),
            'pets' => __('admin.users.hub.records.pets'),
            'cases' => __('admin.users.hub.records.cases'),
            'consultations' => __('admin.users.hub.records.consultations'),
            'applications' => __('admin.users.hub.records.applications'),
            'documents' => __('admin.users.hub.records.documents'),
        ] as $key => $label) {
            if (! $this->hasRecordsOfType($key, $subject, $viewer)) {
                continue;
            }

            $links[] = [
                'key' => $key,
                'label' => $label,
                'url' => '?tab=records#hub-records-'.$key,
            ];
        }

        return $links;
    }

    private function hasRecordsOfType(string $type, User $subject, User $viewer): bool
    {
        return match ($type) {
            'tickets' => $this->ticketQuery($subject, $viewer)?->exists() ?? false,
            'pets' => $this->petQuery($subject, $viewer)?->exists() ?? false,
            'cases' => $this->caseQuery($subject, $viewer)?->exists() ?? false,
            'consultations' => $this->consultationQuery($subject, $viewer)?->exists() ?? false,
            'applications' => $this->applicationQuery($subject, $viewer)?->exists() ?? false,
            'documents' => $this->documentQuery($subject, $viewer)?->exists() ?? false,
            default => false,
        };
    }

    /**
     * @return Builder<SupportAttachment>|null
     */
    private function documentQuery(User $subject, User $viewer): ?Builder
    {
        if (! $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_VIEW)
            && ! $viewer->can('admin.users.view')) {
            return null;
        }

        $ticketIds = SupportTicket::query()
            ->where('user_id', $subject->id)
            ->pluck('id');
        $caseIds = ShelterCase::query()
            ->where('user_id', $subject->id)
            ->pluck('id');

        return SupportAttachment::query()
            ->where(function (Builder $query) use ($subject, $ticketIds, $caseIds): void {
                $query->where('user_id', $subject->id);

                if ($ticketIds->isNotEmpty()) {
                    $query->orWhere(function (Builder $inner) use ($ticketIds): void {
                        $inner->where('attachable_type', 'support_ticket')
                            ->whereIn('attachable_id', $ticketIds);
                    });
                }

                if ($caseIds->isNotEmpty()) {
                    $query->orWhere(function (Builder $inner) use ($caseIds): void {
                        $inner->where('attachable_type', 'case')
                            ->whereIn('attachable_id', $caseIds);
                    });
                }
            });
    }

    /**
     * Recent documents for the person 360 overview (#1111).
     */
    public function recentDocuments(User $subject, User $viewer): ?LengthAwarePaginator
    {
        return $this->documents($subject, $viewer, 1, []);
    }

    /**
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function documents(User $subject, User $viewer, int $page, array $filters): ?LengthAwarePaginator
    {
        $query = $this->documentQuery($subject, $viewer);
        if ($query === null) {
            return null;
        }

        $this->applyDateFilters($query, $filters);

        return $this->paginateMapped(
            $query->latest('id'),
            $page,
            static function (SupportAttachment $attachment): array {
                return [
                    'type' => 'document',
                    'reference' => '#'.$attachment->id,
                    'status' => (string) $attachment->kind,
                    'date' => $attachment->created_at,
                    'label' => (string) ($attachment->original_name ?: __('admin.users.hub.records.document')),
                    'url' => $attachment->recordUrl() ?? '#',
                    'module' => '',
                ];
            },
        );
    }

    /**
     * @return Builder<SupportTicket>|null
     */
    private function ticketQuery(User $subject, User $viewer): ?Builder
    {
        $modules = $this->enabledModulesForViewer(
            self::TICKET_MODULES,
            'tickets',
            $viewer,
            static fn (string $module): string => TicketsArea::forModule($module)->permission('view-all'),
        );

        if ($modules === []) {
            return null;
        }

        return SupportTicket::query()
            ->where('user_id', $subject->id)
            ->whereIn('sub_core_key', $modules);
    }

    /**
     * @return Builder<PetProfile>|null
     */
    private function petQuery(User $subject, User $viewer): ?Builder
    {
        $domains = [];

        foreach ([
            PetProfile::DOMAIN_SHELTER => 'shelter-rescue',
            PetProfile::DOMAIN_PETCARE => 'pet-care-clinic',
        ] as $domain => $module) {
            if (! $this->plugins->isEnabled($module, 'pet-profiles')) {
                continue;
            }

            if (! $viewer->can(PetProfilesArea::forModule($module)->permission('view-all'))) {
                continue;
            }

            $domains[] = $domain;
        }

        if ($domains === []) {
            return null;
        }

        return PetProfile::query()
            ->where('user_id', $subject->id)
            ->whereIn('service_domain', $domains);
    }

    /**
     * @return Builder<ShelterCase>|null
     */
    private function caseQuery(User $subject, User $viewer): ?Builder
    {
        $modules = $this->enabledModulesForViewer(
            self::CASE_MODULES,
            'cases',
            $viewer,
            static fn (string $module): string => CasesArea::forModule($module)->permission('view-all'),
        );

        if ($modules === []) {
            return null;
        }

        return ShelterCase::query()
            ->where('user_id', $subject->id)
            ->whereIn('sub_core_key', $modules);
    }

    /**
     * @return Builder<PetCareConsultation>|null
     */
    private function consultationQuery(User $subject, User $viewer): ?Builder
    {
        if (! $this->plugins->isEnabled('pet-care-clinic', 'consultations')) {
            return null;
        }

        if (! $viewer->can('pet-care-clinic.consultations.view-all')) {
            return null;
        }

        return PetCareConsultation::query()->where('user_id', $subject->id);
    }

    /**
     * @return Builder<RecruitmentApplication>|null
     */
    private function applicationQuery(User $subject, User $viewer): ?Builder
    {
        if (! $this->plugins->isEnabled('apes-cic', 'recruitment')) {
            return null;
        }

        if (! $viewer->can(RecruitmentApplication::PERMISSION_PREFIX.'view-all')
            && ! $viewer->can(RecruitmentApplication::PERMISSION_PREFIX.'review-applications')) {
            return null;
        }

        return RecruitmentApplication::query()->where('user_id', $subject->id);
    }

    /**
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function tickets(User $subject, User $viewer, int $page, array $filters): ?LengthAwarePaginator
    {
        $query = $this->ticketQuery($subject, $viewer);
        if ($query === null) {
            return null;
        }

        $this->applyListFilters($query, $filters, 'sub_core_key');

        return $this->paginateMapped(
            $query->latest('id'),
            $page,
            static function (SupportTicket $ticket): array {
                $area = TicketsArea::forModule((string) $ticket->sub_core_key);

                return [
                    'type' => 'ticket',
                    'reference' => '#'.$ticket->id,
                    'status' => (string) $ticket->status,
                    'date' => $ticket->created_at,
                    'label' => (string) $ticket->subject,
                    'url' => route($area->showRouteName(), $ticket),
                    'module' => (string) $ticket->sub_core_key,
                ];
            },
        );
    }

    /**
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function pets(User $subject, User $viewer, int $page, array $filters): ?LengthAwarePaginator
    {
        $query = $this->petQuery($subject, $viewer);
        if ($query === null) {
            return null;
        }

        $module = (string) ($filters['module'] ?? '');
        if ($module === 'apes-cic') {
            $query->whereRaw('0 = 1');
        } elseif ($module === 'shelter-rescue') {
            $query->where('service_domain', PetProfile::DOMAIN_SHELTER);
        } elseif ($module === 'pet-care-clinic') {
            $query->where('service_domain', PetProfile::DOMAIN_PETCARE);
        }
        $this->applyDateFilters($query, $filters);

        return $this->paginateMapped(
            $query->latest('id'),
            $page,
            static function (PetProfile $pet): array {
                $module = $pet->service_domain === PetProfile::DOMAIN_SHELTER
                    ? 'shelter-rescue'
                    : 'pet-care-clinic';
                $area = PetProfilesArea::forModule($module);

                return [
                    'type' => 'pet',
                    'reference' => '#'.$pet->id,
                    'status' => (string) ($pet->neutering_status ?? '—'),
                    'date' => $pet->created_at,
                    'label' => (string) ($pet->name ?: __('admin.users.hub.records.unnamed_pet')),
                    'url' => route($area->showRouteName(), $pet),
                    'module' => $module,
                ];
            },
        );
    }

    /**
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function cases(User $subject, User $viewer, int $page, array $filters): ?LengthAwarePaginator
    {
        $query = $this->caseQuery($subject, $viewer);
        if ($query === null) {
            return null;
        }

        $this->applyListFilters($query, $filters, 'sub_core_key');

        return $this->paginateMapped(
            $query->latest('id'),
            $page,
            static function (ShelterCase $case): array {
                $area = CasesArea::forModule((string) $case->sub_core_key);

                return [
                    'type' => 'case',
                    'reference' => '#'.$case->id,
                    'status' => (string) $case->status,
                    'date' => $case->created_at,
                    'label' => (string) $case->title,
                    'url' => route($area->showRouteName(), $case),
                    'module' => (string) $case->sub_core_key,
                ];
            },
        );
    }

    /**
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function consultations(User $subject, User $viewer, int $page, array $filters): ?LengthAwarePaginator
    {
        $query = $this->consultationQuery($subject, $viewer);
        if ($query === null) {
            return null;
        }

        $this->applyListFilters($query, $filters, null, 'pet-care-clinic');

        return $this->paginateMapped(
            $query->latest('id'),
            $page,
            static function (PetCareConsultation $consultation): array {
                return [
                    'type' => 'consultation',
                    'reference' => '#'.$consultation->id,
                    'status' => (string) $consultation->status,
                    'date' => $consultation->created_at,
                    'label' => (string) ($consultation->subject ?: __('admin.users.hub.records.consultation')),
                    'url' => route('petcare.consultations.show', $consultation),
                    'module' => 'pet-care-clinic',
                ];
            },
        );
    }

    /**
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function applications(User $subject, User $viewer, int $page, array $filters): ?LengthAwarePaginator
    {
        $query = $this->applicationQuery($subject, $viewer);
        if ($query === null) {
            return null;
        }

        $this->applyListFilters($query, $filters, null, 'apes-cic');

        return $this->paginateMapped(
            $query->with('recruitmentRole')->latest('id'),
            $page,
            static function (RecruitmentApplication $application): array {
                return [
                    'type' => 'application',
                    'reference' => '#'.$application->id,
                    'status' => (string) $application->status,
                    'date' => $application->created_at ?? $application->submitted_at,
                    'label' => (string) ($application->recruitmentRole?->title
                        ?? __('admin.users.hub.records.application')),
                    'url' => route('apes-cic.recruitment.applications.show', $application),
                    'module' => 'apes-cic',
                ];
            },
        );
    }

    /**
     * @param  list<string>  $modules
     * @param  callable(string): string  $viewAllPermission
     * @return list<string>
     */
    private function enabledModulesForViewer(
        array $modules,
        string $plugin,
        User $viewer,
        callable $viewAllPermission,
    ): array {
        $enabled = [];

        foreach ($modules as $module) {
            if (! $this->plugins->isEnabled($module, $plugin)) {
                continue;
            }

            if (! $viewer->can($viewAllPermission($module))) {
                continue;
            }

            $enabled[] = $module;
        }

        return $enabled;
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array{module?: string, from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function applyListFilters(
        Builder $query,
        array $filters,
        ?string $moduleColumn,
        ?string $fixedModule = null,
    ): void {
        $module = (string) ($filters['module'] ?? '');

        if ($module !== '') {
            if ($fixedModule !== null && $fixedModule !== $module) {
                $query->whereRaw('0 = 1');
            } elseif ($moduleColumn !== null) {
                $query->where($moduleColumn, $module);
            }
        }

        $this->applyDateFilters($query, $filters);
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array{from?: ?Carbon, to?: ?Carbon}  $filters
     */
    private function applyDateFilters(Builder $query, array $filters): void
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        if ($from instanceof Carbon) {
            $query->whereDate('created_at', '>=', $from->toDateString());
        }

        if ($to instanceof Carbon) {
            $query->whereDate('created_at', '<=', $to->toDateString());
        }
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  callable(TModel): array<string, mixed>  $mapper
     */
    private function paginateMapped(Builder $query, int $page, callable $mapper): LengthAwarePaginator
    {
        $paginator = $query->paginate(self::PER_PAGE, ['*'], 'records_page', max(1, $page));
        $paginator->setCollection(
            $paginator->getCollection()->map($mapper)->values(),
        );

        return $paginator;
    }
}
