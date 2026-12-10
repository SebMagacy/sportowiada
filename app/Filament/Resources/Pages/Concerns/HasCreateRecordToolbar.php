<?php

namespace App\Filament\Resources\Pages\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Toolbar actions of create pages. "Apply" relies on the native redirect: edit page, or list without edit permission.
 */
trait HasCreateRecordToolbar
{
    use HasRecordFormToolbar;

    protected function getApplyToolbarAction(): Action
    {
        return Action::make('apply')
            ->label(__('actions.apply'))
            ->icon(Heroicon::OutlinedBookmarkSquare)
            ->action(fn () => $this->create())
            ->keyBindings(['mod+s']);
    }

    /**
     * @return array<Action>
     */
    protected function getSaveOptionsToolbarActions(): array
    {
        return [
            Action::make('create')
                ->label(__('actions.save_and_close'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->action(fn () => $this->saveAndRedirectTo('index', fn () => $this->create())),
            ...($this->canCreateAnother() ? [
                $this->getCreateAnotherFormAction()
                    ->label(__('actions.save_and_create_another'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->action(fn () => $this->createAnother()),
            ] : []),
        ];
    }

    protected function getRedirectUrl(): string
    {
        if ($this->redirectAfterSavePage !== null) {
            return static::getResource()::getUrl($this->redirectAfterSavePage);
        }

        return parent::getRedirectUrl();
    }
}
