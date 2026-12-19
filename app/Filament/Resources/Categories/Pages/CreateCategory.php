<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Pages\Concerns\HasCreateRecordToolbar;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    use HasCreateRecordToolbar;

    protected static string $resource = CategoryResource::class;

    protected function getHelpArticle(): ?string
    {
        return null;
    }
}
