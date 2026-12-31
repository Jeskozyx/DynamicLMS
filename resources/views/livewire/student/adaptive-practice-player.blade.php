<div class="mx-auto max-w-4xl space-y-5">
    {{-- Compact focus header: skill name, back link, 3-step level indicator --}}
    <section class="card-lms space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <a
                    href="{{ route('student.dashboard') }}"
                    class="inline-flex min-h-11 items-center gap-1 text-xs font-bold text-lms-primary-strong hover:underline"
                >
                    <x-lms.icon name="chevron-left" class="size-4" />
                    <span>Kembali ke Skill Map</span>
                </a>
                <h1 class="mt-1 text-lg font-extrabold text-brand-navy sm:text-2xl">
                    Latihan Adaptif: {{ $skill->name }}
                </h1>
                <p class="text-xs text-muted-foreground sm:text-sm">
                    {{ $skill->topic->name }} &middot; Tanpa fitur lewati &middot; Batas kesalahan remedial: {{ $wrongCount }}/{{ $stopWrongLimit }}
                </p>
            </div>

            @if ($currentQuestion && ! $showingSummary && $lastFeedback === null)
                <div
                    wire:key="timer-{{ $session->id }}-{{ $currentQuestion->id }}"
                    x-data="{
                        remaining: {{ $currentQuestion->time_limit_seconds }},
                        elapsed: 0,
                        intervalId: null,
                        start() {
                            this.intervalId = setInterval(() => {
                                if (this.remaining > 0) {
                                    this.remaining--;
                                    this.elapsed++;
                                }
                                if (this.remaining <= 0) {
                                    clearInterval(this.intervalId);
                                    this.intervalId = null;
                                    $wire.submitTimeout(this.elapsed);
                                }
                            }, 1000);
                        },
                        destroy() {
                            if (this.intervalId) {
                                clearInterval(this.intervalId);
                                this.intervalId = null;
                            }
                        },
                        format(sec) {
                            const m = String(Math.floor(sec / 60)).padStart(2, '0');
                            const s = String(sec % 60).padStart(2, '0');
                            return `${m}:${s}`;
                        }
                    }"
                    x-init="start()"
                    class="flex items-center gap-2 rounded-xl border px-3.5 py-2 font-mono text-sm font-bold tabular-nums"
                    :class="remaining <= 15 ? 'border-priority-text/50 bg-priority-bg text-priority-text' : 'border-border bg-brand-off-white text-brand-navy'"
                    aria-live="off"
                >
                    <x-lms.icon name="clock" class="size-4 shrink-0" />
                    <span>
                        Sisa Waktu: <span x-text="format(remaining)"></span>
                        <span x-show="remaining <= 15" x-cloak class="ml-1 font-extrabold">(Segera habis)</span>
                    </span>
                </div>
            @elseif ($currentQuestion && ! $showingSummary && $lastFeedback !== null)
                <div class="flex items-center gap-2 rounded-xl border border-border bg-muted px-3.5 py-2 font-mono text-xs font-bold text-muted-foreground">
                    <x-lms.icon name="clock" class="size-4 shrink-0" />
                    <span>{{ $lastFeedback['is_timeout'] ? 'Waktu Habis' : 'Jawaban Terkunci' }}</span>
                </div>
            @endif
        </div>

        {{-- 3-Step Adaptive Level Indicator (shape + label, never color alone) --}}
        @php
            $displayLevel = $lastFeedback !== null
                ? \App\Enums\DifficultyLevel::from($lastFeedback['next_level'])
                : $session->current_level;
            $levelOrder = ['easy' => 1, 'medium' => 2, 'hard' => 3];
            $currentRank = $levelOrder[$displayLevel->value] ?? 2;
        @endphp
        <ol class="grid grid-cols-3 gap-2 border-t border-border pt-3.5" aria-label="Jenjang kesulitan adaptif">
            @foreach ($levels as $index => $level)
                @php
                    $isCurrent = $displayLevel === $level;
                    $isPassed = ($levelOrder[$level->value] ?? 0) < $currentRank;
                @endphp
                <li
                    @if ($isCurrent) aria-current="step" @endif
                    class="flex items-center justify-center gap-2 rounded-xl border px-2.5 py-2 text-xs font-bold sm:text-sm {{ $isCurrent ? 'border-lms-primary bg-lms-primary text-white' : ($isPassed ? 'border-lms-primary/30 bg-lms-primary-soft text-lms-primary-strong' : 'border-border bg-muted text-muted-foreground') }}"
                >
                    <span class="flex size-5 shrink-0 items-center justify-center rounded-full text-xs {{ $isCurrent ? 'bg-white text-lms-primary-strong' : 'bg-white/80 text-brand-navy' }}">
                        {{ $index + 1 }}
                    </span>
                    <span>{{ $level->label() }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Session Complete Summary Screen --}}
    @if ($showingSummary || ! $currentQuestion)
        @php
            $isMastered = $session->status === \App\Enums\PracticeSessionStatus::Mastered;
            $isNeedsRemedial = $session->status === \App\Enums\PracticeSessionStatus::NeedsRemedial;
            $totalAnswered = $correctCount + $wrongCount;
            $sessionAccuracy = $totalAnswered > 0 ? round(($correctCount / $totalAnswered) * 100) : 0;
        @endphp
        <section class="overflow-hidden rounded-panel border border-border bg-white shadow-soft">
            <div class="bg-linear-to-br from-[#062E36] via-[#094750] to-[#0D6E68] px-6 py-7 text-white">
                <div class="flex flex-wrap items-center gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-brand-yellow">
                        <x-lms.icon :name="$isNeedsRemedial ? 'alert-triangle' : 'trophy'" class="size-8" />
                    </span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-yellow">
                            @if ($isMastered)
                                Sesi Adaptif Tuntas
                            @elseif ($isNeedsRemedial)
                                Rekomendasi Remedial Dipicu
                            @else
                                Sesi Latihan Selesai
                            @endif
                        </p>
                        <h2 class="mt-0.5 text-xl font-extrabold sm:text-2xl">{{ $skill->name }}</h2>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-3 gap-3">
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-3 text-center">
                        <p class="text-2xl font-black tabular-nums">{{ $correctCount }}</p>
                        <p class="text-xs text-white/85">Benar</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-3 text-center">
                        <p class="text-2xl font-black tabular-nums">{{ $wrongCount }}</p>
                        <p class="text-xs text-white/85">Salah / Habis Waktu</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-3 text-center">
                        <p class="text-2xl font-black tabular-nums">{{ $sessionAccuracy }}%</p>
                        <p class="text-xs text-white/85">Akurasi Sesi</p>
                    </div>
                </div>
            </div>

            <div class="space-y-4 p-6">
                @if ($isNeedsRemedial)
                    <x-lms.alert variant="priority" title="Saran Remedial Dikirim ke Tutor">
                        Batas kesalahan sesi tercapai, jadi sistem menghentikan latihan. Tutor akan meninjau hasil Anda lalu mengirim rekomendasi materi remedial ke beranda.
                    </x-lms.alert>
                @elseif ($isMastered)
                    <x-lms.alert variant="success" title="Target Level Sulit Tercapai">
                        Anda menuntaskan rangkaian soal level Sulit secara beruntun. Nilai keterampilan di profil Anda sudah diperbarui.
                    </x-lms.alert>
                @else
                    <x-lms.alert variant="info" title="Seluruh Soal pada Sesi Ini Sudah Dikerjakan">
                        Semua jawaban tersimpan dan nilai keterampilan Anda sudah diperbarui.
                    </x-lms.alert>
                @endif

                @if ($mastery)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-brand-off-white p-4">
                        <div>
                            <p class="text-xs font-bold uppercase text-muted-foreground">Skor Penguasaan Terbaru</p>
                            <p class="mt-0.5 text-lg font-black tabular-nums text-brand-navy">
                                {{ number_format($mastery->score, 0) }}% ({{ $mastery->total_attempts }} total percobaan)
                            </p>
                        </div>
                        <x-lms.badge-mastery :status="$mastery->status" />
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <x-lms.button variant="primary" :href="route('student.reports', ['session' => $session->id])">
                        <x-lms.icon name="file-text" class="size-4" />
                        <span>Buka Rapor Analisis Butir</span>
                    </x-lms.button>
                    <x-lms.button variant="surface" wire:click="startNewSession">
                        <x-lms.icon name="rotate-ccw" class="size-4" />
                        <span>Mulai Sesi Adaptif Baru</span>
                    </x-lms.button>
                    <x-lms.button variant="ghost" :href="route('student.dashboard')">
                        <span>Kembali ke Skill Map</span>
                    </x-lms.button>
                </div>
            </div>
        </section>
    @else
        {{-- Skeleton while advancing to the next adaptive question --}}
        <div wire:loading wire:target="nextQuestion,startNewSession" class="space-y-2">
            <p role="status" aria-live="polite" class="sr-only">Memuat soal adaptif berikutnya...</p>
            <x-lms.skeleton variant="practice-question" />
        </div>

        {{-- Active Question Card (1 question per screen) --}}
        <article wire:loading.class="hidden" wire:target="nextQuestion,startNewSession" class="card-lms space-y-5 p-4 sm:p-6">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3.5">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-7 items-center justify-center rounded-lg bg-lms-primary text-xs font-bold text-white tabular-nums">
                        {{ $attemptNumber }}
                    </span>
                    <span class="text-sm font-bold text-brand-navy">{{ $skill->topic->name }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-lms-primary-soft px-3 py-1 text-xs font-semibold text-lms-primary-strong">
                        Level {{ $currentQuestion->difficulty->label() }}
                    </span>
                    <span class="rounded-full border border-border bg-muted px-3 py-1 text-xs font-semibold text-brand-navy">
                        {{ $currentQuestion->type->label() }}
                    </span>
                </div>
            </header>

            @if ($currentQuestion->passage_text)
                <div class="rounded-xl border border-border bg-brand-off-white p-4 sm:p-5">
                    <p class="mb-1.5 flex items-center gap-1.5 text-xs font-bold text-muted-foreground">
                        <x-lms.icon name="file-text" class="size-4" />
                        <span>Data / Wacana Soal</span>
                    </p>
                    <p class="max-w-[68ch] text-sm leading-relaxed text-brand-navy sm:text-base">
                        {{ $currentQuestion->passage_text }}
                    </p>
                </div>
            @endif

            <p class="max-w-[68ch] text-base font-bold leading-relaxed text-brand-navy sm:text-lg">
                {{ $currentQuestion->stem }}
            </p>

            {{-- MCQ Options --}}
            @if ($currentQuestion->type === \App\Enums\QuestionType::Mcq)
                <fieldset class="space-y-2.5" @disabled($lastFeedback !== null)>
                    <legend class="sr-only">Pilih satu jawaban yang benar</legend>
                    @foreach ($currentQuestion->options as $option)
                        @php
                            $isSelected = $selectedOption === $option->label;
                            $isReviewed = $lastFeedback !== null;
                            $rowClasses = 'border-border bg-white hover:border-lms-primary/60 hover:bg-lms-primary-soft/20';
                            $chipClasses = 'bg-muted text-muted-foreground';

                            if ($isReviewed && $option->is_correct) {
                                $rowClasses = 'border-emerald-600 bg-emerald-50/80 ring-1 ring-emerald-600 font-semibold';
                                $chipClasses = 'bg-emerald-700 text-white';
                            } elseif ($isReviewed && $isSelected && ! $option->is_correct) {
                                $rowClasses = 'border-destructive bg-destructive-bg font-semibold';
                                $chipClasses = 'bg-destructive text-white';
                            } elseif ($isSelected) {
                                $rowClasses = 'border-lms-primary bg-lms-primary-soft/40 ring-1 ring-lms-primary font-semibold';
                                $chipClasses = 'bg-lms-primary text-white';
                            }
                        @endphp
                        <label
                            for="opt-{{ $currentQuestion->id }}-{{ $option->label }}"
                            class="flex min-h-[56px] items-center justify-between gap-3 rounded-xl border p-3.5 text-sm transition-colors sm:p-4 sm:text-base {{ $rowClasses }}"
                        >
                            <span class="flex items-center gap-3">
                                <input
                                    id="opt-{{ $currentQuestion->id }}-{{ $option->label }}"
                                    type="radio"
                                    name="adaptive_mcq_{{ $currentQuestion->id }}"
                                    value="{{ $option->label }}"
                                    wire:model.live="selectedOption"
                                    class="sr-only"
                                    @disabled($isReviewed)
                                >
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold {{ $chipClasses }}">
                                    {{ $option->label }}
                                </span>
                                <span class="text-brand-navy">{{ $option->content }}</span>
                            </span>

                            @if ($isReviewed && $option->is_correct)
                                <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-emerald-800">
                                    <x-lms.icon name="check" class="size-4" />
                                    <span>Kunci Benar</span>
                                </span>
                            @elseif ($isReviewed && $isSelected && ! $option->is_correct)
                                <span class="inline-flex shrink-0 items-center gap-1 text-xs font-bold text-destructive-text">
                                    <x-lms.icon name="x" class="size-4" />
                                    <span>Jawaban Anda</span>
                                </span>
                            @endif
                        </label>
                    @endforeach
                </fieldset>
            @else
                {{-- True/False Statement Matrix --}}
                <div class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-white">
                    @foreach ($currentQuestion->options as $option)
                        @php
                            $chosen = $matrixAnswers[$option->label] ?? null;
                            $isReviewed = $lastFeedback !== null;
                        @endphp
                        <div class="flex flex-col gap-3 p-3.5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-bold text-brand-navy">
                                    {{ $option->label }}
                                </span>
                                <p class="text-sm leading-relaxed text-brand-navy">{{ $option->content }}</p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="setMatrixAnswer('{{ $option->label }}', true)"
                                    @disabled($isReviewed)
                                    aria-pressed="{{ $chosen === true ? 'true' : 'false' }}"
                                    class="min-h-11 rounded-lg border px-3.5 py-2 text-xs font-bold transition-colors {{ $chosen === true ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-border bg-white text-muted-foreground hover:border-lms-primary' }} {{ $isReviewed && $option->is_correct ? 'ring-2 ring-emerald-600 ring-offset-1' : '' }}"
                                >
                                    Benar
                                </button>
                                <button
                                    type="button"
                                    wire:click="setMatrixAnswer('{{ $option->label }}', false)"
                                    @disabled($isReviewed)
                                    aria-pressed="{{ $chosen === false ? 'true' : 'false' }}"
                                    class="min-h-11 rounded-lg border px-3.5 py-2 text-xs font-bold transition-colors {{ $chosen === false ? 'border-rose-700 bg-rose-700 text-white' : 'border-border bg-white text-muted-foreground hover:border-lms-primary' }} {{ $isReviewed && ! $option->is_correct ? 'ring-2 ring-emerald-600 ring-offset-1' : '' }}"
                                >
                                    Salah
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @error('answer')
                <x-lms.alert variant="error">{{ $message }}</x-lms.alert>
            @enderror

            {{-- Action row before checking answer --}}
            @if ($lastFeedback === null)
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
                    <p class="text-xs text-muted-foreground">
                        Latihan adaptif tidak menyediakan tombol lewati. Pilih jawaban terbaik Anda lalu periksa.
                    </p>
                    <x-lms.button
                        variant="primary"
                        wire:click="submitAnswer"
                        wire:loading.attr="disabled"
                        :disabled="! $canSubmit"
                    >
                        <x-lms.icon name="circle-check" class="size-4" />
                        <span wire:loading.remove wire:target="submitAnswer">Periksa Jawaban</span>
                        <span wire:loading wire:target="submitAnswer">Memeriksa jawaban...</span>
                    </x-lms.button>
                </div>
            @else
                {{-- Immediate Feedback + Level Transition Explanation + 3-part Solution --}}
                <div class="space-y-4 border-t border-border pt-4">
                    <x-lms.alert
                        :variant="$lastFeedback['is_correct'] ? 'success' : 'error'"
                        :title="$lastFeedback['is_correct'] ? 'Jawaban Benar' : ($lastFeedback['is_timeout'] ? 'Waktu Soal Habis' : 'Jawaban Belum Tepat')"
                    >
                        <p class="font-semibold">{{ $lastFeedback['transition_reason'] }}</p>
                        @if ($lastFeedback['mastery_score'] !== null)
                            @php
                                $newScore = (int) round((float) $lastFeedback['mastery_score']);
                                $prevScore = $lastFeedback['previous_mastery_score'] !== null ? (int) round((float) $lastFeedback['previous_mastery_score']) : null;
                                $delta = $prevScore !== null ? ($newScore - $prevScore) : null;
                            @endphp
                            <p class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
                                <span>Patch Rating <strong class="font-mono">{{ $skill->code }}</strong>:</span>
                                @if ($prevScore !== null)
                                    <span class="tabular-nums">{{ $prevScore }} &rarr;</span>
                                @endif
                                <strong class="tabular-nums">{{ $newScore }}</strong>
                                @if ($delta !== null && $delta !== 0)
                                    <span class="rounded-full px-2 py-0.5 font-extrabold tabular-nums {{ $delta > 0 ? 'bg-lms-primary-soft text-lms-primary-strong' : 'bg-priority-bg text-priority-text' }}">
                                        {{ $delta > 0 ? '+'.$delta : $delta }}
                                    </span>
                                @endif
                            </p>
                        @endif
                    </x-lms.alert>

                    <div class="space-y-3 rounded-xl border border-border bg-brand-off-white p-4 text-sm">
                        @if ($currentQuestion->key_concept)
                            <div>
                                <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-lms-primary-strong">
                                    <x-lms.icon name="circle-check" class="size-3.5" />
                                    <span>Konsep Kunci</span>
                                </p>
                                <p class="mt-1 leading-relaxed text-brand-navy">{{ $currentQuestion->key_concept }}</p>
                            </div>
                        @endif

                        @if ($currentQuestion->solution_steps)
                            <div class="border-t border-border pt-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-muted-foreground">Langkah Penyelesaian</p>
                                <p class="mt-1 whitespace-pre-line font-mono text-xs leading-relaxed text-brand-navy sm:text-sm">{{ $currentQuestion->solution_steps }}</p>
                            </div>
                        @endif

                        @if ($currentQuestion->quick_trick)
                            <div class="rounded-xl border border-amber-400/70 bg-lms-secondary-soft p-3.5 text-brand-navy">
                                <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide">
                                    <x-lms.icon name="lightbulb" class="size-3.5" />
                                    <span>Trik Cepat Konstanta</span>
                                </p>
                                <p class="mt-1 leading-relaxed">{{ $currentQuestion->quick_trick }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end">
                        <x-lms.button variant="primary" wire:click="nextQuestion" wire:loading.attr="disabled">
                            @if ($lastFeedback['session_status'] === 'in_progress')
                                <span>Lanjut Soal Berikutnya</span>
                            @else
                                <span>Lihat Ringkasan Sesi</span>
                            @endif
                            <x-lms.icon name="arrow-right" class="size-4" />
                        </x-lms.button>
                    </div>
                </div>
            @endif
        </article>
    @endif
</div>
