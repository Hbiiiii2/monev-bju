<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Campus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<Campus>
 */
class CampusController extends ResourceController {
    protected function modelClass(): string {
        return Campus::class;
    }

    protected function page(): string {
        return 'campuses/Index';
    }

    protected function singularLabel(): string {
        return 'Kampus';
    }

    protected function searchableColumns(): array {
        return ['code', 'name', 'address'];
    }

    protected function defaultOrderColumn(): string {
        return 'name';
    }

    protected function transformRow(Model $model): array {
        /** @var Campus $model */
        $data = $model->toArray();
        $data['status_label'] = $model->is_active ? 'Aktif' : 'Nonaktif';
        $data['status_color'] = $model->is_active ? 'green' : 'slate';

        return $data;
    }

    protected function rules(?int $id = null): array {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('campuses', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    protected function mutateData(array $data, ?int $id = null): array {
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return $data;
    }
}
