<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EvaluationPeriodStatus;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use App\Services\Audit\AuditLogger;
use App\Services\Period\AcademicPeriodSyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

use function abs;
use function rtrim;

/**
 * @extends ResourceController<Scholarship>
 */
class ScholarshipController extends ResourceController {
    public function __construct(
        private readonly AcademicPeriodSyncService $periodSyncService,
    ) {}

    protected function modelClass(): string {
        return Scholarship::class;
    }

    protected function page(): string {
        return 'scholarships/Index';
    }

    protected function singularLabel(): string {
        return 'Program Beasiswa';
    }

    protected function searchableColumns(): array {
        return ['code', 'name', 'description'];
    }

    protected function defaultOrderColumn(): string {
        return 'name';
    }

    protected function transformRow(Model $model): array {
        /** @var Scholarship $model */
        $data = $model->toArray();
        $data['status_label'] = $model->is_active ? 'Aktif' : 'Nonaktif';
        $data['status_color'] = $model->is_active ? 'green' : 'slate';
        $data['coverage_label'] = "{$model->coverage_percentage}%";
        $data['coverage_color'] = match (true) {
            $model->coverage_percentage >= 100 => 'green',
            $model->coverage_percentage >= 75 => 'blue',
            $model->coverage_percentage >= 50 => 'amber',
            default => 'slate',
        };
        $data['min_gpa_display'] = (string) $model->min_gpa;
        $digitalPart = $model->min_digital_contents > 0
            ? " · Konten Digital ≥ $model->min_digital_contents"
            : '';
        $data['requirements_summary'] = "IPK ≥ $model->min_gpa · Kontribusi ≥ $model->min_contributions$digitalPart";
        $data['weights_summary'] = 'Akd ' . rtrim(rtrim((string) $model->academic_weight, '0'), '.')
            . '% / Ktr ' . rtrim(rtrim((string) $model->contribution_weight, '0'), '.')
            . '% / Mgg ' . rtrim(rtrim((string) $model->internship_weight, '0'), '.') . '%';

        $internshipMode = $model->require_internship ? 'Wajib' : 'Opsional';
        $achievementMode = $model->require_achievement
            ? "Wajib ($model->min_achievements)"
            : 'Opsional';
        $data['optionality_summary'] = "Magang: $internshipMode · Prestasi: $achievementMode";

        return $data;
    }

    protected function rules(?int $id = null): array {
        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('scholarships', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'coverage_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'min_gpa' => ['required', 'numeric', 'min:0', 'max:4'],
            'min_ips' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'min_contributions' => ['required', 'integer', 'min:0', 'max:50'],
            'min_digital_contents' => ['required', 'integer', 'min:0', 'max:50'],
            'require_internship' => ['boolean'],
            'require_achievement' => ['boolean'],
            'min_achievements' => ['required', 'integer', 'min:0', 'max:50'],
            'academic_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'contribution_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'internship_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'achievement_bonus_points' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'achievement_bonus_cap' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ];
    }

    public function store(Request $request): RedirectResponse {
        $this->validateTotalWeight($request);

        return parent::store($request);
    }

    public function update(Request $request, string $id): RedirectResponse {
        $this->validateTotalWeight($request);

        return parent::update($request, $id);
    }

    protected function mutateData(array $data, ?int $id = null): array {
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        $data['coverage_percentage'] = (int) ($data['coverage_percentage'] ?? 100);
        $data['require_internship'] = (bool) ($data['require_internship'] ?? false);
        $data['require_achievement'] = (bool) ($data['require_achievement'] ?? false);
        $data['min_contributions'] = (int) ($data['min_contributions'] ?? 0);
        $data['min_digital_contents'] = (int) ($data['min_digital_contents'] ?? 0);
        $data['min_achievements'] = (int) ($data['min_achievements'] ?? 0);
        $data['achievement_bonus_points'] = $data['achievement_bonus_points'] ?? 5.00;
        $data['achievement_bonus_cap'] = $data['achievement_bonus_cap'] ?? 10.00;

        return $data;
    }

    protected function afterStore(Model $model): void {
        /** @var Scholarship $model */
        $synced = $this->periodSyncService->syncForScholarship($model);
        AuditLogger::record(
            'scholarship.created',
            "Menambahkan program beasiswa $model->name (tersinkron ke $synced periode semester aktif).",
            $model,
        );
    }

    /**
     * @param  array<string, mixed>  $original
     */
    protected function afterUpdate(Model $model, array $original): void {
        /** @var Scholarship $model */
        DB::transaction(function () use ($model): void {
            EvaluationPeriod::query()
                ->where('scholarship_id', $model->id)
                ->where('status', EvaluationPeriodStatus::Open)
                ->update([
                    'min_gpa' => $model->min_gpa,
                    'min_ips' => $model->min_ips,
                    'academic_weight' => $model->academic_weight,
                    'contribution_weight' => $model->contribution_weight,
                    'internship_weight' => $model->internship_weight,
                    'achievement_bonus_points' => $model->achievement_bonus_points,
                    'achievement_bonus_cap' => $model->achievement_bonus_cap,
                ]);

            $this->periodSyncService->syncTargetsFromScholarship($model);
        });

        AuditLogger::record(
            'scholarship.policy_updated',
            "Memperbarui kebijakan bobot dan syarat program beasiswa $model->name.",
            $model,
        );
    }

    /**
     * @throws ValidationException
     */
    private function validateTotalWeight(Request $request): void {
        $sum = (float) $request->input('academic_weight', 0)
            + (float) $request->input('contribution_weight', 0)
            + (float) $request->input('internship_weight', 0);

        if (abs($sum - 100.0) > 0.01) {
            throw ValidationException::withMessages([
                'academic_weight' => "Total persentase bobot (Akademik + Kontribusi + Magang) harus tepat 100%. Saat ini: $sum%.",
            ]);
        }
    }
}
