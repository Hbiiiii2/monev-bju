<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecipientStatus;
use App\Enums\StudentStatus;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperStudent
 */
class Student extends Model {
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'campus_id',
        'nim',
        'study_program',
        'entry_year',
        'status',
    ];

    /**
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('status', StudentStatus::Active);
    }

    /**
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        if ($user->isStudent()) {
            return $query->where('user_id', $user->id);
        }

        if ($user->isInternshipPic()) {
            return $query->whereHas(
                'internshipAssignments',
                static fn (Builder $q): Builder => $q->managedByMentor($user),
            );
        }

        if ($user->campus_id !== null) {
            return $query->where('campus_id', $user->campus_id);
        }

        return $query;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo {
        return $this->belongsTo(Campus::class)->withTrashed();
    }

    /** @return HasMany<ScholarshipRecipient, $this> */
    public function scholarshipRecipients(): HasMany {
        return $this->hasMany(ScholarshipRecipient::class);
    }

    /** @return HasMany<AcademicRecord, $this> */
    public function academicRecords(): HasMany {
        return $this->hasMany(AcademicRecord::class);
    }

    /** @return HasMany<ContributionActivity, $this> */
    public function contributionActivities(): HasMany {
        return $this->hasMany(ContributionActivity::class);
    }

    /** @return HasMany<InternshipAssignment, $this> */
    public function internshipAssignments(): HasMany {
        return $this->hasMany(InternshipAssignment::class);
    }

    /** @return HasMany<InternshipTransfer, $this> */
    public function internshipTransfers(): HasMany {
        return $this->hasMany(InternshipTransfer::class)->orderByDesc('created_at');
    }

    /** @return HasManyThrough<InternshipLog, InternshipAssignment, $this> */
    public function internshipLogs(): HasManyThrough {
        return $this->hasManyThrough(InternshipLog::class, InternshipAssignment::class);
    }

    /** @return HasMany<PerformanceSummary, $this> */
    public function performanceSummaries(): HasMany {
        return $this->hasMany(PerformanceSummary::class);
    }

    /**
     * Resolves the student's active submission-eligible scholarship recipient record (no historical fallback).
     */
    public function submissionEligibleScholarshipRecipient(): ?ScholarshipRecipient {
        return $this->scholarshipRecipients()
            ->with('scholarship')
            ->whereIn('status', [
                RecipientStatus::Active->value,
                RecipientStatus::OnMonitoring->value,
                RecipientStatus::Verified->value,
            ])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Resolves the student's current scholarship recipient record (prioritizing active/monitoring/verified status).
     */
    public function activeScholarshipRecipient(): ?ScholarshipRecipient {
        $active = $this->submissionEligibleScholarshipRecipient();

        if ($active instanceof ScholarshipRecipient) {
            return $active;
        }

        return $this->scholarshipRecipients()
            ->with('scholarship')
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Returns evaluation periods eligible for this student based on their assigned scholarship tier.
     *
     * @return Collection<int, EvaluationPeriod>
     */
    public function eligibleEvaluationPeriods(bool $onlyOpen = true, bool $onlyAcceptingSubmissions = false): Collection {
        if ($onlyAcceptingSubmissions) {
            $activeRecipient = $this->submissionEligibleScholarshipRecipient();
            if (!$activeRecipient instanceof ScholarshipRecipient) {
                return new Collection;
            }

            return EvaluationPeriod::query()
                ->where('scholarship_id', $activeRecipient->scholarship_id)
                ->acceptingSubmissions()
                ->orderByDesc('starts_at')
                ->orderByDesc('id')
                ->get();
        }

        $recipient = $this->activeScholarshipRecipient();
        $query = EvaluationPeriod::query()
            ->orderByDesc('starts_at')
            ->orderByDesc('id');

        if ($recipient instanceof ScholarshipRecipient) {
            $query->where('scholarship_id', $recipient->scholarship_id);
        }

        if (!$onlyOpen) {
            return $query->get();
        }

        $openPeriods = (clone $query)->open()->get();
        if ($openPeriods->isNotEmpty() || !$recipient instanceof ScholarshipRecipient) {
            return $openPeriods;
        }

        return $query->get();
    }

    /**
     * Resolves the single active/latest evaluation period matching the student's assigned scholarship.
     */
    public function assignedEvaluationPeriod(bool $onlyOpen = true, bool $onlyAcceptingSubmissions = false): ?EvaluationPeriod {
        $recipient = $onlyAcceptingSubmissions
            ? $this->submissionEligibleScholarshipRecipient()
            : $this->activeScholarshipRecipient();

        if (!$recipient instanceof ScholarshipRecipient) {
            return null;
        }

        return $this->eligibleEvaluationPeriods($onlyOpen, $onlyAcceptingSubmissions)->first();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'entry_year' => 'integer',
            'status' => StudentStatus::class,
        ];
    }
}
