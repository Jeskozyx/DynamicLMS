<?php

namespace App\Livewire\Student;

use App\Enums\DifficultyLevel;
use App\Models\Question;
use App\Models\Topic;
use App\Services\Realtime\LiveSyncService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Katalog Bank Soal')]
class QuizCatalog extends Component
{
    use WithPagination;

    public string $search = '';

    #[Url]
    public string $selectedTopic = 'all';

    public string $selectedDifficulty = 'all';

    public ?int $previewQuestionId = null;

    public bool $showExplanation = false;

    public string $syncSignature = '';

    public function mount(LiveSyncService $syncService): void
    {
        $this->syncSignature = $syncService->forQuestions();
    }

    public function syncLive(LiveSyncService $syncService): void
    {
        if ($this->previewQuestionId !== null) {
            $this->skipRender();

            return;
        }

        $latest = $syncService->forQuestions();
        if ($latest === $this->syncSignature) {
            $this->skipRender();

            return;
        }

        $this->syncSignature = $latest;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedTopic(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedDifficulty(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->selectedTopic = 'all';
        $this->selectedDifficulty = 'all';
        $this->resetPage();
    }

    public function openPreview(int $questionId): void
    {
        $this->previewQuestionId = $questionId;
        $this->showExplanation = false;
    }

    public function closePreview(): void
    {
        $this->previewQuestionId = null;
        $this->showExplanation = false;
    }

    public function toggleExplanation(): void
    {
        $this->showExplanation = ! $this->showExplanation;
    }

    public function render(): View
    {
        $topics = Topic::query()
            ->with(['skills'])
            ->orderBy('sort_order')
            ->get();

        $questions = Question::query()
            ->where('is_active', true)
            ->with(['options', 'skills.topic'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(static function ($sub) use ($term): void {
                    $sub->where('stem', 'like', $term)
                        ->orWhere('passage_text', 'like', $term)
                        ->orWhere('external_id', 'like', $term);
                });
            })
            ->when($this->selectedTopic !== 'all', function ($query): void {
                $query->whereHas('skills.topic', function ($sub): void {
                    $sub->where('topics.code', $this->selectedTopic);
                });
            })
            ->when($this->selectedDifficulty !== 'all', function ($query): void {
                $query->where('difficulty', $this->selectedDifficulty);
            })
            ->orderBy('id')
            ->paginate(20);

        $previewQuestion = $this->previewQuestionId
            ? Question::query()->with(['options', 'skills.topic'])->find($this->previewQuestionId)
            : null;

        return view('livewire.student.quiz-catalog', [
            'topics' => $topics,
            'questions' => $questions,
            'difficulties' => DifficultyLevel::cases(),
            'previewQuestion' => $previewQuestion,
            'totalActiveQuestions' => Question::query()->where('is_active', true)->count(),
        ]);
    }
}
