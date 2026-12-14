<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\InternshipProgramStatus;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\EvidenceAttachment;
use App\Models\InternshipAssignment;
use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationIsolationTest extends TestCase {
    use RefreshDatabase;

    public function test_student_cannot_access_other_student_contribution_or_logbook_or_evidence(): void {
        Storage::fake('local');

        $campus = Campus::factory()->create();
        $studentAUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $studentA = Student::factory()->create(['user_id' => $studentAUser->id, 'campus_id' => $campus->id]);

        $studentBUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $studentB = Student::factory()->create(['user_id' => $studentBUser->id, 'campus_id' => $campus->id]);

        $period = EvaluationPeriod::factory()->create();
        $cat = ContributionCategory::factory()->create();

        $file = UploadedFile::fake()->create('sertifikat.pdf', 50, 'application/pdf');
        $storedPath = $file->store('evidences/contributions/test', 'local');

        $otherActivity = ContributionActivity::factory()->create([
            'student_id' => $studentB->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
        ]);
        EvidenceAttachment::create([
            'attachable_type' => ContributionActivity::class,
            'attachable_id' => $otherActivity->id,
            'file_path' => $storedPath,
            'file_name' => 'sertifikat.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'position' => 1,
        ]);

        // Cross-student access to contribution detail and private evidence is blocked
        $this->actingAs($studentAUser)
            ->get(route('contributions.show', $otherActivity->id))
            ->assertNotFound();

        $this->actingAs($studentAUser)
            ->get(route('evidences.contributions.download', $otherActivity->id))
            ->assertForbidden();

        // Owner CAN download private evidence
        $this->actingAs($studentBUser)
            ->get(route('evidences.contributions.download', $otherActivity->id))
            ->assertOk();

        // Student cannot self-approve own contribution
        $ownActivity = ContributionActivity::factory()->create([
            'student_id' => $studentA->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        $this->actingAs($studentAUser)
            ->post(route('contributions.review', $ownActivity->id), [
                'decision' => 'approved',
            ])
            ->assertForbidden();
    }

    public function test_pic_cannot_review_contributions_or_access_unassigned_students(): void {
        $campus = Campus::factory()->create();
        $picA = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $picB = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);

        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();
        $cat = ContributionCategory::factory()->create();

        $activity = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        // PIC cannot view or review contributions
        $this->actingAs($picA)->get(route('contributions.index'))->assertForbidden();
        $this->actingAs($picA)->post(route('contributions.review', $activity->id), ['decision' => 'approved'])->assertForbidden();

        // Unassigned PIC cannot view or review student's logbook
        $assignmentB = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $picB->id,
            'evaluation_period_id' => $period->id,
        ]);
        $logB = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignmentB->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        $this->actingAs($picA)->get(route('internship-logs.show', $logB->id))->assertNotFound();
        $this->actingAs($picA)->post(route('internship-logs.review', $logB->id), ['decision' => 'approved'])->assertNotFound();
    }

    public function test_campus_head_is_scoped_away_from_internship_and_super_admin_routes(): void {
        $campusA = Campus::factory()->create();
        $campusB = Campus::factory()->create();

        $superAdmin = User::factory()->superAdmin()->create();
        $headA = User::factory()->campusHead()->create(['campus_id' => $campusA->id]);
        $studentA = Student::factory()->create(['campus_id' => $campusA->id]);
        $studentB = Student::factory()->create(['campus_id' => $campusB->id]);

        $assignmentA = InternshipAssignment::factory()->create(['student_id' => $studentA->id]);
        $logA = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignmentA->id,
            'status' => ApprovalStatus::Submitted,
        ]);
        $evalA = InternshipMonthlyEvaluation::factory()->create(['internship_assignment_id' => $assignmentA->id]);

        // CampusHead is blocked from internship domain and SuperAdmin-only administration routes
        $this->actingAs($headA)->get(route('internship-logs.show', $logA->id))->assertForbidden();
        $this->actingAs($headA)->post(route('internship-logs.review', $logA->id), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($headA)->get(route('internship-evaluations.index'))->assertForbidden();
        $this->actingAs($headA)->post(route('internship-evaluations.finalize', $evalA->id))->assertForbidden();
        $this->actingAs($headA)->get(route('internship-assignments.index'))->assertForbidden();
        $this->actingAs($headA)->get(route('internship-partners.index'))->assertForbidden();
        $this->actingAs($headA)->get(route('internship-programs.index'))->assertForbidden();
        $this->actingAs($headA)->get(route('internship-transfers.index'))->assertForbidden();
        $this->actingAs($headA)->get(route('users.index'))->assertForbidden();
        $this->actingAs($headA)->get(route('campuses.index'))->assertForbidden();
        $this->actingAs($headA)->get(route('logs.activity'))->assertForbidden();

        // CampusHead A cannot view Campus B student
        $this->actingAs($headA)->get(route('students.show', $studentB->id))->assertNotFound();

        // SuperAdmin can access system admin & read-only internship logs, but cannot review/grade
        $this->actingAs($superAdmin)->get(route('internship-logs.show', $logA->id))->assertOk();
        $this->actingAs($superAdmin)->get(route('users.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('campuses.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('logs.activity'))->assertOk();
        $this->actingAs($superAdmin)->post(route('internship-logs.review', $logA->id), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($superAdmin)->post(route('internship-evaluations.finalize', $evalA->id))->assertForbidden();
    }

    public function test_inactive_user_is_blocked_from_accessing_protected_routes(): void {
        $inactive = User::factory()->student()->inactive()->create();

        $this->actingAs($inactive)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_organization_chair_is_isolated_to_organization_domain(): void {
        $campus = Campus::factory()->create();
        $chair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);

        $this->actingAs($chair)->get(route('dashboard'))->assertOk();
        $this->actingAs($chair)->get(route('organization-approvals.index'))->assertOk();
        $this->actingAs($chair)->get(route('organizations.index'))->assertOk();

        $this->actingAs($chair)->get(route('users.index'))->assertForbidden();
        $this->actingAs($chair)->get(route('contributions.index'))->assertForbidden();
        $this->actingAs($chair)->get(route('internship-logs.index'))->assertForbidden();
    }

    public function test_super_admin_manages_internship_setup_while_only_assigned_mentor_grades_and_approves(): void {
        $campus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $mentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();

        // SuperAdmin creates Partner, Program, and Assignment with Mentor assigned
        $this->actingAs($superAdmin)
            ->post(route('internship-partners.store'), [
                'name' => 'PT Mitra Digital',
                'is_active' => true,
            ])
            ->assertRedirect();
        $partner = InternshipPartner::where('name', 'PT Mitra Digital')->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('internship-programs.store'), [
                'internship_partner_id' => $partner->id,
                'evaluation_period_id' => $period->id,
                'name' => 'Magang Batch 1',
                'starts_at' => now()->subWeek()->toDateString(),
                'ends_at' => now()->addMonths(3)->toDateString(),
                'status' => InternshipProgramStatus::Active->value,
            ])
            ->assertRedirect();
        $program = InternshipProgram::where('name', 'Magang Batch 1')->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('internship-assignments.store'), [
                'student_id' => $student->id,
                'internship_program_id' => $program->id,
                'evaluation_period_id' => $period->id,
                'mentor_user_id' => $mentor->id,
                'starts_at' => now()->subWeek()->toDateString(),
                'ends_at' => now()->addMonths(3)->toDateString(),
                'status' => InternshipAssignmentStatus::Active->value,
            ])
            ->assertRedirect();

        $assignment = InternshipAssignment::where('student_id', $student->id)->firstOrFail();
        $this->assertSame($mentor->id, $assignment->activeMentorMember?->user_id);

        $log = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignment->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        // Assigned Mentor can approve logbook & grade monthly evaluation
        $this->actingAs($mentor)
            ->post(route('internship-logs.review', $log->id), ['decision' => 'approved'])
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::Approved, $log->fresh()->status);

        $criterion = InternshipEvaluationCriterion::factory()->create(['weight' => 100.00]);
        $this->actingAs($mentor)
            ->post(route('internship-evaluations.store'), [
                'internship_assignment_id' => $assignment->id,
                'evaluation_month' => now()->format('Y-m'),
                'scores' => [$criterion->id => 90],
                'finalize_now' => true,
            ])
            ->assertRedirect();

        $eval = InternshipMonthlyEvaluation::where('internship_assignment_id', $assignment->id)->firstOrFail();
        $this->assertSame('90.00', (string) $eval->total_score);

        // SuperAdmin remains forbidden from reviewing logbooks or grading/amending monthly evaluations
        $this->actingAs($superAdmin)
            ->post(route('internship-evaluations.store'), [
                'internship_assignment_id' => $assignment->id,
                'evaluation_month' => now()->addMonth()->format('Y-m'),
                'scores' => [$criterion->id => 85],
            ])
            ->assertForbidden();
    }

    public function test_unit_bound_mentor_only_approves_and_grades_students_in_own_partner(): void {
        $campus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $partnerA = InternshipPartner::factory()->create(['name' => 'Unit Perusahaan A']);
        $partnerB = InternshipPartner::factory()->create(['name' => 'Unit Perusahaan B']);

        $mentorA = User::factory()->internshipPic()->create([
            'campus_id' => $campus->id,
            'internship_partner_id' => $partnerA->id,
        ]);
        $mentorB = User::factory()->internshipPic()->create([
            'campus_id' => $campus->id,
            'internship_partner_id' => $partnerB->id,
        ]);

        $programA = InternshipProgram::factory()->create(['internship_partner_id' => $partnerA->id]);
        $programB = InternshipProgram::factory()->create(['internship_partner_id' => $partnerB->id]);

        $studentUserA1 = User::factory()->student()->create(['campus_id' => $campus->id]);
        $studentA1 = Student::factory()->create(['user_id' => $studentUserA1->id, 'campus_id' => $campus->id]);
        $studentA2 = Student::factory()->create(['campus_id' => $campus->id]);
        $studentB = Student::factory()->create(['campus_id' => $campus->id]);

        $period = EvaluationPeriod::factory()->create();

        // SuperAdmin creates placements WITHOUT picking mentor_user_id explicitly; unit binding handles isolation
        $this->actingAs($superAdmin)
            ->post(route('internship-assignments.store'), [
                'student_id' => $studentA1->id,
                'internship_program_id' => $programA->id,
                'evaluation_period_id' => $period->id,
                'starts_at' => now()->subWeek()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'status' => InternshipAssignmentStatus::Active->value,
            ])
            ->assertRedirect();

        $this->actingAs($superAdmin)
            ->post(route('internship-assignments.store'), [
                'student_id' => $studentA2->id,
                'internship_program_id' => $programA->id,
                'evaluation_period_id' => $period->id,
                'starts_at' => now()->subWeek()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'status' => InternshipAssignmentStatus::Active->value,
            ])
            ->assertRedirect();

        $this->actingAs($superAdmin)
            ->post(route('internship-assignments.store'), [
                'student_id' => $studentB->id,
                'internship_program_id' => $programB->id,
                'evaluation_period_id' => $period->id,
                'starts_at' => now()->subWeek()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'status' => InternshipAssignmentStatus::Active->value,
            ])
            ->assertRedirect();

        $assignA1 = InternshipAssignment::where('student_id', $studentA1->id)->firstOrFail();
        $assignA2 = InternshipAssignment::where('student_id', $studentA2->id)->firstOrFail();
        $assignB = InternshipAssignment::where('student_id', $studentB->id)->firstOrFail();

        // Student A1 submits logbook -> unit mentorA receives notification
        $this->actingAs($studentUserA1)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignA1->id,
                'started_at' => now()->format('Y-m-d\TH:i'),
                'ended_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
                'title' => 'Produksi Konten Unit A',
                'work_description' => 'Membuat video profil unit mitra A.',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $this->assertSame(1, $mentorA->unreadNotifications()->count());
        $this->assertSame(0, $mentorB->unreadNotifications()->count());

        $logA1 = InternshipLog::where('internship_assignment_id', $assignA1->id)->firstOrFail();
        $logA2 = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignA2->id,
            'status' => ApprovalStatus::Submitted,
        ]);
        $logB = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignB->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        // Mentor A can approve students in Unit A, and is blocked from Unit B
        $this->actingAs($mentorA)->post(route('internship-logs.review', $logA1->id), ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($mentorA)->post(route('internship-logs.review', $logA2->id), ['decision' => 'approved'])->assertRedirect();
        $this->actingAs($mentorA)->post(route('internship-logs.review', $logB->id), ['decision' => 'approved'])->assertNotFound();

        $this->assertSame(ApprovalStatus::Approved, $logA1->fresh()->status);
        $this->assertSame(ApprovalStatus::Approved, $logA2->fresh()->status);
        $this->assertSame(ApprovalStatus::Submitted, $logB->fresh()->status);

        // Mentor A can grade Unit A students but is forbidden from grading Unit B
        $criterion = InternshipEvaluationCriterion::factory()->create(['weight' => 100.00]);
        $this->actingAs($mentorA)
            ->post(route('internship-evaluations.store'), [
                'internship_assignment_id' => $assignA2->id,
                'evaluation_month' => now()->format('Y-m'),
                'scores' => [$criterion->id => 88],
                'finalize_now' => true,
            ])
            ->assertRedirect();

        $this->actingAs($mentorA)
            ->post(route('internship-evaluations.store'), [
                'internship_assignment_id' => $assignB->id,
                'evaluation_month' => now()->format('Y-m'),
                'scores' => [$criterion->id => 88],
            ])
            ->assertForbidden();

        // Mentor B can approve Unit B and is blocked from Unit A
        $this->actingAs($mentorB)->post(route('internship-logs.review', $logB->id), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame(ApprovalStatus::Approved, $logB->fresh()->status);
    }
}
