<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\StudentResource;
use App\Models\Student;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @extends ApiResourceController<Student>
 */
class StudentApiController extends ApiResourceController {
    #[QueryParameter('search', description: 'Full-text search over NIM and study program.', type: 'string', required: false, infer: false)]
    #[QueryParameter('include', description: 'Comma-separated relations to include (user, campus).', type: 'string', required: false, infer: false)]
    #[QueryParameter('perPage', description: 'Entries per page (10, 15, 25, 50, 100; otherwise 15).', type: 'integer', required: false, infer: false)]
    #[QueryParameter('page', description: 'Page number.', type: 'integer', required: false, infer: false)]
    public function index(Request $request): AnonymousResourceCollection {
        return StudentResource::collection($this->resolveCollection($request));
    }

    #[QueryParameter('include', description: 'Comma-separated relations to include (user, campus).', type: 'string', required: false, infer: false)]
    public function show(Request $request, string $id): StudentResource {
        return new StudentResource($this->resolveModel($request, $id));
    }

    protected function modelClass(): string {
        return Student::class;
    }

    protected function searchableColumns(): array {
        return ['nim', 'study_program'];
    }

    protected function allowedIncludes(): array {
        return ['user', 'campus'];
    }
}
