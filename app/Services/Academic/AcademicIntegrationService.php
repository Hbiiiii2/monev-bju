<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Enums\SyncStatus;
use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\IntegrationSource;
use App\Models\Student;
use App\Models\SyncLog;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

use function count;

final class AcademicIntegrationService {
    public function __construct(
        private readonly CsvImportAcademicAdapter $csvAdapter,
    ) {
    }

    /**
     * Import academic records from a controlled CSV payload without overwriting
     * or corrupting valid historical records if errors occur.
     */
    public function importFromCsv(
        IntegrationSource $source,
        AcademicPeriod $period,
        string $csvContent,
        User $actor,
    ): SyncLog {
        $startedAt = now();

        $syncLog = SyncLog::create([
            'integration_source_id' => $source->id,
            'academic_period_id' => $period->id,
            'triggered_by' => $actor->id,
            'status' => SyncStatus::Running,
            'records_processed' => 0,
            'records_succeeded' => 0,
            'records_failed' => 0,
            'started_at' => $startedAt,
        ]);

        $parsed = $this->csvAdapter->fetchRecords($period, ['csv_content' => $csvContent]);
        $rows = $parsed['rows'];
        $errors = $parsed['errors'];
        $succeeded = 0;

        foreach ($rows as $index => $row) {
            $studentQuery = Student::query()->where('nim', $row['nim']);
            if ($actor->campus_id !== null) {
                $studentQuery->where('campus_id', $actor->campus_id);
            }

            $student = $studentQuery->first();
            if (!$student instanceof Student) {
                $errors[] = [
                    'row' => $index + 2,
                    'nim' => $row['nim'],
                    'message' => "Mahasiswa dengan NIM {$row['nim']} tidak ditemukan dalam cakupan kampus Anda.",
                ];

                continue;
            }

            DB::transaction(static function () use ($student, $period, $source, $syncLog, $row, &$succeeded): void {
                $latestVersion = (int) AcademicRecord::query()
                    ->where('student_id', $student->id)
                    ->where('academic_period_id', $period->id)
                    ->where('integration_source_id', $source->id)
                    ->max('version');

                AcademicRecord::query()
                    ->where('student_id', $student->id)
                    ->where('academic_period_id', $period->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);

                AcademicRecord::create([
                    'student_id' => $student->id,
                    'academic_period_id' => $period->id,
                    'integration_source_id' => $source->id,
                    'sync_log_id' => $syncLog->id,
                    'ips' => $row['ips'],
                    'ipk' => $row['ipk'],
                    'semester_credits' => $row['semester_credits'],
                    'total_credits' => $row['total_credits'],
                    'academic_status' => $row['academic_status'],
                    'source_reference' => $row['source_reference'],
                    'version' => $latestVersion + 1,
                    'is_current' => true,
                    'synced_at' => now(),
                ]);

                $succeeded++;
            });
        }

        $failed = count($errors);
        $processed = $succeeded + $failed;

        $status = match (true) {
            $succeeded > 0 && $failed === 0 => SyncStatus::Success,
            $succeeded > 0 => SyncStatus::Partial,
            default => SyncStatus::Failed,
        };

        $errorSummary = $failed > 0 ? $errors[0]['message'] : null;

        $syncLog->update([
            'status' => $status,
            'records_processed' => $processed,
            'records_succeeded' => $succeeded,
            'records_failed' => $failed,
            'error_summary' => $errorSummary,
            'details' => ['errors' => $errors],
            'finished_at' => now(),
        ]);

        if ($succeeded > 0) {
            $source->update(['last_synced_at' => now()]);
        }

        AuditLogger::record(
            'academic.sync',
            "Sinkronisasi akademik periode {$period->code}: {$succeeded} berhasil, {$failed} gagal.",
            $syncLog,
            $actor,
            ['status' => $status->value, 'succeeded' => $succeeded, 'failed' => $failed],
        );

        if ($status !== SyncStatus::Success) {
            $heads = User::query()
                ->whereIn('role', [UserRole::SuperAdmin->value, UserRole::AcademicStaff->value])
                ->where('is_active', true)
                ->when($actor->campus_id !== null, static fn ($q) => $q->where('campus_id', $actor->campus_id))
                ->get();

            if ($heads->isNotEmpty()) {
                Notification::send($heads, new MonevNotification(
                    'Perhatian Sinkronisasi Akademik',
                    "Import data akademik periode {$period->name} berstatus {$status->label()} ({$succeeded} berhasil, {$failed} gagal).",
                    'warning',
                    '/academic-sync-logs',
                ));
            }
        }

        return $syncLog->refresh();
    }
}
