@props([
    'status',
])

@php
    $value = $status instanceof \App\Enums\MasteryStatus ? $status : \App\Enums\MasteryStatus::from((string) $status);

    [$classes, $icon] = match ($value) {
        \App\Enums\MasteryStatus::Mastered => [
            'bg-lms-primary-soft text-lms-primary-strong border-lms-primary/30',
            'circle-check',
        ],
        \App\Enums\MasteryStatus::Developing => [
            'bg-lms-secondary-soft text-brand-navy border-amber-400/70',
            'trending-up',
        ],
        \App\Enums\MasteryStatus::NeedsAttention => [
            'bg-priority-bg text-priority-text border-priority-text/30',
            'alert-triangle',
        ],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex min-h-[26px] items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold {$classes}"]) }}>
    <x-lms.icon :name="$icon" class="size-3.5 shrink-0" />
    <span>{{ $value->label() }}</span>
</span>
