<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\SyncStatus;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\Campus;
use App\Models\IntegrationSource;
use App\Models\Student;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AcademicIntegrationTest extends TestCase {
    use RefreshDatabase;

    public function test_academic_records_have_no_student_or_head_mutation_routes(): void {
        $this->assertNull(Route::getRoutes()->getByName('academic-records.store'));
        $this->assertNull(Route::getRoutes()->getByName('academic-records.update'));
        $this->assertNull(Route::getRoutes()->getByName('academic-records.destroy'));
    }

    public function test_csv_import_creates_versioned_records_and_preserves_valid_data_on_partial_failure(): void {
        $campus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id, 'nim' => '20260001']);
        $period = AcademicPeriod::factory()->create(['code' => '2026-1']);
        $source = IntegrationSource::factory()->create(['code' => 'SIAKAD-CSV']);

        // Existing valid v1 record
        AcademicRecord::factory()->create([
            'student_id' => $student->id,
            'academic_period_id' => $period->id,
            'integration_source_id' => $source->id,
            'ips' => 3.50,
            'ipk' => 3.45,
            'version' => 1,
            'is_current' => true,
        ]);

        // CSV with 1 valid row (for 20260001) and 1 invalid row (unknown NIM + invalid IPK)
        $csv = "nim,ips,ipk,semester_credits,total_credits,academic_status,source_reference\n"
            . "20260001,3.80,3.62,21,84,active,SIAKAD-V2\n"
            . "99999999,3.10,3.10,20,40,active,UNKNOWN\n"
            . "20260001,4.90,3.50,20,40,active,BAD-IPS\n";

        $file = UploadedFile::fake()->createWithContent('academic.csv', $csv);

        // CampusHead is read-only on SIAKAD and cannot import or view sync logs
        $this->actingAs($head)->get(route('academic-records.index'))->assertOk();
        $this->actingAs($head)->get(route('academic-sync-logs.index'))->assertForbidden();
        $this->actingAs($head)
            ->post(route('academic-records.import'), [
                'academic_period_id' => $period->id,
                'csv_file' => $file,
            ])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post(route('academic-records.import'), [
                'academic_period_id' => $period->id,
                'csv_file' => $file,
            ])
            ->assertRedirect();

        $syncLog = SyncLog::latest('id')->firstOrFail();
        $this->assertSame(SyncStatus::Partial, $syncLog->status);
        $this->assertSame(1, $syncLog->records_succeeded);
        $this->assertSame(2, $syncLog->records_failed);

        // Old v1 kept in history with is_current=false; new v2 is_current=true
        $this->assertSame(2, AcademicRecord::where('student_id', $student->id)->count());
        $current = AcademicRecord::where('student_id', $student->id)->where('is_current', true)->firstOrFail();
        $this->assertSame(2, $current->version);
        $this->assertSame('3.80', (string) $current->ips);

        // Student sees read-only data with source and sync timestamp
        $this->actingAs($studentUser)
            ->get(route('academic-records.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('academic-records/Index')
                ->where('canImport', false)
                ->where('items.data.0.ips', '3.80')
                ->has('items.data.0.source_name')
                ->has('items.data.0.synced_at_display'));
    }
}
