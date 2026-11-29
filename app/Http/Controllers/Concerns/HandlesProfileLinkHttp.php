<?php

namespace App\Http\Controllers\Concerns;

use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ProfileLinkFieldComparison;
use App\Services\ProfileLinkService;
use App\Services\ProfileUnlinkService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait HandlesProfileLinkHttp
{
    protected function profileLinkCreate(
        Request $request,
        User $anchor,
        string $view,
        string $linkRoute,
        string $storeRoute,
        string $showRoute,
        string $showRouteParam,
    ): View|RedirectResponse {
        $this->abortIfProtected($anchor);

        $counterpartId = $request->integer('counterpart_id');
        $counterpart = $counterpartId > 0
            ? User::query()->with('profile')->find($counterpartId)
            : null;

        if ($counterpart !== null) {
            try {
                [$account, $profile] = $this->resolveLinkParties($anchor, $counterpart);
            } catch (ValidationException $exception) {
                return redirect()
                    ->route($showRoute, [$showRouteParam => $anchor, 'tab' => 'account_management'])
                    ->withErrors($exception->errors());
            }

            $comparison = app(ProfileLinkFieldComparison::class)->compare($account, $profile);

            return view($view, [
                'anchor' => $anchor,
                'counterpart' => $counterpart,
                'account' => $account,
                'profile' => $profile,
                'fields' => $comparison,
                'linkRoute' => $linkRoute,
                'storeRoute' => $storeRoute,
                'showRoute' => $showRoute,
                'showRouteParam' => $showRouteParam,
                'confirmed' => true,
            ]);
        }

        return view($view, [
            'anchor' => $anchor,
            'counterpart' => null,
            'account' => null,
            'profile' => null,
            'fields' => [],
            'linkRoute' => $linkRoute,
            'storeRoute' => $storeRoute,
            'showRoute' => $showRoute,
            'showRouteParam' => $showRouteParam,
            'confirmed' => false,
        ]);
    }

    protected function profileLinkStore(
        Request $request,
        User $anchor,
        ProfileLinkService $links,
        string $showRoute,
        string $showRouteParam,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $this->abortIfProtected($anchor);

        $validated = $request->validate([
            'counterpart_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:500'],
            'confirm_link' => ['accepted'],
        ]);

        $counterpart = User::query()->with('profile')->findOrFail($validated['counterpart_id']);

        try {
            [$account, $profile] = $this->resolveLinkParties($anchor, $counterpart);
            $links->link($account, $profile, $actor, $validated['reason']);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'counterpart_id' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route($showRoute, [$showRouteParam => $anchor, 'tab' => 'account_management'])
            ->with('status', __('profile_matching.flash.profile_linked'));
    }

    protected function profileUnlinkStore(
        Request $request,
        User $anchor,
        ProfileUnlinkService $unlinks,
        string $showRoute,
        string $showRouteParam,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $this->abortIfProtected($anchor);

        $validated = $request->validate([
            'profile_link_id' => ['required', 'integer', 'exists:profile_links,id'],
            'reason' => ['required', 'string', 'max:500'],
            'confirm_unlink' => ['accepted'],
        ]);

        $link = ProfileLink::query()->findOrFail($validated['profile_link_id']);

        if ($link->account_user_id !== $anchor->id && $link->profile_user_id !== $anchor->id) {
            abort(404);
        }

        try {
            $unlinks->unlink($link, $actor, $validated['reason']);
        } catch (DomainException $exception) {
            return back()->withErrors(['reason' => $exception->getMessage()]);
        }

        return redirect()
            ->route($showRoute, [$showRouteParam => $anchor, 'tab' => 'account_management'])
            ->with('status', __('profile_matching.flash.profile_unlinked'));
    }

    /**
     * @return array{0: User, 1: User}
     */
    protected function resolveLinkParties(User $anchor, User $counterpart): array
    {
        if ($anchor->is($counterpart)) {
            throw ValidationException::withMessages([
                'counterpart_id' => __('profile_matching.validation.same_user'),
            ]);
        }

        if ($anchor->isProfileOnly() && $counterpart->canAuthenticateLocally()) {
            return [$counterpart, $anchor];
        }

        if ($counterpart->isProfileOnly() && $anchor->canAuthenticateLocally()) {
            return [$anchor, $counterpart];
        }

        throw ValidationException::withMessages([
            'counterpart_id' => __('profile_matching.validation.invalid_pair'),
        ]);
    }

    protected function abortIfProtected(User $user): void
    {
        abort_if(app(AuthorizationProfile::class)->hasDirectoryProtectedEligibility($user), 404);
    }
}