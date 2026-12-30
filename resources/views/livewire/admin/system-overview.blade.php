<div class="space-y-6">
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
            title="Parameter Adaptif (config/lms.php)"
            subtitle="Dapat diubah tanpa mengubah kode inti saat Bab III dikunci."
        >
            <dl class="divide-y divide-border text-sm">
                <div class="flex items-center justify-between py-2 first:pt-0">
                    <dt class="text-muted-foreground">Level Awal</dt>
                    <dd class="font-mono font-bold text-brand-navy">{{ strtoupper($adaptiveConfig['initial_level']) }} (Sedang)</dd>
                </div>
                <div class="flex items-center justify-between py-2">
                    <dt class="text-muted-foreground">Naik Mudah &rarr; Sedang</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $adaptiveConfig['promote_to_medium_streak'] }}x benar beruntun</dd>
                </div>
                <div class="flex items-center justify-between py-2">
                    <dt class="text-muted-foreground">Naik Sedang &rarr; Sulit</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $adaptiveConfig['promote_to_hard_streak'] }}x benar beruntun</dd>
                </div>
                <div class="flex items-center justify-between py-2">
                    <dt class="text-muted-foreground">Tuntas di Sulit</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $adaptiveConfig['master_at_hard_streak'] }}x benar beruntun</dd>
                </div>
                <div class="flex items-center justify-between py-2">
                    <dt class="text-muted-foreground">Turun (Sulit &rarr; Sedang &rarr; Mudah)</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">{{ $adaptiveConfig['demote_on_wrong_count'] }}x salah / timeout</dd>
                </div>
                <div class="flex items-center justify-between py-2">
                    <dt class="text-muted-foreground">Batas Stop Remedial</dt>
                    <dd class="font-bold tabular-nums text-priority-text">{{ $adaptiveConfig['stop_for_remedial_wrong_count'] }}x total salah</dd>
                </div>
                <div class="flex items-center justify-between py-2">
                    <dt class="text-muted-foreground">Fitur Lewati Soal</dt>
                    <dd class="font-bold text-brand-navy">{{ $adaptiveConfig['allow_skip'] ? 'Aktif' : 'Nonaktif' }}</dd>
                </div>
                <div class="flex items-center justify-between py-2 last:pb-0">
                    <dt class="text-muted-foreground">Ambang Penguasaan</dt>
                    <dd class="font-bold tabular-nums text-brand-navy">
                        &ge;{{ $masteryConfig['mastered_min_score'] }}% / {{ $masteryConfig['developing_min_score'] }}%
                    </dd>
                </div>
            </dl>
        </x-lms.card>
    </div>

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
</div>
