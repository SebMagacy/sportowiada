<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as FilamentDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View as BladeView;

class Dashboard extends FilamentDashboard
{
    public static function getNavigationLabel(): string|Htmlable
    {
        return __('panel.dashboard');
    }

    public function getTitle(): string|Htmlable
    {
        return __('panel.dashboard');
    }

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }
}
