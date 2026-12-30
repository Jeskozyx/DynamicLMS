@props([
    'variant' => 'info',
    'title' => null,
])

@php
    [$classes, $icon, $role] = match ($variant) {
        'warning' => ['bg-lms-secondary-soft border-amber-400/70 text-brand-navy', 'lightbulb', 'status'],
        'priority' => ['bg-priority-bg border-priority-text/30 text-priority-text', 'alert-triangle', 'status'],
        'error' => ['bg-destructive-bg border-destructive/40 text-destructive-text', 'alert-triangle', 'alert'],
        'success' => ['bg-lms-primary-soft border-lms-primary/30 text-lms-primary-strong', 'circle-check', 'status'],
        default => ['bg-lms-primary-soft/60 border-border text-brand-navy', 'book-open', 'status'],
    };
@endphp

<div role="{{ $role }}" {{ $attributes->merge(['class' => "alert-lms {$classes}"]) }}>
    <x-lms.icon :name="$icon" class="mt-0.5 size-4.5 shrink-0" />
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-bold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">
            {{ $slot }}
        </div>
    </div>
</div>
