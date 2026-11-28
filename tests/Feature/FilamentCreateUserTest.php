<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Facades\Filament;
use Filament\Notifications\Notification as Toast;
use Filament\Resources\Events\RecordCreated;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentCreateUserTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('panel');
    }

    #[DataProvider('languages')]
    public function test_creation_saves_profile_role_authors_and_sends_valid_link(string $locale): void
    {
        $administrator = $this->createPanelAdministrator();
        $this->actingAs($administrator);
        app()->setLocale($locale);
        Notification::fake();

        Livewire::test(CreateUser::class)->fillForm($this->validData())->call('create')
            ->assertHasNoFormErrors()->assertRedirect(UserResource::getUrl('index'))
            ->assertNotified(Toast::make()->title(__('users.created'))
                ->body(__('users.password_link_sent'))->success());

        $user = User::where('email', 'nowe.konto@example.test')->sole();
        $this->assertDatabaseHas('users', [
            'id' => $user->id, 'first_name' => 'Anna', 'last_name' => 'Nowak', 'name' => 'Anna Nowak',
            'created_by' => $administrator->id, 'updated_by' => $administrator->id,
            'is_blocked' => false, 'last_login_at' => null, 'email_verified_at' => null,
        ]);
        $this->assertSame(['user'], $user->getRoleNames()->all());
        $this->assertTrue(Hash::isHashed($user->password));
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertTrue($user->creator->is($administrator));
        $this->assertTrue($user->updater->is($administrator));
        $this->assertFalse($user->canAccessPanel(Filament::getCurrentOrDefaultPanel()));
        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
        Notification::assertSentTo($user, ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use ($user): bool {
                $this->assertSame(Filament::getResetPasswordUrl($notification->token, $user), $notification->url);

                return Password::broker(Filament::getAuthPasswordBroker())->tokenExists($user, $notification->token);
            });
    }

    public function test_link_is_sent_only_after_the_creation_transaction_commits(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Notification::fake();
        Event::listen(RecordCreated::class, function (User $record): void {
            Notification::assertNothingSent();
            $this->assertSame('nowe.konto@example.test', $record->email);
            $this->assertSame(2, DB::transactionLevel());
        });

        Livewire::test(CreateUser::class)->fillForm($this->validData())->call('create')->assertHasNoFormErrors();

        Notification::assertSentToOnce(User::where('email', 'nowe.konto@example.test')->sole(), ResetPasswordNotification::class);
        $this->assertSame(1, DB::transactionLevel());
    }

    public function test_rollback_removes_account_role_assignment_and_pending_link(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Role::findOrCreate('user', 'web');
        $assignmentsBefore = DB::table('model_has_roles')->count();
        Notification::fake();
        Event::listen(RecordCreated::class, function (User $record): void {
            throw new RuntimeException('Simulated failure before commit.');
        });

        try {
            Livewire::test(CreateUser::class)->fillForm($this->validData())->call('create');
            $this->fail('The creation failure was not propagated.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated failure before commit.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('users', ['email' => 'nowe.konto@example.test']);
        $this->assertSame($assignmentsBefore, DB::table('model_has_roles')->count());
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertNothingSent();
    }

    public function test_delivery_exception_keeps_account_and_reports_warning(): void
    {
        $administrator = $this->createPanelAdministrator();
        $this->actingAs($administrator);
        $exception = new RuntimeException('Simulated mail transport failure.');
        Exceptions::fake();
        Notification::shouldReceive('sendNow')->once()->andThrow($exception);

        Livewire::test(CreateUser::class)->fillForm($this->validData())->call('create')
            ->assertHasNoFormErrors()->assertRedirect(UserResource::getUrl('index'))
            ->assertNotified(Toast::make()->title(__('users.created'))
                ->body(__('users.password_link_failed'))->warning());

        $user = User::where('email', 'nowe.konto@example.test')->sole();
        $this->assertSame(['user'], $user->getRoleNames()->all());
        $this->assertSame($administrator->id, $user->created_by);
        Exceptions::assertReported(fn (RuntimeException $reported): bool => $reported === $exception);
    }

    /** @param array<string, string> $overrides
     * @param  array<string, string>  $errors
     */
    #[DataProvider('invalidForms')]
    public function test_invalid_form_does_not_create_account_or_send_link(array $overrides, array $errors): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Notification::fake();

        Livewire::test(CreateUser::class)->fillForm(array_replace($this->validData(), $overrides))
            ->call('create')->assertHasFormErrors($errors)->assertNoRedirect();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertNothingSent();
    }

    public function test_existing_email_is_rejected_without_changing_existing_account(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        $existing = User::factory()->create(['email' => 'nowe.konto@example.test']);
        $password = $existing->password;
        Notification::fake();

        Livewire::test(CreateUser::class)->fillForm($this->validData())->call('create')
            ->assertHasFormErrors(['email' => 'unique'])->assertNoRedirect();

        $this->assertDatabaseCount('users', 2);
        $this->assertSame($password, $existing->fresh()->password);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertNothingSent();
    }

    public function test_guest_cannot_open_create_form(): void
    {
        $this->get(UserResource::getUrl('create'))->assertRedirect(route('filament.panel.auth.login'));
    }

    public function test_regular_user_cannot_open_create_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(UserResource::getUrl('create'))->assertForbidden();
    }

    public function test_panel_user_without_create_permission_is_refused(): void
    {
        $role = Role::findOrCreate('panel_user', 'web');
        $role->givePermissionTo(Permission::findOrCreate('ViewAny:User', 'web'));
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);
        Notification::fake();

        $this->get(UserResource::getUrl('create'))->assertForbidden();
        Livewire::test(CreateUser::class)->assertForbidden();

        $this->assertDatabaseCount('users', 1);
        Notification::assertNothingSent();
    }

    public function test_leaving_filled_form_without_submitting_does_not_create_account(): void
    {
        $this->actingAs($this->createPanelAdministrator());
        Notification::fake();

        Livewire::test(CreateUser::class)->fillForm($this->validData());
        $this->get(UserResource::getUrl('index'))->assertOk();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertNothingSent();
    }

    /** @return array<string, string> */
    private function validData(): array
    {
        return ['first_name' => 'Anna', 'last_name' => 'Nowak', 'email' => 'nowe.konto@example.test'];
    }

    /** @return array<string, array{string}> */
    public static function languages(): array
    {
        return ['polski' => ['pl'], 'angielski' => ['en']];
    }

    /** @return array<string, array{array<string, string>, array<string, string>}> */
    public static function invalidForms(): array
    {
        return [
            'required' => [['first_name' => '', 'last_name' => '', 'email' => ''],
                ['first_name' => 'required', 'last_name' => 'required', 'email' => 'required']],
            'email format' => [['email' => 'invalid-address'], ['email' => 'email']],
            'first name length' => [['first_name' => str_repeat('a', 256)], ['first_name' => 'max']],
            'last name length' => [['last_name' => str_repeat('a', 256)], ['last_name' => 'max']],
            'email length' => [['email' => str_repeat('a', 245).'@example.test'], ['email' => 'max']],
        ];
    }
}
