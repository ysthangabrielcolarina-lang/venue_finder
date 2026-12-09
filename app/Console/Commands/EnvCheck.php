<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * php artisan env:check
 *
 * Shows which environment the app is running in, which database each of the two
 * connections reaches, and warns about unsafe settings. Passwords are never printed.
 * Use it after changing .env, and before and after a deployment.
 */
class EnvCheck extends Command
{
    // A 1x1 pixel PNG, used to test the receipt bucket.
    private const TEST_IMAGE = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected $signature = 'env:check';

    protected $description = 'Show the current environment and database settings, and check that they are safe';

    public function handle(): int
    {
        $problems = [];
        $warnings = [];

        $this->info('Environment');
        $this->line('  APP_ENV   : '.app()->environment());
        $this->line('  APP_DEBUG : '.(config('app.debug') ? 'true' : 'false'));
        $this->line('  APP_URL   : '.config('app.url'));

        // Receipts are saved on the default disk: "local" (a private folder) or "s3" (a bucket).
        $disk = config('filesystems.default');
        $driver = config("filesystems.disks.{$disk}.driver");
        $this->line("  Disk      : {$disk} ({$driver})");

        foreach (['pgsql' => 'website connection', 'pgsql_admin' => 'admin connection (migrations only)'] as $name => $label) {
            $config = config("database.connections.{$name}");

            $this->newLine();
            $this->info("{$name}: {$label}");
            $this->line("  host     : {$config['host']}:{$config['port']}");
            $this->line("  database : {$config['database']}");
            $this->line("  user     : {$config['username']}");
            $this->line('  sslmode  : '.($config['sslmode'] ?? 'not set'));

            try {
                $row = DB::connection($name)->selectOne('select current_user as who, current_setting(\'server_version\') as version');
                $this->line("  status   : connected as {$row->who}, PostgreSQL {$row->version}");
            } catch (\Throwable $e) {
                $this->error('  status   : cannot connect');
                $problems[] = "The {$name} connection cannot connect.";
            }
        }

        if ($driver === 's3') {
            $this->newLine();
            $this->info("{$disk}: receipt bucket");
            $this->line('  bucket   : '.config("filesystems.disks.{$disk}.bucket"));
            $this->line('  endpoint : '.(parse_url((string) config("filesystems.disks.{$disk}.endpoint"), PHP_URL_HOST) ?: 'default'));
            $this->line('  region   : '.config("filesystems.disks.{$disk}.region"));

            // A tiny test image proves that the keys work. It is an image because the
            // bucket accepts only images. The file is deleted right away.
            try {
                $file = 'env-check-'.now()->timestamp.'.png';
                $saved = Storage::disk($disk)->put($file, base64_decode(self::TEST_IMAGE));
                $deleted = $saved && Storage::disk($disk)->delete($file);

                if ($deleted) {
                    $this->line('  status   : can write and delete files');
                } else {
                    $this->error('  status   : cannot write to the bucket');
                    $problems[] = 'The receipt bucket cannot be written to. Check the AWS_* values in the env file.';
                }
            } catch (\Throwable $e) {
                $this->error('  status   : cannot reach the bucket');
                $this->line('  reason   : '.Str::limit(preg_replace('/\s+/', ' ', $e->getMessage()), 300));
                $problems[] = 'The receipt bucket cannot be reached. Check the AWS_* values in the env file.';
            }
        }

        if (app()->isProduction() && $driver === 'local') {
            $warnings[] = 'Receipts are saved on the server\'s own disk. Many hosts erase it on restart. Use a bucket (FILESYSTEM_DISK=s3) unless the disk is permanent.';
        }

        if (app()->isProduction()) {
            if (config('app.debug')) {
                $problems[] = 'APP_DEBUG is true. In production it must be false, or visitors can see error details.';
            }
            if (! in_array(config('database.connections.pgsql.sslmode'), ['require', 'verify-ca', 'verify-full'], true)) {
                $problems[] = 'DB_SSLMODE is not "require". The database connection should be encrypted in production.';
            }
            if (config('database.connections.pgsql.username') === config('database.connections.pgsql_admin.username')) {
                $problems[] = 'The website uses the admin account. It should use the limited venue_app account.';
            }
        }

        $this->newLine();

        foreach ($warnings as $warning) {
            $this->warn('Warning: '.$warning);
        }

        if ($problems) {
            $this->error('Problems found:');
            foreach ($problems as $problem) {
                $this->line('  - '.$problem);
            }

            return self::FAILURE;
        }

        $this->info('All checks passed.');

        return self::SUCCESS;
    }
}