<?php

namespace Plugins\Recruitment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\ModuleSettingsService;
use App\Support\WorkflowLabels;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Recruitment\RecruitmentAudience;

class RecruitmentBoardController extends Controller
{
    public function index(Request $request, ModuleSettingsService $moduleSettings): View
    {
        abort_unless($moduleSettings->recruitmentPublicBoardEnabled(), 404);
        $this->denyExcludedAudience($request);

        $category = $request->query('category');
        if (is_string($category) && $category !== '' && ! in_array($category, RecruitmentRole::CATEGORIES, true)) {
            abort(404);
        }

        $selectedCategory = is_string($category) && $category !== ''
            ? $category
            : null;

        $roles = RecruitmentRole::query()
            ->open()
            ->when(
                $selectedCategory !== null,
                static fn ($query) => $query->where('category', $selectedCategory),
            )
            ->latest('published_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('recruitment::public.index', [
            'roles' => $roles,
            'categories' => RecruitmentRole::CATEGORIES,
            'selectedCategory' => $selectedCategory,
            'categoryLabels' => $this->categoryLabels(),
            'publicApplyEnabled' => $moduleSettings->recruitmentPublicApplyEnabled(),
        ]);
    }

    public function show(Request $request, RecruitmentRole $recruitmentRole, ModuleSettingsService $moduleSettings): View
    {
        abort_unless($moduleSettings->recruitmentPublicBoardEnabled(), 404);
        $this->denyExcludedAudience($request);
        abort_unless($recruitmentRole->isOpen(), 404);

        $user = $request->user();
        $existingApplication = null;
        $canApply = false;
        $publicApplyEnabled = $moduleSettings->recruitmentPublicApplyEnabled();

        if ($user !== null && $publicApplyEnabled) {
            $existingApplication = RecruitmentApplication::query()
                ->where('recruitment_role_id', $recruitmentRole->id)
                ->where('user_id', $user->id)
                ->first();
            $canApply = $existingApplication === null
                && Gate::forUser($user)->allows('create', [RecruitmentApplication::class, $recruitmentRole]);
        } elseif ($user !== null) {
            $existingApplication = RecruitmentApplication::query()
                ->where('recruitment_role_id', $recruitmentRole->id)
                ->where('user_id', $user->id)
                ->first();
        }

        return view('recruitment::public.show', [
            'role' => $recruitmentRole->loadMissing('questions'),
            'categoryLabels' => $this->categoryLabels(),
            'existingApplication' => $existingApplication,
            'canApply' => $canApply,
            'publicApplyEnabled' => $publicApplyEnabled,
            'statusLabels' => WorkflowLabels::options('status', RecruitmentApplication::STATUSES),
            'volunteerForm' => RecruitmentForm::liveForRole($recruitmentRole),
        ]);
    }

    /**
     * Apply from the public board (#465): signed-out visitors sign in or
     * register first, then return to the application form.
     */
    public function startApply(Request $request, RecruitmentRole $recruitmentRole, ModuleSettingsService $moduleSettings): RedirectResponse
    {
        abort_unless($moduleSettings->recruitmentPublicBoardEnabled(), 404);
        $this->denyExcludedAudience($request);
        abort_unless($recruitmentRole->isOpen(), 404);

        $formUrl = route('recruitment.show', $recruitmentRole).'#apply';

        if ($request->user() !== null) {
            return redirect()->to($formUrl);
        }

        $request->session()->put('url.intended', $formUrl);

        return redirect()->route($request->query('via') === 'register' ? 'public.register' : 'public.login');
    }

    private function denyExcludedAudience(Request $request): void
    {
        abort_if(app(RecruitmentAudience::class)->denies($request->user()), 403);
    }

    /**
     * @return array<string, string>
     */
    private function categoryLabels(): array
    {
        return WorkflowLabels::options('recruitment_category', RecruitmentRole::CATEGORIES);
    }
}
