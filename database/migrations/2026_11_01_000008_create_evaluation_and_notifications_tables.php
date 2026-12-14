<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('performance_summaries', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->restrictOnDelete();
            $table->decimal('academic_score', 5, 2)->nullable();
            $table->decimal('contribution_score', 5, 2)->nullable();
            $table->decimal('internship_score', 5, 2)->nullable();
            $table->decimal('achievement_bonus', 5, 2)->default(0.00);
            $table->decimal('total_score', 5, 2)->nullable();
            $table->string('compliance_status', 25)->default('pending_evaluation');
            $table->json('compliance_details')->nullable();
            $table->json('missing_data')->nullable();
            $table->boolean('is_finalized')->default(false);
            $table->json('policy_snapshot')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->text('evaluator_notes')->nullable();
            $table->text('scholarship_decision_note')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'evaluation_period_id'], 'performance_summary_student_period_unique');
            $table->index(['evaluation_period_id', 'compliance_status'], 'perf_sum_period_compliance_idx');
        });

        Schema::create('notifications', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('performance_summaries');
    }
};
