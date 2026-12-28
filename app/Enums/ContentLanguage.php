<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContentLanguage: string implements HasLabel
{
    case All = '*';
    case Pl = 'pl';
    case En = 'en';
    case De = 'de';

    public function getLabel(): string
    {
        return __('articles.language.'.($this === self::All ? 'all' : $this->value));
    }
}
