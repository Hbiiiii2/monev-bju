<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MonthlyEvaluationStatus;
use Database\Factories\InternshipMonthlyEvaluationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperInternshipMonthlyEvaluation
 */
class InternshipMonthlyEvaluation extends Model {
    /** @use HasFactory<InternshipMonthlyEvaluationFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'internship_assignment_id',
        'evaluator_id',
        'evaluation_month',
        'total_score',
        'narrative_notes',
        'status',
        'criteria_snapshot',
        'finalized_at',
    ];

    /**
     * @param  Builder<InternshipMonthlyEvaluation>  $query
     * @return Builder<InternshipMonthlyEvaluation>
     */
    public function scopeFinalized(Builder $query): Builder {
        return $query->where('status', MonthlyEvaluationStatus::Finalized);
    }

    /**
     * @param  Builder<InternshipMonthlyEvaluation>  $query
     * @return Builder<InternshipMonthlyEvaluation>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        if ($user->isStudent()) {
            return $query
                ->where('status', MonthlyEvaluationStatus::Finalized)
                ->whereHas('assignment.student', static fn (Builder $q): Builder => $q->where('user_id', $user->id));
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
    public function evaluator(): BelongsTo {
        return $this->belongsTo(User::class, 'evaluator_id')->withTrashed();
    }

    /** @return HasMany<InternshipEvaluationDetail, $this> */
    public function details(): HasMany {
        return $this->hasMany(InternshipEvaluationDetail::class);
    }

    /** @return HasMany<InternshipEvaluationAmendment, $this> */
    public function amendments(): HasMany {
        return $this->hasMany(InternshipEvaluationAmendment::class)->orderByDesc('created_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'total_score' => 'decimal:2',
            'status' => MonthlyEvaluationStatus::class,
            'criteria_snapshot' => 'array',
            'finalized_at' => 'datetime',
        ];
    }
}
