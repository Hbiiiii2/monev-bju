<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AcademicSemester;
use App\Enums\ContributionFormType;
use App\Enums\IntegrationDriver;
use App\Models\AcademicPeriod;
use App\Models\AchievementLevel;
use App\Models\AchievementType;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\IntegrationSource;
use App\Models\InternshipEvaluationCriterion;
use Illuminate\Database\Seeder;

/**
 * Seeds idempotent production master/reference data shared by both
 * demo (`DatabaseSeeder`) and clean production (`ProductionBsdSeeder`) runs.
 */
class MasterDataSeeder extends Seeder {
    public function run(): void {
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

        // 5 Kontribusi Kampus categories matching the approved workflow
        $categoriesSeed = [
            ['PARTICIPANT', 'Kepesertaan / Delegasi', ContributionFormType::ParticipantDelegate, 'Mengikuti kegiatan, seminar, pelatihan, atau delegasi kampus.', false, 1],
            ['COMMITTEE', 'Kepanitiaan', ContributionFormType::Committee, 'Menjadi panitia, narasumber, atau pengisi live kegiatan resmi.', false, 2],
            ['ACHIEVEMENT', 'Prestasi', ContributionFormType::Achievement, 'Prestasi akademik/non-akademik atau penghargaan perlombaan.', true, 3],
            ['DIGITAL_CONTENT', 'Konten Digital', ContributionFormType::DigitalContent, 'Produksi dan publikasi konten digital pada platform resmi.', false, 4],
            ['ORGANIZATION', 'Keanggotaan Organisasi / Komunitas', ContributionFormType::Organization, 'Kepengurusan organisasi atau komunitas beserta portofolio acara.', false, 5],
        ];

        foreach ($categoriesSeed as [$code, $name, $formType, $desc, $isAch, $pos]) {
            ContributionCategory::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'form_type' => $formType,
                    'description' => $desc,
                    'is_achievement' => $isAch,
                    'position' => $pos,
                    'is_active' => true,
                ],
            );
        }

        ContributionCategory::whereIn('code', ['LOG_ACTIVITY', 'CAMPUS_DELEGATE'])->update(['is_active' => false]);

        ['evalPeriods' => $bjuEvalPeriods] = BjuScholarshipSeeder::seedTiersAndPeriods($activeAcademicPeriod);

        $committeeCat = ContributionCategory::where('code', 'COMMITTEE')->firstOrFail();
        $participantCat = ContributionCategory::where('code', 'PARTICIPANT')->firstOrFail();

        ContributionTarget::updateOrCreate(
            ['evaluation_period_id' => $bjuEvalPeriods['1.00']->id, 'contribution_category_id' => $committeeCat->id],
            ['target_value' => 2, 'unit' => 'kegiatan', 'is_mandatory' => true],
        );
        ContributionTarget::updateOrCreate(
            ['evaluation_period_id' => $bjuEvalPeriods['1.00']->id, 'contribution_category_id' => $participantCat->id],
            ['target_value' => 4, 'unit' => 'kegiatan', 'is_mandatory' => true],
        );
        ContributionTarget::updateOrCreate(
            ['evaluation_period_id' => $bjuEvalPeriods['0.75']->id, 'contribution_category_id' => $committeeCat->id],
            ['target_value' => 2, 'unit' => 'kegiatan', 'is_mandatory' => true],
        );
        ContributionTarget::updateOrCreate(
            ['evaluation_period_id' => $bjuEvalPeriods['0.75']->id, 'contribution_category_id' => $participantCat->id],
            ['target_value' => 2, 'unit' => 'kegiatan', 'is_mandatory' => true],
        );
        ContributionTarget::updateOrCreate(
            ['evaluation_period_id' => $bjuEvalPeriods['0.50']->id, 'contribution_category_id' => $participantCat->id],
            ['target_value' => 2, 'unit' => 'kegiatan', 'is_mandatory' => true],
        );

        foreach ([
            ['INTERNAL', 'Internal Kampus', 1.0, 1],
            ['KOTA', 'Kota / Kabupaten', 2.0, 2],
            ['PROVINSI', 'Provinsi', 3.0, 3],
            ['NASIONAL', 'Nasional', 4.0, 4],
            ['INTERNASIONAL', 'Internasional', 5.0, 5],
        ] as [$code, $name, $pts, $pos]) {
            AchievementLevel::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'points' => $pts, 'position' => $pos, 'is_active' => true],
            );
        }

        foreach ([
            ['JUARA_1', 'Juara 1', 5.0, 1],
            ['JUARA_2', 'Juara 2', 4.0, 2],
            ['JUARA_3', 'Juara 3', 3.0, 3],
            ['FINALIS', 'Finalis', 2.0, 4],
            ['HONORABLE_MENTION', 'Honorable Mention', 1.5, 5],
            ['PENGHARGAAN_KHUSUS', 'Penghargaan Khusus', 2.0, 6],
            ['NON_PERINGKAT', 'Pencapaian Non-Peringkat', 1.0, 7],
        ] as [$code, $name, $pts, $pos]) {
            AchievementType::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'points' => $pts, 'position' => $pos, 'is_active' => true],
            );
        }

        foreach ([
            ['DISCIPLINE', 'Disiplin', 20.00, 1],
            ['RESPONSIBILITY', 'Tanggung Jawab', 25.00, 2],
            ['TECHNICAL', 'Kompetensi Teknis', 25.00, 3],
            ['COMMUNICATION', 'Komunikasi', 15.00, 4],
            ['PROBLEM_SOLVING', 'Problem Solving', 15.00, 5],
        ] as [$code, $name, $weight, $pos]) {
            InternshipEvaluationCriterion::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'description' => "Kriteria evaluasi magang bulanan: $name",
                    'weight' => $weight,
                    'position' => $pos,
                    'is_active' => true,
                ],
            );
        }

        IntegrationSource::firstOrCreate(
            ['code' => 'SIAKAD-CSV'],
            [
                'name' => 'Import Resmi SIAKAD (CSV Terkontrol)',
                'driver' => IntegrationDriver::CsvImport,
                'config' => ['mode' => 'fallback'],
                'is_active' => true,
                'last_synced_at' => now(),
            ],
        );

        IntegrationSource::firstOrCreate(
            ['code' => 'SIAKAD-API'],
            [
                'name' => 'API Resmi SIAKAD Kampus',
                'driver' => IntegrationDriver::SiakadApi,
                'config' => ['status' => 'pending_it_approval'],
                'is_active' => false,
            ],
        );
    }
}
