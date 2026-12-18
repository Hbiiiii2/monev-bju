<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\InternshipAssignmentStatus;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\User;
use App\Support\DateTimeFormat;
use App\Support\InternshipLogPresenter;
use App\Support\SearchQuery;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use function abort_unless;
use function trim;

/**
 * Mentor Magang view of interns assigned within their division/partner
 * and each intern's full logbook history.
 */
class InternshipInternController extends Controller {
    public function index(Request $request): Response {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->isInternshipPic(), 403);

        $actor->loadMissing(['internshipPartner', 'campus']);

        $search = SearchQuery::fromRequest($request);
        $rawStatus = trim((string) $request->query('status', ''));
        $statusEnum = InternshipAssignmentStatus::tryFrom($rawStatus);
        $status = $statusEnum instanceof InternshipAssignmentStatus ? $statusEnum->value : '';

        $totalInterns = InternshipAssignment::query()
            ->managedByMentor($actor)
            ->count();

        $activeInterns = InternshipAssignment::query()
            ->managedByMentor($actor)
            ->where('status', InternshipAssignmentStatus::Active)
            ->count();

        $pendingLogs = InternshipLog::query()
            ->forUser($actor)
            ->where('status', ApprovalStatus::Submitted)
            ->count();

        $approvedLogs = InternshipLog::query()
            ->forUser($actor)
            ->where('status', ApprovalStatus::Approved)
            ->count();

        $query = InternshipAssignment::query()
            ->managedByMentor($actor)
            ->with([
                'student.user',
                'student.campus',
                'program.partner',
                'evaluationPeriod',
            ])
            ->withCount([
                'logs as total_logs_count',
                'logs as pending_logs_count' => static fn (Builder $q): Builder => $q->where('status', ApprovalStatus::Submitted),
                'logs as approved_logs_count' => static fn (Builder $q): Builder => $q->where('status', ApprovalStatus::Approved),
                'logs as revision_logs_count' => static fn (Builder $q): Builder => $q->where('status', ApprovalStatus::RevisionRequired),
            ])
            ->withMax('logs', 'activity_date');

        if ($search !== '') {
            SearchQuery::applyToColumns($query, $search, [
                'student.nim',
                'student.user.name',
                'student.user.email',
                'student.study_program',
                'program.name',
                'program.partner.name',
            ]);
        }

        if ($statusEnum instanceof InternshipAssignmentStatus) {
            $query->where('status', $statusEnum);
        }

        $interns = $query
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'completed' THEN 1 ELSE 2 END")
            ->orderByDesc('pending_logs_count')
            ->orderByDesc('starts_at')
            ->get()
            ->map(static function (InternshipAssignment $assignment): array {
                $student = $assignment->student;
                $studentUser = $student?->user;
                $campus = $student?->campus;
                $program = $assignment->program;
                $partner = $program?->partner;
                $latestLogDate = $assignment->getAttribute('logs_max_activity_date');

                return [
                    'id' => $assignment->id,
                    'student_id' => $assignment->student_id,
                    'student_name' => $studentUser !== null ? $studentUser->name : '—',
                    'student_nim' => $student !== null ? $student->nim : '—',
                    'student_email' => $studentUser !== null ? $studentUser->email : '—',
                    'study_program' => $student !== null ? $student->study_program : '—',
                    'entry_year' => $student?->entry_year,
                    'campus_name' => $campus !== null ? $campus->name : '—',
                    'partner_name' => $partner !== null ? $partner->name : '—',
                    'program_name' => $program !== null ? $program->name : '—',
                    'period_name' => $assignment->evaluationPeriod !== null ? $assignment->evaluationPeriod->name : '—',
                    'starts_at_display' => DateTimeFormat::displayDate($assignment->starts_at),
                    'ends_at_display' => DateTimeFormat::displayDate($assignment->ends_at),
                    'status' => $assignment->status->value,
                    'status_label' => $assignment->status->label(),
                    'status_color' => $assignment->status->color(),
                    'total_logs_count' => (int) ($assignment->getAttribute('total_logs_count') ?? 0),
                    'pending_logs_count' => (int) ($assignment->getAttribute('pending_logs_count') ?? 0),
                    'approved_logs_count' => (int) ($assignment->getAttribute('approved_logs_count') ?? 0),
                    'revision_logs_count' => (int) ($assignment->getAttribute('revision_logs_count') ?? 0),
                    'latest_log_date_display' => $latestLogDate !== null
                        ? DateTimeFormat::displayDate(Carbon::parse((string) $latestLogDate))
                        : null,
                ];
            })
            ->values()
            ->all();

        $divisionName = $actor->internshipPartner !== null
            ? $actor->internshipPartner->name
            : ($actor->campus !== null ? "Bimbingan {$actor->campus->name}" : 'Divisi Magang Anda');

        return Inertia::render('internship-interns/Index', [
            'interns' => $interns,
            'divisionName' => $divisionName,
            'summary' => [
                'total_interns' => $totalInterns,
                'active_interns' => $activeInterns,
                'pending_logs' => $pendingLogs,
                'approved_logs' => $approvedLogs,
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statusOptions' => InternshipAssignmentStatus::options(),
        ]);
    }

    public function show(Request $request, string $internshipAssignment): Response {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->isInternshipPic(), 403);

        /** @var InternshipAssignment $assignment */
        $assignment = InternshipAssignment::query()
            ->managedByMentor($actor)
            ->with([
                'student.user',
                'student.campus',
                'program.partner',
                'evaluationPeriod',
                'activeMentorMember.user',
                'pic',
            ])
            ->findOrFail($internshipAssignment);

        $search = SearchQuery::fromRequest($request);
        $rawStatus = trim((string) $request->query('status', ''));
        $statusEnum = ApprovalStatus::tryFrom($rawStatus);
        $status = $statusEnum instanceof ApprovalStatus ? $statusEnum->value : '';

        $statusCounts = InternshipLog::query()
            ->where('internship_assignment_id', $assignment->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $submittedCount = (int) ($statusCounts[ApprovalStatus::Submitted->value] ?? 0);
        $approvedCount = (int) ($statusCounts[ApprovalStatus::Approved->value] ?? 0);
        $revisionCount = (int) ($statusCounts[ApprovalStatus::RevisionRequired->value] ?? 0);
        $rejectedCount = (int) ($statusCounts[ApprovalStatus::Rejected->value] ?? 0);
        $draftCount = (int) ($statusCounts[ApprovalStatus::Draft->value] ?? 0);

        $logsQuery = InternshipLog::query()
            ->where('internship_assignment_id', $assignment->id)
            ->with([
                'assignment.student.user',
                'assignment.program.partner',
                'assignment.pic',
                'assignment.evaluationPeriod',
                'reviewer',
                'attachments',
            ]);

        if ($search !== '') {
            SearchQuery::applyToColumns($logsQuery, $search, [
                'title',
                'work_description',
            ]);
        }

        if ($statusEnum instanceof ApprovalStatus) {
            $logsQuery->where('status', $statusEnum);
        }

        $logs = $logsQuery
            ->orderByDesc('started_at')
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (InternshipLog $log): array => InternshipLogPresenter::toArray($log));

        $student = $assignment->student;
        $studentUser = $student?->user;
        $campus = $student?->campus;
        $program = $assignment->program;
        $partner = $program?->partner;

        return Inertia::render('internship-interns/Show', [
            'intern' => [
                'id' => $assignment->id,
                'student_id' => $assignment->student_id,
                'student_name' => $studentUser !== null ? $studentUser->name : '—',
                'student_nim' => $student !== null ? $student->nim : '—',
                'student_email' => $studentUser !== null ? $studentUser->email : '—',
                'study_program' => $student !== null ? $student->study_program : '—',
                'entry_year' => $student?->entry_year,
                'campus_name' => $campus !== null ? $campus->name : '—',
                'partner_name' => $partner !== null ? $partner->name : '—',
                'program_name' => $program !== null ? $program->name : '—',
                'period_name' => $assignment->evaluationPeriod !== null ? $assignment->evaluationPeriod->name : '—',
                'starts_at_display' => DateTimeFormat::displayDate($assignment->starts_at),
                'ends_at_display' => DateTimeFormat::displayDate($assignment->ends_at),
                'status' => $assignment->status->value,
                'status_label' => $assignment->status->label(),
                'status_color' => $assignment->status->color(),
                'notes' => $assignment->notes,
            ],
            'logCounts' => [
                'total' => $submittedCount + $approvedCount + $revisionCount + $rejectedCount + $draftCount,
                'submitted' => $submittedCount,
                'approved' => $approvedCount,
                'revision_required' => $revisionCount,
                'rejected' => $rejectedCount,
                'draft' => $draftCount,
            ],
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statusOptions' => ApprovalStatus::options(),
            'canReview' => true,
        ]);
    }
}
