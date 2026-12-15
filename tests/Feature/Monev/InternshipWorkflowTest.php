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

    public function test_student_can_edit_and_delete_submitted_internship_log_and_auto_save_draft(): void {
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

        // 1. Auto-save partial logbook as draft
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Catatan Awal Magang',
                'submit_now' => false,
                'auto_draft' => true,
            ])
            ->assertRedirect();

        $draft = InternshipLog::firstOrFail();
        $this->assertSame(ApprovalStatus::Draft, $draft->status);
        $this->assertSame('Catatan Awal Magang', $draft->title);

        // 2. Create & submit a logbook -> Submitted
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-15T09:00',
                'ended_at' => '2026-10-15T12:00',
                'title' => 'Logbook Menunggu Review',
                'work_description' => 'Integrasi API.',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $submitted = InternshipLog::where('title', 'Logbook Menunggu Review')->firstOrFail();
        $this->assertSame(ApprovalStatus::Submitted, $submitted->status);
        $initialReviewCount = $submitted->reviews()->count();

        // 3. Edit while Submitted keeping submit_now = true -> stays Submitted without duplicate review
        $this->actingAs($studentUser)
            ->put(route('internship-logs.update', $submitted->id), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-15T09:00',
                'ended_at' => '2026-10-15T12:00',
                'title' => 'Logbook Menunggu Review (Diedit)',
                'work_description' => 'Integrasi API & Unit Test.',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $submitted->refresh();
        $this->assertSame(ApprovalStatus::Submitted, $submitted->status);
        $this->assertSame('Logbook Menunggu Review (Diedit)', $submitted->title);
        $this->assertSame($initialReviewCount, $submitted->reviews()->count());

        // 4. Edit while Submitted with submit_now = false -> reverts to Draft
        $this->actingAs($studentUser)
            ->put(route('internship-logs.update', $submitted->id), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-15T09:00',
                'ended_at' => '2026-10-15T12:00',
                'title' => 'Logbook Kembali Draft',
                'work_description' => 'Integrasi API & Unit Test.',
                'submit_now' => false,
                'auto_draft' => true,
            ])
            ->assertRedirect();

        $submitted->refresh();
        $this->assertSame(ApprovalStatus::Draft, $submitted->status);
        $this->assertNull($submitted->submitted_at);

        // 5. Re-submit and delete + bulk delete while Submitted
        $this->actingAs($studentUser)
            ->post(route('internship-logs.submit', $submitted->id))
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::Submitted, $submitted->fresh()->status);

        $this->actingAs($studentUser)
            ->delete(route('internship-logs.destroy', $submitted->id))
            ->assertRedirect();
        $this->assertSoftDeleted('internship_logs', ['id' => $submitted->id]);

        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-16T09:00',
                'ended_at' => '2026-10-16T12:00',
                'title' => 'Logbook Bulk Delete',
                'work_description' => 'Testing.',
                'submit_now' => true,
            ])
            ->assertRedirect();
        $bulkItem = InternshipLog::where('title', 'Logbook Bulk Delete')->firstOrFail();

        $this->actingAs($studentUser)
            ->post(route('internship-logs.bulk-destroy'), ['ids' => [$bulkItem->id]])
            ->assertRedirect();
        $this->assertSoftDeleted('internship_logs', ['id' => $bulkItem->id]);

        // 6. Approved & Rejected cannot be edited or deleted
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-17T09:00',
                'ended_at' => '2026-10-17T12:00',
                'title' => 'Logbook Approved',
                'work_description' => 'Done.',
                'submit_now' => true,
            ])
            ->assertRedirect();
        $approved = InternshipLog::where('title', 'Logbook Approved')->firstOrFail();
        $this->actingAs($pic)
            ->post(route('internship-logs.review', $approved->id), ['decision' => 'approved', 'notes' => 'OK'])
            ->assertRedirect();

        $this->actingAs($studentUser)
            ->put(route('internship-logs.update', $approved->id), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-17T09:00',
                'ended_at' => '2026-10-17T12:00',
                'title' => 'Coba Edit',
                'work_description' => 'Done.',
                'submit_now' => true,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($studentUser)
            ->delete(route('internship-logs.destroy', $approved->id))
            ->assertSessionHasErrors('status');

        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-18T09:00',
                'ended_at' => '2026-10-18T12:00',
                'title' => 'Logbook Rejected',
                'work_description' => 'No.',
                'submit_now' => true,
            ])
            ->assertRedirect();
        $rejected = InternshipLog::where('title', 'Logbook Rejected')->firstOrFail();
        $this->actingAs($pic)
            ->post(route('internship-logs.review', $rejected->id), ['decision' => 'rejected', 'notes' => 'Invalid'])
            ->assertRedirect();

        $this->actingAs($studentUser)
            ->delete(route('internship-logs.destroy', $rejected->id))
            ->assertSessionHasErrors('status');
    }
}
