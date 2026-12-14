<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('internship_partners', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->text('address')->nullable();
            $table->string('contact_email', 160)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('partner_pic_name', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('internship_programs', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_partner_id')->constrained('internship_partners')->restrictOnDelete();
            $table->foreignId('evaluation_period_id')->nullable()->constrained('evaluation_periods')->nullOnDelete();
            $table->string('name', 160);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('status', 20)->default('active');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('internship_assignments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('internship_partner_id')->constrained('internship_partners')->restrictOnDelete();
            $table->foreignId('internship_program_id')->constrained('internship_programs')->restrictOnDelete();
            $table->foreignId('pic_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->restrictOnDelete();
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pic_user_id', 'status']);
            $table->index(['student_id', 'evaluation_period_id']);
        });

        Schema::create('internship_logs', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_assignment_id')->constrained('internship_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('activity_date');
            $table->string('title', 200);
            $table->text('work_description');
            $table->text('output_result')->nullable();
            $table->text('obstacles')->nullable();
            $table->string('evidence_url', 500)->nullable();
            $table->string('evidence_file_path', 500)->nullable();
            $table->string('evidence_file_name', 255)->nullable();
            $table->string('status', 25)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['internship_assignment_id', 'status']);
            $table->index(['student_id', 'activity_date']);
        });

        Schema::create('internship_log_reviews', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_log_id')->constrained('internship_logs')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 25);
            $table->string('to_status', 25);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('internship_log_id');
        });

        Schema::create('internship_evaluation_criteria', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->decimal('weight', 5, 2);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('internship_monthly_evaluations', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_assignment_id')->constrained('internship_assignments')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->string('evaluation_month', 7);
            $table->decimal('total_score', 5, 2)->nullable();
            $table->text('narrative_notes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->json('criteria_snapshot')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['internship_assignment_id', 'evaluation_month'], 'internship_eval_assignment_month_unique');
        });

        Schema::create('internship_evaluation_details', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_monthly_evaluation_id')->constrained('internship_monthly_evaluations', 'id', 'intern_eval_det_eval_fk')->cascadeOnDelete();
            $table->foreignId('internship_evaluation_criterion_id')->constrained('internship_evaluation_criteria', 'id', 'intern_eval_det_crit_fk')->restrictOnDelete();
            $table->decimal('score', 5, 2);
            $table->decimal('weight_snapshot', 5, 2);
            $table->decimal('weighted_score', 5, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['internship_monthly_evaluation_id', 'internship_evaluation_criterion_id'], 'internship_eval_detail_unique');
        });
    }

    public function down(): void {
        Schema::dropIfExists('internship_evaluation_details');
        Schema::dropIfExists('internship_monthly_evaluations');
        Schema::dropIfExists('internship_evaluation_criteria');
        Schema::dropIfExists('internship_log_reviews');
        Schema::dropIfExists('internship_logs');
        Schema::dropIfExists('internship_assignments');
        Schema::dropIfExists('internship_programs');
        Schema::dropIfExists('internship_partners');
    }
};
