<?php

namespace App\Filament\Resources\Disciplines\Pages;

use App\Filament\Resources\Disciplines\DisciplineResource;
use App\Filament\Resources\Pages\Concerns\HasEditRecordToolbar;
use Filament\Resources\Pages\EditRecord;

class EditDiscipline extends EditRecord
{
    use HasEditRecordToolbar;

    protected static string $resource = DisciplineResource::class;

    protected function getHelpArticle(): ?string
    {
        return 'edycja-dyscypliny';
    }
}
