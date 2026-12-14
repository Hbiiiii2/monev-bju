<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InternshipEvaluationCriterionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperInternshipEvaluationCriterion
 */
class InternshipEvaluationCriterion extends Model {
    /** @use HasFactory<InternshipEvaluationCriterionFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'internship_evaluation_criteria';

    protected $fillable = [
        'code',
        'name',
        'description',
        'weight',
        'position',
        'is_active',
    ];

    /**
     * @param  Builder<InternshipEvaluationCriterion>  $query
     * @return Builder<InternshipEvaluationCriterion>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'weight' => 'decimal:2',
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
