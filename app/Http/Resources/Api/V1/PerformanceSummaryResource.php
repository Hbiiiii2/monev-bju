<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\PerformanceSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PerformanceSummary
 */
class PerformanceSummaryResource extends JsonResource {
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'evaluation_period_id' => $this->evaluation_period_id,
            'academic_score' => $this->academic_score !== null ? (float) $this->academic_score : null,
            'contribution_score' => $this->contribution_score !== null ? (float) $this->contribution_score : null,
            'internship_score' => $this->internship_score !== null ? (float) $this->internship_score : null,
            'achievement_bonus' => (float) $this->achievement_bonus,
            'total_score' => $this->total_score !== null ? (float) $this->total_score : null,
            'compliance_status' => $this->compliance_status->value,
            'is_finalized' => $this->is_finalized,
            'finalized_at' => $this->finalized_at?->toIso8601String(),
            'student' => StudentResource::make($this->whenLoaded('student')),
            'evaluation_period' => EvaluationPeriodResource::make($this->whenLoaded('evaluationPeriod')),
        ];
    }
}
