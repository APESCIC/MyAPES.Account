<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\ModuleRegistry;
use App\Core\Accounts\AccountClassifier;
use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\StaffProfile;
use App\Core\Accounts\User;
use App\Http\Controllers\Concerns\BuildsUserProfileHub;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OnboardingController;
use App\Services\AuditLogger;
use App\Services\AuthorizationMutationService;
use App\Services\AuthorizationProfile;
use App\Services\ContactPreferenceUpdater;
use App\Services\LocalPublicPasswordResetService;
use App\Services\PendingFirstLoginChaseService;
use App\Services\SecureUploadService;
use App\Services\StaffClientAccountCreator;
use App\Services\StaffProfilePhotoResponder;
use App\Services\TotpTwoFactorService;
use App\Services\UkPhoneNumber;
use App\Services\UserActivityTimeline;
use App\Services\UserProfileHubActions;
use App\Services\UserRecordsSummary;
use App\Services\VerificationResendService;
use App\Support\ClientIdentityRules;
use App\Support\DefaultJobRoles;
use App\Support\JobRoleCapabilityPacks;
use App\Support\PersonName;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUserController extends Controller
{
    use BuildsUserProfileHub;

    public function publicAccountsIndex(
        Request $request,
        AuthorizationProfile $profile,
        AccountClassifier $classifier,
        LocalPublicPasswordResetService $passwordResets,
    ): View {
        $request->merge(['account_type' => 'public']);

        return $this->index($request, $profile, $classifier, $passwordResets);
    }

    public function staffAccountsIndex(
        Request $request,
        AuthorizationProfile $profile,
        AccountClassifier $classifier,
        LocalPublicPasswordResetService $passwordResets,
    ): View {
        $request->merge(['account_type' => 'staff']);

        return $this->index($request, $profile, $classifier, $passwordResets);
    }

    public function publicProfilesIndex(
        Request $request,
        AuthorizationProfile $profile,
        AccountClassifier $classifier,
        LocalPublicPasswordResetService $passwordResets,
    ): View {
        $request->merge(['account_type' => 'public_profiles']);

        return $this->index($request, $profile, $classifier, $passwordResets);
    }

    public function publicProfileShow(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
        LocalPublicPasswordResetService $passwordResets,
        PendingFirstLoginChaseService $pendingFirstLoginChase,
        ModuleRegistry $modules,
        VerificationResendService $verificationResends,
        UserRecordsSummary $records,
        UserProfileHubActions $actions,
        UserActivityTimeline $timeline,
        TotpTwoFactorService $twoFactor,
    ): View {
        $subject = User::query()->findOrFail($user);
        abort_unless($subject->isProfileOnly(), 404);

        return $this->show(
            $request,
            $user,
            $mutations,
            $passwordResets,
            $pendingFirstLoginChase,
            $modules,
            $verificationResends,
            $records,
            $actions,
            $timeline,
            $twoFactor,
        );
    }

    public function publicAccountShow(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
        LocalPublicPasswordResetService $passwordResets,
        PendingFirstLoginChaseService $pendingFirstLoginChase,
        ModuleRegistry $modules,
        VerificationResendService $verificationResends,
        UserRecordsSummary $records,
        UserProfileHubActions $actions,
        UserActivityTimeline $timeline,
        TotpTwoFactorService $twoFactor,
    ): View {
        return $this->show(
            $request,
            $user,
            $mutations,
            $passwordResets,
            $pendingFirstLoginChase,
            $modules,
            $verificationResends,
            $records,
            $actions,
            $timeline,
            $twoFactor,
        );
    }

    public function staffAccountShow(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
        LocalPublicPasswordResetService $passwordResets,
        PendingFirstLoginChaseService $pendingFirstLoginChase,
        ModuleRegistry $modules,
        VerificationResendService $verificationResends,
        UserRecordsSummary $records,
        UserProfileHubActions $actions,
        UserActivityTimeline $timeline,
        TotpTwoFactorService $twoFactor,
    ): View {
        return $this->show(
            $request,
            $user,
            $mutations,
            $passwordResets,
            $pendingFirstLoginChase,
            $modules,
            $verificationResends,
            $records,
            $actions,
            $timeline,
            $twoFactor,
        );
    }

    public function redirectLegacyUsersIndex(
        Request $request,
        AuthorizationProfile $profile,
        AccountClassifier $classifier,
        LocalPublicPasswordResetService $passwordResets,
    ): RedirectResponse|View {
        $type = $request->query('account_type');
        $query = $request->except('account_type');

        if ($type === 'public') {
            return redirect()->route('admin.public-accounts.index', $query, 301);
        }

        if ($type === 'staff') {
            return redirect()->route('admin.staff-accounts.index', $query, 301);
        }

        return $this->index($request, $profile, $classifier, $passwordResets);
    }

    public function redirectLegacyUsersShow(Request $request, string $user, AccountClassifier $classifier): RedirectResponse
    {
        $managed = User::query()->findOrFail($user);
        $route = $classifier->isStaffSide($managed)
            ? 'admin.staff-accounts.show'
            : 'admin.public-accounts.show';

        return redirect()->route($route, array_merge(
            ['user' => $managed],
            $request->query(),
        ), 301);
    }

    public function index(
        Request $request,
        AuthorizationProfile $profile,
        AccountClassifier $classifier,
        LocalPublicPasswordResetService $passwordResets,
    ): View {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'account_type' => ['nullable', Rule::in(['public', 'staff', 'public_profiles'])],
            'identity_type' => [
                'nullable',
                Rule::in([
                    User::IDENTITY_LOCAL,
                    User::IDENTITY_CLOUDRON_OIDC,
                ]),
            ],
            'status' => ['nullable', Rule::in(['active', 'suspended', 'unclaimed_invited'])],
            'protected_role' => [
                'nullable',
                Rule::in($profile->protectedRolesByPrecedence()),
            ],
            'staff_type' => ['nullable', Rule::in(AccountClassifier::STAFF_SIDE_TYPES)],
        ]);
        $query = User::query()->with([
            'roles' => fn ($query) => $query->orderBy('name'),
            'profile',
        ]);

        if (isset($filters['q'])) {
            $search = trim($filters['q']);
            $query->where(static function ($query) use ($search): void {
                $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (isset($filters['identity_type'])) {
            $query->where('identity_type', $filters['identity_type']);
        }

        if (($filters['account_type'] ?? null) === 'staff') {
            if (isset($filters['staff_type'])) {
                $classifier->scopeType($query, $filters['staff_type']);
            } else {
                $classifier->scopeStaffSide($query);
            }
        } elseif (($filters['account_type'] ?? null) === 'public_profiles') {
            $classifier->scopePublic($query);
            $query->where('account_state', User::ACCOUNT_STATE_PROFILE_ONLY);
        } elseif (($filters['account_type'] ?? null) === 'public') {
            $classifier->scopePublic($query);
            $query->where(static function ($query): void {
                $query
                    ->whereNull('account_state')
                    ->orWhere('account_state', '!=', User::ACCOUNT_STATE_PROFILE_ONLY);
            });
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->whereNull('suspended_at');
        } elseif (($filters['status'] ?? null) === 'suspended') {
            $query->whereNotNull('suspended_at');
        } elseif (($filters['status'] ?? null) === 'unclaimed_invited') {
            $query->where('account_state', User::ACCOUNT_STATE_INVITED)
                ->whereNotNull('invited_unclaimed_flagged_at');
        }

        if (isset($filters['protected_role'])) {
            $role = $filters['protected_role'];
            $query->whereHas(
                'roles',
                static fn ($query) => $query
                    ->where('roles.guard_name', 'web')
                    ->where('roles.name', $role),
            );
        }

        $users = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();
        $actor = $request->user();
        $resettableUserIds = [];

        if ($actor instanceof User && $actor->can('admin.users.manage')) {
            $resettableUserIds = $users->getCollection()
                ->filter(
                    static fn (User $user): bool => $passwordResets->canReset(
                        $actor,
                        $user,
                    ),
                )
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'identityTypes' => [
                User::IDENTITY_LOCAL => 'Local',
                User::IDENTITY_CLOUDRON_OIDC => 'Cloudron OIDC',
            ],
            'protectedRoles' => $profile->protectedRolesByPrecedence(),
            'staffTypes' => AccountClassifier::STAFF_SIDE_TYPES,
            'authorizationProfile' => $profile,
            'adminUserIds' => $users->getCollection()
                ->filter(static fn (User $user): bool => $classifier->classify($user) === AccountClassifier::ADMIN)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
            'unmappedUserIds' => $users->getCollection()
                ->filter(static fn (User $user): bool => $classifier->isUnmapped($user))
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
            'clinicalBadges' => $users->getCollection()
                ->mapWithKeys(static fn (User $user): array => [
                    (int) $user->id => $user->roles
                        ->pluck('name')
                        ->intersect(DefaultJobRoles::clinicalRoles())
                        ->map(static fn (string $name): string => DefaultJobRoles::title($name))
                        ->values()
                        ->all(),
                ])
                ->filter()
                ->all(),
            'accessGroupsUrl' => $actor instanceof User && $actor->can('admin.groups.view')
                ? route('admin.access.index', ['tab' => 'groups'])
                : null,
            'showAllAccountsLink' => $actor instanceof User && $profile->isAdministrator($actor),
            'listTitle' => match ($filters['account_type'] ?? null) {
                'staff' => __('terms.staff_accounts'),
                'public' => __('terms.public_accounts'),
                'public_profiles' => __('terms.public_profiles'),
                default => __('admin.users.all_accounts'),
            },
            'clearFiltersUrl' => match ($filters['account_type'] ?? null) {
                'public' => route('admin.public-accounts.index'),
                'public_profiles' => route('admin.public-profiles.index'),
                'staff' => route('admin.staff-accounts.index'),
                default => route('admin.users.index'),
            },
            'resettableUserIds' => $resettableUserIds,
            'showProfileColumns' => ($filters['account_type'] ?? null) === 'public_profiles',
        ]);
    }

    public function show(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
        LocalPublicPasswordResetService $passwordResets,
        PendingFirstLoginChaseService $pendingFirstLoginChase,
        ModuleRegistry $modules,
        VerificationResendService $verificationResends,
        UserRecordsSummary $records,
        UserProfileHubActions $actions,
        UserActivityTimeline $timeline,
        TotpTwoFactorService $twoFactor,
    ): View {
        Gate::authorize('admin.users.view');
        $managedUser = User::query()->findOrFail($user);
        $managedUser->load([
            'profile',
            'staffProfile',
            'contactPreference',
            'serviceSelections',
            'permissions' => fn ($query) => $query->orderBy('name'),
            'permissionSources' => fn ($query) => $query
                ->with(['permission', 'actor'])
                ->orderBy('permission_id')
                ->orderBy('source'),
            'roles' => fn ($query) => $query
                ->with('permissions')
                ->orderBy('name'),
            'roleSources' => fn ($query) => $query
                ->with(['role', 'directoryGroup'])
                ->orderBy('role_id')
                ->orderBy('source'),
        ]);
        $permissions = $managedUser->permissions
            ->merge($managedUser->roles->flatMap->permissions)
            ->unique('id')
            ->sortBy('name')
            ->values();
        $permissionNames = $permissions->pluck('name')->all();
        $packDefinitions = JobRoleCapabilityPacks::definitions($modules);
        $packStates = [];

        foreach (array_keys($packDefinitions) as $packKey) {
            $packStates[$packKey] = JobRoleCapabilityPacks::state(
                $packKey,
                $permissionNames,
                $modules,
            );
        }

        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return view('admin.users.show', [
            'managedUser' => $managedUser,
            'accountShowRoute' => $this->accountShowRouteName($managedUser),
            'accountIndexRoute' => app(AccountClassifier::class)->isStaffSide($managedUser)
                ? 'admin.staff-accounts.index'
                : 'admin.public-accounts.index',
            'permissions' => $permissions,
            'packDefinitions' => $packDefinitions,
            'packStates' => $packStates,
            'customRoles' => Role::query()
                ->where('guard_name', 'web')
                ->where('is_protected', false)
                ->orderBy('name')
                ->get(),
            'localRoleIds' => $managedUser->roleSources
                ->where('source', RoleSource::SOURCE_LOCAL)
                ->pluck('role_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
            'canManageTarget' => $mutations->canManageTarget(
                $actor,
                $managedUser,
            ),
            'canResetLocalPassword' => $passwordResets->canReset($actor, $managedUser),
            'canChasePendingFirstLogin' => $pendingFirstLoginChase->canChase(
                $actor,
                $managedUser,
            ),
            'canResendVerification' => $verificationResends->canResend($actor, $managedUser),
            'identityLabel' => match ($managedUser->identity_type) {
                User::IDENTITY_LOCAL => 'Local',
                User::IDENTITY_CLOUDRON_OIDC => 'Cloudron OIDC',
                User::IDENTITY_HYBRID => 'Hybrid',
                default => 'Unknown',
            },
            'isStaffAccount' => app(AuthorizationProfile::class)
                ->hasDirectoryProtectedEligibility($managedUser),
            'teams' => [
                StaffProfile::TEAM_APES_CIC => 'APES CIC',
                StaffProfile::TEAM_SHELTER_RESCUE => 'APES Shelter and Rescue',
                StaffProfile::TEAM_PET_CARE_CLINIC => 'APES Pet Care Clinic',
                StaffProfile::TEAM_OPERATIONS => 'Operations',
            ],
            'selectedServices' => $managedUser->serviceSelections
                ->pluck('sub_core_key')
                ->all(),
            'preference' => $managedUser->contactPreference,
            'profile' => $managedUser->profile,
            'staffProfile' => $managedUser->staffProfile,
            'isAdminHub' => true,
            'canEditHub' => true,
            ...$this->profileHubData(
                $request,
                $managedUser,
                $actor,
                $records,
                $actions,
                $timeline,
                $twoFactor,
                isAdminHub: true,
            ),
        ]);
    }

    public function updateContactPreferences(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
        ContactPreferenceUpdater $preferences,
        OnboardingController $onboarding,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        Gate::authorize('admin.users.manage');
        $managedUser = User::query()->findOrFail($user);
        abort_unless($mutations->canManageTarget($request->user(), $managedUser), 403);

        $request->validate([
            'contact_preferences_confirmed' => ['accepted'],
        ]);

        $preferences->update(
            $managedUser,
            $request->user(),
            $onboarding->contactChoices($request),
            'admin_hub',
        );

        $auditLogger->record('contact_preferences.updated', $request->user(), $managedUser, [
            'target_user_id' => $managedUser->id,
            'actor_id' => $request->user()->id,
            'source_key' => 'admin_hub',
        ]);

        return redirect()
            ->route($this->accountShowRouteName($managedUser), ['user' => $managedUser, 'tab' => 'overview'])
            ->with('status', __('admin.flash.contact_preferences_updated'));
    }

    public function resetTwoFactor(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
        TotpTwoFactorService $twoFactor,
    ): RedirectResponse {
        $managedUser = User::query()->findOrFail($user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless($this->hubViewerCanManageAccess($actor, $managedUser), 403);
        $validated = $request->validate([
            'confirm_two_factor_reset' => ['accepted'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $twoFactor->disableForSubject($managedUser, $actor, $validated['reason']);
        } catch (DomainException $exception) {
            return back()->withErrors([
                'two_factor' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route($this->accountShowRouteName($managedUser), ['user' => $managedUser, 'tab' => 'account_management'])
            ->with('status', __('admin.flash.two_factor_reset'));
    }

    public function updateRoles(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
    ): RedirectResponse {
        Gate::authorize('admin.users.manage');
        $managedUser = User::query()->findOrFail($user);
        $validated = $request->validate([
            'roles' => ['sometimes', 'array'],
            'roles.*' => [
                'integer',
                'distinct',
                Rule::exists('roles', 'id')->where('guard_name', 'web'),
            ],
        ]);
        $roleIds = array_map(
            'intval',
            $validated['roles'] ?? [],
        );
        $roles = Role::query()->whereKey($roleIds)->get()->all();

        try {
            $mutations->synchronizeLocalRoles(
                $managedUser,
                $roles,
                $request->user(),
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->withErrors([
                'authorization' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route($this->accountShowRouteName($managedUser), $managedUser)
            ->with('status', __('admin.flash.local_role_assignments_updated'));
    }

    public function suspend(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
    ): RedirectResponse {
        $managedUser = User::query()->findOrFail($user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless($this->hubViewerCanManageAccess($actor, $managedUser), 403);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'confirm_suspend' => ['accepted'],
        ]);

        try {
            $mutations->suspend(
                $managedUser,
                $request->user(),
                $validated['reason'],
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            return back()->withErrors([
                'authorization' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route($this->accountShowRouteName($managedUser), $managedUser)
            ->with('status', __('admin.flash.user_suspended'));
    }

    public function reactivate(
        Request $request,
        string $user,
        AuthorizationMutationService $mutations,
    ): RedirectResponse {
        $managedUser = User::query()->findOrFail($user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless($this->hubViewerCanManageAccess($actor, $managedUser), 403);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $mutations->reactivate($managedUser, $actor, $validated['reason']);
        } catch (DomainException $exception) {
            return back()->withErrors([
                'authorization' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route($this->accountShowRouteName($managedUser), $managedUser)
            ->with('status', __('admin.flash.user_reactivated'));
    }

    public function updateProfile(
        Request $request,
        string $user,
        AuthorizationProfile $profile,
        AuthorizationMutationService $mutations,
        SecureUploadService $secureUploadService,
        AuditLogger $auditLogger,
        ContactPreferenceUpdater $preferences,
        OnboardingController $onboarding,
        UkPhoneNumber $phones,
    ): RedirectResponse {
        Gate::authorize('admin.users.manage');
        $managedUser = User::query()->findOrFail($user);
        abort_unless($mutations->canManageTarget($request->user(), $managedUser), 403);
        abort_if($profile->hasDirectoryProtectedEligibility($managedUser), 403);

        $onboarding->normalizePhones($request, $phones);
        $validated = $request->validate(array_merge(
            ClientIdentityRules::nameAndDobRules(),
            [
                'preferred_name' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:32'],
                'organization' => ['nullable', 'string', 'max:255'],
                'support_needs' => ['nullable', 'string'],
                'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
                'address_line_1' => ['required', 'string', 'max:255'],
                'address_line_2' => ['nullable', 'string', 'max:255'],
                'town_city' => ['required', 'string', 'max:255'],
                'county' => ['nullable', 'string', 'max:255'],
                'postcode' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z]{1,2}\d[A-Za-z\d]?\s*\d[A-Za-z]{2}$/'],
                'mobile_number' => ['required', 'string', 'max:32', 'regex:/^\+44\d{9,10}$/'],
                'landline_number' => ['nullable', 'string', 'max:32', 'regex:/^\+44\d{9,10}$/'],
                'whatsapp_number' => ['nullable', 'string', 'max:32', 'regex:/^\+44\d{9,10}$/'],
                'telegram_username' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_]{5,32}$/'],
                'services' => ['required', 'array', 'min:1'],
                'services.*' => ['string', Rule::in(['apes-cic', 'shelter-rescue', 'pet-care-clinic'])],
                'contact_preferences_confirmed' => ['accepted'],
            ],
        ), ClientIdentityRules::messages());
        $validated['date_of_birth'] = ClientIdentityRules::normaliseDateOfBirth($validated['date_of_birth']);

        $existingProfile = $managedUser->profile;
        $previousAvatarPath = $existingProfile?->avatar_path;
        $payload = [
            'preferred_name' => $validated['preferred_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'organization' => $validated['organization'] ?? null,
            'support_needs' => $validated['support_needs'] ?? null,
        ] + $onboarding->profilePayload($validated);

        if ($request->hasFile('avatar')) {
            $payload['avatar_path'] = $secureUploadService->storeImage(
                $request->file('avatar'),
                'avatars',
                'avatar',
            );
        }

        $userProfile = $managedUser->profile()->firstOrNew(['user_id' => $managedUser->id]);
        $userProfile->fill($payload);
        $changedFields = array_values(array_diff(array_keys($userProfile->getDirty()), ['user_id']));
        $userProfile->save();
        $managedUser->forceFill([
            'name' => PersonName::display(
                $validated['first_name'],
                $validated['last_name'],
                $managedUser->name,
            ),
        ])->save();
        $managedUser->serviceSelections()->whereNotIn('sub_core_key', $validated['services'])->delete();
        foreach ($validated['services'] as $service) {
            $managedUser->serviceSelections()->firstOrCreate(['sub_core_key' => $service]);
        }
        $preferences->update(
            $managedUser,
            $request->user(),
            $onboarding->contactChoices($request),
            'preferences',
        );

        if ($request->hasFile('avatar') && is_string($previousAvatarPath) && $previousAvatarPath !== '' && $previousAvatarPath !== $userProfile->avatar_path) {
            $secureUploadService->deleteIfPresent($previousAvatarPath);
        }

        $auditLogger->record('profile.updated', $request->user(), $userProfile, [
            'target_user_id' => $managedUser->id,
            'changed' => $changedFields,
            'avatar_updated' => $request->hasFile('avatar'),
        ]);

        return redirect()
            ->route($this->accountShowRouteName($managedUser), $managedUser)
            ->with('status', __('admin.flash.public_profile_updated'));
    }

    public function updateStaffProfile(
        Request $request,
        string $user,
        AuthorizationProfile $profile,
        AuthorizationMutationService $mutations,
        SecureUploadService $secureUploadService,
        AuditLogger $auditLogger,
        UkPhoneNumber $phones,
    ): RedirectResponse {
        Gate::authorize('admin.users.manage');
        $managedUser = User::query()->findOrFail($user);
        abort_unless($mutations->canManageTarget($request->user(), $managedUser), 403);
        abort_unless($profile->hasDirectoryProtectedEligibility($managedUser), 403);

        $request->merge([
            'work_phone' => $phones->normalize($request->input('work_phone'), 'work_phone', false),
        ]);
        $validated = $request->validate([
            'job_title' => ['nullable', 'string', 'max:255'],
            'team' => ['nullable', 'string', Rule::in(StaffProfile::teams())],
            'work_phone' => ['nullable', 'string', 'max:32', 'regex:/^\+44\d{9,10}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $existing = $managedUser->staffProfile;
        $previousPhotoPath = $existing?->photo_path;
        $payload = [
            'job_title' => $validated['job_title'] ?? null,
            'team' => $validated['team'] ?? null,
            'work_phone' => $validated['work_phone'] ?? null,
        ];

        if ($request->hasFile('photo')) {
            $payload['photo_path'] = $secureUploadService->storeImage(
                $request->file('photo'),
                'staff-photos',
                'photo',
            );
        }

        $staffProfile = $managedUser->staffProfile()->updateOrCreate(
            ['user_id' => $managedUser->id],
            $payload,
        );

        if (
            $request->hasFile('photo')
            && is_string($previousPhotoPath)
            && $previousPhotoPath !== ''
            && $previousPhotoPath !== $staffProfile->photo_path
        ) {
            $secureUploadService->deleteIfPresent($previousPhotoPath);
        }

        $auditLogger->record('staff_profile.updated', $request->user(), $staffProfile, [
            'target_user_id' => $managedUser->id,
            'photo_updated' => $request->hasFile('photo'),
        ]);

        return redirect()
            ->route($this->accountShowRouteName($managedUser), $managedUser)
            ->with('status', __('admin.flash.staff_profile_updated'));
    }

    public function staffPhoto(
        string $user,
        StaffProfilePhotoResponder $photos,
    ): StreamedResponse {
        Gate::authorize('admin.users.view');
        $managedUser = User::query()->findOrFail($user);

        return $photos->response($managedUser->staffProfile);
    }

    public function resetLocalPassword(
        Request $request,
        string $user,
        LocalPublicPasswordResetService $passwordResets,
    ): RedirectResponse {
        $managedUser = User::query()->findOrFail($user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless($this->hubViewerCanManageAccess($actor, $managedUser), 403);
        $validated = $request->validate([
            'confirm' => ['accepted'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $temporaryPassword = $passwordResets->reset(
                $actor,
                $managedUser,
                $validated['reason'],
            );
        } catch (DomainException $exception) {
            abort(403, $exception->getMessage());
        }

        return redirect()
            ->route($this->accountShowRouteName($managedUser), $managedUser)
            ->with(
                'status',
                __('admin.flash.temporary_password_generated'),
            )
            ->with('temporary_password', $temporaryPassword);
    }

    public function createAccountFromProfile(
        Request $request,
        string $user,
        StaffClientAccountCreator $creator,
    ): RedirectResponse {
        Gate::authorize('admin.users.manage');
        $managedUser = User::query()->findOrFail($user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless($this->hubViewerCanManageAccess($actor, $managedUser), 403);

        $request->validate([
            'confirm_create_account' => ['accepted'],
        ]);

        $creator->createAccountFromProfile($actor, $managedUser);

        return redirect()
            ->route($this->accountShowRouteName($managedUser), [
                'user' => $managedUser,
                'tab' => 'account_management',
            ])
            ->with('status', __('admin.flash.myapes_account_created'));
    }

    public function resendSignInDetails(
        Request $request,
        string $user,
        StaffClientAccountCreator $creator,
    ): RedirectResponse {
        Gate::authorize('admin.users.manage');
        $managedUser = User::query()->findOrFail($user);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless($this->hubViewerCanManageAccess($actor, $managedUser), 403);

        $request->validate([
            'confirm_resend' => ['accepted'],
        ]);

        $creator->resendSignInDetails($actor, $managedUser);

        return redirect()
            ->route($this->accountShowRouteName($managedUser), [
                'user' => $managedUser,
                'tab' => 'account_management',
            ])
            ->with('status', __('admin.flash.sign_in_details_resent'));
    }

    public function chasePendingFirstLogin(
        Request $request,
        string $user,
        PendingFirstLoginChaseService $chase,
    ): RedirectResponse {
        Gate::authorize('admin.users.manage');
        $managedUser = User::query()->findOrFail($user);
        $request->validate([
            'confirm_chase' => ['accepted'],
        ]);

        try {
            $chase->chase($request->user(), $managedUser);
        } catch (DomainException $exception) {
            abort(403, $exception->getMessage());
        }

        return redirect()
            ->route($this->accountShowRouteName($managedUser), $managedUser)
            ->with(
                'status',
                __('admin.flash.staff_login_reminder_sent'),
            );
    }

    private function accountShowRouteName(User $user): string
    {
        return app(AccountClassifier::class)->isStaffSide($user)
            ? 'admin.staff-accounts.show'
            : 'admin.public-accounts.show';
    }
}
