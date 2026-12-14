<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;

/**
 * Dedicated index for optional Student Achievements (`Prestasi`), separated from regular Campus Contributions.
 * Submissions, edits, previews, and reviews reuse ContributionActivityController handlers seamlessly.
 */
class AchievementController extends ContributionActivityController {
    protected function sectionMode(): string {
        return 'achievement';
    }

    protected function page(): string {
        return 'achievements/Index';
    }

    protected function singularLabel(): string {
        return 'Prestasi Mahasiswa';
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => ApprovalStatus::options(),
            ],
        ];
    }
}
