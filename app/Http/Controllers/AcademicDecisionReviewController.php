<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AcademicReviewStatus;
use App\Models\PerformanceSummary;
use App\Models\User;
use App\Support\DateTimeFormat;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use function array_values;
use function trim;

/**
 * Academic Team review inbox for continuation / termination decisions
 * forwarded by Kepala Kampus.
 */
class AcademicDecisionReviewController extends Controller {
    public function index(Request $request): Response {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isAcademicStaff() || $actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff(), 403);

        $statusFilter = trim((string) $request->query('status', ''));

        $summaries = PerformanceSummary::query()
            ->forUser($actor)
            ->with([
                'student.user',
                'student.campus',
                'evaluationPeriod.scholarship',
                'decisionByUser',
                'academicReviewedByUser',
            ])
            ->where('academic_review_status', '!=', AcademicReviewStatus::NotSubmitted->value)
            ->when(
                $statusFilter !== '' && $statusFilter !== 'all',
                static fn ($q) => $q->where('academic_review_status', $statusFilter),
            )
            ->orderByRaw("CASE academic_review_status WHEN 'pending_review' THEN 0 WHEN 'returned' THEN 1 ELSE 2 END")
            ->orderByDesc('decision_at')
            ->get()
            ->map(static function (PerformanceSummary $summary): array {
                $studentName = $summary->student !== null && $summary->student->user !== null
                    ? $summary->student->user->name
                    : '—';
                $studentNim = $summary->student !== null ? $summary->student->nim : '—';
                $campusName = $summary->student !== null && $summary->student->campus !== null
                    ? $summary->student->campus->name
                    : '—';
                $scholarshipName = $summary->evaluationPeriod !== null && $summary->evaluationPeriod->scholarship !== null
                    ? $summary->evaluationPeriod->scholarship->name
                    : '—';

                return [
                    'id' => $summary->id,
                    'student_name' => $studentName,
                    'student_nim' => $studentNim,
                    'campus_name' => $campusName,
                    'period_name' => $summary->evaluationPeriod !== null ? $summary->evaluationPeriod->name : '—',
                    'scholarship_name' => $scholarshipName,
                    'total_score' => $summary->total_score !== null ? (string) $summary->total_score : '—',
                    'compliance_label' => $summary->compliance_status->label(),
                    'compliance_color' => $summary->compliance_status->color(),
                    'scholarship_decision' => $summary->scholarship_decision->value,
                    'scholarship_decision_label' => $summary->scholarship_decision->label(),
                    'scholarship_decision_color' => $summary->scholarship_decision->color(),
                    'scholarship_decision_note' => $summary->scholarship_decision_note,
                    'decision_by_name' => $summary->decisionByUser !== null ? $summary->decisionByUser->name : '—',
                    'decision_at_display' => $summary->decision_at !== null
                        ? DateTimeFormat::display($summary->decision_at)
                        : '—',
                    'academic_review_status' => $summary->academic_review_status->value,
                    'academic_review_label' => $summary->academic_review_status->label(),
                    'academic_review_color' => $summary->academic_review_status->color(),
                    'academic_reviewed_by_name' => $summary->academicReviewedByUser !== null
                        ? $summary->academicReviewedByUser->name
                        : null,
                    'academic_reviewed_at_display' => $summary->academic_reviewed_at !== null
                        ? DateTimeFormat::display($summary->academic_reviewed_at)
                        : null,
                    'academic_review_notes' => $summary->academic_review_notes,
                    'can_decide' => $summary->academic_review_status === AcademicReviewStatus::PendingReview,
                ];
            })
            ->all();

        return Inertia::render('academic-reviews/Index', [
            'reviews' => array_values($summaries),
            'statusFilter' => $statusFilter,
            'canReviewAcademic' => $actor->isAcademicStaff(),
            'statusOptions' => array_map(
                static fn (AcademicReviewStatus $s): array => [
                    'value' => $s->value,
                    'label' => $s->label(),
                ],
                [
                    AcademicReviewStatus::PendingReview,
                    AcademicReviewStatus::Approved,
                    AcademicReviewStatus::Returned,
                ],
            ),
        ]);
    }
}
