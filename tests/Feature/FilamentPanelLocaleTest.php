<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Livewire\Topbar;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentPanelLocaleTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['pl', 'Użytkownicy'])]
    #[TestWith(['en', 'Users'])]
    #[TestWith(['de', 'Benutzer'])]
    public function test_panel_uses_saved_language(string $locale, string $heading): void
    {
        $user = $this->createPanelAdministrator();
        $user->panel_locale = $locale;
        $user->save();

        $this->actingAs($user)->get(route('filament.panel.resources.users.index'))
            ->assertOk()->assertSee('lang="'.$locale.'"', false)->assertSeeText($heading);
    }

    #[TestWith(['pl', 'Panel', 'Uprawnienia'])]
    #[TestWith(['en', 'Dashboard', 'Permissions'])]
    #[TestWith(['de', 'Übersicht', 'Berechtigungen'])]
    public function test_navigation_uses_application_labels(string $locale, string $dashboard, string $permissions): void
    {
        $user = $this->createPanelAdministrator();
        $user->panel_locale = $locale;
        $user->save();

        $this->actingAs($user)->get(route('filament.panel.pages.dashboard'))
            ->assertOk()->assertSeeText($dashboard)->assertSeeText($permissions)
            ->assertDontSeeText('Filament Shield');
    }

    #[TestWith([null])]
    #[TestWith(['xx'])]
    public function test_missing_or_invalid_preference_uses_application_language(?string $locale): void
    {
        $user = $this->createPanelAdministrator();
        $user->panel_locale = $locale;
        $user->save();

        $this->actingAs($user)->get(route('filament.panel.resources.users.index'))
            ->assertOk()->assertSee('lang="pl"', false)->assertSeeText('Użytkownicy');
    }

    #[TestWith(['pl'])]
    #[TestWith(['en'])]
    #[TestWith(['de'])]
    public function test_panel_user_without_account_edit_permissions_can_save_only_own_preference(string $locale): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('panel_user', 'web'));
        $other = User::factory()->create(['panel_locale' => 'en']);
        $this->actingAs($user);
        $this->assertFalse($user->can('Update:User'));
        $url = route('filament.panel.pages.dashboard');
        $snapshot = $this->snapshot($url, Topbar::class);

        $this->updateComponent($snapshot, 'mountAction', ['panel_locale', [
            'locale' => $locale, 'user_id' => $other->id, 'first_name' => 'Changed',
        ]])->assertOk()->assertJsonPath('components.0.effects.redirect', $url);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'panel_locale' => $locale, 'first_name' => $user->first_name]);
        $this->assertDatabaseHas('users', ['id' => $other->id, 'panel_locale' => 'en', 'first_name' => $other->first_name]);
    }

    #[TestWith([null])]
    #[TestWith(['fr'])]
    #[TestWith(['EN'])]
    #[TestWith([['en']])]
    public function test_invalid_language_does_not_change_saved_preference(mixed $locale): void
    {
        $user = $this->createPanelAdministrator();
        $user->panel_locale = 'pl';
        $user->save();
        $this->actingAs($user);
        $snapshot = $this->snapshot(route('filament.panel.pages.dashboard'), Topbar::class);

        $response = $this->updateComponent($snapshot, 'mountAction', ['panel_locale', ['locale' => $locale]])
            ->assertOk();

        $this->assertArrayNotHasKey('redirect', $response->json('components.0.effects'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'panel_locale' => 'pl']);
    }

    public function test_expired_session_cannot_save_preference_with_existing_snapshot(): void
    {
        $user = $this->createPanelAdministrator();
        $this->actingAs($user);
        $snapshot = $this->snapshot(route('filament.panel.pages.dashboard'), Topbar::class);
        auth()->logout();

        $this->updateComponent($snapshot, 'mountAction', ['panel_locale', ['locale' => 'en']])
            ->assertUnauthorized();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'panel_locale' => null]);
    }

    public function test_user_who_lost_panel_access_cannot_save_preference(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('panel_user', 'web'));
        $this->actingAs($user);
        $snapshot = $this->snapshot(route('filament.panel.pages.dashboard'), Topbar::class);
        $user->syncRoles([]);

        $this->updateComponent($snapshot, 'mountAction', ['panel_locale', ['locale' => 'en']])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'panel_locale' => null]);
    }

    public function test_livewire_search_uses_saved_language_after_starting_in_default_language(): void
    {
        $user = $this->createPanelAdministrator();
        $user->panel_locale = 'en';
        $user->save();
        $this->actingAs($user);
        $snapshot = $this->snapshot(route('filament.panel.resources.users.index'), ListUsers::class);
        app()->setLocale('pl');

        $response = $this->updateComponent($snapshot, '$refresh', [], ['tableSearch' => 'no-matching-account'])
            ->assertOk();

        $this->assertStringContainsString('No Users', $response->json('components.0.effects.html'));
    }

    public function test_public_page_keeps_application_language_despite_panel_preference(): void
    {
        $user = User::factory()->create(['panel_locale' => 'de']);

        $this->actingAs($user)->get(route('home'))->assertOk()->assertSee('lang="pl"', false);

        $this->assertSame('pl', app()->getLocale());
    }

    private function snapshot(string $url, string $component): string
    {
        $response = $this->get($url)->assertOk();
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);

        $componentName = Livewire::new($component)->getName();

        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5);
            $data = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);

            if ($data['memo']['name'] === $componentName) {
                return $snapshot;
            }
        }

        $this->fail('Missing Livewire component: '.$component);
    }

    /**
     * @param  list<mixed>  $params
     * @param  array<string, mixed>  $updates
     */
    private function updateComponent(string $snapshot, string $method, array $params = [], array $updates = []): TestResponse
    {
        return $this->postJson(app(HandleRequests::class)->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => $updates,
                'calls' => [['path' => '', 'method' => $method, 'params' => $params]],
            ]],
        ], ['X-Livewire' => 'true']);
    }
}
