<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

/**
 * Delete audit entries older than the retention window.
 *
 * Audit logs are append-only by design, which also means nothing ever removes
 * them. Left alone the table grows with every sign-in, status change and
 * export, so the admin ledger slows down and backups grow for no benefit. A
 * year is the default: long enough for a dispute or an accreditation review,
 * short enough that the table stays answerable.
 */
class PruneAuditLogs extends Command
{
    protected $signature = 'audit:prune
                            {--days= : Delete entries older than this many days (default: thesishub.audit_retention_days)}
                            {--dry-run : Report how many rows would be deleted}';

    protected $description = 'Delete audit log entries older than the retention window';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('thesishub.audit_retention_days', 365));

        if ($days < 1) {
            $this->error('The retention window must be at least one day.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $query = AuditLog::query()->where('created_at', '<', $cutoff);

        if ($this->option('dry-run')) {
            $this->info("{$query->count()} entries older than {$cutoff->toDateString()} would be deleted.");

            return self::SUCCESS;
        }

        $deleted = $query->delete();

        $this->info("Deleted {$deleted} audit entries older than {$cutoff->toDateString()}.");

        return self::SUCCESS;
    }
}
