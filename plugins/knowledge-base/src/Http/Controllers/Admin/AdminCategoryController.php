<?php

namespace Plugins\KnowledgeBase\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;
use Plugins\KnowledgeBase\Services\KnowledgeBaseArticleAdmin;

class AdminCategoryController extends Controller
{
    public function store(Request $request, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $admin->createCategory($request->user(), $validated);

        return redirect()
            ->route('admin.knowledge-base.index')
            ->with('status', __('knowledge_base::ui.admin.category_saved'));
    }

    public function update(Request $request, KnowledgeBaseCategory $category, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $admin->updateCategory($request->user(), $category, $validated);

        return redirect()
            ->route('admin.knowledge-base.index', ['category' => $category->id])
            ->with('status', __('knowledge_base::ui.admin.category_saved'));
    }

    public function destroy(Request $request, KnowledgeBaseCategory $category, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $request->validate(['confirm_delete' => ['accepted']]);

        $admin->deleteCategory($request->user(), $category);

        return redirect()
            ->route('admin.knowledge-base.index')
            ->with('status', __('knowledge_base::ui.admin.category_deleted'));
    }

    public function move(Request $request, KnowledgeBaseCategory $category, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $admin->moveCategory($category, $validated['direction']);

        return redirect()->route('admin.knowledge-base.index');
    }
}