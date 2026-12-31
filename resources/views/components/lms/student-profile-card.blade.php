@props([
    'profile',
    'showPracticeCta' => true,
    'compact' => false,
])

@php
    $ovr = $profile['ovr'];
    $ovrDelta = (int) $profile['ovr_delta'];
    $ovrStatus = $profile['ovr_status'];
    $deltaText = $ovr === null
        ? 'Baru'
        : ($ovrDelta > 0 ? '+'.$ovrDelta : ($ovrDelta < 0 ? (string) $ovrDelta : 'Tetap'));
    $deltaTitle = $ovr === null
        ? 'Belum ada riwayat latihan'
        : ($ovrDelta > 0
            ? 'Naik '.$ovrDelta.' poin dibanding latihan sebelumnya'
            : ($ovrDelta < 0 ? 'Turun '.abs($ovrDelta).' poin dibanding latihan sebelumnya' : 'Tetap dibanding latihan sebelumnya'));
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
    $tipId = 'radar-hover-panel-pes-'.$profile['student']->id;

    $cardModes = $profile['card_modes'] ?? [
        'enable_pes' => false,
        'enable_fm' => true,
        'default_mode' => 'fm_scout',
        'can_switch' => false,
    ];
    $enablePes = (bool) ($cardModes['enable_pes'] ?? false);
    $enableFm = (bool) ($cardModes['enable_fm'] ?? true);
    $defaultMode = (string) ($cardModes['default_mode'] ?? 'fm_scout');
    $canSwitch = (bool) ($cardModes['can_switch'] ?? ($enablePes && $enableFm));
    $initialFocusIdx = (int) ($profile['initial_focus_axis_index'] ?? 0);

    $axesClientPayload = collect($profile['axes'])->map(static fn (array $axis): array => [
        'code' => $axis['code'],
        'name' => $axis['name'],
        'group_code' => $axis['group_code'] ?? 'TPS',
        'score' => $axis['score'],
        'status_key' => $axis['status_key'],
        'status_label' => $axis['status_label'],
        'assessed_count' => $axis['assessed_count'],
        'skill_count' => $axis['skill_count'],
        'summary_text' => $axis['summary_text'],
        'change_label' => $axis['change_label'],
        'change_direction' => $axis['change_direction'],
        'change_detail' => $axis['change_detail'],
        'untested_note' => $axis['untested_note'],
        'tooltip_placement' => $axis['tooltip_placement'],
        'skills' => $axis['skills_breakdown'],
    ])->values()->all();
@endphp

<section
    wire:key="student-profile-card-{{ $profile['student']->id }}-{{ $profile['profile_revision'] ?? 'v0' }}"
    x-data="{
        cardMode: @js($defaultMode),
        showTable: false,
        fmDetailExpanded: false,
        threshold: {{ $threshold }},
        axes: @js($axesClientPayload),
        initialFocusIndex: {{ $initialFocusIdx }},
        hoveredIndex: null,
        pinnedIndex: null,
        triggerSource: 'radar',
        hideTimer: null,
        get activeIndex() {
            return this.hoveredIndex !== null ? this.hoveredIndex : this.pinnedIndex;
        },
        get activeAxis() {
            return this.activeIndex !== null ? this.axes[this.activeIndex] : null;
        },
        get fmActiveIndex() {
            if (this.hoveredIndex !== null) return this.hoveredIndex;
            if (this.pinnedIndex !== null) return this.pinnedIndex;
            return this.axes.length > 0 ? this.initialFocusIndex : null;
        },
        get fmActiveAxis() {
            return this.fmActiveIndex !== null ? this.axes[this.fmActiveIndex] : null;
        },
        switchCardMode(mode) {
            this.cardMode = mode;
            this.showTable = false;
            this.fmDetailExpanded = false;
            this.closeTip();
        },
        openFmDetail() {
            this.fmDetailExpanded = true;
            this.showTable = false;
        },
        closeFmDetail() {
            this.fmDetailExpanded = false;
        },
        showTip(index, source = 'radar') {
            if (this.hideTimer) {
                clearTimeout(this.hideTimer);
                this.hideTimer = null;
            }
            this.triggerSource = source;
            this.hoveredIndex = index;
        },
        scheduleHide() {
            if (this.hideTimer) {
                clearTimeout(this.hideTimer);
            }
            this.hideTimer = setTimeout(() => {
                this.hoveredIndex = null;
                this.hideTimer = null;
            }, 220);
        },
        keepTipOpen() {
            if (this.hideTimer) {
                clearTimeout(this.hideTimer);
                this.hideTimer = null;
            }
        },
        togglePin(index, source = 'radar') {
            this.triggerSource = source;
            if (this.pinnedIndex === index) {
                this.pinnedIndex = null;
                this.hoveredIndex = null;
            } else {
                this.pinnedIndex = index;
                this.hoveredIndex = index;
            }
        },
        closeTip() {
            if (this.hideTimer) {
                clearTimeout(this.hideTimer);
                this.hideTimer = null;
            }
            this.hoveredIndex = null;
            this.pinnedIndex = null;
        },
        toggleView() {
            this.showTable = !this.showTable;
            this.fmDetailExpanded = false;
            if (this.showTable) {
                this.closeTip();
            }
        },
        panelPositionClass() {
            if (this.triggerSource === 'chip') {
                return 'md:left-1/2 md:-translate-x-1/2 md:top-1/2 md:-translate-y-1/2';
            }
            const p = this.activeAxis?.tooltip_placement ?? 'top';
            if (p === 'right' || p === 'bottom-right') {
                return 'md:right-[112px] md:top-1/2 md:-translate-y-1/2';
            }
            if (p === 'left' || p === 'bottom-left') {
                return 'md:left-[112px] md:top-1/2 md:-translate-y-1/2';
            }
            return 'md:left-1/2 md:-translate-x-1/2 md:top-[64px]';
        },
        statusBadgeClass(key) {
            if (key === 'mastered') return 'bg-lms-primary-soft text-lms-primary-strong border-lms-primary/30';
            if (key === 'developing') return 'bg-lms-secondary-soft text-brand-navy border-amber-400/70';
            if (key === 'needs_attention') return 'bg-priority-bg text-priority-text border-priority-text/30';
            return 'bg-muted text-muted-foreground border-border';
        },
        scoreSolidClass(score) {
            if (score === null || score === undefined) return 'bg-slate-600 text-white';
            if (score >= 85) return 'bg-[#047857] text-white';
            if (score >= this.threshold) return 'bg-[#4d7c0f] text-white';
            if (score >= 55) return 'bg-[#a16207] text-white';
            if (score >= 40) return 'bg-[#c2410c] text-white';
            return 'bg-[#b91c1c] text-white';
        },
        scoreTextClass(score) {
            if (score === null || score === undefined) return 'text-slate-600';
            if (score >= 85) return 'text-[#047857]';
            if (score >= this.threshold) return 'text-[#4d7c0f]';
            if (score >= 55) return 'text-[#a16207]';
            if (score >= 40) return 'text-[#c2410c]';
            return 'text-[#b91c1c]';
        },
        scoreBarClass(score) {
            if (score === null || score === undefined) return 'bg-slate-300';
            if (score >= 85) return 'bg-emerald-600';
            if (score >= this.threshold) return 'bg-lime-600';
            if (score >= 55) return 'bg-amber-600';
            if (score >= 40) return 'bg-orange-600';
            return 'bg-red-600';
        },
        changeToneClass(dir) {
            if (dir === 'up') return 'text-lms-primary-strong bg-lms-primary-soft';
            if (dir === 'down') return 'text-priority-text bg-priority-bg';
            return 'text-muted-foreground bg-muted';
        },
    }"
    @keydown.escape="if (fmDetailExpanded) { $event.preventDefault(); $event.stopPropagation(); closeFmDetail(); } else if (activeIndex !== null) { $event.preventDefault(); $event.stopPropagation(); closeTip(); }"
    aria-label="Kartu profil kompetensi {{ $profile['student']->name }}"
    class="min-w-0 space-y-3"
>
    {{-- Mode Switcher (hanya muncul bila Admin mengaktifkan kedua mode A & D) --}}
    @if ($canSwitch)
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-semibold text-muted-foreground">
                Mode Tampilan Kartu Profil
            </p>
            <div
                role="tablist"
                aria-label="Pilih gaya tampilan kartu profil"
                class="inline-flex rounded-xl border border-border bg-white p-1 shadow-xs"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(cardMode === 'fm_scout').toString()"
                    @click="switchCardMode('fm_scout')"
                    :class="cardMode === 'fm_scout' ? 'bg-[#062e36] text-lms-secondary shadow-xs' : 'text-brand-navy hover:bg-brand-off-white'"
                    class="min-h-11 rounded-lg px-3.5 text-xs font-extrabold transition-colors duration-150"
                >
                    Gaya Scout FM
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(cardMode === 'pes_modern').toString()"
                    @click="switchCardMode('pes_modern')"
                    :class="cardMode === 'pes_modern' ? 'bg-[#062e36] text-lms-secondary shadow-xs' : 'text-brand-navy hover:bg-brand-off-white'"
                    class="min-h-11 rounded-lg px-3.5 text-xs font-extrabold transition-colors duration-150"
                >
                    Gaya PES Modern
                </button>
            </div>
        </div>
    @endif

    {{-- MODE D: Football Manager Tactical Scout (dengan tipografi Mode A) --}}
    @if ($enableFm)
        <div
            x-show="cardMode === 'fm_scout'"
            @if ($defaultMode !== 'fm_scout') style="display: none" @endif
        >
            <x-lms.profile-card-fm :profile="$profile" :show-practice-cta="$showPracticeCta" :compact="$compact" />
        </div>
    @endif

    {{-- MODE A: eFootball / PES Modern Split --}}
    @if ($enablePes)
        <div
            x-show="cardMode === 'pes_modern'"
            @if ($defaultMode !== 'pes_modern') style="display: none" @endif
            class="grid min-w-0 items-stretch gap-5 lg:grid-cols-[310px_1fr]"
        >
            {{-- Left: eFootball/PES-inspired Vertical Konstanta Pro Card --}}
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
                            <span
                                title="{{ $deltaTitle }}"
                                class="rounded-full border px-2 py-0.5 text-xs font-extrabold tabular-nums {{ $deltaTone }}"
                            >
                                {{ $deltaText }}
                            </span>
                        </div>
                        <span class="mt-2 inline-flex items-center rounded-lg bg-lms-secondary px-2.5 py-0.5 text-xs font-extrabold text-brand-navy">
                            {{ $tierLabel }}
                        </span>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        @php $pesAvatar = $profile['avatar'] ?? ['has_photo' => false, 'url' => null, 'pos_y' => 20]; @endphp
                        @if (($pesAvatar['has_photo'] ?? false) && ! empty($pesAvatar['url']))
                            <div class="size-14 overflow-hidden rounded-2xl border-2 border-lms-secondary shadow-sm" style="background-color:#06242b;">
                                <img
                                    src="{{ $pesAvatar['url'] }}"
                                    alt="Foto profil {{ $profile['student']->name }}"
                                    width="56"
                                    height="56"
                                    class="h-full w-full object-cover"
                                    style="object-position: 50% {{ (int) ($pesAvatar['pos_y'] ?? 20) }}%;"
                                >
                            </div>
                        @else
                            <div class="flex size-14 items-center justify-center rounded-2xl border-2 border-lms-secondary bg-white text-lg font-black text-brand-navy shadow-sm">
                                {{ $profile['initials'] }}
                            </div>
                        @endif
                        <span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-bold text-white">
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
                        <span class="tabular-nums">{{ $profile['assessed_skills'] }}/{{ $profile['total_skills'] }}</span> diuji &middot;
                        <span class="tabular-nums">{{ $profile['mastered_skills'] }}</span> tuntas
                    </p>
                </div>

                {{-- 7-Subtest PES-Style Stat Bars (synced with radar hover panel) --}}
                <x-lms.profile-stat-bars :profile="$profile" />
            </div>

            {{-- Right: 7-Subtest Radar Chart + Dedicated Floating Hover Panel + Table Toggle + Static Focus Box --}}
            <div class="relative flex min-w-0 flex-col justify-between gap-4 rounded-[24px] border border-border bg-white p-5 shadow-soft">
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
                        <button
                            type="button"
                            @click="toggleView()"
                            :aria-pressed="showTable.toString()"
                            x-text="showTable ? 'Lihat sebagai Radar' : 'Lihat sebagai Tabel'"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-border bg-brand-off-white px-3 text-xs font-bold text-brand-navy transition-colors duration-150 hover:border-lms-primary hover:text-lms-primary-strong"
                        >Lihat sebagai Tabel</button>
                    </div>
                </div>

                <div
                    class="grid min-w-0 items-center gap-4"
                    :class="showTable ? 'grid-cols-1' : 'md:grid-cols-[1fr_230px]'"
                >
                    {{-- Inline Blade SVG 7-Axis Radar Chart + Dedicated Floating Hover Panel --}}
                    <div x-show="!showTable" class="flex min-w-0 flex-col items-center justify-center">
                        <div class="relative mx-auto w-full max-w-[356px]">
                            <div class="relative aspect-square w-full">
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
                                            :stroke="activeIndex === {{ $axisIndex }} ? '#007f87' : '#e2e8f0'"
                                            :stroke-width="activeIndex === {{ $axisIndex }} ? '2.2' : '1.1'"
                                        />
                                    @endforeach

                                    @if ($profile['has_radar_data'])
                                        <polygon
                                            points="{{ $profile['data_polygon_points'] }}"
                                            fill="rgba(0, 127, 135, 0.20)"
                                            stroke="#007f87"
                                            stroke-width="2.8"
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
                                                @pointerenter="showTip({{ $axisIndex }})"
                                                @pointerleave="scheduleHide()"
                                            >
                                                <circle cx="{{ $axis['x'] }}" cy="{{ $axis['y'] }}" r="16" fill="transparent" />
                                                <circle
                                                    cx="{{ $axis['x'] }}"
                                                    cy="{{ $axis['y'] }}"
                                                    r="12"
                                                    fill="{{ $dotColor }}"
                                                    class="transition-opacity duration-200 ease-out"
                                                    :fill-opacity="activeIndex === {{ $axisIndex }} ? '0.26' : '0'"
                                                />
                                                <circle
                                                    cx="{{ $axis['x'] }}"
                                                    cy="{{ $axis['y'] }}"
                                                    r="5.5"
                                                    fill="{{ $dotColor }}"
                                                    stroke="#ffffff"
                                                    stroke-width="2"
                                                    class="transition-all duration-200 ease-out"
                                                    :r="activeIndex === {{ $axisIndex }} ? '7.5' : '5.5'"
                                                />
                                            </g>
                                        @endforeach
                                    @else
                                        <text x="180" y="185" text-anchor="middle" font-size="14" font-weight="700" fill="#5f7282">
                                            Belum ada riwayat latihan
                                        </text>
                                    @endif

                                    @foreach ($profile['axes'] as $axis)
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

                                {{-- Accessible native <button> triggers centered cleanly on each SVG subtest label --}}
                                @foreach ($profile['axes'] as $axisIndex => $axis)
                                    @php
                                        $labelScoreText = $axis['score'] !== null ? $axis['score'] : 'belum diuji';
                                    @endphp
                                    <button
                                        type="button"
                                        style="left: {{ $axis['label_x_pct'] }}%; top: {{ $axis['label_y_pct'] }}%;"
                                        aria-label="Rincian nilai {{ $axis['name'] }} ({{ $axis['code'] }}): {{ $labelScoreText }}"
                                        :aria-expanded="(activeIndex === {{ $axisIndex }}).toString()"
                                        aria-controls="{{ $tipId }}"
                                        @pointerenter="showTip({{ $axisIndex }})"
                                        @pointerleave="scheduleHide()"
                                        @focus="showTip({{ $axisIndex }})"
                                        @blur="scheduleHide()"
                                        @click="togglePin({{ $axisIndex }})"
                                        :class="activeIndex === {{ $axisIndex }} ? 'bg-lms-primary/12 ring-2 ring-lms-primary/70 shadow-xs' : 'hover:bg-lms-primary/10 hover:ring-1 hover:ring-lms-primary/40'"
                                        class="absolute size-11 -translate-x-1/2 -translate-y-1/2 rounded-xl bg-transparent transition-all duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring"
                                    ></button>
                                @endforeach
                            </div>

                            {{-- Dedicated Floating Hover Panel --}}
                            <div
                                id="{{ $tipId }}"
                                role="tooltip"
                                x-show="activeAxis !== null"
                                x-transition:enter="transition duration-200 ease-out"
                                x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition duration-150 ease-in"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                style="display: none"
                                @pointerenter="keepTipOpen()"
                                @pointerleave="scheduleHide()"
                                :class="panelPositionClass()"
                                class="z-40 mt-3 w-full rounded-2xl border border-lms-primary/35 bg-white p-3.5 text-left text-xs shadow-lift md:absolute md:mt-0 md:w-[292px]"
                            >
                                <template x-if="activeAxis">
                                    <div class="space-y-2.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="text-xs font-extrabold text-lms-primary-strong" x-text="activeAxis.code"></p>
                                                <p class="text-sm font-extrabold leading-snug text-brand-navy" x-text="activeAxis.name"></p>
                                            </div>
                                            <button
                                                type="button"
                                                x-show="pinnedIndex !== null"
                                                style="display: none"
                                                @click="closeTip()"
                                                aria-label="Tutup panel rincian nilai"
                                                class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-brand-off-white text-brand-navy transition-colors hover:border-lms-primary hover:text-lms-primary-strong"
                                            >
                                                <x-lms.icon name="x" class="size-4" />
                                            </button>
                                        </div>

                                        <div class="flex flex-wrap items-center justify-between gap-2 border-y border-border/80 py-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span
                                                    class="text-2xl font-black leading-none tabular-nums text-brand-navy"
                                                    x-text="activeAxis.score !== null ? activeAxis.score : '--'"
                                                ></span>
                                                <template x-if="activeAxis.change_label">
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-bold"
                                                        :class="changeToneClass(activeAxis.change_direction)"
                                                        :title="activeAxis.change_detail"
                                                    >
                                                        <span aria-hidden="true" x-text="activeAxis.change_direction === 'up' ? '↑' : (activeAxis.change_direction === 'down' ? '↓' : '•')"></span>
                                                        <span x-text="activeAxis.change_label"></span>
                                                    </span>
                                                </template>
                                            </div>
                                            <span
                                                class="rounded-full border px-2 py-0.5 text-xs font-bold"
                                                :class="statusBadgeClass(activeAxis.status_key)"
                                                x-text="activeAxis.status_label"
                                            ></span>
                                        </div>

                                        <p class="text-xs leading-snug text-brand-navy" x-text="activeAxis.summary_text"></p>

                                        <template x-if="activeAxis.skills.length > 0">
                                            <ul class="max-h-36 space-y-1.5 overflow-y-auto pr-0.5">
                                                <template x-for="sub in activeAxis.skills" :key="sub.code">
                                                    <li class="rounded-xl bg-brand-off-white px-2.5 py-1.5">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <span class="truncate font-bold text-brand-navy" :title="sub.name" x-text="sub.name"></span>
                                                            <span class="shrink-0 font-black tabular-nums text-brand-navy" x-text="sub.score + '%'"></span>
                                                        </div>
                                                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-border/80">
                                                            <div
                                                                class="h-full rounded-full transition-all duration-300 ease-out"
                                                                :class="scoreBarClass(sub.score)"
                                                                :style="'width: ' + Math.min(100, Math.max(0, sub.score)) + '%'"
                                                            ></div>
                                                        </div>
                                                        <div class="mt-1 flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                                            <span x-text="sub.correct_attempts + '/' + sub.total_attempts + ' benar'"></span>
                                                            <span
                                                                class="font-semibold"
                                                                :class="sub.change_direction === 'up' ? 'text-[#047857]' : (sub.change_direction === 'down' ? 'text-[#b91c1c]' : 'text-muted-foreground')"
                                                                x-text="sub.change_label"
                                                            ></span>
                                                        </div>
                                                    </li>
                                                </template>
                                            </ul>
                                        </template>

                                        <p class="border-t border-border/80 pt-2 text-xs leading-snug text-muted-foreground" x-text="activeAxis.untested_note"></p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="mt-1 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs font-semibold text-muted-foreground">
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

                    {{-- Accessible Table Fallback --}}
                    <div x-show="showTable" style="display: none" class="min-w-0 w-full overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-border text-muted-foreground">
                                    <th scope="col" class="py-2 pr-2 font-bold">Kode</th>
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

                    {{-- Right Column: Actionable Focus Priority Box --}}
                    <div x-show="!showTable" class="space-y-3 rounded-2xl border border-border bg-brand-off-white p-4">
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
        </div>
    @endif
</section>
