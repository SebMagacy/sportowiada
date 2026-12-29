<?php

namespace Tests\Feature;

use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class TestEnvironmentGuardTest extends TestCase
{
    public function test_cached_configuration_stops_application_creation(): void
    {
        $safeConfig = $this->app['config']->all();
        LoadConfiguration::alwaysUse(static fn (): array => $safeConfig);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('php artisan config:clear');

        try {
            $this->createApplication();
        } finally {
            LoadConfiguration::alwaysUse(null);
        }
    }

    public function test_environment_other_than_testing_is_rejected(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Środowisko to „local”');

        $this->ensureSafeTestEnvironment($this->app);
    }

    #[DataProvider('unsafeDatabaseProvider')]
    public function test_unsafe_database_is_rejected(string $connection, string $database): void
    {
        $this->configureDatabase($connection, ['database' => $database]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Baza „{$database}” ({$connection}) nie jest testowa.");

        $this->ensureSafeTestEnvironment($this->app);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unsafeDatabaseProvider(): array
    {
        return [
            'local MySQL database' => ['mysql', 'sportowiada'],
            'MySQL test prefix without suffix' => ['mysql', 'sportowiada_test_'],
            'MySQL with in-memory name' => ['mysql', ':memory:'],
            'SQLite file' => ['sqlite', '/invalid/database.sqlite'],
            'SQLite with MySQL test name' => ['sqlite', 'sportowiada_test_a1b2'],
            'unsupported driver with test name' => ['mariadb', 'sportowiada_test_a1b2'],
        ];
    }

    public function test_isolated_mysql_database_is_allowed_without_connecting(): void
    {
        $this->configureDatabase('mysql', ['database' => 'sportowiada_test_a1b2']);

        $this->ensureSafeTestEnvironment($this->app);

        $this->assertNotInstanceOf(\PDO::class, DB::connection()->getRawPdo());
    }

    public function test_database_url_cannot_bypass_the_guard(): void
    {
        $this->configureDatabase('sqlite', ['url' => 'mysql://user:password@invalid.test/sportowiada']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Baza „sportowiada” (mysql) nie jest testowa.');

        $this->ensureSafeTestEnvironment($this->app);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function configureDatabase(string $connection, array $overrides): void
    {
        config([
            'database.default' => $connection,
            "database.connections.{$connection}" => [
                ...config("database.connections.{$connection}"),
                'url' => null,
                'host' => 'invalid.test',
                'unix_socket' => '',
                ...$overrides,
            ],
        ]);
        DB::purge($connection);
    }
}
