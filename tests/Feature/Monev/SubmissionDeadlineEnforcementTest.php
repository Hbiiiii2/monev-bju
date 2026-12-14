<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\ContributionFormType;
use App\Enums\EvaluationPeriodStatus;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\MonthlyEvaluationStatus;
use App\Enums\RecipientStatus;
use App\Models\AchievementLevel;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\InternshipProgram;
use App\Models\Organization;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Support\DateTimeFormat;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SubmissionDeadlineEnforcementTest extends TestCase {
    use RefreshDatabase;

    public function test_awardee_cannot_create_edit_or_submit_contributions_achievements_or_organizations_when_period_expired(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $chairUser = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);
        $organization = Organization::factory()->create([
            'campus_id' => $campus->id,
            'chair_user_id' => $chairUser->id,
        ]);

        $scholarship = Scholarship::factory()->create(['coverage_percentage' => 100]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        // Status is still Open, but ends_at already passed yesterday (DL lewat)
        $expiredPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'name' => 'Periode Lewat DL',
            'starts_at' => now()->subMonths(4)->toDateString(),
            'ends_at' => now()->subDay()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $pdCat = ContributionCategory::factory()->create([
            'code' => 'PARTICIPANT',
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);
        $achCat = ContributionCategory::factory()->create([
            'code' => 'ACHIEVEMENT',
            'form_type' => ContributionFormType::Achievement,
            'is_achievement' => true,
        ]);
        $orgCat = ContributionCategory::factory()->create([
            'code' => 'ORGANIZATION',
            'form_type' => ContributionFormType::Organization,
        ]);
        $level = AchievementLevel::factory()->create(['code' => 'NAS', 'name' => 'Nasional']);

        // UI hides create button (canCreate = false), empties periodOptions, and shows deadline notice
        foreach (['contributions.index', 'achievements.index', 'organizations.index'] as $routeName) {
            $this->actingAs($studentUser)
                ->get(route($routeName))
                ->assertOk()
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->where('canCreate', false)
                    ->has('periodOptions', 0)
                    ->whereType('submissionWindowNotice', 'string'),
                );
        }

        // 1. Kontribusi Kampus store blocked
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $expiredPeriod->id,
                'contribution_category_id' => $pdCat->id,
                'title' => 'Seminar Setelah DL',
                'started_at' => now()->toDateTimeString(),
                'location' => 'Aula Kampus',
                'output_result' => 'Sertifikat',
            ])
            ->assertSessionHasErrors('evaluation_period_id');

        // 2. Prestasi store blocked
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $expiredPeriod->id,
                'contribution_category_id' => $achCat->id,
                'title' => 'Lomba Setelah DL',
                'activity_date' => now()->toDateString(),
                'location' => 'Jakarta',
                'achievement_level_id' => $level->id,
                'competition_rank' => 'Juara 1',
                'description' => 'Lomba nasional.',
            ])
            ->assertSessionHasErrors('evaluation_period_id');

        // 3. Organisasi store blocked
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $expiredPeriod->id,
                'contribution_category_id' => $orgCat->id,
                'organizer' => $organization->name,
                'decree_number' => '099/SK/ORG/2026',
                'activity_date' => now()->toDateString(),
                'role_in_activity' => 'Sekretaris',
            ])
            ->assertSessionHasErrors('evaluation_period_id');

        // Existing draft inside expired period cannot be updated, submitted, or deleted
        $existingDraft = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $expiredPeriod->id,
            'contribution_category_id' => $pdCat->id,
            'status' => ApprovalStatus::Draft,
        ]);

        $this->actingAs($studentUser)
            ->put(route('contributions.update', $existingDraft->id), [
                'evaluation_period_id' => $expiredPeriod->id,
                'contribution_category_id' => $pdCat->id,
                'title' => 'Edit Setelah DL',
                'started_at' => now()->toDateTimeString(),
                'location' => 'Aula',
                'output_result' => 'Output',
            ])
            ->assertSessionHasErrors('evaluation_period_id');

        $this->actingAs($studentUser)
            ->post(route('contributions.submit', $existingDraft->id))
            ->assertSessionHasErrors('evaluation_period_id');

        $this->actingAs($studentUser)
            ->delete(route('contributions.destroy', $existingDraft->id))
            ->assertSessionHasErrors('evaluation_period_id');

        $this->assertSame(1, ContributionActivity::count());
    }

    public function test_awardee_is_also_blocked_when_period_is_closed_or_not_yet_started(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);
        $pdCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        // Closed period
        $closedPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => EvaluationPeriodStatus::Closed,
        ]);

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $closedPeriod->id,
                'contribution_category_id' => $pdCat->id,
                'title' => 'Input Pada Periode Ditutup',
                'started_at' => now()->toDateTimeString(),
                'location' => 'Aula',
                'output_result' => 'Ringkasan',
            ])
            ->assertSessionHasErrors('evaluation_period_id');

        $closedPeriod->delete();

        // Future period (starts tomorrow in display timezone)
        $displayNow = CarbonImmutable::now(DateTimeFormat::timezone());
        $futurePeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => $displayNow->addDay()->toDateString(),
            'ends_at' => $displayNow->addMonths(3)->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $futurePeriod->id,
                'contribution_category_id' => $pdCat->id,
                'title' => 'Input Sebelum Periode Dibuka',
                'started_at' => now()->toDateTimeString(),
                'location' => 'Aula',
                'output_result' => 'Ringkasan',
            ])
            ->assertSessionHasErrors('evaluation_period_id');
    }

    public function test_awardee_cannot_create_edit_submit_internship_logs_or_transfers_past_deadline(): void {
        $campus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);

        $expiredPeriod = EvaluationPeriod::factory()->create([
            'starts_at' => now()->subMonths(4)->toDateString(),
            'ends_at' => now()->subDay()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);
        $program = InternshipProgram::factory()->create(['evaluation_period_id' => $expiredPeriod->id]);

        // Assignment dates are still current, but linked EvaluationPeriod has passed deadline
        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'internship_program_id' => $program->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $expiredPeriod->id,
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => InternshipAssignmentStatus::Active,
        ]);

        $this->actingAs($studentUser)
            ->get(route('internship-logs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('canCreate', false)
                ->has('assignmentOptions', 0)
                ->whereType('submissionWindowNotice', 'string'),
            );

        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Logbook Setelah DL',
                'started_at' => now()->toDateTimeString(),
                'ended_at' => now()->addHours(2)->toDateTimeString(),
                'work_description' => 'Mengerjakan tiket jaringan.',
            ])
            ->assertSessionHasErrors('internship_assignment_id');

        $draftLog = InternshipLog::factory()->create([
            'internship_assignment_id' => $assignment->id,
            'status' => ApprovalStatus::Draft,
        ]);

        $this->actingAs($studentUser)
            ->put(route('internship-logs.update', $draftLog->id), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Edit Logbook Setelah DL',
                'started_at' => now()->toDateTimeString(),
                'ended_at' => now()->addHours(2)->toDateTimeString(),
                'work_description' => 'Update tiket.',
            ])
            ->assertSessionHasErrors('internship_assignment_id');

        $this->actingAs($studentUser)
            ->post(route('internship-logs.submit', $draftLog->id))
            ->assertSessionHasErrors('internship_assignment_id');

        $targetProgram = InternshipProgram::factory()->create(['evaluation_period_id' => $expiredPeriod->id]);

        $this->actingAs($studentUser)
            ->post(route('internship-transfers.store'), [
                'internship_assignment_id' => $assignment->id,
                'to_internship_program_id' => $targetProgram->id,
                'effective_date' => now()->toDateString(),
                'reason' => 'Ingin pindah mitra setelah deadline.',
            ])
            ->assertSessionHasErrors('internship_assignment_id');
    }

    public function test_awardee_can_submit_across_all_modules_when_period_and_assignment_are_open(): void {
        $campus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        $openPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $pdCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);
        $achCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::Achievement,
            'is_achievement' => true,
        ]);
        $level = AchievementLevel::factory()->create(['code' => 'PROV', 'name' => 'Provinsi']);

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $openPeriod->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => InternshipAssignmentStatus::Active,
        ]);

        foreach (['contributions.index', 'achievements.index', 'organizations.index', 'internship-logs.index'] as $routeName) {
            $this->actingAs($studentUser)
                ->get(route($routeName))
                ->assertOk()
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->where('canCreate', true)
                    ->where('submissionWindowNotice', null),
                );
        }

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $openPeriod->id,
                'contribution_category_id' => $pdCat->id,
                'title' => 'Seminar Dalam Periode Aktif',
                'started_at' => now()->toDateTimeString(),
                'location' => 'Auditorium',
                'output_result' => 'Sertifikat peserta',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $openPeriod->id,
                'contribution_category_id' => $achCat->id,
                'title' => 'Juara Inovasi Provinsi',
                'activity_date' => now()->toDateString(),
                'location' => 'Bandung',
                'achievement_level_id' => $level->id,
                'competition_rank' => 'Juara 1',
                'description' => 'Lomba inovasi.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Maintenance Server Lab',
                'started_at' => now()->toDateTimeString(),
                'ended_at' => now()->addHours(2)->toDateTimeString(),
                'work_description' => 'Update sistem dan monitoring log.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(2, ContributionActivity::count());
        $this->assertSame(1, InternshipLog::count());
    }

    public function test_students_without_active_scholarship_are_blocked_even_with_idor_period_id(): void {
        $campus = Campus::factory()->create();
        $unassignedUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        Student::factory()->create(['user_id' => $unassignedUser->id, 'campus_id' => $campus->id]);

        $revokedUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $revokedStudent = Student::factory()->create(['user_id' => $revokedUser->id, 'campus_id' => $campus->id]);

        $scholarship = Scholarship::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $revokedStudent->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Revoked,
        ]);

        $openPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $pdCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        foreach ([$unassignedUser, $revokedUser] as $blockedUser) {
            foreach (['contributions.index', 'achievements.index', 'organizations.index'] as $routeName) {
                $this->actingAs($blockedUser)
                    ->get(route($routeName))
                    ->assertOk()
                    ->assertInertia(fn (Assert $page): Assert => $page
                        ->where('canCreate', false)
                        ->has('periodOptions', 0)
                        ->whereType('submissionWindowNotice', 'string'),
                    );
            }

            $this->actingAs($blockedUser)
                ->post(route('contributions.store'), [
                    'evaluation_period_id' => $openPeriod->id,
                    'contribution_category_id' => $pdCat->id,
                    'title' => 'IDOR Tanpa Beasiswa Aktif',
                    'started_at' => now()->toDateTimeString(),
                    'location' => 'Aula Kampus',
                    'output_result' => 'Sertifikat',
                ])
                ->assertSessionHasErrors('evaluation_period_id');
        }

        $this->assertSame(0, ContributionActivity::count());
    }

    public function test_cross_scholarship_idor_period_cannot_bypass_expired_deadline(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);

        $ownScholarship = Scholarship::factory()->create(['code' => 'BJU-OWN']);
        $otherScholarship = Scholarship::factory()->create(['code' => 'BJU-OTHER']);

        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $ownScholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        EvaluationPeriod::factory()->create([
            'scholarship_id' => $ownScholarship->id,
            'starts_at' => now()->subMonths(4)->toDateString(),
            'ends_at' => now()->subDay()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $otherOpenPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $otherScholarship->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $pdCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $otherOpenPeriod->id,
                'contribution_category_id' => $pdCat->id,
                'title' => 'Bypass Pakai Periode Beasiswa Lain',
                'started_at' => now()->toDateTimeString(),
                'location' => 'Aula',
                'output_result' => 'Sertifikat',
            ])
            ->assertSessionHasErrors('evaluation_period_id');

        $this->assertSame(0, ContributionActivity::count());
    }

    public function test_soft_delete_routes_are_disabled_and_bulk_destroy_enforces_ownership_status_and_deadline(): void {
        foreach ([
            'contributions.restore',
            'contributions.force-destroy',
            'contributions.bulk-restore',
            'contributions.bulk-force-destroy',
            'internship-logs.restore',
            'internship-logs.force-destroy',
            'internship-logs.bulk-restore',
            'internship-logs.bulk-force-destroy',
            'internship-evaluations.restore',
            'internship-evaluations.force-destroy',
            'internship-evaluations.bulk-restore',
            'internship-evaluations.bulk-force-destroy',
        ] as $removedRoute) {
            $this->assertFalse(Route::has($removedRoute), "Route [$removedRoute] must not exist.");
        }

        $campus = Campus::factory()->create();
        $studentAUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $studentA = Student::factory()->create(['user_id' => $studentAUser->id, 'campus_id' => $campus->id]);
        $studentBUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $studentB = Student::factory()->create(['user_id' => $studentBUser->id, 'campus_id' => $campus->id]);

        $scholarship = Scholarship::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $studentA->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $studentB->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        $openPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addWeek()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);
        $expiredPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => now()->subMonths(4)->toDateString(),
            'ends_at' => now()->subDay()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $pdCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        $submittedOwn = ContributionActivity::factory()->create([
            'student_id' => $studentA->id,
            'evaluation_period_id' => $openPeriod->id,
            'contribution_category_id' => $pdCat->id,
            'status' => ApprovalStatus::Submitted,
        ]);
        $expiredDraftOwn = ContributionActivity::factory()->create([
            'student_id' => $studentA->id,
            'evaluation_period_id' => $expiredPeriod->id,
            'contribution_category_id' => $pdCat->id,
            'status' => ApprovalStatus::Draft,
        ]);
        $otherStudentDraft = ContributionActivity::factory()->create([
            'student_id' => $studentB->id,
            'evaluation_period_id' => $openPeriod->id,
            'contribution_category_id' => $pdCat->id,
            'status' => ApprovalStatus::Draft,
        ]);

        // Bulk destroy on Submitted fails status check
        $this->actingAs($studentAUser)
            ->post(route('contributions.bulk-destroy'), ['ids' => [$submittedOwn->id]])
            ->assertSessionHasErrors('status');

        // Bulk destroy past deadline fails deadline check
        $this->actingAs($studentAUser)
            ->post(route('contributions.bulk-destroy'), ['ids' => [$expiredDraftOwn->id]])
            ->assertSessionHasErrors('evaluation_period_id');

        // Bulk destroy with another student's ID returns 403
        $this->actingAs($studentAUser)
            ->post(route('contributions.bulk-destroy'), ['ids' => [$otherStudentDraft->id]])
            ->assertForbidden();

        // Internship logs bulk-destroy protections
        $openAssignment = InternshipAssignment::factory()->create([
            'student_id' => $studentA->id,
            'evaluation_period_id' => $openPeriod->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addWeek()->toDateString(),
            'status' => InternshipAssignmentStatus::Active,
        ]);
        $expiredAssignment = InternshipAssignment::factory()->create([
            'student_id' => $studentA->id,
            'evaluation_period_id' => $expiredPeriod->id,
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addWeek()->toDateString(),
            'status' => InternshipAssignmentStatus::Active,
        ]);
        $otherAssignment = InternshipAssignment::factory()->create([
            'student_id' => $studentB->id,
            'evaluation_period_id' => $openPeriod->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addWeek()->toDateString(),
            'status' => InternshipAssignmentStatus::Active,
        ]);

        $submittedLog = InternshipLog::factory()->create([
            'internship_assignment_id' => $openAssignment->id,
            'status' => ApprovalStatus::Submitted,
        ]);
        $expiredDraftLog = InternshipLog::factory()->create([
            'internship_assignment_id' => $expiredAssignment->id,
            'status' => ApprovalStatus::Draft,
        ]);
        $otherStudentLog = InternshipLog::factory()->create([
            'internship_assignment_id' => $otherAssignment->id,
            'status' => ApprovalStatus::Draft,
        ]);

        $this->actingAs($studentAUser)
            ->post(route('internship-logs.bulk-destroy'), ['ids' => [$submittedLog->id]])
            ->assertSessionHasErrors('status');

        $this->actingAs($studentAUser)
            ->post(route('internship-logs.bulk-destroy'), ['ids' => [$expiredDraftLog->id]])
            ->assertSessionHasErrors('internship_assignment_id');

        $this->actingAs($studentAUser)
            ->post(route('internship-logs.bulk-destroy'), ['ids' => [$otherStudentLog->id]])
            ->assertForbidden();

        $this->assertSame(3, ContributionActivity::count());
        $this->assertSame(3, InternshipLog::count());
    }

    public function test_mentor_cannot_create_update_delete_finalize_or_amend_monthly_evaluations_past_deadline_or_unlinked(): void {
        $campus = Campus::factory()->create();
        $mentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create();
        $criterion = InternshipEvaluationCriterion::factory()->create(['weight' => 100.00]);

        $expiredPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => now()->subMonths(4)->toDateString(),
            'ends_at' => now()->subDay()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $expiredAssignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $mentor->id,
            'evaluation_period_id' => $expiredPeriod->id,
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => InternshipAssignmentStatus::Active,
        ]);

        $trashedPeriod = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'starts_at' => now()->subWeek()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => EvaluationPeriodStatus::Open,
        ]);

        $trashedPeriodAssignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $mentor->id,
            'evaluation_period_id' => $trashedPeriod->id,
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => InternshipAssignmentStatus::Active,
        ]);
        $trashedPeriod->delete();

        // Index hides create button (canCreate = false) and provides notice
        $this->actingAs($mentor)
            ->get(route('internship-evaluations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('canManage', true)
                ->where('canCreate', false)
                ->has('assignmentOptions', 0)
                ->whereType('submissionWindowNotice', 'string'),
            );

        // Both expired and trashed-period assignments block store
        foreach ([$expiredAssignment, $trashedPeriodAssignment] as $targetAssignment) {
            $this->actingAs($mentor)
                ->post(route('internship-evaluations.store'), [
                    'internship_assignment_id' => $targetAssignment->id,
                    'evaluation_month' => now()->format('Y-m'),
                    'scores' => [$criterion->id => 85],
                ])
                ->assertSessionHasErrors('internship_assignment_id');
        }

        $draftEval = InternshipMonthlyEvaluation::factory()->create([
            'internship_assignment_id' => $expiredAssignment->id,
            'evaluator_id' => $mentor->id,
            'evaluation_month' => '2026-10',
            'status' => MonthlyEvaluationStatus::Draft,
        ]);
        $draftEval->details()->create([
            'internship_evaluation_criterion_id' => $criterion->id,
            'score' => 85,
            'weight_snapshot' => 100,
            'weighted_score' => 85,
        ]);

        $this->actingAs($mentor)
            ->put(route('internship-evaluations.update', $draftEval->id), [
                'internship_assignment_id' => $expiredAssignment->id,
                'evaluation_month' => '2026-10',
                'scores' => [$criterion->id => 90],
            ])
            ->assertSessionHasErrors('internship_assignment_id');

        $this->actingAs($mentor)
            ->post(route('internship-evaluations.finalize', $draftEval->id))
            ->assertSessionHasErrors('internship_assignment_id');

        $this->actingAs($mentor)
            ->delete(route('internship-evaluations.destroy', $draftEval->id))
            ->assertSessionHasErrors('internship_assignment_id');

        $this->actingAs($mentor)
            ->post(route('internship-evaluations.bulk-destroy'), ['ids' => [$draftEval->id]])
            ->assertSessionHasErrors('internship_assignment_id');

        $finalizedEval = InternshipMonthlyEvaluation::factory()->create([
            'internship_assignment_id' => $expiredAssignment->id,
            'evaluator_id' => $mentor->id,
            'evaluation_month' => '2026-11',
            'status' => MonthlyEvaluationStatus::Finalized,
            'finalized_at' => now()->subDays(5),
        ]);

        $this->actingAs($mentor)
            ->post(route('internship-evaluations.amend', $finalizedEval->id), [
                'reason' => 'Coba ubah nilai setelah deadline periode.',
                'scores' => [$criterion->id => 95],
            ])
            ->assertSessionHasErrors('internship_assignment_id');
    }

    public function test_deadline_cutoff_uses_display_timezone_midnight_instead_of_utc(): void {
        config(['app.display_timezone' => 'Asia/Jakarta']);
        // 2026-12-14 17:30:00 UTC === 2026-12-15 00:30:00 WIB (past 2026-12-14 deadline!)
        $this->travelTo(CarbonImmutable::parse('2026-12-14 17:30:00', 'UTC'));

        try {
            $campus = Campus::factory()->create();
            $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
            $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
            $scholarship = Scholarship::factory()->create();

            ScholarshipRecipient::factory()->create([
                'student_id' => $student->id,
                'scholarship_id' => $scholarship->id,
                'status' => RecipientStatus::Active,
            ]);

            $period = EvaluationPeriod::factory()->create([
                'scholarship_id' => $scholarship->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-14',
                'status' => EvaluationPeriodStatus::Open,
            ]);

            $this->assertFalse($period->isWithinSubmissionWindow());

            $pdCat = ContributionCategory::factory()->create([
                'form_type' => ContributionFormType::ParticipantDelegate,
            ]);

            $this->actingAs($studentUser)
                ->post(route('contributions.store'), [
                    'evaluation_period_id' => $period->id,
                    'contribution_category_id' => $pdCat->id,
                    'title' => 'Input Pukul 00:30 WIB Lewat DL',
                    'started_at' => '2026-12-14T10:00',
                    'location' => 'Aula',
                    'output_result' => 'Sertifikat',
                ])
                ->assertSessionHasErrors('evaluation_period_id');

            $assignment = InternshipAssignment::factory()->create([
                'student_id' => $student->id,
                'evaluation_period_id' => $period->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-14',
                'status' => InternshipAssignmentStatus::Active,
            ]);

            $this->assertFalse($assignment->isWithinSubmissionWindow());

            $this->actingAs($studentUser)
                ->post(route('internship-logs.store'), [
                    'internship_assignment_id' => $assignment->id,
                    'title' => 'Logbook Pukul 00:30 WIB Lewat DL',
                    'started_at' => '2026-12-14T10:00',
                    'ended_at' => '2026-12-14T12:00',
                    'work_description' => 'Update laporan.',
                ])
                ->assertSessionHasErrors('internship_assignment_id');
        } finally {
            $this->travelBack();
        }
    }
}
