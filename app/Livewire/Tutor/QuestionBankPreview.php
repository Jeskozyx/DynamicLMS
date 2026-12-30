<?php

namespace App\Livewire\Tutor;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Skill;
use App\Models\Topic;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Bank Soal & Pemetaan Q-Matrix')]
class QuestionBankPreview extends Component
{
    public string $search = '';

    public string $topicFilter = 'all';

    public string $difficultyFilter = 'all';

    public string $typeFilter = 'all';

    public ?int $selectedQuestionId = null;

    public function resetFilters(): void
    {
        $this->search = '';
        $this->topicFilter = 'all';
        $this->difficultyFilter = 'all';
        $this->typeFilter = 'all';
    }

    public function inspectQuestion(int $questionId): void
    {
        $this->selectedQuestionId = $questionId;
    }

    public function closeInspect(): void
    {
        $this->selectedQuestionId = null;
    }

    public function render(): View
    {
        $topics = Topic::query()->orderBy('sort_order')->get();

        $questions = Question::query()
            ->with(['options', 'skills.topic'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(static function ($sub) use ($term): void {
                    $sub->where('stem', 'like', $term)
                        ->orWhere('external_id', 'like', $term)
                        ->orWhere('key_concept', 'like', $term);
                });
            })
            ->when($this->topicFilter !== 'all', function ($query): void {
                $query->whereHas('skills.topic', function ($sub): void {
                    $sub->where('topics.code', $this->topicFilter);
                });
            })
            ->when($this->difficultyFilter !== 'all', function ($query): void {
                $query->where('difficulty', $this->difficultyFilter);
            })
            ->when($this->typeFilter !== 'all', function ($query): void {
                $query->where('type', $this->typeFilter);
            })
            ->orderBy('id')
            ->get();

        $minReserve = (int) config('lms.q_matrix.min_questions_per_level', 3);

        $skillCoverage = Skill::query()
            ->with(['topic', 'questions'])
            ->orderBy('code')
            ->get()
            ->map(static function (Skill $skill) use ($minReserve): array {
                $easy = $skill->questions->where('difficulty', DifficultyLevel::Easy)->count();
                $medium = $skill->questions->where('difficulty', DifficultyLevel::Medium)->count();
                $hard = $skill->questions->where('difficulty', DifficultyLevel::Hard)->count();

                return [
                    'skill' => $skill,
                    'easy' => $easy,
                    'medium' => $medium,
                    'hard' => $hard,
                    'total' => $skill->questions->count(),
                    'is_ready' => $easy >= $minReserve && $medium >= $minReserve && $hard >= $minReserve,
                ];
            });

        $selectedQuestion = $this->selectedQuestionId
            ? Question::query()->with(['options', 'skills.topic'])->find($this->selectedQuestionId)
            : null;

        return view('livewire.tutor.question-bank-preview', [
            'topics' => $topics,
            'questions' => $questions,
            'difficulties' => DifficultyLevel::cases(),
            'types' => QuestionType::cases(),
            'skillCoverage' => $skillCoverage,
            'minReserve' => $minReserve,
            'selectedQuestion' => $selectedQuestion,
        ]);
    }
}
