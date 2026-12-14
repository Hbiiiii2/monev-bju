<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrganizationType;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperOrganization
 */
class Organization extends Model {
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'campus_id',
        'chair_user_id',
        'code',
        'name',
        'type',
        'is_active',
    ];

    /**
     * @param  Builder<Organization>  $query
     * @return Builder<Organization>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo {
        return $this->belongsTo(Campus::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function chair(): BelongsTo {
        return $this->belongsTo(User::class, 'chair_user_id')->withTrashed();
    }

    /** @return HasMany<OrganizationAppointment, $this> */
    public function appointments(): HasMany {
        return $this->hasMany(OrganizationAppointment::class)->orderByDesc('valid_from');
    }

    /** @return HasOne<OrganizationAppointment, $this> */
    public function activeChairAppointment(): HasOne {
        return $this->hasOne(OrganizationAppointment::class)
            ->active()
            ->latest('valid_from');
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
            'type' => OrganizationType::class,
            'is_active' => 'boolean',
        ];
    }
}
