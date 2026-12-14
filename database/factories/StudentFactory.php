<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StudentStatus;
use App\Models\Campus;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'user_id' => User::factory()->student(),
            'campus_id' => Campus::factory(),
            'nim' => fake()->unique()->numerify('2024######'),
            'study_program' => fake()->randomElement(['Teknik Informatika', 'Sistem Informasi', 'Manajemen', 'Akuntansi']),
            'entry_year' => fake()->numberBetween(2021, 2025),
            'status' => StudentStatus::Active,
        ];
    }
}
