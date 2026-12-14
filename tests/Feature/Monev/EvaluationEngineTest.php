<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\ComplianceStatus;
use App\Enums\MonthlyEvaluationStatus;
use App\Enums\RecipientStatus;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Services\Evaluation\EvaluationEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EvaluationEngineTest extends TestCase {
    use RefreshDatabase;

    public function test_scholarship_rejects_weights_not_summing_to_100(): void {
        $head = User::factory()->campusHead()->create();

        $this->actingAs($head)
            ->post(route('scholarships.store'), [
                'code' => 'BJU-INVALID',
                'name' => 'Beasiswa Invalid',
                'is_active' => true,
                'coverage_percentage' => 100,
                'min_gpa' => 3.00,
                'min_contributions' => 2,
                'min_digital_contents' => 1,
                'require_internship' => false,
                'require_achievement' => false,
                'min_achievements' => 0,
                'academic_weight' => 50,
                'contribution_weight' => 30,
                'internship_weight' => 30,
            ])
            ->assertSessionHasErrors('academic_weight');
    }

    public function test_incomplete_data_produces_pending_evaluation_and_blocks_finalization(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);
        $period = EvaluationPeriod::factory()->create(['scholarship_id' => $scholarship->id]);

        $engine = app(EvaluationEngineService::class);
        $summary = $engine->evaluate($student, $period);

        $this->assertNull($summary->total_score);
        $this->assertSame(ComplianceStatus::PendingEvaluation, $summary->compliance_status);
        $this->assertNotEmpty($summary->missing_data);

        $this->expectException(ValidationException::class);
        $engine->finalize($summary, $head);
    }

    public function test_high_score_does_not_override_failed_mandatory_compliance_and_snapshot_stays_immutable(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $academicPeriod = AcademicPeriod::factory()->create();
        $scholarship = Scholarship::factory()->create();

        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        $period = EvaluationPeriod::factory()->create([
            'academic_period_id' => $academicPeriod->id,
            'scholarship_id' => $scholarship->id,
            'min_gpa' => 3.50,
            'min_ips' => 3.50,
            'academic_weight' => 40.00,
            'contribution_weight' => 25.00,
            'internship_weight' => 35.00,
        ]);

        // High IPK (3.80) but low IPS (2.90 < min_ips 3.50) -> Compliance cannot be Compliant!
        AcademicRecord::factory()->create([
            'student_id' => $student->id,
            'academic_period_id' => $academicPeriod->id,
            'ips' => 2.90,
            'ipk' => 3.80,
            'is_current' => true,
        ]);

        $cat = ContributionCategory::factory()->create(['is_achievement' => false]);
        ContributionTarget::factory()->create([
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
            'target_value' => 1,
            'is_mandatory' => true,
        ]);
        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
            'status' => ApprovalStatus::Approved,
        ]);

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
        ]);
        InternshipMonthlyEvaluation::factory()->create([
            'internship_assignment_id' => $assignment->id,
            'total_score' => 95.00,
            'status' => MonthlyEvaluationStatus::Finalized,
        ]);

        $engine = app(EvaluationEngineService::class);
        $summary = $engine->evaluate($student, $period);

        // Numeric score is high, yet compliance is PartiallyCompliant (min_ips failed) & scholarship decision stays null
        $this->assertGreaterThan(90.0, (float) $summary->total_score);
        $this->assertSame(ComplianceStatus::PartiallyCompliant, $summary->compliance_status);
        $this->assertNull($summary->scholarship_decision_note);

        // Finalize saves snapshot
        $finalized = $engine->finalize($summary, $head, 'Layak ditinjau komite');
        $this->assertTrue($finalized->is_finalized);
        $this->assertSame(40.0, (float) $finalized->policy_snapshot['weights']['academic']);

        // Changing period weights later MUST NOT alter finalized summary
        $period->update(['academic_weight' => 60.00, 'contribution_weight' => 20.00, 'internship_weight' => 20.00, 'policy_version' => 2]);
        $reEvaluated = $engine->evaluate($student, $period->fresh());
        $this->assertSame((string) $finalized->total_score, (string) $reEvaluated->total_score);
        $this->assertSame(1, $reEvaluated->policy_snapshot['policy_version']);
    }
}
