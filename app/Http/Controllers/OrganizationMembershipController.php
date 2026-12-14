<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;

/**
 * Dedicated index for `Keanggotaan Organisasi / Komunitas` and its portfolio events,
 * separated from regular Campus Contributions so organizational activity points are tracked independently.
 */
class OrganizationMembershipController extends ContributionActivityController {
    protected function sectionMode(): string {
        return 'organization';
    }

    protected function page(): string {
        return 'organizations/Index';
    }

    protected function singularLabel(): string {
        return 'Keanggotaan Organisasi';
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
