<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum AcademicSemester: string {
    case Odd = 'odd';
    case Even = 'even';
    case Short = 'short';

    public function label(): string {
        return match ($this) {
            self::Odd => 'Ganjil',
            self::Even => 'Genap',
            self::Short => 'Pendek',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $semester): array => [
                'value' => $semester->value,
                'label' => $semester->label(),
            ],
            self::cases(),
        );
    }
}
