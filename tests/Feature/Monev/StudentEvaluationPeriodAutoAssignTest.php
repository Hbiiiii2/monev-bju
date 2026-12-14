<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\ContributionFormType;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\RecipientStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipProgram;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\BjuScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentEvaluationPeriodAutoAssignTest extends TestCase {
    use RefreshDatabase;

    public function test_student_sees_only_assigned_scholarship_evaluation_period_across_modules_and_contributions_enforce_it(): void {
        $campus = Campus::factory()->create();
        $academicPeriod = AcademicPeriod::factory()->create(['is_active' => true]);

        ContributionCategory::factory()->create([
            'code' => 'DIGITAL_CONTENT',
            'name' => 'Konten Digital',
            'form_type' => ContributionFormType::DigitalContent,
        ]);
        $participantCat = ContributionCategory::factory()->create([
            'code' => 'PARTICIPANT',
            'name' => 'Kepesertaan / Delegasi',
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        ['scholarships' => $scholarships, 'evalPeriods' => $evalPeriods] = BjuScholarshipSeeder::seedTiersAndPeriods($academicPeriod);
        $period100 = $evalPeriods['1.00'];
        $period75 = $evalPeriods['0.75'];
        $period50 = $evalPeriods['0.50'];

        ContributionTarget::factory()->create([
            'evaluation_period_id' => $period100->id,
            'contribution_category_id' => $participantCat->id,
            'target_value' => 2,
        ]);
        ContributionTarget::factory()->create([
            'evaluation_period_id' => $period75->id,
            'contribution_category_id' => $participantCat->id,
            'target_value' => 1,
        ]);

        $studentUser75 = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student75 = Student::factory()->create([
            'user_id' => $studentUser75->id,
            'campus_id' => $campus->id,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student75->id,
            'scholarship_id' => $scholarships['0.75']->id,
            'status' => RecipientStatus::Active,
        ]);

        // All student-facing contribution/achievement/organization/progress pages expose ONLY the 75% period
        foreach (['contributions.index', 'achievements.index', 'organizations.index'] as $routeName) {
            $this->actingAs($studentUser75)
                ->get(route($routeName))
                ->assertOk()
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->has('periodOptions', 1)
                    ->where('periodOptions.0.value', $period75->id),
                );
        }

        // Progress page automatically resolves the 75% period (ignores foreign 100% query param)
        $this->actingAs($studentUser75)
            ->get(route('contribution-progress.index', ['evaluation_period_id' => $period100->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('selectedPeriodId', $period75->id)
                ->has('periodOptions', 1)
                ->where('periodOptions.0.value', $period75->id),
            );

        // Omitting evaluation_period_id on store auto-assigns the 75% period
        $this->actingAs($studentUser75)
            ->post(route('contributions.store'), [
                'contribution_category_id' => $participantCat->id,
                'title' => 'Seminar AI Otomatis',
                'location' => 'Auditorium Kampus',
                'description' => 'Mengikuti seminar AI nasional.',
                'output_result' => 'Sertifikat dan ringkasan materi.',
                'started_at' => '2026-10-05T09:00',
                'submit_now' => false,
            ])
            ->assertRedirect();

        /** @var ContributionActivity $createdOmitted */
        $createdOmitted = ContributionActivity::where('title', 'Seminar AI Otomatis')->firstOrFail();
        $this->assertSame($period75->id, $createdOmitted->evaluation_period_id);
        $this->assertSame(ApprovalStatus::Draft, $createdOmitted->status);

        // Tampering evaluation_period_id to 100% on store still enforces the 75% period
        $this->actingAs($studentUser75)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period100->id,
                'contribution_category_id' => $participantCat->id,
                'title' => 'Workshop Riset Terpaksa 100',
                'location' => 'Ruang Seminar B',
                'description' => 'Mengikuti workshop riset.',
                'output_result' => 'Artikel ringkasan riset.',
                'started_at' => '2026-10-08T10:00',
                'submit_now' => false,
            ])
            ->assertRedirect();

        /** @var ContributionActivity $createdTampered */
        $createdTampered = ContributionActivity::where('title', 'Workshop Riset Terpaksa 100')->firstOrFail();
        $this->assertSame($period75->id, $createdTampered->evaluation_period_id);

        // Tampering evaluation_period_id to 100% on update still enforces the 75% period
        $this->actingAs($studentUser75)
            ->put(route('contributions.update', $createdOmitted->id), [
                'evaluation_period_id' => $period100->id,
                'contribution_category_id' => $participantCat->id,
                'title' => 'Seminar AI Otomatis (Updated)',
                'location' => 'Auditorium Kampus',
                'description' => 'Mengikuti seminar AI nasional.',
                'output_result' => 'Sertifikat resmi.',
                'started_at' => '2026-10-05T09:00',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $this->assertSame($period75->id, $createdOmitted->fresh()->evaluation_period_id);

        // Student assigned to 50% automatically gets the 50% period
        $studentUser50 = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student50 = Student::factory()->create([
            'user_id' => $studentUser50->id,
            'campus_id' => $campus->id,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student50->id,
            'scholarship_id' => $scholarships['0.50']->id,
            'status' => RecipientStatus::Active,
        ]);

        $this->actingAs($studentUser50)
            ->post(route('contributions.store'), [
                'contribution_category_id' => $participantCat->id,
                'title' => 'Pelatihan Desain BJU 50',
                'location' => 'Lab Multimedia',
                'description' => 'Pelatihan desain grafis.',
                'output_result' => 'Poster kegiatan.',
                'started_at' => '2026-10-12T13:00',
                'submit_now' => false,
            ])
            ->assertRedirect();

        $created50 = ContributionActivity::where('title', 'Pelatihan Desain BJU 50')->firstOrFail();
        $this->assertSame($period50->id, $created50->evaluation_period_id);
    }

    public function test_internship_assignment_without_period_auto_assigns_student_scholarship_period(): void {
        $campus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $mentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
        ]);

        $scholarship75 = Scholarship::factory()->create(['coverage_percentage' => 75, 'code' => 'BJU-75-TEST']);
        $period75 = EvaluationPeriod::factory()->create(['scholarship_id' => $scholarship75->id]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship75->id,
            'status' => RecipientStatus::Active,
        ]);

        $program = InternshipProgram::factory()->create(['evaluation_period_id' => $period75->id]);

        $this->actingAs($mentor)
            ->post(route('internship-assignments.store'), [
                'student_id' => $student->id,
                'internship_program_id' => $program->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-31',
                'status' => InternshipAssignmentStatus::Active->value,
            ])
            ->assertForbidden();

        $this->actingAs($head)
            ->post(route('internship-assignments.store'), [
                'student_id' => $student->id,
                'internship_program_id' => $program->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-31',
                'status' => InternshipAssignmentStatus::Active->value,
            ])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post(route('internship-assignments.store'), [
                'student_id' => $student->id,
                'internship_program_id' => $program->id,
                'mentor_user_id' => $mentor->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-31',
                'status' => InternshipAssignmentStatus::Active->value,
            ])
            ->assertRedirect();

        /** @var InternshipAssignment $assignment */
        $assignment = InternshipAssignment::where('student_id', $student->id)->firstOrFail();
        $this->assertSame($period75->id, $assignment->evaluation_period_id);
        $this->assertSame($mentor->id, $assignment->activeMentorMember?->user_id);
    }
}
