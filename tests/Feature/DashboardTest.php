<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\ContributionFormType;
use App\Enums\RecipientStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardTest extends TestCase {
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_super_admin_dashboard_renders_metrics(): void {
        $campus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        Student::factory()->count(2)->create(['campus_id' => $campus->id]);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', 'super_admin')
                ->where('dashboard.kpis.0.value', 2));
    }

    public function test_campus_head_dashboard_renders_scoped_metrics(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        Student::factory()->count(2)->create(['campus_id' => $campus->id]);

        $this->actingAs($head)
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', 'campus_head')
                ->where('dashboard.kpis.0.value', 2));
    }

    public function test_student_dashboard_renders_student_metrics(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);

        $this->actingAs($studentUser)
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', 'student')
                ->has('dashboard.kpis', 4));
    }

    public function test_organization_chair_dashboard_renders_approval_metrics(): void {
        $campus = Campus::factory()->create();
        $chair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);

        $this->actingAs($chair)
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', 'organization_chair')
                ->has('dashboard.kpis', 4));
    }

    public function test_academic_staff_dashboard_renders_review_metrics(): void {
        $campus = Campus::factory()->create();
        $academic = User::factory()->academicStaff()->create(['campus_id' => $campus->id]);

        $this->actingAs($academic)
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('dashboard.role', 'academic_staff')
                ->has('dashboard.kpis', 4));
    }

    public function test_student_dashboard_merges_regular_contributions_into_single_kontribusi_kampus_card(): void {
        $campus = Campus::factory()->create();
        $academicPeriod = AcademicPeriod::factory()->create(['is_active' => true]);
        $scholarship = Scholarship::factory()->create([
            'min_contributions' => 6,
            'min_digital_contents' => 4,
        ]);
        $period = EvaluationPeriod::factory()->create([
            'academic_period_id' => $academicPeriod->id,
            'scholarship_id' => $scholarship->id,
        ]);

        $committee = ContributionCategory::factory()->create([
            'code' => 'COMMITTEE',
            'name' => 'Kepanitiaan',
            'form_type' => ContributionFormType::Committee,
            'is_achievement' => false,
        ]);
        $participant = ContributionCategory::factory()->create([
            'code' => 'PARTICIPANT',
            'name' => 'Kepesertaan / Delegasi',
            'form_type' => ContributionFormType::ParticipantDelegate,
            'is_achievement' => false,
        ]);
        $digital = ContributionCategory::factory()->create([
            'code' => 'DIGITAL_CONTENT',
            'name' => 'Konten Digital',
            'form_type' => ContributionFormType::DigitalContent,
            'is_achievement' => false,
        ]);

        ContributionTarget::factory()->create([
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $committee->id,
            'target_value' => 2,
            'unit' => 'kegiatan',
        ]);
        ContributionTarget::factory()->create([
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $participant->id,
            'target_value' => 4,
            'unit' => 'kegiatan',
        ]);
        ContributionTarget::factory()->create([
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $digital->id,
            'target_value' => 4,
            'unit' => 'konten',
        ]);

        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        ContributionActivity::factory()->count(2)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $participant->id,
            'status' => ApprovalStatus::Approved,
        ]);
        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $digital->id,
            'status' => ApprovalStatus::Approved,
        ]);

        $this->actingAs($studentUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Dashboard')
                ->has('dashboard.highlights', 2)
                ->where('dashboard.highlights.0.title', 'Kontribusi Kampus')
                ->where('dashboard.highlights.0.actual', 2)
                ->where('dashboard.highlights.0.target', 6)
                ->where('dashboard.highlights.0.subtitle', '2 / 6 kegiatan disetujui')
                ->where('dashboard.highlights.0.badge', 'Proses')
                ->where('dashboard.highlights.1.title', 'Konten Digital')
                ->where('dashboard.highlights.1.actual', 1)
                ->where('dashboard.highlights.1.target', 4)
                ->where('dashboard.highlights.1.subtitle', '1 / 4 konten disetujui')
                ->where('dashboard.highlights.1.badge', 'Proses'));
    }

    public function test_student_dashboard_donut_chart_maps_review_to_orange_and_approved_to_green(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);

        $this->actingAs($studentUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Dashboard')
                ->has('dashboard.donutChart.items', 5)
                ->where('dashboard.donutChart.items.0.title', 'Draft')
                ->where('dashboard.donutChart.items.0.color', 'slate')
                ->where('dashboard.donutChart.items.1.title', 'Menunggu Review')
                ->where('dashboard.donutChart.items.1.color', 'orange')
                ->where('dashboard.donutChart.items.2.title', 'Disetujui')
                ->where('dashboard.donutChart.items.2.color', 'green')
                ->where('dashboard.donutChart.items.3.title', 'Perlu Revisi')
                ->where('dashboard.donutChart.items.3.color', 'purple')
                ->where('dashboard.donutChart.items.4.title', 'Ditolak')
                ->where('dashboard.donutChart.items.4.color', 'red'));
    }
}
