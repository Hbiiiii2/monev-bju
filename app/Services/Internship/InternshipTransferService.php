<?php

declare(strict_types=1);

namespace App\Services\Internship;

use App\Enums\InternshipMemberRole;
use App\Enums\InternshipTransferStatus;
use App\Enums\UserRole;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\InternshipTransfer;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Navigation\NavigationCountsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use function array_filter;
use function array_unique;

/**
 * Orchestrates approved and PIC-initiated internship placement transfers
 * (program/partner and mentor reassignment) while preserving logbook history.
 */
final class InternshipTransferService {
    /**
     * @throws ValidationException
     */
    public function applyApprovedTransfer(
        InternshipTransfer $transfer,
        User $actor,
        ?int $overrideMentorId = null,
        ?string $overrideEffectiveDate = null,
        ?string $decisionNotes = null,
    ): InternshipTransfer {
        if ($transfer->status !== InternshipTransferStatus::Pending) {
            throw ValidationException::withMessages([
                'decision' => 'Hanya pengajuan perpindahan berstatus Menunggu Persetujuan yang dapat diproses.',
            ]);
        }

        $transfer->loadMissing(['assignment.activeMentorMember', 'student.user']);
        $assignment = $transfer->assignment;
        if (!$assignment instanceof InternshipAssignment) {
            throw ValidationException::withMessages([
                'decision' => 'Penempatan magang terkait tidak ditemukan.',
            ]);
        }

        $targetProgramId = $transfer->to_internship_program_id ?? $assignment->internship_program_id;
        $targetMentorId = $overrideMentorId ?? $transfer->to_mentor_user_id ?? $transfer->from_mentor_user_id;
        $effectiveDate = $overrideEffectiveDate ?? $transfer->effective_date->toDateString();

        $this->assertHasActualChange(
            $assignment->internship_program_id,
            $transfer->from_mentor_user_id,
            $targetProgramId,
            $targetMentorId,
        );

        DB::transaction(static function () use (
            $transfer,
            $assignment,
            $targetProgramId,
            $targetMentorId,
            $effectiveDate,
            $actor,
            $decisionNotes,
        ): void {
            $assignment->update([
                'internship_program_id' => $targetProgramId,
            ]);

            self::syncMentorTransition($assignment, $targetMentorId, $effectiveDate, $actor);

            $transfer->update([
                'to_internship_program_id' => $targetProgramId,
                'to_mentor_user_id' => $targetMentorId,
                'effective_date' => $effectiveDate,
                'status' => InternshipTransferStatus::Approved,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_notes' => $decisionNotes,
            ]);
        });

        $this->recordAndNotifyTransfer($transfer->refresh(), $actor);

        return $transfer->refresh();
    }

    /**
     * @param  array{to_internship_program_id?: int|null, to_mentor_user_id?: int|null, effective_date: string, reason: string, decision_notes?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function createDirectTransfer(
        InternshipAssignment $assignment,
        User $actor,
        array $data,
    ): InternshipTransfer {
        $assignment->loadMissing(['activeMentorMember', 'student.user']);

        $fromProgramId = $assignment->internship_program_id;
        $fromMentorId = $assignment->activeMentorMember?->user_id;

        $toProgramId = $data['to_internship_program_id'] ?? $fromProgramId;
        $toMentorId = $data['to_mentor_user_id'] ?? $fromMentorId;
        $effectiveDate = $data['effective_date'];

        $this->assertHasActualChange(
            $fromProgramId,
            $fromMentorId,
            $toProgramId,
            $toMentorId,
        );

        /** @var InternshipTransfer $transfer */
        $transfer = DB::transaction(static function () use (
            $assignment,
            $fromProgramId,
            $toProgramId,
            $fromMentorId,
            $toMentorId,
            $effectiveDate,
            $actor,
            $data,
        ): InternshipTransfer {
            $assignment->update([
                'internship_program_id' => $toProgramId,
            ]);

            self::syncMentorTransition($assignment, $toMentorId, $effectiveDate, $actor);

            return InternshipTransfer::create([
                'internship_assignment_id' => $assignment->id,
                'student_id' => $assignment->student_id,
                'from_internship_program_id' => $fromProgramId,
                'to_internship_program_id' => $toProgramId,
                'from_mentor_user_id' => $fromMentorId,
                'to_mentor_user_id' => $toMentorId,
                'effective_date' => $effectiveDate,
                'reason' => $data['reason'],
                'status' => InternshipTransferStatus::Approved,
                'requested_by' => $actor->id,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_notes' => $data['decision_notes'] ?? 'Pemindahan langsung oleh Super Admin.',
            ]);
        });

        $this->recordAndNotifyTransfer($transfer, $actor);

        return $transfer->refresh();
    }

    private static function syncMentorTransition(
        InternshipAssignment $assignment,
        ?int $targetMentorId,
        string $effectiveDate,
        User $actor,
    ): void {
        $currentMentor = $assignment->activeMentorMember()->first();
        if ($currentMentor instanceof InternshipAssignmentMember && $currentMentor->user_id === $targetMentorId) {
            return;
        }

        if ($currentMentor instanceof InternshipAssignmentMember) {
            $currentMentor->update([
                'is_active' => false,
                'assigned_until' => $effectiveDate,
            ]);
        }

        if ($targetMentorId !== null) {
            InternshipAssignmentMember::create([
                'internship_assignment_id' => $assignment->id,
                'user_id' => $targetMentorId,
                'member_role' => InternshipMemberRole::Mentor,
                'assigned_from' => $effectiveDate,
                'is_active' => true,
                'assigned_by' => $actor->id,
                'notes' => 'Mutasi pembimbing magang.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function assertHasActualChange(
        int $fromProgramId,
        ?int $fromMentorId,
        int $toProgramId,
        ?int $toMentorId,
    ): void {
        if (
            $fromProgramId === $toProgramId
            && $fromMentorId === $toMentorId
        ) {
            throw ValidationException::withMessages([
                'to_internship_program_id' => 'Pilih program/mitra atau mentor tujuan yang berbeda dari posisi saat ini.',
            ]);
        }
    }

    private function recordAndNotifyTransfer(InternshipTransfer $transfer, User $actor): void {
        $transfer->loadMissing(['fromProgram.partner', 'toProgram.partner']);

        $student = $transfer->student;
        $studentName = $student !== null && $student->user !== null
            ? $student->user->name
            : ($student !== null ? $student->nim : "#$transfer->student_id");

        $fromLabel = $transfer->fromProgram !== null
            ? $transfer->fromProgram->name . ($transfer->fromProgram->partner !== null ? " ({$transfer->fromProgram->partner->name})" : '')
            : '—';
        $toLabel = $transfer->toProgram !== null
            ? $transfer->toProgram->name . ($transfer->toProgram->partner !== null ? " ({$transfer->toProgram->partner->name})" : '')
            : $fromLabel;

        AuditLogger::record(
            'internship.transferred',
            "Pemindahan magang $studentName: $fromLabel -> $toLabel (efektif {$transfer->effective_date->toDateString()}).",
            $transfer,
            $actor,
            [
                'internship_assignment_id' => $transfer->internship_assignment_id,
                'from_program_id' => $transfer->from_internship_program_id,
                'to_program_id' => $transfer->to_internship_program_id,
            ],
        );

        $studentUser = $student !== null ? $student->user : null;
        if ($studentUser instanceof User) {
            $studentUser->notify(new MonevNotification(
                'Pemindahan Magang Disetujui',
                "Posisi magang Anda dipindahkan ke $toLabel efektif {$transfer->effective_date->toDateString()}.",
                'success',
                '/internship-logs',
            ));
            NavigationCountsService::forgetForUser($studentUser->id);
        }

        $partnerIds = array_unique(array_filter([
            $transfer->fromProgram?->internship_partner_id,
            $transfer->toProgram?->internship_partner_id,
        ]));
        $unitMentorIds = $partnerIds !== []
            ? User::query()
                ->where('role', UserRole::InternshipPic)
                ->where('is_active', true)
                ->whereIn('internship_partner_id', $partnerIds)
                ->pluck('id')
                ->all()
            : [];

        $mentorIds = array_unique(array_filter([
            $transfer->from_mentor_user_id,
            $transfer->to_mentor_user_id,
            ...$unitMentorIds,
        ]));

        foreach ($mentorIds as $mentorId) {
            $mentor = User::find($mentorId);
            if ($mentor instanceof User && $mentor->id !== $actor->id) {
                $mentor->notify(new MonevNotification(
                    'Mutasi Peserta Magang',
                    "$studentName dipindahkan dari $fromLabel ke $toLabel.",
                    'info',
                    '/internship-logs',
                ));
                NavigationCountsService::forgetForUser($mentor->id);
            }
        }

        NavigationCountsService::forgetForUser($actor->id);
    }
}
