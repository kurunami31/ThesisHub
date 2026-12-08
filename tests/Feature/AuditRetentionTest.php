<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuditRetentionTest extends TestCase
{
    use RefreshDatabase;

    private function log(string $action, Carbon $createdAt): AuditLog
    {
        $log = AuditLog::create([
            'user_id' => null,
            'action' => $action,
            'entity_type' => 'proposal',
            'entity_id' => 1,
        ]);

        // created_at is guarded by the model on purpose; the retention window
        // is about age, so the test has to place the row in the past directly.
        AuditLog::query()->whereKey($log->id)->update(['created_at' => $createdAt]);

        return $log;
    }

    public function test_entries_older_than_the_retention_window_are_deleted(): void
    {
        $old = $this->log('proposal.approved', now()->subDays(400));
        $recent = $this->log('proposal.submitted', now()->subDays(10));

        $this->artisan('audit:prune', ['--days' => 365])->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $recent->id]);
    }

    public function test_the_dry_run_reports_without_deleting(): void
    {
        $old = $this->log('proposal.rejected', now()->subDays(400));

        $this->artisan('audit:prune', ['--days' => 365, '--dry-run' => true])
            ->expectsOutputToContain('would be deleted')
            ->assertSuccessful();

        $this->assertDatabaseHas('audit_logs', ['id' => $old->id]);
    }

    public function test_a_window_shorter_than_one_day_is_rejected(): void
    {
        $this->artisan('audit:prune', ['--days' => 0])
            ->expectsOutputToContain('at least one day')
            ->assertFailed();
    }
}
