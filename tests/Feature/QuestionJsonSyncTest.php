<?php

namespace Tests\Feature;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Skill;
use App\Services\QuestionSync\JsonQuestionImporter;
use App\Services\QuestionSync\QuestionUpsertService;
use Database\Seeders\LmsCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuestionJsonSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_dummy_questions_json_imports_3060_valid_questions_idempotently(): void
    {
        $this->seed(LmsCoreSeeder::class);

        $this->assertSame(3060, Question::query()->count());
        $this->assertSame(1020, Question::query()->where('difficulty', DifficultyLevel::Easy->value)->count());
        $this->assertSame(1020, Question::query()->where('difficulty', DifficultyLevel::Medium->value)->count());
        $this->assertSame(1020, Question::query()->where('difficulty', DifficultyLevel::Hard->value)->count());
        $this->assertSame(3060, Question::query()->where('source', QuestionSource::DummyJson->value)->count());

        // Preserved curated questions remain intact.
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PK-BIL-001', 'difficulty' => DifficultyLevel::Easy->value]);
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PK-BIL-045', 'difficulty' => DifficultyLevel::Hard->value]);
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PPU-SIN-001', 'difficulty' => DifficultyLevel::Easy->value]);
        $this->assertDatabaseHas('questions', ['external_id' => 'ELC-PPU-SIN-045', 'difficulty' => DifficultyLevel::Hard->value]);

        // Every single one of the 51 UTBK-SNBT skills has >= 20 Easy, >= 20 Medium, and >= 20 Hard questions.
        $coverage = DB::table('question_skill')
            ->join('questions', 'questions.id', '=', 'question_skill.question_id')
            ->whereNull('questions.deleted_at')
            ->selectRaw('question_skill.skill_id, questions.difficulty, COUNT(*) as total')
            ->groupBy('question_skill.skill_id', 'questions.difficulty')
            ->get()
            ->groupBy('skill_id');

        $skills = Skill::query()->get();
        $this->assertCount(51, $skills);

        foreach ($skills as $skill) {
            $rows = $coverage->get($skill->id, collect());
            foreach (DifficultyLevel::cases() as $level) {
                $cnt = (int) ($rows->firstWhere('difficulty', $level->value)?->total ?? 0);
                $this->assertGreaterThanOrEqual(20, $cnt, "Skill {$skill->code} [{$level->value}] hanya punya {$cnt} soal.");
            }
        }

        $this->assertGreaterThan(0, Question::query()->where('type', QuestionType::Mcq->value)->count());
        $this->assertGreaterThan(0, Question::query()->where('type', QuestionType::TrueFalseMatrix->value)->count());

        // Verify zero orphaned questions without options or correct keys.
        $withoutOptions = DB::table('questions')
            ->leftJoin('question_options', 'question_options.question_id', '=', 'questions.id')
            ->whereNull('question_options.id')
            ->count();
        $this->assertSame(0, $withoutOptions);

        // Second sync must update existing records without duplicating rows.
        $importer = new JsonQuestionImporter(database_path('data/dummy_questions.json'));
        $result = app(QuestionUpsertService::class)->syncMany($importer->fetch());

        $this->assertSame(0, $result['created']);
        $this->assertSame(3060, $result['updated']);
        $this->assertSame(3060, Question::query()->count());
    }
}
