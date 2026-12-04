<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * Restore a database from a SQL dump (plain or gzipped).
 *
 * The command is intentionally destructive — it drops and recreates the
 * target database before loading the dump. Use with care.
 *
 * Usage:
 *   php artisan db:restore /path/to/backup.sql.gz
 *   php artisan db:restore latest --connection=mysql_admin
 *
 * The special argument "latest" resolves to the latest.sql.gz symlink
 * created by the backup command.
 */
class RestoreDatabase extends Command
{
    protected $signature = 'db:restore
                            {source : Path to .sql or .sql.gz file, or "latest"}
                            {--connection=mysql_admin : Target database connection}
                            {--force : Skip confirmation prompt}';

    protected $description = 'Restore a database from a SQL dump (plain or gzipped)';

    public function handle(): int
    {
        $source = $this->argument('source');
        $connectionName = $this->option('connection');
        $force = $this->option('force');

        $config = config("database.connections.{$connectionName}");

        if (! $config) {
            $this->error("Connection [{$connectionName}] not found in config/database.php");

            return self::FAILURE;
        }

        $database = $config['database'];
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? 3306;
        $username = $config['username'];
        $password = $config['password'];

        // Resolve "latest" to the symlink in the default backup directory
        if ($source === 'latest') {
            $defaultDir = storage_path('app/backups');
            $source = $defaultDir.DIRECTORY_SEPARATOR.'latest.sql.gz';

            if (! file_exists($source)) {
                $this->error("No latest backup found at {$source}");

                return self::FAILURE;
            }
        }

        $source = realpath($source);

        if (! $source || ! file_exists($source)) {
            $this->error("Source file not found: {$source}");

            return self::FAILURE;
        }

        $isGzipped = str_ends_with($source, '.gz');

        if (! $force) {
            if (! $this->confirm("This will DROP and RECREATE database [{$database}] on {$host}:{$port}. Continue?")) {
                $this->info('Aborted.');

                return self::SUCCESS;
            }
        }

        $this->info("Restoring {$database} from {$source}");

        $mysqlPath = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe';

        // Drop and recreate the database
        $dropCreate = new Process([
            $mysqlPath,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--password='.$password,
            '-e',
            "DROP DATABASE IF EXISTS `{$database}`; CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;",
        ], null, null, null, 60);

        $dropCreate->run();

        if (! $dropCreate->isSuccessful()) {
            $this->error('Failed to recreate database: '.$dropCreate->getErrorOutput());

            return self::FAILURE;
        }

        // Load the dump
        $input = file_get_contents($source);

        if ($isGzipped) {
            $input = gzdecode($input);
        }

        $mysql = new Process([
            $mysqlPath,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--password='.$password,
            $database,
        ], null, null, null, 300);
        $mysql->setTimeout(300);
        $mysql->setInput($input);
        $mysql->run();

        if (! $mysql->isSuccessful()) {
            $this->error('Restore failed: '.$mysql->getErrorOutput());

            return self::FAILURE;
        }

        $this->info("Database {$database} restored successfully.");

        return self::SUCCESS;
    }
}
