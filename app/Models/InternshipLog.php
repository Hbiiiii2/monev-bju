<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApprovalStatus;
use Database\Factories\InternshipLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperInternshipLog
 */
class InternshipLog extends Model {
    /** @use HasFactory<InternshipLogFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'internship_assignment_id',
        'activity_date',
        'started_at',
        'ended_at',
        'title',
        'work_description',
        'evidence_url',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'reviewer_notes',
    ];

    /**
     * @param  Builder<InternshipLog>  $query
     * @return Builder<InternshipLog>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        if ($user->isStudent()) {
            return $query->whereHas('assignment.student', static fn (Builder $q): Builder => $q->where('user_id', $user->id));
        }

        if ($user->isInternshipPic()) {
            return $query->whereHas(
                'assignment',
                static fn (Builder $q): Builder => $q->managedByMentor($user),
            );
        }

        if ($user->campus_id !== null) {
            return $query->whereHas('assignment.student', static fn (Builder $q): Builder => $q->where('campus_id', $user->campus_id));
        }

        return $query;
    }

    /** @return BelongsTo<InternshipAssignment, $this> */
    public function assignment(): BelongsTo {
        return $this->belongsTo(InternshipAssignment::class, 'internship_assignment_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    /** @return MorphMany<ApprovalReview, $this> */
    public function reviews(): MorphMany {
        return $this->morphMany(ApprovalReview::class, 'reviewable')->orderByDesc('created_at');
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
            'activity_date' => 'date',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'status' => ApprovalStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }
}
