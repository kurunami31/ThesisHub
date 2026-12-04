<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes the append-only audit trail.
 *
 * Kept as a service rather than model logic because the actor is ambient: it
 * comes from the authenticated user, and from the request when there is one.
 * Observers call this; nothing else writes to audit_logs.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $old = null,
        ?array $new = null,
        ?int $userId = null,
    ): void {
        AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $this->requestIp(),
        ]);
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    public function changedAttributes(Model $model, array $keys): array
    {
        $changed = [];

        foreach ($keys as $key) {
            if (! $model->isDirty($key)) {
                continue;
            }

            $changed[$key] = [
                'from' => $model->getRawOriginal($key),
                'to' => $model->getAttributes()[$key] ?? null,
            ];
        }

        return $changed;
    }

    private function requestIp(): ?string
    {
        // Artisan commands and queued jobs have no request. Null is honest;
        // "127.0.0.1" would be a lie that shows up in the audit report.
        return app()->runningInConsole() ? null : request()->ip();
    }
}
