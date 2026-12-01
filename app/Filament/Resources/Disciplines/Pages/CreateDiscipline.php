<?php

namespace App\Filament\Resources\Disciplines\Pages;

use App\Filament\Resources\Disciplines\DisciplineResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\View\View as BladeView;

class CreateDiscipline extends CreateRecord
{
    protected static string $resource = DisciplineResource::class;

    public function getTitle(): string
    {
        return __('disciplines.create_title');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }
}
