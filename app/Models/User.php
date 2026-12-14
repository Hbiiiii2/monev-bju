<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

/**
 * @mixin IdeHelperUser
 */
#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'campus_id',
    'internship_partner_id',
    'is_active',
    'dark_mode',
    'profile_photo_path',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements PasskeyUser {
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    protected $appends = ['avatar'];

    public function isSuperAdmin(): bool {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isCampusHead(): bool {
        return $this->role === UserRole::CampusHead;
    }

    public function isScholarshipStaff(): bool {
        return $this->role === UserRole::ScholarshipStaff;
    }

    public function isAcademicStaff(): bool {
        return $this->role === UserRole::AcademicStaff;
    }

    public function isInternshipPic(): bool {
        return $this->role === UserRole::InternshipPic;
    }

    public function isOrganizationChair(): bool {
        return $this->role === UserRole::OrganizationChair;
    }

    public function isStudent(): bool {
        return $this->role === UserRole::Student;
    }

    public function isAdmin(): bool {
        return $this->isSuperAdmin();
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo {
        return $this->belongsTo(Campus::class)->withTrashed();
    }

    /** @return BelongsTo<InternshipPartner, $this> */
    public function internshipPartner(): BelongsTo {
        return $this->belongsTo(InternshipPartner::class)->withTrashed();
    }

    /** @return HasOne<Student, $this> */
    public function student(): HasOne {
        return $this->hasOne(Student::class);
    }

    /** @return HasMany<Organization, $this> */
    public function chairedOrganizations(): HasMany {
        return $this->hasMany(Organization::class, 'chair_user_id');
    }

    /** @return HasMany<OrganizationAppointment, $this> */
    public function organizationAppointments(): HasMany {
        return $this->hasMany(OrganizationAppointment::class);
    }

    /** @return HasMany<OrganizationAppointment, $this> */
    public function activeOrganizationAppointments(): HasMany {
        return $this->hasMany(OrganizationAppointment::class)->active();
    }

    /** @return HasMany<InternshipAssignment, $this> */
    public function supervisedAssignments(): HasMany {
        return $this->hasMany(InternshipAssignment::class, 'pic_user_id');
    }

    /** @return HasMany<InternshipAssignmentMember, $this> */
    public function internshipAssignmentMembers(): HasMany {
        return $this->hasMany(InternshipAssignmentMember::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Public URL of the profile photo, or null when none is set.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatar(): Attribute {
        return Attribute::get(fn (): ?string => $this->profile_photo_path
            ? asset('storage/' . $this->profile_photo_path)
            : null
        );
    }
}
