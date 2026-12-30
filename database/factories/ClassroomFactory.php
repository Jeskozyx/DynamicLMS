<?php

namespace Database\Factories;

use App\Models\Classroom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = fake()->randomElement([10, 11, 12]);

        return [
            'name' => "{$level} ELC ".fake()->randomElement(['A', 'B']),
            'level' => $level,
            'academic_year' => '2026/2027',
            'is_active' => true,
        ];
    }
}
