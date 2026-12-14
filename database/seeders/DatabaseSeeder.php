<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AcademicRecordStatus;
use App\Enums\AcademicSemester;
use App\Enums\ApprovalStatus;
use App\Enums\CampusEventType;
use App\Enums\ChairApprovalStatus;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\InternshipMemberRole;
use App\Enums\InternshipProgramStatus;
use App\Enums\MonthlyEvaluationStatus;
use App\Enums\OrganizationType;
use App\Enums\RecipientStatus;
use App\Enums\SocialMediaPlatform;
use App\Enums\SyncStatus;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\AchievementLevel;
use App\Models\AchievementType;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\CampusEvent;
use App\Models\ContributionAchievement;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\IntegrationSource;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipEvaluationDetail;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use App\Models\Organization;
use App\Models\OrganizationAppointment;
use App\Models\OrganizationPortfolioEvent;
use App\Models\ScholarshipRecipient;
use App\Models\SyncLog;
use App\Models\User;
use App\Services\Evaluation\EvaluationEngineService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

use function array_map;
use function array_values;
use function round;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        $jakarta = Campus::firstOrCreate(
            ['code' => 'KMP-JKT'],
            ['name' => 'Kampus Jakarta', 'address' => 'Jl. Jenderal Sudirman No. 1, Jakarta', 'is_active' => true],
        );

        $bandung = Campus::firstOrCreate(
            ['code' => 'KMP-BDG'],
            ['name' => 'Kampus Bandung', 'address' => 'Jl. Ir. H. Juanda No. 12, Bandung', 'is_active' => true],
        );

        User::updateOrCreate(
            ['email' => 'superadmin@monev.ac.id'],
            [
                'name' => 'Super Admin MONEV',
                'password' => 'password',
                'role' => UserRole::SuperAdmin,
                'campus_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $headJkt = User::updateOrCreate(
            ['email' => 'kepala@monev.ac.id'],
            [
                'name' => 'Dr. Hendra Wijaya',
                'password' => 'password',
                'role' => UserRole::CampusHead,
                'campus_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::firstOrCreate(
            ['email' => 'kepala.bandung@monev.ac.id'],
            [
                'name' => 'Dr. Ratna Sari',
                'password' => 'password',
                'role' => UserRole::CampusHead,
                'campus_id' => $bandung->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $picJkt = User::firstOrCreate(
            ['email' => 'pic@monev.ac.id'],
            [
                'name' => 'Rina Kusuma, M.Kom',
                'password' => 'password',
                'role' => UserRole::InternshipPic,
                'campus_id' => $jakarta->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $mentorJkt = User::updateOrCreate(
            ['email' => 'mentor@monev.ac.id'],
            [
                'name' => 'Dimas Nugroho, S.Kom',
                'password' => 'password',
                'role' => UserRole::InternshipPic,
                'campus_id' => $jakarta->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'beasiswa@monev.ac.id'],
            [
                'name' => 'Nadia Putri, S.E.',
                'password' => 'password',
                'role' => UserRole::ScholarshipStaff,
                'campus_id' => $jakarta->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::updateOrCreate(
            ['email' => 'akademik@monev.ac.id'],
            [
                'name' => 'Dra. Maya Sari, M.Pd',
                'password' => 'password',
                'role' => UserRole::AcademicStaff,
                'campus_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $bemChair = User::updateOrCreate(
            ['email' => 'bem@monev.ac.id'],
            [
                'name' => 'Ketua BEM Universitas',
                'password' => 'password',
                'role' => UserRole::OrganizationChair,
                'campus_id' => $jakarta->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $bemOrg = Organization::updateOrCreate(
            ['code' => 'BEM-UNIV'],
            [
                'campus_id' => $jakarta->id,
                'chair_user_id' => $bemChair->id,
                'name' => 'BEM Universitas',
                'type' => OrganizationType::Bem,
                'is_active' => true,
            ],
        );

        OrganizationAppointment::firstOrCreate(
            ['organization_id' => $bemOrg->id, 'user_id' => $bemChair->id, 'is_active' => true],
            [
                'position_title' => 'Ketua BEM Universitas',
                'valid_from' => '2026-01-01',
                'valid_until' => '2026-12-31',
                'appointed_by' => $headJkt->id,
            ],
        );

        $himaTiChair = User::updateOrCreate(
            ['email' => 'hima.ti@monev.ac.id'],
            [
                'name' => 'Ketua HIMA Teknik Informatika',
                'password' => 'password',
                'role' => UserRole::OrganizationChair,
                'campus_id' => $jakarta->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $himaTiOrg = Organization::updateOrCreate(
            ['code' => 'HIMA-TI'],
            [
                'campus_id' => $jakarta->id,
                'chair_user_id' => $himaTiChair->id,
                'name' => 'HIMA Teknik Informatika',
                'type' => OrganizationType::Hima,
                'is_active' => true,
            ],
        );

        OrganizationAppointment::firstOrCreate(
            ['organization_id' => $himaTiOrg->id, 'user_id' => $himaTiChair->id, 'is_active' => true],
            [
                'position_title' => 'Ketua HIMA Teknik Informatika',
                'valid_from' => '2026-01-01',
                'valid_until' => '2026-12-31',
                'appointed_by' => $headJkt->id,
            ],
        );

        $studentPasswordHash = Hash::make('password');

        $studentSpecs = [
            ['legacy_email' => 'mahasiswa@monev.ac.id', 'name' => 'Budi Santoso', 'nim' => '2024010001', 'prodi' => 'Teknik Informatika', 'year' => 2024, 'campus' => $jakarta],
            ['legacy_email' => 'siti@monev.ac.id', 'name' => 'Siti Aminah', 'nim' => '2024010002', 'prodi' => 'Sistem Informasi', 'year' => 2024, 'campus' => $jakarta],
            ['legacy_email' => 'andi@monev.ac.id', 'name' => 'Andi Pratama', 'nim' => '2024010003', 'prodi' => 'Manajemen', 'year' => 2023, 'campus' => $jakarta],
            ['legacy_email' => 'dewi@monev.ac.id', 'name' => 'Dewi Lestari', 'nim' => '2024020001', 'prodi' => 'Akuntansi', 'year' => 2024, 'campus' => $bandung],
        ];

        $students = [];
        foreach ($studentSpecs as $spec) {
            $students[$spec['nim']] = BjuScholarshipSeeder::upsertStudentAccount(
                $spec['nim'],
                $spec['name'],
                $spec['campus']->id,
                $spec['prodi'],
                $spec['year'],
                $studentPasswordHash,
                $spec['legacy_email'],
            );
        }

        $prevPeriod = AcademicPeriod::firstOrCreate(
            ['code' => '2025-2'],
            [
                'name' => 'Semester Genap 2025/2026',
                'year' => 2025,
                'semester' => AcademicSemester::Even,
                'starts_at' => '2026-02-01',
                'ends_at' => '2026-07-31',
                'is_active' => false,
            ],
        );

        $activeAcademicPeriod = AcademicPeriod::firstOrCreate(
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

        $this->call(MasterDataSeeder::class);

        ['scholarships' => $bjuScholarships, 'evalPeriods' => $bjuEvalPeriods] = BjuScholarshipSeeder::seedTiersAndPeriods($activeAcademicPeriod);
        $scholarship = $bjuScholarships['1.00'];
        $evalPeriod = $bjuEvalPeriods['1.00'];

        // Seed official Campus Events catalog (Seminar, Workshop, Delegasi) for Mahasiswa Awardee selection
        $campusEventsSeed = [
            [
                'name' => 'Seminar AI & Masa Depan Industri Digital 2026',
                'event_type' => CampusEventType::Seminar,
                'campus_id' => null,
                'started_at' => '2026-10-15 09:00:00',
                'ended_at' => '2026-10-15 12:30:00',
                'location' => 'Auditorium Utama Kampus',
                'organizer' => 'Fakultas Ilmu Komputer & Bagian Kemahasiswaan',
                'description' => 'Seminar nasional mengenai pemanfaatan AI generatif di industri teknologi.',
            ],
            [
                'name' => 'Workshop Penulisan Karya Ilmiah & Publikasi',
                'event_type' => CampusEventType::Workshop,
                'campus_id' => $jakarta->id,
                'started_at' => '2026-10-22 13:00:00',
                'ended_at' => '2026-10-22 16:30:00',
                'location' => 'Ruang Seminar Gedung B Kampus Jakarta',
                'organizer' => 'LPPM Kampus Jakarta',
                'description' => 'Pelatihan teknik penulisan artikel ilmiah terindeks bagi penerima beasiswa.',
            ],
            [
                'name' => 'Delegasi Kompetisi Inovasi Mahasiswa Nasional',
                'event_type' => CampusEventType::Delegation,
                'campus_id' => null,
                'started_at' => '2026-11-05 08:00:00',
                'ended_at' => '2026-11-07 17:00:00',
                'location' => 'Balai Sidang / Jakarta Convention Center',
                'organizer' => 'Direktorat Kemahasiswaan',
                'description' => 'Delegasi resmi perwakilan kampus pada kompetisi inovasi tingkat nasional.',
            ],
            [
                'name' => 'Workshop Public Speaking & Leadership Awardee BJU',
                'event_type' => CampusEventType::Workshop,
                'campus_id' => null,
                'started_at' => '2026-11-14 09:00:00',
                'ended_at' => '2026-11-14 15:00:00',
                'location' => 'Aula Serbaguna Kampus',
                'organizer' => 'Unit Pengembangan Beasiswa BJU',
                'description' => 'Pembekalan komunikasi publik dan kepemimpinan untuk seluruh awardee beasiswa.',
            ],
        ];

        foreach ($campusEventsSeed as $eventSpec) {
            CampusEvent::updateOrCreate(
                ['name' => $eventSpec['name']],
                [
                    ...$eventSpec,
                    'is_active' => true,
                    'created_by' => $headJkt->id,
                ],
            );
        }

        foreach ($students as $student) {
            ScholarshipRecipient::firstOrCreate(
                ['student_id' => $student->id, 'scholarship_id' => $scholarship->id],
                [
                    'started_at' => '2024-09-01',
                    'ended_at' => '2028-08-31',
                    'status' => RecipientStatus::Active,
                ],
            );
        }

        $csvSource = IntegrationSource::where('code', 'SIAKAD-CSV')->firstOrFail();

        $syncLog = SyncLog::firstOrCreate(
            ['integration_source_id' => $csvSource->id, 'academic_period_id' => $activeAcademicPeriod->id],
            [
                'triggered_by' => $headJkt->id,
                'status' => SyncStatus::Success,
                'records_processed' => 3,
                'records_succeeded' => 3,
                'records_failed' => 0,
                'started_at' => now()->subDays(2),
                'finished_at' => now()->subDays(2),
            ],
        );

        $academicSeed = [
            ['nim' => '2024010001', 'period' => $prevPeriod, 'ips' => 3.68, 'ipk' => 3.65, 'sks' => 20, 'total' => 62, 'status' => AcademicRecordStatus::Active],
            ['nim' => '2024010001', 'period' => $activeAcademicPeriod, 'ips' => 3.82, 'ipk' => 3.74, 'sks' => 21, 'total' => 83, 'status' => AcademicRecordStatus::Active],
            ['nim' => '2024010002', 'period' => $activeAcademicPeriod, 'ips' => 3.45, 'ipk' => 3.40, 'sks' => 20, 'total' => 80, 'status' => AcademicRecordStatus::Active],
            // Andi has IPS below min_ips (2.60) to demonstrate non-compliant/partially compliant separation!
            ['nim' => '2024010003', 'period' => $activeAcademicPeriod, 'ips' => 2.60, 'ipk' => 3.10, 'sks' => 18, 'total' => 98, 'status' => AcademicRecordStatus::Probation],
        ];

        foreach ($academicSeed as $rec) {
            $student = $students[$rec['nim']];
            AcademicRecord::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_period_id' => $rec['period']->id,
                    'integration_source_id' => $csvSource->id,
                    'version' => 1,
                ],
                [
                    'sync_log_id' => $syncLog->id,
                    'ips' => $rec['ips'],
                    'ipk' => $rec['ipk'],
                    'semester_credits' => $rec['sks'],
                    'total_credits' => $rec['total'],
                    'academic_status' => $rec['status'],
                    'source_reference' => "SIAKAD-{$rec['period']->code}-{$rec['nim']}",
                    'is_current' => true,
                    'synced_at' => now()->subDays(2),
                ],
            );
        }

        $committeeCat = ContributionCategory::where('code', 'COMMITTEE')->firstOrFail();
        $participantCat = ContributionCategory::where('code', 'PARTICIPANT')->firstOrFail();
        $digitalCat = ContributionCategory::where('code', 'DIGITAL_CONTENT')->firstOrFail();
        $achievementCat = ContributionCategory::where('code', 'ACHIEVEMENT')->firstOrFail();
        $organizationCat = ContributionCategory::where('code', 'ORGANIZATION')->firstOrFail();

        $budi = $students['2024010001'];
        $siti = $students['2024010002'];
        $andi = $students['2024010003'];

        $nationalLevel = AchievementLevel::where('code', 'NASIONAL')->firstOrFail();
        $juara2Type = AchievementType::where('code', 'JUARA_2')->firstOrFail();

        $budiCommittee = ContributionActivity::updateOrCreate(
            ['student_id' => $budi->id, 'title' => 'Panitia Orientasi Mahasiswa Baru 2026'],
            [
                'evaluation_period_id' => $evalPeriod->id,
                'contribution_category_id' => $committeeCat->id,
                'description' => 'Koordinator divisi acara pada kegiatan PKKMB kampus.',
                'activity_date' => '2026-09-12',
                'started_at' => '2026-09-12 07:30:00',
                'ended_at' => '2026-09-12 16:30:00',
                'location' => 'Auditorium Utama Kampus Jakarta',
                'role_in_activity' => 'Koordinator Acara',
                'jobdesk' => 'Menyusun rundown acara, mengoordinasikan MC dan narasumber sesi utama.',
                'organizer' => 'BEM Universitas',
                'evidence_url' => 'https://example.ac.id/bukti/pkkmb-2026',
                'status' => ApprovalStatus::Approved,
                'submitted_at' => now()->subDays(15),
                'reviewed_by' => $headJkt->id,
                'reviewed_at' => now()->subDays(13),
                'reviewer_notes' => 'Bukti SK kepanitiaan lengkap dan sesuai.',
            ],
        );

        if ($budiCommittee->reviews()->count() === 0) {
            $budiCommittee->reviews()->create([
                'reviewer_id' => $headJkt->id,
                'from_status' => ApprovalStatus::Submitted,
                'to_status' => ApprovalStatus::Approved,
                'notes' => 'Bukti SK kepanitiaan lengkap dan sesuai.',
            ]);
        }

        foreach (['Seminar AI Nasional', 'Workshop Penulisan Ilmiah'] as $idx => $title) {
            $eventDay = now()->subDays(20 - $idx * 5);
            ContributionActivity::updateOrCreate(
                ['student_id' => $budi->id, 'title' => $title],
                [
                    'evaluation_period_id' => $evalPeriod->id,
                    'contribution_category_id' => $participantCat->id,
                    'description' => "Keikutsertaan aktif dalam $title.",
                    'output_result' => 'Ringkasan materi dan sertifikat keikutsertaan.',
                    'activity_date' => $eventDay->toDateString(),
                    'started_at' => $eventDay->copy()->setTime(9, 0),
                    'ended_at' => $eventDay->copy()->setTime(12, 0),
                    'location' => 'Ruang Seminar Fakultas Ilmu Komputer',
                    'role_in_activity' => 'Peserta',
                    'organizer' => 'Fakultas Ilmu Komputer',
                    'evidence_url' => 'https://example.ac.id/bukti/seminar-' . ($idx + 1),
                    'status' => ApprovalStatus::Approved,
                    'submitted_at' => now()->subDays(10),
                    'reviewed_by' => $headJkt->id,
                    'reviewed_at' => now()->subDays(9),
                    'reviewer_notes' => 'Sertifikat terverifikasi.',
                ],
            );
        }

        $budiAchievement = ContributionActivity::updateOrCreate(
            ['student_id' => $budi->id, 'title' => 'Juara 2 Hackathon Inovasi Digital Nasional'],
            [
                'evaluation_period_id' => $evalPeriod->id,
                'contribution_category_id' => $achievementCat->id,
                'description' => 'Meraih juara 2 kategori Smart Campus pada kompetisi tingkat nasional.',
                'activity_date' => '2026-10-18',
                'location' => 'Jakarta Convention Center',
                'competition_rank' => 'Juara 2 Nasional',
                'role_in_activity' => 'Ketua Tim',
                'organizer' => 'Kementerian Pendidikan',
                'evidence_url' => 'https://example.ac.id/bukti/hackathon-2026',
                'status' => ApprovalStatus::Approved,
                'submitted_at' => now()->subDays(7),
                'reviewed_by' => $headJkt->id,
                'reviewed_at' => now()->subDays(5),
                'reviewer_notes' => 'Prestasi membanggakan kampus.',
            ],
        );

        ContributionAchievement::firstOrCreate(
            ['contribution_activity_id' => $budiAchievement->id],
            [
                'achievement_level_id' => $nationalLevel->id,
                'achievement_type_id' => $juara2Type->id,
                'field_of_achievement' => 'Teknologi Informasi & Inovasi',
                'award_date' => '2026-10-18',
            ],
        );

        $budiOrganization = ContributionActivity::updateOrCreate(
            ['student_id' => $budi->id, 'title' => 'Kepala Divisi Riset & Teknologi BEM'],
            [
                'evaluation_period_id' => $evalPeriod->id,
                'contribution_category_id' => $organizationCat->id,
                'organization_id' => $bemOrg->id,
                'description' => null,
                'activity_date' => '2026-09-01',
                'membership_ended_at' => '2027-08-31',
                'role_in_activity' => 'Kepala Divisi Riset & Teknologi',
                'jobdesk' => null,
                'organizer' => $bemOrg->name,
                'decree_number' => '014/SK/BEM-UBSI/2026',
                'organization_chair_user_id' => null,
                'status' => ApprovalStatus::Submitted,
                'submitted_at' => now()->subDays(3),
            ],
        );

        OrganizationPortfolioEvent::updateOrCreate(
            ['contribution_activity_id' => $budiOrganization->id, 'event_name' => 'Tech Talk AI Kampus'],
            [
                'event_at' => '2026-10-12 13:00:00',
                'location' => 'Aula Gedung C',
                'event_role' => 'Penanggung Jawab Acara',
                'event_jobdesk' => 'Mengundang pembicara industri dan memastikan kelancaran sesi diskusi.',
                'event_description' => 'Seminar pemanfaatan AI generatif bagi 250 mahasiswa lintas fakultas.',
                'evidence_url' => 'https://example.ac.id/bukti/techtalk-ai',
                'chair_approval_status' => ChairApprovalStatus::Approved,
                'chair_decided_by' => $bemChair->id,
                'chair_decided_at' => now()->subDays(2),
                'chair_notes' => 'Terlaksana dengan baik dan sesuai laporan kegiatan.',
                'position' => 1,
            ],
        );

        OrganizationPortfolioEvent::updateOrCreate(
            ['contribution_activity_id' => $budiOrganization->id, 'event_name' => 'Hackathon Internal BEM 2026'],
            [
                'event_at' => '2026-11-20 09:00:00',
                'location' => 'Co-Working Space Kampus',
                'event_role' => 'Ketua Pelaksana',
                'event_jobdesk' => 'Menyusun regulasi kompetisi, juri, dan sistem penilaian final.',
                'event_description' => 'Kompetisi pengembangan solusi digital antar prodi selama 24 jam.',
                'evidence_url' => 'https://example.ac.id/bukti/bem-hack-2026',
                'chair_approval_status' => ChairApprovalStatus::Pending,
                'position' => 2,
            ],
        );

        ContributionActivity::updateOrCreate(
            ['student_id' => $siti->id, 'title' => 'Publikasi Reels Profil Program Beasiswa'],
            [
                'evaluation_period_id' => $evalPeriod->id,
                'contribution_category_id' => $digitalCat->id,
                'description' => 'Produksi video profil penerima beasiswa untuk media sosial resmi kampus.',
                'activity_date' => '2026-11-02',
                'started_at' => '2026-11-02 15:30:00',
                'platform' => SocialMediaPlatform::Instagram->value,
                'role_in_activity' => 'Kreator Konten',
                'organizer' => 'Humas Kampus',
                'evidence_url' => 'https://example.ac.id/bukti/reels-beasiswa',
                'status' => ApprovalStatus::Submitted,
                'submitted_at' => now()->subDays(2),
            ],
        );

        ContributionActivity::updateOrCreate(
            ['student_id' => $andi->id, 'title' => 'Panitia Seminar Kewirausahaan'],
            [
                'evaluation_period_id' => $evalPeriod->id,
                'contribution_category_id' => $committeeCat->id,
                'description' => 'Anggota seksi perlengkapan seminar.',
                'activity_date' => '2026-11-10',
                'started_at' => '2026-11-10 08:00:00',
                'ended_at' => '2026-11-10 15:00:00',
                'location' => 'Ruang Serbaguna Lt. 3',
                'role_in_activity' => 'Anggota Perlengkapan',
                'jobdesk' => 'Menyiapkan sound system, proyektor, dan meja registrasi peserta.',
                'organizer' => 'Himpunan Mahasiswa Manajemen',
                'status' => ApprovalStatus::RevisionRequired,
                'submitted_at' => now()->subDays(4),
                'reviewed_by' => $headJkt->id,
                'reviewed_at' => now()->subDays(3),
                'reviewer_notes' => 'Mohon lampirkan surat tugas atau foto dokumentasi kegiatan.',
            ],
        );

        // Internship Partners, Programs, Assignments, Logs, Criteria & Monthly Evaluations
        $partner = InternshipPartner::firstOrCreate(
            ['name' => 'PT Nusantara Teknologi Digital'],
            [
                'address' => 'Menara Karya Lt. 12, Jakarta Selatan',
                'contact_email' => 'hr@nusantaratech.co.id',
                'contact_phone' => '021-5550199',
                'partner_pic_name' => 'Bagus Setiawan',
                'is_active' => true,
            ],
        );

        $picJkt->update(['internship_partner_id' => $partner->id]);
        $mentorJkt->update(['internship_partner_id' => $partner->id]);

        $program = InternshipProgram::firstOrCreate(
            ['name' => 'Magang Industri Semester Ganjil 2026'],
            [
                'internship_partner_id' => $partner->id,
                'evaluation_period_id' => $evalPeriod->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-31',
                'status' => InternshipProgramStatus::Active,
                'description' => 'Program magang terstruktur 4 bulan untuk awardee semester berjalan.',
            ],
        );

        $budiAssignment = InternshipAssignment::updateOrCreate(
            ['student_id' => $budi->id, 'evaluation_period_id' => $evalPeriod->id],
            [
                'internship_program_id' => $program->id,
                'pic_user_id' => $picJkt->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-31',
                'status' => InternshipAssignmentStatus::Active,
            ],
        );

        $sitiAssignment = InternshipAssignment::updateOrCreate(
            ['student_id' => $siti->id, 'evaluation_period_id' => $evalPeriod->id],
            [
                'internship_program_id' => $program->id,
                'pic_user_id' => $picJkt->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-31',
                'status' => InternshipAssignmentStatus::Active,
            ],
        );

        $andiAssignment = InternshipAssignment::updateOrCreate(
            ['student_id' => $andi->id, 'evaluation_period_id' => $evalPeriod->id],
            [
                'internship_program_id' => $program->id,
                'pic_user_id' => $picJkt->id,
                'starts_at' => '2026-09-01',
                'ends_at' => '2026-12-31',
                'status' => InternshipAssignmentStatus::Active,
            ],
        );

        foreach ([$budiAssignment, $sitiAssignment, $andiAssignment] as $assign) {
            InternshipAssignmentMember::firstOrCreate(
                ['internship_assignment_id' => $assign->id, 'user_id' => $picJkt->id, 'member_role' => InternshipMemberRole::Pic, 'is_active' => true],
                ['assigned_from' => '2026-09-01', 'assigned_by' => $headJkt->id],
            );
            InternshipAssignmentMember::firstOrCreate(
                ['internship_assignment_id' => $assign->id, 'user_id' => $mentorJkt->id, 'member_role' => InternshipMemberRole::Mentor, 'is_active' => true],
                ['assigned_from' => '2026-09-01', 'assigned_by' => $picJkt->id],
            );
        }

        $budiLog1 = InternshipLog::updateOrCreate(
            ['internship_assignment_id' => $budiAssignment->id, 'title' => 'Pelaksanaan Nusantara Tech Summit 2026'],
            [
                'activity_date' => '2026-10-05',
                'started_at' => '2026-10-05 08:00:00',
                'ended_at' => '2026-10-05 17:00:00',
                'work_description' => 'Konferensi tahunan mitra industri dengan 3 panggung paralel serta koordinasi registrasi pembicara VIP dan manajemen alur panggung utama.',
                'evidence_url' => 'https://example.ac.id/eo/summit-2026',
                'status' => ApprovalStatus::Approved,
                'submitted_at' => now()->subDays(18),
                'reviewed_by' => $picJkt->id,
                'reviewed_at' => now()->subDays(16),
                'reviewer_notes' => 'Progres sangat baik dan terdokumentasi rapi.',
            ],
        );

        if ($budiLog1->reviews()->count() === 0) {
            $budiLog1->reviews()->create([
                'reviewer_id' => $picJkt->id,
                'from_status' => ApprovalStatus::Submitted,
                'to_status' => ApprovalStatus::Approved,
                'notes' => 'Progres sangat baik dan terdokumentasi rapi.',
            ]);
        }

        InternshipLog::updateOrCreate(
            ['internship_assignment_id' => $sitiAssignment->id, 'title' => 'Liputan Peluncuran Beasiswa Unggulan 2026'],
            [
                'activity_date' => '2026-11-15',
                'started_at' => '2026-11-15 10:30:00',
                'ended_at' => '2026-11-15 14:30:00',
                'work_description' => 'Penulisan artikel berita peluncuran program beasiswa beserta wawancara penerima.',
                'evidence_url' => 'https://example.ac.id/berita/beasiswa-unggulan-2026',
                'status' => ApprovalStatus::Submitted,
                'submitted_at' => now()->subDay(),
            ],
        );

        InternshipLog::updateOrCreate(
            ['internship_assignment_id' => $andiAssignment->id, 'title' => 'Roadshow Sosialisasi Campus Ambassador'],
            [
                'activity_date' => '2026-11-18',
                'started_at' => '2026-11-18 09:00:00',
                'ended_at' => '2026-11-18 13:00:00',
                'work_description' => 'Promosi program duta kampus, host sesi tanya jawab calon pendaftar, serta rekap leads pendaftar harian.',
                'evidence_url' => 'https://example.ac.id/marketing/roadshow-2026',
                'status' => ApprovalStatus::Submitted,
                'submitted_at' => now()->subDay(),
            ],
        );

        InternshipLog::updateOrCreate(
            ['internship_assignment_id' => $budiAssignment->id, 'title' => 'INC-2026-0412 Migrasi SSL Portal Akademik'],
            [
                'activity_date' => '2026-11-22',
                'started_at' => '2026-11-22 14:15:00',
                'ended_at' => '2026-11-22 16:45:00',
                'work_description' => 'Pembaruan sertifikat SSL wildcard dan verifikasi Nginx reverse proxy.',
                'status' => ApprovalStatus::Draft,
            ],
        );

        $criteria = InternshipEvaluationCriterion::query()
            ->orderBy('position')
            ->get()
            ->keyBy('code')
            ->all();

        $budiEval = InternshipMonthlyEvaluation::firstOrCreate(
            ['internship_assignment_id' => $budiAssignment->id, 'evaluation_month' => '2026-10'],
            [
                'evaluator_id' => $picJkt->id,
                'total_score' => 89.50,
                'narrative_notes' => 'Menunjukkan inisiatif tinggi dan ketepatan waktu dalam penyelesaian task.',
                'status' => MonthlyEvaluationStatus::Finalized,
                'criteria_snapshot' => array_map(static fn (InternshipEvaluationCriterion $c): array => [
                    'code' => $c->code,
                    'name' => $c->name,
                    'weight' => (float) $c->weight,
                ], array_values($criteria)),
                'finalized_at' => now()->subDays(10),
            ],
        );

        if ($budiEval->details()->count() === 0) {
            $scores = [
                'DISCIPLINE' => 92.0,
                'RESPONSIBILITY' => 90.0,
                'TECHNICAL' => 88.0,
                'COMMUNICATION' => 88.0,
                'PROBLEM_SOLVING' => 90.0,
            ];
            $total = 0.0;
            foreach ($criteria as $code => $criterion) {
                $score = $scores[$code];
                $weight = (float) $criterion->weight;
                $weighted = round($score * ($weight / 100.0), 2);
                $total += $weighted;

                InternshipEvaluationDetail::create([
                    'internship_monthly_evaluation_id' => $budiEval->id,
                    'internship_evaluation_criterion_id' => $criterion->id,
                    'score' => $score,
                    'weight_snapshot' => $weight,
                    'weighted_score' => $weighted,
                ]);
            }
            $budiEval->update(['total_score' => round($total, 2)]);
        }

        // Compute initial PerformanceSummaries (Budi complete, Siti/Andi pending incomplete data)
        $engine = app(EvaluationEngineService::class);
        $engine->evaluate($budi, $evalPeriod);
        $engine->evaluate($siti, $evalPeriod);
        $engine->evaluate($andi, $evalPeriod);

        if (ActivityLog::count() === 0) {
            ActivityLog::create([
                'user_id' => $headJkt->id,
                'campus_id' => $jakarta->id,
                'event' => 'system.seeded',
                'subject_type' => EvaluationPeriod::class,
                'subject_id' => $evalPeriod->id,
                'description' => 'Inisialisasi data awal MONEV Scholarship.',
            ]);
        }

        $this->call(BjuScholarshipSeeder::class);
        $this->call(BsdEventsAndPartnersSeeder::class);
        $this->call(BsdInternshipPlacementsSeeder::class);
    }
}
