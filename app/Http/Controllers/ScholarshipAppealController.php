<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AcademicReviewStatus;
use App\Enums\AppealStatus;
use App\Enums\RecipientStatus;
use App\Enums\ScholarshipDecision;
use App\Enums\UserRole;
use App\Models\PerformanceSummary;
use App\Models\ScholarshipAppeal;
use App\Models\ScholarshipRecipient;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Evidence\EvidenceAttachmentService;
use App\Services\Navigation\NavigationCountsService;
use App\Services\Scholarship\ScholarshipLifecycleService;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

use function array_values;
use function is_array;
use function trim;

/**
 * Scholarship appeal (keberatan) workflow before administrative revocation is executed.
 */
class ScholarshipAppealController extends Controller {
    public function index(Request $request): Response {
        /** @var User $actor */
        $actor = $request->user();
        abort_if($actor->isOrganizationChair() || $actor->isInternshipPic(), 403);

        $statusFilter = trim((string) $request->query('status', ''));

        $appeals = ScholarshipAppeal::query()
            ->with([
                'student.user',
                'student.campus',
                'performanceSummary.evaluationPeriod.scholarship',
                'submittedBy',
                'reviewedBy',
                'attachments',
            ])
            ->forUser($actor)
            ->when(
                $statusFilter !== '' && $statusFilter !== 'all',
                static fn (Builder $q): Builder => $q->where('status', $statusFilter),
            )
            ->orderByRaw("CASE status WHEN 'submitted' THEN 0 WHEN 'under_review' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(static function (ScholarshipAppeal $appeal) use ($actor): array {
                $summary = $appeal->performanceSummary;
                $isOpen = $appeal->status === AppealStatus::Submitted || $appeal->status === AppealStatus::UnderReview;
                $canDecide = $isOpen && ($actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff() || $actor->isAcademicStaff());

                return [
                    'id' => $appeal->id,
                    'performance_summary_id' => $appeal->performance_summary_id,
                    'student_name' => $appeal->student->user->name ?? '—',
                    'student_nim' => $appeal->student->nim ?? '—',
                    'campus_name' => $appeal->student->campus->name ?? '—',
                    'period_name' => $summary->evaluationPeriod->name ?? '—',
                    'scholarship_name' => $summary->evaluationPeriod->scholarship->name ?? '—',
                    'decision_effective_date' => $summary->decision_effective_date !== null
                        ? DateTimeFormat::displayDate($summary->decision_effective_date)
                        : '—',
                    'reason' => $appeal->reason,
                    'status' => $appeal->status->value,
                    'status_label' => $appeal->status->label(),
                    'status_color' => $appeal->status->color(),
                    'submitted_by_name' => $appeal->submittedBy->name ?? '—',
                    'created_at_display' => $appeal->created_at !== null ? DateTimeFormat::display($appeal->created_at) : '—',
                    'reviewed_by_name' => $appeal->reviewedBy?->name,
                    'reviewed_at_display' => $appeal->reviewed_at !== null ? DateTimeFormat::display($appeal->reviewed_at) : null,
                    'resolution_notes' => $appeal->resolution_notes,
                    'attachments' => EvidenceAttachmentService::serializeCollection($appeal->attachments),
                    'can_decide' => $canDecide,
                ];
            })
            ->values()
            ->all();

        return Inertia::render('appeals/Index', [
            'appeals' => $appeals,
            'statusFilter' => $statusFilter,
            'statusOptions' => AppealStatus::options(),
            'canManageAppeals' => Gate::forUser($actor)->allows('manage-appeals'),
        ]);
    }

    public function store(
        Request $request,
        PerformanceSummary $evaluation,
        EvidenceAttachmentService $attachments,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        $evaluation->loadMissing(['student', 'evaluationPeriod']);
        abort_unless(
            $evaluation->student !== null && $evaluation->student->user_id === $actor->id,
            403,
            'Anda hanya dapat mengajukan keberatan atas evaluasi milik sendiri.',
        );

        if (
            !$evaluation->is_finalized
            || $evaluation->scholarship_decision !== ScholarshipDecision::Cut
            || $evaluation->academic_review_status !== AcademicReviewStatus::Approved
            || $evaluation->administrative_executed_at !== null
        ) {
            throw ValidationException::withMessages([
                'reason' => 'Keberatan hanya dapat diajukan untuk keputusan Penghentian (Cut) yang disetujui Akademik dan belum dieksekusi pencabutan.',
            ]);
        }

        if ($evaluation->appeals()->open()->exists()) {
            throw ValidationException::withMessages([
                'reason' => 'Anda masih memiliki pengajuan keberatan yang sedang diproses untuk evaluasi ini.',
            ]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:3000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $filesRaw = $request->file('attachments');
        /** @var array<int, UploadedFile> $uploadedFiles */
        $uploadedFiles = is_array($filesRaw) ? array_values($filesRaw) : [];

        $appeal = DB::transaction(static function () use ($evaluation, $actor, $validated, $uploadedFiles, $attachments): ScholarshipAppeal {
            /** @var ScholarshipAppeal $created */
            $created = ScholarshipAppeal::create([
                'performance_summary_id' => $evaluation->id,
                'student_id' => $evaluation->student_id,
                'submitted_by' => $actor->id,
                'reason' => (string) $validated['reason'],
                'status' => AppealStatus::Submitted,
            ]);

            $attachments->storeMany($created, $uploadedFiles, 'evidences/appeals');

            return $created;
        });

        AuditLogger::record(
            'scholarship_appeal.submitted',
            "Pengajuan keberatan beasiswa #$appeal->id oleh $actor->name.",
            $appeal,
            $actor,
            ['performance_summary_id' => $evaluation->id],
        );

        $campusId = $evaluation->student->campus_id;
        $reviewers = User::query()
            ->whereIn('role', [
                UserRole::SuperAdmin->value,
                UserRole::CampusHead->value,
                UserRole::ScholarshipStaff->value,
                UserRole::AcademicStaff->value,
            ])
            ->where('is_active', true)
            ->where(static function (Builder $inner) use ($campusId): void {
                $inner->whereNull('campus_id')->orWhere('campus_id', $campusId);
            })
            ->get();

        if ($reviewers->isNotEmpty()) {
            Notification::send($reviewers, new MonevNotification(
                'Pengajuan Keberatan Beasiswa Baru',
                "$actor->name mengajukan keberatan atas keputusan penghentian beasiswa.",
                'warning',
                '/appeals',
            ));
            foreach ($reviewers as $reviewer) {
                NavigationCountsService::forgetForUser($reviewer->id);
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajuan keberatan berhasil dikirim untuk ditinjau.']);

        return back();
    }

    public function decide(
        Request $request,
        ScholarshipAppeal $appeal,
        ScholarshipLifecycleService $lifecycle,
    ): RedirectResponse {
        Gate::authorize('manage-appeals');

        /** @var User $actor */
        $actor = $request->user();
        $appeal->load(['student.user', 'performanceSummary.evaluationPeriod']);

        if ($actor->campus_id !== null && $appeal->student !== null && $appeal->student->campus_id !== $actor->campus_id) {
            abort(403, 'Anda tidak berwenang memproses keberatan mahasiswa lintas kampus.');
        }

        if ($appeal->status !== AppealStatus::Submitted && $appeal->status !== AppealStatus::UnderReview) {
            throw ValidationException::withMessages([
                'decision' => 'Pengajuan keberatan ini sudah diputuskan sebelumnya.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in([
                AppealStatus::Upheld->value,
                AppealStatus::Overturned->value,
            ])],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $newStatus = AppealStatus::from((string) $validated['decision']);
        $notes = (string) $validated['resolution_notes'];

        DB::transaction(static function () use ($appeal, $newStatus, $notes, $actor, $lifecycle): void {
            $appeal->update([
                'status' => $newStatus,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'resolution_notes' => $notes,
            ]);

            $summary = $appeal->performanceSummary;
            if ($newStatus === AppealStatus::Overturned) {
                $summary->update([
                    'academic_review_status' => AcademicReviewStatus::Returned,
                    'academic_review_notes' => "Keberatan dikabulkan: $notes",
                ]);

                if ($summary->evaluationPeriod !== null) {
                    $recipient = ScholarshipRecipient::query()
                        ->where('student_id', $summary->student_id)
                        ->where('scholarship_id', $summary->evaluationPeriod->scholarship_id)
                        ->first();

                    if ($recipient instanceof ScholarshipRecipient && $recipient->status !== RecipientStatus::Active) {
                        $lifecycle->transition(
                            $recipient,
                            RecipientStatus::Active,
                            $actor,
                            "Status dipulihkan setelah keberatan dikabulkan: $notes",
                            now()->toDateString(),
                            $summary,
                        );
                    }
                }
            }
        });

        AuditLogger::record(
            'scholarship_appeal.decided',
            "Keberatan #$appeal->id diputuskan: {$newStatus->label()}.",
            $appeal,
            $actor,
            ['status' => $newStatus->value],
        );

        $studentUser = $appeal->student?->user;
        if ($studentUser instanceof User) {
            $studentUser->notify(new MonevNotification(
                "Hasil Keberatan: {$newStatus->label()}",
                $notes,
                $newStatus === AppealStatus::Overturned ? 'success' : 'warning',
                "/evaluations/{$appeal->performance_summary_id}",
            ));
            NavigationCountsService::forgetForUser($studentUser->id);
        }

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Keberatan ditandai {$newStatus->label()}."]);

        return back();
    }
}
