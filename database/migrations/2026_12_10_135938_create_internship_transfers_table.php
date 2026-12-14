<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('internship_transfers', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_assignment_id')->constrained('internship_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('from_internship_program_id')
                ->nullable()
                ->constrained('internship_programs')
                ->nullOnDelete();
            $table->foreignId('to_internship_program_id')
                ->nullable()
                ->constrained('internship_programs')
                ->nullOnDelete();
            $table->string('from_division', 30);
            $table->string('to_division', 30);
            $table->foreignId('from_mentor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('to_mentor_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->date('effective_date');
            $table->text('reason');
            $table->string('status', 30)->default('pending');
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('decided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamps();

            $table->index(['internship_assignment_id', 'status'], 'intern_transfer_assign_status_idx');
            $table->index(['status', 'effective_date'], 'intern_transfer_status_date_idx');
            $table->index(['student_id', 'created_at'], 'intern_transfer_student_created_idx');
        });
    }

    public function down(): void {
        Schema::dropIfExists('internship_transfers');
    }
};
