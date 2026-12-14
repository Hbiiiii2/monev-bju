<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Navigation\NavigationCountsService;
use App\Support\DateTimeFormat;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware {
    protected $rootView = 'app';

    public function version(Request $request): ?string {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array {
        $user = $request->user();
        $organizationTerm = null;
        if ($user !== null) {
            $relations = [];
            if ($user->campus_id !== null) {
                $relations[] = 'campus';
            }
            if ($user->internship_partner_id !== null) {
                $relations[] = 'internshipPartner';
            }
            if ($user->isOrganizationChair()) {
                $relations[] = 'chairedOrganizations.activeChairAppointment';
            }
            if ($relations !== []) {
                $user->loadMissing($relations);
            }
            if ($user->isOrganizationChair()) {
                $firstOrg = $user->chairedOrganizations->first();
                $appt = $firstOrg?->activeChairAppointment;
                if ($appt !== null) {
                    $fromStr = DateTimeFormat::displayDate($appt->valid_from);
                    $untilStr = $appt->valid_until !== null ? DateTimeFormat::displayDate($appt->valid_until) : 'Sekarang';
                    $organizationTerm = "$fromStr – $untilStr";
                }
            }
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'displayTimezone' => config('app.display_timezone'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'campus_id' => $user->campus_id,
                    'campus_name' => $user->campus?->name,
                    'internship_partner_id' => $user->internship_partner_id,
                    'internship_partner_name' => $user->internshipPartner?->name,
                    'organization_names' => $user->isOrganizationChair()
                        ? $user->chairedOrganizations->pluck('name')->values()->all()
                        : [],
                    'organization_term' => $organizationTerm,
                    'is_active' => $user->is_active,
                    'dark_mode' => $user->dark_mode,
                    'avatar' => $user->avatar,
                ] : null,
            ],
            'sidebarOpen' => !$request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'navCounts' => static fn (): array => $user ? (new NavigationCountsService)->counts($user) : [],
        ];
    }
}
