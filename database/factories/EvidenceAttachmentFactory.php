<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ContributionActivity;
use App\Models\EvidenceAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvidenceAttachment>
 */
class EvidenceAttachmentFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'attachable_type' => ContributionActivity::class,
            'attachable_id' => ContributionActivity::factory(),
            'file_path' => 'evidences/sample-' . fake()->lexify('??????') . '.png',
            'file_name' => 'dokumentasi-' . fake()->lexify('????') . '.png',
            'mime_type' => 'image/png',
            'file_size' => fake()->numberBetween(1024, 512000),
            'position' => 0,
        ];
    }
}
