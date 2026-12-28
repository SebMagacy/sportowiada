<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ArticleStatus: string implements HasLabel
{
    case Unpublished = 'unpublished';
    case Published = 'published';

    public function getLabel(): string
    {
        return __('articles.status.'.$this->value);
    }
}
