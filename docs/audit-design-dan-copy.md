# Audit Desain, Aksesibilitas, dan Copywriting Dynamic LMS

Audit ini menerapkan tiga plugin yang baru dipasang (`anthropic-design`, `stop-slop`, dan `writing-skills`) pada antarmuka utama dan dokumentasi `DynamicLMS`.

## 1. Audit Aksesibilitas WCAG 2.1 AA (`anthropic-design: accessibility-review`)

**Standar:** WCAG 2.1 AA | **Cakupan:** `/login`, `/siswa`, `/siswa/latihan/{skill}`, `/orang-tua`, `/tutor/kelas`, `/admin`, dan kartu profil Scout FM.

| # | Temuan | Kriteria WCAG | Tingkat | Status Perbaikan |
|---|---|---|---|---|
| 1 | Tombol filter status di `/siswa` berukuran `min-h-10` (40 px), di bawah target sentuh 44 px | 2.5.5 Target Size | Major | Diperbaiki ke `min-h-11` (`skill-map-overview.blade.php`) |
| 2 | Tautan `Kembali ke Skill Map` di halaman latihan berukuran `min-h-9` (36 px) | 2.5.5 Target Size | Major | Diperbaiki ke `min-h-11` (`adaptive-practice-player.blade.php`) |
| 3 | Peringatan sisa waktu `<= 15` detik pada timer latihan hanya mengandalkan perubahan warna | 1.4.1 Use of Color | Major | Ditambahkan label teks `(Segera habis)` saat `remaining <= 15` (`adaptive-practice-player.blade.php`) |
| 4 | Status `wire:loading` di `/orang-tua` belum menyertakan atribut `role="status"` | 4.1.3 Status Messages | Minor | Ditambahkan `role="status"` (`child-progress-dashboard.blade.php`) |
| 5 | Label sumbu Y grafik tren SVG di `/orang-tua` memakai `font-size="11"` | 1.4.4 / Readability | Minor | Dinaikkan ke `font-size="12"` (`child-progress-dashboard.blade.php`) |

**Temuan positif yang sudah memenuhi standar:**
- Halaman `/login` sudah memiliki skip-link ke form, `aria-invalid`, `aria-describedby`, `aria-pressed` pada toggle password, serta target sentuh `>= 44 px`.
- Kartu profil Scout FM (Desain 2) sudah menjaga tinggi tetap (`0 px` loncatan), kontras skor merah-ke-hijau `>= 4,5:1`, tombol `Perluas Detail` (`min-h-11`), dan isolasi tombol `Escape` agar tidak ikut menutup modal luar.

## 2. Audit UX Copy, Stop-Slop, dan Writing Skills (`ux-copy`, `stop-slop`, `microsoft-style`, `plain-language`, `google-dev-docs`, `de-ai`)

| Lokasi | Sebelum | Sesudah | Prinsip yang Diterapkan |
|---|---|---|---|
| `adaptive-practice-player.blade.php` | "Sesi dihentikan otomatis karena batas kesalahan tercapai. Draf rekomendasi remedial sudah masuk ke antrean Tutor untuk ditinjau dan disetujui sebelum dikirim ke beranda Anda." | "Batas kesalahan sesi tercapai, jadi sistem menghentikan latihan. Tutor akan meninjau hasil Anda lalu mengirim rekomendasi materi remedial ke beranda." | `stop-slop` (kalimat aktif, sebut pelaku), `ux-copy` (jelas dan empatik) |
| `child-progress-dashboard.blade.php` | "Pantauan profil kompetensi 7 subtes UTBK-SNBT dan perkembangan belajar kelas ELC dalam bahasa yang mudah dipahami (akses baca saja)." | "Pantau nilai 7 subtes UTBK-SNBT, tren latihan, dan catatan tutor anak Anda di kelas ELC. Halaman ini khusus pemantauan." | `plain-language` (langsung ke aksi pengguna), `microsoft-style` (sapaan langsung) |
| `class-dashboard.blade.php` | "Matriks penguasaan siswa per submateri Q-Matrix, inspeksi Kartu Profil Kompetensi individu, dan kendali sinkronisasi adaptif A2." | "Pantau nilai siswa per submateri, buka Kartu Profil Kompetensi individu, dan atur sinkronisasi level adaptif." | `plain-language` (pangkas jargon internal), `stop-slop` (kata kerja aktif) |
| `login.blade.php` | "Masukkan email dan password akun terdaftar Anda." | "Masukkan email dan password akun Konstanta Anda." | `microsoft-style` (spesifik dan ringkas) |
| `README.md` | Boilerplate default Laravel (HTML/badge generik) | Dokumentasi instalasi, `start-lms.bat`, tabel akun 4 peran, dan perintah uji khusus Dynamic LMS | `google-dev-docs` (judul berbasis tugas, langkah bernomor), `de-ai` |

## 3. Penilaian Rubrik `stop-slop` pada Copy & README Terbaru

| Dimensi | Skor | Catatan |
|---|---|---|
| Directness | 9/10 | Setiap kalimat langsung menuju aksi atau fakta tanpa pembuka basa-basi |
| Rhythm | 8/10 | Variasi kalimat pendek dan tabel ringkas tanpa tanda em dash |
| Trust | 9/10 | Menyampaikan status remedial dan pemantauan secara jujur tanpa eufemisme |
| Authenticity | 9/10 | Bahasa Indonesia alami untuk siswa SMA, orang tua, tutor, dan pengembang |
| Density | 9/10 | Tanpa jargon internal yang tidak perlu atau kata keterangan mubazir |
| **Total** | **44/50** | Lulus ambang batas `>= 35/50` |

## 4. Catatan Audit Design System (`anthropic-design: design-system`)

- Token warna utama (`--lms-primary`, `--lms-secondary`, `--brand-navy`, `--priority-text`) sudah terpusat di `resources/css/app.css`.
- Nilai hex warna merah-ke-hijau pada skor (`#b91c1c`, `#c2410c`, `#a16207`, `#4d7c0f`, `#047857`) saat ini masih ditulis berulang di `profile-card-fm.blade.php` dan `student-profile-card.blade.php`. Rekomendasi iterasi berikutnya: pindahkan lima warna skor tersebut ke variabel CSS semantik `--score-remedial` sampai `--score-mastered` di `resources/css/app.css` agar terkelola di satu tempat.
