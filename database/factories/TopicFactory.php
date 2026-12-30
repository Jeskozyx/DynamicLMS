<?php

namespace Database\Factories;

use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Topic>
 */
class TopicFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'code' => strtoupper(fake()->unique()->lexify('TOP-???')),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'sort_order' => 1,
        ];
    }
}
