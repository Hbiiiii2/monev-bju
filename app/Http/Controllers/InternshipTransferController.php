<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InternshipTransferStatus;
use App\Enums\UserRole;
use App\Models\InternshipAssignment;
use App\Models\InternshipProgram;
use App\Models\InternshipTransfer;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Internship\InternshipTransferService;
use App\Services\Navigation\NavigationCountsService;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

use function trim;

/**
 * Internship transfer & mutation workflow:
 * - Mahasiswa: submits transfer requests (POST store) from Logbook page; blocked from monitoring inbox.
 * - Super Admin: reviews requests (approve/reject) OR performs direct placement transfer within campus scope.
 * - Tim Beasiswa & Tim Akademik: read-only monitoring within scope.
 * - Kepala Kampus & Mentor Magang: forbidden from monitoring/managing transfers.
 */
class InternshipTransferController extends Controller {
    public function index(Request $request): Response {
        /** @var User $actor */
        $actor = $request->user();
        abort_if(
            $actor->isStudent() || $actor->isOrganizationChair() || $actor->isInternshipPic() || $actor->isCampusHead(),
            403,
            'Peran Anda tidak memiliki akses ke halaman monitoring pemindahan magang.',
        );

        $statusFilter = trim((string) $request->query('status', ''));

        $baseQuery = InternshipTransfer::query()->forUser($actor);

        $rawCounts = (clone $baseQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingCount = (int) ($rawCounts[InternshipTransferStatus::Pending->value] ?? 0);
        $approvedCount = (int) ($rawCounts[InternshipTransferStatus::Approved->value] ?? 0);
        $rejectedCount = (int) ($rawCounts[InternshipTransferStatus::Rejected->value] ?? 0);

        $transfers = (clone $baseQuery)
            ->with([
                'student.user',
                'student.campus',
                'assignment.pic',
                'fromProgram.partner',
                'toProgram.partner',
                'fromMentor',
                'toMentor',
                'requestedBy',
                'decidedBy',
            ])
            ->when(
                $statusFilter !== '' && $statusFilter !== 'all',
                static fn (Builder $q): Builder => $q->where('status', $statusFilter),
            )
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(static function (InternshipTransfer $t) use ($actor): array {
                $assignment = $t->assignment;
                $student = $t->student;
                $fromProgram = $t->fromProgram;
                $toProgram = $t->toProgram;
                $fromMentor = $t->fromMentor;
                $toMentor = $t->toMentor;
                $requestedBy = $t->requestedBy;
                $decidedBy = $t->decidedBy;

                $isAdminDecider = $actor->isSuperAdmin();

                $fromProgramName = $fromProgram !== null ? $fromProgram->name : '—';
                $fromPartnerName = $fromProgram !== null && $fromProgram->partner !== null
                    ? $fromProgram->partner->name
                    : '—';
                $fromMentorName = $fromMentor !== null ? $fromMentor->name : '—';

                return [
                    'id' => $t->id,
                    'internship_assignment_id' => $t->internship_assignment_id,
                    'student_name' => $student !== null && $student->user !== null ? $student->user->name : '—',
                    'student_nim' => $student !== null ? $student->nim : '—',
                    'campus_name' => $student !== null && $student->campus !== null ? $student->campus->name : '—',
                    'from_program_name' => $fromProgramName,
                    'from_partner_name' => $fromPartnerName,
                    'to_program_name' => $toProgram !== null ? $toProgram->name : $fromProgramName,
                    'to_partner_name' => $toProgram !== null && $toProgram->partner !== null
                        ? $toProgram->partner->name
                        : $fromPartnerName,
                    'from_mentor_id' => $t->from_mentor_user_id,
                    'from_mentor_name' => $fromMentorName,
                    'to_mentor_id' => $t->to_mentor_user_id,
                    'to_mentor_name' => $toMentor !== null ? $toMentor->name : $fromMentorName,
                    'effective_date' => $t->effective_date->toDateString(),
                    'effective_date_display' => DateTimeFormat::displayDate($t->effective_date),
                    'reason' => $t->reason,
                    'status' => $t->status->value,
                    'status_label' => $t->status->label(),
                    'status_color' => $t->status->color(),
                    'requested_by_name' => $requestedBy !== null ? $requestedBy->name : '—',
                    'created_at_display' => $t->created_at !== null ? DateTimeFormat::display($t->created_at) : '—',
                    'decided_by_name' => $decidedBy !== null ? $decidedBy->name : null,
                    'decided_at_display' => $t->decided_at !== null ? DateTimeFormat::display($t->decided_at) : null,
                    'decision_notes' => $t->decision_notes,
                    'can_decide' => $isAdminDecider && $t->status === InternshipTransferStatus::Pending,
                ];
            })
            ->values()
            ->all();

        $canManage = $actor->isSuperAdmin();
        $assignmentOptions = [];
        $programOptions = [];
        $mentorOptions = [];

        if ($canManage) {
            $assignmentOptions = InternshipAssignment::query()
                ->with(['student.user', 'program.partner', 'activeMentorMember'])
                ->forUser($actor)
                ->orderByDesc('starts_at')
                ->get()
                ->map(static function (InternshipAssignment $a): array {
                    $student = $a->student;
                    $program = $a->program;
                    $studentNim = $student !== null ? $student->nim : '—';
                    $studentName = $student !== null && $student->user !== null ? $student->user->name : 'Mahasiswa';
                    $partnerName = $program !== null && $program->partner !== null ? $program->partner->name : 'Mitra';

                    return [
                        'value' => $a->id,
                        'label' => "$studentNim — $studentName ($partnerName)",
                        'current_program_id' => $a->internship_program_id,
                        'current_mentor_user_id' => $a->activeMentorMember !== null ? $a->activeMentorMember->user_id : null,
                    ];
                })
                ->all();

            $programOptions = InternshipProgram::query()
                ->with('partner')
                ->orderByDesc('starts_at')
                ->get(['id', 'internship_partner_id', 'name'])
                ->map(static fn (InternshipProgram $p): array => [
                    'value' => $p->id,
                    'label' => $p->name . ($p->partner !== null ? " — {$p->partner->name}" : ''),
                ])
                ->all();

            $campusId = $actor->campus_id;
            $mentorOptions = User::query()
                ->with('internshipPartner')
                ->where('role', UserRole::InternshipPic)
                ->where('is_active', true)
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->where(static function (Builder $inner) use ($campusId): void {
                    $inner->whereNull('campus_id')->orWhere('campus_id', $campusId);
                }))
                ->orderBy('name')
                ->get(['id', 'name', 'internship_partner_id'])
                ->map(static fn (User $u): array => [
                    'value' => $u->id,
                    'label' => $u->internshipPartner !== null
                        ? "$u->name ({$u->internshipPartner->name})"
                        : $u->name,
                ])
                ->all();
        }

        return Inertia::render('internship-transfers/Index', [
            'transfers' => $transfers,
            'statusFilter' => $statusFilter,
            'statusOptions' => InternshipTransferStatus::options(),
            'canManage' => $canManage,
            'counts' => [
                'all' => $pendingCount + $approvedCount + $rejectedCount,
                'pending' => $pendingCount,
                'approved' => $approvedCount,
                'rejected' => $rejectedCount,
            ],
            'assignmentOptions' => $assignmentOptions,
            'programOptions' => $programOptions,
            'mentorOptions' => $mentorOptions,
        ]);
    }

    public function store(Request $request, InternshipTransferService $service): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->isStudent() || $actor->isSuperAdmin(),
            403,
            'Hanya Mahasiswa atau Super Admin yang dapat mengajukan atau memproses pemindahan magang.',
        );

        $validated = $request->validate([
            'internship_assignment_id' => ['required', 'integer', 'exists:internship_assignments,id'],
            'to_internship_program_id' => ['nullable', 'integer', 'exists:internship_programs,id'],
            'to_mentor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var InternshipAssignment $assignment */
        $assignment = InternshipAssignment::query()
            ->with(['student.user', 'activeMentorMember', 'program.partner'])
            ->findOrFail((int) $validated['internship_assignment_id']);

        if ($actor->isSuperAdmin()) {
            abort_if(
                $actor->campus_id !== null && $assignment->student?->campus_id !== $actor->campus_id,
                403,
                'Penempatan magang ini berada di luar cakupan kampus Anda.',
            );

            $service->createDirectTransfer($assignment, $actor, [
                'to_internship_program_id' => isset($validated['to_internship_program_id'])
                    ? (int) $validated['to_internship_program_id']
                    : null,
                'to_mentor_user_id' => isset($validated['to_mentor_user_id'])
                    ? (int) $validated['to_mentor_user_id']
                    : null,
                'effective_date' => (string) $validated['effective_date'],
                'reason' => (string) $validated['reason'],
                'decision_notes' => $validated['decision_notes'] ?? null,
            ]);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => 'Pemindahan magang mahasiswa berhasil disimpan & diterapkan.',
            ]);

            return back();
        }

        // Student request flow
        abort_unless(
            $assignment->student !== null && $assignment->student->user_id === $actor->id,
            403,
            'Penempatan magang ini bukan milik Anda.',
        );

        InternshipAssignment::assertAcceptsSubmissions($assignment);

        if (InternshipTransfer::query()->where('internship_assignment_id', $assignment->id)->pending()->exists()) {
            throw ValidationException::withMessages([
                'reason' => 'Masih terdapat pengajuan pindah magang yang menunggu persetujuan admin untuk penempatan ini.',
            ]);
        }

        $toProgramId = isset($validated['to_internship_program_id'])
            ? (int) $validated['to_internship_program_id']
            : $assignment->internship_program_id;

        if ($toProgramId === $assignment->internship_program_id) {
            throw ValidationException::withMessages([
                'to_internship_program_id' => 'Pilih program/mitra tujuan yang berbeda dari posisi Anda saat ini.',
            ]);
        }

        $transfer = InternshipTransfer::create([
            'internship_assignment_id' => $assignment->id,
            'student_id' => $assignment->student_id,
            'from_internship_program_id' => $assignment->internship_program_id,
            'to_internship_program_id' => $toProgramId,
            'from_mentor_user_id' => $assignment->activeMentorMember?->user_id,
            'to_mentor_user_id' => $assignment->activeMentorMember?->user_id,
            'effective_date' => (string) $validated['effective_date'],
            'reason' => (string) $validated['reason'],
            'status' => InternshipTransferStatus::Pending,
            'requested_by' => $actor->id,
        ]);

        $fromLabel = $assignment->program !== null
            ? $assignment->program->name . ($assignment->program->partner !== null ? " ({$assignment->program->partner->name})" : '')
            : '—';
        $toProgram = InternshipProgram::query()->with('partner')->find($toProgramId);
        $toLabel = $toProgram !== null
            ? $toProgram->name . ($toProgram->partner !== null ? " ({$toProgram->partner->name})" : '')
            : '—';

        AuditLogger::record(
            'internship_transfer.requested',
            "$actor->name mengajukan pindah magang dari $fromLabel ke $toLabel.",
            $transfer,
            $actor,
        );

        $studentCampusId = $assignment->student?->campus_id;
        $admins = User::query()
            ->where('role', UserRole::SuperAdmin)
            ->where('is_active', true)
            ->when(
                $studentCampusId !== null,
                static fn (Builder $q): Builder => $q->where(static function (Builder $inner) use ($studentCampusId): void {
                    $inner->whereNull('campus_id')->orWhere('campus_id', $studentCampusId);
                }),
            )
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new MonevNotification(
                'Pengajuan Pindah Magang Baru',
                "$actor->name mengajukan pemindahan magang ke $toLabel.",
                'info',
                '/internship-transfers',
            ));
            foreach ($admins as $admin) {
                NavigationCountsService::forgetForUser($admin->id);
            }
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan pindah magang berhasil dikirim ke Super Admin.',
        ]);

        return back();
    }

    public function decide(
        Request $request,
        InternshipTransfer $internshipTransfer,
        InternshipTransferService $service,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isSuperAdmin(), 403);

        $internshipTransfer->loadMissing(['assignment', 'student.user']);
        abort_if(
            $actor->campus_id !== null && $internshipTransfer->student?->campus_id !== $actor->campus_id,
            403,
            'Pengajuan pemindahan ini berada di luar cakupan kampus Anda.',
        );

        $validated = $request->validate([
            'decision' => ['required', Rule::in([
                InternshipTransferStatus::Approved->value,
                InternshipTransferStatus::Rejected->value,
            ])],
            'decision_notes' => ['nullable', 'string', 'max:2000'],
            'to_mentor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'effective_date' => ['nullable', 'date'],
        ]);

        $newStatus = InternshipTransferStatus::from((string) $validated['decision']);
        $notes = $validated['decision_notes'] ?? null;

        if ($newStatus === InternshipTransferStatus::Rejected) {
            if ($internshipTransfer->status !== InternshipTransferStatus::Pending) {
                throw ValidationException::withMessages([
                    'decision' => 'Hanya pengajuan berstatus Menunggu Persetujuan yang dapat ditolak.',
                ]);
            }
            if (trim((string) $notes) === '') {
                throw ValidationException::withMessages([
                    'decision_notes' => 'Catatan penolakan wajib diisi agar mahasiswa mengetahui alasannya.',
                ]);
            }

            $internshipTransfer->update([
                'status' => InternshipTransferStatus::Rejected,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_notes' => $notes,
            ]);

            AuditLogger::record(
                'internship_transfer.rejected',
                "Super Admin menolak pengajuan pindah magang #$internshipTransfer->id.",
                $internshipTransfer,
                $actor,
            );

            $studentUser = $internshipTransfer->student !== null ? $internshipTransfer->student->user : null;
            if ($studentUser instanceof User) {
                $studentUser->notify(new MonevNotification(
                    'Pengajuan Pindah Magang Ditolak',
                    "Pengajuan pindah magang Anda ditolak: $notes",
                    'warning',
                    '/internship-logs',
                ));
            }

            NavigationCountsService::forgetForUser($actor->id);
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajuan pindah magang ditolak.']);

            return back();
        }

        $overrideMentorId = isset($validated['to_mentor_user_id'])
            ? (int) $validated['to_mentor_user_id']
            : null;
        $overrideDate = isset($validated['effective_date']) && $validated['effective_date'] !== ''
            ? (string) $validated['effective_date']
            : null;

        $service->applyApprovedTransfer($internshipTransfer, $actor, $overrideMentorId, $overrideDate, $notes);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengajuan pindah magang disetujui & posisi mahasiswa diperbarui.',
        ]);

        return back();
    }
}
