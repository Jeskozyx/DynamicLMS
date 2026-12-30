# Rencana Fitur Advance: Dynamic LMS Konstanta Education

Dokumen ini mencatat daftar pengembangan lanjutan (*advance features*) yang berada di luar lingkup minimum *prototype* awal, disusun dari masukan narasumber (Kak Farid, Konstanta Education), arsitektur yang sudah disiapkan pada [spesifikasi-teknis.md](./spesifikasi-teknis.md), serta struktur kurikulum UTBK-SNBT 2026 di [materi.md](./materi.md).

Tujuan pemisahan dokumen ini adalah menjaga implementasi inti skripsi tetap fokus, terukur, dan stabil saat pengujian, sekaligus menyediakan cetak biru teknis siap eksekusi untuk tahap pengembangan berikutnya atau bagian **Saran Pengembangan** pada Bab V skripsi.

---

## 1. Referensi Visi Narasumber (Analogi Rating Pemain PES / FIFA / Football Manager)

> "Kalau Personalized Learning fokusnya pada INDIVIDU SISWA. Dianalogikan seperti patch rating pemain di game bola (PES/FIFA): misal overall 83 naik jadi 85/86 seiring perkembangan skill. Ketika status personalized siswa disinkronisasikan secara real-time dengan engine adaptive konten, itulah yang disebut DYNAMIC LMS."
>
> "Personalized learning meninjau profil kompetensi diri tiap individu siswa (person-to-person) dalam bentuk peta kompetensi (skill map), dianalogikan narasumber seperti atribut kemampuan pemain pada gim simulasi sepak bola (PES/Football Manager) yang nilainya naik-turun pada tiap indikator keterampilan (misalnya nilai SPLTV, Statistika, atau Bangun Ruang). Ketika profil personal siswa pada suatu kompetensi meningkat, mesin adaptif otomatis menaikkan tantangan soal. Sinkronisasi berkelanjutan antara profil personalized dan mesin adaptive inilah yang membentuk Dynamic LMS."

---

## 2. Daftar Fitur Advance & Cetak Biru Teknis

### A1. Kartu Profil Kompetensi ala FIFA/PES (`Overall Rating`, Radar Chart 7 Subtes, & Patch Delta)

**Tujuan:** Memvisualisasikan profil kompetensi individu siswa layaknya kartu atribut pemain sepak bola agar perkembangan diri terasa nyata, memotivasi, dan terbaca dalam sekali pandang oleh Siswa, Tutor, maupun Orang Tua.

**Komponen yang akan dibangun:**
1. **Overall Rating (`OVR`):**
   - Angka ringkasan `0-100` pada bagian atas beranda `/siswa` yang dihitung dari rata-rata submateri yang sudah diuji (atau rata-rata 7 subtes UTBK-SNBT).
   - Dilengkapi indikator perubahan (*patch delta*), misalnya `OVR 83 (+2 dari sesi terakhir)`, berwarna hijau teal saat naik dan pink/merah lembut saat turun.
2. **Radar / Spider Chart 7 Materi UTBK-SNBT (`PU`, `PPU`, `PBM`, `PK`, `LBI`, `LBE`, `PM`):**
   - Dirender sebagai **inline Blade SVG** ringan tanpa pustaka chart eksternal yang berat, dengan sumbu 7 subtes sesuai [materi.md](./materi.md).
   - Wajib menyertakan tombol aksesibel **`Lihat sebagai tabel`** / **`Lihat sebagai radar`** (mengikuti pola WCAG AA pada grafik tren Orang Tua di [desain-sistem-fe.md](./desain-sistem-fe.md)).
3. **Real-Time Patch Rating Feedback saat Latihan:**
   - Pada `AdaptivePracticePlayer`, setiap kali siswa mengirim jawaban, tampilkan transisi skor keterampilan secara eksplisit, misalnya `Rating PK-BIL: 75 -> 80 (+5)`.
   - **Perubahan data minimal:** simpan `previous_score` di kolom `calculation_meta_json` (atau kolom `previous_score` pada tabel `student_skill_masteries`) setiap kali `MasteryService::recalculateForStudentSkill()` dijalankan.

---

### A2. Sinkronisasi Dua Arah Profil Personal <-> Mesin Adaptif Antar-Sesi

**Tujuan:** Mewujudkan sinkronisasi berkelanjutan antar-sesi sehingga siswa yang profil ratingnya sudah tinggi tidak selalu mengulang dari tantangan dasar, sedangkan siswa yang sedang melemah otomatis mendapat pemulihan fondasi.

**Aturan transisi yang direncanakan:**
- **Sesi pertama (submateri berstatus `Belum Diuji`):** tetap dimulai di level **`Sedang`** sesuai batasan naskah skripsi.
- **Sesi lanjutan (bila mode sinkronisasi profil diaktifkan Admin):**
  - Rating **`Sudah Dikuasai` (>= 75)** -> sesi baru langsung dibuka pada level **`Sulit`** untuk mempertahankan tantangan.
  - Rating **`Sedang Berkembang` (50-74)** -> sesi baru dibuka pada level **`Sedang`**.
  - Rating **`Perlu Perhatian` (< 50)** -> sesi baru dibuka pada level **`Mudah`** untuk pemulihan konsep dasar.
- **Kendali Admin:** tambahkan 1 toggle `adaptive.sync_start_level_from_profile` (`true`/`false`, default `false` selama aturan skripsi statis dipakai) pada modal **Atur** di `/admin` (`lms_settings`) dan baca di `AdaptiveEngineService::startOrResumeSession()`.

---

### A3. Upgrade Mesin Kalkulasi Rating (`MasteryCalculatorInterface`)

Saat ini sistem memakai `SimpleAccuracyCalculator` (`benar / total * 100`) melalui kontrak `App\Services\Mastery\MasteryCalculatorInterface`, sehingga penggantian rumus tidak perlu mengubah controller maupun UI.

**Tahapan evolusi kalkulator:**
1. **A3.1 Difficulty-Weighted & Rolling Window Rating (Prioritas Tertinggi):**
   - Memberi bobot lebih tinggi pada soal yang lebih sulit (misalnya `Mudah = 1.0`, `Sedang = 1.5`, `Sulit = 2.0`).
   - Menghitung skor dari jendela `N` percobaan terakhir (misal 12-15 soal terakhir) agar siswa yang baru saja membaik tidak tertahan oleh kesalahan lama puluhan soal sebelumnya, sehingga efek *patch rating* (`83 -> 85/86`) terasa responsif.
2. **A3.2 Time Decay / Peluruhan Penguasaan Alami (Ditangguhkan dari Progress 10 v2):**
   - Jika suatu submateri tidak dilatih melampaui batas hari tertentu (misal > 14 atau 30 hari), skor efektif meluruh perlahan sesuai kurva lupa (*forgetting curve*) dan menampilkan status pengingat **"Perlu Ulas Ulang"**.
3. **A3.3 Pemodelan Psikometrik Lanjut (Riset Jangka Panjang):**
   - Implementasi *Bayesian Knowledge Tracing (BKT)* atau *Item Response Theory (IRT 1PL/2PL)* ketika bank data percobaan siswa ELC sudah mencapai ribuan baris untuk kalibrasi empiris tingkat kesulitan soal.

---

### A4. Authoring Soal & Kurikulum Tingkat Lanjut (Tutor & Admin)

1. **Media & Notasi Matematika pada Form Soal Tutor (`/tutor/bank-soal/buat`):**
   - Unggah gambar diagram/grafik/geometri (`image_path` sudah tersedia di tabel `questions`) dengan optimasi ukuran dan kolom wajib `alt_text` aksesibel.
   - Dukungan penulisan rumus LaTeX/KaTeX pada stimulus, pertanyaan, opsi, dan langkah penyelesaian.
   - Impor massal format spreadsheet `.xlsx` / `.csv` selain template `.json` yang sudah tersedia.
2. **Manajemen Master Kurikulum & Tugas Penuh (Gelombang 1 Lanjutan):**
   - CRUD Admin untuk mengelola Kelas, Akun 4 Peran, relasi Orang Tua-Siswa, serta menambah/menyunting 7 Materi dan 51 Submateri dari UI.
   - CRUD Tutor untuk Materi Belajar (`learning_materials`) dan Tugas (`assignments` + penilaian rubrik di `/tutor/tugas`).

---

### A5. Integrasi Produksi Konstanta & Notifikasi Real-Time

1. **Sinkronisasi Bank Soal API Pusat (`ApiQuestionImporter`):**
   - Mengimplementasikan `App\Services\QuestionSync\QuestionSourceInterface` untuk menarik soal dari server pusat Konstanta (`source = api_pusat`, otomatis terkunci baca-saja bagi Tutor).
   - Penjadwalan sinkronisasi berkala via Laravel Scheduler + log status sinkronisasi di `/admin`.
2. **Impor Hasil Try Out Eksternal & Riwayat Rating Bulanan:**
   - Memasukkan skor Try Out berkala ke profil penguasaan siswa dan menyimpan snapshot `OVR` per minggu/bulan untuk ditampilkan pada grafik jangka panjang di Portal Orang Tua (`/orang-tua`).
3. **Notifikasi Real-Time (Laravel Reverb):**
   - Dorong notifikasi instan ke Tutor saat sesi adaptif siswa memicu rekomendasi remedial baru, dan ke Siswa/Orang Tua saat Tutor menyetujui atau menyesuaikan materi remedial.

---

## 3. Matriks Prioritas & Kesiapan Arsitektur Saat Ini

| Kode | Fitur Advance | Kesiapan Fondasi di Kode Saat Ini | Estimasi Upaya | Prioritas |
| --- | --- | --- | --- | --- |
| **A1** | Kartu `OVR` + Radar 7 Subtes + Delta `+X/-Y` | **Siap:** `student_skill_masteries` & 7 topik UTBK-SNBT sudah ada | Kecil - Sedang | **Tinggi (P1)** |
| **A2** | Sinkronisasi Dua Arah Level Awal <-> Profil | **Siap:** `lms_settings` & `AdaptiveEngineService` sudah modular | Kecil | **Tinggi (P1)** |
| **A3.1** | Rating Berbobot Kesulitan + Rolling Window | **Siap:** `MasteryCalculatorInterface` sudah dipisah lewat DI | Kecil | **Tinggi (P1)** |
| **A4.1** | Upload Gambar Soal + Rumus KaTeX + Impor CSV | **Siap:** kolom `questions.image_path` sudah ada di migrasi | Sedang | **Menengah (P2)** |
| **A4.2** | CRUD Penuh Admin (Akun/Kelas/Materi) & Tugas | **Siap:** tabel `assignments`, `learning_materials`, Policy sudah ada | Sedang - Besar | **Menengah (P2)** |
| **A3.2** | Time Decay (Kurva Lupa) | **Siap:** kolom `last_assessed_at` & `calculation_meta_json` sudah ada | Kecil - Sedang | **Lanjutan (P3)** |
| **A5** | API Sync Pusat + Impor Try Out + Reverb | **Siap:** `QuestionSourceInterface`, `external_id`, `synced_at` siap | Sedang - Besar | **Lanjutan (P3)** |
