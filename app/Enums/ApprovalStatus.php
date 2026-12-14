<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum ApprovalStatus: string {
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case RevisionRequired = 'revision_required';
    case Rejected = 'rejected';

    public function label(): string {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Menunggu Review',
            self::Approved => 'Disetujui',
            self::RevisionRequired => 'Perlu Revisi',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Draft => 'slate',
            self::Submitted => 'blue',
            self::Approved => 'green',
            self::RevisionRequired => 'amber',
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
