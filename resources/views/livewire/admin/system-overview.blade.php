@php
    $levelLabel = static fn (string $level): string => match ($level) {
        'easy' => 'Mudah',
        'hard' => 'Sulit',
        default => 'Sedang',
    };
    $isDirectDemote = ($adaptiveConfig['demote_mode'] ?? 'stepwise') === 'direct_to_easy';
@endphp

<div class="space-y-6" @if (! $showRuleEditor) wire:poll.visible.5s="syncLive" @endif>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Ringkasan Operasional ELC</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pantau sinkronisasi kelas Exclusive Learning Class, relasi akun 4 peran, cadangan bank soal, dan parameter adaptif aktif.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-lms.button variant="surface" :href="route('admin.classrooms')">
                <span>Kelola Kelas &amp; Akun</span>
            </x-lms.button>
            <x-lms.button variant="primary" :href="route('admin.skill-map')">
                <span>Lihat Struktur Skill Map</span>
                <x-lms.icon name="arrow-right" class="size-4" />
            </x-lms.button>
        </div>
    </div>

    @if ($statusBanner)
        <div role="status" aria-live="polite">
            <x-lms.alert variant="success" :title="$statusTitle">
                {{ $statusBanner }}
            </x-lms.alert>
        </div>
    @endif

    {{-- Asymmetric operational overview driven by real MySQL counts --}}
    <div class="grid gap-5 lg:grid-cols-3">
        <x-lms.card
            title="Distribusi Akun 4 Peran"
            subtitle="Data akun aktif pada database lokal."
        >
            <dl class="divide-y divide-border text-sm">
                <div class="flex items-center justify-between py-2.5 first:pt-0">
                    <dt class="text-muted-foreground">Admin Akademik</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $roleCounts['admin'] }} akun</dd>
                </div>
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-muted-foreground">Tutor ELC</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $roleCounts['tutor'] }} akun</dd>
                </div>
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-muted-foreground">Siswa ELC</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $roleCounts['student'] }} akun</dd>
                </div>
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-muted-foreground">Orang Tua</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $roleCounts['parent'] }} akun</dd>
                </div>
                <div class="flex items-center justify-between py-2.5 last:pb-0">
                    <dt class="font-semibold text-lms-primary-strong">Tautan Orang Tua ke Siswa</dt>
                    <dd class="font-bold tabular-nums text-lms-primary-strong">{{ $parentStudentLinks }} relasi</dd>
                </div>
            </dl>
        </x-lms.card>

        <x-lms.card
            title="Status Bank Soal (API-Ready)"
            subtitle="Pola Local Canonical Store siap disambungkan ke API pusat."
        >
            <div class="space-y-3">
                <div class="flex items-baseline justify-between border-b border-border pb-3">
                    <span class="text-sm text-muted-foreground">Total Butir Aktif</span>
                    <span class="text-2xl font-black tabular-nums text-brand-navy">{{ $questionCount }}</span>
                </div>
                <ul class="space-y-2 text-sm">
                    @foreach ($questionSources as $src)
                        <li class="flex items-center justify-between">
                            <span class="font-semibold text-brand-navy">{{ $src->source->label() }}</span>
                            <span class="tabular-nums text-muted-foreground">{{ $src->total }} soal</span>
                        </li>
                    @endforeach
                </ul>
                <p class="border-t border-border pt-3 text-xs text-muted-foreground">
                    Mata pelajaran terdaftar: <strong class="tabular-nums text-brand-navy">{{ $subjectCount }}</strong>
                    &middot; Unit keterampilan: <strong class="tabular-nums text-brand-navy">{{ $skillCount }}</strong>
                </p>
            </div>
        </x-lms.card>

        <x-lms.card
            title="Aturan Latihan Adaptif"
            subtitle="{{ $hasCustomOverrides ? 'Menggunakan kustomisasi Admin (tersimpan di database).' : 'Menggunakan nilai bawaan config/lms.php.' }}"
        >
            <x-slot:headerActions>
                <x-lms.button type="button" variant="soft" size="sm" wire:click="openRuleEditor">
                    <x-lms.icon name="sliders-horizontal" class="size-3.5" />
                    <span>Atur</span>
                </x-lms.button>
            </x-slot:headerActions>

            <dl class="divide-y divide-border text-sm">
                <div class="flex items-center justify-between gap-2 py-2 first:pt-0">
                    <dt class="text-muted-foreground">Level Awal</dt>
                    <dd class="font-bold text-brand-navy">{{ $levelLabel((string) $adaptiveConfig['initial_level']) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2 py-2">
                    <dt class="text-muted-foreground">Naik Mudah &rarr; Sedang</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $adaptiveConfig['promote_to_medium_streak'] }}x benar</dd>
                </div>
                <div class="flex items-center justify-between gap-2 py-2">
                    <dt class="text-muted-foreground">Naik Sedang &rarr; Sulit</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $adaptiveConfig['promote_to_hard_streak'] }}x benar</dd>
                </div>
                <div class="flex items-center justify-between gap-2 py-2">
                    <dt class="text-muted-foreground">Tuntas di Sulit</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $adaptiveConfig['master_at_hard_streak'] }}x benar</dd>
                </div>
                <div class="flex items-center justify-between gap-2 py-2">
                    <dt class="text-muted-foreground">Turun Level</dt>
                    <dd class="text-right font-bold tabular-nums text-brand-navy">
                        {{ $adaptiveConfig['demote_on_wrong_count'] }}x salah
                        <span class="block text-xs font-semibold text-muted-foreground">
                            {{ $isDirectDemote ? 'Langsung ke Mudah' : 'Bertahap (Sulit -> Sedang -> Mudah)' }}
                        </span>
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2 py-2">
                    <dt class="text-muted-foreground">Sinkron Profil &rarr; Level Awal</dt>
                    <dd class="font-bold {{ ($adaptiveConfig['sync_start_level_from_profile'] ?? false) ? 'text-lms-primary-strong' : 'text-brand-navy' }}">
                        {{ ($adaptiveConfig['sync_start_level_from_profile'] ?? false) ? 'Aktif (Otomatis)' : 'Nonaktif (Statis)' }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2 py-2">
                    <dt class="text-muted-foreground">Batas Stop</dt>
                    <dd class="font-bold tabular-nums text-priority-text">{{ $adaptiveConfig['stop_for_remedial_wrong_count'] }}x total salah</dd>
                </div>
                <div class="flex items-center justify-between gap-2 py-2 last:pb-0">
                    <dt class="text-muted-foreground">Ambang Penguasaan</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">
                        &ge;{{ $masteryConfig['mastered_min_score'] }}% / {{ $masteryConfig['developing_min_score'] }}%
                    </dd>
                </div>
            </dl>
        </x-lms.card>
    </div>

    {{-- Admin Control: Student Profile Card Modes (Mode A PES & Mode D Scout FM) --}}
    <x-lms.card
        title="Tampilan Kartu Profil Siswa (Mode A & Mode D)"
        subtitle="{{ $hasCustomCardOverrides ? 'Menggunakan kustomisasi Admin (tersimpan di database).' : 'Bawaan sistem: hanya Mode D (Gaya Scout FM) yang aktif; Mode A dapat diaktifkan kapan saja.' }}"
    >
        <form wire:submit="saveProfileCardSettings" class="space-y-4">
            @error('enablePesCard')
                <div role="alert" class="rounded-xl border border-destructive/40 bg-destructive-bg px-3.5 py-2.5 text-xs font-semibold text-destructive-text">
                    {{ $message }}
                </div>
            @enderror

            <div class="grid gap-3 md:grid-cols-2">
                <label
                    for="card-enable-fm"
                    class="flex min-h-14 items-start gap-3 rounded-xl border-[1.5px] p-3.5 text-xs transition-colors {{ $enableFmCard ? 'border-lms-primary bg-lms-primary-soft/55' : 'border-border bg-brand-off-white hover:border-lms-primary/60' }}"
                >
                    <input
                        id="card-enable-fm"
                        type="checkbox"
                        wire:model.live="enableFmCard"
                        class="mt-0.5 size-4 shrink-0 rounded accent-lms-primary"
                    >
                    <span>
                        <span class="block text-sm font-extrabold text-brand-navy">
                            Mode D: Gaya Scout FM (Football Manager)
                        </span>
                        <span class="mt-0.5 block leading-relaxed text-muted-foreground">
                            Tabel kelompok TPS dan Literasi terpisah dengan kotak skor merah-ke-hijau, grafik tren sesi, rincian asal nilai, dan jaring 7 subtes.
                        </span>
                    </span>
                </label>

                <label
                    for="card-enable-pes"
                    class="flex min-h-14 items-start gap-3 rounded-xl border-[1.5px] p-3.5 text-xs transition-colors {{ $enablePesCard ? 'border-lms-primary bg-lms-primary-soft/55' : 'border-border bg-brand-off-white hover:border-lms-primary/60' }}"
                >
                    <input
                        id="card-enable-pes"
                        type="checkbox"
                        wire:model.live="enablePesCard"
                        class="mt-0.5 size-4 shrink-0 rounded accent-lms-primary"
                    >
                    <span>
                        <span class="block text-sm font-extrabold text-brand-navy">
                            Mode A: Gaya PES / eFootball Modern
                        </span>
                        <span class="mt-0.5 block leading-relaxed text-muted-foreground">
                            Kartu vertikal gelap kiri berisi OVR dan 7 bar statistik progresif merah-ke-hijau, dipasangkan dengan jaring radar besar dan fokus naik rating.
                        </span>
                    </span>
                </label>
            </div>

            <div class="flex flex-col gap-3 border-t border-border pt-3.5 sm:flex-row sm:items-center sm:justify-between">
                <fieldset class="flex flex-wrap items-center gap-2">
                    <legend class="sr-only">Pilih mode tampilan awal kartu profil</legend>
                    <span class="text-xs font-bold text-brand-navy">Tampilan Awal:</span>

                    <label
                        for="card-default-fm"
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl border-[1.5px] px-3 text-xs font-bold transition-colors {{ ! $enableFmCard ? 'cursor-not-allowed opacity-50 border-border bg-muted text-muted-foreground' : ($defaultCardMode === 'fm_scout' ? 'border-lms-primary bg-lms-primary-soft text-lms-primary-strong' : 'border-border bg-white text-brand-navy hover:border-lms-primary/60') }}"
                    >
                        <input
                            id="card-default-fm"
                            name="default_card_mode"
                            type="radio"
                            value="fm_scout"
                            wire:model.live="defaultCardMode"
                            @disabled(! $enableFmCard)
                            class="size-4 accent-lms-primary"
                        >
                        <span>Mode D (Scout FM)</span>
                    </label>

                    <label
                        for="card-default-pes"
                        class="inline-flex min-h-11 items-center gap-2 rounded-xl border-[1.5px] px-3 text-xs font-bold transition-colors {{ ! $enablePesCard ? 'cursor-not-allowed opacity-50 border-border bg-muted text-muted-foreground' : ($defaultCardMode === 'pes_modern' ? 'border-lms-primary bg-lms-primary-soft text-lms-primary-strong' : 'border-border bg-white text-brand-navy hover:border-lms-primary/60') }}"
                    >
                        <input
                            id="card-default-pes"
                            name="default_card_mode"
                            type="radio"
                            value="pes_modern"
                            wire:model.live="defaultCardMode"
                            @disabled(! $enablePesCard)
                            class="size-4 accent-lms-primary"
                        >
                        <span>Mode A (PES Modern)</span>
                    </label>
                </fieldset>

                <x-lms.button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                    <x-lms.icon name="check" class="size-3.5" />
                    <span wire:loading.remove wire:target="saveProfileCardSettings">Simpan Tampilan Kartu</span>
                    <span wire:loading wire:target="saveProfileCardSettings">Menyimpan...</span>
                </x-lms.button>
            </div>
        </form>
    </x-lms.card>

    <x-lms.card title="Daftar Kelas Exclusive Learning Class (ELC)">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[30rem] border-collapse text-left text-sm">
                <thead>
                    <tr class="bg-brand-navy text-xs uppercase text-white">
                        <th class="rounded-tl-lg px-4 py-3 font-bold">Nama Kelas</th>
                        <th class="px-4 py-3 font-bold">Jenjang</th>
                        <th class="px-4 py-3 font-bold">Tahun Ajaran</th>
                        <th class="px-4 py-3 font-bold">Siswa</th>
                        <th class="rounded-tr-lg px-4 py-3 font-bold">Tutor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($classrooms as $classroom)
                        <tr>
                            <td class="px-4 py-3 font-bold text-brand-navy">{{ $classroom->name }}</td>
                            <td class="px-4 py-3 tabular-nums text-muted-foreground">Kelas {{ $classroom->level }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-muted-foreground">{{ $classroom->academic_year }}</td>
                            <td class="px-4 py-3 font-bold tabular-nums text-brand-navy">{{ $classroom->students_count }}</td>
                            <td class="px-4 py-3 font-bold tabular-nums text-brand-navy">{{ $classroom->tutors_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-lms.card>

    {{-- Minimalist native <dialog> customizer for Admin Adaptive Rules --}}
    <dialog
        id="admin-adaptive-rules-dialog"
        wire:ignore.self
        closedby="any"
        aria-labelledby="admin-rules-title"
        class="lms-modal-dialog max-w-xl"
        x-data="{ open: @entangle('showRuleEditor') }"
        x-effect="
            if (open) {
                if (!$el.open) { $el.showModal(); }
            } else if ($el.open) {
                $el.close();
            }
        "
        x-on:close="if (open) { $wire.closeRuleEditor(); }"
    >
        <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
            <div>
                <h2 id="admin-rules-title" class="text-base font-extrabold text-brand-navy sm:text-lg">
                    Kustomisasi Aturan Naik &amp; Turun Adaptif
                </h2>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Perubahan langsung aktif di mesin Latihan Adaptif tanpa mengubah kode.
                </p>
            </div>
            <button
                type="button"
                wire:click="closeRuleEditor"
                aria-label="Tutup pengaturan aturan adaptif"
                class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
            >
                <x-lms.icon name="x" class="size-4" />
            </button>
        </div>

        <form wire:submit="saveAdaptiveRules" class="flex min-h-0 flex-1 flex-col">
            <div class="space-y-5 overflow-y-auto px-5 py-5 text-sm sm:px-6">
                {{-- Live 1-line readable summary --}}
                <div class="rounded-xl border border-lms-primary/30 bg-lms-primary-soft/55 px-3.5 py-2.5 text-xs leading-relaxed text-brand-navy">
                    <span class="font-extrabold text-lms-primary-strong">Alur Aktif:</span>
                    Mulai <strong>{{ $levelLabel($initialLevel) }}</strong>{{ $syncStartLevelFromProfile ? ' (sesi lanjut ikut profil)' : '' }} &middot;
                    <strong>{{ $promoteToMediumStreak }}x</strong> benar (Mudah&rarr;Sedang) &middot;
                    <strong>{{ $promoteToHardStreak }}x</strong> benar (Sedang&rarr;Sulit) &middot;
                    <strong>{{ $masterAtHardStreak }}x</strong> benar di Sulit = Tuntas &middot;
                    <strong>{{ $demoteOnWrongCount }}x</strong> salah &rarr; {{ $demoteMode === 'direct_to_easy' ? 'Langsung ke Mudah' : 'Turun Bertahap' }} &middot;
                    <strong>{{ $stopForRemedialWrongCount }}x</strong> salah = Remedial.
                </div>

                @if ($errors->any())
                    <div role="alert" class="rounded-xl border border-destructive/40 bg-destructive-bg p-3 text-xs font-semibold text-destructive-text">
                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- Starting level radio group --}}
                <fieldset>
                    <legend class="mb-2 text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                        Level Awal Sesi
                    </legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['easy' => 'Mudah', 'medium' => 'Sedang', 'hard' => 'Sulit'] as $lvlKey => $lvlText)
                            <label
                                for="rule-initial-{{ $lvlKey }}"
                                class="flex min-h-11 items-center justify-center gap-2 rounded-xl border-[1.5px] px-3 text-xs font-bold transition-colors {{ $initialLevel === $lvlKey ? 'border-lms-primary bg-lms-primary-soft text-lms-primary-strong' : 'border-border bg-white text-brand-navy hover:border-lms-primary/60' }}"
                            >
                                <input
                                    id="rule-initial-{{ $lvlKey }}"
                                    name="initial_level"
                                    type="radio"
                                    value="{{ $lvlKey }}"
                                    wire:model.live="initialLevel"
                                    class="size-4 accent-lms-primary"
                                >
                                <span>{{ $lvlText }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Demotion pattern radio group --}}
                <fieldset>
                    <legend class="mb-2 text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                        Pola Penurunan saat Salah di Level Sulit
                    </legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            for="rule-demote-stepwise"
                            class="flex min-h-11 items-start gap-2.5 rounded-xl border-[1.5px] p-3 text-xs transition-colors {{ $demoteMode === 'stepwise' ? 'border-lms-primary bg-lms-primary-soft/55' : 'border-border bg-white hover:border-lms-primary/60' }}"
                        >
                            <input
                                id="rule-demote-stepwise"
                                name="demote_mode"
                                type="radio"
                                value="stepwise"
                                wire:model.live="demoteMode"
                                class="mt-0.5 size-4 accent-lms-primary"
                            >
                            <span>
                                <span class="block font-extrabold text-brand-navy">Bertahap (1 Tingkat)</span>
                                <span class="block text-muted-foreground">Sulit &rarr; Sedang &rarr; Mudah</span>
                            </span>
                        </label>
                        <label
                            for="rule-demote-direct"
                            class="flex min-h-11 items-start gap-2.5 rounded-xl border-[1.5px] p-3 text-xs transition-colors {{ $demoteMode === 'direct_to_easy' ? 'border-lms-primary bg-lms-primary-soft/55' : 'border-border bg-white hover:border-lms-primary/60' }}"
                        >
                            <input
                                id="rule-demote-direct"
                                name="demote_mode"
                                type="radio"
                                value="direct_to_easy"
                                wire:model.live="demoteMode"
                                class="mt-0.5 size-4 accent-lms-primary"
                            >
                            <span>
                                <span class="block font-extrabold text-brand-navy">Langsung ke Mudah</span>
                                <span class="block text-muted-foreground">Sulit / Sedang &rarr; Mudah</span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                {{-- A2 Bidirectional Profile Sync toggle --}}
                <label
                    for="rule-sync-start-level"
                    class="flex min-h-12 items-start gap-3 rounded-xl border-[1.5px] p-3.5 text-xs transition-colors {{ $syncStartLevelFromProfile ? 'border-lms-primary bg-lms-primary-soft/55' : 'border-border bg-brand-off-white hover:border-lms-primary/60' }}"
                >
                    <input
                        id="rule-sync-start-level"
                        type="checkbox"
                        wire:model.live="syncStartLevelFromProfile"
                        class="mt-0.5 size-4 shrink-0 rounded accent-lms-primary"
                    >
                    <span>
                        <span class="block font-extrabold text-brand-navy">
                            Sinkronkan Level Awal dari Profil Siswa (Fitur A2)
                        </span>
                        <span class="mt-0.5 block leading-relaxed text-muted-foreground">
                            Sesi pertama tetap mulai di Level Awal; sesi lanjutan otomatis menyesuaikan rating siswa (Sudah Dikuasai &rarr; Sulit, Berkembang &rarr; Sedang, Perlu Perhatian &rarr; Mudah).
                        </span>
                    </span>
                </label>

                {{-- Numeric transition thresholds --}}
                <div class="grid gap-3.5 sm:grid-cols-2">
                    <div>
                        <label for="rule-promote-medium" class="mb-1 block text-xs font-bold text-brand-navy">
                            Naik Mudah &rarr; Sedang (x benar)
                        </label>
                        <input
                            id="rule-promote-medium"
                            type="number"
                            min="1"
                            max="10"
                            wire:model.live="promoteToMediumStreak"
                            class="field-input-lms tabular-nums"
                        >
                    </div>
                    <div>
                        <label for="rule-promote-hard" class="mb-1 block text-xs font-bold text-brand-navy">
                            Naik Sedang &rarr; Sulit (x benar)
                        </label>
                        <input
                            id="rule-promote-hard"
                            type="number"
                            min="1"
                            max="10"
                            wire:model.live="promoteToHardStreak"
                            class="field-input-lms tabular-nums"
                        >
                    </div>
                    <div>
                        <label for="rule-master-hard" class="mb-1 block text-xs font-bold text-brand-navy">
                            Tuntas di Sulit (x benar)
                        </label>
                        <input
                            id="rule-master-hard"
                            type="number"
                            min="1"
                            max="10"
                            wire:model.live="masterAtHardStreak"
                            class="field-input-lms tabular-nums"
                        >
                    </div>
                    <div>
                        <label for="rule-demote-wrong" class="mb-1 block text-xs font-bold text-brand-navy">
                            Turun Level setelah (x salah)
                        </label>
                        <input
                            id="rule-demote-wrong"
                            type="number"
                            min="1"
                            max="5"
                            wire:model.live="demoteOnWrongCount"
                            class="field-input-lms tabular-nums"
                        >
                    </div>
                    <div class="sm:col-span-2">
                        <label for="rule-stop-remedial" class="mb-1 block text-xs font-bold text-priority-text">
                            Batas Stop &amp; Trigger Remedial (x total salah dalam 1 sesi)
                        </label>
                        <input
                            id="rule-stop-remedial"
                            type="number"
                            min="2"
                            max="15"
                            wire:model.live="stopForRemedialWrongCount"
                            class="field-input-lms tabular-nums"
                        >
                    </div>
                </div>

                {{-- Mastery percentage thresholds --}}
                <div class="grid gap-3.5 border-t border-border pt-4 sm:grid-cols-2">
                    <div>
                        <label for="rule-mastered-score" class="mb-1 block text-xs font-bold text-brand-navy">
                            Ambang Sudah Dikuasai (%)
                        </label>
                        <input
                            id="rule-mastered-score"
                            type="number"
                            min="50"
                            max="95"
                            wire:model.live="masteredMinScore"
                            class="field-input-lms tabular-nums"
                        >
                    </div>
                    <div>
                        <label for="rule-developing-score" class="mb-1 block text-xs font-bold text-brand-navy">
                            Ambang Sedang Berkembang (%)
                        </label>
                        <input
                            id="rule-developing-score"
                            type="number"
                            min="20"
                            max="85"
                            wire:model.live="developingMinScore"
                            class="field-input-lms tabular-nums"
                        >
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-border bg-brand-off-white px-5 py-3.5 sm:px-6">
                <x-lms.button
                    type="button"
                    variant="ghost"
                    size="sm"
                    wire:click="resetAdaptiveDefaults"
                >
                    <x-lms.icon name="rotate-ccw" class="size-3.5" />
                    <span>Reset Default</span>
                </x-lms.button>

                <div class="flex items-center gap-2">
                    <x-lms.button type="button" variant="surface" size="sm" wire:click="closeRuleEditor">
                        Batal
                    </x-lms.button>
                    <x-lms.button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                        <x-lms.icon name="check" class="size-3.5" />
                        <span wire:loading.remove wire:target="saveAdaptiveRules">Simpan Aturan</span>
                        <span wire:loading wire:target="saveAdaptiveRules">Menyimpan...</span>
                    </x-lms.button>
                </div>
            </div>
        </form>
    </dialog>
</div>
