<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\ContributionFormType;
use App\Enums\RecipientStatus;
use App\Models\AchievementLevel;
use App\Models\Campus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\EvidenceAttachment;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use App\Models\Organization;
use App\Models\OrganizationPortfolioEvent;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Support\DateTimeFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DynamicFormWorkflowTest extends TestCase {
    use RefreshDatabase;

    public function test_internship_logs_enforce_unified_schema_and_multiple_private_attachments(): void {
        Storage::fake('local');

        $campus = Campus::factory()->create();
        $otherCampus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $otherStudentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $otherCampusHead = User::factory()->campusHead()->create(['campus_id' => $otherCampus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();

        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $period->id,
        ]);

        // Log missing started_at and ended_at must fail validation
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Campus Fair 2026',
                'work_description' => 'Promosi program beasiswa.',
            ])
            ->assertSessionHasErrors(['started_at', 'ended_at']);

        // Log with ended_at before started_at must fail validation
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Campus Fair 2026',
                'started_at' => '2026-11-20T15:00',
                'ended_at' => '2026-11-20T09:00',
                'work_description' => 'Promosi program beasiswa.',
            ])
            ->assertSessionHasErrors(['ended_at']);

        // Valid unified logbook submission with multiple attachments & optional link
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Campus Fair 2026',
                'started_at' => '2026-11-20T09:00',
                'ended_at' => '2026-11-20T15:00',
                'work_description' => 'Sesi promosi program beasiswa dan dokumentasi kegiatan.',
                'evidence_url' => 'https://example.ac.id/magang/fair',
                'attachments' => [
                    UploadedFile::fake()->image('poster.png'),
                    UploadedFile::fake()->image('dokumentasi.jpg'),
                    UploadedFile::fake()->create('laporan.pdf', 120, 'application/pdf'),
                ],
                'submit_now' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $log = InternshipLog::where('title', 'Campus Fair 2026')->firstOrFail();
        $this->assertNotNull($log->started_at);
        $this->assertNotNull($log->ended_at);
        $this->assertSame('2026-11-20T09:00', DateTimeFormat::toInput($log->started_at));
        $this->assertSame('2026-11-20T15:00', DateTimeFormat::toInput($log->ended_at));
        $this->assertSame('https://example.ac.id/magang/fair', $log->evidence_url);
        $this->assertSame(3, $log->attachments()->count());

        /** @var EvidenceAttachment $attachment */
        $attachment = $log->attachments()->firstOrFail();
        /** @var EvidenceAttachment $pdfAttachment */
        $pdfAttachment = $log->attachments()->where('mime_type', 'application/pdf')->firstOrFail();
        Storage::disk('local')->assertExists($attachment->file_path);
        Storage::disk('local')->assertExists($pdfAttachment->file_path);

        // Owner and PIC can download/preview inline (images & PDF); unrelated student and cross-campus head get 403
        $this->actingAs($studentUser)
            ->get(route('evidences.attachments.download', ['evidenceAttachment' => $attachment->id, 'inline' => 1]))
            ->assertOk();
        $this->actingAs($studentUser)
            ->get(route('evidences.attachments.download', ['evidenceAttachment' => $pdfAttachment->id, 'inline' => 1]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($pic)
            ->get(route('evidences.attachments.download', ['evidenceAttachment' => $attachment->id]))
            ->assertOk();
        $this->actingAs($otherStudentUser)
            ->get(route('evidences.attachments.download', ['evidenceAttachment' => $pdfAttachment->id, 'inline' => 1]))
            ->assertForbidden();
        $this->actingAs($otherCampusHead)
            ->get(route('evidences.attachments.download', ['evidenceAttachment' => $attachment->id]))
            ->assertForbidden();

        // Minimal draft logbook without optional link or attachments succeeds cleanly
        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'title' => 'Artikel Liputan Wisuda',
                'started_at' => '2026-11-21T10:30',
                'ended_at' => '2026-11-21T13:30',
                'work_description' => 'Liputan acara wisuda.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(2, InternshipLog::count());
    }

    public function test_contribution_forms_support_non_organization_diagram_categories(): void {
        Storage::fake('local');

        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $period->scholarship_id,
            'status' => RecipientStatus::Active,
        ]);
        $level = AchievementLevel::factory()->create(['code' => 'PROV', 'name' => 'Provinsi']);

        $pdCat = ContributionCategory::factory()->create(['code' => 'PD', 'name' => 'Kepesertaan', 'form_type' => ContributionFormType::ParticipantDelegate]);
        $comCat = ContributionCategory::factory()->create(['code' => 'COM', 'name' => 'Kepanitiaan', 'form_type' => ContributionFormType::Committee]);
        $achCat = ContributionCategory::factory()->create(['code' => 'ACH', 'name' => 'Prestasi', 'form_type' => ContributionFormType::Achievement, 'is_achievement' => true]);
        $dcCat = ContributionCategory::factory()->create(['code' => 'DC', 'name' => 'Konten Digital', 'form_type' => ContributionFormType::DigitalContent]);

        $this->actingAs($studentUser)->post(route('contributions.store'), [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $pdCat->id,
            'title' => 'Konferensi Mahasiswa ASEAN',
            'started_at' => '2026-10-10T09:00',
            'ended_at' => '2026-10-10T16:00',
            'location' => 'Aula Utama',
            'output_result' => 'Sertifikat & ringkasan kebijakan.',
            'attachments' => [UploadedFile::fake()->image('cert.png')],
        ])->assertRedirect();

        $this->actingAs($studentUser)->post(route('contributions.store'), [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $comCat->id,
            'title' => 'Webinar Beasiswa Live',
            'started_at' => '2026-10-11T13:00',
            'ended_at' => '2026-10-11T15:00',
            'location' => 'YouTube Studio Kampus',
            'description' => 'Siaran langsung tanya jawab beasiswa.',
            'jobdesk' => 'Narasumber & moderator sesi Q&A.',
        ])->assertRedirect();

        $this->actingAs($studentUser)->post(route('contributions.store'), [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $achCat->id,
            'title' => 'Lomba UI/UX Provinsi 2026',
            'activity_date' => '2026-10-12',
            'location' => 'Bandung',
            'achievement_level_id' => $level->id,
            'competition_rank' => 'Juara 1',
            'description' => 'Memenangkan kategori desain produk terbaik.',
        ])->assertRedirect();

        $this->actingAs($studentUser)->post(route('contributions.store'), [
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $dcCat->id,
            'title' => 'Video Reels Campus Tour',
            'started_at' => '2026-10-13T18:00',
            'platform' => 'Instagram',
            'evidence_url' => 'https://instagram.com/reel/abc123',
            'attachments' => [UploadedFile::fake()->image('thumb.jpg')],
        ])->assertRedirect();

        $this->assertSame(4, ContributionActivity::count());
        $dc = ContributionActivity::where('contribution_category_id', $dcCat->id)->firstOrFail();
        $this->assertSame('Instagram', $dc->platform);
        $this->assertSame(1, $dc->attachments()->count());
    }

    public function test_organization_membership_uses_simplified_fields_and_requires_campus_head_only_approval(): void {
        Storage::fake('local');

        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);
        $superAdmin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $scholarshipStaff = User::factory()->scholarshipStaff()->create(['campus_id' => $campus->id]);
        $chairUser = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $period->scholarship_id,
            'status' => RecipientStatus::Active,
        ]);

        $orgCat = ContributionCategory::factory()->create([
            'code' => 'ORG',
            'name' => 'Keanggotaan Organisasi / Komunitas',
            'form_type' => ContributionFormType::Organization,
        ]);

        // Missing organizer, decree_number, and role_in_activity must fail validation
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $orgCat->id,
                'activity_date' => '2026-09-01',
                'submit_now' => false,
            ])
            ->assertSessionHasErrors(['organizer', 'decree_number', 'role_in_activity']);

        // Submit simplified Organization form (Nama Organisasi, No SK, Jabatan, Masa Jabatan, Lampiran, Link Pendukung)
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $orgCat->id,
                'organizer' => 'BEM Universitas',
                'decree_number' => '045/SK/BEM-UBSI/2026',
                'role_in_activity' => 'Ketua Divisi Teknologi',
                'activity_date' => '2026-09-01',
                'membership_ended_at' => '2027-08-31',
                'evidence_url' => 'https://example.ac.id/sk-bem-2026',
                'attachments' => [UploadedFile::fake()->image('sk-organisasi.png')],
                'submit_now' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $activity = ContributionActivity::with(['attachments', 'portfolioEvents'])->firstOrFail();
        $this->assertSame(ApprovalStatus::Submitted, $activity->status);
        $this->assertSame('BEM Universitas', $activity->organizer);
        $this->assertSame('045/SK/BEM-UBSI/2026', $activity->decree_number);
        $this->assertSame('Ketua Divisi Teknologi', $activity->role_in_activity);
        $this->assertSame('https://example.ac.id/sk-bem-2026', $activity->evidence_url);
        $this->assertNull($activity->organization_chair_user_id);
        $this->assertNull($activity->jobdesk);
        $this->assertCount(1, $activity->attachments);
        $this->assertCount(0, $activity->portfolioEvents);

        // SuperAdmin, ScholarshipStaff, and OrganizationChair CANNOT review Organization claims
        foreach ([$superAdmin, $scholarshipStaff, $chairUser] as $unauthorizedReviewer) {
            $this->actingAs($unauthorizedReviewer)
                ->post(route('contributions.review', $activity->id), ['decision' => 'approved'])
                ->assertForbidden();
        }

        // Only Kepala Kampus can approve directly without any portfolio events or chair sign-off
        $this->actingAs($head)
            ->post(route('contributions.review', $activity->id), [
                'decision' => 'approved',
                'notes' => 'SK terverifikasi oleh Kepala Kampus.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(ApprovalStatus::Approved, $activity->fresh()->status);
    }

    public function test_student_account_cannot_decide_organization_approvals(): void {
        $campus = Campus::factory()->create();
        $otherStudentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $realChair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);

        $orgCat = ContributionCategory::factory()->create([
            'code' => 'ORG_ROLE_CHECK',
            'name' => 'Keanggotaan Organisasi / Komunitas',
            'form_type' => ContributionFormType::Organization,
        ]);

        // Student calling decide endpoint is forbidden even if assigned
        $activity = ContributionActivity::factory()->create([
            'contribution_category_id' => $orgCat->id,
            'organization_chair_user_id' => $otherStudentUser->id,
            'status' => ApprovalStatus::Submitted,
        ]);
        $event = OrganizationPortfolioEvent::factory()->create([
            'contribution_activity_id' => $activity->id,
        ]);

        $this->actingAs($otherStudentUser)
            ->post(route('organization-approvals.decide', $event->id), ['decision' => 'approved'])
            ->assertForbidden();

        // Real organization chair can open inbox
        $this->actingAs($realChair)
            ->get(route('organization-approvals.index'))
            ->assertOk();
    }
}
