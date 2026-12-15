<?php

namespace App\Http\Controllers\Staff;

use App\Core\Accounts\CrmOrganisation;
use App\Core\Accounts\User;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\AuthorizationProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CrmOrganisationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeView($request->user());

        $organisations = CrmOrganisation::query()
            ->withCount('people')
            ->latest('id')
            ->paginate(20);

        return view('staff.organisations.index', [
            'organisations' => $organisations,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeManage($request->user());

        return view('staff.organisations.create');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeManage($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $organisation = CrmOrganisation::query()->create([
            'name' => $validated['name'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $audit->record('crm_organisation.created', $request->user(), $organisation, [
            'name' => $organisation->name,
        ]);

        return redirect()
            ->route('organisations.show', $organisation)
            ->with('status', __('staff.organisations.created'));
    }

    public function show(Request $request, CrmOrganisation $organisation): View
    {
        $this->authorizeView($request->user());

        $organisation->load(['people' => static fn ($query) => $query->orderBy('name')]);

        return view('staff.organisations.show', [
            'organisation' => $organisation,
        ]);
    }

    public function linkPerson(
        Request $request,
        CrmOrganisation $organisation,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorizeManage($request->user());

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'relationship' => ['nullable', 'string', 'max:64'],
        ]);

        $person = User::query()->findOrFail($validated['user_id']);

        if ($organisation->people()->where('users.id', $person->id)->exists()) {
            return back()->withErrors([
                'user_id' => __('staff.organisations.already_linked'),
            ]);
        }

        $organisation->people()->attach($person->id, [
            'relationship' => $validated['relationship'] ?? 'member',
            'linked_by' => $request->user()->id,
        ]);

        $audit->record('crm_organisation.person_linked', $request->user(), $organisation, [
            'user_id' => $person->id,
            'relationship' => $validated['relationship'] ?? 'member',
        ]);

        return back()->with('status', __('staff.organisations.linked'));
    }

    public function linkFromClient(
        Request $request,
        User $client,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorizeManage($request->user());

        $validated = $request->validate([
            'crm_organisation_id' => ['required', 'integer', 'exists:crm_organisations,id'],
            'relationship' => ['nullable', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $organisation = CrmOrganisation::query()->findOrFail($validated['crm_organisation_id']);

        if ($organisation->people()->where('users.id', $client->id)->exists()) {
            return back()->withErrors([
                'crm_organisation_id' => __('staff.organisations.already_linked'),
            ]);
        }

        $organisation->people()->attach($client->id, [
            'relationship' => $validated['relationship'] ?? 'member',
            'linked_by' => $request->user()->id,
        ]);

        $audit->record('crm_organisation.person_linked', $request->user(), $organisation, [
            'user_id' => $client->id,
            'relationship' => $validated['relationship'] ?? 'member',
        ]);

        return back()->with('status', __('staff.organisations.linked'));
    }

    public function storeForClient(
        Request $request,
        User $client,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorizeManage($request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'relationship' => ['nullable', 'string', 'max:64'],
        ]);

        $organisation = CrmOrganisation::query()->create([
            'name' => $validated['name'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $organisation->people()->attach($client->id, [
            'relationship' => $validated['relationship'] ?? 'member',
            'linked_by' => $request->user()->id,
        ]);

        $audit->record('crm_organisation.created', $request->user(), $organisation, [
            'name' => $organisation->name,
            'linked_user_id' => $client->id,
        ]);
        $audit->record('crm_organisation.person_linked', $request->user(), $organisation, [
            'user_id' => $client->id,
            'relationship' => $validated['relationship'] ?? 'member',
        ]);

        return redirect()
            ->route('clients.show', ['client' => $client, 'tab' => 'overview'])
            ->with('status', __('staff.organisations.created_and_linked'));
    }

    private function authorizeView(?User $user): void
    {
        abort_unless(
            $user !== null && $user->can(AuthorizationProfile::PERMISSION_CLIENT_VIEW),
            403,
        );
    }

    private function authorizeManage(?User $user): void
    {
        abort_unless(
            $user !== null && (
                $user->can(AuthorizationProfile::PERMISSION_CLIENT_MANAGE)
                || $user->can(AuthorizationProfile::PERMISSION_CLIENT_CREATE)
            ),
            403,
        );
    }
}
