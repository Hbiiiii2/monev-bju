<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrganizationType;
use App\Enums\UserRole;
use App\Models\Campus;
use App\Models\InternshipPartner;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAdministrationTest extends TestCase {
    use RefreshDatabase;

    public function test_non_super_admins_cannot_open_user_administration(): void {
        $this->actingAs(User::factory()->campusHead()->create())
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->internshipPic()->create())
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->student()->create())
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_create_a_user_with_a_role(): void {
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->post(route('users.store'), [
            'name' => 'PIC Baru',
            'email' => 'pic.baru@monev.ac.id',
            'password' => 'password123',
            'role' => 'internship_pic',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertSame(
            UserRole::InternshipPic,
            User::where('email', 'pic.baru@monev.ac.id')->firstOrFail()->role,
        );
    }

    public function test_updating_without_a_password_keeps_the_existing_one(): void {
        $this->actingAs(User::factory()->superAdmin()->create());
        $user = User::factory()->student()->create();
        $hash = $user->password;

        $this->put(route('users.update', $user->id), [
            'name' => 'Renamed Student',
            'email' => $user->email,
            'role' => 'student',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_role_must_be_a_known_value(): void {
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->post(route('users.store'), [
            'name' => 'X',
            'email' => 'x@monev.ac.id',
            'password' => 'password123',
            'role' => 'superuser',
        ])->assertSessionHasErrors('role');
    }

    public function test_super_admin_can_create_organization_chair_with_organization_record(): void {
        $campus = Campus::factory()->create();
        $admin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Ketua HIMA TI',
                'email' => 'ketua.himati@monev.ac.id',
                'password' => 'password123',
                'role' => UserRole::OrganizationChair->value,
                'organization_name' => 'HIMA Teknik Informatika',
                'organization_type' => OrganizationType::Hima->value,
                'is_active' => true,
            ])
            ->assertRedirect();

        $chair = User::where('email', 'ketua.himati@monev.ac.id')->firstOrFail();
        $this->assertSame(UserRole::OrganizationChair, $chair->role);
        $this->assertNotNull($chair->email_verified_at);
        $this->assertSame($campus->id, $chair->campus_id);

        $org = Organization::where('chair_user_id', $chair->id)->firstOrFail();
        $this->assertSame('HIMA Teknik Informatika', $org->name);
        $this->assertSame(OrganizationType::Hima, $org->type);
    }

    public function test_super_admin_can_create_student_user_with_student_profile(): void {
        $campus = Campus::factory()->create();
        $admin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Mahasiswa Baru',
                'email' => 'mhs.baru@monev.ac.id',
                'password' => 'password123',
                'role' => UserRole::Student->value,
                'create_student_profile' => true,
                'nim' => '2026010099',
                'study_program' => 'Teknik Informatika',
                'entry_year' => 2026,
                'is_active' => true,
            ])
            ->assertRedirect();

        $user = User::where('email', 'mhs.baru@monev.ac.id')->firstOrFail();
        $this->assertSame(UserRole::Student, $user->role);

        $student = Student::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('2026010099', $student->nim);
        $this->assertSame('Teknik Informatika', $student->study_program);
    }

    public function test_super_admin_can_create_mentor_user_bound_to_internship_partner(): void {
        $campus = Campus::factory()->create();
        $admin = User::factory()->superAdmin()->create(['campus_id' => $campus->id]);
        $partner = InternshipPartner::factory()->create(['name' => 'PT Unit Teknologi']);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Mentor Unit A',
                'email' => 'mentor.unita@monev.ac.id',
                'password' => 'password123',
                'role' => UserRole::InternshipPic->value,
                'internship_partner_id' => $partner->id,
                'is_active' => true,
            ])
            ->assertRedirect();

        $mentor = User::where('email', 'mentor.unita@monev.ac.id')->firstOrFail();
        $this->assertSame(UserRole::InternshipPic, $mentor->role);
        $this->assertSame($partner->id, $mentor->internship_partner_id);

        // Switching role away from Mentor Magang clears internship_partner_id
        $this->actingAs($admin)
            ->put(route('users.update', $mentor->id), [
                'name' => 'Mentor Unit A',
                'email' => 'mentor.unita@monev.ac.id',
                'role' => UserRole::AcademicStaff->value,
                'internship_partner_id' => $partner->id,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertNull($mentor->fresh()->internship_partner_id);
    }
}
