<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum ComplianceStatus: string {
    case Compliant = 'compliant';
    case AtRisk = 'at_risk';
    case PartiallyCompliant = 'partially_compliant';
    case NonCompliant = 'non_compliant';
    case PendingEvaluation = 'pending_evaluation';

    public function label(): string {
        return match ($this) {
            self::Compliant => 'Patuh (Compliant)',
            self::AtRisk => 'Berisiko / At Risk',
            self::PartiallyCompliant => 'Sebagian Patuh',
            self::NonCompliant => 'Tidak Patuh',
            self::PendingEvaluation => 'Menunggu Kelengkapan Data',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Compliant => 'green',
            self::AtRisk, self::PartiallyCompliant => 'amber',
            self::NonCompliant => 'red',
            self::PendingEvaluation => 'slate',
        };
    }

    /**
     * @return list<array{value: string, label: string, color: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'color' => $status->color(),
            ],
            self::cases(),
        );
    }
}
