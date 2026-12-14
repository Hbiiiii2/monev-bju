<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->string('decree_number', 120)->nullable()->after('organizer');
        });
    }

    public function down(): void {
        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->dropColumn('decree_number');
        });
    }
};
