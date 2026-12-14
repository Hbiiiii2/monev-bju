<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum CampusEventType: string {
    case Seminar = 'seminar';
    case Workshop = 'workshop';
    case Delegation = 'delegation';
    case Other = 'other';

    public function label(): string {
        return match ($this) {
            self::Seminar => 'Seminar Kampus',
            self::Workshop => 'Workshop Kampus',
            self::Delegation => 'Delegasi Kampus',
            self::Other => 'Kegiatan Kampus Lainnya',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Seminar => 'indigo',
            self::Workshop => 'amber',
            self::Delegation => 'emerald',
            self::Other => 'slate',
        };
    }

    /**
     * @return list<array{value: string, label: string, color: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'color' => $type->color(),
            ],
            self::cases(),
        );
    }
}
