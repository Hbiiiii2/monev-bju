<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum SocialMediaPlatform: string {
    case Instagram = 'Instagram';
    case Facebook = 'Facebook';
    case Twitter = 'Twitter / X';
    case Threads = 'Threads';
    case TikTok = 'TikTok';
    case YouTube = 'YouTube';
    case LinkedIn = 'LinkedIn';

    public function label(): string {
        return $this->value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array {
        return array_map(
            static fn (self $platform): string => $platform->value,
            self::cases(),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $platform): array => [
                'value' => $platform->value,
                'label' => $platform->label(),
            ],
            self::cases(),
        );
    }
}
