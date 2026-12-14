<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum AppealStatus: string {
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Upheld = 'upheld';
    case Overturned = 'overturned';
    case Withdrawn = 'withdrawn';

    public function label(): string {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Sedang Ditinjau',
            self::Upheld => 'Keputusan Dipertahankan (Ditolak)',
            self::Overturned => 'Keberatan Dikabulkan (Dipulihkan)',
            self::Withdrawn => 'Ditarik Awardee',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Submitted => 'amber',
            self::UnderReview => 'sky',
            self::Upheld => 'red',
            self::Overturned => 'green',
            self::Withdrawn => 'slate',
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
