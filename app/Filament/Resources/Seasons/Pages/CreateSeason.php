<?php

namespace App\Filament\Resources\Seasons\Pages;

use App\Filament\Resources\Pages\Concerns\HasCreateRecordToolbar;
use App\Filament\Resources\Seasons\SeasonResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSeason extends CreateRecord
{
    use HasCreateRecordToolbar;

    protected static string $resource = SeasonResource::class;

    protected function getHelpArticle(): ?string
    {
        return 'dodawanie-sezonu';
    }
}
