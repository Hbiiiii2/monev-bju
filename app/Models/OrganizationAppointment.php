<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\OrganizationAppointmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin IdeHelperOrganizationAppointment
 */
class OrganizationAppointment extends Model {
    /** @use HasFactory<OrganizationAppointmentFactory> */
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'user_id',
        'position_title',
        'valid_from',
        'valid_until',
        'is_active',
        'appointed_by',
        'notes',
    ];

    /**
     * @param  Builder<OrganizationAppointment>  $query
     * @return Builder<OrganizationAppointment>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<OrganizationAppointment>  $query
     * @return Builder<OrganizationAppointment>
     */
    public function scopeActiveAt(Builder $query, CarbonInterface $date): Builder {
        $dateString = $date->toDateString();

        return $query->where('is_active', true)
            ->whereDate('valid_from', '<=', $dateString)
            ->where(static function (Builder $q) use ($dateString): void {
                $q->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $dateString);
            });
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo {
        return $this->belongsTo(Organization::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function appointedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'appointed_by')->withTrashed();
    }

    /** @return HasMany<OrganizationPortfolioEvent, $this> */
    public function decidedEvents(): HasMany {
        return $this->hasMany(OrganizationPortfolioEvent::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
