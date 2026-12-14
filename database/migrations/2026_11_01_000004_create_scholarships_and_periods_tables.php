<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('scholarships', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('scholarship_recipients', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained('scholarships')->restrictOnDelete();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'status']);
        });

        Schema::create('academic_periods', static function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->unsignedSmallInteger('year');
            $table->string('semester', 10);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('evaluation_periods', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->restrictOnDelete();
            $table->foreignId('scholarship_id')->constrained('scholarships')->restrictOnDelete();
            $table->string('name', 150);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->string('status', 20)->default('open');
            $table->decimal('min_gpa', 3, 2)->nullable();
            $table->decimal('min_ips', 3, 2)->nullable();
            $table->boolean('require_all_contribution_categories')->default(false);
            $table->string('internship_aggregation_method', 25)->default('average');
            $table->decimal('academic_weight', 5, 2)->default(40.00);
            $table->decimal('contribution_weight', 5, 2)->default(25.00);
            $table->decimal('internship_weight', 5, 2)->default(35.00);
            $table->decimal('achievement_bonus_points', 5, 2)->default(0.00);
            $table->decimal('achievement_bonus_cap', 5, 2)->default(10.00);
            $table->unsignedInteger('policy_version')->default(1);
            $table->text('policy_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'academic_period_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('evaluation_periods');
        Schema::dropIfExists('academic_periods');
        Schema::dropIfExists('scholarship_recipients');
        Schema::dropIfExists('scholarships');
    }
};
