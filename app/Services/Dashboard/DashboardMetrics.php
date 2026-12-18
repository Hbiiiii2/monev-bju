<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\AcademicReviewStatus;
use App\Enums\ApprovalStatus;
use App\Enums\ChairApprovalStatus;
use App\Enums\ComplianceStatus;
use App\Enums\ContributionFormType;
use App\Enums\EvaluationReadinessStatus;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\MonthlyEvaluationStatus;
use App\Enums\ScholarshipDecision;
use App\Models\AcademicRecord;
use App\Models\ActivityLog;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\OrganizationPortfolioEvent;
use App\Models\PerformanceSummary;
use App\Models\ScholarshipAppeal;
use App\Models\Student;
use App\Models\SyncLog;
use App\Models\User;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

use function array_filter;
use function array_map;
use function array_values;
use function implode;
use function min;
use function number_format;
use function round;
use function str_contains;
use function ucfirst;

/**
 * Role-scoped read-model for the MONEV Scholarship dashboard.
 */
final class DashboardMetrics {
    public const int CACHE_TTL_SECONDS = 30;

    private const int ACTIVITY_LIMIT = 12;

    public static function cacheKey(int $userId): string {
        return "dashboard_metrics_u$userId";
    }

    public static function forgetForUser(int $userId): void {
        Cache::forget(self::cacheKey($userId));
    }

    /**
     * Build dashboard props tailored strictly to the user's role and scope.
     *
     * @return array<string, mixed>
     */
    public function forUser(User $user): array {
        return Cache::remember(
            self::cacheKey($user->id),
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->computeForUser($user),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function computeForUser(User $user): array {
        $relations = [];
        if ($user->campus_id !== null) {
            $relations[] = 'campus';
        }
        if ($user->isOrganizationChair()) {
            $relations[] = 'chairedOrganizations';
        }
        if ($relations !== []) {
            $user->loadMissing($relations);
        }

        if ($user->isSuperAdmin()) {
            return $this->forSuperAdmin($user);
        }

        if ($user->isCampusHead()) {
            return $this->forCampusHead($user);
        }

        if ($user->isScholarshipStaff()) {
            return $this->forScholarshipStaff($user);
        }

        if ($user->isAcademicStaff()) {
            return $this->forAcademicStaff($user);
        }

        if ($user->isInternshipPic()) {
            return $this->forInternshipPic($user);
        }

        if ($user->isOrganizationChair()) {
            return $this->forOrganizationChair($user);
        }

        return $this->forStudent($user);
    }

    /**
     * @return array<string, mixed>
     */
    private function forScholarshipStaff(User $user): array {
        $activeAwardees = Student::query()->forUser($user)->active()->count();
        $pendingContributions = ContributionActivity::query()
            ->forUser($user)
            ->where('status', ApprovalStatus::Submitted)
            ->count();
        $pendingEvaluations = PerformanceSummary::query()
            ->forUser($user)
            ->where('is_finalized', false)
            ->count();
        $openAppeals = ScholarshipAppeal::query()->forUser($user)->open()->count();

        $categoryCounts = ContributionActivity::query()
            ->forUser($user)
            ->where('status', ApprovalStatus::Approved)
            ->selectRaw('contribution_category_id, count(*) as total')
            ->groupBy('contribution_category_id')
            ->pluck('total', 'contribution_category_id');

        $contributionsByCategory = ContributionCategory::query()
            ->orderBy('position')
            ->get(['id', 'name'])
            ->map(static fn (ContributionCategory $cat): array => [
                'label' => $cat->name,
                'value' => (int) ($categoryCounts[$cat->id] ?? 0),
            ])
            ->values()
            ->all();

        $readinessCounts = PerformanceSummary::query()
            ->forUser($user)
            ->selectRaw('readiness_status, count(*) as total')
            ->groupBy('readiness_status')
            ->pluck('total', 'readiness_status');

        $readinessDistribution = array_map(
            static fn (EvaluationReadinessStatus $status): array => [
                'title' => $status->label(),
                'color' => $status->color(),
                'count' => (int) ($readinessCounts[$status->value] ?? 0),
            ],
            EvaluationReadinessStatus::cases(),
        );

        return [
            'role' => $user->role->value,
            'contextLabel' => $user->campus !== null ? $user->campus->name : 'Operasional Beasiswa Lintas Kampus',
            'kpis' => [
                [
                    'label' => 'Awardee Aktif',
                    'value' => $activeAwardees,
                    'href' => '/students',
                    'tint' => 'bg-primary/10 text-primary',
                    'icon' => 'UsersRound',
                ],
                [
                    'label' => 'Antrean Verifikasi Kontribusi',
                    'value' => $pendingContributions,
                    'href' => '/contributions',
                    'tint' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                    'icon' => 'ClipboardCheck',
                ],
                [
                    'label' => 'Evaluasi Belum Final',
                    'value' => $pendingEvaluations,
                    'href' => '/evaluations',
                    'tint' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
                    'icon' => 'Award',
                ],
                [
                    'label' => 'Keberatan (Appeal) Terbuka',
                    'value' => $openAppeals,
                    'href' => '/appeals',
                    'tint' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                    'icon' => 'Clock',
                ],
            ],
            'barChart' => [
                'title' => 'Kontribusi Disetujui per Kategori',
                'seriesName' => 'Disetujui',
                'data' => $contributionsByCategory,
            ],
            'donutChart' => [
                'title' => 'Distribusi Kesiapan Evaluasi',
                'items' => $readinessDistribution,
            ],
            'highlights' => [],
            'activity' => $this->recentActivity($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forSuperAdmin(User $user): array {
        return $this->buildOverviewMetrics($user, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function forCampusHead(User $user): array {
        return $this->buildOverviewMetrics($user, false);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOverviewMetrics(User $user, bool $includeSyncKpi): array {
        $activeAwardees = Student::query()->forUser($user)->active()->count();
        $pendingReviews = ContributionActivity::query()
            ->forUser($user)
            ->where('status', ApprovalStatus::Submitted)
            ->count();
        $finalizedEvaluations = PerformanceSummary::query()
            ->forUser($user)
            ->where('is_finalized', true)
            ->count();

        $fourthKpi = $includeSyncKpi
            ? (static function (): array {
                $lastSync = SyncLog::query()
                    ->latest('started_at')
                    ->first();

                return [
                    'label' => 'Sinkronisasi Akademik',
                    'value' => $lastSync ? $lastSync->status->label() : 'Belum Ada',
                    'href' => '/academic-sync-logs',
                    'tint' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
                    'icon' => 'RefreshCw',
                ];
            })()
            : [
                'label' => 'Keberatan (Appeal) Terbuka',
                'value' => ScholarshipAppeal::query()->forUser($user)->open()->count(),
                'href' => '/appeals',
                'tint' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                'icon' => 'Clock',
            ];

        $categoryCounts = ContributionActivity::query()
            ->forUser($user)
            ->where('status', ApprovalStatus::Approved)
            ->selectRaw('contribution_category_id, count(*) as total')
            ->groupBy('contribution_category_id')
            ->pluck('total', 'contribution_category_id');

        $categories = ContributionCategory::query()
            ->orderBy('position')
            ->get(['id', 'name']);

        $contributionsByCategory = $categories->map(static fn (ContributionCategory $cat): array => [
            'label' => $cat->name,
            'value' => (int) ($categoryCounts[$cat->id] ?? 0),
        ])->values()->all();

        $complianceCounts = PerformanceSummary::query()
            ->forUser($user)
            ->selectRaw('compliance_status, count(*) as total')
            ->groupBy('compliance_status')
            ->pluck('total', 'compliance_status');

        $complianceDistribution = array_map(
            static fn (ComplianceStatus $status): array => [
                'title' => $status->label(),
                'color' => $status === ComplianceStatus::AtRisk ? 'orange' : $status->color(),
                'count' => (int) ($complianceCounts[$status->value] ?? 0),
            ],
            ComplianceStatus::cases(),
        );

        return [
            'role' => $user->role->value,
            'contextLabel' => $user->campus !== null ? $user->campus->name : 'Lintas Kampus',
            'kpis' => [
                [
                    'label' => 'Awardee Aktif',
                    'value' => $activeAwardees,
                    'href' => '/students',
                    'tint' => 'bg-primary/10 text-primary',
                    'icon' => 'UsersRound',
                ],
                [
                    'label' => 'Antrean Review Kontribusi',
                    'value' => $pendingReviews,
                    'href' => '/contributions',
                    'tint' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                    'icon' => 'ClipboardCheck',
                ],
                [
                    'label' => 'Evaluasi Difinalisasi',
                    'value' => $finalizedEvaluations,
                    'href' => '/evaluations',
                    'tint' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'icon' => 'Award',
                ],
                $fourthKpi,
            ],
            'barChart' => [
                'title' => 'Kontribusi Disetujui per Kategori',
                'seriesName' => 'Disetujui',
                'data' => $contributionsByCategory,
            ],
            'donutChart' => [
                'title' => 'Distribusi Status Kepatuhan',
                'items' => $complianceDistribution,
            ],
            'highlights' => [],
            'activity' => $this->recentActivity($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forAcademicStaff(User $user): array {
        $summaryAgg = PerformanceSummary::query()
            ->forUser($user)
            ->selectRaw(
                'SUM(CASE WHEN academic_review_status = ? THEN 1 ELSE 0 END) as pending_academic, '
                . 'SUM(CASE WHEN academic_review_status = ? THEN 1 ELSE 0 END) as approved_academic, '
                . 'SUM(CASE WHEN academic_review_status = ? THEN 1 ELSE 0 END) as returned_academic, '
                . 'SUM(CASE WHEN scholarship_decision = ? THEN 1 ELSE 0 END) as total_continue, '
                . 'SUM(CASE WHEN scholarship_decision = ? THEN 1 ELSE 0 END) as total_cut, '
                . 'SUM(CASE WHEN is_finalized = 1 AND scholarship_decision = ? THEN 1 ELSE 0 END) as finalized_pending, '
                . 'SUM(CASE WHEN is_finalized = 1 AND scholarship_decision = ? THEN 1 ELSE 0 END) as finalized_continue, '
                . 'SUM(CASE WHEN is_finalized = 1 AND scholarship_decision = ? THEN 1 ELSE 0 END) as finalized_cut',
                [
                    AcademicReviewStatus::PendingReview->value,
                    AcademicReviewStatus::Approved->value,
                    AcademicReviewStatus::Returned->value,
                    ScholarshipDecision::Continue->value,
                    ScholarshipDecision::Cut->value,
                    ScholarshipDecision::Pending->value,
                    ScholarshipDecision::Continue->value,
                    ScholarshipDecision::Cut->value,
                ],
            )
            ->first();

        $activeAwardees = Student::query()->forUser($user)->active()->count();

        $pendingAcademicReviews = (int) ($summaryAgg?->getAttribute('pending_academic') ?? 0);
        $continuedCount = (int) ($summaryAgg?->getAttribute('total_continue') ?? 0);
        $cutCount = (int) ($summaryAgg?->getAttribute('total_cut') ?? 0);

        $decisionCountsByStatus = [
            ScholarshipDecision::Pending->value => (int) ($summaryAgg?->getAttribute('finalized_pending') ?? 0),
            ScholarshipDecision::Continue->value => (int) ($summaryAgg?->getAttribute('finalized_continue') ?? 0),
            ScholarshipDecision::Cut->value => (int) ($summaryAgg?->getAttribute('finalized_cut') ?? 0),
        ];

        $decisionDistribution = array_map(
            static fn (ScholarshipDecision $d): array => [
                'title' => $d->label(),
                'color' => $d->color(),
                'count' => $decisionCountsByStatus[$d->value],
            ],
            ScholarshipDecision::cases(),
        );

        $reviewStatusBars = [
            [
                'label' => AcademicReviewStatus::PendingReview->label(),
                'value' => $pendingAcademicReviews,
            ],
            [
                'label' => AcademicReviewStatus::Approved->label(),
                'value' => (int) ($summaryAgg?->getAttribute('approved_academic') ?? 0),
            ],
            [
                'label' => AcademicReviewStatus::Returned->label(),
                'value' => (int) ($summaryAgg?->getAttribute('returned_academic') ?? 0),
            ],
        ];

        return [
            'role' => $user->role->value,
            'contextLabel' => $user->campus !== null ? $user->campus->name : 'Lintas Kampus',
            'kpis' => [
                [
                    'label' => 'Menunggu Review Akademik',
                    'value' => $pendingAcademicReviews,
                    'href' => '/academic-reviews',
                    'tint' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                    'icon' => 'ClipboardCheck',
                ],
                [
                    'label' => 'Rekomendasi Dilanjutkan',
                    'value' => $continuedCount,
                    'href' => '/academic-reviews',
                    'tint' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'icon' => 'Award',
                ],
                [
                    'label' => 'Rekomendasi Dihentikan (Cut)',
                    'value' => $cutCount,
                    'href' => '/academic-reviews',
                    'tint' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                    'icon' => 'TrendingUp',
                ],
                [
                    'label' => 'Awardee Aktif',
                    'value' => $activeAwardees,
                    'href' => '/students',
                    'tint' => 'bg-primary/10 text-primary',
                    'icon' => 'UsersRound',
                ],
            ],
            'barChart' => [
                'title' => 'Status Review Keputusan Akademik',
                'seriesName' => 'Evaluasi',
                'data' => $reviewStatusBars,
            ],
            'donutChart' => [
                'title' => 'Distribusi Keputusan Kepala Kampus',
                'items' => $decisionDistribution,
            ],
            'highlights' => [],
            'activity' => $this->recentActivity($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forInternshipPic(User $user): array {
        $user->loadMissing('internshipPartner');
        $assignedStudents = InternshipAssignment::query()
            ->forUser($user)
            ->where('status', InternshipAssignmentStatus::Active)
            ->count();

        $logCounts = InternshipLog::query()
            ->forUser($user)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingLogs = (int) ($logCounts[ApprovalStatus::Submitted->value] ?? 0);

        $evalAgg = InternshipMonthlyEvaluation::query()
            ->forUser($user)
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft_count, '
                . 'AVG(CASE WHEN status = ? THEN total_score ELSE NULL END) as avg_score',
                [MonthlyEvaluationStatus::Draft->value, MonthlyEvaluationStatus::Finalized->value],
            )
            ->first();

        $draftEvaluations = (int) ($evalAgg?->getAttribute('draft_count') ?? 0);
        $avgScore = $evalAgg?->getAttribute('avg_score');

        $logStatusItems = $this->buildApprovalStatusItems($logCounts);

        $monthlyScores = InternshipMonthlyEvaluation::query()
            ->forUser($user)
            ->where('status', MonthlyEvaluationStatus::Finalized)
            ->selectRaw('evaluation_month, avg(total_score) as avg_score')
            ->groupBy('evaluation_month')
            ->orderBy('evaluation_month')
            ->limit(6)
            ->get()
            ->map(static fn (InternshipMonthlyEvaluation $row): array => [
                'label' => $row->evaluation_month,
                'value' => (int) round((float) $row->getAttribute('avg_score')),
            ])
            ->values()
            ->all();

        return [
            'role' => $user->role->value,
            'contextLabel' => $user->internshipPartner !== null
                ? $user->internshipPartner->name
                : ($user->campus !== null ? $user->campus->name : 'Mentor Magang'),
            'kpis' => [
                [
                    'label' => 'Mahasiswa Binaan Aktif',
                    'value' => $assignedStudents,
                    'href' => '/internship-interns',
                    'tint' => 'bg-primary/10 text-primary',
                    'icon' => 'UsersRound',
                ],
                [
                    'label' => 'Antrean Review Logbook',
                    'value' => $pendingLogs,
                    'href' => '/internship-logs',
                    'tint' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                    'icon' => 'BookOpenCheck',
                ],
                [
                    'label' => 'Evaluasi Bulanan Draft',
                    'value' => $draftEvaluations,
                    'href' => '/internship-evaluations',
                    'tint' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
                    'icon' => 'ClipboardList',
                ],
                [
                    'label' => 'Rata-rata Skor Magang',
                    'value' => $avgScore !== null ? number_format((float) $avgScore, 1) : '—',
                    'href' => '/internship-evaluations',
                    'tint' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'icon' => 'TrendingUp',
                ],
            ],
            'barChart' => [
                'title' => 'Rata-rata Evaluasi Magang Bulanan',
                'seriesName' => 'Skor',
                'data' => $monthlyScores,
            ],
            'donutChart' => [
                'title' => 'Status Logbook Mahasiswa Binaan',
                'items' => $logStatusItems,
            ],
            'highlights' => [],
            'activity' => $this->recentActivity($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forOrganizationChair(User $user): array {
        $statusCounts = OrganizationPortfolioEvent::query()
            ->forChair($user)
            ->selectRaw('chair_approval_status, count(*) as total')
            ->groupBy('chair_approval_status')
            ->pluck('total', 'chair_approval_status');

        $pendingCount = (int) ($statusCounts[ChairApprovalStatus::Pending->value] ?? 0);
        $approvedCount = (int) ($statusCounts[ChairApprovalStatus::Approved->value] ?? 0);
        $rejectedCount = (int) ($statusCounts[ChairApprovalStatus::Rejected->value] ?? 0);

        $activeMemberships = ContributionActivity::query()
            ->forUser($user)
            ->whereHas('category', static fn (Builder $q): Builder => $q->where('form_type', ContributionFormType::Organization->value))
            ->count();

        $eventsByOrg = OrganizationPortfolioEvent::query()
            ->forChair($user)
            ->join('contribution_activities as ca', 'ca.id', '=', 'organization_portfolio_events.contribution_activity_id')
            ->leftJoin('organizations as org', 'org.id', '=', 'ca.organization_id')
            ->selectRaw("COALESCE(org.name, ca.organizer, 'Organisasi') as org_label, count(*) as total")
            ->groupBy('org_label')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(static fn (OrganizationPortfolioEvent $row): array => [
                'label' => (string) $row->getAttribute('org_label'),
                'value' => (int) $row->getAttribute('total'),
            ])
            ->values()
            ->all();

        $approvalDistribution = array_map(
            static fn (ChairApprovalStatus $status): array => [
                'title' => $status->label(),
                'color' => $status->color(),
                'count' => (int) ($statusCounts[$status->value] ?? 0),
            ],
            ChairApprovalStatus::cases(),
        );

        $orgNames = $user->chairedOrganizations->pluck('name')->implode(', ');

        return [
            'role' => $user->role->value,
            'contextLabel' => $orgNames !== ''
                ? $orgNames
                : ($user->campus !== null ? $user->campus->name : 'Organisasi / HIMA'),
            'kpis' => [
                [
                    'label' => 'Menunggu Persetujuan Ketua',
                    'value' => $pendingCount,
                    'href' => '/organization-approvals',
                    'tint' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                    'icon' => 'Clock',
                ],
                [
                    'label' => 'Portofolio Acara Disetujui',
                    'value' => $approvedCount,
                    'href' => '/organization-approvals',
                    'tint' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'icon' => 'ClipboardCheck',
                ],
                [
                    'label' => 'Portofolio Acara Ditolak',
                    'value' => $rejectedCount,
                    'href' => '/organization-approvals',
                    'tint' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                    'icon' => 'Activity',
                ],
                [
                    'label' => 'Pengurus / Anggota Terdaftar',
                    'value' => $activeMemberships,
                    'href' => '/organizations',
                    'tint' => 'bg-primary/10 text-primary',
                    'icon' => 'UsersRound',
                ],
            ],
            'barChart' => [
                'title' => 'Portofolio Acara per Organisasi',
                'seriesName' => 'Acara',
                'data' => $eventsByOrg,
            ],
            'donutChart' => [
                'title' => 'Status Persetujuan Portofolio Acara',
                'items' => $approvalDistribution,
            ],
            'highlights' => [],
            'activity' => $this->recentActivity($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forStudent(User $user): array {
        $student = Student::query()
            ->with(['campus', 'scholarshipRecipients.scholarship'])
            ->where('user_id', $user->id)
            ->first();

        if (!$student instanceof Student) {
            return [
                'role' => $user->role->value,
                'contextLabel' => $user->campus !== null ? $user->campus->name : 'Mahasiswa',
                'kpis' => [],
                'barChart' => ['title' => 'Tren IPS', 'seriesName' => 'IPS', 'data' => []],
                'donutChart' => ['title' => 'Status Kontribusi', 'items' => []],
                'highlights' => [],
                'activity' => [],
            ];
        }

        $currentAcademicRecords = AcademicRecord::query()
            ->with('academicPeriod')
            ->where('student_id', $student->id)
            ->where('is_current', true)
            ->orderByDesc('synced_at')
            ->get();

        /** @var AcademicRecord|null $latestAcademic */
        $latestAcademic = $currentAcademicRecords->first();

        $academicHistory = $currentAcademicRecords
            ->sortBy(static fn (AcademicRecord $rec): int => $rec->academicPeriod !== null ? $rec->academicPeriod->year : 0)
            ->map(static fn (AcademicRecord $rec): array => [
                'label' => $rec->academicPeriod !== null ? $rec->academicPeriod->code : 'Periode',
                'value' => (float) $rec->ips,
            ])
            ->values()
            ->all();

        $contribCounts = ContributionActivity::query()
            ->where('student_id', $student->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $approvedContributions = (int) ($contribCounts[ApprovalStatus::Approved->value] ?? 0);
        $pendingContributions = (int) ($contribCounts[ApprovalStatus::Submitted->value] ?? 0)
            + (int) ($contribCounts[ApprovalStatus::RevisionRequired->value] ?? 0);

        $approvedLogs = InternshipLog::query()
            ->whereHas('assignment', static fn (Builder $q): Builder => $q->where('student_id', $student->id))
            ->where('status', ApprovalStatus::Approved)
            ->count();

        $latestSummary = PerformanceSummary::query()
            ->with('evaluationPeriod')
            ->where('student_id', $student->id)
            ->latest('updated_at')
            ->first();

        $contribStatusItems = $this->buildApprovalStatusItems($contribCounts);

        $highlights = [];
        $activePeriod = $student->assignedEvaluationPeriod(onlyOpen: true)
            ?? EvaluationPeriod::query()->open()->latest('starts_at')->first();
        if ($activePeriod instanceof EvaluationPeriod) {
            $activePeriod->loadMissing('scholarship');
            $targets = ContributionTarget::query()
                ->with('category')
                ->where('evaluation_period_id', $activePeriod->id)
                ->get();
            $approvedByCat = ContributionActivity::query()
                ->where('student_id', $student->id)
                ->where('evaluation_period_id', $activePeriod->id)
                ->where('status', ApprovalStatus::Approved)
                ->selectRaw('contribution_category_id, count(*) as total')
                ->groupBy('contribution_category_id')
                ->pluck('total', 'contribution_category_id');

            $approvedCategories = $approvedByCat->isNotEmpty()
                ? ContributionCategory::withTrashed()
                    ->whereIn('id', $approvedByCat->keys()->all())
                    ->get()
                    ->keyBy('id')
                : collect();

            $regularTargets = $targets->filter(
                static fn (ContributionTarget $t): bool => $t->category !== null && $t->category->isRegularCampusContribution(),
            );
            $otherTargets = $targets->reject(
                static fn (ContributionTarget $t): bool => $t->category !== null && $t->category->isRegularCampusContribution(),
            );

            $regularTargetValue = $regularTargets->isNotEmpty()
                ? (int) $regularTargets->sum('target_value')
                : ($activePeriod->scholarship !== null ? $activePeriod->scholarship->min_contributions : 0);

            if ($regularTargetValue > 0) {
                $regularActual = 0;
                foreach ($approvedByCat as $catId => $count) {
                    $category = $approvedCategories->get((int) $catId);
                    if (!$category instanceof ContributionCategory || $category->isRegularCampusContribution()) {
                        $regularActual += (int) $count;
                    }
                }

                $highlights[] = [
                    'title' => 'Kontribusi Kampus',
                    'subtitle' => "$regularActual / $regularTargetValue kegiatan disetujui",
                    'badge' => $regularActual >= $regularTargetValue ? 'Tercapai' : 'Proses',
                    'color' => $regularActual >= $regularTargetValue ? 'green' : 'amber',
                    'actual' => $regularActual,
                    'target' => $regularTargetValue,
                    'percent' => (int) round(min(100.0, ($regularActual / $regularTargetValue) * 100.0)),
                ];
            }

            foreach ($otherTargets as $target) {
                $actual = (int) ($approvedByCat[$target->contribution_category_id] ?? 0);
                $percent = $target->target_value > 0
                    ? (int) round(min(100.0, ($actual / $target->target_value) * 100.0))
                    : 100;

                $highlights[] = [
                    'title' => $target->category !== null ? $target->category->name : 'Kategori',
                    'subtitle' => "$actual / {$target->target_value} {$target->unit} disetujui",
                    'badge' => $actual >= $target->target_value ? 'Tercapai' : 'Proses',
                    'color' => $actual >= $target->target_value ? 'green' : 'amber',
                    'actual' => $actual,
                    'target' => $target->target_value,
                    'percent' => $percent,
                ];
            }
        }

        $activeRecipient = $student->scholarshipRecipients->firstWhere('status.value', 'active')
            ?? $student->scholarshipRecipients->first();
        $scholarshipLabel = $activeRecipient?->scholarship?->name;
        $contextParts = array_values(array_filter([
            "NIM $student->nim",
            $student->study_program,
            $student->campus?->name,
            $scholarshipLabel,
        ]));

        return [
            'role' => $user->role->value,
            'contextLabel' => implode(' · ', $contextParts),
            'kpis' => [
                [
                    'label' => 'IPK Terkini (SIAKAD)',
                    'value' => $latestAcademic ? number_format((float) $latestAcademic->ipk, 2) : '—',
                    'href' => '/academic-records',
                    'tint' => 'bg-primary/10 text-primary',
                    'icon' => 'GraduationCap',
                ],
                [
                    'label' => 'Kontribusi Disetujui',
                    'value' => $approvedContributions,
                    'href' => '/contributions',
                    'tint' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'icon' => 'Sparkles',
                ],
                [
                    'label' => 'Kontribusi Proses/Revisi',
                    'value' => $pendingContributions,
                    'href' => '/contributions',
                    'tint' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                    'icon' => 'Clock',
                ],
                [
                    'label' => 'Logbook Magang Disetujui',
                    'value' => $approvedLogs,
                    'href' => '/internship-logs',
                    'tint' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
                    'icon' => 'Briefcase',
                ],
            ],
            'barChart' => [
                'title' => 'Riwayat IPS per Periode',
                'seriesName' => 'IPS',
                'data' => $academicHistory,
            ],
            'donutChart' => [
                'title' => 'Status Laporan Kontribusi Saya',
                'items' => $contribStatusItems,
            ],
            'highlights' => $highlights,
            'summaryStatus' => $latestSummary ? [
                'period' => $latestSummary->evaluationPeriod !== null ? $latestSummary->evaluationPeriod->name : 'Periode Aktif',
                'total_score' => $latestSummary->total_score !== null ? number_format((float) $latestSummary->total_score, 2) : 'Menunggu Data',
                'compliance' => $latestSummary->compliance_status->label(),
                'compliance_color' => $latestSummary->compliance_status->color(),
                'is_finalized' => $latestSummary->is_finalized,
            ] : null,
            'activity' => $this->recentActivity($user),
        ];
    }

    /**
     * @return list<array{label: string, icon: string, color: string, subject: string, note: string|null, occurredAt: string, occurredAtHuman: string}>
     */
    private function recentActivity(User $user): array {
        $query = ActivityLog::query()->with('user')->latest('created_at');

        if ($user->isStudent() || $user->isInternshipPic() || $user->isOrganizationChair()) {
            $query->where('user_id', $user->id);
        } elseif ($user->campus_id !== null) {
            $query->where(static function (Builder $q) use ($user): void {
                $q->where('campus_id', $user->campus_id)->orWhere('user_id', $user->id);
            });
        }

        return array_values($query
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->map(static fn (ActivityLog $entry): array => [
                'label' => ucfirst($entry->event),
                'icon' => match (true) {
                    str_contains($entry->event, 'finalized') || str_contains($entry->event, 'approved') => 'CheckCircle2',
                    str_contains($entry->event, 'sync') => 'RefreshCw',
                    str_contains($entry->event, 'deleted') => 'Trash2',
                    default => 'Activity',
                },
                'color' => match (true) {
                    str_contains($entry->event, 'finalized') || str_contains($entry->event, 'approved') => 'green',
                    str_contains($entry->event, 'sync') => 'blue',
                    str_contains($entry->event, 'deleted') || str_contains($entry->event, 'blocked') => 'red',
                    default => 'slate',
                },
                'subject' => $entry->description,
                'note' => $entry->user?->name,
                'occurredAt' => DateTimeFormat::display($entry->created_at),
                'occurredAtHuman' => $entry->created_at->diffForHumans(),
            ])
            ->values()
            ->all());
    }

    /**
     * Build donut chart items for approval-status counts with semantic chart colors.
     *
     * @param  Collection<int|string, mixed>  $counts
     * @return list<array{title: string, color: string, count: int}>
     */
    private function buildApprovalStatusItems(Collection $counts): array {
        return array_map(
            static fn (ApprovalStatus $status): array => [
                'title' => $status->label(),
                'color' => match ($status) {
                    ApprovalStatus::Draft => 'slate',
                    ApprovalStatus::Submitted => 'orange',
                    ApprovalStatus::Approved => 'green',
                    ApprovalStatus::RevisionRequired => 'purple',
                    ApprovalStatus::Rejected => 'red',
                },
                'count' => (int) ($counts[$status->value] ?? 0),
            ],
            ApprovalStatus::cases(),
        );
    }
}
