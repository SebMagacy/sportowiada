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
}
