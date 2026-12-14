<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\ComplianceStatus;
use App\Models\AcademicRecord;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\PerformanceSummary;
use App\Models\Student;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\DateTimeFormat;
use App\Support\SearchQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

use function array_values;
use function fclose;
use function fopen;
use function fputcsv;
use function fwrite;
use function in_array;

/**
 * Filtered reporting hub & UTF-8 BOM CSV export (Excel-compatible).
 */
class ReportController extends Controller {
    public function index(Request $request): Response {
        Gate::authorize('view-reports');

        /** @var User $actor */
        $actor = $request->user();
        $filters = $this->resolveFilters($request, $actor);

        return Inertia::render('reports/Index', [
            'filters' => $filters,
            'isCampusHead' => $actor->isSuperAdmin() || $actor->isCampusHead(),
            'canFilterCampus' => ($actor->isSuperAdmin() || $actor->isCampusHead()) && $actor->campus_id === null,
            'allowedTabs' => fn (): array => $this->tabOptionsFor($actor),
            'periodOptions' => static fn (): array => EvaluationPeriod::query()
                ->orderByDesc('starts_at')
                ->get(['id', 'name'])
                ->map(static fn (EvaluationPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                ->all(),
            'campusOptions' => static fn (): array => Campus::query()
                ->active()
                ->when($actor->campus_id !== null, static fn (Builder $q): Builder => $q->whereKey($actor->campus_id))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Campus $c): array => ['value' => $c->id, 'label' => $c->name])
                ->all(),
            'complianceOptions' => static fn (): array => ComplianceStatus::options(),
            'rows' => $this->buildReportRows($actor, $filters),
        ]);
    }

    public function export(Request $request): StreamedResponse {
        Gate::authorize('view-reports');

        /** @var User $actor */
        $actor = $request->user();
        abort_if($actor->isCampusHead() && $request->input('tab') === 'internships', 403);

        $filters = $this->resolveFilters($request, $actor);
        $tab = $filters['tab'];

        $rows = $this->buildReportRows($actor, $filters);
        $timestamp = now()->format('Ymd_His');
        $filename = "laporan_monev_{$tab}_{$timestamp}.csv";

        AuditLogger::record(
            'report.exported',
            "Ekspor laporan CSV ($tab) oleh {$actor->name}.",
            null,
            $actor,
            $filters,
        );

        return HttpResponse::streamDownload(static function () use ($tab, $rows, $actor): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Laporan MONEV Scholarship', $tab]);
            fputcsv($handle, ['Dibuat Oleh', $actor->name]);
            fputcsv($handle, ['Waktu Ekspor', DateTimeFormat::display(now())]);
            fputcsv($handle, []);

            $headers = match ($tab) {
                'awardees' => ['NIM', 'Nama', 'Kampus', 'Program Studi', 'Angkatan', 'Status'],
                'academic' => ['NIM', 'Nama', 'Periode', 'IPS', 'IPK', 'SKS Sem', 'Sumber', 'Waktu Sinkron'],
                'contributions' => ['NIM', 'Nama', 'Judul Kegiatan', 'Kategori', 'Tanggal', 'Status'],
                'internships' => ['NIM', 'Nama', 'Mitra', 'Program', 'PIC', 'Status', 'Evaluasi Final'],
                default => ['NIM', 'Nama', 'Periode', 'Skor Akademik', 'Skor Kontribusi', 'Skor Magang', 'Bonus', 'Total', 'Kepatuhan', 'Status Final'],
            };

            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                $line = match ($tab) {
                    'awardees' => [$row['nim'], $row['name'], $row['campus'], $row['study_program'], $row['entry_year'], $row['status']],
                    'academic' => [$row['nim'], $row['name'], $row['period'], $row['ips'], $row['ipk'], $row['semester_credits'], $row['source'], $row['synced_at']],
                    'contributions' => [$row['nim'], $row['name'], $row['title'], $row['category'], $row['activity_date'], $row['status']],
                    'internships' => [$row['nim'], $row['name'], $row['partner'], $row['program'], $row['pic'], $row['status'], $row['finalized_evals']],
                    default => [$row['nim'], $row['name'], $row['period'], $row['academic_score'], $row['contribution_score'], $row['internship_score'], $row['achievement_bonus'], $row['total_score'], $row['compliance'], $row['is_finalized']],
                };
                fputcsv($handle, $line);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{tab: string, evaluation_period_id: int|null, campus_id: int|null, study_program: string, compliance_status: string}
     */
    private function resolveFilters(Request $request, User $actor): array {
        $allowedTabs = $actor->isCampusHead()
            ? ['evaluations', 'awardees', 'academic', 'contributions']
            : ['evaluations', 'awardees', 'academic', 'contributions', 'internships'];

        $requestedTab = (string) $request->input('tab', $allowedTabs[0]);
        $tab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : $allowedTabs[0];

        $periodId = $request->integer('evaluation_period_id');
        $campusId = $actor->campus_id ?? ($request->integer('campus_id') ?: null);

        return [
            'tab' => $tab,
            'evaluation_period_id' => $periodId > 0 ? $periodId : null,
            'campus_id' => $campusId,
            'study_program' => SearchQuery::normalize($request->input('study_program', '')),
            'compliance_status' => (string) $request->input('compliance_status', ''),
        ];
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    private function tabOptionsFor(User $actor): array {
        $tabs = [
            ['id' => 'evaluations', 'label' => 'Evaluasi Semester'],
            ['id' => 'awardees', 'label' => 'Awardee Aktif'],
            ['id' => 'academic', 'label' => 'Akademik'],
            ['id' => 'contributions', 'label' => 'Kontribusi'],
        ];

        if (!$actor->isCampusHead()) {
            $tabs[] = ['id' => 'internships', 'label' => 'Magang'];
        }

        return $tabs;
    }

    /**
     * @param  array{tab: string, evaluation_period_id: int|null, campus_id: int|null, study_program: string, compliance_status: string}  $filters
     * @return list<array<string, mixed>>
     */
    private function buildReportRows(User $actor, array $filters): array {
        return match ($filters['tab']) {
            'awardees' => $this->awardeeRows($actor, $filters),
            'academic' => $this->academicRows($actor, $filters),
            'contributions' => $this->contributionRows($actor, $filters),
            'internships' => $this->internshipRows($actor, $filters),
            default => $this->evaluationRows($actor, $filters),
        };
    }

    /**
     * @param  array{tab: string, evaluation_period_id: int|null, campus_id: int|null, study_program: string, compliance_status: string}  $filters
     * @return list<array<string, mixed>>
     */
    private function awardeeRows(User $actor, array $filters): array {
        return array_values(Student::query()
            ->with(['user', 'campus'])
            ->forUser($actor)
            ->when($filters['campus_id'] !== null, static fn (Builder $q): Builder => $q->where('campus_id', $filters['campus_id']))
            ->when($filters['study_program'] !== '', static fn (Builder $q): Builder => SearchQuery::whereLike($q, 'study_program', $filters['study_program']))
            ->orderBy('nim')
            ->get()
            ->map(static fn (Student $s): array => [
                'id' => $s->id,
                'nim' => $s->nim,
                'name' => $s->user !== null ? $s->user->name : '—',
                'campus' => $s->campus !== null ? $s->campus->name : '—',
                'study_program' => $s->study_program,
                'entry_year' => $s->entry_year,
                'status' => $s->status->label(),
            ])
            ->all());
    }

    /**
     * @param  array{tab: string, evaluation_period_id: int|null, campus_id: int|null, study_program: string, compliance_status: string}  $filters
     * @return list<array<string, mixed>>
     */
    private function academicRows(User $actor, array $filters): array {
        return array_values(AcademicRecord::query()
            ->with(['student.user', 'academicPeriod', 'integrationSource'])
            ->current()
            ->forUser($actor)
            ->when($filters['campus_id'] !== null, static fn (Builder $q): Builder => $q->whereHas('student', static fn (Builder $sq): Builder => $sq->where('campus_id', $filters['campus_id'])))
            ->latest('synced_at')
            ->get()
            ->map(static fn (AcademicRecord $r): array => [
                'id' => $r->id,
                'nim' => $r->student !== null ? $r->student->nim : '—',
                'name' => $r->student !== null && $r->student->user !== null ? $r->student->user->name : '—',
                'period' => $r->academicPeriod !== null ? $r->academicPeriod->name : '—',
                'ips' => (string) $r->ips,
                'ipk' => (string) $r->ipk,
                'semester_credits' => $r->semester_credits ?? 0,
                'source' => $r->integrationSource->name,
                'synced_at' => DateTimeFormat::display($r->synced_at),
            ])
            ->all());
    }

    /**
     * @param  array{tab: string, evaluation_period_id: int|null, campus_id: int|null, study_program: string, compliance_status: string}  $filters
     * @return list<array<string, mixed>>
     */
    private function contributionRows(User $actor, array $filters): array {
        return array_values(ContributionActivity::query()
            ->with(['student.user', 'category'])
            ->forUser($actor)
            ->when($filters['evaluation_period_id'] !== null, static fn (Builder $q): Builder => $q->where('evaluation_period_id', $filters['evaluation_period_id']))
            ->when($filters['campus_id'] !== null, static fn (Builder $q): Builder => $q->whereHas('student', static fn (Builder $sq): Builder => $sq->where('campus_id', $filters['campus_id'])))
            ->latest('activity_date')
            ->get()
            ->map(static fn (ContributionActivity $c): array => [
                'id' => $c->id,
                'nim' => $c->student !== null ? $c->student->nim : '—',
                'name' => $c->student !== null && $c->student->user !== null ? $c->student->user->name : '—',
                'title' => $c->title,
                'category' => $c->category !== null ? $c->category->name : '—',
                'activity_date' => $c->activity_date->toDateString(),
                'status' => $c->status->label(),
                'approved' => $c->status === ApprovalStatus::Approved,
            ])
            ->all());
    }

    /**
     * @param  array{tab: string, evaluation_period_id: int|null, campus_id: int|null, study_program: string, compliance_status: string}  $filters
     * @return list<array<string, mixed>>
     */
    private function internshipRows(User $actor, array $filters): array {
        return array_values(InternshipAssignment::query()
            ->with(['student.user', 'program.partner', 'pic', 'monthlyEvaluations'])
            ->forUser($actor)
            ->when($filters['evaluation_period_id'] !== null, static fn (Builder $q): Builder => $q->where('evaluation_period_id', $filters['evaluation_period_id']))
            ->when($filters['campus_id'] !== null, static fn (Builder $q): Builder => $q->whereHas('student', static fn (Builder $sq): Builder => $sq->where('campus_id', $filters['campus_id'])))
            ->get()
            ->map(static fn (InternshipAssignment $a): array => [
                'id' => $a->id,
                'nim' => $a->student !== null ? $a->student->nim : '—',
                'name' => $a->student !== null && $a->student->user !== null ? $a->student->user->name : '—',
                'partner' => $a->program !== null && $a->program->partner !== null ? $a->program->partner->name : '—',
                'program' => $a->program !== null ? $a->program->name : '—',
                'pic' => $a->pic !== null ? $a->pic->name : '—',
                'status' => $a->status->label(),
                'finalized_evals' => $a->monthlyEvaluations->where('status', 'finalized')->count(),
            ])
            ->all());
    }

    /**
     * @param  array{tab: string, evaluation_period_id: int|null, campus_id: int|null, study_program: string, compliance_status: string}  $filters
     * @return list<array<string, mixed>>
     */
    private function evaluationRows(User $actor, array $filters): array {
        return array_values(PerformanceSummary::query()
            ->with(['student.user', 'evaluationPeriod'])
            ->forUser($actor)
            ->when($filters['evaluation_period_id'] !== null, static fn (Builder $q): Builder => $q->where('evaluation_period_id', $filters['evaluation_period_id']))
            ->when($filters['compliance_status'] !== '', static fn (Builder $q): Builder => $q->where('compliance_status', $filters['compliance_status']))
            ->when($filters['campus_id'] !== null, static fn (Builder $q): Builder => $q->whereHas('student', static fn (Builder $sq): Builder => $sq->where('campus_id', $filters['campus_id'])))
            ->get()
            ->map(static fn (PerformanceSummary $s): array => [
                'id' => $s->id,
                'nim' => $s->student !== null ? $s->student->nim : '—',
                'name' => $s->student !== null && $s->student->user !== null ? $s->student->user->name : '—',
                'period' => $s->evaluationPeriod !== null ? $s->evaluationPeriod->name : '—',
                'academic_score' => $s->academic_score !== null ? (string) $s->academic_score : '—',
                'contribution_score' => $s->contribution_score !== null ? (string) $s->contribution_score : '—',
                'internship_score' => $s->internship_score !== null ? (string) $s->internship_score : '—',
                'achievement_bonus' => (string) $s->achievement_bonus,
                'total_score' => $s->total_score !== null ? (string) $s->total_score : 'Pending',
                'compliance' => $s->compliance_status->label(),
                'is_finalized' => $s->is_finalized ? 'Final' : 'Draft',
            ])
            ->all());
    }
}
