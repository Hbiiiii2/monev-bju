<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum SyncStatus: string {
    case Running = 'running';
    case Success = 'success';
    case Partial = 'partial';
    case Failed = 'failed';

    public function label(): string {
        return match ($this) {
            self::Running => 'Sedang Berjalan',
            self::Success => 'Berhasil',
            self::Partial => 'Sebagian Berhasil',
            self::Failed => 'Gagal',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Running => 'blue',
            self::Success => 'green',
            self::Partial => 'amber',
            self::Failed => 'red',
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
