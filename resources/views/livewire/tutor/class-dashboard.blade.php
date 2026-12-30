<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Pantauan Kelas ELC</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Matriks penguasaan siswa per submateri Q-Matrix, inspeksi Kartu Profil Kompetensi individu, dan kendali sinkronisasi adaptif A2.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                role="switch"
                aria-checked="{{ $syncEnabled ? 'true' : 'false' }}"
                wire:click="toggleProfileSync"
                class="inline-flex min-h-11 items-center gap-2.5 rounded-full border px-4 text-xs font-bold transition-colors {{ $syncEnabled ? 'border-lms-primary bg-lms-primary-soft text-lms-primary-strong' : 'border-border bg-white text-brand-navy hover:border-lms-primary' }}"
            >
                <span class="inline-flex size-2.5 rounded-full {{ $syncEnabled ? 'bg-lms-primary' : 'bg-muted-foreground/50' }}" aria-hidden="true"></span>
                <span>Sinkron Profil &rarr; Adaptif (A2): {{ $syncEnabled ? 'Aktif' : 'Nonaktif' }}</span>
            </button>
            <x-lms.button variant="surface" :href="route('tutor.dashboard')">
                <x-lms.icon name="chevron-left" class="size-4" />
                <span>Kembali ke Antrean Remedial</span>
            </x-lms.button>
        </div>
    </div>

    @if ($statusBanner)
        <div role="status" aria-live="polite">
            <x-lms.alert variant="success" title="Pengaturan Sinkronisasi A2 Diperbarui">
                {{ $statusBanner }}
            </x-lms.alert>
        </div>
    @endif

    {{-- Classroom & Materi filter bar --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Pilih kelas ELC">
            @foreach ($classrooms as $classroom)
                <button
                    type="button"
                    wire:click="selectClassroom({{ $classroom->id }})"
                    aria-pressed="{{ $activeClassroom && $activeClassroom->id === $classroom->id ? 'true' : 'false' }}"
                    class="min-h-11 rounded-xl border px-4 py-2 text-xs font-bold transition-colors sm:text-sm {{ $activeClassroom && $activeClassroom->id === $classroom->id ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/40' }}"
                >
                    {{ $classroom->name }} ({{ $classroom->students_count }} siswa)
                </button>
            @endforeach
        </div>

        <div class="w-full sm:w-72">
            <label for="class-topic-filter" class="mb-1 block text-xs font-bold text-brand-navy">
                Filter Materi UTBK-SNBT
            </label>
            <select id="class-topic-filter" wire:model.live="selectedTopicCode" class="field-input-lms">
                <option value="with_questions">Submateri Aktif (Ada Soal / Nilai)</option>
                @foreach ($subjects as $subject)
                    <optgroup label="{{ $subject->name }}">
                        @foreach ($subject->topics as $topic)
                            <option value="{{ $topic->code }}">{{ $topic->code }} - {{ $topic->name }} ({{ $topic->skills_count }})</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
    </div>

    @if (! $activeClassroom)
        <x-lms.empty-state
            title="Belum ada kelas ELC terdaftar"
            description="Tambahkan kelas ELC terlebih dahulu pada portal Admin."
            icon="users"
        />
    @else
        {{-- Weakest skill overview for selected class --}}
        <x-lms.card
            title="Rata-Rata Penguasaan per Keterampilan ({{ $activeClassroom->name }})"
            subtitle="Ambang tuntas kelas ditetapkan pada skor minimal {{ $masteredThreshold }}%."
        >
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($skillAverages as $item)
                    <div class="rounded-xl border border-border bg-brand-off-white p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-lms-primary-strong">{{ $item['skill']->code }}</span>
                            @if ($item['attention_count'] > 0)
                                <span class="rounded-full bg-priority-bg px-2.5 py-0.5 text-xs font-bold text-priority-text">
                                    {{ $item['attention_count'] }} perlu perhatian
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm font-bold text-brand-navy">{{ $item['skill']->name }}</p>
                        <p class="mt-2 text-xs text-muted-foreground">
                            @if ($item['avg_score'] !== null)
                                Rata-rata: <strong class="tabular-nums text-brand-navy">{{ number_format($item['avg_score'], 0) }}%</strong>
                                ({{ $item['assessed_count'] }} siswa diuji)
                            @else
                                Belum ada siswa yang diuji pada keterampilan ini
                            @endif
                        </p>
                    </div>
                @endforeach
            </div>
        </x-lms.card>

        {{-- Student x Skill Matrix --}}
        <x-lms.card
            title="Matriks Siswa dan Keterampilan"
            subtitle="Geser tabel ke samping pada layar sempit; kolom nama siswa tetap menempel di tepi kiri."
        >
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex-1 sm:max-w-sm">
                    <label for="tutor-class-search" class="mb-1 block text-xs font-bold text-brand-navy">
                        Cari siswa berdasarkan nama atau kode ELC
                    </label>
                    <input
                        id="tutor-class-search"
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Contoh: Nadia, Bima, ELC12-001..."
                        class="field-input-lms"
                    >
                </div>

                <label for="only-attention-toggle" class="inline-flex min-h-11 items-center gap-2.5 rounded-xl border border-border bg-white px-3.5 py-2 text-xs font-bold text-brand-navy sm:text-sm">
                    <input
                        id="only-attention-toggle"
                        type="checkbox"
                        wire:model.live="onlyNeedsAttention"
                        class="size-4 accent-lms-primary"
                    >
                    <span>Hanya siswa dengan kategori Perlu Perhatian</span>
                </label>
            </div>

            <p wire:loading wire:target="selectClassroom,selectedTopicCode,search,onlyNeedsAttention,resetFilters" class="mb-3 text-xs font-semibold text-lms-primary-strong" role="status" aria-live="polite">
                Menyaring matriks kelas...
            </p>

            <div wire:loading.delay.shortest wire:target="selectClassroom,selectedTopicCode,search,onlyNeedsAttention,resetFilters">
                <x-lms.skeleton variant="table-rows" :count="5" />
            </div>

            <div wire:loading.delay.shortest.class="hidden" wire:target="selectClassroom,selectedTopicCode,search,onlyNeedsAttention,resetFilters">
            @if ($students->isEmpty())
                <x-lms.empty-state
                    title="Tidak ada siswa yang sesuai filter"
                    description="Ubah kata kunci pencarian atau matikan filter kategori Perlu Perhatian."
                    icon="users"
                >
                    <x-slot:action>
                        <x-lms.button variant="surface" size="sm" wire:click="resetFilters">
                            Tampilkan Semua Siswa
                        </x-lms.button>
                    </x-slot:action>
                </x-lms.empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] border-collapse text-left text-xs sm:text-sm">
                        <thead>
                            <tr class="bg-brand-navy text-xs uppercase text-white">
                                <th class="sticky left-0 z-10 rounded-tl-lg bg-brand-navy px-4 py-3 font-bold">Siswa</th>
                                @foreach ($skills as $skill)
                                    <th class="px-3 py-3 text-center font-mono font-bold" title="{{ $skill->name }}">
                                        {{ $skill->code }}
                                    </th>
                                @endforeach
                                <th class="rounded-tr-lg px-4 py-3 font-bold">Profil &amp; Rapor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($students as $student)
                                @php
                                    $masteriesBySkill = $student->skillMasteries->keyBy('skill_id');
                                    $latestSession = $student->practiceSessions->first();
                                @endphp
                                <tr>
                                    <td class="sticky left-0 z-10 border-r border-border bg-white px-4 py-3">
                                        <p class="font-bold text-brand-navy">{{ $student->name }}</p>
                                        <p class="font-mono text-xs text-muted-foreground">{{ $student->student_code ?? '-' }}</p>
                                    </td>

                                    @foreach ($skills as $skill)
                                        @php $mastery = $masteriesBySkill->get($skill->id); @endphp
                                        <td class="px-2.5 py-3 text-center">
                                            @if ($mastery)
                                                @php
                                                    [$cellClasses, $shortLabel] = match ($mastery->status) {
                                                        \App\Enums\MasteryStatus::Mastered => ['bg-lms-primary-soft text-lms-primary-strong border-lms-primary/30', 'Tuntas'],
                                                        \App\Enums\MasteryStatus::Developing => ['bg-lms-secondary-soft text-brand-navy border-amber-400/70', 'Proses'],
                                                        \App\Enums\MasteryStatus::NeedsAttention => ['bg-priority-bg text-priority-text border-priority-text/30', 'Perhatian'],
                                                    };
                                                @endphp
                                                <div class="inline-flex min-w-[4.5rem] flex-col items-center rounded-lg border px-2 py-1 {{ $cellClasses }}">
                                                    <span class="font-bold tabular-nums">{{ number_format($mastery->score, 0) }}%</span>
                                                    <span class="text-[11px] font-semibold">{{ $shortLabel }}</span>
                                                </div>
                                            @else
                                                <span class="text-xs text-muted-foreground">Belum</span>
                                            @endif
                                        </td>
                                    @endforeach

                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="$dispatch('lms-open-tutor-profile')"
                                                wire:click="inspectStudentProfile({{ $student->id }})"
                                                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-lms-primary/40 bg-lms-primary-soft/60 px-3 py-1.5 text-xs font-bold text-lms-primary-strong hover:border-lms-primary hover:bg-lms-primary-soft"
                                            >
                                                <x-lms.icon name="target" class="size-3.5" />
                                                <span>Kartu Profil</span>
                                            </button>
                                            @if ($latestSession)
                                                <a
                                                    href="{{ route('student.reports', ['session' => $latestSession->id]) }}"
                                                    class="inline-flex min-h-11 items-center gap-1 rounded-lg border border-border bg-white px-3 py-1.5 text-xs font-bold text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                                                >
                                                    <span>Rapor</span>
                                                    <x-lms.icon name="arrow-right" class="size-3.5" />
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            </div>
        </x-lms.card>
    @endif

    {{-- Native <dialog> modal displaying the FIFA/PES Konstanta Pro Card for Tutor inspection --}}
    <dialog
        id="tutor-student-profile-dialog"
        wire:ignore.self
        closedby="any"
        aria-labelledby="tutor-profile-dialog-title"
        class="lms-modal-dialog lms-modal-dialog-wide"
        x-data="{ open: @entangle('inspectedStudentId'), loading: false }"
        @lms-open-tutor-profile.window="loading = true; if (!$el.open) { $el.showModal(); }"
        x-effect="
            if (open) {
                loading = false;
                if (!$el.open) { $el.showModal(); }
            } else if (!loading && $el.open) {
                $el.close();
            }
        "
        x-on:close="loading = false; if (open) { $wire.closeStudentProfile(); }"
    >
        <div x-show="loading" style="display: none" class="flex min-h-0 flex-1 flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-lms-primary-strong">
                        Kartu Profil Kompetensi Siswa Binaan
                    </p>
                    <p role="status" aria-live="polite" class="text-base font-extrabold text-brand-navy sm:text-lg">
                        Memuat profil kompetensi siswa...
                    </p>
                </div>
                <button
                    type="button"
                    @click="loading = false; $el.closest('dialog').close()"
                    aria-label="Tutup kartu profil siswa"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="x" class="size-4" />
                </button>
            </div>
            <div class="overflow-y-auto bg-lms-canvas p-4 sm:p-6">
                <x-lms.skeleton variant="pro-card" />
            </div>
        </div>

        @if ($inspectedProfile)
            <div x-show="!loading" class="flex min-h-0 flex-1 flex-col">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-lms-primary-strong">
                            Kartu Profil Kompetensi Siswa Binaan
                        </p>
                        <h2 id="tutor-profile-dialog-title" class="text-base font-extrabold text-brand-navy sm:text-lg">
                            {{ $inspectedProfile['student']->name }} &middot; {{ $inspectedProfile['classroom_label'] }}
                        </h2>
                    </div>
                    <button
                        type="button"
                        wire:click="closeStudentProfile"
                        aria-label="Tutup kartu profil siswa"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                    >
                        <x-lms.icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="overflow-y-auto bg-lms-canvas p-4 sm:p-6">
                    <x-lms.student-profile-card :profile="$inspectedProfile" :show-practice-cta="false" />
                </div>

                <div class="flex justify-end border-t border-border bg-brand-off-white px-5 py-3.5 sm:px-6">
                    <x-lms.button type="button" variant="surface" size="sm" wire:click="closeStudentProfile">
                        Tutup
                    </x-lms.button>
                </div>
            </div>
        @endif
    </dialog>
</div>
