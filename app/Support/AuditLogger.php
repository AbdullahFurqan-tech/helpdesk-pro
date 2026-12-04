<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

final class AuditLogger
{
    /**
     * Record an auditable action. Failures must never break the request that
     * triggered them, so the write is best effort.
     */
    public static function record(string $event, ?Model $subject, string $description, array $meta = []): void
    {
        try {
            AuditLog::query()->create([
                'user_id' => auth()->id(),
                'event' => $event,
                'description' => $description,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'meta' => $meta === [] ? null : $meta,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable) {
            // Auditing is observability, not correctness.
        }
    }
}
