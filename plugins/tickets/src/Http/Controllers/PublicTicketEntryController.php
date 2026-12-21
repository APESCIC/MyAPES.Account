<?php

namespace Plugins\Tickets\Http\Controllers;

use App\Contracts\ModuleRegistry;
use App\Core\Accounts\AccountClassifier;
use App\Core\BotProtection\BotProtection;
use App\Core\Extensions\Modules\ModulePackageRegistry;
use App\Core\Extensions\Plugins\PluginEnablement;
use App\Core\Forms\FormHubSettings;
use App\Core\Settings\GeneralSettings;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\PrivacyNotice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Plugins\Tickets\GuestOpenTicketDraft;
use Plugins\Tickets\GuestOpenTicketService;
use Plugins\Tickets\TicketCategoryResolver;
use Plugins\Tickets\TicketCreator;
use Plugins\Tickets\TicketsArea;
use Plugins\Tickets\TicketServiceConfiguration;

/**
 * Public "Open a ticket" flow: guest form with account sign-up (#965–#972).
 */
class PublicTicketEntryController extends Controller
{
    private const SERVICES = ['apes-cic', 'shelter-rescue', 'pet-care-clinic'];

    public function __construct(
        private readonly TicketServiceConfiguration $ticketServices,
        private readonly TicketCategoryResolver $categories,
        private readonly ModuleRegistry $registry,
        private readonly ModulePackageRegistry $modulePackages,
        private readonly PluginEnablement $enablement,
        private readonly AccountClassifier $accounts,
        private readonly GuestOpenTicketDraft $draft,
        private readonly GeneralSettings $general,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $services = $this->enabledServices();
        // Form-set Extensions (#1100): when Tickets is disabled everywhere, public URL is 404 (not paused).
        abort_if($services === [], 404);
        $hubStatus = FormHubSettings::query()->find('tickets.open-a-ticket')?->status;
        if ($hubStatus === 'paused') {
            return view('forms.paused', ['name' => __('tickets::forms.open_a_ticket')]);
        }
        $user = $request->user();

        if ($user !== null && $this->accounts->isStaffSide($user)) {
            return view('tickets::public.index', [
                'mode' => 'staff',
                'services' => $services,
                'prefillService' => null,
                'prefillArea' => null,
                'showGuestSignUp' => false,
                'profileDefaults' => [],
                'draft' => $this->draft,
                'registrationOpen' => $this->general->registrationOpen(),
                'privacyNoticeUrl' => PrivacyNotice::url(),
                'privacyOpensExternally' => PrivacyNotice::opensExternally(),
            ]);
        }

        [$prefillService, $prefillArea] = $this->resolvePrefill($request, $services);
        $showGuestSignUp = $user === null;
        $profileDefaults = [];

        if ($user !== null) {
            $user->loadMissing('profile');
            $profile = $user->profile;
            $profileDefaults = [
                'first_name' => $profile?->first_name,
                'last_name' => $profile?->last_name,
                'date_of_birth' => $profile?->date_of_birth?->format('d/m/Y'),
                'address_line_1' => $profile?->address_line_1,
                'address_line_2' => $profile?->address_line_2,
                'town_city' => $profile?->town_city,
                'county' => $profile?->county,
                'postcode' => $profile?->postcode,
                'mobile_number' => $profile?->mobile_number ?: $profile?->phone,
                'email' => $user->email,
            ];
        }

        return view('tickets::public.index', [
            'mode' => 'form',
            'services' => $services,
            'prefillService' => $prefillService,
            'prefillArea' => $prefillArea,
            'priorities' => TicketController::PUBLIC_CREATE_PRIORITIES,
            'cicGroups' => $this->available('apes-cic')
                ? $this->categories->serviceAreas('apes-cic')
                : [],
            'cicWebsites' => $this->available('apes-cic')
                ? $this->categories->websites('apes-cic')
                : [],
            'showGuestSignUp' => $showGuestSignUp,
            'profileDefaults' => $profileDefaults,
            'draft' => $this->draft,
            'registrationOpen' => $this->general->registrationOpen(),
            'privacyNoticeUrl' => PrivacyNotice::url(),
            'privacyOpensExternally' => PrivacyNotice::opensExternally(),
        ]);
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $this->draft->put($request, $request->all());
        $request->session()->put('url.intended', route('tickets.public.index'));

        return redirect()->route('public.login');
    }

    public function store(
        Request $request,
        BotProtection $botProtection,
        TicketCreator $creator,
        GuestOpenTicketService $guestOpen,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $user = $request->user();

        if ($user !== null) {
            abort_unless(! $this->accounts->isStaffSide($user), 403);

            $services = $this->enabledServices();
            $serviceKeys = array_column($services, 'key');

            $validated = $request->validate([
                'service' => ['required', 'string', Rule::in($serviceKeys)],
            ]);

            $service = $validated['service'];
            Gate::authorize(TicketsArea::forModule($service)->permission('create'));
            $botProtection->check($request, BotProtection::TICKET);

            return $creator->createFromRequest($request, $user, $service, $auditLogger);
        }

        $services = $this->enabledServices();
        $serviceKeys = array_column($services, 'key');

        try {
            $result = $guestOpen->submit($request, $serviceKeys);
        } catch (ValidationException $e) {
            $this->draft->put($request, $request->all());
            throw $e;
        }

        $this->draft->clear($request);

        return redirect()
            ->route('tickets.public.check-email')
            ->with('guest_open_ticket_outcome', $result['outcome']);
    }

    public function checkEmail(): View
    {
        return view('tickets::public.check-email');
    }

    public function start(Request $request, string $service, string $area): RedirectResponse
    {
        abort_unless(in_array($service, self::SERVICES, true) && $this->available($service), 404);

        $definition = $this->ticketServices->for($service);
        abort_unless(in_array($area, $definition->serviceAreas, true), 404);

        $formUrl = route('tickets.public.index', [
            'service' => $service,
            'area' => $area,
        ]);

        if ($request->user() !== null) {
            return redirect()->to($formUrl);
        }

        $request->session()->put('url.intended', $formUrl);

        return redirect()->route($request->query('via') === 'register' ? 'public.register' : 'public.login');
    }

    /**
     * @return list<array{key: string, name: string, description: string, areas: list<array{key: string, label: string}>}>
     */
    private function enabledServices(): array
    {
        $services = [];

        foreach (self::SERVICES as $key) {
            if (! $this->available($key)) {
                continue;
            }

            $definition = $this->ticketServices->for($key);
            $services[] = [
                'key' => $key,
                'name' => $this->registry->subCore($key)->name,
                'description' => $definition->supportingCopy,
                'areas' => array_map(
                    fn (string $area): array => ['key' => $area, 'label' => $this->areaLabel($key, $area)],
                    $definition->serviceAreas,
                ),
            ];
        }

        return $services;
    }

    /**
     * @param  list<array{key: string, areas: list<array{key: string, label: string}>}>  $services
     * @return array{0: ?string, 1: ?string}
     */
    private function resolvePrefill(Request $request, array $services): array
    {
        $service = old('service', $this->draft->value($request, 'service', $request->query('service')));
        $area = old('service_area', $this->draft->value($request, 'service_area', $request->query('area')));

        if (! is_string($service) || ! is_string($area)) {
            return [is_string($service) ? $service : null, null];
        }

        foreach ($services as $entry) {
            if ($entry['key'] !== $service) {
                continue;
            }

            foreach ($entry['areas'] as $areaEntry) {
                if ($areaEntry['key'] === $area) {
                    return [$service, $area];
                }
            }
        }

        return [null, null];
    }

    private function available(string $service): bool
    {
        return $this->modulePackages->isEnabled($service) && $this->enablement->isEnabled($service, 'tickets');
    }

    private function areaLabel(string $service, string $area): string
    {
        return $this->categories->labelForArea($service, $area);
    }
}
