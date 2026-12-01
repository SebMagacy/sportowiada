<?php

namespace App\Filament\Resources\Leagues\Pages;

use App\Filament\Resources\Leagues\LeagueResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\View\View as BladeView;

class CreateLeague extends CreateRecord
{
    protected static string $resource = LeagueResource::class;

    public function getTitle(): string
    {
        return __('leagues.create');
    }

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }
}
