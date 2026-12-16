<?php

namespace App\Http\Controllers;

use App\Services\AccountConsentsRegister;
use App\Services\AccountDownloadStatus;
use App\Services\AccountMyRequests;
use App\Services\AccountSettingsViewData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AccountSettingsController extends Controller
{
    public function __construct(
        private readonly AccountSettingsViewData $viewData,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();

        return view('account.show', [
            'activeAccountTab' => 'account',
            'user' => $user,
            ...$this->viewData->accountTab($user),
        ]);
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $staffDirectory = $this->viewData->usesStaffDirectoryProfile($user);

        return view('account.profile', [
            'activeAccountTab' => 'profile',
            'user' => $user,
            'usesStaffDirectoryProfile' => $staffDirectory,
            ...($staffDirectory ? $this->viewData->staffProfileTab($user) : $this->viewData->profileTab($user)),
        ]);
    }

    public function security(Request $request): View
    {
        $user = $request->user();

        return view('account.security', [
            'activeAccountTab' => 'security',
            'user' => $user,
            ...$this->viewData->securityTab($user, $request),
        ]);
    }

    public function requests(Request $request, AccountMyRequests $requests): View
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        return view('account.requests', [
            'activeAccountTab' => 'requests',
            'user' => $user,
            'myRequests' => $requests->forUser($user),
        ]);
    }

    public function consents(Request $request, AccountConsentsRegister $consents): View
    {
        $user = $request->user();
        abort_unless($user !== null, 401);
        $privacy = $this->viewData->privacyTab($user);
        $confirmedAt = $privacy['preference']?->confirmed_at?->timezone((string) config('app.timezone'))->format('j F Y, H:i');

        return view('account.consents', [
            'activeAccountTab' => 'consents',
            'user' => $user,
            ...$privacy,
            'confirmedAt' => $confirmedAt,
            'formConsents' => $consents->forUser($user),
        ]);
    }

    public function download(Request $request, AccountDownloadStatus $status): View
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        return view('account.download', [
            'activeAccountTab' => 'download',
            'user' => $user,
            'downloadStatus' => $status->forUser($user),
        ]);
    }

    public function privacy(Request $request): View
    {
        $user = $request->user();

        return view('account.privacy', [
            'activeAccountTab' => 'privacy',
            'user' => $user,
            ...$this->viewData->privacyTab($user),
        ]);
    }

    public function legacyProfileRedirect(): View
    {
        return view('account.legacy-profile-redirect');
    }
}
