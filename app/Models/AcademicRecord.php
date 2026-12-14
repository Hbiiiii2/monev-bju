<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AcademicRecordStatus;
use Database\Factories\AcademicRecordFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Read-only academic record synced from SIAKAD or controlled import.
 *
 * @mixin IdeHelperAcademicRecord
 */
class AcademicRecord extends Model {
    /** @use HasFactory<AcademicRecordFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id',
        'academic_period_id',
        'integration_source_id',
        'sync_log_id',
        'ips',
        'ipk',
        'semester_credits',
        'total_credits',
        'academic_status',
        'source_reference',
        'version',
        'is_current',
        'synced_at',
    ];

    /**
     * @param  Builder<AcademicRecord>  $query
     * @return Builder<AcademicRecord>
     */
    public function scopeCurrent(Builder $query): Builder {
        return $query->where('is_current', true);
    }

    /**
     * @param  Builder<AcademicRecord>  $query
     * @return Builder<AcademicRecord>
     */
    public function scopeForUser(Builder $query, User $user): Builder {
        return $query->whereHas('student', static fn (Builder $q): Builder => $q->forUser($user));
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    /** @return BelongsTo<AcademicPeriod, $this> */
    public function academicPeriod(): BelongsTo {
        return $this->belongsTo(AcademicPeriod::class)->withTrashed();
    }

    /** @return BelongsTo<IntegrationSource, $this> */
    public function integrationSource(): BelongsTo {
        return $this->belongsTo(IntegrationSource::class);
    }

    /** @return BelongsTo<SyncLog, $this> */
    public function syncLog(): BelongsTo {
        return $this->belongsTo(SyncLog::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'ips' => 'decimal:2',
            'ipk' => 'decimal:2',
            'semester_credits' => 'integer',
            'total_credits' => 'integer',
            'academic_status' => AcademicRecordStatus::class,
            'version' => 'integer',
            'is_current' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }
}
