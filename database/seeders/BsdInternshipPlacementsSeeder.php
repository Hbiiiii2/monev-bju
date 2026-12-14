<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AcademicSemester;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\InternshipMemberRole;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use function substr;
use function trim;

/**
 * Seeds UBSI Kampus BSD Semester Gasal 2026/2027 internship placements across
 * 6 official partner units (131 placements covering 129 unique students,
 * including 44 Angkatan 2026 accounts) so every student can immediately fill
 * their Internship Logbook (/internship-logs).
 */
class BsdInternshipPlacementsSeeder extends Seeder {
    public static function studyProgramFromNim(string $nim): string {
        return match (substr($nim, 0, 2)) {
            '15' => 'Informatika',
            '17' => 'Teknologi Informasi',
            '19' => 'Sistem Informasi',
            '44' => 'Ilmu Komunikasi',
            '64' => 'Manajemen',
            default => 'Belum Ditentukan',
        };
    }

    /**
     * Complete Semester Gasal 2026/2027 internship roster from DATA MAGANG BJU UBSI KAMPUS BSD.
     *
     * Notes on source data anomalies:
     * - Muhamad Rizki Abdilah (TANGERANG HITZ): source sheet had typo `64240244`; normalized to canonical BJU Angkatan 2025 NIM `64250244`.
     * - Irza Dwi Putra Subiantoro (`15240521`) & Wahyudi (`44241697`): listed in both TANGERANG HITZ and KIAN EO; both placements are preserved.
     * - Eliyana Anturi (`44241586`) & Muhamad Bima Pasha Ramadhan (`19240308`): NIM and BJU cohort are 2024 (source sheet listed 2026 / 2025).
     * - MARKOM row #19 (`Mudrika Risky`, Angkatan 2026): intentionally omitted because NIM is blank in the source sheet.
     *
     * @return list<array{partner: string, nim: string, name: string, entry_year: int}>
     */
    public static function placementDataset(): array {
        return [
            // TANGERANG HITZ (Milenianews / Tangerang Hitz — 25 rows)
            ['partner' => 'TANGERANG HITZ', 'nim' => '44260223', 'name' => 'Damar Darmawan', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '17250183', 'name' => 'Dyhar Rayhan', 'entry_year' => 2025],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64240249', 'name' => 'Egi Adha Putra', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '44260174', 'name' => 'Endah Dwi Aryanti', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '15260186', 'name' => 'Guntur', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '15240683', 'name' => 'Teuku Achmad Rizkhan Naufal Ramadhan', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '17260099', 'name' => 'ditha noer afrianti', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '17240100', 'name' => 'Abdullah Jefry Ardiansyah', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64250705', 'name' => 'Aisyah Nurutami', 'entry_year' => 2025],
            ['partner' => 'TANGERANG HITZ', 'nim' => '44240856', 'name' => 'Antonio Accursio Jannuar Doja', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64240271', 'name' => 'Dina Yuniar', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64240317', 'name' => 'Eka Fitriyani', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '15240105', 'name' => 'Esmeralda Patricia Tiorida Sarumpaet', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64240275', 'name' => 'Hosea Kristian Sirait', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64240349', 'name' => 'Muhamad Alfandi', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '44240275', 'name' => 'Muhammad Varicello Nagradaputra', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64240502', 'name' => 'Mutiara Cantika Dewi', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '64240788', 'name' => 'Salsabilla Jasmine Azzahra', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '17260172', 'name' => 'Abdul Malik Karim Amarullah', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '15260204', 'name' => 'Amelia Nur Ramadani', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '19250465', 'name' => 'Gemma Erica Putra', 'entry_year' => 2025],
            ['partner' => 'TANGERANG HITZ', 'nim' => '15240521', 'name' => 'Irza Dwi Putra Subiantoro', 'entry_year' => 2024],
            ['partner' => 'TANGERANG HITZ', 'nim' => '44241697', 'name' => 'Wahyudi', 'entry_year' => 2024],
            // Source sheet had typo 64240244; normalized to canonical BJU Angkatan 2025 NIM 64250244.
            ['partner' => 'TANGERANG HITZ', 'nim' => '64250244', 'name' => 'Muhamad Rizki Abdilah', 'entry_year' => 2025],
            ['partner' => 'TANGERANG HITZ', 'nim' => '44241284', 'name' => 'Dara Nurarita D', 'entry_year' => 2024],

            // BSD HITZ (24 rows)
            ['partner' => 'BSD HITZ', 'nim' => '19260401', 'name' => 'Areefa Rasheeda Ghaniarty', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '15260739', 'name' => 'Danyal Galyn Wijaya', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '19260277', 'name' => 'Fasha Ramadhan', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '17240122', 'name' => 'Rifqi Nurdiansah', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '19240253', 'name' => 'Danang Setiaji', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '19241851', 'name' => 'Ana Suryana', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '19241342', 'name' => "Daffa' Galih Pratama", 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '17240115', 'name' => 'Dimas Febriana', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '17240139', 'name' => 'Dwi Farhan Syahputra', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '15260153', 'name' => 'Fauzan Ali Gunawan', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '44240410', 'name' => 'Febbiyanti Sutrisno', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '64250481', 'name' => 'Fifih Fauziah', 'entry_year' => 2025],
            ['partner' => 'BSD HITZ', 'nim' => '17250450', 'name' => 'MUHAMAD HATUR PRAMULYA', 'entry_year' => 2025],
            ['partner' => 'BSD HITZ', 'nim' => '17240151', 'name' => 'Muhammad Surya Triabadi', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '19251216', 'name' => 'Nakila Khoirun Nisa', 'entry_year' => 2025],
            ['partner' => 'BSD HITZ', 'nim' => '64240278', 'name' => 'Neti Setiyawati', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '64250457', 'name' => 'Alisa Pitriani', 'entry_year' => 2025],
            ['partner' => 'BSD HITZ', 'nim' => '17260267', 'name' => 'BAGUS PRAYOGA', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '15260170', 'name' => 'Marchel binoor maulana', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '64241499', 'name' => 'Maya Nurlita', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '17250393', 'name' => 'Muhamad Fadli Pratama', 'entry_year' => 2025],
            ['partner' => 'BSD HITZ', 'nim' => '17260268', 'name' => "Muhamad Nazril Sya'bani", 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '17240346', 'name' => 'Muhammad Faturochman', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '44240360', 'name' => 'Nadia syakira aurellia', 'entry_year' => 2024],

            // DIGITAL CREATIVE CENTER (DCC — 11 rows)
            ['partner' => 'DCC', 'nim' => '17250136', 'name' => 'Agus ravi setiawan', 'entry_year' => 2025],
            ['partner' => 'DCC', 'nim' => '15240813', 'name' => 'Muhammad Wiranto Sujono', 'entry_year' => 2024],
            ['partner' => 'DCC', 'nim' => '44250207', 'name' => 'Dhievania Ardya Prameswari', 'entry_year' => 2025],
            ['partner' => 'DCC', 'nim' => '64240358', 'name' => 'Helmi palja', 'entry_year' => 2024],
            ['partner' => 'DCC', 'nim' => '19250273', 'name' => 'Nur Rizqi Fisairil', 'entry_year' => 2025],
            ['partner' => 'DCC', 'nim' => '44241507', 'name' => 'Intan Rizqie Az-Zahra', 'entry_year' => 2024],
            ['partner' => 'DCC', 'nim' => '19251037', 'name' => 'M. ALVINO TRIE RIZKY YULYAN', 'entry_year' => 2025],
            ['partner' => 'DCC', 'nim' => '64250751', 'name' => 'Adam Mulya Adinata', 'entry_year' => 2025],
            ['partner' => 'DCC', 'nim' => '44240276', 'name' => 'Nadia Eka Putri', 'entry_year' => 2024],
            ['partner' => 'DCC', 'nim' => '15250781', 'name' => 'Razzak Minal Anshor', 'entry_year' => 2025],
            ['partner' => 'DCC', 'nim' => '44250833', 'name' => 'Nabila Khoirun Nisa', 'entry_year' => 2025],

            // NON AKADEMIK (Education Akademik & Non Akademik — 9 rows)
            ['partner' => 'NON AKADEMIK', 'nim' => '15240133', 'name' => 'Ahmad Habibi', 'entry_year' => 2024],
            ['partner' => 'NON AKADEMIK', 'nim' => '15250720', 'name' => 'ainaya aghnia', 'entry_year' => 2025],
            ['partner' => 'NON AKADEMIK', 'nim' => '19260390', 'name' => 'driyan rangga', 'entry_year' => 2026],
            ['partner' => 'NON AKADEMIK', 'nim' => '64260999', 'name' => 'Kansha Evan Nadif', 'entry_year' => 2026],
            ['partner' => 'NON AKADEMIK', 'nim' => '17260337', 'name' => 'Muhamad Rasya Aditya Wardani', 'entry_year' => 2026],
            ['partner' => 'NON AKADEMIK', 'nim' => '64251411', 'name' => 'Naela Rahmawati', 'entry_year' => 2025],
            ['partner' => 'NON AKADEMIK', 'nim' => '64250503', 'name' => 'setiawan nanda mulyana', 'entry_year' => 2025],
            ['partner' => 'NON AKADEMIK', 'nim' => '64240366', 'name' => 'Syakira Zahra Najwa', 'entry_year' => 2024],
            ['partner' => 'NON AKADEMIK', 'nim' => '15260187', 'name' => 'Sandi Maulana', 'entry_year' => 2026],

            // KIAN EO (44 rows)
            ['partner' => 'KIAN EO', 'nim' => '15250230', 'name' => 'Abiezar bagus satria', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '15250838', 'name' => 'Aditya Rizqi Putra', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '64240377', 'name' => 'Alfa Nadiansah', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '44250274', 'name' => 'Dinda Nugraha Salsa Bila', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '64240334', 'name' => 'Gracia Natalia Paulus', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '15240521', 'name' => 'IRZA DWI PUTRA SUBIANTORO', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '64240212', 'name' => 'Meylani Sukardi Putri', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '44250247', 'name' => 'Muhamad Akmal Febriyan', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '19251065', 'name' => 'Muhamad Arif', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '44260210', 'name' => 'Muhammad Subhan Fadhlurrahman', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '19251053', 'name' => 'Nadhif Rahmadani Ikhwan', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '64251369', 'name' => 'Rasya Muhammad Jadiaksa', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '19251410', 'name' => 'Rofi Nuur Faalih', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '19260377', 'name' => 'Oktavian Rochmadiyanto', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64240388', 'name' => 'Ahmad Nurman', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '17250105', 'name' => 'Andreas Bagasan Hasiholan Panjaitan', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '15250818', 'name' => 'Angel Trivena Zendrato', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '19260343', 'name' => 'Anggita Hanum Cahyani', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64260844', 'name' => 'Brainyta Eva Charolin', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64261015', 'name' => 'Cahaya dinda azzya', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '44240272', 'name' => 'Dewi Citra Lestari', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '19240959', 'name' => 'Dhiyaul Rahadatul Aisyi', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '64251153', 'name' => 'Dizkha Wahyu Amelia', 'entry_year' => 2025],
            // Source sheet listed 2026; NIM & BJU cohort is 2024.
            ['partner' => 'KIAN EO', 'nim' => '44241586', 'name' => 'Eliyana Anturi', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '64260315', 'name' => 'Eri Cahya Prianka', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '44240246', 'name' => 'Fathul Aqlu Az-zaky', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '15260175', 'name' => 'Hanan Dzuan Dzaky', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64261257', 'name' => 'Hasby ismu alrasyid', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '44260644', 'name' => 'Hazizah mutiara rahmah', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '19250543', 'name' => 'Icha Dwi Kusuma', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '64240326', 'name' => 'Mellinda', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '15260195', 'name' => 'mutiara salwa mufidah', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64261033', 'name' => 'Nadhifah', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '44260202', 'name' => 'Prabu Bumi Assahel', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '19260342', 'name' => 'Shella Deawati', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '44250304', 'name' => 'TANTRI HILDA NUR AFFIFA', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '15250508', 'name' => 'Tri Ayu Wulandari', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '44241697', 'name' => 'WAHYUDI', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '44250572', 'name' => 'Zahra Fitriani', 'entry_year' => 2025],
            ['partner' => 'KIAN EO', 'nim' => '64240344', 'name' => 'ade putra andrian', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '44241527', 'name' => 'Bakhtiar Jundi Palaloy', 'entry_year' => 2024],
            ['partner' => 'KIAN EO', 'nim' => '19261228', 'name' => 'MOCHAMAD ARYA ERVIYANPRATAMA', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64260311', 'name' => 'Najwa Saskia Pitaloka', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '44240574', 'name' => "Lu'lu Karimah", 'entry_year' => 2024],

            // MARKOM (Markom UBSI Kampus BSD — 18 valid rows; row #19 Mudrika Risky omitted due to blank NIM)
            ['partner' => 'MARKOM', 'nim' => '44260170', 'name' => 'Adri Harish Dzukron', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '15260168', 'name' => 'Dias Selausa', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260167', 'name' => 'Dimas Paulana', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260168', 'name' => 'Ibanez Nur Latansa', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260675', 'name' => 'Qaisya Luthfianti Butar Butar', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44240164', 'name' => 'Raden Roro Dinda Siti Rizkya Noegroho', 'entry_year' => 2024],
            ['partner' => 'MARKOM', 'nim' => '44250219', 'name' => 'Regina Pracilla Syifa', 'entry_year' => 2025],
            ['partner' => 'MARKOM', 'nim' => '44260715', 'name' => 'Aisyah az zahra', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260224', 'name' => 'Bunga Azizah Supandi', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44250253', 'name' => 'Chelsea Putri Adhelia', 'entry_year' => 2025],
            ['partner' => 'MARKOM', 'nim' => '64261066', 'name' => 'DELIYANA SINAGA', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '15240135', 'name' => 'MUHAMMAD AFIF', 'entry_year' => 2024],
            ['partner' => 'MARKOM', 'nim' => '44260193', 'name' => 'Natasya Azzahra', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '15260189', 'name' => 'Rini Ratnasari', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '15260701', 'name' => 'Hogan Sava Sheehan', 'entry_year' => 2026],
            // Source sheet listed 2025; NIM & BJU cohort is 2024.
            ['partner' => 'MARKOM', 'nim' => '19240308', 'name' => 'Muhamad Bima Pasha Ramadhan', 'entry_year' => 2024],
            ['partner' => 'MARKOM', 'nim' => '44260321', 'name' => 'Anjani Dewi Lestari', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '15250151', 'name' => 'M. Abid Rizky Ardiansyah', 'entry_year' => 2025],
        ];
    }

    public function run(): void {
        $this->call(BsdEventsAndPartnersSeeder::class);

        self::seedPlacements(self::placementDataset());
    }

    /**
     * Upserts internship assignments and mentor memberships for the given placement rows.
     *
     * @param  list<array{partner: string, nim: string, name: string, entry_year: int}>  $rows
     */
    public static function seedPlacements(array $rows): void {
        $passwordHash = Hash::make('password');

        DB::transaction(static function () use ($rows, $passwordHash): void {
            $bsdCampus = BjuScholarshipSeeder::seedBsdCampus();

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

            ['evalPeriods' => $evalPeriods] = BjuScholarshipSeeder::seedTiersAndPeriods($activeAcademicPeriod);
            $programs = BsdEventsAndPartnersSeeder::seedDefaultPartnerPrograms($activeAcademicPeriod, $evalPeriods['1.00']);

            /** @var array<string, User> $mentorsByPartner */
            $mentorsByPartner = [];
            foreach (BsdEventsAndPartnersSeeder::partnerSpecs() as $spec) {
                $mentorsByPartner[$spec['name']] = User::where('email', $spec['email'])->firstOrFail();
            }

            $assigner = User::where('email', 'mahfud@bsi.ac.id')->first()
                ?? User::where('role', UserRole::SuperAdmin)->first();

            $startsAt = $activeAcademicPeriod->starts_at->toDateString();
            $endsAt = $activeAcademicPeriod->ends_at->toDateString();

            foreach ($rows as $row) {
                $student = Student::withTrashed()->where('nim', $row['nim'])->first();
                if ($student instanceof Student) {
                    if ($student->trashed()) {
                        $student->restore();
                    }
                    $linkedUser = $student->user;
                    if ($linkedUser instanceof User) {
                        if ($linkedUser->trashed()) {
                            $linkedUser->restore();
                        }
                        if (!$linkedUser->is_active) {
                            $linkedUser->forceFill(['is_active' => true])->save();
                        }
                    }
                } else {
                    $student = BjuScholarshipSeeder::upsertStudentAccount(
                        $row['nim'],
                        trim($row['name']),
                        $bsdCampus->id,
                        self::studyProgramFromNim($row['nim']),
                        $row['entry_year'],
                        $passwordHash,
                    );
                }

                $evaluationPeriod = $student->assignedEvaluationPeriod(onlyOpen: true) ?? $evalPeriods['1.00'];
                $program = $programs[$row['partner']];
                $mentor = $mentorsByPartner[$row['partner']];

                $assignmentAttributes = [
                    'evaluation_period_id' => $evaluationPeriod->id,
                    'pic_user_id' => $mentor->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => InternshipAssignmentStatus::Active,
                    'notes' => "Penempatan magang Semester Gasal 2026/2027 — {$row['partner']}",
                ];

                $existingAssignments = InternshipAssignment::withTrashed()
                    ->where('student_id', $student->id)
                    ->where('internship_program_id', $program->id)
                    ->orderBy('id')
                    ->get();

                $assignment = $existingAssignments->first();

                if ($assignment instanceof InternshipAssignment) {
                    if ($assignment->trashed()) {
                        $assignment->restore();
                    }
                    $assignment->update($assignmentAttributes);

                    foreach ($existingAssignments->slice(1) as $duplicate) {
                        $duplicate->logs()->update(['internship_assignment_id' => $assignment->id]);
                        if (!$duplicate->trashed()) {
                            $duplicate->delete();
                        }
                    }
                } else {
                    $assignment = InternshipAssignment::create([
                        'student_id' => $student->id,
                        'internship_program_id' => $program->id,
                        ...$assignmentAttributes,
                    ]);
                }

                InternshipAssignmentMember::firstOrCreate(
                    [
                        'internship_assignment_id' => $assignment->id,
                        'user_id' => $mentor->id,
                        'member_role' => InternshipMemberRole::Mentor,
                        'is_active' => true,
                    ],
                    [
                        'assigned_from' => $startsAt,
                        'assigned_by' => $assigner?->id,
                    ],
                );
            }
        });
    }
}
