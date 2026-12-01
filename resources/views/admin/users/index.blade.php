@extends('layouts.app')

@section('title', $listTitle.' | '.__('workspace.app_name'))

@section('content')
    <section class="panel" aria-labelledby="admin-users-title">
        <h1 id="admin-users-title">{{ $listTitle }}</h1>
        <p class="muted">{{ __('admin.users.search_accounts_and_review_their_identity_status_and_effecti') }}</p>
        @if(($filters['account_type'] ?? '') === 'staff' && \App\Core\Auth\DirectorySource::configured() === \App\Core\Auth\DirectorySource::Oidc)
            <p class="muted">{{ __('admin.users.oidc_staff_appear_after_first_sign_in') }}</p>
        @endif
        <p>
            <a href="{{ route('admin.users.index', ['account_type' => 'public']) }}">{{ __('admin.nav.public_users') }}</a>
            ·
            <a href="{{ route('admin.users.index', ['account_type' => 'staff']) }}">{{ __('admin.nav.staff') }}</a>
            @if($showAllAccountsLink)
                ·
                <a href="{{ route('admin.users.index') }}">{{ __('admin.users.all_accounts') }}</a>
            @endif
        </p>

        <form method="get" action="{{ route('admin.users.index') }}">
            @if(! empty($filters['account_type']))
                <input type="hidden" name="account_type" value="{{ $filters['account_type'] }}">
            @endif
            <div class="row">
                <div>
                    <label for="user-search">{{ __('admin.users.search_name_or_email') }}</label>
                    <input id="user-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100">
                </div>
                <div>
                    <label for="identity-type">{{ __('admin.users.identity_source') }}</label>
                    <select id="identity-type" name="identity_type">
                        <option value="">{{ __('admin.users.all_identity_sources') }}</option>
                        @foreach($identityTypes as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['identity_type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="user-status">{{ __('admin.access.status') }}</label>
                    <select id="user-status" name="status">
                        <option value="">{{ __('admin.access.all_statuses') }}</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('admin.users.active') }}</option>
                        <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>{{ __('admin.overview.suspended') }}</option>
                        @if(($filters['account_type'] ?? '') === 'public')
                            <option value="unclaimed_invited" @selected(($filters['status'] ?? '') === 'unclaimed_invited')>{{ __('admin.users.unclaimed_invited') }}</option>
                        @endif
                    </select>
                </div>
                @if(($filters['account_type'] ?? '') === 'staff')
                    <div>
                        <label for="staff-type">{{ __('admin.users.staff_role') }}</label>
                        <select id="staff-type" name="staff_type">
                            <option value="">{{ __('admin.users.all_staff_roles') }}</option>
                            @foreach($staffTypes as $type)
                                <option value="{{ $type }}" @selected(($filters['staff_type'] ?? '') === $type)>{{ __('admin.users.staff_types')[$type] }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label for="protected-role">{{ __('admin.users.protected_role') }}</label>
                        <select id="protected-role" name="protected_role">
                            <option value="">{{ __('admin.users.all_protected_roles') }}</option>
                            @foreach($protectedRoles as $role)
                                <option value="{{ $role }}" @selected(($filters['protected_role'] ?? '') === $role)>{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
            <div class="actions">
                <button type="submit">{{ __('admin.access.apply_filters') }}</button>
                <a href="{{ $clearFiltersUrl }}">{{ __('admin.access.clear_filters') }}</a>
            </div>
        </form>
    </section>

    <section class="panel" aria-labelledby="user-results-title">
        <h2 id="user-results-title">{{ __('admin.users.user_results') }}</h2>
        <table>
            <caption>{{ $users->total() }} users, ordered by name and account ID</caption>
            <thead>
            <tr>
                <th scope="col">{{ __('admin.users.account') }}</th>
                <th scope="col">{{ __('admin.users.identity') }}</th>
                <th scope="col">{{ __('admin.access.status') }}</th>
                @if(! empty($showProfileColumns))
                    <th scope="col">{{ __('clients.fields.date_of_birth') }}</th>
                    <th scope="col">{{ __('clients.fields.postcode') }}</th>
                @else
                    <th scope="col">{{ __('admin.users.protected_role') }}</th>
                @endif
                <th scope="col">{{ __('admin.access.action') }}</th>
            </tr>
            </thead>
            <tbody>
            @forelse($users as $user)
                <tr>
                    <td>
                        <strong>{{ $user->name }}</strong>
                        @if(in_array($user->id, $adminUserIds, true))
                            <span class="status" data-badge="admin">{{ __('admin.users.admin_badge') }}</span>
                        @endif
                        @foreach($clinicalBadges[$user->id] ?? [] as $clinicalTitle)
                            <span class="status" data-badge="clinical">{{ $clinicalTitle }}</span>
                        @endforeach
                        @if(in_array($user->id, $unmappedUserIds, true))
                            @if($accessGroupsUrl !== null)
                                <a class="status" data-badge="unmapped" href="{{ $accessGroupsUrl }}">{{ __('admin.users.no_cloudron_group_mapped') }}</a>
                            @else
                                <span class="status" data-badge="unmapped">{{ __('admin.users.no_cloudron_group_mapped') }}</span>
                            @endif
                        @endif
                        <br><span class="muted">{{ $user->email }}</span>
                    </td>
                    <td>
                        {{ $identityTypes[$user->identity_type] ?? 'Unknown' }}
                        @if($user->identity_type === \App\Core\Accounts\User::IDENTITY_CLOUDRON_OIDC && blank($user->oidc_sub))
                            <br><span class="status">{{ __('admin.users.pending_first_login') }}</span>
                        @endif
                        @if($user->invited_unclaimed_flagged_at !== null)
                            <br><span class="status">{{ __('admin.users.unclaimed_invited') }}</span>
                        @endif
                    </td>
                    <td>{{ $user->suspended_at === null ? __('admin.users.active') : __('admin.overview.suspended') }}</td>
                    @if(! empty($showProfileColumns))
                        <td>{{ $user->profile?->date_of_birth?->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $user->profile?->postcode ?: '—' }}</td>
                    @else
                        <td>{{ $authorizationProfile->effectiveProtectedRole($user) ?? __('admin.access.none') }}</td>
                    @endif
                    <td>
                        @php
                            $rowShowRoute = ! empty($showProfileColumns)
                                ? 'admin.public-profiles.show'
                                : (app(\App\Core\Accounts\AccountClassifier::class)->isStaffSide($user)
                                    ? 'admin.staff-accounts.show'
                                    : 'admin.public-accounts.show');
                        @endphp
                        <a href="{{ route($rowShowRoute, $user) }}">{{ __('admin.users.view_user') }}</a>
                        @if(in_array($user->id, $resettableUserIds, true))
                            · <a href="{{ route($rowShowRoute, ['user' => $user, 'tab' => 'account_management']) }}#local-password">{{ __('admin.users.reset_password') }}</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ ! empty($showProfileColumns) ? 6 : 5 }}">{{ __('admin.users.no_users_match_these_filters') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $users->links() }}
    </section>
@endsection
