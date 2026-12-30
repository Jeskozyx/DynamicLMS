# Spesifikasi Teknis (*Tech Stack*) — *Dynamic LMS* Konstanta Education

Dokumen ini menjadi acuan spesifikasi teknis implementasi ***Dynamic LMS* Konstanta Education** yang diselaraskan dengan Bab II (`2.8 Alat Pengembangan Sistem` pada `SKRIPSI KONSTANTA progress 10`) dan metode pengembangan **Rapid Application Development (RAD)**.

---

## 1. *Tech Stack* Utama (Dikunci)

| Lapisan | Teknologi | Versi | Peran & Keterangan |
| --- | --- | --- | --- |
| **Bahasa Pemrograman (*Backend*)** | **PHP** (*Hypertext Preprocessor*) | **PHP 8.5** *(terdeteksi lokal: `8.5.9`)* | Logika aplikasi sisi peladen, autentikasi 4 peran, perhitungan rata-rata berbobot berpeluruhan waktu, dan aturan latihan adaptif berjenjang. |
| **Framework *Backend*** | **Laravel** | **Laravel 13** *(mendukung PHP `8.3`–`8.6`)* | Arsitektur **MVC**, *routing* HTTP, *middleware* hak akses, *Eloquent ORM*, *database migration & seeder*, *Blade*, dan *Artisan CLI*. |
| **Basis Data (*Database*)** | **MySQL** (RDBMS) | `[PERLU DATA: versi MySQL pada Laragon]` | Penyimpanan relasional dengan *Primary Key*, *Foreign Key*, dan *indexing* untuk data 4 peran, bank soal, *skill map*/*Q-matrix*, riwayat latihan, serta laporan progres. |
| **Reaktivitas & *Frontend*** | **Livewire** + **Alpine.js** | **Livewire v4** *(Alpine.js bawaan)* | Antarmuka interaktif tanpa *reload* halaman pada latihan adaptif dan dasbor; **Alpine.js** menjalankan *countdown timer* soal di sisi browser (nol beban server). |
| **Styling & *Asset Bundler*** | **Tailwind CSS** + **Vite** | Mengikuti rilis proyek Laravel 13 *(Node.js lokal: `v26.8.1`)* | Penyusunan antarmuka responsif untuk 4 peran serta kompilasi aset CSS/JS secara cepat. |
| **Autentikasi (*Auth*)** | **Laravel Livewire Starter Kit** (**Laravel Fortify**) | Bawaan Laravel 13 | Menangani login, manajemen sesi, reset kata sandi, dan pengaturan profil (*menggantikan Laravel Breeze lama*; registrasi publik dapat dinonaktifkan karena akun dikelola Admin). |
| **Otorisasi & RBAC** | **`spatie/laravel-permission`** + **Laravel Policy** | Kompatibel Laravel 13 | Mengatur hak akses **4 peran inti (`Admin`, `Tutor`, `Siswa`, `Orang Tua`)** lewat *role/permission middleware*, direktif `@can`, serta **Policy** untuk isolasi data (mis. Orang Tua hanya mengakses progres anaknya sendiri). |
| **Lapisan *Realtime*** | **Laravel Reverb** + **Laravel Echo** *(opsional *fallback*: `wire:poll`)* | **Reverb v1.x** | Server WebSocket resmi Laravel untuk *push* notifikasi remedial dan pembaruan dasbor Tutor/Orang Tua secara seketika (butuh proses daemon `php artisan reverb:start` di lokal/VPS; bila memakai *shared hosting*, gunakan `wire:poll` berkala). |

---

## 2. Lingkungan Pengembangan Lokal (*Local Server*)

| Komponen | Pilihan | Versi / Catatan |
| --- | --- | --- |
| **Local Server Stack** | **Laragon** | `[PERLU DATA: versi Laragon]`; menyediakan Apache/Nginx, layanan MySQL, serta manajemen *virtual host* lokal (`.test`) untuk pengembangan di Windows. |
| **Package Manager PHP** | **Composer** | Mengikuti bawaan Laragon / instalasi lokal *(belum terdeteksi di `PATH` sistem saat dicek; dijalankan lewat terminal Laragon atau ditambahkan ke `PATH`)*. |
| **Node.js Runtime** | **Node.js** | Terdeteksi di mesin lokal: **`v26.8.1`** (untuk menjalankan Vite & *build* Tailwind CSS). |

---

## 3. Perangkat Pendukung Desain, Kontrol Versi, & Pengujian

- **Pemodelan UML (`2.7`):** **draw.io** ([UML_Notasi.drawio](file:///d:/KULIAH/SEMESTER%207/SKRIPSI%20KONSTANTA/Diagram/UML_Notasi.drawio)).
- **Kontrol Versi:** **Git** & **GitHub** — repositori aplikasi: `https://github.com/Jeskozyx/DynamicLMS` *(repositori naskah skripsi: `https://github.com/Jeskozyx/Skripsi-Konstanta-Education`)*.
- **Pengujian Sistem (`2.11` & `2.12`):**
  - *Black Box Testing* (verifikasi fungsional tiap modul & pembatasan akses 4 peran).
  - *User Acceptance Testing* (UAT — skenario operasional & kuesioner skala Likert bersama Admin, Tutor, Siswa, dan Orang Tua).
  - Pengujian ketepatan perhitungan skor penguasaan (Persamaan `2.1` & `2.2`) terhadap data acuan manual Konstanta Education.
- **Editor / IDE & Klien Database:** `[PERLU DATA: mis. VS Code, HeidiSQL (bawaan Laragon) / phpMyAdmin]`

---

## 4. Catatan Implementasi Awal

1. **Kompatibilitas Laragon & PHP 8.5:** Saat membuat proyek Laravel 13 baru di Laragon, pastikan versi PHP aktif di menu Laragon diarahkan ke **PHP 8.5** (atau minimal `8.3+`) dan Composer memakai versi PHP tersebut.
2. **Menjaga Beban Server tetap Ringan:** Jangan memicu *request* Livewire per detik untuk *countdown* latihan; cukup pakai Alpine.js di browser dan panggil Livewire hanya saat submit jawaban atau waktu habis.
3. **Sinkronisasi ke Naskah Skripsi:** Rincian *stack* final di atas siap dirujuk pada **Bab II (`2.8`)** (bila ingin ditambahkan ringkasannya) dan **Bab III** (bagian spesifikasi perangkat lunak pengembangan).
