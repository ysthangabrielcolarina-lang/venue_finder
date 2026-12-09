<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_env_check_warns_in_production_when_receipts_stay_on_the_local_disk(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'app.debug' => false,
            'database.connections.pgsql.sslmode' => 'require',
            'database.connections.pgsql.username' => 'venue_app',
            'filesystems.default' => 'local',
        ]);

        // A warning does not fail the check. It only reminds you.
        $this->artisan('env:check')->expectsOutputToContain('Warning: Receipts are saved on the server');
    }

    public function test_env_check_tests_the_receipt_bucket_when_the_s3_disk_is_used(): void
    {
        Storage::fake('s3');
        config(['filesystems.default' => 's3', 'filesystems.disks.s3.bucket' => 'receipts']);

        $this->artisan('env:check')
            ->expectsOutputToContain('s3: receipt bucket')
            ->expectsOutputToContain('bucket   : receipts')
            ->expectsOutputToContain('can write and delete files')
            ->assertSuccessful();

        // The test file is removed again.
        $this->assertSame([], Storage::disk('s3')->allFiles());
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