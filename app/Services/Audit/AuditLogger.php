<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class AuditLogger {
    /**
     * Record an immutable audit trail entry.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $event,
        string $description,
        ?Model $subject = null,
        ?User $actor = null,
        array $metadata = [],
    ): ActivityLog {
        $resolvedActor = $actor ?? Auth::user();
        $campusId = null;

        if ($resolvedActor instanceof User) {
            $campusId = $resolvedActor->campus_id;
        }

        if ($campusId === null && $subject !== null && isset($subject->campus_id)) {
            $campusId = (int) $subject->campus_id;
        }

        return ActivityLog::create([
            'user_id' => $resolvedActor instanceof User ? $resolvedActor->id : null,
            'campus_id' => $campusId,
            'event' => $event,
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);
    }
}
