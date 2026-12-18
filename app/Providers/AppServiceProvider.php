<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider {
    /**
     * Bootstrap any application services.
     */
    public function boot(): void {
        $this->defineGates();

        // Register bearer security for the OpenAPI docs. Done here (not in config/scramble.php)
        // because SecurityScheme objects are not serializable and would break config:cache.
        Scramble::afterOpenApiGenerated(static function (OpenApi $openApi): void {
            $openApi->secure(SecurityScheme::http('bearer'));
        });

        $this->configureDefaults();
    }

    private function defineGates(): void {
        Gate::define('manage-users', static fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('manage-campuses', static fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('manage-campus-setup', static fn (User $user): bool => $user->isSuperAdmin() || $user->isCampusHead());
        Gate::define('manage-students', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isCampusHead()
            || $user->isScholarshipStaff());
        Gate::define('view-students', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isCampusHead()
            || $user->isScholarshipStaff()
            || $user->isAcademicStaff());
        Gate::define('manage-scholarship-recipients', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isCampusHead()
            || $user->isScholarshipStaff());
        Gate::define('import-academic', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isAcademicStaff()
            || $user->isScholarshipStaff());
        Gate::define('submit-contribution', static fn (User $user): bool => $user->isStudent());
        Gate::define('review-contribution', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isCampusHead()
            || $user->isScholarshipStaff());
        Gate::define('approve-organization', static fn (User $user): bool => $user->isOrganizationChair());
        Gate::define('manage-internship', static fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('view-internship-management', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isScholarshipStaff()
            || $user->isAcademicStaff());
        Gate::define('view-internship', static fn (User $user): bool => !$user->isOrganizationChair() && !$user->isCampusHead());
        Gate::define('view-division-interns', static fn (User $user): bool => $user->isInternshipPic());
        Gate::define('submit-logbook', static fn (User $user): bool => $user->isStudent());
        Gate::define('review-logbook', static fn (User $user): bool => $user->isInternshipPic());
        Gate::define('manage-monthly-evaluation', static fn (User $user): bool => $user->isInternshipPic());
        Gate::define('prepare-evaluations', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isCampusHead()
            || $user->isScholarshipStaff());
        Gate::define('manage-evaluations', static fn (User $user): bool => $user->isSuperAdmin() || $user->isCampusHead());
        Gate::define('review-academic-decisions', static fn (User $user): bool => $user->isAcademicStaff());
        Gate::define('manage-appeals', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isCampusHead()
            || $user->isScholarshipStaff()
            || $user->isAcademicStaff());
        Gate::define('view-reports', static fn (User $user): bool => $user->isSuperAdmin()
            || $user->isCampusHead()
            || $user->isScholarshipStaff()
            || $user->isAcademicStaff());
        Gate::define('view-audit-logs', static fn (User $user): bool => $user->isSuperAdmin() || $user->isScholarshipStaff());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void {
        Date::use(CarbonImmutable::class);

        Model::preventLazyLoading(!$this->app->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
