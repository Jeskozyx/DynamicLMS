<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Ringkasan Perkembangan Belajar Anak</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pantauan kondisi belajar kelas Exclusive Learning Class (ELC) dalam bahasa yang mudah dipahami (akses baca saja).
            </p>
        </div>

        @if ($children->count() > 1)
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Pilih anak yang dipantau">
                @foreach ($children as $child)
                    <button
                        type="button"
                        wire:click="selectChild({{ $child->id }})"
                        aria-pressed="{{ $activeChild && $activeChild->id === $child->id ? 'true' : 'false' }}"
                        class="min-h-11 rounded-xl border px-4 py-2 text-xs font-bold transition-colors sm:text-sm {{ $activeChild && $activeChild->id === $child->id ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/40' }}"
                    >
                        {{ $child->name }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <p wire:loading class="text-xs font-semibold text-lms-primary-strong" aria-live="polite">
        Memuat ringkasan perkembangan anak...
    </p>

    @if (! $activeChild)
        <x-lms.empty-state
            title="Belum ada akun siswa yang terhubung"
            description="Hubungi Admin Konstanta Education untuk menautkan akun Orang Tua Anda dengan akun siswa kelas ELC."
            icon="users"
        />
    @else
        {{-- 1-Screen non-technical child summary --}}
        <section class="rounded-panel bg-linear-to-br from-[#062E36] via-[#094750] to-[#0D6E68] p-5 text-white shadow-soft sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-yellow">
                        Profil Siswa Terpantau
                    </p>
                    <h2 class="mt-1 text-xl font-extrabold sm:text-2xl">{{ $activeChild->name }}</h2>
                    <p class="mt-1 text-sm text-white/90">
                        @if ($activeChild->classrooms->isNotEmpty())
                            Kelas {{ $activeChild->classrooms->pluck('name')->join(', ') }}
                        @else
                            Kelas ELC
                        @endif
                        @if ($activeChild->student_code)
                            &middot; Nomor Induk: <span class="font-mono">{{ $activeChild->student_code }}</span>
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2.5 sm:gap-3">
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3.5 py-3 text-center">
                        <p class="text-xl font-black tabular-nums sm:text-2xl">{{ $summary['mastered'] }}</p>
                        <p class="text-xs text-white/85">Sudah Dikuasai</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3.5 py-3 text-center">
                        <p class="text-xl font-black tabular-nums sm:text-2xl">{{ $summary['developing'] }}</p>
                        <p class="text-xs text-white/85">Berkembang</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-3.5 py-3 text-center">
                        <p class="text-xl font-black tabular-nums sm:text-2xl">{{ $summary['needs_attention'] }}</p>
                        <p class="text-xs text-white/85">Perlu Perhatian</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Tutor approved notes & remedial guidance --}}
        @if ($approvedNotes->isNotEmpty())
            <section class="space-y-3" aria-labelledby="catatan-tutor-heading">
                <h2 id="catatan-tutor-heading" class="lms-section-title">Catatan dan Pendampingan dari Tutor</h2>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($approvedNotes as $note)
                        <x-lms.alert variant="warning" :title="$note->skill->name">
                            <p>{{ $note->tutor_note ?: $note->reason_text }}</p>
                            <p class="mt-1.5 text-xs text-muted-foreground">
                                Pendamping: {{ $note->tutor?->name ?? 'Tutor ELC' }}
                                @if ($note->recommendedMaterial)
                                    &middot; Materi anjuran: {{ $note->recommendedMaterial->title }}
                                @endif
                            </p>
                        </x-lms.alert>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- Plain-language Topic Mastery Map --}}
            <div class="lg:col-span-2">
                <x-lms.card
                    title="Peta Kemampuan per Topik Belajar"
                    subtitle="Target penguasaan mandiri ditetapkan pada skor minimal {{ $masteredThreshold }}%."
                >
                    @if ($masteries->isEmpty())
                        <x-lms.empty-state
                            title="Belum ada riwayat latihan tercatat"
                            description="Data kemampuan akan muncul secara otomatis setelah anak menyelesaikan latihan mandiri atau kuis di kelas ELC."
                            icon="graduation-cap"
                        />
                    @else
                        <div class="divide-y divide-border">
                            @foreach ($masteries as $mastery)
                                <div class="space-y-2 py-4 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h3 class="text-sm font-bold text-brand-navy sm:text-base">{{ $mastery->skill->name }}</h3>
                                            <p class="text-xs text-muted-foreground">{{ $mastery->skill->topic->name }}</p>
                                        </div>
                                        <x-lms.badge-mastery :status="$mastery->status" />
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <div
                                            class="relative h-2.5 flex-1 overflow-hidden rounded-full bg-muted"
                                            role="progressbar"
                                            aria-valuenow="{{ (int) round($mastery->score) }}"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                            aria-label="Penguasaan {{ $mastery->skill->name }}: {{ (int) round($mastery->score) }} persen"
                                        >
                                            <div
                                                class="h-full rounded-full bg-brand-teal"
                                                style="width: {{ min(100, max(0, $mastery->score)) }}%"
                                            ></div>
                                            <span
                                                class="absolute inset-y-0 w-0.5 bg-brand-navy/60"
                                                style="left: {{ $masteredThreshold }}%"
                                            ></span>
                                        </div>
                                        <span class="w-12 text-right text-sm font-bold tabular-nums text-brand-navy">
                                            {{ number_format($mastery->score, 0) }}%
                                        </span>
                                    </div>

                                    <p class="text-xs text-muted-foreground">
                                        {{ $mastery->status->parentGuidance() }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-lms.card>
            </div>

            {{-- Assignment status --}}
            <div>
                <x-lms.card
                    title="Ketepatan Tugas Belajar"
                    subtitle="Status pengumpulan dan penilaian tugas kelas."
                >
                    @if ($submissions->isEmpty())
                        <p class="text-sm text-muted-foreground">Belum ada pengumpulan tugas yang tercatat untuk anak Anda.</p>
                    @else
                        <ul class="divide-y divide-border text-sm">
                            @foreach ($submissions as $submission)
                                <li class="space-y-1 py-3 first:pt-0 last:pb-0">
                                    <p class="font-bold text-brand-navy">{{ $submission->assignment->title }}</p>
                                    <p class="text-xs font-semibold text-lms-primary-strong">
                                        {{ $submission->status->label() }}
                                        @if ($submission->score !== null)
                                            &middot; Nilai: <span class="tabular-nums">{{ $submission->score }}/{{ $submission->assignment->max_score }}</span>
                                        @endif
                                    </p>
                                    @if ($submission->tutor_feedback)
                                        <p class="text-xs text-muted-foreground">{{ $submission->tutor_feedback }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-lms.card>
            </div>
        </div>
    @endif
</div>
