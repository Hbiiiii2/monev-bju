<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\AcademicSemester;
use App\Enums\ApprovalStatus;
use App\Enums\ChairApprovalStatus;
use App\Enums\ContributionFormType;
use App\Enums\EvaluationPeriodStatus;
use App\Enums\RecipientStatus;
use App\Enums\SocialMediaPlatform;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\AchievementLevel;
use App\Models\Campus;
use App\Models\ContributionAchievement;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\Organization;
use App\Models\OrganizationPortfolioEvent;
use App\Models\PerformanceSummary;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConsolidationAndRevisionTest extends TestCase {
    use RefreshDatabase;

    public function test_academic_period_crud_auto_syncs_evaluation_periods_and_redundant_routes_are_removed(): void {
        $head = User::factory()->campusHead()->create();
        $scholarship = Scholarship::factory()->create([
            'code' => 'BJU-100',
            'coverage_percentage' => 100,
            'min_gpa' => 3.15,
            'academic_weight' => 40.00,
            'contribution_weight' => 40.00,
            'internship_weight' => 20.00,
            'is_active' => true,
        ]);

        // Redundant setup routes are removed
        foreach ([
            'evaluation-periods.index',
            'contribution-categories.index',
            'achievement-configs.index',
            'internship-criteria.index',
        ] as $removedRoute) {
            $this->assertFalse(Route::has($removedRoute), "Route [$removedRoute] should have been removed.");
        }

        // Creating an AcademicPeriod automatically creates & opens synchronized EvaluationPeriod
        $this->actingAs($head)
            ->post(route('academic-periods.store'), [
                'code' => '2026-2',
                'name' => 'Semester Genap 2026/2027',
                'year' => 2026,
                'semester' => AcademicSemester::Even->value,
                'starts_at' => now()->toDateString(),
                'ends_at' => now()->addMonths(4)->toDateString(),
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        /** @var AcademicPeriod $academicPeriod */
        $academicPeriod = AcademicPeriod::where('code', '2026-2')->firstOrFail();
        /** @var EvaluationPeriod $syncedEvalPeriod */
        $syncedEvalPeriod = EvaluationPeriod::query()
            ->where('academic_period_id', $academicPeriod->id)
            ->where('scholarship_id', $scholarship->id)
            ->firstOrFail();

        $this->assertSame(EvaluationPeriodStatus::Open, $syncedEvalPeriod->status);
        $this->assertSame('3.15', (string) $syncedEvalPeriod->min_gpa);
        $this->assertSame($academicPeriod->ends_at->toDateString(), $syncedEvalPeriod->ends_at->toDateString());

        // Closing the AcademicPeriod automatically closes the synced EvaluationPeriod
        $newDeadline = now()->addDays(10)->toDateString();
        $this->actingAs($head)
            ->put(route('academic-periods.update', $academicPeriod->id), [
                'code' => '2026-2',
                'name' => 'Semester Genap 2026/2027',
                'year' => 2026,
                'semester' => AcademicSemester::Even->value,
                'starts_at' => now()->toDateString(),
                'ends_at' => $newDeadline,
                'is_active' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $syncedEvalPeriod->refresh();
        $this->assertSame(EvaluationPeriodStatus::Closed, $syncedEvalPeriod->status);
        $this->assertSame($newDeadline, $syncedEvalPeriod->ends_at->toDateString());
    }

    public function test_internship_mentor_role_is_merged_into_internship_pic_and_migration_updates_legacy_rows(): void {
        $roleValues = array_map(static fn (UserRole $r): string => $r->value, UserRole::cases());
        $this->assertNotContains('internship_mentor', $roleValues);
        $this->assertContains('internship_pic', $roleValues);

        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update(['role' => 'internship_mentor']);

        $migration = require database_path('migrations/2026_12_12_132818_migrate_internship_mentor_role_to_internship_pic.php');
        $migration->up();

        $this->assertSame(UserRole::InternshipPic, $user->fresh()->role);
    }

    public function test_contribution_form_omits_participant_description_and_enforces_social_media_platform_selection(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $period->scholarship_id,
            'status' => RecipientStatus::Active,
        ]);

        $pdCat = ContributionCategory::factory()->create([
            'code' => 'PD-REV',
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);
        $dcCat = ContributionCategory::factory()->create([
            'code' => 'DC-REV',
            'form_type' => ContributionFormType::DigitalContent,
        ]);

        // ParticipantDelegate succeeds without description and persists null
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $pdCat->id,
                'title' => 'Workshop Kepemimpinan',
                'started_at' => '2026-10-10T09:00',
                'location' => 'Aula Kampus',
                'output_result' => 'Sertifikat & ringkasan.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        /** @var ContributionActivity $pd */
        $pd = ContributionActivity::where('title', 'Workshop Kepemimpinan')->firstOrFail();
        $this->assertNull($pd->description);

        // DigitalContent rejects arbitrary non-enum platform string
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $dcCat->id,
                'title' => 'Konten Tidak Valid',
                'started_at' => '2026-10-12T10:00',
                'platform' => 'Platform Asal',
                'evidence_url' => 'https://example.com/post/1',
            ])
            ->assertSessionHasErrors('platform');

        // DigitalContent accepts curated SocialMediaPlatform choices
        foreach ([
            SocialMediaPlatform::Instagram->value,
            SocialMediaPlatform::Facebook->value,
            SocialMediaPlatform::Twitter->value,
            SocialMediaPlatform::Threads->value,
        ] as $idx => $platform) {
            $this->actingAs($studentUser)
                ->post(route('contributions.store'), [
                    'evaluation_period_id' => $period->id,
                    'contribution_category_id' => $dcCat->id,
                    'title' => "Konten Sosmed $idx",
                    'started_at' => '2026-10-12T10:00',
                    'platform' => $platform,
                    'evidence_url' => "https://example.com/sosmed/$idx",
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }
    }

    public function test_semester_evaluation_detail_includes_student_activity_history_across_domains(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $chair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();

        $pdCat = ContributionCategory::factory()->create(['form_type' => ContributionFormType::ParticipantDelegate]);
        $achCat = ContributionCategory::factory()->create(['form_type' => ContributionFormType::Achievement, 'is_achievement' => true]);
        $orgCat = ContributionCategory::factory()->create(['form_type' => ContributionFormType::Organization]);
        $level = AchievementLevel::factory()->create(['name' => 'Nasional']);
        $org = Organization::factory()->create(['campus_id' => $campus->id, 'chair_user_id' => $chair->id, 'name' => 'BEM Kampus']);

        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $pdCat->id,
            'title' => 'Seminar Nasional Teknologi',
            'status' => ApprovalStatus::Approved,
        ]);

        $achActivity = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $achCat->id,
            'title' => 'Juara 1 Lomba Karya Ilmiah',
            'competition_rank' => 'Juara 1',
            'status' => ApprovalStatus::Approved,
        ]);
        ContributionAchievement::create([
            'contribution_activity_id' => $achActivity->id,
            'achievement_level_id' => $level->id,
        ]);

        $orgActivity = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $orgCat->id,
            'organization_id' => $org->id,
            'organizer' => 'BEM Kampus',
            'role_in_activity' => 'Ketua Divisi',
            'status' => ApprovalStatus::Approved,
        ]);
        OrganizationPortfolioEvent::factory()->create([
            'contribution_activity_id' => $orgActivity->id,
            'event_name' => 'Festival Kampus 2026',
            'chair_approval_status' => ChairApprovalStatus::Approved,
        ]);

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $period->id,
        ]);
        InternshipLog::factory()->create([
            'internship_assignment_id' => $assignment->id,
            'title' => 'Liputan Acara Wisuda',
            'status' => ApprovalStatus::Approved,
        ]);

        $summary = PerformanceSummary::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'is_finalized' => true,
            'policy_snapshot' => ['engine_version' => '2.0'],
        ]);

        $this->actingAs($head)
            ->get(route('evaluations.show', $summary->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('evaluations/Show')
                ->where('activityHistory.counts.contributions', 1)
                ->where('activityHistory.counts.achievements', 1)
                ->where('activityHistory.counts.organizations', 1)
                ->where('activityHistory.counts.internships', 1)
                ->where('activityHistory.counts.internship_logs', 1)
                ->where('activityHistory.contributions.0.title', 'Seminar Nasional Teknologi')
                ->where('activityHistory.achievements.0.title', 'Juara 1 Lomba Karya Ilmiah')
                ->where('activityHistory.organizations.0.events.0.event_name', 'Festival Kampus 2026')
                ->where('activityHistory.internships.0.logs.0.title', 'Liputan Acara Wisuda'),
            );
    }
}
