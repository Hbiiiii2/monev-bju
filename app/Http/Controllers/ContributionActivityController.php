<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\ChairApprovalStatus;
use App\Enums\ContributionFormType;
use App\Enums\RecipientStatus;
use App\Enums\SocialMediaPlatform;
use App\Enums\UserRole;
use App\Models\AchievementLevel;
use App\Models\AchievementType;
use App\Models\ApprovalReview;
use App\Models\CampusEvent;
use App\Models\ContributionAchievement;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\EvidenceAttachment;
use App\Models\Organization;
use App\Models\OrganizationPortfolioEvent;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Evidence\EvidenceAttachmentService;
use App\Services\Navigation\NavigationCountsService;
use App\Support\DateTimeFormat;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

use function array_filter;
use function array_map;
use function array_unique;
use function array_values;
use function count;
use function hash;
use function in_array;
use function is_array;
use function is_numeric;
use function mb_strtolower;
use function trim;

/**
 * Campus contributions & separate Achievement / Organization Portfolio workflow.
 * - Mahasiswa: create/edit/delete (draft/revision_required) & submit own activities.
 * - Ketua Organisasi: approves/rejects each OrganizationPortfolioEvent before CampusHead review.
 * - Kepala Kampus: view campus activities & approve/request revision/reject.
 * - PIC Magang: forbidden (403).
 *
 * @extends ResourceController<ContributionActivity>
 */
class ContributionActivityController extends ResourceController {
    public function __construct(
        private readonly EvidenceAttachmentService $attachmentService,
    ) {}

    protected function modelClass(): string {
        return ContributionActivity::class;
    }

    protected function page(): string {
        return 'contributions/Index';
    }

    protected function showPage(): ?string {
        return 'contributions/Show';
    }

    protected function singularLabel(): string {
        return 'Kontribusi Kampus';
    }

    protected function searchableColumns(): array {
        return ['title', 'description', 'organizer', 'decree_number', 'role_in_activity', 'location', 'platform', 'competition_rank', 'student.nim', 'student.user.name'];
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
        return [
            'student.user',
            'student.scholarshipRecipients',
            'evaluationPeriod',
            'category',
            'organization',
            'campusEvent',
            'reviewer',
            'organizationChair',
            'achievement.level',
            'achievement.type',
            'attachments',
            'portfolioEvents.decidedBy',
            'portfolioEvents.attachments',
        ];
    }

    protected function sectionMode(): string {
        return 'contribution';
    }

    protected function baseQuery(): Builder {
        /** @var User|null $actor */
        $actor = Auth::user();
        abort_if(
            $actor === null || $actor->isInternshipPic(),
            403,
            'Peran magang tidak memiliki akses ke modul kontribusi kampus.',
        );

        $mode = $this->sectionMode();
        if ($actor->isOrganizationChair()) {
            abort_unless(
                $mode === 'organization' || request()->routeIs('contributions.show'),
                403,
                'Akun Ketua Organisasi hanya memiliki akses ke modul Keanggotaan & Portofolio Organisasi.',
            );
        }

        $query = parent::baseQuery()->forUser($actor);

        if ($mode !== 'contribution' || request()->routeIs('contributions.index')) {
            $query->whereHas('category', static fn (Builder $c): Builder => ContributionCategory::applySectionFilter($c, $mode));
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var ContributionActivity $model */
        $formType = $model->category !== null
            ? $model->category->effectiveFormType()
            : ContributionFormType::ParticipantDelegate;

        $data = $model->toArray();
        $data['student_name'] = $model->student !== null && $model->student->user !== null ? $model->student->user->name : '—';
        $data['student_nim'] = $model->student !== null ? $model->student->nim : '—';
        $data['period_name'] = $model->evaluationPeriod !== null ? $model->evaluationPeriod->name : '—';
        $data['category_name'] = $model->category !== null ? $model->category->name : '—';
        $data['category_code'] = $model->category !== null ? $model->category->code : '';
        $data['form_type'] = $formType->value;
        $data['form_type_label'] = $formType->label();
        $data['is_achievement'] = $model->category !== null && $model->category->is_achievement;
        $data['started_at_input'] = $model->started_at !== null
            ? DateTimeFormat::toInput($model->started_at)
            : null;
        $data['started_at_display'] = $model->started_at !== null
            ? DateTimeFormat::display($model->started_at)
            : DateTimeFormat::displayDate($model->activity_date);
        $data['ended_at_input'] = $model->ended_at !== null
            ? DateTimeFormat::toInput($model->ended_at)
            : null;
        $data['ended_at_display'] = $model->ended_at !== null ? DateTimeFormat::display($model->ended_at) : null;
        $data['activity_date_input'] = $model->activity_date->toDateString();
        $data['membership_ended_at_input'] = $model->membership_ended_at?->toDateString();
        $data['membership_ended_at_display'] = $model->membership_ended_at !== null
            ? DateTimeFormat::displayDate($model->membership_ended_at)
            : null;
        $startDisplay = DateTimeFormat::displayDate($model->activity_date);
        $endDisplay = $data['membership_ended_at_display'] ?? 'Sekarang';
        $data['membership_period_display'] = "$startDisplay – $endDisplay";
        $data['decree_number'] = $model->decree_number;
        $data['status_label'] = $model->status->label();
        $data['status_color'] = $model->status->color();
        $data['reviewer_name'] = $model->reviewer !== null ? $model->reviewer->name : '—';
        $data['organization_name'] = $model->organization !== null ? $model->organization->name : $model->organizer;
        $data['campus_event_name'] = $model->campusEvent !== null ? $model->campusEvent->name : null;
        $data['organization_chair_name'] = $model->organizationChair?->name;
        $data['attachments'] = EvidenceAttachmentService::serializeCollection($model->attachments);
        $data['has_evidence_file'] = $model->attachments->isNotEmpty();
        $data['achievement_level_id'] = $model->achievement?->achievement_level_id;
        $data['achievement_type_id'] = $model->achievement?->achievement_type_id;
        $data['achievement_level_name'] = $model->achievement?->level?->name;
        $data['achievement_type_name'] = $model->achievement?->type?->name;
        $data['field_of_achievement'] = $model->achievement?->field_of_achievement;
        $data['award_date'] = $model->achievement?->award_date?->toDateString();

        $portfolioEvents = $model->portfolioEvents->map(static fn (OrganizationPortfolioEvent $event): array => [
            'id' => $event->id,
            'event_name' => $event->event_name,
            'event_at' => DateTimeFormat::toInput($event->event_at),
            'event_at_display' => DateTimeFormat::display($event->event_at),
            'location' => $event->location,
            'event_role' => $event->event_role,
            'event_jobdesk' => $event->event_jobdesk,
            'event_description' => $event->event_description,
            'evidence_url' => $event->evidence_url,
            'chair_approval_status' => $event->chair_approval_status->value,
            'chair_approval_label' => $event->chair_approval_status->label(),
            'chair_approval_color' => $event->chair_approval_status->color(),
            'chair_decided_by_name' => $event->decidedBy?->name,
            'chair_decided_at_display' => $event->chair_decided_at !== null ? DateTimeFormat::display($event->chair_decided_at) : null,
            'chair_notes' => $event->chair_notes,
            'attachments' => EvidenceAttachmentService::serializeCollection($event->attachments),
        ])->all();

        $portfolioEventsCount = $model->portfolioEvents->count();
        $portfolioApprovedCount = $model->portfolioEvents->filter(
            static fn (OrganizationPortfolioEvent $e): bool => $e->chair_approval_status === ChairApprovalStatus::Approved,
        )->count();

        $hasActiveScholarship = $model->student !== null
            && $model->student->scholarshipRecipients->contains(static fn (ScholarshipRecipient $r): bool => in_array($r->status, [
                RecipientStatus::Active,
                RecipientStatus::OnMonitoring,
                RecipientStatus::Verified,
            ], true));

        $data['portfolio_events'] = array_values($portfolioEvents);
        $data['portfolio_events_count'] = $portfolioEventsCount;
        $data['portfolio_approved_count'] = $portfolioApprovedCount;
        $data['portfolio_progress_label'] = "$portfolioApprovedCount / $portfolioEventsCount acara disetujui";
        $data['all_portfolio_events_approved'] = $model->hasAllPortfolioEventsApprovedByChair();
        $data['can_edit_row'] = $hasActiveScholarship
            && $model->evaluationPeriod !== null
            && $model->evaluationPeriod->isWithinSubmissionWindow();

        return $data;
    }

    protected function filters(): array {
        return [
            'status' => [
                'label' => 'Status',
                'options' => ApprovalStatus::options(),
            ],
            'contribution_category_id' => [
                'label' => 'Kategori',
                'options' => array_values(ContributionCategory::query()
                    ->active()
                    ->forSection($this->sectionMode())
                    ->orderBy('position')
                    ->get(['id', 'name'])
                    ->map(static fn (ContributionCategory $c): array => ['value' => $c->id, 'label' => $c->name])
                    ->all()),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();

        $organizationOptions = [];
        $organizationChairOptions = [];
        if ($actor !== null) {
            $organizationOptions = Organization::query()
                ->with('chair')
                ->active()
                ->when($actor->campus_id !== null, static function (Builder $q) use ($actor): void {
                    $q->where(static fn (Builder $inner): Builder => $inner
                        ->whereNull('campus_id')
                        ->orWhere('campus_id', $actor->campus_id));
                })
                ->orderBy('name')
                ->get()
                ->map(static fn (Organization $org): array => [
                    'value' => $org->id,
                    'label' => $org->name,
                    'type_label' => $org->type->label(),
                    'chair_user_id' => $org->chair_user_id,
                    'chair_name' => $org->chair?->name,
                ])
                ->all();

            $organizationChairOptions = User::query()
                ->with('chairedOrganizations')
                ->where('role', UserRole::OrganizationChair)
                ->where('is_active', true)
                ->where('id', '!=', $actor->id)
                ->when($actor->campus_id !== null, static function (Builder $q) use ($actor): void {
                    $q->where(static fn (Builder $inner): Builder => $inner
                        ->whereNull('campus_id')
                        ->orWhere('campus_id', $actor->campus_id));
                })
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
                ->map(static function (User $u): array {
                    $orgNames = $u->chairedOrganizations->pluck('name')->implode(', ');
                    $label = $orgNames !== ''
                        ? "$orgNames — $u->name"
                        : "$u->name ({$u->role->label()})";

                    return [
                        'value' => $u->id,
                        'label' => $label,
                    ];
                })
                ->all();
        }

        $isStudent = $actor?->isStudent() ?? false;
        $student = $isStudent
            ? Student::query()->where('user_id', $actor->id)->first()
            : null;
        $activeRecipient = $student instanceof Student
            ? $student->submissionEligibleScholarshipRecipient()
            : null;

        $submissionWindowNotice = null;
        if ($isStudent) {
            if (!$student instanceof Student || !$activeRecipient instanceof ScholarshipRecipient) {
                $periods = collect();
                $canCreate = false;
                $submissionWindowNotice = 'Anda tidak terdaftar sebagai penerima beasiswa aktif sehingga tidak dapat menginput laporan kontribusi.';
            } else {
                $periods = $student->eligibleEvaluationPeriods(onlyOpen: true, onlyAcceptingSubmissions: true);
                $canCreate = $periods->isNotEmpty();

                if (!$canCreate) {
                    $latestPeriod = EvaluationPeriod::query()
                        ->where('scholarship_id', $activeRecipient->scholarship_id)
                        ->orderByDesc('ends_at')
                        ->orderByDesc('id')
                        ->first();

                    $submissionWindowNotice = $latestPeriod?->submissionWindowMessage()
                        ?? 'Saat ini belum ada periode pengisian yang sedang dibuka oleh Kepala Kampus.';
                }
            }
        } else {
            $periods = EvaluationPeriod::query()
                ->open()
                ->orderByDesc('starts_at')
                ->get(['id', 'name']);
            $canCreate = false;
        }

        $canReview = $actor !== null && (
            $this->sectionMode() === 'organization'
                ? $actor->isCampusHead()
                : ($actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff())
        );

        return [
            'isStudent' => $isStudent,
            'canCreate' => $canCreate,
            'submissionWindowNotice' => $submissionWindowNotice,
            'canReview' => $canReview,
            'periodOptions' => $periods
                ->map(static fn (EvaluationPeriod $p): array => ['value' => $p->id, 'label' => $p->name])
                ->values()
                ->all(),
            'categoryOptions' => ContributionCategory::query()
                ->active()
                ->forSection($this->sectionMode())
                ->orderBy('position')
                ->get(['id', 'name', 'code', 'form_type', 'is_achievement'])
                ->map(static fn (ContributionCategory $c): array => [
                    'value' => $c->id,
                    'label' => $c->name,
                    'code' => $c->code,
                    'form_type' => $c->effectiveFormType()->value,
                    'is_achievement' => $c->is_achievement,
                ])
                ->all(),
            'achievementCategoryIds' => ContributionCategory::query()
                ->active()
                ->where('is_achievement', true)
                ->pluck('id')
                ->all(),
            'achievementLevelOptions' => AchievementLevel::query()
                ->active()
                ->orderBy('position')
                ->get(['id', 'name'])
                ->map(static fn (AchievementLevel $l): array => ['value' => $l->id, 'label' => $l->name])
                ->all(),
            'achievementTypeOptions' => AchievementType::query()
                ->active()
                ->orderBy('position')
                ->get(['id', 'name'])
                ->map(static fn (AchievementType $t): array => ['value' => $t->id, 'label' => $t->name])
                ->all(),
            'organizationOptions' => $organizationOptions,
            'organizationChairOptions' => $organizationChairOptions,
            'campusEventOptions' => CampusEvent::query()
                ->active()
                ->forCampus($actor?->campus_id)
                ->orderByDesc('started_at')
                ->get()
                ->map(static fn (CampusEvent $event): array => [
                    'value' => $event->id,
                    'label' => $event->name,
                    'event_type' => $event->event_type->value,
                    'event_type_label' => $event->event_type->label(),
                    'started_at_input' => DateTimeFormat::toInput($event->started_at),
                    'ended_at_input' => $event->ended_at !== null ? DateTimeFormat::toInput($event->ended_at) : null,
                    'location' => $event->location,
                    'organizer' => $event->organizer,
                    'description' => $event->description,
                ])
                ->values()
                ->all(),
            'socialPlatformOptions' => SocialMediaPlatform::options(),
        ];
    }

    protected function showExtraProps(): array {
        $id = (int) request()->route('contribution');
        $activity = $this->baseQuery()
            ->with([
                'category',
                'organization',
                'organizationChair',
                'reviews.reviewer',
                'achievement.level',
                'achievement.type',
                'attachments',
                'portfolioEvents.decidedBy',
                'portfolioEvents.attachments',
            ])
            ->findOrFail($id);

        $transformed = $this->transformRow($activity);
        /** @var User|null $actor */
        $actor = Auth::user();
        $extra = $this->extraProps();
        if ($transformed['form_type'] === ContributionFormType::Organization->value) {
            $extra['canReview'] = $actor !== null && $actor->isCampusHead();
        }

        return [
            ...$extra,
            'form_type' => $transformed['form_type'],
            'form_type_label' => $transformed['form_type_label'],
            'started_at_display' => $transformed['started_at_display'],
            'ended_at_display' => $transformed['ended_at_display'],
            'membership_ended_at_display' => $activity->membership_ended_at !== null
                ? DateTimeFormat::displayDate($activity->membership_ended_at)
                : null,
            'membership_period_display' => $transformed['membership_period_display'],
            'decree_number' => $activity->decree_number,
            'organization_chair_name' => $transformed['organization_chair_name'],
            'all_portfolio_events_approved' => $transformed['all_portfolio_events_approved'],
            'attachments' => $transformed['attachments'],
            'portfolio_events' => $transformed['portfolio_events'],
            'reviews' => $activity->reviews->map(static fn (ApprovalReview $r): array => [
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
        return [
            'evaluation_period_id' => ['nullable', 'integer', 'exists:evaluation_periods,id'],
            'contribution_category_id' => ['required', 'integer', 'exists:contribution_categories,id'],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'campus_event_id' => ['nullable', 'integer', 'exists:campus_events,id'],
            'title' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'output_result' => ['nullable', 'string', 'max:2000'],
            'platform' => ['nullable', 'string', 'max:100'],
            'competition_rank' => ['nullable', 'string', 'max:120'],
            'activity_date' => ['nullable', 'date'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'membership_ended_at' => ['nullable', 'date'],
            'role_in_activity' => ['nullable', 'string', 'max:120'],
            'jobdesk' => ['nullable', 'string', 'max:2000'],
            'organizer' => ['nullable', 'string', 'max:160'],
            'decree_number' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:200'],
            'evidence_url' => ['nullable', 'url', 'max:500'],
            'evidence_file_path' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'removed_attachment_ids' => ['nullable', 'array'],
            'removed_attachment_ids.*' => ['integer'],
            'achievement_level_id' => ['nullable', 'integer', 'exists:achievement_levels,id'],
            'achievement_type_id' => ['nullable', 'integer', 'exists:achievement_types,id'],
            'field_of_achievement' => ['nullable', 'string', 'max:120'],
            'award_date' => ['nullable', 'date'],
            'organization_chair_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'portfolio_events' => ['nullable', 'array'],
            'portfolio_events.*.id' => ['nullable', 'integer'],
            'portfolio_events.*.event_name' => ['required_with:portfolio_events', 'string', 'max:200'],
            'portfolio_events.*.event_at' => ['required_with:portfolio_events', 'date'],
            'portfolio_events.*.location' => ['required_with:portfolio_events', 'string', 'max:200'],
            'portfolio_events.*.event_role' => ['required_with:portfolio_events', 'string', 'max:120'],
            'portfolio_events.*.event_jobdesk' => ['required_with:portfolio_events', 'string', 'max:2000'],
            'portfolio_events.*.event_description' => ['required_with:portfolio_events', 'string', 'max:3000'],
            'portfolio_events.*.evidence_url' => ['nullable', 'url', 'max:500'],
            'portfolio_events.*.attachments' => ['nullable', 'array', 'max:10'],
            'portfolio_events.*.attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'portfolio_events.*.removed_attachment_ids' => ['nullable', 'array'],
            'portfolio_events.*.removed_attachment_ids.*' => ['integer'],
            'submit_now' => ['boolean'],
            'auto_draft' => ['boolean'],
        ];
    }

    public function store(Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        $student = $this->assertStudentHasActiveScholarship($actor);
        $validated = $request->validate($this->rules());
        $validated['evaluation_period_id'] = $this->resolveStudentEvaluationPeriodId(
            $student,
            $validated['evaluation_period_id'] ?? null,
        );

        $category = ContributionCategory::findOrFail((int) $validated['contribution_category_id']);
        $formType = $category->effectiveFormType();
        $submitNow = (bool) ($validated['submit_now'] ?? false);
        $isAutoDraft = !$submitNow && (bool) ($validated['auto_draft'] ?? false);
        $normalized = $this->validateFormTypePayload($category, $formType, $validated, $actor, $isAutoDraft);

        $data = $this->mutateData($normalized);
        unset($data['evidence_file_path'], $data['auto_draft']);

        $fingerprint = $this->buildClaimFingerprint($formType, $data);
        if (!$isAutoDraft) {
            $this->assertNoDuplicateClaim($student->id, (int) $data['evaluation_period_id'], $formType, $fingerprint, $data['evidence_url'] ?? null, null);
        }
        $data['claim_fingerprint'] = $fingerprint;

        $data['student_id'] = $student->id;
        $data['status'] = $submitNow ? ApprovalStatus::Submitted : ApprovalStatus::Draft;
        $data['submitted_at'] = $submitNow ? now() : null;

        $uploadedAttachments = $this->extractUploadedFiles($request->file('attachments'));
        if ($request->hasFile('evidence_file_path')) {
            $legacyFile = $request->file('evidence_file_path');
            if ($legacyFile instanceof UploadedFile) {
                $uploadedAttachments[] = $legacyFile;
            }
        }

        $activity = DB::transaction(function () use ($data, $category, $validated, $submitNow, $actor, $uploadedAttachments): ContributionActivity {
            /** @var ContributionActivity $created */
            $created = ContributionActivity::create($data);

            $this->attachmentService->storeMany($created, $uploadedAttachments, 'evidences/contributions');

            if ($category->is_achievement) {
                ContributionAchievement::create([
                    'contribution_activity_id' => $created->id,
                    'achievement_level_id' => $validated['achievement_level_id'] ?? null,
                    'achievement_type_id' => $validated['achievement_type_id'] ?? null,
                    'field_of_achievement' => $validated['field_of_achievement'] ?? null,
                    'award_date' => $validated['award_date'] ?? $data['activity_date'],
                ]);
            }

            if ($submitNow) {
                $created->reviews()->create([
                    'reviewer_id' => $actor->id,
                    'from_status' => ApprovalStatus::Draft,
                    'to_status' => ApprovalStatus::Submitted,
                    'notes' => 'Pengajuan awal oleh mahasiswa.',
                ]);
            }

            return $created;
        });

        if ($submitNow) {
            $this->notifySubmission($activity, $actor);
        }

        NavigationCountsService::forgetForUser($actor->id);
        $toastMessage = $isAutoDraft ? 'Disimpan otomatis sebagai draft.' : 'Laporan kontribusi disimpan.';
        Inertia::flash('toast', ['type' => 'success', 'message' => $toastMessage]);

        return back();
    }

    public function update(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);

        $student = $this->assertStudentHasActiveScholarship($actor);

        /** @var ContributionActivity $activity */
        $activity = $this->baseQuery()->with('evaluationPeriod')->findOrFail($id);

        if (!in_array($activity->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired, ApprovalStatus::Submitted], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hanya laporan berstatus Draft, Perlu Revisi, atau Menunggu Review yang dapat diubah.',
            ]);
        }

        EvaluationPeriod::assertAcceptsSubmissions($activity->evaluationPeriod);

        $validated = $request->validate($this->rules((int) $id));
        $validated['evaluation_period_id'] = $this->resolveStudentEvaluationPeriodId(
            $student,
            $validated['evaluation_period_id'] ?? null,
        );
        $category = ContributionCategory::findOrFail((int) $validated['contribution_category_id']);
        $formType = $category->effectiveFormType();
        $submitNow = (bool) ($validated['submit_now'] ?? false);
        $isAutoDraft = !$submitNow && (bool) ($validated['auto_draft'] ?? false);
        $normalized = $this->validateFormTypePayload($category, $formType, $validated, $actor, $isAutoDraft);

        $data = $this->mutateData($normalized, (int) $id);
        unset($data['evidence_file_path'], $data['auto_draft']);

        $fingerprint = $this->buildClaimFingerprint($formType, $data);
        if (!$isAutoDraft) {
            $this->assertNoDuplicateClaim(
                $activity->student_id,
                (int) $data['evaluation_period_id'],
                $formType,
                $fingerprint,
                $data['evidence_url'] ?? null,
                $activity->id,
            );
        }
        $data['claim_fingerprint'] = $fingerprint;

        $previousStatus = $activity->status;
        if ($submitNow) {
            $data['status'] = ApprovalStatus::Submitted;
            $data['submitted_at'] = $activity->submitted_at ?? now();
        } elseif ($previousStatus === ApprovalStatus::Submitted) {
            $data['status'] = ApprovalStatus::Draft;
            $data['submitted_at'] = null;
        }

        $uploadedAttachments = $this->extractUploadedFiles($request->file('attachments'));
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

        DB::transaction(function () use ($activity, $data, $category, $validated, $submitNow, $previousStatus, $actor, $uploadedAttachments, $removedAttachmentIds): void {
            $activity->update($data);

            $this->attachmentService->deleteByIds($activity, $removedAttachmentIds);
            $this->attachmentService->storeMany($activity, $uploadedAttachments, 'evidences/contributions');

            if ($category->is_achievement) {
                $activity->achievement()->updateOrCreate(
                    ['contribution_activity_id' => $activity->id],
                    [
                        'achievement_level_id' => $validated['achievement_level_id'] ?? null,
                        'achievement_type_id' => $validated['achievement_type_id'] ?? null,
                        'field_of_achievement' => $validated['field_of_achievement'] ?? null,
                        'award_date' => $validated['award_date'] ?? $data['activity_date'],
                    ],
                );
            } else {
                $activity->achievement()->delete();
            }

            foreach ($activity->portfolioEvents()->with('attachments')->get() as $oldEvent) {
                $oldAttIds = $oldEvent->attachments->map(static fn (EvidenceAttachment $a): int => $a->id)->all();
                $this->attachmentService->deleteByIds($oldEvent, array_values($oldAttIds));
                $oldEvent->delete();
            }

            if ($submitNow && $previousStatus !== ApprovalStatus::Submitted) {
                $activity->reviews()->create([
                    'reviewer_id' => $actor->id,
                    'from_status' => $previousStatus,
                    'to_status' => ApprovalStatus::Submitted,
                    'notes' => 'Dikirim ulang oleh mahasiswa setelah revisi.',
                ]);
            }
        });

        if ($submitNow && $previousStatus !== ApprovalStatus::Submitted) {
            $this->notifySubmission($activity, $actor);
        }

        NavigationCountsService::forgetForUser($actor->id);
        $toastMessage = $isAutoDraft ? 'Disimpan otomatis sebagai draft.' : 'Laporan kontribusi diperbarui.';
        Inertia::flash('toast', ['type' => 'success', 'message' => $toastMessage]);

        return back();
    }

    public function destroy(string $id, Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);
        $this->assertStudentHasActiveScholarship($actor);

        /** @var ContributionActivity $activity */
        $activity = $this->baseQuery()->with(['evaluationPeriod', 'attachments', 'portfolioEvents.attachments'])->findOrFail($id);

        if (!in_array($activity->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired, ApprovalStatus::Submitted], true)) {
            throw ValidationException::withMessages([
                'status' => 'Laporan yang sudah disetujui atau ditolak tidak dapat dihapus.',
            ]);
        }

        EvaluationPeriod::assertAcceptsSubmissions($activity->evaluationPeriod);
        $this->deleteActivityWithAttachments($activity);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Laporan kontribusi dihapus.']);

        return back();
    }

    public function bulkDestroy(Request $request): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);
        $this->assertStudentHasActiveScholarship($actor);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        /** @var list<int> $ids */
        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $activities = $this->baseQuery()
            ->with(['evaluationPeriod', 'attachments', 'portfolioEvents.attachments'])
            ->whereIn('id', $ids)
            ->get();

        abort_if(
            $activities->count() !== count($ids),
            403,
            'Anda tidak berwenang menghapus satu atau lebih laporan yang dipilih.',
        );

        foreach ($activities as $activity) {
            /** @var ContributionActivity $activity */
            if (!in_array($activity->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired, ApprovalStatus::Submitted], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan yang sudah disetujui atau ditolak tidak dapat dihapus.',
                ]);
            }

            EvaluationPeriod::assertAcceptsSubmissions($activity->evaluationPeriod);
        }

        DB::transaction(function () use ($activities): void {
            foreach ($activities as $activity) {
                /** @var ContributionActivity $activity */
                $this->deleteActivityWithAttachments($activity);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => count($ids) . ' laporan kontribusi dihapus.']);

        return back();
    }

    public function submit(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isStudent(), 403);
        $this->assertStudentHasActiveScholarship($actor);

        /** @var ContributionActivity $activity */
        $activity = $this->baseQuery()->with(['evaluationPeriod', 'category'])->findOrFail($id);

        if (!in_array($activity->status, [ApprovalStatus::Draft, ApprovalStatus::RevisionRequired], true)) {
            throw ValidationException::withMessages([
                'status' => 'Laporan ini tidak dapat dikirim pada status saat ini.',
            ]);
        }

        EvaluationPeriod::assertAcceptsSubmissions($activity->evaluationPeriod);

        $previousStatus = $activity->status;
        DB::transaction(static function () use ($activity, $previousStatus, $actor): void {
            $activity->update([
                'status' => ApprovalStatus::Submitted,
                'submitted_at' => now(),
            ]);

            $activity->reviews()->create([
                'reviewer_id' => $actor->id,
                'from_status' => $previousStatus,
                'to_status' => ApprovalStatus::Submitted,
                'notes' => 'Dikirim untuk review Kepala Kampus.',
            ]);
        });

        $this->notifySubmission($activity, $actor);
        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Laporan dikirim untuk validasi Kepala Kampus.']);

        return back();
    }

    public function review(Request $request, string $id): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var ContributionActivity $activity */
        $activity = $this->baseQuery()->with(['student.user', 'category'])->findOrFail($id);

        $formType = $activity->category !== null
            ? $activity->category->effectiveFormType()
            : ContributionFormType::ParticipantDelegate;

        if ($formType === ContributionFormType::Organization) {
            abort_unless(
                $actor->isCampusHead(),
                403,
                'Hanya Kepala Kampus yang berwenang memvalidasi keanggotaan organisasi.',
            );
        } else {
            abort_unless(
                $actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff(),
                403,
                'Hanya Kepala Kampus atau Tim Beasiswa yang berwenang memvalidasi kontribusi kampus.',
            );
        }

        abort_if(
            $activity->student !== null && $activity->student->user_id === $actor->id,
            403,
            'Anda tidak dapat menyetujui klaim milik diri sendiri.',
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
                'notes' => 'Catatan reviewer wajib diisi saat meminta revisi atau menolak laporan.',
            ]);
        }

        if ($activity->status !== ApprovalStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => 'Hanya laporan berstatus Menunggu Review yang dapat divalidasi.',
            ]);
        }

        $previousStatus = $activity->status;
        DB::transaction(static function () use ($activity, $previousStatus, $newStatus, $notes, $actor): void {
            $activity->update([
                'status' => $newStatus,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'reviewer_notes' => $notes,
            ]);

            $activity->reviews()->create([
                'reviewer_id' => $actor->id,
                'from_status' => $previousStatus,
                'to_status' => $newStatus,
                'notes' => $notes,
            ]);
        });

        AuditLogger::record(
            'contribution.reviewed',
            "Review kontribusi '$activity->title' -> {$newStatus->label()}.",
            $activity,
            $actor,
            ['from' => $previousStatus->value, 'to' => $newStatus->value],
        );

        $studentUser = $activity->student?->user;
        if ($studentUser instanceof User) {
            $studentUser->notify(new MonevNotification(
                "Kontribusi {$newStatus->label()}",
                "Laporan '$activity->title' telah direview dengan status {$newStatus->label()}.",
                $newStatus === ApprovalStatus::Approved ? 'success' : 'warning',
                "/contributions/$activity->id",
            ));
            NavigationCountsService::forgetForUser($studentUser->id);
        }

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Kontribusi ditandai {$newStatus->label()}."]);

        return back();
    }

    /**
     * Validate and normalize form payload according to the 5 diagram categories.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateFormTypePayload(
        ContributionCategory $category,
        ContributionFormType $formType,
        array $validated,
        User $actor,
        bool $isAutoDraft = false,
    ): array {
        $errors = [];

        $supportsCampusEvent = in_array(
            $formType,
            [ContributionFormType::ParticipantDelegate, ContributionFormType::Committee],
            true,
        );

        if ($supportsCampusEvent && !empty($validated['campus_event_id'])) {
            $campusEvent = CampusEvent::query()
                ->active()
                ->forCampus($actor->campus_id)
                ->find((int) $validated['campus_event_id']);

            if (!$campusEvent instanceof CampusEvent) {
                $errors['campus_event_id'] = 'Kegiatan kampus yang dipilih tidak aktif atau bukan untuk kampus Anda.';
            } else {
                $validated['campus_event_id'] = $campusEvent->id;
                $validated['title'] = $campusEvent->name;
                $validated['started_at'] = $campusEvent->started_at->copy();
                $validated['ended_at'] = $campusEvent->ended_at?->copy();
                $validated['location'] = $campusEvent->location;
                $validated['organizer'] = $campusEvent->organizer;

                if (
                    $formType === ContributionFormType::Committee
                    && trim((string) ($validated['description'] ?? '')) === ''
                    && $campusEvent->description !== null
                    && trim($campusEvent->description) !== ''
                ) {
                    $validated['description'] = $campusEvent->description;
                }
            }
        } else {
            $validated['campus_event_id'] = null;
        }

        if ($formType === ContributionFormType::ParticipantDelegate) {
            $validated['description'] = null;
        }

        $startedAtRaw = $validated['started_at'] ?? null;
        $activityDateRaw = $validated['activity_date'] ?? null;
        if ($startedAtRaw === null && $activityDateRaw === null) {
            if ($isAutoDraft) {
                $validated['activity_date'] = DateTimeFormat::todayString();
            } else {
                $errors['started_at'] = 'Tanggal atau waktu kegiatan wajib diisi.';
            }
        } else {
            if ($startedAtRaw !== null) {
                $startedAt = $startedAtRaw instanceof CarbonInterface
                    ? $startedAtRaw
                    : DateTimeFormat::fromInput((string) $startedAtRaw);
                $validated['started_at'] = $startedAt;
                $validated['activity_date'] = DateTimeFormat::todayString($startedAt);
            } else {
                $validated['activity_date'] = Carbon::parse((string) $activityDateRaw)->toDateString();
            }
        }

        if (!empty($validated['ended_at']) && !$validated['ended_at'] instanceof CarbonInterface) {
            $validated['ended_at'] = DateTimeFormat::fromInput((string) $validated['ended_at']);
        }

        if ($formType === ContributionFormType::ParticipantDelegate) {
            if (!$isAutoDraft) {
                if (trim((string) ($validated['title'] ?? '')) === '') {
                    $errors['title'] = 'Nama kegiatan wajib diisi.';
                }
                if (trim((string) ($validated['location'] ?? '')) === '') {
                    $errors['location'] = 'Lokasi kegiatan wajib diisi.';
                }
                if (trim((string) ($validated['output_result'] ?? '')) === '') {
                    $errors['output_result'] = 'Output kegiatan wajib diisi.';
                }
            }
        } elseif ($formType === ContributionFormType::Committee) {
            if (!$isAutoDraft) {
                if (trim((string) ($validated['title'] ?? '')) === '') {
                    $errors['title'] = 'Nama acara wajib diisi.';
                }
                if (trim((string) ($validated['location'] ?? '')) === '') {
                    $errors['location'] = 'Lokasi acara wajib diisi.';
                }
                if (trim((string) ($validated['description'] ?? '')) === '') {
                    $errors['description'] = 'Deskripsi acara wajib diisi.';
                }
                if (trim((string) ($validated['jobdesk'] ?? '')) === '') {
                    $errors['jobdesk'] = 'Jobdesk acara wajib diisi.';
                }
            }
        } elseif ($formType === ContributionFormType::Achievement) {
            if (!$isAutoDraft) {
                if (trim((string) ($validated['title'] ?? '')) === '') {
                    $errors['title'] = 'Nama perlombaan wajib diisi.';
                }
                if (trim((string) ($validated['description'] ?? '')) === '') {
                    $errors['description'] = 'Deskripsi perlombaan wajib diisi.';
                }
                if (
                    ($validated['achievement_level_id'] ?? null) === null
                    || (
                        ($validated['achievement_type_id'] ?? null) === null
                        && trim((string) ($validated['competition_rank'] ?? '')) === ''
                    )
                ) {
                    $errors['achievement_level_id'] = 'Tingkat perlombaan dan capaian juara wajib diisi untuk kategori Prestasi.';
                }
            }
        } elseif ($formType === ContributionFormType::DigitalContent) {
            if (!$isAutoDraft && trim((string) ($validated['title'] ?? '')) === '') {
                $errors['title'] = 'Nama konten wajib diisi.';
            }
            $platform = trim((string) ($validated['platform'] ?? ''));
            if ($platform === '') {
                if (!$isAutoDraft) {
                    $errors['platform'] = 'Pilih platform media sosial yang valid.';
                }
                $validated['platform'] = null;
            } elseif (!in_array($platform, SocialMediaPlatform::values(), true)) {
                $errors['platform'] = 'Pilih platform media sosial yang valid.';
                $validated['platform'] = $platform;
            } else {
                $validated['platform'] = $platform;
            }
            if (!$isAutoDraft && trim((string) ($validated['evidence_url'] ?? '')) === '') {
                $errors['evidence_url'] = 'Link publish wajib diisi untuk Konten Digital.';
            }
            if (trim((string) ($validated['description'] ?? '')) === '' && ($platform !== '' || trim((string) ($validated['title'] ?? '')) !== '')) {
                $platformLabel = $platform !== '' ? $platform : 'Platform Digital';
                $title = trim((string) ($validated['title'] ?? 'Konten'));
                $validated['description'] = "Konten $platformLabel: $title";
            }
        } elseif ($formType === ContributionFormType::Organization) {
            $organizer = trim((string) ($validated['organizer'] ?? ''));
            $decreeNumber = trim((string) ($validated['decree_number'] ?? ''));
            $role = trim((string) ($validated['role_in_activity'] ?? ''));

            if (!$isAutoDraft) {
                if ($organizer === '') {
                    $errors['organizer'] = 'Nama organisasi wajib diisi.';
                }
                if ($decreeNumber === '') {
                    $errors['decree_number'] = 'Nomor SK wajib diisi.';
                }
                if ($role === '') {
                    $errors['role_in_activity'] = 'Jabatan wajib diisi.';
                }
            }
            if (($validated['membership_ended_at'] ?? null) !== null && isset($validated['activity_date'])) {
                if (Carbon::parse((string) $validated['membership_ended_at'])->lt(Carbon::parse((string) $validated['activity_date']))) {
                    $errors['membership_ended_at'] = 'Tanggal akhir masa jabatan tidak boleh lebih awal dari tanggal mulai masa jabatan.';
                }
            }

            $validated['organizer'] = $organizer !== '' ? $organizer : null;
            $validated['decree_number'] = $decreeNumber !== '' ? $decreeNumber : null;
            $validated['organization_id'] = null;
            $validated['organization_chair_user_id'] = null;
            $validated['jobdesk'] = null;
            $validated['description'] = null;
            if (trim((string) ($validated['title'] ?? '')) === '' && $role !== '' && $organizer !== '') {
                $validated['title'] = "$role — $organizer";
            }
        }

        if (!$isAutoDraft && $category->is_achievement && $formType !== ContributionFormType::Achievement && ($validated['achievement_level_id'] ?? null) === null) {
            $errors['achievement_level_id'] = 'Tingkat prestasi wajib diisi.';
        }

        if ($isAutoDraft && trim((string) ($validated['title'] ?? '')) === '') {
            $validated['title'] = 'Draft Kontribusi';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $validated;
    }

    /**
     * @return array<int, UploadedFile>
     */
    private function extractUploadedFiles(mixed $files): array {
        if (!is_array($files)) {
            return [];
        }

        return array_values(array_filter(
            $files,
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
    }

    private function notifySubmission(ContributionActivity $activity, User $actor): void {
        AuditLogger::record(
            'contribution.submitted',
            "Pengajuan kontribusi '$activity->title' dikirim.",
            $activity,
            $actor,
        );

        $actor->notify(new MonevNotification(
            'Laporan Kontribusi Terkirim',
            "Laporan '$activity->title' berhasil dikirim dan menunggu review.",
            'info',
            "/contributions/$activity->id",
        ));

        $activity->loadMissing('category');
        $isOrganization = $activity->category?->effectiveFormType() === ContributionFormType::Organization;
        $reviewerRoles = $isOrganization
            ? [UserRole::CampusHead->value]
            : [UserRole::SuperAdmin->value, UserRole::CampusHead->value, UserRole::ScholarshipStaff->value];

        $reviewers = User::query()
            ->whereIn('role', $reviewerRoles)
            ->where('is_active', true)
            ->when($actor->campus_id !== null, static fn ($q) => $q->where(static function (Builder $inner) use ($actor): void {
                $inner->whereNull('campus_id')->orWhere('campus_id', $actor->campus_id);
            }))
            ->get();

        if ($reviewers->isNotEmpty()) {
            Notification::send($reviewers, new MonevNotification(
                $isOrganization ? 'Antrean Validasi Keanggotaan Organisasi' : 'Antrean Review Kontribusi Baru',
                "$actor->name mengajukan " . ($isOrganization ? 'keanggotaan organisasi' : 'kontribusi') . " '$activity->title'.",
                'info',
                "/contributions/$activity->id",
            ));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buildClaimFingerprint(ContributionFormType $formType, array $data): string {
        $title = mb_strtolower(trim((string) ($data['title'] ?? '')));
        $date = trim((string) ($data['activity_date'] ?? ''));

        return hash('sha256', "{$formType->value}|$title|$date");
    }

    /**
     * @throws ValidationException
     */
    private function assertNoDuplicateClaim(
        int $studentId,
        int $evaluationPeriodId,
        ContributionFormType $formType,
        string $fingerprint,
        ?string $evidenceUrl,
        ?int $ignoreId,
    ): void {
        $duplicateFingerprint = ContributionActivity::query()
            ->where('student_id', $studentId)
            ->where('evaluation_period_id', $evaluationPeriodId)
            ->where('claim_fingerprint', $fingerprint)
            ->where('status', '!=', ApprovalStatus::Rejected->value)
            ->when($ignoreId !== null, static fn (Builder $q): Builder => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicateFingerprint) {
            throw ValidationException::withMessages([
                'title' => 'Kegiatan dengan judul dan tanggal yang sama sudah pernah diajukan pada periode evaluasi ini (anti-duplikasi klaim).',
            ]);
        }

        $normalizedUrl = trim((string) ($evidenceUrl ?? ''));
        if ($formType === ContributionFormType::DigitalContent && $normalizedUrl !== '') {
            $duplicateUrl = ContributionActivity::query()
                ->where('student_id', $studentId)
                ->where('evaluation_period_id', $evaluationPeriodId)
                ->where('evidence_url', $normalizedUrl)
                ->where('status', '!=', ApprovalStatus::Rejected->value)
                ->when($ignoreId !== null, static fn (Builder $q): Builder => $q->where('id', '!=', $ignoreId))
                ->exists();

            if ($duplicateUrl) {
                throw ValidationException::withMessages([
                    'evidence_url' => 'URL konten digital ini sudah pernah diklaim pada periode evaluasi ini.',
                ]);
            }
        }
    }

    /**
     * Resolves and enforces the evaluation period belonging to the student's active scholarship tier,
     * ensuring the student holds an active scholarship and the period is currently within its submission deadline.
     *
     * @throws ValidationException
     */
    private function resolveStudentEvaluationPeriodId(Student $student, mixed $requestedPeriodId): int {
        $recipient = $student->submissionEligibleScholarshipRecipient();
        if (!$recipient instanceof ScholarshipRecipient) {
            throw ValidationException::withMessages([
                'evaluation_period_id' => 'Anda tidak terdaftar sebagai penerima beasiswa aktif sehingga tidak dapat menginput laporan kontribusi.',
            ]);
        }

        $requestedId = is_numeric($requestedPeriodId) ? (int) $requestedPeriodId : 0;

        if ($requestedId > 0) {
            $matchingPeriod = EvaluationPeriod::query()
                ->where('id', $requestedId)
                ->where('scholarship_id', $recipient->scholarship_id)
                ->first();

            if ($matchingPeriod instanceof EvaluationPeriod) {
                EvaluationPeriod::assertAcceptsSubmissions($matchingPeriod);

                return $matchingPeriod->id;
            }
        }

        $assigned = $student->assignedEvaluationPeriod(onlyOpen: true, onlyAcceptingSubmissions: true);
        if ($assigned instanceof EvaluationPeriod) {
            return $assigned->id;
        }

        $latestPeriod = EvaluationPeriod::query()
            ->where('scholarship_id', $recipient->scholarship_id)
            ->orderByDesc('ends_at')
            ->orderByDesc('id')
            ->first();

        throw ValidationException::withMessages([
            'evaluation_period_id' => $latestPeriod?->submissionWindowMessage()
                ?? 'Belum ada periode evaluasi yang sedang dibuka untuk skema beasiswa Anda.',
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function assertStudentHasActiveScholarship(User $actor): Student {
        $student = Student::query()->where('user_id', $actor->id)->first();
        if (!$student instanceof Student || !$student->submissionEligibleScholarshipRecipient() instanceof ScholarshipRecipient) {
            throw ValidationException::withMessages([
                'evaluation_period_id' => 'Anda tidak terdaftar sebagai penerima beasiswa aktif sehingga tidak dapat menginput laporan kontribusi.',
            ]);
        }

        return $student;
    }

    private function deleteActivityWithAttachments(ContributionActivity $activity): void {
        $activityAttIds = $activity->attachments->map(static fn (EvidenceAttachment $a): int => $a->id)->all();
        $this->attachmentService->deleteByIds($activity, array_values($activityAttIds));

        foreach ($activity->portfolioEvents as $event) {
            $eventAttIds = $event->attachments->map(static fn (EvidenceAttachment $a): int => $a->id)->all();
            $this->attachmentService->deleteByIds($event, array_values($eventAttIds));
        }

        $activity->delete();
    }
}
