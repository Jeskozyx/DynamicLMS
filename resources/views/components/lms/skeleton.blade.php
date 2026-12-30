@props([
    'variant' => 'skill-rows',
    'count' => 4,
])

@if ($variant === 'pro-card')
    {{-- Silhouette matching <x-lms.student-profile-card> (dark card + 7-subtest radar + focus box) --}}
    <div
        aria-busy="true"
        aria-hidden="true"
        class="lms-skeleton-group grid min-w-0 items-stretch gap-5 lg:grid-cols-[310px_1fr]"
    >
        <div class="lms-pro-card-surface lms-skeleton-group-dark flex flex-col justify-between rounded-[24px] border-2 border-lms-secondary/40 p-5 shadow-soft">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-2.5">
                    <span class="lms-skeleton-bar h-3 w-24"></span>
                    <span class="lms-skeleton-bar h-12 w-28 rounded-xl"></span>
                    <span class="lms-skeleton-bar h-5 w-28 rounded-lg"></span>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <span class="lms-skeleton-bar size-14 rounded-2xl"></span>
                    <span class="lms-skeleton-bar h-5 w-16 rounded-md"></span>
                </div>
            </div>

            <div class="my-4 space-y-2 border-y border-white/15 py-3">
                <span class="lms-skeleton-bar h-5 w-40"></span>
                <span class="lms-skeleton-bar h-3.5 w-48"></span>
            </div>

            <div class="divide-y divide-white/10">
                @for ($i = 0; $i < 7; $i++)
                    <div class="flex min-h-11 items-center gap-3 px-1.5">
                        <span class="lms-skeleton-bar h-3.5 w-9 shrink-0"></span>
                        <span class="lms-skeleton-bar h-1.5 flex-1 rounded-full"></span>
                        <span class="lms-skeleton-bar h-7 w-9 shrink-0 rounded-md"></span>
                        <span class="lms-skeleton-bar h-3.5 w-7 shrink-0"></span>
                    </div>
                @endfor
            </div>
        </div>

        <div class="flex min-w-0 flex-col justify-between gap-4 rounded-[24px] border border-border bg-white p-5 shadow-soft">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-2">
                    <span class="lms-skeleton-bar h-3 w-48"></span>
                    <span class="lms-skeleton-bar h-5 w-60"></span>
                </div>
                <span class="lms-skeleton-bar h-11 w-36 rounded-xl"></span>
            </div>

            <div class="grid min-w-0 items-center gap-4 md:grid-cols-[1fr_230px]">
                <div class="flex flex-col items-center justify-center py-2">
                    <span class="lms-skeleton-bar size-72 max-w-full rounded-full"></span>
                    <div class="mt-3 flex gap-4">
                        <span class="lms-skeleton-bar h-3 w-20"></span>
                        <span class="lms-skeleton-bar h-3 w-28"></span>
                    </div>
                </div>

                <div class="space-y-3 rounded-2xl border border-border bg-brand-off-white p-4">
                    <span class="lms-skeleton-bar h-3 w-28"></span>
                    <span class="lms-skeleton-bar h-4 w-40"></span>
                    <span class="lms-skeleton-bar h-3 w-full"></span>
                    <span class="lms-skeleton-bar h-3 w-5/6"></span>
                    <span class="lms-skeleton-bar h-14 w-full rounded-xl"></span>
                </div>
            </div>
        </div>
    </div>
@elseif ($variant === 'catalog-cards')
    {{-- 2-column grid matching /siswa/katalog-soal question cards --}}
    <div aria-busy="true" aria-hidden="true" class="lms-skeleton-group grid gap-4 md:grid-cols-2">
        @for ($i = 0; $i < $count; $i++)
            <div class="flex flex-col justify-between rounded-card border border-border bg-white p-5">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="lms-skeleton-bar h-3.5 w-32"></span>
                        <div class="flex gap-1.5">
                            <span class="lms-skeleton-bar h-5 w-20 rounded-full"></span>
                            <span class="lms-skeleton-bar h-5 w-16 rounded-full"></span>
                        </div>
                    </div>
                    <span class="lms-skeleton-bar h-4 w-full"></span>
                    <span class="lms-skeleton-bar h-4 w-4/5"></span>
                    <div class="grid grid-cols-3 gap-2 rounded-xl bg-brand-off-white p-3">
                        <span class="lms-skeleton-bar mx-auto h-8 w-12"></span>
                        <span class="lms-skeleton-bar mx-auto h-8 w-16"></span>
                        <span class="lms-skeleton-bar mx-auto h-8 w-12"></span>
                    </div>
                </div>
                <span class="lms-skeleton-bar mt-5 h-11 w-full rounded-2xl"></span>
            </div>
        @endfor
    </div>
@elseif ($variant === 'table-rows')
    {{-- Compact rows matching /tutor/bank-soal and /tutor/kelas data tables --}}
    <div aria-busy="true" aria-hidden="true" class="lms-skeleton-group overflow-hidden rounded-xl border border-border bg-white">
        <div class="flex items-center gap-4 bg-brand-navy/10 px-4 py-3">
            <span class="lms-skeleton-bar h-3.5 w-28"></span>
            <span class="lms-skeleton-bar h-3.5 flex-1"></span>
            <span class="lms-skeleton-bar hidden h-3.5 w-24 sm:block"></span>
            <span class="lms-skeleton-bar h-3.5 w-24"></span>
        </div>
        <div class="divide-y divide-border">
            @for ($i = 0; $i < $count; $i++)
                <div class="flex items-center gap-4 px-4 py-3.5">
                    <div class="w-28 shrink-0 space-y-1.5">
                        <span class="lms-skeleton-bar h-3.5 w-24"></span>
                        <span class="lms-skeleton-bar h-3 w-16"></span>
                    </div>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <span class="lms-skeleton-bar h-3.5 w-11/12"></span>
                        <span class="lms-skeleton-bar h-3 w-2/3"></span>
                    </div>
                    <span class="lms-skeleton-bar hidden h-6 w-20 shrink-0 rounded-full sm:block"></span>
                    <span class="lms-skeleton-bar h-11 w-24 shrink-0 rounded-xl"></span>
                </div>
            @endfor
        </div>
    </div>
@elseif ($variant === 'practice-question')
    {{-- Single-screen adaptive question silhouette for /siswa/latihan/{skill} --}}
    <div aria-busy="true" aria-hidden="true" class="lms-skeleton-group card-lms space-y-5 p-4 sm:p-6">
        <div class="flex items-center justify-between gap-2 border-b border-border pb-3.5">
            <div class="flex items-center gap-2.5">
                <span class="lms-skeleton-bar size-7 rounded-lg"></span>
                <span class="lms-skeleton-bar h-4 w-40"></span>
            </div>
            <div class="flex gap-2">
                <span class="lms-skeleton-bar h-6 w-24 rounded-full"></span>
                <span class="lms-skeleton-bar h-6 w-24 rounded-full"></span>
            </div>
        </div>

        <div class="space-y-2.5">
            <span class="lms-skeleton-bar h-4 w-full"></span>
            <span class="lms-skeleton-bar h-4 w-5/6"></span>
            <span class="lms-skeleton-bar h-4 w-2/3"></span>
        </div>

        <div class="space-y-2.5">
            @for ($i = 0; $i < 5; $i++)
                <div class="flex min-h-[56px] items-center gap-3 rounded-xl border border-border bg-white p-3.5 sm:p-4">
                    <span class="lms-skeleton-bar size-7 shrink-0 rounded-lg"></span>
                    <span class="lms-skeleton-bar h-4 {{ $i % 2 === 0 ? 'w-3/4' : 'w-1/2' }}"></span>
                </div>
            @endfor
        </div>

        <div class="flex justify-end border-t border-border pt-4">
            <span class="lms-skeleton-bar h-11 w-40 rounded-full"></span>
        </div>
    </div>
@elseif ($variant === 'question-preview')
    {{-- Modal question & 3-part discussion silhouette --}}
    <div aria-busy="true" aria-hidden="true" class="lms-skeleton-group space-y-4 px-5 py-5 sm:px-6">
        <div class="space-y-2 rounded-xl border border-border bg-brand-off-white p-4">
            <span class="lms-skeleton-bar h-3 w-32"></span>
            <span class="lms-skeleton-bar h-3.5 w-full"></span>
            <span class="lms-skeleton-bar h-3.5 w-4/5"></span>
        </div>
        <div class="space-y-2">
            <span class="lms-skeleton-bar h-4 w-full"></span>
            <span class="lms-skeleton-bar h-4 w-3/4"></span>
        </div>
        <div class="space-y-2">
            @for ($i = 0; $i < 5; $i++)
                <div class="flex items-center gap-3 rounded-xl border border-border bg-white p-3">
                    <span class="lms-skeleton-bar size-7 shrink-0 rounded-lg"></span>
                    <span class="lms-skeleton-bar h-3.5 {{ $i % 2 === 0 ? 'w-2/3' : 'w-1/2' }}"></span>
                </div>
            @endfor
        </div>
    </div>
@else
    {{-- Skill / Mastery list rows matching /siswa and /orang-tua --}}
    <div aria-busy="true" aria-hidden="true" class="lms-skeleton-group card-lms divide-y divide-border">
        @for ($i = 0; $i < $count; $i++)
            <div class="flex flex-col gap-3 py-4 first:pt-1 last:pb-1 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0 flex-1 space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="lms-skeleton-bar h-5 w-16 rounded-lg"></span>
                        <span class="lms-skeleton-bar h-4 w-48"></span>
                        <span class="lms-skeleton-bar h-6 w-28 rounded-full"></span>
                    </div>
                    <span class="lms-skeleton-bar h-2.5 w-full rounded-full"></span>
                </div>
                <span class="lms-skeleton-bar h-11 w-36 shrink-0 rounded-full"></span>
            </div>
        @endfor
    </div>
@endif
