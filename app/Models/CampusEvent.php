<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CampusEventType;
use Database\Factories\CampusEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperCampusEvent
 */
class CampusEvent extends Model {
    /** @use HasFactory<CampusEventFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'campus_id',
        'event_type',
        'name',
        'started_at',
        'ended_at',
        'location',
        'organizer',
        'description',
        'is_active',
        'created_by',
    ];

    /**
     * @param  Builder<CampusEvent>  $query
     * @return Builder<CampusEvent>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<CampusEvent>  $query
     * @return Builder<CampusEvent>
     */
    public function scopeForCampus(Builder $query, ?int $campusId): Builder {
        if ($campusId === null) {
            return $query;
        }

        return $query->where(static fn (Builder $inner): Builder => $inner
            ->whereNull('campus_id')
            ->orWhere('campus_id', $campusId));
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo {
        return $this->belongsTo(Campus::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /** @return HasMany<ContributionActivity, $this> */
    public function contributionActivities(): HasMany {
        return $this->hasMany(ContributionActivity::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'event_type' => CampusEventType::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
