<?php

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Guava\FilamentKnowledgeBase\Actions\HelpAction;
use Guava\FilamentKnowledgeBase\Facades\KnowledgeBase;

class ContextHelpAction
{
    private const string PANEL_ID = 'pomoc';

    /**
     * Builds the "Help" header action that opens a knowledge base article from the "pomoc" panel.
     *
     * When the article does not exist in the current panel language, or no article is given,
     * returns a hidden action with the same name, so pages need no own availability check.
     * The modal window receives the initial focus, so every opening shows the beginning of the article.
     */
    public static function make(?string $article): Action
    {
        $documentable = $article === null
            ? null
            : KnowledgeBase::model()::query()->find(self::PANEL_ID.'.'.$article);

        if ($documentable === null) {
            return Action::make('help')->hidden();
        }

        return HelpAction::forDocumentable($documentable, self::PANEL_ID)
            ->name('help')
            ->generic()
            ->extraModalWindowAttributes([
                'autofocus' => true,
                'tabindex' => '-1',
                'class' => 'catalog-help-modal',
            ]);
    }
}
