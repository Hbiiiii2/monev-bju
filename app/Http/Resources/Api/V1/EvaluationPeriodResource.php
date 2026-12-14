<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\EvaluationPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EvaluationPeriod
 */
class EvaluationPeriodResource extends JsonResource {
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        return [
            'id' => $this->id,
            'academic_period_id' => $this->academic_period_id,
            'scholarship_id' => $this->scholarship_id,
            'name' => $this->name,
            'starts_at' => $this->starts_at->toDateString(),
            'ends_at' => $this->ends_at->toDateString(),
            'status' => $this->status->value,
            'academic_weight' => (float) $this->academic_weight,
            'contribution_weight' => (float) $this->contribution_weight,
            'internship_weight' => (float) $this->internship_weight,
            'policy_version' => $this->policy_version,
        ];
    }
}
