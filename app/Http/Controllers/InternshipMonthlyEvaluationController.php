<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MonthlyEvaluationStatus;
use App\Models\InternshipAssignment;
use App\Models\InternshipEvaluationAmendment;
use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipEvaluationDetail;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Navigation\NavigationCountsService;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

use function array_map;
use function array_unique;
use function array_values;
use function count;
use function round;

/**
 * Monthly internship evaluations:
 * - PIC Magang: create/edit/finalize for assigned placements (1 evaluation per assignment+month).
 * - Kepala Kampus: read-only within campus scope.
 * - Mahasiswa: read-only finalized evaluations.
 *
 * @extends ResourceController<InternshipMonthlyEvaluation>
 */
class InternshipMonthlyEvaluationController extends ResourceController {
    protected function modelClass(): string {
        return InternshipMonthlyEvaluation::class;
    }

    protected function page(): string {
        return 'internship-evaluations/Index';
    }

    protected function showPage(): ?string {
        return 'internship-evaluations/Show';
    }

    protected function singularLabel(): string {
        return 'Evaluasi Magang Bulanan';
    }

    protected function searchableColumns(): array {
        return ['evaluation_month', 'narrative_notes', 'assignment.student.nim', 'assignment.student.user.name', 'assignment.program.partner.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'evaluation_month';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function usesSoftDeletes(): bool {
        return false;
    }

    protected function eagerLoad(): array {
        return ['assignment.student.user', 'assignment.program.partner', 'assignment.evaluationPeriod', 'evaluator', 'details.criterion', 'amendments.amendedBy'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if($actor !== null && ($actor->isStudent() || $actor->isCampusHead()), 403, 'Evaluasi bulanan magang dikelola oleh Mentor Magang.');

        if ($actor !== null) {
            $query->forUser($actor);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var InternshipMonthlyEvaluation $model */
        $data = $model->toArray();
        $data['student_nim'] = $model->assignment !== null && $model->assignment->student !== null ? $model->assignment->student->nim : '—';
        $data['student_name'] = $model->assignment !== null && $model->assignment->student !== null && $model->assignment->student->user !== null ? $model->assignment->student->user->name : '—';
        $data['partner_name'] = $model->assignment !== null && $model->assignment->program !== null && $model->assignment->program->partner !== null
            ? $model->assignment->program->partner->name
            : '—';
        $data['evaluator_name'] = $model->evaluator !== null ? $model->evaluator->name : '—';
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();
        $data['finalized_at_display'] = $model->finalized_at ? DateTimeFormat::display($model->finalized_at) : '—';
        $data['details_list'] = $model->details->map(static fn (InternshipEvaluationDetail $d): array => [
            'id' => $d->id,
            'criterion_id' => $d->internship_evaluation_criterion_id,
            'criterion_name' => $d->criterion !== null ? $d->criterion->name : 'Kriteria',
            'score' => (float) $d->score,
            'weight_snapshot' => (float) $d->weight_snapshot,
            'weighted_score' => (float) $d->weighted_score,
            'notes' => $d->notes,
        ])->all();
        $data['amendments_list'] = $model->amendments->map(static fn (InternshipEvaluationAmendment $a): array => [
            'id' => $a->id,
            'amended_by_name' => $a->amendedBy->name ?? '—',
            'previous_total_score' => (float) $a->previous_total_score,
            'new_total_score' => (float) $a->new_total_score,
            'reason' => $a->reason,
            'created_at_display' => $a->created_at !== null ? DateTimeFormat::display($a->created_at) : '—',
        ])->all();

        $canEditRow = $model->assignment !== null && $model->assignment->isWithinSubmissionWindow();
        $data['can_edit_row'] = $canEditRow;
        $data['submission_window_notice'] = !$canEditRow
            ? ($model->assignment?->submissionWindowMessage() ?? 'Periode pengisian evaluasi bulanan magang telah berakhir atau ditutup.')
            : null;

        return $data;
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => MonthlyEvaluationStatus::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        $assignments = [];
        $canCreate = false;
        $submissionWindowNotice = null;
        if ($actor !== null && $actor->isInternshipPic()) {
            $mentorAssignments = InternshipAssignment::query()
                ->with(['student.user', 'program.partner', 'evaluationPeriod'])
                ->forUser($actor)
                ->orderByDesc('starts_at')
                ->get();

            $eligibleAssignments = $mentorAssignments->filter(
                static fn (InternshipAssignment $a): bool => $a->isWithinSubmissionWindow(),
            );

            $assignments = $eligibleAssignments
                ->map(static fn (InternshipAssignment $a): array => [
                    'value' => $a->id,
                    'label' => ($a->student !== null ? $a->student->nim : '')
                        . ' — '
                        . ($a->student !== null && $a->student->user !== null ? $a->student->user->name : 'Mahasiswa')
                        . ' ('
                        . ($a->program !== null && $a->program->partner !== null ? $a->program->partner->name : 'Mitra')
                        . ')',
                ])
                ->values()
                ->all();

            $canCreate = $eligibleAssignments->isNotEmpty();
            if (!$canCreate) {
                $firstAssignment = $mentorAssignments->first();
                $submissionWindowNotice = $firstAssignment instanceof InternshipAssignment
                    ? ($firstAssignment->submissionWindowMessage() ?? 'Periode pengisian evaluasi bulanan magang tidak sedang dibuka.')
                    : 'Belum ada penempatan magang aktif dalam periode pengisian evaluasi.';
            }
        }

        $criteria = InternshipEvaluationCriterion::query()
            ->active()
            ->orderBy('position')
            ->get(['id', 'code', 'name', 'weight'])
            ->map(static fn (InternshipEvaluationCriterion $c): array => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'weight' => (float) $c->weight,
            ])
            ->all();

        return [
            'canManage' => $actor !== null && $actor->isInternshipPic(),
            'canCreate' => $canCreate,
            'submissionWindowNotice' => $submissionWindowNotice,
            'canAmend' => $actor !== null && $actor->isInternshipPic(),
            'assignmentOptions' => $assignments,
            'criteria' => $criteria,
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'internship_assignment_id' => ['required', 'integer', 'exists:internship_assignments,id'],
            'evaluation_month' => [
                'required',
                'regex:/^\d{4}-\d{2}$/',
                Rule::unique('internship_monthly_evaluations', 'evaluation_month')
                    ->where(static fn ($q) => $q->where('internship_assignment_id', request('internship_assignment_id')))
                    ->ignore($id),
            ],
            'narrative_notes' => ['nullable', 'string', 'max:2000'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'finalize_now' => ['boolean'],
        ];
    }

    public function store(Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isInternshipPic(), 403);

        $validated = $request->validate($this->rules());
        /** @var InternshipAssignment|null $assignment */
        $assignment = InternshipAssignment::query()
            ->with(['student.user', 'evaluationPeriod'])
            ->whereKey((int) $validated['internship_assignment_id'])
            ->first();

        abort_unless(
            $assignment instanceof InternshipAssignment && $assignment->hasAssignedReviewer($actor),
            403,
            'Penempatan magang bukan tanggung jawab Anda.',
        );
        InternshipAssignment::assertAcceptsSubmissions($assignment);

        $finalizeNow = (bool) ($validated['finalize_now'] ?? false);
        $evaluation = DB::transaction(fn (): InternshipMonthlyEvaluation => $this->persistEvaluation(
            null,
            $assignment,
            $actor,
            $validated,
            $finalizeNow,
        ));

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evaluasi magang bulanan disimpan.']);

        return redirect()->route('internship-evaluations.show', $evaluation->id);
    }

    public function update(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isInternshipPic(), 403);

        /** @var InternshipMonthlyEvaluation $evaluation */
        $evaluation = $this->baseQuery()->with(['assignment.student.user', 'assignment.evaluationPeriod'])->findOrFail($id);

        if ($evaluation->status === MonthlyEvaluationStatus::Finalized) {
            throw ValidationException::withMessages([
                'status' => 'Evaluasi bulanan yang sudah difinalisasi tidak dapat diubah.',
            ]);
        }

        InternshipAssignment::assertAcceptsSubmissions($evaluation->assignment);

        $validated = $request->validate($this->rules((int) $id));
        /** @var InternshipAssignment|null $assignment */
        $assignment = InternshipAssignment::query()
            ->with(['student.user', 'evaluationPeriod'])
            ->whereKey((int) $validated['internship_assignment_id'])
            ->first();

        abort_unless($assignment instanceof InternshipAssignment && $assignment->hasAssignedReviewer($actor), 403);
        InternshipAssignment::assertAcceptsSubmissions($assignment);

        $finalizeNow = (bool) ($validated['finalize_now'] ?? false);
        DB::transaction(fn (): InternshipMonthlyEvaluation => $this->persistEvaluation(
            $evaluation,
            $assignment,
            $actor,
            $validated,
            $finalizeNow,
        ));

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evaluasi magang bulanan diperbarui.']);

        return back();
    }

    public function destroy(string $id, Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isInternshipPic(), 403);

        /** @var InternshipMonthlyEvaluation $evaluation */
        $evaluation = $this->baseQuery()->with(['assignment.student', 'assignment.evaluationPeriod'])->findOrFail($id);

        if ($evaluation->status === MonthlyEvaluationStatus::Finalized) {
            throw ValidationException::withMessages([
                'status' => 'Evaluasi bulanan yang sudah difinalisasi tidak dapat dihapus.',
            ]);
        }

        InternshipAssignment::assertAcceptsSubmissions($evaluation->assignment);

        $evaluation->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draft evaluasi bulanan dihapus.']);

        return back();
    }

    public function bulkDestroy(Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isInternshipPic(), 403);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        /** @var list<int> $ids */
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $evaluations = $this->baseQuery()
            ->with(['assignment.student', 'assignment.evaluationPeriod'])
            ->whereIn('id', $ids)
            ->get();

        abort_if(
            $evaluations->count() !== count($ids),
            403,
            'Anda tidak berwenang menghapus satu atau lebih evaluasi bulanan yang dipilih.',
        );

        foreach ($evaluations as $evaluation) {
            /** @var InternshipMonthlyEvaluation $evaluation */
            if ($evaluation->status === MonthlyEvaluationStatus::Finalized) {
                throw ValidationException::withMessages([
                    'status' => 'Evaluasi bulanan yang sudah difinalisasi tidak dapat dihapus.',
                ]);
            }

            InternshipAssignment::assertAcceptsSubmissions($evaluation->assignment);
        }

        DB::transaction(static function () use ($evaluations): void {
            foreach ($evaluations as $evaluation) {
                /** @var InternshipMonthlyEvaluation $evaluation */
                $evaluation->delete();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => count($ids) . ' draft evaluasi bulanan dihapus.']);

        return back();
    }

    public function finalize(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isInternshipPic(), 403);

        /** @var InternshipMonthlyEvaluation $evaluation */
        $evaluation = $this->baseQuery()->with(['assignment.student.user', 'assignment.evaluationPeriod', 'details.criterion'])->findOrFail($id);
        abort_unless(
            $evaluation->assignment !== null && $evaluation->assignment->hasAssignedReviewer($actor),
            403,
            'Anda tidak berwenang memfinalisasi evaluasi penempatan ini.',
        );

        if ($evaluation->status === MonthlyEvaluationStatus::Finalized) {
            return back();
        }

        InternshipAssignment::assertAcceptsSubmissions($evaluation->assignment);

        if ($evaluation->details->isEmpty()) {
            throw ValidationException::withMessages([
                'scores' => 'Minimal satu skor kriteria wajib diisi sebelum finalisasi.',
            ]);
        }

        $snapshot = $evaluation->details->map(static fn (InternshipEvaluationDetail $d): array => [
            'criterion_id' => $d->internship_evaluation_criterion_id,
            'code' => $d->criterion?->code,
            'name' => $d->criterion?->name,
            'weight' => (float) $d->weight_snapshot,
            'score' => (float) $d->score,
            'weighted_score' => (float) $d->weighted_score,
        ])->all();

        $evaluation->update([
            'status' => MonthlyEvaluationStatus::Finalized,
            'criteria_snapshot' => $snapshot,
            'finalized_at' => now(),
        ]);

        $this->recordFinalizationAuditAndNotify($evaluation, $actor);

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evaluasi magang bulanan difinalisasi.']);

        return back();
    }

    public function amend(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isInternshipPic(), 403);

        /** @var InternshipMonthlyEvaluation $evaluation */
        $evaluation = $this->baseQuery()->with(['assignment.student.user', 'assignment.evaluationPeriod', 'details.criterion'])->findOrFail($id);
        $assignment = $evaluation->assignment;

        abort_unless(
            $assignment instanceof InternshipAssignment && $assignment->hasAssignedReviewer($actor),
            403,
            'Anda tidak berwenang melakukan koreksi resmi (amendment) pada evaluasi ini.',
        );

        if ($evaluation->status !== MonthlyEvaluationStatus::Finalized) {
            throw ValidationException::withMessages([
                'status' => 'Hanya evaluasi bulanan yang sudah difinalisasi yang membutuhkan mekanisme amendment.',
            ]);
        }

        InternshipAssignment::assertAcceptsSubmissions($assignment);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'narrative_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($evaluation, $assignment, $actor, $validated): void {
            $previousTotal = (float) $evaluation->total_score;
            $previousSnapshot = $evaluation->criteria_snapshot ?? $evaluation->details->map(static fn (InternshipEvaluationDetail $d): array => [
                'criterion_id' => $d->internship_evaluation_criterion_id,
                'code' => $d->criterion?->code,
                'name' => $d->criterion?->name,
                'weight' => (float) $d->weight_snapshot,
                'score' => (float) $d->score,
                'weighted_score' => (float) $d->weighted_score,
            ])->all();

            $updated = $this->persistEvaluation(
                $evaluation,
                $assignment,
                $actor,
                [
                    'evaluation_month' => $evaluation->evaluation_month,
                    'scores' => $validated['scores'],
                    'narrative_notes' => $validated['narrative_notes'] ?? $evaluation->narrative_notes,
                ],
                true,
            );

            InternshipEvaluationAmendment::create([
                'internship_monthly_evaluation_id' => $evaluation->id,
                'amended_by' => $actor->id,
                'previous_total_score' => $previousTotal,
                'new_total_score' => (float) $updated->total_score,
                'previous_details_snapshot' => $previousSnapshot,
                'new_details_snapshot' => $updated->criteria_snapshot ?? [],
                'reason' => (string) $validated['reason'],
            ]);

            AuditLogger::record(
                'internship_evaluation.amended',
                "Amendment evaluasi magang bulan {$evaluation->evaluation_month}: $previousTotal -> {$updated->total_score}.",
                $evaluation,
                $actor,
                ['reason' => $validated['reason']],
            );
        });

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Koreksi resmi (amendment) evaluasi bulanan tercatat.']);

        return back();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function persistEvaluation(
        ?InternshipMonthlyEvaluation $existing,
        InternshipAssignment $assignment,
        User $actor,
        array $validated,
        bool $finalizeNow,
    ): InternshipMonthlyEvaluation {
        $criteria = InternshipEvaluationCriterion::query()
            ->active()
            ->orderBy('position')
            ->get()
            ->keyBy('id');

        /** @var array<int|string, numeric-string|int|float> $scoresInput */
        $scoresInput = $validated['scores'] ?? [];

        $totalWeightUsed = 0.0;
        $weightedSum = 0.0;
        $detailPayloads = [];
        $snapshot = [];

        foreach ($scoresInput as $criterionId => $rawScore) {
            $criterion = $criteria->get((int) $criterionId);
            if (!$criterion instanceof InternshipEvaluationCriterion) {
                continue;
            }
            $score = round((float) $rawScore, 2);
            $weight = (float) $criterion->weight;
            $weighted = round($score * ($weight / 100.0), 2);
            $totalWeightUsed += $weight;
            $weightedSum += $weighted;

            $detailPayloads[] = [
                'internship_evaluation_criterion_id' => $criterion->id,
                'score' => $score,
                'weight_snapshot' => $weight,
                'weighted_score' => $weighted,
            ];
            $snapshot[] = [
                'criterion_id' => $criterion->id,
                'code' => $criterion->code,
                'name' => $criterion->name,
                'weight' => $weight,
                'score' => $score,
                'weighted_score' => $weighted,
            ];
        }

        $totalScore = $totalWeightUsed > 0.0
            ? round(($weightedSum / $totalWeightUsed) * 100.0, 2)
            : 0.0;

        $payload = [
            'internship_assignment_id' => $assignment->id,
            'evaluator_id' => $actor->id,
            'evaluation_month' => $validated['evaluation_month'],
            'total_score' => $totalScore,
            'narrative_notes' => $validated['narrative_notes'] ?? null,
            'status' => $finalizeNow ? MonthlyEvaluationStatus::Finalized : MonthlyEvaluationStatus::Draft,
            'criteria_snapshot' => $finalizeNow ? $snapshot : null,
            'finalized_at' => $finalizeNow ? now() : null,
        ];

        $evaluation = $existing instanceof InternshipMonthlyEvaluation
            ? tap($existing)->update($payload)
            : InternshipMonthlyEvaluation::create($payload);

        $evaluation->details()->delete();
        foreach ($detailPayloads as $detail) {
            $evaluation->details()->create($detail);
        }

        if ($finalizeNow) {
            $this->recordFinalizationAuditAndNotify($evaluation, $actor);
        }

        return $evaluation;
    }

    private function recordFinalizationAuditAndNotify(InternshipMonthlyEvaluation $evaluation, User $actor): void {
        AuditLogger::record(
            'internship_evaluation.finalized',
            "Finalisasi evaluasi magang bulan {$evaluation->evaluation_month} (skor: {$evaluation->total_score}).",
            $evaluation,
            $actor,
        );

        $studentUser = $evaluation->assignment?->student?->user;
        if ($studentUser instanceof User) {
            $studentUser->notify(new MonevNotification(
                'Evaluasi Magang Bulanan Dipublikasikan',
                "Evaluasi magang bulan {$evaluation->evaluation_month} telah difinalisasi oleh pembimbing magang.",
                'success',
                '/internship-logs',
            ));
            NavigationCountsService::forgetForUser($studentUser->id);
        }
    }
}
