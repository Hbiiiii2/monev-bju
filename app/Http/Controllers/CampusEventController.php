<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CampusEventType;
use App\Models\Campus;
use App\Models\CampusEvent;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\DateTimeFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Campus events catalog (Seminar Kampus, Workshop Kampus, Delegasi Kampus, Lainnya)
 * managed by Kepala Kampus for Mahasiswa Awardee selection on campus contributions.
 *
 * @extends ResourceController<CampusEvent>
 */
class CampusEventController extends ResourceController {
    protected function modelClass(): string {
        return CampusEvent::class;
    }

    protected function page(): string {
        return 'campus-events/Index';
    }

    protected function singularLabel(): string {
        return 'Kegiatan Kampus';
    }

    protected function searchableColumns(): array {
        return ['name', 'location', 'organizer', 'description'];
    }

    protected function defaultOrderColumn(): string {
        return 'started_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return ['campus', 'creator'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();
        if ($actor !== null && $actor->campus_id !== null) {
            $query->forCampus($actor->campus_id);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var CampusEvent $model */
        $data = $model->toArray();
        $data['event_type'] = $model->event_type->value;
        $data['event_type_label'] = $model->event_type->label();
        $data['event_type_color'] = $model->event_type->color();
        $data['campus_name'] = $model->campus !== null ? $model->campus->name : 'Semua Kampus';
        $data['started_at_display'] = DateTimeFormat::display($model->started_at);
        $data['ended_at_display'] = $model->ended_at !== null
            ? DateTimeFormat::display($model->ended_at)
            : '—';
        $data['started_at'] = DateTimeFormat::toInput($model->started_at);
        $data['ended_at'] = $model->ended_at !== null
            ? DateTimeFormat::toInput($model->ended_at)
            : null;
        $data['status_label'] = $model->is_active ? 'Aktif' : 'Nonaktif';
        $data['status_color'] = $model->is_active ? 'green' : 'slate';

        return $data;
    }

    protected function filters(): array {
        return [
            'event_type' => [
                'label' => 'Jenis Kegiatan',
                'options' => CampusEventType::options(),
            ],
            'is_active' => [
                'label' => 'Status',
                'options' => [
                    ['value' => 1, 'label' => 'Aktif'],
                    ['value' => 0, 'label' => 'Nonaktif'],
                ],
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        return [
            'canManage' => $actor !== null && ($actor->isSuperAdmin() || $actor->isCampusHead()),
            'isGlobalHead' => $actor !== null && ($actor->isSuperAdmin() || ($actor->isCampusHead() && $actor->campus_id === null)),
            'campusOptions' => Campus::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Campus $c): array => ['value' => $c->id, 'label' => $c->name])
                ->all(),
            'eventTypeOptions' => CampusEventType::options(),
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],
            'event_type' => ['required', Rule::enum(CampusEventType::class)],
            'name' => ['required', 'string', 'max:200'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'location' => ['required', 'string', 'max:200'],
            'organizer' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['boolean'],
        ];
    }

    protected function mutateData(array $data, ?int $id = null): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        if (!empty($data['started_at'])) {
            $data['started_at'] = DateTimeFormat::fromInput((string) $data['started_at']);
        }
        $data['ended_at'] = !empty($data['ended_at'])
            ? DateTimeFormat::fromInput((string) $data['ended_at'])
            : null;

        if ($actor !== null && $actor->campus_id !== null) {
            $data['campus_id'] = $actor->campus_id;
        } elseif (empty($data['campus_id'])) {
            $data['campus_id'] = null;
        }

        if ($id === null && $actor !== null) {
            $data['created_by'] = $actor->id;
        }

        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return $data;
    }

    protected function afterStore(Model $model): void {
        /** @var CampusEvent $model */
        AuditLogger::record('campus_event.created', "Menambahkan kegiatan kampus: $model->name.", $model);
    }

    protected function afterUpdate(Model $model, array $original): void {
        /** @var CampusEvent $model */
        AuditLogger::record('campus_event.updated', "Memperbarui kegiatan kampus: $model->name.", $model);
    }
}
