<?php

declare(strict_types=1);

use App\Http\Controllers\AcademicDecisionReviewController;
use App\Http\Controllers\AcademicPeriodController;
use App\Http\Controllers\AcademicRecordController;
use App\Http\Controllers\AcademicSyncLogController;
use App\Http\Controllers\AchievementController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CampusController;
use App\Http\Controllers\CampusEventController;
use App\Http\Controllers\ContributionActivityController;
use App\Http\Controllers\ContributionProgressController;
use App\Http\Controllers\ContributionTargetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Debug\QueueController;
use App\Http\Controllers\Debug\ScheduleController;
use App\Http\Controllers\EvidenceDownloadController;
use App\Http\Controllers\IconsController;
use App\Http\Controllers\InternshipAssignmentController;
use App\Http\Controllers\InternshipInternController;
use App\Http\Controllers\InternshipLogController;
use App\Http\Controllers\InternshipMonthlyEvaluationController;
use App\Http\Controllers\InternshipPartnerController;
use App\Http\Controllers\InternshipProgramController;
use App\Http\Controllers\InternshipTransferController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationApprovalController;
use App\Http\Controllers\OrganizationMembershipController;
use App\Http\Controllers\PerformanceSummaryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScholarshipAppealController;
use App\Http\Controllers\ScholarshipController;
use App\Http\Controllers\ScholarshipRecipientController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use App\Support\ResourceRoutes;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(static function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Awardee / Student management (read for Kepala Kampus & PIC Magang; write for Kepala Kampus only)
    ResourceRoutes::register(
        'students',
        StudentController::class,
        softDeletes: true,
        actions: ['index', 'store', 'update', 'destroy', 'show'],
        readMiddleware: ['can:view-students'],
        writeMiddleware: ['can:manage-students'],
    );

    // Academic monitoring (strictly read-only + controlled CSV fallback import for Kepala Kampus)
    Route::get('academic-records', [AcademicRecordController::class, 'index'])->name('academic-records.index');
    Route::post('academic-records/import', [AcademicRecordController::class, 'import'])
        ->name('academic-records.import')
        ->middleware('can:import-academic');
    Route::get('academic-sync-logs', [AcademicSyncLogController::class, 'index'])
        ->name('academic-sync-logs.index')
        ->middleware('can:import-academic');

    // Campus contributions & achievements (Mahasiswa submit, Kepala Kampus review; PIC forbidden in controller)
    ResourceRoutes::register(
        'contributions',
        ContributionActivityController::class,
        softDeletes: false,
        actions: ['index', 'store', 'update', 'destroy', 'show'],
        writeMiddleware: ['can:submit-contribution'],
    );
    Route::post('contributions/{id}/submit', [ContributionActivityController::class, 'submit'])
        ->name('contributions.submit')
        ->middleware('can:submit-contribution');
    Route::post('contributions/{id}/review', [ContributionActivityController::class, 'review'])
        ->name('contributions.review')
        ->middleware('can:review-contribution');
    Route::get('contribution-progress', ContributionProgressController::class)->name('contribution-progress.index');

    // Campus events catalog managed by Kepala Kampus for Seminar/Workshop/Delegasi selection
    ResourceRoutes::register(
        'campus-events',
        CampusEventController::class,
        softDeletes: true,
        readMiddleware: ['can:review-contribution'],
        writeMiddleware: ['can:manage-campus-setup'],
    );

    // Separate optional Achievement (Prestasi) & Organization Membership (Organisasi / Komunitas) modules
    Route::get('achievements', [AchievementController::class, 'index'])->name('achievements.index');
    Route::get('organizations', [OrganizationMembershipController::class, 'index'])->name('organizations.index');

    // Organization portfolio approvals (Ketua Organisasi approval required before Kepala Kampus validation)
    Route::get('organization-approvals', [OrganizationApprovalController::class, 'index'])
        ->name('organization-approvals.index');
    Route::post('organization-approvals/{organizationPortfolioEvent}/decide', [OrganizationApprovalController::class, 'decide'])
        ->name('organization-approvals.decide');

    // Internship domain (Super Admin manages partners/programs/assignments/transfers; Mentor Magang reviews logs & grades monthly evaluations)
    ResourceRoutes::register(
        'internship-partners',
        InternshipPartnerController::class,
        softDeletes: true,
        readMiddleware: ['can:view-internship-management'],
        writeMiddleware: ['can:manage-internship'],
    );
    ResourceRoutes::register(
        'internship-programs',
        InternshipProgramController::class,
        softDeletes: true,
        readMiddleware: ['can:view-internship-management'],
        writeMiddleware: ['can:manage-internship'],
    );
    ResourceRoutes::register(
        'internship-assignments',
        InternshipAssignmentController::class,
        softDeletes: true,
        readMiddleware: ['can:view-internship-management'],
        writeMiddleware: ['can:manage-internship'],
    );
    ResourceRoutes::register(
        'internship-logs',
        InternshipLogController::class,
        softDeletes: false,
        actions: ['index', 'store', 'update', 'destroy', 'show'],
        readMiddleware: ['can:view-internship'],
        writeMiddleware: ['can:submit-logbook'],
    );
    Route::post('internship-logs/{id}/submit', [InternshipLogController::class, 'submit'])
        ->name('internship-logs.submit')
        ->middleware('can:submit-logbook');
    Route::post('internship-logs/{id}/review', [InternshipLogController::class, 'review'])
        ->name('internship-logs.review')
        ->middleware('can:review-logbook');

    ResourceRoutes::register(
        'internship-evaluations',
        InternshipMonthlyEvaluationController::class,
        softDeletes: false,
        actions: ['index', 'store', 'update', 'destroy', 'show'],
        readMiddleware: ['can:view-internship'],
        writeMiddleware: ['can:manage-monthly-evaluation'],
    );
    Route::post('internship-evaluations/{id}/finalize', [InternshipMonthlyEvaluationController::class, 'finalize'])
        ->name('internship-evaluations.finalize')
        ->middleware('can:manage-monthly-evaluation');
    Route::post('internship-evaluations/{id}/amend', [InternshipMonthlyEvaluationController::class, 'amend'])
        ->name('internship-evaluations.amend')
        ->middleware('can:manage-monthly-evaluation');
    Route::middleware('can:view-division-interns')->group(static function (): void {
        Route::get('internship-interns', [InternshipInternController::class, 'index'])
            ->name('internship-interns.index');
        Route::get('internship-interns/{internshipAssignment}', [InternshipInternController::class, 'show'])
            ->name('internship-interns.show');
    });

    // Internship Transfers / Mutations
    Route::get('internship-transfers', [InternshipTransferController::class, 'index'])
        ->name('internship-transfers.index')
        ->middleware('can:view-internship-management');
    Route::post('internship-transfers', [InternshipTransferController::class, 'store'])
        ->name('internship-transfers.store')
        ->middleware('can:view-internship');
    Route::post('internship-transfers/{internshipTransfer}/decide', [InternshipTransferController::class, 'decide'])
        ->name('internship-transfers.decide')
        ->middleware('can:manage-internship');

    // Semester Performance Evaluation & Policy Snapshot
    Route::get('evaluations', [PerformanceSummaryController::class, 'index'])->name('evaluations.index');
    Route::get('evaluations/{evaluation}', [PerformanceSummaryController::class, 'show'])->name('evaluations.show');
    Route::post('evaluations/recalculate', [PerformanceSummaryController::class, 'recalculate'])
        ->name('evaluations.recalculate')
        ->middleware('can:prepare-evaluations');
    Route::post('evaluations/{id}/finalize', [PerformanceSummaryController::class, 'finalize'])
        ->name('evaluations.finalize')
        ->middleware('can:manage-evaluations');
    Route::put('evaluations/{id}/decision-note', [PerformanceSummaryController::class, 'updateDecisionNote'])
        ->name('evaluations.decision-note')
        ->middleware('can:manage-evaluations');
    Route::post('evaluations/{id}/decision', [PerformanceSummaryController::class, 'submitDecision'])
        ->name('evaluations.decision')
        ->middleware('can:manage-evaluations');
    Route::post('evaluations/{id}/academic-review', [PerformanceSummaryController::class, 'reviewAcademic'])
        ->name('evaluations.academic-review')
        ->middleware('can:review-academic-decisions');
    Route::post('evaluations/{id}/execute-revocation', [PerformanceSummaryController::class, 'executeRevocation'])
        ->name('evaluations.execute-revocation')
        ->middleware('can:manage-scholarship-recipients');
    Route::get('academic-reviews', [AcademicDecisionReviewController::class, 'index'])
        ->name('academic-reviews.index');

    // Scholarship Appeals (Keberatan)
    Route::get('appeals', [ScholarshipAppealController::class, 'index'])->name('appeals.index');
    Route::post('evaluations/{evaluation}/appeals', [ScholarshipAppealController::class, 'store'])->name('evaluations.appeals.store');
    Route::post('appeals/{appeal}/decide', [ScholarshipAppealController::class, 'decide'])
        ->name('appeals.decide')
        ->middleware('can:manage-appeals');

    // Reports & Export
    Route::middleware('can:view-reports')->group(static function (): void {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Authorized private evidence downloads
    Route::get('evidences/contributions/{contributionActivity}', [EvidenceDownloadController::class, 'contribution'])
        ->name('evidences.contributions.download');
    Route::get('evidences/internship-logs/{internshipLog}', [EvidenceDownloadController::class, 'internshipLog'])
        ->name('evidences.internship-logs.download');
    Route::get('evidences/attachments/{evidenceAttachment}', [EvidenceDownloadController::class, 'attachment'])
        ->name('evidences.attachments.download');

    // Campus & Policy Configuration (Kepala Kampus & Super Admin untuk kebijakan; Super Admin khusus master Kampus)
    Route::middleware('can:manage-campuses')->group(static function (): void {
        ResourceRoutes::register('campuses', CampusController::class, softDeletes: true);
    });
    Route::middleware('can:manage-campus-setup')->group(static function (): void {
        ResourceRoutes::register('scholarships', ScholarshipController::class, softDeletes: true);
        ResourceRoutes::register('academic-periods', AcademicPeriodController::class, softDeletes: true);
        ResourceRoutes::register('contribution-targets', ContributionTargetController::class, softDeletes: true);
    });
    ResourceRoutes::register(
        'scholarship-recipients',
        ScholarshipRecipientController::class,
        softDeletes: true,
        readMiddleware: ['can:manage-scholarship-recipients'],
        writeMiddleware: ['can:manage-scholarship-recipients'],
    );

    // Administration & Audit Log
    Route::middleware('can:manage-users')->group(static function (): void {
        ResourceRoutes::register('users', UserController::class, softDeletes: true);
    });
    Route::get('logs/activity', [ActivityLogController::class, 'index'])
        ->name('logs.activity')
        ->middleware('can:view-audit-logs');

    // Debug & Tools
    Route::get('icons', IconsController::class)->name('icons');
    Route::get('debug/schedule', [ScheduleController::class, 'index'])->name('debug.schedule.index');
    Route::post('debug/schedule/run', [ScheduleController::class, 'run'])
        ->name('debug.schedule.run')
        ->middleware('throttle:10,1');
    Route::get('debug/queue', [QueueController::class, 'index'])->name('debug.queue.index');
});

require __DIR__ . '/settings.php';
