<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContributionTarget>
 */
class ContributionTargetFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'evaluation_period_id' => EvaluationPeriod::factory(),
            'contribution_category_id' => ContributionCategory::factory(),
            'target_value' => 2,
            'unit' => 'kegiatan',
            'is_mandatory' => false,
            'notes' => null,
        ];
    }
}
