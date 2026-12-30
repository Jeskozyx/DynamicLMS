<?php

namespace Database\Seeders;

use App\Services\QuestionSync\JsonQuestionImporter;
use App\Services\QuestionSync\QuestionUpsertService;
use Illuminate\Database\Seeder;

class QuestionJsonSeeder extends Seeder
{
    public function run(QuestionUpsertService $upsertService): void
    {
        $importer = new JsonQuestionImporter(database_path('data/dummy_questions.json'));
        $upsertService->syncMany($importer->fetch());
    }
}
