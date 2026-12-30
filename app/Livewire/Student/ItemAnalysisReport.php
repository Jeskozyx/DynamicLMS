<?php

namespace App\Livewire\Student;

use App\Enums\UserRole;
use App\Models\PracticeSession;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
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
            Gate::authorize('view', $session);
            $this->selectedSessionId = $session->id;
        }
    }

    public function selectSession(int $sessionId): void
    {
        $session = PracticeSession::query()->findOrFail($sessionId);
        Gate::authorize('view', $session);

        $this->selectedSessionId = $session->id;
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
        /** @var User|null $user */
        $user = auth()->user();
        abort_if($user === null, 403);

        $isAdmin = $user->hasRole(UserRole::Admin->value);
        $isTutor = $user->hasRole(UserRole::Tutor->value);
        $isTutorOrAdmin = $isAdmin || $isTutor;

        $sessionsQuery = PracticeSession::query()
            ->with(['skill.topic', 'student'])
            ->withCount('attempts')
            ->latest('started_at')
            ->latest('id');

        if ($isTutor && ! $isAdmin) {
            $taughtStudentIds = $user->classrooms()
                ->wherePivot('member_type', 'tutor')
                ->with('students:id')
                ->get()
                ->flatMap(static fn ($classroom) => $classroom->students->pluck('id'))
                ->unique()
                ->all();

            $sessionsQuery->whereIn('student_id', $taughtStudentIds);
        } elseif (! $isAdmin) {
            $sessionsQuery->where('student_id', $user->id);
        }

        $sessions = $sessionsQuery->limit(20)->get();

        $activeSession = null;
        if ($this->selectedSessionId !== null) {
            $candidate = PracticeSession::query()
                ->with(['student', 'skill.topic', 'attempts.question.options', 'attempts.question.skills'])
                ->find($this->selectedSessionId);

            if ($candidate !== null && $user->can('view', $candidate)) {
                $activeSession = $candidate;
            }
        }

        if ($activeSession === null && $sessions->isNotEmpty()) {
            $activeSession = $sessions->first()->load(['student', 'skill.topic', 'attempts.question.options', 'attempts.question.skills']);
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
