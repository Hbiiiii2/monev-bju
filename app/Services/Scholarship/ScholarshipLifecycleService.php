<?php

declare(strict_types=1);

namespace App\Services\Scholarship;

use App\Enums\RecipientStatus;
use App\Models\PerformanceSummary;
use App\Models\ScholarshipRecipient;
use App\Models\ScholarshipStatusHistory;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

use function in_array;

/**
 * Manages explicit lifecycle status transitions for ScholarshipRecipient records
 * with append-only ScholarshipStatusHistory logging.
 */
final class ScholarshipLifecycleService {
    public function transition(
        ScholarshipRecipient $recipient,
        RecipientStatus $toStatus,
        ?User $actor = null,
        ?string $reason = null,
        ?string $effectiveDate = null,
        ?PerformanceSummary $summary = null,
    ): ScholarshipStatusHistory {
        return DB::transaction(static function () use ($recipient, $toStatus, $actor, $reason, $effectiveDate, $summary): ScholarshipStatusHistory {
            $fromStatus = $recipient->status;

            $endedAt = $recipient->ended_at?->toDateString();
            if (in_array($toStatus, [
                RecipientStatus::Revoked,
                RecipientStatus::Completed,
                RecipientStatus::Graduated,
                RecipientStatus::Withdrawn,
                RecipientStatus::Expired,
            ], true)) {
                $endedAt = $effectiveDate ?? now()->toDateString();
            } elseif ($toStatus === RecipientStatus::Active && $fromStatus === RecipientStatus::OnMonitoring) {
                $endedAt = $recipient->ended_at?->toDateString();
            }

            $recipient->update([
                'status' => $toStatus,
                'ended_at' => $endedAt,
                'notes' => $reason ?? $recipient->notes,
            ]);

            /** @var ScholarshipStatusHistory $history */
            $history = ScholarshipStatusHistory::create([
                'scholarship_recipient_id' => $recipient->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reason' => $reason,
                'effective_date' => $effectiveDate ?? now()->toDateString(),
                'performance_summary_id' => $summary?->id,
                'actor_id' => $actor?->id,
            ]);

            AuditLogger::record(
                'scholarship_recipient.status_changed',
                "Status penerima beasiswa #$recipient->id berubah dari {$fromStatus->label()} ke {$toStatus->label()}.",
                $recipient,
                $actor,
                [
                    'from' => $fromStatus->value,
                    'to' => $toStatus->value,
                    'effective_date' => $effectiveDate,
                    'performance_summary_id' => $summary?->id,
                ],
            );

            return $history;
        });
    }
}
