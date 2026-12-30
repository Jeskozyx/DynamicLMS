<?php

namespace Tests\Feature;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Services\QuestionSync\JsonQuestionImporter;
use App\Services\QuestionSync\QuestionUpsertService;
use Database\Seeders\LmsCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionJsonSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_dummy_questions_json_imports_135_valid_questions_idempotently(): void
    {
        $this->seed(LmsCoreSeeder::class);

        $this->assertSame(135, Question::query()->count());
        $this->assertSame(45, Question::query()->where('difficulty', DifficultyLevel::Easy->value)->count());
        $this->assertSame(45, Question::query()->where('difficulty', DifficultyLevel::Medium->value)->count());
        $this->assertSame(45, Question::query()->where('difficulty', DifficultyLevel::Hard->value)->count());
        $this->assertSame(135, Question::query()->where('source', QuestionSource::DummyJson->value)->count());
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PK-BIL-001', 'difficulty' => DifficultyLevel::Easy->value]);
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PK-BIL-045', 'difficulty' => DifficultyLevel::Hard->value]);
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PPU-SIN-001', 'difficulty' => DifficultyLevel::Easy->value]);
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PPU-SIN-045', 'difficulty' => DifficultyLevel::Hard->value]);

        $this->assertGreaterThan(0, Question::query()->where('type', QuestionType::Mcq->value)->count());
        $this->assertGreaterThan(0, Question::query()->where('type', QuestionType::TrueFalseMatrix->value)->count());

        $questions = Question::query()->with(['options', 'skills'])->get();

        foreach ($questions as $question) {
            $this->assertGreaterThanOrEqual(2, $question->options->count(), "Soal {$question->external_id} harus memiliki minimal 2 opsi.");
            $this->assertGreaterThanOrEqual(1, $question->options->where('is_correct', true)->count(), "Soal {$question->external_id} harus memiliki kunci benar.");
            $this->assertGreaterThanOrEqual(1, $question->skills->count(), "Soal {$question->external_id} harus terpetakan di Q-Matrix.");
        }

        // Second sync must update existing records without duplicating rows.
        $importer = new JsonQuestionImporter(database_path('data/dummy_questions.json'));
        $result = app(QuestionUpsertService::class)->syncMany($importer->fetch());

        $this->assertSame(0, $result['created']);
        $this->assertSame(135, $result['updated']);
        $this->assertSame(135, Question::query()->count());
    }
}
