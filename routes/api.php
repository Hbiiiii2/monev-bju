<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AcademicRecordApiController;
use App\Http\Controllers\Api\V1\CampusApiController;
use App\Http\Controllers\Api\V1\EvaluationPeriodApiController;
use App\Http\Controllers\Api\V1\PerformanceSummaryApiController;
use App\Http\Controllers\Api\V1\StudentApiController;
use App\Http\Controllers\Api\V1\UserApiController;
use Illuminate\Support\Facades\Route;

/*
| REST API, authenticated with a static bearer token (api.token middleware).
| Read-only v1 endpoints for external institutional consumers.
*/
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware('api.token')
    ->group(function (): void {
        $readOnly = ['index', 'show'];

        Route::apiResource('users', UserApiController::class)->only($readOnly);
        Route::apiResource('campuses', CampusApiController::class)->only($readOnly);
        Route::apiResource('students', StudentApiController::class)->only($readOnly);
        Route::apiResource('evaluation-periods', EvaluationPeriodApiController::class)->only($readOnly);
        Route::apiResource('academic-records', AcademicRecordApiController::class)->only($readOnly);
        Route::apiResource('performance-summaries', PerformanceSummaryApiController::class)->only($readOnly);
    });
