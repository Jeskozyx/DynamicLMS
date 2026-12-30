<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="lms-page-title">Kelas ELC dan Relasi Akun</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Direktori kelas 10/11/12 ELC, penempatan tutor dan siswa, serta pemetaan akun Orang Tua ke siswa terkait.
            </p>
        </div>
        <x-lms.button variant="surface" :href="route('admin.dashboard')">
            <x-lms.icon name="chevron-left" class="size-4" />
            <span>Kembali ke Ringkasan</span>
        </x-lms.button>
    </div>

    <x-lms.card title="Filter Kelas dan Siswa">
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="admin-class-search" class="mb-1 block text-xs font-bold text-brand-navy">
                    Cari nama kelas, nama siswa, atau kode ELC
                </label>
                <input
                    id="admin-class-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Contoh: 12 ELC, Nadia, ELC12-001..."
                    class="field-input-lms"
                >
            </div>
            <div>
                <label for="admin-level-filter" class="mb-1 block text-xs font-bold text-brand-navy">Jenjang</label>
                <select id="admin-level-filter" wire:model.live="levelFilter" class="field-input-lms">
                    <option value="all">Semua Jenjang</option>
                    <option value="12">Kelas 12</option>
                    <option value="11">Kelas 11</option>
                    <option value="10">Kelas 10</option>
                </select>
            </div>
        </div>
        <p wire:loading class="mt-2 text-xs font-semibold text-lms-primary-strong" aria-live="polite">
            Memperbarui daftar kelas ELC...
        </p>
    </x-lms.card>

    @if ($classrooms->isEmpty())
        <x-lms.empty-state
            title="Tidak ada kelas yang cocok dengan pencarian"
            description="Coba gunakan kata kunci lain atau tampilkan semua jenjang kelas ELC."
            icon="users"
        >
            <x-slot:action>
                <x-lms.button variant="primary" size="sm" wire:click="resetFilters">
                    Tampilkan Semua Kelas
                </x-lms.button>
            </x-slot:action>
        </x-lms.empty-state>
    @else
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($classrooms as $classroom)
                <x-lms.card :title="$classroom->name" :subtitle="'Jenjang Kelas '.$classroom->level.' · Tahun Ajaran '.$classroom->academic_year">
                    <div class="space-y-4 text-sm">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-muted-foreground">Tutor Pengampu</p>
                            <ul class="mt-1.5 space-y-1">
                                @forelse ($classroom->tutors as $tutor)
                                    <li class="font-semibold text-lms-primary-strong">{{ $tutor->name }}</li>
                                @empty
                                    <li class="text-muted-foreground">Belum ada tutor ditugaskan.</li>
                                @endforelse
                            </ul>
                        </div>

                        <div class="border-t border-border pt-3">
                            <p class="text-xs font-bold uppercase tracking-wide text-muted-foreground">
                                Daftar Siswa ({{ $classroom->students->count() }})
                            </p>
                            <ul class="mt-2 divide-y divide-border">
                                @forelse ($classroom->students as $student)
                                    <li class="flex flex-wrap items-center justify-between gap-2 py-2 first:pt-0 last:pb-0">
                                        <div>
                                            <span class="block font-semibold text-brand-navy">{{ $student->name }}</span>
                                            <span class="font-mono text-xs text-muted-foreground">{{ $student->student_code ?? '-' }}</span>
                                        </div>
                                        <button
                                            type="button"
                                            @click="$dispatch('lms-open-admin-profile')"
                                            wire:click="inspectStudentProfile({{ $student->id }})"
                                            class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-border bg-brand-off-white px-3.5 text-xs font-bold text-lms-primary-strong transition-colors hover:border-lms-primary hover:bg-lms-primary-soft"
                                        >
                                            <x-lms.icon name="target" class="size-3.5" />
                                            <span>Kartu Profil</span>
                                        </button>
                                    </li>
                                @empty
                                    <li class="py-2 text-muted-foreground">Belum ada siswa di kelas ini.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </x-lms.card>
            @endforeach
        </div>
    @endif

    <x-lms.card
        title="Pemetaan Relasi Orang Tua dan Siswa"
        subtitle="Menjadi dasar isolasi data portal Orang Tua agar setiap orang tua hanya mengakses data anaknya sendiri."
    >
        <div class="overflow-x-auto">
            <table class="w-full min-w-[32rem] border-collapse text-left text-sm">
                <thead>
                    <tr class="bg-brand-navy text-xs uppercase text-white">
                        <th class="rounded-tl-lg px-4 py-3 font-bold">Akun Orang Tua</th>
                        <th class="px-4 py-3 font-bold">Email</th>
                        <th class="rounded-tr-lg px-4 py-3 font-bold">Siswa Terhubung</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($parents as $parent)
                        <tr>
                            <td class="px-4 py-3 font-bold text-brand-navy">{{ $parent->name }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ $parent->email }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($parent->children as $child)
                                        <span class="inline-flex items-center gap-1 rounded-full border border-border bg-lms-primary-soft/60 px-3 py-0.5 text-xs font-semibold text-lms-primary-strong">
                                            {{ $child->name }}
                                            @if ($child->classrooms->isNotEmpty())
                                                ({{ $child->classrooms->first()->name }})
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-lms.card>

    {{-- Native <dialog> modal displaying the FIFA/PES Konstanta Pro Card for Admin inspection --}}
    <dialog
        id="admin-student-profile-dialog"
        wire:ignore.self
        closedby="any"
        aria-labelledby="admin-profile-dialog-title"
        class="lms-modal-dialog lms-modal-dialog-wide"
        x-data="{ open: @entangle('inspectedStudentId'), loading: false }"
        @lms-open-admin-profile.window="loading = true; if (!$el.open) { $el.showModal(); }"
        x-effect="
            if (open) {
                loading = false;
                if (!$el.open) { $el.showModal(); }
            } else if (!loading && $el.open) {
                $el.close();
            }
        "
        x-on:close="loading = false; if (open) { $wire.closeStudentProfile(); }"
    >
        <div x-show="loading" style="display: none" class="flex min-h-0 flex-1 flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-lms-primary-strong">
                        Inspeksi Profil Kompetensi Individu
                    </p>
                    <p role="status" aria-live="polite" class="text-base font-extrabold text-brand-navy sm:text-lg">
                        Memuat kartu profil siswa...
                    </p>
                </div>
                <button
                    type="button"
                    @click="loading = false; $el.closest('dialog').close()"
                    aria-label="Tutup kartu profil siswa"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="x" class="size-4" />
                </button>
            </div>
            <div class="overflow-y-auto bg-lms-canvas p-4 sm:p-6">
                <x-lms.skeleton variant="pro-card" />
            </div>
        </div>

        @if ($inspectedProfile)
            <div x-show="!loading" class="flex min-h-0 flex-1 flex-col">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-lms-primary-strong">
                            Inspeksi Profil Kompetensi Individu
                        </p>
                        <h2 id="admin-profile-dialog-title" class="text-base font-extrabold text-brand-navy sm:text-lg">
                            Kartu Profil {{ $inspectedProfile['student']->name }}
                        </h2>
                    </div>
                    <button
                        type="button"
                        wire:click="closeStudentProfile"
                        aria-label="Tutup kartu profil siswa"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                    >
                        <x-lms.icon name="x" class="size-4" />
                    </button>
                </div>

                <div class="overflow-y-auto bg-lms-canvas p-4 sm:p-6">
                    <x-lms.student-profile-card :profile="$inspectedProfile" :show-practice-cta="false" />
                </div>

                <div class="flex justify-end border-t border-border bg-brand-off-white px-5 py-3.5 sm:px-6">
                    <x-lms.button type="button" variant="surface" size="sm" wire:click="closeStudentProfile">
                        Tutup
                    </x-lms.button>
                </div>
            </div>
        @endif
    </dialog>
</div>
