<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InternshipAssignmentStatus;
use App\Enums\InternshipMemberRole;
use App\Enums\RecipientStatus;
use App\Enums\UserRole;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\InternshipProgram;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Internship placements:
 * - Kepala Kampus (Admin): manage assignments within campus scope
 * - Tim Beasiswa & Tim Akademik: read-only
 * - Mentor Magang & Mahasiswa: forbidden (access Logbook Magang / Evaluasi Bulanan only)
 *
 * @extends ResourceController<InternshipAssignment>
 */
class InternshipAssignmentController extends ResourceController {
    protected function modelClass(): string {
        return InternshipAssignment::class;
    }

    protected function page(): string {
        return 'internship-assignments/Index';
    }

    protected function singularLabel(): string {
        return 'Penempatan Magang';
    }

    protected function searchableColumns(): array {
        return ['notes', 'student.nim', 'student.user.name', 'program.name', 'program.partner.name', 'pic.name', 'activeMentorMember.user.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'starts_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return ['student.user', 'program.partner.mentors', 'pic', 'activeMentorMember.user', 'evaluationPeriod'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if(
            $actor !== null && ($actor->isStudent() || $actor->isInternshipPic() || $actor->isCampusHead()),
            403,
            'Pengelolaan penempatan magang dilakukan oleh Super Admin.',
        );

        if ($actor !== null) {
            $query->forUser($actor);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var InternshipAssignment $model */
        $data = $model->toArray();
        $data['student_nim'] = $model->student !== null ? $model->student->nim : '—';
        $data['student_name'] = $model->student !== null && $model->student->user !== null ? $model->student->user->name : '—';
        $data['partner_name'] = $model->program !== null && $model->program->partner !== null
            ? $model->program->partner->name
            : '—';
        $data['program_name'] = $model->program !== null ? $model->program->name : '—';
        $data['pic_name'] = $model->pic !== null ? $model->pic->name : '—';
        $data['mentor_user_id'] = $model->activeMentorMember?->user_id;
        $unitMentors = $model->program !== null && $model->program->partner !== null
            ? $model->program->partner->mentors
                ->where('is_active', true)
                ->pluck('name')
                ->implode(', ')
            : '';
        $data['mentor_name'] = $model->activeMentorMember !== null && $model->activeMentorMember->user !== null
            ? $model->activeMentorMember->user->name
            : ($unitMentors !== '' ? $unitMentors : '—');
        $data['period_name'] = $model->evaluationPeriod !== null ? $model->evaluationPeriod->name : '—';
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();

        return $data;
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => InternshipAssignmentStatus::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();
        $campusId = $actor?->campus_id;

        return [
            'canManage' => $actor?->isSuperAdmin() ?? false,
            'studentOptions' => Student::query()
                ->with(['user', 'scholarshipRecipients.scholarship'])
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->where('campus_id', $campusId))
                ->orderBy('nim')
                ->get()
                ->map(static function (Student $s): array {
                    $activeRecipient = $s->scholarshipRecipients
                        ->sortByDesc('id')
                        ->firstWhere('status', RecipientStatus::Active)
                        ?? $s->scholarshipRecipients->sortByDesc('id')->first();
                    $tierSuffix = $activeRecipient instanceof ScholarshipRecipient && $activeRecipient->scholarship !== null
                        ? " (BJU {$activeRecipient->scholarship->coverage_percentage}%)"
                        : '';

                    return [
                        'value' => $s->id,
                        'label' => $s->nim . ' — ' . ($s->user !== null ? $s->user->name : 'Mahasiswa') . $tierSuffix,
                    ];
                })
                ->all(),
            'programOptions' => InternshipProgram::query()
                ->with('partner')
                ->orderByDesc('starts_at')
                ->get(['id', 'internship_partner_id', 'name'])
                ->map(static fn (InternshipProgram $p): array => [
                    'value' => $p->id,
                    'label' => $p->name . ($p->partner !== null ? " — {$p->partner->name}" : ''),
                ])
                ->all(),
            'periodOptions' => EvaluationPeriod::query()
                ->orderByDesc('starts_at')
                ->get(['id', 'name'])
                ->map(static fn (EvaluationPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                ->all(),
            'mentorOptions' => User::query()
                ->with('internshipPartner')
                ->where('role', UserRole::InternshipPic)
                ->where('is_active', true)
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->where(static function (Builder $inner) use ($campusId): void {
                    $inner->whereNull('campus_id')->orWhere('campus_id', $campusId);
                }))
                ->orderBy('name')
                ->get(['id', 'name', 'internship_partner_id'])
                ->map(static fn (User $u): array => [
                    'value' => $u->id,
                    'label' => $u->internshipPartner !== null
                        ? "$u->name ({$u->internshipPartner->name})"
                        : $u->name,
                ])
                ->all(),
            'statusOptions' => InternshipAssignmentStatus::options(),
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'internship_program_id' => ['required', 'integer', 'exists:internship_programs,id'],
            'evaluation_period_id' => ['nullable', 'integer', 'exists:evaluation_periods,id'],
            'mentor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::enum(InternshipAssignmentStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @throws ValidationException
     */
    protected function mutateData(array $data, ?int $id = null): array {
        /** @var User|null $actor */
        $actor = Auth::user();
        if ($id === null && $actor !== null) {
            $data['pic_user_id'] = $actor->id;
        }

        if (!empty($data['student_id'])) {
            $student = Student::find((int) $data['student_id']);
            if ($actor !== null && $actor->campus_id !== null && $student instanceof Student && $student->campus_id !== $actor->campus_id) {
                abort(403, 'Mahasiswa tersebut berada di luar cakupan kampus Anda.');
            }

            if (empty($data['evaluation_period_id'])) {
                $assigned = $student instanceof Student ? $student->assignedEvaluationPeriod(onlyOpen: true) : null;
                if ($assigned instanceof EvaluationPeriod) {
                    $data['evaluation_period_id'] = $assigned->id;
                } else {
                    throw ValidationException::withMessages([
                        'evaluation_period_id' => 'Periode evaluasi wajib dipilih karena mahasiswa belum memiliki periode evaluasi beasiswa aktif.',
                    ]);
                }
            }
        }

        unset($data['mentor_user_id']);

        return $data;
    }

    protected function afterStore(Model $model): void {
        /** @var InternshipAssignment $model */
        $mentorId = request()->filled('mentor_user_id') ? (int) request()->input('mentor_user_id') : null;
        $this->syncMembers($model, $mentorId);
        AuditLogger::record('internship_assignment.created', "Menetapkan penempatan magang #$model->id.", $model);
    }

    protected function afterUpdate(Model $model, array $original): void {
        /** @var InternshipAssignment $model */
        if (request()->has('mentor_user_id')) {
            $mentorId = request()->filled('mentor_user_id') ? (int) request()->input('mentor_user_id') : null;
            $this->syncMembers($model, $mentorId);
        }
        AuditLogger::record('internship_assignment.updated', "Memperbarui penempatan magang #$model->id.", $model);
    }

    private function syncMembers(InternshipAssignment $assignment, ?int $mentorUserId): void {
        /** @var User|null $actor */
        $actor = Auth::user();

        DB::transaction(static function () use ($assignment, $mentorUserId, $actor): void {
            if ($assignment->pic_user_id > 0) {
                $picUser = User::find($assignment->pic_user_id);
                if ($picUser instanceof User && $picUser->isInternshipPic()) {
                    InternshipAssignmentMember::firstOrCreate(
                        [
                            'internship_assignment_id' => $assignment->id,
                            'user_id' => $assignment->pic_user_id,
                            'member_role' => InternshipMemberRole::Pic,
                            'is_active' => true,
                        ],
                        [
                            'assigned_from' => $assignment->starts_at->toDateString(),
                            'assigned_by' => $actor?->id,
                        ],
                    );
                }
            }

            $currentMentor = $assignment->activeMentorMember()->first();
            if ($currentMentor instanceof InternshipAssignmentMember && $currentMentor->user_id === $mentorUserId) {
                return;
            }

            if ($currentMentor instanceof InternshipAssignmentMember) {
                $currentMentor->update([
                    'is_active' => false,
                    'assigned_until' => now()->toDateString(),
                ]);
            }

            if ($mentorUserId !== null) {
                InternshipAssignmentMember::create([
                    'internship_assignment_id' => $assignment->id,
                    'user_id' => $mentorUserId,
                    'member_role' => InternshipMemberRole::Mentor,
                    'assigned_from' => now()->toDateString(),
                    'is_active' => true,
                    'assigned_by' => $actor?->id,
                ]);
            }
        });
    }
}
