<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Bank Soal dan Cakupan Q-Matrix</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pantau cadangan soal per level kesulitan dan periksa pemetaan keterampilan Q-Matrix pada setiap butir soal.
            </p>
        </div>
        <x-lms.button variant="surface" :href="route('tutor.dashboard')">
            <x-lms.icon name="chevron-left" class="size-4" />
            <span>Kembali ke Antrean Remedial</span>
        </x-lms.button>
    </div>

    {{-- Q-Matrix reserve readiness per skill --}}
    <x-lms.card
        title="Kecukupan Cadangan Soal per Keterampilan (Q-Matrix)"
        subtitle="Target minimal cadangan adalah {{ $minReserve }} soal per tingkat kesulitan (Mudah, Sedang, Sulit)."
    >
        <div class="overflow-x-auto">
            <table class="w-full min-w-[36rem] border-collapse text-left text-sm">
                <thead>
                    <tr class="bg-brand-navy text-xs uppercase text-white">
                        <th class="rounded-tl-lg px-4 py-3 font-bold">Kode</th>
                        <th class="px-4 py-3 font-bold">Keterampilan</th>
                        <th class="px-4 py-3 font-bold">Mudah</th>
                        <th class="px-4 py-3 font-bold">Sedang</th>
                        <th class="px-4 py-3 font-bold">Sulit</th>
                        <th class="rounded-tr-lg px-4 py-3 font-bold">Kesiapan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($skillCoverage as $row)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-bold text-brand-navy">{{ $row['skill']->code }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-brand-navy">{{ $row['skill']->name }}</p>
                                <p class="text-xs text-muted-foreground">{{ $row['skill']->topic->name }}</p>
                            </td>
                            <td class="px-4 py-3 font-bold tabular-nums">{{ $row['easy'] }}</td>
                            <td class="px-4 py-3 font-bold tabular-nums">{{ $row['medium'] }}</td>
                            <td class="px-4 py-3 font-bold tabular-nums">{{ $row['hard'] }}</td>
                            <td class="px-4 py-3">
                                @if ($row['is_ready'])
                                    <span class="inline-flex min-h-[26px] items-center gap-1 rounded-full border border-lms-primary/30 bg-lms-primary-soft px-3 py-0.5 text-xs font-semibold text-lms-primary-strong">
                                        <x-lms.icon name="circle-check" class="size-3.5" />
                                        <span>Siap Adaptif</span>
                                    </span>
                                @else
                                    <span class="inline-flex min-h-[26px] items-center gap-1 rounded-full border border-amber-400/70 bg-lms-secondary-soft px-3 py-0.5 text-xs font-semibold text-brand-navy">
                                        <x-lms.icon name="trending-up" class="size-3.5" />
                                        <span>Perlu Tambahan ({{ $row['total'] }} soal)</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-lms.card>

    {{-- Filter bar for Bank Soal --}}
    <x-lms.card title="Daftar Bank Soal Terdaftar">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="tutor-bank-search" class="mb-1 block text-xs font-bold text-brand-navy">Cari Soal</label>
                <input
                    id="tutor-bank-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Kode, teks soal, konsep..."
                    class="field-input-lms"
                >
            </div>
            <div>
                <label for="tutor-topic-filter" class="mb-1 block text-xs font-bold text-brand-navy">Topik</label>
                <select id="tutor-topic-filter" wire:model.live="topicFilter" class="field-input-lms">
                    <option value="all">Semua Topik</option>
                    @foreach ($topics as $topic)
                        <option value="{{ $topic->code }}">{{ $topic->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tutor-difficulty-filter" class="mb-1 block text-xs font-bold text-brand-navy">Tingkat Kesulitan</label>
                <select id="tutor-difficulty-filter" wire:model.live="difficultyFilter" class="field-input-lms">
                    <option value="all">Semua Level</option>
                    @foreach ($difficulties as $level)
                        <option value="{{ $level->value }}">{{ $level->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tutor-type-filter" class="mb-1 block text-xs font-bold text-brand-navy">Tipe Soal</label>
                <select id="tutor-type-filter" wire:model.live="typeFilter" class="field-input-lms">
                    <option value="all">Semua Tipe</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
            <span>Menampilkan <strong class="tabular-nums text-brand-navy">{{ $questions->count() }}</strong> butir soal</span>
            <span wire:loading class="font-semibold text-lms-primary-strong" aria-live="polite">Menyaring bank soal...</span>
        </div>

        @if ($questions->isEmpty())
            <div class="mt-4">
                <x-lms.empty-state
                    title="Tidak ada butir soal pada filter ini"
                    description="Atur ulang filter pencarian untuk melihat kembali seluruh 45 soal yang tersinkron."
                    icon="layers"
                >
                    <x-slot:action>
                        <x-lms.button variant="primary" size="sm" wire:click="resetFilters">
                            Reset Filter
                        </x-lms.button>
                    </x-slot:action>
                </x-lms.empty-state>
            </div>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[44rem] border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-brand-navy text-xs uppercase text-white">
                            <th class="rounded-tl-lg px-4 py-3 font-bold">Kode &amp; Sumber</th>
                            <th class="px-4 py-3 font-bold">Cuplikan Soal</th>
                            <th class="px-4 py-3 font-bold">Level &amp; Tipe</th>
                            <th class="px-4 py-3 font-bold">Pemetaan Q-Matrix</th>
                            <th class="rounded-tr-lg px-4 py-3 font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($questions as $question)
                            <tr>
                                <td class="px-4 py-3 align-top">
                                    <p class="font-mono text-xs font-bold text-brand-navy">{{ $question->external_id ?? 'LOKAL-'.$question->id }}</p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">{{ $question->source->label() }}</p>
                                </td>
                                <td class="max-w-md px-4 py-3 align-top text-brand-navy">
                                    {{ \Illuminate\Support\Str::limit($question->stem, 95) }}
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <p class="font-semibold text-brand-navy">{{ $question->difficulty->label() }}</p>
                                    <p class="text-xs text-muted-foreground">{{ $question->type->label() }}</p>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($question->skills as $skill)
                                            <span class="rounded-lg px-2 py-0.5 font-mono text-xs font-semibold {{ $skill->pivot->is_primary ? 'bg-lms-primary-soft text-lms-primary-strong' : 'bg-muted text-muted-foreground' }}">
                                                {{ $skill->code }}{{ $skill->pivot->is_primary ? ' (Utama)' : '' }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <x-lms.button variant="surface" size="sm" wire:click="inspectQuestion({{ $question->id }})">
                                        Pratinjau
                                    </x-lms.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-lms.card>

    {{-- Native modal <dialog> for tutor question inspection --}}
    <dialog
        id="tutor-question-inspect-dialog"
        wire:ignore.self
        closedby="any"
        aria-labelledby="tutor-inspect-title"
        class="lms-modal-dialog max-w-2xl"
        x-data="{ open: @entangle('selectedQuestionId') }"
        x-effect="
            if (open) {
                if (!$el.open) { $el.showModal(); }
            } else if ($el.open) {
                $el.close();
            }
        "
        x-on:close="if (open) { $wire.closeInspect(); }"
    >
        @if ($selectedQuestion)
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div>
                    <p class="font-mono text-xs font-bold text-lms-primary-strong">
                        {{ $selectedQuestion->external_id }} &middot; {{ $selectedQuestion->source->label() }}
                    </p>
                    <h2 id="tutor-inspect-title" class="text-base font-bold text-brand-navy sm:text-lg">
                        Detail Soal &amp; Pemetaan Q-Matrix
                    </h2>
                </div>
                <button
                    type="button"
                    wire:click="closeInspect"
                    aria-label="Tutup detail soal"
                    autofocus
                    class="inline-flex size-11 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="x" class="size-4" />
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-5 text-sm sm:px-6">
                @if ($selectedQuestion->passage_text)
                    <div class="rounded-xl border border-border bg-brand-off-white p-3.5 text-brand-navy">
                        {{ $selectedQuestion->passage_text }}
                    </div>
                @endif

                <p class="font-bold text-brand-navy">{{ $selectedQuestion->stem }}</p>

                <ul class="space-y-2">
                    @foreach ($selectedQuestion->options as $option)
                        <li class="flex items-center justify-between gap-3 rounded-xl border p-3 {{ $option->is_correct ? 'border-lms-primary bg-lms-primary-soft/60 font-semibold' : 'border-border bg-white' }}">
                            <span><strong>{{ $option->label }}.</strong> {{ $option->content }}</span>
                            <span class="shrink-0 text-xs font-bold {{ $option->is_correct ? 'text-lms-primary-strong' : 'text-muted-foreground' }}">
                                {{ $option->is_correct ? 'Benar' : 'Salah' }}
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="space-y-2 rounded-xl border border-border bg-brand-off-white p-4">
                    <p class="text-xs font-bold uppercase text-lms-primary-strong">Konsep Kunci</p>
                    <p>{{ $selectedQuestion->key_concept }}</p>
                    <p class="pt-2 text-xs font-bold uppercase text-muted-foreground">Langkah Penyelesaian</p>
                    <p class="whitespace-pre-line font-mono text-xs">{{ $selectedQuestion->solution_steps }}</p>
                    @if ($selectedQuestion->quick_trick)
                        <div class="mt-2 rounded-lg border border-amber-400/70 bg-lms-secondary-soft p-3">
                            <p class="text-xs font-bold uppercase">Trik Cepat Konstanta</p>
                            <p class="mt-0.5">{{ $selectedQuestion->quick_trick }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex justify-end border-t border-border bg-brand-off-white px-5 py-3.5 sm:px-6">
                <x-lms.button variant="surface" size="sm" wire:click="closeInspect">Tutup</x-lms.button>
            </div>
        @endif
    </dialog>
</div>
