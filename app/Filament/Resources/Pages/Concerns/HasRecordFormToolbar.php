<?php

namespace App\Filament\Resources\Pages\Concerns;

use App\Filament\Actions\ContextHelpAction;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View as BladeView;

/**
 * Shared action toolbar above record forms: apply, save options menu, close and help.
 */
trait HasRecordFormToolbar
{
    /**
     * Resource page opened after the current save operation; null keeps the native redirect.
     */
    protected ?string $redirectAfterSavePage = null;

    abstract protected function getApplyToolbarAction(): Action;

    /**
     * @return array<Action>
     */
    abstract protected function getSaveOptionsToolbarActions(): array;

    /**
     * Returns the knowledge base article identifier; the help button stays hidden when the article does not exist.
     */
    abstract protected function getHelpArticle(): ?string;

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }

    /**
     * @return array<Action | ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->getApplyToolbarAction(),
            ActionGroup::make($this->getSaveOptionsToolbarActions())
                ->label(__('actions.save_options'))
                ->icon(Heroicon::EllipsisVertical)
                ->button()
                ->color('gray')
                ->dropdownPlacement('bottom-start'),
            $this->getCloseToolbarAction(),
            ContextHelpAction::make($this->getHelpArticle()),
        ];
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    protected function getCloseToolbarAction(): Action
    {
        return Action::make('cancel')
            ->label(__('actions.close'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->url($this->getResourceUrl());
    }

    /**
     * Runs the given save operation with a redirect to the given resource page.
     */
    protected function saveAndRedirectTo(string $page, Closure $save): void
    {
        $this->redirectAfterSavePage = $page;

        try {
            $save();
        } finally {
            $this->redirectAfterSavePage = null;
        }
    }
}
