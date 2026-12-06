<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FilamentUserTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_search_without_matches_does_not_display_empty_catalog_guidance(): void
    {
        $administrator = $this->createPanelAdministrator();
        $this->actingAs($administrator);
        Filament::setCurrentPanel('panel');
        app()->setLocale('pl');

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$administrator])
            ->assertDontSeeText('Brak użytkowników do wyświetlenia.')
            ->searchTable('zzzzbrakdopasowania')
            ->assertOk()
            ->assertCanNotSeeTableRecords([$administrator])
            ->assertDontSeeText('Brak użytkowników do wyświetlenia.')
            ->searchTable('')
            ->assertOk()
            ->assertCanSeeTableRecords([$administrator])
            ->assertDontSeeText('Brak użytkowników do wyświetlenia.');
    }

    public function test_empty_catalog_view_displays_polish_guidance_without_create_action(): void
    {
        app()->setLocale('pl');

        $this->view('filament.users.empty')
            ->assertSeeText('Brak użytkowników do wyświetlenia.')
            ->assertSeeText(
                'Tutaj pojawią się użytkownicy. Osoby z odpowiednimi uprawnieniami mogą przypisywać im role określające dostęp do funkcji panelu.',
            )
            ->assertDontSee('<button', false)
            ->assertDontSee('<a ', false);
    }

    public function test_empty_catalog_view_displays_english_guidance_without_create_action(): void
    {
        app()->setLocale('en');

        $this->view('filament.users.empty')
            ->assertSeeText('No users to display.')
            ->assertSeeText(
                'Users will appear here. Authorized users can assign roles that determine access to panel features.',
            )
            ->assertDontSee('<button', false)
            ->assertDontSee('<a ', false);
    }

    #[DataProvider('helpArticles')]
    public function test_help_action_opens_user_list_article(string $locale, string $label, string $title): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Filament::setCurrentPanel('panel');
        app()->setLocale($locale);

        Livewire::test(ListUsers::class)
            ->assertActionVisible('help')
            ->assertActionHasLabel('help', $label)
            ->mountAction('help')
            ->assertActionMounted('help')
            ->assertMountedActionModalSee($title);
    }

    #[DataProvider('helpArticles')]
    public function test_help_action_is_available_in_empty_catalog(string $locale, string $label, string $title): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Filament::setCurrentPanel('panel');
        app()->setLocale($locale);

        Livewire::test(new class extends ListUsers
        {
            public function isCatalogEmpty(): bool
            {
                return true;
            }
        })
            ->assertSeeText(__('users.empty.heading'))
            ->assertActionVisible('help')
            ->assertActionHasLabel('help', $label)
            ->mountAction('help')
            ->assertMountedActionModalSee($title);
    }

    public function test_guest_is_redirected_to_login_from_user_list(): void
    {
        Filament::setCurrentPanel('panel');

        $this->get(UserResource::getUrl('index'))
            ->assertRedirect(route('filament.panel.auth.login'));
    }

    public function test_regular_user_cannot_open_user_list(): void
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('panel');

        $this->get(UserResource::getUrl('index'))->assertForbidden();
    }

    public function test_administrator_can_open_user_list_with_create_action(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Filament::setCurrentPanel('panel');

        $this->get(UserResource::getUrl('index'))->assertOk();

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertActionExists('create')
            ->assertActionVisible('create')
            ->assertActionVisible(TestAction::make('delete')->table()->bulk());
    }

    public function test_bulk_delete_removes_only_selected_users(): void
    {
        $administrator = $this->createPanelAdministrator();
        $this->actingAs($administrator);
        Filament::setCurrentPanel('panel');
        $selected = User::factory()->count(2)->create();
        $remaining = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->selectTableRecords($selected->modelKeys())
            ->callAction(TestAction::make('delete')->table()->bulk())
            ->assertHasNoErrors();

        foreach ($selected as $user) {
            $this->assertModelMissing($user);
        }
        $this->assertModelExists($remaining);
        $this->assertModelExists($administrator);
    }

    public function test_user_without_bulk_delete_permission_cannot_delete_users(): void
    {
        $administrator = $this->createPanelAdministrator();
        $administrator->roles()->firstOrFail()->revokePermissionTo('DeleteAny:User');
        $this->actingAs($administrator);
        Filament::setCurrentPanel('panel');
        $target = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('delete')->table()->bulk())
            ->selectTableRecords([$target->getKey()])
            ->call('mountAction', 'delete', [], ['table' => true, 'bulk' => true])
            ->assertActionNotMounted();

        $this->assertModelExists($target);
    }

    /** @return array<string, array{string, string, string}> */
    public static function helpArticles(): array
    {
        return [
            'polski' => ['pl', 'Pomoc', 'Lista użytkowników'],
            'angielski' => ['en', 'Help', 'User list'],
            'niemiecki' => ['de', 'Hilfe', 'Benutzerliste'],
        ];
    }
}
