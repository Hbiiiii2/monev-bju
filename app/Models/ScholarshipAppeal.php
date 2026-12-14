<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppealStatus;
use Database\Factories\ScholarshipAppealFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @mixin IdeHelperScholarshipAppeal
 */
class ScholarshipAppeal extends Model {
    /** @use HasFactory<ScholarshipAppealFactory> */
    use HasFactory;

    protected $fillable = [
        'performance_summary_id',
        'student_id',
        'submitted_by',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'resolution_notes',
    ];

    /**
     * @param  Builder<ScholarshipAppeal>  $query
     * @return Builder<ScholarshipAppeal>
     */
    public function scopeOpen(Builder $query): Builder {
        return $query->whereIn('status', [
            AppealStatus::Submitted->value,
            AppealStatus::UnderReview->value,
        ]);
    }

    /**
     * @param  Builder<ScholarshipAppeal>  $query
     * @return Builder<ScholarshipAppeal>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        if ($user->isStudent()) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('user_id', $user->id));
        }

        if ($user->campus_id !== null) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('campus_id', $user->campus_id));
        }

        return $query;
    }

    /** @return BelongsTo<PerformanceSummary, $this> */
    public function performanceSummary(): BelongsTo {
        return $this->belongsTo(PerformanceSummary::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function submittedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'submitted_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function reviewedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    /** @return MorphMany<EvidenceAttachment, $this> */
    public function attachments(): MorphMany {
        return $this->morphMany(EvidenceAttachment::class, 'attachable')
            ->orderBy('position')
            ->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'status' => AppealStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }
}
