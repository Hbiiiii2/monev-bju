<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SyncStatus;
use Database\Factories\SyncLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin IdeHelperSyncLog
 */
class SyncLog extends Model {
    /** @use HasFactory<SyncLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'integration_source_id',
        'academic_period_id',
        'triggered_by',
        'status',
        'records_processed',
        'records_succeeded',
        'records_failed',
        'error_summary',
        'details',
        'started_at',
        'finished_at',
    ];

    /** @return BelongsTo<IntegrationSource, $this> */
    public function integrationSource(): BelongsTo {
        return $this->belongsTo(IntegrationSource::class);
    }

    /** @return BelongsTo<AcademicPeriod, $this> */
    public function academicPeriod(): BelongsTo {
        return $this->belongsTo(AcademicPeriod::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function triggeredByUser(): BelongsTo {
        return $this->belongsTo(User::class, 'triggered_by')->withTrashed();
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
            'status' => SyncStatus::class,
            'records_processed' => 'integer',
            'records_succeeded' => 'integer',
            'records_failed' => 'integer',
            'details' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
