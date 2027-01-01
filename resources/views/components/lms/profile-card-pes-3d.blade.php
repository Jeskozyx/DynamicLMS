{{-- Kartu Profil Statistik 3D: PES 2021 Broadcast Stage (Konstanta Education). --}}
@props([
    'profile',
])

@php
    $student = $profile['student'];
    $ovr = $profile['ovr'];
    $ovrDelta = (int) $profile['ovr_delta'];
    $ovrStatus = $profile['ovr_status'];
    $threshold = (int) $profile['mastered_threshold'];
    $tierLabel = $ovrStatus ? $ovrStatus->label() : 'Belum Diuji';
    $deltaText = $ovr === null
        ? 'Belum ada latihan'
        : ($ovrDelta > 0
            ? 'Naik '.$ovrDelta.' poin'
            : ($ovrDelta < 0 ? 'Turun '.abs($ovrDelta).' poin' : 'Tetap'));

    $avatar = $profile['avatar'] ?? [
        'has_photo' => false,
        'url' => null,
        'frame_style' => 'framed',
        'zoom' => 100,
        'pos_y' => 20,
    ];
    $hasPhoto = (bool) ($avatar['has_photo'] ?? false) && ! empty($avatar['url']);
    $isCutout = ($avatar['frame_style'] ?? 'framed') === 'cutout';
    $avatarZoom = max(100, min(160, (int) ($avatar['zoom'] ?? 100)));
    $avatarPosY = max(0, min(100, (int) ($avatar['pos_y'] ?? 20)));
    $avatarScaleCss = number_format($avatarZoom / 100, 2, '.', '');

    if ($ovr === null) {
        $ovrPlaqueStyle = 'background-color:#cbd5e1;color:#0f2438;';
    } elseif ($ovr >= 85) {
        $ovrPlaqueStyle = 'background-color:#6ee7b7;color:#022c22;';
    } elseif ($ovr >= $threshold) {
        $ovrPlaqueStyle = 'background-color:#bef264;color:#0f2438;';
    } elseif ($ovr >= 55) {
        $ovrPlaqueStyle = 'background-color:#fde047;color:#422006;';
    } elseif ($ovr >= 40) {
        $ovrPlaqueStyle = 'background-color:#fdba74;color:#431407;';
    } else {
        $ovrPlaqueStyle = 'background-color:#fca5a5;color:#450a0a;';
    }

    $scoreBoxStyle = static function (?int $score) use ($threshold): string {
        if ($score === null) {
            return 'background-color:#475569;color:#ffffff;';
        }
        if ($score >= 85) {
            return 'background-color:#047857;color:#ffffff;';
        }
        if ($score >= $threshold) {
            return 'background-color:#4d7c0f;color:#ffffff;';
        }
        if ($score >= 55) {
            return 'background-color:#a16207;color:#ffffff;';
        }
        if ($score >= 40) {
            return 'background-color:#c2410c;color:#ffffff;';
        }

        return 'background-color:#b91c1c;color:#ffffff;';
    };

    $tpsAxes = collect($profile['axes'])->filter(static fn (array $a): bool => ($a['group_code'] ?? 'TPS') === 'TPS')->values();
    $litAxes = collect($profile['axes'])->filter(static fn (array $a): bool => ($a['group_code'] ?? 'TPS') !== 'TPS')->values();
    $trendPoints = $profile['trend_points'] ?? [];
    $trendStroke = ($profile['trend_is_up'] ?? true) ? '#6ee7b7' : '#fca5a5';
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
        'skills' => $axis['skills_breakdown'],
    ])->values()->all();
@endphp

@once
<style>
    .lms-pes3d-root {
        position: relative;
        border-radius: 24px;
        border: 1px solid #0b4c57;
        color: #ffffff;
        background:
            linear-gradient(128deg, rgba(0, 127, 135, 0.34) 0%, rgba(0, 127, 135, 0.04) 44%, transparent 45%),
            linear-gradient(155deg, #06242b 0%, #093a44 52%, #0b4c57 100%);
        box-shadow: 0 20px 44px -16px rgba(6, 36, 43, 0.38);
    }
    .lms-pes3d-root :focus-visible {
        outline: 2px solid #ffd147;
        outline-offset: 2px;
    }
    .lms-pes3d-root button {
        cursor: pointer;
    }
    .lms-pes3d-mobile-only {
        display: block;
    }
    .lms-pes3d-mobile-flex {
        display: flex;
    }
    @media (max-width: 1023.98px) {
        .lms-pes3d-desktop-only,
        .lms-pes3d-mobile-hidden {
            display: none !important;
        }
    }
    @media (min-width: 1024px) {
        .lms-pes3d-mobile-only,
        .lms-pes3d-mobile-flex {
            display: none !important;
        }
        .lms-pes3d-desktop-only {
            display: flex;
        }
    }
    .lms-pes3d-mini-hero-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 118px;
        gap: 0.75rem;
        align-items: stretch;
    }
    @media (min-width: 640px) {
        .lms-pes3d-mini-hero-grid {
            grid-template-columns: minmax(0, 1fr) 172px;
            gap: 1.25rem;
        }
    }
    .lms-pes3d-mini-stage {
        position: relative;
        perspective: 720px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        min-height: 146px;
        border-radius: 16px;
        border: 1px solid rgba(255, 209, 71, 0.48);
        padding: 0.5rem 0.375rem 0.375rem;
        overflow: hidden;
        background: radial-gradient(circle at 50% 24%, rgba(0, 180, 190, 0.3), rgba(6, 36, 43, 0.92) 72%);
        transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
    }
    .lms-pes3d-mini-stage:active {
        transform: scale(0.985);
    }
    @media (min-width: 640px) {
        .lms-pes3d-mini-stage {
            min-height: 176px;
            padding: 0.625rem 0.625rem 0.5rem;
        }
    }
    .lms-pes3d-mini-pedestal {
        position: absolute;
        bottom: 6px;
        left: 50%;
        width: 92px;
        max-width: 84%;
        height: 36px;
        border-radius: 9999px;
        transform: translateX(-50%) rotateX(74deg);
        border: 2px solid rgba(255, 209, 71, 0.64);
        box-shadow: 0 0 18px rgba(0, 180, 190, 0.38), inset 0 0 12px rgba(255, 209, 71, 0.22);
        pointer-events: none;
    }
    @media (min-width: 640px) {
        .lms-pes3d-mini-pedestal {
            width: 132px;
            height: 48px;
        }
    }
    .lms-pes3d-mini-cutout {
        height: 126px;
        width: auto;
        max-width: 100%;
        object-fit: contain;
        filter: drop-shadow(0 10px 14px rgba(2, 16, 22, 0.72));
    }
    @media (min-width: 640px) {
        .lms-pes3d-mini-cutout {
            height: 156px;
        }
    }
    .lms-pes3d-mini-plate {
        position: relative;
        width: 94px;
        height: 122px;
        border-radius: 12px;
        overflow: hidden;
        background-color: #06242b;
        box-shadow: 0 12px 20px -8px rgba(2, 16, 22, 0.68), 0 0 0 1.5px rgba(255, 209, 71, 0.52);
    }
    @media (min-width: 640px) {
        .lms-pes3d-mini-plate {
            width: 122px;
            height: 152px;
        }
    }
    .lms-pes3d-tabbar {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.375rem;
        border-radius: 14px;
        border: 1px solid rgba(255, 255, 255, 0.16);
        background-color: #06242b;
        padding: 0.25rem;
    }
    @media (min-width: 1024px) {
        .lms-pes3d-tabbar {
            display: none !important;
        }
    }
    .lms-pes3d-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.25rem;
        align-items: stretch;
    }
    @media (min-width: 1024px) {
        .lms-pes3d-grid {
            grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
            gap: 1.5rem;
        }
    }
    .lms-pes3d-left-inner {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.25rem;
        align-items: start;
    }
    @media (min-width: 1024px) {
        .lms-pes3d-left-inner {
            grid-template-columns: minmax(0, 5.2fr) minmax(0, 6.8fr);
            align-items: center;
        }
    }
    .lms-pes3d-stage-wrap {
        perspective: 1100px;
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .lms-pes3d-stage-card {
        position: relative;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border-radius: 18px;
        border: 1px solid rgba(255, 209, 71, 0.42);
        padding: 1rem 1.125rem;
        transform-style: preserve-3d;
        transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 260ms ease;
        will-change: transform;
    }
    .lms-pes3d-stage-bg {
        position: absolute;
        inset: 0;
        overflow: hidden;
        border-radius: 17px;
        background: rgba(6, 36, 43, 0.82);
        pointer-events: none;
        transform: translateZ(0px);
    }
    .lms-pes3d-sheen {
        position: absolute;
        inset: 0;
        pointer-events: none;
        opacity: 0;
        transition: opacity 240ms ease;
        background: radial-gradient(
            circle 280px at var(--mx, 50%) var(--my, 35%),
            rgba(255, 209, 71, 0.24),
            rgba(0, 198, 209, 0.08) 42%,
            transparent 72%
        );
    }
    .lms-pes3d-stage-card.is-active-3d .lms-pes3d-sheen {
        opacity: 1;
    }
    .lms-pes3d-z1 { transform: translateZ(16px); }
    .lms-pes3d-z2 { transform: translateZ(34px); }
    .lms-pes3d-z3 { transform: translateZ(52px); }
    .lms-pes3d-pedestal {
        position: absolute;
        bottom: 6px;
        width: 224px;
        max-width: 85%;
        height: 88px;
        border-radius: 9999px;
        transform: translateZ(14px) rotateX(74deg);
        border: 2px solid rgba(255, 209, 71, 0.58);
        box-shadow: 0 0 28px rgba(0, 180, 190, 0.34), inset 0 0 18px rgba(255, 209, 71, 0.2);
        pointer-events: none;
    }
    .lms-pes3d-plate {
        position: relative;
        width: 208px;
        height: 268px;
        border-radius: 16px;
        overflow: hidden;
        background-color: #06242b;
        box-shadow: 0 18px 30px -10px rgba(2, 16, 22, 0.68), 0 0 0 1.5px rgba(255, 209, 71, 0.5);
    }
    .lms-pes3d-cutout-img {
        height: 292px;
        width: auto;
        max-width: 100%;
        object-fit: contain;
        filter: drop-shadow(0 18px 20px rgba(2, 16, 22, 0.74));
    }
    .lms-pes3d-axis-btn {
        display: flex;
        min-height: 44px;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.14);
        background-color: rgba(255, 255, 255, 0.06);
        padding: 0.375rem 0.625rem;
        color: #d4eceb;
        text-align: left;
        transition: background-color 150ms ease, border-color 150ms ease;
    }
    .lms-pes3d-axis-btn:hover {
        background-color: rgba(255, 255, 255, 0.12);
    }
    .lms-pes3d-axis-btn.is-selected {
        border-color: #ffd147;
        background-color: #0b4c57;
        color: #ffffff;
    }
    .lms-pes3d-tray {
        display: flex;
        min-height: 172px;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.625rem;
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.16);
        background-color: #06242b;
        padding: 0.875rem 1rem;
    }
    .lms-pes3d-chip-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.5rem;
    }
    @media (min-width: 640px) {
        .lms-pes3d-chip-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .lms-pes3d-chip-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .lms-pes3d-chip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.14);
        background-color: #0b4c57;
        padding: 0.375rem 0.625rem;
        font-size: 0.75rem;
        color: #ffffff;
    }
    .lms-pes3d-overlay {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        background-color: rgba(6, 36, 43, 0.64);
    }
    .lms-pes3d-sheet-inner {
        display: flex;
        max-height: 84dvh;
        width: 100%;
        flex-direction: column;
        gap: 0.75rem;
        border-radius: 22px 22px 0 0;
        background-color: #ffffff;
        color: #0f2438;
        padding: 0.75rem 1rem 1.25rem;
        box-shadow: 0 -16px 38px rgba(6, 36, 43, 0.38);
    }
    @media (min-width: 1024px) {
        .lms-pes3d-overlay {
            position: absolute;
            inset: 0;
            z-index: 30;
            justify-content: flex-start;
            border-radius: 23px;
            background-color: #ffffff;
        }
        .lms-pes3d-sheet-inner {
            max-height: none;
            height: 100%;
            border-radius: 23px;
            padding: 1.25rem;
            box-shadow: none;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .lms-pes3d-stage-card,
        .lms-pes3d-mini-stage,
        .lms-pes3d-z1,
        .lms-pes3d-z2,
        .lms-pes3d-z3 {
            transform: none !important;
            transition: none !important;
        }
        .lms-pes3d-sheen {
            display: none !important;
        }
    }
</style>
@endonce

<section
    wire:key="profile-card-pes-3d-{{ $student->id }}-{{ $profile['profile_revision'] ?? ($hasPhoto ? md5((string) $avatar['url']) : 'no-photo') }}"
    x-data="{
        showTable: false,
        detailExpanded: false,
        mobileTab: 'subtes',
        threshold: {{ $threshold }},
        axes: @js($axesClientPayload),
        initialFocusIndex: {{ $initialFocusIdx }},
        hoveredIndex: null,
        pinnedIndex: null,
        hideTimer: null,
        stageActive: false,
        stageTransform: '',
        sheenX: '50%',
        sheenY: '35%',
        get activeIndex() {
            if (this.hoveredIndex !== null) return this.hoveredIndex;
            if (this.pinnedIndex !== null) return this.pinnedIndex;
            return this.axes.length > 0 ? this.initialFocusIndex : null;
        },
        get activeAxis() {
            return this.activeIndex !== null ? this.axes[this.activeIndex] : null;
        },
        showTip(index) {
            if (this.hideTimer) {
                clearTimeout(this.hideTimer);
                this.hideTimer = null;
            }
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
        togglePin(index) {
            if (this.pinnedIndex === index) {
                this.pinnedIndex = null;
                this.hoveredIndex = null;
            } else {
                this.pinnedIndex = index;
                this.hoveredIndex = index;
            }
        },
        handleAxisClick(index) {
            if (window.innerWidth < 1024) {
                this.pinnedIndex = index;
                this.hoveredIndex = index;
                this.openDetail();
                return;
            }
            this.togglePin(index);
        },
        setMobileTab(tab) {
            this.mobileTab = tab;
        },
        toggleTable() {
            this.showTable = !this.showTable;
            this.detailExpanded = false;
        },
        openDetail() {
            this.detailExpanded = true;
            this.showTable = false;
        },
        closeDetail() {
            this.detailExpanded = false;
        },
        handleStageMove(event) {
            if (event.pointerType === 'touch') return;
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const rect = event.currentTarget.getBoundingClientRect();
            const px = (event.clientX - rect.left) / rect.width;
            const py = (event.clientY - rect.top) / rect.height;
            const rx = ((0.5 - py) * 9).toFixed(2);
            const ry = ((px - 0.5) * 11).toFixed(2);
            this.stageActive = true;
            this.sheenX = (px * 100).toFixed(1) + '%';
            this.sheenY = (py * 100).toFixed(1) + '%';
            this.stageTransform = 'rotateX(' + rx + 'deg) rotateY(' + ry + 'deg)';
        },
        handleStageLeave() {
            this.stageActive = false;
            this.stageTransform = '';
        },
        scoreBadgeStyle(score) {
            if (score === null || score === undefined) return 'background-color:#475569;color:#ffffff;';
            if (score >= 85) return 'background-color:#047857;color:#ffffff;';
            if (score >= this.threshold) return 'background-color:#4d7c0f;color:#ffffff;';
            if (score >= 55) return 'background-color:#a16207;color:#ffffff;';
            if (score >= 40) return 'background-color:#c2410c;color:#ffffff;';
            return 'background-color:#b91c1c;color:#ffffff;';
        },
        scoreBarColor(score) {
            if (score === null || score === undefined) return '#94a3b8';
            if (score >= 85) return '#047857';
            if (score >= this.threshold) return '#4d7c0f';
            if (score >= 55) return '#a16207';
            if (score >= 40) return '#c2410c';
            return '#b91c1c';
        },
    }"
    @keydown.escape.window="if (detailExpanded) { $event.preventDefault(); $event.stopPropagation(); closeDetail(); }"
    aria-label="Kartu profil kompetensi 3D {{ $student->name }}"
    class="lms-pes3d-root min-w-0"
>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4 lg:space-y-5">
        {{-- Main Broadcast Split (Hidden when viewing accessible table) --}}
        <div x-show="!showTable" class="space-y-3.5 lg:space-y-5">
            {{-- Mobile & Tablet (< 1024px): Compact 3D Hero Above the Fold + 3-Metric Strip + Segmented Tabs --}}
            <div class="lms-pes3d-mobile-only space-y-3">
                {{-- Top Bar: Class Badge + Code + Table Toggle (1 clean row, never breaks) --}}
                <div class="flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <span
                            class="shrink-0 whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-black"
                            style="background-color:#ffd147;color:#06242b;"
                        >
                            {{ $profile['classroom_label'] }}
                        </span>
                        <span class="truncate text-xs font-semibold" style="color:#d4eceb;">
                            {{ $student->student_code ?? 'ELC' }}
                        </span>
                    </div>
                    <button
                        type="button"
                        @click="toggleTable()"
                        :aria-pressed="showTable.toString()"
                        class="inline-flex min-h-11 shrink-0 items-center rounded-xl border px-3 text-xs font-bold transition-colors"
                        style="border-color:rgba(255,209,71,0.55);background-color:rgba(6,36,43,0.88);color:#ffd147;"
                    >
                        <span>Tabel</span>
                    </button>
                </div>

                {{-- Split Hero: Full Student Name + OVR (Left) paired with Compact 3D Stage (Right) --}}
                <div class="lms-pes3d-mini-hero-grid">
                    <div class="flex min-w-0 flex-col justify-between gap-2.5">
                        <div class="min-w-0">
                            <h2 class="text-xl font-black leading-tight tracking-tight text-white break-words sm:text-2xl">
                                {{ $student->name }}
                            </h2>
                            <p class="mt-0.5 text-xs font-semibold" style="color:#d4eceb;">
                                {{ filled($profile['playstyle_label'] ?? null) ? $profile['playstyle_label'] : $tierLabel }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 rounded-2xl border px-3 py-2" style="border-color:rgba(255,209,71,0.55);background-color:rgba(6,36,43,0.88);">
                            <div class="min-w-0">
                                <p class="text-xs font-black uppercase tracking-wide" style="color:#ffd147;">OVR</p>
                                <p class="truncate text-xs font-semibold" style="color:#d4eceb;">{{ $deltaText }}</p>
                            </div>
                            <span
                                class="flex min-w-11 shrink-0 items-center justify-center rounded-xl px-2.5 py-1 text-2xl font-black leading-none tabular-nums"
                                style="{{ $ovrPlaqueStyle }}"
                            >
                                {{ $ovr !== null ? $ovr : '-' }}
                            </span>
                        </div>
                    </div>

                    <div class="lms-pes3d-mini-stage">
                        <div class="lms-pes3d-mini-pedestal" aria-hidden="true"></div>
                        <div class="relative z-10 flex w-full items-end justify-center">
                            @if ($hasPhoto)
                                @if ($isCutout)
                                    <img
                                        src="{{ $avatar['url'] }}"
                                        alt="Foto profil {{ $student->name }}"
                                        width="112"
                                        height="126"
                                        fetchpriority="high"
                                        class="lms-pes3d-mini-cutout"
                                        style="transform: scale({{ $avatarScaleCss }}); object-position: 50% {{ $avatarPosY }}%;"
                                    >
                                @else
                                    <div class="lms-pes3d-mini-plate">
                                        <img
                                            src="{{ $avatar['url'] }}"
                                            alt="Foto profil {{ $student->name }}"
                                            width="94"
                                            height="122"
                                            fetchpriority="high"
                                            class="h-full w-full object-cover"
                                            style="transform: scale({{ $avatarScaleCss }}); object-position: 50% {{ $avatarPosY }}%;"
                                        >
                                    </div>
                                @endif
                            @else
                                <svg
                                    viewBox="0 0 220 260"
                                    width="106"
                                    height="126"
                                    class="lms-pes3d-mini-cutout"
                                    role="img"
                                    aria-label="Siluet studio siswa {{ $student->name }}"
                                >
                                    <defs>
                                        <linearGradient id="pes3dSilMobBody-{{ $student->id }}" x1="0" y1="0" x2="0.8" y2="1">
                                            <stop offset="0%" stop-color="#1c7a84" />
                                            <stop offset="55%" stop-color="#0d4a54" />
                                            <stop offset="100%" stop-color="#06242b" />
                                        </linearGradient>
                                        <linearGradient id="pes3dSilMobRim-{{ $student->id }}" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#ffd147" stop-opacity="0.95" />
                                            <stop offset="100%" stop-color="#6ee7b7" stop-opacity="0.32" />
                                        </linearGradient>
                                    </defs>
                                    <circle cx="110" cy="76" r="42" fill="url(#pes3dSilMobBody-{{ $student->id }})" stroke="url(#pes3dSilMobRim-{{ $student->id }})" stroke-width="2.5" />
                                    <path d="M32 252 C34 184, 62 146, 110 146 C158 146, 186 184, 188 252 Z" fill="url(#pes3dSilMobBody-{{ $student->id }})" stroke="url(#pes3dSilMobRim-{{ $student->id }})" stroke-width="2.5" />
                                    <path d="M84 150 L110 182 L136 150" fill="none" stroke="#ffd147" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                                    <rect x="76" y="194" width="68" height="30" rx="8" fill="#06242b" stroke="#ffd147" stroke-width="1.5" />
                                    <text x="110" y="214" text-anchor="middle" fill="#ffd147" font-size="14" font-weight="800" font-family="Arial, sans-serif">{{ $profile['initials'] }}</text>
                                </svg>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Compact 3-Metric Strip --}}
                <div class="grid grid-cols-3 gap-1.5 rounded-xl border p-2 text-center" style="border-color:rgba(255,255,255,0.16);background-color:rgba(6,36,43,0.74);">
                    <div>
                        <p class="text-xs" style="color:#d4eceb;">Tuntas</p>
                        <p class="text-sm font-black tabular-nums" style="color:#bef264;">
                            {{ $profile['tuntas_axes_count'] }}/{{ count($profile['axes']) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs" style="color:#d4eceb;">Penguatan</p>
                        <p class="text-sm font-black tabular-nums" style="color:#fca5a5;">
                            {{ $profile['remedial_axes_count'] }}/{{ count($profile['axes']) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs" style="color:#d4eceb;">Submateri</p>
                        <p class="text-sm font-black tabular-nums text-white">
                            {{ $profile['assessed_skills'] }}/{{ $profile['total_skills'] }}
                        </p>
                    </div>
                </div>

                {{-- Segmented Tab Bar: Skor 7 Subtes vs Jaring & Tren --}}
                <div class="lms-pes3d-tabbar" role="tablist" aria-label="Pilih tampilan rincian nilai">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(mobileTab === 'subtes').toString()"
                        @click="setMobileTab('subtes')"
                        class="min-h-11 rounded-lg px-3 text-xs font-black"
                        :style="mobileTab === 'subtes' ? 'background-color:#ffd147;color:#06242b;' : 'background-color:transparent;color:#d4eceb;'"
                    >
                        Skor 7 Subtes
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(mobileTab === 'radar').toString()"
                        @click="setMobileTab('radar')"
                        class="min-h-11 rounded-lg px-3 text-xs font-black"
                        :style="mobileTab === 'radar' ? 'background-color:#ffd147;color:#06242b;' : 'background-color:transparent;color:#d4eceb;'"
                    >
                        Jaring &amp; Tren
                    </button>
                </div>
            </div>

            <div class="lms-pes3d-grid">
                {{-- Left 7 cols: Desktop Header + 7-Axis Radar + Tren 5 Sesi Graph + 7 Subtest Rows --}}
                <div class="flex min-w-0 flex-col justify-between gap-4">
                    {{-- Desktop Header Strip (>= 1024px): Nama Siswa + Overall Rating --}}
                    <div class="lms-pes3d-desktop-only flex-wrap items-center justify-between gap-3 border-b border-white/15 pb-3.5">
                        <div class="min-w-[14rem] flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex shrink-0 whitespace-nowrap items-center rounded-md px-2 py-0.5 text-xs font-black"
                                    style="background-color:#ffd147;color:#06242b;"
                                >
                                    {{ $profile['classroom_label'] }}
                                </span>
                                <span class="text-xs font-semibold" style="color:#d4eceb;">
                                    {{ $student->student_code ?? 'ELC' }} &middot; {{ $profile['playstyle_label'] ?? $tierLabel }}
                                </span>
                            </div>
                            <h2 class="truncate text-2xl font-black tracking-tight text-white">
                                {{ $student->name }}
                            </h2>
                        </div>

                        <div class="flex shrink-0 items-center gap-3 rounded-2xl border px-3.5 py-2" style="border-color:rgba(255,209,71,0.55);background-color:rgba(6,36,43,0.86);">
                            <div class="text-right">
                                <p class="text-xs font-black uppercase tracking-wider" style="color:#ffd147;">Overall Rating</p>
                                <p class="text-xs font-bold" style="color:#d4eceb;">
                                    {{ $tierLabel }} &middot; {{ $deltaText }}
                                </p>
                            </div>
                            <span
                                class="flex min-w-12 shrink-0 items-center justify-center rounded-xl px-3 py-1 text-3xl font-black leading-none tabular-nums"
                                style="{{ $ovrPlaqueStyle }}"
                            >
                                {{ $ovr !== null ? $ovr : '-' }}
                            </span>
                        </div>
                    </div>

                    {{-- Radar + Grafik Tren 5 Sesi (left) paired with 7 Subtest Rows (right) --}}
                    <div class="lms-pes3d-left-inner">
                        {{-- Sub-col A: Jaring Atribut 7 Subtes + Grafik Tren 5 Sesi tepat di bawah jaring --}}
                        <div
                            :class="{ 'lms-pes3d-mobile-hidden': mobileTab !== 'radar' }"
                            class="flex min-w-0 flex-col items-center"
                        >
                            <p class="mb-1 text-xs font-extrabold uppercase tracking-wide" style="color:#d4eceb;">
                                Jaring Atribut 7 Subtes
                            </p>

                            <div class="relative mx-auto aspect-square w-full max-w-[276px]">
                                <svg
                                    viewBox="0 0 360 360"
                                    width="360"
                                    height="360"
                                    role="img"
                                    aria-label="Radar Chart 7 Subtes UTBK-SNBT untuk {{ $student->name }}"
                                    class="block h-full w-full"
                                >
                                    @foreach ($profile['radar_rings'] as $ring)
                                        <polygon
                                            points="{{ $ring['points'] }}"
                                            fill="none"
                                            stroke="{{ $ring['is_target'] ? '#ffd147' : 'rgba(212,236,235,0.24)' }}"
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
                                            stroke="rgba(212,236,235,0.24)"
                                            stroke-width="1.1"
                                            :stroke="activeIndex === {{ $axisIndex }} ? '#ffd147' : 'rgba(212,236,235,0.24)'"
                                            :stroke-width="activeIndex === {{ $axisIndex }} ? '2.2' : '1.1'"
                                        />
                                    @endforeach

                                    @if ($profile['has_radar_data'])
                                        <polygon
                                            points="{{ $profile['data_polygon_points'] }}"
                                            fill="rgba(110, 231, 183, 0.24)"
                                            stroke="#6ee7b7"
                                            stroke-width="2.6"
                                            stroke-linejoin="round"
                                        />

                                        @foreach ($profile['axes'] as $axisIndex => $axis)
                                            @php
                                                $axScore = $axis['score'];
                                                $dotFill = $axScore === null
                                                    ? '#cbd5e1'
                                                    : ($axScore >= 85
                                                        ? '#6ee7b7'
                                                        : ($axScore >= $threshold
                                                            ? '#bef264'
                                                            : ($axScore >= 55
                                                                ? '#fde047'
                                                                : ($axScore >= 40 ? '#fdba74' : '#fca5a5'))));
                                            @endphp
                                            <g
                                                class="cursor-pointer"
                                                @pointerenter="showTip({{ $axisIndex }})"
                                                @pointerleave="scheduleHide()"
                                                @click="handleAxisClick({{ $axisIndex }})"
                                            >
                                                <circle cx="{{ $axis['x'] }}" cy="{{ $axis['y'] }}" r="16" fill="transparent" />
                                                <circle
                                                    cx="{{ $axis['x'] }}"
                                                    cy="{{ $axis['y'] }}"
                                                    r="5.5"
                                                    fill="{{ $dotFill }}"
                                                    stroke="#06242b"
                                                    stroke-width="2"
                                                    :fill="activeIndex === {{ $axisIndex }} ? '#ffd147' : '{{ $dotFill }}'"
                                                    :r="activeIndex === {{ $axisIndex }} ? '7.5' : '5.5'"
                                                />
                                            </g>
                                        @endforeach
                                    @else
                                        <text x="180" y="185" text-anchor="middle" font-size="14" font-weight="700" fill="#d4eceb">
                                            Belum ada riwayat latihan
                                        </text>
                                    @endif

                                    @foreach ($profile['axes'] as $axis)
                                        <text
                                            x="{{ $axis['label_x'] }}"
                                            y="{{ $axis['label_y'] - 3 }}"
                                            text-anchor="middle"
                                            font-size="14"
                                            font-weight="800"
                                            fill="#ffffff"
                                            class="pointer-events-none"
                                        >{{ $axis['code'] }}</text>
                                        <text
                                            x="{{ $axis['label_x'] }}"
                                            y="{{ $axis['label_y'] + 14 }}"
                                            text-anchor="middle"
                                            font-size="14"
                                            font-weight="800"
                                            fill="#ffd147"
                                            class="pointer-events-none"
                                        >{{ $axis['score'] !== null ? $axis['score'] : '-' }}</text>
                                    @endforeach
                                </svg>

                                @foreach ($profile['axes'] as $axisIndex => $axis)
                                    @php $labelScoreText = $axis['score'] !== null ? $axis['score'] : 'belum diuji'; @endphp
                                    <button
                                        type="button"
                                        style="left: {{ $axis['label_x_pct'] }}%; top: {{ $axis['label_y_pct'] }}%;"
                                        aria-label="Rincian nilai {{ $axis['name'] }} ({{ $axis['code'] }}): {{ $labelScoreText }}"
                                        :aria-pressed="(activeIndex === {{ $axisIndex }}).toString()"
                                        @pointerenter="showTip({{ $axisIndex }})"
                                        @pointerleave="scheduleHide()"
                                        @focus="showTip({{ $axisIndex }})"
                                        @blur="scheduleHide()"
                                        @click="handleAxisClick({{ $axisIndex }})"
                                        :style="activeIndex === {{ $axisIndex }} ? 'left: {{ $axis['label_x_pct'] }}%; top: {{ $axis['label_y_pct'] }}%; box-shadow: 0 0 0 2px #ffd147; background-color: rgba(255,209,71,0.14);' : 'left: {{ $axis['label_x_pct'] }}%; top: {{ $axis['label_y_pct'] }}%;'"
                                        class="absolute size-11 -translate-x-1/2 -translate-y-1/2 rounded-xl bg-transparent transition-all duration-150"
                                    ></button>
                                @endforeach
                            </div>

                            <p class="mt-1 text-center text-xs" style="color:#d4eceb;">
                                Garis putus emas: Ambang tuntas {{ $threshold }}
                            </p>

                            {{-- Grafik Tren Akurasi 5 Sesi (dipindahkan tepat ke bawah jaring sesuai permintaan) --}}
                            <div class="mt-3 w-full rounded-xl border p-3" style="border-color:rgba(255,255,255,0.15);background-color:rgba(6,36,43,0.68);">
                                <div class="mb-1.5 flex items-center justify-between gap-2 text-xs">
                                    <span class="font-extrabold text-white">Tren Akurasi Latihan</span>
                                    @if (count($trendPoints) >= 2)
                                        <span class="font-black tabular-nums" style="color:{{ $trendStroke }};">
                                            {{ $profile['trend_start'] }}% &rarr; {{ $profile['trend_end'] }}%
                                            <span class="font-semibold" style="color:#d4eceb;">({{ count($trendPoints) }} sesi)</span>
                                        </span>
                                    @endif
                                </div>

                                @if (count($trendPoints) >= 2)
                                    <svg
                                        viewBox="0 0 220 52"
                                        width="220"
                                        height="44"
                                        class="h-11 w-full"
                                        role="img"
                                        aria-label="Grafik tren {{ count($trendPoints) }} sesi latihan terakhir dari {{ $profile['trend_start'] }} persen ke {{ $profile['trend_end'] }} persen"
                                    >
                                        <polyline
                                            fill="none"
                                            stroke="{{ $trendStroke }}"
                                            stroke-width="2.6"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            points="{{ $profile['trend_polyline'] }}"
                                        />
                                        @foreach ($trendPoints as $pt)
                                            <circle
                                                cx="{{ $pt['x'] }}"
                                                cy="{{ $pt['y'] }}"
                                                r="3.8"
                                                fill="{{ $trendStroke }}"
                                                stroke="#06242b"
                                                stroke-width="1.6"
                                            >
                                                <title>{{ $pt['label'] }}: {{ $pt['accuracy'] }}% ({{ $pt['skill_name'] }})</title>
                                            </circle>
                                        @endforeach
                                    </svg>
                                @else
                                    <p class="text-xs" style="color:#d4eceb;">
                                        Kerjakan minimal 2 sesi latihan untuk menampilkan grafik tren.
                                    </p>
                                @endif
                            </div>

                            {{-- Mobile Quick Button under Radar & Tren to open Bottom Sheet for active axis --}}
                            <template x-if="activeAxis">
                                <button
                                    type="button"
                                    @click="openDetail()"
                                    class="lms-pes3d-mobile-flex mt-3 min-h-11 w-full items-center justify-between gap-2 rounded-xl border px-3.5 text-xs font-extrabold transition-colors"
                                    style="border-color:rgba(255,209,71,0.65);background-color:#0b4c57;color:#ffd147;"
                                >
                                    <span class="truncate" x-text="'Buka Rincian ' + activeAxis.code + ' (' + activeAxis.skills.length + ' submateri)'"></span>
                                    <span aria-hidden="true">&rsaquo;</span>
                                </button>
                            </template>
                        </div>

                        {{-- Sub-col B: 7 Subtes UTBK-SNBT (TPS & Literasi) --}}
                        <div
                            :class="{ 'lms-pes3d-mobile-hidden': mobileTab !== 'subtes' }"
                            class="min-w-0 space-y-2"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-1 px-1 text-xs">
                                <span class="font-extrabold text-white">
                                    TPS (Rata {{ $profile['tps_avg'] !== null ? $profile['tps_avg'] : '-' }}) &amp; Literasi (Rata {{ $profile['lit_avg'] !== null ? $profile['lit_avg'] : '-' }})
                                </span>
                                <span class="font-bold" style="color:#ffd147;">Ketuk detail</span>
                            </div>

                            <div class="space-y-1.5">
                                @foreach ($tpsAxes->concat($litAxes) as $axis)
                                    @php
                                        $idx = (int) $axis['index'];
                                        $d = (int) $axis['delta'];
                                        $scoreText = $axis['score'] !== null ? $axis['score'] : 'belum diuji';
                                    @endphp
                                    <button
                                        type="button"
                                        @pointerenter="showTip({{ $idx }})"
                                        @pointerleave="scheduleHide()"
                                        @focus="showTip({{ $idx }})"
                                        @blur="scheduleHide()"
                                        @click="handleAxisClick({{ $idx }})"
                                        aria-label="Rincian nilai {{ $axis['name'] }} ({{ $axis['code'] }}): {{ $scoreText }}"
                                        :aria-pressed="(activeIndex === {{ $idx }}).toString()"
                                        :class="activeIndex === {{ $idx }} ? 'lms-pes3d-axis-btn is-selected' : 'lms-pes3d-axis-btn'"
                                        class="lms-pes3d-axis-btn"
                                    >
                                        <span class="flex min-w-0 items-center gap-2">
                                            <span class="w-9 shrink-0 text-xs font-black text-white">{{ $axis['code'] }}</span>
                                            <span class="truncate text-xs">{{ $axis['name'] }}</span>
                                        </span>
                                        <span class="flex shrink-0 items-center gap-2">
                                            @if ($axis['score'] !== null && $d !== 0)
                                                <span
                                                    class="text-xs font-extrabold tabular-nums"
                                                    style="color:{{ $d > 0 ? '#6ee7b7' : '#fca5a5' }};"
                                                >
                                                    {{ $d > 0 ? '+'.$d : $d }}
                                                </span>
                                            @elseif ($axis['score'] !== null && ($axis['change_direction'] ?? '') === 'new')
                                                <span class="text-xs font-bold" style="color:#ffd147;">Baru</span>
                                            @endif
                                            <span
                                                class="w-9 rounded-md py-1 text-center text-xs font-black tabular-nums"
                                                style="{{ $scoreBoxStyle($axis['score']) }}"
                                            >
                                                {{ $axis['score'] !== null ? $axis['score'] : '-' }}
                                            </span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right 5 cols: True Preserve-3D Broadcast Portrait Stage (Desktop >= 1024px) --}}
                <div class="lms-pes3d-stage-wrap lms-pes3d-desktop-only">
                    <div
                        class="lms-pes3d-stage-card"
                        :class="{ 'is-active-3d': stageActive }"
                        :style="'transform:' + stageTransform + ';--mx:' + sheenX + ';--my:' + sheenY + ';'"
                        @pointermove="handleStageMove($event)"
                        @pointerleave="handleStageLeave()"
                    >
                        <div class="lms-pes3d-stage-bg" aria-hidden="true">
                            <div class="lms-pes3d-sheen"></div>
                        </div>

                        {{-- Top of 3D Stage: Submateri Diuji badge + Table Toggle --}}
                        <div class="lms-pes3d-z2 relative z-10 flex flex-wrap items-center justify-between gap-2">
                            <span
                                class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold tabular-nums"
                                style="background-color:#0b4c57;color:#d4eceb;"
                            >
                                {{ $profile['assessed_skills'] }}/{{ $profile['total_skills'] }} Submateri Diuji
                            </span>
                            <button
                                type="button"
                                @click="toggleTable()"
                                :aria-pressed="showTable.toString()"
                                class="inline-flex min-h-11 shrink-0 items-center rounded-xl border px-3 text-xs font-bold transition-colors"
                                style="border-color:rgba(255,209,71,0.55);background-color:rgba(6,36,43,0.85);color:#ffd147;"
                            >
                                <span>Lihat sebagai Tabel</span>
                            </button>
                        </div>

                        {{-- Center of 3D Stage: Floating Student Photo or 3D Studio Silhouette --}}
                        <div class="relative z-10 my-4 flex min-h-[296px] flex-1 flex-col items-center justify-end">
                            <div class="lms-pes3d-pedestal" aria-hidden="true"></div>
                            <div class="lms-pes3d-z3 relative z-10 flex w-full justify-center">
                                @if ($hasPhoto)
                                    @if ($isCutout)
                                        <div class="relative flex items-end justify-center">
                                            <img
                                                src="{{ $avatar['url'] }}"
                                                alt="Foto profil {{ $student->name }}"
                                                width="260"
                                                height="292"
                                                fetchpriority="high"
                                                class="lms-pes3d-cutout-img"
                                                style="transform: scale({{ $avatarScaleCss }}); object-position: 50% {{ $avatarPosY }}%;"
                                            >
                                        </div>
                                    @else
                                        <div class="lms-pes3d-plate">
                                            <img
                                                src="{{ $avatar['url'] }}"
                                                alt="Foto profil {{ $student->name }}"
                                                width="208"
                                                height="268"
                                                fetchpriority="high"
                                                class="h-full w-full object-cover"
                                                style="transform: scale({{ $avatarScaleCss }}); object-position: 50% {{ $avatarPosY }}%;"
                                            >
                                        </div>
                                    @endif
                                @else
                                    <div class="relative flex flex-col items-center justify-end">
                                        <svg
                                            viewBox="0 0 220 260"
                                            width="220"
                                            height="260"
                                            class="lms-pes3d-cutout-img"
                                            style="height:262px;width:auto;"
                                            role="img"
                                            aria-label="Siluet studio siswa {{ $student->name }}"
                                        >
                                            <defs>
                                                <linearGradient id="pes3dSilBody-{{ $student->id }}" x1="0" y1="0" x2="0.8" y2="1">
                                                    <stop offset="0%" stop-color="#1c7a84" />
                                                    <stop offset="55%" stop-color="#0d4a54" />
                                                    <stop offset="100%" stop-color="#06242b" />
                                                </linearGradient>
                                                <linearGradient id="pes3dSilRim-{{ $student->id }}" x1="0" y1="0" x2="1" y2="1">
                                                    <stop offset="0%" stop-color="#ffd147" stop-opacity="0.95" />
                                                    <stop offset="100%" stop-color="#6ee7b7" stop-opacity="0.32" />
                                                </linearGradient>
                                            </defs>
                                            <circle cx="110" cy="76" r="42" fill="url(#pes3dSilBody-{{ $student->id }})" stroke="url(#pes3dSilRim-{{ $student->id }})" stroke-width="2.5" />
                                            <path d="M32 252 C34 184, 62 146, 110 146 C158 146, 186 184, 188 252 Z" fill="url(#pes3dSilBody-{{ $student->id }})" stroke="url(#pes3dSilRim-{{ $student->id }})" stroke-width="2.5" />
                                            <path d="M84 150 L110 182 L136 150" fill="none" stroke="#ffd147" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                                            <rect x="78" y="196" width="64" height="28" rx="8" fill="#06242b" stroke="#ffd147" stroke-width="1.5" />
                                            <text x="110" y="215" text-anchor="middle" fill="#ffd147" font-size="13" font-weight="800" font-family="Arial, sans-serif">{{ $profile['initials'] }}</text>
                                        </svg>
                                        <span
                                            class="mt-1.5 rounded-md border px-2.5 py-0.5 text-xs font-semibold"
                                            style="border-color:rgba(255,209,71,0.35);background-color:rgba(6,36,43,0.88);color:#d4eceb;"
                                        >
                                            Foto belum diunggah siswa
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Bottom 3-Metric Strip --}}
                        <div class="lms-pes3d-z2 relative z-10 grid grid-cols-3 gap-2 rounded-xl border p-2.5 text-center" style="border-color:rgba(255,255,255,0.16);background-color:rgba(9,58,68,0.94);">
                            <div>
                                <p class="text-xs" style="color:#d4eceb;">Subtes Tuntas</p>
                                <p class="mt-0.5 text-sm font-black tabular-nums" style="color:#bef264;">
                                    {{ $profile['tuntas_axes_count'] }}/{{ count($profile['axes']) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs" style="color:#d4eceb;">Penguatan</p>
                                <p class="mt-0.5 text-sm font-black tabular-nums" style="color:#fca5a5;">
                                    {{ $profile['remedial_axes_count'] }}/{{ count($profile['axes']) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs" style="color:#d4eceb;">Submateri Tuntas</p>
                                <p class="mt-0.5 text-sm font-black tabular-nums text-white">
                                    {{ $profile['mastered_skills'] }}/{{ $profile['total_skills'] }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Desain 2: Ringkasan Chip 1-Baris (Desktop >= 1024px, tinggi tetap 0px shift) --}}
            <div class="lms-pes3d-tray lms-pes3d-desktop-only">
                <template x-if="activeAxis">
                    <div class="flex min-h-0 flex-1 flex-col justify-between gap-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-extrabold text-white" x-text="'Rincian Asal Nilai · ' + activeAxis.code + ' (' + activeAxis.name + ')'"></p>
                                <p class="mt-0.5 text-xs" style="color:#d4eceb;" x-text="activeAxis.summary_text + (activeAxis.change_label ? ' · ' + activeAxis.change_label : '')"></p>
                            </div>

                            <button
                                type="button"
                                x-show="activeAxis.skills.length > 0"
                                @click="openDetail()"
                                :aria-expanded="detailExpanded.toString()"
                                class="inline-flex min-h-11 shrink-0 items-center rounded-xl border px-3.5 text-xs font-extrabold transition-colors"
                                style="border-color:rgba(255,209,71,0.72);background-color:#0b4c57;color:#ffd147;"
                            >
                                <span x-text="activeAxis.skills.length > 6 ? ('Perluas Semua (+' + (activeAxis.skills.length - 6) + ')') : ('Perluas Detail (' + activeAxis.skills.length + ')')"></span>
                            </button>
                        </div>

                        <template x-if="activeAxis.skills.length > 0">
                            <div class="lms-pes3d-chip-grid">
                                <template x-for="sub in activeAxis.skills.slice(0, 6)" :key="sub.code">
                                    <div class="lms-pes3d-chip">
                                        <span class="truncate font-semibold" :title="sub.name" x-text="sub.name"></span>
                                        <span
                                            class="shrink-0 rounded px-1.5 py-0.5 text-xs font-black tabular-nums"
                                            :style="scoreBadgeStyle(sub.score)"
                                            x-text="sub.score + '%'"
                                        ></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="activeAxis.skills.length === 0">
                            <p class="rounded-xl border border-dashed px-3 py-4 text-center text-xs" style="border-color:rgba(255,255,255,0.2);color:#d4eceb;">
                                Belum ada submateri yang dikerjakan pada subtes ini.
                            </p>
                        </template>

                        <p class="text-xs" style="color:#d4eceb;" x-text="activeAxis.untested_note"></p>
                    </div>
                </template>
            </div>
        </div>

        {{-- Accessible Table Fallback --}}
        <div x-show="showTable" style="display: none" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/15 pb-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider" style="color:#ffd147;">Ringkasan Tabel 7 Subtes</p>
                    <h2 class="text-xl font-black text-white">{{ $student->name }} (Overall: {{ $ovr !== null ? $ovr : '-' }})</h2>
                </div>
                <button
                    type="button"
                    @click="toggleTable()"
                    class="inline-flex min-h-11 items-center rounded-xl px-4 text-xs font-black"
                    style="background-color:#ffd147;color:#06242b;"
                >
                    Kembali ke Kartu 3D
                </button>
            </div>

            {{-- Mobile Stacked Cards for Table View (< 640px, zero horizontal scroll) --}}
            <div class="space-y-2 sm:hidden">
                @foreach ($profile['axes'] as $axis)
                    @php
                        $d = (int) $axis['delta'];
                        $breakdownSummary = $axis['assessed_count'] > 0
                            ? collect($axis['skills_breakdown'])->map(static fn (array $s): string => $s['name'].' ('.$s['score'].'%)')->join(', ')
                            : 'Belum ada submateri dikerjakan';
                    @endphp
                    <div class="rounded-xl bg-white p-3 text-xs text-brand-navy space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold">{{ $axis['code'] }} &middot; {{ $axis['name'] }}</span>
                            <span
                                class="shrink-0 rounded-md px-2 py-0.5 text-xs font-black tabular-nums"
                                style="{{ $scoreBoxStyle($axis['score']) }}"
                            >
                                {{ $axis['score'] !== null ? $axis['score'] : '-' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-muted-foreground">
                            <span>{{ $axis['assessed_count'] }}/{{ $axis['skill_count'] }} submateri diuji</span>
                            <span class="font-bold" style="color:{{ $d > 0 ? '#047857' : ($d < 0 ? '#b91c1c' : '#5f7282') }};">
                                {{ $axis['change_label'] ?? '-' }}
                            </span>
                        </div>
                        <p class="text-muted-foreground leading-relaxed">{{ $breakdownSummary }}</p>
                    </div>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto rounded-2xl bg-white p-4 text-brand-navy sm:block">
                <table class="w-full min-w-[34rem] border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-border text-muted-foreground">
                            <th scope="col" class="py-2 pr-3 font-bold">Kode</th>
                            <th scope="col" class="py-2 pr-3 font-bold">Kelompok</th>
                            <th scope="col" class="py-2 pr-3 font-bold">Materi UTBK</th>
                            <th scope="col" class="py-2 pr-3 font-bold">Skor</th>
                            <th scope="col" class="py-2 pr-3 font-bold">Perubahan</th>
                            <th scope="col" class="py-2 font-bold">Asal Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($profile['axes'] as $axis)
                            @php
                                $d = (int) $axis['delta'];
                                $breakdownSummary = $axis['assessed_count'] > 0
                                    ? collect($axis['skills_breakdown'])->map(static fn (array $s): string => $s['name'].' ('.$s['score'].'%)')->join(', ')
                                    : 'Belum ada submateri dikerjakan';
                            @endphp
                            <tr>
                                <td class="py-2.5 pr-3 font-extrabold text-brand-navy">{{ $axis['code'] }}</td>
                                <td class="py-2.5 pr-3 font-semibold text-muted-foreground">{{ $axis['group_code'] }}</td>
                                <td class="py-2.5 pr-3 font-semibold text-brand-navy">{{ $axis['name'] }}</td>
                                <td class="py-2.5 pr-3 font-black tabular-nums text-brand-navy">{{ $axis['score'] !== null ? $axis['score'] : 'Belum' }}</td>
                                <td class="py-2.5 pr-3 font-bold tabular-nums" style="color:{{ $d > 0 ? '#047857' : ($d < 0 ? '#b91c1c' : '#5f7282') }};">
                                    {{ $axis['change_label'] ?? '-' }}
                                </td>
                                <td class="py-2.5 text-muted-foreground">
                                    <span class="font-bold text-brand-navy">{{ $axis['assessed_count'] }}/{{ $axis['skill_count'] }}</span> diuji &middot; {{ $breakdownSummary }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Responsive Detail View: Mobile Fixed Bottom Sheet (< 1024px) & Desktop Inline Overlay (>= 1024px) --}}
    <div
        x-show="detailExpanded && !showTable"
        x-transition:enter="transition duration-150 ease-out"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition duration-120 ease-in"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display: none"
        @click.self="closeDetail()"
        role="dialog"
        aria-modal="true"
        aria-label="Rincian lengkap submateri"
        class="lms-pes3d-overlay"
    >
        <template x-if="activeAxis">
            <div class="lms-pes3d-sheet-inner">
                <div class="lms-pes3d-mobile-flex justify-center pb-0.5">
                    <span class="h-1 w-10 rounded-full bg-slate-300" aria-hidden="true"></span>
                </div>

                <div class="flex shrink-0 flex-wrap items-center justify-between gap-2.5 border-b border-border pb-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-extrabold" style="color:#005f66;">
                            Rincian Asal Nilai &middot; <span x-text="activeAxis.code"></span>
                        </p>
                        <h3 class="text-sm font-extrabold text-brand-navy sm:text-base" x-text="activeAxis.name + ' (Skor ' + (activeAxis.score !== null ? activeAxis.score : '-') + ')'"></h3>
                    </div>

                    <button
                        type="button"
                        @click="closeDetail()"
                        class="inline-flex min-h-11 shrink-0 items-center rounded-xl px-4 text-xs font-bold text-white transition-colors"
                        style="background-color:#005f66;"
                    >
                        <span class="sm:hidden">Tutup</span>
                        <span class="hidden sm:inline">Kembali ke Ringkasan (Esc)</span>
                    </button>
                </div>

                <p class="shrink-0 text-xs text-muted-foreground" x-text="activeAxis.summary_text"></p>

                <div class="min-h-0 flex-1 overflow-y-auto pr-1">
                    <template x-if="activeAxis.skills.length > 0">
                        <ul class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                            <template x-for="sub in activeAxis.skills" :key="sub.code">
                                <li class="rounded-xl border border-border bg-brand-off-white p-3 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate font-bold text-brand-navy" :title="sub.name" x-text="sub.name"></span>
                                        <span
                                            class="shrink-0 rounded-md px-2 py-0.5 text-xs font-black tabular-nums"
                                            :style="scoreBadgeStyle(sub.score)"
                                            x-text="sub.score + '%'"
                                        ></span>
                                    </div>
                                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                        <div
                                            class="h-full rounded-full"
                                            :style="'width:' + Math.min(100, Math.max(0, sub.score)) + '%;background-color:' + scoreBarColor(sub.score) + ';'"
                                        ></div>
                                    </div>
                                    <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                        <span class="tabular-nums" x-text="sub.correct_attempts + '/' + sub.total_attempts + ' benar'"></span>
                                        <span
                                            class="font-bold"
                                            :style="'color:' + (sub.change_direction === 'up' ? '#047857' : (sub.change_direction === 'down' ? '#b91c1c' : '#5f7282')) + ';'"
                                            x-text="sub.change_label"
                                        ></span>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </template>

                    <template x-if="activeAxis.skills.length === 0">
                        <p class="rounded-xl border border-dashed border-border p-4 text-center text-xs text-muted-foreground">
                            Belum ada submateri yang dikerjakan pada subtes ini.
                        </p>
                    </template>
                </div>

                <p class="shrink-0 border-t border-border pt-2.5 text-xs text-muted-foreground" x-text="activeAxis.untested_note"></p>
            </div>
        </template>
    </div>
</section>
