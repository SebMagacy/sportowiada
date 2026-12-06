<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Guava\FilamentKnowledgeBase\Actions\HelpAction;
use Illuminate\Contracts\View\View as BladeView;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use SensitiveParameter;
use Spatie\Permission\Models\Role;
use Throwable;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected bool $passwordLinkSent = false;

    protected bool $redirectToEdit = false;

    public function getTitle(): string
    {
        return __('users.create_title');
    }

    public function getHeader(): BladeView
    {
        return view('filament.catalog-header');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('apply')
                ->label(__('users.apply'))
                ->icon(Heroicon::OutlinedBookmarkSquare)
                ->authorize(fn (): bool => UserResource::canEdit(new User))
                ->action(function (): void {
                    $this->redirectToEdit = true;

                    try {
                        $this->create();
                    } finally {
                        $this->redirectToEdit = false;
                    }
                }),
            ActionGroup::make([
                $this->getCreateFormAction()
                    ->label(__('users.save_and_close'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->submit(null)
                    ->action('create'),
                ...($this->canCreateAnother() ? [
                    $this->getCreateAnotherFormAction()
                        ->label(__('users.save_and_create_another'))
                        ->icon(Heroicon::OutlinedPlusCircle),
                ] : []),
            ])
                ->label(__('users.save_options'))
                ->button()
                ->dropdownPlacement('bottom-start')
                ->color('gray'),
            $this->getCancelFormAction()
                ->icon(Heroicon::OutlinedXMark)
                ->color('danger'),
            HelpAction::forDocumentable('dodawanie-uzytkownika', 'pomoc')
                ->name('help')
                ->generic()
                ->extraAttributes(['class' => 'create-user-help']),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = Str::password(64);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): User
    {
        $user = new User($data);

        $user->created_by = Filament::auth()->id();
        $user->updated_by = Filament::auth()->id();

        $user->save();

        $user->assignRole(Role::findOrCreate('user', 'web'));

        return $user;
    }

    protected function afterCreate(): void
    {
        $this->passwordLinkSent = false;

        /** @var User $user */
        $user = $this->getRecord();

        DB::afterCommit(function () use ($user): void {
            $this->passwordLinkSent = $this->sendPasswordSetupLink($user);
        });
    }

    protected function getCreatedNotification(): ?Notification
    {
        $notification = Notification::make()
            ->title(__('users.created'))
            ->body(__(
                $this->passwordLinkSent
                    ? 'users.password_link_sent'
                    : 'users.password_link_failed',
            ));

        return $this->passwordLinkSent
            ? $notification->success()
            : $notification->warning();
    }

    protected function getRedirectUrl(): string
    {
        $record = $this->getRecord();

        if (
            $this->redirectToEdit
            && $record !== null
            && UserResource::canEdit($record)
        ) {
            return UserResource::getUrl('edit', ['record' => $record]);
        }

        return UserResource::getUrl('index');
    }

    protected function sendPasswordSetupLink(User $user): bool
    {
        try {
            $status = Password::broker(Filament::getAuthPasswordBroker())
                ->sendResetLink(
                    ['email' => $user->email],
                    function (User $recipient, #[SensitiveParameter] string $token): void {
                        $notification = new ResetPasswordNotification($token);
                        $notification->url = Filament::getResetPasswordUrl(
                            $token,
                            $recipient,
                        );

                        $recipient->notifyNow($notification);
                    },
                );

            return $status === Password::RESET_LINK_SENT;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
