<?php

namespace App\Livewire\Tutor;

use App\Enums\DifficultyLevel;
use App\Enums\QuestionSource;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Skill;
use App\Models\Topic;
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

    public ?int $primarySkillId = null;

    /** @var list<int> */
    public array $secondarySkillIds = [];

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

            $question->load(['options', 'skills']);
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
            $this->secondarySkillIds = $question->skills
                ->filter(static fn (Skill $skill): bool => $primary === null || $skill->id !== $primary->id)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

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
                $this->primarySkillId = $matchedSkill->id;
            }
        }

        if ($this->primarySkillId === null) {
            $this->primarySkillId = Skill::query()->orderBy('code')->value('id');
        }

        $this->externalId = $this->generateNextLocalCode();
        $this->options = $this->defaultOptionsForType($this->type);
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
        $skillLabel = $selectedSkill?->name ?? 'Matematika TKA';

        if ($preset === 'easy_mcq') {
            $this->difficulty = DifficultyLevel::Easy->value;
            $this->type = QuestionType::Mcq->value;
            $this->timeLimitSeconds = 90;
            $this->passageText = "Data latihan dasar untuk keterampilan {$skillLabel}: [tuliskan angka atau tabel singkat di sini].";
            $this->stem = "Berdasarkan informasi di atas, berapakah nilai utama yang ditanyakan pada konsep {$skillLabel}?";
            $this->options = [
                ['label' => 'A', 'content' => 'Pilihan A (pengecoh umum 1)', 'is_correct' => false],
                ['label' => 'B', 'content' => 'Pilihan B (pengecoh umum 2)', 'is_correct' => false],
                ['label' => 'C', 'content' => 'Pilihan C (jawaban benar)', 'is_correct' => true],
                ['label' => 'D', 'content' => 'Pilihan D (pengecoh umum 3)', 'is_correct' => false],
                ['label' => 'E', 'content' => 'Pilihan E (pengecoh umum 4)', 'is_correct' => false],
            ];
            $this->correctOptionIndex = 2;
            $this->keyConcept = "Konsep dasar {$skillLabel} yang wajib diingat siswa sebelum menghitung.";
            $this->solutionSteps = "1. Identifikasi informasi yang diketahui dari soal.\n2. Substitusikan ke rumus dasar {$skillLabel}.\n3. Sederhanakan untuk memperoleh jawaban akhir (C).";
            $this->quickTrick = 'Tulis trik pengecekan cepat atau eliminasi opsi untuk soal level Mudah.';
            $this->statusNotice = 'Template soal Mudah (Pilihan Ganda) diterapkan. Silakan ubah teks soal dan opsi sesuai kebutuhan.';
        } elseif ($preset === 'medium_mcq') {
            $this->difficulty = DifficultyLevel::Medium->value;
            $this->type = QuestionType::Mcq->value;
            $this->timeLimitSeconds = 120;
            $this->passageText = "Studi kasus penerapan {$skillLabel}: [tuliskan skenario atau perbandingan dua kondisi di sini].";
            $this->stem = 'Jika kondisi tambahan tersebut diterapkan, berapakah hasil akhir yang tepat?';
            $this->options = [
                ['label' => 'A', 'content' => 'Pilihan A', 'is_correct' => false],
                ['label' => 'B', 'content' => 'Pilihan B (jawaban benar)', 'is_correct' => true],
                ['label' => 'C', 'content' => 'Pilihan C', 'is_correct' => false],
                ['label' => 'D', 'content' => 'Pilihan D', 'is_correct' => false],
                ['label' => 'E', 'content' => 'Pilihan E', 'is_correct' => false],
            ];
            $this->correctOptionIndex = 1;
            $this->keyConcept = "Penerapan rumus dan hubungan antar-besaran pada {$skillLabel}.";
            $this->solutionSteps = "1. Susun model atau persamaan dari stimulus.\n2. Lakukan perhitungan bertahap dengan teliti.\n3. Cocokkan hasil akhir dengan opsi jawaban (B).";
            $this->quickTrick = 'Gunakan estimasi atau perbandingan rasio agar pengerjaan di bawah 2 menit.';
            $this->statusNotice = 'Template soal Sedang (Pilihan Ganda) diterapkan. Silakan sesuaikan konten soal.';
        } elseif ($preset === 'hard_tf') {
            $this->difficulty = DifficultyLevel::Hard->value;
            $this->type = QuestionType::TrueFalseMatrix->value;
            $this->timeLimitSeconds = 150;
            $this->passageText = "Stimulus penalaran HOTS untuk {$skillLabel}: [tuliskan kondisi multi-langkah atau data analisis di sini].";
            $this->stem = 'Tentukan apakah setiap pernyataan berikut Benar atau Salah berdasarkan stimulus tersebut.';
            $this->options = [
                ['label' => '1', 'content' => 'Pernyataan 1 (isi pernyataan yang bernilai Benar).', 'is_correct' => true],
                ['label' => '2', 'content' => 'Pernyataan 2 (isi pernyataan pengecoh bernilai Salah).', 'is_correct' => false],
                ['label' => '3', 'content' => 'Pernyataan 3 (isi kesimpulan analisis bernilai Benar).', 'is_correct' => true],
            ];
            $this->keyConcept = "Analisis mendalam dan verifikasi syarat batas pada {$skillLabel}.";
            $this->solutionSteps = "1. Uji pernyataan 1 menggunakan data stimulus (Benar).\n2. Periksa jebakan pada pernyataan 2 (Salah).\n3. Verifikasi pernyataan 3 dengan langkah penutup (Benar).";
            $this->quickTrick = 'Uji pernyataan paling sederhana lebih dulu untuk menghemat waktu analisis matriks.';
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

        $code = trim($this->externalId) !== '' ? strtoupper(trim($this->externalId)) : $this->generateNextLocalCode();

        $savedQuestion = DB::transaction(function () use ($subjectId, $code, $normalizedOptions): Question {
            $attributes = [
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
            ];

            if ($this->questionId !== null) {
                $question = Question::query()->findOrFail($this->questionId);
                abort_if($question->source->isReadOnly(), 403);
                $question->update($attributes);
            } else {
                $question = Question::query()->create([
                    ...$attributes,
                    'source' => QuestionSource::Local,
                    'synced_at' => Carbon::now(),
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
            $this->externalId = $this->generateNextLocalCode();
            $this->passageText = '';
            $this->stem = '';
            $this->options = $this->defaultOptionsForType($this->type);
            $this->correctOptionIndex = 0;
            $this->keyConcept = '';
            $this->solutionSteps = '';
            $this->quickTrick = '';
            $this->statusNotice = "Soal {$savedQuestion->external_id} (level {$difficultyLabel}) tersimpan dan langsung aktif di bank soal. Form siap untuk soal berikutnya.";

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
            'externalId' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('questions', 'external_id')
                    ->where(static fn ($query) => $query->where('source', QuestionSource::Local->value)->whereNull('deleted_at'))
                    ->ignore($this->questionId),
            ],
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
            'externalId.unique' => 'Kode soal lokal ini sudah dipakai. Gunakan kode lain atau kosongkan agar dibuat otomatis.',
            'primarySkillId.required' => 'Pilih keterampilan utama (Q-Matrix) untuk soal ini.',
            'stem.required' => 'Pertanyaan utama soal wajib diisi.',
            'stem.min' => 'Pertanyaan utama minimal 10 karakter agar jelas bagi siswa.',
            'options.min' => 'Minimal harus ada 2 pilihan atau pernyataan.',
            'options.*.content.required' => 'Semua teks pilihan jawaban atau pernyataan wajib diisi.',
            'keyConcept.required' => 'Konsep kunci pembahasan wajib diisi.',
            'solutionSteps.required' => 'Langkah penyelesaian wajib diisi agar siswa memahami pembahasan.',
        ];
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

    private function generateNextLocalCode(): string
    {
        $existingCount = Question::withTrashed()
            ->where('source', QuestionSource::Local->value)
            ->count();

        $sequence = $existingCount + 1;
        do {
            $candidate = sprintf('ELC-LOKAL-%03d', $sequence);
            $exists = Question::withTrashed()
                ->where('source', QuestionSource::Local->value)
                ->where('external_id', $candidate)
                ->exists();
            $sequence++;
        } while ($exists);

        return $candidate;
    }

    public function render(): View
    {
        $topics = Topic::query()
            ->with(['skills' => static fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $allSkills = $topics->flatMap->skills;
        $selectedPrimarySkill = $allSkills->firstWhere('id', $this->primarySkillId);
        $selectedSecondarySkills = $allSkills->whereIn('id', $this->secondarySkillIds)->values();

        return view('livewire.tutor.question-form', [
            'topics' => $topics,
            'allSkills' => $allSkills,
            'selectedPrimarySkill' => $selectedPrimarySkill,
            'selectedSecondarySkills' => $selectedSecondarySkills,
            'difficulties' => DifficultyLevel::cases(),
            'types' => QuestionType::cases(),
            'isEditing' => $this->questionId !== null,
        ]);
    }
}
