<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Enums\IntegrationDriver;
use App\Models\AcademicPeriod;
use App\Services\Academic\Contracts\AcademicIntegrationAdapter;

final class SiakadApiAcademicAdapter implements AcademicIntegrationAdapter {
    public function driver(): IntegrationDriver {
        return IntegrationDriver::SiakadApi;
    }

    public function fetchRecords(AcademicPeriod $period, array $payload): array {
        return [
            'rows' => [],
            'errors' => [[
                'row' => 0,
                'nim' => null,
                'message' => "Integrasi API resmi SIAKAD untuk periode {$period->code} belum dikonfigurasi oleh tim IT kampus. Gunakan import CSV terkontrol sebagai fallback.",
            ]],
        ];
    }
}
