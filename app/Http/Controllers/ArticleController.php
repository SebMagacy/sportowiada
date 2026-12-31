<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Contracts\View\View;

class ArticleController extends Controller
{
    public function show(string $alias): View
    {
        $article = Article::query()
            ->visibleOnSite()
            ->where('alias', $alias)
            ->firstOrFail();

        return view('articles.show', ['article' => $article]);
    }

    public function index(): View
    {
        $articles = Article::query()
            ->visibleOnSite()
            ->with(['category', 'creator', 'media'])
            ->latestFirst()
            ->paginate(12);

        return view('articles.index', ['articles' => $articles]);
    }
}
