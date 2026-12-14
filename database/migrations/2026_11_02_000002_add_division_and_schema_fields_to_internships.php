<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('internship_assignments', static function (Blueprint $table): void {
            $table->string('division', 30)->default('media')->after('evaluation_period_id');
        });

        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->string('division', 30)->default('media')->after('student_id');
            $table->dateTime('started_at')->nullable()->after('activity_date');
            $table->dateTime('ended_at')->nullable()->after('started_at');
            $table->string('event_mode', 20)->nullable()->after('ended_at');
            $table->string('location', 200)->nullable()->after('event_mode');
            $table->text('jobdesk')->nullable()->after('work_description');
        });
    }

    public function down(): void {
        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->dropColumn([
                'division',
                'started_at',
                'ended_at',
                'event_mode',
                'location',
                'jobdesk',
            ]);
        });

        Schema::table('internship_assignments', static function (Blueprint $table): void {
            $table->dropColumn('division');
        });
    }
};
