<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IntegrationDriver;
use Database\Factories\IntegrationSourceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin IdeHelperIntegrationSource
 */
class IntegrationSource extends Model {
    /** @use HasFactory<IntegrationSourceFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'driver',
        'config',
        'is_active',
        'last_synced_at',
    ];

    /**
     * @param  Builder<IntegrationSource>  $query
     * @return Builder<IntegrationSource>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /** @return HasMany<SyncLog, $this> */
    public function syncLogs(): HasMany {
        return $this->hasMany(SyncLog::class);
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
            'driver' => IntegrationDriver::class,
            'config' => 'array',
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }
}
