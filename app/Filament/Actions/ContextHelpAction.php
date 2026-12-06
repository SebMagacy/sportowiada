<?php

namespace App\Filament\Actions;

use Guava\FilamentKnowledgeBase\Actions\HelpAction;

class ContextHelpAction
{
    /**
     * Builds the "Help" header action that opens a knowledge base article from the "pomoc" panel.
     */
    public static function make(string $article): HelpAction
    {
        return HelpAction::forDocumentable($article, 'pomoc')
            ->name('help')
            ->generic()
            ->extraAttributes(['class' => 'catalog-help']);
    }
}
