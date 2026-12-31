<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = Article::query()
            ->visibleOnSite()
            ->where('featured', true)
            ->with(['category', 'creator', 'media'])
            ->latestFirst()
            ->limit(3)
            ->get();

        $latest = Article::query()
            ->visibleOnSite()
            ->whereKeyNot($featured->modelKeys())
            ->with(['category', 'creator', 'media'])
            ->latestFirst()
            ->limit(6)
            ->get();

        return view('home', ['featured' => $featured, 'latest' => $latest]);
    }
}
