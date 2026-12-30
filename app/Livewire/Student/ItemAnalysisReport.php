<?php

namespace App\Livewire\Student;

use App\Enums\UserRole;
use App\Models\PracticeSession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Rapor & Analisis Butir Soal')]
class ItemAnalysisReport extends Component
{
    public ?int $selectedSessionId = null;

    public string $outcomeFilter = 'all';

    public string $skillFilter = 'all';

    public ?int $expandedAttemptId = null;

    public function mount(?PracticeSession $session = null): void
    {
        if ($session !== null && $session->exists) {
            $this->selectedSessionId = $session->id;
        }
    }

    public function selectSession(int $sessionId): void
    {
        $this->selectedSessionId = $sessionId;
        $this->outcomeFilter = 'all';
        $this->skillFilter = 'all';
        $this->expandedAttemptId = null;
    }

    public function setOutcomeFilter(string $filter): void
    {
        $this->outcomeFilter = $filter;
        $this->expandedAttemptId = null;
    }

    public function toggleAttemptDetail(int $attemptId): void
    {
        $this->expandedAttemptId = $this->expandedAttemptId === $attemptId ? null : $attemptId;
    }

    public function render(): View
    {
        $user = auth()->user();
        $isTutorOrAdmin = $user && in_array($user->role, [UserRole::Tutor, UserRole::Admin], true);

        $sessionsQuery = PracticeSession::query()
            ->with(['skill.topic', 'student'])
            ->withCount('attempts')
            ->latest('started_at')
            ->latest('id');

        if (! $isTutorOrAdmin && $user !== null) {
            $sessionsQuery->where('student_id', $user->id);
        }

        $sessions = $sessionsQuery->limit(20)->get();

        $activeSession = $this->selectedSessionId
            ? PracticeSession::query()
                ->with(['student', 'skill.topic', 'attempts.question.options', 'attempts.question.skills'])
                ->find($this->selectedSessionId)
            : $sessions->first()?->load(['student', 'skill.topic', 'attempts.question.options', 'attempts.question.skills']);

        if ($activeSession !== null && $this->selectedSessionId === null) {
            $this->selectedSessionId = $activeSession->id;
        }

        $allAttempts = $activeSession ? $activeSession->attempts->sortBy('id')->values() : collect();

        $availableSkills = $allAttempts
            ->flatMap(static fn ($attempt) => $attempt->question->skills)
            ->unique('id')
            ->values();

        $filteredAttempts = $allAttempts->filter(function ($attempt): bool {
            if ($this->outcomeFilter === 'wrong' && $attempt->is_correct) {
                return false;
            }

            if ($this->skillFilter !== 'all' && ! $attempt->question->skills->contains('code', $this->skillFilter)) {
                return false;
            }

            return true;
        })->values();

        $totalCount = $allAttempts->count();
        $correctCount = $allAttempts->where('is_correct', true)->count();
        $wrongCount = $allAttempts->where('is_correct', false)->where('is_timeout', false)->count();
        $timeoutCount = $allAttempts->where('is_timeout', true)->count();
        $scorePercent = $totalCount > 0 ? round(($correctCount / $totalCount) * 100) : 0;

        return view('livewire.student.item-analysis-report', [
            'sessions' => $sessions,
            'activeSession' => $activeSession,
            'attempts' => $filteredAttempts,
            'availableSkills' => $availableSkills,
            'stats' => [
                'total' => $totalCount,
                'correct' => $correctCount,
                'wrong' => $wrongCount,
                'timeout' => $timeoutCount,
                'score' => $scorePercent,
            ],
            'isTutorOrAdmin' => $isTutorOrAdmin,
        ]);
    }
}
