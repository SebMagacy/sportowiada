<?php

namespace App\Filament\Resources\Seasons\Pages;

use App\Filament\Resources\Pages\Concerns\HasEditRecordToolbar;
use App\Filament\Resources\Seasons\SeasonResource;
use Filament\Resources\Pages\EditRecord;

class EditSeason extends EditRecord
{
    use HasEditRecordToolbar;

    protected static string $resource = SeasonResource::class;

    protected function getHelpArticle(): ?string
    {
        return 'edycja-sezonu';
    }
}
