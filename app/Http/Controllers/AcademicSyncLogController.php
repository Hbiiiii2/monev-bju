<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SyncStatus;
use App\Models\SyncLog;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only history of SIAKAD synchronization & controlled CSV imports.
 *
 * @extends ResourceController<SyncLog>
 */
class AcademicSyncLogController extends ResourceController {
    protected function modelClass(): string {
        return SyncLog::class;
    }

    protected function page(): string {
        return 'academic-sync-logs/Index';
    }

    protected function singularLabel(): string {
        return 'Log Sinkronisasi Akademik';
    }

    protected function searchableColumns(): array {
        return ['error_summary'];
    }

    protected function defaultOrderColumn(): string {
        return 'started_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return ['integrationSource', 'academicPeriod', 'triggeredByUser'];
    }

    protected function transformRow(Model $model): array {
        /** @var SyncLog $model */
        $data = $model->toArray();
        $data['source_name'] = $model->integrationSource->name;
        $data['period_name'] = $model->academicPeriod !== null ? $model->academicPeriod->name : '—';
        $data['triggered_by_name'] = $model->triggeredByUser !== null ? $model->triggeredByUser->name : 'Sistem';
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();
        $data['started_at_display'] = DateTimeFormat::display($model->started_at);

        return $data;
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => SyncStatus::options(),
            ],
        ];
    }

    protected function rules(?int $id = null): array {
        return [];
    }
}
