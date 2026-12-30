<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Beranda dan Peta Keterampilan</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ $student?->name ?? 'Siswa ELC' }}
                @if ($classrooms->isNotEmpty())
                    &middot; Kelas {{ $classrooms->pluck('name')->join(', ') }}
                @endif
            </p>
        </div>
        <x-lms.button variant="primary" :href="route('student.catalog')">
            <span>Buka Katalog Bank Soal</span>
            <x-lms.icon name="arrow-right" class="size-4" />
        </x-lms.button>
    </div>

    {{-- Primary decision focal point: what skill should this student practice today --}}
    @if ($prioritySkill)
        @php
            $priorityMastery = $masteries->get($prioritySkill->id);
            $priorityScore = $priorityMastery ? $priorityMastery->score : 0.0;
        @endphp
        <section class="rounded-panel bg-linear-to-br from-[#062E36] via-[#094750] to-[#0D6E68] p-5 text-white shadow-soft sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl space-y-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-yellow">
                        Fokus Latihan Prioritas Hari Ini
                    </p>
                    <h2 class="text-xl font-extrabold leading-snug sm:text-2xl">
                        {{ $prioritySkill->name }}
                    </h2>
                    <p class="text-sm leading-relaxed text-white/90">
                        Topik {{ $prioritySkill->topic->name }}.
                        @if ($priorityMastery)
                            Skor penguasaan saat ini {{ number_format($priorityScore, 0) }}% dari {{ $priorityMastery->total_attempts }} percobaan soal (ambang tuntas {{ $masteredThreshold }}%).
                        @else
                            Belum ada riwayat latihan pada keterampilan ini. Mulai dari katalog soal untuk membangun profil penguasaan awal.
                        @endif
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-3">
                    <div class="rounded-2xl border border-white/15 bg-white/10 px-4 py-3 text-center">
                        <p class="text-xs text-white/80">Skor Saat Ini</p>
                        <p class="mt-0.5 text-2xl font-black tabular-nums">
                            {{ $priorityMastery ? number_format($priorityScore, 0).'%' : 'N/A' }}
                        </p>
                    </div>
                    <x-lms.button
                        variant="surface"
                        :href="route('student.practice', $prioritySkill)"
                    >
                        <span>Mulai Latihan Adaptif</span>
                        <x-lms.icon name="arrow-right" class="size-4" />
                    </x-lms.button>
                </div>
            </div>
        </section>
    @endif

    {{-- Approved tutor remedial instructions (Human-in-the-Loop output) --}}
    @if ($approvedRemedials->isNotEmpty())
        <section class="space-y-3" aria-labelledby="remedial-aktif-heading">
            <h2 id="remedial-aktif-heading" class="lms-section-title">Rekomendasi Remedial dari Tutor</h2>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($approvedRemedials as $remedial)
                    <x-lms.alert variant="priority" :title="$remedial->skill->name">
                        <p class="text-brand-navy">{{ $remedial->tutor_note ?: $remedial->reason_text }}</p>
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            Disetujui oleh {{ $remedial->tutor?->name ?? 'Tutor ELC' }}
                            @if ($remedial->recommendedMaterial)
                                &middot; Materi acuan: {{ $remedial->recommendedMaterial->title }}
                            @endif
                        </p>
                    </x-lms.alert>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3-category mastery summary, status filter, and Materi filter --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status penguasaan keterampilan">
            @php
                $filterTabs = [
                    'all' => "Semua ({$summary['total_skills']})",
                    'needs_attention' => "Perlu Perhatian ({$summary['needs_attention']})",
                    'developing' => "Sedang Berkembang ({$summary['developing']})",
                    'mastered' => "Sudah Dikuasai ({$summary['mastered']})",
                ];
            @endphp
            @foreach ($filterTabs as $tabKey => $tabLabel)
                <button
                    type="button"
                    wire:click="setStatusFilter('{{ $tabKey }}')"
                    aria-pressed="{{ $statusFilter === $tabKey ? 'true' : 'false' }}"
                    class="min-h-10 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors sm:text-sm {{ $statusFilter === $tabKey ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:border-lms-primary hover:bg-lms-primary-soft/40' }}"
                >
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        <div class="w-full lg:w-72">
            <label for="student-topic-filter" class="mb-1 block text-xs font-bold text-brand-navy">
                Filter Materi UTBK-SNBT
            </label>
            <select id="student-topic-filter" wire:model.live="topicFilter" class="field-input-lms">
                <option value="all">Semua Materi (7 Subtes)</option>
                <option value="playable">Hanya Submateri Siap Dilatih ({{ $summary['playable_skills'] }})</option>
                @foreach ($subjects as $subject)
                    <optgroup label="{{ $subject->name }}">
                        @foreach ($subject->topics as $topic)
                            <option value="{{ $topic->code }}">{{ $topic->code }} - {{ $topic->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
    </div>

    <p wire:loading class="text-xs font-semibold text-lms-primary-strong" aria-live="polite">
        Memperbarui tampilan peta keterampilan...
    </p>

    {{-- 3-Level Skill Map: Subject -> Topic -> Skill --}}
    @forelse ($subjects as $subject)
        @php
            $matchingTopics = $subject->topics->filter(function ($topic): bool {
                if (in_array($this->topicFilter, ['all', 'playable'], true)) {
                    return true;
                }

                return $topic->code === $this->topicFilter;
            });
        @endphp

        @if ($matchingTopics->isEmpty())
            @continue
        @endif

        <div class="space-y-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="lms-section-title">{{ $subject->name }}</h2>
                <span class="font-mono text-xs font-bold text-muted-foreground">{{ $subject->code }}</span>
            </div>

            @php $visibleTopicCount = 0; @endphp

            <div class="space-y-4">
                @foreach ($matchingTopics as $topic)
                    @php
                        $filteredSkills = $topic->skills->filter(function ($skill) use ($masteries): bool {
                            if ($this->topicFilter === 'playable' && (int) $skill->questions_count === 0) {
                                return false;
                            }

                            if ($this->statusFilter === 'all') {
                                return true;
                            }
                            $mastery = $masteries->get($skill->id);

                            return $mastery && $mastery->status->value === $this->statusFilter;
                        });
                    @endphp

                    @if ($filteredSkills->isNotEmpty())
                        @php $visibleTopicCount++; @endphp
                        <x-lms.card :title="$topic->name" :subtitle="$topic->description">
                            <div class="divide-y divide-border">
                                @foreach ($filteredSkills as $skill)
                                    @php
                                        $mastery = $masteries->get($skill->id);
                                        $score = $mastery ? (float) $mastery->score : 0.0;
                                        $unmetPrerequisites = $skill->prerequisites->filter(function ($prereq) use ($masteries): bool {
                                            $pm = $masteries->get($prereq->id);

                                            return ! $pm || $pm->status !== \App\Enums\MasteryStatus::Mastered;
                                        });
                                    @endphp

                                    <div class="flex flex-col gap-4 py-4 first:pt-1 last:pb-1 lg:flex-row lg:items-center lg:justify-between">
                                        <div class="min-w-0 flex-1 space-y-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="rounded-lg bg-muted px-2 py-0.5 font-mono text-xs font-bold text-brand-navy">
                                                    {{ $skill->code }}
                                                </span>
                                                <h3 class="text-sm font-bold text-brand-navy sm:text-base">
                                                    {{ $skill->name }}
                                                </h3>
                                                @if ($mastery)
                                                    <x-lms.badge-mastery :status="$mastery->status" />
                                                @else
                                                    <span class="inline-flex min-h-[26px] items-center rounded-full border border-border bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">
                                                        Belum Diuji
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between text-xs">
                                                    <span class="text-muted-foreground">
                                                        @if ($mastery)
                                                            {{ $mastery->total_attempts }} percobaan soal
                                                            @if ($mastery->last_assessed_at)
                                                                &middot; Terakhir dilatih {{ $mastery->last_assessed_at->diffForHumans() }}
                                                            @endif
                                                        @else
                                                            Belum ada riwayat pengerjaan soal pada keterampilan ini
                                                        @endif
                                                    </span>
                                                    <span class="font-bold tabular-nums text-brand-navy">
                                                        {{ $mastery ? number_format($score, 0).'%' : '0%' }}
                                                    </span>
                                                </div>

                                                <div
                                                    class="relative h-2.5 w-full overflow-hidden rounded-full bg-muted"
                                                    role="progressbar"
                                                    aria-valuenow="{{ (int) round($score) }}"
                                                    aria-valuemin="0"
                                                    aria-valuemax="100"
                                                    aria-label="Penguasaan {{ $skill->name }}: {{ (int) round($score) }} persen"
                                                >
                                                    <div
                                                        class="h-full rounded-full bg-brand-teal transition-all"
                                                        style="width: {{ min(100, max(0, $score)) }}%"
                                                    ></div>
                                                    <span
                                                        class="absolute inset-y-0 w-0.5 bg-brand-navy/60"
                                                        style="left: {{ $masteredThreshold }}%"
                                                        title="Ambang tuntas {{ $masteredThreshold }}%"
                                                    ></span>
                                                </div>
                                            </div>

                                            @if ($unmetPrerequisites->isNotEmpty())
                                                <p class="text-xs font-semibold text-priority-text">
                                                    Prasyarat belum tuntas: {{ $unmetPrerequisites->pluck('name')->join(', ') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                                            @php
                                                $hasApprovedRemedial = $approvedRemedials->contains('skill_id', $skill->id);
                                                $needsPriorityAction = $hasApprovedRemedial || ($mastery && $mastery->status === \App\Enums\MasteryStatus::NeedsAttention);
                                            @endphp
                                            @if ((int) $skill->questions_count > 0)
                                                <x-lms.button
                                                    variant="{{ $needsPriorityAction ? 'primary' : 'surface' }}"
                                                    size="sm"
                                                    :href="route('student.practice', $skill)"
                                                >
                                                    <span>{{ $hasApprovedRemedial ? 'Mulai Remedial' : 'Latih ('.$skill->questions_count.' soal)' }}</span>
                                                    <x-lms.icon name="arrow-right" class="size-3.5" />
                                                </x-lms.button>
                                            @else
                                                <span class="inline-flex min-h-10 items-center rounded-full border border-border bg-brand-off-white px-3.5 text-xs font-semibold text-muted-foreground">
                                                    Belum ada soal
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-lms.card>
                    @endif
                @endforeach
            </div>

            @if ($visibleTopicCount === 0)
                <x-lms.empty-state
                    title="Tidak ada keterampilan pada kategori ini"
                    description="Belum ada keterampilan yang masuk kategori filter tersebut. Tampilkan semua keterampilan untuk melihat peta lengkap."
                    icon="target"
                >
                    <x-slot:action>
                        <x-lms.button variant="primary" wire:click="setStatusFilter('all')">
                            Tampilkan Semua Keterampilan
                        </x-lms.button>
                    </x-slot:action>
                </x-lms.empty-state>
            @endif
        </div>
    @empty
        <x-lms.empty-state
            title="Struktur kurikulum belum tersedia"
            description="Admin belum menambahkan mata pelajaran dan unit keterampilan pada sistem."
            icon="book-open"
        />
    @endforelse
</div>
