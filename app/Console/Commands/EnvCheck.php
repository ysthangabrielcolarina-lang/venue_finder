<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan env:check
 *
 * Shows which environment the app is running in, which database each of the two
 * connections reaches, and warns about unsafe settings. Passwords are never printed.
 * Use it after changing .env, and before and after a deployment.
 */
class EnvCheck extends Command
{
    protected $signature = 'env:check';

    protected $description = 'Show the current environment and database settings, and check that they are safe';

    public function handle(): int
    {
        $problems = [];

        $this->info('Environment');
        $this->line('  APP_ENV   : '.app()->environment());
        $this->line('  APP_DEBUG : '.(config('app.debug') ? 'true' : 'false'));
        $this->line('  APP_URL   : '.config('app.url'));
        $this->line('  Disk      : '.config('filesystems.default').' (receipts are private)');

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