<?php

declare(strict_types=1);

namespace App\Services\Evaluation;

use App\Enums\ApprovalStatus;
use App\Enums\ComplianceStatus;
use App\Enums\ContributionFormType;
use App\Enums\EvaluationReadinessStatus;
use App\Enums\EvaluationRecommendation;
use App\Enums\InternshipAggregationMethod;
use App\Enums\MonthlyEvaluationStatus;
use App\Enums\RecipientStatus;
use App\Models\AcademicRecord;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\ContributionTarget;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\PerformanceSummary;
use App\Models\Student;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use function array_filter;
use function array_sum;
use function array_values;
use function count;
use function hash;
use function in_array;
use function json_encode;
use function max;
use function min;
use function round;

final class EvaluationEngineService {
    private const string ENGINE_VERSION = '2.0';

    /**
     * Calculate or refresh a student's performance summary for an evaluation period.
     * Finalized summaries are immutable and returned as-is.
     *
     * @param  Collection<int, ContributionTarget>|null  $preloadedTargets
     */
    public function evaluate(Student $student, EvaluationPeriod $period, ?Collection $preloadedTargets = null): PerformanceSummary {
        $existing = PerformanceSummary::query()
            ->where('student_id', $student->id)
            ->where('evaluation_period_id', $period->id)
            ->first();

        if ($existing instanceof PerformanceSummary && $existing->is_finalized) {
            return $existing;
        }

        $period->loadMissing('scholarship');
        $scholarship = $period->scholarship;
        $minContributions = $scholarship !== null ? $scholarship->min_contributions : 0;
        $minDigitalContents = $scholarship !== null ? $scholarship->min_digital_contents : 0;
        $requireInternship = $scholarship !== null && $scholarship->require_internship;
        $requireAchievement = $scholarship !== null && $scholarship->require_achievement;
        $minAchievements = $scholarship !== null ? $scholarship->min_achievements : 0;

        $missingData = [];
        $complianceChecks = [];
        $periodIsFuture = $period->ends_at->isFuture();

        // 1. Academic domain (read-only SIAKAD / controlled import)
        $academicRecord = AcademicRecord::query()
            ->where('student_id', $student->id)
            ->where('academic_period_id', $period->academic_period_id)
            ->where('is_current', true)
            ->first();

        $academicScore = null;
        $semesterIpsScore = null;
        if ($academicRecord instanceof AcademicRecord) {
            $ipk = (float) $academicRecord->ipk;
            $ips = (float) $academicRecord->ips;
            $academicScore = round(min(4.0, max(0.0, $ipk)) / 4.0 * 100.0, 2);
            $semesterIpsScore = round(min(4.0, max(0.0, $ips)) / 4.0 * 100.0, 2);

            if ($period->min_gpa !== null) {
                $minGpa = (float) $period->min_gpa;
                $passed = $ipk >= $minGpa;
                $complianceChecks[] = [
                    'key' => 'min_gpa',
                    'label' => 'IPK Minimum',
                    'passed' => $passed,
                    'status' => $passed ? 'passed' : 'failed',
                    'actual' => $ipk,
                    'required' => $minGpa,
                ];
            }

            if ($period->min_ips !== null) {
                $minIps = (float) $period->min_ips;
                $passed = $ips >= $minIps;
                $complianceChecks[] = [
                    'key' => 'min_ips',
                    'label' => 'IPS Minimum',
                    'passed' => $passed,
                    'status' => $passed ? 'passed' : 'failed',
                    'actual' => $ips,
                    'required' => $minIps,
                ];
            }
        } elseif ((float) $period->academic_weight > 0.0) {
            $missingData[] = 'academic_record';
        }

        // 2. Campus Contribution vs Separate Achievement (only Approved items count)
        $approvedContributions = ContributionActivity::query()
            ->with(['category', 'achievement.level', 'achievement.type'])
            ->where('student_id', $student->id)
            ->where('evaluation_period_id', $period->id)
            ->where('status', ApprovalStatus::Approved)
            ->get();

        $regularContributions = $approvedContributions->filter(
            static fn (ContributionActivity $activity): bool => $activity->category === null
                || (
                    !$activity->category->is_achievement
                    && $activity->category->effectiveFormType() !== ContributionFormType::Organization
                ),
        );
        $achievementContributions = $approvedContributions->filter(
            static fn (ContributionActivity $activity): bool => $activity->category !== null && $activity->category->is_achievement,
        );

        $targets = $preloadedTargets ?? ContributionTarget::query()
            ->with('category')
            ->where('evaluation_period_id', $period->id)
            ->get();

        $countsByCategory = $approvedContributions->countBy('contribution_category_id');
        if ($minDigitalContents > 0) {
            $digitalContentCount = $regularContributions->filter(
                static fn (ContributionActivity $activity): bool => $activity->category !== null
                    && $activity->category->effectiveFormType() === ContributionFormType::DigitalContent,
            )->count();
            $regularCount = $regularContributions->filter(
                static fn (ContributionActivity $activity): bool => $activity->category === null
                    || $activity->category->effectiveFormType() !== ContributionFormType::DigitalContent,
            )->count();
        } else {
            $digitalContentCount = 0;
            $regularCount = $regularContributions->count();
        }
        $achievementCount = $achievementContributions->count();

        $contributionScore = $this->computeContributionScore(
            $regularCount,
            $targets,
            $countsByCategory,
            $minContributions,
        );

        if ($minContributions > 0) {
            $passed = $regularCount >= $minContributions;
            $complianceChecks[] = [
                'key' => 'min_contributions',
                'label' => 'Minimal Kontribusi Kampus',
                'passed' => $passed,
                'status' => $passed ? 'passed' : ($periodIsFuture ? 'in_progress' : 'failed'),
                'actual' => $regularCount,
                'required' => $minContributions,
            ];
        }

        $digitalContentScore = null;
        if ($minDigitalContents > 0) {
            $passed = $digitalContentCount >= $minDigitalContents;
            $digitalContentScore = round(min(100.0, ($digitalContentCount / $minDigitalContents) * 100.0), 2);
            $complianceChecks[] = [
                'key' => 'min_digital_contents',
                'label' => 'Minimal Konten Digital',
                'passed' => $passed,
                'status' => $passed ? 'passed' : ($periodIsFuture ? 'in_progress' : 'failed'),
                'actual' => $digitalContentCount,
                'required' => $minDigitalContents,
            ];
        }

        // V2 Achievement Bonus: configured level/type points when > 0, else period fallback points per approved item
        $rawBonus = 0.0;
        foreach ($achievementContributions as $achActivity) {
            $achievement = $achActivity->achievement;
            $levelPts = $achievement !== null && $achievement->level !== null ? (float) $achievement->level->points : 0.0;
            $typePts = $achievement !== null && $achievement->type !== null ? (float) $achievement->type->points : 0.0;
            $configuredPts = $levelPts + $typePts;
            $rawBonus += $configuredPts > 0.0 ? $configuredPts : (float) $period->achievement_bonus_points;
        }
        $achievementBonus = round(min((float) $period->achievement_bonus_cap, max(0.0, $rawBonus)), 2);

        if ($requireAchievement && $minAchievements > 0) {
            $passed = $achievementCount >= $minAchievements;
            $complianceChecks[] = [
                'key' => 'min_achievements',
                'label' => 'Minimal Prestasi',
                'passed' => $passed,
                'status' => $passed ? 'passed' : ($periodIsFuture ? 'in_progress' : 'failed'),
                'actual' => $achievementCount,
                'required' => $minAchievements,
            ];
        }

        $targetCompliance = $this->evaluateContributionTargets(
            $targets,
            $countsByCategory,
            $period->require_all_contribution_categories,
            $periodIsFuture,
        );
        foreach ($targetCompliance as $check) {
            $complianceChecks[] = $check;
        }

        // 3. Optional Internship domain (ONLY Finalized monthly evaluations count!)
        $assignments = InternshipAssignment::query()
            ->where('student_id', $student->id)
            ->where('evaluation_period_id', $period->id)
            ->get();

        $monthlyEvaluations = InternshipMonthlyEvaluation::query()
            ->whereIn('internship_assignment_id', $assignments->pluck('id'))
            ->where('status', MonthlyEvaluationStatus::Finalized)
            ->orderBy('evaluation_month')
            ->get();

        $internshipScore = null;
        if ($assignments->isEmpty()) {
            if ($requireInternship && (float) $period->internship_weight > 0.0) {
                $missingData[] = 'internship_assignment';
            }
        } elseif ($monthlyEvaluations->isEmpty()) {
            if ($requireInternship && (float) $period->internship_weight > 0.0) {
                $missingData[] = 'internship_monthly_evaluation';
            }
        } else {
            $internshipScore = $this->aggregateMonthlyScores($monthlyEvaluations, $period->internship_aggregation_method);
            $complianceChecks[] = [
                'key' => 'internship_evaluation',
                'label' => 'Evaluasi Magang Bulanan',
                'passed' => true,
                'status' => 'passed',
                'actual' => $monthlyEvaluations->count(),
                'required' => 1,
            ];
        }

        // 4. Separate Performance Score (normalized over active domains) vs Readiness & Recommendation
        $pendingReviewCount = ContributionActivity::query()
            ->where('student_id', $student->id)
            ->where('evaluation_period_id', $period->id)
            ->where('status', ApprovalStatus::Submitted)
            ->count();

        if ($assignments->isNotEmpty()) {
            $pendingReviewCount += InternshipLog::query()
                ->whereIn('internship_assignment_id', $assignments->pluck('id'))
                ->where('status', ApprovalStatus::Submitted)
                ->count();
        }

        $domainScores = [
            'academic' => $academicScore,
            'semester_ips' => $semesterIpsScore,
            'contribution' => $contributionScore,
            'digital_content' => $digitalContentScore,
            'achievement_bonus' => $achievementBonus,
            'internship' => $internshipScore,
        ];

        $totalScore = null;
        if ($missingData !== []) {
            $complianceStatus = ComplianceStatus::PendingEvaluation;
            $readinessStatus = EvaluationReadinessStatus::Blocked;
        } else {
            $academicWeight = (float) $period->academic_weight;
            $contributionWeight = (float) $period->contribution_weight;
            $internshipWeight = $internshipScore !== null ? (float) $period->internship_weight : 0.0;
            $activeWeight = $academicWeight + $contributionWeight + $internshipWeight;

            $weightedTotal = $activeWeight > 0.0
                ? (($academicScore ?? 0.0) * ($academicWeight / $activeWeight))
                    + ($contributionScore * ($contributionWeight / $activeWeight))
                    + (($internshipScore ?? 0.0) * ($internshipWeight / $activeWeight))
                    + $achievementBonus
                : $achievementBonus;

            $totalScore = round(min(100.0, max(0.0, $weightedTotal)), 2);
            $complianceStatus = $this->resolveComplianceStatus($complianceChecks);
            $readinessStatus = $pendingReviewCount > 0
                ? EvaluationReadinessStatus::AwaitingReview
                : EvaluationReadinessStatus::Ready;
        }

        [$recommendation, $recommendationReasons] = $this->buildRecommendation(
            $complianceStatus,
            $complianceChecks,
            $missingData,
            $pendingReviewCount,
        );

        return PerformanceSummary::updateOrCreate(
            [
                'student_id' => $student->id,
                'evaluation_period_id' => $period->id,
            ],
            [
                'academic_score' => $academicScore,
                'contribution_score' => $contributionScore,
                'internship_score' => $internshipScore,
                'achievement_bonus' => $achievementBonus,
                'domain_scores' => $domainScores,
                'total_score' => $totalScore,
                'compliance_status' => $complianceStatus,
                'readiness_status' => $readinessStatus,
                'compliance_details' => $complianceChecks,
                'missing_data' => $missingData,
                'recommendation' => $recommendation,
                'recommendation_reasons' => $recommendationReasons,
            ],
        );
    }

    /**
     * Evaluate all eligible students for a given evaluation period.
     */
    public function evaluatePeriod(EvaluationPeriod $period, ?int $campusId = null): int {
        $period->loadMissing('scholarship');
        $targets = ContributionTarget::query()
            ->with('category')
            ->where('evaluation_period_id', $period->id)
            ->get();

        $students = Student::query()
            ->when($campusId !== null, static fn (Builder $q): Builder => $q->where('campus_id', $campusId))
            ->whereHas('scholarshipRecipients', static function (Builder $q) use ($period): void {
                $q->where('scholarship_id', $period->scholarship_id)
                    ->whereIn('status', [RecipientStatus::Active->value, RecipientStatus::OnMonitoring->value]);
            })
            ->get();

        $count = 0;
        foreach ($students as $student) {
            $this->evaluate($student, $period, $targets);
            $count++;
        }

        return $count;
    }

    /**
     * Finalize a performance summary with an immutable policy & data snapshot.
     *
     * @throws ValidationException
     */
    public function finalize(PerformanceSummary $summary, User $actor, ?string $evaluatorNotes = null): PerformanceSummary {
        if ($summary->is_finalized) {
            return $summary;
        }

        $period = $summary->evaluationPeriod()->with('scholarship')->firstOrFail();
        $student = $summary->student()->with('user')->firstOrFail();

        $fresh = $this->evaluate($student, $period);

        if (($fresh->missing_data ?? []) !== [] || $fresh->compliance_status === ComplianceStatus::PendingEvaluation) {
            throw ValidationException::withMessages([
                'evaluation' => 'Evaluasi tidak dapat difinalisasi karena data wajib belum lengkap (status PENDING_EVALUATION).',
            ]);
        }

        return DB::transaction(function () use ($fresh, $period, $student, $actor, $evaluatorNotes): PerformanceSummary {
            $academicRecord = AcademicRecord::query()
                ->where('student_id', $student->id)
                ->where('academic_period_id', $period->academic_period_id)
                ->where('is_current', true)
                ->first();

            $approvedActivityIds = ContributionActivity::query()
                ->where('student_id', $student->id)
                ->where('evaluation_period_id', $period->id)
                ->where('status', ApprovalStatus::Approved)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $approvedCountByCategory = ContributionActivity::query()
                ->where('student_id', $student->id)
                ->where('evaluation_period_id', $period->id)
                ->where('status', ApprovalStatus::Approved)
                ->selectRaw('contribution_category_id, count(*) as total')
                ->groupBy('contribution_category_id')
                ->pluck('total', 'contribution_category_id')
                ->all();

            $approvedOrganizationCount = ContributionActivity::query()
                ->where('student_id', $student->id)
                ->where('evaluation_period_id', $period->id)
                ->where('status', ApprovalStatus::Approved)
                ->whereHas(
                    'category',
                    static fn (Builder $q): Builder => ContributionCategory::applySectionFilter($q, 'organization'),
                )
                ->count();

            $monthlyEvalSnapshots = InternshipMonthlyEvaluation::query()
                ->whereHas('assignment', static fn ($q) => $q
                    ->where('student_id', $student->id)
                    ->where('evaluation_period_id', $period->id))
                ->where('status', MonthlyEvaluationStatus::Finalized)
                ->orderBy('evaluation_month')
                ->get(['id', 'evaluation_month', 'total_score'])
                ->map(static fn (InternshipMonthlyEvaluation $eval): array => [
                    'id' => $eval->id,
                    'month' => $eval->evaluation_month,
                    'total_score' => (float) $eval->total_score,
                ])
                ->all();

            $scholarship = $period->scholarship;
            $policyDefinition = [
                'engine_version' => self::ENGINE_VERSION,
                'policy_version' => $period->policy_version,
                'evaluation_period_id' => $period->id,
                'evaluation_period_name' => $period->name,
                'weights' => [
                    'academic' => (float) $period->academic_weight,
                    'contribution' => (float) $period->contribution_weight,
                    'internship' => (float) $period->internship_weight,
                ],
                'thresholds' => [
                    'coverage_percentage' => $scholarship !== null ? $scholarship->coverage_percentage : 100,
                    'min_gpa' => $period->min_gpa !== null ? (float) $period->min_gpa : null,
                    'min_ips' => $period->min_ips !== null ? (float) $period->min_ips : null,
                    'min_contributions' => $scholarship !== null ? $scholarship->min_contributions : 0,
                    'min_digital_contents' => $scholarship !== null ? $scholarship->min_digital_contents : 0,
                    'require_internship' => $scholarship !== null && $scholarship->require_internship,
                    'require_achievement' => $scholarship !== null && $scholarship->require_achievement,
                    'min_achievements' => $scholarship !== null ? $scholarship->min_achievements : 0,
                    'require_all_contribution_categories' => $period->require_all_contribution_categories,
                ],
                'achievement_bonus' => [
                    'points_per_item' => (float) $period->achievement_bonus_points,
                    'cap' => (float) $period->achievement_bonus_cap,
                ],
                'internship_aggregation_method' => $period->internship_aggregation_method->value,
            ];

            $snapshot = [
                ...$policyDefinition,
                'policy_hash' => hash('sha256', (string) json_encode($policyDefinition)),
                'domain_scores' => $fresh->domain_scores,
                'recommendation' => $fresh->recommendation?->value,
                'recommendation_reasons' => $fresh->recommendation_reasons,
                'sources' => [
                    'academic_record' => $academicRecord instanceof AcademicRecord ? [
                        'id' => $academicRecord->id,
                        'version' => $academicRecord->version,
                        'ips' => (float) $academicRecord->ips,
                        'ipk' => (float) $academicRecord->ipk,
                        'synced_at' => $academicRecord->synced_at->toIso8601String(),
                    ] : null,
                    'approved_contribution_ids' => $approvedActivityIds,
                    'approved_contributions_by_category' => $approvedCountByCategory,
                    'approved_organization_count' => $approvedOrganizationCount,
                    'monthly_internship_evaluations' => $monthlyEvalSnapshots,
                ],
                'finalized_at' => now()->toIso8601String(),
                'finalized_by' => $actor->id,
            ];

            $fresh->update([
                'is_finalized' => true,
                'readiness_status' => EvaluationReadinessStatus::Finalized,
                'policy_snapshot' => $snapshot,
                'finalized_by' => $actor->id,
                'finalized_at' => now(),
                'evaluator_notes' => $evaluatorNotes ?? $fresh->evaluator_notes,
            ]);

            AuditLogger::record(
                'evaluation.finalized',
                "Evaluasi semester difinalisasi untuk $student->nim ($period->name).",
                $fresh,
                $actor,
                ['total_score' => $fresh->total_score, 'compliance_status' => $fresh->compliance_status->value],
            );

            if ($student->user instanceof User) {
                $student->user->notify(new MonevNotification(
                    'Evaluasi Semester Difinalisasi',
                    "Hasil evaluasi periode $period->name telah difinalisasi. Cek skor dan status kepatuhan Anda.",
                    'success',
                    "/evaluations/$fresh->id",
                ));
            }

            return $fresh->refresh();
        });
    }

    /**
     * @param  Collection<int, ContributionTarget>  $targets
     * @param  Collection<int|string, int>  $countsByCategory
     */
    private function computeContributionScore(
        int $regularCount,
        Collection $targets,
        Collection $countsByCategory,
        int $minContributions,
    ): float {
        if ($targets->isEmpty()) {
            if ($minContributions > 0) {
                return round(min(100.0, ($regularCount / $minContributions) * 100.0), 2);
            }

            return round(min(100.0, $regularCount * 25.0), 2);
        }

        $ratios = $targets->map(static function (ContributionTarget $target) use ($countsByCategory): float {
            if ($target->target_value <= 0) {
                return 1.0;
            }
            $actual = (int) ($countsByCategory[$target->contribution_category_id] ?? 0);

            return min(1.0, $actual / $target->target_value);
        });

        return round(($ratios->avg() ?? 0.0) * 100.0, 2);
    }

    /**
     * @param  Collection<int, ContributionTarget>  $targets
     * @param  Collection<int|string, int>  $countsByCategory
     * @return list<array{key: string, label: string, passed: bool, status: string, actual: int, required: int}>
     */
    private function evaluateContributionTargets(
        Collection $targets,
        Collection $countsByCategory,
        bool $requireAll,
        bool $periodIsFuture,
    ): array {
        $checks = [];
        foreach ($targets as $target) {
            if (!$requireAll && !$target->is_mandatory) {
                continue;
            }
            $actual = (int) ($countsByCategory[$target->contribution_category_id] ?? 0);
            $catName = $target->category !== null ? $target->category->name : 'Kategori #' . $target->contribution_category_id;
            $passed = $actual >= $target->target_value;
            $checks[] = [
                'key' => 'target_' . $target->contribution_category_id,
                'label' => "Target $catName",
                'passed' => $passed,
                'status' => $passed ? 'passed' : ($periodIsFuture ? 'in_progress' : 'failed'),
                'actual' => $actual,
                'required' => $target->target_value,
            ];
        }

        return $checks;
    }

    /**
     * @param  Collection<int, InternshipMonthlyEvaluation>  $evaluations
     */
    private function aggregateMonthlyScores(
        Collection $evaluations,
        InternshipAggregationMethod $method,
    ): float {
        $scores = $evaluations
            ->map(static fn (InternshipMonthlyEvaluation $e): float => (float) $e->total_score)
            ->values()
            ->all();

        if ($scores === []) {
            return 0.0;
        }

        return match ($method) {
            InternshipAggregationMethod::Latest => round($scores[count($scores) - 1], 2),
            InternshipAggregationMethod::WeightedAverage => $this->weightedMonthlyAverage(array_values($scores)),
            InternshipAggregationMethod::Average => round(array_sum($scores) / count($scores), 2),
        };
    }

    /**
     * @param  list<float>  $scores
     */
    private function weightedMonthlyAverage(array $scores): float {
        $weightedSum = 0.0;
        $weightTotal = 0;
        foreach ($scores as $index => $score) {
            $weight = $index + 1;
            $weightedSum += $score * $weight;
            $weightTotal += $weight;
        }

        return $weightTotal > 0 ? round($weightedSum / $weightTotal, 2) : 0.0;
    }

    /**
     * @param  list<array{key: string, label: string, passed: bool, status: string, actual: int|float, required: int|float}>  $checks
     */
    private function resolveComplianceStatus(array $checks): ComplianceStatus {
        if ($checks === []) {
            return ComplianceStatus::Compliant;
        }

        $passedCount = count(array_filter($checks, static fn (array $c): bool => $c['passed']));
        $totalCount = count($checks);

        if ($passedCount === $totalCount) {
            return ComplianceStatus::Compliant;
        }

        if ($passedCount > 0) {
            return ComplianceStatus::PartiallyCompliant;
        }

        return ComplianceStatus::NonCompliant;
    }

    /**
     * Advisory recommendation only (never auto-executes continuation/cut).
     *
     * @param  list<array{key: string, label: string, passed: bool, status: string, actual: int|float, required: int|float}>  $checks
     * @param  list<string>  $missingData
     * @return array{0: EvaluationRecommendation, 1: list<string>}
     */
    private function buildRecommendation(
        ComplianceStatus $complianceStatus,
        array $checks,
        array $missingData,
        int $pendingReviewCount,
    ): array {
        $reasons = [];

        if ($missingData !== []) {
            $reasons[] = 'Data sumber wajib belum lengkap (' . \implode(', ', $missingData) . ').';

            return [EvaluationRecommendation::RecommendReview, $reasons];
        }

        if ($pendingReviewCount > 0) {
            $reasons[] = "Masih terdapat $pendingReviewCount pengajuan aktivitas menunggu verifikasi reviewer.";
        }

        $failedAcademic = array_values(array_filter(
            $checks,
            static fn (array $c): bool => !$c['passed'] && in_array($c['key'], ['min_gpa', 'min_ips'], true),
        ));
        $inProgressChecks = array_values(array_filter(
            $checks,
            static fn (array $c): bool => $c['status'] === 'in_progress',
        ));
        $failedNonAcademic = array_values(array_filter(
            $checks,
            static fn (array $c): bool => $c['status'] === 'failed' && !in_array($c['key'], ['min_gpa', 'min_ips'], true),
        ));

        foreach ($failedAcademic as $check) {
            $reasons[] = "{$check['label']} di bawah ambang batas ({$check['actual']} < {$check['required']}).";
        }
        foreach ($failedNonAcademic as $check) {
            $reasons[] = "{$check['label']} tidak terpenuhi ({$check['actual']} / {$check['required']}).";
        }
        foreach ($inProgressChecks as $check) {
            $reasons[] = "{$check['label']} masih berjalan ({$check['actual']} / {$check['required']}).";
        }

        if ($complianceStatus === ComplianceStatus::Compliant) {
            $reasons[] = 'Seluruh syarat akademik dan target kontribusi telah terpenuhi.';

            return [EvaluationRecommendation::RecommendContinue, $reasons];
        }

        if ($failedAcademic !== [] || $complianceStatus === ComplianceStatus::NonCompliant) {
            return [EvaluationRecommendation::RecommendCutReview, $reasons];
        }

        return [EvaluationRecommendation::RecommendMonitoring, $reasons];
    }
}
