<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('organization_appointments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('position_title', 120)->default('Ketua Organisasi');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('appointed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'valid_from', 'valid_until'], 'org_appt_org_dates_idx');
            $table->index(['user_id', 'is_active'], 'org_appt_user_active_idx');
        });

        Schema::table('organization_portfolio_events', static function (Blueprint $table): void {
            $table->foreignId('organization_appointment_id')
                ->nullable()
                ->after('chair_decided_by')
                ->constrained('organization_appointments', 'id', 'org_port_events_appt_fk')
                ->nullOnDelete();
        });

        Schema::create('internship_assignment_members', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_assignment_id')->constrained('internship_assignments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('member_role', 30);
            $table->date('assigned_from');
            $table->date('assigned_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['internship_assignment_id', 'member_role', 'is_active'], 'intern_assign_member_role_idx');
            $table->index(['user_id', 'is_active'], 'intern_assign_member_user_idx');
        });

        Schema::create('internship_evaluation_amendments', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_monthly_evaluation_id')
                ->constrained('internship_monthly_evaluations', 'id', 'intern_eval_amend_eval_fk')
                ->cascadeOnDelete();
            $table->foreignId('amended_by')->constrained('users')->cascadeOnDelete();
            $table->decimal('previous_total_score', 5, 2);
            $table->decimal('new_total_score', 5, 2);
            $table->json('previous_details_snapshot');
            $table->json('new_details_snapshot');
            $table->text('reason');
            $table->timestamps();
        });

        Schema::create('scholarship_status_histories', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scholarship_recipient_id')
                ->constrained('scholarship_recipients', 'id', 'sch_hist_recipient_fk')
                ->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('reason')->nullable();
            $table->date('effective_date')->nullable();
            $table->foreignId('performance_summary_id')->nullable()->constrained('performance_summaries')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scholarship_recipient_id', 'created_at'], 'sch_hist_rec_created_idx');
        });

        Schema::create('scholarship_appeals', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('performance_summary_id')->constrained('performance_summaries')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 30)->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'sch_appeal_status_idx');
            $table->index(['student_id', 'status'], 'sch_appeal_student_status_idx');
        });

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->string('claim_fingerprint', 64)->nullable()->after('evidence_url');
            $table->index(['student_id', 'evaluation_period_id', 'claim_fingerprint'], 'contrib_act_fingerprint_idx');
        });

        Schema::table('achievement_levels', static function (Blueprint $table): void {
            $table->decimal('points', 5, 2)->default(0)->after('name');
        });

        Schema::table('achievement_types', static function (Blueprint $table): void {
            $table->decimal('points', 5, 2)->default(0)->after('name');
        });

        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->string('readiness_status', 30)->default('not_started')->after('compliance_status');
            $table->string('recommendation', 40)->nullable()->after('missing_data');
            $table->json('recommendation_reasons')->nullable()->after('recommendation');
            $table->json('domain_scores')->nullable()->after('achievement_bonus');
            $table->date('decision_effective_date')->nullable()->after('decision_at');
            $table->timestamp('administrative_executed_at')->nullable()->after('academic_review_notes');
            $table->foreignId('administrative_executed_by')
                ->nullable()
                ->after('administrative_executed_at')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Backfill initial organization appointments from organizations.chair_user_id
        $now = now();
        $yearStart = $now->copy()->startOfYear()->toDateString();

        $orgs = DB::table('organizations')
            ->whereNotNull('chair_user_id')
            ->whereNull('deleted_at')
            ->get(['id', 'chair_user_id']);

        foreach ($orgs as $org) {
            DB::table('organization_appointments')->insert([
                'organization_id' => $org->id,
                'user_id' => $org->chair_user_id,
                'position_title' => 'Ketua Organisasi',
                'valid_from' => $yearStart,
                'valid_until' => null,
                'is_active' => true,
                'notes' => 'Migrasi masa jabatan awal dari data organisasi.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Backfill initial internship PIC members from internship_assignments.pic_user_id
        $assignments = DB::table('internship_assignments')
            ->whereNotNull('pic_user_id')
            ->whereNull('deleted_at')
            ->get(['id', 'pic_user_id', 'starts_at']);

        foreach ($assignments as $assignment) {
            DB::table('internship_assignment_members')->insert([
                'internship_assignment_id' => $assignment->id,
                'user_id' => $assignment->pic_user_id,
                'member_role' => 'pic',
                'assigned_from' => $assignment->starts_at ?? $now->toDateString(),
                'assigned_until' => null,
                'is_active' => true,
                'notes' => 'Migrasi PIC awal dari penempatan magang.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void {
        Schema::table('performance_summaries', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('administrative_executed_by');
            $table->dropColumn([
                'readiness_status',
                'recommendation',
                'recommendation_reasons',
                'domain_scores',
                'decision_effective_date',
                'administrative_executed_at',
            ]);
        });

        Schema::table('achievement_types', static function (Blueprint $table): void {
            $table->dropColumn('points');
        });

        Schema::table('achievement_levels', static function (Blueprint $table): void {
            $table->dropColumn('points');
        });

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->dropIndex('contrib_act_fingerprint_idx');
            $table->dropColumn('claim_fingerprint');
        });

        Schema::dropIfExists('scholarship_appeals');
        Schema::dropIfExists('scholarship_status_histories');
        Schema::dropIfExists('internship_evaluation_amendments');
        Schema::dropIfExists('internship_assignment_members');

        Schema::table('organization_portfolio_events', static function (Blueprint $table): void {
            $table->dropForeign('org_port_events_appt_fk');
            $table->dropColumn('organization_appointment_id');
        });

        Schema::dropIfExists('organization_appointments');
    }
};
