<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Enums\AcademicRecordStatus;
use App\Enums\IntegrationDriver;
use App\Models\AcademicPeriod;
use App\Services\Academic\Contracts\AcademicIntegrationAdapter;

use function array_combine;
use function array_map;
use function array_slice;
use function count;
use function fclose;
use function fgetcsv;
use function fopen;
use function fwrite;
use function in_array;
use function is_numeric;
use function rewind;
use function round;
use function str_replace;
use function strtolower;
use function trim;

final class CsvImportAcademicAdapter implements AcademicIntegrationAdapter {
    public function driver(): IntegrationDriver {
        return IntegrationDriver::CsvImport;
    }

    public function fetchRecords(AcademicPeriod $period, array $payload): array {
        $csvContent = (string) ($payload['csv_content'] ?? '');
        $rows = [];
        $errors = [];

        $normalized = str_replace(["\r\n", "\r"], "\n", trim($csvContent));
        if ($normalized === '') {
            return [
                'rows' => [],
                'errors' => [['row' => 1, 'nim' => null, 'message' => 'File CSV kosong.']],
            ];
        }

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return [
                'rows' => [],
                'errors' => [['row' => 1, 'nim' => null, 'message' => 'Gagal membaca stream CSV.']],
            ];
        }

        fwrite($stream, $normalized);
        rewind($stream);

        $headerRaw = fgetcsv($stream);
        if ($headerRaw === false || $headerRaw === [null]) {
            fclose($stream);

            return [
                'rows' => [],
                'errors' => [['row' => 1, 'nim' => null, 'message' => 'Header CSV tidak ditemukan.']],
            ];
        }

        $headers = array_map(
            static fn (?string $col): string => strtolower(trim((string) $col, " \t\n\r\0\x0B\xEF\xBB\xBF")),
            $headerRaw,
        );

        foreach (['nim', 'ips', 'ipk'] as $requiredHeader) {
            if (!in_array($requiredHeader, $headers, true)) {
                fclose($stream);

                return [
                    'rows' => [],
                    'errors' => [[
                        'row' => 1,
                        'nim' => null,
                        'message' => "Kolom wajib '$requiredHeader' tidak ditemukan pada header CSV.",
                    ]],
                ];
            }
        }

        $lineNumber = 1;
        while (($rawLine = fgetcsv($stream)) !== false) {
            $lineNumber++;
            if ($rawLine === [null] || (count($rawLine) === 1 && trim((string) $rawLine[0]) === '')) {
                continue;
            }

            if (count($rawLine) < count($headers)) {
                $errors[] = [
                    'row' => $lineNumber,
                    'nim' => $rawLine[0] ?? null,
                    'message' => 'Jumlah kolom tidak sesuai dengan header.',
                ];

                continue;
            }

            $sliced = array_slice($rawLine, 0, count($headers));
            $assoc = array_combine($headers, array_map(static fn (?string $v): string => trim((string) $v), $sliced));
            $nim = $assoc['nim'] ?? '';

            if ($nim === '') {
                $errors[] = ['row' => $lineNumber, 'nim' => null, 'message' => 'NIM wajib diisi.'];

                continue;
            }

            $ipsRaw = $assoc['ips'] ?? '';
            $ipkRaw = $assoc['ipk'] ?? '';

            if (!is_numeric($ipsRaw) || !is_numeric($ipkRaw)) {
                $errors[] = ['row' => $lineNumber, 'nim' => $nim, 'message' => 'IPS dan IPK harus berupa angka.'];

                continue;
            }

            $ips = (float) $ipsRaw;
            $ipk = (float) $ipkRaw;

            if ($ips < 0.0 || $ips > 4.0 || $ipk < 0.0 || $ipk > 4.0) {
                $errors[] = [
                    'row' => $lineNumber,
                    'nim' => $nim,
                    'message' => 'IPS dan IPK harus berada di rentang 0.00 sampai 4.00.',
                ];

                continue;
            }

            $statusRaw = strtolower($assoc['academic_status'] ?? 'active');
            $status = AcademicRecordStatus::tryFrom($statusRaw);
            if ($status === null) {
                $errors[] = [
                    'row' => $lineNumber,
                    'nim' => $nim,
                    'message' => "Status akademik '$statusRaw' tidak valid (gunakan: active, probation, leave, inactive).",
                ];

                continue;
            }

            $semesterCredits = isset($assoc['semester_credits']) && $assoc['semester_credits'] !== ''
                ? (int) $assoc['semester_credits']
                : null;
            $totalCredits = isset($assoc['total_credits']) && $assoc['total_credits'] !== ''
                ? (int) $assoc['total_credits']
                : null;

            $rows[] = [
                'nim' => $nim,
                'ips' => round($ips, 2),
                'ipk' => round($ipk, 2),
                'semester_credits' => $semesterCredits,
                'total_credits' => $totalCredits,
                'academic_status' => $status,
                'source_reference' => ($assoc['source_reference'] ?? '') !== ''
                    ? $assoc['source_reference']
                    : "CSV-{$period->code}-L$lineNumber",
            ];
        }

        fclose($stream);

        return [
            'rows' => $rows,
            'errors' => $errors,
        ];
    }
}
