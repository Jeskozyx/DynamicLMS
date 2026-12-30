<?php

namespace Database\Factories;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'source' => QuestionSource::Local,
            'external_id' => null,
            'synced_at' => null,
            'type' => QuestionType::Mcq,
            'difficulty' => DifficultyLevel::Medium,
            'passage_text' => null,
            'stem' => fake()->sentence().'?',
            'image_path' => null,
            'time_limit_seconds' => 90,
            'key_concept' => fake()->sentence(),
            'solution_steps' => "1. Identifikasi data.\n2. Hitung hasil akhir.",
            'quick_trick' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
