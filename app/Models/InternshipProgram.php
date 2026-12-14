<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InternshipProgramStatus;
use Database\Factories\InternshipProgramFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperInternshipProgram
 */
class InternshipProgram extends Model {
    /** @use HasFactory<InternshipProgramFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'internship_partner_id',
        'evaluation_period_id',
        'name',
        'starts_at',
        'ends_at',
        'status',
        'description',
    ];

    /**
     * @param  Builder<InternshipProgram>  $query
     * @return Builder<InternshipProgram>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('status', InternshipProgramStatus::Active);
    }

    /** @return BelongsTo<InternshipPartner, $this> */
    public function partner(): BelongsTo {
        return $this->belongsTo(InternshipPartner::class, 'internship_partner_id')->withTrashed();
    }

    /** @return BelongsTo<EvaluationPeriod, $this> */
    public function evaluationPeriod(): BelongsTo {
        return $this->belongsTo(EvaluationPeriod::class)->withTrashed();
    }

    /** @return HasMany<InternshipAssignment, $this> */
    public function assignments(): HasMany {
        return $this->hasMany(InternshipAssignment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'status' => InternshipProgramStatus::class,
        ];
    }
}
