<?php

namespace App\Http\Controllers\Admin;

use App\Core\Accounts\ProfileMatchSuggestion;
use App\Http\Controllers\Concerns\ReviewsProfileMatchSuggestions;
use App\Http\Controllers\Controller;
use App\Services\ProfileMatchSuggestionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Admin mirror of the profile match review queue (#958).
 */
class ProfileMatchSuggestionController extends Controller
{
    use ReviewsProfileMatchSuggestions;

    public function index(Request $request): View
    {
        Gate::authorize('admin.public-profiles.manage');

        return $this->matchSuggestionIndex(
            'admin.public-profiles.match-suggestions.index',
            'admin.public-profiles.index',
        );
    }

    public function approve(
        Request $request,
        int $suggestion,
        ProfileMatchSuggestionService $service,
    ): RedirectResponse {
        Gate::authorize('admin.public-profiles.manage');

        $model = ProfileMatchSuggestion::query()->findOrFail($suggestion);

        return $this->approveMatchSuggestion($request, $model, $service, 'admin.public-profiles.match-suggestions.index');
    }

    public function reject(
        Request $request,
        int $suggestion,
        ProfileMatchSuggestionService $service,
    ): RedirectResponse {
        Gate::authorize('admin.public-profiles.manage');

        $model = ProfileMatchSuggestion::query()->findOrFail($suggestion);

        return $this->rejectMatchSuggestion($request, $model, $service, 'admin.public-profiles.match-suggestions.index');
    }
}