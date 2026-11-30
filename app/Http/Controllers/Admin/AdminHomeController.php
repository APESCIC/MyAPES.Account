<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAuthorization;
use App\Services\AdminAnalyticsAggregator;
use App\Services\AuthorizationProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin home: overview for full administrators, Forms for holders only (#998).
 */
final class AdminHomeController extends Controller
{
    public function __invoke(
        Request $request,
        StaffAdminController $overview,
        FormHubAuthorization $formsAccess,
        AdminAnalyticsAggregator $analytics,
        AuthorizationProfile $profile,
    ): View|RedirectResponse {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($formsAccess->hasFullAdminPanel($user)) {
            return $overview($request, $analytics, $profile);
        }

        abort_unless($formsAccess->canAccess($user), 403);

        return redirect()->route('admin.forms.index');
    }
}