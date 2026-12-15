<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\RecipientStatus;
use App\Models\AchievementLevel;
use App\Models\AchievementType;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ContributionWorkflowTest extends TestCase {
    use RefreshDatabase;

    public function test_student_can_submit_achievement_with_special_fields_and_campus_head_reviews_with_history(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create([
            'require_achievement' => true,
            'min_achievements' => 1,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);
        $period = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
        ]);

        $achievementCat = ContributionCategory::factory()->create([
            'code' => 'ACHIEVEMENT',
            'name' => 'Prestasi',
            'is_achievement' => true,
        ]);
        $level = AchievementLevel::factory()->create(['code' => 'NASIONAL', 'name' => 'Nasional']);
        $type = AchievementType::factory()->create(['code' => 'NON_PERINGKAT', 'name' => 'Pencapaian Non-Peringkat']);

        // Create as draft first (submit_now = false)
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $achievementCat->id,
                'title' => 'Finalis Karya Tulis Nasional',
                'description' => 'Delegasi lomba karya tulis ilmiah.',
                'activity_date' => '2026-10-10',
                'achievement_level_id' => $level->id,
                'achievement_type_id' => $type->id,
                'field_of_achievement' => 'Ilmu Komputer',
                'submit_now' => false,
            ])
            ->assertRedirect();

        $activity = ContributionActivity::firstOrFail();
        $this->assertSame(ApprovalStatus::Draft, $activity->status);
        $this->assertNotNull($activity->achievement);

        // Submit -> Submitted
        $this->actingAs($studentUser)
            ->post(route('contributions.submit', $activity->id))
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::Submitted, $activity->fresh()->status);

        // While Submitted (not yet approved), progress must still be 0 approved!
        $this->actingAs($studentUser)
            ->get(route('contribution-progress.index', ['evaluation_period_id' => $period->id]))
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('scholarshipSummary.items.0.key', 'achievement')
                ->where('scholarshipSummary.items.0.approved_count', 0)
                ->where('scholarshipSummary.items.0.pending_count', 1)
                ->missing('progressRows'));

        // Kepala Kampus requests revision
        $this->actingAs($head)
            ->post(route('contributions.review', $activity->id), [
                'decision' => 'revision_required',
                'notes' => 'Lampirkan sertifikat resmi.',
            ])
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::RevisionRequired, $activity->fresh()->status);

        // Student edits and resubmits
        $this->actingAs($studentUser)
            ->put(route('contributions.update', $activity->id), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $achievementCat->id,
                'title' => 'Finalis Karya Tulis Nasional (Revisi)',
                'description' => 'Sudah dilengkapi sertifikat.',
                'activity_date' => '2026-10-10',
                'achievement_level_id' => $level->id,
                'achievement_type_id' => $type->id,
                'submit_now' => true,
            ])
            ->assertRedirect();

        // Kepala Kampus approves
        $this->actingAs($head)
            ->post(route('contributions.review', $activity->id), [
                'decision' => 'approved',
                'notes' => 'Disetujui.',
            ])
            ->assertRedirect();

        $fresh = $activity->fresh();
        $this->assertSame(ApprovalStatus::Approved, $fresh->status);
        $this->assertSame(4, $fresh->reviews()->count());

        // Now progress counts 1 approved!
        $this->actingAs($studentUser)
            ->get(route('contribution-progress.index', ['evaluation_period_id' => $period->id]))
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('scholarshipSummary.items.0.key', 'achievement')
                ->where('scholarshipSummary.items.0.approved_count', 1)
                ->where('scholarshipSummary.items.0.pending_count', 0)
                ->missing('progressRows'));
    }

    public function test_student_can_edit_and_delete_submitted_contribution_and_auto_save_draft(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $scholarship = Scholarship::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);
        $period = EvaluationPeriod::factory()->create(['scholarship_id' => $scholarship->id]);
        $category = ContributionCategory::factory()->create([
            'code' => 'PARTICIPANT',
            'name' => 'Peserta Kegiatan',
        ]);

        // 1. Auto-save partial form as draft
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Seminar Nasional Parsial',
                'submit_now' => false,
                'auto_draft' => true,
            ])
            ->assertRedirect();

        $draft = ContributionActivity::firstOrFail();
        $this->assertSame(ApprovalStatus::Draft, $draft->status);
        $this->assertSame('Seminar Nasional Parsial', $draft->title);

        // 2. Submit a complete activity -> Submitted
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Seminar Nasional Lengkap',
                'location' => 'Aula Utama',
                'output_result' => 'Sertifikat Peserta',
                'started_at' => '2026-10-12T09:00',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $submitted = ContributionActivity::where('title', 'Seminar Nasional Lengkap')->firstOrFail();
        $this->assertSame(ApprovalStatus::Submitted, $submitted->status);
        $initialReviewCount = $submitted->reviews()->count();

        // 3. Student edits while Submitted and keeps submit_now = true -> remains Submitted without duplicate review
        $this->actingAs($studentUser)
            ->put(route('contributions.update', $submitted->id), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Seminar Nasional Lengkap (Diedit)',
                'location' => 'Aula Utama',
                'output_result' => 'Sertifikat Peserta',
                'started_at' => '2026-10-12T09:00',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $submitted->refresh();
        $this->assertSame(ApprovalStatus::Submitted, $submitted->status);
        $this->assertSame('Seminar Nasional Lengkap (Diedit)', $submitted->title);
        $this->assertSame($initialReviewCount, $submitted->reviews()->count());

        // 4. Student edits while Submitted with submit_now = false -> reverts to Draft
        $this->actingAs($studentUser)
            ->put(route('contributions.update', $submitted->id), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Seminar Nasional Kembali Draft',
                'location' => 'Aula Utama',
                'output_result' => 'Sertifikat Peserta',
                'started_at' => '2026-10-12T09:00',
                'submit_now' => false,
                'auto_draft' => true,
            ])
            ->assertRedirect();

        $submitted->refresh();
        $this->assertSame(ApprovalStatus::Draft, $submitted->status);
        $this->assertNull($submitted->submitted_at);

        // 5. Re-submit and delete while Submitted (single + bulk)
        $this->actingAs($studentUser)
            ->post(route('contributions.submit', $submitted->id))
            ->assertRedirect();
        $this->assertSame(ApprovalStatus::Submitted, $submitted->fresh()->status);

        $this->actingAs($studentUser)
            ->delete(route('contributions.destroy', $submitted->id))
            ->assertRedirect();
        $this->assertSoftDeleted('contribution_activities', ['id' => $submitted->id]);

        // Bulk delete another Submitted record
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Kontribusi Bulk Hapus',
                'location' => 'Ruang Rapat',
                'output_result' => 'Laporan',
                'started_at' => '2026-10-14T10:00',
                'submit_now' => true,
            ])
            ->assertRedirect();
        $bulkItem = ContributionActivity::where('title', 'Kontribusi Bulk Hapus')->firstOrFail();

        $this->actingAs($studentUser)
            ->post(route('contributions.bulk-destroy'), ['ids' => [$bulkItem->id]])
            ->assertRedirect();
        $this->assertSoftDeleted('contribution_activities', ['id' => $bulkItem->id]);

        // 6. Approved & Rejected cannot be edited or deleted
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Kontribusi Disetujui',
                'location' => 'Kampus',
                'output_result' => 'Sertifikat',
                'started_at' => '2026-10-15T10:00',
                'submit_now' => true,
            ])
            ->assertRedirect();
        $approved = ContributionActivity::where('title', 'Kontribusi Disetujui')->firstOrFail();
        $this->actingAs($head)
            ->post(route('contributions.review', $approved->id), ['decision' => 'approved', 'notes' => 'OK'])
            ->assertRedirect();

        $this->actingAs($studentUser)
            ->put(route('contributions.update', $approved->id), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Coba Ubah',
                'location' => 'Kampus',
                'output_result' => 'Sertifikat',
                'started_at' => '2026-10-15T10:00',
                'submit_now' => true,
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($studentUser)
            ->delete(route('contributions.destroy', $approved->id))
            ->assertSessionHasErrors('status');

        // Rejected
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $category->id,
                'title' => 'Kontribusi Ditolak',
                'location' => 'Kampus',
                'output_result' => 'Sertifikat',
                'started_at' => '2026-10-16T10:00',
                'submit_now' => true,
            ])
            ->assertRedirect();
        $rejected = ContributionActivity::where('title', 'Kontribusi Ditolak')->firstOrFail();
        $this->actingAs($head)
            ->post(route('contributions.review', $rejected->id), ['decision' => 'rejected', 'notes' => 'Tidak valid'])
            ->assertRedirect();

        $this->actingAs($studentUser)
            ->delete(route('contributions.destroy', $rejected->id))
            ->assertSessionHasErrors('status');
    }
}
