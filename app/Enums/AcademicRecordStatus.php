<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum AcademicRecordStatus: string {
    case Active = 'active';
    case Probation = 'probation';
    case Leave = 'leave';
    case Inactive = 'inactive';

    public function label(): string {
        return match ($this) {
            self::Active => 'Aktif',
            self::Probation => 'Percobaan',
            self::Leave => 'Cuti',
            self::Inactive => 'Nonaktif',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Active => 'green',
            self::Probation => 'amber',
            self::Leave => 'blue',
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
