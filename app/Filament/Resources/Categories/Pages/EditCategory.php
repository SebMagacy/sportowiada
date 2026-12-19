<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Pages\Concerns\HasEditRecordToolbar;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    use HasEditRecordToolbar;

    protected static string $resource = CategoryResource::class;

    protected function getHelpArticle(): ?string
    {
        return null;
    }
}
