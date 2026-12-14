<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum ScholarshipDecision: string {
    case Pending = 'pending';
    case Continue = 'continue';
    case Cut = 'cut';

    public function label(): string {
        return match ($this) {
            self::Pending => 'Menunggu Keputusan',
            self::Continue => 'Dilanjutkan',
            self::Cut => 'Dihentikan / Cut',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Pending => 'slate',
            self::Continue => 'green',
            self::Cut => 'red',
        };
    }

    /**
     * @return list<array{value: string, label: string, color: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $decision): array => [
                'value' => $decision->value,
                'label' => $decision->label(),
                'color' => $decision->color(),
            ],
            self::cases(),
        );
    }
}
