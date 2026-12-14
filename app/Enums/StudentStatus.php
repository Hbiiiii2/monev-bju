<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum StudentStatus: string {
    case Active = 'active';
    case Leave = 'leave';
    case Graduated = 'graduated';
    case Inactive = 'inactive';

    public function label(): string {
        return match ($this) {
            self::Active => 'Aktif',
            self::Leave => 'Cuti',
            self::Graduated => 'Lulus',
            self::Inactive => 'Nonaktif',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Active => 'green',
            self::Leave => 'amber',
            self::Graduated => 'blue',
            self::Inactive => 'red',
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
