<div class="space-y-6" @if (! $showPhotoModal) wire:poll.visible.4s="syncLive" @endif>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Beranda dan Peta Keterampilan</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ $student?->name ?? 'Siswa ELC' }}
                @if ($classrooms->isNotEmpty())
                    &middot; Kelas {{ $classrooms->pluck('name')->join(', ') }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-lms.button variant="surface" wire:click="openPhotoModal">
                <x-lms.icon name="camera" class="size-4" />
                <span>{{ ($studentProfile['avatar']['has_photo'] ?? false) ? 'Ubah Foto Profil' : 'Upload Foto Profil' }}</span>
            </x-lms.button>
            <x-lms.button variant="primary" :href="route('student.catalog')">
                <span>Buka Katalog Bank Soal</span>
                <x-lms.icon name="arrow-right" class="size-4" />
            </x-lms.button>
        </div>
    </div>

    @php
        $resolvedPhotoFlash = $photoFlashMessage ?: session('photo_flash');
        $resolvedPhotoWarning = $photoWarningMessage ?: session('photo_warning');
    @endphp

    @if ($resolvedPhotoFlash)
        <x-lms.alert variant="success" title="Foto Profil Diperbarui">
            <p>{{ $resolvedPhotoFlash }}</p>
        </x-lms.alert>
    @endif

    @if ($resolvedPhotoWarning)
        <x-lms.alert variant="warning" title="Catatan Hapus Background (rembg)">
            <p>{{ $resolvedPhotoWarning }}</p>
        </x-lms.alert>
    @endif

    @error('photo')
        <x-lms.alert variant="priority" title="Upload Foto Belum Berhasil">
            <p>{{ $message }}</p>
        </x-lms.alert>
    @enderror

    {{-- Primary decision focal point: Konstanta Pro Card (OVR + 7-Subtest Radar + Focus CTA) --}}
    @if ($studentProfile)
        <x-lms.student-profile-card :profile="$studentProfile" :show-practice-cta="true" />
    @endif

    {{-- Approved tutor remedial instructions (Human-in-the-Loop output) --}}
    @if ($approvedRemedials->isNotEmpty())
        <section class="space-y-3" aria-labelledby="remedial-aktif-heading">
            <h2 id="remedial-aktif-heading" class="lms-section-title">Rekomendasi Remedial dari Tutor</h2>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($approvedRemedials as $remedial)
                    <x-lms.alert variant="priority" :title="$remedial->skill->name">
                        <p class="text-brand-navy">{{ $remedial->tutor_note ?: $remedial->reason_text }}</p>
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            Disetujui oleh {{ $remedial->tutor?->name ?? 'Tutor ELC' }}
                            @if ($remedial->recommendedMaterial)
                                &middot; Materi acuan: {{ $remedial->recommendedMaterial->title }}
                            @endif
                        </p>
                    </x-lms.alert>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3-category mastery summary, status filter, and Materi filter --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter status penguasaan keterampilan">
            @php
                $filterTabs = [
                    'all' => "Semua ({$summary['total_skills']})",
                    'needs_attention' => "Perlu Perhatian ({$summary['needs_attention']})",
                    'developing' => "Sedang Berkembang ({$summary['developing']})",
                    'mastered' => "Sudah Dikuasai ({$summary['mastered']})",
                ];
            @endphp
            @foreach ($filterTabs as $tabKey => $tabLabel)
                <button
                    type="button"
                    wire:click="setStatusFilter('{{ $tabKey }}')"
                    aria-pressed="{{ $statusFilter === $tabKey ? 'true' : 'false' }}"
                    class="min-h-11 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors sm:text-sm {{ $statusFilter === $tabKey ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:border-lms-primary hover:bg-lms-primary-soft/40' }}"
                >
                    {{ $tabLabel }}
                </button>
            @endforeach
        </div>

        <div class="w-full lg:w-72">
            <label for="student-topic-filter" class="mb-1 block text-xs font-bold text-brand-navy">
                Filter Materi UTBK-SNBT
            </label>
            <select id="student-topic-filter" wire:model.live="topicFilter" class="field-input-lms">
                <option value="all">Semua Materi (7 Subtes)</option>
                <option value="playable">Hanya Submateri Siap Dilatih ({{ $summary['playable_skills'] }})</option>
                @foreach ($subjects as $subject)
                    <optgroup label="{{ $subject->name }}">
                        @foreach ($subject->topics as $topic)
                            <option value="{{ $topic->code }}">{{ $topic->code }} - {{ $topic->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
    </div>

    <p wire:loading wire:target="setStatusFilter,topicFilter" class="text-xs font-semibold text-lms-primary-strong" role="status" aria-live="polite">
        Memperbarui tampilan peta keterampilan...
    </p>

    <div wire:loading.delay.shortest wire:target="setStatusFilter,topicFilter">
        <x-lms.skeleton variant="skill-rows" :count="4" />
    </div>

    {{-- 3-Level Skill Map: Subject -> Topic -> Skill --}}
    <div wire:loading.delay.shortest.class="hidden" wire:target="setStatusFilter,topicFilter" class="space-y-6">
    @forelse ($subjects as $subject)
        @php
            $matchingTopics = $subject->topics->filter(function ($topic): bool {
                if (in_array($this->topicFilter, ['all', 'playable'], true)) {
                    return true;
                }

                return $topic->code === $this->topicFilter;
            });
        @endphp

        @if ($matchingTopics->isEmpty())
            @continue
        @endif

        <div class="space-y-4">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="lms-section-title">{{ $subject->name }}</h2>
                <span class="font-mono text-xs font-bold text-muted-foreground">{{ $subject->code }}</span>
            </div>

            @php $visibleTopicCount = 0; @endphp

            <div class="space-y-4">
                @foreach ($matchingTopics as $topic)
                    @php
                        $filteredSkills = $topic->skills->filter(function ($skill) use ($masteries): bool {
                            if ($this->topicFilter === 'playable' && (int) $skill->questions_count === 0) {
                                return false;
                            }

                            if ($this->statusFilter === 'all') {
                                return true;
                            }
                            $mastery = $masteries->get($skill->id);

                            return $mastery && $mastery->status->value === $this->statusFilter;
                        });
                    @endphp

                    @if ($filteredSkills->isNotEmpty())
                        @php $visibleTopicCount++; @endphp
                        <x-lms.card :title="$topic->name" :subtitle="$topic->description">
                            <div class="divide-y divide-border">
                                @foreach ($filteredSkills as $skill)
                                    @php
                                        $mastery = $masteries->get($skill->id);
                                        $score = $mastery ? (float) $mastery->score : 0.0;
                                        $unmetPrerequisites = $skill->prerequisites->filter(function ($prereq) use ($masteries): bool {
                                            $pm = $masteries->get($prereq->id);

                                            return ! $pm || $pm->status !== \App\Enums\MasteryStatus::Mastered;
                                        });
                                    @endphp

                                    <div class="flex flex-col gap-4 py-4 first:pt-1 last:pb-1 lg:flex-row lg:items-center lg:justify-between">
                                        <div class="min-w-0 flex-1 space-y-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="rounded-lg bg-muted px-2 py-0.5 font-mono text-xs font-bold text-brand-navy">
                                                    {{ $skill->code }}
                                                </span>
                                                <h3 class="text-sm font-bold text-brand-navy sm:text-base">
                                                    {{ $skill->name }}
                                                </h3>
                                                @if ($mastery)
                                                    <x-lms.badge-mastery :status="$mastery->status" />
                                                @else
                                                    <span class="inline-flex min-h-[26px] items-center rounded-full border border-border bg-muted px-3 py-1 text-xs font-semibold text-muted-foreground">
                                                        Belum Diuji
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between text-xs">
                                                    <span class="text-muted-foreground">
                                                        @if ($mastery)
                                                            {{ $mastery->total_attempts }} percobaan soal
                                                            @if ($mastery->last_assessed_at)
                                                                &middot; Terakhir dilatih {{ $mastery->last_assessed_at->diffForHumans() }}
                                                            @endif
                                                        @else
                                                            Belum ada riwayat pengerjaan soal pada keterampilan ini
                                                        @endif
                                                    </span>
                                                    <span class="font-bold tabular-nums text-brand-navy">
                                                        {{ $mastery ? number_format($score, 0).'%' : '0%' }}
                                                    </span>
                                                </div>

                                                <div
                                                    class="relative h-2.5 w-full overflow-hidden rounded-full bg-muted"
                                                    role="progressbar"
                                                    aria-valuenow="{{ (int) round($score) }}"
                                                    aria-valuemin="0"
                                                    aria-valuemax="100"
                                                    aria-label="Penguasaan {{ $skill->name }}: {{ (int) round($score) }} persen"
                                                >
                                                    <div
                                                        class="h-full rounded-full bg-brand-teal transition-all"
                                                        style="width: {{ min(100, max(0, $score)) }}%"
                                                    ></div>
                                                    <span
                                                        class="absolute inset-y-0 w-0.5 bg-brand-navy/60"
                                                        style="left: {{ $masteredThreshold }}%"
                                                        title="Ambang tuntas {{ $masteredThreshold }}%"
                                                    ></span>
                                                </div>
                                            </div>

                                            @if ($unmetPrerequisites->isNotEmpty())
                                                <p class="text-xs font-semibold text-priority-text">
                                                    Prasyarat belum tuntas: {{ $unmetPrerequisites->pluck('name')->join(', ') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                                            @php
                                                $hasApprovedRemedial = $approvedRemedials->contains('skill_id', $skill->id);
                                                $needsPriorityAction = $hasApprovedRemedial || ($mastery && $mastery->status === \App\Enums\MasteryStatus::NeedsAttention);
                                            @endphp
                                            @if ((int) $skill->questions_count > 0)
                                                <x-lms.button
                                                    variant="{{ $needsPriorityAction ? 'primary' : 'surface' }}"
                                                    size="sm"
                                                    :href="route('student.practice', $skill)"
                                                >
                                                    <span>{{ $hasApprovedRemedial ? 'Mulai Remedial' : 'Latih ('.$skill->questions_count.' soal)' }}</span>
                                                    <x-lms.icon name="arrow-right" class="size-3.5" />
                                                </x-lms.button>
                                            @else
                                                <span class="inline-flex min-h-10 items-center rounded-full border border-border bg-brand-off-white px-3.5 text-xs font-semibold text-muted-foreground">
                                                    Belum ada soal
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-lms.card>
                    @endif
                @endforeach
            </div>

            @if ($visibleTopicCount === 0)
                <x-lms.empty-state
                    title="Tidak ada keterampilan pada kategori ini"
                    description="Belum ada keterampilan yang masuk kategori filter tersebut. Tampilkan semua keterampilan untuk melihat peta lengkap."
                    icon="target"
                >
                    <x-slot:action>
                        <x-lms.button variant="primary" wire:click="setStatusFilter('all')">
                            Tampilkan Semua Keterampilan
                        </x-lms.button>
                    </x-slot:action>
                </x-lms.empty-state>
            @endif
        </div>
    @empty
        <x-lms.empty-state
            title="Struktur kurikulum belum tersedia"
            description="Admin belum menambahkan mata pelajaran dan unit keterampilan pada sistem."
            icon="book-open"
        />
    @endforelse
    </div>

    {{-- Modal Upload & Pengaturan Bingkai Foto Profil Siswa (Native file input + direct multipart POST, 100% kompatibel HP & Cloudflare Tunnel) --}}
    @if ($showPhotoModal)
        @php
            $existingPhotoUrl = ($studentProfile['avatar']['has_photo'] ?? false)
                ? (string) $studentProfile['avatar']['url']
                : '';
        @endphp
        @once
        <style>
            .lms-mobile-file-input {
                display: block;
                width: 100%;
                min-height: 52px;
                padding: 0.5rem;
                border: 2px dashed #007f87;
                border-radius: 12px;
                background-color: #eef9f8;
                color: #102a43;
                font-size: 0.875rem;
                font-weight: 600;
                cursor: pointer;
            }
            .lms-mobile-file-input::file-selector-button,
            .lms-mobile-file-input::-webkit-file-upload-button {
                margin-right: 0.75rem;
                padding: 0.55rem 1rem;
                border: 0;
                border-radius: 10px;
                background-color: #005f66;
                color: #ffffff;
                font-size: 0.8125rem;
                font-weight: 800;
                cursor: pointer;
            }
            .lms-mobile-file-input::file-selector-button:hover,
            .lms-mobile-file-input::-webkit-file-upload-button:hover {
                background-color: #00494f;
            }
        </style>
        @endonce
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            style="background-color: rgba(16, 42, 67, 0.56);"
            role="dialog"
            aria-modal="true"
            aria-labelledby="student-photo-modal-title"
            x-data="{
                previewUrl: @js($existingPhotoUrl),
                hasExistingPhoto: @js($existingPhotoUrl !== ''),
                frameStyle: @js($avatarFrameStyle),
                zoom: {{ (int) $avatarZoom }},
                posY: {{ (int) $avatarPosY }},
                autoRemoveBg: @js($autoRemoveBg),
                selectedName: '',
                clientError: '',
                submitting: false,
                objectUrl: null,
                onPickFile(event) {
                    this.clientError = '';
                    const file = event.target.files && event.target.files[0];
                    if (!file) {
                        this.selectedName = '';
                        return;
                    }
                    if (!file.type.startsWith('image/')) {
                        this.clientError = 'Format file harus berupa gambar (JPG, PNG, atau WebP).';
                        event.target.value = '';
                        return;
                    }
                    if (this.objectUrl) {
                        URL.revokeObjectURL(this.objectUrl);
                    }
                    this.objectUrl = URL.createObjectURL(file);
                    this.previewUrl = this.objectUrl;
                    this.selectedName = file.name;
                    if (this.autoRemoveBg || file.type === 'image/png') {
                        this.frameStyle = 'cutout';
                    } else {
                        this.frameStyle = 'framed';
                    }
                },
                async handleSubmit(event) {
                    const form = event.target;
                    const input = form.querySelector('#student-avatar-upload');
                    const file = input && input.files ? input.files[0] : null;
                    if (!file && !this.hasExistingPhoto) {
                        event.preventDefault();
                        this.clientError = 'Pilih foto dari galeri atau kamera terlebih dahulu.';
                        return;
                    }
                    this.clientError = '';
                    this.submitting = true;

                    // Auto-compress oversized smartphone camera photos (> 1.6 MB) on client canvas so upload never hits PHP 2M limit.
                    if (file && file.size > 1600000 && typeof DataTransfer !== 'undefined') {
                        event.preventDefault();
                        try {
                            const compressed = await this.compressImage(file);
                            if (compressed) {
                                const dt = new DataTransfer();
                                dt.items.add(compressed);
                                input.files = dt.files;
                            }
                        } catch (_) {
                            // Fall back to submitting original file.
                        }
                        form.submit();
                    }
                },
                compressImage(file) {
                    return new Promise((resolve) => {
                        const img = new Image();
                        const url = URL.createObjectURL(file);
                        img.onload = () => {
                            URL.revokeObjectURL(url);
                            const maxDim = 1200;
                            let w = img.naturalWidth || img.width;
                            let h = img.naturalHeight || img.height;
                            if (w > maxDim || h > maxDim) {
                                const ratio = Math.min(maxDim / w, maxDim / h);
                                w = Math.round(w * ratio);
                                h = Math.round(h * ratio);
                            }
                            const canvas = document.createElement('canvas');
                            canvas.width = w;
                            canvas.height = h;
                            const ctx = canvas.getContext('2d');
                            if (!ctx) {
                                resolve(null);
                                return;
                            }
                            ctx.drawImage(img, 0, 0, w, h);
                            const isPng = file.type === 'image/png';
                            const outMime = isPng ? 'image/png' : 'image/jpeg';
                            const outName = isPng ? 'foto-siswa.png' : 'foto-siswa.jpg';
                            canvas.toBlob((blob) => {
                                if (!blob) {
                                    resolve(null);
                                    return;
                                }
                                resolve(new File([blob], outName, { type: outMime }));
                            }, outMime, 0.86);
                        };
                        img.onerror = () => {
                            URL.revokeObjectURL(url);
                            resolve(null);
                        };
                        img.src = url;
                    });
                },
            }"
            @keydown.escape.window="$wire.closePhotoModal()"
        >
            <div
                class="flex w-full max-w-2xl flex-col overflow-hidden rounded-[24px] border border-border bg-white shadow-lift"
                style="max-height: 90dvh;"
            >
                <div class="flex shrink-0 items-center justify-between gap-3 border-b border-border px-5 py-4">
                    <div>
                        <h2 id="student-photo-modal-title" class="text-base font-extrabold text-brand-navy sm:text-lg">
                            Foto Profil Siswa
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Foto yang Anda unggah akan tampil pada kartu profil dan kartu 3D di portal Orang Tua.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closePhotoModal"
                        aria-label="Tutup dialog foto profil"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                    >
                        <x-lms.icon name="x" class="size-4" />
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route('student.photo.store') }}"
                    enctype="multipart/form-data"
                    @submit="handleSubmit($event)"
                    class="flex min-h-0 flex-1 flex-col overflow-hidden"
                >
                    @csrf
                    <input type="hidden" name="frame_style" :value="frameStyle">

                    <div class="grid min-h-0 flex-1 gap-5 overflow-y-auto p-5 sm:grid-cols-2">
                        {{-- Pratinjau Panggung 3D --}}
                        <div
                            class="order-2 flex flex-col items-center justify-between rounded-2xl p-4 text-white sm:order-1"
                            style="background: linear-gradient(155deg, #06242b 0%, #093a44 55%, #0b4c57 100%); border: 1px solid rgba(255,209,71,0.45);"
                        >
                            <div class="flex w-full items-center justify-between text-xs">
                                <span class="font-bold" style="color:#ffd147;">Pratinjau Kartu 3D</span>
                                <span style="color:#d4eceb;" x-text="frameStyle === 'cutout' ? 'Timbul PES' : 'Bingkai 3D'"></span>
                            </div>

                            <div class="my-3 flex min-h-[180px] w-full items-end justify-center sm:my-4 sm:min-h-[210px]">
                                <template x-if="previewUrl && frameStyle === 'cutout'">
                                    <img
                                        :src="previewUrl"
                                        alt="Pratinjau foto profil {{ $student?->name }}"
                                        width="190"
                                        height="204"
                                        class="object-contain"
                                        :style="'height: 204px; width: auto; max-width: 100%; filter: drop-shadow(0 16px 18px rgba(2,16,22,0.72)); transform: scale(' + (zoom / 100).toFixed(2) + '); object-position: 50% ' + posY + '%;'"
                                    >
                                </template>

                                <template x-if="previewUrl && frameStyle !== 'cutout'">
                                    <div
                                        class="overflow-hidden rounded-2xl"
                                        style="width: 164px; height: 200px; background-color:#06242b; box-shadow: 0 16px 28px -10px rgba(2,16,22,0.7), 0 0 0 1.5px rgba(255,209,71,0.5);"
                                    >
                                        <img
                                            :src="previewUrl"
                                            alt="Pratinjau foto profil {{ $student?->name }}"
                                            width="164"
                                            height="200"
                                            class="h-full w-full object-cover"
                                            :style="'transform: scale(' + (zoom / 100).toFixed(2) + '); object-position: 50% ' + posY + '%;'"
                                        >
                                    </div>
                                </template>

                                <template x-if="!previewUrl">
                                    <div class="flex flex-col items-center justify-end text-center">
                                        <svg
                                            viewBox="0 0 220 260"
                                            width="176"
                                            height="208"
                                            style="height:192px;width:auto;filter:drop-shadow(0 16px 18px rgba(2,16,22,0.72));"
                                            role="img"
                                            aria-label="Siluet studio siswa {{ $student?->name }}"
                                        >
                                            <defs>
                                                <linearGradient id="modalSilBody" x1="0" y1="0" x2="0.8" y2="1">
                                                    <stop offset="0%" stop-color="#1c7a84" />
                                                    <stop offset="55%" stop-color="#0d4a54" />
                                                    <stop offset="100%" stop-color="#06242b" />
                                                </linearGradient>
                                                <linearGradient id="modalSilRim" x1="0" y1="0" x2="1" y2="1">
                                                    <stop offset="0%" stop-color="#ffd147" stop-opacity="0.95" />
                                                    <stop offset="100%" stop-color="#6ee7b7" stop-opacity="0.32" />
                                                </linearGradient>
                                            </defs>
                                            <circle cx="110" cy="76" r="42" fill="url(#modalSilBody)" stroke="url(#modalSilRim)" stroke-width="2.5" />
                                            <path d="M32 252 C34 184, 62 146, 110 146 C158 146, 186 184, 188 252 Z" fill="url(#modalSilBody)" stroke="url(#modalSilRim)" stroke-width="2.5" />
                                            <path d="M84 150 L110 182 L136 150" fill="none" stroke="#ffd147" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                                            <rect x="78" y="196" width="64" height="28" rx="8" fill="#06242b" stroke="#ffd147" stroke-width="1.5" />
                                            <text x="110" y="215" text-anchor="middle" fill="#ffd147" font-size="13" font-weight="800" font-family="Arial, sans-serif">{{ $studentProfile['initials'] ?? 'EL' }}</text>
                                        </svg>
                                        <span class="mt-2 text-xs" style="color:#d4eceb;">Siluet bawaan (belum ada foto)</span>
                                    </div>
                                </template>
                            </div>

                            <p class="text-center text-xs" style="color:#d4eceb;">
                                Foto kamera HP berukuran besar otomatis diperkecil agar unggahan tetap cepat dan stabil.
                            </p>
                        </div>

                        {{-- Kontrol Upload & Posisi (tampil di atas pada HP agar langsung terlihat) --}}
                        <div class="order-1 flex flex-col justify-between gap-4 sm:order-2">
                            <div class="space-y-4">
                                <div>
                                    <label for="student-avatar-upload" class="mb-1.5 block text-xs font-bold text-brand-navy">
                                        Pilih Foto dari Galeri atau Kamera (JPG, PNG, WebP)
                                    </label>
                                    <input
                                        id="student-avatar-upload"
                                        name="photo"
                                        type="file"
                                        accept="image/*"
                                        @change="onPickFile($event)"
                                        class="lms-mobile-file-input"
                                    >
                                    <p x-show="selectedName" style="display: none; color: #047857;" class="mt-1.5 truncate text-xs font-bold" x-text="'Terpilih: ' + selectedName"></p>
                                    <p x-show="clientError" style="display: none" role="alert" class="mt-1.5 text-xs font-bold text-destructive-text" x-text="clientError"></p>
                                </div>

                                <label
                                    for="auto-remove-bg-toggle"
                                    class="flex min-h-11 items-start gap-2.5 rounded-xl border border-border bg-brand-off-white px-3 py-2.5 text-xs"
                                >
                                    <input
                                        id="auto-remove-bg-toggle"
                                        name="auto_remove_bg"
                                        type="checkbox"
                                        value="1"
                                        x-model="autoRemoveBg"
                                        class="mt-0.5 size-4 shrink-0"
                                        style="accent-color: #007f87;"
                                    >
                                    <span class="space-y-0.5">
                                        <span class="block font-bold text-brand-navy">Hapus background otomatis (rembg)</span>
                                        <span class="block text-muted-foreground">
                                            Memotong latar foto menjadi PNG transparan gaya timbul PES saat disimpan.
                                        </span>
                                    </span>
                                </label>

                                <div>
                                    <p class="mb-1.5 text-xs font-bold text-brand-navy">Gaya Tampilan Foto</p>
                                    <div class="grid grid-cols-2 gap-2" role="group" aria-label="Pilih gaya tampilan foto">
                                        <button
                                            type="button"
                                            @click="frameStyle = 'framed'"
                                            :aria-pressed="(frameStyle === 'framed').toString()"
                                            :class="frameStyle === 'framed' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:border-lms-primary'"
                                            class="min-h-11 rounded-xl border px-3 text-xs font-bold transition-colors"
                                        >
                                            Bingkai 3D
                                        </button>
                                        <button
                                            type="button"
                                            @click="frameStyle = 'cutout'"
                                            :aria-pressed="(frameStyle === 'cutout').toString()"
                                            :class="frameStyle === 'cutout' ? 'border-[#082E36] bg-[#082E36] text-white' : 'border-border bg-white text-brand-navy hover:border-lms-primary'"
                                            class="min-h-11 rounded-xl border px-3 text-xs font-bold transition-colors"
                                        >
                                            Timbul PES (PNG)
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <div>
                                        <div class="mb-1 flex items-center justify-between text-xs">
                                            <label for="avatar-zoom-range" class="font-bold text-brand-navy">Perbesar Foto</label>
                                            <span class="font-bold tabular-nums text-lms-primary-strong" x-text="zoom + '%'"></span>
                                        </div>
                                        <input
                                            id="avatar-zoom-range"
                                            name="zoom"
                                            type="range"
                                            min="100"
                                            max="160"
                                            step="5"
                                            x-model.number="zoom"
                                            class="w-full"
                                            style="accent-color: #007f87;"
                                        >
                                    </div>

                                    <div>
                                        <div class="mb-1 flex items-center justify-between text-xs">
                                            <label for="avatar-posy-range" class="font-bold text-brand-navy">Posisi Vertikal Wajah</label>
                                            <span class="font-bold tabular-nums text-lms-primary-strong" x-text="posY + '%'"></span>
                                        </div>
                                        <input
                                            id="avatar-posy-range"
                                            name="pos_y"
                                            type="range"
                                            min="0"
                                            max="100"
                                            step="5"
                                            x-model.number="posY"
                                            class="w-full"
                                            style="accent-color: #007f87;"
                                        >
                                    </div>
                                </div>
                            </div>

                            <p
                                x-show="submitting"
                                style="display: none"
                                role="status"
                                aria-live="polite"
                                class="rounded-xl border border-lms-primary/30 bg-lms-primary-soft px-3 py-2 text-xs font-semibold text-lms-primary-strong"
                                x-text="autoRemoveBg ? 'Mengunggah foto dan menghapus background otomatis dengan rembg (pertama kali butuh beberapa detik)...' : 'Mengunggah dan menyimpan foto profil...'"
                            ></p>
                        </div>
                    </div>

                    {{-- Sticky Footer Action Bar agar tombol Simpan selalu terlihat di HP --}}
                    <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-border bg-brand-off-white px-5 py-3">
                        @if ($studentProfile['avatar']['has_photo'] ?? false)
                            <button
                                type="submit"
                                form="delete-student-photo-form"
                                :disabled="submitting"
                                class="min-h-11 rounded-xl px-3.5 text-xs font-bold text-white transition-colors"
                                style="background-color:#b91c1c;"
                            >
                                Hapus Foto
                            </button>
                        @else
                            <span></span>
                        @endif

                        <div class="flex items-center gap-2">
                            <x-lms.button variant="surface" size="sm" type="button" wire:click="closePhotoModal">
                                Batal
                            </x-lms.button>
                            <x-lms.button variant="primary" size="sm" type="submit" ::disabled="submitting">
                                <span x-show="!submitting">Simpan Foto</span>
                                <span x-show="submitting" style="display: none">Memproses...</span>
                            </x-lms.button>
                        </div>
                    </div>
                </form>

                @if ($studentProfile['avatar']['has_photo'] ?? false)
                    <form id="delete-student-photo-form" method="POST" action="{{ route('student.photo.destroy') }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
