<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->dropColumn([
                'division',
                'event_mode',
                'location',
                'jobdesk',
                'output_result',
                'obstacles',
            ]);
        });

        Schema::table('internship_assignments', static function (Blueprint $table): void {
            $table->dropColumn('division');
        });

        Schema::table('internship_transfers', static function (Blueprint $table): void {
            $table->dropColumn(['from_division', 'to_division']);
        });
    }

    public function down(): void {
        Schema::table('internship_assignments', static function (Blueprint $table): void {
            $table->string('division', 30)->default('media')->after('evaluation_period_id');
        });

        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->string('division', 30)->default('media')->after('internship_assignment_id');
            $table->string('event_mode', 20)->nullable()->after('ended_at');
            $table->string('location', 200)->nullable()->after('event_mode');
            $table->text('jobdesk')->nullable()->after('work_description');
            $table->text('output_result')->nullable()->after('jobdesk');
            $table->text('obstacles')->nullable()->after('output_result');
        });

        Schema::table('internship_transfers', static function (Blueprint $table): void {
            $table->string('from_division', 30)->default('media')->after('to_internship_program_id');
            $table->string('to_division', 30)->default('media')->after('from_division');
        });
    }
};
