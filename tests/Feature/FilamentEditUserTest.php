<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FilamentEditUserTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('panel');
    }

    #[DataProvider('languages')]
    public function test_edit_loads_and_saves_profile_without_changing_other_fields(string $locale): void
    {
        $this->actingAs($this->createPanelAdministrator());
        app()->setLocale($locale);
        $user = User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Nowak']);
        $user->assignRole('super_admin');
        $before = $user->refresh()->getAttributes();

        Livewire::test(ListUsers::class)
            ->assertActionVisible(TestAction::make('edit')->table($user));
        Livewire::test(EditUser::class, ['record' => $user->id])
            ->assertFormSet(['first_name' => 'Anna', 'last_name' => 'Nowak', 'email' => $user->email])
            ->fillForm(['first_name' => 'Maria', 'last_name' => 'Kowalska', 'email' => 'maria@example.test'])
            ->set('data.password', 'changed-password')
            ->set('data.roles', [])
            ->set('data.is_blocked', true)
            ->call('save')->assertHasNoFormErrors()->assertNotified();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'first_name' => 'Maria', 'last_name' => 'Kowalska', 'email' => 'maria@example.test']);
        $user->refresh();
        $this->assertSame('Maria Kowalska', $user->full_name);
        $this->assertSame('Maria Kowalska', Filament::getUserName($user));
        $this->assertSame(['super_admin'], $user->getRoleNames()->all());
        foreach (['password', 'is_blocked', 'created_by', 'updated_by', 'email_verified_at'] as $field) {
            $this->assertSame($before[$field] ?? null, $user->getRawOriginal($field));
        }
        Livewire::test(ListUsers::class)->searchTable('Kowalska')->assertCanSeeTableRecords([$user]);
    }

    public function test_unchanged_email_is_accepted_and_duplicate_email_does_not_save_partial_changes(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create(['first_name' => 'Anna']);
        $other = User::factory()->create();
        Livewire::test(EditUser::class, ['record' => $user->id])->call('save')->assertHasNoFormErrors();
        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['first_name' => 'Maria', 'email' => $other->email])
            ->call('save')->assertHasFormErrors(['email' => 'unique']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'first_name' => 'Anna', 'email' => $user->email]);
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<string, string>  $errors
     */
    #[DataProvider('invalidProfiles')]
    public function test_invalid_profile_is_not_saved(array $data, array $errors): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create();
        $before = $user->refresh()->getAttributes();
        Livewire::test(EditUser::class, ['record' => $user->id])->fillForm($data)
            ->call('save')->assertHasFormErrors($errors);
        $this->assertSame($before, $user->fresh()->getAttributes());
    }

    public function test_toolbar_shows_standard_actions_without_form_actions(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create(['first_name' => 'Anna']);

        $page = Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['first_name' => 'Maria'])
            ->assertActionHasLabel('save', __('actions.apply'))
            ->assertActionHasLabel('saveAndClose', __('actions.save_and_close'))
            ->assertActionHasLabel('saveAndCreateAnother', __('actions.save_and_create_another'))
            ->assertActionHasLabel('cancel', __('actions.close'))
            ->assertActionHasColor('cancel', 'danger')
            ->assertActionHasUrl('cancel', UserResource::getUrl('index'))
            ->assertActionDoesNotExist('delete')
            ->assertDontSee('fi-sc-actions', false)
            ->instance();

        [$apply, $saveOptions, $close, $help] = $page->getCachedHeaderActions();

        $this->assertSame('save', $apply->getName());
        $this->assertInstanceOf(ActionGroup::class, $saveOptions);
        $this->assertSame(__('actions.save_options'), $saveOptions->getLabel());
        $this->assertSame(
            ['saveAndClose', 'saveAndCreateAnother'],
            array_map(fn (Action $action): string => $action->getName(), $saveOptions->getActions()),
        );
        $this->assertSame(['cancel', 'help'], [$close->getName(), $help->getName()]);
        $this->assertSame('Anna', $user->fresh()->first_name);
    }

    public function test_save_and_create_another_saves_and_opens_create_form(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create(['first_name' => 'Anna']);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['first_name' => 'Maria'])
            ->callAction('saveAndCreateAnother')
            ->assertHasNoFormErrors()
            ->assertRedirect(UserResource::getUrl('create'));

        $this->assertSame('Maria', $user->fresh()->first_name);
    }

    public function test_save_and_create_another_is_hidden_without_create_permission(): void
    {
        $admin = $this->createPanelAdministrator();
        $this->actingAs($admin);
        $user = User::factory()->create();
        $admin->roles()->firstOrFail()->revokePermissionTo('Create:User');
        $admin->unsetRelation('roles');

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->assertActionHidden('saveAndCreateAnother')
            ->assertActionVisible('saveAndClose');
    }

    public function test_apply_saves_and_stays_on_edit_form(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create(['first_name' => 'Anna']);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['first_name' => 'Maria'])
            ->callAction('save')
            ->assertHasNoFormErrors()
            ->assertNoRedirect();

        $this->assertSame('Maria', $user->fresh()->first_name);
    }

    public function test_save_and_close_saves_and_returns_to_list(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create(['first_name' => 'Anna']);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['first_name' => 'Maria'])
            ->callAction('saveAndClose')
            ->assertHasNoFormErrors()
            ->assertRedirect(UserResource::getUrl('index'));

        $this->assertSame('Maria', $user->fresh()->first_name);
    }

    public function test_apply_after_failed_save_and_close_stays_on_edit_form(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create(['first_name' => 'Anna']);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm(['first_name' => ''])
            ->callAction('saveAndClose')
            ->assertHasFormErrors(['first_name' => 'required'])
            ->assertNoRedirect()
            ->fillForm(['first_name' => 'Maria'])
            ->callAction('save')
            ->assertHasNoFormErrors()
            ->assertNoRedirect();

        $this->assertSame('Maria', $user->fresh()->first_name);
    }

    public function test_missing_update_permission_blocks_action_page_and_save(): void
    {
        $admin = $this->createPanelAdministrator();
        $this->actingAs($admin);
        $user = User::factory()->create(['first_name' => 'Anna']);
        $page = Livewire::test(EditUser::class, ['record' => $user->id])->fillForm(['first_name' => 'Maria']);
        $admin->roles()->firstOrFail()->revokePermissionTo('Update:User');
        $admin->unsetRelation('roles');
        $this->assertFalse($admin->can('update', $user));
        $page->call('save')->assertForbidden();
        Livewire::test(ListUsers::class)->assertActionHidden(TestAction::make('edit')->table($user));
        $this->get(UserResource::getUrl('edit', ['record' => $user]))->assertForbidden();
        $this->assertSame('Anna', $user->fresh()->first_name);
    }

    public function test_guest_and_missing_record_are_handled(): void
    {
        $user = User::factory()->create();
        $this->get(UserResource::getUrl('edit', ['record' => $user]))->assertRedirect(route('filament.panel.auth.login'));
        $this->actingAs($this->createPanelAdministrator());
        $this->get(UserResource::getUrl('edit', ['record' => 999999]))->assertNotFound();
    }

    public function test_migration_preserves_existing_profiles_and_legacy_names(): void
    {
        $profile = User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Nowak']);
        $legacy = User::factory()->create(['first_name' => null, 'last_name' => null]);
        $migration = require database_path('migrations/2026_11_30_191935_remove_name_from_users_table.php');
        $migration->down();
        $this->assertDatabaseHas('users', ['id' => $profile->id, 'name' => 'Anna Nowak']);
        DB::table('users')->where('id', $legacy->id)->update(['name' => 'Jan Adam Kowalski']);
        $migration->up();

        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertSame('Anna Nowak', $profile->fresh()->full_name);
        $this->assertSame('Jan Adam Kowalski', $legacy->fresh()->full_name);
    }

    /** @return array<string, array{string}> */
    public static function languages(): array
    {
        return ['Polish' => ['pl'], 'English' => ['en']];
    }

    /** @return array<string, array{array<string, string>, array<string, string>}> */
    public static function invalidProfiles(): array
    {
        return [
            'required' => [['first_name' => '', 'last_name' => '', 'email' => ''], ['first_name' => 'required', 'last_name' => 'required', 'email' => 'required']],
            'first name length' => [['first_name' => str_repeat('a', 256)], ['first_name' => 'max']],
            'last name length' => [['last_name' => str_repeat('a', 256)], ['last_name' => 'max']],
            'email format' => [['email' => 'invalid'], ['email' => 'email']],
            'email length' => [['email' => str_repeat('a', 245).'@example.test'], ['email' => 'max']],
        ];
    }

    public function test_edit_form_tracks_unsaved_changes(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $user = User::factory()->create();

        $page = Livewire::test(EditUser::class, ['record' => $user->id])->instance();

        $this->assertTrue(Filament::hasUnsavedChangesAlerts());
        $this->assertNotEmpty($page->savedDataHash);
    }
}
