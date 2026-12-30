<?php

namespace App\Livewire\Tutor;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Models\Question;
use App\Models\Skill;
use App\Models\Subject;
use App\Services\QuestionSync\JsonQuestionImporter;
use App\Services\QuestionSync\QuestionUpsertService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Bank Soal & Pemetaan Q-Matrix')]
class QuestionBankPreview extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $topicFilter = 'all';

    public string $coverageTopicFilter = 'with_questions';

    public string $difficultyFilter = 'all';

    public string $typeFilter = 'all';

    public ?int $selectedQuestionId = null;

    public ?int $deletingQuestionId = null;

    public bool $showImportPanel = false;

    public mixed $importFile = null;

    public ?string $statusBanner = null;

    public function mount(): void
    {
        if (session()->has('bank_status')) {
            $this->statusBanner = (string) session('bank_status');
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTopicFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function setDifficultyFilter(string $level): void
    {
        if (in_array($level, ['all', 'easy', 'medium', 'hard'], true)) {
            $this->difficultyFilter = $level;
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->topicFilter = 'all';
        $this->difficultyFilter = 'all';
        $this->typeFilter = 'all';
        $this->resetPage();
    }

    public function toggleImportPanel(): void
    {
        $this->showImportPanel = ! $this->showImportPanel;
        $this->resetValidation('importFile');
    }

    public function inspectQuestion(int $questionId): void
    {
        $this->selectedQuestionId = $questionId;
    }

    public function closeInspect(): void
    {
        $this->selectedQuestionId = null;
    }

    public function confirmDelete(int $questionId): void
    {
        $question = Question::query()->findOrFail($questionId);
        abort_unless($question->source === QuestionSource::Local, 403, 'Hanya soal buatan lokal yang dapat dihapus oleh Tutor.');

        $this->deletingQuestionId = $question->id;
    }

    public function cancelDelete(): void
    {
        $this->deletingQuestionId = null;
    }

    public function deleteConfirmed(): void
    {
        if ($this->deletingQuestionId === null) {
            return;
        }

        $question = Question::query()->findOrFail($this->deletingQuestionId);
        abort_unless($question->source === QuestionSource::Local, 403);

        $label = $question->external_id ?? 'LOKAL-'.$question->id;
        $question->delete();

        $this->deletingQuestionId = null;
        if ($this->selectedQuestionId === $question->id) {
            $this->selectedQuestionId = null;
        }

        $this->statusBanner = "Soal {$label} berhasil dihapus dari Bank Soal.";
    }

    public function syncDummyQuestions(QuestionUpsertService $upsertService): void
    {
        abort_unless(auth()->user()?->hasAnyRole([UserRole::Tutor->value, UserRole::Admin->value]), 403);

        $importer = new JsonQuestionImporter(database_path('data/dummy_questions.json'));
        $result = $upsertService->syncMany($importer->fetch());

        $this->statusBanner = "Soal dummy berhasil dimuat: {$result['total']} soal diproses ({$result['created']} baru, {$result['updated']} diperbarui/dipulihkan) tanpa menghapus soal buatan lokal.";
    }

    public function importJson(QuestionUpsertService $upsertService): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'max:1024'],
        ], [
            'importFile.required' => 'Pilih file template JSON terlebih dahulu sebelum mengimpor.',
            'importFile.max' => 'Ukuran file JSON maksimal 1 MB.',
        ]);

        $rawContents = file_get_contents($this->importFile->getRealPath());
        $decoded = is_string($rawContents) ? json_decode($rawContents, true) : null;

        if (! is_array($decoded) || $decoded === [] || ! array_is_list($decoded)) {
            $this->addError('importFile', 'Format JSON tidak valid. File harus berupa daftar array soal sesuai template Konstanta.');

            return;
        }

        $validSubjects = Subject::query()->pluck('code')->all();
        $validSkills = Skill::query()->pluck('code')->all();

        $normalized = [];
        $levelBreakdown = ['easy' => 0, 'medium' => 0, 'hard' => 0];

        foreach ($decoded as $index => $item) {
            $rowNumber = $index + 1;

            if (! is_array($item)) {
                $this->addError('importFile', "Item ke-{$rowNumber} bukan objek soal yang valid.");

                return;
            }

            $validator = Validator::make($item, [
                'external_id' => ['nullable', 'string', 'max:60'],
                'subject_code' => ['required', 'string', Rule::in($validSubjects)],
                'difficulty' => ['required', 'string', Rule::in(['easy', 'medium', 'hard'])],
                'type' => ['required', 'string', Rule::in(['mcq', 'true_false_matrix'])],
                'time_limit_seconds' => ['nullable', 'integer', 'min:30', 'max:600'],
                'passage_text' => ['nullable', 'string', 'max:2000'],
                'stem' => ['required', 'string', 'min:10', 'max:2000'],
                'options' => ['required', 'array', 'min:2', 'max:5'],
                'options.*.label' => ['required', 'string', 'max:10'],
                'options.*.content' => ['required', 'string', 'max:500'],
                'options.*.is_correct' => ['required', 'boolean'],
                'explanation.key_concept' => ['required', 'string', 'min:5', 'max:1000'],
                'explanation.solution_steps' => ['required', 'string', 'min:10', 'max:3000'],
                'explanation.quick_trick' => ['nullable', 'string', 'max:1000'],
                'skill_codes' => ['required', 'array', 'min:1'],
                'skill_codes.*' => ['required', 'string', Rule::in($validSkills)],
            ]);

            if ($validator->fails()) {
                $this->addError('importFile', "Item ke-{$rowNumber}: ".$validator->errors()->first());

                return;
            }

            if ($item['type'] === QuestionType::Mcq->value) {
                $correctCount = count(array_filter($item['options'], static fn (array $opt): bool => (bool) $opt['is_correct']));
                if ($correctCount !== 1) {
                    $this->addError('importFile', "Item ke-{$rowNumber} (Pilihan Ganda) harus memiliki tepat 1 opsi dengan is_correct = true.");

                    return;
                }
            }

            // Force local source so Tutor uploads never overwrite synced external API items.
            $item['source'] = QuestionSource::Local->value;
            $normalized[] = $item;
            $levelBreakdown[$item['difficulty']]++;
        }

        $result = $upsertService->syncMany($normalized);

        $this->importFile = null;
        $this->showImportPanel = false;
        $this->statusBanner = "Impor berhasil: {$result['total']} soal diproses ({$result['created']} baru, {$result['updated']} diperbarui; {$levelBreakdown['easy']} Mudah, {$levelBreakdown['medium']} Sedang, {$levelBreakdown['hard']} Sulit).";
    }

    public function render(): View
    {
        $subjects = Subject::query()
            ->with(['topics' => static fn ($query) => $query->withCount('skills')->orderBy('sort_order')])
            ->orderBy('id')
            ->get();

        $topics = $subjects->flatMap->topics;

        $baseQuery = Question::query()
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
            ->when($this->typeFilter !== 'all', function ($query): void {
                $query->where('type', $this->typeFilter);
            });

        $difficultyCounts = [
            'all' => (clone $baseQuery)->count(),
            'easy' => (clone $baseQuery)->where('difficulty', DifficultyLevel::Easy->value)->count(),
            'medium' => (clone $baseQuery)->where('difficulty', DifficultyLevel::Medium->value)->count(),
            'hard' => (clone $baseQuery)->where('difficulty', DifficultyLevel::Hard->value)->count(),
        ];

        $questions = (clone $baseQuery)
            ->when($this->difficultyFilter !== 'all', function ($query): void {
                $query->where('difficulty', $this->difficultyFilter);
            })
            ->orderByDesc('id')
            ->paginate(24);

        $minReserve = (int) config('lms.q_matrix.min_questions_per_level', 3);

        // Aggregate per-skill difficulty counts via SQL instead of hydrating thousands of Question models.
        $coverageCounts = DB::table('question_skill')
            ->join('questions', 'questions.id', '=', 'question_skill.question_id')
            ->whereNull('questions.deleted_at')
            ->selectRaw('question_skill.skill_id, questions.difficulty, COUNT(*) as total')
            ->groupBy('question_skill.skill_id', 'questions.difficulty')
            ->get()
            ->groupBy('skill_id');

        $skillCoverage = Skill::query()
            ->with('topic')
            ->when($this->coverageTopicFilter === 'with_questions', static function ($query): void {
                $query->has('questions');
            })
            ->when(
                ! in_array($this->coverageTopicFilter, ['all', 'with_questions'], true),
                function ($query): void {
                    $query->whereHas('topic', function ($sub): void {
                        $sub->where('topics.code', $this->coverageTopicFilter);
                    });
                }
            )
            ->orderBy('topic_id')
            ->orderBy('sort_order')
            ->get()
            ->map(static function (Skill $skill) use ($minReserve, $coverageCounts): array {
                $rows = $coverageCounts->get($skill->id, collect());
                $easy = (int) ($rows->firstWhere('difficulty', DifficultyLevel::Easy->value)?->total ?? 0);
                $medium = (int) ($rows->firstWhere('difficulty', DifficultyLevel::Medium->value)?->total ?? 0);
                $hard = (int) ($rows->firstWhere('difficulty', DifficultyLevel::Hard->value)?->total ?? 0);

                return [
                    'skill' => $skill,
                    'easy' => $easy,
                    'medium' => $medium,
                    'hard' => $hard,
                    'total' => $easy + $medium + $hard,
                    'is_ready' => $easy >= $minReserve && $medium >= $minReserve && $hard >= $minReserve,
                ];
            });

        $selectedQuestion = $this->selectedQuestionId
            ? Question::query()->with(['options', 'skills.topic'])->find($this->selectedQuestionId)
            : null;

        $deletingQuestion = $this->deletingQuestionId
            ? Question::query()->find($this->deletingQuestionId)
            : null;

        return view('livewire.tutor.question-bank-preview', [
            'subjects' => $subjects,
            'topics' => $topics,
            'questions' => $questions,
            'difficultyCounts' => $difficultyCounts,
            'difficulties' => DifficultyLevel::cases(),
            'types' => QuestionType::cases(),
            'skillCoverage' => $skillCoverage,
            'totalSkillCount' => Skill::query()->count(),
            'minReserve' => $minReserve,
            'selectedQuestion' => $selectedQuestion,
            'deletingQuestion' => $deletingQuestion,
        ]);
    }
}
