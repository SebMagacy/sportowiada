<?php

namespace App\Filament\Resources\Pages\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Toolbar actions of edit pages. "Apply" relies on the native behaviour: the page stays open after saving.
 */
trait HasEditRecordToolbar
{
    use HasRecordFormToolbar;

    protected function getApplyToolbarAction(): Action
    {
        return $this->getSaveFormAction()
            ->label(__('actions.apply'))
            ->icon(Heroicon::OutlinedBookmarkSquare)
            ->submit(null)
            ->action(fn () => $this->save());
    }

    /**
     * @return array<Action>
     */
    protected function getSaveOptionsToolbarActions(): array
    {
        return [
            Action::make('saveAndClose')
                ->label(__('actions.save_and_close'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->action(fn () => $this->saveAndRedirectTo('index', fn () => $this->save())),
            Action::make('saveAndCreateAnother')
                ->label(__('actions.save_and_create_another'))
                ->icon(Heroicon::OutlinedPlusCircle)
                ->visible(fn (): bool => static::getResource()::canCreate())
                ->action(fn () => $this->saveAndRedirectTo('create', fn () => $this->save())),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        if ($this->redirectAfterSavePage !== null) {
            return static::getResource()::getUrl($this->redirectAfterSavePage);
        }

        return parent::getRedirectUrl();
    }
}
