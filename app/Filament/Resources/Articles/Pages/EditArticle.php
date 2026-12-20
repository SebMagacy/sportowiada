<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Pages\Concerns\HasEditRecordToolbar;
use Filament\Resources\Pages\EditRecord;

class EditArticle extends EditRecord
{
    use HasEditRecordToolbar;

    protected static string $resource = ArticleResource::class;

    protected function getHelpArticle(): ?string
    {
        return null;
    }
}
