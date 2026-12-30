<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Bank Soal dan Pemetaan Q-Matrix</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Buat soal baru per tingkat kesulitan, impor template JSON, dan pantau kecukupan cadangan soal Q-Matrix.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-lms.button variant="primary" :href="route('tutor.questions.create')">
                <x-lms.icon name="plus" class="size-4" />
                <span>Buat Soal Baru</span>
            </x-lms.button>
            <x-lms.button
                type="button"
                variant="surface"
                wire:click="syncDummyQuestions"
                wire:loading.attr="disabled"
            >
                <x-lms.icon name="rotate-ccw" class="size-4" />
                <span wire:loading.remove wire:target="syncDummyQuestions">Muat Soal Dummy</span>
                <span wire:loading wire:target="syncDummyQuestions">Memuat dummy...</span>
            </x-lms.button>
            <x-lms.button type="button" variant="surface" wire:click="toggleImportPanel">
                <x-lms.icon name="upload" class="size-4" />
                <span>Impor Template JSON</span>
            </x-lms.button>
            <a href="{{ route('tutor.questions.template') }}" class="btn-soft-lms">
                <x-lms.icon name="download" class="size-4" />
                <span>Unduh Template</span>
            </a>
        </div>
    </div>

    @if ($statusBanner)
        <div role="status" aria-live="polite">
            <x-lms.alert variant="success" title="Bank Soal Diperbarui">
                {{ $statusBanner }}
            </x-lms.alert>
        </div>
    @endif

    {{-- Collapsible JSON Bulk Template Import Panel --}}
    @if ($showImportPanel)
        <x-lms.card
            title="Impor Soal dari Template JSON (Dibagi per Tingkat Kesulitan)"
            subtitle="Unduh template berisi contoh 1 soal Mudah, 1 Sedang, dan 1 Sulit, edit isinya, lalu unggah kembali di sini."
        >
            <form wire:submit="importJson" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-[1fr_auto] md:items-end">
                    <div>
                        <label for="tutor-json-import-file" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                            File Template JSON (.json, maks 1 MB)
                        </label>
                        <input
                            id="tutor-json-import-file"
                            type="file"
                            accept=".json,application/json"
                            wire:model="importFile"
                            @error('importFile') aria-invalid="true" aria-describedby="json-import-error" @enderror
                            class="field-input-lms py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-lms-primary-soft file:px-3 file:py-1 file:text-xs file:font-bold file:text-lms-primary-strong"
                        >
                        @error('importFile')
                            <p id="json-import-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-lms.button type="button" variant="ghost" wire:click="toggleImportPanel">
                            Tutup
                        </x-lms.button>
                        <x-lms.button type="submit" variant="primary" wire:loading.attr="disabled">
                            <x-lms.icon name="upload" class="size-4" />
                            <span wire:loading.remove wire:target="importJson,importFile">Unggah &amp; Impor Soal</span>
                            <span wire:loading wire:target="importJson,importFile">Memproses file...</span>
                        </x-lms.button>
                    </div>
                </div>
            </form>
        </x-lms.card>
    @endif

    {{-- Q-Matrix reserve readiness per skill with direct per-difficulty create links --}}
    <x-lms.card
        title="Kecukupan Cadangan Soal per Submateri (Q-Matrix)"
        subtitle="Target minimal {{ $minReserve }} soal per level. Pilih Materi UTBK-SNBT di kanan untuk melihat seluruh {{ $totalSkillCount }} submateri dan menambah soal langsung per level."
    >
        <x-slot:headerActions>
            <div class="w-full sm:w-64">
                <label for="coverage-topic-filter" class="sr-only">Filter materi cakupan Q-Matrix</label>
                <select id="coverage-topic-filter" wire:model.live="coverageTopicFilter" class="field-input-lms">
                    <option value="with_questions">Submateri Berisi Soal</option>
                    <option value="all">Semua Submateri ({{ $totalSkillCount }})</option>
                    @foreach ($subjects as $subject)
                        <optgroup label="{{ $subject->name }}">
                            @foreach ($subject->topics as $topic)
                                <option value="{{ $topic->code }}">{{ $topic->code }} - {{ $topic->name }} ({{ $topic->skills_count }})</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
        </x-slot:headerActions>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[42rem] border-collapse text-left text-sm">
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
                            @foreach (['easy' => 'Mudah', 'medium' => 'Sedang', 'hard' => 'Sulit'] as $levelKey => $levelName)
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold tabular-nums {{ $row[$levelKey] < $minReserve ? 'text-priority-text' : 'text-brand-navy' }}">
                                            {{ $row[$levelKey] }}
                                        </span>
                                        <a
                                            href="{{ route('tutor.questions.create', ['skill' => $row['skill']->code, 'difficulty' => $levelKey]) }}"
                                            title="Tambah soal {{ $levelName }} untuk {{ $row['skill']->code }}"
                                            aria-label="Tambah soal {{ $levelName }} untuk {{ $row['skill']->name }}"
                                            class="inline-flex size-11 items-center justify-center rounded-xl border border-border bg-white text-lms-primary-strong transition-colors hover:border-lms-primary hover:bg-lms-primary-soft"
                                        >
                                            <x-lms.icon name="plus" class="size-3.5" />
                                        </a>
                                    </div>
                                </td>
                            @endforeach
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

    {{-- Bank Soal list grouped by difficulty tabs --}}
    <x-lms.card title="Daftar Bank Soal per Tingkat Kesulitan">
        {{-- Single-row difficulty tabs with non-color bottom indicator --}}
        <div
            role="tablist"
            aria-label="Filter soal berdasarkan tingkat kesulitan"
            class="flex flex-nowrap gap-1 overflow-x-auto border-b border-border pb-px"
        >
            @foreach ([
                ['key' => 'all', 'label' => 'Semua Level', 'count' => $difficultyCounts['all']],
                ['key' => 'easy', 'label' => 'Mudah', 'count' => $difficultyCounts['easy']],
                ['key' => 'medium', 'label' => 'Sedang', 'count' => $difficultyCounts['medium']],
                ['key' => 'hard', 'label' => 'Sulit', 'count' => $difficultyCounts['hard']],
            ] as $tab)
                @php $activeTab = $difficultyFilter === $tab['key']; @endphp
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeTab ? 'true' : 'false' }}"
                    wire:click="setDifficultyFilter('{{ $tab['key'] }}')"
                    class="relative inline-flex min-h-11 shrink-0 items-center gap-2 px-4 py-2 text-sm font-bold transition-colors {{ $activeTab ? 'text-lms-primary-strong after:absolute after:inset-x-0 after:bottom-0 after:border-b-[3px] after:border-lms-primary' : 'text-muted-foreground hover:text-brand-navy' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full px-2 py-0.5 text-xs tabular-nums {{ $activeTab ? 'bg-lms-primary-soft text-lms-primary-strong' : 'bg-muted text-muted-foreground' }}">
                        {{ $tab['count'] }}
                    </span>
                </button>
            @endforeach
        </div>

        <search class="mt-4">
            <div class="grid gap-3 sm:grid-cols-3">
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
                    <label for="tutor-topic-filter" class="mb-1 block text-xs font-bold text-brand-navy">Materi (Subtes)</label>
                    <select id="tutor-topic-filter" wire:model.live="topicFilter" class="field-input-lms">
                        <option value="all">Semua Materi</option>
                        @foreach ($subjects as $subject)
                            <optgroup label="{{ $subject->name }}">
                                @foreach ($subject->topics as $topic)
                                    <option value="{{ $topic->code }}">{{ $topic->code }} - {{ $topic->name }}</option>
                                @endforeach
                            </optgroup>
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
        </search>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
            <span>
                Menampilkan <strong class="tabular-nums text-brand-navy">{{ $questions->firstItem() ?? 0 }}-{{ $questions->lastItem() ?? 0 }}</strong>
                dari <strong class="tabular-nums text-brand-navy">{{ number_format($questions->total(), 0, ',', '.') }}</strong> butir soal
            </span>
            <span wire:loading class="font-semibold text-lms-primary-strong" aria-live="polite">Menyaring bank soal...</span>
        </div>

        <div wire:loading.delay.shortest wire:target="search,topicFilter,difficultyFilter,typeFilter,setDifficultyFilter,resetFilters,syncDummyQuestions,gotoPage,nextPage,previousPage" class="mt-4">
            <x-lms.skeleton variant="table-rows" :count="6" />
        </div>

        <div wire:loading.delay.shortest.class="hidden" wire:target="search,topicFilter,difficultyFilter,typeFilter,setDifficultyFilter,resetFilters,syncDummyQuestions,gotoPage,nextPage,previousPage">
        @if ($questions->isEmpty())
            <div class="mt-4">
                <x-lms.empty-state
                    title="Tidak ada butir soal pada filter ini"
                    description="Atur ulang filter pencarian atau buat soal baru untuk tingkat kesulitan ini."
                    icon="layers"
                >
                    <x-slot:action>
                        <div class="flex flex-wrap items-center justify-center gap-2">
                            <x-lms.button variant="surface" size="sm" wire:click="resetFilters">
                                Reset Filter
                            </x-lms.button>
                            <x-lms.button type="button" variant="soft" size="sm" wire:click="syncDummyQuestions">
                                <x-lms.icon name="rotate-ccw" class="size-3.5" />
                                <span>Muat Soal Dummy</span>
                            </x-lms.button>
                            <x-lms.button
                                variant="primary"
                                size="sm"
                                :href="route('tutor.questions.create', $difficultyFilter !== 'all' ? ['difficulty' => $difficultyFilter] : [])"
                            >
                                <x-lms.icon name="plus" class="size-3.5" />
                                <span>Buat Soal Baru</span>
                            </x-lms.button>
                        </div>
                    </x-slot:action>
                </x-lms.empty-state>
            </div>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[48rem] border-collapse text-left text-sm">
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
                            @php
                                $diffPill = match ($question->difficulty->value) {
                                    'easy' => 'bg-lms-primary-soft text-lms-primary-strong border-lms-primary/30',
                                    'hard' => 'bg-priority-bg text-priority-text border-pink-300',
                                    default => 'bg-lms-secondary-soft text-brand-navy border-amber-400/70',
                                };
                            @endphp
                            <tr wire:key="bank-q-{{ $question->id }}">
                                <td class="px-4 py-3 align-top">
                                    <p class="font-mono text-xs font-bold text-brand-navy">{{ $question->external_id ?? 'LOKAL-'.$question->id }}</p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">{{ $question->source->label() }}</p>
                                </td>
                                <td class="max-w-md px-4 py-3 align-top text-brand-navy">
                                    {{ \Illuminate\Support\Str::limit($question->stem, 95) }}
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $diffPill }}">
                                        {{ $question->difficulty->label() }}
                                    </span>
                                    <p class="mt-1 text-xs text-muted-foreground">{{ $question->type->label() }}</p>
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
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-lms.button variant="surface" size="sm" @click="$dispatch('lms-open-tutor-preview')" wire:click="inspectQuestion({{ $question->id }})">
                                            Pratinjau
                                        </x-lms.button>
                                        @unless ($question->source->isReadOnly())
                                            <a
                                                href="{{ route('tutor.questions.edit', $question) }}"
                                                aria-label="Edit soal {{ $question->external_id ?? $question->id }}"
                                                class="inline-flex min-h-11 items-center gap-1 rounded-full border border-border bg-white px-3 text-xs font-semibold text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                                            >
                                                <x-lms.icon name="pencil" class="size-3.5" />
                                                <span>Edit</span>
                                            </a>
                                        @endunless
                                        @if ($question->source === \App\Enums\QuestionSource::Local)
                                            <button
                                                type="button"
                                                wire:click="confirmDelete({{ $question->id }})"
                                                aria-label="Hapus soal {{ $question->external_id ?? $question->id }}"
                                                class="inline-flex size-11 items-center justify-center rounded-full border border-border bg-white text-muted-foreground hover:border-destructive hover:text-destructive-text"
                                            >
                                                <x-lms.icon name="trash-2" class="size-3.5" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($questions->hasPages())
                <div class="mt-4 border-t border-border pt-4">
                    {{ $questions->links() }}
                </div>
            @endif
        @endif
        </div>
    </x-lms.card>

    {{-- Native modal <dialog> for tutor question inspection --}}
    <dialog
        id="tutor-question-inspect-dialog"
        wire:ignore.self
        closedby="any"
        aria-labelledby="tutor-inspect-title"
        class="lms-modal-dialog max-w-2xl"
        x-data="{ open: @entangle('selectedQuestionId'), loading: false }"
        @lms-open-tutor-preview.window="loading = true; if (!$el.open) { $el.showModal(); }"
        x-effect="
            if (open) {
                loading = false;
                if (!$el.open) { $el.showModal(); }
            } else if (!loading && $el.open) {
                $el.close();
            }
        "
        x-on:close="loading = false; if (open) { $wire.closeInspect(); }"
    >
        <div x-show="loading" style="display: none" class="flex min-h-0 flex-1 flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div>
                    <p class="font-mono text-xs font-bold text-lms-primary-strong">DETAIL SOAL &amp; Q-MATRIX</p>
                    <p role="status" aria-live="polite" class="text-base font-bold text-brand-navy sm:text-lg">
                        Memuat detail butir soal...
                    </p>
                </div>
                <button
                    type="button"
                    @click="loading = false; $el.closest('dialog').close()"
                    aria-label="Tutup detail soal"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="x" class="size-4" />
                </button>
            </div>
            <x-lms.skeleton variant="question-preview" />
        </div>

        @if ($selectedQuestion)
            <div x-show="!loading" class="flex min-h-0 flex-1 flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div>
                    <p class="font-mono text-xs font-bold text-lms-primary-strong">
                        {{ $selectedQuestion->external_id }} &middot; {{ $selectedQuestion->source->label() }} &middot; {{ $selectedQuestion->difficulty->label() }}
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

            <div class="flex flex-wrap justify-between gap-2 border-t border-border bg-brand-off-white px-5 py-3.5 sm:px-6">
                @unless ($selectedQuestion->source->isReadOnly())
                    <x-lms.button variant="soft" size="sm" :href="route('tutor.questions.edit', $selectedQuestion)">
                        <x-lms.icon name="pencil" class="size-3.5" />
                        <span>Edit Soal Ini</span>
                    </x-lms.button>
                @else
                    <span></span>
                @endunless
                <x-lms.button variant="surface" size="sm" wire:click="closeInspect">Tutup</x-lms.button>
            </div>
            </div>
        @endif
    </dialog>

    {{-- Native <dialog> delete confirmation for local Tutor questions --}}
    <dialog
        id="tutor-question-delete-dialog"
        wire:ignore.self
        closedby="any"
        aria-labelledby="tutor-delete-title"
        class="lms-modal-dialog max-w-md"
        x-data="{ open: @entangle('deletingQuestionId') }"
        x-effect="
            if (open) {
                if (!$el.open) { $el.showModal(); }
            } else if ($el.open) {
                $el.close();
            }
        "
        x-on:close="if (open) { $wire.cancelDelete(); }"
    >
        @if ($deletingQuestion)
            <div class="space-y-4 p-6">
                <h2 id="tutor-delete-title" class="text-base font-extrabold text-brand-navy">
                    Hapus soal {{ $deletingQuestion->external_id ?? 'LOKAL-'.$deletingQuestion->id }}?
                </h2>
                <p class="text-sm text-muted-foreground">
                    Soal buatan lokal ini akan diarsipkan dan tidak lagi muncul pada sesi Latihan Adaptif baru. Riwayat percobaan siswa sebelumnya tetap aman.
                </p>
                <div class="flex justify-end gap-2 pt-2">
                    <x-lms.button type="button" variant="surface" size="sm" wire:click="cancelDelete">
                        Batal
                    </x-lms.button>
                    <button
                        type="button"
                        wire:click="deleteConfirmed"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-destructive px-4 text-xs font-bold text-white hover:bg-destructive-text"
                    >
                        <x-lms.icon name="trash-2" class="size-3.5" />
                        <span>Ya, Hapus Soal</span>
                    </button>
                </div>
            </div>
        @endif
    </dialog>
</div>
