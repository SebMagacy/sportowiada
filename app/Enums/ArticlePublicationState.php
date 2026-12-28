<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ArticlePublicationState: string implements HasColor, HasLabel
{
    case Unpublished = 'unpublished';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return __('articles.publication_state.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Unpublished => 'gray',
            self::Scheduled => 'info',
            self::Published => 'success',
            self::Expired => 'warning',
        };
    }
}
