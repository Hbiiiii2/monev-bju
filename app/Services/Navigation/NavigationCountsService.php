<?php

declare(strict_types=1);

namespace App\Services\Navigation;

use App\Enums\AcademicReviewStatus;
use App\Enums\ApprovalStatus;
use App\Enums\ChairApprovalStatus;
use App\Enums\ComplianceStatus;
use App\Enums\ContributionFormType;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\MonthlyEvaluationStatus;
use App\Models\ContributionActivity;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\InternshipTransfer;
use App\Models\OrganizationPortfolioEvent;
use App\Models\PerformanceSummary;
use App\Models\ScholarshipAppeal;
use App\Models\Student;
use App\Models\User;
use App\Services\Dashboard\DashboardMetrics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Role- and user-scoped row/badge counts shown next to sidebar entries.
 */
final class NavigationCountsService {
    public const int CACHE_TTL_SECONDS = 60;

    public static function cacheKey(int $userId): string {
        return "nav_counts_u$userId";
    }

    public static function forgetForUser(int $userId): void {
        Cache::forget(self::cacheKey($userId));
        DashboardMetrics::forgetForUser($userId);
    }

    /**
     * @return array<string, int>
     */
    public function counts(User $user): array {
        return Cache::remember(
            self::cacheKey($user->id),
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->compute($user),
        );
    }

    /**
     * @return array<string, int>
     */
    public function compute(User $user): array {
        $unreadNotifications = $user->unreadNotifications()->count();

        if ($user->isOrganizationChair()) {
            $pendingChairApprovals = OrganizationPortfolioEvent::query()
                ->forChair($user)
                ->where('chair_approval_status', ChairApprovalStatus::Pending)
                ->count();

            return [
                '/organization-approvals' => $pendingChairApprovals,
                '/notifications' => $unreadNotifications,
            ];
        }

        if ($user->isSuperAdmin() || $user->isCampusHead() || $user->isScholarshipStaff()) {
            $activityCounts = $this->countAllSections($user, ApprovalStatus::Submitted);

            $summaryStats = PerformanceSummary::query()
                ->forUser($user)
                ->selectRaw(
                    'SUM(CASE WHEN compliance_status = ? THEN 1 ELSE 0 END) as pending_eval, '
                    . 'SUM(CASE WHEN academic_review_status = ? THEN 1 ELSE 0 END) as pending_academic',
                    [ComplianceStatus::PendingEvaluation->value, AcademicReviewStatus::PendingReview->value],
                )
                ->first();

            $openAppeals = ScholarshipAppeal::query()->forUser($user)->open()->count();

            $counts = [
                '/students' => Student::query()->forUser($user)->active()->count(),
                '/contributions' => $activityCounts['contribution'],
                '/organizations' => $activityCounts['organization'],
                '/achievements' => $activityCounts['achievement'],
                '/evaluations' => (int) ($summaryStats?->getAttribute('pending_eval') ?? 0),
                '/academic-reviews' => (int) ($summaryStats?->getAttribute('pending_academic') ?? 0),
                '/appeals' => $openAppeals,
                '/notifications' => $unreadNotifications,
            ];

            if ($user->isSuperAdmin()) {
                $counts['/users'] = User::query()
                    ->when($user->campus_id !== null, static fn (Builder $q): Builder => $q->where('campus_id', $user->campus_id))
                    ->count();
                $counts['/internship-transfers'] = InternshipTransfer::query()
                    ->forUser($user)
                    ->pending()
                    ->count();
            }

            return $counts;
        }

        if ($user->isAcademicStaff()) {
            $summaryStats = PerformanceSummary::query()
                ->forUser($user)
                ->selectRaw(
                    'SUM(CASE WHEN academic_review_status = ? THEN 1 ELSE 0 END) as pending_academic, '
                    . 'SUM(CASE WHEN is_finalized = 1 THEN 1 ELSE 0 END) as finalized_count',
                    [AcademicReviewStatus::PendingReview->value],
                )
                ->first();

            return [
                '/students' => Student::query()->forUser($user)->active()->count(),
                '/academic-reviews' => (int) ($summaryStats?->getAttribute('pending_academic') ?? 0),
                '/evaluations' => (int) ($summaryStats?->getAttribute('finalized_count') ?? 0),
                '/appeals' => ScholarshipAppeal::query()->forUser($user)->open()->count(),
                '/notifications' => $unreadNotifications,
            ];
        }

        if ($user->isInternshipPic()) {
            return [
                '/internship-interns' => InternshipAssignment::query()
                    ->forUser($user)
                    ->where('status', InternshipAssignmentStatus::Active)
                    ->count(),
                '/internship-logs' => InternshipLog::query()
                    ->forUser($user)
                    ->where('status', ApprovalStatus::Submitted)
                    ->count(),
                '/internship-evaluations' => InternshipMonthlyEvaluation::query()
                    ->forUser($user)
                    ->where('status', MonthlyEvaluationStatus::Draft)
                    ->count(),
                '/notifications' => $unreadNotifications,
            ];
        }

        $activityCounts = $this->countAllSections($user, ApprovalStatus::RevisionRequired);

        return [
            '/contributions' => $activityCounts['contribution'],
            '/organizations' => $activityCounts['organization'],
            '/achievements' => $activityCounts['achievement'],
            '/internship-logs' => InternshipLog::query()
                ->forUser($user)
                ->where('status', ApprovalStatus::RevisionRequired)
                ->count(),
            '/appeals' => ScholarshipAppeal::query()->forUser($user)->open()->count(),
            '/notifications' => $unreadNotifications,
        ];
    }

    /**
     * @return array{contribution: int, organization: int, achievement: int}
     */
    private function countAllSections(User $user, ApprovalStatus $status): array {
        $orgFormType = ContributionFormType::Organization->value;

        $row = ContributionActivity::query()
            ->forUser($user)
            ->join('contribution_categories as cat', 'cat.id', '=', 'contribution_activities.contribution_category_id')
            ->whereNull('cat.deleted_at')
            ->where('contribution_activities.status', $status->value)
            ->selectRaw(
                'SUM(CASE WHEN cat.is_achievement = 1 THEN 1 ELSE 0 END) as achievement_count, '
                . 'SUM(CASE WHEN cat.form_type = ? THEN 1 ELSE 0 END) as organization_count, '
                . 'SUM(CASE WHEN cat.is_achievement = 0 AND (cat.form_type IS NULL OR cat.form_type != ?) THEN 1 ELSE 0 END) as contribution_count',
                [$orgFormType, $orgFormType],
            )
            ->first();

        return [
            'contribution' => (int) ($row?->getAttribute('contribution_count') ?? 0),
            'organization' => (int) ($row?->getAttribute('organization_count') ?? 0),
            'achievement' => (int) ($row?->getAttribute('achievement_count') ?? 0),
        ];
    }
}
