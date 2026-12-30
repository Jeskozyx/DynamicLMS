<?php

namespace Database\Factories;

use App\Models\Skill;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'topic_id' => Topic::factory(),
            'code' => strtoupper(fake()->unique()->lexify('SKL-???-##')),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'sort_order' => 1,
        ];
    }
}
