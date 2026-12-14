<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        DB::table('users')
            ->where('role', 'internship_mentor')
            ->update(['role' => 'internship_pic']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        // Data merge from internship_mentor into internship_pic is intentionally one-way.
    }
};
