<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Models\CampusEvent;
use App\Models\ContributionActivity;
use App\Models\InternshipLog;
use App\Support\DateTimeFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FixShiftedActivityDatetimesCommandTest extends TestCase {
    use RefreshDatabase;

    public function test_dry_run_does_not_modify_database(): void {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $contribution = ContributionActivity::factory()->create([
            'campus_event_id' => null,
            'title' => 'Evaluasi BJU 100%',
            'started_at' => Carbon::parse('2026-10-21 10:40:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-12-17 12:30:00', 'UTC'),
            'activity_date' => '2026-10-21',
        ]);

        $log = InternshipLog::factory()->create([
            'title' => 'Logbook Lama',
            'started_at' => Carbon::parse('2026-10-15 09:00:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-10-15 12:00:00', 'UTC'),
            'activity_date' => '2026-10-15',
        ]);

        $this->artisan('monev:fix-shifted-datetimes')
            ->assertExitCode(0);

        $contribution->refresh();
        $log->refresh();

        $this->assertSame('2026-10-21 10:40:00', $contribution->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-17 12:30:00', $contribution->ended_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15 09:00:00', $log->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15 12:00:00', $log->ended_at?->format('Y-m-d H:i:s'));
    }

    public function test_apply_fixes_manual_contributions_and_internship_logs_but_skips_campus_event_rows(): void {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $campusEvent = CampusEvent::factory()->create([
            'started_at' => Carbon::parse('2026-11-05 02:00:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-11-05 06:00:00', 'UTC'),
        ]);

        $manualContribution = ContributionActivity::factory()->create([
            'campus_event_id' => null,
            'title' => 'Evaluasi BJU Manual',
            'started_at' => Carbon::parse('2026-10-21 10:40:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-12-17 12:30:00', 'UTC'),
            'activity_date' => '2026-10-21',
        ]);

        $eventContribution = ContributionActivity::factory()->create([
            'campus_event_id' => $campusEvent->id,
            'title' => 'Seminar Katalog Kampus',
            'started_at' => Carbon::parse('2026-11-05 02:00:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-11-05 06:00:00', 'UTC'),
            'activity_date' => '2026-11-05',
        ]);

        $log = InternshipLog::factory()->create([
            'title' => 'Logbook Magang Lama',
            'started_at' => Carbon::parse('2026-10-15 09:00:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-10-15 12:00:00', 'UTC'),
            'activity_date' => '2026-10-15',
        ]);

        $this->artisan('monev:fix-shifted-datetimes', ['--apply' => true, '--force' => true])
            ->assertExitCode(0);

        $manualContribution->refresh();
        $eventContribution->refresh();
        $log->refresh();

        $this->assertSame('2026-10-21 03:40:00', $manualContribution->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-17 05:30:00', $manualContribution->ended_at?->format('Y-m-d H:i:s'));
        $this->assertSame('21 Oct 2026, 10:40', DateTimeFormat::display($manualContribution->started_at));
        $this->assertSame('17 Dec 2026, 12:30', DateTimeFormat::display($manualContribution->ended_at));

        // CampusEvent-linked contribution must remain untouched
        $this->assertSame('2026-11-05 02:00:00', $eventContribution->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-05 06:00:00', $eventContribution->ended_at?->format('Y-m-d H:i:s'));

        $this->assertSame('2026-10-15 02:00:00', $log->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15 05:00:00', $log->ended_at?->format('Y-m-d H:i:s'));
        $this->assertSame('15 Oct 2026, 09:00', DateTimeFormat::display($log->started_at));
        $this->assertSame('15 Oct 2026, 12:00', DateTimeFormat::display($log->ended_at));
    }

    public function test_before_cutoff_and_table_filter_restrict_affected_rows(): void {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $oldLog = InternshipLog::factory()->create([
            'title' => 'Old Log',
            'started_at' => Carbon::parse('2026-10-15 09:00:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-10-15 12:00:00', 'UTC'),
            'activity_date' => '2026-10-15',
            'created_at' => Carbon::parse('2026-12-18 02:00:00', 'UTC'), // 09:00 WIB
        ]);

        $newLog = InternshipLog::factory()->create([
            'title' => 'New Log',
            'started_at' => Carbon::parse('2026-10-15 02:00:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-10-15 05:00:00', 'UTC'),
            'activity_date' => '2026-10-15',
            'created_at' => Carbon::parse('2026-12-18 04:00:00', 'UTC'), // 11:00 WIB
        ]);

        $contribution = ContributionActivity::factory()->create([
            'campus_event_id' => null,
            'title' => 'Contribution Untouched',
            'started_at' => Carbon::parse('2026-10-21 10:40:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-12-17 12:30:00', 'UTC'),
            'activity_date' => '2026-10-21',
            'created_at' => Carbon::parse('2026-12-18 02:00:00', 'UTC'),
        ]);

        $this->artisan('monev:fix-shifted-datetimes', [
            '--apply' => true,
            '--force' => true,
            '--table' => 'internship_logs',
            '--before' => '2026-12-18 10:00',
        ])->assertExitCode(0);

        $oldLog->refresh();
        $newLog->refresh();
        $contribution->refresh();

        $this->assertSame('2026-10-15 02:00:00', $oldLog->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15 02:00:00', $newLog->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-21 10:40:00', $contribution->started_at?->format('Y-m-d H:i:s'));
    }

    public function test_invalid_table_option_fails(): void {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $this->artisan('monev:fix-shifted-datetimes', ['--table' => 'invalid'])
            ->assertExitCode(1);
    }
}
