<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Services\Audit\AuditLogger;
use App\Services\Period\AcademicPeriodSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

use function array_keys;
use function array_map;
use function array_values;
use function is_array;

/**
 * @extends ResourceController<ContributionTarget>
 */
class ContributionTargetController extends ResourceController {
    public function __construct(
        private readonly AcademicPeriodSyncService $periodSyncService,
    ) {}

    protected function modelClass(): string {
        return ContributionTarget::class;
    }

    protected function page(): string {
        return 'contribution-targets/Index';
    }

    protected function singularLabel(): string {
        return 'Target Kontribusi';
    }

    protected function searchableColumns(): array {
        return ['unit', 'notes', 'category.name', 'evaluationPeriod.name'];
    }

    protected function eagerLoad(): array {
        return ['evaluationPeriod', 'category'];
    }

    protected function transformRow(Model $model): array {
        /** @var ContributionTarget $model */
        $data = $model->toArray();
        $data['period_name'] = $model->evaluationPeriod !== null ? $model->evaluationPeriod->name : '—';
        $data['category_name'] = $model->category !== null ? $model->category->name : '—';
        $data['mandatory_label'] = $model->is_mandatory ? 'Wajib' : 'Opsional';
        $data['mandatory_color'] = $model->is_mandatory ? 'amber' : 'slate';

        return $data;
    }

    protected function extraProps(): array {
        $existingTargetsByPeriod = [];
        foreach (ContributionTarget::query()->get(['evaluation_period_id', 'contribution_category_id']) as $target) {
            $periodId = (int) $target->evaluation_period_id;
            $existingTargetsByPeriod[$periodId][] = (int) $target->contribution_category_id;
        }

        return [
            'periodOptions' => EvaluationPeriod::query()
                ->orderByDesc('starts_at')
                ->get(['id', 'name'])
                ->map(static fn (EvaluationPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                ->all(),
            'categoryOptions' => ContributionCategory::query()
                ->active()
                ->orderBy('position')
                ->get(['id', 'name', 'code'])
                ->map(static fn (ContributionCategory $c): array => [
                    'value' => $c->id,
                    'label' => $c->name,
                    'code' => $c->code,
                ])
                ->all(),
            'existingTargetsByPeriod' => $existingTargetsByPeriod,
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'evaluation_period_id' => ['required', 'integer', 'exists:evaluation_periods,id'],
            'contribution_category_id' => [
                'required',
                'integer',
                'exists:contribution_categories,id',
                Rule::unique('contribution_targets', 'contribution_category_id')
                    ->where(static fn (QueryBuilder $q): QueryBuilder => $q
                        ->where('evaluation_period_id', request('evaluation_period_id'))
                        ->whereNull('deleted_at'))
                    ->ignore($id),
            ],
            'target_value' => ['required', 'integer', 'min:1', 'max:100'],
            'unit' => ['required', 'string', 'max:40'],
            'is_mandatory' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function store(Request $request): RedirectResponse {
        if ($request->has('targets')) {
            $periodId = (int) $request->input('evaluation_period_id');

            $validated = $request->validate([
                'evaluation_period_id' => ['required', 'integer', 'exists:evaluation_periods,id'],
                'targets' => ['required', 'array', 'min:1'],
                'targets.*.contribution_category_id' => [
                    'required',
                    'integer',
                    'exists:contribution_categories,id',
                    'distinct',
                    Rule::unique('contribution_targets', 'contribution_category_id')
                        ->where(static fn (QueryBuilder $q): QueryBuilder => $q
                            ->where('evaluation_period_id', $periodId)
                            ->whereNull('deleted_at')),
                ],
                'targets.*.target_value' => ['required', 'integer', 'min:1', 'max:100'],
                'targets.*.unit' => ['required', 'string', 'max:40'],
                'targets.*.is_mandatory' => ['boolean'],
                'targets.*.notes' => ['nullable', 'string', 'max:1000'],
            ], [
                'targets.min' => 'Tambahkan minimal 1 target kontribusi.',
                'targets.*.contribution_category_id.distinct' => 'Kategori kontribusi tidak boleh duplikat dalam satu simpanan.',
                'targets.*.contribution_category_id.unique' => 'Kategori kontribusi ini sudah memiliki target pada periode evaluasi yang dipilih.',
            ]);

            $targetPeriodId = (int) $validated['evaluation_period_id'];
            $targets = is_array($validated['targets'] ?? null) ? $validated['targets'] : [];

            $createdCount = DB::transaction(function () use ($targetPeriodId, $targets): int {
                $count = 0;
                $categoryIds = [];

                foreach ($targets as $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $model = $this->upsertTargetRow($targetPeriodId, $item);
                    $this->afterStore($model);
                    $categoryIds[] = (int) $model->contribution_category_id;
                    $count++;
                }

                $this->syncScholarshipForPeriodId($targetPeriodId, $categoryIds);

                return $count;
            });

            return $this->flashSuccessAndBack("$createdCount target kontribusi berhasil ditambahkan.");
        }

        $data = $this->mutateData($request->validate($this->rules()));

        $model = DB::transaction(function () use ($data): ContributionTarget {
            $model = $this->upsertTargetRow((int) $data['evaluation_period_id'], $data);
            $this->afterStore($model);
            $this->syncScholarshipForPeriodId((int) $model->evaluation_period_id, [(int) $model->contribution_category_id]);

            return $model;
        });

        return $this->flashSuccessAndBack("{$this->singularLabel()} created.");
    }

    public function destroy(string $id, Request $request): RedirectResponse {
        $affected = $this->collectAffectedPeriodsAndCategories(
            ContributionTarget::query()->with('category')->whereKey($id),
        );

        $response = parent::destroy($id, $request);
        $this->syncPeriodsAfterMutation($affected);

        return $response;
    }

    public function bulkDestroy(Request $request): RedirectResponse {
        $ids = $this->extractBulkIds($request);
        $affected = $ids !== []
            ? $this->collectAffectedPeriodsAndCategories(
                ContributionTarget::query()->with('category')->whereIn('id', $ids),
            )
            : [];

        $response = parent::bulkDestroy($request);
        $this->syncPeriodsAfterMutation($affected);

        return $response;
    }

    public function restore(string $id): RedirectResponse {
        $affected = $this->collectAffectedPeriodsAndCategories(
            ContributionTarget::onlyTrashed()->with('category')->whereKey($id),
        );

        $response = parent::restore($id);
        $this->syncPeriodsAfterMutation($affected);

        return $response;
    }

    public function bulkRestore(Request $request): RedirectResponse {
        $ids = $this->extractBulkIds($request);
        $affected = $ids !== []
            ? $this->collectAffectedPeriodsAndCategories(
                ContributionTarget::onlyTrashed()->with('category')->whereIn('id', $ids),
            )
            : [];

        $response = parent::bulkRestore($request);
        $this->syncPeriodsAfterMutation($affected);

        return $response;
    }

    public function forceDestroy(string $id): RedirectResponse {
        $affected = $this->collectAffectedPeriodsAndCategories(
            ContributionTarget::withTrashed()->with('category')->whereKey($id),
        );

        $response = parent::forceDestroy($id);
        $this->syncPeriodsAfterMutation($affected);

        return $response;
    }

    public function bulkForceDestroy(Request $request): RedirectResponse {
        $ids = $this->extractBulkIds($request);
        $affected = $ids !== []
            ? $this->collectAffectedPeriodsAndCategories(
                ContributionTarget::withTrashed()->with('category')->whereIn('id', $ids),
            )
            : [];

        $response = parent::bulkForceDestroy($request);
        $this->syncPeriodsAfterMutation($affected);

        return $response;
    }

    private function flashSuccessAndBack(string $message): RedirectResponse {
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $message,
        ]);

        return back();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function upsertTargetRow(int $periodId, array $item): ContributionTarget {
        $categoryId = (int) ($item['contribution_category_id'] ?? 0);
        $attributes = [
            'evaluation_period_id' => $periodId,
            'contribution_category_id' => $categoryId,
            'target_value' => (int) ($item['target_value'] ?? 1),
            'unit' => (string) ($item['unit'] ?? 'kegiatan'),
            'is_mandatory' => (bool) ($item['is_mandatory'] ?? false),
            'notes' => isset($item['notes']) ? (string) $item['notes'] : null,
        ];

        $existing = ContributionTarget::withTrashed()
            ->where('evaluation_period_id', $periodId)
            ->where('contribution_category_id', $categoryId)
            ->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->update($attributes);

            return $existing;
        }

        return ContributionTarget::create($attributes);
    }

    protected function mutateData(array $data, ?int $id = null): array {
        $data['is_mandatory'] = (bool) ($data['is_mandatory'] ?? false);

        return $data;
    }

    protected function afterStore(Model $model): void {
        /** @var ContributionTarget $model */
        AuditLogger::record('contribution_target.created', "Menetapkan target kontribusi #{$model->id}.", $model);
    }

    protected function afterUpdate(Model $model, array $original): void {
        /** @var ContributionTarget $model */
        $categoryIds = [(int) $model->contribution_category_id];
        if (isset($original['contribution_category_id']) && (int) $original['contribution_category_id'] !== (int) $model->contribution_category_id) {
            $categoryIds[] = (int) $original['contribution_category_id'];
        }

        $this->syncScholarshipForPeriodId((int) $model->evaluation_period_id, $categoryIds);
        if (isset($original['evaluation_period_id']) && (int) $original['evaluation_period_id'] !== (int) $model->evaluation_period_id) {
            $this->syncScholarshipForPeriodId((int) $original['evaluation_period_id'], $categoryIds);
        }

        AuditLogger::record('contribution_target.updated', "Mengubah target kontribusi #{$model->id}.", $model);
    }

    /**
     * @param  list<int>  $categoryIds
     */
    private function syncScholarshipForPeriodId(int $periodId, array $categoryIds): void {
        $period = EvaluationPeriod::query()->with('scholarship')->find($periodId);
        if (!$period instanceof EvaluationPeriod) {
            return;
        }

        /** @var list<ContributionCategory> $categories */
        $categories = $categoryIds !== []
            ? ContributionCategory::query()->whereIn('id', $categoryIds)->get()->all()
            : [];

        $this->periodSyncService->syncScholarshipFromTargets($period, $categories);
    }

    /**
     * @param  Builder<ContributionTarget>  $query
     * @return array<int, list<ContributionCategory>>
     */
    private function collectAffectedPeriodsAndCategories(Builder $query): array {
        /** @var array<int, list<ContributionCategory>> $affected */
        $affected = [];
        foreach ($query->get() as $target) {
            $periodId = (int) $target->evaluation_period_id;
            $affected[$periodId] ??= [];
            if ($target->category instanceof ContributionCategory) {
                $affected[$periodId][] = $target->category;
            }
        }

        return $affected;
    }

    /**
     * @param  array<int, list<ContributionCategory>>  $affectedMap
     */
    private function syncPeriodsAfterMutation(array $affectedMap): void {
        if ($affectedMap === []) {
            return;
        }

        $periods = EvaluationPeriod::query()
            ->with('scholarship')
            ->whereIn('id', array_keys($affectedMap))
            ->get();

        foreach ($periods as $period) {
            $this->periodSyncService->syncScholarshipFromTargets($period, $affectedMap[$period->id] ?? []);
        }
    }

    /**
     * @return list<int>
     */
    private function extractBulkIds(Request $request): array {
        $validated = $request->validate([
            'ids' => ['array'],
            'ids.*' => ['integer'],
        ]);

        return array_values(array_map('intval', $validated['ids'] ?? []));
    }
}
