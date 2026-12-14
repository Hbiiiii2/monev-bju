<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AcademicRecordStatus;
use App\Enums\IntegrationDriver;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\IntegrationSource;
use App\Models\User;
use App\Services\Academic\AcademicIntegrationService;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

use function file_get_contents;

/**
 * Strictly read-only academic records view + controlled CSV fallback import for Kepala Kampus.
 *
 * @extends ResourceController<AcademicRecord>
 */
class AcademicRecordController extends ResourceController {
    protected function modelClass(): string {
        return AcademicRecord::class;
    }

    protected function page(): string {
        return 'academic-records/Index';
    }

    protected function singularLabel(): string {
        return 'Data Akademik';
    }

    protected function searchableColumns(): array {
        return ['source_reference', 'student.nim', 'student.user.name', 'academicPeriod.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'synced_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return ['student.user', 'academicPeriod', 'integrationSource'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery()->current();
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if(
            $actor !== null && ($actor->isOrganizationChair() || $actor->isInternshipPic()),
            403,
            'Peran Anda tidak memiliki akses ke data akademik mahasiswa.',
        );

        if ($actor !== null) {
            $query->forUser($actor);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var AcademicRecord $model */
        $data = $model->toArray();
        $data['student_nim'] = $model->student !== null ? $model->student->nim : '—';
        $data['student_name'] = $model->student !== null && $model->student->user !== null ? $model->student->user->name : '—';
        $data['period_name'] = $model->academicPeriod !== null ? $model->academicPeriod->name : '—';
        $data['source_name'] = $model->integrationSource->name;
        $data['status_label'] = $model->academic_status->label();
        $data['status_color'] = $model->academic_status->color();
        $data['synced_at_display'] = DateTimeFormat::display($model->synced_at);

        return $data;
    }

    protected function filters(): array {
        return [
            'academic_status' => [
                'label' => 'Status Akademik',
                'options' => AcademicRecordStatus::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        return [
            'canImport' => $actor !== null && Gate::forUser($actor)->allows('import-academic'),
            'periodOptions' => AcademicPeriod::query()
                ->orderByDesc('starts_at')
                ->get(['id', 'name'])
                ->map(static fn (AcademicPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                ->all(),
        ];
    }

    protected function rules(?int $id = null): array {
        return [];
    }

    public function import(Request $request, AcademicIntegrationService $service): RedirectResponse {
        Gate::authorize('import-academic');

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        /** @var AcademicPeriod $period */
        $period = AcademicPeriod::findOrFail((int) $validated['academic_period_id']);

        /** @var IntegrationSource $source */
        $source = IntegrationSource::firstOrCreate(
            ['code' => 'SIAKAD-CSV'],
            [
                'name' => 'Import Resmi SIAKAD (CSV Terkontrol)',
                'driver' => IntegrationDriver::CsvImport,
                'is_active' => true,
            ],
        );

        /** @var User $actor */
        $actor = $request->user();
        $file = $request->file('csv_file');
        $content = (string) file_get_contents((string) $file->getRealPath());

        $syncLog = $service->importFromCsv($source, $period, $content, $actor);

        Inertia::flash('toast', [
            'type' => $syncLog->records_failed > 0 ? 'warning' : 'success',
            'message' => "Sinkronisasi selesai ({$syncLog->status->label()}): {$syncLog->records_succeeded} berhasil, {$syncLog->records_failed} gagal.",
        ]);

        return back();
    }
}
