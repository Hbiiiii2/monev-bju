<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\ChairApprovalStatus;
use App\Enums\UserRole;
use App\Models\ContributionActivity;
use App\Models\OrganizationAppointment;
use App\Models\OrganizationPortfolioEvent;
use App\Models\User;
use App\Notifications\MonevNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Evidence\EvidenceAttachmentService;
use App\Services\Navigation\NavigationCountsService;
use App\Support\DateTimeFormat;
use App\Support\SearchQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

use function array_values;
use function in_array;
use function trim;

/**
 * Organization chair verification inbox for `Keanggotaan Organisasi / Komunitas` portfolio events.
 * Every portfolio event must be approved by the designated Ketua Organisasi / HIMA account before
 * Kepala Kampus can mark the parent ContributionActivity as valid/approved.
 */
class OrganizationApprovalController extends Controller {
    public function index(Request $request): Response {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isOrganizationChair() || $actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff(), 403);

        $statusFilter = trim((string) $request->query('status', ''));
        $search = SearchQuery::fromRequest($request);

        $baseScope = OrganizationPortfolioEvent::query()
            ->whereHas('contributionActivity', static function (Builder $q) use ($actor): void {
                if ($actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff()) {
                    $q->where(static function (Builder $inner) use ($actor): void {
                        $inner->where('organization_chair_user_id', $actor->id)
                            ->orWhereHas('student', static function (Builder $s) use ($actor): void {
                                if ($actor->campus_id !== null) {
                                    $s->where('campus_id', $actor->campus_id);
                                }
                            });
                    });
                } else {
                    $q->whereHas('organization.appointments', static function (Builder $appt) use ($actor): void {
                        $appt->where('user_id', $actor->id)->activeAt(now());
                    })->orWhere(static function (Builder $legacy) use ($actor): void {
                        $legacy->where('organization_chair_user_id', $actor->id)
                            ->whereDoesntHave('organization.appointments');
                    });
                }
            });

        $events = (clone $baseScope)
            ->with([
                'contributionActivity.student.user',
                'contributionActivity.category',
                'contributionActivity.organization',
                'contributionActivity.organizationChair',
                'decidedBy',
                'attachments',
            ])
            ->when(
                $statusFilter !== '' && $statusFilter !== 'all',
                static fn (Builder $q): Builder => $q->where('chair_approval_status', $statusFilter),
            )
            ->when($search !== '', static function (Builder $q) use ($search): void {
                $q->where(static function (Builder $inner) use ($search): void {
                    SearchQuery::whereLike($inner, 'event_name', $search);
                    SearchQuery::whereLike($inner, 'location', $search, 'or');
                    $inner->orWhereHas('contributionActivity', static function (Builder $act) use ($search): void {
                        SearchQuery::whereLike($act, 'organizer', $search);
                        $act->orWhereHas('student', static function (Builder $st) use ($search): void {
                            SearchQuery::whereLike($st, 'nim', $search);
                            $st->orWhereHas('user', static function (Builder $u) use ($search): void {
                                SearchQuery::whereLike($u, 'name', $search);
                            });
                        });
                    });
                });
            })
            ->orderByRaw("CASE chair_approval_status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END")
            ->orderByDesc('event_at')
            ->get()
            ->map(static function (OrganizationPortfolioEvent $event) use ($actor): array {
                $activity = $event->contributionActivity;
                $studentName = $activity !== null && $activity->student !== null && $activity->student->user !== null
                    ? $activity->student->user->name
                    : '—';
                $studentNim = $activity !== null && $activity->student !== null ? $activity->student->nim : '—';
                $activeAppointment = null;
                if ($actor->isOrganizationChair() && $activity !== null && $activity->organization_id !== null) {
                    $activeAppointment = OrganizationAppointment::query()
                        ->where('organization_id', $activity->organization_id)
                        ->where('user_id', $actor->id)
                        ->activeAt(now())
                        ->first();
                }

                $hasOrgAppointments = $activity !== null
                    && $activity->organization_id !== null
                    && $activity->organization !== null
                    && $activity->organization->appointments()->exists();

                $isDesignatedChair = $actor->isOrganizationChair()
                    && $activity !== null
                    && ($activity->student === null || $activity->student->user_id !== $actor->id)
                    && (
                        $activeAppointment instanceof OrganizationAppointment
                        || (!$hasOrgAppointments && (
                            $activity->organization_chair_user_id === $actor->id
                            || ($activity->organization !== null && $activity->organization->chair_user_id === $actor->id)
                        ))
                    );

                $organizationName = 'Organisasi / Komunitas';
                if ($activity !== null) {
                    $organizationName = $activity->organization !== null
                        ? $activity->organization->name
                        : ($activity->organizer ?? 'Organisasi / Komunitas');
                }

                return [
                    'id' => $event->id,
                    'contribution_activity_id' => $event->contribution_activity_id,
                    'organization_name' => $organizationName,
                    'membership_role' => $activity !== null ? ($activity->role_in_activity ?? '—') : '—',
                    'membership_period' => $activity !== null
                        ? DateTimeFormat::displayDate($activity->activity_date)
                            . ' s/d '
                            . ($activity->membership_ended_at !== null ? DateTimeFormat::displayDate($activity->membership_ended_at) : 'Sekarang')
                        : '—',
                    'parent_status' => $activity !== null ? $activity->status->value : ApprovalStatus::Draft->value,
                    'parent_status_label' => $activity !== null ? $activity->status->label() : 'Draft',
                    'student_name' => $studentName,
                    'student_nim' => $studentNim,
                    'chair_name' => $activity !== null && $activity->organizationChair !== null ? $activity->organizationChair->name : '—',
                    'event_name' => $event->event_name,
                    'event_at_display' => DateTimeFormat::display($event->event_at),
                    'location' => $event->location,
                    'event_role' => $event->event_role,
                    'event_jobdesk' => $event->event_jobdesk,
                    'event_description' => $event->event_description,
                    'evidence_url' => $event->evidence_url,
                    'attachments' => EvidenceAttachmentService::serializeCollection($event->attachments),
                    'chair_approval_status' => $event->chair_approval_status->value,
                    'chair_approval_label' => $event->chair_approval_status->label(),
                    'chair_approval_color' => $event->chair_approval_status->color(),
                    'chair_decided_by_name' => $event->decidedBy?->name,
                    'chair_decided_at_display' => $event->chair_decided_at !== null
                        ? DateTimeFormat::display($event->chair_decided_at)
                        : null,
                    'chair_notes' => $event->chair_notes,
                    'can_decide' => $isDesignatedChair
                        && !in_array($activity->status, [ApprovalStatus::Approved, ApprovalStatus::Rejected], true),
                ];
            })
            ->all();

        return Inertia::render('organization-approvals/Index', [
            'events' => array_values($events),
            'statusFilter' => $statusFilter,
            'search' => $search,
            'statusOptions' => static fn (): array => ChairApprovalStatus::options(),
            'counts' => static function () use ($baseScope): array {
                $rawCounts = (clone $baseScope)
                    ->selectRaw('chair_approval_status, count(*) as total')
                    ->groupBy('chair_approval_status')
                    ->pluck('total', 'chair_approval_status');

                $pendingCount = (int) ($rawCounts[ChairApprovalStatus::Pending->value] ?? 0);
                $approvedCount = (int) ($rawCounts[ChairApprovalStatus::Approved->value] ?? 0);
                $rejectedCount = (int) ($rawCounts[ChairApprovalStatus::Rejected->value] ?? 0);

                return [
                    'all' => $pendingCount + $approvedCount + $rejectedCount,
                    'pending' => $pendingCount,
                    'approved' => $approvedCount,
                    'rejected' => $rejectedCount,
                ];
            },
        ]);
    }

    public function decide(Request $request, OrganizationPortfolioEvent $organizationPortfolioEvent): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $organizationPortfolioEvent->load(['contributionActivity.student.user', 'contributionActivity.organization']);

        $activity = $organizationPortfolioEvent->contributionActivity;
        abort_if(
            $activity instanceof ContributionActivity && $activity->student !== null && $activity->student->user_id === $actor->id,
            403,
            'Ketua Organisasi tidak dapat menyetujui klaim portofolio miliknya sendiri.',
        );

        $activeAppointment = null;
        if ($actor->isOrganizationChair() && $activity instanceof ContributionActivity && $activity->organization_id !== null) {
            $activeAppointment = OrganizationAppointment::query()
                ->where('organization_id', $activity->organization_id)
                ->where('user_id', $actor->id)
                ->activeAt(now())
                ->latest('valid_from')
                ->first();
        }

        $hasOrgAppointments = $activity instanceof ContributionActivity
            && $activity->organization_id !== null
            && OrganizationAppointment::query()->where('organization_id', $activity->organization_id)->exists();

        $isDesignatedChair = $actor->isOrganizationChair()
            && $activity instanceof ContributionActivity
            && (
                $activeAppointment instanceof OrganizationAppointment
                || (!$hasOrgAppointments && (
                    $activity->organization_chair_user_id === $actor->id
                    || ($activity->organization !== null && $activity->organization->chair_user_id === $actor->id)
                ))
            );

        abort_unless(
            $isDesignatedChair,
            403,
            'Hanya akun Ketua Organisasi / HIMA dengan masa jabatan aktif yang berwenang memvalidasi portofolio acara ini.',
        );

        if (in_array($activity->status, [ApprovalStatus::Approved, ApprovalStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan Ketua Organisasi tidak dapat diubah setelah kontribusi disetujui/ditolak Kepala Kampus.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in([
                ChairApprovalStatus::Approved->value,
                ChairApprovalStatus::Rejected->value,
            ])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $newStatus = ChairApprovalStatus::from((string) $validated['decision']);
        $notes = $validated['notes'] ?? null;

        if ($newStatus === ChairApprovalStatus::Rejected && trim((string) $notes) === '') {
            throw ValidationException::withMessages([
                'notes' => 'Alasan penolakan wajib diisi agar mahasiswa dapat merevisi portofolio acara.',
            ]);
        }

        DB::transaction(static function () use ($organizationPortfolioEvent, $newStatus, $notes, $actor, $activeAppointment): void {
            $organizationPortfolioEvent->update([
                'chair_approval_status' => $newStatus,
                'chair_decided_by' => $actor->id,
                'organization_appointment_id' => $activeAppointment?->id,
                'chair_decided_at' => now(),
                'chair_notes' => $notes,
            ]);
        });

        AuditLogger::record(
            'organization_portfolio.decided',
            "Ketua Organisasi memutuskan '$organizationPortfolioEvent->event_name' -> {$newStatus->label()}.",
            $organizationPortfolioEvent,
            $actor,
            ['contribution_activity_id' => $activity->id, 'status' => $newStatus->value],
        );

        $studentUser = $activity->student?->user;
        if ($studentUser instanceof User) {
            $studentUser->notify(new MonevNotification(
                "Portofolio Acara {$newStatus->label()}",
                "Acara '$organizationPortfolioEvent->event_name' ($activity->title) ditandai {$newStatus->label()} oleh Ketua Organisasi.",
                $newStatus === ChairApprovalStatus::Approved ? 'success' : 'warning',
                "/contributions/$activity->id",
            ));
            NavigationCountsService::forgetForUser($studentUser->id);
        }

        $activity->load('portfolioEvents');
        if ($activity->status === ApprovalStatus::Submitted && $activity->hasAllPortfolioEventsApprovedByChair()) {
            $campusId = $activity->student?->campus_id;
            $heads = User::query()
                ->whereIn('role', [UserRole::SuperAdmin->value, UserRole::CampusHead->value])
                ->where('is_active', true)
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->where('campus_id', $campusId))
                ->get();

            if ($heads->isNotEmpty()) {
                Notification::send($heads, new MonevNotification(
                    'Portofolio Organisasi Siap Divalidasi',
                    "Seluruh acara '$activity->title' telah disetujui Ketua Organisasi.",
                    'info',
                    "/contributions/$activity->id",
                ));
            }
        }

        NavigationCountsService::forgetForUser($actor->id);
        Inertia::flash('toast', ['type' => 'success', 'message' => "Portofolio acara ditandai {$newStatus->label()}."]);

        return back();
    }
}
