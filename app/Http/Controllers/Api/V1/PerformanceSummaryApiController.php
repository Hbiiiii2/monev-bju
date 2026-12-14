<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\PerformanceSummaryResource;
use App\Models\PerformanceSummary;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @extends ApiResourceController<PerformanceSummary>
 */
class PerformanceSummaryApiController extends ApiResourceController {
    #[QueryParameter('search', description: 'Search over evaluator notes.', type: 'string', required: false, infer: false)]
    #[QueryParameter('include', description: 'Comma-separated relations to include (student, evaluationPeriod).', type: 'string', required: false, infer: false)]
    #[QueryParameter('perPage', description: 'Entries per page (10, 15, 25, 50, 100; otherwise 15).', type: 'integer', required: false, infer: false)]
    #[QueryParameter('page', description: 'Page number.', type: 'integer', required: false, infer: false)]
    public function index(Request $request): AnonymousResourceCollection {
        return PerformanceSummaryResource::collection($this->resolveCollection($request));
    }

    #[QueryParameter('include', description: 'Comma-separated relations to include (student, evaluationPeriod).', type: 'string', required: false, infer: false)]
    public function show(Request $request, string $id): PerformanceSummaryResource {
        return new PerformanceSummaryResource($this->resolveModel($request, $id));
    }

    protected function modelClass(): string {
        return PerformanceSummary::class;
    }

    protected function searchableColumns(): array {
        return ['evaluator_notes'];
    }

    protected function allowedIncludes(): array {
        return ['student', 'evaluationPeriod'];
    }
}
