<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\MonthlyEvaluationStatus;
use App\Models\Campus;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternshipWorkflowTest extends TestCase {
    use RefreshDatabase;

    public function test_logbook_and_monthly_evaluation_workflow_enforces_uniqueness_and_immutability(): void {
        $campus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $period->id,
        ]);

        // Student creates & submits logbook
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-15T09:00',
                'ended_at' => '2026-10-15T12:00',
                'title' => 'Pengembangan Modul Pelaporan',
                'work_description' => 'Membuat query laporan bulanan.',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $log = InternshipLog::firstOrFail();
        $this->assertSame(ApprovalStatus::Submitted, $log->status);

        // PIC approves logbook
        $this->actingAs($pic)
            ->post(route('internship-logs.review', $log->id), [
                'decision' => 'approved',
                'notes' => 'Bagus.',
            ])
            ->assertRedirect();

        $this->assertSame(ApprovalStatus::Approved, $log->fresh()->status);
        $this->assertSame(2, $log->reviews()->count());

        // PIC creates monthly evaluation with configurable criteria
        $crit1 = InternshipEvaluationCriterion::factory()->create(['code' => 'DISCIPLINE', 'weight' => 40.00]);
        $crit2 = InternshipEvaluationCriterion::factory()->create(['code' => 'TECHNICAL', 'weight' => 60.00]);

        $this->actingAs($pic)
            ->post(route('internship-evaluations.store'), [
                'internship_assignment_id' => $assignment->id,
                'evaluation_month' => '2026-10',
                'narrative_notes' => 'Performa solid.',
                'scores' => [
                    $crit1->id => 90,
                    $crit2->id => 80,
                ],
                'finalize_now' => false,
            ])
            ->assertRedirect();

        $eval = InternshipMonthlyEvaluation::firstOrFail();
        $this->assertSame('84.00', (string) $eval->total_score);
        $this->assertSame(MonthlyEvaluationStatus::Draft, $eval->status);

        // Duplicate (assignment, month) must fail validation
        $this->actingAs($pic)
            ->post(route('internship-evaluations.store'), [
                'internship_assignment_id' => $assignment->id,
                'evaluation_month' => '2026-10',
                'scores' => [$crit1->id => 70, $crit2->id => 70],
            ])
            ->assertSessionHasErrors('evaluation_month');

        // Finalize evaluation
        $this->actingAs($pic)
            ->post(route('internship-evaluations.finalize', $eval->id))
            ->assertRedirect();

        $this->assertSame(MonthlyEvaluationStatus::Finalized, $eval->fresh()->status);
        $this->assertNotNull($eval->fresh()->criteria_snapshot);

        // Cannot edit after finalized
        $this->actingAs($pic)
            ->put(route('internship-evaluations.update', $eval->id), [
                'internship_assignment_id' => $assignment->id,
                'evaluation_month' => '2026-10',
                'scores' => [$crit1->id => 50, $crit2->id => 50],
            ])
            ->assertSessionHasErrors('status');
    }
}
