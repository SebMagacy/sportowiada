<?php

namespace App\Filament\Resources\Leagues\Pages;

use App\Filament\Resources\Leagues\LeagueResource;
use App\Filament\Resources\Pages\Concerns\HasCreateRecordToolbar;
use Filament\Resources\Pages\CreateRecord;

class CreateLeague extends CreateRecord
{
    use HasCreateRecordToolbar;

    protected static string $resource = LeagueResource::class;

    public function getTitle(): string
    {
        return __('leagues.create');
    }

    protected function getHelpArticle(): ?string
    {
        return 'dodawanie-ligi';
    }
}
