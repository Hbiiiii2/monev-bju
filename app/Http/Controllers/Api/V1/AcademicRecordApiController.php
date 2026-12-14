<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\AcademicRecordResource;
use App\Models\AcademicRecord;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @extends ApiResourceController<AcademicRecord>
 */
class AcademicRecordApiController extends ApiResourceController {
    #[QueryParameter('search', description: 'Search over source reference.', type: 'string', required: false, infer: false)]
    #[QueryParameter('include', description: 'Comma-separated relations to include (student).', type: 'string', required: false, infer: false)]
    #[QueryParameter('perPage', description: 'Entries per page (10, 15, 25, 50, 100; otherwise 15).', type: 'integer', required: false, infer: false)]
    #[QueryParameter('page', description: 'Page number.', type: 'integer', required: false, infer: false)]
    public function index(Request $request): AnonymousResourceCollection {
        return AcademicRecordResource::collection($this->resolveCollection($request));
    }

    #[QueryParameter('include', description: 'Comma-separated relations to include (student).', type: 'string', required: false, infer: false)]
    public function show(Request $request, string $id): AcademicRecordResource {
        return new AcademicRecordResource($this->resolveModel($request, $id));
    }

    protected function modelClass(): string {
        return AcademicRecord::class;
    }

    protected function baseQuery(): Builder {
        return parent::baseQuery()->current();
    }

    protected function searchableColumns(): array {
        return ['source_reference'];
    }

    protected function allowedIncludes(): array {
        return ['student'];
    }
}
