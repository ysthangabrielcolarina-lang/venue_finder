<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The environment check and the production safety rules.
 */
class EnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tests_run_in_the_testing_environment(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('venue_finder_test', config('database.connections.pgsql.database'));
    }

    public function test_env_check_passes_when_both_connections_work(): void
    {
        $this->artisan('env:check')
            ->expectsOutputToContain('connected as')
            ->expectsOutputToContain('All checks passed.')
            ->assertSuccessful();
    }

    public function test_env_check_never_prints_the_database_password(): void
    {
        config(['database.connections.pgsql.password' => 'super-secret-word']);

        $this->artisan('env:check')->doesntExpectOutputToContain('super-secret-word');
    }

    public function test_env_check_fails_in_production_when_debug_is_on(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.debug' => true]);

        $this->artisan('env:check')
            ->expectsOutputToContain('APP_DEBUG is true')
            ->assertFailed();
    }

    public function test_env_check_fails_in_production_without_an_encrypted_database_connection(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.debug' => false, 'database.connections.pgsql.sslmode' => 'prefer']);

        $this->artisan('env:check')
            ->expectsOutputToContain('DB_SSLMODE is not "require"')
            ->assertFailed();
    }

    public function test_the_admin_connection_can_use_its_own_host_and_port(): void
    {
        // Without DB_ADMIN_HOST the admin connection follows DB_HOST (as it does here).
        $this->assertSame(
            config('database.connections.pgsql.host'),
            config('database.connections.pgsql_admin.host')
        );
        $this->assertSame(
            config('database.connections.pgsql.port'),
            config('database.connections.pgsql_admin.port')
        );
    }
}