<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\AcademicRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AcademicRecord
 */
class AcademicRecordResource extends JsonResource {
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'academic_period_id' => $this->academic_period_id,
            'integration_source_id' => $this->integration_source_id,
            'ips' => (float) $this->ips,
            'ipk' => (float) $this->ipk,
            'semester_credits' => $this->semester_credits,
            'total_credits' => $this->total_credits,
            'academic_status' => $this->academic_status->value,
            'version' => $this->version,
            'is_current' => $this->is_current,
            'synced_at' => $this->synced_at->toIso8601String(),
            'student' => StudentResource::make($this->whenLoaded('student')),
        ];
    }
}
