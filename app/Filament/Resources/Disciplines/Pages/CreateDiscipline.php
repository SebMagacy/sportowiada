<?php

namespace App\Filament\Resources\Disciplines\Pages;

use App\Filament\Resources\Disciplines\DisciplineResource;
use App\Filament\Resources\Pages\Concerns\HasCreateRecordToolbar;
use Filament\Resources\Pages\CreateRecord;

class CreateDiscipline extends CreateRecord
{
    use HasCreateRecordToolbar;

    protected static string $resource = DisciplineResource::class;

    public function getTitle(): string
    {
        return __('disciplines.create_title');
    }

    protected function getHelpArticle(): ?string
    {
        return 'dodawanie-dyscypliny';
    }
}
