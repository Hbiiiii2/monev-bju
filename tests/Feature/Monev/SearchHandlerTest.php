<?php

declare(strict_types=1);

namespace Tests\Feature\Monev;

use App\Enums\ChairApprovalStatus;
use App\Enums\ContributionFormType;
use App\Http\Middleware\ThrottleSearchRequests;
use App\Models\Campus;
use App\Models\CampusEvent;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\Organization;
use App\Models\OrganizationPortfolioEvent;
use App\Models\Student;
use App\Models\User;
use App\Support\SearchQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

use function mb_strlen;
use function str_repeat;
use function urlencode;

class SearchHandlerTest extends TestCase {
    use RefreshDatabase;

    public function test_search_query_normalizes_whitespace_and_caps_length(): void {
        $raw = "   Seminar   \t\n  Nasional   " . str_repeat('a', 150);
        $normalized = SearchQuery::normalize($raw);

        $this->assertSame(SearchQuery::MAX_LENGTH, mb_strlen($normalized));
        $this->assertStringStartsWith('Seminar Nasional ', $normalized);
        $this->assertSame('', SearchQuery::normalize("   \n\t  "));
        $this->assertSame('', SearchQuery::normalize(['invalid']));
    }

    public function test_resource_controller_escapes_wildcards_and_skips_extra_props_on_partial_search(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();
        $category = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::ParticipantDelegate,
        ]);

        CampusEvent::factory()->create(['campus_id' => $campus->id, 'is_active' => true]);

        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $category->id,
            'title' => 'Diskon 50% Workshop',
        ]);
        ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $category->id,
            'title' => 'Seminar Biasa Kampus',
        ]);

        // Wildcard '%' must only match the literal '%' row, not every row.
        $initial = $this->actingAs($studentUser)
            ->get(route('contributions.index', ['search' => '50%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('contributions/Index')
                ->has('items.data', 1)
                ->where('items.data.0.title', 'Diskon 50% Workshop')
                ->where('filters.search', '50%')
                ->has('campusEventOptions'),
            );

        $version = (string) ($initial->inertiaPage()['version'] ?? '');

        // Partial Inertia search reload must skip extraProps & navCounts to reduce server load.
        $this->actingAs($studentUser)
            ->get(route('contributions.index', ['search' => '50%']), [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
                'X-Inertia-Partial-Component' => 'contributions/Index',
                'X-Inertia-Partial-Data' => 'items,filters,facets,perPage',
            ])
            ->assertOk()
            ->assertJsonCount(1, 'props.items.data')
            ->assertJsonPath('props.items.data.0.title', 'Diskon 50% Workshop')
            ->assertJsonMissingPath('props.campusEventOptions')
            ->assertJsonMissingPath('props.navCounts');
    }

    public function test_organization_approval_search_escapes_wildcards_and_supports_partial_reload(): void {
        $campus = Campus::factory()->create();
        $chair = User::factory()->organizationChair()->create(['campus_id' => $campus->id]);
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);
        $period = EvaluationPeriod::factory()->create();
        $orgCat = ContributionCategory::factory()->create([
            'form_type' => ContributionFormType::Organization,
        ]);
        $org = Organization::factory()->create(['campus_id' => $campus->id, 'chair_user_id' => $chair->id]);

        $activity = ContributionActivity::factory()->create([
            'student_id' => $student->id,
            'evaluation_period_id' => $period->id,
            'contribution_category_id' => $orgCat->id,
            'organization_id' => $org->id,
            'organization_chair_user_id' => $chair->id,
        ]);

        OrganizationPortfolioEvent::factory()->create([
            'contribution_activity_id' => $activity->id,
            'event_name' => 'Hackathon_2026',
            'chair_approval_status' => ChairApprovalStatus::Pending,
        ]);
        OrganizationPortfolioEvent::factory()->create([
            'contribution_activity_id' => $activity->id,
            'event_name' => 'HackathonX2026',
            'chair_approval_status' => ChairApprovalStatus::Pending,
        ]);

        $initial = $this->actingAs($chair)
            ->get(route('organization-approvals.index'))
            ->assertOk();

        $version = (string) ($initial->inertiaPage()['version'] ?? '');

        // Literal '_' must not act as a single-character wildcard.
        $this->actingAs($chair)
            ->get(route('organization-approvals.index', ['search' => '_2026']), [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $version,
                'X-Inertia-Partial-Component' => 'organization-approvals/Index',
                'X-Inertia-Partial-Data' => 'events,search,statusFilter',
            ])
            ->assertOk()
            ->assertJsonCount(1, 'props.events')
            ->assertJsonPath('props.events.0.event_name', 'Hackathon_2026')
            ->assertJsonMissingPath('props.counts')
            ->assertJsonMissingPath('props.statusOptions');
    }

    public function test_report_study_program_search_escapes_wildcards_and_caps_length(): void {
        $campus = Campus::factory()->create();
        $head = User::factory()->campusHead()->create(['campus_id' => $campus->id]);

        Student::factory()->create(['campus_id' => $campus->id, 'study_program' => 'TI_Unggulan']);
        Student::factory()->create(['campus_id' => $campus->id, 'study_program' => 'TIXUnggulan']);

        $this->actingAs($head)
            ->get(route('reports.index', ['tab' => 'awardees', 'study_program' => 'TI_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('rows', 1)
                ->where('rows.0.study_program', 'TI_Unggulan')
                ->where('filters.study_program', 'TI_'),
            );

        $longQuery = str_repeat('x', 150);
        $this->actingAs($head)
            ->get(route('reports.index', ['tab' => 'awardees', 'study_program' => $longQuery]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('filters.study_program', str_repeat('x', SearchQuery::MAX_LENGTH)),
            );
    }

    public function test_api_search_normalizes_and_escapes_wildcards(): void {
        config(['api.token' => 'search-api-token']);

        $campus = Campus::factory()->create();
        Student::factory()->create(['nim' => '2026_001', 'campus_id' => $campus->id]);
        Student::factory()->create(['nim' => '2026X001', 'campus_id' => $campus->id]);

        $this->getJson('/api/v1/students?search=' . urlencode('  2026_001  '), [
            'Authorization' => 'Bearer search-api-token',
        ])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nim', '2026_001');
    }

    public function test_search_rate_limiter_throttles_burst_searches_without_blocking_normal_browsing(): void {
        $campus = Campus::factory()->create();
        $studentUser = User::factory()->student()->create(['campus_id' => $campus->id]);
        Student::factory()->create(['user_id' => $studentUser->id, 'campus_id' => $campus->id]);

        // Normal browsing without ?search= is never throttled even past MAX_ATTEMPTS.
        for ($i = 0; $i < ThrottleSearchRequests::MAX_ATTEMPTS + 5; $i++) {
            $this->actingAs($studentUser)
                ->get(route('contributions.index'))
                ->assertOk()
                ->assertHeaderMissing('X-RateLimit-Remaining');
        }

        // Burst search queries hit the per-user rate limit on attempt MAX_ATTEMPTS + 1.
        for ($i = 0; $i < ThrottleSearchRequests::MAX_ATTEMPTS; $i++) {
            $this->actingAs($studentUser)
                ->get(route('contributions.index', ['search' => 'seminar']))
                ->assertOk()
                ->assertHeader('X-RateLimit-Limit', (string) ThrottleSearchRequests::MAX_ATTEMPTS);
        }

        $this->actingAs($studentUser)
            ->get(route('contributions.index', ['search' => 'seminar']))
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_api_search_rate_limiter_returns_json_429_on_burst(): void {
        config(['api.token' => 'burst-api-token']);

        $headers = ['Authorization' => 'Bearer burst-api-token'];

        for ($i = 0; $i < ThrottleSearchRequests::MAX_ATTEMPTS; $i++) {
            $this->getJson('/api/v1/students?search=2026', $headers)
                ->assertOk();
        }

        $this->getJson('/api/v1/students?search=2026', $headers)
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonStructure(['message']);
    }
}
