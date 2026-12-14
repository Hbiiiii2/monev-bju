<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ContributionFormType;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ContributionTargetBatchTest extends TestCase {
    use RefreshDatabase;

    public function test_admin_can_create_multiple_contribution_targets_in_one_request(): void {
        $admin = User::factory()->campusHead()->create();
        $period = EvaluationPeriod::factory()->create();
        $catA = ContributionCategory::factory()->create(['code' => 'COMMITTEE', 'name' => 'Kepanitiaan']);
        $catB = ContributionCategory::factory()->create(['code' => 'DELEGATE', 'name' => 'Kepesertaan']);
        $catC = ContributionCategory::factory()->create(['code' => 'DIGITAL_CONTENT', 'name' => 'Konten Digital']);

        $response = $this->actingAs($admin)->post(route('contribution-targets.store'), [
            'evaluation_period_id' => $period->id,
            'targets' => [
                [
                    'contribution_category_id' => $catA->id,
                    'target_value' => 4,
                    'unit' => 'kegiatan',
                    'is_mandatory' => true,
                    'notes' => 'Minimal panitia acara kampus',
                ],
                [
                    'contribution_category_id' => $catB->id,
                    'target_value' => 2,
                    'unit' => 'kegiatan',
                    'is_mandatory' => false,
                    'notes' => null,
                ],
                [
                    'contribution_category_id' => $catC->id,
                    'target_value' => 4,
                    'unit' => 'konten',
                    'is_mandatory' => true,
                    'notes' => 'Konten edukasi atau promosi',
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contribution_targets', 3);
        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $catA->id,
            'target_value' => 4,
            'unit' => 'kegiatan',
            'is_mandatory' => true,
            'notes' => 'Minimal panitia acara kampus',
        ]);
        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $catB->id,
            'target_value' => 2,
            'unit' => 'kegiatan',
            'is_mandatory' => false,
        ]);
        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $catC->id,
            'target_value' => 4,
            'unit' => 'konten',
            'is_mandatory' => true,
        ]);
    }

    public function test_batch_creation_rejects_duplicate_categories_in_same_payload(): void {
        $admin = User::factory()->campusHead()->create();
        $period = EvaluationPeriod::factory()->create();
        $cat = ContributionCategory::factory()->create();

        $response = $this->actingAs($admin)->post(route('contribution-targets.store'), [
            'evaluation_period_id' => $period->id,
            'targets' => [
                [
                    'contribution_category_id' => $cat->id,
                    'target_value' => 2,
                    'unit' => 'kegiatan',
                    'is_mandatory' => true,
                ],
                [
                    'contribution_category_id' => $cat->id,
                    'target_value' => 5,
                    'unit' => 'kegiatan',
                    'is_mandatory' => false,
                ],
            ],
        ]);

        $response->assertSessionHasErrors([
            'targets.0.contribution_category_id',
            'targets.1.contribution_category_id',
        ]);
        $this->assertDatabaseCount('contribution_targets', 0);
    }

    public function test_batch_creation_rejects_category_already_configured_for_period(): void {
        $admin = User::factory()->campusHead()->create();
        $period = EvaluationPeriod::factory()->create();
        $catA = ContributionCategory::factory()->create();
        $catB = ContributionCategory::factory()->create();

        ContributionTarget::query()->create([
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $catA->id,
            'target_value' => 3,
            'unit' => 'kegiatan',
            'is_mandatory' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('contribution-targets.store'), [
            'evaluation_period_id' => $period->id,
            'targets' => [
                [
                    'contribution_category_id' => $catA->id,
                    'target_value' => 6,
                    'unit' => 'kegiatan',
                    'is_mandatory' => true,
                ],
                [
                    'contribution_category_id' => $catB->id,
                    'target_value' => 2,
                    'unit' => 'kegiatan',
                    'is_mandatory' => false,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('targets.0.contribution_category_id');
        $this->assertDatabaseCount('contribution_targets', 1);
    }

    public function test_batch_creation_restores_soft_deleted_target_cleanly(): void {
        $admin = User::factory()->campusHead()->create();
        $period = EvaluationPeriod::factory()->create();
        $catA = ContributionCategory::factory()->create();
        $catB = ContributionCategory::factory()->create();

        $trashed = ContributionTarget::query()->create([
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $catA->id,
            'target_value' => 1,
            'unit' => 'kegiatan',
            'is_mandatory' => false,
        ]);
        $trashed->delete();

        $response = $this->actingAs($admin)->post(route('contribution-targets.store'), [
            'evaluation_period_id' => $period->id,
            'targets' => [
                [
                    'contribution_category_id' => $catA->id,
                    'target_value' => 5,
                    'unit' => 'konten',
                    'is_mandatory' => true,
                    'notes' => 'Diaktifkan kembali',
                ],
                [
                    'contribution_category_id' => $catB->id,
                    'target_value' => 2,
                    'unit' => 'kegiatan',
                    'is_mandatory' => false,
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $restored = ContributionTarget::query()->find($trashed->id);
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertSame(5, $restored->target_value);
        $this->assertSame('konten', $restored->unit);
        $this->assertTrue($restored->is_mandatory);
        $this->assertDatabaseCount('contribution_targets', 2);
    }

    public function test_legacy_single_target_creation_still_works_and_index_exposes_existing_targets_map(): void {
        $admin = User::factory()->campusHead()->create();
        $period = EvaluationPeriod::factory()->create();
        $cat = ContributionCategory::factory()->create(['code' => 'DIGITAL_CONTENT']);

        $response = $this->actingAs($admin)->post(route('contribution-targets.store'), [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
            'target_value' => 4,
            'unit' => 'konten',
            'is_mandatory' => true,
            'notes' => 'Single legacy payload',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contribution_targets', [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $cat->id,
            'target_value' => 4,
            'unit' => 'konten',
        ]);

        $this->actingAs($admin)
            ->get(route('contribution-targets.index'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->component('contribution-targets/Index')
                ->where("existingTargetsByPeriod.{$period->id}", [$cat->id])
                ->has('categoryOptions.0.code'),
            );
    }

    public function test_target_crud_synchronizes_parent_scholarship_minimums(): void {
        $admin = User::factory()->campusHead()->create();
        $scholarship = Scholarship::factory()->create([
            'min_contributions' => 3,
            'min_digital_contents' => 1,
            'require_achievement' => false,
            'min_achievements' => 0,
        ]);
        $period = EvaluationPeriod::factory()->create([
            'scholarship_id' => $scholarship->id,
        ]);

        $committee = ContributionCategory::factory()->create([
            'code' => 'COMMITTEE',
            'form_type' => ContributionFormType::Committee,
            'is_achievement' => false,
        ]);
        $participant = ContributionCategory::factory()->create([
            'code' => 'PARTICIPANT',
            'form_type' => ContributionFormType::ParticipantDelegate,
            'is_achievement' => false,
        ]);
        $digital = ContributionCategory::factory()->create([
            'code' => 'DIGITAL_CONTENT',
            'form_type' => ContributionFormType::DigitalContent,
            'is_achievement' => false,
        ]);
        $achievement = ContributionCategory::factory()->create([
            'code' => 'ACHIEVEMENT',
            'form_type' => ContributionFormType::Achievement,
            'is_achievement' => true,
        ]);

        $this->actingAs($admin)->post(route('contribution-targets.store'), [
            'evaluation_period_id' => $period->id,
            'targets' => [
                [
                    'contribution_category_id' => $committee->id,
                    'target_value' => 2,
                    'unit' => 'kegiatan',
                    'is_mandatory' => true,
                ],
                [
                    'contribution_category_id' => $participant->id,
                    'target_value' => 4,
                    'unit' => 'kegiatan',
                    'is_mandatory' => true,
                ],
                [
                    'contribution_category_id' => $digital->id,
                    'target_value' => 4,
                    'unit' => 'konten',
                    'is_mandatory' => true,
                ],
                [
                    'contribution_category_id' => $achievement->id,
                    'target_value' => 2,
                    'unit' => 'prestasi',
                    'is_mandatory' => true,
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $scholarship->refresh();
        $this->assertSame(6, $scholarship->min_contributions);
        $this->assertSame(4, $scholarship->min_digital_contents);
        $this->assertTrue($scholarship->require_achievement);
        $this->assertSame(2, $scholarship->min_achievements);

        $participantTarget = ContributionTarget::query()
            ->where('evaluation_period_id', $period->id)
            ->where('contribution_category_id', $participant->id)
            ->firstOrFail();

        $this->actingAs($admin)->put(route('contribution-targets.update', $participantTarget->id), [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $participant->id,
            'target_value' => 2,
            'unit' => 'kegiatan',
            'is_mandatory' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(4, $scholarship->fresh()->min_contributions);

        $achievementTarget = ContributionTarget::query()
            ->where('evaluation_period_id', $period->id)
            ->where('contribution_category_id', $achievement->id)
            ->firstOrFail();

        $this->actingAs($admin)->delete(route('contribution-targets.destroy', $achievementTarget->id))
            ->assertRedirect();

        $scholarship->refresh();
        $this->assertFalse($scholarship->require_achievement);
        $this->assertSame(0, $scholarship->min_achievements);
    }
}
