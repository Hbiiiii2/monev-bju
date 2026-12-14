<?php

declare(strict_types=1);

namespace App\Enums;

use function array_map;

enum IntegrationDriver: string {
    case CsvImport = 'csv_import';
    case SiakadApi = 'siakad_api';
    case DbReplica = 'db_replica';

    public function label(): string {
        return match ($this) {
            self::CsvImport => 'Import CSV Terkontrol',
            self::SiakadApi => 'API Resmi SIAKAD',
            self::DbReplica => 'Read-Only Replica',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array {
        return array_map(
            static fn (self $driver): array => [
                'value' => $driver->value,
                'label' => $driver->label(),
            ],
            self::cases(),
        );
    }
}
