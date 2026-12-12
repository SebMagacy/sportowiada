<?php

namespace App\Providers\Filament;

use App\Filament\Pages;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Login;
use App\Filament\Pages\Register;
use App\Http\Middleware\SetPanelLocale;
use App\Models\User;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Guava\FilamentKnowledgeBase\Plugins\KnowledgeBaseCompanionPlugin;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;
use Illuminate\View\Middleware\ShareErrorsFromSession;

use function Filament\Support\original_request;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('panel')
            ->path('admin')
            ->globalSearch(false)
            ->unsavedChangesAlerts()
            ->viteTheme('resources/css/filament/panel/theme.css')
            ->brandName('Rogacki')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2rem')
            ->userMenuItems([
                [
                    Action::make('panel_locale')
                        ->label(fn (): string => __('panel.locale.confirm'))
                        ->view('filament.panel-locale-switcher')
                        ->sort(0)
                        ->requiresConfirmation()
                        ->modal(fn (): bool => original_request()->routeIs(
                            'filament.panel.resources.*.create',
                            'filament.panel.resources.*.edit',
                        ))
                        ->modalHeading(fn (): string => __('panel.locale.heading'))
                        ->modalDescription(fn (): string => __('panel.locale.description'))
                        ->modalSubmitActionLabel(fn (): string => __('panel.locale.confirm'))
                        ->action(function (Action $action): void {
                            $user = Filament::auth()->user();

                            abort_unless($user instanceof User, 401);

                            $validated = Validator::make($action->getArguments(), [
                                'locale' => ['required', 'string', Rule::in(['pl', 'en', 'de'])],
                            ])->validate();

                            $user->panel_locale = $validated['locale'];
                            $user->save();

                            $action->redirect(original_request()->fullUrl(), navigate: false);
                        }),
                ],
                [],
            ])
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): HtmlString => new HtmlString(
                    '<div id="catalog-page-heading"></div>',
                ),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn () => view('filament.sidebar-toggle'),
            )
            ->login(Login::class)
            ->registration(Register::class)
            ->passwordReset(Pages\RequestPasswordReset::class, Pages\ResetPassword::class)
            ->sidebarCollapsibleOnDesktop(
                fn (): bool => ! original_request()->routeIs(
                    'filament.panel.resources.*.create',
                    'filament.panel.resources.*.edit',
                ),
            )
            ->navigation(
                fn (): bool => ! original_request()->routeIs(
                    'filament.panel.resources.*.create',
                    'filament.panel.resources.*.edit',
                ),
            )
            ->sidebarWidth('15rem')
            ->maxContentWidth(Width::Full)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->plugin(
                FilamentShieldPlugin::make()
                    ->navigationGroup(fn (): string => __('panel.navigation.permissions'))
            )
            ->plugin(
                KnowledgeBaseCompanionPlugin::make()
                    ->knowledgeBasePanelId('pomoc')
                    ->modalPreviews()
                    ->disableKnowledgeBasePanelButton()
            )
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                SetPanelLocale::class,
            ], isPersistent: true);
    }
}
