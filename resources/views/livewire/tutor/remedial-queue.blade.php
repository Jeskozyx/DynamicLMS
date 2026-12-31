<div class="space-y-6" @if ($activeDecisionId === null) wire:poll.visible.4s="syncLive" @endif>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Antrean Keputusan Remedial</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Sistem menyarankan tindak lanjut berdasarkan riwayat jawaban siswa; tutor tetap memegang keputusan akhir (Human-in-the-Loop).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-lms.button variant="surface" :href="route('tutor.classes')">
                <span>Pantauan Kelas ELC</span>
            </x-lms.button>
            <x-lms.button variant="surface" :href="route('tutor.questions')">
                <span>Bank Soal &amp; Q-Matrix</span>
                <x-lms.icon name="arrow-right" class="size-4" />
            </x-lms.button>
        </div>
    </div>

    @if ($feedbackBanner)
        <x-lms.alert variant="success" title="Keputusan Tersimpan">
            {{ $feedbackBanner }}
        </x-lms.alert>
    @endif

    {{-- Primary decision area: Human-in-the-Loop Remedial Queue --}}
    <section class="space-y-4" aria-labelledby="antrean-remedial-heading">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 id="antrean-remedial-heading" class="lms-section-title">
                Daftar Rekomendasi Remedial
            </h2>
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status antrean remedial">
                <button
                    type="button"
                    wire:click="setStatusTab('pending')"
                    aria-pressed="{{ $statusTab === 'pending' ? 'true' : 'false' }}"
                    class="min-h-10 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors sm:text-sm {{ $statusTab === 'pending' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/40' }}"
                >
                    Menunggu Keputusan ({{ $pendingCount }})
                </button>
                <button
                    type="button"
                    wire:click="setStatusTab('decided')"
                    aria-pressed="{{ $statusTab === 'decided' ? 'true' : 'false' }}"
                    class="min-h-10 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors sm:text-sm {{ $statusTab === 'decided' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/40' }}"
                >
                    Sudah Diputuskan
                </button>
                <button
                    type="button"
                    wire:click="setStatusTab('all')"
                    aria-pressed="{{ $statusTab === 'all' ? 'true' : 'false' }}"
                    class="min-h-10 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors sm:text-sm {{ $statusTab === 'all' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:bg-lms-primary-soft/40' }}"
                >
                    Semua
                </button>
            </div>
        </div>

        <p wire:loading wire:target="setStatusTab,startDecision,cancelDecision,submitDecision" class="text-xs font-semibold text-lms-primary-strong" aria-live="polite">
            Memproses data antrean remedial...
        </p>

        @if ($recommendations->isEmpty())
            <x-lms.empty-state
                title="Tidak ada rekomendasi remedial pada tab ini"
                description="Semua rekomendasi siswa pada kategori ini telah ditinjau. Anda dapat memeriksa riwayat keputusan atau mengecek cakupan bank soal."
                icon="circle-check"
            >
                <x-slot:action>
                    @if ($statusTab !== 'all')
                        <x-lms.button variant="surface" wire:click="setStatusTab('all')">
                            Lihat Semua Riwayat Remedial
                        </x-lms.button>
                    @endif
                </x-slot:action>
            </x-lms.empty-state>
        @else
            <div class="space-y-4">
                @foreach ($recommendations as $item)
                    @php
                        $statusBadgeClass = match ($item->status) {
                            \App\Enums\RemedialStatus::Pending => 'bg-priority-bg text-priority-text border-priority-text/30',
                            \App\Enums\RemedialStatus::Approved => 'bg-lms-primary-soft text-lms-primary-strong border-lms-primary/30',
                            \App\Enums\RemedialStatus::Adjusted => 'bg-lms-secondary-soft text-brand-navy border-amber-400/70',
                            \App\Enums\RemedialStatus::Rejected => 'bg-muted text-muted-foreground border-border',
                        };
                    @endphp
                    <article class="card-lms space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-brand-navy">{{ $item->student->name }}</h3>
                                    @if ($item->student->student_code)
                                        <span class="font-mono text-xs text-muted-foreground">{{ $item->student->student_code }}</span>
                                    @endif
                                    @if ($item->student->classrooms->isNotEmpty())
                                        <span class="rounded-lg bg-muted px-2 py-0.5 text-xs font-semibold text-brand-navy">
                                            {{ $item->student->classrooms->pluck('name')->join(', ') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm font-semibold text-lms-primary-strong">
                                    {{ $item->skill->name }} ({{ $item->skill->topic->name }})
                                </p>
                            </div>

                            <span class="inline-flex min-h-[26px] items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $statusBadgeClass }}">
                                {{ $item->status->label() }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-border bg-brand-off-white p-3.5 text-sm">
                            <p class="text-xs font-bold uppercase tracking-wide text-muted-foreground">Alasan Saran Sistem</p>
                            <p class="mt-1 leading-relaxed text-brand-navy">{{ $item->reason_text }}</p>
                            @if ($item->recommendedMaterial)
                                <p class="mt-2 text-xs font-semibold text-lms-primary-strong">
                                    Materi disarankan: {{ $item->recommendedMaterial->title }}
                                </p>
                            @endif
                        </div>

                        @if ($item->tutor_note)
                            <div class="rounded-xl border border-lms-primary/25 bg-lms-primary-soft/40 p-3.5 text-sm">
                                <p class="text-xs font-bold text-lms-primary-strong">
                                    Catatan Tutor ({{ $item->tutor?->name ?? 'Tutor' }})
                                </p>
                                <p class="mt-1 text-brand-navy">{{ $item->tutor_note }}</p>
                            </div>
                        @endif

                        @if ($activeDecisionId === $item->id)
                            <form wire:submit="submitDecision" class="space-y-3 border-t border-border pt-4">
                                @if ($decisionType === 'adjusted' && $materials->isNotEmpty())
                                    <div>
                                        <label for="remedial-material-{{ $item->id }}" class="mb-1.5 block text-xs font-bold text-brand-navy">
                                            Pilih Paket Materi Remedial
                                        </label>
                                        <select
                                            id="remedial-material-{{ $item->id }}"
                                            wire:model="selectedMaterialId"
                                            class="field-input-lms"
                                        >
                                            <option value="">Tetap gunakan materi saran sistem</option>
                                            @foreach ($materials as $material)
                                                <option value="{{ $material->id }}">
                                                    [{{ $material->topic->name }}] {{ $material->title }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div>
                                    <label for="tutor-note-{{ $item->id }}" class="mb-1.5 block text-xs font-bold text-brand-navy">
                                        @if ($decisionType === 'approved')
                                            Catatan pendampingan untuk siswa (opsional)
                                        @elseif ($decisionType === 'adjusted')
                                            Catatan penyesuaian paket atau fokus remedial (wajib)
                                        @else
                                            Alasan penundaan atau penolakan rekomendasi (wajib)
                                        @endif
                                    </label>
                                    <textarea
                                        id="tutor-note-{{ $item->id }}"
                                        wire:model="tutorNote"
                                        rows="3"
                                        placeholder="Tulis arahan konkret untuk tindak lanjut siswa..."
                                        class="field-input-lms min-h-24"
                                        @if ($decisionType !== 'approved') required @endif
                                    ></textarea>
                                    @error('tutorNote')
                                        <p role="alert" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-lms.button type="submit" variant="primary" size="sm">
                                        Simpan Keputusan
                                    </x-lms.button>
                                    <x-lms.button type="button" variant="ghost" size="sm" wire:click="cancelDecision">
                                        Batal
                                    </x-lms.button>
                                </div>
                            </form>
                        @else
                            <div class="flex flex-wrap items-center gap-2 border-t border-border pt-3.5">
                                <x-lms.button
                                    variant="primary"
                                    size="sm"
                                    wire:click="startDecision({{ $item->id }}, 'approved')"
                                >
                                    Setujui &amp; Kirim ke Siswa
                                </x-lms.button>
                                <x-lms.button
                                    variant="surface"
                                    size="sm"
                                    wire:click="startDecision({{ $item->id }}, 'adjusted')"
                                >
                                    Sesuaikan Catatan
                                </x-lms.button>
                                <x-lms.button
                                    variant="ghost"
                                    size="sm"
                                    wire:click="startDecision({{ $item->id }}, 'rejected')"
                                >
                                    Tunda / Tolak
                                </x-lms.button>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Supporting operational context: students needing attention + ungraded submissions --}}
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-lms.card
                title="Siswa pada Kategori Perlu Perhatian"
                subtitle="Diurutkan dari skor penguasaan terendah berdasarkan riwayat jawaban nyata."
            >
                @if ($attentionMasteries->isEmpty())
                    <p class="text-sm text-muted-foreground">Belum ada siswa dengan skor penguasaan di bawah 50%.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[30rem] border-collapse text-left text-sm">
                            <thead>
                                <tr class="bg-brand-navy text-xs uppercase text-white">
                                    <th class="rounded-tl-lg px-4 py-3 font-bold">Siswa</th>
                                    <th class="px-4 py-3 font-bold">Keterampilan</th>
                                    <th class="px-4 py-3 font-bold">Skor</th>
                                    <th class="rounded-tr-lg px-4 py-3 font-bold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($attentionMasteries as $row)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-brand-navy">{{ $row->student->name }}</td>
                                        <td class="px-4 py-3 text-muted-foreground">{{ $row->skill->name }}</td>
                                        <td class="px-4 py-3 font-bold tabular-nums text-brand-navy">{{ number_format($row->score, 0) }}%</td>
                                        <td class="px-4 py-3">
                                            <x-lms.badge-mastery :status="$row->status" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-lms.card>
        </div>

        <div class="space-y-5">
            <x-lms.card title="Antrean Tugas Belum Dinilai">
                @if ($ungradedSubmissions->isEmpty())
                    <p class="text-sm text-muted-foreground">Tidak ada berkas tugas yang menunggu penilaian.</p>
                @else
                    <ul class="divide-y divide-border text-sm">
                        @foreach ($ungradedSubmissions as $submission)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <p class="font-bold text-brand-navy">{{ $submission->student->name }}</p>
                                <p class="text-xs text-muted-foreground">{{ $submission->assignment->title }}</p>
                                <p class="mt-1 text-xs font-semibold text-lms-primary-strong">
                                    {{ $submission->status->label() }}
                                    @if ($submission->submitted_at)
                                        &middot; {{ $submission->submitted_at->diffForHumans() }}
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-lms.card>

            <x-lms.card title="Kelas ELC Terdaftar">
                <ul class="divide-y divide-border text-sm">
                    @foreach ($classrooms as $classroom)
                        <li class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0">
                            <span class="font-bold text-brand-navy">{{ $classroom->name }}</span>
                            <span class="text-xs font-semibold tabular-nums text-muted-foreground">
                                {{ $classroom->students_count }} siswa &middot; {{ $classroom->tutors_count }} tutor
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-lms.card>
        </div>
    </div>
</div>
