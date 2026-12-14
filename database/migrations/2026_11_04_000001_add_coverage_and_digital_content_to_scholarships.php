<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('scholarships', static function (Blueprint $table): void {
            $table->unsignedSmallInteger('coverage_percentage')->default(100)->after('is_active');
            $table->unsignedInteger('min_digital_contents')->default(0)->after('min_contributions');
        });
    }

    public function down(): void {
        Schema::table('scholarships', static function (Blueprint $table): void {
            $table->dropColumn([
                'coverage_percentage',
                'min_digital_contents',
            ]);
        });
    }
};
