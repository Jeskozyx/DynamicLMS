@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'surface' => 'btn-surface-lms',
        'soft' => 'btn-soft-lms',
        'catalog' => 'btn-catalog-lms',
        'ghost' => 'btn-ghost-lms',
        default => 'btn-primary-lms',
    };

    $sizeClass = match ($size) {
        'sm' => 'min-h-9 px-3.5 text-xs',
        'lg' => 'min-h-12 px-6 text-sm',
        'icon' => 'size-11 p-0',
        default => '',
    };

    $classes = trim("{$variantClass} {$sizeClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
