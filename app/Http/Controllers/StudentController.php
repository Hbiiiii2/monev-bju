<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Campus;
use App\Models\Student;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Awardee management (CRUD for Kepala Kampus, scoped read-only for PIC Magang).
 *
 * @extends ResourceController<Student>
 */
class StudentController extends ResourceController {
    protected function modelClass(): string {
        return Student::class;
    }

    protected function page(): string {
        return 'students/Index';
    }

    protected function showPage(): ?string {
        return 'students/Show';
    }

    protected function singularLabel(): string {
        return 'Awardee';
    }

    protected function searchableColumns(): array {
        return ['nim', 'study_program', 'user.name', 'user.email', 'campus.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'nim';
    }

    protected function eagerLoad(): array {
        return ['user', 'campus'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();

        if ($actor !== null) {
            $query->forUser($actor);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var Student $model */
        $data = $model->toArray();
        $data['name'] = $model->user !== null ? $model->user->name : '—';
        $data['email'] = $model->user !== null ? $model->user->email : '—';
        $data['campus_name'] = $model->campus !== null ? $model->campus->name : '—';
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();

        return $data;
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => StudentStatus::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();
        $campusId = $actor?->campus_id;

        return [
            'canManage' => $actor !== null && ($actor->isSuperAdmin() || $actor->isCampusHead()),
            'statusOptions' => StudentStatus::options(),
            'campusOptions' => Campus::query()
                ->active()
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->whereKey($campusId))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Campus $c): array => ['value' => $c->id, 'label' => $c->name])
                ->all(),
            'userOptions' => User::query()
                ->where('role', UserRole::Student)
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->where('campus_id', $campusId))
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(static fn (User $u): array => ['value' => $u->id, 'label' => "{$u->name} ({$u->email})"])
                ->all(),
        ];
    }

    protected function showExtraProps(): array {
        $id = (int) request()->route('student');
        $student = $this->baseQuery()
            ->with([
                'user',
                'campus',
                'scholarshipRecipients.scholarship',
                'academicRecords.academicPeriod',
                'academicRecords.integrationSource',
                'contributionActivities.category',
                'internshipAssignments.program.partner',
                'internshipAssignments.pic',
                'performanceSummaries.evaluationPeriod',
            ])
            ->findOrFail($id);

        return [
            ...$this->extraProps(),
            'detail' => [
                'scholarships' => $student->scholarshipRecipients->map(static fn ($r): array => [
                    'id' => $r->id,
                    'scholarship' => $r->scholarship !== null ? $r->scholarship->name : '—',
                    'started_at' => $r->started_at->toDateString(),
                    'ended_at' => $r->ended_at?->toDateString(),
                    'status' => $r->status->label(),
                    'color' => $r->status->color(),
                ])->all(),
                'academicRecords' => $student->academicRecords
                    ->where('is_current', true)
                    ->map(static fn ($rec): array => [
                        'id' => $rec->id,
                        'period' => $rec->academicPeriod !== null ? $rec->academicPeriod->name : '—',
                        'ips' => (string) $rec->ips,
                        'ipk' => (string) $rec->ipk,
                        'semester_credits' => $rec->semester_credits,
                        'total_credits' => $rec->total_credits,
                        'status' => $rec->academic_status->label(),
                        'source' => $rec->integrationSource->name,
                        'synced_at' => DateTimeFormat::display($rec->synced_at),
                    ])->values()->all(),
                'contributions' => $student->contributionActivities->map(static fn ($act): array => [
                    'id' => $act->id,
                    'title' => $act->title,
                    'category' => $act->category !== null ? $act->category->name : '—',
                    'activity_date' => $act->activity_date->toDateString(),
                    'status' => $act->status->label(),
                    'color' => $act->status->color(),
                ])->all(),
                'internships' => $student->internshipAssignments->map(static fn ($a): array => [
                    'id' => $a->id,
                    'partner' => $a->program !== null && $a->program->partner !== null ? $a->program->partner->name : '—',
                    'program' => $a->program !== null ? $a->program->name : '—',
                    'pic' => $a->pic !== null ? $a->pic->name : '—',
                    'status' => $a->status->label(),
                    'color' => $a->status->color(),
                ])->all(),
                'summaries' => $student->performanceSummaries->map(static fn ($s): array => [
                    'id' => $s->id,
                    'period' => $s->evaluationPeriod !== null ? $s->evaluationPeriod->name : '—',
                    'total_score' => $s->total_score !== null ? (string) $s->total_score : 'Pending',
                    'compliance' => $s->compliance_status->label(),
                    'color' => $s->compliance_status->color(),
                    'is_finalized' => $s->is_finalized,
                ])->all(),
            ],
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id', Rule::unique('students', 'user_id')->ignore($id)],
            'campus_id' => ['required', 'integer', 'exists:campuses,id'],
            'nim' => ['required', 'string', 'max:40', Rule::unique('students', 'nim')->ignore($id)],
            'study_program' => ['required', 'string', 'max:120'],
            'entry_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', Rule::enum(StudentStatus::class)],
        ];
    }

    protected function mutateData(array $data, ?int $id = null): array {
        /** @var User|null $actor */
        $actor = Auth::user();
        if ($actor !== null && $actor->campus_id !== null) {
            $data['campus_id'] = $actor->campus_id;
        }

        return $data;
    }

    protected function afterStore(Model $model): void {
        /** @var Student $model */
        AuditLogger::record('student.created', "Mendaftarkan awardee NIM {$model->nim}.", $model);
    }

    protected function afterUpdate(Model $model, array $original): void {
        /** @var Student $model */
        AuditLogger::record('student.updated', "Memperbarui data awardee NIM {$model->nim}.", $model);
    }
}
