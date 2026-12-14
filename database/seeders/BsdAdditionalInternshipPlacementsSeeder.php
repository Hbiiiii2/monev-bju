<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds the 21 additional/confirmed UBSI Kampus BSD internship placements
 * (22 placement rows — Dewi Citra Lestari is placed in both AKADEMIK and NON AKADEMIK).
 *
 * Safe to run standalone in production:
 * `php artisan db:seed --class=BsdAdditionalInternshipPlacementsSeeder --force`
 */
class BsdAdditionalInternshipPlacementsSeeder extends Seeder {
    /**
     * Notes on source list normalization:
     * - Row #13 (`DITHA NOER AFRIANTI`): source list had typo NIM `17260088` (belongs to Fauzan Abdullah);
     *   normalized to canonical NIM `17260099`.
     * - Row #5 (`milenialnews`) and Rows #13-#15 (`tangeranghitz`) map to canonical partner `TANGERANG HITZ`.
     * - Row #20 (`Dewi Citra Lestari`, `Akademik dan Non Akademik`) creates placements in both `AKADEMIK` and `NON AKADEMIK`.
     *
     * @return list<array{partner: string, nim: string, name: string, entry_year: int}>
     */
    public static function placementDataset(): array {
        return [
            ['partner' => 'KIAN EO', 'nim' => '19261228', 'name' => 'Mochamad Arya Ervian Pramata', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '19260342', 'name' => 'Shella Deawati', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260168', 'name' => 'Ibanez Nur Latansa', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260224', 'name' => 'Bunga Azizah Supandi', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '44260174', 'name' => 'Endah Dwi Aryanti', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260193', 'name' => 'Natasya Azzahra', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '19260277', 'name' => 'Fasha Ramadhan', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260196', 'name' => 'Mudrika Rizki', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260675', 'name' => 'Qaisya Luthfianti Butar Butar', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260321', 'name' => 'Anjani Dwi Lestari', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '19260343', 'name' => 'Anggita Hanum Cahyani', 'entry_year' => 2026],
            ['partner' => 'BSD HITZ', 'nim' => '19260401', 'name' => 'Areefa Rasheeda Ghaniarty', 'entry_year' => 2026],
            // Source list had typo 17260088 (Fauzan Abdullah); normalized to Ditha Noerafrianti's canonical NIM 17260099.
            ['partner' => 'TANGERANG HITZ', 'nim' => '17260099', 'name' => 'Ditha Noerafrianti', 'entry_year' => 2026],
            ['partner' => 'TANGERANG HITZ', 'nim' => '17250183', 'name' => 'Dyhar Rayhan', 'entry_year' => 2025],
            ['partner' => 'TANGERANG HITZ', 'nim' => '44240856', 'name' => 'Antonio Accursio Jannuar Doja', 'entry_year' => 2024],
            ['partner' => 'MARKOM', 'nim' => '15260189', 'name' => 'Rini Ratnasari', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64261015', 'name' => 'Cahaya Dinda Azzya', 'entry_year' => 2026],
            ['partner' => 'KIAN EO', 'nim' => '64261033', 'name' => 'Nadhifah', 'entry_year' => 2026],
            ['partner' => 'MARKOM', 'nim' => '44260715', 'name' => 'Aisyah Az zahra', 'entry_year' => 2026],
            ['partner' => 'AKADEMIK', 'nim' => '44240272', 'name' => 'Dewi Citra Lestari', 'entry_year' => 2024],
            ['partner' => 'NON AKADEMIK', 'nim' => '44240272', 'name' => 'Dewi Citra Lestari', 'entry_year' => 2024],
            ['partner' => 'BSD HITZ', 'nim' => '15260170', 'name' => 'Marchel Binoor Maulana', 'entry_year' => 2026],
        ];
    }

    public function run(): void {
        $this->call(BsdEventsAndPartnersSeeder::class);

        BsdInternshipPlacementsSeeder::seedPlacements(self::placementDataset());
    }
}
