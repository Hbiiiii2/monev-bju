<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->string('scholarship_decision', 20)->default('pending')->after('scholarship_decision_note');
            $table->foreignId('decision_by')->nullable()->after('scholarship_decision')->constrained('users')->nullOnDelete();
            $table->timestamp('decision_at')->nullable()->after('decision_by');
            $table->string('academic_review_status', 25)->default('not_submitted')->after('decision_at');
            $table->foreignId('academic_reviewed_by')->nullable()->after('academic_review_status')->constrained('users')->nullOnDelete();
            $table->timestamp('academic_reviewed_at')->nullable()->after('academic_reviewed_by');
            $table->text('academic_review_notes')->nullable()->after('academic_reviewed_at');

            $table->index(['academic_review_status', 'scholarship_decision'], 'perf_academic_review_decision_idx');
        });
    }

    public function down(): void {
        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->dropIndex('perf_academic_review_decision_idx');
            $table->dropConstrainedForeignId('academic_reviewed_by');
            $table->dropConstrainedForeignId('decision_by');
            $table->dropColumn([
                'scholarship_decision',
                'decision_at',
                'academic_review_status',
                'academic_reviewed_at',
                'academic_review_notes',
            ]);
        });
    }
};
