<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContributionTargetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperContributionTarget
 */
class ContributionTarget extends Model {
    /** @use HasFactory<ContributionTargetFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'evaluation_period_id',
        'contribution_category_id',
        'target_value',
        'unit',
        'is_mandatory',
        'notes',
    ];

    /** @return BelongsTo<EvaluationPeriod, $this> */
    public function evaluationPeriod(): BelongsTo {
        return $this->belongsTo(EvaluationPeriod::class)->withTrashed();
    }

    /** @return BelongsTo<ContributionCategory, $this> */
    public function category(): BelongsTo {
        return $this->belongsTo(ContributionCategory::class, 'contribution_category_id')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'target_value' => 'integer',
            'is_mandatory' => 'boolean',
        ];
    }
}
