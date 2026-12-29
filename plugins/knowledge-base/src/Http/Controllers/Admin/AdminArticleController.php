<?php

namespace Plugins\KnowledgeBase\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;

class AdminArticleController extends Controller
{
    public function index(): View
    {
        return view('knowledge_base::admin.index', [
            'articles' => KnowledgeBaseArticle::query()->with('category')->ordered()->get(),
        ]);
    }
}
