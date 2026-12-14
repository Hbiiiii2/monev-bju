<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->dropColumn(['evidence_file_path', 'evidence_file_name']);
        });

        Schema::table('internship_assignments', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('internship_partner_id');
        });

        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->dropForeign(['student_id']);
            $table->dropIndex(['student_id', 'activity_date']);
            $table->dropColumn(['student_id', 'evidence_file_path', 'evidence_file_name']);
            $table->index(['internship_assignment_id', 'activity_date'], 'internship_logs_assign_date_idx');
        });

        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->index(['student_id', 'updated_at'], 'perf_student_updated_idx');
        });

        Schema::table('activity_logs', static function (Blueprint $table): void {
            $table->index(['campus_id', 'created_at'], 'activity_logs_campus_created_idx');
            $table->index(['user_id', 'created_at'], 'activity_logs_user_created_idx');
        });

        Schema::table('academic_records', static function (Blueprint $table): void {
            $table->index(['student_id', 'is_current', 'synced_at'], 'acad_rec_student_curr_sync_idx');
        });
    }

    public function down(): void {
        Schema::table('academic_records', static function (Blueprint $table): void {
            $table->dropIndex('acad_rec_student_curr_sync_idx');
        });

        Schema::table('activity_logs', static function (Blueprint $table): void {
            $table->dropIndex('activity_logs_campus_created_idx');
            $table->dropIndex('activity_logs_user_created_idx');
        });

        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->dropIndex('perf_student_updated_idx');
        });

        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->dropIndex('internship_logs_assign_date_idx');
            $table->foreignId('student_id')->nullable()->after('internship_assignment_id')->constrained('students')->cascadeOnDelete();
            $table->string('evidence_file_path', 500)->nullable()->after('evidence_url');
            $table->string('evidence_file_name', 255)->nullable()->after('evidence_file_path');
            $table->index(['student_id', 'activity_date']);
        });

        Schema::table('internship_assignments', static function (Blueprint $table): void {
            $table->foreignId('internship_partner_id')->nullable()->after('student_id')->constrained('internship_partners')->restrictOnDelete();
        });

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->string('evidence_file_path', 500)->nullable()->after('evidence_url');
            $table->string('evidence_file_name', 255)->nullable()->after('evidence_file_path');
        });
    }
};
