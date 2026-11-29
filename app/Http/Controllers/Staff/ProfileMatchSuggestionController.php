<?php

namespace App\Http\Controllers\Staff;

use App\Core\Accounts\ProfileMatchSuggestion;
use App\Http\Controllers\Concerns\ReviewsProfileMatchSuggestions;
use App\Http\Controllers\Controller;
use App\Services\AuthorizationProfile;
use App\Services\ProfileMatchSuggestionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Staff review queue for partial profile matches (#958).
 */
class ProfileMatchSuggestionController extends Controller
{
    use ReviewsProfileMatchSuggestions;

    public function index(Request $request): View
    {
        Gate::authorize(AuthorizationProfile::PERMISSION_CLIENT_MANAGE);

        return $this->matchSuggestionIndex(
            'clients.match-suggestions.index',
            'clients.index',
        );
    }

    public function approve(
        Request $request,
        int $suggestion,
        ProfileMatchSuggestionService $service,
    ): RedirectResponse {
        Gate::authorize(AuthorizationProfile::PERMISSION_CLIENT_MANAGE);

        $model = ProfileMatchSuggestion::query()->findOrFail($suggestion);

        return $this->approveMatchSuggestion($request, $model, $service, 'clients.match-suggestions.index');
    }

    public function reject(
        Request $request,
        int $suggestion,
        ProfileMatchSuggestionService $service,
    ): RedirectResponse {
        Gate::authorize(AuthorizationProfile::PERMISSION_CLIENT_MANAGE);

        $model = ProfileMatchSuggestion::query()->findOrFail($suggestion);

        return $this->rejectMatchSuggestion($request, $model, $service, 'clients.match-suggestions.index');
    }
}