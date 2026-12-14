<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('campus_events', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->string('event_type', 30)->default('seminar');
            $table->string('name', 200);
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->string('location', 200);
            $table->string('organizer', 160)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campus_id', 'is_active', 'started_at'], 'campus_events_campus_active_start_idx');
        });

        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->foreignId('campus_event_id')
                ->nullable()
                ->after('organization_id')
                ->constrained('campus_events')
                ->nullOnDelete();
        });
    }

    public function down(): void {
        Schema::table('contribution_activities', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campus_event_id');
        });

        Schema::dropIfExists('campus_events');
    }
};
