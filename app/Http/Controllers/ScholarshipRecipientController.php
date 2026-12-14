<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RecipientStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\ScholarshipStatusHistory;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<ScholarshipRecipient>
 */
class ScholarshipRecipientController extends ResourceController {
    protected function modelClass(): string {
        return ScholarshipRecipient::class;
    }

    protected function page(): string {
        return 'scholarship-recipients/Index';
    }

    protected function singularLabel(): string {
        return 'Penerima Beasiswa';
    }

    protected function searchableColumns(): array {
        return ['notes', 'student.nim', 'student.user.name', 'scholarship.name', 'scholarship.code'];
    }

    protected function defaultOrderColumn(): string {
        return 'started_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return ['student.user', 'scholarship'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();

        if ($actor !== null) {
            $query->whereHas('student', static fn (Builder $q): Builder => $q->forUser($actor));
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var ScholarshipRecipient $model */
        $data = $model->toArray();
        $data['student_name'] = $model->student !== null && $model->student->user !== null ? $model->student->user->name : '—';
        $data['student_nim'] = $model->student !== null ? $model->student->nim : '—';
        $data['scholarship_name'] = $model->scholarship !== null ? $model->scholarship->name : '—';
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();

        return $data;
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => RecipientStatus::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();
        $studentQuery = Student::query()->with('user')->orderBy('nim');
        if ($actor instanceof User) {
            $studentQuery->forUser($actor);
        }

        return [
            'studentOptions' => $studentQuery
                ->get()
                ->map(static fn (Student $s): array => [
                    'value' => $s->id,
                    'label' => $s->nim . ' — ' . ($s->user !== null ? $s->user->name : 'Mahasiswa'),
                ])
                ->all(),
            'scholarshipOptions' => Scholarship::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Scholarship $s): array => ['value' => $s->id, 'label' => $s->name])
                ->all(),
            'statusOptions' => RecipientStatus::options(),
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'scholarship_id' => ['required', 'integer', 'exists:scholarships,id'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['required', Rule::enum(RecipientStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function afterStore(Model $model): void {
        /** @var ScholarshipRecipient $model */
        ScholarshipStatusHistory::create([
            'scholarship_recipient_id' => $model->id,
            'from_status' => null,
            'to_status' => $model->status,
            'reason' => $model->notes ?? 'Penetapan awal penerima beasiswa.',
            'effective_date' => $model->started_at->toDateString(),
            'actor_id' => Auth::id(),
        ]);
    }

    protected function afterUpdate(Model $model, array $original): void {
        /** @var ScholarshipRecipient $model */
        $prevStatusRaw = isset($original['status']) ? (string) $original['status'] : null;
        if ($prevStatusRaw !== null && $prevStatusRaw !== $model->status->value) {
            ScholarshipStatusHistory::create([
                'scholarship_recipient_id' => $model->id,
                'from_status' => RecipientStatus::tryFrom($prevStatusRaw),
                'to_status' => $model->status,
                'reason' => $model->notes ?? 'Perubahan status penerima beasiswa.',
                'effective_date' => now()->toDateString(),
                'actor_id' => Auth::id(),
            ]);
        }
    }
}
