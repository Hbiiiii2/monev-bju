<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AchievementLevel;
use App\Models\AchievementType;
use App\Models\ContributionAchievement;
use App\Models\ContributionActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContributionAchievement>
 */
class ContributionAchievementFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'contribution_activity_id' => ContributionActivity::factory(),
            'achievement_level_id' => AchievementLevel::factory(),
            'achievement_type_id' => AchievementType::factory(),
            'field_of_achievement' => 'Teknologi Informasi',
            'award_date' => now()->subDays(10),
        ];
    }
}
