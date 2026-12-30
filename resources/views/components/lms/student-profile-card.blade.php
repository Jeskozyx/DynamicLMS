@props([
    'profile',
    'showPracticeCta' => true,
])

@php
    $ovr = $profile['ovr'];
    $ovrDelta = (int) $profile['ovr_delta'];
    $ovrStatus = $profile['ovr_status'];
    $deltaText = $ovr === null
        ? 'Baru'
        : ($ovrDelta > 0 ? '+'.$ovrDelta : ($ovrDelta < 0 ? (string) $ovrDelta : 'Tetap'));
    $deltaTone = $ovr === null
        ? 'border-white/30 bg-white/15 text-white'
        : ($ovrDelta > 0
            ? 'border-teal-300/60 bg-teal-400/25 text-teal-50'
            : ($ovrDelta < 0 ? 'border-pink-300/60 bg-pink-400/25 text-pink-50' : 'border-white/30 bg-white/15 text-white'));
    $tierLabel = $ovrStatus ? $ovrStatus->label() : 'Belum Diuji';
    $weakest = $profile['weakest_axis'];
    $strongest = $profile['strongest_axes'];
    $focusSkill = $profile['focus_skill'];
    $threshold = (int) $profile['mastered_threshold'];
@endphp

<section
    wire:key="student-profile-card-{{ $profile['student']->id }}"
    x-data="{ showTable: false }"
    aria-label="Kartu profil kompetensi {{ $profile['student']->name }}"
    class="grid min-w-0 items-stretch gap-5 lg:grid-cols-[310px_1fr]"
>
    {{-- Left: FIFA/PES-inspired Vertical Konstanta Pro Card --}}
    <div class="lms-pro-card-surface relative flex min-w-0 flex-col justify-between overflow-hidden rounded-[24px] border-2 border-lms-secondary/80 p-5 text-white shadow-soft">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-lms-secondary">
                    Overall Rating
                </p>
                <div class="mt-0.5 flex items-baseline gap-2">
                    <span class="text-5xl font-black leading-none tabular-nums">
                        {{ $ovr !== null ? $ovr : '--' }}
                    </span>
                    <span class="rounded-full border px-2 py-0.5 text-xs font-extrabold tabular-nums {{ $deltaTone }}">
                        {{ $deltaText }}
                    </span>
                </div>
                <span class="mt-2 inline-flex items-center rounded-lg bg-lms-secondary px-2.5 py-0.5 text-xs font-extrabold text-brand-navy">
                    {{ $tierLabel }}
                </span>
            </div>

            <div class="flex shrink-0 flex-col items-end gap-1.5">
                <div class="flex size-14 items-center justify-center rounded-2xl border-2 border-lms-secondary bg-white text-lg font-black text-brand-navy shadow-sm">
                    {{ $profile['initials'] }}
                </div>
                <span class="rounded-md bg-white/15 px-2 py-0.5 font-mono text-xs font-bold text-white">
                    {{ $profile['classroom_label'] }}
                </span>
            </div>
        </div>

        <div class="my-4 border-y border-white/20 py-3">
            <h2 class="truncate text-lg font-extrabold leading-tight text-white">
                {{ $profile['student']->name }}
            </h2>
            <p class="mt-0.5 text-xs text-white/85">
                {{ $profile['student']->student_code ?? 'ELC' }} &middot;
                <span class="tabular-nums">{{ $profile['total_attempts'] }}</span> percobaan &middot;
                <span class="tabular-nums">{{ $profile['mastered_skills'] }}/{{ $profile['total_skills'] }}</span> tuntas
            </p>
        </div>

        {{-- 2-Column 7-Subtest Attribute Chips --}}
        <div class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
            @foreach ($profile['axes'] as $axis)
                @php $d = (int) $axis['delta']; @endphp
                <div
                    class="flex items-center justify-between gap-1 rounded-lg bg-white/10 px-2.5 py-1.5"
                    title="{{ $axis['name'] }}"
                >
                    <span class="font-mono font-bold text-white/90">{{ $axis['code'] }}</span>
                    <span class="font-black tabular-nums text-white">
                        {{ $axis['score'] !== null ? $axis['score'] : '-' }}
                        @if ($axis['score'] !== null && $d !== 0)
                            <span class="ml-0.5 text-[11px] {{ $d > 0 ? 'text-teal-200' : 'text-pink-200' }}">
                                {{ $d > 0 ? '+'.$d : $d }}
                            </span>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Right: 7-Subtest Radar Chart + Accessible Table Toggle + Focus Box --}}
    <div class="flex min-w-0 flex-col justify-between gap-4 rounded-[24px] border border-border bg-white p-5 shadow-soft">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wider text-lms-primary-strong">
                    Peta Kompetensi 7 Subtes UTBK-SNBT
                </p>
                <h3 class="mt-0.5 text-base font-extrabold text-brand-navy">
                    Sebaran Atribut vs Ambang Tuntas ({{ $threshold }})
                </h3>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($profile['sync_enabled'])
                    <span class="inline-flex items-center gap-1 rounded-full border border-lms-primary/30 bg-lms-primary-soft px-2.5 py-1 text-xs font-bold text-lms-primary-strong">
                        <x-lms.icon name="trending-up" class="size-3.5" />
                        <span>Sinkron Adaptif Aktif</span>
                    </span>
                @endif
                <button
                    type="button"
                    @click="showTable = !showTable"
                    :aria-pressed="showTable.toString()"
                    x-text="showTable ? 'Lihat sebagai Radar' : 'Lihat sebagai Tabel'"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-border bg-brand-off-white px-3 text-xs font-bold text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >Lihat sebagai Tabel</button>
            </div>
        </div>

        <div class="grid min-w-0 items-center gap-4 md:grid-cols-[1fr_230px]">
            {{-- Inline Blade SVG 7-Axis Radar Chart --}}
            <div x-show="!showTable" class="flex min-w-0 flex-col items-center justify-center">
                <svg
                    viewBox="0 0 276 276"
                    width="276"
                    height="276"
                    role="img"
                    aria-label="Radar Chart 7 Subtes UTBK-SNBT untuk {{ $profile['student']->name }}"
                    class="h-auto max-w-full"
                >
                    @foreach ($profile['radar_rings'] as $ring)
                        <polygon
                            points="{{ $ring['points'] }}"
                            fill="none"
                            stroke="{{ $ring['is_target'] ? '#d97706' : '#cbd5e1' }}"
                            stroke-width="{{ $ring['is_target'] ? '1.8' : '1' }}"
                            @if ($ring['is_target']) stroke-dasharray="4 3" @endif
                        />
                    @endforeach

                    @foreach ($profile['axes'] as $axis)
                        <line
                            x1="138"
                            y1="138"
                            x2="{{ $axis['outer_x'] }}"
                            y2="{{ $axis['outer_y'] }}"
                            stroke="#e2e8f0"
                            stroke-width="1"
                        />
                    @endforeach

                    @if ($profile['has_radar_data'])
                        <polygon
                            points="{{ $profile['data_polygon_points'] }}"
                            fill="rgba(0, 127, 135, 0.24)"
                            stroke="#007f87"
                            stroke-width="2.5"
                            stroke-linejoin="round"
                        />

                        @foreach ($profile['axes'] as $axis)
                            @php
                                $dotColor = match ($axis['status']) {
                                    \App\Enums\MasteryStatus::Mastered => '#007f87',
                                    \App\Enums\MasteryStatus::Developing => '#d97706',
                                    \App\Enums\MasteryStatus::NeedsAttention => '#be185d',
                                    default => '#94a3b8',
                                };
                            @endphp
                            <circle
                                cx="{{ $axis['x'] }}"
                                cy="{{ $axis['y'] }}"
                                r="4.5"
                                fill="{{ $dotColor }}"
                                stroke="#ffffff"
                                stroke-width="1.5"
                            />
                        @endforeach
                    @else
                        <text x="138" y="142" text-anchor="middle" font-size="12" font-weight="700" fill="#5f7282">
                            Belum ada riwayat latihan
                        </text>
                    @endif

                    @foreach ($profile['axes'] as $axis)
                        <text
                            x="{{ $axis['label_x'] }}"
                            y="{{ $axis['label_y'] - 3 }}"
                            text-anchor="middle"
                            font-size="12"
                            font-weight="800"
                            fill="#102a43"
                        >{{ $axis['code'] }}</text>
                        <text
                            x="{{ $axis['label_x'] }}"
                            y="{{ $axis['label_y'] + 11 }}"
                            text-anchor="middle"
                            font-size="12"
                            font-weight="700"
                            fill="#00656c"
                        >{{ $axis['score'] !== null ? $axis['score'] : '-' }}</text>
                    @endforeach
                </svg>

                <div class="mt-1 flex flex-wrap items-center justify-center gap-4 text-xs font-semibold text-muted-foreground">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-lms-primary" aria-hidden="true"></span>
                        <span>Skor Siswa</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-0.5 w-3.5 border-t-2 border-dashed border-amber-600" aria-hidden="true"></span>
                        <span>Ambang Tuntas {{ $threshold }}</span>
                    </span>
                </div>
            </div>

            {{-- Accessible Table Fallback --}}
            <div x-show="showTable" style="display: none" class="min-w-0 w-full overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-border text-muted-foreground">
                            <th class="py-2 pr-2 font-bold">Kode</th>
                            <th class="py-2 pr-2 font-bold">Materi UTBK</th>
                            <th class="py-2 pr-2 font-bold">Skor</th>
                            <th class="py-2 font-bold">Delta</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/70">
                        @foreach ($profile['axes'] as $axis)
                            @php $d = (int) $axis['delta']; @endphp
                            <tr>
                                <td class="py-2 pr-2 font-mono font-bold text-brand-navy">{{ $axis['code'] }}</td>
                                <td class="py-2 pr-2 text-brand-navy">{{ $axis['name'] }}</td>
                                <td class="py-2 pr-2 font-extrabold tabular-nums text-brand-navy">
                                    {{ $axis['score'] !== null ? $axis['score'] : 'Belum' }}
                                </td>
                                <td class="py-2 font-bold tabular-nums {{ $d > 0 ? 'text-lms-primary-strong' : ($d < 0 ? 'text-priority-text' : 'text-muted-foreground') }}">
                                    {{ $axis['score'] === null ? '-' : ($d > 0 ? '+'.$d : (string) $d) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Actionable Focus Priority Box --}}
            <div class="space-y-3 rounded-2xl border border-border bg-brand-off-white p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-priority-text">
                    Fokus Naik Rating
                </p>

                @if ($weakest)
                    <div>
                        <p class="text-sm font-extrabold text-brand-navy">
                            {{ $weakest['code'] }} - {{ $weakest['name'] }}
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                            @if ($weakest['score'] < $threshold)
                                Skor terendah saat ini ({{ $weakest['score'] }}). Tambah {{ $threshold - $weakest['score'] }} poin untuk menembus ambang tuntas {{ $threshold }}.
                            @else
                                Seluruh subtes teruji sudah di atas {{ $threshold }}. Pertahankan performa pada level Sulit.
                            @endif
                        </p>
                    </div>

                    <div class="rounded-xl bg-lms-primary-soft px-3 py-2 text-xs text-lms-primary-strong">
                        <strong class="block">Subtes Terkuat:</strong>
                        <span>
                            {{ collect($strongest)->map(static fn (array $a): string => $a['code'].' ('.$a['score'].')')->join(' · ') }}
                        </span>
                    </div>
                @else
                    <div>
                        <p class="text-sm font-extrabold text-brand-navy">
                            {{ $focusSkill ? $focusSkill->name : 'Mulai Latihan Pertama' }}
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                            Belum ada percobaan soal. Kerjakan sesi pertama untuk membentuk Overall Rating dan radar kompetensimu.
                        </p>
                    </div>
                @endif

                @if ($showPracticeCta && $focusSkill)
                    <x-lms.button
                        variant="primary"
                        size="sm"
                        class="w-full"
                        :href="route('student.practice', $focusSkill)"
                    >
                        <span>Mulai Latihan Adaptif</span>
                        <x-lms.icon name="arrow-right" class="size-3.5" />
                    </x-lms.button>
                @endif
            </div>
        </div>
    </div>
</section>
