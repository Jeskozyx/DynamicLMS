<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Rapor dan Analisis Butir Soal</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Tinjau ketepatan setiap butir soal, pemetaan keterampilan Q-Matrix, dan pembahasan lengkap dari sesi latihan Anda.
            </p>
        </div>

        @if ($activeSession && $activeSession->skill && ! $isTutorOrAdmin)
            <x-lms.button variant="primary" :href="route('student.practice', $activeSession->skill)">
                <x-lms.icon name="rotate-ccw" class="size-4" />
                <span>Latih Ulang Keterampilan Ini</span>
            </x-lms.button>
        @elseif ($isTutorOrAdmin)
            <x-lms.button variant="surface" :href="route('tutor.classes')">
                <x-lms.icon name="chevron-left" class="size-4" />
                <span>Kembali ke Pantauan Kelas</span>
            </x-lms.button>
        @endif
    </div>

    @if ($sessions->isEmpty() || ! $activeSession)
        <x-lms.empty-state
            title="Belum ada sesi latihan yang tersimpan"
            description="Selesaikan latihan adaptif terlebih dahulu pada Peta Keterampilan agar rapor analisis butir soal terbentuk."
            icon="file-text"
        >
            <x-slot:action>
                <x-lms.button variant="primary" :href="route('student.dashboard')">
                    <span>Buka Peta Keterampilan</span>
                    <x-lms.icon name="arrow-right" class="size-4" />
                </x-lms.button>
            </x-slot:action>
        </x-lms.empty-state>
    @else
        {{-- Session selector --}}
        <section class="card-lms flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0 flex-1">
                <label for="report-session-select" class="mb-1.5 block text-xs font-bold text-brand-navy">
                    Pilih Sesi Evaluasi
                </label>
                <select
                    id="report-session-select"
                    wire:change="selectSession($event.target.value)"
                    class="field-input-lms"
                >
                    @foreach ($sessions as $sessionOption)
                        <option
                            value="{{ $sessionOption->id }}"
                            @selected($activeSession->id === $sessionOption->id)
                        >
                            @if ($isTutorOrAdmin)
                                {{ $sessionOption->student->name }} |
                            @endif
                            {{ $sessionOption->skill?->name ?? 'Latihan Umum' }}
                            ({{ $sessionOption->attempts_count }} soal &middot; {{ ($sessionOption->finished_at ?? $sessionOption->started_at)?->format('d M Y H:i') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <p wire:loading class="text-xs font-semibold text-lms-primary-strong" aria-live="polite">
                Memuat rincian butir soal...
            </p>
        </section>

        {{-- Dark Konstanta Score Summary Banner --}}
        <section class="rounded-panel bg-linear-to-br from-[#062E36] via-[#094750] to-[#0D6E68] p-5 text-white shadow-soft sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-yellow">
                        {{ $activeSession->mode->label() }} &middot; {{ ($activeSession->finished_at ?? $activeSession->started_at)?->format('d M Y, H:i') }}
                    </p>
                    <h2 class="text-xl font-extrabold sm:text-2xl">
                        {{ $activeSession->skill?->name ?? 'Evaluasi Keterampilan' }}
                    </h2>
                    <p class="text-sm text-white/90">
                        Siswa: {{ $activeSession->student->name }}
                        @if ($activeSession->skill?->topic)
                            &middot; Topik {{ $activeSession->skill->topic->name }}
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-center">
                        <p class="text-xl font-black tabular-nums sm:text-2xl">{{ $stats['score'] }}%</p>
                        <p class="text-xs text-white/85">Skor</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-center">
                        <p class="text-xl font-black tabular-nums sm:text-2xl">{{ $stats['correct'] }}</p>
                        <p class="text-xs text-white/85">Benar</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-center">
                        <p class="text-xl font-black tabular-nums sm:text-2xl">{{ $stats['wrong'] }}</p>
                        <p class="text-xs text-white/85">Salah</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3 py-2.5 text-center">
                        <p class="text-xl font-black tabular-nums sm:text-2xl">{{ $stats['timeout'] }}</p>
                        <p class="text-xs text-white/85">Habis Waktu</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Segmented filters --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status hasil butir">
                <button
                    type="button"
                    wire:click="setOutcomeFilter('all')"
                    aria-pressed="{{ $outcomeFilter === 'all' ? 'true' : 'false' }}"
                    class="min-h-10 rounded-xl border px-3.5 py-2 text-xs font-bold sm:text-sm {{ $outcomeFilter === 'all' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/40' }}"
                >
                    Semua Butir ({{ $stats['total'] }})
                </button>
                <button
                    type="button"
                    wire:click="setOutcomeFilter('wrong')"
                    aria-pressed="{{ $outcomeFilter === 'wrong' ? 'true' : 'false' }}"
                    class="min-h-10 rounded-xl border px-3.5 py-2 text-xs font-bold sm:text-sm {{ $outcomeFilter === 'wrong' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/40' }}"
                >
                    Salah Saja ({{ $stats['wrong'] + $stats['timeout'] }})
                </button>
            </div>

            @if ($availableSkills->count() > 1)
                <div class="flex items-center gap-2">
                    <label for="report-skill-filter" class="text-xs font-bold text-brand-navy">Keterampilan:</label>
                    <select id="report-skill-filter" wire:model.live="skillFilter" class="field-input-lms w-auto min-w-44">
                        <option value="all">Semua Keterampilan</option>
                        @foreach ($availableSkills as $sk)
                            <option value="{{ $sk->code }}">{{ $sk->code }} ({{ $sk->name }})</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        {{-- Item Analysis List (responsive semantic table on desktop, stacked cards on mobile) --}}
        @if ($attempts->isEmpty())
            <x-lms.empty-state
                title="Tidak ada butir soal pada filter ini"
                description="Semua soal pada filter ini sudah benar atau belum ada butir untuk keterampilan terpilih."
                icon="circle-check"
            >
                <x-slot:action>
                    <x-lms.button variant="surface" size="sm" wire:click="setOutcomeFilter('all')">
                        Tampilkan Semua Butir
                    </x-lms.button>
                </x-slot:action>
            </x-lms.empty-state>
        @else
            <x-lms.card title="Rincian Butir Soal">
                <div class="divide-y divide-border">
                    @foreach ($attempts as $index => $attempt)
                        @php
                            $question = $attempt->question;
                            $isExpanded = $expandedAttemptId === $attempt->id;
                            $correctLabels = $question->options
                                ->where('is_correct', true)
                                ->pluck('label')
                                ->join(', ');
                            $selectedDisplay = $attempt->is_timeout
                                ? 'Waktu Habis'
                                : (isset($attempt->selected_answer_json['label'])
                                    ? (string) $attempt->selected_answer_json['label']
                                    : (isset($attempt->selected_answer_json['statements'])
                                        ? collect($attempt->selected_answer_json['statements'])
                                            ->map(static fn ($val, $key): string => "{$key}:".($val ? 'B' : 'S'))
                                            ->join(', ')
                                        : '-'));
                        @endphp

                        <div class="py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="flex size-7 items-center justify-center rounded-lg bg-brand-navy text-xs font-bold text-white tabular-nums">
                                            {{ $index + 1 }}
                                        </span>
                                        <span class="font-mono text-xs font-bold text-muted-foreground">
                                            {{ $question->external_id ?? 'SOAL-'.$question->id }}
                                        </span>
                                        <span class="rounded-lg bg-muted px-2 py-0.5 text-xs font-semibold text-brand-navy">
                                            {{ $attempt->difficulty_at_attempt->label() }}
                                        </span>
                                        @if ($attempt->is_correct)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-lms-primary/30 bg-lms-primary-soft px-2.5 py-0.5 text-xs font-semibold text-lms-primary-strong">
                                                <x-lms.icon name="circle-check" class="size-3.5" />
                                                <span>Benar</span>
                                            </span>
                                        @elseif ($attempt->is_timeout)
                                            <span class="inline-flex items-center gap-1 rounded-full border border-priority-text/30 bg-priority-bg px-2.5 py-0.5 text-xs font-semibold text-priority-text">
                                                <x-lms.icon name="clock" class="size-3.5" />
                                                <span>Waktu Habis</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full border border-destructive/30 bg-destructive-bg px-2.5 py-0.5 text-xs font-semibold text-destructive-text">
                                                <x-lms.icon name="circle-x" class="size-3.5" />
                                                <span>Salah</span>
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-sm font-semibold text-brand-navy">
                                        {{ \Illuminate\Support\Str::limit($question->stem, 130) }}
                                    </p>

                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                        <span>Jawaban Anda: <strong class="font-mono text-brand-navy">{{ $selectedDisplay }}</strong></span>
                                        <span>Kunci: <strong class="font-mono text-lms-primary-strong">{{ $correctLabels !== '' ? $correctLabels : 'Matriks B/S' }}</strong></span>
                                        <span>Durasi: <strong class="tabular-nums text-brand-navy">{{ $attempt->duration_seconds }} dtk</strong></span>
                                        <span>
                                            Q-Matrix:
                                            @foreach ($question->skills as $sk)
                                                <span class="font-mono font-semibold text-brand-navy">{{ $sk->code }}</span>{{ ! $loop->last ? ',' : '' }}
                                            @endforeach
                                        </span>
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    <x-lms.button
                                        variant="surface"
                                        size="sm"
                                        wire:click="toggleAttemptDetail({{ $attempt->id }})"
                                        aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                                    >
                                        <x-lms.icon name="lightbulb" class="size-3.5" />
                                        <span>{{ $isExpanded ? 'Tutup Pembahasan' : 'Lihat Pembahasan' }}</span>
                                    </x-lms.button>
                                </div>
                            </div>

                            @if ($isExpanded)
                                <div class="mt-3 space-y-3 rounded-xl border border-border bg-brand-off-white p-4 text-sm">
                                    @if ($question->passage_text)
                                        <p class="text-brand-navy">{{ $question->passage_text }}</p>
                                    @endif
                                    <p class="font-bold text-brand-navy">{{ $question->stem }}</p>

                                    <ul class="space-y-1.5 text-xs sm:text-sm">
                                        @foreach ($question->options as $opt)
                                            <li class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 {{ $opt->is_correct ? 'border-lms-primary bg-lms-primary-soft/60 font-semibold' : 'border-border bg-white' }}">
                                                <span><strong>{{ $opt->label }}.</strong> {{ $opt->content }}</span>
                                                <span class="shrink-0 text-xs font-bold {{ $opt->is_correct ? 'text-lms-primary-strong' : 'text-muted-foreground' }}">
                                                    {{ $opt->is_correct ? 'Benar' : 'Salah' }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="space-y-2 border-t border-border pt-3">
                                        <p class="text-xs font-bold uppercase text-lms-primary-strong">Konsep Kunci</p>
                                        <p class="text-brand-navy">{{ $question->key_concept }}</p>
                                        <p class="pt-1 text-xs font-bold uppercase text-muted-foreground">Langkah Penyelesaian</p>
                                        <p class="whitespace-pre-line font-mono text-xs text-brand-navy">{{ $question->solution_steps }}</p>
                                        @if ($question->quick_trick)
                                            <div class="rounded-lg border border-amber-400/70 bg-lms-secondary-soft p-3 text-brand-navy">
                                                <p class="text-xs font-bold uppercase">Trik Cepat Konstanta</p>
                                                <p class="mt-0.5">{{ $question->quick_trick }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-lms.card>
        @endif
    @endif
</div>
