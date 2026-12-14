<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContributionAchievementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperContributionAchievement
 */
class ContributionAchievement extends Model {
    /** @use HasFactory<ContributionAchievementFactory> */
    use HasFactory;

    protected $fillable = [
        'contribution_activity_id',
        'achievement_level_id',
        'achievement_type_id',
        'field_of_achievement',
        'award_date',
    ];

    /** @return BelongsTo<ContributionActivity, $this> */
    public function activity(): BelongsTo {
        return $this->belongsTo(ContributionActivity::class, 'contribution_activity_id')->withTrashed();
    }

    /** @return BelongsTo<AchievementLevel, $this> */
    public function level(): BelongsTo {
        return $this->belongsTo(AchievementLevel::class, 'achievement_level_id');
    }

    /** @return BelongsTo<AchievementType, $this> */
    public function type(): BelongsTo {
        return $this->belongsTo(AchievementType::class, 'achievement_type_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            'award_date' => 'date',
        ];
    }
}
