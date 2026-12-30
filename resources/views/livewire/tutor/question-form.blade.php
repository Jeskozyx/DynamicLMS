<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-lms-primary-strong">
                {{ $isEditing ? 'Sunting Butir Soal' : 'Authoring Soal UTBK-SNBT & Q-Matrix' }}
            </p>
            <h1 class="lms-page-title mt-1">
                {{ $isEditing ? 'Edit Soal '.$externalId : 'Buat Soal Baru per Materi & Kesulitan' }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pilih Materi dan Submateri UTBK-SNBT 2026; kode soal dibuat otomatis berformat ELC-MATERI-SUBMATERI-NOMOR.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('tutor.questions.template') }}"
                class="btn-surface-lms"
            >
                <x-lms.icon name="download" class="size-4" />
                <span>Unduh Template JSON</span>
            </a>
            <x-lms.button variant="surface" :href="route('tutor.questions')">
                <x-lms.icon name="chevron-left" class="size-4" />
                <span>Kembali ke Bank Soal</span>
            </x-lms.button>
        </div>
    </div>

    @if ($statusNotice)
        <div role="status" aria-live="polite">
            <x-lms.alert variant="success" title="Status Pembuatan Soal">
                {{ $statusNotice }}
            </x-lms.alert>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert">
            <x-lms.alert variant="danger" title="Periksa kembali isian formulir soal">
                <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-lms.alert>
        </div>
    @endif

    {{-- One-click structured templates divided by difficulty level --}}
    @unless ($isEditing)
        <x-lms.card
            title="Template Cepat per Tingkat Kesulitan"
            subtitle="Pilih salah satu template untuk mengisi kerangka soal, batas waktu, pilihan jawaban, dan pembahasan 3 bagian secara otomatis."
        >
            <div class="grid gap-3 md:grid-cols-3">
                <button
                    type="button"
                    wire:click="applyTemplate('easy_mcq')"
                    class="flex min-h-11 flex-col items-start gap-1 rounded-xl border border-lms-primary/35 bg-lms-primary-soft/55 p-3.5 text-left transition-colors hover:border-lms-primary hover:bg-lms-primary-soft"
                >
                    <span class="inline-flex items-center gap-1.5 text-xs font-extrabold uppercase tracking-wider text-lms-primary-strong">
                        <x-lms.icon name="copy" class="size-3.5" />
                        <span>Template Mudah</span>
                    </span>
                    <span class="text-sm font-bold text-brand-navy">Pilihan Ganda (A-E) &middot; 90 dtk</span>
                    <span class="text-xs text-muted-foreground">Penguatan konsep dasar dan langkah langsung.</span>
                </button>

                <button
                    type="button"
                    wire:click="applyTemplate('medium_mcq')"
                    class="flex min-h-11 flex-col items-start gap-1 rounded-xl border border-amber-400/70 bg-lms-secondary-soft/75 p-3.5 text-left transition-colors hover:border-amber-500 hover:bg-lms-secondary-soft"
                >
                    <span class="inline-flex items-center gap-1.5 text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                        <x-lms.icon name="copy" class="size-3.5" />
                        <span>Template Sedang</span>
                    </span>
                    <span class="text-sm font-bold text-brand-navy">Pilihan Ganda Aplikasi &middot; 120 dtk</span>
                    <span class="text-xs text-muted-foreground">Penerapan konsep dengan wacana atau tabel data.</span>
                </button>

                <button
                    type="button"
                    wire:click="applyTemplate('hard_tf')"
                    class="flex min-h-11 flex-col items-start gap-1 rounded-xl border border-pink-300 bg-priority-bg/85 p-3.5 text-left transition-colors hover:border-pink-400 hover:bg-priority-bg"
                >
                    <span class="inline-flex items-center gap-1.5 text-xs font-extrabold uppercase tracking-wider text-priority-text">
                        <x-lms.icon name="copy" class="size-3.5" />
                        <span>Template Sulit</span>
                    </span>
                    <span class="text-sm font-bold text-brand-navy">Matriks Benar/Salah HOTS &middot; 150 dtk</span>
                    <span class="text-xs text-muted-foreground">Penalaran multi-pernyataan bergaya UTBK-SNBT.</span>
                </button>
            </div>
        </x-lms.card>
    @endunless

    <div class="grid items-start gap-6 lg:grid-cols-[1.35fr_0.65fr]">
        {{-- Left Column: Accessible Question Authoring Form --}}
        <form
            wire:submit="save(false)"
            aria-labelledby="question-form-heading"
            class="min-w-0 space-y-6"
            novalidate
        >
            <h2 id="question-form-heading" class="sr-only">Formulir Pembuatan Soal Tutor</h2>

            {{-- Section 1: Difficulty, Type, & Cascading UTBK-SNBT Classification --}}
            <x-lms.card
                title="1. Klasifikasi Materi, Kesulitan & Pemetaan Q-Matrix"
                subtitle="Tentukan tingkat kesulitan, Materi (subtes), dan Submateri agar kode soal dan latihan adaptif tersinkronisasi."
            >
                <div class="space-y-5">
                    {{-- Difficulty radio group --}}
                    <fieldset>
                        <legend class="mb-2 text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            Tingkat Kesulitan <span aria-hidden="true" class="text-destructive">*</span>
                        </legend>
                        <div class="grid gap-2.5 sm:grid-cols-3">
                            @foreach ([
                                ['value' => 'easy', 'label' => 'Mudah', 'hint' => 'Konsep dasar (90 dtk)', 'tone' => 'border-lms-primary bg-lms-primary-soft/60 text-lms-primary-strong'],
                                ['value' => 'medium', 'label' => 'Sedang', 'hint' => 'Aplikasi konsep (120 dtk)', 'tone' => 'border-amber-500 bg-lms-secondary-soft text-brand-navy'],
                                ['value' => 'hard', 'label' => 'Sulit', 'hint' => 'Penalaran HOTS (150 dtk)', 'tone' => 'border-pink-500 bg-priority-bg text-priority-text'],
                            ] as $diffItem)
                                @php $isSelected = $difficulty === $diffItem['value']; @endphp
                                <label
                                    for="difficulty-{{ $diffItem['value'] }}"
                                    class="flex min-h-12 items-start gap-2.5 rounded-xl border-[1.5px] p-3 transition-colors {{ $isSelected ? $diffItem['tone'] : 'border-border bg-white text-brand-navy hover:border-lms-primary/60' }}"
                                >
                                    <input
                                        id="difficulty-{{ $diffItem['value'] }}"
                                        name="difficulty"
                                        type="radio"
                                        value="{{ $diffItem['value'] }}"
                                        wire:model.live="difficulty"
                                        class="mt-0.5 size-4 accent-lms-primary"
                                    >
                                    <span>
                                        <span class="block text-sm font-extrabold">{{ $diffItem['label'] }}</span>
                                        <span class="block text-xs text-muted-foreground">{{ $diffItem['hint'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('difficulty')
                            <p class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    {{-- Question type radio group --}}
                    <fieldset>
                        <legend class="mb-2 text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            Tipe Soal <span aria-hidden="true" class="text-destructive">*</span>
                        </legend>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            @foreach ([
                                ['value' => 'mcq', 'label' => 'Pilihan Ganda (A-E)', 'hint' => 'Satu kunci jawaban benar dari 2 sampai 5 opsi.'],
                                ['value' => 'true_false_matrix', 'label' => 'Benar / Salah (Matriks)', 'hint' => 'Beberapa pernyataan yang masing-masing dinilai Benar atau Salah.'],
                            ] as $typeItem)
                                @php $isSelectedType = $type === $typeItem['value']; @endphp
                                <label
                                    for="type-{{ $typeItem['value'] }}"
                                    class="flex min-h-12 items-start gap-2.5 rounded-xl border-[1.5px] p-3 transition-colors {{ $isSelectedType ? 'border-lms-primary bg-lms-primary-soft/55' : 'border-border bg-white hover:border-lms-primary/60' }}"
                                >
                                    <input
                                        id="type-{{ $typeItem['value'] }}"
                                        name="type"
                                        type="radio"
                                        value="{{ $typeItem['value'] }}"
                                        wire:model.live="type"
                                        class="mt-0.5 size-4 accent-lms-primary"
                                    >
                                    <span>
                                        <span class="block text-sm font-extrabold text-brand-navy">{{ $typeItem['label'] }}</span>
                                        <span class="block text-xs text-muted-foreground">{{ $typeItem['hint'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Cascading Dropdowns: Materi (Subtes) -> Submateri (Q-Matrix) --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="min-w-0">
                            <label for="selected-topic-id" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                Materi (Subtes UTBK-SNBT) <span aria-hidden="true" class="text-destructive">*</span>
                            </label>
                            <select
                                id="selected-topic-id"
                                name="selected_topic_id"
                                wire:model.live="selectedTopicId"
                                required
                                @error('selectedTopicId') aria-invalid="true" aria-describedby="selected-topic-error" @enderror
                                class="field-input-lms max-w-full"
                            >
                                @foreach ($subjects as $subject)
                                    <optgroup label="{{ $subject->name }}">
                                        @foreach ($subject->topics as $topic)
                                            <option value="{{ $topic->id }}">{{ $topic->code }} - {{ $topic->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('selectedTopicId')
                                <p id="selected-topic-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="primary-skill-id" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                Submateri Utama (Q-Matrix) <span aria-hidden="true" class="text-destructive">*</span>
                            </label>
                            <select
                                id="primary-skill-id"
                                name="primary_skill_id"
                                wire:model.live="primarySkillId"
                                required
                                @error('primarySkillId') aria-invalid="true" aria-describedby="primary-skill-error" @enderror
                                class="field-input-lms max-w-full"
                            >
                                @foreach ($submateriOptions as $skill)
                                    <option value="{{ $skill->id }}">{{ $skill->code }} - {{ $skill->name }}</option>
                                @endforeach
                            </select>
                            @error('primarySkillId')
                                <p id="primary-skill-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Auto-generated Code + Time Limit --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="min-w-0">
                            <label for="auto-question-code" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                Kode Soal (Otomatis)
                            </label>
                            <input
                                id="auto-question-code"
                                type="text"
                                value="{{ $externalId !== '' ? $externalId : 'Pilih submateri terlebih dahulu' }}"
                                readonly
                                aria-readonly="true"
                                class="field-input-lms bg-brand-off-white font-mono font-bold text-lms-primary-strong"
                            >
                            <p class="mt-1 text-xs text-muted-foreground">
                                Format otomatis: <span class="font-mono font-semibold text-brand-navy">ELC-MATERI-SUBMATERI-NOMOR</span>.
                            </p>
                        </div>

                        <div class="min-w-0">
                            <label for="time-limit-seconds" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                Batas Waktu (detik) <span aria-hidden="true" class="text-destructive">*</span>
                            </label>
                            <input
                                id="time-limit-seconds"
                                name="time_limit_seconds"
                                type="number"
                                min="30"
                                max="600"
                                step="15"
                                wire:model.live="timeLimitSeconds"
                                required
                                @error('timeLimitSeconds') aria-invalid="true" aria-describedby="time-limit-error" @enderror
                                class="field-input-lms tabular-nums"
                            >
                            <p class="mt-1 text-xs text-muted-foreground">Rentang 30 sampai 600 detik.</p>
                            @error('timeLimitSeconds')
                                <p id="time-limit-error" class="mt-1 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Secondary Q-Matrix skills (same Materi by default, optional cross-Materi toggle) --}}
                    <fieldset class="min-w-0">
                        <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                            <legend class="text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                Submateri Tambahan Q-Matrix (Opsional)
                            </legend>
                            <label for="toggle-all-secondary" class="inline-flex min-h-8 items-center gap-1.5 text-xs font-semibold text-lms-primary-strong">
                                <input
                                    id="toggle-all-secondary"
                                    type="checkbox"
                                    wire:model.live="showAllSecondarySkills"
                                    class="size-4 rounded accent-lms-primary"
                                >
                                <span>Tampilkan lintas materi</span>
                            </label>
                        </div>

                        <div class="max-h-36 space-y-1 overflow-y-auto rounded-xl border border-border bg-brand-off-white p-2.5">
                            @foreach ($secondaryCandidateSkills as $skill)
                                @if ($skill->id !== (int) $primarySkillId)
                                    <label
                                        for="secondary-skill-{{ $skill->id }}"
                                        class="flex min-h-9 items-center gap-2 rounded-lg px-2 py-1 text-xs hover:bg-white"
                                    >
                                        <input
                                            id="secondary-skill-{{ $skill->id }}"
                                            type="checkbox"
                                            value="{{ $skill->id }}"
                                            wire:model.live="secondarySkillIds"
                                            class="size-4 shrink-0 rounded accent-lms-primary"
                                        >
                                        <span class="shrink-0 whitespace-nowrap rounded bg-white px-1.5 py-0.5 font-mono font-bold text-brand-navy ring-1 ring-border">
                                            {{ $skill->code }}
                                        </span>
                                        <span class="truncate text-muted-foreground">{{ $skill->name }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    </fieldset>
                </div>
            </x-lms.card>

            {{-- Section 2: Stimulus, Stem, & Options --}}
            <x-lms.card
                title="2. Konten Soal & Kunci Jawaban"
                subtitle="Tuliskan stimulus (bila ada), pertanyaan inti, dan kunci jawaban yang akan dinilai otomatis."
            >
                <div class="space-y-4">
                    <div>
                        <label for="passage-text" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            Stimulus / Wacana / Data Pengantar (Opsional)
                        </label>
                        <textarea
                            id="passage-text"
                            name="passage_text"
                            rows="3"
                            wire:model.live.debounce.300ms="passageText"
                            placeholder="Contoh: Bacalah paragraf atau tabel data berikut dengan saksama..."
                            class="field-input-lms min-h-[5.5rem] py-2.5"
                        ></textarea>
                    </div>

                    <div>
                        <label for="question-stem" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            Pertanyaan Utama (Stem) <span aria-hidden="true" class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="question-stem"
                            name="stem"
                            rows="3"
                            wire:model.live.debounce.300ms="stem"
                            required
                            placeholder="Tuliskan pertanyaan yang harus dijawab siswa..."
                            @error('stem') aria-invalid="true" aria-describedby="stem-error" @enderror
                            class="field-input-lms min-h-[5.5rem] py-2.5"
                        ></textarea>
                        @error('stem')
                            <p id="stem-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Options Editor --}}
                    <fieldset class="space-y-3 pt-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <legend class="text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                {{ $type === 'mcq' ? 'Pilihan Jawaban & Kunci Benar' : 'Daftar Pernyataan & Kunci Benar/Salah' }}
                                <span aria-hidden="true" class="text-destructive">*</span>
                            </legend>
                            @if (count($options) < 5)
                                <x-lms.button type="button" variant="soft" size="sm" wire:click="addOption">
                                    <x-lms.icon name="plus" class="size-3.5" />
                                    <span>Tambah {{ $type === 'mcq' ? 'Opsi' : 'Pernyataan' }}</span>
                                </x-lms.button>
                            @endif
                        </div>

                        <div class="space-y-2.5">
                            @foreach ($options as $index => $option)
                                <div
                                    wire:key="option-row-{{ $type }}-{{ $index }}"
                                    class="flex flex-col gap-2 rounded-xl border border-border bg-brand-off-white p-3 sm:flex-row sm:items-center"
                                >
                                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-navy font-mono text-xs font-extrabold text-white">
                                        {{ $option['label'] }}
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <label for="option-content-{{ $index }}" class="sr-only">
                                            Teks {{ $type === 'mcq' ? 'Pilihan '.$option['label'] : 'Pernyataan '.$option['label'] }}
                                        </label>
                                        <input
                                            id="option-content-{{ $index }}"
                                            name="options[{{ $index }}][content]"
                                            type="text"
                                            wire:model.live.debounce.250ms="options.{{ $index }}.content"
                                            required
                                            placeholder="{{ $type === 'mcq' ? 'Isi teks pilihan '.$option['label'] : 'Isi teks pernyataan '.$option['label'] }}"
                                            class="field-input-lms"
                                        >
                                    </div>

                                    @if ($type === 'mcq')
                                        <label
                                            for="correct-option-{{ $index }}"
                                            class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl border px-3 text-xs font-bold {{ $correctOptionIndex === $index ? 'border-lms-primary bg-lms-primary-soft text-lms-primary-strong' : 'border-border bg-white text-brand-navy' }}"
                                        >
                                            <input
                                                id="correct-option-{{ $index }}"
                                                name="correct_option_index"
                                                type="radio"
                                                value="{{ $index }}"
                                                wire:model.live="correctOptionIndex"
                                                class="size-4 accent-lms-primary"
                                            >
                                            <span>Kunci Benar</span>
                                        </label>
                                    @else
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <label
                                                for="tf-true-{{ $index }}"
                                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border px-3 text-xs font-bold {{ $option['is_correct'] ? 'border-lms-primary bg-lms-primary-soft text-lms-primary-strong' : 'border-border bg-white text-brand-navy' }}"
                                            >
                                                <input
                                                    id="tf-true-{{ $index }}"
                                                    name="options[{{ $index }}][is_correct]"
                                                    type="radio"
                                                    value="1"
                                                    @checked($option['is_correct'])
                                                    wire:change="setStatementTruth({{ $index }}, true)"
                                                    class="size-4 accent-lms-primary"
                                                >
                                                <span>Benar</span>
                                            </label>
                                            <label
                                                for="tf-false-{{ $index }}"
                                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border px-3 text-xs font-bold {{ ! $option['is_correct'] ? 'border-destructive/60 bg-destructive-bg text-destructive-text' : 'border-border bg-white text-brand-navy' }}"
                                            >
                                                <input
                                                    id="tf-false-{{ $index }}"
                                                    name="options[{{ $index }}][is_correct]"
                                                    type="radio"
                                                    value="0"
                                                    @checked(! $option['is_correct'])
                                                    wire:change="setStatementTruth({{ $index }}, false)"
                                                    class="size-4 accent-destructive"
                                                >
                                                <span>Salah</span>
                                            </label>
                                        </div>
                                    @endif

                                    @if (count($options) > 2)
                                        <button
                                            type="button"
                                            wire:click="removeOption({{ $index }})"
                                            aria-label="Hapus {{ $type === 'mcq' ? 'opsi '.$option['label'] : 'pernyataan '.$option['label'] }}"
                                            class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-muted-foreground hover:border-destructive hover:text-destructive-text"
                                        >
                                            <x-lms.icon name="trash-2" class="size-4" />
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @error('options')
                            <p class="text-xs font-semibold text-destructive-text">{{ $message }}</p>
                        @enderror
                        @error('options.*.content')
                            <p class="text-xs font-semibold text-destructive-text">{{ $message }}</p>
                        @enderror
                    </fieldset>
                </div>
            </x-lms.card>

            {{-- Section 3: 3-Part Explanation --}}
            <x-lms.card
                title="3. Pembahasan 3 Bagian Konstanta"
                subtitle="Muncul otomatis setelah siswa menjawab soal pada Latihan Adaptif maupun di Rapor Analisis Butir."
            >
                <div class="space-y-4">
                    <div>
                        <label for="key-concept" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            Konsep Kunci <span aria-hidden="true" class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="key-concept"
                            name="key_concept"
                            rows="2"
                            wire:model.live.debounce.300ms="keyConcept"
                            required
                            placeholder="Rumus inti atau kaidah utama yang mendasari soal ini..."
                            @error('keyConcept') aria-invalid="true" aria-describedby="key-concept-error" @enderror
                            class="field-input-lms min-h-[4.5rem] py-2.5"
                        ></textarea>
                        @error('keyConcept')
                            <p id="key-concept-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="solution-steps" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            Langkah Penyelesaian <span aria-hidden="true" class="text-destructive">*</span>
                        </label>
                        <textarea
                            id="solution-steps"
                            name="solution_steps"
                            rows="4"
                            wire:model.live.debounce.300ms="solutionSteps"
                            required
                            placeholder="1. Tulis langkah pertama...&#10;2. Lanjutkan analisis...&#10;3. Simpulkan jawaban akhir."
                            @error('solutionSteps') aria-invalid="true" aria-describedby="solution-steps-error" @enderror
                            class="field-input-lms min-h-[7rem] font-mono text-xs py-2.5"
                        ></textarea>
                        @error('solutionSteps')
                            <p id="solution-steps-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quick-trick" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            Trik Cepat Konstanta (Opsional)
                        </label>
                        <textarea
                            id="quick-trick"
                            name="quick_trick"
                            rows="2"
                            wire:model.live.debounce.300ms="quickTrick"
                            placeholder="Tips cepat eliminasi atau pola pintar untuk soal UTBK-SNBT..."
                            class="field-input-lms min-h-[4.5rem] py-2.5"
                        ></textarea>
                    </div>
                </div>
            </x-lms.card>

            {{-- Form Submit Actions --}}
            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-lms.button variant="ghost" :href="route('tutor.questions')">
                    Batal
                </x-lms.button>
                @unless ($isEditing)
                    <x-lms.button
                        type="button"
                        variant="surface"
                        wire:click="save(true)"
                        wire:loading.attr="disabled"
                    >
                        <x-lms.icon name="plus" class="size-4" />
                        <span>Simpan &amp; Buat Soal Lain</span>
                    </x-lms.button>
                @endunless
                <x-lms.button
                    type="submit"
                    variant="primary"
                    wire:loading.attr="disabled"
                >
                    <x-lms.icon name="check" class="size-4" />
                    <span wire:loading.remove wire:target="save">{{ $isEditing ? 'Simpan Perubahan' : 'Simpan ke Bank Soal' }}</span>
                    <span wire:loading wire:target="save">Menyimpan soal...</span>
                </x-lms.button>
            </div>
        </form>

        {{-- Right Column: Sticky Live Preview Card --}}
        <aside aria-label="Pratinjau tampilan soal siswa" class="min-w-0 lg:sticky lg:top-20">
            <x-lms.card title="Pratinjau Langsung Siswa" subtitle="Tampilan soal saat muncul di Latihan Adaptif.">
                <div class="space-y-4 text-sm">
                    @if ($externalId !== '')
                        <p class="font-mono text-xs font-extrabold text-lms-primary-strong">
                            {{ $externalId }}
                            @if ($activeTopic)
                                &middot; {{ $activeTopic->name }}
                            @endif
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-1.5">
                        @php
                            $diffBadge = match ($difficulty) {
                                'easy' => ['label' => 'Mudah', 'class' => 'bg-lms-primary-soft text-lms-primary-strong border-lms-primary/30'],
                                'hard' => ['label' => 'Sulit', 'class' => 'bg-priority-bg text-priority-text border-pink-300'],
                                default => ['label' => 'Sedang', 'class' => 'bg-lms-secondary-soft text-brand-navy border-amber-400/70'],
                            };
                        @endphp
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $diffBadge['class'] }}">
                            Level: {{ $diffBadge['label'] }}
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full border border-border bg-brand-off-white px-2.5 py-0.5 text-xs font-semibold text-brand-navy tabular-nums">
                            <x-lms.icon name="clock" class="size-3.5" />
                            <span>{{ $timeLimitSeconds }} dtk</span>
                        </span>
                        @if ($selectedPrimarySkill)
                            <span class="rounded-lg bg-lms-primary-soft px-2 py-0.5 font-mono text-xs font-bold text-lms-primary-strong">
                                {{ $selectedPrimarySkill->code }}
                            </span>
                        @endif
                        @foreach ($selectedSecondarySkills as $secSkill)
                            <span class="rounded-lg bg-muted px-2 py-0.5 font-mono text-xs font-semibold text-muted-foreground">
                                {{ $secSkill->code }}
                            </span>
                        @endforeach
                    </div>

                    @if (trim($passageText) !== '')
                        <div class="rounded-xl border border-border bg-brand-off-white p-3 text-xs leading-relaxed text-brand-navy">
                            {{ $passageText }}
                        </div>
                    @endif

                    <p class="font-bold leading-relaxed text-brand-navy">
                        {{ trim($stem) !== '' ? $stem : 'Pertanyaan utama soal akan tampil di sini saat Anda mengetik...' }}
                    </p>

                    <ul class="space-y-2">
                        @foreach ($options as $index => $opt)
                            @php
                                $isKey = $type === 'mcq' ? ($index === $correctOptionIndex) : (bool) $opt['is_correct'];
                            @endphp
                            <li class="flex items-start justify-between gap-2 rounded-xl border p-2.5 text-xs {{ $isKey ? 'border-lms-primary bg-lms-primary-soft/60 font-semibold text-brand-navy' : 'border-border bg-white text-brand-navy' }}">
                                <span>
                                    <strong>{{ $opt['label'] }}.</strong>
                                    {{ trim((string) $opt['content']) !== '' ? $opt['content'] : 'Teks pilihan belum diisi' }}
                                </span>
                                <span class="shrink-0 font-bold {{ $isKey ? 'text-lms-primary-strong' : 'text-muted-foreground' }}">
                                    {{ $type === 'mcq' ? ($isKey ? 'Kunci' : '') : ($isKey ? 'Benar' : 'Salah') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    @if (trim($keyConcept) !== '' || trim($solutionSteps) !== '')
                        <div class="space-y-1.5 rounded-xl border border-border bg-brand-off-white p-3 text-xs">
                            <p class="font-extrabold uppercase tracking-wider text-lms-primary-strong">Ringkasan Pembahasan</p>
                            @if (trim($keyConcept) !== '')
                                <p class="text-brand-navy">{{ $keyConcept }}</p>
                            @endif
                            @if (trim($quickTrick) !== '')
                                <p class="rounded-lg border border-amber-400/70 bg-lms-secondary-soft px-2.5 py-1.5 font-medium text-brand-navy">
                                    <strong>Trik Cepat:</strong> {{ $quickTrick }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            </x-lms.card>
        </aside>
    </div>
</div>
