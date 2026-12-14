<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum InternshipAggregationMethod: string {
    case Average = 'average';
    case Latest = 'latest';
    case WeightedAverage = 'weighted_average';

    public function label(): string {
        return match ($this) {
            self::Average => 'Rata-rata Bulanan',
            self::Latest => 'Bulan Terakhir',
            self::WeightedAverage => 'Rata-rata Tertimbang',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
            ],
            self::cases(),
        );
    }
}
