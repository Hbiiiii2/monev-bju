<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ScholarshipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperScholarship
 */
class Scholarship extends Model {
    /** @use HasFactory<ScholarshipFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'coverage_percentage',
        'min_gpa',
        'min_ips',
        'min_contributions',
        'min_digital_contents',
        'require_internship',
        'require_achievement',
        'min_achievements',
        'academic_weight',
        'contribution_weight',
        'internship_weight',
        'achievement_bonus_points',
        'achievement_bonus_cap',
    ];

    /**
     * @param  Builder<Scholarship>  $query
     * @return Builder<Scholarship>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /** @return HasMany<ScholarshipRecipient, $this> */
    public function recipients(): HasMany {
        return $this->hasMany(ScholarshipRecipient::class);
    }

    /** @return HasMany<EvaluationPeriod, $this> */
    public function evaluationPeriods(): HasMany {
        return $this->hasMany(EvaluationPeriod::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'is_active' => 'boolean',
            'coverage_percentage' => 'integer',
            'min_gpa' => 'decimal:2',
            'min_ips' => 'decimal:2',
            'min_contributions' => 'integer',
            'min_digital_contents' => 'integer',
            'require_internship' => 'boolean',
            'require_achievement' => 'boolean',
            'min_achievements' => 'integer',
            'academic_weight' => 'decimal:2',
            'contribution_weight' => 'decimal:2',
            'internship_weight' => 'decimal:2',
            'achievement_bonus_points' => 'decimal:2',
            'achievement_bonus_cap' => 'decimal:2',
        ];
    }
}
