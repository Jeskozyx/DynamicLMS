{{-- Garis statistik 7 subtes bergaya eFootball/PES. Dipakai di dalam x-data kartu profil. --}}
@props(['profile'])

@php
    $threshold = (int) $profile['mastered_threshold'];
@endphp

<div class="divide-y divide-white/10 text-xs">
    @foreach ($profile['axes'] as $axisIndex => $axis)
        @php
            $score = $axis['score'];
            $d = (int) $axis['delta'];
            $chipScoreText = $score !== null ? $score : 'belum diuji';

            // Progressive WCAG AA color scale: red (low) -> orange -> amber -> lime -> emerald (high)
            if ($score === null) {
                $barClass = 'bg-slate-400';
                $boxClass = 'bg-slate-300 text-[#0f2438]';
            } elseif ($score >= 85) {
                $barClass = 'bg-emerald-400';
                $boxClass = 'bg-emerald-300 text-[#022c22]';
            } elseif ($score >= $threshold) {
                $barClass = 'bg-lime-400';
                $boxClass = 'bg-lime-300 text-[#1a2e05]';
            } elseif ($score >= 55) {
                $barClass = 'bg-amber-400';
                $boxClass = 'bg-yellow-300 text-[#422006]';
            } elseif ($score >= 40) {
                $barClass = 'bg-orange-400';
                $boxClass = 'bg-orange-300 text-[#431407]';
            } else {
                $barClass = 'bg-red-400';
                $boxClass = 'bg-red-300 text-[#450a0a]';
            }
        @endphp
        <button
            type="button"
            @pointerenter="if (!showTable) showTip({{ $axisIndex }}, 'chip')"
            @pointerleave="scheduleHide()"
            @focus="if (!showTable) showTip({{ $axisIndex }}, 'chip')"
            @blur="scheduleHide()"
            @click="if (showTable) { showTable = false; } togglePin({{ $axisIndex }}, 'chip')"
            aria-label="Lihat rincian nilai {{ $axis['name'] }}: {{ $chipScoreText }}"
            :aria-expanded="(activeIndex === {{ $axisIndex }}).toString()"
            :class="activeIndex === {{ $axisIndex }} ? 'bg-white/15 ring-1 ring-lms-secondary/70' : 'hover:bg-white/10'"
            class="flex min-h-11 w-full items-center gap-3 rounded-lg px-2 text-left transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-ring"
        >
            <span class="w-10 shrink-0 font-extrabold text-white">{{ $axis['code'] }}</span>
            <span class="relative h-2 flex-1 rounded-full bg-white/15" aria-hidden="true">
                <span class="absolute inset-y-0 left-0 rounded-full transition-all duration-300 {{ $barClass }}" style="width: {{ min(100, max(0, $score ?? 0)) }}%"></span>
                <span class="absolute -inset-y-1 w-0.5 bg-white/75" style="left: {{ $threshold }}%"></span>
            </span>
            <span class="w-9 shrink-0 rounded-md py-1 text-center text-sm font-black tabular-nums {{ $boxClass }}">
                {{ $score !== null ? $score : '-' }}
            </span>
            <span class="w-8 shrink-0 text-right font-bold tabular-nums">
                @if ($score !== null && $d !== 0)
                    <span class="text-xs {{ $d > 0 ? 'text-lime-300' : 'text-red-300' }}">
                        {{ $d > 0 ? '+'.$d : $d }}
                    </span>
                @endif
            </span>
        </button>
    @endforeach
</div>
