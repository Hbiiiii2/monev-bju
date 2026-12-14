<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalReview;
use App\Models\ContributionActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalReview>
 */
class ApprovalReviewFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'reviewable_type' => ContributionActivity::class,
            'reviewable_id' => ContributionActivity::factory(),
            'reviewer_id' => User::factory()->campusHead(),
            'from_status' => ApprovalStatus::Submitted,
            'to_status' => ApprovalStatus::Approved,
            'notes' => fake()->sentence(),
            'created_at' => now(),
        ];
    }
}
