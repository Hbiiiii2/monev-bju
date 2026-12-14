<?php

declare(strict_types=1);

namespace App\Services\Period;

use App\Enums\EvaluationPeriodStatus;
use App\Enums\InternshipAggregationMethod;
use App\Models\AcademicPeriod;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

use function abs;
use function array_keys;
use function array_values;
use function floor;
use function max;
use function str_starts_with;
use function usort;

/**
 * Keeps EvaluationPeriod rows and Scholarship/ContributionTarget requirements
 * automatically synchronized whenever an AcademicPeriod, Scholarship, or ContributionTarget changes.
 */
final class AcademicPeriodSyncService {
    public function syncForAcademicPeriod(AcademicPeriod $academicPeriod): int {
        return DB::transaction(function () use ($academicPeriod): int {
            $scholarships = Scholarship::query()->active()->get();
            $synced = 0;

            foreach ($scholarships as $scholarship) {
                $this->upsertEvaluationPeriod($academicPeriod, $scholarship);
                $synced++;
            }

            return $synced;
        });
    }

    public function syncForScholarship(Scholarship $scholarship): int {
        if (!$scholarship->is_active) {
            return 0;
        }

        return DB::transaction(function () use ($scholarship): int {
            $academicPeriods = AcademicPeriod::query()->active()->get();
            $synced = 0;

            foreach ($academicPeriods as $academicPeriod) {
                $this->upsertEvaluationPeriod($academicPeriod, $scholarship);
                $synced++;
            }

            return $synced;
        });
    }

    /**
     * Synchronize per-category ContributionTarget rows to match the Scholarship's
     * minimum requirements for its open evaluation periods (or a specific period).
     */
    public function syncTargetsFromScholarship(Scholarship $scholarship, ?EvaluationPeriod $onlyPeriod = null): void {
        $periods = $onlyPeriod instanceof EvaluationPeriod
            ? collect([$onlyPeriod])
            : EvaluationPeriod::query()
                ->where('scholarship_id', $scholarship->id)
                ->where('status', EvaluationPeriodStatus::Open)
                ->get();

        if ($periods->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($scholarship, $periods): void {
            $categoriesByCode = ContributionCategory::query()
                ->whereIn('code', ['DIGITAL_CONTENT', 'ACHIEVEMENT', 'COMMITTEE', 'PARTICIPANT'])
                ->get()
                ->keyBy('code');

            $digitalCategory = $categoriesByCode->get('DIGITAL_CONTENT');
            $achievementCategory = $categoriesByCode->get('ACHIEVEMENT');
            $committeeCategory = $categoriesByCode->get('COMMITTEE');
            $participantCategory = $categoriesByCode->get('PARTICIPANT');

            foreach ($periods as $period) {
                $this->syncDigitalTarget($period, $digitalCategory, (int) $scholarship->min_digital_contents);
                $this->syncAchievementTarget(
                    $period,
                    $achievementCategory,
                    (bool) $scholarship->require_achievement,
                    (int) $scholarship->min_achievements,
                );
                $this->syncRegularTargets(
                    $period,
                    (int) $scholarship->min_contributions,
                    $committeeCategory,
                    $participantCategory,
                );
            }
        });
    }

    /**
     * Synchronize the parent Scholarship's minimum requirements from active
     * ContributionTarget rows on an open EvaluationPeriod.
     *
     * @param  list<ContributionCategory>  $changedCategories
     */
    public function syncScholarshipFromTargets(EvaluationPeriod $period, array $changedCategories = []): void {
        if ($period->status !== EvaluationPeriodStatus::Open) {
            return;
        }

        $period->loadMissing('scholarship');
        $scholarship = $period->scholarship;
        if (!$scholarship instanceof Scholarship) {
            return;
        }

        $targets = ContributionTarget::query()
            ->with('category')
            ->where('evaluation_period_id', $period->id)
            ->get();

        $regularTargets = $targets->filter(
            static fn (ContributionTarget $t): bool => $t->category !== null && $t->category->isRegularCampusContribution(),
        );
        $digitalTargets = $targets->filter(
            static fn (ContributionTarget $t): bool => $t->category !== null && $t->category->isDigitalContent(),
        );
        $mandatoryAchievementTargets = $targets->filter(
            static fn (ContributionTarget $t): bool => $t->category !== null && $t->category->is_achievement && $t->is_mandatory,
        );

        $changedCollection = collect($changedCategories);
        $touchedRegular = $regularTargets->isNotEmpty()
            || $changedCollection->contains(static fn (ContributionCategory $c): bool => $c->isRegularCampusContribution());
        $touchedDigital = $digitalTargets->isNotEmpty()
            || $changedCollection->contains(static fn (ContributionCategory $c): bool => $c->isDigitalContent());
        $touchedAchievement = $mandatoryAchievementTargets->isNotEmpty()
            || $changedCollection->contains(static fn (ContributionCategory $c): bool => $c->is_achievement);

        $updates = [];
        if ($touchedRegular) {
            $updates['min_contributions'] = (int) $regularTargets->sum('target_value');
        }
        if ($touchedDigital) {
            $updates['min_digital_contents'] = (int) $digitalTargets->sum('target_value');
        }
        if ($touchedAchievement) {
            $achSum = (int) $mandatoryAchievementTargets->sum('target_value');
            $updates['require_achievement'] = $achSum > 0;
            $updates['min_achievements'] = $achSum;
        }

        if ($updates !== []) {
            $scholarship->update($updates);
        }
    }

    private function upsertEvaluationPeriod(
        AcademicPeriod $academicPeriod,
        Scholarship $scholarship,
    ): EvaluationPeriod {
        $name = str_starts_with($scholarship->code, 'BJU-')
            ? "Evaluasi BJU {$scholarship->coverage_percentage}% — $academicPeriod->name"
            : "Evaluasi $scholarship->name — $academicPeriod->name";

        $existing = EvaluationPeriod::withTrashed()
            ->where('academic_period_id', $academicPeriod->id)
            ->where('scholarship_id', $scholarship->id)
            ->first();

        $attributes = [
            'name' => $name,
            'starts_at' => $academicPeriod->starts_at,
            'ends_at' => $academicPeriod->ends_at,
            'status' => $academicPeriod->is_active ? EvaluationPeriodStatus::Open : EvaluationPeriodStatus::Closed,
            'min_gpa' => $scholarship->min_gpa,
            'min_ips' => $scholarship->min_ips,
            'academic_weight' => $scholarship->academic_weight,
            'contribution_weight' => $scholarship->contribution_weight,
            'internship_weight' => $scholarship->internship_weight,
            'achievement_bonus_points' => $scholarship->achievement_bonus_points,
            'achievement_bonus_cap' => $scholarship->achievement_bonus_cap,
            'policy_notes' => $scholarship->description,
        ];

        if ($existing instanceof EvaluationPeriod) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->update($attributes);
            $period = $existing;
        } else {
            $period = EvaluationPeriod::create([
                'academic_period_id' => $academicPeriod->id,
                'scholarship_id' => $scholarship->id,
                'require_all_contribution_categories' => false,
                'internship_aggregation_method' => InternshipAggregationMethod::Average,
                'policy_version' => 1,
                ...$attributes,
            ]);
        }

        if ($period->status === EvaluationPeriodStatus::Open) {
            $this->syncTargetsFromScholarship($scholarship, $period);
        }

        return $period;
    }

    private function syncDigitalTarget(
        EvaluationPeriod $period,
        ?ContributionCategory $digitalCategory,
        int $minDigitalContents,
    ): void {
        if (!$digitalCategory instanceof ContributionCategory) {
            return;
        }

        if ($minDigitalContents > 0) {
            $this->upsertContributionTarget($period->id, $digitalCategory->id, $minDigitalContents, 'konten', true);

            return;
        }

        ContributionTarget::query()
            ->where('evaluation_period_id', $period->id)
            ->where('contribution_category_id', $digitalCategory->id)
            ->delete();
    }

    private function syncAchievementTarget(
        EvaluationPeriod $period,
        ?ContributionCategory $achievementCategory,
        bool $requireAchievement,
        int $minAchievements,
    ): void {
        if (!$achievementCategory instanceof ContributionCategory) {
            return;
        }

        if ($requireAchievement && $minAchievements > 0) {
            $this->upsertContributionTarget($period->id, $achievementCategory->id, $minAchievements, 'prestasi', true);

            return;
        }

        ContributionTarget::query()
            ->where('evaluation_period_id', $period->id)
            ->where('contribution_category_id', $achievementCategory->id)
            ->where('is_mandatory', true)
            ->delete();
    }

    private function syncRegularTargets(
        EvaluationPeriod $period,
        int $desiredTotal,
        ?ContributionCategory $committeeCategory,
        ?ContributionCategory $participantCategory,
    ): void {
        /** @var Collection<int, ContributionTarget> $regularTargets */
        $regularTargets = ContributionTarget::query()
            ->with('category')
            ->where('evaluation_period_id', $period->id)
            ->orderBy('id')
            ->get()
            ->filter(static fn (ContributionTarget $t): bool => $t->category !== null && $t->category->isRegularCampusContribution())
            ->values();

        if ($desiredTotal <= 0) {
            foreach ($regularTargets as $target) {
                if ($target->is_mandatory) {
                    $target->delete();
                }
            }

            return;
        }

        if ($regularTargets->isNotEmpty()) {
            $currentSum = (int) $regularTargets->sum('target_value');
            if ($currentSum === $desiredTotal) {
                return;
            }

            if ($desiredTotal < $regularTargets->count()) {
                foreach ($regularTargets as $index => $target) {
                    if ($index < $desiredTotal) {
                        $target->update(['target_value' => 1]);
                    } else {
                        $target->delete();
                    }
                }

                return;
            }

            $allocated = $this->allocateTargetsProportionally($regularTargets, $desiredTotal);
            foreach ($regularTargets as $index => $target) {
                $target->update(['target_value' => $allocated[$index]]);
            }

            return;
        }

        if ($committeeCategory instanceof ContributionCategory && $participantCategory instanceof ContributionCategory && $desiredTotal >= 4) {
            $committeeTarget = $desiredTotal === 4 ? 2 : max(1, (int) floor($desiredTotal / 3));
            $participantTarget = $desiredTotal - $committeeTarget;

            $this->upsertContributionTarget($period->id, $committeeCategory->id, $committeeTarget, 'kegiatan', true);
            $this->upsertContributionTarget($period->id, $participantCategory->id, $participantTarget, 'kegiatan', true);

            return;
        }

        if ($participantCategory instanceof ContributionCategory) {
            $this->upsertContributionTarget($period->id, $participantCategory->id, $desiredTotal, 'kegiatan', true);

            return;
        }

        if ($committeeCategory instanceof ContributionCategory) {
            $this->upsertContributionTarget($period->id, $committeeCategory->id, $desiredTotal, 'kegiatan', true);
        }
    }

    /**
     * Distributes `$desiredTotal` across existing targets with at least 1 unit each,
     * preserving existing ratios via largest-remainder rounding.
     *
     * @param  Collection<int, ContributionTarget>  $targets
     * @return list<int>
     */
    private function allocateTargetsProportionally(Collection $targets, int $desiredTotal): array {
        $count = $targets->count();
        $remaining = $desiredTotal - $count;
        $previousValues = $targets->map(static fn (ContributionTarget $t): int => max(1, (int) $t->target_value))->values()->all();
        $previousSum = 0;
        foreach ($previousValues as $val) {
            $previousSum += $val;
        }

        $allocations = [];
        $remainders = [];
        $distributed = 0;

        foreach ($previousValues as $index => $prev) {
            $share = $remaining * ($prev / $previousSum);
            $extra = (int) floor($share);
            $allocations[$index] = 1 + $extra;
            $remainders[$index] = $share - $extra;
            $distributed += $extra;
        }

        $leftover = $remaining - $distributed;
        if ($leftover > 0) {
            $indices = array_keys($remainders);
            usort($indices, static function (int $a, int $b) use ($remainders): int {
                $diff = $remainders[$b] - $remainders[$a];
                if (abs($diff) > 1e-9) {
                    return $diff > 0.0 ? 1 : -1;
                }

                return $b <=> $a;
            });

            for ($i = 0; $i < $leftover; $i++) {
                $allocations[$indices[$i]]++;
            }
        }

        return array_values($allocations);
    }

    private function upsertContributionTarget(
        int $periodId,
        int $categoryId,
        int $targetValue,
        string $unit,
        bool $isMandatory,
    ): ContributionTarget {
        $existing = ContributionTarget::withTrashed()
            ->where('evaluation_period_id', $periodId)
            ->where('contribution_category_id', $categoryId)
            ->first();

        $attributes = [
            'target_value' => $targetValue,
            'unit' => $unit,
            'is_mandatory' => $isMandatory,
        ];

        if ($existing instanceof ContributionTarget) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $existing->update($attributes);

            return $existing;
        }

        return ContributionTarget::create([
            'evaluation_period_id' => $periodId,
            'contribution_category_id' => $categoryId,
            ...$attributes,
        ]);
    }
}
