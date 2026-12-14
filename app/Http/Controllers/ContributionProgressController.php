<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use function min;
use function round;

/**
 * Progress of campus contribution targets based strictly on APPROVED activities.
 */
class ContributionProgressController extends Controller {
    public function __invoke(Request $request): Response {
        /** @var User $actor */
        $actor = $request->user();
        abort_if($actor->isInternshipPic() || $actor->isOrganizationChair(), 403);

        $periodId = $request->integer('evaluation_period_id');

        if ($actor->isStudent()) {
            $student = Student::query()->where('user_id', $actor->id)->first();
            $periods = $student instanceof Student
                ? $student->eligibleEvaluationPeriods(onlyOpen: false)
                : EvaluationPeriod::query()->orderByDesc('starts_at')->get(['id', 'name', 'status', 'scholarship_id']);

            $fallbackPeriod = ($student instanceof Student ? $student->assignedEvaluationPeriod(onlyOpen: true) : null)
                ?? $periods->first();

            $selectedPeriod = $periodId > 0
                ? ($periods->firstWhere('id', $periodId) ?? $fallbackPeriod)
                : $fallbackPeriod;
        } else {
            $periods = EvaluationPeriod::query()->orderByDesc('starts_at')->get(['id', 'name', 'status', 'scholarship_id']);

            $selectedPeriod = $periodId > 0
                ? EvaluationPeriod::find($periodId)
                : (EvaluationPeriod::query()->open()->latest('starts_at')->first() ?? EvaluationPeriod::query()->latest('starts_at')->first());
        }

        $scholarshipSummary = null;
        if ($selectedPeriod instanceof EvaluationPeriod) {
            $selectedPeriod->loadMissing('scholarship');

            $studentCount = $actor->isStudent()
                ? 1
                : Student::query()->forUser($actor)->active()->count();
            $multiplier = $actor->isStudent() ? 1 : ($studentCount > 0 ? $studentCount : 1);

            $approvedCounts = ContributionActivity::query()
                ->forUser($actor)
                ->where('evaluation_period_id', $selectedPeriod->id)
                ->where('status', ApprovalStatus::Approved)
                ->selectRaw('contribution_category_id, count(*) as total')
                ->groupBy('contribution_category_id')
                ->pluck('total', 'contribution_category_id');

            $pendingCounts = ContributionActivity::query()
                ->forUser($actor)
                ->where('evaluation_period_id', $selectedPeriod->id)
                ->where('status', ApprovalStatus::Submitted)
                ->selectRaw('contribution_category_id, count(*) as total')
                ->groupBy('contribution_category_id')
                ->pluck('total', 'contribution_category_id');

            if ($selectedPeriod->scholarship instanceof Scholarship) {
                $scholarship = $selectedPeriod->scholarship;
                $categoryIds = $approvedCounts->keys()->merge($pendingCounts->keys())->unique()->values()->all();
                $categories = $categoryIds !== []
                    ? ContributionCategory::withTrashed()->whereIn('id', $categoryIds)->get()->keyBy('id')
                    : collect();

                $regularApproved = 0;
                $regularPending = 0;
                $digitalApproved = 0;
                $digitalPending = 0;
                $achievementApproved = 0;
                $achievementPending = 0;

                foreach ($approvedCounts as $categoryId => $total) {
                    $category = $categories->get((int) $categoryId);
                    $count = (int) $total;
                    if ($category instanceof ContributionCategory && $category->isDigitalContent()) {
                        $digitalApproved += $count;
                    } elseif ($category instanceof ContributionCategory && $category->is_achievement) {
                        $achievementApproved += $count;
                    } elseif (!$category instanceof ContributionCategory || $category->isRegularCampusContribution()) {
                        $regularApproved += $count;
                    }
                }

                foreach ($pendingCounts as $categoryId => $total) {
                    $category = $categories->get((int) $categoryId);
                    $count = (int) $total;
                    if ($category instanceof ContributionCategory && $category->isDigitalContent()) {
                        $digitalPending += $count;
                    } elseif ($category instanceof ContributionCategory && $category->is_achievement) {
                        $achievementPending += $count;
                    } elseif (!$category instanceof ContributionCategory || $category->isRegularCampusContribution()) {
                        $regularPending += $count;
                    }
                }

                $summaryItems = [];
                if ($scholarship->min_contributions > 0) {
                    $expectedRegular = $scholarship->min_contributions * $multiplier;
                    $summaryItems[] = [
                        'key' => 'regular',
                        'label' => 'Total Kontribusi Kampus',
                        'unit' => 'kegiatan',
                        'target_per_student' => $scholarship->min_contributions,
                        'expected_total' => $expectedRegular,
                        'approved_count' => $regularApproved,
                        'pending_count' => $regularPending,
                        'progress_percent' => round(min(100.0, ($regularApproved / $expectedRegular) * 100.0), 1),
                    ];
                }

                if ($scholarship->min_digital_contents > 0) {
                    $expectedDigital = $scholarship->min_digital_contents * $multiplier;
                    $summaryItems[] = [
                        'key' => 'digital_content',
                        'label' => 'Konten Digital',
                        'unit' => 'konten',
                        'target_per_student' => $scholarship->min_digital_contents,
                        'expected_total' => $expectedDigital,
                        'approved_count' => $digitalApproved,
                        'pending_count' => $digitalPending,
                        'progress_percent' => round(min(100.0, ($digitalApproved / $expectedDigital) * 100.0), 1),
                    ];
                }

                if ($scholarship->require_achievement && $scholarship->min_achievements > 0) {
                    $expectedAchievement = $scholarship->min_achievements * $multiplier;
                    $summaryItems[] = [
                        'key' => 'achievement',
                        'label' => 'Prestasi',
                        'unit' => 'prestasi',
                        'target_per_student' => $scholarship->min_achievements,
                        'expected_total' => $expectedAchievement,
                        'approved_count' => $achievementApproved,
                        'pending_count' => $achievementPending,
                        'progress_percent' => round(min(100.0, ($achievementApproved / $expectedAchievement) * 100.0), 1),
                    ];
                }

                $scholarshipSummary = [
                    'scholarship_name' => $scholarship->name,
                    'min_contributions' => $scholarship->min_contributions,
                    'min_digital_contents' => $scholarship->min_digital_contents,
                    'require_achievement' => $scholarship->require_achievement,
                    'min_achievements' => $scholarship->min_achievements,
                    'items' => $summaryItems,
                ];
            }
        }

        return Inertia::render('contribution-progress/Index', [
            'selectedPeriodId' => $selectedPeriod?->id,
            'periodOptions' => $periods->map(static fn (EvaluationPeriod $p): array => [
                'value' => $p->id,
                'label' => $p->name,
            ])->all(),
            'scholarshipSummary' => $scholarshipSummary,
            'isStudent' => $actor->isStudent(),
        ]);
    }
}
