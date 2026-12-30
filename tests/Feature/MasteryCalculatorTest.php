<?php

namespace Tests\Feature;

use App\Enums\DifficultyLevel;
use App\Enums\MasteryStatus;
use App\Enums\PracticeMode;
use App\Enums\PracticeSessionStatus;
use App\Enums\UserRole;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionAttempt;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\Mastery\MasteryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MasteryCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_mastery_service_categorizes_scores_across_all_three_thresholds(): void
    {
        $student = User::factory()->role(UserRole::Student)->create();
        $subject = Subject::factory()->create();
        $topic = Topic::factory()->create(['subject_id' => $subject->id]);

        $skillMastered = Skill::factory()->create(['topic_id' => $topic->id]);
        $skillDeveloping = Skill::factory()->create(['topic_id' => $topic->id]);
        $skillAttention = Skill::factory()->create(['topic_id' => $topic->id]);

        $this->seedAttempts($student, $subject, $skillMastered, [true, true, true, false]);      // 75% -> Mastered
        $this->seedAttempts($student, $subject, $skillDeveloping, [true, true, false, false]);  // 50% -> Developing
        $this->seedAttempts($student, $subject, $skillAttention, [true, false, false, false]);  // 25% -> NeedsAttention

        $service = app(MasteryService::class);
        $mastered = $service->recalculateForStudentSkill($student, $skillMastered);
        $developing = $service->recalculateForStudentSkill($student, $skillDeveloping);
        $attention = $service->recalculateForStudentSkill($student, $skillAttention);

        $this->assertEquals(75.0, $mastered->score);
        $this->assertSame(MasteryStatus::Mastered, $mastered->status);
        $this->assertSame(4, $mastered->total_attempts);

        $this->assertEquals(50.0, $developing->score);
        $this->assertSame(MasteryStatus::Developing, $developing->status);

        $this->assertEquals(25.0, $attention->score);
        $this->assertSame(MasteryStatus::NeedsAttention, $attention->status);
    }

    /**
     * @param  list<bool>  $results
     */
    private function seedAttempts(User $student, Subject $subject, Skill $skill, array $results): void
    {
        $session = PracticeSession::query()->create([
            'student_id' => $student->id,
            'skill_id' => $skill->id,
            'topic_id' => $skill->topic_id,
            'mode' => PracticeMode::Adaptive,
            'current_level' => DifficultyLevel::Medium,
            'status' => PracticeSessionStatus::Completed,
            'started_at' => Carbon::now()->subMinutes(10),
            'finished_at' => Carbon::now(),
        ]);

        foreach ($results as $index => $isCorrect) {
            $question = Question::factory()->create(['subject_id' => $subject->id]);
            $question->skills()->attach($skill->id, ['is_primary' => true]);

            QuestionAttempt::query()->create([
                'session_id' => $session->id,
                'student_id' => $student->id,
                'question_id' => $question->id,
                'difficulty_at_attempt' => DifficultyLevel::Medium,
                'selected_answer_json' => ['label' => 'A'],
                'is_correct' => $isCorrect,
                'is_timeout' => false,
                'duration_seconds' => 40,
                'answered_at' => Carbon::now()->subMinutes(count($results) - $index),
            ]);
        }
    }
}
