@props([
    'title' => null,
    'subtitle' => null,
    'elevated' => false,
])

<section {{ $attributes->merge(['class' => 'card-lms'.($elevated ? ' shadow-soft' : '')]) }}>
    @if ($title || isset($headerActions))
        <header class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-bold text-brand-navy sm:text-lg">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-muted-foreground sm:text-sm">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($headerActions)
                <div class="flex shrink-0 items-center gap-2">
                    {{ $headerActions }}
                </div>
            @endisset
        </header>
    @endif

    {{ $slot }}
</section>
