<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EvaluationPeriodStatus;
use App\Enums\InternshipAggregationMethod;
use App\Support\DateTimeFormat;
use Carbon\CarbonInterface;
use Database\Factories\EvaluationPeriodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * @mixin IdeHelperEvaluationPeriod
 */
class EvaluationPeriod extends Model {
    /** @use HasFactory<EvaluationPeriodFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'academic_period_id',
        'scholarship_id',
        'name',
        'starts_at',
        'ends_at',
        'status',
        'min_gpa',
        'min_ips',
        'require_all_contribution_categories',
        'internship_aggregation_method',
        'academic_weight',
        'contribution_weight',
        'internship_weight',
        'achievement_bonus_points',
        'achievement_bonus_cap',
        'policy_version',
        'policy_notes',
    ];

    /**
     * @param  Builder<EvaluationPeriod>  $query
     * @return Builder<EvaluationPeriod>
     */
    public function scopeOpen(Builder $query): Builder {
        return $query->where('status', EvaluationPeriodStatus::Open);
    }

    /**
     * @param  Builder<EvaluationPeriod>  $query
     * @return Builder<EvaluationPeriod>
     */
    public function scopeAcceptingSubmissions(Builder $query, ?CarbonInterface $referenceDate = null): Builder {
        $today = DateTimeFormat::todayString($referenceDate);

        return $query
            ->where('status', EvaluationPeriodStatus::Open)
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today);
    }

    public function isWithinSubmissionWindow(?CarbonInterface $referenceDate = null): bool {
        if ($this->trashed() || $this->status !== EvaluationPeriodStatus::Open) {
            return false;
        }

        $today = DateTimeFormat::todayString($referenceDate);
        $startsAt = $this->starts_at->toDateString();
        $endsAt = $this->ends_at->toDateString();

        return $today >= $startsAt && $today <= $endsAt;
    }

    public function submissionWindowMessage(?CarbonInterface $referenceDate = null): ?string {
        if ($this->trashed()) {
            return "Periode pengisian '$this->name' sudah dihapus/ditutup.";
        }

        if ($this->status !== EvaluationPeriodStatus::Open) {
            return "Periode pengisian '$this->name' sudah ditutup ({$this->status->label()}).";
        }

        $today = DateTimeFormat::todayString($referenceDate);
        $startsAt = $this->starts_at->toDateString();
        $endsAt = $this->ends_at->toDateString();

        if ($today < $startsAt) {
            return "Periode pengisian '$this->name' baru dibuka mulai " . DateTimeFormat::displayDate($this->starts_at) . '.';
        }

        if ($today > $endsAt) {
            return "Batas waktu pengisian '$this->name' telah berakhir pada " . DateTimeFormat::displayDate($this->ends_at) . '.';
        }

        return null;
    }

    /**
     * @throws ValidationException
     */
    public static function assertAcceptsSubmissions(?self $period, string $field = 'evaluation_period_id'): void {
        if (!$period instanceof self) {
            throw ValidationException::withMessages([
                $field => 'Periode evaluasi tidak ditemukan.',
            ]);
        }

        if (!$period->isWithinSubmissionWindow()) {
            throw ValidationException::withMessages([
                $field => $period->submissionWindowMessage()
                    ?? 'Periode pengisian telah ditutup atau melewati batas waktu (deadline).',
            ]);
        }
    }

    /** @return BelongsTo<AcademicPeriod, $this> */
    public function academicPeriod(): BelongsTo {
        return $this->belongsTo(AcademicPeriod::class)->withTrashed();
    }

    /** @return BelongsTo<Scholarship, $this> */
    public function scholarship(): BelongsTo {
        return $this->belongsTo(Scholarship::class)->withTrashed();
    }

    /** @return HasMany<ContributionTarget, $this> */
    public function contributionTargets(): HasMany {
        return $this->hasMany(ContributionTarget::class);
    }

    /** @return HasMany<ContributionActivity, $this> */
    public function contributionActivities(): HasMany {
        return $this->hasMany(ContributionActivity::class);
    }

    /** @return HasMany<InternshipAssignment, $this> */
    public function internshipAssignments(): HasMany {
        return $this->hasMany(InternshipAssignment::class);
    }

    /** @return HasMany<PerformanceSummary, $this> */
    public function performanceSummaries(): HasMany {
        return $this->hasMany(PerformanceSummary::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'status' => EvaluationPeriodStatus::class,
            'min_gpa' => 'decimal:2',
            'min_ips' => 'decimal:2',
            'require_all_contribution_categories' => 'boolean',
            'internship_aggregation_method' => InternshipAggregationMethod::class,
            'academic_weight' => 'decimal:2',
            'contribution_weight' => 'decimal:2',
            'internship_weight' => 'decimal:2',
            'achievement_bonus_points' => 'decimal:2',
            'achievement_bonus_cap' => 'decimal:2',
            'policy_version' => 'integer',
        ];
    }
}
