<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('notifications', static function (Blueprint $table): void {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_idx');
        });

        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->index(['status', 'activity_date'], 'internship_logs_status_date_idx');
        });

        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->index(['academic_review_status', 'is_finalized'], 'perf_academic_review_finalized_idx');
        });
    }

    public function down(): void {
        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->dropIndex('perf_academic_review_finalized_idx');
        });

        Schema::table('internship_logs', static function (Blueprint $table): void {
            $table->dropIndex('internship_logs_status_date_idx');
        });

        Schema::table('notifications', static function (Blueprint $table): void {
            $table->dropIndex('notifications_notifiable_read_idx');
        });
    }
};
