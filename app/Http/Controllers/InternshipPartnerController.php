<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\InternshipPartner;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Internship partners: managed by Kepala Kampus (Admin), read-only for Tim Beasiswa & Tim Akademik.
 *
 * @extends ResourceController<InternshipPartner>
 */
class InternshipPartnerController extends ResourceController {
    protected function modelClass(): string {
        return InternshipPartner::class;
    }

    protected function page(): string {
        return 'internship-partners/Index';
    }

    protected function singularLabel(): string {
        return 'Mitra Magang';
    }

    protected function searchableColumns(): array {
        return ['name', 'partner_pic_name', 'contact_email'];
    }

    protected function defaultOrderColumn(): string {
        return 'name';
    }

    protected function transformRow(Model $model): array {
        /** @var InternshipPartner $model */
        $data = $model->toArray();
        $data['status_label'] = $model->is_active ? 'Aktif' : 'Nonaktif';
        $data['status_color'] = $model->is_active ? 'green' : 'slate';

        return $data;
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        return [
            'canManage' => $actor?->isSuperAdmin() ?? false,
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'partner_pic_name' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ];
    }

    protected function mutateData(array $data, ?int $id = null): array {
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return $data;
    }
}
