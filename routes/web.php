<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// PUBLIC

Route::get('/', HomeController::class)->name('home');

Route::get('/artykuly/{alias}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/artykuly', [ArticleController::class, 'index'])->name('articles.index');

Route::post('/logout', [LogoutController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
