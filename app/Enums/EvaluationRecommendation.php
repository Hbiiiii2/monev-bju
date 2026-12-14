<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum EvaluationRecommendation: string {
    case RecommendContinue = 'recommend_continue';
    case RecommendMonitoring = 'recommend_monitoring';
    case RecommendReview = 'recommend_review';
    case RecommendCutReview = 'recommend_cut_review';

    public function label(): string {
        return match ($this) {
            self::RecommendContinue => 'Rekomendasi Lanjut',
            self::RecommendMonitoring => 'Rekomendasi Pembinaan / Monitoring',
            self::RecommendReview => 'Perlu Tinjauan Kelengkapan',
            self::RecommendCutReview => 'Perlu Tinjauan Penghentian (Cut)',
        };
    }

    public function color(): string {
        return match ($this) {
            self::RecommendContinue => 'green',
            self::RecommendMonitoring => 'amber',
            self::RecommendReview => 'sky',
            self::RecommendCutReview => 'red',
        };
    }

    /**
     * @return list<array{value: string, label: string, color: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $rec): array => [
                'value' => $rec->value,
                'label' => $rec->label(),
                'color' => $rec->color(),
            ],
            self::cases(),
        );
    }
}
