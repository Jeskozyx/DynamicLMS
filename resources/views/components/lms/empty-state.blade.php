@props([
    'title',
    'description',
    'icon' => 'book-open',
])

<div {{ $attributes->merge(['class' => 'rounded-card border border-dashed border-input-border/60 bg-white px-6 py-10 text-center']) }}>
    <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-muted text-muted-foreground">
        <x-lms.icon :name="$icon" class="size-7" />
    </div>
    <h3 class="mt-4 text-base font-bold text-brand-navy sm:text-lg">{{ $title }}</h3>
    <p class="mx-auto mt-1.5 max-w-md text-sm text-muted-foreground">{{ $description }}</p>
    @isset($action)
        <div class="mt-5 flex justify-center">
            {{ $action }}
        </div>
    @endisset
</div>
