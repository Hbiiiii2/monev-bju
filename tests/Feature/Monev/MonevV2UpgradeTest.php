<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\AcademicReviewStatus;
use App\Enums\AppealStatus;
use App\Enums\ApprovalStatus;
use App\Enums\ChairApprovalStatus;
use App\Enums\ComplianceStatus;
use App\Enums\ContributionFormType;
use App\Enums\EvaluationReadinessStatus;
use App\Enums\EvaluationRecommendation;
use App\Enums\InternshipMemberRole;
use App\Enums\MonthlyEvaluationStatus;
use App\Enums\OrganizationType;
use App\Enums\RecipientStatus;
use App\Enums\ScholarshipDecision;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\AchievementLevel;
use App\Models\AchievementType;
use App\Models\Campus;
use App\Models\ContributionAchievement;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\InternshipEvaluationAmendment;
use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipEvaluationDetail;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\Organization;
use App\Models\OrganizationAppointment;
use App\Models\OrganizationPortfolioEvent;
use App\Models\PerformanceSummary;
use App\Models\Scholarship;
use App\Models\ScholarshipAppeal;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Services\Evaluation\EvaluationEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonevV2UpgradeTest extends TestCase {
    use RefreshDatabase;

    public function test_scholarship_staff_and_internship_pic_role_isolation(): void {
        $campus = Campus::factory()->create();
        $scholarshipStaff = User::factory()->scholarshipStaff()->create(['campus_id' => $campus->id]);
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $otherPic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);

        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $pic->id,
        ]);

        InternshipAssignmentMember::create([
            'internship_assignment_id' => $assignment->id,
            'user_id' => $pic->id,
            'member_role' => InternshipMemberRole::Pic,
            'assigned_from' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        $log = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignment->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        // Scholarship staff can access operational endpoints but cannot manage users or finalize evaluations
        $this->actingAs($scholarshipStaff)->get(route('dashboard'))->assertOk();
        $this->actingAs($scholarshipStaff)->get(route('contributions.index'))->assertOk();
        $this->actingAs($scholarshipStaff)->get(route('scholarship-recipients.index'))->assertOk();
        $this->actingAs($scholarshipStaff)->get(route('appeals.index'))->assertOk();
        $this->actingAs($scholarshipStaff)->get(route('users.index'))->assertForbidden();

        // Mentor Magang (internship_pic) can only review/grade assigned logbooks and monthly evaluations,
        // and is blocked from management modules (assignments, transfers, partners, programs) and non-internship modules.
        $this->actingAs($pic)->get(route('dashboard'))->assertOk();
        $this->actingAs($pic)->get(route('internship-logs.index'))->assertOk();
        $this->actingAs($pic)->get(route('internship-logs.show', $log->id))->assertOk();
        $this->actingAs($pic)->get(route('internship-evaluations.index'))->assertOk();
        $this->actingAs($pic)->post(route('internship-logs.review', $log->id), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame(ApprovalStatus::Approved, $log->fresh()->status);

        $this->actingAs($otherPic)->get(route('internship-logs.show', $log->id))->assertNotFound();
        $this->actingAs($pic)->get(route('internship-assignments.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('internship-transfers.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('internship-partners.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('internship-programs.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('academic-records.index'))->assertForbidden();
        $this->actingAs($pic)->post(route('academic-records.import'))->assertForbidden();
        $this->actingAs($pic)->get(route('students.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('contributions.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('users.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('scholarships.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('evaluations.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('reports.index'))->assertForbidden();
    }

    public function test_organization_chair_requires_active_appointment_to_decide_portfolio_events(): void {
        $campus = Campus::factory()->create();
        $expiredChair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);
        $activeChair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $orgCat = ContributionCategory::factory()->create(['form_type' => ContributionFormType::Organization]);

        $org = Organization::create([
            'campus_id' => $campus->id,
            'chair_user_id' => $activeChair->id,
            'code' => 'HIMA-TEST',
            'name' => 'HIMA Informatika',
            'type' => OrganizationType::Hima,
            'is_active' => true,
        ]);

        OrganizationAppointment::create([
            'organization_id' => $org->id,
            'user_id' => $expiredChair->id,
            'position_title' => 'Ketua Lama',
            'valid_from' => now()->subYear()->toDateString(),
            'valid_until' => now()->subDay()->toDateString(),
            'is_active' => false,
        ]);

        $activeAppt = OrganizationAppointment::create([
            'organization_id' => $org->id,
            'user_id' => $activeChair->id,
            'position_title' => 'Ketua Baru',
            'valid_from' => now()->subMonth()->toDateString(),
            'valid_until' => now()->addMonths(6)->toDateString(),
            'is_active' => true,
        ]);

        $activity = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'contribution_category_id' => $orgCat->id,
            'organization_id' => $org->id,
            'organization_chair_user_id' => $activeChair->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        $event = OrganizationPortfolioEvent::create([
            'contribution_activity_id' => $activity->id,
            'event_name' => 'Seminar Nasional TI',
            'event_at' => now()->subDays(5),
            'location' => 'Auditorium',
            'event_role' => 'Ketua Pelaksana',
            'event_jobdesk' => 'Memimpin panitia acara.',
            'event_description' => 'Acara tahunan HIMA.',
            'chair_approval_status' => ChairApprovalStatus::Pending,
            'position' => 1,
        ]);

        // Expired chair is rejected
        $this->actingAs($expiredChair)
            ->post(route('organization-approvals.decide', $event->id), ['decision' => 'approved'])
            ->assertForbidden();

        // Active chair succeeds and links appointment ID
        $this->actingAs($activeChair)
            ->post(route('organization-approvals.decide', $event->id), ['decision' => 'approved'])
            ->assertRedirect();

        $event->refresh();
        $this->assertSame(ChairApprovalStatus::Approved, $event->chair_approval_status);
        $this->assertSame($activeAppt->id, $event->organization_appointment_id);
    }

    public function test_anti_duplication_blocks_identical_contribution_claims_and_duplicate_digital_urls(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create(['status' => 'open']);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $period->scholarship_id,
            'status' => RecipientStatus::Active,
        ]);
        $dcCat = ContributionCategory::factory()->create([
            'code' => 'DC-DUP',
            'form_type' => ContributionFormType::DigitalContent,
        ]);

        $payload = [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $dcCat->id,
            'title' => 'Reels Edukasi Beasiswa',
            'platform' => 'Instagram',
            'started_at' => '2026-10-10 10:00:00',
            'evidence_url' => 'https://instagram.com/reel/unique-123',
        ];

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), $payload)
            ->assertRedirect();

        // Same title + date must fail anti-duplication check
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), $payload)
            ->assertSessionHasErrors('title');

        // Different title/date but identical digital content URL must also fail
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                ...$payload,
                'title' => 'Reels Edukasi Beasiswa Part 2',
                'started_at' => '2026-10-15 10:00:00',
            ])
            ->assertSessionHasErrors('evidence_url');
    }

    public function test_weighted_achievement_points_and_evaluation_engine_v2_outputs(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $academicPeriod = AcademicPeriod::factory()->create();

        $scholarship = Scholarship::factory()->create([
            'min_gpa' => 3.00,
            'min_contributions' => 3,
            'academic_weight' => 50.00,
            'contribution_weight' => 30.00,
            'internship_weight' => 20.00,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        $period = EvaluationPeriod::factory()->create([
            'academic_period_id' => $academicPeriod->id,
            'scholarship_id' => $scholarship->id,
            'min_gpa' => 3.00,
            'ends_at' => now()->addMonth()->toDateString(),
            'academic_weight' => 50.00,
            'contribution_weight' => 30.00,
            'internship_weight' => 20.00,
            'achievement_bonus_points' => 2.00,
            'achievement_bonus_cap' => 10.00,
        ]);

        AcademicRecord::factory()->create([
            'student_id' => $student->id,
            'academic_period_id' => $academicPeriod->id,
            'ipk' => 3.60,
            'ips' => 3.60,
            'is_current' => true,
        ]);

        $achCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::Achievement,
            'is_achievement' => true,
        ]);
        $pdCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::ParticipantDelegate,
            'is_achievement' => false,
        ]);

        $level = AchievementLevel::create(['code' => 'NAS', 'name' => 'Nasional', 'points' => 4.00, 'position' => 1, 'is_active' => true]);
        $type = AchievementType::create(['code' => 'J1', 'name' => 'Juara 1', 'points' => 4.50, 'position' => 1, 'is_active' => true]);

        $achActivity = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $achCat->id,
            'status' => ApprovalStatus::Approved,
        ]);
        ContributionAchievement::create([
            'contribution_activity_id' => $achActivity->id,
            'achievement_level_id' => $level->id,
            'achievement_type_id' => $type->id,
        ]);

        // 1 submitted contribution causes AwaitingReview readiness and 'in_progress' requirement check
        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $pdCat->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        $engine = app(EvaluationEngineService::class);
        $summary = $engine->evaluate($student, $period);

        // Weighted achievement bonus: 4.0 + 4.5 = 8.50 (overrides fallback 2.0)
        $this->assertSame('8.50', (string) $summary->achievement_bonus);
        $this->assertSame(EvaluationReadinessStatus::AwaitingReview, $summary->readiness_status);
        $this->assertSame(EvaluationRecommendation::RecommendMonitoring, $summary->recommendation);
        $contribCheck = collect($summary->compliance_details)->firstWhere('key', 'min_contributions');
        $this->assertNotNull($contribCheck);
        $this->assertSame('in_progress', $contribCheck['status']);

        $finalized = $engine->finalize($summary, $head);
        $this->assertSame(EvaluationReadinessStatus::Finalized, $finalized->readiness_status);
        $this->assertSame('2.0', $finalized->policy_snapshot['engine_version']);
        $this->assertArrayHasKey('policy_hash', $finalized->policy_snapshot);
    }

    public function test_internship_evaluation_amendment_records_audit_trail_and_updates_score(): void {
        $campus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $mentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $pic->id,
        ]);
        InternshipAssignmentMember::create([
            'internship_assignment_id' => $assignment->id,
            'user_id' => $mentor->id,
            'member_role' => InternshipMemberRole::Mentor,
            'assigned_from' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        $criterion = InternshipEvaluationCriterion::create([
            'code' => 'DISC',
            'name' => 'Disiplin',
            'weight' => 100.00,
            'position' => 1,
            'is_active' => true,
        ]);

        $eval = InternshipMonthlyEvaluation::create([
            'internship_assignment_id' => $assignment->id,
            'evaluator_id' => $mentor->id,
            'evaluation_month' => '2026-10',
            'total_score' => 80.00,
            'status' => MonthlyEvaluationStatus::Finalized,
            'criteria_snapshot' => [['criterion_id' => $criterion->id, 'score' => 80.0]],
            'finalized_at' => now(),
        ]);
        InternshipEvaluationDetail::create([
            'internship_monthly_evaluation_id' => $eval->id,
            'internship_evaluation_criterion_id' => $criterion->id,
            'score' => 80.00,
            'weight_snapshot' => 100.00,
            'weighted_score' => 80.00,
        ]);

        // Normal update is blocked once finalized
        $this->actingAs($mentor)
            ->put(route('internship-evaluations.update', $eval->id), [
                'internship_assignment_id' => $assignment->id,
                'evaluation_month' => '2026-10',
                'scores' => [$criterion->id => 92],
            ])
            ->assertSessionHasErrors('status');

        // Formal amendment records before/after snapshot and updates total_score
        $this->actingAs($mentor)
            ->post(route('internship-evaluations.amend', $eval->id), [
                'reason' => 'Revisi penilaian berdasarkan kehadiran minggu terakhir.',
                'scores' => [$criterion->id => 92],
            ])
            ->assertRedirect();

        $this->assertSame('92.00', (string) $eval->fresh()->total_score);
        $this->assertSame(1, InternshipEvaluationAmendment::where('internship_monthly_evaluation_id', $eval->id)->count());
    }

    public function test_scholarship_appeal_blocks_revocation_until_decided_and_supports_overturn_or_uphold(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $staff = User::factory()->scholarshipStaff()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create();
        $recipient = ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::OnMonitoring,
        ]);
        $period = EvaluationPeriod::factory()->create(['scholarship_id' => $scholarship->id]);

        $summary = PerformanceSummary::create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'total_score' => 55.00,
            'compliance_status' => ComplianceStatus::NonCompliant,
            'readiness_status' => EvaluationReadinessStatus::Finalized,
            'is_finalized' => true,
            'finalized_by' => $head->id,
            'finalized_at' => now(),
            'scholarship_decision' => ScholarshipDecision::Cut,
            'decision_effective_date' => now()->addDays(14)->toDateString(),
            'academic_review_status' => AcademicReviewStatus::Approved,
        ]);

        // Student submits appeal
        $this->actingAs($studentUser)
            ->post(route('evaluations.appeals.store', $summary->id), [
                'reason' => 'Bukti kontribusi sudah disetujui ketua HIMA namun terlambat diverifikasi.',
            ])
            ->assertRedirect();

        $appeal = ScholarshipAppeal::where('performance_summary_id', $summary->id)->firstOrFail();

        // While appeal is open, execute-revocation is blocked
        $this->actingAs($staff)
            ->post(route('evaluations.execute-revocation', $summary->id))
            ->assertSessionHasErrors('revocation');

        // Overturn appeal restores student to Active & returns academic review
        $this->actingAs($staff)
            ->post(route('appeals.decide', $appeal->id), [
                'decision' => 'overturned',
                'resolution_notes' => 'Bukti valid diterima tim beasiswa, status dipulihkan.',
            ])
            ->assertRedirect();

        $this->assertSame(AppealStatus::Overturned, $appeal->fresh()->status);
        $this->assertSame(RecipientStatus::Active, $recipient->fresh()->status);
        $this->assertSame(AcademicReviewStatus::Returned, $summary->fresh()->academic_review_status);

        // Scenario 2: Upheld appeal allows administrative revocation execution
        $summary->refresh()->update(['academic_review_status' => AcademicReviewStatus::Approved]);
        $recipient->refresh()->update(['status' => RecipientStatus::OnMonitoring]);

        $this->actingAs($studentUser)
            ->post(route('evaluations.appeals.store', $summary->id), [
                'reason' => 'Pengajuan banding kedua dengan alasan tambahan.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $secondAppeal = ScholarshipAppeal::where('performance_summary_id', $summary->id)->latest('id')->firstOrFail();

        $this->actingAs($head)
            ->post(route('appeals.decide', $secondAppeal->id), [
                'decision' => 'upheld',
                'resolution_notes' => 'Keberatan ditolak karena syarat IPK tidak tercapai.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($staff)
            ->post(route('evaluations.execute-revocation', $summary->id), [
                'notes' => 'Pencabutan final dijalankan.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(RecipientStatus::Revoked, $recipient->fresh()->status);
        $this->assertNotNull($summary->fresh()->administrative_executed_at);
    }
}
