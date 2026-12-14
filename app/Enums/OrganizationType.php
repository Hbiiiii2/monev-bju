<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum OrganizationType: string {
    case Hima = 'hima';
    case Bem = 'bem';
    case Ukm = 'ukm';
    case Community = 'komunitas';

    public function label(): string {
        return match ($this) {
            self::Hima => 'HIMA (Himpunan Mahasiswa)',
            self::Bem => 'BEM / Senat Mahasiswa',
            self::Ukm => 'UKM (Unit Kegiatan Mahasiswa)',
            self::Community => 'Komunitas Mahasiswa',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Hima => 'violet',
            self::Bem => 'indigo',
            self::Ukm => 'sky',
            self::Community => 'teal',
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
