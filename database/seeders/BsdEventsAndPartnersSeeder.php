<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CampusEventType;
use App\Enums\InternshipProgramStatus;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\CampusEvent;
use App\Models\EvaluationPeriod;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use App\Models\User;
use App\Support\DateTimeFormat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds UBSI Kampus BSD campus events (Aug–Dec 2026) and the 7 official internship
 * partners (`Mitra Magang`) with their dedicated Mentor Magang (`internship_pic`) accounts.
 */
class BsdEventsAndPartnersSeeder extends Seeder {
    /**
     * @return list<array{
     *     name: string,
     *     event_type: CampusEventType,
     *     started_at: string,
     *     ended_at: string,
     *     location: string,
     *     description: string,
     * }>
     */
    public static function eventSpecs(): array {
        return [
            [
                'name' => 'UBSI Alumni Padel Day 2026',
                'event_type' => CampusEventType::Other,
                'started_at' => '2026-08-01T08:00',
                'ended_at' => '2026-08-01T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Kegiatan kebersamaan alumni UBSI Kampus BSD tahun 2026.',
            ],
            [
                'name' => 'Open Bhoot CFD Paradise City dan BSD',
                'event_type' => CampusEventType::Delegation,
                'started_at' => '2026-08-02T08:00',
                'ended_at' => '2026-08-02T16:00',
                'location' => 'CFD Paradise City dan BSD',
                'description' => 'Kegiatan Open Booth promosi kampus di CFD Paradise City dan BSD.',
            ],
            [
                'name' => 'Open Bhoot CFD BSD',
                'event_type' => CampusEventType::Delegation,
                'started_at' => '2026-08-02T08:00',
                'ended_at' => '2026-08-02T16:00',
                'location' => 'CFD BSD',
                'description' => 'Kegiatan Open Booth promosi kampus di CFD BSD.',
            ],
            [
                'name' => 'HO Kuliah nggak cuma lulus, tapi siap karir',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-08-27T08:00',
                'ended_at' => '2026-08-27T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout edukasi kesiapan karir mahasiswa UBSI Kampus BSD.',
            ],
            [
                'name' => 'BKOT',
                'event_type' => CampusEventType::Other,
                'started_at' => '2026-08-29T08:00',
                'ended_at' => '2026-08-29T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Bincang Kampus Bersama Orang Tua (BKOT) UBSI Kampus BSD.',
            ],
            [
                'name' => 'Workshop Kolaborasi : Grow with vision',
                'event_type' => CampusEventType::Workshop,
                'started_at' => '2026-08-29T08:00',
                'ended_at' => '2026-08-29T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Workshop kolaborasi pengembangan visi mahasiswa UBSI Kampus BSD.',
            ],
            [
                'name' => 'HO KUPAS TUNTAS PMB GELOMBANG VI UBSI KAMPUS BSD',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-08-31T08:00',
                'ended_at' => '2026-08-31T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout informasi penerimaan mahasiswa baru gelombang VI.',
            ],
            [
                'name' => 'Open Bhoot CFD Teras Kota',
                'event_type' => CampusEventType::Delegation,
                'started_at' => '2026-09-08T08:00',
                'ended_at' => '2026-09-08T16:00',
                'location' => 'CFD Teras Kota BSD',
                'description' => 'Kegiatan Open Booth promosi kampus di CFD Teras Kota BSD.',
            ],
            [
                'name' => 'Incerfest BJU 2026',
                'event_type' => CampusEventType::Other,
                'started_at' => '2026-09-11T08:00',
                'ended_at' => '2026-09-11T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Festival penerima Beasiswa Jalur Undangan (BJU) tahun 2026.',
            ],
            [
                'name' => 'Ormik MABA 2026',
                'event_type' => CampusEventType::Other,
                'started_at' => '2026-09-16T08:00',
                'ended_at' => '2026-09-16T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Orientasi Akademik Mahasiswa Baru (Ormik MABA) 2026 UBSI Kampus BSD.',
            ],
            [
                'name' => 'HO BELUM TERLAMBAT UNTUK KULIAH!',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-09-25T08:00',
                'ended_at' => '2026-09-25T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout motivasi melanjutkan pendidikan tinggi di UBSI Kampus BSD.',
            ],
            [
                'name' => 'HO UNLOCK YOUR FUTURE',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-10-02T08:00',
                'ended_at' => '2026-10-02T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout perencanaan masa depan dan karir mahasiswa.',
            ],
            [
                'name' => 'Evaluasi BJU UBSI Kampus BSD',
                'event_type' => CampusEventType::Other,
                'started_at' => '2026-10-02T08:00',
                'ended_at' => '2026-10-02T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Kegiatan evaluasi penerima Beasiswa Jalur Undangan UBSI Kampus BSD.',
            ],
            [
                'name' => 'Workshop Kolaborasi : Speak with Confidence, Host with Excellence',
                'event_type' => CampusEventType::Workshop,
                'started_at' => '2026-10-16T08:00',
                'ended_at' => '2026-10-16T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Workshop kolaborasi public speaking dan MC/host profesional.',
            ],
            [
                'name' => 'Open Bhoot SMAN 17 KABTANG',
                'event_type' => CampusEventType::Delegation,
                'started_at' => '2026-10-22T08:00',
                'ended_at' => '2026-10-22T16:00',
                'location' => 'SMAN 17 Kabupaten Tangerang',
                'description' => 'Kegiatan Open Booth dan sosialisasi kampus di SMAN 17 Kabupaten Tangerang.',
            ],
            [
                'name' => 'HO A Level Up Your Future',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-10-23T08:00',
                'ended_at' => '2026-10-23T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout peningkatan kompetensi dan masa depan mahasiswa.',
            ],
            [
                'name' => 'HO new Campus, New Journey',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-10-28T08:00',
                'ended_at' => '2026-10-28T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout pengenalan kehidupan kampus di UBSI Kampus BSD.',
            ],
            [
                'name' => 'Workshop Kolaborasi : Smart Writing with AI',
                'event_type' => CampusEventType::Workshop,
                'started_at' => '2026-10-30T08:00',
                'ended_at' => '2026-10-30T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Workshop kolaborasi teknik penulisan cerdas memanfaatkan kecerdasan buatan.',
            ],
            [
                'name' => 'HO Unlock Your Uni Era',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-11-06T08:00',
                'ended_at' => '2026-11-06T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout persiapan memasuki dunia perkuliahan.',
            ],
            [
                'name' => 'Workshop Kolaborasi : Customer Relationship Management',
                'event_type' => CampusEventType::Workshop,
                'started_at' => '2026-11-13T08:00',
                'ended_at' => '2026-11-13T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Workshop kolaborasi strategi pengelolaan hubungan pelanggan (CRM).',
            ],
            [
                'name' => 'HO NEW JOURNEY: TRANSISI DARI SISWA SAMPAI JADI MAHASISWA BARU',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-11-20T08:00',
                'ended_at' => '2026-11-20T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sesi Hangout pendampingan transisi siswa menuju mahasiswa baru.',
            ],
            [
                'name' => 'KPU GOES TO CAMPUS UBSI BSD',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-11-26T08:00',
                'ended_at' => '2026-11-26T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Sosialisasi edukasi demokrasi oleh KPU di UBSI Kampus BSD.',
            ],
            [
                'name' => 'Workshop Kolaborasi: Mental Heart',
                'event_type' => CampusEventType::Workshop,
                'started_at' => '2026-11-27T08:00',
                'ended_at' => '2026-11-27T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Workshop kolaborasi kesehatan mental dan pengembangan diri mahasiswa.',
            ],
            [
                'name' => 'Seminar Pahlawan Digital',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-12-01T08:00',
                'ended_at' => '2026-12-01T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Seminar literasi dan peran pahlawan digital bagi mahasiswa.',
            ],
            [
                'name' => 'Incerfest BJU angkatan 2024 dan 2025',
                'event_type' => CampusEventType::Other,
                'started_at' => '2026-12-02T08:00',
                'ended_at' => '2026-12-02T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Kegiatan Incerfest khusus penerima Beasiswa Jalur Undangan angkatan 2024 dan 2025.',
            ],
            [
                'name' => 'Seminar Proaksiku Agapro',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-12-02T08:00',
                'ended_at' => '2026-12-02T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Seminar pengembangan program aksi dan kreativitas mahasiswa Proaksiku Agapro.',
            ],
            [
                'name' => 'Seminar Prakerin SMKN 6 KABTANG',
                'event_type' => CampusEventType::Seminar,
                'started_at' => '2026-12-10T08:00',
                'ended_at' => '2026-12-10T16:00',
                'location' => 'SMKN 6 Kabupaten Tangerang',
                'description' => 'Seminar pembekalan praktik kerja industri untuk siswa SMKN 6 Kabupaten Tangerang.',
            ],
            [
                'name' => 'Workshop Kolaborasi : Create More Powerful Content with Smart Copywriting!',
                'event_type' => CampusEventType::Workshop,
                'started_at' => '2026-12-11T08:00',
                'ended_at' => '2026-12-11T16:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Workshop kolaborasi penulisan copywriting efektif untuk konten digital.',
            ],
            [
                'name' => 'BSI Flash',
                'event_type' => CampusEventType::Other,
                'started_at' => '2026-12-10T08:00',
                'ended_at' => '2026-12-16T17:00',
                'location' => 'UBSI Kampus BSD',
                'description' => 'Pekan kompetisi olahraga, seni, dan kreativitas BSI Flash (10–16 Desember 2026).',
            ],
        ];
    }

    /**
     * @return list<array{
     *     name: string,
     *     pic_name: string,
     *     phone: ?string,
     *     email: string,
     *     account_name: string,
     * }>
     */
    public static function partnerSpecs(): array {
        return [
            [
                'name' => 'KIAN EO',
                'pic_name' => 'Mahmudsafudin M.Kom',
                'phone' => '081283347952',
                'email' => 'kian.eo@bsi.ac.id',
                'account_name' => 'Mahmudsafudin M.Kom — KIAN EO',
            ],
            [
                'name' => 'BSD HITZ',
                'pic_name' => 'Mahmudsafudin M.Kom',
                'phone' => '081283347952',
                'email' => 'bsd.hitz@bsi.ac.id',
                'account_name' => 'Mahmudsafudin M.Kom — BSD HITZ',
            ],
            [
                'name' => 'AKADEMIK',
                'pic_name' => 'Mahmudsafudin M.Kom',
                'phone' => '081283347952',
                'email' => 'akademik.magang@bsi.ac.id',
                'account_name' => 'Mahmudsafudin M.Kom — AKADEMIK',
            ],
            [
                'name' => 'NON AKADEMIK',
                'pic_name' => 'Mahmudsafudin M.Kom',
                'phone' => '081283347952',
                'email' => 'non.akademik.magang@bsi.ac.id',
                'account_name' => 'Mahmudsafudin M.Kom — NON AKADEMIK',
            ],
            [
                'name' => 'TANGERANG HITZ',
                'pic_name' => 'Nuzul',
                'phone' => null,
                'email' => 'tanghitz@bsi.ac.id',
                'account_name' => 'Nuzul — TANGERANG HITZ',
            ],
            [
                'name' => 'DCC',
                'pic_name' => 'Mahmudsafudin M.Kom',
                'phone' => '081283347952',
                'email' => 'dcc@bsi.ac.id',
                'account_name' => 'Mahmudsafudin M.Kom — DCC',
            ],
            [
                'name' => 'MARKOM',
                'pic_name' => 'Mahmudsafudin M.Kom',
                'phone' => '081283347952',
                'email' => 'markom.magang@bsi.ac.id',
                'account_name' => 'Mahmudsafudin M.Kom — MARKOM',
            ],
        ];
    }

    /**
     * Upserts the 7 canonical Semester active InternshipProgram records (one per official BSD partner)
     * and returns them keyed by partner name.
     *
     * @return array<string, InternshipProgram>
     */
    public static function seedDefaultPartnerPrograms(
        AcademicPeriod $academicPeriod,
        EvaluationPeriod $evaluationPeriod,
    ): array {
        /** @var array<string, InternshipProgram> $programs */
        $programs = [];

        foreach (self::partnerSpecs() as $spec) {
            $partner = InternshipPartner::where('name', $spec['name'])->first();
            if (!$partner instanceof InternshipPartner) {
                continue;
            }

            $programs[$partner->name] = InternshipProgram::updateOrCreate(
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

        return $programs;
    }

    public function run(): void {
        $passwordHash = Hash::make('password');

        DB::transaction(function () use ($passwordHash): void {
            $bsdCampus = BjuScholarshipSeeder::seedBsdCampus();

            $creator = User::query()->where('email', 'mahfud@bsi.ac.id')->first()
                ?? User::query()->where('email', 'kepala.bsd@monev.ac.id')->first()
                ?? User::query()->where('role', UserRole::SuperAdmin)->first()
                ?? User::query()->where('role', UserRole::CampusHead)->first();

            foreach (self::eventSpecs() as $spec) {
                $existingEvent = CampusEvent::withTrashed()
                    ->where('campus_id', $bsdCampus->id)
                    ->where('name', $spec['name'])
                    ->first();

                $attributes = [
                    'campus_id' => $bsdCampus->id,
                    'event_type' => $spec['event_type'],
                    'name' => $spec['name'],
                    'started_at' => DateTimeFormat::fromInput($spec['started_at']),
                    'ended_at' => DateTimeFormat::fromInput($spec['ended_at']),
                    'location' => $spec['location'],
                    'organizer' => 'UBSI Kampus BSD',
                    'description' => $spec['description'],
                    'is_active' => true,
                    'created_by' => $creator?->id,
                ];

                if ($existingEvent instanceof CampusEvent) {
                    if ($existingEvent->trashed()) {
                        $existingEvent->restore();
                    }
                    $existingEvent->update($attributes);
                } else {
                    CampusEvent::create($attributes);
                }
            }

            foreach (self::partnerSpecs() as $spec) {
                $partner = InternshipPartner::withTrashed()
                    ->where('name', $spec['name'])
                    ->first();

                $partnerAttributes = [
                    'name' => $spec['name'],
                    'address' => 'UBSI Kampus BSD, Tangerang Selatan',
                    'contact_email' => $spec['email'],
                    'contact_phone' => $spec['phone'],
                    'partner_pic_name' => $spec['pic_name'],
                    'is_active' => true,
                ];

                if ($partner instanceof InternshipPartner) {
                    if ($partner->trashed()) {
                        $partner->restore();
                    }
                    $partner->update($partnerAttributes);
                } else {
                    $partner = InternshipPartner::create($partnerAttributes);
                }

                $mentorUser = User::withTrashed()
                    ->where('email', $spec['email'])
                    ->first();

                $userAttributes = [
                    'name' => $spec['account_name'],
                    'email' => $spec['email'],
                    'password' => $passwordHash,
                    'role' => UserRole::InternshipPic,
                    'campus_id' => $bsdCampus->id,
                    'internship_partner_id' => $partner->id,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ];

                if ($mentorUser instanceof User) {
                    if ($mentorUser->trashed()) {
                        $mentorUser->restore();
                    }
                    $mentorUser->forceFill([
                        ...$userAttributes,
                        'email_verified_at' => $mentorUser->email_verified_at ?? now(),
                    ])->save();
                } else {
                    $newMentor = new User;
                    $newMentor->forceFill($userAttributes)->save();
                }
            }
        });
    }
}
