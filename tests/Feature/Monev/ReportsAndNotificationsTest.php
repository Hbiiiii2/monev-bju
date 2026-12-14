<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\PerformanceSummary;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndNotificationsTest extends TestCase {
    use RefreshDatabase;

    public function test_campus_head_and_super_admin_report_access_and_mentor_forbidden(): void {
        $campus = Campus::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['campus_id' => $campus->id, 'nim' => '20261234']);
        PerformanceSummary::factory()->create(['student_id' => $student->id]);

        $response = $this->actingAs($head)
            ->get(route('reports.export', ['tab' => 'evaluations']));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('20261234', $content);

        // CampusHead cannot export internship reports; SuperAdmin can
        $this->actingAs($head)
            ->get(route('reports.export', ['tab' => 'internships']))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('reports.export', ['tab' => 'internships']))
            ->assertOk();

        // Mentor cannot access reports index or export
        $this->actingAs($pic)
            ->get(route('reports.export', ['tab' => 'evaluations']))
            ->assertForbidden();

        $this->actingAs($pic)
            ->get(route('reports.index', ['tab' => 'internships']))
            ->assertForbidden();
    }

    public function test_notifications_are_created_on_contribution_review_and_can_be_marked_read(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();
        $cat = ContributionCategory::factory()->create();

        $activity = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
            'status' => ApprovalStatus::Submitted,
        ]);

        $this->actingAs($head)
            ->post(route('contributions.review', $activity->id), [
                'decision' => 'approved',
                'notes' => 'OK',
            ])
            ->assertRedirect();

        $this->assertSame(1, $studentUser->unreadNotifications()->count());

        $this->actingAs($studentUser)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $studentUser->fresh()->unreadNotifications()->count());
    }
}
