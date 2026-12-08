<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Create a compressed SQL dump of the application database.
 *
 * The dump includes structure and data for all tables. Views, triggers,
 * routines, and events are included via mysqldump flags. The output is
 * gzipped and stored under storage/app/backups/ with a timestamped name.
 *
 * When `thesishub.backup_disk` names another disk (typically "s3"), the dump
 * is copied there as well, and `thesishub.backup_retention` controls how many
 * local dumps are kept. Run nightly from the scheduler.
 *
 * Usage:
 *   php artisan db:backup                    # uses mysql_admin connection
 *   php artisan db:backup --connection=mysql # uses the DML connection
 *   php artisan db:backup --path=/custom/dir --filename=custom.sql.gz
 *   php artisan db:backup --keep=0           # do not prune after writing
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup
                            {--connection=mysql_admin : Database connection to dump}
                            {--path= : Custom output directory (default: the backups disk)}
                            {--filename= : Custom filename (default: thesishub_YYYYMMDD_HHMMSS.sql.gz)}
                            {--keep= : Local dumps to retain after writing (default: thesishub.backup_retention)}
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

        $outputDir = $customPath ?? config('filesystems.disks.backups.root', storage_path('app/backups'));

        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $filename = $customFilename ?? 'thesishub_'.now()->format('Ymd_His').'.sql'.($compress ? '.gz' : '');
        $outputPath = $outputDir.DIRECTORY_SEPARATOR.$filename;

        $this->info("Dumping {$database} from {$host}:{$port} as {$username}");

        $mysqldumpPath = config('thesishub.mysqldump_path', 'mysqldump');

        $args = [
            $mysqldumpPath,
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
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

        // The password travels in the environment rather than in argv, where
        // any local user could read it from the process list.
        $dump = new Process($args, null, ['MYSQL_PWD' => (string) $password], null, 300);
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

        $offSiteCopied = $this->copyOffSite($outputPath, $filename);

        // A custom --path is a one-off, so leave its contents alone.
        if ($customPath === null) {
            $this->prune($outputDir);
        }

        return $offSiteCopied ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Copy the dump to the configured off-site disk, when one is set.
     *
     * A failed off-site copy is reported as a failed backup: a dump that only
     * exists on the machine it protects is not a backup worth scheduling.
     */
    private function copyOffSite(string $path, string $filename): bool
    {
        $disk = config('thesishub.backup_disk');

        if (blank($disk)) {
            return true;
        }

        $stream = fopen($path, 'rb');

        if ($stream === false) {
            $this->error("Could not read {$path} for off-site copying.");

            return false;
        }

        try {
            Storage::disk($disk)->writeStream("backups/{$filename}", $stream);

            $this->info("Copied to the [{$disk}] disk as backups/{$filename}");

            return true;
        } catch (\Throwable $e) {
            $this->error("Off-site copy to [{$disk}] failed: {$e->getMessage()}");

            return false;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * Keep the newest N dumps (and the latest copy), deleting the rest.
     */
    private function prune(string $outputDir): void
    {
        $keep = (int) ($this->option('keep') ?? config('thesishub.backup_retention', 14));

        if ($keep <= 0) {
            return;
        }

        $dumps = collect(glob($outputDir.DIRECTORY_SEPARATOR.'thesishub_*.sql*') ?: [])
            ->reject(fn (string $file): bool => basename($file) === 'latest.sql' || basename($file) === 'latest.sql.gz')
            ->sortByDesc(fn (string $file): int => filemtime($file) ?: 0)
            ->values();

        $expired = $dumps->slice($keep);

        foreach ($expired as $file) {
            if (@unlink($file)) {
                $this->line('Pruned '.basename($file));
            }
        }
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
