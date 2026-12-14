<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AcademicReviewStatus;
use App\Enums\AcademicSemester;
use App\Enums\ComplianceStatus;
use App\Enums\EvaluationPeriodStatus;
use App\Enums\InternshipAggregationMethod;
use App\Enums\OrganizationType;
use App\Enums\RecipientStatus;
use App\Enums\ScholarshipDecision;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipProgram;
use App\Models\Organization;
use App\Models\PerformanceSummary;
use App\Models\Scholarship;
use App\Models\ScholarshipAppeal;
use App\Models\ScholarshipRecipient;
use App\Models\ScholarshipStatusHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds Beasiswa Jalur Undangan (BJU) tiers (100%, 75%, 50%),
 * Kampus BSD & Ciputat accounts, and all 101 awardees (56 Angkatan I 2024 + 45 Angkatan II 2025).
 */
class BjuScholarshipSeeder extends Seeder {
    /**
     * @return array<string, array{code: string, name: string, coverage: int, min_contributions: int, min_digital_contents: int, description: string}>
     */
    private static function tierSpecs(): array {
        return [
            '1.00' => [
                'code' => 'BJU-100',
                'name' => 'Beasiswa Jalur Undangan 100%',
                'coverage' => 100,
                'min_contributions' => 6,
                'min_digital_contents' => 4,
                'description' => 'Ketentuan BJU 100%: 6 kontribusi kampus, 4 konten digital, dan empowering.',
            ],
            '0.75' => [
                'code' => 'BJU-75',
                'name' => 'Beasiswa Jalur Undangan 75%',
                'coverage' => 75,
                'min_contributions' => 4,
                'min_digital_contents' => 2,
                'description' => 'Ketentuan BJU 75%: 4 kontribusi kampus, 2 konten digital, dan empowering.',
            ],
            '0.50' => [
                'code' => 'BJU-50',
                'name' => 'Beasiswa Jalur Undangan 50%',
                'coverage' => 50,
                'min_contributions' => 2,
                'min_digital_contents' => 1,
                'description' => 'Ketentuan BJU 50%: 2 kontribusi kampus, 1 konten digital, dan empowering.',
            ],
        ];
    }

    /**
     * Upserts the 3 canonical BJU scholarship tiers (100%, 75%, 50%) and their 3 evaluation periods,
     * and reconciles any legacy seeded periods/tiers (BEA-UNGGUL, BJU-25, or older period splits).
     *
     * @return array{scholarships: array<string, Scholarship>, evalPeriods: array<string, EvaluationPeriod>}
     */
    public static function seedTiersAndPeriods(AcademicPeriod $academicPeriod): array {
        $digitalCategory = ContributionCategory::where('code', 'DIGITAL_CONTENT')->first();

        /** @var array<string, Scholarship> $scholarships */
        $scholarships = [];
        /** @var array<string, EvaluationPeriod> $evalPeriods */
        $evalPeriods = [];

        foreach (self::tierSpecs() as $tierKey => $spec) {
            $scholarship = Scholarship::updateOrCreate(
                ['code' => $spec['code']],
                [
                    'name' => $spec['name'],
                    'description' => $spec['description'],
                    'is_active' => true,
                    'coverage_percentage' => $spec['coverage'],
                    'min_gpa' => 3.00,
                    'min_ips' => 2.85,
                    'min_contributions' => $spec['min_contributions'],
                    'min_digital_contents' => $spec['min_digital_contents'],
                    'require_internship' => false,
                    'require_achievement' => false,
                    'min_achievements' => 0,
                    'academic_weight' => 40.00,
                    'contribution_weight' => 40.00,
                    'internship_weight' => 20.00,
                    'achievement_bonus_points' => 5.00,
                    'achievement_bonus_cap' => 10.00,
                ],
            );
            $scholarships[$tierKey] = $scholarship;

            $evalPeriod = EvaluationPeriod::updateOrCreate(
                [
                    'academic_period_id' => $academicPeriod->id,
                    'scholarship_id' => $scholarship->id,
                ],
                [
                    'name' => "Evaluasi BJU {$spec['coverage']}% — $academicPeriod->name",
                    'starts_at' => $academicPeriod->starts_at,
                    'ends_at' => $academicPeriod->ends_at,
                    'status' => EvaluationPeriodStatus::Open,
                    'min_gpa' => 3.00,
                    'min_ips' => 2.85,
                    'require_all_contribution_categories' => false,
                    'internship_aggregation_method' => InternshipAggregationMethod::Average,
                    'academic_weight' => 40.00,
                    'contribution_weight' => 40.00,
                    'internship_weight' => 20.00,
                    'achievement_bonus_points' => 5.00,
                    'achievement_bonus_cap' => 10.00,
                    'policy_version' => 1,
                    'policy_notes' => $spec['description'],
                ],
            );
            $evalPeriods[$tierKey] = $evalPeriod;

            if ($digitalCategory instanceof ContributionCategory) {
                ContributionTarget::updateOrCreate(
                    [
                        'evaluation_period_id' => $evalPeriod->id,
                        'contribution_category_id' => $digitalCategory->id,
                    ],
                    [
                        'target_value' => $spec['min_digital_contents'],
                        'unit' => 'konten',
                        'is_mandatory' => true,
                    ],
                );
            }
        }

        self::reconcileLegacySeededPeriods($scholarships, $evalPeriods);

        return [
            'scholarships' => $scholarships,
            'evalPeriods' => $evalPeriods,
        ];
    }

    /**
     * Upserts a student user account with the canonical `{nim}@bsi.ac.id` email and password,
     * safely migrating any legacy seeded email in-place without duplicating User rows.
     */
    public static function upsertStudentAccount(
        string $nim,
        string $name,
        int $campusId,
        string $studyProgram,
        int $entryYear,
        ?string $passwordHash = null,
        ?string $legacyEmail = null,
    ): Student {
        $email = "$nim@bsi.ac.id";
        $hashedPassword = $passwordHash ?? Hash::make('password');

        $existingStudent = Student::withTrashed()->where('nim', $nim)->first();

        $user = User::withTrashed()->where('email', $email)->first();
        if (!$user instanceof User && $existingStudent instanceof Student) {
            $user = User::withTrashed()->find($existingStudent->user_id);
        }
        if (!$user instanceof User && $legacyEmail !== null) {
            $user = User::withTrashed()->where('email', $legacyEmail)->first();
        }
        if (!$user instanceof User) {
            $user = User::withTrashed()->where('email', "$nim@student.bju.ac.id")->first();
        }

        if ($user instanceof User) {
            if ($user->trashed()) {
                $user->restore();
            }
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $hashedPassword,
                'role' => UserRole::Student,
                'campus_id' => $campusId,
                'is_active' => true,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $hashedPassword,
                'role' => UserRole::Student,
                'campus_id' => $campusId,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
        }

        if ($existingStudent instanceof Student) {
            if ($existingStudent->trashed()) {
                $existingStudent->restore();
            }
            $existingStudent->update([
                'user_id' => $user->id,
                'campus_id' => $campusId,
                'study_program' => $studyProgram,
                'entry_year' => $entryYear,
                'status' => StudentStatus::Active,
            ]);

            return $existingStudent;
        }

        return Student::create([
            'nim' => $nim,
            'user_id' => $user->id,
            'campus_id' => $campusId,
            'study_program' => $studyProgram,
            'entry_year' => $entryYear,
            'status' => StudentStatus::Active,
        ]);
    }

    /**
     * Reassigns rows from legacy seeded periods/tiers (BEA-UNGGUL, BJU-25, or earlier period splits)
     * into the 3 canonical evaluation periods (100%, 75%, 50%) so re-seeding stays clean without migrate:fresh.
     *
     * @param  array<string, Scholarship>  $scholarships
     * @param  array<string, EvaluationPeriod>  $evalPeriods
     */
    private static function reconcileLegacySeededPeriods(array $scholarships, array $evalPeriods): void {
        $canonicalIds = [
            $evalPeriods['1.00']->id,
            $evalPeriods['0.75']->id,
            $evalPeriods['0.50']->id,
        ];

        $tierByScholarshipCode = [
            'BEA-UNGGUL' => '1.00',
            'BJU-100' => '1.00',
            'BJU-75' => '0.75',
            'BJU-50' => '0.50',
            'BJU-25' => '0.50',
        ];

        $legacyPeriods = EvaluationPeriod::withTrashed()
            ->with('scholarship')
            ->whereNotIn('id', $canonicalIds)
            ->get();

        foreach ($legacyPeriods as $legacyPeriod) {
            $scholarshipCode = $legacyPeriod->scholarship !== null ? $legacyPeriod->scholarship->code : null;
            $targetTier = $scholarshipCode !== null ? ($tierByScholarshipCode[$scholarshipCode] ?? null) : null;
            if ($targetTier === null) {
                continue;
            }

            $targetPeriod = $evalPeriods[$targetTier];

            ContributionActivity::withTrashed()
                ->where('evaluation_period_id', $legacyPeriod->id)
                ->update(['evaluation_period_id' => $targetPeriod->id]);

            InternshipProgram::withTrashed()
                ->where('evaluation_period_id', $legacyPeriod->id)
                ->update(['evaluation_period_id' => $targetPeriod->id]);

            InternshipAssignment::withTrashed()
                ->where('evaluation_period_id', $legacyPeriod->id)
                ->update(['evaluation_period_id' => $targetPeriod->id]);

            ActivityLog::where('subject_type', EvaluationPeriod::class)
                ->where('subject_id', $legacyPeriod->id)
                ->update(['subject_id' => $targetPeriod->id]);

            $legacySummaries = PerformanceSummary::where('evaluation_period_id', $legacyPeriod->id)->get();
            foreach ($legacySummaries as $legacySummary) {
                $canonicalSummary = PerformanceSummary::where('student_id', $legacySummary->student_id)
                    ->where('evaluation_period_id', $targetPeriod->id)
                    ->first();

                if ($canonicalSummary instanceof PerformanceSummary) {
                    ScholarshipAppeal::where('performance_summary_id', $legacySummary->id)
                        ->update(['performance_summary_id' => $canonicalSummary->id]);
                    ScholarshipStatusHistory::where('performance_summary_id', $legacySummary->id)
                        ->update(['performance_summary_id' => $canonicalSummary->id]);
                    $legacySummary->delete();
                } else {
                    $legacySummary->update(['evaluation_period_id' => $targetPeriod->id]);
                }
            }

            ContributionTarget::where('evaluation_period_id', $legacyPeriod->id)->delete();
            $legacyPeriod->forceDelete();
        }

        foreach (['BEA-UNGGUL' => '1.00', 'BJU-25' => '0.50'] as $legacyCode => $targetTier) {
            $legacyScholarship = Scholarship::withTrashed()->where('code', $legacyCode)->first();
            if (!$legacyScholarship instanceof Scholarship) {
                continue;
            }

            $targetScholarship = $scholarships[$targetTier];
            $legacyRecipients = ScholarshipRecipient::withTrashed()
                ->where('scholarship_id', $legacyScholarship->id)
                ->get();

            foreach ($legacyRecipients as $legacyRecipient) {
                $existingRecipient = ScholarshipRecipient::withTrashed()
                    ->where('student_id', $legacyRecipient->student_id)
                    ->where('scholarship_id', $targetScholarship->id)
                    ->first();

                if ($existingRecipient instanceof ScholarshipRecipient) {
                    ScholarshipStatusHistory::where('scholarship_recipient_id', $legacyRecipient->id)
                        ->update(['scholarship_recipient_id' => $existingRecipient->id]);
                    $legacyRecipient->forceDelete();
                } else {
                    $legacyRecipient->update(['scholarship_id' => $targetScholarship->id]);
                }
            }

            $hasRemainingPeriods = EvaluationPeriod::withTrashed()
                ->where('scholarship_id', $legacyScholarship->id)
                ->exists();
            $hasRemainingRecipients = ScholarshipRecipient::withTrashed()
                ->where('scholarship_id', $legacyScholarship->id)
                ->exists();

            if (!$hasRemainingPeriods && !$hasRemainingRecipients) {
                $legacyScholarship->forceDelete();
            }
        }
    }

    public static function seedBsdCampus(): Campus {
        return Campus::updateOrCreate(
            ['code' => 'KMP-BSD'],
            [
                'name' => 'Kampus BSD & Ciputat',
                'address' => 'Kampus BSD & Ciputat, Tangerang Selatan',
                'is_active' => true,
            ],
        );
    }

    public static function upsertBsdCampusHead(Campus $bsdCampus, ?string $passwordHash = null): User {
        $hashedPassword = $passwordHash ?? Hash::make('password');

        $head = User::withTrashed()->where('email', 'mahfud@bsi.ac.id')->first()
            ?? User::withTrashed()->where('email', 'kepala.bsd@monev.ac.id')->first();

        $attributes = [
            'name' => 'Mahfud',
            'email' => 'mahfud@bsi.ac.id',
            'password' => $hashedPassword,
            'role' => UserRole::CampusHead,
            'campus_id' => $bsdCampus->id,
            'is_active' => true,
        ];

        if ($head instanceof User) {
            if ($head->trashed()) {
                $head->restore();
            }
            $head->forceFill([
                ...$attributes,
                'email_verified_at' => $head->email_verified_at ?? now(),
            ])->save();

            return $head;
        }

        $newHead = new User;
        $newHead->forceFill([
            ...$attributes,
            'email_verified_at' => now(),
        ])->save();

        return $newHead;
    }

    public static function tierKeyForScore(float $score): string {
        return match (true) {
            $score >= 1.0 => '1.00',
            $score >= 0.75 => '0.75',
            default => '0.50',
        };
    }

    public function run(): void {
        $passwordHash = Hash::make('password');

        DB::transaction(function () use ($passwordHash): void {
            $bsdCampus = self::seedBsdCampus();

            $bsdHead = self::upsertBsdCampusHead($bsdCampus, $passwordHash);

            $bsdAcademic = User::firstOrCreate(
                ['email' => 'akademik.bsd@monev.ac.id'],
                [
                    'name' => 'Dr. Lestari Handayani',
                    'password' => $passwordHash,
                    'role' => UserRole::AcademicStaff,
                    'campus_id' => $bsdCampus->id,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            User::firstOrCreate(
                ['email' => 'pic.bsd@monev.ac.id'],
                [
                    'name' => 'Hendro Pratama, M.Kom',
                    'password' => $passwordHash,
                    'role' => UserRole::InternshipPic,
                    'campus_id' => $bsdCampus->id,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $bsdHimaChair = User::firstOrCreate(
                ['email' => 'hima.bsd@monev.ac.id'],
                [
                    'name' => 'Ketua HIMA Informatika BSD',
                    'password' => $passwordHash,
                    'role' => UserRole::OrganizationChair,
                    'campus_id' => $bsdCampus->id,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            Organization::updateOrCreate(
                ['code' => 'HIMA-IF-BSD'],
                [
                    'campus_id' => $bsdCampus->id,
                    'chair_user_id' => $bsdHimaChair->id,
                    'name' => 'HIMA Informatika BSD',
                    'type' => OrganizationType::Hima,
                    'is_active' => true,
                ],
            );

            $activeAcademicPeriod = AcademicPeriod::where('is_active', true)->first()
                ?? AcademicPeriod::firstOrCreate(
                    ['code' => '2026-1'],
                    [
                        'name' => 'Semester Ganjil 2026/2027',
                        'year' => 2026,
                        'semester' => AcademicSemester::Odd,
                        'starts_at' => '2026-09-01',
                        'ends_at' => '2027-01-31',
                        'is_active' => true,
                    ],
                );

            ['scholarships' => $scholarships, 'evalPeriods' => $evalPeriods] = self::seedTiersAndPeriods($activeAcademicPeriod);

            foreach (self::studentDataset() as $idx => $row) {
                [$nim, $name, $studyProgram, $entryYear, $score] = $row;
                $tierKey = self::tierKeyForScore($score);

                $targetScholarship = $scholarships[$tierKey];
                $targetEvalPeriod = $evalPeriods[$tierKey];

                $student = self::upsertStudentAccount(
                    $nim,
                    $name,
                    $bsdCampus->id,
                    $studyProgram,
                    $entryYear,
                    $passwordHash,
                );

                $isCut = $score <= 0.0;
                $isBelowStandard = !$isCut && $score < 0.50;

                ScholarshipRecipient::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'scholarship_id' => $targetScholarship->id,
                    ],
                    [
                        'started_at' => $entryYear === 2024 ? '2024-09-01' : '2025-09-01',
                        'ended_at' => $isCut ? '2026-07-31' : ($entryYear === 2024 ? '2028-08-31' : '2029-08-31'),
                        'status' => $isCut ? RecipientStatus::Revoked : RecipientStatus::Active,
                        'notes' => "Beasiswa BJU {$targetScholarship->coverage_percentage}% (Angkatan $entryYear)",
                    ],
                );

                // Leave the last 5 Angkatan II rows awaiting Tim Akademik review as ready demo items
                $isPendingAcademicDemo = !$isCut && $entryYear === 2025 && $idx >= 96;

                $academicScore = match (true) {
                    $isCut => 45.00,
                    $isBelowStandard => 62.50,
                    $tierKey === '1.00' => 92.50,
                    $tierKey === '0.75' => 84.00,
                    default => 76.00,
                };
                $contributionScore = match (true) {
                    $isCut => 0.00,
                    $isBelowStandard => 25.00,
                    default => (float) $targetScholarship->coverage_percentage,
                };
                $totalScore = match (true) {
                    $isCut => 22.50,
                    $isBelowStandard => 43.75,
                    $tierKey === '1.00' => 96.25,
                    $tierKey === '0.75' => 79.50,
                    default => 63.00,
                };

                PerformanceSummary::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'evaluation_period_id' => $targetEvalPeriod->id,
                    ],
                    [
                        'academic_score' => $academicScore,
                        'contribution_score' => $contributionScore,
                        'internship_score' => null,
                        'achievement_bonus' => 0.00,
                        'total_score' => $totalScore,
                        'compliance_status' => $isCut
                            ? ComplianceStatus::NonCompliant
                            : ($score >= 0.50 ? ComplianceStatus::Compliant : ComplianceStatus::PartiallyCompliant),
                        'compliance_details' => [
                            [
                                'key' => 'min_contributions',
                                'label' => 'Minimal Kontribusi Kampus',
                                'passed' => !$isCut && !$isBelowStandard,
                                'actual' => $isCut ? 0 : ($isBelowStandard ? 1 : $targetScholarship->min_contributions),
                                'required' => $targetScholarship->min_contributions,
                            ],
                            [
                                'key' => 'min_digital_contents',
                                'label' => 'Minimal Konten Digital',
                                'passed' => !$isCut,
                                'actual' => $isCut ? 0 : $targetScholarship->min_digital_contents,
                                'required' => $targetScholarship->min_digital_contents,
                            ],
                        ],
                        'missing_data' => [],
                        'is_finalized' => true,
                        'policy_snapshot' => [
                            'policy_version' => 1,
                            'coverage_percentage' => $targetScholarship->coverage_percentage,
                            'min_contributions' => $targetScholarship->min_contributions,
                            'min_digital_contents' => $targetScholarship->min_digital_contents,
                            'require_internship' => false,
                            'require_achievement' => false,
                        ],
                        'finalized_by' => $bsdHead->id,
                        'finalized_at' => now()->subDays(5),
                        'evaluator_notes' => "Hasil evaluasi $activeAcademicPeriod->name Kampus BSD & Ciputat.",
                        'scholarship_decision' => $isCut ? ScholarshipDecision::Cut : ScholarshipDecision::Continue,
                        'scholarship_decision_note' => match (true) {
                            $isCut => 'Hasil akhir evaluasi 0% — beasiswa dihentikan.',
                            $isBelowStandard => 'Perlu pembinaan — capaian evaluasi 25% pada skema BJU 50%.',
                            default => "Direkomendasikan melanjutkan program $targetScholarship->name.",
                        },
                        'decision_by' => $bsdHead->id,
                        'decision_at' => now()->subDays(3),
                        'academic_review_status' => $isPendingAcademicDemo
                            ? AcademicReviewStatus::PendingReview
                            : AcademicReviewStatus::Approved,
                        'academic_reviewed_by' => $isPendingAcademicDemo ? null : $bsdAcademic->id,
                        'academic_reviewed_at' => $isPendingAcademicDemo ? null : now()->subDays(2),
                        'academic_review_notes' => $isPendingAcademicDemo
                            ? null
                            : "Tervalidasi sesuai hasil evaluasi $activeAcademicPeriod->name.",
                    ],
                );
            }
        });
    }

    /**
     * Complete 101-student dataset from HASIL EVALUASI MAHASISWA BEASISWA BJU (Angkatan I 2024 & II 2025).
     *
     * @return list<array{0: string, 1: string, 2: string, 3: int, 4: float}>
     */
    public static function studentDataset(): array {
        return [
            // KAMPUS BSD DAN CIPUTAT (ANGKATAN I TAHUN 2024) - SEMESTER GENAP 2025-2026 (56 mahasiswa)
            ['15240105', 'Esmeralda Patricia Tiorida Sarumpaet', 'Informatika', 2024, 1.00],
            ['15240129', 'Ananda Satria Maulana', 'Informatika', 2024, 1.00],
            ['15240133', 'Ahmad Habibi', 'Informatika', 2024, 1.00],
            ['15240135', 'Muhammad Afif', 'Informatika', 2024, 0.75],
            ['15240521', 'IRZA DWI PUTRA SUBIANTORO', 'Informatika', 2024, 1.00],
            ['15240683', 'Teuku Achmad Rizkhan Naufal Ramadhan', 'Informatika', 2024, 0.75],
            ['15240813', 'Muhammad Wiranto sujono', 'Informatika', 2024, 1.00],
            ['17240100', 'Abdullah Jefry Ardiansyah', 'Teknologi Informasi', 2024, 1.00],
            ['17240115', 'Dimas Febriana', 'Teknologi Informasi', 2024, 0.50],
            ['17240122', 'Rifqi Nurdiansah', 'Teknologi Informasi', 2024, 0.50],
            ['17240139', 'Dwi Farhan Syahputra', 'Teknologi Informasi', 2024, 0.50],
            ['17240151', 'Muhammad Surya Triabadi', 'Teknologi Informasi', 2024, 1.00],
            ['17240283', 'M.kamal mufit', 'Teknologi Informasi', 2024, 0.50],
            ['17240346', 'Muhammad Faturohman', 'Teknologi Informasi', 2024, 0.50],
            ['17240434', 'Ari Ramadhan', 'Teknologi Informasi', 2024, 0.50],
            ['19240253', 'Danang Setiaji', 'Sistem Informasi', 2024, 1.00],
            ['19240306', 'Farell Okthara Yostan', 'Sistem Informasi', 2024, 1.00],
            ['19240308', 'Muhamad Bima Pasha Ramadhan', 'Sistem Informasi', 2024, 0.75],
            ['19240331', 'Muhammad Suprayogi', 'Sistem Informasi', 2024, 0.50],
            ['19240396', 'hafizh nurfathir rahman', 'Sistem Informasi', 2024, 0.50],
            ['19240959', 'Dhiyaul Rahadatul Aisyi', 'Sistem Informasi', 2024, 1.00],
            ['19241342', "Daffa' Galih Pratama", 'Sistem Informasi', 2024, 0.75],
            ['19241851', 'Ana Suryana', 'Sistem Informasi', 2024, 1.00],
            ['44240164', 'Raden Roro Dinda Siti Rizkya Noegroho', 'Ilmu Komunikasi', 2024, 1.00],
            ['44240246', 'Fathul Aqli Az-zaky', 'Ilmu Komunikasi', 2024, 0.50],
            ['44240272', 'Dewi Citra Lestari', 'Ilmu Komunikasi', 2024, 0.75],
            ['44240275', 'Muhammad Varicello Nagradaputra', 'Ilmu Komunikasi', 2024, 0.50],
            ['44240276', 'Nadia Eka Putri', 'Ilmu Komunikasi', 2024, 0.50],
            ['44240360', 'Nadia Syakira Aurellia', 'Ilmu Komunikasi', 2024, 1.00],
            ['44240410', 'Febbiyanti Sutrisno', 'Ilmu Komunikasi', 2024, 1.00],
            ['44240574', 'Lulu Karimah', 'Ilmu Komunikasi', 2024, 1.00],
            ['44240856', 'Antonio Accursio Jannuar Doja', 'Ilmu Komunikasi', 2024, 1.00],
            ['44241284', 'Dara Narurita Dewi', 'Ilmu Komunikasi', 2024, 1.00],
            ['44241315', 'Fahmi Narian', 'Ilmu Komunikasi', 2024, 0.00],
            ['44241507', 'Intan Rizqie Az-Zahra', 'Ilmu Komunikasi', 2024, 1.00],
            ['44241527', 'Bakhtiar Jundi Palaloy', 'Ilmu Komunikasi', 2024, 0.50],
            ['44241586', 'Eliyana Anturi', 'Ilmu Komunikasi', 2024, 1.00],
            ['44241697', 'WAHYUDI', 'Ilmu Komunikasi', 2024, 0.75],
            ['64240184', 'Azuhri Abiya Lesmana', 'Manajemen', 2024, 0.25],
            ['64240212', 'Meylani Sukardi Putri', 'Manajemen', 2024, 1.00],
            ['64240249', 'Egi Adha Putra', 'Manajemen', 2024, 1.00],
            ['64240271', 'Dina Yuniar', 'Manajemen', 2024, 1.00],
            ['64240275', 'Hosea Kristian Sirait', 'Manajemen', 2024, 1.00],
            ['64240278', 'Neti Setiyawati', 'Manajemen', 2024, 1.00],
            ['64240317', 'Eka Fitriyani', 'Manajemen', 2024, 1.00],
            ['64240326', 'Mellinda', 'Manajemen', 2024, 0.75],
            ['64240334', 'Gracia Natalia Paulus', 'Manajemen', 2024, 1.00],
            ['64240344', 'ade putra andrian', 'Manajemen', 2024, 1.00],
            ['64240349', 'Muhamad Alfandi', 'Manajemen', 2024, 0.75],
            ['64240358', 'Helmi palja', 'Manajemen', 2024, 1.00],
            ['64240366', 'Syakira Zahra Najwa', 'Manajemen', 2024, 1.00],
            ['64240377', 'ALFA NADIANSAH', 'Manajemen', 2024, 1.00],
            ['64240388', 'Ahmad Nurman', 'Manajemen', 2024, 0.50],
            ['64240502', 'Mutiara Cantika Dewi', 'Manajemen', 2024, 0.50],
            ['64240788', 'Salsabilla Jasmine Azzahra', 'Manajemen', 2024, 0.75],
            ['64241499', 'Maya Nurlita', 'Manajemen', 2024, 0.50],
            // KAMPUS BSD (ANGKATAN II TAHUN 2025) - SEMESTER GENAP 2025-2026 (45 mahasiswa)
            ['15250151', 'M. Abid Rizky Ardiansyah', 'Informatika', 2025, 0.75],
            ['15250230', 'Abiezar bagus Satria', 'Informatika', 2025, 0.75],
            ['15250285', 'Jhonatan Valentino Oloan Nadeak', 'Informatika', 2025, 0.25],
            ['15250508', 'Tri Ayu Wulandari', 'Informatika', 2025, 0.75],
            ['15250720', 'Ainaya Aghnia', 'Informatika', 2025, 0.50],
            ['15250781', 'Razzak Minal Anshor', 'Informatika', 2025, 0.75],
            ['15250818', 'Angel Trivena Zendrato', 'Informatika', 2025, 0.50],
            ['15250838', 'ADITYA RIZQI PUTRA', 'Informatika', 2025, 0.75],
            ['15250868', 'Trisna', 'Informatika', 2025, 0.50],
            ['17250105', 'ANDREAS BAGASAN H P', 'Teknologi Informasi', 2025, 0.75],
            ['17250136', 'Agus Ravi Setiawan', 'Teknologi Informasi', 2025, 1.00],
            ['17250156', 'Muhamad andika putra', 'Teknologi Informasi', 2025, 0.75],
            ['17250183', 'Dyhar Rayhan', 'Teknologi Informasi', 2025, 0.50],
            ['17250303', 'Muhamad Arif Saputra', 'Teknologi Informasi', 2025, 0.50],
            ['17250393', 'MUHAMAD FADLI PRATAMA', 'Teknologi Informasi', 2025, 0.75],
            ['17250450', 'Muhamad Hatur Pramulya', 'Teknologi Informasi', 2025, 0.50],
            ['19250273', 'Nur Rizqi Fisairil', 'Sistem Informasi', 2025, 0.50],
            ['19250465', 'Gemma Erica Putra', 'Sistem Informasi', 2025, 0.75],
            ['19250543', 'Icha Dwi Kusuma', 'Sistem Informasi', 2025, 1.00],
            ['19251037', 'M. Alvino Trie Rizky Yulyan', 'Sistem Informasi', 2025, 0.75],
            ['19251053', 'Nadhif Rahmadani Ikhwan', 'Sistem Informasi', 2025, 0.50],
            ['19251065', 'Muhamad Arif', 'Sistem Informasi', 2025, 0.75],
            ['19251216', 'Nakila Khoirun Nisa', 'Sistem Informasi', 2025, 0.50],
            ['19251410', 'Rofi Nuur Faalih', 'Sistem Informasi', 2025, 0.50],
            ['44250207', 'DHIEVANIA ARDYA PRAMESWARI', 'Ilmu Komunikasi', 2025, 1.00],
            ['44250219', 'REGINA PRACILLA SYIFA', 'Ilmu Komunikasi', 2025, 1.00],
            ['44250247', 'Muhamad Akmal Febriyan', 'Ilmu Komunikasi', 2025, 1.00],
            ['44250253', 'Chelsea Putri Adhelia', 'Ilmu Komunikasi', 2025, 1.00],
            ['44250261', 'Balqis Isra’ Fitriyah Sinaga', 'Ilmu Komunikasi', 2025, 0.25],
            ['44250274', 'Dinda Nugraha Salsabila', 'Ilmu Komunikasi', 2025, 0.50],
            ['44250304', 'TANTRI HILDA NUR AFFIFA', 'Ilmu Komunikasi', 2025, 0.50],
            ['44250572', 'ZAHRA FITRIANI', 'Ilmu Komunikasi', 2025, 0.50],
            ['44250833', 'Nabila Khoirun Nisa', 'Ilmu Komunikasi', 2025, 0.50],
            ['44250970', 'Dwi Rendra Hadi', 'Ilmu Komunikasi', 2025, 0.50],
            ['64250244', 'Muhamad Rizki Abdilah', 'Manajemen', 2025, 1.00],
            ['64250457', 'Alisa Pitriani', 'Manajemen', 2025, 1.00],
            ['64250481', 'Fifih Fauziah', 'Manajemen', 2025, 0.75],
            ['64250503', 'Setiawan Nanda Mulyana', 'Manajemen', 2025, 0.50],
            ['64250705', 'Aisyah Nurutami', 'Manajemen', 2025, 0.50],
            ['64250751', 'Adam Mulya Adinata', 'Manajemen', 2025, 0.50],
            ['64250775', 'Muhammad Rifki', 'Manajemen', 2025, 0.50],
            ['64251139', 'Tubagus Aryo Faturrohman Al Gusyairi', 'Manajemen', 2025, 0.50],
            ['64251153', 'Dizkha Wahyu Amelia', 'Manajemen', 2025, 0.75],
            ['64251369', 'RASYA MUHAMMAD JADIAKSA', 'Manajemen', 2025, 0.75],
            ['64251411', 'Naela Rahmawati', 'Manajemen', 2025, 0.75],
        ];
    }
}
