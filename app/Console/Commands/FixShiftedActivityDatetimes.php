<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ContributionActivity;
use App\Models\InternshipLog;
use App\Support\DateTimeFormat;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

use function array_map;
use function array_slice;
use function count;
use function in_array;
use function trim;

class FixShiftedActivityDatetimes extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'monev:fix-shifted-datetimes
        {--apply : Actually write the corrected timestamps to the database (default is dry-run)}
        {--before= : Only process rows with created_at before this wall-clock datetime in display timezone (e.g. "2026-12-18 11:00")}
        {--table=all : Target table: all, contributions, or internship_logs}
        {--force : Skip confirmation prompt when --apply is set}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Repair legacy contribution and internship log timestamps that were stored as raw wall-clock time in UTC.';

    public function handle(): int {
        $targetTable = trim((string) $this->option('table'));
        if (!in_array($targetTable, ['all', 'contributions', 'internship_logs'], true)) {
            $this->error("Opsi --table tidak valid: '$targetTable'. Gunakan all, contributions, atau internship_logs.");

            return self::FAILURE;
        }

        $appTimezone = (string) config('app.timezone');
        $displayTimezone = DateTimeFormat::timezone();
        if ($appTimezone === $displayTimezone) {
            $this->info("App timezone ($appTimezone) sama dengan display timezone ($displayTimezone). Tidak ada pergeseran waktu yang perlu dikoreksi.");

            return self::SUCCESS;
        }

        $beforeRaw = trim((string) ($this->option('before') ?? ''));
        $beforeCutoff = null;
        if ($beforeRaw !== '') {
            try {
                $beforeCutoff = DateTimeFormat::fromInput($beforeRaw);
            } catch (Throwable $e) {
                $this->error("Format --before tidak valid ('$beforeRaw'): {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        $changes = [];
        if ($targetTable === 'all' || $targetTable === 'contributions') {
            $changes = [...$changes, ...$this->collectContributionChanges($beforeCutoff)];
        }
        if ($targetTable === 'all' || $targetTable === 'internship_logs') {
            $changes = [...$changes, ...$this->collectInternshipLogChanges($beforeCutoff)];
        }

        $total = count($changes);
        if ($total === 0) {
            $this->info('Tidak ada baris yang memenuhi kriteria untuk dikoreksi.');

            return self::SUCCESS;
        }

        $this->info("Ditemukan $total baris untuk dikoreksi ($displayTimezone -> $appTimezone):");
        $previewRows = array_slice($changes, 0, 50);
        $this->table(
            ['Tabel', 'ID', 'Judul', 'Tampilan Sekarang', 'Setelah Koreksi'],
            array_map(static fn (array $row): array => [
                $row['table'],
                (string) $row['id'],
                $row['title'],
                $row['current_display'],
                $row['fixed_display'],
            ], $previewRows),
        );

        if ($total > 50) {
            $remaining = $total - 50;
            $this->line("... dan $remaining baris lainnya.");
        }

        if (!(bool) $this->option('apply')) {
            $this->warn('Mode DRY-RUN: belum ada perubahan yang disimpan ke database.');
            $exampleBefore = now()->setTimezone($displayTimezone)->format('Y-m-d H:i');
            $this->line("Untuk menerapkan perubahan, jalankan: php artisan monev:fix-shifted-datetimes --apply --before=\"$exampleBefore\"");

            return self::SUCCESS;
        }

        if (!(bool) $this->option('force') && !$this->confirm("Terapkan koreksi ke $total baris di database? Pastikan sudah backup dan tidak menjalankan dua kali.")) {
            $this->info('Dibatalkan. Tidak ada perubahan yang disimpan.');

            return self::SUCCESS;
        }

        DB::transaction(static function () use ($changes): void {
            foreach ($changes as $change) {
                $payload = [];
                if ($change['new_started_at'] !== null) {
                    $payload['started_at'] = $change['new_started_at'];
                }
                if ($change['new_ended_at'] !== null) {
                    $payload['ended_at'] = $change['new_ended_at'];
                }
                if ($change['new_activity_date'] !== null) {
                    $payload['activity_date'] = $change['new_activity_date'];
                }

                if ($payload !== []) {
                    DB::table($change['table'])
                        ->where('id', $change['id'])
                        ->update($payload);
                }
            }
        });

        $this->info("Berhasil mengoreksi $total baris.");

        return self::SUCCESS;
    }

    /**
     * @return list<array{table: string, id: int, title: string, old_started_at: ?string, new_started_at: ?string, old_ended_at: ?string, new_ended_at: ?string, new_activity_date: ?string, current_display: string, fixed_display: string}>
     */
    private function collectContributionChanges(?CarbonInterface $beforeCutoff): array {
        $rows = ContributionActivity::query()
            ->whereNull('campus_event_id')
            ->where(static fn (Builder $q): Builder => $q->whereNotNull('started_at')->orWhereNotNull('ended_at'))
            ->when($beforeCutoff !== null, static fn (Builder $q): Builder => $q->where('created_at', '<', $beforeCutoff))
            ->orderBy('id')
            ->get();

        $changes = [];
        foreach ($rows as $row) {
            /** @var ContributionActivity $row */
            $changes[] = $this->buildChangeEntry('contribution_activities', $row->id, $row->title, $row->started_at, $row->ended_at);
        }

        return $changes;
    }

    /**
     * @return list<array{table: string, id: int, title: string, old_started_at: ?string, new_started_at: ?string, old_ended_at: ?string, new_ended_at: ?string, new_activity_date: ?string, current_display: string, fixed_display: string}>
     */
    private function collectInternshipLogChanges(?CarbonInterface $beforeCutoff): array {
        $rows = InternshipLog::query()
            ->where(static fn (Builder $q): Builder => $q->whereNotNull('started_at')->orWhereNotNull('ended_at'))
            ->when($beforeCutoff !== null, static fn (Builder $q): Builder => $q->where('created_at', '<', $beforeCutoff))
            ->orderBy('id')
            ->get();

        $changes = [];
        foreach ($rows as $row) {
            /** @var InternshipLog $row */
            $changes[] = $this->buildChangeEntry('internship_logs', $row->id, $row->title, $row->started_at, $row->ended_at);
        }

        return $changes;
    }

    /**
     * @return array{table: string, id: int, title: string, old_started_at: ?string, new_started_at: ?string, old_ended_at: ?string, new_ended_at: ?string, new_activity_date: ?string, current_display: string, fixed_display: string}
     */
    private function buildChangeEntry(
        string $table,
        int $id,
        string $title,
        ?CarbonInterface $startedAt,
        ?CarbonInterface $endedAt,
    ): array {
        $newStartedAt = null;
        $newActivityDate = null;
        $fixedStart = null;
        if ($startedAt !== null) {
            $fixedStart = DateTimeFormat::fromInput($startedAt->format('Y-m-d H:i:s'));
            $newStartedAt = $fixedStart->format('Y-m-d H:i:s');
            $newActivityDate = DateTimeFormat::todayString($fixedStart);
        }

        $newEndedAt = null;
        $fixedEnd = null;
        if ($endedAt !== null) {
            $fixedEnd = DateTimeFormat::fromInput($endedAt->format('Y-m-d H:i:s'));
            $newEndedAt = $fixedEnd->format('Y-m-d H:i:s');
        }

        $currentStart = $startedAt !== null ? DateTimeFormat::display($startedAt) : '—';
        $currentEnd = $endedAt !== null ? DateTimeFormat::display($endedAt) : '—';
        $fixedStartStr = $fixedStart !== null ? DateTimeFormat::display($fixedStart) : '—';
        $fixedEndStr = $fixedEnd !== null ? DateTimeFormat::display($fixedEnd) : '—';

        return [
            'table' => $table,
            'id' => $id,
            'title' => $title,
            'old_started_at' => $startedAt?->format('Y-m-d H:i:s'),
            'new_started_at' => $newStartedAt,
            'old_ended_at' => $endedAt?->format('Y-m-d H:i:s'),
            'new_ended_at' => $newEndedAt,
            'new_activity_date' => $newActivityDate,
            'current_display' => "$currentStart .. $currentEnd",
            'fixed_display' => "$fixedStartStr .. $fixedEndStr",
        ];
    }
}
