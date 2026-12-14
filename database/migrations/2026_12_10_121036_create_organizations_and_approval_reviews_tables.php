<?php

declare(strict_types=1);

use App\Models\ContributionActivity;
use App\Models\InternshipLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('organizations', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->foreignId('chair_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 160);
            $table->string('type', 40)->default('hima');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campus_id', 'is_active']);
            $table->index('chair_user_id');
        });

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->foreignId('organization_id')
                ->nullable()
                ->after('contribution_category_id')
                ->constrained('organizations')
                ->nullOnDelete();

            $table->index(['organization_chair_user_id', 'status'], 'contrib_act_org_chair_status_idx');
            $table->index(['organization_id', 'status'], 'contrib_act_org_status_idx');
        });

        Schema::create('approval_reviews', static function (Blueprint $table): void {
            $table->id();
            $table->morphs('reviewable');
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 25);
            $table->string('to_status', 25);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // Migrate existing contribution review history into unified approval_reviews.
        if (Schema::hasTable('contribution_reviews')) {
            $contribRows = DB::table('contribution_reviews')->get();
            foreach ($contribRows as $row) {
                DB::table('approval_reviews')->insert([
                    'reviewable_type' => ContributionActivity::class,
                    'reviewable_id' => $row->contribution_activity_id,
                    'reviewer_id' => $row->reviewer_id,
                    'from_status' => $row->from_status,
                    'to_status' => $row->to_status,
                    'notes' => $row->notes,
                    'created_at' => $row->created_at,
                ]);
            }
        }

        // Migrate existing internship log review history into unified approval_reviews.
        if (Schema::hasTable('internship_log_reviews')) {
            $logRows = DB::table('internship_log_reviews')->get();
            foreach ($logRows as $row) {
                DB::table('approval_reviews')->insert([
                    'reviewable_type' => InternshipLog::class,
                    'reviewable_id' => $row->internship_log_id,
                    'reviewer_id' => $row->reviewer_id,
                    'from_status' => $row->from_status,
                    'to_status' => $row->to_status,
                    'notes' => $row->notes,
                    'created_at' => $row->created_at,
                ]);
            }
        }

        // Migrate any legacy single-file evidence columns into evidence_attachments.
        if (Schema::hasColumn('contribution_activities', 'evidence_file_path')) {
            $legacyContributions = DB::table('contribution_activities')
                ->whereNotNull('evidence_file_path')
                ->get(['id', 'evidence_file_path', 'evidence_file_name', 'created_at', 'updated_at']);

            foreach ($legacyContributions as $item) {
                $exists = DB::table('evidence_attachments')
                    ->where('attachable_type', ContributionActivity::class)
                    ->where('attachable_id', $item->id)
                    ->where('file_path', $item->evidence_file_path)
                    ->exists();

                if (!$exists) {
                    DB::table('evidence_attachments')->insert([
                        'attachable_type' => ContributionActivity::class,
                        'attachable_id' => $item->id,
                        'file_path' => $item->evidence_file_path,
                        'file_name' => $item->evidence_file_name ?? \basename((string) $item->evidence_file_path),
                        'mime_type' => null,
                        'file_size' => 0,
                        'position' => 1,
                        'created_at' => $item->created_at ?? now(),
                        'updated_at' => $item->updated_at ?? now(),
                    ]);
                }
            }
        }

        if (Schema::hasColumn('internship_logs', 'evidence_file_path')) {
            $legacyLogs = DB::table('internship_logs')
                ->whereNotNull('evidence_file_path')
                ->get(['id', 'evidence_file_path', 'evidence_file_name', 'created_at', 'updated_at']);

            foreach ($legacyLogs as $item) {
                $exists = DB::table('evidence_attachments')
                    ->where('attachable_type', InternshipLog::class)
                    ->where('attachable_id', $item->id)
                    ->where('file_path', $item->evidence_file_path)
                    ->exists();

                if (!$exists) {
                    DB::table('evidence_attachments')->insert([
                        'attachable_type' => InternshipLog::class,
                        'attachable_id' => $item->id,
                        'file_path' => $item->evidence_file_path,
                        'file_name' => $item->evidence_file_name ?? \basename((string) $item->evidence_file_path),
                        'mime_type' => null,
                        'file_size' => 0,
                        'position' => 1,
                        'created_at' => $item->created_at ?? now(),
                        'updated_at' => $item->updated_at ?? now(),
                    ]);
                }
            }
        }

        Schema::dropIfExists('contribution_reviews');
        Schema::dropIfExists('internship_log_reviews');
    }

    public function down(): void {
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

        Schema::dropIfExists('approval_reviews');

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->dropIndex('contrib_act_org_chair_status_idx');
            $table->dropIndex('contrib_act_org_status_idx');
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::dropIfExists('organizations');
    }
};
