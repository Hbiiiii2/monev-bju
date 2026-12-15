<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\InternshipTransferStatus;
use App\Enums\UserRole;
use App\Models\ApprovalReview;
use App\Models\EvidenceAttachment;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\InternshipProgram;
use App\Models\InternshipTransfer;
use App\Models\Student;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Evidence\EvidenceAttachmentService;
use App\Services\Navigation\NavigationCountsService;
use App\Support\DateTimeFormat;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

use function array_filter;
use function array_map;
use function array_unique;
use function array_values;
use function count;
use function in_array;
use function is_array;
use function trim;

/**
 * Internship logbooks with unified activity schema:
 * - Mahasiswa: create/edit/delete (draft/revision_required) & submit for own placement.
 * - Mentor Magang: view assigned students' logs & approve/request revision/reject.
 * - Kepala Kampus: strictly read-only within campus scope.
 *
 * @extends ResourceController<InternshipLog>
 */
class InternshipLogController extends ResourceController {
    public function __construct(
        private readonly EvidenceAttachmentService $attachmentService,
    ) {}

    protected function modelClass(): string {
        return InternshipLog::class;
    }

    protected function page(): string {
        return 'internship-logs/Index';
    }

    protected function showPage(): ?string {
        return 'internship-logs/Show';
    }

    protected function singularLabel(): string {
        return 'Logbook Magang';
    }

    protected function searchableColumns(): array {
        return ['title', 'work_description', 'assignment.student.nim', 'assignment.student.user.name', 'assignment.program.partner.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'activity_date';
    }

    protected function defaultOrderDirection(): string {
        return 'desc';
    }

    protected function usesSoftDeletes(): bool {
        return false;
    }

    protected function eagerLoad(): array {
        return ['assignment.student.user', 'assignment.program.partner', 'assignment.pic', 'assignment.evaluationPeriod', 'reviewer', 'attachments'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if($actor !== null && ($actor->isOrganizationChair() || $actor->isCampusHead()), 403);

        if ($actor !== null) {
            $query->forUser($actor);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var InternshipLog $model */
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
            ? $model->started_at->format('Y-m-d\TH:i')
            : ($model->activity_date->format('Y-m-d') . 'T09:00');
        $data['started_at_display'] = $model->started_at !== null
            ? DateTimeFormat::display($model->started_at)
            : DateTimeFormat::displayDate($model->activity_date);
        $data['ended_at_input'] = $model->ended_at?->format('Y-m-d\TH:i');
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

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => ApprovalStatus::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        $isStudent = $actor !== null && $actor->isStudent();
        $assignmentOptions = [];
        $activePlacements = [];
        $programOptions = [];
        $canCreate = false;
        $submissionWindowNotice = null;
        if ($actor !== null && $actor->isStudent()) {
            $studentAssignments = InternshipAssignment::query()
                ->with([
                    'program.partner.mentors',
                    'pic',
                    'evaluationPeriod',
                    'activeMentorMember.user',
                    'transfers.fromProgram.partner',
                    'transfers.toProgram.partner',
                    'transfers.fromMentor',
                    'transfers.toMentor',
                ])
                ->whereHas('student', static fn (Builder $q): Builder => $q->where('user_id', $actor->id))
                ->orderByDesc('starts_at')
                ->get();

            $eligibleAssignments = $studentAssignments->filter(
                static fn (InternshipAssignment $a): bool => $a->isWithinSubmissionWindow(),
            );

            $assignmentOptions = $eligibleAssignments
                ->map(static fn (InternshipAssignment $a): array => [
                    'value' => $a->id,
                    'label' => ($a->program !== null && $a->program->partner !== null ? $a->program->partner->name : 'Mitra')
                        . ' — '
                        . ($a->program !== null ? $a->program->name : 'Program'),
                ])
                ->values()
                ->all();

            $canCreate = $eligibleAssignments->isNotEmpty();
            if (!$canCreate) {
                $firstAssignment = $studentAssignments->first();
                $submissionWindowNotice = $firstAssignment instanceof InternshipAssignment
                    ? ($firstAssignment->submissionWindowMessage() ?? 'Periode pengisian logbook magang tidak sedang dibuka.')
                    : 'Anda belum memiliki penempatan magang aktif dalam periode pengisian.';
            }

            $activePlacements = $studentAssignments
                ->map(static function (InternshipAssignment $a): array {
                    $pendingTransfer = $a->transfers->firstWhere('status', InternshipTransferStatus::Pending);

                    return [
                        'id' => $a->id,
                        'program_id' => $a->internship_program_id,
                        'program_name' => $a->program !== null ? $a->program->name : '—',
                        'partner_name' => $a->program !== null && $a->program->partner !== null
                            ? $a->program->partner->name
                            : '—',
                        'pic_name' => $a->pic !== null ? $a->pic->name : '—',
                        'mentor_name' => (static function () use ($a): string {
                            if ($a->activeMentorMember !== null && $a->activeMentorMember->user !== null) {
                                return $a->activeMentorMember->user->name;
                            }

                            $unitMentors = $a->program !== null && $a->program->partner !== null
                                ? $a->program->partner->mentors
                                    ->where('is_active', true)
                                    ->pluck('name')
                                    ->implode(', ')
                                : '';

                            if ($unitMentors !== '') {
                                return $unitMentors;
                            }

                            return $a->pic !== null ? $a->pic->name : '—';
                        })(),
                        'starts_at_display' => DateTimeFormat::displayDate($a->starts_at),
                        'ends_at_display' => DateTimeFormat::displayDate($a->ends_at),
                        'status_label' => $a->status->label(),
                        'status_color' => $a->status->color(),
                        'pending_transfer' => $pendingTransfer instanceof InternshipTransfer ? [
                            'id' => $pendingTransfer->id,
                            'to_program_name' => $pendingTransfer->toProgram !== null
                                ? $pendingTransfer->toProgram->name
                                    . ($pendingTransfer->toProgram->partner !== null ? " ({$pendingTransfer->toProgram->partner->name})" : '')
                                : '—',
                            'effective_date_display' => DateTimeFormat::displayDate($pendingTransfer->effective_date),
                            'reason' => $pendingTransfer->reason,
                        ] : null,
                        'recent_transfers' => $a->transfers->take(5)->map(static fn (InternshipTransfer $t): array => [
                            'id' => $t->id,
                            'from_program_name' => $t->fromProgram !== null ? $t->fromProgram->name : '—',
                            'to_program_name' => $t->toProgram !== null ? $t->toProgram->name : '—',
                            'effective_date_display' => DateTimeFormat::displayDate($t->effective_date),
                            'status' => $t->status->value,
                            'status_label' => $t->status->label(),
                            'status_color' => $t->status->color(),
                            'decision_notes' => $t->decision_notes,
                        ])->values()->all(),
                    ];
                })
                ->values()
                ->all();

            $programOptions = InternshipProgram::query()
                ->with('partner')
                ->orderByDesc('starts_at')
                ->get(['id', 'internship_partner_id', 'name'])
                ->map(static fn (InternshipProgram $p): array => [
                    'value' => $p->id,
                    'label' => $p->name . ($p->partner !== null ? " — {$p->partner->name}" : ''),
                ])
                ->all();
        }

        return [
            'isStudent' => $isStudent,
            'canCreate' => $canCreate,
            'submissionWindowNotice' => $submissionWindowNotice,
            'canReview' => $actor !== null && $actor->isInternshipPic(),
            'assignmentOptions' => $assignmentOptions,
            'activePlacements' => $activePlacements,
            'programOptions' => $programOptions,
        ];
    }

    protected function showExtraProps(): array {
        $id = (int) request()->route('internship_log');
        $log = $this->baseQuery()->with(['reviews.reviewer', 'attachments'])->findOrFail($id);

        return [
            ...$this->extraProps(),
            'attachments' => EvidenceAttachmentService::serializeCollection($log->attachments),
            'started_at_display' => $log->started_at !== null
                ? DateTimeFormat::display($log->started_at)
                : DateTimeFormat::displayDate($log->activity_date),
            'ended_at_display' => $log->ended_at !== null ? DateTimeFormat::display($log->ended_at) : null,
            'reviews' => $log->reviews->map(static fn (ApprovalReview $r): array => [
                'id' => $r->id,
                'reviewer' => $r->reviewer !== null ? $r->reviewer->name : '—',
                'from_status' => $r->from_status->label(),
                'to_status' => $r->to_status->label(),
                'to_color' => $r->to_status->color(),
                'notes' => $r->notes,
                'created_at' => $r->created_at !== null ? DateTimeFormat::display($r->created_at) : '—',
            ])->all(),
        ];
    }

    protected function rules(?int $id = null): array {
        return $this->validationRules();
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(bool $isAutoDraft = false): array {
        return [
            'internship_assignment_id' => ['required', 'integer', 'exists:internship_assignments,id'],
            'activity_date' => ['nullable', 'date'],
            'started_at' => $isAutoDraft ? ['nullable', 'date'] : ['required_without:activity_date', 'nullable', 'date'],
            'ended_at' => $isAutoDraft ? ['nullable', 'date', 'after_or_equal:started_at'] : ['required_without:activity_date', 'nullable', 'date', 'after_or_equal:started_at'],
            'title' => $isAutoDraft ? ['nullable', 'string', 'max:200'] : ['required', 'string', 'max:200'],
            'work_description' => $isAutoDraft ? ['nullable', 'string', 'max:3000'] : ['required', 'string', 'max:3000'],
            'evidence_url' => ['nullable', 'url', 'max:500'],
            'evidence_file_path' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'removed_attachment_ids' => ['nullable', 'array'],
            'removed_attachment_ids.*' => ['integer'],
            'submit_now' => ['boolean'],
            'auto_draft' => ['boolean'],
        ];
    }

    public function store(Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        $student = Student::query()->where('user_id', $actor->id)->firstOrFail();
        $isAutoDraft = !$request->boolean('submit_now') && $request->boolean('auto_draft');
        $validated = $request->validate($this->validationRules($isAutoDraft));

        $assignment = InternshipAssignment::query()
            ->with(['evaluationPeriod', 'student'])
            ->whereKey((int) $validated['internship_assignment_id'])
            ->where('student_id', $student->id)
            ->first();

        abort_unless($assignment instanceof InternshipAssignment, 403, 'Penempatan magang bukan milik Anda.');
        InternshipAssignment::assertAcceptsSubmissions($assignment);

        $normalized = $this->normalizeSchedulePayload($validated, $isAutoDraft);
        $data = $this->mutateData($normalized);
        unset($data['evidence_file_path'], $data['auto_draft']);

        if ($isAutoDraft) {
            if (trim((string) ($data['title'] ?? '')) === '') {
                $data['title'] = 'Draft Logbook';
            }
            $data['work_description'] = (string) ($data['work_description'] ?? '');
        }

        $submitNow = (bool) ($validated['submit_now'] ?? false);
        $data['status'] = $submitNow ? ApprovalStatus::Submitted : ApprovalStatus::Draft;
        $data['submitted_at'] = $submitNow ? now() : null;

        $uploadedAttachments = $this->extractUploadedFiles($request);
        if ($request->hasFile('evidence_file_path')) {
            $legacyFile = $request->file('evidence_file_path');
            if ($legacyFile instanceof UploadedFile) {
                $uploadedAttachments[] = $legacyFile;
            }
        }

        $log = DB::transaction(function () use ($data, $submitNow, $actor, $uploadedAttachments): InternshipLog {
            /** @var InternshipLog $created */
            $created = InternshipLog::create($data);

            $this->attachmentService->storeMany($created, $uploadedAttachments, 'evidences/internship-logs');

            if ($submitNow) {
                $created->reviews()->create([
                    'reviewer_id' => $actor->id,
                    'from_status' => ApprovalStatus::Draft,
                    'to_status' => ApprovalStatus::Submitted,
                    'notes' => 'Pengajuan awal logbook magang.',
                ]);
            }

            return $created;
        });

        if ($submitNow) {
            $this->notifySubmission($log, $assignment, $actor);
        }

        NavigationCountsService::forgetForUser($actor->id);
        $toastMessage = $isAutoDraft ? 'Disimpan otomatis sebagai draft.' : 'Logbook magang disimpan.';
        Inertia::flash('toast', ['type' => 'success', 'message' => $toastMessage]);

        return back();
    }

    public function update(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        /** @var InternshipLog $log */
        $log = $this->baseQuery()->with(['assignment.evaluationPeriod', 'assignment.student'])->findOrFail($id);

        if (!in_array($log->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired, ApprovalStatus::Submitted], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hanya logbook berstatus Draft, Perlu Revisi, atau Menunggu Review yang dapat diubah.',
            ]);
        }

        InternshipAssignment::assertAcceptsSubmissions($log->assignment);

        $isAutoDraft = !$request->boolean('submit_now') && $request->boolean('auto_draft');
        $validated = $request->validate($this->validationRules($isAutoDraft));
        $student = Student::query()->where('user_id', $actor->id)->firstOrFail();
        $assignment = InternshipAssignment::query()
            ->with(['evaluationPeriod', 'student'])
            ->whereKey((int) $validated['internship_assignment_id'])
            ->where('student_id', $student->id)
            ->first();

        abort_unless($assignment instanceof InternshipAssignment, 403, 'Penempatan magang bukan milik Anda.');
        InternshipAssignment::assertAcceptsSubmissions($assignment);

        $normalized = $this->normalizeSchedulePayload($validated, $isAutoDraft);
        $data = $this->mutateData($normalized, (int) $id);
        unset($data['evidence_file_path'], $data['auto_draft']);

        if ($isAutoDraft) {
            if (trim((string) ($data['title'] ?? '')) === '') {
                $data['title'] = 'Draft Logbook';
            }
            $data['work_description'] = (string) ($data['work_description'] ?? '');
        }

        $previousStatus = $log->status;
        $submitNow = (bool) ($validated['submit_now'] ?? false);
        if ($submitNow) {
            $data['status'] = ApprovalStatus::Submitted;
            $data['submitted_at'] = $log->submitted_at ?? now();
        } elseif ($previousStatus === ApprovalStatus::Submitted) {
            $data['status'] = ApprovalStatus::Draft;
            $data['submitted_at'] = null;
        }

        $uploadedAttachments = $this->extractUploadedFiles($request);
        if ($request->hasFile('evidence_file_path')) {
            $legacyFile = $request->file('evidence_file_path');
            if ($legacyFile instanceof UploadedFile) {
                $uploadedAttachments[] = $legacyFile;
            }
        }
        /** @var list<int> $removedAttachmentIds */
        $removedAttachmentIds = array_values(array_map(
            static fn (mixed $v): int => (int) $v,
            is_array($validated['removed_attachment_ids'] ?? null) ? $validated['removed_attachment_ids'] : [],
        ));

        DB::transaction(function () use ($log, $data, $submitNow, $previousStatus, $actor, $uploadedAttachments, $removedAttachmentIds): void {
            $log->update($data);

            $this->attachmentService->deleteByIds($log, $removedAttachmentIds);
            $this->attachmentService->storeMany($log, $uploadedAttachments, 'evidences/internship-logs');

            if ($submitNow && $previousStatus !== ApprovalStatus::Submitted) {
                $log->reviews()->create([
                    'reviewer_id' => $actor->id,
                    'from_status' => $previousStatus,
                    'to_status' => ApprovalStatus::Submitted,
                    'notes' => 'Dikirim ulang untuk review Mentor Magang.',
                ]);
            }
        });

        if ($submitNow && $previousStatus !== ApprovalStatus::Submitted) {
            $this->notifySubmission($log, $assignment, $actor);
        }

        NavigationCountsService::forgetForUser($actor->id);
        $toastMessage = $isAutoDraft ? 'Disimpan otomatis sebagai draft.' : 'Logbook magang diperbarui.';
        Inertia::flash('toast', ['type' => 'success', 'message' => $toastMessage]);

        return back();
    }

    public function destroy(string $id, Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        /** @var InternshipLog $log */
        $log = $this->baseQuery()->with(['assignment.evaluationPeriod', 'assignment.student', 'attachments'])->findOrFail($id);

        if (!in_array($log->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired, ApprovalStatus::Submitted], true)) {
            throw ValidationException::withMessages([
                'status' => 'Logbook yang sudah disetujui atau ditolak tidak dapat dihapus.',
            ]);
        }

        InternshipAssignment::assertAcceptsSubmissions($log->assignment);
        $this->deleteLogWithAttachments($log);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logbook magang dihapus.']);

        return back();
    }

    public function bulkDestroy(Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        /** @var list<int> $ids */
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $logs = $this->baseQuery()
            ->with(['assignment.evaluationPeriod', 'assignment.student', 'attachments'])
            ->whereIn('id', $ids)
            ->get();

        abort_if(
            $logs->count() !== count($ids),
            403,
            'Anda tidak berwenang menghapus satu atau lebih logbook yang dipilih.',
        );

        foreach ($logs as $log) {
            /** @var InternshipLog $log */
            if (!in_array($log->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired, ApprovalStatus::Submitted], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Logbook yang sudah disetujui atau ditolak tidak dapat dihapus.',
                ]);
            }

            InternshipAssignment::assertAcceptsSubmissions($log->assignment);
        }

        DB::transaction(function () use ($logs): void {
            foreach ($logs as $log) {
                /** @var InternshipLog $log */
                $this->deleteLogWithAttachments($log);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => count($ids) . ' logbook magang dihapus.']);

        return back();
    }

    public function submit(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        /** @var InternshipLog $log */
        $log = $this->baseQuery()->with(['assignment.evaluationPeriod', 'assignment.student'])->findOrFail($id);

        if (!in_array($log->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired], true)) {
            throw ValidationException::withMessages([
                'status' => 'Logbook ini tidak dapat dikirim pada status saat ini.',
            ]);
        }

        InternshipAssignment::assertAcceptsSubmissions($log->assignment);

        $previousStatus = $log->status;
        DB::transaction(static function () use ($log, $previousStatus, $actor): void {
            $log->update([
                'status' => ApprovalStatus::Submitted,
                'submitted_at' => now(),
            ]);

            $log->reviews()->create([
                'reviewer_id' => $actor->id,
                'from_status' => $previousStatus,
                'to_status' => ApprovalStatus::Submitted,
                'notes' => 'Dikirim oleh mahasiswa untuk validasi Mentor Magang.',
            ]);
        });

        /** @var InternshipAssignment $assignment */
        $assignment = $log->assignment;
        $this->notifySubmission($log, $assignment, $actor);

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logbook dikirim ke Mentor Magang.']);

        return back();
    }

    public function review(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->isInternshipPic(),
            403,
            'Hanya Mentor Magang yang berwenang memvalidasi logbook.',
        );

        /** @var InternshipLog $log */
        $log = $this->baseQuery()->with(['assignment.student.user'])->findOrFail($id);

        abort_unless(
            $log->assignment !== null && $log->assignment->hasAssignedReviewer($actor),
            403,
            'Anda bukan Mentor Magang penanggung jawab penempatan ini.',
        );

        $validated = $request->validate([
            'decision' => ['required', Rule::in([
                ApprovalStatus::Approved->value,
                ApprovalStatus::RevisionRequired->value,
                ApprovalStatus::Rejected->value,
            ])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $newStatus = ApprovalStatus::from($validated['decision']);
        $notes = $validated['notes'] ?? null;

        if (in_array($newStatus, [ApprovalStatus::RevisionRequired, ApprovalStatus::Rejected], true) && trim((string) $notes) === '') {
            throw ValidationException::withMessages([
                'notes' => 'Catatan wajib diisi saat meminta revisi atau menolak logbook.',
            ]);
        }

        if ($log->status !== ApprovalStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => 'Hanya logbook berstatus Menunggu Review yang dapat divalidasi.',
            ]);
        }

        $previousStatus = $log->status;
        DB::transaction(static function () use ($log, $previousStatus, $newStatus, $notes, $actor): void {
            $log->update([
                'status' => $newStatus,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'reviewer_notes' => $notes,
            ]);

            $log->reviews()->create([
                'reviewer_id' => $actor->id,
                'from_status' => $previousStatus,
                'to_status' => $newStatus,
                'notes' => $notes,
            ]);
        });

        AuditLogger::record(
            'internship_log.reviewed',
            "Review logbook '$log->title' -> {$newStatus->label()}.",
            $log,
            $actor,
            ['from' => $previousStatus->value, 'to' => $newStatus->value],
        );

        $studentUser = $log->assignment->student?->user;
        if ($studentUser instanceof User) {
            $studentUser->notify(new MonevNotification(
                "Logbook Magang {$newStatus->label()}",
                "Logbook '$log->title' telah direview Mentor dengan status {$newStatus->label()}.",
                $newStatus === ApprovalStatus::Approved ? 'success' : 'warning',
                "/internship-logs/$log->id",
            ));
            NavigationCountsService::forgetForUser($studentUser->id);
        }

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Logbook ditandai {$newStatus->label()}."]);

        return back();
    }

    /**
     * Normalize start/end timestamps while preserving `activity_date` compatibility for legacy/test payloads.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function normalizeSchedulePayload(array $validated, bool $isAutoDraft = false): array {
        $startedAtRaw = $validated['started_at'] ?? null;
        $activityDateRaw = $validated['activity_date'] ?? null;

        if ($startedAtRaw === null && $activityDateRaw === null) {
            if ($isAutoDraft) {
                $validated['started_at'] = null;
                $validated['activity_date'] = now()->toDateString();

                return $validated;
            }

            throw ValidationException::withMessages([
                'started_at' => 'Waktu mulai kegiatan wajib diisi.',
            ]);
        }

        $startedAt = $startedAtRaw !== null
            ? Carbon::parse((string) $startedAtRaw)
            : Carbon::parse((string) $activityDateRaw)->setTime(9, 0);

        $validated['started_at'] = $startedAt;
        $validated['activity_date'] = $startedAt->toDateString();

        if (($validated['ended_at'] ?? null) !== null) {
            $validated['ended_at'] = Carbon::parse((string) $validated['ended_at']);
        }

        return $validated;
    }

    /**
     * @return array<int, UploadedFile>
     */
    private function extractUploadedFiles(Request $request): array {
        $files = $request->file('attachments');
        if (!is_array($files)) {
            return [];
        }

        return array_values($files);
    }

    private function notifySubmission(InternshipLog $log, InternshipAssignment $assignment, User $actor): void {
        AuditLogger::record('internship_log.submitted', "Logbook '$log->title' dikirim.", $log, $actor);

        $actor->notify(new MonevNotification(
            'Logbook Magang Terkirim',
            "Logbook '$log->title' berhasil dikirim dan menunggu review Mentor Magang.",
            'info',
            "/internship-logs/$log->id",
        ));

        $assignment->loadMissing('program');
        $partnerId = $assignment->program?->internship_partner_id;
        $unitMentorIds = $partnerId !== null
            ? User::query()
                ->where('role', UserRole::InternshipPic)
                ->where('is_active', true)
                ->where('internship_partner_id', $partnerId)
                ->pluck('id')
                ->all()
            : [];

        $mentorIds = $assignment->members()
            ->active()
            ->mentors()
            ->pluck('user_id')
            ->all();

        $recipientIds = array_values(array_unique(array_filter([
            $assignment->pic_user_id,
            ...$mentorIds,
            ...$unitMentorIds,
        ])));

        if ($recipientIds !== []) {
            $reviewers = User::query()
                ->whereIn('id', $recipientIds)
                ->where('role', UserRole::InternshipPic)
                ->where('is_active', true)
                ->get();
            foreach ($reviewers as $reviewer) {
                $reviewer->notify(new MonevNotification(
                    'Antrean Review Logbook Baru',
                    "$actor->name mengirim logbook '$log->title'.",
                    'info',
                    "/internship-logs/$log->id",
                ));
                NavigationCountsService::forgetForUser($reviewer->id);
            }
        }
    }

    private function deleteLogWithAttachments(InternshipLog $log): void {
        $attachmentIds = $log->attachments->map(static fn (EvidenceAttachment $att): int => $att->id)->all();
        $this->attachmentService->deleteByIds($log, array_values($attachmentIds));
        $log->delete();
    }
}
