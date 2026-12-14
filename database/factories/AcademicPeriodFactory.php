<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AcademicSemester;
use App\Models\AcademicPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicPeriod>
 */
class AcademicPeriodFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        $startsAt = now()->startOfMonth();
        $endsAt = now()->addMonths(4)->endOfMonth();
        $year = (int) $startsAt->year;

        return [
            'code' => fake()->unique()->bothify("$year-##"),
            'name' => "Semester Ganjil $year/" . ($year + 1),
            'year' => $year,
            'semester' => AcademicSemester::Odd,
            'starts_at' => $startsAt->toDateString(),
            'ends_at' => $endsAt->toDateString(),
            'is_active' => true,
        ];
    }
}
