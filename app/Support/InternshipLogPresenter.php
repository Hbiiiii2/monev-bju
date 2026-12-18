<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\InternshipLog;
use App\Services\Evidence\EvidenceAttachmentService;

final class InternshipLogPresenter {
    /**
     * Present an internship log row with display-timezone formatted dates and edit inputs.
     *
     * @return array<string, mixed>
     */
    public static function toArray(InternshipLog $model): array {
        $data = $model->toArray();
        $student = $model->assignment?->student;
        $data['student_nim'] = $student !== null ? $student->nim : '—';
        $data['student_name'] = $student !== null && $student->user !== null ? $student->user->name : '—';
        $data['partner_name'] = $model->assignment !== null && $model->assignment->program !== null && $model->assignment->program->partner !== null
            ? $model->assignment->program->partner->name
            : '—';
        $data['program_name'] = $model->assignment !== null && $model->assignment->program !== null ? $model->assignment->program->name : '—';
        $data['pic_name'] = $model->assignment !== null && $model->assignment->pic !== null ? $model->assignment->pic->name : '—';
        $data['started_at_input'] = $model->started_at !== null
            ? DateTimeFormat::toInput($model->started_at)
            : ($model->activity_date->format('Y-m-d') . 'T09:00');
        $data['started_at_display'] = $model->started_at !== null
            ? DateTimeFormat::display($model->started_at)
            : DateTimeFormat::displayDate($model->activity_date);
        $data['ended_at_input'] = $model->ended_at !== null
            ? DateTimeFormat::toInput($model->ended_at)
            : null;
        $data['ended_at_display'] = $model->ended_at !== null ? DateTimeFormat::display($model->ended_at) : null;
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();
        $data['reviewer_name'] = $model->reviewer !== null ? $model->reviewer->name : '—';
        $data['attachments'] = EvidenceAttachmentService::serializeCollection($model->attachments);
        $data['has_evidence_file'] = $model->attachments->isNotEmpty();
        $data['can_edit_row'] = $model->assignment !== null
            && $model->assignment->isWithinSubmissionWindow();

        return $data;
    }
}
