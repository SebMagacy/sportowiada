<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetPanelLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = App::getLocale();
        $user = Filament::auth()->user();
        $locale = $user instanceof User ? $user->panel_locale : null;

        App::setLocale(
            in_array($locale, ['pl', 'en', 'de'], true)
                ? $locale
                : $defaultLocale,
        );

        return $next($request);
    }
}
