<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('integration_sources', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('driver', 30);
            $table->json('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_logs', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('integration_source_id')->constrained('integration_sources')->restrictOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20);
            $table->unsignedInteger('records_processed')->default(0);
            $table->unsignedInteger('records_succeeded')->default(0);
            $table->unsignedInteger('records_failed')->default(0);
            $table->text('error_summary')->nullable();
            $table->json('details')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['integration_source_id', 'status']);
        });

        Schema::create('academic_records', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->restrictOnDelete();
            $table->foreignId('integration_source_id')->constrained('integration_sources')->restrictOnDelete();
            $table->foreignId('sync_log_id')->nullable()->constrained('sync_logs')->nullOnDelete();
            $table->decimal('ips', 3, 2);
            $table->decimal('ipk', 3, 2);
            $table->unsignedSmallInteger('semester_credits')->nullable();
            $table->unsignedSmallInteger('total_credits')->nullable();
            $table->string('academic_status', 20)->default('active');
            $table->string('source_reference', 120)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->index(['student_id', 'academic_period_id', 'is_current']);
            $table->unique(['student_id', 'academic_period_id', 'integration_source_id', 'version'], 'academic_records_unique_version');
        });
    }

    public function down(): void {
        Schema::dropIfExists('academic_records');
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('integration_sources');
    }
};
