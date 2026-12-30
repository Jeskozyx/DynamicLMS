<?php

namespace App\Livewire\Tutor;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Skill;
use App\Models\Subject;
use App\Models\Topic;
use App\Support\QuestionCodeGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Buat & Edit Soal Tutor')]
class QuestionForm extends Component
{
    public ?int $questionId = null;

    public string $externalId = '';

    public ?int $selectedTopicId = null;

    public ?int $primarySkillId = null;

    /** @var list<int> */
    public array $secondarySkillIds = [];

    public bool $showAllSecondarySkills = false;

    public string $difficulty = 'medium';

    public string $type = 'mcq';

    public int $timeLimitSeconds = 120;

    public string $passageText = '';

    public string $stem = '';

    /** @var list<array{label: string, content: string, is_correct: bool}> */
    public array $options = [];

    public int $correctOptionIndex = 0;

    public string $keyConcept = '';

    public string $solutionSteps = '';

    public string $quickTrick = '';

    public ?string $statusNotice = null;

    public function mount(?Question $question = null): void
    {
        if ($question !== null && $question->exists) {
            abort_if($question->source->isReadOnly(), 403, 'Soal dari sumber sinkronisasi eksternal bersifat baca-saja.');

            $question->load(['options', 'skills.topic']);
            $this->questionId = $question->id;
            $this->externalId = (string) ($question->external_id ?? '');
            $this->difficulty = $question->difficulty->value;
            $this->type = $question->type->value;
            $this->timeLimitSeconds = (int) $question->time_limit_seconds;
            $this->passageText = (string) ($question->passage_text ?? '');
            $this->stem = (string) $question->stem;
            $this->keyConcept = (string) ($question->key_concept ?? '');
            $this->solutionSteps = (string) ($question->solution_steps ?? '');
            $this->quickTrick = (string) ($question->quick_trick ?? '');

            $primary = $question->skills->first(static fn (Skill $skill): bool => (bool) $skill->pivot->is_primary)
                ?? $question->skills->first();

            $this->primarySkillId = $primary?->id;
            $this->selectedTopicId = $primary?->topic_id;

            $secondarySkills = $question->skills
                ->filter(static fn (Skill $skill): bool => $primary === null || $skill->id !== $primary->id);

            $this->secondarySkillIds = $secondarySkills
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            // Expand cross-topic secondary list automatically if the edited question tags skills from another Materi.
            $this->showAllSecondarySkills = $secondarySkills->contains(
                fn (Skill $skill): bool => $skill->topic_id !== $this->selectedTopicId
            );

            $this->options = $question->options
                ->map(static fn ($option): array => [
                    'label' => (string) $option->label,
                    'content' => (string) $option->content,
                    'is_correct' => (bool) $option->is_correct,
                ])
                ->values()
                ->all();

            $correctIndex = collect($this->options)->search(static fn (array $item): bool => $item['is_correct'] === true);
            $this->correctOptionIndex = is_int($correctIndex) ? $correctIndex : 0;

            return;
        }

        $requestedDifficulty = (string) request()->query('difficulty', 'medium');
        if (in_array($requestedDifficulty, ['easy', 'medium', 'hard'], true)) {
            $this->difficulty = $requestedDifficulty;
            $this->timeLimitSeconds = $this->recommendedTimeForDifficulty($requestedDifficulty);
        }

        $requestedSkillCode = (string) request()->query('skill', '');
        if ($requestedSkillCode !== '') {
            $matchedSkill = Skill::query()->where('code', $requestedSkillCode)->first();
            if ($matchedSkill !== null) {
                $this->selectedTopicId = $matchedSkill->topic_id;
                $this->primarySkillId = $matchedSkill->id;
            }
        }

        $requestedTopicCode = (string) request()->query('topic', '');
        if ($this->selectedTopicId === null && $requestedTopicCode !== '') {
            $matchedTopic = Topic::query()->where('code', $requestedTopicCode)->first();
            if ($matchedTopic !== null) {
                $this->selectedTopicId = $matchedTopic->id;
                $this->primarySkillId = $matchedTopic->skills()->orderBy('sort_order')->value('id');
            }
        }

        if ($this->selectedTopicId === null) {
            $defaultTopic = Topic::query()->orderBy('sort_order')->first();
            $this->selectedTopicId = $defaultTopic?->id;
            $this->primarySkillId = $defaultTopic?->skills()->orderBy('sort_order')->value('id');
        }

        $this->refreshAutoCode();
        $this->options = $this->defaultOptionsForType($this->type);
    }

    public function updatedSelectedTopicId(mixed $value): void
    {
        $topicId = $value !== '' && $value !== null ? (int) $value : null;
        $this->selectedTopicId = $topicId;

        if ($topicId === null) {
            $this->primarySkillId = null;
            if ($this->questionId === null) {
                $this->externalId = '';
            }

            return;
        }

        $firstSkill = Skill::query()
            ->where('topic_id', $topicId)
            ->orderBy('sort_order')
            ->first();

        $this->primarySkillId = $firstSkill?->id;
        $this->secondarySkillIds = array_values(array_filter(
            $this->secondarySkillIds,
            fn (int $id): bool => $id !== $this->primarySkillId
        ));

        if ($this->questionId === null) {
            $this->refreshAutoCode();
        }
    }

    public function updatedPrimarySkillId(mixed $value): void
    {
        $skillId = $value !== '' && $value !== null ? (int) $value : null;
        $this->primarySkillId = $skillId;

        if ($skillId !== null) {
            $skill = Skill::query()->find($skillId);
            if ($skill !== null) {
                $this->selectedTopicId = $skill->topic_id;
            }
        }

        $this->secondarySkillIds = array_values(array_filter(
            $this->secondarySkillIds,
            fn (int $id): bool => $id !== $this->primarySkillId
        ));

        if ($this->questionId === null) {
            $this->refreshAutoCode();
        }
    }

    public function updatedDifficulty(string $value): void
    {
        if (in_array($this->timeLimitSeconds, [90, 120, 150], true)) {
            $this->timeLimitSeconds = $this->recommendedTimeForDifficulty($value);
        }
    }

    public function updatedType(string $value): void
    {
        $existingContents = array_map(
            static fn (array $option): string => (string) ($option['content'] ?? ''),
            $this->options
        );

        if ($value === QuestionType::TrueFalseMatrix->value) {
            $rebuilt = [];
            for ($i = 0; $i < 3; $i++) {
                $rebuilt[] = [
                    'label' => (string) ($i + 1),
                    'content' => $existingContents[$i] ?? '',
                    'is_correct' => $i % 2 === 0,
                ];
            }
            $this->options = $rebuilt;
        } else {
            $labels = ['A', 'B', 'C', 'D', 'E'];
            $rebuilt = [];
            for ($i = 0; $i < 5; $i++) {
                $rebuilt[] = [
                    'label' => $labels[$i],
                    'content' => $existingContents[$i] ?? '',
                    'is_correct' => $i === 0,
                ];
            }
            $this->options = $rebuilt;
            $this->correctOptionIndex = 0;
        }

        $this->resetValidation('options');
    }

    public function applyTemplate(string $preset): void
    {
        $selectedSkill = $this->primarySkillId ? Skill::query()->with('topic')->find($this->primarySkillId) : null;
        $skillLabel = $selectedSkill?->name ?? 'UTBK-SNBT';
        $topicLabel = $selectedSkill?->topic?->name ?? 'Materi Pilihan';

        if ($preset === 'easy_mcq') {
            $this->difficulty = DifficultyLevel::Easy->value;
            $this->type = QuestionType::Mcq->value;
            $this->timeLimitSeconds = 90;
            $this->passageText = "Stimulus dasar {$topicLabel} ({$skillLabel}): [tuliskan bacaan singkat, pernyataan, atau data di sini].";
            $this->stem = "Berdasarkan informasi di atas, manakah jawaban yang paling tepat untuk konsep {$skillLabel}?";
            $this->options = [
                ['label' => 'A', 'content' => 'Pilihan A (pengecoh umum 1)', 'is_correct' => false],
                ['label' => 'B', 'content' => 'Pilihan B (pengecoh umum 2)', 'is_correct' => false],
                ['label' => 'C', 'content' => 'Pilihan C (jawaban benar)', 'is_correct' => true],
                ['label' => 'D', 'content' => 'Pilihan D (pengecoh umum 3)', 'is_correct' => false],
                ['label' => 'E', 'content' => 'Pilihan E (pengecoh umum 4)', 'is_correct' => false],
            ];
            $this->correctOptionIndex = 2;
            $this->keyConcept = "Konsep dasar {$skillLabel} pada materi {$topicLabel}.";
            $this->solutionSteps = "1. Identifikasi kata kunci atau data utama pada stimulus.\n2. Terapkan kaidah dasar {$skillLabel}.\n3. Cocokkan hasil dengan opsi jawaban benar (C).";
            $this->quickTrick = 'Gunakan eliminasi opsi yang bertentangan langsung dengan stimulus untuk menghemat waktu.';
            $this->statusNotice = 'Template soal Mudah (Pilihan Ganda) diterapkan. Silakan sesuaikan teks soal dan pilihan jawaban.';
        } elseif ($preset === 'medium_mcq') {
            $this->difficulty = DifficultyLevel::Medium->value;
            $this->type = QuestionType::Mcq->value;
            $this->timeLimitSeconds = 120;
            $this->passageText = "Studi kasus {$topicLabel} ({$skillLabel}): [tuliskan paragraf analisis atau perbandingan dua kondisi di sini].";
            $this->stem = 'Berdasarkan hubungan informasi tersebut, manakah kesimpulan atau nilai akhir yang paling tepat?';
            $this->options = [
                ['label' => 'A', 'content' => 'Pilihan A', 'is_correct' => false],
                ['label' => 'B', 'content' => 'Pilihan B (jawaban benar)', 'is_correct' => true],
                ['label' => 'C', 'content' => 'Pilihan C', 'is_correct' => false],
                ['label' => 'D', 'content' => 'Pilihan D', 'is_correct' => false],
                ['label' => 'E', 'content' => 'Pilihan E', 'is_correct' => false],
            ];
            $this->correctOptionIndex = 1;
            $this->keyConcept = "Penerapan konsep dan penalaran bertahap pada {$skillLabel}.";
            $this->solutionSteps = "1. Hubungkan informasi utama dan syarat tambahan pada stimulus.\n2. Lakukan analisis atau perhitungan bertahap.\n3. Pastikan hasil akhir sesuai dengan opsi benar (B).";
            $this->quickTrick = 'Periksa kembali apa yang ditanyakan pada kalimat terakhir sebelum memilih opsi.';
            $this->statusNotice = 'Template soal Sedang (Pilihan Ganda) diterapkan. Silakan sesuaikan isi soal.';
        } elseif ($preset === 'hard_tf') {
            $this->difficulty = DifficultyLevel::Hard->value;
            $this->type = QuestionType::TrueFalseMatrix->value;
            $this->timeLimitSeconds = 150;
            $this->passageText = "Stimulus penalaran HOTS {$topicLabel} ({$skillLabel}): [tuliskan teks mendalam atau data multi-variabel di sini].";
            $this->stem = 'Tentukan apakah setiap pernyataan berikut Benar atau Salah berdasarkan stimulus tersebut.';
            $this->options = [
                ['label' => '1', 'content' => 'Pernyataan 1 (isi pernyataan yang bernilai Benar).', 'is_correct' => true],
                ['label' => '2', 'content' => 'Pernyataan 2 (isi pernyataan pengecoh bernilai Salah).', 'is_correct' => false],
                ['label' => '3', 'content' => 'Pernyataan 3 (isi kesimpulan analisis bernilai Benar).', 'is_correct' => true],
            ];
            $this->keyConcept = "Analisis mendalam dan verifikasi syarat batas pada {$skillLabel}.";
            $this->solutionSteps = "1. Uji pernyataan 1 menggunakan fakta stimulus (Benar).\n2. Periksa pengecoh pada pernyataan 2 (Salah).\n3. Verifikasi pernyataan 3 dengan penalaran penutup (Benar).";
            $this->quickTrick = 'Evaluasi pernyataan paling singkat lebih dulu untuk menghemat waktu pengerjaan matriks.';
            $this->statusNotice = 'Template soal Sulit (Matriks Benar/Salah) diterapkan. Silakan sesuaikan pernyataan dan kunci.';
        }

        $this->resetValidation();
    }

    public function setStatementTruth(int $index, bool $isCorrect): void
    {
        if (! isset($this->options[$index])) {
            return;
        }

        $this->options[$index]['is_correct'] = $isCorrect;
    }

    public function addOption(): void
    {
        if (count($this->options) >= 5) {
            return;
        }

        $nextIndex = count($this->options);
        $label = $this->type === QuestionType::TrueFalseMatrix->value
            ? (string) ($nextIndex + 1)
            : ['A', 'B', 'C', 'D', 'E'][$nextIndex];

        $this->options[] = [
            'label' => $label,
            'content' => '',
            'is_correct' => false,
        ];
    }

    public function removeOption(int $index): void
    {
        if (count($this->options) <= 2 || ! isset($this->options[$index])) {
            return;
        }

        unset($this->options[$index]);
        $this->options = array_values($this->options);

        $labels = ['A', 'B', 'C', 'D', 'E'];
        foreach ($this->options as $i => &$option) {
            $option['label'] = $this->type === QuestionType::TrueFalseMatrix->value
                ? (string) ($i + 1)
                : $labels[$i];
        }
        unset($option);

        if ($this->correctOptionIndex >= count($this->options)) {
            $this->correctOptionIndex = 0;
        }
    }

    public function save(bool $createAnother = false): mixed
    {
        $this->secondarySkillIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $this->secondarySkillIds),
            fn (int $id): bool => $id > 0 && $id !== $this->primarySkillId
        )));

        $validated = $this->validate($this->rules(), $this->messages());

        $primarySkill = Skill::query()->with('topic.subject')->findOrFail($validated['primarySkillId']);
        $subjectId = $primarySkill->topic->subject_id;

        $normalizedOptions = [];
        foreach ($this->options as $index => $option) {
            $isCorrect = $this->type === QuestionType::Mcq->value
                ? ($index === $this->correctOptionIndex)
                : (bool) $option['is_correct'];

            $normalizedOptions[] = [
                'label' => $this->type === QuestionType::TrueFalseMatrix->value
                    ? (string) ($index + 1)
                    : ['A', 'B', 'C', 'D', 'E'][$index],
                'content' => trim((string) $option['content']),
                'is_correct' => $isCorrect,
                'sort_order' => $index + 1,
            ];
        }

        $savedQuestion = DB::transaction(function () use ($subjectId, $primarySkill, $normalizedOptions): Question {
            if ($this->questionId !== null) {
                $question = Question::query()->findOrFail($this->questionId);
                abort_if($question->source->isReadOnly(), 403);

                $code = trim((string) $question->external_id) !== ''
                    ? (string) $question->external_id
                    : QuestionCodeGenerator::forSkill($primarySkill);

                $question->update([
                    'subject_id' => $subjectId,
                    'external_id' => $code,
                    'type' => $this->type,
                    'difficulty' => $this->difficulty,
                    'passage_text' => trim($this->passageText) !== '' ? trim($this->passageText) : null,
                    'stem' => trim($this->stem),
                    'time_limit_seconds' => $this->timeLimitSeconds,
                    'key_concept' => trim($this->keyConcept),
                    'solution_steps' => trim($this->solutionSteps),
                    'quick_trick' => trim($this->quickTrick) !== '' ? trim($this->quickTrick) : null,
                    'is_active' => true,
                ]);
            } else {
                // Always generate the latest ELC-{MATERI}-{SUBMATERI}-{NNN} code at commit time.
                $code = QuestionCodeGenerator::forSkill($primarySkill);

                $question = Question::query()->create([
                    'subject_id' => $subjectId,
                    'source' => QuestionSource::Local,
                    'external_id' => $code,
                    'synced_at' => Carbon::now(),
                    'type' => $this->type,
                    'difficulty' => $this->difficulty,
                    'passage_text' => trim($this->passageText) !== '' ? trim($this->passageText) : null,
                    'stem' => trim($this->stem),
                    'time_limit_seconds' => $this->timeLimitSeconds,
                    'key_concept' => trim($this->keyConcept),
                    'solution_steps' => trim($this->solutionSteps),
                    'quick_trick' => trim($this->quickTrick) !== '' ? trim($this->quickTrick) : null,
                    'is_active' => true,
                ]);
            }

            $question->options()->delete();
            foreach ($normalizedOptions as $opt) {
                $question->options()->create($opt);
            }

            $pivot = [
                (int) $this->primarySkillId => ['is_primary' => true],
            ];
            foreach ($this->secondarySkillIds as $secondaryId) {
                $pivot[$secondaryId] = ['is_primary' => false];
            }
            $question->skills()->sync($pivot);

            return $question;
        });

        $difficultyLabel = DifficultyLevel::from($this->difficulty)->label();

        if ($createAnother && $this->questionId === null) {
            $this->refreshAutoCode();
            $this->passageText = '';
            $this->stem = '';
            $this->options = $this->defaultOptionsForType($this->type);
            $this->correctOptionIndex = 0;
            $this->keyConcept = '';
            $this->solutionSteps = '';
            $this->quickTrick = '';
            $this->statusNotice = "Soal {$savedQuestion->external_id} (level {$difficultyLabel}) tersimpan dan langsung aktif di bank soal. Kode berikutnya siap: {$this->externalId}.";

            return null;
        }

        $actionText = $this->questionId !== null ? 'diperbarui' : 'ditambahkan ke Bank Soal';
        session()->flash('bank_status', "Soal {$savedQuestion->external_id} (level {$difficultyLabel}) berhasil {$actionText}.");

        return $this->redirectRoute('tutor.questions');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $maxOptionIndex = max(0, count($this->options) - 1);

        $rules = [
            'selectedTopicId' => ['required', 'integer', 'exists:topics,id'],
            'primarySkillId' => ['required', 'integer', 'exists:skills,id'],
            'secondarySkillIds' => ['array'],
            'secondarySkillIds.*' => ['integer', 'exists:skills,id'],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'type' => ['required', Rule::in(['mcq', 'true_false_matrix'])],
            'timeLimitSeconds' => ['required', 'integer', 'min:30', 'max:600'],
            'passageText' => ['nullable', 'string', 'max:2000'],
            'stem' => ['required', 'string', 'min:10', 'max:2000'],
            'options' => ['required', 'array', 'min:2', 'max:5'],
            'options.*.content' => ['required', 'string', 'max:500'],
            'keyConcept' => ['required', 'string', 'min:5', 'max:1000'],
            'solutionSteps' => ['required', 'string', 'min:10', 'max:3000'],
            'quickTrick' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->type === QuestionType::Mcq->value) {
            $rules['correctOptionIndex'] = ['required', 'integer', 'min:0', "max:{$maxOptionIndex}"];
        } else {
            $rules['options.*.is_correct'] = ['required', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'selectedTopicId.required' => 'Pilih materi (subtes) terlebih dahulu.',
            'primarySkillId.required' => 'Pilih submateri utama (Q-Matrix) untuk soal ini.',
            'stem.required' => 'Pertanyaan utama soal wajib diisi.',
            'stem.min' => 'Pertanyaan utama minimal 10 karakter agar jelas bagi siswa.',
            'options.min' => 'Minimal harus ada 2 pilihan atau pernyataan.',
            'options.*.content.required' => 'Semua teks pilihan jawaban atau pernyataan wajib diisi.',
            'keyConcept.required' => 'Konsep kunci pembahasan wajib diisi.',
            'solutionSteps.required' => 'Langkah penyelesaian wajib diisi agar siswa memahami pembahasan.',
        ];
    }

    private function refreshAutoCode(): void
    {
        $skill = $this->primarySkillId ? Skill::query()->find($this->primarySkillId) : null;
        $this->externalId = $skill !== null ? QuestionCodeGenerator::forSkill($skill) : '';
    }

    private function recommendedTimeForDifficulty(string $difficulty): int
    {
        return match ($difficulty) {
            DifficultyLevel::Easy->value => 90,
            DifficultyLevel::Hard->value => 150,
            default => 120,
        };
    }

    /**
     * @return list<array{label: string, content: string, is_correct: bool}>
     */
    private function defaultOptionsForType(string $type): array
    {
        if ($type === QuestionType::TrueFalseMatrix->value) {
            return [
                ['label' => '1', 'content' => '', 'is_correct' => true],
                ['label' => '2', 'content' => '', 'is_correct' => false],
                ['label' => '3', 'content' => '', 'is_correct' => true],
            ];
        }

        return [
            ['label' => 'A', 'content' => '', 'is_correct' => true],
            ['label' => 'B', 'content' => '', 'is_correct' => false],
            ['label' => 'C', 'content' => '', 'is_correct' => false],
            ['label' => 'D', 'content' => '', 'is_correct' => false],
            ['label' => 'E', 'content' => '', 'is_correct' => false],
        ];
    }

    public function render(): View
    {
        $subjects = Subject::query()
            ->with([
                'topics' => static fn ($query) => $query
                    ->with(['skills' => static fn ($sq) => $sq->orderBy('sort_order')])
                    ->orderBy('sort_order'),
            ])
            ->orderBy('id')
            ->get();

        $allTopics = $subjects->flatMap->topics;
        $allSkills = $allTopics->flatMap->skills;

        $activeTopic = $this->selectedTopicId
            ? $allTopics->firstWhere('id', $this->selectedTopicId)
            : $allTopics->first();

        $submateriOptions = $activeTopic ? $activeTopic->skills : collect();
        $selectedPrimarySkill = $allSkills->firstWhere('id', $this->primarySkillId);
        $selectedSecondarySkills = $allSkills->whereIn('id', $this->secondarySkillIds)->values();

        $secondaryCandidateSkills = $this->showAllSecondarySkills
            ? $allSkills
            : $submateriOptions;

        return view('livewire.tutor.question-form', [
            'subjects' => $subjects,
            'activeTopic' => $activeTopic,
            'submateriOptions' => $submateriOptions,
            'secondaryCandidateSkills' => $secondaryCandidateSkills,
            'selectedPrimarySkill' => $selectedPrimarySkill,
            'selectedSecondarySkills' => $selectedSecondarySkills,
            'difficulties' => DifficultyLevel::cases(),
            'types' => QuestionType::cases(),
            'isEditing' => $this->questionId !== null,
        ]);
    }
}
