<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RecipientStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicPeriod;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

use function trim;

/**
 * Seeds all 51 BJU Angkatan 2026 awardees for UBSI Kampus BSD and registers
 * their active scholarship recipient records (100%, 75%, 50%).
 *
 * Safe to run directly in production (`php artisan db:seed --class=BsdBju2026RecipientsSeeder --force`):
 * - Existing student accounts keep their current user passwords intact.
 * - Existing evaluation periods are not overwritten.
 */
class BsdBju2026RecipientsSeeder extends Seeder {
    /**
     * Complete DATA BJU UBSI KAMPUS BSD 2026 roster (51 students).
     *
     * @return list<array{nim: string, name: string, coverage: int}>
     */
    public static function dataset(): array {
        return [
            ['nim' => '44260174', 'name' => 'Endah Dwi Aryanti', 'coverage' => 75],
            ['nim' => '17260088', 'name' => 'Fauzan Abdullah', 'coverage' => 100],
            ['nim' => '44260170', 'name' => 'Adri Harish Dzukron', 'coverage' => 100],
            ['nim' => '44260168', 'name' => 'Ibanez Nur Latansa', 'coverage' => 100],
            ['nim' => '44260167', 'name' => 'Dimas Paulana', 'coverage' => 100],
            ['nim' => '44260715', 'name' => 'Aisyah Az zahra', 'coverage' => 75],
            ['nim' => '15260186', 'name' => 'Guntur', 'coverage' => 100],
            ['nim' => '15260187', 'name' => 'Sandi Maulana', 'coverage' => 75],
            ['nim' => '15260189', 'name' => 'Rini Ratnasari', 'coverage' => 100],
            ['nim' => '15260153', 'name' => 'Fauzan Ali Gunawan', 'coverage' => 100],
            ['nim' => '19260377', 'name' => 'Oktavian Rochmadiyanto', 'coverage' => 100],
            ['nim' => '64261257', 'name' => 'Hasby Ismu Alrasyid', 'coverage' => 75],
            ['nim' => '44260224', 'name' => 'Bunga Azizah Supandi', 'coverage' => 100],
            ['nim' => '19261228', 'name' => 'Mochamad Arya Ervian Pramata', 'coverage' => 75],
            ['nim' => '15260195', 'name' => 'Mutiara Salwa Mufida', 'coverage' => 100],
            ['nim' => '15260175', 'name' => 'Hanan Dzuan Dzaki', 'coverage' => 75],
            ['nim' => '64260326', 'name' => 'Tiara Noviana', 'coverage' => 100],
            ['nim' => '17260099', 'name' => 'Ditha Noerafrianti', 'coverage' => 100],
            ['nim' => '44260196', 'name' => 'Mudrika Rizki', 'coverage' => 100],
            ['nim' => '44260191', 'name' => 'Widiyana Putri', 'coverage' => 100],
            ['nim' => '44260182', 'name' => 'Dea Aulia', 'coverage' => 100],
            ['nim' => '19260343', 'name' => 'Anggita Hanum Cahyani', 'coverage' => 100],
            ['nim' => '19260342', 'name' => 'Shella Deawati', 'coverage' => 75],
            ['nim' => '19260277', 'name' => 'Fasha Ramadhan', 'coverage' => 100],
            ['nim' => '15260170', 'name' => 'Marchel Binoor Maulana', 'coverage' => 75],
            ['nim' => '64260315', 'name' => 'Eri Cahya Prianka', 'coverage' => 75],
            ['nim' => '44260202', 'name' => 'Prabu Bumi Assahel', 'coverage' => 100],
            ['nim' => '44260223', 'name' => 'Damar Darmawan', 'coverage' => 50],
            ['nim' => '15260204', 'name' => 'Amelia Nur Ramadani', 'coverage' => 100],
            ['nim' => '44260321', 'name' => 'Anjani Dwi Lestari', 'coverage' => 50],
            ['nim' => '44260193', 'name' => 'Natasya Azzahra', 'coverage' => 100],
            ['nim' => '15260701', 'name' => 'Hogan Sava Sheehan', 'coverage' => 50],
            ['nim' => '64260311', 'name' => 'Najwa Saskia Pitaloka', 'coverage' => 100],
            ['nim' => '19260390', 'name' => 'Driyan Rangga Pashtika', 'coverage' => 100],
            ['nim' => '44260222', 'name' => 'Geisha Zelora', 'coverage' => 100],
            ['nim' => '64260844', 'name' => 'Brainyta Eva Charolin', 'coverage' => 50],
            ['nim' => '15260168', 'name' => 'DIAS SELAUSA', 'coverage' => 50],
            ['nim' => '44260225', 'name' => 'Nazwa Aprillia Putri', 'coverage' => 100],
            ['nim' => '19260401', 'name' => 'Areefa Rasheeda', 'coverage' => 100],
            ['nim' => '44260210', 'name' => 'Muhammad Subhan Fadhlurrahman', 'coverage' => 100],
            ['nim' => '17260172', 'name' => 'Abdul Malik Karim Amarullah', 'coverage' => 75],
            ['nim' => '44260644', 'name' => 'Hazizah Mutiara Rahmah', 'coverage' => 50],
            ['nim' => '64261015', 'name' => 'Cahaya Dinda Azzya', 'coverage' => 50],
            ['nim' => '17260267', 'name' => 'Bagus Prayoga', 'coverage' => 75],
            ['nim' => '17260268', 'name' => "Muhamad Nazril Sya'bani", 'coverage' => 50],
            ['nim' => '15260557', 'name' => 'Tio Fadly', 'coverage' => 50],
            ['nim' => '64261066', 'name' => 'Deliyana Sinaga', 'coverage' => 75],
            ['nim' => '64260999', 'name' => 'Kansha Evan Nadif', 'coverage' => 75],
            ['nim' => '64261033', 'name' => 'Nadhifah', 'coverage' => 75],
            ['nim' => '17260337', 'name' => 'Muhamad Rasya Aditia Wardani', 'coverage' => 50],
            ['nim' => '44260675', 'name' => 'Qaisya Luthfianti Butar Butar', 'coverage' => 75],
        ];
    }

    /**
     * @throws RuntimeException
     */
    public function run(): void {
        $defaultPasswordHash = Hash::make('password');

        DB::transaction(static function () use ($defaultPasswordHash): void {
            $bsdCampus = BjuScholarshipSeeder::seedBsdCampus();

            $scholarshipsByCode = Scholarship::query()
                ->whereIn('code', ['BJU-100', 'BJU-75', 'BJU-50'])
                ->get()
                ->keyBy('code');

            if ($scholarshipsByCode->count() < 3) {
                $activeAcademicPeriod = AcademicPeriod::query()->where('is_active', true)->first();
                if (!$activeAcademicPeriod instanceof AcademicPeriod) {
                    throw new RuntimeException('BJU scholarships (BJU-100, BJU-75, BJU-50) not found and no active academic period exists.');
                }
                BjuScholarshipSeeder::seedTiersAndPeriods($activeAcademicPeriod);
                $scholarshipsByCode = Scholarship::query()
                    ->whereIn('code', ['BJU-100', 'BJU-75', 'BJU-50'])
                    ->get()
                    ->keyBy('code');
            }

            foreach (self::dataset() as $row) {
                $nim = trim($row['nim']);
                $name = trim($row['name']);
                $coverage = $row['coverage'];
                $code = "BJU-$coverage";

                $scholarship = $scholarshipsByCode->get($code);
                if (!$scholarship instanceof Scholarship) {
                    throw new RuntimeException("Scholarship tier $code not found.");
                }

                $studyProgram = BsdInternshipPlacementsSeeder::studyProgramFromNim($nim);

                $existingStudent = Student::withTrashed()->where('nim', $nim)->first();
                if ($existingStudent instanceof Student) {
                    if ($existingStudent->trashed()) {
                        $existingStudent->restore();
                    }
                    $existingStudent->update([
                        'campus_id' => $bsdCampus->id,
                        'study_program' => $studyProgram,
                        'entry_year' => 2026,
                        'status' => StudentStatus::Active,
                    ]);
                    $student = $existingStudent;
                } else {
                    $student = BjuScholarshipSeeder::upsertStudentAccount(
                        $nim,
                        $name,
                        $bsdCampus->id,
                        $studyProgram,
                        2026,
                        $defaultPasswordHash,
                    );
                }

                ScholarshipRecipient::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'scholarship_id' => $scholarship->id,
                    ],
                    [
                        'started_at' => '2026-09-01',
                        'ended_at' => '2030-08-31',
                        'status' => RecipientStatus::Active,
                        'notes' => "Beasiswa BJU {$scholarship->coverage_percentage}% (Angkatan 2026)",
                    ],
                );
            }
        });
    }
}
