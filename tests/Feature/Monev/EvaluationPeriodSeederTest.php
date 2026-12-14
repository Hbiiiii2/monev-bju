<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\UserRole;
use App\Models\AchievementLevel;
use App\Models\AchievementType;
use App\Models\Campus;
use App\Models\CampusEvent;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\IntegrationSource;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipLog;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use App\Models\PerformanceSummary;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\BjuScholarshipSeeder;
use Database\Seeders\BsdEventsAndPartnersSeeder;
use Database\Seeders\BsdInternshipPlacementsSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductionBsdSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class EvaluationPeriodSeederTest extends TestCase {
    use RefreshDatabase;

    public function test_seeders_create_exactly_three_evaluation_periods_for_100_75_and_50_percent_tiers(): void {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->seed(BjuScholarshipSeeder::class);

        $this->assertSame(3, EvaluationPeriod::withTrashed()->count());
        $this->assertSame(
            [100, 75, 50],
            Scholarship::withTrashed()
                ->orderByDesc('coverage_percentage')
                ->pluck('coverage_percentage')
                ->all(),
        );

        $periodCoverages = EvaluationPeriod::query()
            ->with('scholarship')
            ->get()
            ->map(static fn (EvaluationPeriod $period): int => (int) ($period->scholarship !== null ? $period->scholarship->coverage_percentage : 0))
            ->sortDesc()
            ->values()
            ->all();

        $this->assertSame([100, 75, 50], $periodCoverages);
        $this->assertFalse(
            Scholarship::withTrashed()->whereIn('code', ['BEA-UNGGUL', 'BJU-25'])->exists(),
        );
    }

    public function test_seeders_use_nim_at_bsi_ac_id_and_migrate_legacy_student_emails_in_place(): void {
        $campus = Campus::create([
            'code' => 'KMP-JKT',
            'name' => 'Kampus Jakarta',
            'address' => 'Jakarta',
            'is_active' => true,
        ]);

        $legacyDemoUser = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'mahasiswa@monev.ac.id',
            'password' => 'old-password',
            'role' => UserRole::Student,
            'campus_id' => $campus->id,
        ]);
        $legacyDemoStudent = Student::create([
            'user_id' => $legacyDemoUser->id,
            'campus_id' => $campus->id,
            'nim' => '2024010001',
            'study_program' => 'Teknik Informatika',
            'entry_year' => 2024,
        ]);

        $legacyBjuUser = User::factory()->create([
            'name' => 'Esmeralda',
            'email' => '15240105@student.bju.ac.id',
            'password' => 'old-password',
            'role' => UserRole::Student,
            'campus_id' => $campus->id,
        ]);

        $this->seed(DatabaseSeeder::class);

        $legacyDemoUser->refresh();
        $legacyDemoStudent->refresh();
        $legacyBjuUser->refresh();

        $this->assertSame('2024010001@bsi.ac.id', $legacyDemoUser->email);
        $this->assertTrue(Hash::check('password', $legacyDemoUser->password));
        $this->assertSame($legacyDemoUser->id, $legacyDemoStudent->user_id);

        $this->assertSame('15240105@bsi.ac.id', $legacyBjuUser->email);
        $this->assertTrue(Hash::check('password', $legacyBjuUser->password));

        $this->assertSame(1, User::where('email', '2024010001@bsi.ac.id')->count());
        $this->assertSame(1, User::where('email', '15240105@bsi.ac.id')->count());
        $this->assertFalse(User::where('email', 'mahasiswa@monev.ac.id')->exists());
        $this->assertFalse(User::where('email', 'like', '%@student.bju.ac.id')->exists());

        $students = Student::with('user')->get();
        $this->assertGreaterThanOrEqual(105, $students->count());
        foreach ($students as $student) {
            $this->assertSame("{$student->nim}@bsi.ac.id", $student->user->email);
        }
    }

    public function test_bsd_events_and_partners_seeder_is_idempotent_and_links_mentors_to_partners(): void {
        $this->seed(BsdEventsAndPartnersSeeder::class);
        $this->seed(BsdEventsAndPartnersSeeder::class);

        $bsdCampus = Campus::where('code', 'KMP-BSD')->firstOrFail();

        $this->assertSame(29, CampusEvent::where('campus_id', $bsdCampus->id)->count());
        $this->assertDatabaseHas('campus_events', [
            'campus_id' => $bsdCampus->id,
            'name' => 'UBSI Alumni Padel Day 2026',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('campus_events', [
            'campus_id' => $bsdCampus->id,
            'name' => 'BSI Flash',
            'is_active' => true,
        ]);

        $partnerSpecs = BsdEventsAndPartnersSeeder::partnerSpecs();
        $this->assertCount(7, $partnerSpecs);
        $this->assertSame(7, InternshipPartner::count());

        foreach ($partnerSpecs as $spec) {
            $partner = InternshipPartner::where('name', $spec['name'])->firstOrFail();
            $mentor = User::where('email', $spec['email'])->firstOrFail();

            $this->assertSame(UserRole::InternshipPic, $mentor->role);
            $this->assertSame($partner->id, $mentor->internship_partner_id);
            $this->assertSame($bsdCampus->id, $mentor->campus_id);
            $this->assertTrue($mentor->is_active);
            $this->assertTrue(Hash::check('password', $mentor->password));
        }
    }

    public function test_bju_seeder_migrates_legacy_bsd_campus_head_to_mahfud_account(): void {
        $campus = Campus::create([
            'code' => 'KMP-BSD',
            'name' => 'Kampus BSD & Ciputat',
            'address' => 'Tangerang Selatan',
            'is_active' => true,
        ]);

        $legacyHead = User::factory()->create([
            'name' => 'Dr. Bambang Wijanarko',
            'email' => 'kepala.bsd@monev.ac.id',
            'password' => 'old-password',
            'role' => UserRole::CampusHead,
            'campus_id' => $campus->id,
        ]);

        $this->seed(BjuScholarshipSeeder::class);

        $legacyHead->refresh();

        $this->assertSame('mahfud@bsi.ac.id', $legacyHead->email);
        $this->assertSame('Mahfud', $legacyHead->name);
        $this->assertSame(UserRole::CampusHead, $legacyHead->role);
        $this->assertSame($campus->id, $legacyHead->campus_id);
        $this->assertTrue(Hash::check('password', $legacyHead->password));
        $this->assertFalse(User::where('email', 'kepala.bsd@monev.ac.id')->exists());
    }

    public function test_production_bsd_seeder_is_idempotent_and_contains_only_clean_bsd_production_data(): void {
        $this->seed(ProductionBsdSeeder::class);
        $this->seed(ProductionBsdSeeder::class);

        $this->assertSame(1, Campus::count());
        $bsdCampus = Campus::where('code', 'KMP-BSD')->firstOrFail();

        $head = User::where('email', 'mahfud@bsi.ac.id')->firstOrFail();
        $this->assertSame(UserRole::CampusHead, $head->role);
        $this->assertSame($bsdCampus->id, $head->campus_id);
        $this->assertTrue(Hash::check('password', $head->password));

        $this->assertSame(5, ContributionCategory::where('is_active', true)->count());
        $this->assertSame(3, Scholarship::count());
        $this->assertSame(3, EvaluationPeriod::count());
        $this->assertSame(5, AchievementLevel::count());
        $this->assertSame(7, AchievementType::count());
        $this->assertSame(5, InternshipEvaluationCriterion::count());
        $this->assertSame(100.0, (float) InternshipEvaluationCriterion::sum('weight'));
        $this->assertSame(2, IntegrationSource::count());

        $this->assertSame(145, Student::count());
        foreach (Student::with('user')->get() as $student) {
            $this->assertSame($bsdCampus->id, $student->campus_id);
            $this->assertSame("{$student->nim}@bsi.ac.id", $student->user->email);
        }

        $this->assertSame(29, CampusEvent::where('campus_id', $bsdCampus->id)->count());
        $this->assertSame(7, InternshipPartner::count());
        $this->assertSame(7, InternshipProgram::count());
        $this->assertSame(7, User::where('role', UserRole::InternshipPic)->count());
        $this->assertSame(131, InternshipAssignment::count());
        $this->assertSame(131, InternshipAssignmentMember::where('is_active', true)->count());

        $this->assertSame(0, PerformanceSummary::count());
        $this->assertSame(0, ContributionActivity::count());
        $this->assertSame(0, InternshipLog::count());
    }

    public function test_bsd_internship_placements_seeder_is_idempotent_and_enables_logbook_submission(): void {
        $this->seed(BjuScholarshipSeeder::class);
        $this->seed(BsdInternshipPlacementsSeeder::class);
        $this->seed(BsdInternshipPlacementsSeeder::class);

        $this->assertSame(131, InternshipAssignment::count());
        $this->assertSame(131, InternshipAssignmentMember::where('is_active', true)->count());

        $expectedPerUnit = [
            'TANGERANG HITZ' => 25,
            'BSD HITZ' => 24,
            'DCC' => 11,
            'NON AKADEMIK' => 9,
            'KIAN EO' => 44,
            'MARKOM' => 18,
        ];

        foreach ($expectedPerUnit as $partnerName => $expectedCount) {
            $actualCount = InternshipAssignment::query()
                ->whereHas('program.partner', static fn (Builder $q): Builder => $q->where('name', $partnerName))
                ->count();
            $this->assertSame($expectedCount, $actualCount, "Unexpected assignment count for unit $partnerName");
        }

        foreach (['15240521', '44241697'] as $dualNim) {
            $dualStudent = Student::where('nim', $dualNim)->firstOrFail();
            $partnerNames = InternshipAssignment::query()
                ->with('program.partner')
                ->where('student_id', $dualStudent->id)
                ->get()
                ->map(static fn (InternshipAssignment $a): string => $a->program?->partner?->name ?? '')
                ->sort()
                ->values()
                ->all();

            $this->assertSame(['KIAN EO', 'TANGERANG HITZ'], $partnerNames);
        }

        $this->assertTrue(Student::where('nim', '64250244')->exists());
        $this->assertFalse(Student::where('nim', '64240244')->exists());

        // Verify both a new Angkatan 2026 student and an existing BJU student can view & submit logbooks
        foreach ([
            ['nim' => '44260223', 'title' => 'Liputan Lapangan Tangerang Hitz'],
            ['nim' => '15240105', 'title' => 'Produksi Konten Berita Kampus'],
        ] as $case) {
            $student = Student::with('user')->where('nim', $case['nim'])->firstOrFail();
            $studentUser = $student->user;

            $this->actingAs($studentUser)
                ->get(route('internship-logs.index'))
                ->assertOk()
                ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                    ->where('isStudent', true)
                    ->where('canCreate', true)
                    ->has('assignmentOptions', 1));

            $assignment = InternshipAssignment::where('student_id', $student->id)->firstOrFail();

            $this->actingAs($studentUser)
                ->post(route('internship-logs.store'), [
                    'internship_assignment_id' => $assignment->id,
                    'started_at' => '2026-10-15T09:00',
                    'ended_at' => '2026-10-15T12:00',
                    'title' => $case['title'],
                    'work_description' => 'Dokumentasi aktivitas harian magang.',
                    'submit_now' => true,
                ])
                ->assertRedirect();

            $this->assertDatabaseHas('internship_logs', [
                'internship_assignment_id' => $assignment->id,
                'title' => $case['title'],
            ]);
        }
    }
}
