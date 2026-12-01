<?php

namespace App\Filament\Resources\Seasons\Pages;

use App\Filament\Resources\Seasons\SeasonResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\View\View as BladeView;

class CreateSeason extends CreateRecord
{
    protected static string $resource = SeasonResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }
}
