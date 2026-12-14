<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('users', static function (Blueprint $table): void {
            $table->foreignId('internship_partner_id')
                ->nullable()
                ->after('campus_id')
                ->constrained('internship_partners')
                ->nullOnDelete();
            $table->index(['role', 'internship_partner_id'], 'users_role_internship_partner_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::table('users', static function (Blueprint $table): void {
            $table->dropIndex('users_role_internship_partner_idx');
            $table->dropConstrainedForeignId('internship_partner_id');
        });
    }
};
