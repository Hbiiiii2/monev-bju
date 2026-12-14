<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('contribution_categories', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_achievement')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contribution_targets', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->cascadeOnDelete();
            $table->foreignId('contribution_category_id')->constrained('contribution_categories')->restrictOnDelete();
            $table->unsignedInteger('target_value');
            $table->string('unit', 40)->default('kegiatan');
            $table->boolean('is_mandatory')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['evaluation_period_id', 'contribution_category_id'], 'contribution_targets_period_cat_unique');
        });

        Schema::create('achievement_levels', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('achievement_types', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('contribution_activities', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->restrictOnDelete();
            $table->foreignId('contribution_category_id')->constrained('contribution_categories')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description');
            $table->date('activity_date');
            $table->string('role_in_activity', 120)->nullable();
            $table->string('organizer', 160)->nullable();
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

            $table->index(['student_id', 'evaluation_period_id', 'status'], 'contrib_act_student_period_status_idx');
            $table->index('status');
        });

        Schema::create('contribution_achievements', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contribution_activity_id')->unique()->constrained('contribution_activities')->cascadeOnDelete();
            $table->foreignId('achievement_level_id')->nullable()->constrained('achievement_levels')->nullOnDelete();
            $table->foreignId('achievement_type_id')->nullable()->constrained('achievement_types')->nullOnDelete();
            $table->string('field_of_achievement', 120)->nullable();
            $table->date('award_date')->nullable();
            $table->timestamps();
        });

        Schema::create('contribution_reviews', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contribution_activity_id')->constrained('contribution_activities')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 25);
            $table->string('to_status', 25);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('contribution_activity_id');
        });
    }

    public function down(): void {
        Schema::dropIfExists('contribution_reviews');
        Schema::dropIfExists('contribution_achievements');
        Schema::dropIfExists('contribution_activities');
        Schema::dropIfExists('achievement_types');
        Schema::dropIfExists('achievement_levels');
        Schema::dropIfExists('contribution_targets');
        Schema::dropIfExists('contribution_categories');
    }
};
