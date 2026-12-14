<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContributionFormType;
use Database\Factories\ContributionCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @mixin IdeHelperContributionCategory
 */
class ContributionCategory extends Model {
    /** @use HasFactory<ContributionCategoryFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'form_type',
        'description',
        'is_achievement',
        'position',
        'is_active',
    ];

    /**
     * @param  Builder<ContributionCategory>  $query
     * @return Builder<ContributionCategory>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /**
     * Filter categories by logical section: `contribution`, `organization`, or `achievement`.
     *
     * @param  Builder<ContributionCategory>  $query
     * @return Builder<ContributionCategory>
     */
    public function scopeForSection(Builder $query, string $section): Builder {
        return self::applySectionFilter($query, $section);
    }

    /**
     * Shared section query filter reusable across `scopeForSection` and `whereHas('category', ...)`.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function applySectionFilter(Builder $query, string $section): Builder {
        return match ($section) {
            'achievement' => $query->where('is_achievement', true),
            'organization' => $query->where('form_type', ContributionFormType::Organization->value),
            default => $query->where('is_achievement', false)->where(
                static fn (Builder $q): Builder => $q
                    ->whereNull('form_type')
                    ->orWhere('form_type', '!=', ContributionFormType::Organization->value),
            ),
        };
    }

    /** @return HasMany<ContributionTarget, $this> */
    public function targets(): HasMany {
        return $this->hasMany(ContributionTarget::class);
    }

    /** @return HasMany<ContributionActivity, $this> */
    public function activities(): HasMany {
        return $this->hasMany(ContributionActivity::class);
    }

    public function effectiveFormType(): ContributionFormType {
        if ($this->form_type !== null) {
            return $this->form_type;
        }

        return $this->is_achievement
            ? ContributionFormType::Achievement
            : ContributionFormType::ParticipantDelegate;
    }

    public function isDigitalContent(): bool {
        return $this->effectiveFormType() === ContributionFormType::DigitalContent;
    }

    public function isRegularCampusContribution(): bool {
        return !$this->is_achievement
            && !$this->isDigitalContent()
            && $this->effectiveFormType() !== ContributionFormType::Organization;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'form_type' => ContributionFormType::class,
            'is_achievement' => 'boolean',
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
