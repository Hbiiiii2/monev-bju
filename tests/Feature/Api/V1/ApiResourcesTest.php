<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Campus;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiResourcesTest extends TestCase {
    use RefreshDatabase;

    private const string TOKEN = 'test-token';

    protected function setUp(): void {
        parent::setUp();

        config(['api.token' => self::TOKEN]);
    }

    /**
     * @return array<string, string>
     */
    private function auth(): array {
        return ['Authorization' => 'Bearer ' . self::TOKEN];
    }

    public function test_every_resource_requires_the_token(): void {
        foreach ([
            'users',
            'campuses',
            'students',
            'evaluation-periods',
            'academic-records',
            'performance-summaries',
        ] as $resource) {
            $this->getJson("/api/v1/$resource")->assertUnauthorized();
        }
    }

    public function test_students_can_be_listed_searched_and_include_campus(): void {
        $campus = Campus::factory()->create(['name' => 'Kampus Utama']);
        $student = Student::factory()->create(['nim' => '2026999001', 'campus_id' => $campus->id]);
        Student::factory()->create(['nim' => '2026000002', 'campus_id' => $campus->id]);

        $this->getJson('/api/v1/students?search=2026999', $this->auth())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nim', '2026999001');

        $this->getJson("/api/v1/students/{$student->id}?include=campus", $this->auth())
            ->assertOk()
            ->assertJsonPath('data.campus.name', 'Kampus Utama');
    }
}
