{{-- Mode D: Kartu Profil Bergaya Football Manager Tactical Scout (menggunakan tipografi Mode A). --}}
@props([
    'profile',
    'showPracticeCta' => true,
    'compact' => false,
])

@php
    $ovr = $profile['ovr'];
    $ovrDelta = (int) $profile['ovr_delta'];
    $ovrStatus = $profile['ovr_status'];
    $threshold = (int) $profile['mastered_threshold'];
    $weakest = $profile['weakest_axis'];
    $focusSkill = $profile['focus_skill'];
    $tierLabel = $ovrStatus ? $ovrStatus->label() : 'Belum Diuji';

    $deltaText = $ovr === null
        ? 'Baru'
        : ($ovrDelta > 0 ? 'Naik '.$ovrDelta.' poin' : ($ovrDelta < 0 ? 'Turun '.abs($ovrDelta).' poin' : 'Tetap'));

    if ($ovr === null) {
        $ovrChipClass = 'bg-slate-300 text-[#0f2438]';
    } elseif ($ovr >= 85) {
        $ovrChipClass = 'bg-emerald-300 text-[#022c22]';
    } elseif ($ovr >= $threshold) {
        $ovrChipClass = 'bg-lime-300 text-[#1a2e05]';
    } elseif ($ovr >= 55) {
        $ovrChipClass = 'bg-yellow-300 text-[#422006]';
    } elseif ($ovr >= 40) {
        $ovrChipClass = 'bg-orange-300 text-[#431407]';
    } else {
        $ovrChipClass = 'bg-red-300 text-[#450a0a]';
    }

    $tpsAxes = collect($profile['axes'])->filter(static fn (array $a): bool => $a['group_code'] === 'TPS')->values();
    $litAxes = collect($profile['axes'])->filter(static fn (array $a): bool => $a['group_code'] !== 'TPS')->values();
    $trendPoints = $profile['trend_points'];
    $trendStroke = $profile['trend_is_up'] ? '#047857' : '#b91c1c';

    $lightScoreBoxClass = static function (?int $score) use ($threshold): string {
        if ($score === null) {
            return 'bg-slate-600 text-white';
        }
        if ($score >= 85) {
            return 'bg-[#047857] text-white';
        }
        if ($score >= $threshold) {
            return 'bg-[#4d7c0f] text-white';
        }
        if ($score >= 55) {
            return 'bg-[#a16207] text-white';
        }
        if ($score >= 40) {
            return 'bg-[#c2410c] text-white';
        }

        return 'bg-[#b91c1c] text-white';
    };
@endphp

<div class="overflow-hidden rounded-[24px] border border-border bg-white shadow-soft">
    {{-- Header Strip bergaya Konstanta (selaras font & identitas Mode A) --}}
    <div class="lms-pro-card-surface flex flex-wrap items-center justify-between gap-3 border-b-2 border-lms-secondary/70 px-5 {{ $compact ? 'py-3' : 'py-4' }} text-white">
        <div class="flex min-w-0 items-center gap-3.5">
            @php $fmAvatar = $profile['avatar'] ?? ['has_photo' => false, 'url' => null, 'pos_y' => 20]; @endphp
            @if (($fmAvatar['has_photo'] ?? false) && ! empty($fmAvatar['url']))
                <div class="size-14 shrink-0 overflow-hidden rounded-2xl border-2 border-lms-secondary shadow-sm" style="background-color:#06242b;">
                    <img
                        src="{{ $fmAvatar['url'] }}"
                        alt="Foto profil {{ $profile['student']->name }}"
                        width="56"
                        height="56"
                        class="h-full w-full object-cover"
                        style="object-position: 50% {{ (int) ($fmAvatar['pos_y'] ?? 20) }}%;"
                    >
                </div>
            @else
                <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl border-2 border-lms-secondary bg-white text-lg font-black text-brand-navy shadow-sm">
                    {{ $profile['initials'] }}
                </div>
            @endif
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="truncate text-lg font-extrabold leading-tight text-white">
                        {{ $profile['student']->name }}
                    </h2>
                    <span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-bold text-white">
                        {{ $profile['classroom_label'] }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-white/85">
                    {{ $profile['student']->student_code ?? 'ELC' }} &middot;
                    <span class="tabular-nums">{{ $profile['assessed_skills'] }}/{{ $profile['total_skills'] }}</span> submateri diuji &middot;
                    <span class="tabular-nums">{{ $profile['mastered_skills'] }}</span> tuntas
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="rounded-xl bg-white/10 px-3 py-2 text-center">
                <p class="text-xs font-semibold text-white/80">Tuntas (&ge;{{ $threshold }})</p>
                <p class="mt-0.5 text-base font-black tabular-nums text-lime-300">{{ $profile['tuntas_axes_count'] }}/{{ count($profile['axes']) }}</p>
            </div>
            <div class="rounded-xl bg-white/10 px-3 py-2 text-center">
                <p class="text-xs font-semibold text-white/80">Perlu Penguatan</p>
                <p class="mt-0.5 text-base font-black tabular-nums text-red-300">{{ $profile['remedial_axes_count'] }}/{{ count($profile['axes']) }}</p>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-lms-secondary/60 bg-black/20 px-4 py-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-lms-secondary">Overall Rating</p>
                    <p class="mt-0.5 text-xs font-bold text-white/90">{{ $tierLabel }} &middot; {{ $deltaText }}</p>
                </div>
                <span class="flex min-w-12 items-center justify-center rounded-xl px-3 py-1.5 text-3xl font-black leading-none tabular-nums {{ $ovrChipClass }}">
                    {{ $ovr !== null ? $ovr : '--' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Subheader Toolbar: Sync Status & Table View Toggle --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-brand-off-white px-5 {{ $compact ? 'py-1.5' : 'py-3' }}">
        <div class="min-w-0 {{ $compact ? 'flex flex-wrap items-baseline gap-x-2.5' : '' }}">
            <p class="text-xs font-bold uppercase tracking-wider text-lms-primary-strong">
                Peta Kompetensi 7 Subtes UTBK-SNBT
            </p>
            <p class="text-xs text-muted-foreground">
                Klik atau arahkan kursor pada subtes TPS, Literasi, atau titik jaring untuk memeriksa asal nilainya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="toggleView()"
                :aria-pressed="showTable.toString()"
                x-text="showTable ? 'Lihat sebagai Scout & Radar' : 'Lihat sebagai Tabel'"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-border bg-white px-3.5 text-xs font-bold text-brand-navy transition-colors duration-150 hover:border-lms-primary hover:text-lms-primary-strong"
            >Lihat sebagai Tabel</button>
        </div>
    </div>

    {{-- Main Body: 2-Zone Scout Matrix + Radar + Expandable Full Detail Overlay (Desain 2) --}}
    <div class="relative {{ $compact ? 'p-3.5 sm:p-4' : 'p-4 sm:p-5' }}">
        <div x-show="!showTable" class="grid min-w-0 {{ $compact ? 'gap-4 lg:grid-cols-[minmax(0,1fr)_340px]' : 'gap-5 lg:grid-cols-[minmax(0,1fr)_360px]' }}">
            {{-- Left Zone: TPS & Literasi Attribute Tables + Live Breakdown + Coaching Note --}}
            <div class="min-w-0 {{ $compact ? 'space-y-3' : 'space-y-4' }}">
                <div class="grid min-w-0 {{ $compact ? 'gap-3' : 'gap-4' }} md:grid-cols-2">
                    {{-- Kelompok TPS --}}
                    <div class="min-w-0 rounded-2xl border border-border bg-brand-off-white {{ $compact ? 'p-3' : 'p-3.5' }} space-y-1">
                        <div class="mb-1.5 flex items-center justify-between gap-2 border-b border-border pb-2">
                            <h3 class="text-xs font-extrabold uppercase tracking-wide text-brand-navy">Tes Potensi Skolastik</h3>
                            <span class="text-xs font-bold tabular-nums text-lms-primary-strong">
                                Rata: {{ $profile['tps_avg'] !== null ? $profile['tps_avg'] : '-' }}
                            </span>
                        </div>
                        @foreach ($tpsAxes as $axis)
                            @php
                                $idx = (int) $axis['index'];
                                $d = (int) $axis['delta'];
                                $scoreText = $axis['score'] !== null ? $axis['score'] : 'belum diuji';
                            @endphp
                            <button
                                type="button"
                                @pointerenter="showTip({{ $idx }}, 'fm')"
                                @pointerleave="scheduleHide()"
                                @focus="showTip({{ $idx }}, 'fm')"
                                @blur="scheduleHide()"
                                @click="togglePin({{ $idx }}, 'fm')"
                                aria-label="Rincian nilai {{ $axis['name'] }} ({{ $axis['code'] }}): {{ $scoreText }}"
                                :aria-pressed="(fmActiveIndex === {{ $idx }}).toString()"
                                :class="fmActiveIndex === {{ $idx }} ? 'bg-lms-primary-soft ring-1 ring-lms-primary' : 'hover:bg-white'"
                                class="flex min-h-11 w-full items-center justify-between gap-2 rounded-xl px-2.5 py-1.5 text-left transition-colors duration-150"
                            >
                                <div class="flex min-w-0 items-baseline gap-1.5">
                                    <span class="shrink-0 text-xs font-extrabold text-brand-navy">{{ $axis['code'] }}</span>
                                    <span class="truncate text-xs font-medium text-muted-foreground">{{ $axis['name'] }}</span>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    @if ($axis['score'] !== null && $d !== 0)
                                        <span class="text-xs font-bold tabular-nums {{ $d > 0 ? 'text-[#047857]' : 'text-[#b91c1c]' }}">
                                            {{ $d > 0 ? '+'.$d : $d }}
                                        </span>
                                    @endif
                                    <span class="w-9 rounded-md py-1 text-center text-sm font-black tabular-nums {{ $lightScoreBoxClass($axis['score']) }}">
                                        {{ $axis['score'] !== null ? $axis['score'] : '-' }}
                                    </span>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    {{-- Kelompok Literasi + Tren 5 Sesi Terakhir --}}
                    <div class="min-w-0 rounded-2xl border border-border bg-brand-off-white {{ $compact ? 'p-3 gap-2.5' : 'p-3.5 gap-3' }} flex flex-col justify-between">
                        <div class="space-y-1">
                            <div class="mb-1.5 flex items-center justify-between gap-2 border-b border-border pb-2">
                                <h3 class="text-xs font-extrabold uppercase tracking-wide text-brand-navy">Tes Literasi &amp; Penalaran</h3>
                                <span class="text-xs font-bold tabular-nums text-lms-primary-strong">
                                    Rata: {{ $profile['lit_avg'] !== null ? $profile['lit_avg'] : '-' }}
                                </span>
                            </div>
                            @foreach ($litAxes as $axis)
                                @php
                                    $idx = (int) $axis['index'];
                                    $d = (int) $axis['delta'];
                                    $scoreText = $axis['score'] !== null ? $axis['score'] : 'belum diuji';
                                @endphp
                                <button
                                    type="button"
                                    @pointerenter="showTip({{ $idx }}, 'fm')"
                                    @pointerleave="scheduleHide()"
                                    @focus="showTip({{ $idx }}, 'fm')"
                                    @blur="scheduleHide()"
                                    @click="togglePin({{ $idx }}, 'fm')"
                                    aria-label="Rincian nilai {{ $axis['name'] }} ({{ $axis['code'] }}): {{ $scoreText }}"
                                    :aria-pressed="(fmActiveIndex === {{ $idx }}).toString()"
                                    :class="fmActiveIndex === {{ $idx }} ? 'bg-lms-primary-soft ring-1 ring-lms-primary' : 'hover:bg-white'"
                                    class="flex min-h-11 w-full items-center justify-between gap-2 rounded-xl px-2.5 py-1.5 text-left transition-colors duration-150"
                                >
                                    <div class="flex min-w-0 items-baseline gap-1.5">
                                        <span class="shrink-0 text-xs font-extrabold text-brand-navy">{{ $axis['code'] }}</span>
                                        <span class="truncate text-xs font-medium text-muted-foreground">{{ $axis['name'] }}</span>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        @if ($axis['score'] !== null && $d !== 0)
                                            <span class="text-xs font-bold tabular-nums {{ $d > 0 ? 'text-[#047857]' : 'text-[#b91c1c]' }}">
                                                {{ $d > 0 ? '+'.$d : $d }}
                                            </span>
                                        @endif
                                        <span class="w-9 rounded-md py-1 text-center text-sm font-black tabular-nums {{ $lightScoreBoxClass($axis['score']) }}">
                                            {{ $axis['score'] !== null ? $axis['score'] : '-' }}
                                        </span>
                                    </div>
                                </button>
                            @endforeach
                        </div>

                        @if (! $compact)
                            <div class="border-t border-border pt-2.5">
                                <p class="mb-1.5 text-xs font-bold text-brand-navy">Tren Akurasi Latihan</p>
                                @if (count($trendPoints) >= 2)
                                    <div class="flex flex-wrap items-center gap-3">
                                        <svg
                                            viewBox="0 0 220 52"
                                            width="176"
                                            height="44"
                                            class="h-11 w-44 max-w-full shrink-0"
                                            role="img"
                                            aria-label="Grafik tren {{ count($trendPoints) }} sesi latihan terakhir dari {{ $profile['trend_start'] }}% ke {{ $profile['trend_end'] }}%"
                                        >
                                            <polyline
                                                fill="none"
                                                stroke="{{ $trendStroke }}"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                points="{{ $profile['trend_polyline'] }}"
                                            />
                                            @foreach ($trendPoints as $pt)
                                                <circle
                                                    cx="{{ $pt['x'] }}"
                                                    cy="{{ $pt['y'] }}"
                                                    r="3.5"
                                                    fill="{{ $trendStroke }}"
                                                    stroke="#ffffff"
                                                    stroke-width="1.5"
                                                >
                                                    <title>{{ $pt['label'] }}: {{ $pt['accuracy'] }}% ({{ $pt['skill_name'] }})</title>
                                                </circle>
                                            @endforeach
                                        </svg>
                                        <div class="text-xs">
                                            <p class="font-extrabold tabular-nums text-brand-navy">
                                                {{ $profile['trend_start'] }}% &rarr; {{ $profile['trend_end'] }}%
                                            </p>
                                            <p class="text-muted-foreground">{{ count($trendPoints) }} sesi terakhir</p>
                                        </div>
                                    </div>
                                @else
                                    <p class="text-xs text-muted-foreground">
                                        Kerjakan minimal 2 sesi latihan untuk menampilkan grafik tren.
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Desain 2: Ringkasan Chip 1-Baris (tinggi tetap, 0px shift) + Tombol Perluas Rincian Penuh --}}
                <div class="flex {{ $compact ? 'h-[192px] p-3' : 'h-[214px] p-3.5' }} flex-col justify-between rounded-2xl border border-lms-primary/30 bg-brand-off-white">
                    <template x-if="fmActiveAxis">
                        <div class="flex min-h-0 flex-1 flex-col gap-2">
                            <div class="flex shrink-0 flex-wrap items-center justify-between gap-2">
                                <div class="flex min-w-0 flex-1 items-center gap-2">
                                    <span class="truncate text-sm font-extrabold text-brand-navy" :title="fmActiveAxis.code + ': ' + fmActiveAxis.name" x-text="fmActiveAxis.code + ': ' + fmActiveAxis.name"></span>
                                    <span
                                        class="min-w-9 shrink-0 rounded-md px-2 py-0.5 text-center text-xs font-black tabular-nums"
                                        :class="scoreSolidClass(fmActiveAxis.score)"
                                        x-text="fmActiveAxis.score !== null ? fmActiveAxis.score : '-'"
                                    ></span>
                                    <template x-if="fmActiveAxis.change_label">
                                        <span
                                            class="hidden shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-bold whitespace-nowrap sm:inline-flex"
                                            :class="changeToneClass(fmActiveAxis.change_direction)"
                                            x-text="fmActiveAxis.change_label"
                                        ></span>
                                    </template>
                                </div>

                                <button
                                    type="button"
                                    x-show="fmActiveAxis.skills.length > 0"
                                    @click="openFmDetail()"
                                    :aria-expanded="fmDetailExpanded.toString()"
                                    class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl bg-[#006d74] px-3 text-xs font-bold text-white transition-colors duration-150 hover:bg-[#00575d]"
                                >
                                    <span x-text="fmActiveAxis.skills.length > 9 ? ('Perluas Semua (' + fmActiveAxis.skills.length + ')') : ('Perluas Detail (' + fmActiveAxis.skills.length + ')')"></span>
                                </button>
                            </div>

                            <div class="min-h-0 flex-1 overflow-hidden">
                                <template x-if="fmActiveAxis.skills.length > 0">
                                    <ul class="grid gap-1.5 sm:grid-cols-2 xl:grid-cols-3">
                                        <template x-for="sub in fmActiveAxis.skills.slice(0, 9)" :key="sub.code">
                                            <li class="flex items-center justify-between gap-2 rounded-lg border border-border bg-white px-2.5 py-1.5 text-xs">
                                                <span class="flex min-w-0 items-center gap-1.5">
                                                    <span class="size-2.5 shrink-0 rounded-full" :class="scoreBarClass(sub.score)" aria-hidden="true"></span>
                                                    <span class="truncate font-semibold text-brand-navy" :title="sub.name" x-text="sub.name"></span>
                                                </span>
                                                <span class="shrink-0 font-black tabular-nums" :class="scoreTextClass(sub.score)" x-text="sub.score + '%'"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </template>

                                <template x-if="fmActiveAxis.skills.length === 0">
                                    <div class="flex h-full items-center justify-center rounded-xl border border-dashed border-border bg-white/75 px-4 text-center text-xs text-muted-foreground">
                                        Belum ada submateri yang dikerjakan pada subtes ini.
                                    </div>
                                </template>
                            </div>

                            <div class="flex shrink-0 items-center justify-between gap-2 border-t border-border/80 pt-1.5 text-xs text-muted-foreground">
                                <p
                                    class="min-w-0 truncate"
                                    :title="fmActiveAxis.skills.length > 9 ? ('Menampilkan 9 dari ' + fmActiveAxis.skills.length + ' submateri. Klik Perluas Semua untuk melihat seluruh rincian.') : fmActiveAxis.untested_note"
                                    x-text="fmActiveAxis.skills.length > 9 ? ('Menampilkan 9 dari ' + fmActiveAxis.skills.length + ' submateri teruji. Klik Perluas Semua untuk detail lengkap.') : fmActiveAxis.untested_note"
                                ></p>
                                <span class="shrink-0 font-semibold tabular-nums text-brand-navy" x-text="fmActiveAxis.assessed_count + '/' + fmActiveAxis.skill_count + ' diuji'"></span>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Catatan Pembinaan + Optional Practice CTA --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300/80 bg-amber-50/90 px-4 {{ $compact ? 'py-2.5' : 'py-3' }} text-xs text-[#78350f]">
                    <div class="min-w-0 flex-1 leading-relaxed">
                        <strong class="font-extrabold">Catatan Pembinaan:</strong>
                        @if ($weakest)
                            @if ($weakest['score'] < $threshold)
                                Prioritas utama pada <strong>{{ $weakest['code'] }} ({{ $weakest['name'] }})</strong> di skor {{ $weakest['score'] }}. Tambah {{ $threshold - $weakest['score'] }} poin untuk menembus ambang tuntas {{ $threshold }}.
                            @else
                                Seluruh subtes teruji sudah melewati ambang tuntas {{ $threshold }}. Pertahankan performa pada level Sulit.
                            @endif
                        @else
                            Belum ada riwayat latihan. Selesaikan latihan pertama untuk membentuk Overall Rating dan peta kompetensi.
                        @endif
                    </div>

                    @if ($showPracticeCta && $focusSkill)
                        <x-lms.button
                            variant="primary"
                            size="sm"
                            class="shrink-0"
                            :href="route('student.practice', $focusSkill)"
                        >
                            <span>Mulai Latihan Adaptif</span>
                            <x-lms.icon name="arrow-right" class="size-3.5" />
                        </x-lms.button>
                    @endif
                </div>
            </div>

            {{-- Right Zone: Enlarged 7-Subtest Radar Chart (+ Trend Sparkline in compact modal) --}}
            <div class="flex min-w-0 flex-col items-center justify-between rounded-2xl border border-border bg-brand-off-white {{ $compact ? 'p-3' : 'p-4' }}">
                <div class="flex w-full flex-col items-center">
                    <p class="mb-1 text-xs font-extrabold text-brand-navy">Jaring Atribut 7 Subtes</p>

                    <div class="relative mx-auto aspect-square w-full {{ $compact ? 'max-w-[292px]' : 'max-w-[344px]' }}">
                    <svg
                        viewBox="0 0 360 360"
                        width="360"
                        height="360"
                        role="img"
                        aria-label="Radar Chart 7 Subtes UTBK-SNBT untuk {{ $profile['student']->name }}"
                        class="block h-full w-full"
                    >
                        @foreach ($profile['radar_rings'] as $ring)
                            <polygon
                                points="{{ $ring['points'] }}"
                                fill="none"
                                stroke="{{ $ring['is_target'] ? '#d97706' : '#cbd5e1' }}"
                                stroke-width="{{ $ring['is_target'] ? '2' : '1.1' }}"
                                @if ($ring['is_target']) stroke-dasharray="5 3.5" @endif
                            />
                        @endforeach

                        @foreach ($profile['axes'] as $axisIndex => $axis)
                            <line
                                x1="180"
                                y1="180"
                                x2="{{ $axis['outer_x'] }}"
                                y2="{{ $axis['outer_y'] }}"
                                stroke="#e2e8f0"
                                stroke-width="1.1"
                                class="transition-all duration-200 ease-out"
                                :stroke="fmActiveIndex === {{ $axisIndex }} ? '#007f87' : '#e2e8f0'"
                                :stroke-width="fmActiveIndex === {{ $axisIndex }} ? '2.2' : '1.1'"
                            />
                        @endforeach

                        @if ($profile['has_radar_data'])
                            <polygon
                                points="{{ $profile['data_polygon_points'] }}"
                                fill="rgba(0, 127, 135, 0.20)"
                                stroke="#007f87"
                                stroke-width="2.6"
                                stroke-linejoin="round"
                            />

                            @foreach ($profile['axes'] as $axisIndex => $axis)
                                @php
                                    $axScore = $axis['score'];
                                    $dotColor = $axScore === null
                                        ? '#94a3b8'
                                        : ($axScore >= 85
                                            ? '#059669'
                                            : ($axScore >= $threshold
                                                ? '#65a30d'
                                                : ($axScore >= 55
                                                    ? '#d97706'
                                                    : ($axScore >= 40 ? '#ea580c' : '#dc2626'))));
                                @endphp
                                <g
                                    class="cursor-pointer"
                                    @pointerenter="showTip({{ $axisIndex }}, 'fm')"
                                    @pointerleave="scheduleHide()"
                                    @click="togglePin({{ $axisIndex }}, 'fm')"
                                >
                                    <circle cx="{{ $axis['x'] }}" cy="{{ $axis['y'] }}" r="16" fill="transparent" />
                                    <circle
                                        cx="{{ $axis['x'] }}"
                                        cy="{{ $axis['y'] }}"
                                        r="12"
                                        fill="{{ $dotColor }}"
                                        class="transition-opacity duration-200 ease-out"
                                        :fill-opacity="fmActiveIndex === {{ $axisIndex }} ? '0.26' : '0'"
                                    />
                                    <circle
                                        cx="{{ $axis['x'] }}"
                                        cy="{{ $axis['y'] }}"
                                        r="5.5"
                                        fill="{{ $dotColor }}"
                                        stroke="#ffffff"
                                        stroke-width="2"
                                        class="transition-all duration-200 ease-out"
                                        :r="fmActiveIndex === {{ $axisIndex }} ? '7.5' : '5.5'"
                                    />
                                </g>
                            @endforeach
                        @else
                            <text x="180" y="185" text-anchor="middle" font-size="14" font-weight="700" fill="#5f7282">
                                Belum ada riwayat latihan
                            </text>
                        @endif

                        @foreach ($profile['axes'] as $axisIndex => $axis)
                            @php
                                $axScore = $axis['score'];
                                $labelScoreColor = $axScore === null
                                    ? '#475569'
                                    : ($axScore >= 85
                                        ? '#047857'
                                        : ($axScore >= $threshold
                                            ? '#4d7c0f'
                                            : ($axScore >= 55
                                                ? '#a16207'
                                                : ($axScore >= 40 ? '#c2410c' : '#b91c1c'))));
                            @endphp
                            <text
                                x="{{ $axis['label_x'] }}"
                                y="{{ $axis['label_y'] - 3 }}"
                                text-anchor="middle"
                                font-size="13.5"
                                font-weight="800"
                                fill="#102a43"
                                class="pointer-events-none"
                            >{{ $axis['code'] }}</text>
                            <text
                                x="{{ $axis['label_x'] }}"
                                y="{{ $axis['label_y'] + 13 }}"
                                text-anchor="middle"
                                font-size="13.5"
                                font-weight="800"
                                fill="{{ $labelScoreColor }}"
                                class="pointer-events-none"
                            >{{ $axis['score'] !== null ? $axis['score'] : '-' }}</text>
                        @endforeach
                    </svg>

                    @foreach ($profile['axes'] as $axisIndex => $axis)
                        @php
                            $labelScoreText = $axis['score'] !== null ? $axis['score'] : 'belum diuji';
                        @endphp
                        <button
                            type="button"
                            style="left: {{ $axis['label_x_pct'] }}%; top: {{ $axis['label_y_pct'] }}%;"
                            aria-label="Rincian nilai {{ $axis['name'] }} ({{ $axis['code'] }}): {{ $labelScoreText }}"
                            :aria-pressed="(fmActiveIndex === {{ $axisIndex }}).toString()"
                            @pointerenter="showTip({{ $axisIndex }}, 'fm')"
                            @pointerleave="scheduleHide()"
                            @focus="showTip({{ $axisIndex }}, 'fm')"
                            @blur="scheduleHide()"
                            @click="togglePin({{ $axisIndex }}, 'fm')"
                            :class="fmActiveIndex === {{ $axisIndex }} ? 'bg-lms-primary/12 ring-2 ring-lms-primary/70' : 'hover:bg-lms-primary/10 hover:ring-1 hover:ring-lms-primary/40'"
                            class="absolute size-11 -translate-x-1/2 -translate-y-1/2 rounded-xl bg-transparent transition-all duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring"
                        ></button>
                    @endforeach
                </div>

                <div class="mt-2 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs font-semibold text-muted-foreground">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-lms-primary" aria-hidden="true"></span>
                        <span>Skor Siswa</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-0.5 w-3.5 border-t-2 border-dashed border-amber-600" aria-hidden="true"></span>
                        <span>Ambang Tuntas {{ $threshold }}</span>
                    </span>
                </div>
                <p class="mt-1.5 text-center text-xs text-muted-foreground">
                    Arahkan kursor atau klik subtes untuk melihat rincian asal nilai.
                </p>
                </div>

                @if ($compact)
                    <div class="mt-2.5 w-full border-t border-border pt-2.5">
                        <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-brand-navy">Tren Akurasi Latihan</span>
                            @if (count($trendPoints) >= 2)
                                <span class="font-extrabold tabular-nums text-brand-navy">
                                    {{ $profile['trend_start'] }}% &rarr; {{ $profile['trend_end'] }}%
                                    <span class="font-normal text-muted-foreground">({{ count($trendPoints) }} sesi)</span>
                                </span>
                            @endif
                        </div>
                        @if (count($trendPoints) >= 2)
                            <svg
                                viewBox="0 0 220 52"
                                width="220"
                                height="40"
                                class="h-10 w-full"
                                role="img"
                                aria-label="Grafik tren {{ count($trendPoints) }} sesi latihan terakhir dari {{ $profile['trend_start'] }}% ke {{ $profile['trend_end'] }}%"
                            >
                                <polyline
                                    fill="none"
                                    stroke="{{ $trendStroke }}"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    points="{{ $profile['trend_polyline'] }}"
                                />
                                @foreach ($trendPoints as $pt)
                                    <circle
                                        cx="{{ $pt['x'] }}"
                                        cy="{{ $pt['y'] }}"
                                        r="3.5"
                                        fill="{{ $trendStroke }}"
                                        stroke="#ffffff"
                                        stroke-width="1.5"
                                    >
                                        <title>{{ $pt['label'] }}: {{ $pt['accuracy'] }}% ({{ $pt['skill_name'] }})</title>
                                    </circle>
                                @endforeach
                            </svg>
                        @else
                            <p class="text-xs text-muted-foreground">
                                Kerjakan minimal 2 sesi latihan untuk menampilkan grafik tren.
                            </p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Desain 2: Overlay Rincian Lengkap Submateri (membentang penuh di atas area kartu tanpa scroll sempit) --}}
        <div
            x-show="fmDetailExpanded && !showTable"
            x-transition:enter="transition duration-150 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition duration-120 ease-in"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            style="display: none"
            role="region"
            aria-label="Rincian lengkap submateri"
            class="absolute inset-0 z-30 flex flex-col bg-white p-4 sm:p-5"
        >
            <template x-if="fmActiveAxis">
                <div class="flex min-h-0 flex-1 flex-col gap-3">
                    <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <button
                                type="button"
                                @click="closeFmDetail()"
                                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl border border-border bg-brand-off-white px-3.5 text-xs font-extrabold text-brand-navy transition-colors hover:border-lms-primary hover:text-lms-primary-strong"
                            >
                                <span aria-hidden="true">&larr;</span>
                                <span>Kembali ke Ringkasan</span>
                            </button>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-lms-primary-strong">
                                    Rincian Lengkap Submateri &middot; <span x-text="fmActiveAxis.code"></span>
                                </p>
                                <h3 class="truncate text-sm font-extrabold text-brand-navy sm:text-base" x-text="fmActiveAxis.name"></h3>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <span
                                class="rounded-full border px-2.5 py-1 text-xs font-bold"
                                :class="statusBadgeClass(fmActiveAxis.status_key)"
                                x-text="fmActiveAxis.status_label"
                            ></span>
                            <template x-if="fmActiveAxis.change_label">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold"
                                    :class="changeToneClass(fmActiveAxis.change_direction)"
                                    :title="fmActiveAxis.change_detail"
                                    x-text="fmActiveAxis.change_label"
                                ></span>
                            </template>
                            <span
                                class="min-w-10 rounded-lg px-3 py-1 text-center text-base font-black tabular-nums"
                                :class="scoreSolidClass(fmActiveAxis.score)"
                                x-text="fmActiveAxis.score !== null ? fmActiveAxis.score : '-'"
                            ></span>
                        </div>
                    </div>

                    <p class="shrink-0 text-xs text-brand-navy" x-text="fmActiveAxis.summary_text"></p>

                    <div class="min-h-0 flex-1 overflow-y-auto pr-0.5">
                        <template x-if="fmActiveAxis.skills.length > 0">
                            <ul class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                <template x-for="sub in fmActiveAxis.skills" :key="sub.code">
                                    <li class="rounded-xl border border-border bg-brand-off-white px-3 py-2.5 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="truncate font-bold text-brand-navy" :title="sub.name" x-text="sub.name"></span>
                                            <span
                                                class="shrink-0 rounded-md px-2 py-0.5 text-xs font-black tabular-nums"
                                                :class="scoreSolidClass(sub.score)"
                                                x-text="sub.score + '%'"
                                            ></span>
                                        </div>
                                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div
                                                class="h-full rounded-full transition-all duration-300 ease-out"
                                                :class="scoreBarClass(sub.score)"
                                                :style="'width: ' + Math.min(100, Math.max(0, sub.score)) + '%'"
                                            ></div>
                                        </div>
                                        <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                            <span class="shrink-0 tabular-nums" x-text="sub.correct_attempts + '/' + sub.total_attempts + ' benar'"></span>
                                            <span
                                                class="truncate font-semibold"
                                                :class="sub.change_direction === 'up' ? 'text-[#047857]' : (sub.change_direction === 'down' ? 'text-[#b91c1c]' : 'text-muted-foreground')"
                                                x-text="sub.change_label"
                                            ></span>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </template>

                        <template x-if="fmActiveAxis.skills.length === 0">
                            <div class="flex h-44 items-center justify-center rounded-xl border border-dashed border-border bg-brand-off-white px-4 text-xs text-muted-foreground">
                                Belum ada submateri yang dikerjakan pada subtes ini.
                            </div>
                        </template>
                    </div>

                    <p class="shrink-0 border-t border-border pt-2.5 text-xs text-muted-foreground" x-text="fmActiveAxis.untested_note"></p>
                </div>
            </template>
        </div>

        {{-- Accessible Table Fallback --}}
        <div x-show="showTable" style="display: none" class="min-w-0 w-full overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-border text-muted-foreground">
                        <th scope="col" class="py-2 pr-2 font-bold">Kode</th>
                        <th scope="col" class="py-2 pr-2 font-bold">Kelompok</th>
                        <th scope="col" class="py-2 pr-2 font-bold">Materi UTBK</th>
                        <th scope="col" class="py-2 pr-2 font-bold">Skor</th>
                        <th scope="col" class="py-2 pr-2 font-bold">Perubahan</th>
                        <th scope="col" class="py-2 font-bold">Asal Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/70">
                    @foreach ($profile['axes'] as $axis)
                        @php
                            $d = (int) $axis['delta'];
                            $breakdownSummary = $axis['assessed_count'] > 0
                                ? collect($axis['skills_breakdown'])->map(static fn (array $s): string => $s['name'].' ('.$s['score'].'%)')->join(', ')
                                : 'Belum ada submateri dikerjakan';
                        @endphp
                        <tr>
                            <td class="py-2 pr-2 font-extrabold text-brand-navy">{{ $axis['code'] }}</td>
                            <td class="py-2 pr-2 font-semibold text-muted-foreground">{{ $axis['group_code'] }}</td>
                            <td class="py-2 pr-2 font-semibold text-brand-navy">{{ $axis['name'] }}</td>
                            <td class="py-2 pr-2 font-extrabold tabular-nums text-brand-navy">
                                {{ $axis['score'] !== null ? $axis['score'] : 'Belum' }}
                            </td>
                            <td class="py-2 pr-2 font-bold tabular-nums {{ $d > 0 ? 'text-[#047857]' : ($d < 0 ? 'text-[#b91c1c]' : 'text-muted-foreground') }}">
                                {{ $axis['change_label'] ?? '-' }}
                            </td>
                            <td class="py-2 text-muted-foreground">
                                <span class="font-semibold text-brand-navy">{{ $axis['assessed_count'] }}/{{ $axis['skill_count'] }}</span> diuji &middot; {{ $breakdownSummary }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
