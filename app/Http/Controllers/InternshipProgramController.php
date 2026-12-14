<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InternshipProgramStatus;
use App\Models\EvaluationPeriod;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * @extends ResourceController<InternshipProgram>
 */
class InternshipProgramController extends ResourceController {
    protected function modelClass(): string {
        return InternshipProgram::class;
    }

    protected function page(): string {
        return 'internship-programs/Index';
    }

    protected function singularLabel(): string {
        return 'Program Magang';
    }

    protected function searchableColumns(): array {
        return ['name', 'description', 'partner.name', 'evaluationPeriod.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'starts_at';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function eagerLoad(): array {
        return ['partner', 'evaluationPeriod'];
    }

    protected function transformRow(Model $model): array {
        /** @var InternshipProgram $model */
        $data = $model->toArray();
        $data['partner_name'] = $model->partner !== null ? $model->partner->name : '—';
        $data['period_name'] = $model->evaluationPeriod !== null ? $model->evaluationPeriod->name : '—';
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();

        return $data;
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => InternshipProgramStatus::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        return [
            'canManage' => $actor?->isSuperAdmin() ?? false,
            'partnerOptions' => InternshipPartner::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (InternshipPartner $p): array => ['value' => $p->id, 'label' => $p->name])
                ->all(),
            'periodOptions' => EvaluationPeriod::query()
                ->orderByDesc('starts_at')
                ->get(['id', 'name'])
                ->map(static fn (EvaluationPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                ->all(),
            'statusOptions' => InternshipProgramStatus::options(),
        ];
    }

    protected function rules(?int $id = null): array {
        return [
            'internship_partner_id' => ['required', 'integer', 'exists:internship_partners,id'],
            'evaluation_period_id' => ['nullable', 'integer', 'exists:evaluation_periods,id'],
            'name' => ['required', 'string', 'max:160'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::enum(InternshipProgramStatus::class)],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
