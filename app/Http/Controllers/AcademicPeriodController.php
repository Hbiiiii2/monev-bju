<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AcademicSemester;
use App\Models\AcademicPeriod;
use App\Services\Audit\AuditLogger;
use App\Services\Period\AcademicPeriodSyncService;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Unified Semester & Evaluation Submission Window setup for Kepala Kampus.
 * Creating or updating an AcademicPeriod automatically synchronizes EvaluationPeriod
 * schedules and active scholarship policies via AcademicPeriodSyncService.
 *
 * @extends ResourceController<AcademicPeriod>
 */
class AcademicPeriodController extends ResourceController {
    public function __construct(
        private readonly AcademicPeriodSyncService $periodSyncService,
    ) {}

    protected function modelClass(): string {
        return AcademicPeriod::class;
    }

    protected function page(): string {
        return 'academic-periods/Index';
    }

    protected function singularLabel(): string {
        return 'Periode Semester';
    }

    protected function searchableColumns(): array {
        return ['code', 'name'];
    }

    protected function defaultOrderColumn(): string {
        return 'starts_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function baseQuery(): Builder {
        return parent::baseQuery()->withCount('evaluationPeriods');
    }

    protected function transformRow(Model $model): array {
        /** @var AcademicPeriod $model */
        $data = $model->toArray();
        $data['semester_label'] = $model->semester->label();
        $data['status_label'] = $model->is_active ? 'Dibuka (Aktif)' : 'Ditutup';
        $data['status_color'] = $model->is_active ? 'green' : 'slate';
        $data['evaluation_periods_count'] = (int) ($model->getAttribute('evaluation_periods_count') ?? 0);
        $data['period_window'] = DateTimeFormat::displayDate($model->starts_at)
            . ' – '
            . DateTimeFormat::displayDate($model->ends_at);

        return $data;
    }

    protected function extraProps(): array {
        return [
            'semesterOptions' => AcademicSemester::options(),
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('academic_periods', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:120'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', Rule::enum(AcademicSemester::class)],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    protected function mutateData(array $data, ?int $id = null): array {
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }

    protected function afterStore(Model $model): void {
        /** @var AcademicPeriod $model */
        $synced = $this->periodSyncService->syncForAcademicPeriod($model);
        AuditLogger::record(
            'academic_period.created',
            "Membuat periode semester $model->name dan menyinkronkan $synced skema evaluasi beasiswa.",
            $model,
        );
    }

    /**
     * @param  array<string, mixed>  $original
     */
    protected function afterUpdate(Model $model, array $original): void {
        /** @var AcademicPeriod $model */
        $synced = $this->periodSyncService->syncForAcademicPeriod($model);
        AuditLogger::record(
            'academic_period.updated',
            "Memperbarui periode semester $model->name dan menyinkronkan $synced skema evaluasi beasiswa.",
            $model,
        );
    }
}
