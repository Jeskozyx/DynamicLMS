@props([
    'id',
    'title',
    'size' => 'md',
])

@php
    $maxWidthClass = match ($size) {
        'sm' => 'max-w-md',
        'lg' => 'max-w-3xl',
        default => 'max-w-xl',
    };
@endphp

<dialog
    id="{{ $id }}"
    closedby="any"
    aria-labelledby="{{ $id }}-title"
    {{ $attributes->merge(['class' => "lms-modal-dialog {$maxWidthClass}"]) }}
>
    <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
        <h2 id="{{ $id }}-title" class="text-base font-bold text-brand-navy sm:text-lg">{{ $title }}</h2>
        <button
            type="button"
            onclick="this.closest('dialog').close()"
            aria-label="Tutup dialog"
            autofocus
            class="inline-flex size-11 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
        >
            <x-lms.icon name="x" class="size-4" />
        </button>
    </div>

    <div class="overflow-y-auto px-5 py-4 sm:px-6 sm:py-5">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-border bg-brand-off-white px-5 py-3.5 sm:px-6">
            {{ $footer }}
        </div>
    @endisset
</dialog>
