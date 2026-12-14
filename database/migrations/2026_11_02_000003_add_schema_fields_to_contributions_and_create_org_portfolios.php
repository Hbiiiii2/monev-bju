<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('contribution_categories', static function (Blueprint $table): void {
            $table->string('form_type', 40)->nullable()->after('name');
        });

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->dateTime('started_at')->nullable()->after('activity_date');
            $table->dateTime('ended_at')->nullable()->after('started_at');
            $table->date('membership_ended_at')->nullable()->after('ended_at');
            $table->string('location', 200)->nullable()->after('organizer');
            $table->text('jobdesk')->nullable()->after('role_in_activity');
            $table->text('output_result')->nullable()->after('description');
            $table->string('platform', 100)->nullable()->after('output_result');
            $table->string('competition_rank', 120)->nullable()->after('platform');
            $table->foreignId('organization_chair_user_id')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('organization_portfolio_events', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contribution_activity_id')
                ->constrained('contribution_activities')
                ->cascadeOnDelete();
            $table->string('event_name', 200);
            $table->dateTime('event_at');
            $table->string('location', 200);
            $table->string('event_role', 120);
            $table->text('event_jobdesk');
            $table->text('event_description');
            $table->string('evidence_url', 500)->nullable();
            $table->string('chair_approval_status', 25)->default('pending');
            $table->foreignId('chair_decided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('chair_decided_at')->nullable();
            $table->text('chair_notes')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['contribution_activity_id', 'chair_approval_status'], 'org_portfolio_act_chair_status_idx');
        });
    }

    public function down(): void {
        Schema::dropIfExists('organization_portfolio_events');

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_chair_user_id');
            $table->dropColumn([
                'started_at',
                'ended_at',
                'membership_ended_at',
                'location',
                'jobdesk',
                'output_result',
                'platform',
                'competition_rank',
            ]);
        });

        Schema::table('contribution_categories', static function (Blueprint $table): void {
            $table->dropColumn('form_type');
        });
    }
};
