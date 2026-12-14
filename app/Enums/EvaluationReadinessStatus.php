<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum EvaluationReadinessStatus: string {
    case NotStarted = 'not_started';
    case Collecting = 'collecting';
    case AwaitingReview = 'awaiting_review';
    case Ready = 'ready';
    case Blocked = 'blocked';
    case Finalized = 'finalized';

    public function label(): string {
        return match ($this) {
            self::NotStarted => 'Belum Dimulai',
            self::Collecting => 'Pengumpulan Data',
            self::AwaitingReview => 'Menunggu Verifikasi',
            self::Ready => 'Siap Difinalisasi',
            self::Blocked => 'Data Wajib Belum Lengkap',
            self::Finalized => 'Sudah Difinalisasi',
        };
    }

    public function color(): string {
        return match ($this) {
            self::NotStarted => 'slate',
            self::Collecting => 'sky',
            self::AwaitingReview => 'amber',
            self::Ready => 'green',
            self::Blocked => 'red',
            self::Finalized => 'indigo',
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
