<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AcademicReviewStatus;
use App\Enums\ComplianceStatus;
use App\Enums\EvaluationReadinessStatus;
use App\Enums\EvaluationRecommendation;
use App\Enums\ScholarshipDecision;
use Database\Factories\PerformanceSummaryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin IdeHelperPerformanceSummary
 */
class PerformanceSummary extends Model {
    /** @use HasFactory<PerformanceSummaryFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id',
        'evaluation_period_id',
        'academic_score',
        'contribution_score',
        'internship_score',
        'achievement_bonus',
        'domain_scores',
        'total_score',
        'compliance_status',
        'readiness_status',
        'compliance_details',
        'missing_data',
        'recommendation',
        'recommendation_reasons',
        'is_finalized',
        'policy_snapshot',
        'finalized_by',
        'finalized_at',
        'evaluator_notes',
        'scholarship_decision_note',
        'scholarship_decision',
        'decision_by',
        'decision_at',
        'decision_effective_date',
        'academic_review_status',
        'academic_reviewed_by',
        'academic_reviewed_at',
        'academic_review_notes',
        'administrative_executed_at',
        'administrative_executed_by',
    ];

    /**
     * @param  Builder<PerformanceSummary>  $query
     * @return Builder<PerformanceSummary>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        return $query->whereHas('student', static fn (Builder $q): Builder => $q->forUser($user));
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<EvaluationPeriod, $this> */
    public function evaluationPeriod(): BelongsTo {
        return $this->belongsTo(EvaluationPeriod::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function finalizedByUser(): BelongsTo {
        return $this->belongsTo(User::class, 'finalized_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function decisionByUser(): BelongsTo {
        return $this->belongsTo(User::class, 'decision_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function academicReviewedByUser(): BelongsTo {
        return $this->belongsTo(User::class, 'academic_reviewed_by')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function administrativeExecutedByUser(): BelongsTo {
        return $this->belongsTo(User::class, 'administrative_executed_by')->withTrashed();
    }

    /** @return HasMany<ScholarshipAppeal, $this> */
    public function appeals(): HasMany {
        return $this->hasMany(ScholarshipAppeal::class)->orderByDesc('created_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'academic_score' => 'decimal:2',
            'contribution_score' => 'decimal:2',
            'internship_score' => 'decimal:2',
            'achievement_bonus' => 'decimal:2',
            'domain_scores' => 'array',
            'total_score' => 'decimal:2',
            'compliance_status' => ComplianceStatus::class,
            'readiness_status' => EvaluationReadinessStatus::class,
            'compliance_details' => 'array',
            'missing_data' => 'array',
            'recommendation' => EvaluationRecommendation::class,
            'recommendation_reasons' => 'array',
            'is_finalized' => 'boolean',
            'policy_snapshot' => 'array',
            'finalized_at' => 'datetime',
            'scholarship_decision' => ScholarshipDecision::class,
            'decision_at' => 'datetime',
            'decision_effective_date' => 'date',
            'academic_review_status' => AcademicReviewStatus::class,
            'academic_reviewed_at' => 'datetime',
            'administrative_executed_at' => 'datetime',
        ];
    }
}
