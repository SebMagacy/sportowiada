<?php

namespace App\Filament\Resources\Leagues\Pages;

use App\Filament\Resources\Leagues\LeagueResource;
use App\Filament\Resources\Pages\Concerns\HasEditRecordToolbar;
use Filament\Resources\Pages\EditRecord;

class EditLeague extends EditRecord
{
    use HasEditRecordToolbar;

    protected static string $resource = LeagueResource::class;

    public function getTitle(): string
    {
        return __('leagues.edit');
    }

    protected function getHelpArticle(): ?string
    {
        return 'edycja-ligi';
    }
}
