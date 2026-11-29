<?php

namespace App\Http\Controllers\Auth;

use App\Core\Accounts\ProfileMatchAttempt;
use App\Core\Accounts\User;
use App\Http\Controllers\Controller;
use App\Services\ProfileLinkService;
use App\Services\ProfileMatchAttemptService;
use App\Services\ProfileMatchingService;
use App\Services\ProfileMatchSuggestionService;
use App\Support\ClientIdentityRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileMatchController extends Controller
{
    public const SESSION_PENDING = 'profile_match_pending';

    public const SESSION_COMPLETED = 'profile_match_completed';

    public function __construct(
        private readonly ProfileMatchingService $matcher,
        private readonly ProfileLinkService $links,
        private readonly ProfileMatchSuggestionService $suggestions,
        private readonly ProfileMatchAttemptService $attempts,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $redirect = $this->guardStep($request);
        if ($redirect !== null) {
            return $redirect;
        }

        return view('auth.public-register-profile-match');
    }

    public function submit(Request $request): RedirectResponse
    {
        $redirect = $this->guardStep($request);
        if ($redirect !== null) {
            return $redirect;
        }

        /** @var User $user */
        $user = $request->user();
        $ip = $request->ip();

        if ($this->attempts->isRateLimited($user, $ip)) {
            $this->attempts->record($user, $ip, ProfileMatchAttempt::OUTCOME_RATE_LIMITED);

            return $this->completeWithNeutral($request);
        }

        $validated = $request->validate([
            'date_of_birth' => ClientIdentityRules::nameAndDobRules()['date_of_birth'],
            'postcode' => ClientIdentityRules::addressAndMobileRules()['postcode'],
            'address_line_1' => ClientIdentityRules::addressAndMobileRules()['address_line_1'],
        ], ClientIdentityRules::messages());

        $validated['date_of_birth'] = ClientIdentityRules::normaliseDateOfBirth($validated['date_of_birth']);

        $user->loadMissing('profile');
        $profile = $user->profile;

        $input = $this->matcher->normaliseInput([
            'first_name' => $profile?->first_name,
            'last_name' => $profile?->last_name,
            'date_of_birth' => $validated['date_of_birth'],
            'postcode' => $validated['postcode'],
            'address_line_1' => $validated['address_line_1'],
            'email' => $user->email,
        ]);

        $exact = $this->matcher->findExact($input, $user->id);
        if ($exact !== null) {
            $this->links->link($user, $exact->user, $user, 'registration');
            $this->attempts->record($user, $ip, ProfileMatchAttempt::OUTCOME_EXACT);

            return $this->complete($request, __('auth.register.profile_match.linked_success'));
        }

        $partials = $this->matcher->findPartial($input, $user->id);
        if ($partials->isNotEmpty()) {
            $this->suggestions->suggestPartials($user, $partials);
            $this->attempts->record($user, $ip, ProfileMatchAttempt::OUTCOME_PARTIAL);
        } else {
            $this->attempts->record($user, $ip, ProfileMatchAttempt::OUTCOME_NONE);
        }

        return $this->completeWithNeutral($request);
    }

    public function skip(Request $request): RedirectResponse
    {
        $redirect = $this->guardStep($request);
        if ($redirect !== null) {
            return $redirect;
        }

        /** @var User $user */
        $user = $request->user();
        $this->attempts->record($user, $request->ip(), ProfileMatchAttempt::OUTCOME_SKIPPED);

        return $this->complete($request, null);
    }

    private function guardStep(Request $request): ?RedirectResponse
    {
        if (! $request->user() instanceof User) {
            return redirect()->route('public.login');
        }

        if ($request->session()->get(self::SESSION_COMPLETED) === true) {
            return redirect()->route('verification.notice');
        }

        if ($request->session()->get(self::SESSION_PENDING) !== true) {
            return redirect()->route('verification.notice');
        }

        return null;
    }

    private function completeWithNeutral(Request $request): RedirectResponse
    {
        return $this->complete($request, __('auth.register.profile_match.neutral_result'));
    }

    private function complete(Request $request, ?string $status): RedirectResponse
    {
        $request->session()->forget(self::SESSION_PENDING);
        $request->session()->put(self::SESSION_COMPLETED, true);

        $redirect = redirect()->route('verification.notice');
        if ($status !== null && $status !== '') {
            $redirect = $redirect->with('status', $status);
        }

        return $redirect;
    }
}