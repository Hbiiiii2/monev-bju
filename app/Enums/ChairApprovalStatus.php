<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum ChairApprovalStatus: string {
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string {
        return match ($this) {
            self::Pending => 'Menunggu Ketua Organisasi',
            self::Approved => 'Disetujui Ketua Organisasi',
            self::Rejected => 'Ditolak Ketua Organisasi',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Pending => 'amber',
            self::Approved => 'green',
            self::Rejected => 'red',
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
