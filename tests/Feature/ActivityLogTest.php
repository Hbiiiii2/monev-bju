<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ActivityLogTest extends TestCase {
    use RefreshDatabase;

    public function test_super_admin_sees_audit_logs_newest_first(): void {
        $admin = User::factory()->superAdmin()->create();
        $old = ActivityLog::factory()->create(['created_at' => now()->subDay()]);
        $new = ActivityLog::factory()->create(['created_at' => now()]);

        $this->actingAs($admin)
            ->get(route('logs.activity'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('logs/activity/Index')
                ->where('items.data.0.id', $new->id)
                ->where('items.data.1.id', $old->id));
    }

    public function test_non_super_admin_cannot_view_audit_logs(): void {
        $this->actingAs(User::factory()->campusHead()->create())
            ->get(route('logs.activity'))
            ->assertForbidden();

        $this->actingAs(User::factory()->student()->create())
            ->get(route('logs.activity'))
            ->assertForbidden();

        $this->actingAs(User::factory()->internshipPic()->create())
            ->get(route('logs.activity'))
            ->assertForbidden();
    }

    public function test_log_is_read_only(): void {
        $this->assertNull(Route::getRoutes()->getByName('logs.activity.store'));
        $this->assertNull(Route::getRoutes()->getByName('logs.activity.destroy'));
    }
}
