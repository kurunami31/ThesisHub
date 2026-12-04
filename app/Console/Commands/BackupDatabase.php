<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Create a compressed SQL dump of the application database.
 *
 * The dump includes structure and data for all tables. Views, triggers,
 * routines, and events are included via mysqldump flags. The output is
 * gzipped and stored under storage/app/backups/ with a timestamped name.
 *
 * Usage:
 *   php artisan db:backup                    # uses mysql_admin connection
 *   php artisan db:backup --connection=mysql # uses the DML connection
 *   php artisan db:backup --path=/custom/dir --filename=custom.sql.gz
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup
                            {--connection=mysql_admin : Database connection to dump}
                            {--path= : Custom output directory (default: storage/app/backups)}
                            {--filename= : Custom filename (default: thesishub_YYYYMMDD_HHMMSS.sql.gz)}
                            {--no-compress : Write plain .sql instead of .sql.gz}';

    protected $description = 'Create a compressed SQL dump of the database';

    public function handle(): int
    {
        $connectionName = $this->option('connection');
        $customPath = $this->option('path');
        $customFilename = $this->option('filename');
        $compress = ! $this->option('no-compress');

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

        $outputDir = $customPath ?? storage_path('app/backups');

        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $filename = $customFilename ?? 'thesishub_'.now()->format('Ymd_His').'.sql'.($compress ? '.gz' : '');
        $outputPath = $outputDir.DIRECTORY_SEPARATOR.$filename;

        $this->info("Dumping {$database} from {$host}:{$port} as {$username}");

        $mysqldumpPath = 'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe';

        $args = [
            $mysqldumpPath,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--password='.$password,
            '--single-transaction',
            '--routines',
            '--triggers',
            '--events',
            '--set-gtid-purged=OFF',
            '--column-statistics=0',
            '--quick',
            '--lock-tables=false',
            $database,
        ];

        $dump = new Process($args, null, null, null, 300);
        $dump->setTimeout(300);
        $dump->run();

        if (! $dump->isSuccessful()) {
            $this->error('mysqldump failed: '.$dump->getErrorOutput());

            return self::FAILURE;
        }

        $output = $dump->getOutput();

        if ($compress) {
            // Use PHP's gzencode instead of external gzip for cross-platform support
            $output = gzencode($output, 9);
            file_put_contents($outputPath, $output);
        } else {
            file_put_contents($outputPath, $output);
        }

        $size = filesize($outputPath);
        $this->info("Backup written to {$outputPath} (".$this->formatBytes($size).')');

        // Also write a latest copy for easy scripting (symlink not reliable on Windows)
        $latest = $outputDir.DIRECTORY_SEPARATOR.'latest.sql'.($compress ? '.gz' : '');
        if (file_exists($latest)) {
            unlink($latest);
        }
        copy($outputPath, $latest);

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2).' '.$units[$i];
    }
}
