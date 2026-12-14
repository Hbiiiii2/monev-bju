<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only audit trail view. Scoped to campus for Kepala Kampus.
 *
 * @extends ResourceController<ActivityLog>
 */
class ActivityLogController extends ResourceController {
    protected function modelClass(): string {
        return ActivityLog::class;
    }

    protected function page(): string {
        return 'logs/activity/Index';
    }

    protected function singularLabel(): string {
        return 'Audit Log';
    }

    protected function searchableColumns(): array {
        return ['event', 'subject_type', 'description'];
    }

    protected function defaultOrderColumn(): string {
        return 'created_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return ['user', 'campus'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null && $user->campus_id !== null) {
            $query->where(static function (Builder $q) use ($user): void {
                $q->where('campus_id', $user->campus_id)->orWhere('user_id', $user->id);
            });
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var ActivityLog $model */
        $data = $model->toArray();
        $data['user_name'] = $model->user !== null ? $model->user->name : 'Sistem';
        $data['campus_name'] = $model->campus !== null ? $model->campus->name : '—';

        return $data;
    }

    protected function rules(?int $id = null): array {
        return [];
    }
}
