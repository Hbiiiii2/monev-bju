<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum InternshipAssignmentStatus: string {
    case Active = 'active';
    case Completed = 'completed';
    case Terminated = 'terminated';

    public function label(): string {
        return match ($this) {
            self::Active => 'Aktif',
            self::Completed => 'Selesai',
            self::Terminated => 'Dihentikan',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Active => 'green',
            self::Completed => 'blue',
            self::Terminated => 'red',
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
