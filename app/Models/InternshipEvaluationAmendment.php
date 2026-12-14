<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InternshipEvaluationAmendmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperInternshipEvaluationAmendment
 */
class InternshipEvaluationAmendment extends Model {
    /** @use HasFactory<InternshipEvaluationAmendmentFactory> */
    use HasFactory;

    protected $fillable = [
        'internship_monthly_evaluation_id',
        'amended_by',
        'previous_total_score',
        'new_total_score',
        'previous_details_snapshot',
        'new_details_snapshot',
        'reason',
    ];

    /** @return BelongsTo<InternshipMonthlyEvaluation, $this> */
    public function evaluation(): BelongsTo {
        return $this->belongsTo(InternshipMonthlyEvaluation::class, 'internship_monthly_evaluation_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function amendedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'amended_by')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'previous_total_score' => 'decimal:2',
            'new_total_score' => 'decimal:2',
            'previous_details_snapshot' => 'array',
            'new_details_snapshot' => 'array',
        ];
    }
}
