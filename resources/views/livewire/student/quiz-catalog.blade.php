<div class="space-y-6" wire:poll.visible.6s="syncLive">
    {{-- Dark Konstanta catalog header & live search --}}
    <section class="rounded-panel bg-linear-to-br from-[#062E36] via-[#094750] to-[#0D6E68] px-5 py-7 text-white shadow-soft sm:px-7 sm:py-9">
        <div class="max-w-3xl space-y-3">
            <h1 class="text-2xl font-extrabold leading-tight sm:text-3xl">
                Katalog Bank Soal UTBK-SNBT
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                Cari butir soal berdasarkan materi, tingkat kesulitan, atau kode soal. Setiap butir dilengkapi konsep kunci, langkah penyelesaian, dan trik cepat Konstanta.
            </p>

            <div class="pt-2">
                <label for="catalog-search" class="mb-1.5 block text-xs font-bold text-brand-yellow">
                    Cari soal berdasarkan kata kunci, topik, atau kode soal (misal: median, kubus, SPLTV)
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-muted-foreground">
                        <x-lms.icon name="search" class="size-5" />
                    </span>
                    <input
                        id="catalog-search"
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Ketik topik, rumus, atau kode soal..."
                        class="h-14 w-full rounded-2xl border-2 border-white/25 bg-white pl-12 pr-4 text-sm font-medium text-brand-navy placeholder:text-muted-foreground focus:border-brand-yellow focus:outline-none sm:text-base"
                    >
                </div>
            </div>

            <div class="grid max-w-xl grid-cols-3 gap-2.5 pt-2 sm:gap-3">
                <div class="rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-center">
                    <p class="text-lg font-black tabular-nums sm:text-xl">{{ $totalActiveQuestions }}</p>
                    <p class="text-xs text-white/85">Soal Aktif</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-center">
                    <p class="text-lg font-black tabular-nums sm:text-xl">{{ $topics->count() }}</p>
                    <p class="text-xs text-white/85">Materi UTBK</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-center">
                    <p class="text-lg font-black tabular-nums sm:text-xl">3</p>
                    <p class="text-xs text-white/85">Level Adaptif</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Tiered filter card --}}
    <section class="card-lms space-y-4 shadow-soft" aria-label="Filter katalog bank soal">
        <div class="space-y-2.5">
            <div class="flex items-center gap-2.5">
                <span class="flex size-8 items-center justify-center rounded-xl bg-[#082E36] text-xs font-extrabold text-brand-yellow">1</span>
                <h2 class="text-sm font-bold text-brand-navy">Pilih Materi UTBK-SNBT</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    wire:click="$set('selectedTopic', 'all')"
                    aria-pressed="{{ $selectedTopic === 'all' ? 'true' : 'false' }}"
                    class="inline-flex min-h-10 items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition-colors sm:text-sm {{ $selectedTopic === 'all' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/50' }}"
                >
                    <span>Semua Materi</span>
                </button>
                @foreach ($topics as $topic)
                    <button
                        type="button"
                        wire:click="$set('selectedTopic', '{{ $topic->code }}')"
                        aria-pressed="{{ $selectedTopic === $topic->code ? 'true' : 'false' }}"
                        class="inline-flex min-h-10 items-center gap-2 rounded-2xl border px-4 py-2 text-xs font-bold transition-colors sm:text-sm {{ $selectedTopic === $topic->code ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/50' }}"
                    >
                        <span>{{ $topic->name }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-2.5 border-t border-border pt-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-xl bg-[#082E36] text-xs font-extrabold text-brand-yellow">2</span>
                    <h2 class="text-sm font-bold text-brand-navy">Pilih Tingkat Kesulitan</h2>
                </div>
                <p wire:loading wire:target="search,selectedTopic,selectedDifficulty,resetFilters,gotoPage,nextPage,previousPage" class="text-xs font-semibold text-lms-primary-strong" aria-live="polite">
                    Memuat daftar soal...
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    wire:click="$set('selectedDifficulty', 'all')"
                    aria-pressed="{{ $selectedDifficulty === 'all' ? 'true' : 'false' }}"
                    class="inline-flex min-h-10 items-center rounded-2xl border px-4 py-2 text-xs font-bold transition-colors sm:text-sm {{ $selectedDifficulty === 'all' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/50' }}"
                >
                    Semua Level
                </button>
                @foreach ($difficulties as $level)
                    <button
                        type="button"
                        wire:click="$set('selectedDifficulty', '{{ $level->value }}')"
                        aria-pressed="{{ $selectedDifficulty === $level->value ? 'true' : 'false' }}"
                        class="inline-flex min-h-10 items-center rounded-2xl border px-4 py-2 text-xs font-bold transition-colors sm:text-sm {{ $selectedDifficulty === $level->value ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/50' }}"
                    >
                        {{ $level->label() }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Result header --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-semibold text-muted-foreground">
            Menampilkan <span class="font-bold tabular-nums text-brand-navy">{{ $questions->firstItem() ?? 0 }}-{{ $questions->lastItem() ?? 0 }}</span>
            dari <span class="font-bold tabular-nums text-brand-navy">{{ number_format($questions->total(), 0, ',', '.') }}</span> butir soal
        </p>
        @if ($search !== '' || $selectedTopic !== 'all' || $selectedDifficulty !== 'all')
            <x-lms.button variant="ghost" size="sm" wire:click="resetFilters">
                <x-lms.icon name="rotate-ccw" class="size-3.5" />
                <span>Reset Filter</span>
            </x-lms.button>
        @endif
    </div>

    {{-- Question cards skeleton during search, filter, and pagination --}}
    <div wire:loading.delay.shortest wire:target="search,selectedTopic,selectedDifficulty,resetFilters,gotoPage,nextPage,previousPage">
        <x-lms.skeleton variant="catalog-cards" :count="4" />
    </div>

    {{-- Question cards grid --}}
    <div wire:loading.delay.shortest.class="hidden" wire:target="search,selectedTopic,selectedDifficulty,resetFilters,gotoPage,nextPage,previousPage">
    @if ($questions->isEmpty())
        <x-lms.empty-state
            title="Tidak ada soal yang cocok dengan filter"
            description="Coba ubah kata kunci pencarian, pilih topik lain, atau tampilkan seluruh soal Matematika TKA."
            icon="book-open"
        >
            <x-slot:action>
                <x-lms.button variant="primary" wire:click="resetFilters">
                    <x-lms.icon name="rotate-ccw" class="size-4" />
                    <span>Tampilkan Semua Soal</span>
                </x-lms.button>
            </x-slot:action>
        </x-lms.empty-state>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($questions as $question)
                @php
                    $difficultyClass = match ($question->difficulty) {
                        \App\Enums\DifficultyLevel::Easy => 'bg-lms-primary-soft text-lms-primary-strong border-lms-primary/30',
                        \App\Enums\DifficultyLevel::Medium => 'bg-lms-secondary-soft text-brand-navy border-amber-400/70',
                        \App\Enums\DifficultyLevel::Hard => 'bg-priority-bg text-priority-text border-priority-text/30',
                    };
                    $primarySkill = $question->skills->firstWhere('pivot.is_primary', true) ?? $question->skills->first();
                @endphp

                <article class="flex flex-col justify-between rounded-card border border-border bg-white p-5 transition-colors hover:border-lms-primary/60">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-muted-foreground">
                                {{ $question->external_id ?? 'LOKAL-'.$question->id }}
                            </span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full border border-border bg-muted px-2.5 py-0.5 text-xs font-semibold text-brand-navy">
                                    {{ $question->type->label() }}
                                </span>
                                <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $difficultyClass }}">
                                    {{ $question->difficulty->label() }}
                                </span>
                            </div>
                        </div>

                        <h3 class="mt-3 text-base font-bold leading-snug text-brand-navy">
                            {{ \Illuminate\Support\Str::limit($question->stem, 125) }}
                        </h3>

                        @if ($question->passage_text)
                            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                                {{ \Illuminate\Support\Str::limit($question->passage_text, 130) }}
                            </p>
                        @endif

                        <div class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-brand-off-white p-3 text-center text-xs">
                            <div>
                                <p class="font-bold tabular-nums text-brand-navy">{{ $question->options->count() }}</p>
                                <p class="text-muted-foreground">Opsi</p>
                            </div>
                            <div class="border-x border-border">
                                <p class="font-bold tabular-nums text-brand-navy">{{ $question->time_limit_seconds }} dtk</p>
                                <p class="text-muted-foreground">Batas Waktu</p>
                            </div>
                            <div>
                                <p class="font-bold text-brand-navy">{{ $question->skills->count() }} Skill</p>
                                <p class="text-muted-foreground">Q-Matrix</p>
                            </div>
                        </div>

                        @if ($primarySkill)
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($question->skills as $skill)
                                    <span class="rounded-lg bg-muted px-2 py-1 font-mono text-xs font-semibold text-brand-navy">
                                        {{ $skill->code }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="mt-5">
                        <x-lms.button variant="catalog" @click="$dispatch('lms-open-student-preview')" wire:click="openPreview({{ $question->id }})">
                            <span>Lihat Soal &amp; Pembahasan</span>
                            <x-lms.icon name="arrow-right" class="size-4" />
                        </x-lms.button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($questions->hasPages())
            <div class="pt-2">
                {{ $questions->links() }}
            </div>
        @endif
    @endif
    </div>

    {{-- Native modal <dialog> for question & 3-part explanation preview --}}
    <dialog
        id="student-question-preview-dialog"
        wire:ignore.self
        closedby="any"
        aria-labelledby="student-preview-title"
        class="lms-modal-dialog max-w-2xl"
        x-data="{ open: @entangle('previewQuestionId'), loading: false }"
        @lms-open-student-preview.window="loading = true; if (!$el.open) { $el.showModal(); }"
        x-effect="
            if (open) {
                loading = false;
                if (!$el.open) { $el.showModal(); }
            } else if (!loading && $el.open) {
                $el.close();
            }
        "
        x-on:close="loading = false; if (open) { $wire.closePreview(); }"
    >
        <div x-show="loading" style="display: none" class="flex min-h-0 flex-1 flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div>
                    <p class="font-mono text-xs font-bold text-lms-primary-strong">BANK SOAL UTBK-SNBT</p>
                    <p role="status" aria-live="polite" class="text-base font-bold text-brand-navy sm:text-lg">
                        Memuat pratinjau butir soal...
                    </p>
                </div>
                <button
                    type="button"
                    @click="loading = false; $el.closest('dialog').close()"
                    aria-label="Tutup pratinjau soal"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="x" class="size-4" />
                </button>
            </div>
            <x-lms.skeleton variant="question-preview" />
        </div>

        @if ($previewQuestion)
            <div x-show="!loading" class="flex min-h-0 flex-1 flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <p class="font-mono text-xs font-bold text-lms-primary-strong">
                        {{ $previewQuestion->external_id ?? 'SOAL-'.$previewQuestion->id }} &middot; {{ $previewQuestion->difficulty->label() }}
                    </p>
                    <h2 id="student-preview-title" class="truncate text-base font-bold text-brand-navy sm:text-lg">
                        Pratinjau Butir Soal ({{ $previewQuestion->type->label() }})
                    </h2>
                </div>
                <button
                    type="button"
                    wire:click="closePreview"
                    aria-label="Tutup pratinjau soal"
                    autofocus
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="x" class="size-4" />
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
                @if ($previewQuestion->passage_text)
                    <div class="rounded-xl border border-border bg-brand-off-white p-4">
                        <p class="mb-1.5 flex items-center gap-1.5 text-xs font-bold text-muted-foreground">
                            <x-lms.icon name="file-text" class="size-4" />
                            <span>Wacana / Data Soal</span>
                        </p>
                        <p class="max-w-[68ch] text-sm leading-relaxed text-brand-navy">{{ $previewQuestion->passage_text }}</p>
                    </div>
                @endif

                <p class="max-w-[68ch] text-base font-bold leading-relaxed text-brand-navy">
                    {{ $previewQuestion->stem }}
                </p>

                <ul class="space-y-2.5">
                    @foreach ($previewQuestion->options as $option)
                        <li class="flex items-start justify-between gap-3 rounded-xl border p-3.5 text-sm {{ $showExplanation && $option->is_correct ? 'border-lms-primary bg-lms-primary-soft/60 font-semibold text-brand-navy' : 'border-border bg-white text-brand-navy' }}">
                            <div class="flex items-start gap-3">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold {{ $showExplanation && $option->is_correct ? 'bg-lms-primary text-white' : 'bg-muted text-muted-foreground' }}">
                                    {{ $option->label }}
                                </span>
                                <span class="pt-0.5">{{ $option->content }}</span>
                            </div>

                            @if ($showExplanation)
                                @if ($previewQuestion->type === \App\Enums\QuestionType::TrueFalseMatrix)
                                    <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $option->is_correct ? 'border-lms-primary/40 bg-lms-primary-soft text-lms-primary-strong' : 'border-priority-text/30 bg-priority-bg text-priority-text' }}">
                                        {{ $option->is_correct ? 'Benar' : 'Salah' }}
                                    </span>
                                @elseif ($option->is_correct)
                                    <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-lms-primary-strong">
                                        <x-lms.icon name="check" class="size-4" />
                                        <span>Kunci Benar</span>
                                    </span>
                                @endif
                            @endif
                        </li>
                    @endforeach
                </ul>

                <div class="pt-1">
                    <button
                        type="button"
                        wire:click="toggleExplanation"
                        aria-expanded="{{ $showExplanation ? 'true' : 'false' }}"
                        class="flex min-h-11 w-full items-center justify-between gap-3 rounded-xl border border-lms-primary/30 bg-lms-primary-soft/50 px-4 py-3 text-sm font-semibold text-brand-navy hover:bg-lms-primary-soft"
                    >
                        <span class="flex items-center gap-2">
                            <x-lms.icon name="lightbulb" class="size-4 text-lms-primary-strong" />
                            <span>{{ $showExplanation ? 'Tutup Kunci dan Pembahasan' : 'Buka Kunci dan Pembahasan' }}</span>
                        </span>
                        <x-lms.icon name="chevron-down" class="size-4 transition-transform {{ $showExplanation ? 'rotate-180' : '' }}" />
                    </button>

                    @if ($showExplanation)
                        <div class="mt-3 space-y-3 rounded-xl border border-border bg-white p-4 text-sm">
                            @if ($previewQuestion->key_concept)
                                <div>
                                    <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-lms-primary-strong">
                                        <x-lms.icon name="circle-check" class="size-3.5" />
                                        <span>Konsep Kunci</span>
                                    </p>
                                    <p class="mt-1 leading-relaxed text-brand-navy">{{ $previewQuestion->key_concept }}</p>
                                </div>
                            @endif

                            @if ($previewQuestion->solution_steps)
                                <div class="border-t border-border pt-3">
                                    <p class="text-xs font-bold uppercase tracking-wide text-muted-foreground">Langkah Penyelesaian</p>
                                    <p class="mt-1 whitespace-pre-line font-mono text-xs leading-relaxed text-brand-navy sm:text-sm">{{ $previewQuestion->solution_steps }}</p>
                                </div>
                            @endif

                            @if ($previewQuestion->quick_trick)
                                <div class="rounded-xl border border-amber-400/70 bg-lms-secondary-soft p-3.5 text-brand-navy">
                                    <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide">
                                        <x-lms.icon name="lightbulb" class="size-3.5" />
                                        <span>Trik Cepat Konstanta</span>
                                    </p>
                                    <p class="mt-1 leading-relaxed">{{ $previewQuestion->quick_trick }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-border bg-brand-off-white px-5 py-3.5 sm:px-6">
                <p class="text-xs text-muted-foreground">
                    Batas waktu adaptif: <span class="font-mono font-bold text-brand-navy">{{ $previewQuestion->time_limit_seconds }} detik</span>
                </p>
                <x-lms.button variant="surface" size="sm" wire:click="closePreview">
                    Tutup
                </x-lms.button>
            </div>
            </div>
        @endif
    </dialog>
</div>
