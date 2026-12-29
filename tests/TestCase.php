<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $this->ensureSafeTestEnvironment($app);

        return $app;
    }

    /**
     * Runs before the database traits, so an unsafe environment never reaches migrate:fresh.
     */
    protected function ensureSafeTestEnvironment(Application $app): void
    {
        $prefix = 'Testy przerwane, aby chronić lokalną bazę. ';

        if ($app->configurationIsCached()) {
            throw new RuntimeException($prefix.'Konfiguracja jest zbuforowana, więc ustawienia PHPUnit są pomijane. Uruchom: php artisan config:clear');
        }

        if (! $app->environment('testing')) {
            throw new RuntimeException($prefix."Środowisko to „{$app->environment()}”, a wymagane jest „testing”. Sprawdź zmienną APP_ENV w powłoce i plik phpunit*.xml.");
        }

        $connection = $app->make('db')->connection();
        $driver = $connection->getDriverName();
        $database = $connection->getDatabaseName();

        $isTestDatabase = match ($driver) {
            'sqlite' => $database === ':memory:',
            'mysql' => preg_match('/\Asportowiada_test_[a-f0-9]+\z/', $database) === 1,
            default => false,
        };

        if (! $isTestDatabase) {
            throw new RuntimeException($prefix."Baza „{$database}” ({$driver}) nie jest testowa. Dozwolone: SQLite :memory: lub MySQL sportowiada_test_<hex>. Sprawdź zmienne DB_CONNECTION, DB_DATABASE i DB_URL.");
        }
    }

    protected function createPanelAdministrator(): User
    {
        $role = Role::findOrCreate('super_admin', 'web');
        foreach (['User', 'Role', 'Discipline', 'Season', 'Category', 'Article'] as $subject) {
            foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Restore', 'RestoreAny', 'ForceDelete', 'ForceDeleteAny', 'Replicate', 'Reorder'] as $ability) {
                $role->givePermissionTo(Permission::findOrCreate($ability.':'.$subject, 'web'));
            }
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
