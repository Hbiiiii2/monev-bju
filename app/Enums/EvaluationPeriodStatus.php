<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum EvaluationPeriodStatus: string {
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Finalized = 'finalized';

    public function label(): string {
        return match ($this) {
            self::Draft => 'Draft',
            self::Open => 'Berjalan',
            self::Closed => 'Ditutup',
            self::Finalized => 'Difinalisasi',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Draft => 'slate',
            self::Open => 'green',
            self::Closed => 'amber',
            self::Finalized => 'blue',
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
