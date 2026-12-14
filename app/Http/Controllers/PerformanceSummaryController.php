<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AcademicReviewStatus;
use App\Enums\AppealStatus;
use App\Enums\ComplianceStatus;
use App\Enums\ContributionFormType;
use App\Enums\EvaluationReadinessStatus;
use App\Enums\RecipientStatus;
use App\Enums\ScholarshipDecision;
use App\Enums\UserRole;
use App\Models\ContributionActivity;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\OrganizationPortfolioEvent;
use App\Models\PerformanceSummary;
use App\Models\ScholarshipAppeal;
use App\Models\ScholarshipRecipient;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Evaluation\EvaluationEngineService;
use App\Services\Evidence\EvidenceAttachmentService;
use App\Services\Navigation\NavigationCountsService;
use App\Services\Scholarship\ScholarshipLifecycleService;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

use function array_values;
use function count;
use function trim;

/**
 * Semester Performance Summary, Compliance Status, Policy Snapshot,
 * Kepala Kampus Continuation/Cut Decision & Tim Akademik Review workflow.
 *
 * @extends ResourceController<PerformanceSummary>
 */
class PerformanceSummaryController extends ResourceController {
    protected function modelClass(): string {
        return PerformanceSummary::class;
    }

    protected function page(): string {
        return 'evaluations/Index';
    }

    protected function showPage(): ?string {
        return 'evaluations/Show';
    }

    protected function singularLabel(): string {
        return 'Evaluasi Semester';
    }

    protected function searchableColumns(): array {
        return ['evaluator_notes', 'scholarship_decision_note', 'academic_review_notes', 'student.nim', 'student.user.name', 'evaluationPeriod.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'updated_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return [
            'student.user',
            'student.campus',
            'evaluationPeriod.scholarship',
            'finalizedByUser',
            'decisionByUser',
            'academicReviewedByUser',
            'administrativeExecutedByUser',
            'appeals.submittedBy',
            'appeals.reviewedBy',
            'appeals.attachments',
        ];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if(
            $actor !== null && ($actor->isOrganizationChair() || $actor->isInternshipPic()),
            403,
            'Peran Anda tidak memiliki akses ke evaluasi semester.',
        );

        if ($actor !== null) {
            $query->forUser($actor);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var PerformanceSummary $model */
        $data = $model->toArray();
        $data['student_nim'] = $model->student !== null ? $model->student->nim : '—';
        $data['student_name'] = $model->student !== null && $model->student->user !== null ? $model->student->user->name : '—';
        $data['campus_name'] = $model->student !== null && $model->student->campus !== null ? $model->student->campus->name : '—';
        $data['period_name'] = $model->evaluationPeriod !== null ? $model->evaluationPeriod->name : '—';
        $data['scholarship_name'] = $model->evaluationPeriod !== null && $model->evaluationPeriod->scholarship !== null
            ? $model->evaluationPeriod->scholarship->name
            : '—';
        $data['compliance_label'] = $model->compliance_status->label();
        $data['compliance_color'] = $model->compliance_status->color();
        $readiness = $model->readiness_status ?? ($model->is_finalized ? EvaluationReadinessStatus::Finalized : EvaluationReadinessStatus::NotStarted);
        $data['readiness_status'] = $readiness->value;
        $data['readiness_label'] = $readiness->label();
        $data['readiness_color'] = $readiness->color();
        $data['recommendation'] = $model->recommendation?->value;
        $data['recommendation_label'] = $model->recommendation?->label();
        $data['recommendation_color'] = $model->recommendation?->color();
        $data['recommendation_reasons'] = $model->recommendation_reasons ?? [];
        $data['domain_scores'] = $model->domain_scores ?? [];
        $data['finalized_label'] = $model->is_finalized ? 'Final' : 'Draft';
        $data['finalized_color'] = $model->is_finalized ? 'blue' : 'amber';
        $data['finalized_by_name'] = $model->finalizedByUser !== null ? $model->finalizedByUser->name : '—';
        $data['finalized_at_display'] = $model->finalized_at !== null ? DateTimeFormat::display($model->finalized_at) : '—';
        $data['total_score_display'] = $model->total_score !== null ? (string) $model->total_score : 'Pending';
        $data['scholarship_decision'] = $model->scholarship_decision->value;
        $data['scholarship_decision_label'] = $model->scholarship_decision->label();
        $data['scholarship_decision_color'] = $model->scholarship_decision->color();
        $data['decision_by_name'] = $model->decisionByUser !== null ? $model->decisionByUser->name : null;
        $data['decision_at_display'] = $model->decision_at !== null ? DateTimeFormat::display($model->decision_at) : null;
        $data['decision_effective_date'] = $model->decision_effective_date?->toDateString();
        $data['decision_effective_date_display'] = $model->decision_effective_date !== null
            ? DateTimeFormat::displayDate($model->decision_effective_date)
            : null;
        $data['academic_review_status'] = $model->academic_review_status->value;
        $data['academic_review_label'] = $model->academic_review_status->label();
        $data['academic_review_color'] = $model->academic_review_status->color();
        $data['academic_reviewed_by_name'] = $model->academicReviewedByUser !== null ? $model->academicReviewedByUser->name : null;
        $data['academic_reviewed_at_display'] = $model->academic_reviewed_at !== null
            ? DateTimeFormat::display($model->academic_reviewed_at)
            : null;
        $data['administrative_executed_at_display'] = $model->administrative_executed_at !== null
            ? DateTimeFormat::display($model->administrative_executed_at)
            : null;
        $data['administrative_executed_by_name'] = $model->administrativeExecutedByUser?->name;
        $data['has_open_appeal'] = $model->appeals->contains(
            static fn (ScholarshipAppeal $a): bool => $a->status === AppealStatus::Submitted || $a->status === AppealStatus::UnderReview,
        );
        $data['appeals_list'] = $model->appeals->map(static fn (ScholarshipAppeal $a): array => [
            'id' => $a->id,
            'reason' => $a->reason,
            'status' => $a->status->value,
            'status_label' => $a->status->label(),
            'status_color' => $a->status->color(),
            'submitted_by_name' => $a->submittedBy->name ?? '—',
            'created_at_display' => $a->created_at !== null ? DateTimeFormat::display($a->created_at) : '—',
            'reviewed_by_name' => $a->reviewedBy?->name,
            'reviewed_at_display' => $a->reviewed_at !== null ? DateTimeFormat::display($a->reviewed_at) : null,
            'resolution_notes' => $a->resolution_notes,
            'attachments' => EvidenceAttachmentService::serializeCollection($a->attachments),
        ])->all();

        return $data;
    }

    protected function filters(): array {
        return [
            'compliance_status' => [
                'label' => 'Status Kepatuhan',
                'options' => ComplianceStatus::options(),
            ],
            'scholarship_decision' => [
                'label' => 'Keputusan Beasiswa',
                'options' => ScholarshipDecision::options(),
            ],
            'academic_review_status' => [
                'label' => 'Review Akademik',
                'options' => AcademicReviewStatus::options(),
            ],
            'evaluation_period_id' => [
                'label' => 'Periode Evaluasi',
                'options' => array_values(EvaluationPeriod::query()
                    ->orderByDesc('starts_at')
                    ->get(['id', 'name'])
                    ->map(static fn (EvaluationPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                    ->all()),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        return [
            'isStudent' => $actor?->isStudent() ?? false,
            'canPrepareEvaluations' => $actor !== null && ($actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff()),
            'canManageEvaluations' => $actor !== null && ($actor->isSuperAdmin() || $actor->isCampusHead()),
            'canExecuteRevocation' => $actor !== null && ($actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff()),
            'canReviewAcademic' => $actor?->isAcademicStaff() ?? false,
            'canManageAppeals' => $actor !== null && ($actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff() || $actor->isAcademicStaff()),
            'decisionOptions' => array_map(
                static fn (ScholarshipDecision $d): array => [
                    'value' => $d->value,
                    'label' => $d->label(),
                ],
                [ScholarshipDecision::Continue, ScholarshipDecision::Cut],
            ),
            'periodOptions' => EvaluationPeriod::query()
                ->orderByDesc('starts_at')
                ->get(['id', 'name'])
                ->map(static fn (EvaluationPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                ->all(),
        ];
    }

    protected function showExtraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();
        $id = (int) request()->route('evaluation');
        /** @var PerformanceSummary $summary */
        $summary = $this->baseQuery()->findOrFail($id);

        $activities = ContributionActivity::query()
            ->with([
                'category',
                'achievement.level',
                'achievement.type',
                'organization',
                'portfolioEvents',
            ])
            ->where('student_id', $summary->student_id)
            ->where('evaluation_period_id', $summary->evaluation_period_id)
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get();

        $contributions = [];
        $achievements = [];
        $organizations = [];

        foreach ($activities as $activity) {
            $category = $activity->category;
            $formType = $category !== null
                ? $category->effectiveFormType()
                : ContributionFormType::ParticipantDelegate;

            $dateDisplay = $activity->started_at !== null
                ? DateTimeFormat::display($activity->started_at)
                : DateTimeFormat::displayDate($activity->activity_date);

            if ($category !== null && $category->is_achievement) {
                $ach = $activity->achievement;
                $achievements[] = [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'level_name' => $ach !== null && $ach->level !== null ? $ach->level->name : '—',
                    'rank' => $activity->competition_rank ?? ($ach !== null && $ach->type !== null ? $ach->type->name : '—'),
                    'field_of_achievement' => $ach?->field_of_achievement,
                    'activity_date_display' => $dateDisplay,
                    'status' => $activity->status->value,
                    'status_label' => $activity->status->label(),
                    'status_color' => $activity->status->color(),
                ];

                continue;
            }

            if ($formType === ContributionFormType::Organization) {
                $startStr = DateTimeFormat::displayDate($activity->activity_date);
                $endStr = $activity->membership_ended_at !== null
                    ? DateTimeFormat::displayDate($activity->membership_ended_at)
                    : 'Sekarang';

                $organizations[] = [
                    'id' => $activity->id,
                    'organizer' => $activity->organization !== null ? $activity->organization->name : ($activity->organizer ?? $activity->title),
                    'decree_number' => $activity->decree_number,
                    'role_in_activity' => $activity->role_in_activity ?? '—',
                    'membership_period' => "$startStr – $endStr",
                    'status' => $activity->status->value,
                    'status_label' => $activity->status->label(),
                    'status_color' => $activity->status->color(),
                    'events' => $activity->portfolioEvents->map(static fn (OrganizationPortfolioEvent $event): array => [
                        'id' => $event->id,
                        'event_name' => $event->event_name,
                        'event_at_display' => DateTimeFormat::display($event->event_at),
                        'location' => $event->location,
                        'event_role' => $event->event_role,
                        'chair_approval_label' => $event->chair_approval_status->label(),
                        'chair_approval_color' => $event->chair_approval_status->color(),
                    ])->values()->all(),
                ];

                continue;
            }

            $contributions[] = [
                'id' => $activity->id,
                'title' => $activity->title,
                'category_name' => $category !== null ? $category->name : '—',
                'form_type' => $formType->value,
                'form_type_label' => $formType->label(),
                'activity_date_display' => $dateDisplay,
                'location' => $activity->location,
                'platform' => $activity->platform,
                'output_result' => $activity->output_result,
                'status' => $activity->status->value,
                'status_label' => $activity->status->label(),
                'status_color' => $activity->status->color(),
            ];
        }

        $academicPeriodId = $summary->evaluationPeriod?->academic_period_id;

        $internships = InternshipAssignment::query()
            ->with([
                'program.partner',
                'pic',
                'logs' => static fn ($q) => $q->orderByDesc('activity_date')->orderByDesc('id'),
                'monthlyEvaluations' => static fn ($q) => $q->orderByDesc('evaluation_month'),
            ])
            ->where('student_id', $summary->student_id)
            ->where(static function (Builder $q) use ($summary, $academicPeriodId): void {
                $q->where('evaluation_period_id', $summary->evaluation_period_id);
                if ($academicPeriodId !== null) {
                    $q->orWhereHas(
                        'evaluationPeriod',
                        static fn (Builder $ep): Builder => $ep->where('academic_period_id', $academicPeriodId),
                    );
                }
            })
            ->orderByDesc('starts_at')
            ->get()
            ->map(static fn (InternshipAssignment $assignment): array => [
                'id' => $assignment->id,
                'partner_name' => $assignment->program !== null && $assignment->program->partner !== null ? $assignment->program->partner->name : '—',
                'program_name' => $assignment->program !== null ? $assignment->program->name : '—',
                'pic_name' => $assignment->pic !== null ? $assignment->pic->name : '—',
                'period_display' => DateTimeFormat::displayDate($assignment->starts_at)
                    . ' – '
                    . DateTimeFormat::displayDate($assignment->ends_at),
                'status_label' => $assignment->status->label(),
                'status_color' => $assignment->status->color(),
                'logs' => $assignment->logs->map(static fn (InternshipLog $log): array => [
                    'id' => $log->id,
                    'title' => $log->title,
                    'activity_date_display' => $log->started_at !== null
                        ? DateTimeFormat::display($log->started_at)
                        : DateTimeFormat::displayDate($log->activity_date),
                    'status_label' => $log->status->label(),
                    'status_color' => $log->status->color(),
                ])->values()->all(),
                'monthly_evaluations' => $assignment->monthlyEvaluations->map(static fn (InternshipMonthlyEvaluation $eval): array => [
                    'id' => $eval->id,
                    'evaluation_month' => $eval->evaluation_month,
                    'total_score' => (string) $eval->total_score,
                    'status_label' => $eval->status->label(),
                    'status_color' => $eval->status->color(),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        $totalLogsCount = 0;
        foreach ($internships as $assignmentItem) {
            $totalLogsCount += count($assignmentItem['logs']);
        }

        return [
            ...$this->extraProps(),
            'canViewContributionDetail' => !($actor?->isInternshipPic() ?? false),
            'activityHistory' => [
                'contributions' => $contributions,
                'achievements' => $achievements,
                'organizations' => $organizations,
                'internships' => $internships,
                'counts' => [
                    'contributions' => count($contributions),
                    'achievements' => count($achievements),
                    'organizations' => count($organizations),
                    'internships' => count($internships),
                    'internship_logs' => $totalLogsCount,
                ],
            ],
        ];
    }

    protected function rules(?int $id = null): array {
        return [];
    }

    public function recalculate(Request $request, EvaluationEngineService $engine): RedirectResponse {
        Gate::authorize('prepare-evaluations');

        $validated = $request->validate([
            'evaluation_period_id' => ['required', 'integer', 'exists:evaluation_periods,id'],
        ]);

        /** @var EvaluationPeriod $period */
        $period = EvaluationPeriod::findOrFail((int) $validated['evaluation_period_id']);
        /** @var User $actor */
        $actor = $request->user();

        $count = $engine->evaluatePeriod($period, $actor->campus_id);

        AuditLogger::record(
            'evaluation.recalculated',
            "Menghitung ulang evaluasi $count awardee pada periode $period->name.",
            $period,
            $actor,
        );

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Evaluasi dihitung ulang untuk $count awardee."]);

        return back();
    }

    public function finalize(Request $request, string $id, EvaluationEngineService $engine): RedirectResponse {
        Gate::authorize('manage-evaluations');

        /** @var PerformanceSummary $summary */
        $summary = $this->baseQuery()->findOrFail($id);

        $validated = $request->validate([
            'evaluator_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $engine->finalize($summary, $actor, $validated['evaluator_notes'] ?? null);

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evaluasi semester berhasil difinalisasi.']);

        return back();
    }

    public function submitDecision(Request $request, string $id): RedirectResponse {
        Gate::authorize('manage-evaluations');

        /** @var PerformanceSummary $summary */
        $summary = $this->baseQuery()->with('student.user')->findOrFail($id);

        if (!$summary->is_finalized) {
            throw ValidationException::withMessages([
                'scholarship_decision' => 'Finalisasi evaluasi semester terlebih dahulu sebelum menetapkan keputusan beasiswa.',
            ]);
        }

        if ($summary->academic_review_status === AcademicReviewStatus::Approved) {
            throw ValidationException::withMessages([
                'scholarship_decision' => 'Keputusan ini sudah disetujui Tim Akademik dan tidak dapat diubah lagi.',
            ]);
        }

        $validated = $request->validate([
            'scholarship_decision' => ['required', Rule::in([
                ScholarshipDecision::Continue->value,
                ScholarshipDecision::Cut->value,
            ])],
            'scholarship_decision_note' => ['nullable', 'string', 'max:2000'],
            'decision_effective_date' => ['nullable', 'date'],
            'forward_to_academic' => ['boolean'],
        ]);

        $decision = ScholarshipDecision::from((string) $validated['scholarship_decision']);
        $note = $validated['scholarship_decision_note'] ?? null;
        $forwardToAcademic = (bool) ($validated['forward_to_academic'] ?? true);
        $effectiveDate = isset($validated['decision_effective_date']) && $validated['decision_effective_date'] !== ''
            ? (string) $validated['decision_effective_date']
            : ($decision === ScholarshipDecision::Cut ? now()->addDays(14)->toDateString() : now()->toDateString());

        if ($decision === ScholarshipDecision::Cut && trim((string) $note) === '') {
            throw ValidationException::withMessages([
                'scholarship_decision_note' => 'Alasan wajib diisi apabila mahasiswa direkomendasikan Dihentikan / Cut.',
            ]);
        }

        /** @var User $actor */
        $actor = $request->user();

        $summary->update([
            'scholarship_decision' => $decision,
            'scholarship_decision_note' => $note,
            'decision_by' => $actor->id,
            'decision_at' => now(),
            'decision_effective_date' => $effectiveDate,
            'academic_review_status' => $forwardToAcademic
                ? AcademicReviewStatus::PendingReview
                : AcademicReviewStatus::NotSubmitted,
            'academic_reviewed_by' => null,
            'academic_reviewed_at' => null,
            'academic_review_notes' => null,
        ]);

        $studentNim = $summary->student !== null ? $summary->student->nim : '—';
        $studentName = $summary->student !== null && $summary->student->user !== null ? $summary->student->user->name : $studentNim;

        AuditLogger::record(
            'evaluation.decision_submitted',
            "Keputusan Kepala Kampus untuk $studentName ($studentNim): {$decision->label()}.",
            $summary,
            $actor,
            ['decision' => $decision->value, 'forwarded' => $forwardToAcademic],
        );

        if ($forwardToAcademic) {
            $campusId = $summary->student?->campus_id;
            $academicStaff = User::query()
                ->where('role', UserRole::AcademicStaff)
                ->where('is_active', true)
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->where('campus_id', $campusId))
                ->get();

            if ($academicStaff->isNotEmpty()) {
                Notification::send($academicStaff, new MonevNotification(
                    'Review Keputusan Beasiswa Baru',
                    "Kepala Kampus meneruskan keputusan {$decision->label()} untuk $studentName ($studentNim).",
                    'info',
                    '/academic-reviews',
                ));
                foreach ($academicStaff as $staff) {
                    NavigationCountsService::forgetForUser($staff->id);
                }
            }
        }

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $forwardToAcademic
                ? "Keputusan {$decision->label()} disimpan & diteruskan ke Tim Akademik."
                : "Keputusan {$decision->label()} disimpan sebagai draf.",
        ]);

        return back();
    }

    public function reviewAcademic(Request $request, string $id, ScholarshipLifecycleService $lifecycle): RedirectResponse {
        Gate::authorize('review-academic-decisions');

        /** @var PerformanceSummary $summary */
        $summary = $this->baseQuery()->with(['student.user', 'evaluationPeriod', 'decisionByUser'])->findOrFail($id);

        /** @var User $actor */
        $actor = $request->user();
        if ($actor->campus_id !== null && $summary->student !== null && $summary->student->campus_id !== $actor->campus_id) {
            abort(403, 'Anda tidak berwenang mereview keputusan mahasiswa lintas kampus.');
        }

        if (
            $summary->academic_review_status !== AcademicReviewStatus::PendingReview
            || $summary->scholarship_decision === ScholarshipDecision::Pending
        ) {
            throw ValidationException::withMessages([
                'decision' => 'Hanya keputusan yang sudah diteruskan dengan status Menunggu Review Akademik yang dapat diproses.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in([
                AcademicReviewStatus::Approved->value,
                AcademicReviewStatus::Returned->value,
            ])],
            'academic_review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $reviewStatus = AcademicReviewStatus::from((string) $validated['decision']);
        $notes = $validated['academic_review_notes'] ?? null;

        if ($reviewStatus === AcademicReviewStatus::Returned && trim((string) $notes) === '') {
            throw ValidationException::withMessages([
                'academic_review_notes' => 'Catatan review wajib diisi saat mengembalikan hasil ke Kepala Kampus.',
            ]);
        }

        DB::transaction(static function () use ($summary, $reviewStatus, $notes, $actor, $lifecycle): void {
            $summary->update([
                'academic_review_status' => $reviewStatus,
                'academic_reviewed_by' => $actor->id,
                'academic_reviewed_at' => now(),
                'academic_review_notes' => $notes,
            ]);

            if ($reviewStatus === AcademicReviewStatus::Approved && $summary->evaluationPeriod !== null) {
                $recipient = ScholarshipRecipient::query()
                    ->where('student_id', $summary->student_id)
                    ->where('scholarship_id', $summary->evaluationPeriod->scholarship_id)
                    ->first();

                if ($recipient instanceof ScholarshipRecipient) {
                    $targetStatus = $summary->scholarship_decision === ScholarshipDecision::Cut
                        ? RecipientStatus::OnMonitoring
                        : RecipientStatus::Active;

                    if ($recipient->status !== $targetStatus) {
                        $lifecycle->transition(
                            $recipient,
                            $targetStatus,
                            $actor,
                            $summary->scholarship_decision === ScholarshipDecision::Cut
                                ? 'Keputusan Cut disetujui Akademik; memasuki masa pengawasan/keberatan sebelum eksekusi pencabutan.'
                                : 'Keputusan Lanjut disetujui Tim Akademik.',
                            $summary->decision_effective_date?->toDateString() ?? now()->toDateString(),
                            $summary,
                        );
                    }
                }
            }
        });

        $studentName = $summary->student !== null && $summary->student->user !== null
            ? $summary->student->user->name
            : ($summary->student !== null ? $summary->student->nim : 'Mahasiswa');

        AuditLogger::record(
            'evaluation.academic_reviewed',
            "Tim Akademik menandai keputusan {$summary->scholarship_decision->label()} untuk $studentName -> {$reviewStatus->label()}.",
            $summary,
            $actor,
            ['academic_review_status' => $reviewStatus->value],
        );

        if ($summary->decisionByUser instanceof User) {
            $summary->decisionByUser->notify(new MonevNotification(
                "Review Akademik: {$reviewStatus->label()}",
                "Keputusan beasiswa untuk $studentName ditandai {$reviewStatus->label()} oleh Tim Akademik.",
                $reviewStatus === AcademicReviewStatus::Approved ? 'success' : 'warning',
                "/evaluations/$summary->id",
            ));
            NavigationCountsService::forgetForUser($summary->decisionByUser->id);
        }

        if ($reviewStatus === AcademicReviewStatus::Approved && $summary->student !== null && $summary->student->user instanceof User) {
            $effectiveText = $summary->decision_effective_date !== null
                ? ' (berlaku efektif ' . DateTimeFormat::displayDate($summary->decision_effective_date) . ')'
                : '';
            $appealNotice = $summary->scholarship_decision === ScholarshipDecision::Cut
                ? ' Anda dapat mengajukan keberatan (appeal) sebelum pencabutan administratif dieksekusi.'
                : '';

            $summary->student->user->notify(new MonevNotification(
                'Keputusan Kelanjutan Beasiswa Ditetapkan',
                "Hasil evaluasi Anda berstatus: {$summary->scholarship_decision->label()}$effectiveText.$appealNotice",
                $summary->scholarship_decision === ScholarshipDecision::Continue ? 'success' : 'warning',
                "/evaluations/$summary->id",
            ));
            NavigationCountsService::forgetForUser($summary->student->user->id);
        }

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Hasil evaluasi ditandai {$reviewStatus->label()}."]);

        return back();
    }

    public function executeRevocation(Request $request, string $id, ScholarshipLifecycleService $lifecycle): RedirectResponse {
        Gate::authorize('manage-scholarship-recipients');

        /** @var PerformanceSummary $summary */
        $summary = $this->baseQuery()->with(['student.user', 'evaluationPeriod'])->findOrFail($id);

        if (
            !$summary->is_finalized
            || $summary->scholarship_decision !== ScholarshipDecision::Cut
            || $summary->academic_review_status !== AcademicReviewStatus::Approved
        ) {
            throw ValidationException::withMessages([
                'revocation' => 'Pencabutan administratif hanya dapat dilakukan untuk keputusan Cut yang telah disetujui Tim Akademik.',
            ]);
        }

        if ($summary->administrative_executed_at !== null) {
            throw ValidationException::withMessages([
                'revocation' => 'Pencabutan administratif untuk evaluasi ini sudah dieksekusi sebelumnya.',
            ]);
        }

        if ($summary->appeals()->open()->exists()) {
            throw ValidationException::withMessages([
                'revocation' => 'Pencabutan ditangguhkan karena masih terdapat pengajuan keberatan (appeal) yang belum diputuskan.',
            ]);
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(static function () use ($summary, $actor, $validated, $lifecycle): void {
            $effectiveDate = $summary->decision_effective_date?->toDateString() ?? now()->toDateString();

            if ($summary->evaluationPeriod !== null) {
                $recipient = ScholarshipRecipient::query()
                    ->where('student_id', $summary->student_id)
                    ->where('scholarship_id', $summary->evaluationPeriod->scholarship_id)
                    ->first();

                if ($recipient instanceof ScholarshipRecipient) {
                    $lifecycle->transition(
                        $recipient,
                        RecipientStatus::Revoked,
                        $actor,
                        $validated['notes'] ?? ($summary->scholarship_decision_note ?? 'Pencabutan administratif beasiswa.'),
                        $effectiveDate,
                        $summary,
                    );
                }
            }

            $summary->update([
                'administrative_executed_at' => now(),
                'administrative_executed_by' => $actor->id,
            ]);
        });

        AuditLogger::record(
            'evaluation.revocation_executed',
            "Pencabutan administratif beasiswa dieksekusi untuk NIM {$summary->student?->nim}.",
            $summary,
            $actor,
        );

        if ($summary->student !== null && $summary->student->user instanceof User) {
            $summary->student->user->notify(new MonevNotification(
                'Status Beasiswa Dicabut',
                'Pencabutan administratif beasiswa telah dieksekusi sesuai keputusan final.',
                'warning',
                "/evaluations/$summary->id",
            ));
            NavigationCountsService::forgetForUser($summary->student->user->id);
        }

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pencabutan administratif beasiswa berhasil dieksekusi.']);

        return back();
    }

    public function updateDecisionNote(Request $request, string $id): RedirectResponse {
        Gate::authorize('manage-evaluations');

        /** @var PerformanceSummary $summary */
        $summary = $this->baseQuery()->with('student')->findOrFail($id);

        $validated = $request->validate([
            'scholarship_decision_note' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $summary->update([
            'scholarship_decision_note' => $validated['scholarship_decision_note'] ?? null,
        ]);

        AuditLogger::record(
            'evaluation.decision_note_updated',
            "Catatan keputusan institusi diperbarui untuk NIM {$summary->student?->nim}.",
            $summary,
            $actor,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catatan keputusan institusi disimpan.']);

        return back();
    }
}
