<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\CampusEventType;
use App\Enums\ContributionFormType;
use App\Enums\RecipientStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\CampusEvent;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CampusEventWorkflowTest extends TestCase {
    use RefreshDatabase;

    public function test_campus_head_can_manage_campus_events_and_non_heads_are_restricted(): void {
        $campusA = Campus::factory()->create(['name' => 'Kampus Jakarta']);
        $campusB = Campus::factory()->create(['name' => 'Kampus Bandung']);
        $headA = User::factory()->campusHead()->create(['campus_id' => $campusA->id]);
        $scholarshipStaff = User::factory()->scholarshipStaff()->create(['campus_id' => $campusA->id]);
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campusA->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campusA->id]);

        // Scoped Kepala Kampus creates event (campus_id forced to campusA even if campusB passed)
        $this->actingAs($headA)
            ->post(route('campus-events.store'), [
                'campus_id' => $campusB->id,
                'event_type' => CampusEventType::Seminar->value,
                'name' => 'Seminar Nasional Teknologi Finansial',
                'started_at' => '2026-10-20T09:00',
                'ended_at' => '2026-10-20T12:00',
                'location' => 'Auditorium Kampus Jakarta',
                'organizer' => 'Fakultas Ekonomi & Bisnis',
                'description' => 'Seminar teknologi finansial untuk awardee.',
                'is_active' => true,
            ])
            ->assertRedirect();

        /** @var CampusEvent $event */
        $event = CampusEvent::query()->where('name', 'Seminar Nasional Teknologi Finansial')->firstOrFail();
        $this->assertSame($campusA->id, $event->campus_id);
        $this->assertSame(CampusEventType::Seminar, $event->event_type);
        $this->assertSame($headA->id, $event->created_by);

        // Kepala Kampus updates event
        $this->actingAs($headA)
            ->put(route('campus-events.update', $event->id), [
                'event_type' => CampusEventType::Workshop->value,
                'name' => 'Workshop Teknologi Finansial (Revisi)',
                'started_at' => '2026-10-20T10:00',
                'ended_at' => '2026-10-20T13:00',
                'location' => 'Lab Inovasi Jakarta',
                'organizer' => 'FEB',
                'is_active' => true,
            ])
            ->assertRedirect();

        $event->refresh();
        $this->assertSame(CampusEventType::Workshop, $event->event_type);
        $this->assertSame('Workshop Teknologi Finansial (Revisi)', $event->name);

        // Scholarship staff can view index (200) but cannot create (403)
        $this->actingAs($scholarshipStaff)
            ->get(route('campus-events.index'))
            ->assertOk();
        $this->actingAs($scholarshipStaff)
            ->post(route('campus-events.store'), [
                'event_type' => CampusEventType::Seminar->value,
                'name' => 'Unauthorized Staff Event',
                'started_at' => '2026-10-21T09:00',
                'location' => 'Aula',
            ])
            ->assertForbidden();

        // Student and PIC Magang are blocked from index and store
        foreach ([$studentUser, $pic] as $blocked) {
            $this->actingAs($blocked)
                ->get(route('campus-events.index'))
                ->assertForbidden();
            $this->actingAs($blocked)
                ->post(route('campus-events.store'), [
                    'event_type' => CampusEventType::Seminar->value,
                    'name' => 'Blocked Event',
                    'started_at' => '2026-10-21T09:00',
                    'location' => 'Aula',
                ])
                ->assertForbidden();
        }

        // Kepala Kampus deletes event cleanly
        $this->actingAs($headA)
            ->delete(route('campus-events.destroy', $event->id))
            ->assertRedirect();
        $this->assertSoftDeleted('campus_events', ['id' => $event->id]);
    }

    public function test_student_can_select_campus_event_with_autofill_or_submit_manually(): void {
        $campusA = Campus::factory()->create(['name' => 'Kampus Jakarta']);
        $campusB = Campus::factory()->create(['name' => 'Kampus Bandung']);
        $studentUser = User::factory()->student()->create(['campus_id' => $campusA->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campusA->id,
        ]);

        $academicPeriod = AcademicPeriod::factory()->create(['is_active' => true]);
        $scholarship = Scholarship::factory()->create(['coverage_percentage' => 100]);
        $period = EvaluationPeriod::factory()->create([
            'academic_period_id' => $academicPeriod->id,
            'scholarship_id' => $scholarship->id,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        $participantCat = ContributionCategory::factory()->create([
            'code' => 'PARTICIPANT',
            'name' => 'Kepesertaan / Delegasi',
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        $globalEvent = CampusEvent::factory()->create([
            'campus_id' => null,
            'event_type' => CampusEventType::Delegation,
            'name' => 'Delegasi Lomba Nasional',
            'location' => 'Convention Hall',
            'organizer' => 'Kemahasiswaan Pusat',
            'is_active' => true,
        ]);
        $campusAEvent = CampusEvent::factory()->create([
            'campus_id' => $campusA->id,
            'event_type' => CampusEventType::Seminar,
            'name' => 'Seminar Kampus Jakarta',
            'location' => 'Auditorium JKT',
            'organizer' => 'HIMA Jakarta',
            'is_active' => true,
        ]);
        $inactiveEvent = CampusEvent::factory()->create([
            'campus_id' => $campusA->id,
            'name' => 'Event Nonaktif',
            'is_active' => false,
        ]);
        $otherCampusEvent = CampusEvent::factory()->create([
            'campus_id' => $campusB->id,
            'name' => 'Seminar Khusus Bandung',
            'is_active' => true,
        ]);

        // Student receives ONLY global + own campus active events
        $this->actingAs($studentUser)
            ->get(route('contributions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('campusEventOptions', 2),
            );

        // Selecting an official CampusEvent auto-fills title, location, started_at, and organizer (no description required)
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $participantCat->id,
                'campus_event_id' => $campusAEvent->id,
                'output_result' => 'Resume materi dan sertifikat peserta.',
                'submit_now' => false,
            ])
            ->assertRedirect();

        /** @var ContributionActivity $fromCatalog */
        $fromCatalog = ContributionActivity::where('campus_event_id', $campusAEvent->id)->firstOrFail();
        $this->assertSame('Seminar Kampus Jakarta', $fromCatalog->title);
        $this->assertSame('Auditorium JKT', $fromCatalog->location);
        $this->assertSame('HIMA Jakarta', $fromCatalog->organizer);
        $this->assertNull($fromCatalog->description);

        // Cross-campus or inactive event cannot be selected
        foreach ([$otherCampusEvent->id, $inactiveEvent->id] as $invalidId) {
            $this->actingAs($studentUser)
                ->post(route('contributions.store'), [
                    'evaluation_period_id' => $period->id,
                    'contribution_category_id' => $participantCat->id,
                    'campus_event_id' => $invalidId,
                    'description' => 'Percobaan pilih event di luar cakupan.',
                    'output_result' => 'Ringkasan.',
                    'submit_now' => false,
                ])
                ->assertSessionHasErrors('campus_event_id');
        }

        // Global event works too
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'contribution_category_id' => $participantCat->id,
                'campus_event_id' => $globalEvent->id,
                'description' => 'Mewakili kampus pada ajang nasional.',
                'output_result' => 'Laporan delegasi.',
                'submit_now' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('contribution_activities', [
            'campus_event_id' => $globalEvent->id,
            'title' => 'Delegasi Lomba Nasional',
        ]);

        // Manual entry fallback when event is not in the catalog
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'contribution_category_id' => $participantCat->id,
                'title' => 'Seminar Eksternal Industri Kreatif',
                'started_at' => '2026-10-25T09:00',
                'ended_at' => '2026-10-25T13:00',
                'location' => 'Gedung Serbaguna Eksternal',
                'description' => 'Kegiatan eksternal yang belum ada di daftar kampus.',
                'output_result' => 'Sertifikat eksternal.',
                'submit_now' => false,
            ])
            ->assertRedirect();

        /** @var ContributionActivity $manualEntry */
        $manualEntry = ContributionActivity::where('title', 'Seminar Eksternal Industri Kreatif')->firstOrFail();
        $this->assertNull($manualEntry->campus_event_id);
        $this->assertSame('Gedung Serbaguna Eksternal', $manualEntry->location);
    }

    public function test_student_can_select_campus_event_for_committee_with_autofill_or_manual(): void {
        $campusA = Campus::factory()->create(['name' => 'Kampus BSD & Ciputat']);
        $campusB = Campus::factory()->create(['name' => 'Kampus Bandung']);
        $studentUser = User::factory()->student()->create(['campus_id' => $campusA->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'campus_id' => $campusA->id,
        ]);

        $academicPeriod = AcademicPeriod::factory()->create(['is_active' => true]);
        $scholarship = Scholarship::factory()->create(['coverage_percentage' => 100]);
        $period = EvaluationPeriod::factory()->create([
            'academic_period_id' => $academicPeriod->id,
            'scholarship_id' => $scholarship->id,
        ]);
        ScholarshipRecipient::factory()->create([
            'student_id' => $student->id,
            'scholarship_id' => $scholarship->id,
            'status' => RecipientStatus::Active,
        ]);

        $committeeCat = ContributionCategory::factory()->create([
            'code' => 'COMMITTEE',
            'name' => 'Kepanitiaan',
            'form_type' => ContributionFormType::Committee,
        ]);

        $bsdEvent = CampusEvent::factory()->create([
            'campus_id' => $campusA->id,
            'event_type' => CampusEventType::Other,
            'name' => 'Incerfest BJU 2026',
            'location' => 'UBSI Kampus BSD',
            'organizer' => 'UBSI Kampus BSD',
            'description' => 'Festival penerima BJU 2026.',
            'is_active' => true,
        ]);
        $inactiveEvent = CampusEvent::factory()->create([
            'campus_id' => $campusA->id,
            'name' => 'Event Nonaktif',
            'is_active' => false,
        ]);
        $otherCampusEvent = CampusEvent::factory()->create([
            'campus_id' => $campusB->id,
            'name' => 'Event Bandung',
            'is_active' => true,
        ]);

        // Selecting CampusEvent for Kepanitiaan auto-fills title, started_at, ended_at, location, organizer & description fallback
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $committeeCat->id,
                'campus_event_id' => $bsdEvent->id,
                'jobdesk' => 'Koordinator registrasi dan perlengkapan.',
                'submit_now' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        /** @var ContributionActivity $committeeFromCatalog */
        $committeeFromCatalog = ContributionActivity::where('campus_event_id', $bsdEvent->id)->firstOrFail();
        $this->assertSame('Incerfest BJU 2026', $committeeFromCatalog->title);
        $this->assertSame('UBSI Kampus BSD', $committeeFromCatalog->location);
        $this->assertSame('UBSI Kampus BSD', $committeeFromCatalog->organizer);
        $this->assertSame('Festival penerima BJU 2026.', $committeeFromCatalog->description);

        // Cross-campus or inactive event cannot be selected for Kepanitiaan
        foreach ([$otherCampusEvent->id, $inactiveEvent->id] as $invalidId) {
            $this->actingAs($studentUser)
                ->post(route('contributions.store'), [
                    'evaluation_period_id' => $period->id,
                    'contribution_category_id' => $committeeCat->id,
                    'campus_event_id' => $invalidId,
                    'description' => 'Acara luar.',
                    'jobdesk' => 'Panitia.',
                    'submit_now' => false,
                ])
                ->assertSessionHasErrors('campus_event_id');
        }

        // Manual Kepanitiaan entry without campus_event_id still works
        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'contribution_category_id' => $committeeCat->id,
                'title' => 'Panitia Kegiatan Mandiri',
                'started_at' => '2026-10-25T09:00',
                'ended_at' => '2026-10-25T16:00',
                'location' => 'Aula Kampus BSD',
                'description' => 'Acara eksternal fakultas.',
                'jobdesk' => 'Sekretaris acara.',
                'submit_now' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $manualCommittee = ContributionActivity::where('title', 'Panitia Kegiatan Mandiri')->firstOrFail();
        $this->assertNull($manualCommittee->campus_event_id);
        $this->assertSame('Aula Kampus BSD', $manualCommittee->location);
    }
}
