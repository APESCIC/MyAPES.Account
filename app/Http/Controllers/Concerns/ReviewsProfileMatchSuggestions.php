<?php

namespace App\Http\Controllers\Concerns;

use App\Core\Accounts\ProfileMatchSuggestion;
use App\Core\Accounts\User;
use App\Services\ProfileLinkFieldComparison;
use App\Services\ProfileMatchSuggestionService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait ReviewsProfileMatchSuggestions
{
    protected function matchSuggestionIndex(
        string $view,
        string $backRoute,
    ): View {
        $suggestions = ProfileMatchSuggestion::query()
            ->where('status', ProfileMatchSuggestion::STATUS_SUGGESTED)
            ->with(['accountUser.profile', 'profileUser.profile'])
            ->latest('id')
            ->paginate(25);

        $comparison = app(ProfileLinkFieldComparison::class);

        $rows = $suggestions->getCollection()->map(function (ProfileMatchSuggestion $suggestion) use ($comparison): array {
            $account = $suggestion->accountUser;
            $profile = $suggestion->profileUser;

            return [
                'suggestion' => $suggestion,
                'fields' => ($account instanceof User && $profile instanceof User)
                    ? $comparison->compare($account, $profile)
                    : [],
            ];
        });

        $suggestions->setCollection($rows);

        return view($view, [
            'suggestions' => $suggestions,
            'backRoute' => $backRoute,
        ]);
    }

    protected function approveMatchSuggestion(
        Request $request,
        ProfileMatchSuggestion $suggestion,
        ProfileMatchSuggestionService $service,
        string $indexRoute,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $service->approve($suggestion, $actor, $validated['reason']);
        } catch (DomainException $exception) {
            return back()->withErrors(['reason' => $exception->getMessage()]);
        }

        return redirect()
            ->route($indexRoute)
            ->with('status', __('profile_matching.flash.suggestion_approved'));
    }

    protected function rejectMatchSuggestion(
        Request $request,
        ProfileMatchSuggestion $suggestion,
        ProfileMatchSuggestionService $service,
        string $indexRoute,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $service->reject($suggestion, $actor, $validated['reason']);
        } catch (DomainException $exception) {
            return back()->withErrors(['reason' => $exception->getMessage()]);
        }

        return redirect()
            ->route($indexRoute)
            ->with('status', __('profile_matching.flash.suggestion_rejected'));
    }
}