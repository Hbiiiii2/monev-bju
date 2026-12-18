<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ApprovalStatus;
use App\Enums\ContributionFormType;
use App\Enums\InternshipAssignmentStatus;
use App\Enums\InternshipMemberRole;
use App\Enums\RecipientStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\CampusEvent;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\InternshipLog;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use App\Models\User;
use App\Services\Navigation\NavigationCountsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MentorDivisionInternsTest extends TestCase {
    use RefreshDatabase;

    public function test_unit_bound_mentor_sees_only_own_division_interns_and_clicking_shows_logbook_history(): void {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $campus = Campus::factory()->create();
        $partnerA = InternshipPartner::factory()->create(['name' => 'Divisi Digital Marketing']);
        $partnerB = InternshipPartner::factory()->create(['name' => 'Divisi Software Engineering']);

        $mentorA = User::factory()->internshipPic()->create([
            'campus_id' => $campus->id,
            'internship_partner_id' => $partnerA->id,
        ]);

        $programA = InternshipProgram::factory()->create([
            'internship_partner_id' => $partnerA->id,
            'name' => 'Batch Digital A',
        ]);
        $programB = InternshipProgram::factory()->create([
            'internship_partner_id' => $partnerB->id,
            'name' => 'Batch Software B',
        ]);

        $studentUserA1 = User::factory()->student()->create(['name' => 'Ahmad Habibi', 'campus_id' => $campus->id]);
        $studentA1 = Student::factory()->create([
            'user_id' => $studentUserA1->id,
            'campus_id' => $campus->id,
            'nim' => '15240133',
        ]);

        $studentUserA2 = User::factory()->student()->create(['name' => 'Budi Santoso', 'campus_id' => $campus->id]);
        $studentA2 = Student::factory()->create([
            'user_id' => $studentUserA2->id,
            'campus_id' => $campus->id,
            'nim' => '15240199',
        ]);

        $studentUserB = User::factory()->student()->create(['name' => 'Citra Dewi', 'campus_id' => $campus->id]);
        $studentB = Student::factory()->create([
            'user_id' => $studentUserB->id,
            'campus_id' => $campus->id,
            'nim' => '15240200',
        ]);

        $assignA1 = InternshipAssignment::factory()->create([
            'student_id' => $studentA1->id,
            'internship_program_id' => $programA->id,
            'status' => InternshipAssignmentStatus::Active,
        ]);
        $assignA2 = InternshipAssignment::factory()->create([
            'student_id' => $studentA2->id,
            'internship_program_id' => $programA->id,
            'status' => InternshipAssignmentStatus::Completed,
        ]);
        $assignB = InternshipAssignment::factory()->create([
            'student_id' => $studentB->id,
            'internship_program_id' => $programB->id,
            'status' => InternshipAssignmentStatus::Active,
        ]);

        InternshipLog::factory()->create([
            'internship_assignment_id' => $assignA1->id,
            'title' => 'Riset Konten Virtual Office',
            'started_at' => Carbon::parse('2026-10-21 03:40:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-10-21 05:30:00', 'UTC'),
            'activity_date' => '2026-10-21',
            'status' => ApprovalStatus::Submitted,
        ]);
        InternshipLog::factory()->create([
            'internship_assignment_id' => $assignA1->id,
            'title' => 'Desain Materi Kampanye',
            'started_at' => Carbon::parse('2026-10-22 02:00:00', 'UTC'),
            'ended_at' => Carbon::parse('2026-10-22 04:00:00', 'UTC'),
            'activity_date' => '2026-10-22',
            'status' => ApprovalStatus::Approved,
        ]);
        InternshipLog::factory()->create([
            'internship_assignment_id' => $assignA2->id,
            'title' => 'Logbook Budi Saja',
            'status' => ApprovalStatus::Approved,
        ]);
        InternshipLog::factory()->create([
            'internship_assignment_id' => $assignB->id,
            'title' => 'Logbook Divisi Lain',
            'status' => ApprovalStatus::Submitted,
        ]);

        // Mentor A index lists only Partner A interns with accurate counts
        $this->actingAs($mentorA)
            ->get(route('internship-interns.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('internship-interns/Index')
                ->where('divisionName', 'Divisi Digital Marketing')
                ->where('summary.total_interns', 2)
                ->where('summary.active_interns', 1)
                ->where('summary.pending_logs', 1)
                ->where('summary.approved_logs', 2)
                ->has('interns', 2)
                ->where('interns.0.id', $assignA1->id)
                ->where('interns.0.student_name', 'Ahmad Habibi')
                ->where('interns.0.total_logs_count', 2)
                ->where('interns.0.pending_logs_count', 1)
                ->where('interns.0.approved_logs_count', 1)
                ->where('interns.1.id', $assignA2->id),
            );

        // Search & status filtering on index
        $this->actingAs($mentorA)
            ->get(route('internship-interns.index', ['search' => 'Ahmad', 'status' => 'active']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('interns', 1)
                ->where('interns.0.student_nim', '15240133'),
            );

        // Clicking an intern opens their logbook history only, with display timezone formatted timestamps
        $this->actingAs($mentorA)
            ->get(route('internship-interns.show', $assignA1->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('internship-interns/Show')
                ->where('intern.student_name', 'Ahmad Habibi')
                ->where('intern.partner_name', 'Divisi Digital Marketing')
                ->where('logCounts.total', 2)
                ->where('logCounts.submitted', 1)
                ->where('logCounts.approved', 1)
                ->has('logs.data', 2)
                ->where('logs.data.0.title', 'Desain Materi Kampanye')
                ->where('logs.data.1.title', 'Riset Konten Virtual Office')
                ->where('logs.data.1.started_at_display', '21 Oct 2026, 10:40')
                ->where('logs.data.1.ended_at_display', '21 Oct 2026, 12:30'),
            );

        // Filtering intern's logbooks by status & search
        $this->actingAs($mentorA)
            ->get(route('internship-interns.show', ['internshipAssignment' => $assignA1->id, 'status' => 'submitted', 'search' => 'Virtual']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.title', 'Riset Konten Virtual Office'),
            );

        // Accessing an intern from another division returns 404
        $this->actingAs($mentorA)
            ->get(route('internship-interns.show', $assignB->id))
            ->assertNotFound();

        // Navigation count reflects active interns in mentor's division
        $counts = app(NavigationCountsService::class)->compute($mentorA);
        $this->assertSame(1, $counts['/internship-interns']);
    }

    public function test_pic_bound_mentor_sees_assigned_interns_and_non_mentors_are_forbidden(): void {
        $campus = Campus::factory()->create();
        $picMentor = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $otherPic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $otherStudent = Student::factory()->create(['campus_id' => $campus->id]);

        $memberAssigned = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $otherPic->id,
        ]);
        InternshipAssignmentMember::create([
            'internship_assignment_id' => $memberAssigned->id,
            'user_id' => $picMentor->id,
            'member_role' => InternshipMemberRole::Mentor->value,
            'assigned_from' => Carbon::today(),
            'is_active' => true,
            'assigned_by' => $otherPic->id,
        ]);

        InternshipAssignment::factory()->create([
            'student_id' => $otherStudent->id,
            'pic_user_id' => $otherPic->id,
        ]);

        $this->actingAs($picMentor)
            ->get(route('internship-interns.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('interns', 1)
                ->where('interns.0.id', $memberAssigned->id),
            );

        $blockedUsers = [
            $studentUser,
            User::factory()->superAdmin()->create(['campus_id' => $campus->id]),
            User::factory()->campusHead()->create(['campus_id' => $campus->id]),
            User::factory()->organizationChair()->create(['campus_id' => $campus->id]),
            User::factory()->scholarshipStaff()->create(['campus_id' => $campus->id]),
            User::factory()->academicStaff()->create(['campus_id' => $campus->id]),
        ];

        foreach ($blockedUsers as $blocked) {
            $this->actingAs($blocked)
                ->get(route('internship-interns.index'))
                ->assertForbidden();
            $this->actingAs($blocked)
                ->get(route('internship-interns.show', $memberAssigned->id))
                ->assertForbidden();
        }
    }

    public function test_datetime_inputs_round_trip_accurately_in_asia_jakarta_timezone(): void {
        config(['app.display_timezone' => 'Asia/Jakarta']);

        $campus = Campus::factory()->create();
        $pic = User::factory()->internshipPic()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);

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

        // 1. Internship logbook datetime round-trip (including early-morning WIB time)
        $assignment = InternshipAssignment::factory()->create([
            'student_id' => $student->id,
            'pic_user_id' => $pic->id,
            'evaluation_period_id' => $period->id,
            'starts_at' => Carbon::today()->subDays(10),
            'ends_at' => Carbon::today()->addDays(30),
        ]);

        $this->actingAs($studentUser)
            ->post(route('internship-logs.store'), [
                'internship_assignment_id' => $assignment->id,
                'started_at' => '2026-10-15T01:30',
                'ended_at' => '2026-10-15T12:00',
                'title' => 'Pencatatan Waktu Pagi',
                'work_description' => 'Memastikan timezone tidak bergeser.',
                'submit_now' => false,
            ])
            ->assertRedirect();

        $log = InternshipLog::where('title', 'Pencatatan Waktu Pagi')->firstOrFail();
        $this->assertSame('2026-10-14 18:30:00', $log->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15 05:00:00', $log->ended_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15', $log->activity_date->toDateString());

        $this->actingAs($studentUser)
            ->get(route('internship-logs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('items.data.0.started_at_display', '15 Oct 2026, 01:30')
                ->where('items.data.0.ended_at_display', '15 Oct 2026, 12:00')
                ->where('items.data.0.started_at_input', '2026-10-15T01:30')
                ->where('items.data.0.ended_at_input', '2026-10-15T12:00'),
            );

        // 2. Contribution manual datetime round-trip
        $participantCat = ContributionCategory::factory()->create([
            'code' => 'PARTICIPANT',
            'name' => 'Kepesertaan / Delegasi',
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $participantCat->id,
                'title' => 'Seminar Virtual Office',
                'started_at' => '2026-10-21T10:40',
                'ended_at' => '2026-12-17T12:30',
                'location' => 'Hotel Dharmawangsa, Jakarta',
                'output_result' => 'Insight perkembangan virtual office.',
                'submit_now' => false,
            ])
            ->assertRedirect();

        $manualContribution = ContributionActivity::where('title', 'Seminar Virtual Office')->firstOrFail();
        $this->assertSame('2026-10-21 03:40:00', $manualContribution->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-17 05:30:00', $manualContribution->ended_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-21', $manualContribution->activity_date->toDateString());

        $this->actingAs($studentUser)
            ->get(route('contributions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('items.data.0.started_at_display', '21 Oct 2026, 10:40')
                ->where('items.data.0.ended_at_display', '17 Dec 2026, 12:30')
                ->where('items.data.0.started_at_input', '2026-10-21T10:40')
                ->where('items.data.0.ended_at_input', '2026-12-17T12:30'),
            );

        // 3. Contribution from CampusEvent must NOT double-shift the UTC timestamp
        $campusEvent = CampusEvent::factory()->create([
            'campus_id' => $campus->id,
            'name' => 'Workshop Kampus Terdaftar',
            'started_at' => Carbon::parse('2026-11-05 02:00:00', 'UTC'), // 09:00 WIB
            'ended_at' => Carbon::parse('2026-11-05 06:00:00', 'UTC'),   // 13:00 WIB
            'is_active' => true,
        ]);

        $this->actingAs($studentUser)
            ->post(route('contributions.store'), [
                'evaluation_period_id' => $period->id,
                'contribution_category_id' => $participantCat->id,
                'campus_event_id' => $campusEvent->id,
                'output_result' => 'Ringkasan workshop.',
                'submit_now' => false,
            ])
            ->assertRedirect();

        $fromCatalog = ContributionActivity::where('campus_event_id', $campusEvent->id)->firstOrFail();
        $this->assertSame('2026-11-05 02:00:00', $fromCatalog->started_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-05 06:00:00', $fromCatalog->ended_at?->format('Y-m-d H:i:s'));
    }
}
