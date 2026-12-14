<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\InternshipMemberRole;
use App\Enums\InternshipTransferStatus;
use App\Enums\MonthlyEvaluationStatus;
use App\Models\Campus;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\InternshipProgram;
use App\Models\InternshipTransfer;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InternshipTransferAndStudentViewTest extends TestCase {
    use RefreshDatabase;

    public function test_student_cannot_access_assignments_or_monthly_evaluations_and_sees_active_placement_on_logbook(): void {
        $campus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $mentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
        ]);
        $period = EvaluationPeriod::factory()->create();
        $program = InternshipProgram::factory()->create();

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'internship_program_id' => $program->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $period->id,
        ]);

        InternshipAssignmentMember::create([
            'internship_assignment_id' => $assignment->id,
            'user_id' => $mentor->id,
            'member_role' => InternshipMemberRole::Mentor->value,
            'assigned_from' => Carbon::today(),
            'is_active' => true,
            'assigned_by' => $pic->id,
        ]);

        $evaluation = InternshipMonthlyEvaluation::create([
            'internship_assignment_id' => $assignment->id,
            'evaluator_id' => $pic->id,
            'evaluation_month' => Carbon::today()->startOfMonth(),
            'total_score' => 88.50,
            'narrative_notes' => 'Evaluasi bulanan baik.',
            'status' => MonthlyEvaluationStatus::Draft,
            'criteria_snapshot' => [],
        ]);

        $this->actingAs($studentUser)
            ->get(route('internship-assignments.index'))
            ->assertForbidden();

        $this->actingAs($studentUser)
            ->get(route('internship-evaluations.index'))
            ->assertForbidden();

        $this->actingAs($studentUser)
            ->get(route('internship-evaluations.show', $evaluation->id))
            ->assertForbidden();

        $this->actingAs($studentUser)
            ->get(route('internship-logs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('internship-logs/Index')
                ->has('activePlacements', 1)
                ->where('activePlacements.0.id', $assignment->id)
                ->where('activePlacements.0.mentor_name', $mentor->name)
                ->where('activePlacements.0.pic_name', $pic->name)
                ->where('activePlacements.0.program_name', $program->name)
                ->has('programOptions'),
            );
    }

    public function test_student_can_request_transfer_and_admin_can_approve_with_mentor_transition_and_preserved_log_history(): void {
        $campus = Campus::factory()->create();
        $otherCampus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $otherSuperAdmin = User::factory()->superAdmin()->create(['campus_id' => $otherCampus->id]);
        $campusHead = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $oldMentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $newMentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
        ]);
        $period = EvaluationPeriod::factory()->create();
        $programFrom = InternshipProgram::factory()->create();
        $programTo = InternshipProgram::factory()->create();

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'internship_program_id' => $programFrom->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $period->id,
        ]);

        $oldMember = InternshipAssignmentMember::create([
            'internship_assignment_id' => $assignment->id,
            'user_id' => $oldMentor->id,
            'member_role' => InternshipMemberRole::Mentor->value,
            'assigned_from' => Carbon::today()->subMonth(),
            'is_active' => true,
            'assigned_by' => $pic->id,
        ]);

        $historicalLog = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignment->id,
        ]);

        // No-op transfer (same program) is rejected
        $this->actingAs($studentUser)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programFrom->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Ingin mencoba pindah namun masih program yang sama.',
            ])
            ->assertSessionHasErrors('to_internship_program_id');

        // Valid transfer request
        $this->actingAs($studentUser)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programTo->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Penyesuaian kompetensi ke program dan mitra baru.',
            ])
            ->assertRedirect();

        /** @var InternshipTransfer $transfer */
        $transfer = InternshipTransfer::query()->firstOrFail();
        $this->assertSame(InternshipTransferStatus::Pending, $transfer->status);
        $this->assertSame($programFrom->id, $transfer->from_internship_program_id);
        $this->assertSame($programTo->id, $transfer->to_internship_program_id);

        // Duplicate pending transfer for same assignment is blocked
        $this->actingAs($studentUser)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programTo->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Pengajuan kedua saat pengajuan pertama masih pending.',
            ])
            ->assertSessionHasErrors('reason');

        // Mentor, CampusHead, and other-campus SuperAdmin cannot decide
        $this->actingAs($pic)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Approved->value,
            ])
            ->assertForbidden();

        $this->actingAs($campusHead)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Approved->value,
            ])
            ->assertForbidden();

        $this->actingAs($otherSuperAdmin)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Approved->value,
            ])
            ->assertForbidden();

        // Rejecting without decision_notes fails validation
        $this->actingAs($superAdmin)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Rejected->value,
                'decision_notes' => '',
            ])
            ->assertSessionHasErrors('decision_notes');

        // SuperAdmin approves with new mentor
        $this->actingAs($superAdmin)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Approved->value,
                'to_mentor_user_id' => $newMentor->id,
                'decision_notes' => 'Disetujui sesuai kebutuhan proyek.',
            ])
            ->assertRedirect();

        $transfer->refresh();
        $assignment->refresh();
        $oldMember->refresh();
        $historicalLog->refresh();

        $this->assertSame(InternshipTransferStatus::Approved, $transfer->status);
        $this->assertSame($superAdmin->id, $transfer->decided_by);
        $this->assertSame($programTo->id, $assignment->internship_program_id);
        $this->assertFalse($oldMember->is_active);
        $this->assertDatabaseHas('internship_assignment_members', [
            'internship_assignment_id' => $assignment->id,
            'user_id' => $newMentor->id,
            'is_active' => true,
        ]);
        $this->assertSame($assignment->id, $historicalLog->internship_assignment_id);
    }

    public function test_admin_can_reject_student_transfer_request_with_notes(): void {
        $campus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $campusHead = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
        ]);
        $programFrom = InternshipProgram::factory()->create();
        $programTo = InternshipProgram::factory()->create();

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'internship_program_id' => $programFrom->id,
            'pic_user_id' => $pic->id,
        ]);

        $this->actingAs($studentUser)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programTo->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Ingin mencoba pengalaman di unit mitra baru.',
            ])
            ->assertRedirect();

        /** @var InternshipTransfer $transfer */
        $transfer = InternshipTransfer::query()->firstOrFail();

        $this->actingAs($pic)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Rejected->value,
                'decision_notes' => 'Ditolak oleh mentor.',
            ])
            ->assertForbidden();

        $this->actingAs($campusHead)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Rejected->value,
                'decision_notes' => 'Ditolak oleh kepala kampus.',
            ])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post(route('internship-transfers.decide', $transfer->id), [
                'decision' => InternshipTransferStatus::Rejected->value,
                'decision_notes' => 'Kuota mitra tujuan periode ini sudah penuh.',
            ])
            ->assertRedirect();

        $transfer->refresh();
        $assignment->refresh();

        $this->assertSame(InternshipTransferStatus::Rejected, $transfer->status);
        $this->assertSame('Kuota mitra tujuan periode ini sudah penuh.', $transfer->decision_notes);
        $this->assertSame($programFrom->id, $assignment->internship_program_id);
    }

    public function test_admin_can_perform_direct_transfer_and_monitoring_roles_can_view_transfers(): void {
        $campus = Campus::factory()->create();
        $otherCampus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $mentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $otherSuperAdmin = User::factory()->superAdmin()->create(['campus_id' => $otherCampus->id]);
        $campusHead = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $scholarshipStaff = User::factory()->scholarshipStaff()->create();
        $academicStaff = User::factory()->academicStaff()->create();
        $orgChair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);

        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
        ]);

        $programFrom = InternshipProgram::factory()->create();
        $programTo = InternshipProgram::factory()->create();
        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'internship_program_id' => $programFrom->id,
            'pic_user_id' => $pic->id,
        ]);

        // Mentor, CampusHead, and other-campus SuperAdmin cannot execute direct transfer
        $this->actingAs($pic)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programTo->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Percobaan mutasi oleh mentor.',
            ])
            ->assertForbidden();

        $this->actingAs($campusHead)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programTo->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Percobaan mutasi oleh kepala kampus.',
            ])
            ->assertForbidden();

        $this->actingAs($otherSuperAdmin)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programTo->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Percobaan mutasi lintas kampus.',
            ])
            ->assertForbidden();

        // SuperAdmin creates direct transfer -> immediately Approved & applied
        $this->actingAs($superAdmin)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $programTo->id,
                'to_mentor_user_id' => $mentor->id,
                'effective_date' => Carbon::today()->toDateString(),
                'reason' => 'Rotasi penempatan sesuai kebutuhan mitra.',
            ])
            ->assertRedirect();

        $assignment->refresh();
        $this->assertSame($programTo->id, $assignment->internship_program_id);
        $this->assertDatabaseHas('internship_transfers', [
            'internship_assignment_id' => $assignment->id,
            'status' => InternshipTransferStatus::Approved->value,
            'to_internship_program_id' => $programTo->id,
            'to_mentor_user_id' => $mentor->id,
        ]);

        // Monitoring roles (SuperAdmin, Tim Beasiswa, Tim Akademik) can access /internship-transfers
        foreach ([$superAdmin, $scholarshipStaff, $academicStaff] as $monitoringUser) {
            $this->actingAs($monitoringUser)
                ->get(route('internship-transfers.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->component('internship-transfers/Index')
                    ->has('transfers', 1),
                );
        }

        // Student, OrganizationChair, CampusHead, and Mentor roles are forbidden from monitoring index
        foreach ([$studentUser, $orgChair, $campusHead, $pic, $mentor] as $blockedUser) {
            $this->actingAs($blockedUser)
                ->get(route('internship-transfers.index'))
                ->assertForbidden();
        }
    }
}
