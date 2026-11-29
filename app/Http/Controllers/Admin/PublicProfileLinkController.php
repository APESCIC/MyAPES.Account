<?php

namespace App\Http\Controllers\Admin;

use App\Core\Accounts\User;
use App\Http\Controllers\Concerns\HandlesProfileLinkHttp;
use App\Http\Controllers\Controller;
use App\Services\ProfileLinkService;
use App\Services\ProfileUnlinkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Admin mirror for profile link and unlink (#959, #961).
 */
class PublicProfileLinkController extends Controller
{
    use HandlesProfileLinkHttp;

    public function create(Request $request, string $user): View|RedirectResponse
    {
        Gate::authorize('admin.public-profiles.manage');
        $subject = User::query()->findOrFail($user);
        [$showRoute, $view] = $this->adminLinkPresentation($subject);

        return $this->profileLinkCreate(
            $request,
            $subject,
            $view,
            $showRoute.'.link-profile',
            $showRoute.'.link-profile.store',
            $showRoute.'.show',
            'user',
        );
    }

    public function store(Request $request, string $user, ProfileLinkService $links): RedirectResponse
    {
        Gate::authorize('admin.public-profiles.manage');
        $subject = User::query()->findOrFail($user);
        [$showRoute] = $this->adminLinkPresentation($subject);

        return $this->profileLinkStore($request, $subject, $links, $showRoute.'.show', 'user');
    }

    public function unlink(Request $request, string $user, ProfileUnlinkService $unlinks): RedirectResponse
    {
        Gate::authorize('admin.public-profiles.manage');
        $subject = User::query()->findOrFail($user);
        [$showRoute] = $this->adminLinkPresentation($subject);

        return $this->profileUnlinkStore($request, $subject, $unlinks, $showRoute.'.show', 'user');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function adminLinkPresentation(User $subject): array
    {
        if ($subject->isProfileOnly()) {
            return ['admin.public-profiles', 'admin.public-profiles.link-profile'];
        }

        return ['admin.public-accounts', 'admin.public-accounts.link-profile'];
    }
}