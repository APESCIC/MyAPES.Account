<?php

namespace App\Http\Controllers\Admin;

use App\Core\Accounts\DirectoryGroup;
use App\Core\Accounts\DirectoryGroupRoleMapping;
use App\Core\Accounts\Role;
use App\Core\Auth\DirectorySource;
use App\Http\Controllers\Controller;
use App\Jobs\RunDirectorySync;
use App\Services\AuditLogger;
use App\Services\DirectoryGroupMappingService;
use App\Services\DirectoryGroupMembershipReader;
use App\Services\ManualDirectorySyncQueueResolver;
use App\Support\DirectoryGroupPrefix;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use LogicException;

class AdminGroupController extends Controller
{
    public function show(
        string $directoryGroup,
        DirectoryGroupMembershipReader $membership,
    ): View {
        Gate::authorize('admin.groups.view');

        $group = DirectoryGroup::query()->findOrFail($directoryGroup);

        if (! DirectoryGroupPrefix::isManagedGroup($group->name)) {
            abort(404);
        }

        $result = $membership->forGroup($group);
        $group->refresh();

        return view('admin.groups.show', [
            'group' => $group,
            'members' => $result['members'],
            'directoryUnavailable' => $result['directoryUnavailable'],
            'usesAppRoleHolders' => $membership->usesAppRoleHolders(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                Rule::in([
                    DirectoryGroup::STATUS_PRESENT,
                    DirectoryGroup::STATUS_MISSING,
                ]),
            ],
        ]);
        $query = DirectoryGroup::query()
            ->with([
                'roles' => fn ($query) => $query->orderBy('name'),
            ])
            ->managedMyApesGroups();

        if (isset($filters['q'])) {
            $query->where(
                'name',
                'like',
                '%'.trim($filters['q']).'%',
            );
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $groups = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        app(DirectoryGroupMembershipReader::class)
            ->refreshCatalogueCounts($groups->getCollection());

        return view('admin.groups.index', [
            'groups' => $groups,
            'jobRoles' => Role::query()
                ->where('guard_name', 'web')
                ->where('is_protected', false)
                ->orderBy('name')
                ->get(),
            'filters' => $filters,
            'directorySourceIsOidc' => DirectorySource::configured() === DirectorySource::Oidc,
        ]);
    }

    public function sync(
        Request $request,
        AuditLogger $auditLogger,
        ManualDirectorySyncQueueResolver $queueResolver,
    ): RedirectResponse {
        if (DirectorySource::configured() === DirectorySource::Oidc) {
            return back()->withErrors([
                'authorization' => __('admin.access.oidc_membership_managed_in_cloudron'),
            ]);
        }

        try {
            $connection = $queueResolver->resolve();
        } catch (DomainException $exception) {
            return back()->withErrors([
                'authorization' => $exception->getMessage(),
            ]);
        }

        RunDirectorySync::dispatch()
            ->onConnection($connection);
        $actor = $request->user();
        $auditLogger->record(
            'authorization.directory_sync_requested',
            $actor,
            null,
            [
                'actor_id' => $actor->id,
                'source_key' => 'manual',
            ],
        );

        return redirect()
            ->route('admin.groups.index')
            ->with('status', __('admin.flash.directory_synchronization_requested'));
    }

    public function storeMapping(
        Request $request,
        string $directoryGroup,
        DirectoryGroupMappingService $mappings,
    ): RedirectResponse {
        Gate::authorize('admin.group-mappings.manage');
        $managedGroup = DirectoryGroup::query()->findOrFail(
            $directoryGroup,
        );
        $validated = $request->validate([
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where(
                    fn ($query) => $query
                        ->where('guard_name', 'web')
                        ->where('is_protected', false),
                ),
            ],
        ]);
        $role = Role::query()->findOrFail($validated['role_id']);

        try {
            $mappings->map($request->user(), $managedGroup, $role);
        } catch (DomainException|InvalidArgumentException|LogicException $exception) {
            return back()->withErrors([
                'authorization' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('admin.groups.index')
            ->with('status', __('admin.flash.job_role_mapping_updated'));
    }

    public function destroyMapping(
        Request $request,
        string $mapping,
        DirectoryGroupMappingService $mappings,
    ): RedirectResponse {
        Gate::authorize('admin.group-mappings.manage');
        $managedMapping = DirectoryGroupRoleMapping::query()->findOrFail(
            $mapping,
        );

        try {
            $mappings->remove($request->user(), $managedMapping);
        } catch (DomainException|LogicException $exception) {
            return back()->withErrors([
                'authorization' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('admin.groups.index')
            ->with('status', __('admin.flash.job_role_mapping_removed'));
    }
}
