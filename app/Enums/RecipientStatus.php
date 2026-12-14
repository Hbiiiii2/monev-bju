<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum RecipientStatus: string {
    case Nominated = 'nominated';
    case Verified = 'verified';
    case Active = 'active';
    case OnMonitoring = 'on_monitoring';
    case Completed = 'completed';
    case Graduated = 'graduated';
    case Suspended = 'suspended';
    case Withdrawn = 'withdrawn';
    case Revoked = 'revoked';
    case Expired = 'expired';

    public function label(): string {
        return match ($this) {
            self::Nominated => 'Nominasi',
            self::Verified => 'Terverifikasi',
            self::Active => 'Aktif',
            self::OnMonitoring => 'Dalam Monitoring',
            self::Completed => 'Selesai',
            self::Graduated => 'Lulus',
            self::Suspended => 'Ditangguhkan',
            self::Withdrawn => 'Mengundurkan Diri',
            self::Revoked => 'Dicabut',
            self::Expired => 'Berakhir',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Nominated, self::Withdrawn, self::Expired => 'slate',
            self::Verified => 'sky',
            self::Active => 'green',
            self::OnMonitoring, self::Suspended => 'amber',
            self::Completed => 'blue',
            self::Graduated => 'indigo',
            self::Revoked => 'red',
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
