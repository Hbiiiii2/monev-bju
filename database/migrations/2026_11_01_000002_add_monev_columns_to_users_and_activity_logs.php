<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', static function (Blueprint $table): void {
            $table->foreignId('campus_id')->nullable()->after('role')->constrained('campuses')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('campus_id');
            $table->index(['role', 'campus_id']);
        });

        Schema::table('activity_logs', static function (Blueprint $table): void {
            $table->foreignId('campus_id')->nullable()->after('user_id')->constrained('campuses')->nullOnDelete();
            $table->string('subject_type', 120)->nullable()->change();
            $table->json('metadata')->nullable()->after('description');
        });
    }

    public function down(): void {
        Schema::table('activity_logs', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campus_id');
            $table->dropColumn('metadata');
        });

        Schema::table('users', static function (Blueprint $table): void {
            $table->dropIndex(['role', 'campus_id']);
            $table->dropConstrainedForeignId('campus_id');
            $table->dropColumn('is_active');
        });
    }
};
