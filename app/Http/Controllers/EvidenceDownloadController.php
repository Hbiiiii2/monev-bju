<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ContributionActivity;
use App\Models\EvidenceAttachment;
use App\Models\InternshipLog;
use App\Models\OrganizationPortfolioEvent;
use App\Models\ScholarshipAppeal;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

use function str_starts_with;

/**
 * Authorized download controller for private evidence files stored on `local` disk.
 */
class EvidenceDownloadController extends Controller {
    public function contribution(Request $request, ContributionActivity $contributionActivity): StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_if($actor->isInternshipPic(), 403);

        $allowed = ContributionActivity::query()
            ->forUser($actor)
            ->whereKey($contributionActivity->id)
            ->exists();

        abort_unless($allowed, 403);

        /** @var EvidenceAttachment|null $attachment */
        $attachment = $contributionActivity->attachments()->first();
        abort_if($attachment === null || !Storage::disk('local')->exists($attachment->file_path), 404);

        AuditLogger::record(
            'evidence.downloaded',
            "Unduh bukti kontribusi #$contributionActivity->id.",
            $contributionActivity,
            $actor,
        );

        return Storage::disk('local')->download($attachment->file_path, $attachment->file_name);
    }

    public function internshipLog(Request $request, InternshipLog $internshipLog): StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        abort_if($actor->isOrganizationChair() || $actor->isCampusHead(), 403);

        $allowed = InternshipLog::query()
            ->forUser($actor)
            ->whereKey($internshipLog->id)
            ->exists();

        abort_unless($allowed, 403);

        /** @var EvidenceAttachment|null $attachment */
        $attachment = $internshipLog->attachments()->first();
        abort_if($attachment === null || !Storage::disk('local')->exists($attachment->file_path), 404);

        AuditLogger::record(
            'evidence.downloaded',
            "Unduh bukti logbook magang #$internshipLog->id.",
            $internshipLog,
            $actor,
        );

        return Storage::disk('local')->download($attachment->file_path, $attachment->file_name);
    }

    public function attachment(Request $request, EvidenceAttachment $evidenceAttachment): StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $attachable = $evidenceAttachment->attachable;

        $allowed = false;
        if ($attachable instanceof InternshipLog) {
            $allowed = !$actor->isOrganizationChair()
                && !$actor->isCampusHead()
                && InternshipLog::query()
                    ->forUser($actor)
                    ->whereKey($attachable->id)
                    ->exists();
        } elseif ($attachable instanceof ContributionActivity) {
            $allowed = !$actor->isInternshipPic()
                && ContributionActivity::query()->forUser($actor)->whereKey($attachable->id)->exists();
        } elseif ($attachable instanceof OrganizationPortfolioEvent) {
            $activity = $attachable->contributionActivity;
            if ($activity !== null) {
                $allowed = !$actor->isInternshipPic()
                    && (
                        ($actor->isOrganizationChair() && OrganizationPortfolioEvent::query()->forChair($actor)->whereKey($attachable->id)->exists())
                        || ContributionActivity::query()->forUser($actor)->whereKey($activity->id)->exists()
                    );
            }
        } elseif ($attachable instanceof ScholarshipAppeal) {
            $allowed = ($actor->isSuperAdmin() || $actor->isCampusHead() || $actor->isScholarshipStaff() || $actor->isAcademicStaff() || $actor->isStudent())
                && ScholarshipAppeal::query()->forUser($actor)->whereKey($attachable->id)->exists();
        }

        abort_unless($allowed, 403);

        $path = $evidenceAttachment->file_path;
        abort_if(!Storage::disk('local')->exists($path), 404);

        $mime = (string) ($evidenceAttachment->mime_type ?? '');
        $isInlineSupported = $request->boolean('inline')
            && ($mime === 'application/pdf' || str_starts_with($mime, 'image/'));

        if ($isInlineSupported) {
            return Storage::disk('local')->response(
                $path,
                $evidenceAttachment->file_name,
                [
                    'Content-Type' => $mime,
                    'Cache-Control' => 'private, max-age=3600',
                ],
            );
        }

        AuditLogger::record(
            'evidence.downloaded',
            "Unduh lampiran dokumentasi #$evidenceAttachment->id.",
            $evidenceAttachment,
            $actor,
        );

        return Storage::disk('local')->download($path, $evidenceAttachment->file_name);
    }
}
