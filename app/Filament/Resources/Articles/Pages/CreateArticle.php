<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Pages\Concerns\HasCreateRecordToolbar;
use Filament\Resources\Pages\CreateRecord;

class CreateArticle extends CreateRecord
{
    use HasCreateRecordToolbar;

    protected static string $resource = ArticleResource::class;

    protected function getHelpArticle(): ?string
    {
        return null;
    }
}
