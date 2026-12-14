<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('scholarships', static function (Blueprint $table): void {
            $table->decimal('min_gpa', 3, 2)->default(3.00)->after('is_active');
            $table->decimal('min_ips', 3, 2)->nullable()->after('min_gpa');
            $table->unsignedInteger('min_contributions')->default(6)->after('min_ips');
            $table->boolean('require_internship')->default(false)->after('min_contributions');
            $table->boolean('require_achievement')->default(false)->after('require_internship');
            $table->unsignedInteger('min_achievements')->default(0)->after('require_achievement');
            $table->decimal('academic_weight', 5, 2)->default(50.00)->after('min_achievements');
            $table->decimal('contribution_weight', 5, 2)->default(30.00)->after('academic_weight');
            $table->decimal('internship_weight', 5, 2)->default(20.00)->after('contribution_weight');
            $table->decimal('achievement_bonus_points', 5, 2)->default(5.00)->after('internship_weight');
            $table->decimal('achievement_bonus_cap', 5, 2)->default(10.00)->after('achievement_bonus_points');
        });
    }

    public function down(): void {
        Schema::table('scholarships', static function (Blueprint $table): void {
            $table->dropColumn([
                'min_gpa',
                'min_ips',
                'min_contributions',
                'require_internship',
                'require_achievement',
                'min_achievements',
                'academic_weight',
                'contribution_weight',
                'internship_weight',
                'achievement_bonus_points',
                'achievement_bonus_cap',
            ]);
        });
    }
};
