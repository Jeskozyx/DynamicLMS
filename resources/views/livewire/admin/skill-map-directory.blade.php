<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Struktur Kurikulum dan Skill Map</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Hierarki 3 tingkat (Mata Pelajaran, Topik, Unit Keterampilan), relasi prasyarat, serta sebaran bank soal per level kesulitan.
            </p>
        </div>
        <x-lms.button variant="surface" :href="route('admin.dashboard')">
            <x-lms.icon name="chevron-left" class="size-4" />
            <span>Kembali ke Ringkasan</span>
        </x-lms.button>
    </div>

    @forelse ($subjects as $subject)
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="lms-section-title">{{ $subject->name }}</h2>
                    <p class="text-sm text-muted-foreground">{{ $subject->description }}</p>
                </div>
                <span class="rounded-lg border border-border bg-white px-3 py-1 font-mono text-xs font-bold text-brand-navy">
                    {{ $subject->code }}
                </span>
            </div>

            <div class="space-y-4">
                @foreach ($subject->topics as $topic)
                    <x-lms.card :title="$topic->name" :subtitle="$topic->code.' · '.$topic->description">
                        <div class="divide-y divide-border">
                            @foreach ($topic->skills as $skill)
                                @php
                                    $easyCount = $skill->questions->where('difficulty', \App\Enums\DifficultyLevel::Easy)->count();
                                    $mediumCount = $skill->questions->where('difficulty', \App\Enums\DifficultyLevel::Medium)->count();
                                    $hardCount = $skill->questions->where('difficulty', \App\Enums\DifficultyLevel::Hard)->count();
                                @endphp
                                <div class="flex flex-col gap-3 py-3.5 first:pt-0 last:pb-0 lg:flex-row lg:items-center lg:justify-between">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-lg bg-muted px-2 py-0.5 font-mono text-xs font-bold text-brand-navy">
                                                {{ $skill->code }}
                                            </span>
                                            <h3 class="text-sm font-bold text-brand-navy sm:text-base">{{ $skill->name }}</h3>
                                        </div>
                                        <p class="text-xs text-muted-foreground sm:text-sm">{{ $skill->description }}</p>
                                        <div class="flex flex-wrap gap-3 pt-1 text-xs text-muted-foreground">
                                            <span>
                                                Prasyarat:
                                                <strong class="text-brand-navy">
                                                    {{ $skill->prerequisites->isNotEmpty() ? $skill->prerequisites->pluck('code')->join(', ') : 'Tidak ada' }}
                                                </strong>
                                            </span>
                                            <span>
                                                Materi mandiri: <strong class="tabular-nums text-brand-navy">{{ $skill->learningMaterials->count() }}</strong>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 flex-wrap items-center gap-2 text-xs">
                                        <span class="rounded-lg border border-border bg-brand-off-white px-2.5 py-1 font-semibold tabular-nums">
                                            Mudah: {{ $easyCount }}
                                        </span>
                                        <span class="rounded-lg border border-border bg-brand-off-white px-2.5 py-1 font-semibold tabular-nums">
                                            Sedang: {{ $mediumCount }}
                                        </span>
                                        <span class="rounded-lg border border-border bg-brand-off-white px-2.5 py-1 font-semibold tabular-nums">
                                            Sulit: {{ $hardCount }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-lms.card>
                @endforeach
            </div>
        </section>
    @empty
        <x-lms.empty-state
            title="Belum ada struktur mata pelajaran"
            description="Jalankan seeder kurikulum awal atau tambahkan mata pelajaran terlebih dahulu."
            icon="layers"
        />
    @endforelse
</div>
