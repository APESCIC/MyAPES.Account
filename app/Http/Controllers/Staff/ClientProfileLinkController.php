<?php

namespace App\Http\Controllers\Staff;

use App\Core\Accounts\User;
use App\Http\Controllers\Concerns\HandlesProfileLinkHttp;
use App\Http\Controllers\Controller;
use App\Services\AuthorizationProfile;
use App\Services\ProfileLinkService;
use App\Services\ProfileUnlinkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Staff-assisted profile link and unlink (#959, #961).
 */
class ClientProfileLinkController extends Controller
{
    use HandlesProfileLinkHttp;

    public function create(Request $request, User $client): View|RedirectResponse
    {
        Gate::authorize(AuthorizationProfile::PERMISSION_CLIENT_MANAGE);

        return $this->profileLinkCreate(
            $request,
            $client,
            'clients.link-profile',
            'clients.link-profile',
            'clients.link-profile.store',
            'clients.show',
            'client',
        );
    }

    public function store(Request $request, User $client, ProfileLinkService $links): RedirectResponse
    {
        Gate::authorize(AuthorizationProfile::PERMISSION_CLIENT_MANAGE);

        return $this->profileLinkStore($request, $client, $links, 'clients.show', 'client');
    }

    public function unlink(Request $request, User $client, ProfileUnlinkService $unlinks): RedirectResponse
    {
        Gate::authorize(AuthorizationProfile::PERMISSION_CLIENT_MANAGE);

        return $this->profileUnlinkStore($request, $client, $unlinks, 'clients.show', 'client');
    }
}