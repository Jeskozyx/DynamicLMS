<?php

namespace Tests\Feature;

use App\Enums\DifficultyLevel;
use App\Enums\PracticeSessionStatus;
use App\Enums\QuestionType;
use App\Enums\RemedialStatus;
use App\Enums\UserRole;
use App\Models\Question;
use App\Models\RemedialRecommendation;
use App\Models\Skill;
use App\Models\User;
use App\Services\Adaptive\AdaptiveEngineService;
use Database\Seeders\LmsCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdaptiveEngineServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LmsCoreSeeder::class);
    }

    public function test_medium_to_hard_to_mastered_progression_follows_config_thresholds(): void
    {
        $student = User::factory()->role(UserRole::Student)->create();
        $skill = Skill::query()->where('code', 'MAT-STAT-01')->firstOrFail();
        $engine = app(AdaptiveEngineService::class);

        $session = $engine->startOrResumeSession($student, $skill);
        $this->assertSame(DifficultyLevel::Medium, $session->current_level);

        // 3 consecutive correct answers at Medium promote to Hard.
        for ($i = 1; $i <= 3; $i++) {
            $question = $engine->nextQuestion($session);
            $this->assertNotNull($question);
            $result = $engine->recordAttempt($session, $question, $this->correctAnswerPayload($question), 30);
            $this->assertTrue($result['is_correct']);

            if ($i < 3) {
                $this->assertSame(DifficultyLevel::Medium, $result['next_level']);
            } else {
                $this->assertSame(DifficultyLevel::Hard, $result['next_level']);
            }
        }

        // 4 consecutive correct answers at Hard complete the session as Mastered.
        for ($i = 1; $i <= 4; $i++) {
            $session->refresh();
            $question = $engine->nextQuestion($session);
            $this->assertNotNull($question);
            $result = $engine->recordAttempt($session, $question, $this->correctAnswerPayload($question), 40);
            $this->assertTrue($result['is_correct']);

            if ($i < 4) {
                $this->assertSame(PracticeSessionStatus::InProgress, $result['session_status']);
            } else {
                $this->assertSame(PracticeSessionStatus::Mastered, $result['session_status']);
            }
        }

        $session->refresh();
        $this->assertNotNull($session->finished_at);
        $this->assertNull($engine->nextQuestion($session));
    }

    public function test_wrong_answer_demotes_and_easy_streak_recovers_to_medium(): void
    {
        $student = User::factory()->role(UserRole::Student)->create();
        $skill = Skill::query()->where('code', 'MAT-BRSD-01')->firstOrFail();
        $engine = app(AdaptiveEngineService::class);

        $session = $engine->startOrResumeSession($student, $skill);
        $q1 = $engine->nextQuestion($session);
        $this->assertNotNull($q1);

        // Timeout on Medium counts as wrong and demotes to Easy.
        $timeoutResult = $engine->recordAttempt($session, $q1, null, 90, true);
        $this->assertFalse($timeoutResult['is_correct']);
        $this->assertTrue($timeoutResult['is_timeout']);
        $this->assertSame(DifficultyLevel::Easy, $timeoutResult['next_level']);

        // 2 consecutive correct answers on Easy promote back to Medium.
        for ($i = 1; $i <= 2; $i++) {
            $session->refresh();
            $q = $engine->nextQuestion($session);
            $this->assertNotNull($q);
            $res = $engine->recordAttempt($session, $q, $this->correctAnswerPayload($q), 25);
            $this->assertTrue($res['is_correct']);
            $this->assertSame($i === 2 ? DifficultyLevel::Medium : DifficultyLevel::Easy, $res['next_level']);
        }
    }

    public function test_six_wrong_answers_stop_session_and_generate_pending_remedial(): void
    {
        $student = User::factory()->role(UserRole::Student)->create();
        $skill = Skill::query()->where('code', 'MAT-SPLTV-01')->firstOrFail();
        $engine = app(AdaptiveEngineService::class);

        $session = $engine->startOrResumeSession($student, $skill);
        $lastResult = null;

        for ($i = 1; $i <= 6; $i++) {
            $session->refresh();
            $question = $engine->nextQuestion($session);
            $this->assertNotNull($question);
            $lastResult = $engine->recordAttempt($session, $question, $this->wrongAnswerPayload($question), 20);
            $this->assertFalse($lastResult['is_correct']);
        }

        $this->assertNotNull($lastResult);
        $this->assertSame(PracticeSessionStatus::NeedsRemedial, $lastResult['session_status']);
        $this->assertTrue($lastResult['remedial_created']);

        $remedial = RemedialRecommendation::query()
            ->where('student_id', $student->id)
            ->where('skill_id', $skill->id)
            ->first();

        $this->assertNotNull($remedial);
        $this->assertSame(RemedialStatus::Pending, $remedial->status);
        $this->assertStringContainsString('6 kesalahan', $remedial->reason_text);
    }

    private function correctAnswerPayload(Question $question): mixed
    {
        if ($question->type === QuestionType::Mcq) {
            return $question->options->firstWhere('is_correct', true)?->label ?? 'A';
        }

        $map = [];
        foreach ($question->options as $option) {
            $map[$option->label] = (bool) $option->is_correct;
        }

        return $map;
    }

    private function wrongAnswerPayload(Question $question): mixed
    {
        if ($question->type === QuestionType::Mcq) {
            return $question->options->firstWhere('is_correct', false)?->label ?? 'E';
        }

        $map = [];
        foreach ($question->options as $option) {
            $map[$option->label] = ! (bool) $option->is_correct;
        }

        return $map;
    }
}
