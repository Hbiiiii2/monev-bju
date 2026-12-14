<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Student
 */
class StudentResource extends JsonResource {
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'campus_id' => $this->campus_id,
            'nim' => $this->nim,
            'study_program' => $this->study_program,
            'entry_year' => $this->entry_year,
            'status' => $this->status->value,
            'user' => UserResource::make($this->whenLoaded('user')),
            'campus' => CampusResource::make($this->whenLoaded('campus')),
        ];
    }
}
