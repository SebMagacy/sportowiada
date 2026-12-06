<?php

namespace App\Filament\Actions;

use Guava\FilamentKnowledgeBase\Actions\HelpAction;

class ContextHelpAction
{
    /**
     * Builds the "Help" header action that opens a knowledge base article from the "pomoc" panel.
     *
     * The modal window receives the initial focus, so every opening shows the beginning of the article.
     */
    public static function make(string $article): HelpAction
    {
        return HelpAction::forDocumentable($article, 'pomoc')
            ->name('help')
            ->generic()
            ->extraModalWindowAttributes([
                'autofocus' => true,
                'tabindex' => '-1',
                'class' => 'catalog-help-modal',
            ]);

    }
}
