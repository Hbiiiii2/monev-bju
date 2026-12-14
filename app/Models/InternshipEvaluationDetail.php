<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InternshipEvaluationDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperInternshipEvaluationDetail
 */
class InternshipEvaluationDetail extends Model {
    /** @use HasFactory<InternshipEvaluationDetailFactory> */
    use HasFactory;

    protected $fillable = [
        'internship_monthly_evaluation_id',
        'internship_evaluation_criterion_id',
        'score',
        'weight_snapshot',
        'weighted_score',
        'notes',
    ];

    /** @return BelongsTo<InternshipMonthlyEvaluation, $this> */
    public function monthlyEvaluation(): BelongsTo {
        return $this->belongsTo(InternshipMonthlyEvaluation::class, 'internship_monthly_evaluation_id')->withTrashed();
    }

    /** @return BelongsTo<InternshipEvaluationCriterion, $this> */
    public function criterion(): BelongsTo {
        return $this->belongsTo(InternshipEvaluationCriterion::class, 'internship_evaluation_criterion_id')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'score' => 'decimal:2',
            'weight_snapshot' => 'decimal:2',
            'weighted_score' => 'decimal:2',
        ];
    }
}
