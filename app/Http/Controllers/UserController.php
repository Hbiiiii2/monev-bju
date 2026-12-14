<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrganizationType;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Campus;
use App\Models\InternshipPartner;
use App\Models\Organization;
use App\Models\OrganizationAppointment;
use App\Models\Student;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Navigation\NavigationCountsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

use function strtoupper;
use function trim;

/**
 * User administration (Kepala Kampus only via `manage-users` gate).
 *
 * @extends ResourceController<User>
 */
class UserController extends ResourceController {
    protected function modelClass(): string {
        return User::class;
    }

    protected function page(): string {
        return 'users/Index';
    }

    protected function singularLabel(): string {
        return 'Pengguna';
    }

    protected function searchableColumns(): array {
        return ['name', 'email', 'student.nim', 'campus.name'];
    }

    protected function defaultOrderColumn(): string {
        return 'name';
    }

    protected function eagerLoad(): array {
        return ['campus', 'internshipPartner', 'chairedOrganizations.activeChairAppointment', 'student'];
    }

    protected function baseQuery(): Builder {
        $query = parent::baseQuery();
        /** @var User|null $actor */
        $actor = Auth::user();

        if ($actor !== null && $actor->campus_id !== null) {
            $query->where('campus_id', $actor->campus_id);
        }

        return $query;
    }

    protected function transformRow(Model $model): array {
        /** @var User $model */
        $data = $model->toArray();
        $primaryOrg = $model->chairedOrganizations->first();

        $data['role_label'] = $model->role->label();
        $data['role_color'] = $model->role->color();
        $data['campus_name'] = $model->campus !== null ? $model->campus->name : 'Lintas Kampus';
        $data['status_label'] = $model->is_active ? 'Aktif' : 'Nonaktif';
        $data['status_color'] = $model->is_active ? 'green' : 'red';
        $data['organization_id'] = $primaryOrg?->id;
        $data['organization_name'] = $primaryOrg?->name;
        $data['organization_type'] = $primaryOrg?->type->value;
        $data['appointment_valid_from'] = $primaryOrg?->activeChairAppointment?->valid_from?->toDateString();
        $data['appointment_valid_until'] = $primaryOrg?->activeChairAppointment?->valid_until?->toDateString();
        $data['internship_partner_id'] = $model->internship_partner_id;
        $data['internship_partner_name'] = $model->internshipPartner?->name;
        $data['student_nim'] = $model->student?->nim;
        $data['organization_summary'] = match (true) {
            $model->isOrganizationChair() && $model->chairedOrganizations->isNotEmpty() => $model->chairedOrganizations
                ->pluck('name')
                ->implode(', '),
            $model->isInternshipPic() && $model->internshipPartner !== null => $model->internshipPartner->name,
            $model->isStudent() && $model->student !== null => "NIM {$model->student->nim}",
            default => '—',
        };

        return $data;
    }

    protected function filters(): array {
        return [
            'role' => [
                'label' => 'Peran',
                'options' => UserRole::options(),
            ],
        ];
    }

    protected function extraProps(): array {
        /** @var User|null $actor */
        $actor = Auth::user();
        $campusId = $actor?->campus_id;

        $countsByRole = User::query()
            ->when($campusId !== null, static fn (Builder $q): Builder => $q->where('campus_id', $campusId))
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $roleCounts = [];
        foreach (UserRole::cases() as $role) {
            $roleCounts[$role->value] = (int) ($countsByRole[$role->value] ?? 0);
        }

        return [
            'roleOptions' => UserRole::options(),
            'organizationTypeOptions' => OrganizationType::options(),
            'roleCounts' => $roleCounts,
            'campusOptions' => Campus::query()
                ->active()
                ->when($campusId !== null, static fn (Builder $q): Builder => $q->whereKey($campusId))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Campus $campus): array => ['value' => $campus->id, 'label' => $campus->name])
                ->all(),
            'internshipPartnerOptions' => InternshipPartner::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (InternshipPartner $partner): array => ['value' => $partner->id, 'label' => $partner->name])
                ->all(),
        ];
    }

    protected function rules(?int $id = null): array {
        $orgChairValue = UserRole::OrganizationChair->value;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => $id === null
                ? ['required', 'string', 'min:8']
                : ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],
            'internship_partner_id' => ['nullable', 'integer', 'exists:internship_partners,id'],
            'is_active' => ['boolean'],
            'organization_name' => ['nullable', "required_if:role,$orgChairValue", 'string', 'max:160'],
            'organization_type' => ['nullable', Rule::enum(OrganizationType::class)],
            'appointment_valid_from' => ['nullable', 'date'],
            'appointment_valid_until' => ['nullable', 'date', 'after_or_equal:appointment_valid_from'],
            'create_student_profile' => ['boolean'],
            'nim' => ['nullable', 'required_if:create_student_profile,true', 'string', 'max:40', Rule::unique('students', 'nim')],
            'study_program' => ['nullable', 'required_if:create_student_profile,true', 'string', 'max:120'],
            'entry_year' => ['nullable', 'required_if:create_student_profile,true', 'integer', 'min:2000', 'max:2100'],
        ];
    }

    public function store(Request $request): RedirectResponse {
        $validated = $request->validate($this->rules());
        $userData = $this->mutateData($validated);

        if (
            ($validated['role'] ?? null) === UserRole::Student->value
            && (bool) ($validated['create_student_profile'] ?? false)
            && ($userData['campus_id'] ?? null) === null
        ) {
            throw ValidationException::withMessages([
                'campus_id' => 'Kampus wajib dipilih jika sekaligus membuat profil Awardee.',
            ]);
        }

        /** @var User $user */
        $user = DB::transaction(function () use ($userData, $validated): User {
            /** @var User $created */
            $created = User::create($userData);
            $created->forceFill(['email_verified_at' => now()])->save();
            $this->syncRoleCompanionRecords($created, $validated, true);

            return $created;
        });

        $this->afterStore($user);

        /** @var User|null $actor */
        $actor = Auth::user();
        if ($actor !== null) {
            NavigationCountsService::forgetForUser($actor->id);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Akun {$user->name} ({$user->role->label()}) berhasil ditambahkan.",
        ]);

        return back();
    }

    public function update(Request $request, string $id): RedirectResponse {
        /** @var User $model */
        $model = $this->baseQuery()->findOrFail($id);

        $validated = $request->validate($this->rules((int) $id));
        $userData = $this->mutateData($validated, (int) $id);
        $original = $model->getRawOriginal();

        DB::transaction(function () use ($model, $userData, $validated): void {
            $model->update($userData);
            $this->syncRoleCompanionRecords($model, $validated, false);
        });

        $this->afterUpdate($model, $original);

        /** @var User|null $actor */
        $actor = Auth::user();
        if ($actor !== null) {
            NavigationCountsService::forgetForUser($actor->id);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Data pengguna {$model->name} diperbarui.",
        ]);

        return back();
    }

    protected function mutateData(array $data, ?int $id = null): array {
        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        /** @var User|null $actor */
        $actor = Auth::user();
        if ($actor !== null && $actor->campus_id !== null) {
            $data['campus_id'] = $actor->campus_id;
        }

        if (($data['role'] ?? null) !== UserRole::InternshipPic->value) {
            $data['internship_partner_id'] = null;
        }

        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        unset(
            $data['organization_name'],
            $data['organization_type'],
            $data['appointment_valid_from'],
            $data['appointment_valid_until'],
            $data['create_student_profile'],
            $data['nim'],
            $data['study_program'],
            $data['entry_year'],
        );

        return $data;
    }

    protected function afterStore(Model $model): void {
        /** @var User $model */
        AuditLogger::record('user.created', "Membuat akun pengguna: {$model->email} ({$model->role->label()}).", $model);
    }

    protected function afterUpdate(Model $model, array $original): void {
        /** @var User $model */
        AuditLogger::record('user.updated', "Memperbarui akun pengguna: {$model->email}.", $model);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncRoleCompanionRecords(User $user, array $validated, bool $isCreating): void {
        if ($user->role === UserRole::OrganizationChair) {
            $orgName = trim((string) ($validated['organization_name'] ?? ''));
            if ($orgName !== '') {
                $orgType = isset($validated['organization_type'])
                    ? OrganizationType::from((string) $validated['organization_type'])
                    : OrganizationType::Hima;

                $existingOrg = $user->chairedOrganizations()->first();
                if ($existingOrg instanceof Organization) {
                    $existingOrg->update([
                        'campus_id' => $user->campus_id,
                        'name' => $orgName,
                        'type' => $orgType,
                        'is_active' => $user->is_active,
                    ]);
                    $org = $existingOrg;
                } else {
                    $org = Organization::create([
                        'campus_id' => $user->campus_id,
                        'chair_user_id' => $user->id,
                        'code' => $this->generateUniqueOrganizationCode($orgName),
                        'name' => $orgName,
                        'type' => $orgType,
                        'is_active' => $user->is_active,
                    ]);
                }

                $validFrom = isset($validated['appointment_valid_from']) && $validated['appointment_valid_from'] !== ''
                    ? (string) $validated['appointment_valid_from']
                    : now()->startOfYear()->toDateString();
                $validUntil = isset($validated['appointment_valid_until']) && $validated['appointment_valid_until'] !== ''
                    ? (string) $validated['appointment_valid_until']
                    : null;

                $currentAppt = OrganizationAppointment::query()
                    ->where('organization_id', $org->id)
                    ->where('user_id', $user->id)
                    ->active()
                    ->latest('valid_from')
                    ->first();

                if ($currentAppt instanceof OrganizationAppointment) {
                    $currentAppt->update([
                        'valid_from' => $validFrom,
                        'valid_until' => $validUntil,
                        'is_active' => $user->is_active,
                    ]);
                } else {
                    OrganizationAppointment::query()
                        ->where('organization_id', $org->id)
                        ->active()
                        ->update(['is_active' => false, 'valid_until' => now()->toDateString()]);

                    OrganizationAppointment::create([
                        'organization_id' => $org->id,
                        'user_id' => $user->id,
                        'position_title' => 'Ketua Organisasi',
                        'valid_from' => $validFrom,
                        'valid_until' => $validUntil,
                        'is_active' => $user->is_active,
                        'appointed_by' => Auth::id(),
                    ]);
                }
            }

            return;
        }

        if (
            $isCreating
            && $user->role === UserRole::Student
            && (bool) ($validated['create_student_profile'] ?? false)
            && $user->campus_id !== null
        ) {
            Student::create([
                'user_id' => $user->id,
                'campus_id' => $user->campus_id,
                'nim' => trim((string) $validated['nim']),
                'study_program' => trim((string) $validated['study_program']),
                'entry_year' => (int) $validated['entry_year'],
                'status' => StudentStatus::Active,
            ]);
        }
    }

    private function generateUniqueOrganizationCode(string $name): string {
        $base = strtoupper(Str::slug($name, '-'));
        $prefix = Str::limit($base !== '' ? $base : 'ORG', 28, '');
        $candidate = $prefix;
        $counter = 1;

        while (Organization::withTrashed()->where('code', $candidate)->exists()) {
            $counter++;
            $candidate = Str::limit($prefix, 24, '') . '-' . $counter;
        }

        return $candidate;
    }
}
