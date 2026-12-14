<?php

declare(strict_types=1);

namespace App\Services\Academic\Contracts;

use App\Enums\AcademicRecordStatus;
use App\Enums\IntegrationDriver;
use App\Models\AcademicPeriod;

interface AcademicIntegrationAdapter {
    public function driver(): IntegrationDriver;

    /**
     * Fetch and validate normalized academic rows from the integration payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     rows: list<array{
     *         nim: string,
     *         ips: float,
     *         ipk: float,
     *         semester_credits: int|null,
     *         total_credits: int|null,
     *         academic_status: AcademicRecordStatus,
     *         source_reference: string|null
     *     }>,
     *     errors: list<array{row: int, nim: string|null, message: string}>
     * }
     */
    public function fetchRecords(AcademicPeriod $period, array $payload): array;
}
