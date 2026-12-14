<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AcademicSemester;
use Database\Factories\AcademicPeriodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperAcademicPeriod
 */
class AcademicPeriod extends Model {
    /** @use HasFactory<AcademicPeriodFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'year',
        'semester',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    /**
     * @param  Builder<AcademicPeriod>  $query
     * @return Builder<AcademicPeriod>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /** @return HasMany<EvaluationPeriod, $this> */
    public function evaluationPeriods(): HasMany {
        return $this->hasMany(EvaluationPeriod::class);
    }

    /** @return HasMany<AcademicRecord, $this> */
    public function academicRecords(): HasMany {
        return $this->hasMany(AcademicRecord::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'year' => 'integer',
            'semester' => AcademicSemester::class,
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
