<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\ChairApprovalStatus;
use Database\Factories\ContributionActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperContributionActivity
 */
class ContributionActivity extends Model {
    /** @use HasFactory<ContributionActivityFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'evaluation_period_id',
        'contribution_category_id',
        'organization_id',
        'campus_event_id',
        'title',
        'description',
        'output_result',
        'platform',
        'competition_rank',
        'activity_date',
        'started_at',
        'ended_at',
        'membership_ended_at',
        'role_in_activity',
        'jobdesk',
        'organizer',
        'decree_number',
        'location',
        'evidence_url',
        'claim_fingerprint',
        'status',
        'organization_chair_user_id',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'reviewer_notes',
    ];

    /**
     * @param  Builder<ContributionActivity>  $query
     * @return Builder<ContributionActivity>
     */
    public function scopeApproved(Builder $query): Builder {
        return $query->where('status', ApprovalStatus::Approved);
    }

    /**
     * @param  Builder<ContributionActivity>  $query
     * @return Builder<ContributionActivity>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        if ($user->isStudent()) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('user_id', $user->id));
        }

        if ($user->isInternshipPic()) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isOrganizationChair()) {
            return $query->where(static function (Builder $q) use ($user): void {
                $q->whereHas('organization.appointments', static function (Builder $appt) use ($user): void {
                    $appt->where('user_id', $user->id)->activeAt(now());
                })->orWhere(static function (Builder $legacy) use ($user): void {
                    $legacy->where('organization_chair_user_id', $user->id)
                        ->whereDoesntHave('organization.appointments');
                });
            });
        }

        if ($user->campus_id !== null) {
            return $query->whereHas('student', static fn (Builder $q): Builder => $q->where('campus_id', $user->campus_id));
        }

        return $query;
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<EvaluationPeriod, $this> */
    public function evaluationPeriod(): BelongsTo {
        return $this->belongsTo(EvaluationPeriod::class)->withTrashed();
    }

    /** @return BelongsTo<ContributionCategory, $this> */
    public function category(): BelongsTo {
        return $this->belongsTo(ContributionCategory::class, 'contribution_category_id')->withTrashed();
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo {
        return $this->belongsTo(Organization::class)->withTrashed();
    }

    /** @return BelongsTo<CampusEvent, $this> */
    public function campusEvent(): BelongsTo {
        return $this->belongsTo(CampusEvent::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function organizationChair(): BelongsTo {
        return $this->belongsTo(User::class, 'organization_chair_user_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    /** @return HasOne<ContributionAchievement, $this> */
    public function achievement(): HasOne {
        return $this->hasOne(ContributionAchievement::class);
    }

    /** @return MorphMany<ApprovalReview, $this> */
    public function reviews(): MorphMany {
        return $this->morphMany(ApprovalReview::class, 'reviewable')->orderByDesc('created_at');
    }

    /** @return HasMany<OrganizationPortfolioEvent, $this> */
    public function portfolioEvents(): HasMany {
        return $this->hasMany(OrganizationPortfolioEvent::class)
            ->orderBy('position')
            ->orderBy('id');
    }

    /** @return MorphMany<EvidenceAttachment, $this> */
    public function attachments(): MorphMany {
        return $this->morphMany(EvidenceAttachment::class, 'attachable')
            ->orderBy('position')
            ->orderBy('id');
    }

    public function hasAllPortfolioEventsApprovedByChair(): bool {
        $events = $this->portfolioEvents;

        if ($events->isEmpty()) {
            return false;
        }

        return $events->every(
            static fn (OrganizationPortfolioEvent $event): bool => $event->chair_approval_status === ChairApprovalStatus::Approved,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'activity_date' => 'date',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'membership_ended_at' => 'date',
            'status' => ApprovalStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }
}
