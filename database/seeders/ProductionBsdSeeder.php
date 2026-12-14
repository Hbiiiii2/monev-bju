<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\InternshipProgramStatus;
use App\Enums\RecipientStatus;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\EvaluationPeriod;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use App\Models\ScholarshipRecipient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Clean production seeder for UBSI Kampus BSD:
 * - Master reference data (MasterDataSeeder)
 * - Kampus BSD & Ciputat (KMP-BSD) + essential operational accounts (Kepala Kampus: mahfud@bsi.ac.id)
 * - All 101 real BJU awardees with their scholarship tiers (no fabricated evaluation summaries or demo logs)
 * - 29 official BSD campus events + 7 official Mitra Magang + 7 Mentor Magang + 7 active internship programs
 */
class ProductionBsdSeeder extends Seeder {
    public function run(): void {
        $this->call(MasterDataSeeder::class);

        $defaultPasswordHash = Hash::make('password');

        DB::transaction(function () use ($defaultPasswordHash): void {
            $bsdCampus = BjuScholarshipSeeder::seedBsdCampus();

            $this->upsertStaffAccount(
                email: 'superadmin@bsi.ac.id',
                name: 'Super Admin MONEV BJU',
                role: UserRole::SuperAdmin,
                campusId: null,
                passwordHash: $defaultPasswordHash,
            );

            BjuScholarshipSeeder::upsertBsdCampusHead($bsdCampus, $defaultPasswordHash);

            $this->upsertStaffAccount(
                email: 'akademik.bsd@bsi.ac.id',
                name: 'Tim Akademik UBSI Kampus BSD',
                role: UserRole::AcademicStaff,
                campusId: $bsdCampus->id,
                passwordHash: $defaultPasswordHash,
            );

            $this->upsertStaffAccount(
                email: 'beasiswa.bsd@bsi.ac.id',
                name: 'Tim Beasiswa UBSI Kampus BSD',
                role: UserRole::ScholarshipStaff,
                campusId: $bsdCampus->id,
                passwordHash: $defaultPasswordHash,
            );

            $activeAcademicPeriod = AcademicPeriod::where('is_active', true)->firstOrFail();
            ['scholarships' => $scholarships, 'evalPeriods' => $evalPeriods] = BjuScholarshipSeeder::seedTiersAndPeriods($activeAcademicPeriod);

            foreach (BjuScholarshipSeeder::studentDataset() as $row) {
                [$nim, $name, $studyProgram, $entryYear, $score] = $row;
                $tierKey = BjuScholarshipSeeder::tierKeyForScore($score);
                $targetScholarship = $scholarships[$tierKey];

                $student = BjuScholarshipSeeder::upsertStudentAccount(
                    $nim,
                    $name,
                    $bsdCampus->id,
                    $studyProgram,
                    $entryYear,
                    $defaultPasswordHash,
                );

                $isCut = $score <= 0.0;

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
            }

            $this->seedDefaultPartnerPrograms($activeAcademicPeriod, $evalPeriods['1.00']);
        });

        $this->call(BsdEventsAndPartnersSeeder::class);

        $activeAcademicPeriod = AcademicPeriod::where('is_active', true)->firstOrFail();
        ['evalPeriods' => $evalPeriods] = BjuScholarshipSeeder::seedTiersAndPeriods($activeAcademicPeriod);
        $this->seedDefaultPartnerPrograms($activeAcademicPeriod, $evalPeriods['1.00']);
    }

    private function upsertStaffAccount(
        string $email,
        string $name,
        UserRole $role,
        ?int $campusId,
        string $passwordHash,
    ): User {
        $existing = User::withTrashed()->where('email', $email)->first();

        $attributes = [
            'name' => $name,
            'email' => $email,
            'password' => $passwordHash,
            'role' => $role,
            'campus_id' => $campusId,
            'is_active' => true,
        ];

        if ($existing instanceof User) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->forceFill([
                ...$attributes,
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ])->save();

            return $existing;
        }

        $user = new User;
        $user->forceFill([
            ...$attributes,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function seedDefaultPartnerPrograms(AcademicPeriod $academicPeriod, EvaluationPeriod $evaluationPeriod): void {
        foreach (BsdEventsAndPartnersSeeder::partnerSpecs() as $spec) {
            $partner = InternshipPartner::where('name', $spec['name'])->first();
            if (!$partner instanceof InternshipPartner) {
                continue;
            }

            InternshipProgram::updateOrCreate(
                [
                    'internship_partner_id' => $partner->id,
                    'name' => "Program Magang / Empowering {$partner->name} — $academicPeriod->name",
                ],
                [
                    'evaluation_period_id' => $evaluationPeriod->id,
                    'starts_at' => $academicPeriod->starts_at->toDateString(),
                    'ends_at' => $academicPeriod->ends_at->toDateString(),
                    'status' => InternshipProgramStatus::Active,
                    'description' => "Penempatan Magang / Empowering unit {$partner->name} UBSI Kampus BSD.",
                ],
            );
        }
    }
}
