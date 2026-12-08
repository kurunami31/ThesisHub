<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function index(): View
    {
        $failedJobs = DB::table('failed_jobs')->count();
        $pendingJobs = DB::table('jobs')->count();

        // `latest.sql.gz` is a convenience copy of the newest dump, not a dump
        // of its own, so it must not inflate the count or win "latest".
        $backupFiles = collect(Storage::disk('backups')->files())
            ->filter(fn (string $file): bool => str_starts_with(basename($file), 'thesishub_'))
            ->values();

        $lastBackup = $backupFiles->isNotEmpty()
            ? $backupFiles
                ->map(fn (string $file): array => [
                    'path' => $file,
                    'name' => basename($file),
                    'size' => Storage::disk('backups')->size($file),
                    'modified' => Storage::disk('backups')->lastModified($file),
                ])
                ->sortByDesc('modified')
                ->first()
            : null;

        $tableCounts = [];
        foreach (['users', 'capstone_groups', 'proposals', 'adviser_assignments', 'audit_logs', 'similarity_matches', 'academic_terms'] as $table) {
            $tableCounts[$table] = DB::table($table)->count();
        }

        $dbSize = DB::selectOne('SELECT
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
            FROM information_schema.tables
            WHERE table_schema = DATABASE()')?->size_mb ?? 0;

        // Laravel's migration table records the migration name and batch only;
        // there is no created_at column to read.
        $migrations = DB::table('migrations')->orderByDesc('batch')->orderByDesc('id')->get(['migration', 'batch']);

        return view('admin.system.index', [
            'failedJobs' => $failedJobs,
            'pendingJobs' => $pendingJobs,
            'lastBackup' => $lastBackup,
            'backupCount' => $backupFiles->count(),
            'tableCounts' => $tableCounts,
            'dbSize' => $dbSize,
            'migrations' => $migrations,
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
        ]);
    }

    public function backup(Request $request): RedirectResponse
    {
        try {
            $exitCode = Artisan::call('db:backup');

            if ($exitCode === 0) {
                return back()->with('flash', ['type' => 'success', 'message' => 'Backup completed successfully.']);
            }

            return back()->with('flash', ['type' => 'danger', 'message' => 'Backup command failed. Check logs.']);
        } catch (\Throwable $e) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Backup error: '.$e->getMessage()]);
        }
    }
}
