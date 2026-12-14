<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum InternshipMemberRole: string {
    case Mentor = 'mentor';
    case Pic = 'pic';
    case CoMentor = 'co_mentor';

    public function label(): string {
        return match ($this) {
            self::Mentor => 'Mentor Magang',
            self::Pic => 'PIC Magang',
            self::CoMentor => 'Co-Mentor',
        };
    }

    public function color(): string {
        return match ($this) {
            self::Mentor => 'orange',
            self::Pic => 'amber',
            self::CoMentor => 'sky',
        };
    }

    /**
     * @return list<array{value: string, label: string, color: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'color' => $role->color(),
            ],
            self::cases(),
        );
    }
}
