<?php

namespace Tests\Feature;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use App\Livewire\Tutor\QuestionBankPreview;
use App\Livewire\Tutor\QuestionForm;
use App\Models\Question;
use App\Models\Skill;
use App\Models\User;
use App\Services\Adaptive\AdaptiveEngineService;
use Database\Seeders\CleanStartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class TutorQuestionAuthoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CleanStartSeeder::class);
    }

    public function test_only_tutor_and_admin_can_access_question_authoring_and_template_routes(): void
    {
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $parent = User::query()->where('email', 'ortu@konstanta.test')->firstOrFail();
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@konstanta.test')->firstOrFail();
        $question = Question::query()->firstOrFail();

        $this->actingAs($student)->get(route('tutor.questions.create'))->assertForbidden();
        $this->actingAs($student)->get(route('tutor.questions.template'))->assertForbidden();
        $this->actingAs($student)->get(route('tutor.questions.edit', $question))->assertForbidden();

        $this->actingAs($parent)->get(route('tutor.questions.create'))->assertForbidden();
        $this->actingAs($parent)->get(route('tutor.questions.template'))->assertForbidden();

        $this->actingAs($tutor)->get(route('tutor.questions.create'))->assertOk()->assertSee('Buat Soal Baru per Materi');
        $this->actingAs($admin)->get(route('tutor.questions.create'))->assertOk();
    }

    public function test_tutor_can_download_difficulty_divided_json_template_and_import_it(): void
    {
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();

        $response = $this->actingAs($tutor)->get(route('tutor.questions.template'));
        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'attachment; filename="template-soal-konstanta.json"');

        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertCount(3, $payload);
        $this->assertSame(['easy', 'medium', 'hard'], array_column($payload, 'difficulty'));

        $beforeCount = Question::query()->count();
        $fakeUpload = UploadedFile::fake()->createWithContent(
            'template-soal-konstanta.json',
            (string) $response->getContent()
        );

        Livewire::actingAs($tutor)
            ->test(QuestionBankPreview::class)
            ->set('importFile', $fakeUpload)
            ->call('importJson')
            ->assertHasNoErrors()
            ->assertSee('3 soal diproses');

        $this->assertSame($beforeCount + 3, Question::query()->count());
        $this->assertDatabaseHas('questions', [
            'external_id' => 'ELC-PU-SBK-061',
            'source' => QuestionSource::Local->value,
            'difficulty' => DifficultyLevel::Easy->value,
        ]);
        $this->assertDatabaseHas('questions', [
            'external_id' => 'ELC-PK-ALJ-061',
            'source' => QuestionSource::Local->value,
            'difficulty' => DifficultyLevel::Medium->value,
        ]);
        $this->assertDatabaseHas('questions', [
            'external_id' => 'ELC-PM-STD-061',
            'source' => QuestionSource::Local->value,
            'difficulty' => DifficultyLevel::Hard->value,
            'type' => QuestionType::TrueFalseMatrix->value,
        ]);
    }

    public function test_tutor_can_create_edit_and_delete_local_questions_using_templates(): void
    {
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $statSkill = Skill::query()->where('code', 'PM-STD')->firstOrFail();
        $statSkill2 = Skill::query()->where('code', 'PK-STP')->firstOrFail();

        Livewire::actingAs($tutor)
            ->test(QuestionForm::class)
            ->set('selectedTopicId', $statSkill->topic_id)
            ->set('primarySkillId', $statSkill->id)
            ->assertSet('externalId', 'ELC-PM-STD-061')
            ->set('secondarySkillIds', [$statSkill2->id])
            ->call('applyTemplate', 'easy_mcq')
            ->set('stem', 'Berapakah titik tengah dari kelas interval 71 sampai 80?')
            ->set('options.2.content', '75,5')
            ->call('save', false)
            ->assertHasNoErrors()
            ->assertRedirect(route('tutor.questions'));

        $created = Question::query()->where('external_id', 'ELC-PM-STD-061')->with(['options', 'skills'])->firstOrFail();
        $this->assertSame(QuestionSource::Local, $created->source);
        $this->assertSame(DifficultyLevel::Easy, $created->difficulty);
        $this->assertSame(QuestionType::Mcq, $created->type);
        $this->assertSame(90, $created->time_limit_seconds);
        $this->assertSame('C', $created->options->firstWhere('is_correct', true)?->label);
        $this->assertTrue($created->skills->contains('id', $statSkill->id));
        $this->assertTrue($created->skills->contains('id', $statSkill2->id));

        // Edit the newly created question into Hard True/False Matrix.
        Livewire::actingAs($tutor)
            ->test(QuestionForm::class, ['question' => $created])
            ->set('difficulty', 'hard')
            ->set('type', 'true_false_matrix')
            ->set('options.0.content', 'Pernyataan 1 benar.')
            ->set('options.1.content', 'Pernyataan 2 salah.')
            ->set('options.2.content', 'Pernyataan 3 benar.')
            ->call('setStatementTruth', 0, true)
            ->call('setStatementTruth', 1, false)
            ->call('setStatementTruth', 2, true)
            ->call('save', false)
            ->assertHasNoErrors()
            ->assertRedirect(route('tutor.questions'));

        $created->refresh()->load('options');
        $this->assertSame(DifficultyLevel::Hard, $created->difficulty);
        $this->assertSame(QuestionType::TrueFalseMatrix, $created->type);
        $this->assertCount(3, $created->options);

        // Delete local question via Bank Soal confirmation flow.
        Livewire::actingAs($tutor)
            ->test(QuestionBankPreview::class)
            ->call('confirmDelete', $created->id)
            ->call('deleteConfirmed')
            ->assertSee('berhasil dihapus');

        $this->assertSoftDeleted('questions', ['id' => $created->id]);
    }

    public function test_tutor_can_save_and_create_another_and_student_adaptive_engine_uses_new_question(): void
    {
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();
        $skill = Skill::query()->where('code', 'PU-SBK')->firstOrFail();

        Livewire::actingAs($tutor)
            ->test(QuestionForm::class)
            ->set('selectedTopicId', $skill->topic_id)
            ->set('primarySkillId', $skill->id)
            ->assertSet('externalId', 'ELC-PU-SBK-061')
            ->call('applyTemplate', 'medium_mcq')
            ->set('stem', 'Jika semua siswa ELC rajin berlatih dan Bima siswa ELC, maka?')
            ->set('options.1.content', 'Bima rajin berlatih.')
            ->call('save', true)
            ->assertHasNoErrors()
            ->assertSee('ELC-PU-SBK-061')
            ->assertSet('externalId', 'ELC-PU-SBK-062')
            ->assertSet('stem', '')
            ->assertSet('difficulty', 'medium');

        $newQuestion = Question::query()->where('external_id', 'ELC-PU-SBK-061')->with('options')->firstOrFail();
        $engine = app(AdaptiveEngineService::class);
        $session = $engine->startOrResumeSession($student, $skill, true);
        $next = $engine->nextQuestion($session);

        $this->assertNotNull($next);
        $this->assertSame(DifficultyLevel::Medium, $next->difficulty);
        $this->assertTrue($engine->evaluateAnswer($newQuestion, 'B'));
        $this->assertFalse($engine->evaluateAnswer($newQuestion, 'A'));
    }

    public function test_readonly_external_questions_cannot_be_edited_or_deleted(): void
    {
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $question = Question::query()->firstOrFail();
        $question->update(['source' => QuestionSource::ApiPusat]);

        $this->actingAs($tutor)
            ->get(route('tutor.questions.edit', $question))
            ->assertForbidden();

        Livewire::actingAs($tutor)
            ->test(QuestionBankPreview::class)
            ->call('confirmDelete', $question->id)
            ->assertForbidden();
    }

    public function test_tutor_can_reload_dummy_questions_idempotently_from_bank_soal_button(): void
    {
        $tutor = User::query()->where('email', 'tutor@konstanta.test')->firstOrFail();
        $student = User::query()->where('email', 'siswa2@konstanta.test')->firstOrFail();

        Livewire::actingAs($student)
            ->test(QuestionBankPreview::class)
            ->call('syncDummyQuestions')
            ->assertForbidden();

        Question::query()->forceDelete();
        $this->assertSame(0, Question::query()->count());

        Livewire::actingAs($tutor)
            ->test(QuestionBankPreview::class)
            ->call('syncDummyQuestions')
            ->assertHasNoErrors()
            ->assertSee('3060 soal diproses (3060 baru, 0 diperbarui/dipulihkan)');

        $this->assertSame(3060, Question::query()->count());

        // Second click must remain idempotent with 0 duplicates.
        Livewire::actingAs($tutor)
            ->test(QuestionBankPreview::class)
            ->call('syncDummyQuestions')
            ->assertHasNoErrors()
            ->assertSee('3060 soal diproses (0 baru, 3060 diperbarui/dipulihkan)');

        $this->assertSame(3060, Question::query()->count());
    }
}
