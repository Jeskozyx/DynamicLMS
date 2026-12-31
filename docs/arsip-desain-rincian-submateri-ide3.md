# Cadangan Desain 3: Panel Kanan 2 Tab (Jaring Radar <-> Rincian Submateri Penuh)

Dokumen ini menyimpan rancangan lengkap **Desain 3** untuk tampilan rincian submateri pada kartu profil **Gaya Scout FM** (`resources/views/components/lms/profile-card-fm.blade.php`), sebagai cadangan bila di masa depan tim menginginkan tata letak yang menghilangkan kotak rincian bawah sepenuhnya.

## Konsep Utama Desain 3

- **Sisi Kiri (`minmax(0, 1fr)`):** Hanya menampilkan 2 kotak kelompok atribut (**Tes Potensi Skolastik** 4 subtes dan **Tes Literasi & Penalaran** 3 subtes + **Tren Akurasi Latihan**) serta strip **Catatan Pembinaan** di bawahnya. Tidak ada kotak rincian submateri kecil di bawah tabel.
- **Sisi Kanan (`540px`, tinggi penuh `lg:h-[468px]`):** Panel tunggal dengan **2 tab** (`role="tablist"`):
  1. **Tab `Jaring Radar`:** Menampilkan jaring 7 subtes berukuran penuh (`max-w-[320px]`) beserta legenda ambang tuntas `75`. Saat kursor diarahkan ke subtes di kiri, titik di radar tetap tersorot.
  2. **Tab `Rincian [KODE] (X/Y)`:** Otomatis aktif ketika pengguna mengklik salah satu subtes di kiri atau di jaring radar, menampilkan seluruh submateri teruji (4 sampai 13 submateri pada `PM`) dalam grid 2 kolom berkapasitas tinggi penuh dengan bar progres, rasio `benar/total`, dan perubahan per sesi.

## Kapan Desain 3 Cocok Dipakai

- Ketika ingin tampilan awal kartu profil yang paling lapang dan minim kepadatan visual.
- Ketika Radar dan daftar 13 submateri tidak harus dilihat bersamaan dalam satu waktu.

## Kerangka Implementasi Cadangan (Blade + Alpine.js)

Tambahkan properti `fmRightTab: 'radar'` di `x-data` milik `resources/views/components/lms/student-profile-card.blade.php`, ubah klik baris subtes di Mode D agar memanggil `fmRightTab = 'detail'`, lalu ganti struktur grid utama `profile-card-fm.blade.php` dengan pola berikut:

```blade
<div x-show="!showTable" class="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,1fr)_520px] items-stretch">
    {{-- Kiri: Kelompok TPS & Literasi + Tren + Catatan Pembinaan (tanpa kotak rincian bawah) --}}
    <div class="flex min-w-0 flex-col justify-between gap-3.5">
        <div class="grid min-w-0 gap-3.5 md:grid-cols-2">
            {{-- Kotak TPS (4 subtes) & Kotak Literasi (3 subtes + Tren Akurasi Latihan) --}}
        </div>
        {{-- Strip Catatan Pembinaan + CTA Latihan Adaptif opsional --}}
    </div>

    {{-- Kanan: Panel 2 Tab (Jaring Radar <-> Rincian Submateri Penuh) --}}
    <div class="flex flex-col rounded-2xl border border-lms-primary/30 bg-brand-off-white p-3.5 lg:h-[468px]">
        <div class="flex shrink-0 items-center justify-between gap-2 border-b border-border pb-2.5">
            <div role="tablist" aria-label="Pilih tampilan jaring atau rincian submateri" class="inline-flex rounded-xl border border-border bg-white p-1">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(fmRightTab === 'radar').toString()"
                    @click="fmRightTab = 'radar'"
                    :class="fmRightTab === 'radar' ? 'bg-[#062e36] text-lms-secondary' : 'text-brand-navy hover:bg-brand-off-white'"
                    class="min-h-11 rounded-lg px-3.5 text-xs font-extrabold transition-colors"
                >
                    Jaring Radar
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(fmRightTab === 'detail').toString()"
                    @click="fmRightTab = 'detail'"
                    :class="fmRightTab === 'detail' ? 'bg-[#062e36] text-lms-secondary' : 'text-brand-navy hover:bg-brand-off-white'"
                    class="min-h-11 rounded-lg px-3.5 text-xs font-extrabold transition-colors"
                >
                    <span x-text="fmActiveAxis ? ('Rincian ' + fmActiveAxis.code + ' (' + fmActiveAxis.assessed_count + '/' + fmActiveAxis.skill_count + ')') : 'Rincian Subtes'"></span>
                </button>
            </div>
        </div>

        {{-- Konten Tab 1: SVG Jaring 7 Subtes --}}
        <div x-show="fmRightTab === 'radar'" class="flex flex-1 flex-col items-center justify-center py-2">
            {{-- Inline SVG 360x360 radar + legenda --}}
        </div>

        {{-- Konten Tab 2: Daftar Lengkap Submateri (2 kolom, ruang vertikal penuh) --}}
        <div x-show="fmRightTab === 'detail'" style="display: none" class="flex min-h-0 flex-1 flex-col gap-2.5 pt-2.5">
            <template x-if="fmActiveAxis">
                <div class="flex min-h-0 flex-1 flex-col gap-2.5">
                    {{-- Header ringkas subtes + skor + perubahan --}}
                    <div class="min-h-0 flex-1 overflow-y-auto pr-0.5">
                        <ul class="grid gap-2 sm:grid-cols-2">
                            <template x-for="sub in fmActiveAxis.skills" :key="sub.code">
                                <li class="rounded-xl border border-border bg-white px-2.5 py-2 text-xs">
                                    {{-- Nama, badge skor merah-ke-hijau, progress bar, benar/total, perubahan --}}
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
```

## Referensi Pratinjau Interaktif

Prototipe HTML interaktif yang menampilkan perbandingan Desain 1, Desain 2 (yang aktif dipakai saat ini), dan Desain 3 tersedia pada riwayat artefak sesi (`referensi-rincian-submateri-scout-fm.html`).
