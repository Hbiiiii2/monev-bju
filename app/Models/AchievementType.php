<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AchievementTypeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperAchievementType
 */
class AchievementType extends Model {
    /** @use HasFactory<AchievementTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'points',
        'position',
        'is_active',
    ];

    /**
     * @param  Builder<AchievementType>  $query
     * @return Builder<AchievementType>
     */
    public function scopeActive(Builder $query): Builder {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'points' => 'decimal:2',
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
