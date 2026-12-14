<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum AcademicReviewStatus: string {
    case NotSubmitted = 'not_submitted';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Returned = 'returned';

    public function label(): string {
        return match ($this) {
            self::NotSubmitted => 'Belum Diteruskan',
            self::PendingReview => 'Menunggu Review Akademik',
            self::Approved => 'Disetujui Akademik',
            self::Returned => 'Dikembalikan Akademik',
        };
    }

    public function color(): string {
        return match ($this) {
            self::NotSubmitted => 'slate',
            self::PendingReview => 'amber',
            self::Approved => 'green',
            self::Returned => 'red',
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
