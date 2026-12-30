{{-- Garis statistik 7 subtes. Harus dipakai di dalam x-data kartu profil. --}}
@props(['profile'])

@php
    $threshold = (int) $profile['mastered_threshold'];
@endphp

<div class="divide-y divide-white/10 text-xs">
    @foreach ($profile['axes'] as $axisIndex => $axis)
        @php
            $d = (int) $axis['delta'];
            $chipScoreText = $axis['score'] !== null ? $axis['score'] : 'belum diuji';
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
            :class="activeIndex === {{ $axisIndex }} ? 'bg-white/15' : 'hover:bg-white/10'"
            class="flex min-h-11 w-full items-center gap-3 px-1.5 text-left transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-ring"
        >
            <span class="w-9 shrink-0 font-bold text-white">{{ $axis['code'] }}</span>
            <span class="relative h-1.5 flex-1 rounded-full bg-white/15" aria-hidden="true">
                <span class="absolute inset-y-0 left-0 rounded-full {{ ($axis['score'] ?? 0) >= $threshold ? 'bg-lime-400' : 'bg-amber-400' }}" style="width: {{ min(100, max(0, $axis['score'] ?? 0)) }}%"></span>
                <span class="absolute -inset-y-1 w-px bg-white/70" style="left: {{ $threshold }}%"></span>
            </span>
            <span class="w-9 shrink-0 rounded-md py-1 text-center text-sm font-black tabular-nums text-brand-navy {{ $axis['score'] === null ? 'bg-slate-300' : ($axis['score'] >= 85 ? 'bg-lime-400' : ($axis['score'] >= $threshold ? 'bg-yellow-300' : ($axis['score'] >= 50 ? 'bg-orange-300' : 'bg-pink-300'))) }}">
                {{ $axis['score'] !== null ? $axis['score'] : '-' }}
            </span>
            <span class="w-7 shrink-0 text-right font-bold tabular-nums">
                @if ($axis['score'] !== null && $d !== 0)
                    <span class="text-[11px] {{ $d > 0 ? 'text-lime-300' : 'text-pink-300' }}">
                        {{ $d > 0 ? '+'.$d : $d }}
                    </span>
                @endif
            </span>
        </button>
    @endforeach
</div>
