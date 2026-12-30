# Rekomendasi Roadmap Fitur Awal (*Incremental Build Plan*) — *Dynamic LMS* Konstanta Education

Dokumen ini merupakan hasil analisis lintas dokumen dari [SKRIPSI KONSTANTA progress 10 v2.docx](file:///d:/KULIAH/SEMESTER%207/SKRIPSI%20KONSTANTA/Progress/SKRIPSI%20KONSTANTA%20progress%2010%20v2.docx), [Naskah Akademik Dynamic LMS Konstanta Education.pdf](file:///d:/KULIAH/SEMESTER%207/SKRIPSI%20KONSTANTA/Referensi%20dan%20Sitasi/Referensi%20Konstanta/Naskah%20Akademik%20Dynamic%20LMS%20Konstanta%20Education.pdf), catatan wawancara mitra ([Rekapitulasi Lengkap Isi Video Wawancara Konstanta Education.pdf](file:///d:/KULIAH/SEMESTER%207/SKRIPSI%20KONSTANTA/Referensi%20dan%20Sitasi/Wawancara/Rekapitulasi%20Lengkap%20Isi%20Video%20Wawancara%20Konstanta%20Education.pdf) dan [hasil wawancara 1.pdf](file:///d:/KULIAH/SEMESTER%207/SKRIPSI%20KONSTANTA/Referensi%20dan%20Sitasi/Wawancara/hasil%20wawancara%201.pdf)), [spesifikasi-teknis.md](./spesifikasi-teknis.md), serta [desain-sistem-fe.md](./desain-sistem-fe.md).

Tujuannya jelas: membantu Anda **mulai mencicil koding sekarang** dengan tumpukan `Laravel 13 + Livewire v4 + Alpine.js + Tailwind CSS v4 + MySQL` — **langsung lengkap dengan autentikasi & hak akses 4 peran sejak Gelombang 0**, dan **tanpa takut rombak ulang** ketika kebutuhan detail dari Konstanta Education atau dosen pembimbing baru dikunci di Bab III nanti.

---

## 1. Ringkasan Analisis: Dari Proses Bisnis ke Implikasi Teknis (Versi v2)

### 1.1 Batas Proses Bisnis yang Masuk vs Keluar Lingkup TA

Berdasarkan skripsi **v2** dan arahan Pak Farid, sistem difokuskan pada **siklus belajar mandiri asinkron** untuk kelas reguler **Exclusive Learning Class (ELC — sekitar 70 siswa)** dengan **4 peran pengguna** (`Admin`, `Tutor`, `Siswa`, `Orang Tua`).

```mermaid
flowchart LR
    A["1. Kurikulum & Bank Soal\n(Admin / Tutor)\nSkill Map + Q-Matrix + Soal 3 Level"] --> B["2. Materi Mandiri\n(Siswa)\nTeks / PDF / Video"]
    B --> C["3. Mini Quiz\n(Siswa)\n5-10 Soal Pasca-Materi"]
    C --> D["4. Latihan Adaptif Berjenjang\n(Siswa)\nMudah <-> Sedang <-> Sulit\nTanpa Lewati + Timer"]
    D --> E["5. Penugasan & Berkas\n(Siswa -> Tutor)\nUnggah PDF/Foto + Rubrik Ringkas"]
    C --> F["Event Log Jawaban Mentah\n(question_attempts - Immutable)"]
    D --> F
    E --> G["Profil Penguasaan Siswa\n(student_skill_masteries)\nPluggable Calculator"]
    F --> G
    G --> H["Antrean Remedial Human-in-the-Loop\n(Tutor Menyetujui / Menyesuaikan / Menolak)"]
    G --> I["Rapor Siswa & Dasbor Orang Tua\n(Read-Only, Bebas Jargon)"]
```

| Status Lingkup | Cakupan Fitur |
| --- | --- |
| **Masuk Lingkup TA (Kerjakan Bertahap)** | 4 peran (`Admin`, `Tutor`, `Siswa`, `Orang Tua`); kelas `10/11/12 ELC`; *Skill Map* 3 tingkat + *Q-Matrix*; Bank Soal 3 level kesulitan; siklus `Materi -> Mini Quiz -> Latihan Adaptif Berjenjang -> Tugas & Berkas`; profil penguasaan per keterampilan; antrean remedial *Human-in-the-Loop*; impor ringkasan skor *Try Out*; laporan siswa & orang tua. |
| **Di Luar Lingkup TA (Jangan Dikerjakan)** | Modul keuangan/pembayaran siswa & honor guru freelance; pembangunan ulang mesin ujian *Try Out* nasional (tetap pakai vendor `e-ujian.com`); 4 peran tambahan non-inti (*Guru Freelance*, *Cutting*, *Akademik terpisah*, *Keuangan*); model prediktif/IRT penuh (Fase 4 Naskah Akademik). |

### 1.2 Empat Keputusan Arsitektur Wajib Agar Cicilan Awal Tidak Sia-Sia

Karena Anda memilih **v2** (mempertahankan `2.4 Skill Map & Q-Matrix`, menghapus sementara `2.5 Time Decay`), **langsung menerapkan fitur login 4 peran sejak awal**, dan mengantisipasi **bank soal nantinya berasal dari API pusat/vendor**, terapkan 4 aturan arsitektur ini sejak *commit* pertama:

1. **Pisahkan Log Jawaban Mentah dari Hasil Skor Penguasaan (Sesuai Naskah Akademik 6.4):**
   - Simpan setiap jawaban siswa di tabel *append-only* (`question_attempts`) yang **tidak pernah diubah**.
   - Simpan hasil skor penguasaan (`student_skill_masteries`) sebagai tabel turunan yang dihitung lewat **`MasteryCalculatorInterface`**.
   - **Manfaat untuk v2:** Sekarang Anda bisa memakai rumus paling sederhana dulu (mis. persentase benar per keterampilan berbasis *Q-Matrix*). Besok jika di Bab III dosen/Konstanta mengunci rumus berbobot, *time decay*, atau aturan lain, Anda cukup membuat 1 *class* kalkulator baru dan menghitung ulang dari `question_attempts`—**tanpa mengubah database, UI, maupun modul latihan**.
2. **Jangan *Hardcode* Angka Aturan Adaptif — Taruh di `config/lms.php`:**
   - Dari wawancara Pak Farid sudah ada acuan awal yang sangat jelas: mulai di `Sedang`, benar `3x` beruntun di `Sedang` naik ke `Sulit`, benar `4x` beruntun di `Sulit` = *Tuntas*, salah di `Sedang` turun ke `Mudah`, salah `6x` = *Stop & Picu Remedial*, timer `1-2 menit/soal`, tanpa tombol lewati, serta kategori `>= 75%`, `50-74%`, `< 50%`.
   - Simpan seluruh angka tersebut di `config/lms.php` (atau tabel `system_settings`). Jika tim akademik mengubah batasnya saat *Requirements Planning* / Bab III, Anda hanya ganti 1 baris konfigurasi.
3. **Autentikasi & RBAC Asli Sejak Hari Pertama (`Laravel Fortify` + `spatie/laravel-permission` + `Policy`):**
   - Pasang **Laravel Fortify** (sesuai [spesifikasi-teknis.md](./spesifikasi-teknis.md)) dengan **registrasi publik dinonaktifkan** (`Features::registration()` dimatikan di `config/fortify.php`) karena akun dikelola terpusat oleh Admin.
   - Pasang **`spatie/laravel-permission`** untuk 4 peran resmi (`admin`, `tutor`, `student`, `parent`), lengkap dengan *middleware* `role:...`, *redirect* otomatis per peran setelah login (`/admin`, `/tutor`, `/siswa`, `/orang-tua`), dan **Laravel Policy** isolasi data (Siswa hanya melihat datanya sendiri, Tutor hanya kelas yang diampu, Orang Tua hanya melihat data anaknya).
   - **Kenyamanan Testing (`@env('local')`):** Agar nyaman menguji alur lintas 4 peran & 5 siswa tanpa mengetik email/password berulang kali, tambahkan panel kecil **"Login Cepat (Mode Lokal)"** di bawah kartu `/login` yang **hanya muncul saat `APP_ENV=local`** (otomatis hilang total di produksi/demo resmi).
4. **Bank Soal Memakai Pola *Local Canonical Store (API-Ready)*:**
   - Jangan memanggil API pusat/vendor secara langsung setiap kali siswa membuka butir soal (berisiko macet saat sesi timer 1–2 menit, menyulitkan *Foreign Key* ke `Q-Matrix`, dan merusak riwayat skor jika soal pusat dihapus).
   - Tetap simpan soal di tabel MySQL lokal (`questions` + `question_options`), tetapi tambahkan kolom `source`, `external_id`, `synced_at`, dan `deleted_at` (*soft deletes*) sejak migrasi pertama.
   - **Manfaat:** Sekarang cukup isi lewat **file `dummy_questions.json`** + **form CRUD minimalis** (`source = 'local'`). Begitu API pusat/vendor tersedia, cukup tambahkan 1 *adapter* `ExternalQuestionSyncService` untuk `upsert` ke tabel `questions`—**0% perubahan** pada *Q-Matrix*, *Mini Quiz*, *Adaptive Engine*, maupun UI Siswa. Soal dengan `source = 'api_pusat'` otomatis *read-only* di UI, sementara Tutor tetap dapat memetakannya di **Editor *Q-Matrix***.

---

## 2. Daftar Fitur Rekomendasi: Apa yang Bisa Dimulai Sekarang vs Ditunda

Daftar berikut diurutkan berdasarkan **ketergantungan data (dari paling mandiri ke paling bergantung pada data mitra)** sekaligus mengikuti gaya kerja **RAD** agar setiap minggu ada prototipe nyata yang bisa langsung Anda tunjukkan saat bimbingan atau diskusi ke Pak Farid.

### Gelombang 0 — Fondasi Proyek, Database Inti & UI Shell *(Mulai Hari Ini — 0 Blocker)*

| No | Paket Pekerjaan | Rincian Teknis (Laravel 13 + Livewire v4) | Kenapa Aman Dimulai Sekarang? |
| --- | --- | --- | --- |
| **0.1** | **Inisialisasi Proyek & *Design System*** | Buat proyek `DynamicLMS` di `D:\laragon\www\DynamicLMS` (`PHP 8.5.9`, `Laravel 13`, `MySQL 8.4`, `Livewire v4`, `Tailwind CSS v4`, `Vite`). Salin starter `resources/css/app.css` (token `--lms-*` WCAG AA) dari [desain-sistem-fe.md](./desain-sistem-fe.md). | Spesifikasi warna, ukuran komponen, ikon Lucide, dan CSS `@theme inline` sudah final dan terukur. |
| **0.2** | **Komponen Blade UI Reusable** | Buat komponen dasar: `<x-lms.button>` (varian `primary`, `surface`, `catalog`, `ghost`), `<x-lms.card>`, `<x-lms.badge-mastery>` (3 status + ikon), `<x-lms.alert>`, `<x-lms.modal>` (`<dialog>`), `<x-lms.empty-state>`, dan *app shell* responsif (sidebar 256px/72px + drawer mobile). | Dipakai ulang di semua halaman 4 peran; mempercepat pembangunan modul selanjutnya drastis (sesuai keuntungan RAD: *component reuse*). |
| **0.3** | **Autentikasi (`Laravel Fortify`), RBAC (`spatie/laravel-permission`), & Seeder 8 Akun Uji *(WAJIB DITERAPKAN)*** | Pasang `laravel/fortify` (matikan registrasi publik) + `spatie/laravel-permission` (4 peran: `admin`, `tutor`, `student`, `parent`), buat layar `/login` sesuai [login-screen.md](./login-screen.md) (hasil scraping `lms.konstantaedu.com/login` + perbaikan A11y), *redirect* otomatis per peran setelah login, Policy isolasi data dasar, `RoleAndUserSeeder` berisi **8 akun (1 Admin, 1 Tutor, 5 Siswa, 1 Orang Tua)**, serta panel *Quick Login* opsional khusus `@env('local')`. | Memasang autentikasi asli sejak awal menghilangkan *rework* di akhir, menjaga isolasi data 4 peran sejak hari pertama, dan siap langsung diuji pada skenario nyata 5 siswa ELC. |
| **0.4** | **Skema Migrasi Inti (*API-Ready*) & `dummy_questions.json`** | Buat migrasi tabel inti (Bagian 3) termasuk kolom *sync* (`source`, `external_id`, `synced_at`, `deleted_at`), lalu siapkan 1 file `database/data/dummy_questions.json` berisi `45` soal contoh Matematika TKA (3 topik: `Statistika Data Kelompok`, `Bangun Ruang Sisi Datar`, `SPLTV` × 3 level × 5 soal) yang dibaca lewat `QuestionJsonSeeder`. | Model data sudah jelas di Naskah Akademik Bab 6.4 & Bab II `2.4`; memakai file JSON dummy membuat struktur impor meniru respons API pusat sejak awal dan 45 soal langsung terisi otomatis tiap kali `migrate:fresh --seed`. |

#### Spesifikasi Login & Seeder 8 Akun Uji (Instruksi Penerapan Gelombang 0.3)

Terapkan konfigurasi berikut langsung pada proyek `DynamicLMS`:

1. **Paket & Konfigurasi Auth:**
   - Instal `laravel/fortify` dan `spatie/laravel-permission` via Composer.
   - Pada `config/fortify.php`, **nonaktifkan** `Features::registration()` (akun hanya dibuat oleh Admin/Seeder); pertahankan login, logout, dan opsional reset password.
   - Buat *custom* `LoginResponse` (atau *redirect* pada rute `/dashboard`) yang langsung mengarahkan pengguna sesuai perannya: `admin` → `/admin`, `tutor` → `/tutor`, `student` → `/siswa`, `parent` → `/orang-tua`.
   - Lindungi setiap grup rute dengan `middleware(['auth', 'role:<nama_peran>'])`.
2. **Tampilan `/login` & Kemudahan Uji Lokal:**
   - Ikuti desain layar `/login` pada [desain-sistem-fe.md](./desain-sistem-fe.md) Bagian 4.1.A (kartu putih terpusat di atas `--lms-canvas`, tanpa tab daftar akun, validasi `:user-invalid`).
   - Khusus di bawah kartu login dalam blok `@env('local')`, sediakan panel ringkas **"Login Cepat (Dev Only)"** berisi tombol 1-klik untuk masuk sebagai salah satu dari 8 akun seeder di bawah ini agar pengujian lintas peran berlangsung cepat.
3. **Daftar 8 Akun Seeder (`RoleAndUserSeeder` — password lokal default: `password`):**

| Peran (`Spatie Role`) | Jumlah | Email Uji | Rute Tujuan | Relasi & Skenario Awal di Kelas `12 ELC A` |
| --- | --- | --- | --- | --- |
| `admin` | **1** | `admin@konstanta.test` | `/admin` | Pengelola penuh kelas ELC, akun, mapel, dan master *Skill Map*. |
| `tutor` | **1** | `tutor@konstanta.test` | `/tutor` | Pengampu kelas `12 ELC A` (melihat progres 5 siswa, antrean remedial, & penilaian tugas). |
| `student` | **5** | `siswa1@konstanta.test` s.d. `siswa5@konstanta.test` | `/siswa` | Terdaftar di `12 ELC A` dengan variasi profil dummy: **Siswa 1** (unggul merata / *Sudah Dikuasai*), **Siswa 2** (lemah di SPLTV & Statistika / *Perlu Perhatian* — memicu antrean remedial), **Siswa 3** (*Sedang Berkembang*), **Siswa 4** (belum mengerjakan tes awal / menguji *Empty State*), **Siswa 5** (campuran tugas terkumpul & terlambat). |
| `parent` | **1** | `ortu@konstanta.test` | `/orang-tua` | Terhubung via `parent_student` ke **Siswa 2** (agar langsung menampilkan progres, status *Perlu Perhatian*, dan tindak lanjut remedial di dasbor Orang Tua; hanya boleh mengakses data anaknya via Policy). |

---

### Gelombang 1 — Fitur Inti yang BISA Langsung Dibangun Penuh Sekarang *(100% Stabil)*

Fitur pada gelombang ini **tidak bergantung pada rumus final maupun format ekspor vendor**, sehingga aman dikerjakan sampai selesai dan siap dipakai untuk demo *User Design* RAD.

| No | Fitur / Modul | Peran Terkait | Rincian Fungsional yang Dibangun | Catatan *Skip* / Penyederhanaan Awal |
| --- | --- | --- | --- | --- |
| **1.1** | **Manajemen Kelas ELC & Mata Pelajaran** | Admin | CRUD Kelas (`10 ELC`, `11 ELC`, `12 ELC`), penetapan siswa & tutor ke kelas, CRUD Mata Pelajaran, serta pemetaan relasi Siswa–Orang Tua. | Tanpa modul pembayaran/pendaftaran kasir; manajemen akun cukup CRUD data dasar dulu tanpa kirim email aktivasi. |
| **1.2** | **Manajemen *Skill Map* (Kurikulum 3 Tingkat)** | Admin / Tutor | CRUD hierarki **Mata Pelajaran → Topik → Keterampilan** beserta pengaturan **prasyarat (*prerequisite*)** antar keterampilan (mis. Keterampilan A harus tuntas sebelum B). | Cukup mulai dengan 1–2 mapel dummy (mis. Matematika TKA) sampai mapel pilot resmi dikunci. |
| **1.3** | **Manajemen Bank Soal Minimalis + Impor JSON (*API-Ready*)** | Tutor / Admin | Daftar bank soal dengan filter `source`/`difficulty`/mapel, tombol **Impor JSON** (memakai *service* sinkronisasi yang sama dengan seeder), serta **form CRUD minimalis** untuk soal lokal (`source = 'local'`): level kesulitan, kotak wacana/gambar opsional, **2 tipe soal** (**Pilihan Ganda A–E** dan **Matriks Pernyataan Benar/Salah**), serta 3 blok pembahasan (**Konsep Kunci**, **Langkah Penyelesaian**, **Trik Cepat Konstanta**). Soal berstatus `source = 'api_pusat'` tampil *read-only*. | Jangan buang waktu membangun *rich-text editor* rumit atau dukungan KaTeX dulu karena bank soal utama berpotensi disuplai API pusat; form minimalis tetap berguna sebagai *fallback* bila tutor butuh menambah soal latihan lokal atau bila API pusat belum siap saat sidang. |
| **1.4** | **Editor Pemetaan *Q-Matrix* Interaktif** | Tutor / Admin | Tampilan tabel matriks `Soal × Keterampilan` dengan *sticky column* soal, *checkbox* pemetaan **Keterampilan Utama** & **Tambahan** (persis Subbab `2.4`), indikator kecukupan cadangan soal (`hijau` jika >= 3–5 soal per level per keterampilan), dan tombol **"Simpan Q-Matrix"**. | Validasi statistik otomatis (SEM) tidak diperlukan; cukup validasi berbasis pakar (tutor) sesuai Subbab `2.4.3`. |
| **1.5** | **Modul Materi Belajar Mandiri** | Tutor (kelola) & Siswa (akses) | CRUD materi ajar terhubung ke Topik/Keterampilan (teks ringkas, unggah PDF/PPT, tautan video YouTube/embed) + tombol **"Tandai Sudah Dipelajari"** bagi siswa agar progres belajar terekam. | Belum perlu *streaming server* video sendiri; cukup *embed* URL video + unggah PDF ke *local storage* Laravel (`storage/app/public`). |
| **1.6** | **Katalog Paket & *Mini Quiz* / *Belajar Mandiri*** | Siswa | Mengadopsi 1:1 pola `/latihan-soal` di `desain-sistem-fe.md`: pencarian, filter mapel/topik, kartu paket soal, player pengerjaan soal dengan pilihan **Mode Belajar Mandiri** (spoiler pembahasan langsung) dan **Mini Quiz** (5–10 soal terjadwal berbatas waktu + skor otomatis), menyimpan setiap jawaban ke `question_attempts`. | Belum perlu analitik perbandingan peringkat satu angkatan; fokus ke hasil personal dan pencatatan riwayat jawaban yang bersih. |
| **1.7** | **Modul Tugas, Unggah Berkas, & Antrean Penilaian Rubrik** | Siswa & Tutor | Tutor membuat tugas (judul, deskripsi, tenggat, format berkas diizinkan, rubrik penilaian ringkas); Siswa mengunggah berkas (PDF/foto coretan) atau isian teks dan memantau status (`Belum Dikumpulkan`, `Tepat Waktu`, `Terlambat`, `Sudah Dinilai`); Tutor menilai dari antrean *"Belum Dinilai"* dengan tombol **"Simpan & Lanjut Siswa Berikutnya"**. | Pengingat tenggat otomatis via WhatsApp/Email di-skip dulu; cukup tampilkan *badge* pengingat di beranda siswa & orang tua. |

---

### Gelombang 2 — Mesin Inti *Dynamic LMS* Berbasis *Configurable Rules* *(Sangat Direkomendasikan Dicicil Setelah Gelombang 1!)*

Setelah Gelombang 1 jalan, Anda sudah punya data soal, *Q-Matrix*, dan materi. Gelombang 2 adalah **inti kebaruan skripsi Anda** (*SOTA* Subbab `2.12`). Semuanya bisa langsung dibangun memakai parameter *default* di `config/lms.php` sehingga mudah disesuaikan begitu Bab III disetujui.

| No | Fitur / Modul | Peran Terkait | Rincian Fungsional yang Dibangun | Bagian yang Dibuat Fleksibel (*Placeholder*) |
| --- | --- | --- | --- | --- |
| **2.1** | **Mesin *Rule-Based Adaptive Leveling* (`AdaptiveEngineService`)** | Siswa | Player fokus **1 soal per layar**, indikator 3 langkah (`Mudah → Sedang → Sulit`), **tanpa tombol lewati**, timer per soal berbasis **Alpine.js** (waktu habis = otomatis salah), umpan balik + pembahasan + alasan naik/turun level setelah klik **"Periksa Jawaban"**. Sertakan **Unit Test** untuk setiap skenario transisi level! | Ambang naik (`3x` benar), tuntas (`4x` benar di Sulit), turun (`1x` salah), dan batas stop remedial (`6x` salah) diambil dari `config/lms.php`. |
| **2.2** | **Layanan Hitung Penguasaan *Pluggable* (`MasteryService`) + Halaman *Skill Map* Siswa** | Siswa | Tampilan *Skill Map* per mata pelajaran → topik → keterampilan lengkap dengan bar progres `0–100%`, garis ambang `75%`, *badge* 3 kategori (`Sudah Dikuasai`, `Sedang Berkembang`, `Perlu Perhatian`), info prasyarat, dan tombol aksi langsung **"Latih Keterampilan Ini"**. | Menggunakan `MasteryCalculatorInterface`; implementasi awal cukup rata-rata akurasi berbobot sederhana/persentase benar dari `question_attempts` + *Q-Matrix* (siap diganti formula final Bab III kapan saja). |
| **2.3** | **Antrean Rekomendasi Remedial *Human-in-the-Loop*** | Tutor & Siswa | Sistem otomatis menghasilkan draf rekomendasi remedial saat skor keterampilan `< 50%` atau sesi latihan adaptif berhenti karena batas kesalahan, lengkap dengan **kalimat alasan yang terbaca**. Tutor dapat memilih: **Setujui & Kirim ke Siswa**, **Sesuaikan Paket/Catatan**, atau **Tunda/Tolak**. Yang disetujui otomatis tampil di beranda Siswa. | Paket materi/soal remedial disarankan otomatis dari materi & bank soal yang terhubung ke `skill_id` bermasalah. |
| **2.4** | **Rapor Analisis Butir Soal (Siswa)** | Siswa & Tutor | Banner ringkasan evaluasi (`Benar`, `Salah`, `Kosong`), filter (*Semua / Salah Saja / Per Keterampilan*), dan daftar butir soal lengkap dengan kunci, jawaban siswa, label keterampilan *Q-Matrix*, serta *accordion* pembahasan. | Fokus dulu pada hasil *Mini Quiz* & *Latihan Adaptif* di LMS; data *Try Out* eksternal menyusul di Gelombang 3. |
| **2.5** | **Dasbor Pantauan Kelas ELC (Tutor) & Dasbor 1-Layar (Orang Tua)** | Tutor & Orang Tua | **Tutor:** Antrean remedial di posisi teratas, matriks ringkas siswa vs keterampilan bermasalah (pengganti rekap manual 85 soal), dan antrean tugas belum dinilai.<br>**Orang Tua:** Ringkasan non-teknis *read-only* 1 layar (status 3 kategori penguasaan anak, ketepatan tugas, dan catatan/remedial yang disetujui tutor). | Grafik garis tren lintas waktu (*Inline Blade SVG*) bisa dipasang di akhir Gelombang 2 setelah ada data beberapa sesi, memakai *fallback* tabel ringkas. |

---

### Gelombang 3 — Fitur yang Sengaja Di-Skip / Ditunda Dulu *(Kerjakan di Tahap Akhir / Saat Data Masuk)*

| No | Fitur yang Ditunda | Alasan Ditunda | Prasyarat untuk Membuka |
| --- | --- | --- | --- |
| **3.1** | **Sinkronisasi API Bank Soal Pusat & Impor Skor *Try Out* (Admin)** | Format *endpoint*/skema JSON resmi API bank soal pusat/vendor serta format ekspor CSV/Excel hasil *Try Out* (`e-ujian.com` / `konstantaedu.com/tryout`) belum diterima. | Memperoleh dokumentasi/sampel JSON API bank soal pusat (tinggal tambah `ExternalQuestionSyncService` + `php artisan lms:sync-questions`) serta 1 contoh berkas CSV/Excel rekap *Try Out* dari Pak Farid. |
| **3.2** | **Notifikasi *Realtime* (`Laravel Reverb` + Echo)** | Membutuhkan daemon WebSocket tersendiri dan tidak memengaruhi logika inti selama fase prototipe. Selama mencicil, gunakan *refresh* Livewire standar atau `wire:poll.30s` pada antrean remedial tutor. | Alur remedial & dasbor Tutor/Orang Tua sudah selesai diuji. |
| **3.3** | **Penyesuaian Formula Penguasaan Final & Persetujuan Data Anak (UU PDP)** | Menunggu keputusan final Bab III bersama dosen pembimbing dan Pak Farid (apakah tetap akurasi berbasis *Q-Matrix* versi v2 atau menambah bobot/peluruhan tertentu), serta teks persetujuan orang tua sesuai Naskah Akademik Bab 8.3. | Penguncian Bab III bersama dosen pembimbing & mitra. |
| **3.4** | **Kehadiran Tatap Muka Tutor (Opsional), Hardening Policy & Pengujian Formal** | Pencatatan kehadiran tatap muka bersifat pelengkap (*Naskah Akademik* 6.4); audit penuh hak akses lintas peran, *Black Box Testing*, verifikasi hitungan manual, dan *UAT* dilakukan pada fase *Cutover* RAD. | Seluruh fitur MVP Gelombang 1–3.1 rampung. |

---

## 3. Cetak Biru Skema Database Awal (Siap Migrasi di Gelombang 0)

Skema berikut diturunkan langsung dari **9 kelompok data Naskah Akademik Bab 6.4** dan **Subbab `2.4` / `2.6.4` Class Diagram**, disederhanakan agar langsung bisa dipakai di Gelombang 0–2 dan mudah diperluas untuk Gelombang 3:

| Kelompok | Tabel MySQL | Kolom Kunci & Relasi Inti |
| --- | --- | --- |
| **1. Identitas & Kelas** | `users`, tabel Spatie (`roles`, `permissions`, `model_has_roles`), `classrooms`, `classroom_user`, `parent_student` | `users` (`id`, `name`, `email`, `password`), peran dikelola resmi oleh `spatie/laravel-permission` (`admin`/`tutor`/`student`/`parent`), `classrooms` (`name` mis. `12 ELC A`, `level` `10/11/12`, `academic_year`), `classroom_user` (`classroom_id`, `user_id`, `member_type`: `student`/`tutor`), `parent_student` (`parent_id`, `student_id`). |
| **2. Kurikulum (*Skill Map*)** | `subjects`, `topics`, `skills`, `skill_prerequisites` | `subjects` (`code`, `name`), `topics` (`subject_id`, `name`, `sort_order`), `skills` (`topic_id`, `code` mis. `MAT-STAT-01`, `name`, `description`), `skill_prerequisites` (`skill_id`, `prerequisite_skill_id`). |
| **3. Bank Soal & *Q-Matrix* *(API-Ready)*** | `questions`, `question_options`, `question_skill` | `questions` (`source`: `local`/`dummy_json`/`api_pusat`/`vendor`, `external_id` *nullable*, `unique(source, external_id)`, `synced_at`, `type`: `mcq`/`true_false_matrix`, `difficulty`: `easy`/`medium`/`hard`, `passage_text`, `stem`, `image_path`, `time_limit_seconds`, `key_concept`, `solution_steps`, `quick_trick`, `is_active`, `deleted_at` *softDeletes*), `question_options` (`question_id`, `label`, `content`, `is_correct`), **`question_skill`** (`question_id`, `skill_id`, `is_primary` — implementasi **Q-Matrix**!). |
| **4. Materi Mandiri** | `learning_materials`, `material_progress` | `learning_materials` (`skill_id`, `topic_id`, `title`, `type`: `article`/`pdf`/`video`, `content`, `file_path`, `video_url`, `created_by`), `material_progress` (`student_id`, `material_id`, `completed_at`). |
| **5. Aktivitas & Log Jawaban *(Immutable)*** | `practice_sessions`, `question_attempts` | `practice_sessions` (`student_id`, `skill_id`, `mode`: `self_study`/`mini_quiz`/`adaptive`, `current_level`, `status`: `in_progress`/`mastered`/`needs_remedial`/`completed`, `started_at`, `finished_at`), **`question_attempts`** (`session_id`, `student_id`, `question_id`, `difficulty_at_attempt`, `selected_answer_json`, `is_correct`, `is_timeout`, `duration_seconds`, `answered_at`). |
| **6. Tugas & Rubrik** | `assignments`, `assignment_submissions` | `assignments` (`classroom_id`, `skill_id`, `tutor_id`, `title`, `instructions`, `due_at`, `max_score`, `rubric_json`), `assignment_submissions` (`assignment_id`, `student_id`, `file_path`, `answer_text`, `submitted_at`, `status`, `score`, `tutor_feedback`, `graded_by`, `graded_at`). |
| **7. Status Penguasaan & Remedial** | `student_skill_masteries`, `remedial_recommendations` | `student_skill_masteries` (`student_id`, `skill_id`, `score` 0–100, `status`: `mastered`/`developing`/`needs_attention`, `total_attempts`, `last_assessed_at`, `calculation_meta_json`), `remedial_recommendations` (`student_id`, `skill_id`, `trigger_session_id`, `reason_text`, `recommended_material_id`, `status`: `pending`/`approved`/`adjusted`/`rejected`, `tutor_id`, `tutor_note`, `decided_at`). |

### 3.1 Kontrak Format `database/data/dummy_questions.json` (Siap Migrasi ke API Pusat)

File JSON dummy ini dipakai oleh `QuestionJsonSeeder` sekaligus fitur **Impor JSON** di Gelombang 0–1. Ketika API pusat/vendor nanti aktif, `ExternalQuestionSyncService` cukup memetakan respons JSON dari API ke format kontrak yang sama lalu melakukan `upsert` berdasarkan `(source, external_id)`:

```json
[
  {
    "external_id": "TKA-MAT-001",
    "source": "dummy_json",
    "subject_code": "MAT-TKA",
    "difficulty": "medium",
    "type": "mcq",
    "time_limit_seconds": 90,
    "passage_text": "Data nilai ulangan 20 siswa kelas 12 ELC disajikan dalam tabel distribusi frekuensi...",
    "stem": "Berapakah nilai median dari data berkelompok tersebut?",
    "options": [
      { "label": "A", "content": "72,5", "is_correct": false },
      { "label": "B", "content": "74,0", "is_correct": false },
      { "label": "C", "content": "75,5", "is_correct": true },
      { "label": "D", "content": "77,0", "is_correct": false },
      { "label": "E", "content": "78,5", "is_correct": false }
    ],
    "explanation": {
      "key_concept": "Median data berkelompok dihitung memakai tepi bawah kelas median dan frekuensi kumulatif.",
      "solution_steps": "1. Tentukan letak kelas median = n/2 = 10.\n2. Substitusikan ke rumus Me = Tb + ((n/2 - Fk)/f) * p.",
      "quick_trick": "Cek dulu posisi data ke-10 jatuh di interval mana untuk mengeliminasi opsi di luar interval."
    },
    "skill_codes": ["MAT-STAT-01"]
  },
  {
    "external_id": "TKA-MAT-002",
    "source": "dummy_json",
    "subject_code": "MAT-TKA",
    "difficulty": "hard",
    "type": "true_false_matrix",
    "time_limit_seconds": 120,
    "passage_text": "Sebuah prisma segitiga memiliki alas dengan keliling 24 cm dan tinggi 10 cm...",
    "stem": "Tentukan apakah setiap pernyataan berikut Benar atau Salah.",
    "options": [
      { "label": "1", "content": "Luas selimut prisma sebesar 240 cm².", "is_correct": true },
      { "label": "2", "content": "Jika panjang sisi alas berubah proporsional 2x, luas permukaan naik 2x.", "is_correct": false }
    ],
    "explanation": {
      "key_concept": "Luas selimut prisma = keliling alas × tinggi; skala panjang 2x mengubah luas menjadi 4x.",
      "solution_steps": "1. Luas selimut = 24 × 10 = 240 cm² (Benar).\n2. Rasio luas = k² = 2² = 4x (Salah).",
      "quick_trick": "Ingat hukum skala: panjang 2x -> luas 4x, volume 8x."
    },
    "skill_codes": ["MAT-BRSD-01", "MAT-SPLTV-01"]
  }
]
```

---

## 4. Saran Struktur Folder Kode Laravel 13 (Bersih & Siap Dipetakan ke Bab III)

Memisahkan logika inti ke folder `app/Services/` akan membuat kode jauh lebih rapi, mudah diuji otomatis, dan mudah Anda jelaskan di **Sequence Diagram / Class Diagram Bab III**:

```text
DynamicLMS/
├── config/
│   └── lms.php                          # Parameter adaptif & ambang kategori (mudah diubah)
├── app/
│   ├── Models/                          # User, Classroom, Subject, Topic, Skill, Question, PracticeSession, QuestionAttempt, ...
│   ├── Services/
│   │   ├── Adaptive/
│   │   │   └── AdaptiveEngineService.php        # Aturan naik/turun level, tuntas, stop remedial, pilih soal berikutnya
│   │   ├── Mastery/
│   │   │   ├── MasteryCalculatorInterface.php   # Kontrak penghitung penguasaan (pluggable untuk v2 -> Bab III)
│   │   │   ├── SimpleAccuracyCalculator.php     # Implementasi awal berbasis Q-Matrix
│   │   │   └── MasteryService.php               # Hitung ulang & simpan student_skill_masteries + picu draf remedial
│   │   └── QuestionSync/
│   │       ├── QuestionSourceInterface.php      # Kontrak sumber bank soal (JSON lokal hari ini -> API pusat nanti)
│   │       ├── JsonQuestionImporter.php         # Baca database/data/dummy_questions.json atau unggahan JSON
│   │       └── QuestionUpsertService.php        # Upsert lokal ke tabel questions berdasarkan (source, external_id)
│   ├── Policies/                                # StudentProgressPolicy, ClassroomPolicy, RemedialPolicy (isolasi data 4 peran)
│   ├── Http/Responses/
│   │   └── RoleBasedLoginResponse.php           # Redirect otomatis per peran setelah login Fortify
│   └── Livewire/
│       ├── Admin/       (ClassroomManager, SubjectManager, SkillMapManager)
│       ├── Tutor/       (QuestionBankManager, QMatrixEditor, MaterialManager, AssignmentGrader, RemedialQueue, ClassDashboard)
│       ├── Student/     (SkillMapOverview, MaterialViewer, QuizCatalog, QuizPlayer, AdaptivePracticePlayer, AssignmentList, ItemAnalysisReport)
│       └── Parent/      (ChildProgressDashboard)
├── database/
│   ├── data/
│   │   └── dummy_questions.json         # 45 soal dummy (3 topik Matematika TKA × 3 level) meniru payload API
│   └── seeders/
│       ├── RoleAndUserSeeder.php        # 4 role Spatie + 8 akun uji (1 Admin, 1 Tutor, 5 Siswa, 1 Orang Tua)
│       └── QuestionJsonSeeder.php       # Seeder 45 soal dari dummy_questions.json + Q-Matrix awal
└── resources/
    ├── css/app.css                      # Starter Tailwind v4 dari desain-sistem-fe.md
    └── views/components/lms/            # Komponen UI reusable (button, card, badge, alert, modal, shell)
```

---

## 5. Rencana Cicilan Bertahap (Estimasi 5 Tahap Kerja Mandiri)

Anda dapat mencicil proyek ini tanpa terbebani seluruh sistem sekaligus:

1. **Tahap 1 — Fondasi, Login 4 Peran & Data Dummy (`Gelombang 0`):** Setup Laravel 13 + Livewire v4 + Tailwind v4 + `app.css` Konstanta, pasang **Laravel Fortify** (tanpa registrasi publik) + **`spatie/laravel-permission`** + Policy dasar + layar `/login` (+ tombol *Quick Login* khusus `@env('local')`), buat semua migrasi inti, jalankan `RoleAndUserSeeder` (**1 Admin, 1 Tutor, 5 Siswa, 1 Orang Tua**) dan `QuestionJsonSeeder` (45 soal dummy Matematika TKA), serta bangun *App Shell* 4 peran.
   - *Hasil nyata:* Aplikasi bisa dibuka di `/login`, login asli per peran langsung mengarahkan ke portal masing-masing (`/admin`, `/tutor`, `/siswa`, `/orang-tua`), dan hak akses rute sudah terkunci sejak hari pertama.
2. **Tahap 2 — Kurikulum, Bank Soal & *Q-Matrix* (`Gelombang 1.1–1.4`):** Bangun CRUD Kelas, *Skill Map* 3 tingkat, Bank Soal (Pilihan Ganda + Benar/Salah + Pembahasan), dan **Editor *Q-Matrix***.
   - *Hasil nyata:* Bagian paling krusial bagi tim akademik Konstanta sudah bisa didemokan untuk meminta masukan validasi *skill map*!
3. **Tahap 3 — Siklus Belajar Dasar (`Gelombang 1.5–1.7`):** Bangun Materi Mandiri, Katalog + Player *Mini Quiz* / *Belajar Mandiri*, serta Modul Tugas & Antrean Penilaian Rubrik Tutor.
   - *Hasil nyata:* Alur asinkron dasar (`Materi → Kuis → Tugas`) sudah berfungsi penuh dan menghasilkan `question_attempts`.
4. **Tahap 4 — Mesin Adaptif, *Skill Map* Siswa, Remedial & Dasbor (`Gelombang 2`):** Bangun `AdaptiveEngineService` (+ unit test), `MasteryService`, tampilan *Skill Map* Siswa, Antrean Remedial *Human-in-the-Loop* Tutor, Rapor Analisis Butir, dan Dasbor Orang Tua.
   - *Hasil nyata:* Seluruh nilai tambah *Dynamic LMS* sudah hidup dan siap dipamerkan sebagai prototipe *User Design* ke Pak Farid & dosen pembimbing!
5. **Tahap 5 — Integrasi API/Try Out, Formula Final & Pengujian (`Gelombang 3`):** Pasang `ExternalQuestionSyncService` & parser CSV/Excel *Try Out* setelah dokumentasi/contoh berkas dari Konstanta diterima, kunci rumus akhir penguasaan sesuai Bab III, aktifkan Reverb bila diperlukan, lalu jalankan *Black Box Testing* & *UAT* lintas 4 peran.

---

## 6. Checklist Data yang Perlu Ditanyakan ke Konstanta Education (Sambil Jalan)

Anda **tidak perlu menunggu jawaban di bawah ini untuk memulai Tahap 1–4**, tetapi siapkan daftar ini untuk pertemuan berikutnya dengan Pak Farid / tim akademik agar Tahap 5 berjalan mulus:

- [ ] **Mapel pilot & kisi-kisi resmi:** 1–2 mata pelajaran TKA/UTBK yang akan dipakai uji coba kelas ELC beserta daftar topik dan unit keterampilannya.
- [ ] **Sampel bank soal & akses API pusat/vendor:** Apakah bank soal nanti disinkronkan lewat API pusat/vendor (minta *endpoint*, metode autentikasi, dan contoh *payload* JSON-nya) atau diunggah lewat berkas/input internal, serta minta minimal 1 topik percontohan berlabel `Mudah`/`Sedang`/`Sulit` (target 3–5 soal per level per keterampilan).
- [ ] **Konfirmasi angka aturan adaptif:** Apakah angka wawancara (`mulai Sedang`, `3x benar -> Sulit`, `4x benar Sulit -> Tuntas`, `salah di Sedang -> Mudah`, `6x salah -> Stop & Remedial`, `timer 1-2 menit/soal`) sudah final untuk Bab III atau ingin diubah?
- [ ] **Konfirmasi model skor penguasaan (v2):** Apakah pada fase awal cukup persentase/akurasi per keterampilan berbasis *Q-Matrix*, atau ada pembobotan tertentu antar aktivitas (*latihan mandiri*, *mini quiz*, *tugas*, *Try Out*)?
- [ ] **Contoh berkas hasil *Try Out*:** 1 file CSV/Excel anonim hasil ekspor dari vendor (`e-ujian.com` / `konstantaedu.com/tryout`) untuk merancang parser fitur impor di Gelombang 3.
- [ ] **Teks persetujuan orang tua (UU PDP):** Format singkat persetujuan pemrosesan data siswa di bawah 18 tahun saat akun dibuat oleh Admin.
