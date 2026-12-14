<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecipientStatus;
use Database\Factories\ScholarshipStatusHistoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperScholarshipStatusHistory
 */
class ScholarshipStatusHistory extends Model {
    /** @use HasFactory<ScholarshipStatusHistoryFactory> */
    use HasFactory;

    protected $fillable = [
        'scholarship_recipient_id',
        'from_status',
        'to_status',
        'reason',
        'effective_date',
        'performance_summary_id',
        'actor_id',
    ];

    /** @return BelongsTo<ScholarshipRecipient, $this> */
    public function recipient(): BelongsTo {
        return $this->belongsTo(ScholarshipRecipient::class, 'scholarship_recipient_id')->withTrashed();
    }

    /** @return BelongsTo<PerformanceSummary, $this> */
    public function performanceSummary(): BelongsTo {
        return $this->belongsTo(PerformanceSummary::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'from_status' => RecipientStatus::class,
            'to_status' => RecipientStatus::class,
            'effective_date' => 'date',
        ];
    }
}
