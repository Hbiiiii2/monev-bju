<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum MonthlyEvaluationStatus: string {
    case Draft = 'draft';
    case Finalized = 'finalized';

    public function label(): string {
        return match ($this) {
            self::Draft => 'Draft',
            self::Finalized => 'Difinalisasi',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Draft => 'amber',
            self::Finalized => 'green',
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
