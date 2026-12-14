<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum ContributionFormType: string {
    case ParticipantDelegate = 'participant_delegate';
    case Committee = 'committee';
    case Achievement = 'achievement';
    case DigitalContent = 'digital_content';
    case Organization = 'organization';

    public function label(): string {
        return match ($this) {
            self::ParticipantDelegate => 'Kepesertaan / Delegasi',
            self::Committee => 'Kepanitiaan',
            self::Achievement => 'Prestasi',
            self::DigitalContent => 'Konten Digital',
            self::Organization => 'Keanggotaan Organisasi / Komunitas',
        };
    }

    public function color(): string {
        return match ($this) {
            self::ParticipantDelegate => 'blue',
            self::Committee => 'amber',
            self::Achievement => 'emerald',
            self::DigitalContent => 'purple',
            self::Organization => 'rose',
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
