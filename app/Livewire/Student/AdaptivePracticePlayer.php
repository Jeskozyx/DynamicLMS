<?php

namespace App\Livewire\Student;

use App\Enums\DifficultyLevel;
use App\Enums\PracticeSessionStatus;
use App\Enums\QuestionType;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Skill;
use App\Services\Adaptive\AdaptiveEngineService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Latihan Adaptif Berjenjang')]
class AdaptivePracticePlayer extends Component
{
    public Skill $skill;

    public int $sessionId;

    public ?int $currentQuestionId = null;

    public string $selectedOption = '';

    /** @var array<string, bool> */
    public array $matrixAnswers = [];

    /** @var array<string, mixed>|null */
    public ?array $lastFeedback = null;

    public bool $showingSummary = false;

    public function mount(Skill $skill, AdaptiveEngineService $engine): void
    {
        $this->skill = $skill->load(['topic.subject', 'prerequisites']);
        $student = auth()->user();
        abort_if($student === null, 403);

        $session = $engine->startOrResumeSession($student, $this->skill);
        $this->sessionId = $session->id;

        $this->loadNextQuestion($engine);
    }

    public function setMatrixAnswer(string $label, bool $value): void
    {
        if ($this->lastFeedback !== null) {
            return;
        }

        $this->matrixAnswers[$label] = $value;
    }

    public function submitAnswer(AdaptiveEngineService $engine, int $durationSeconds = 0): void
    {
        if ($this->lastFeedback !== null || $this->currentQuestionId === null) {
            return;
        }

        $session = PracticeSession::query()->findOrFail($this->sessionId);
        $question = Question::query()->with(['options', 'skills'])->findOrFail($this->currentQuestionId);

        if ($question->type === QuestionType::Mcq) {
            if ($this->selectedOption === '') {
                $this->addError('answer', 'Pilih salah satu opsi jawaban terlebih dahulu sebelum memeriksa jawaban.');

                return;
            }
            $payload = $this->selectedOption;
        } else {
            if (count($this->matrixAnswers) < $question->options->count()) {
                $this->addError('answer', 'Tentukan Benar atau Salah untuk seluruh pernyataan terlebih dahulu.');

                return;
            }
            $payload = $this->matrixAnswers;
        }

        $this->resetValidation();
        $result = $engine->recordAttempt($session, $question, $payload, max(1, $durationSeconds), false);
        $this->storeFeedback($result);
    }

    public function submitTimeout(AdaptiveEngineService $engine, int $durationSeconds = 0): void
    {
        if ($this->lastFeedback !== null || $this->currentQuestionId === null) {
            return;
        }

        $session = PracticeSession::query()->findOrFail($this->sessionId);
        $question = Question::query()->with(['options', 'skills'])->findOrFail($this->currentQuestionId);

        $result = $engine->recordAttempt(
            $session,
            $question,
            null,
            $durationSeconds > 0 ? $durationSeconds : $question->time_limit_seconds,
            true
        );
        $this->storeFeedback($result);
    }

    public function nextQuestion(AdaptiveEngineService $engine): void
    {
        $session = PracticeSession::query()->findOrFail($this->sessionId);

        if ($session->status !== PracticeSessionStatus::InProgress) {
            $this->showingSummary = true;
            $this->lastFeedback = null;
            $this->currentQuestionId = null;

            return;
        }

        $this->lastFeedback = null;
        $this->selectedOption = '';
        $this->matrixAnswers = [];
        $this->loadNextQuestion($engine);
    }

    public function startNewSession(AdaptiveEngineService $engine): void
    {
        $student = auth()->user();
        abort_if($student === null, 403);

        $session = $engine->startOrResumeSession($student, $this->skill, forceNew: true);
        $this->sessionId = $session->id;
        $this->lastFeedback = null;
        $this->selectedOption = '';
        $this->matrixAnswers = [];
        $this->showingSummary = false;

        $this->loadNextQuestion($engine);
    }

    public function render(): View
    {
        $session = PracticeSession::query()
            ->with(['attempts.question.options', 'skill.topic'])
            ->findOrFail($this->sessionId);

        $currentQuestion = $this->currentQuestionId
            ? Question::query()->with(['options', 'skills'])->find($this->currentQuestionId)
            : null;

        $attempts = $session->attempts;
        $correctCount = $attempts->where('is_correct', true)->count();
        $wrongCount = $attempts->where('is_correct', false)->count();
        $timeoutCount = $attempts->where('is_timeout', true)->count();

        $mastery = auth()->user()
            ? auth()->user()->skillMasteries()->where('skill_id', $this->skill->id)->first()
            : null;

        $canSubmit = false;
        if ($currentQuestion !== null && $this->lastFeedback === null) {
            $canSubmit = $currentQuestion->type === QuestionType::Mcq
                ? $this->selectedOption !== ''
                : count($this->matrixAnswers) >= $currentQuestion->options->count();
        }

        return view('livewire.student.adaptive-practice-player', [
            'session' => $session,
            'currentQuestion' => $currentQuestion,
            'levels' => DifficultyLevel::cases(),
            'canSubmit' => $canSubmit,
            'attemptNumber' => $this->lastFeedback !== null ? $attempts->count() : $attempts->count() + 1,
            'correctCount' => $correctCount,
            'wrongCount' => $wrongCount,
            'timeoutCount' => $timeoutCount,
            'stopWrongLimit' => (int) config('lms.adaptive.stop_for_remedial_wrong_count', 6),
            'mastery' => $mastery,
        ]);
    }

    private function loadNextQuestion(AdaptiveEngineService $engine): void
    {
        $session = PracticeSession::query()->findOrFail($this->sessionId);
        $question = $engine->nextQuestion($session);

        if ($question === null) {
            $engine->completeIfPoolExhausted($session);
            $this->currentQuestionId = null;
            $this->showingSummary = true;

            return;
        }

        $this->currentQuestionId = $question->id;
        $this->showingSummary = false;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function storeFeedback(array $result): void
    {
        $this->lastFeedback = [
            'is_correct' => (bool) $result['is_correct'],
            'is_timeout' => (bool) $result['is_timeout'],
            'previous_level' => $result['previous_level']->value,
            'previous_level_label' => $result['previous_level']->label(),
            'next_level' => $result['next_level']->value,
            'next_level_label' => $result['next_level']->label(),
            'session_status' => $result['session_status']->value,
            'transition_reason' => (string) $result['transition_reason'],
            'remedial_created' => (bool) $result['remedial_created'],
            'mastery_score' => $result['mastery']?->score,
            'previous_mastery_score' => $result['previous_mastery_score'] ?? null,
            'mastery_delta' => $result['mastery_delta'] ?? null,
            'mastery_status' => $result['mastery']?->status?->value,
        ];
    }
}
