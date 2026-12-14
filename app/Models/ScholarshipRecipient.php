<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecipientStatus;
use Database\Factories\ScholarshipRecipientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperScholarshipRecipient
 */
class ScholarshipRecipient extends Model {
    /** @use HasFactory<ScholarshipRecipientFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'scholarship_id',
        'started_at',
        'ended_at',
        'status',
        'notes',
    ];

    /**
     * @param  Builder<ScholarshipRecipient>  $query
     * @return Builder<ScholarshipRecipient>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('status', RecipientStatus::Active);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<Scholarship, $this> */
    public function scholarship(): BelongsTo {
        return $this->belongsTo(Scholarship::class)->withTrashed();
    }

    /** @return HasMany<ScholarshipStatusHistory, $this> */
    public function statusHistories(): HasMany {
        return $this->hasMany(ScholarshipStatusHistory::class)->orderByDesc('created_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'started_at' => 'date',
            'ended_at' => 'date',
            'status' => RecipientStatus::class,
        ];
    }
}
