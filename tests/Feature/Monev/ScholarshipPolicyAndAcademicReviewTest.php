<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\AcademicReviewStatus;
use App\Enums\ApprovalStatus;
use App\Enums\ComplianceStatus;
use App\Enums\ContributionFormType;
use App\Enums\RecipientStatus;
use App\Enums\ScholarshipDecision;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\PerformanceSummary;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Services\Evaluation\EvaluationEngineService;
use Database\Seeders\BjuScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ScholarshipPolicyAndAcademicReviewTest extends TestCase {
    use RefreshDatabase;

    public function test_scholarship_crud_enforces_100_percent_weight_and_saves_minimum_criteria(): void {
        $head = User::factory()->campusHead()->create();

        // Sum != 100 must fail
        $this->actingAs($head)
            ->post(route('scholarships.store'), [
                'code' => 'BEA-BAD',
                'name' => 'Beasiswa Invalid',
                'is_active' => true,
                'coverage_percentage' => 100,
                'min_gpa' => 3.20,
                'min_contributions' => 6,
                'min_digital_contents' => 4,
                'require_internship' => false,
                'require_achievement' => false,
                'min_achievements' => 0,
                'academic_weight' => 50,
                'contribution_weight' => 30,
                'internship_weight' => 10,
            ])
            ->assertSessionHasErrors('academic_weight');

        // Valid 50/30/20 sum with min_contributions = 6 and min_digital_contents = 4
        $this->actingAs($head)
            ->post(route('scholarships.store'), [
                'code' => 'BEA-REG',
                'name' => 'Beasiswa Reguler',
                'is_active' => true,
                'coverage_percentage' => 100,
                'min_gpa' => 3.25,
                'min_ips' => 3.00,
                'min_contributions' => 6,
                'min_digital_contents' => 4,
                'require_internship' => false,
                'require_achievement' => false,
                'min_achievements' => 0,
                'academic_weight' => 50,
                'contribution_weight' => 30,
                'internship_weight' => 20,
                'achievement_bonus_points' => 5,
                'achievement_bonus_cap' => 10,
            ])
            ->assertRedirect();

        $scholarship = Scholarship::where('code', 'BEA-REG')->firstOrFail();
        $this->assertSame(100, $scholarship->coverage_percentage);
        $this->assertSame(6, $scholarship->min_contributions);
        $this->assertSame(4, $scholarship->min_digital_contents);
        $this->assertFalse($scholarship->require_internship);
        $this->assertFalse($scholarship->require_achievement);

        // Updating scholarship policy propagates to open evaluation periods
        $period = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
            'academic_weight' => 40,
            'contribution_weight' => 30,
            'internship_weight' => 30,
        ]);

        $this->actingAs($head)
            ->put(route('scholarships.update', $scholarship->id), [
                'code' => 'BEA-REG',
                'name' => 'Beasiswa Reguler',
                'is_active' => true,
                'coverage_percentage' => 75,
                'min_gpa' => 3.40,
                'min_contributions' => 4,
                'min_digital_contents' => 2,
                'require_internship' => false,
                'require_achievement' => false,
                'min_achievements' => 0,
                'academic_weight' => 60,
                'contribution_weight' => 40,
                'internship_weight' => 0,
            ])
            ->assertRedirect();

        $this->assertSame('60.00', (string) $period->fresh()->academic_weight);
        $this->assertSame('3.40', (string) $period->fresh()->min_gpa);
    }

    public function test_evaluation_engine_treats_internship_and_achievement_as_optional_and_enforces_min_contributions(): void {
        $campus = Campus::factory()->create();
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $academicPeriod = AcademicPeriod::factory()->create();

        $scholarship = Scholarship::factory()->create([
            'min_gpa' => 3.00,
            'min_contributions' => 6,
            'require_internship' => false,
            'require_achievement' => false,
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
            'min_ips' => null,
            'academic_weight' => 50.00,
            'contribution_weight' => 30.00,
            'internship_weight' => 20.00,
        ]);

        AcademicRecord::factory()->create([
            'student_id' => $student->id,
            'academic_period_id' => $academicPeriod->id,
            'ipk' => 3.60,
            'ips' => 3.60,
            'is_current' => true,
        ]);

        $contribCat = ContributionCategory::factory()->create([
            'code' => 'PD',
            'name' => 'Kepesertaan',
            'form_type' => ContributionFormType::ParticipantDelegate,
            'is_achievement' => false,
        ]);
        $orgCat = ContributionCategory::factory()->create([
            'code' => 'ORG_EVAL',
            'name' => 'Keanggotaan Organisasi / Komunitas',
            'form_type' => ContributionFormType::Organization,
            'is_achievement' => false,
        ]);

        // 4 regular approved contributions + 2 approved organization records -> still < 6 campus contributions
        ContributionActivity::factory()->count(4)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $contribCat->id,
            'status' => ApprovalStatus::Approved,
        ]);
        ContributionActivity::factory()->count(2)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $orgCat->id,
            'status' => ApprovalStatus::Approved,
        ]);

        $engine = app(EvaluationEngineService::class);
        $partial = $engine->evaluate($student, $period);

        // Must NOT be PendingEvaluation even with zero internship & zero achievement
        $this->assertNotNull($partial->total_score);
        $this->assertNull($partial->internship_score);
        $this->assertSame(ComplianceStatus::PartiallyCompliant, $partial->compliance_status);

        // Add 2 more regular approved contributions -> reaches 6 minimum -> Compliant!
        ContributionActivity::factory()->count(2)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $contribCat->id,
            'status' => ApprovalStatus::Approved,
        ]);

        $compliant = $engine->evaluate($student, $period);
        $this->assertSame(ComplianceStatus::Compliant, $compliant->compliance_status);
        $this->assertGreaterThan(80.0, (float) $compliant->total_score);

        // When a scholarship explicitly requires internship, missing internship DOES yield PendingEvaluation
        $strictScholarship = Scholarship::factory()->create([
            'require_internship' => true,
            'min_contributions' => 0,
        ]);
        $strictPeriod = EvaluationPeriod::factory()->create([
            'academic_period_id' => $academicPeriod->id,
            'scholarship_id' => $strictScholarship->id,
            'internship_weight' => 20.00,
        ]);
        $pending = $engine->evaluate($student, $strictPeriod);
        $this->assertSame(ComplianceStatus::PendingEvaluation, $pending->compliance_status);
        $this->assertContains('internship_assignment', $pending->missing_data ?? []);
    }

    public function test_achievements_and_contributions_are_listed_separately(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();

        $contribCat = ContributionCategory::factory()->create([
            'code' => 'COM',
            'name' => 'Kepanitiaan',
            'form_type' => ContributionFormType::Committee,
            'is_achievement' => false,
        ]);
        $orgCat = ContributionCategory::factory()->create([
            'code' => 'ORG',
            'name' => 'Keanggotaan Organisasi / Komunitas',
            'form_type' => ContributionFormType::Organization,
            'is_achievement' => false,
        ]);
        $achCat = ContributionCategory::factory()->create([
            'code' => 'ACH',
            'name' => 'Prestasi',
            'form_type' => ContributionFormType::Achievement,
            'is_achievement' => true,
        ]);

        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $contribCat->id,
            'title' => 'Panitia Seminar Kampus',
        ]);
        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $orgCat->id,
            'title' => 'Kepala Divisi BEM',
        ]);
        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $achCat->id,
            'title' => 'Juara 1 Lomba UI/UX',
        ]);

        $this->actingAs($studentUser)
            ->get(route('contributions.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.title', 'Panitia Seminar Kampus'));

        $this->actingAs($studentUser)
            ->get(route('organizations.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.title', 'Kepala Divisi BEM'));

        $this->actingAs($studentUser)
            ->get(route('achievements.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.title', 'Juara 1 Lomba UI/UX'));
    }

    public function test_campus_head_decision_forwarding_and_academic_staff_review_workflow(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $academic = User::factory()->academicStaff()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create(['min_contributions' => 0]);
        $recipient = ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);
        $period = EvaluationPeriod::factory()->create(['scholarship_id' => $scholarship->id]);

        $summary = PerformanceSummary::create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'academic_score' => 65.00,
            'contribution_score' => 50.00,
            'internship_score' => null,
            'achievement_bonus' => 0.00,
            'total_score' => 59.38,
            'compliance_status' => ComplianceStatus::PartiallyCompliant,
            'is_finalized' => false,
        ]);

        // Cannot submit continuation/cut decision before finalizing
        $this->actingAs($head)
            ->post(route('evaluations.decision', $summary->id), [
                'scholarship_decision' => 'cut',
                'scholarship_decision_note' => 'IPK di bawah standar.',
                'forward_to_academic' => true,
            ])
            ->assertSessionHasErrors('scholarship_decision');

        $summary->update(['is_finalized' => true, 'finalized_by' => $head->id, 'finalized_at' => now()]);

        // Cut requires note
        $this->actingAs($head)
            ->post(route('evaluations.decision', $summary->id), [
                'scholarship_decision' => 'cut',
                'forward_to_academic' => true,
            ])
            ->assertSessionHasErrors('scholarship_decision_note');

        // CampusHead forwards Cut decision to Tim Akademik
        $this->actingAs($head)
            ->post(route('evaluations.decision', $summary->id), [
                'scholarship_decision' => 'cut',
                'scholarship_decision_note' => 'Kontribusi tidak mencapai syarat minimum 2 semester berturut-turut.',
                'forward_to_academic' => true,
            ])
            ->assertRedirect();

        $summary->refresh();
        $this->assertSame(ScholarshipDecision::Cut, $summary->scholarship_decision);
        $this->assertSame(AcademicReviewStatus::PendingReview, $summary->academic_review_status);

        // Non-academic user cannot review academic decision
        $this->actingAs($head)
            ->post(route('evaluations.academic-review', $summary->id), ['decision' => 'approved'])
            ->assertForbidden();

        // AcademicStaff sees item in inbox & can return it (notes required on return)
        $this->actingAs($academic)
            ->get(route('academic-reviews.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('reviews', 1));

        $this->actingAs($academic)
            ->post(route('evaluations.academic-review', $summary->id), ['decision' => 'returned'])
            ->assertSessionHasErrors('academic_review_notes');

        $this->actingAs($academic)
            ->post(route('evaluations.academic-review', $summary->id), [
                'decision' => 'returned',
                'academic_review_notes' => 'Mohon lampirkan berita acara pembinaan sebelum cut.',
            ])
            ->assertRedirect();
        $this->assertSame(AcademicReviewStatus::Returned, $summary->fresh()->academic_review_status);

        // CampusHead re-submits with effective date -> AcademicStaff approves Cut -> moves to OnMonitoring (no instant revoke!)
        $effectiveDate = now()->addDays(14)->toDateString();
        $this->actingAs($head)
            ->post(route('evaluations.decision', $summary->id), [
                'scholarship_decision' => 'cut',
                'scholarship_decision_note' => 'Berita acara pembinaan terlampir, direkomendasikan Cut.',
                'decision_effective_date' => $effectiveDate,
                'forward_to_academic' => true,
            ])
            ->assertRedirect();

        $this->actingAs($academic)
            ->post(route('evaluations.academic-review', $summary->id), [
                'decision' => 'approved',
                'academic_review_notes' => 'Disetujui rapat komite akademik.',
            ])
            ->assertRedirect();

        $this->assertSame(AcademicReviewStatus::Approved, $summary->fresh()->academic_review_status);
        $this->assertSame($effectiveDate, $summary->fresh()->decision_effective_date?->toDateString());
        $this->assertSame(RecipientStatus::OnMonitoring, $recipient->fresh()->status);

        // Separate administrative revocation transitions recipient to Revoked + records lifecycle history
        $this->actingAs($head)
            ->post(route('evaluations.execute-revocation', $summary->id), [
                'notes' => 'Eksekusi SK Pencabutan Nomor 001/BJU.',
            ])
            ->assertRedirect();

        $this->assertNotNull($summary->fresh()->administrative_executed_at);
        $this->assertSame(RecipientStatus::Revoked, $recipient->fresh()->status);
        $this->assertDatabaseHas('scholarship_status_histories', [
            'scholarship_recipient_id' => $recipient->id,
            'from_status' => RecipientStatus::OnMonitoring->value,
            'to_status' => RecipientStatus::Revoked->value,
        ]);
    }

    public function test_bju_scholarship_seeder_populates_101_awardees_and_tier_criteria(): void {
        ContributionCategory::factory()->create([
            'code' => 'DIGITAL_CONTENT',
            'name' => 'Konten Digital',
            'form_type' => ContributionFormType::DigitalContent,
        ]);

        $this->seed(BjuScholarshipSeeder::class);
        // Running a second time must stay idempotent
        $this->seed(BjuScholarshipSeeder::class);

        $this->assertSame(101, Student::count());
        $this->assertSame(56, Student::where('entry_year', 2024)->count());
        $this->assertSame(45, Student::where('entry_year', 2025)->count());

        $this->assertSame(3, Scholarship::count());
        $this->assertSame(3, EvaluationPeriod::count());
        $this->assertFalse(Scholarship::where('code', 'BJU-25')->exists());

        $tier100 = Scholarship::where('code', 'BJU-100')->firstOrFail();
        $tier75 = Scholarship::where('code', 'BJU-75')->firstOrFail();
        $tier50 = Scholarship::where('code', 'BJU-50')->firstOrFail();

        $this->assertSame(100, $tier100->coverage_percentage);
        $this->assertSame(6, $tier100->min_contributions);
        $this->assertSame(4, $tier100->min_digital_contents);

        $this->assertSame(75, $tier75->coverage_percentage);
        $this->assertSame(4, $tier75->min_contributions);
        $this->assertSame(2, $tier75->min_digital_contents);

        $this->assertSame(50, $tier50->coverage_percentage);
        $this->assertSame(2, $tier50->min_contributions);
        $this->assertSame(1, $tier50->min_digital_contents);

        // Verify student with score 0.25 (64240184 Azuhri Abiya Lesmana) maps into BJU-50 as PartiallyCompliant
        $belowStandard = Student::where('nim', '64240184')->firstOrFail();
        $this->assertSame($tier50->id, $belowStandard->scholarshipRecipients()->firstOrFail()->scholarship_id);
        $this->assertSame(
            ComplianceStatus::PartiallyCompliant,
            $belowStandard->performanceSummaries()->firstOrFail()->compliance_status,
        );

        // Verify student with score 0 (44241315 Fahmi Narian) is marked Cut + Revoked
        $fahmi = Student::where('nim', '44241315')->firstOrFail();
        $this->assertSame(RecipientStatus::Revoked, $fahmi->scholarshipRecipients()->firstOrFail()->status);
        $this->assertSame(ScholarshipDecision::Cut, $fahmi->performanceSummaries()->firstOrFail()->scholarship_decision);

        foreach (['15240105', '64240184', '44241315'] as $nim) {
            $student = Student::where('nim', $nim)->with('user')->firstOrFail();
            $this->assertSame("$nim@bsi.ac.id", $student->user->email);
            $this->assertNotNull($student->user->email_verified_at);
            $this->assertTrue(Hash::check('password', $student->user->password));
        }
        $this->assertFalse(User::where('email', 'like', '%@student.bju.ac.id')->exists());
    }

    public function test_evaluation_engine_checks_min_digital_contents_independently_for_bju_tiers(): void {
        $campus = Campus::factory()->create();
        $student = Student::factory()->create(['campus_id' => $campus->id]);
        $academicPeriod = AcademicPeriod::factory()->create();

        $scholarship = Scholarship::factory()->create([
            'coverage_percentage' => 100,
            'min_gpa' => 3.00,
            'min_contributions' => 6,
            'min_digital_contents' => 4,
            'require_internship' => false,
            'require_achievement' => false,
            'academic_weight' => 40.00,
            'contribution_weight' => 40.00,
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
            'min_ips' => null,
            'academic_weight' => 40.00,
            'contribution_weight' => 40.00,
            'internship_weight' => 20.00,
        ]);

        AcademicRecord::factory()->create([
            'student_id' => $student->id,
            'academic_period_id' => $academicPeriod->id,
            'ipk' => 3.70,
            'ips' => 3.70,
            'is_current' => true,
        ]);

        $pdCat = ContributionCategory::factory()->create([
            'code' => 'PD',
            'form_type' => ContributionFormType::ParticipantDelegate,
            'is_achievement' => false,
        ]);
        $dcCat = ContributionCategory::factory()->create([
            'code' => 'DC',
            'form_type' => ContributionFormType::DigitalContent,
            'is_achievement' => false,
        ]);

        // 6 campus contributions + only 2 digital contents (< 4 required) -> PartiallyCompliant
        ContributionActivity::factory()->count(6)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $pdCat->id,
            'status' => ApprovalStatus::Approved,
        ]);
        ContributionActivity::factory()->count(2)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $dcCat->id,
            'status' => ApprovalStatus::Approved,
        ]);

        $engine = app(EvaluationEngineService::class);
        $partial = $engine->evaluate($student, $period);
        $this->assertSame(ComplianceStatus::PartiallyCompliant, $partial->compliance_status);

        // Add 2 more digital contents (total 4 digital contents + 6 contributions) -> Compliant!
        ContributionActivity::factory()->count(2)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $dcCat->id,
            'status' => ApprovalStatus::Approved,
        ]);

        $compliant = $engine->evaluate($student, $period);
        $this->assertSame(ComplianceStatus::Compliant, $compliant->compliance_status);
    }

    public function test_scholarship_update_synchronizes_open_period_targets_and_progress_summary(): void {
        $head = User::factory()->campusHead()->create();
        $campus = Campus::factory()->create();
        $academicPeriod = AcademicPeriod::factory()->create(['is_active' => true]);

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
        $achievement = ContributionCategory::factory()->create([
            'code' => 'ACHIEVEMENT',
            'name' => 'Prestasi',
            'form_type' => ContributionFormType::Achievement,
            'is_achievement' => true,
        ]);

        ['scholarships' => $scholarships, 'evalPeriods' => $evalPeriods] = BjuScholarshipSeeder::seedTiersAndPeriods($academicPeriod);
        $scholarship100 = $scholarships['1.00'];
        $period100 = $evalPeriods['1.00'];

        // Seed misaligned regular targets (1 + 2 = 3 instead of 6) then update scholarship
        $period100->contributionTargets()->updateOrCreate(
            ['contribution_category_id' => $committee->id],
            ['target_value' => 1, 'unit' => 'kegiatan', 'is_mandatory' => true],
        );
        $period100->contributionTargets()->updateOrCreate(
            ['contribution_category_id' => $participant->id],
            ['target_value' => 2, 'unit' => 'kegiatan', 'is_mandatory' => true],
        );

        $this->actingAs($head)->put(route('scholarships.update', $scholarship100->id), [
            'code' => $scholarship100->code,
            'name' => $scholarship100->name,
            'is_active' => true,
            'coverage_percentage' => 100,
            'min_gpa' => 3.00,
            'min_ips' => 2.85,
            'min_contributions' => 6,
            'min_digital_contents' => 5,
            'require_internship' => false,
            'require_achievement' => true,
            'min_achievements' => 1,
            'academic_weight' => 40,
            'contribution_weight' => 40,
            'internship_weight' => 20,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period100->id,
            'contribution_category_id' => $committee->id,
            'target_value' => 2,
        ]);
        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period100->id,
            'contribution_category_id' => $participant->id,
            'target_value' => 4,
        ]);
        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period100->id,
            'contribution_category_id' => $digital->id,
            'target_value' => 5,
        ]);
        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period100->id,
            'contribution_category_id' => $achievement->id,
            'target_value' => 1,
            'is_mandatory' => true,
        ]);

        // Student sees synchronized scholarship requirement summary on /contribution-progress
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship100->id,
            'status' => RecipientStatus::Active,
        ]);

        ContributionActivity::factory()->count(2)->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period100->id,
            'contribution_category_id' => $participant->id,
            'status' => ApprovalStatus::Approved,
        ]);
        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period100->id,
            'contribution_category_id' => $digital->id,
            'status' => ApprovalStatus::Approved,
        ]);

        $this->actingAs($studentUser)
            ->get(route('contribution-progress.index'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('selectedPeriodId', $period100->id)
                ->where('scholarshipSummary.min_contributions', 6)
                ->where('scholarshipSummary.min_digital_contents', 5)
                ->where('scholarshipSummary.items.0.approved_count', 2)
                ->where('scholarshipSummary.items.0.expected_total', 6)
                ->where('scholarshipSummary.items.1.approved_count', 1)
                ->where('scholarshipSummary.items.1.expected_total', 5)
                ->has('scholarshipSummary.items', 3)
                ->missing('progressRows'),
            );
    }
}
