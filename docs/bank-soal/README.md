# Bank Soal Lengkap UTBK-SNBT 2026 (Dynamic LMS Konstanta Education)

Dokumentasi ini merangkum seluruh bank soal terverifikasi yang tersinkronisasi dengan `database/data/dummy_questions.json` dan kurikulum resmi `docs/materi.md` (7 Materi, 51 Submateri, 3 tingkat kesulitan: Mudah, Sedang, Sulit; minimal 20 soal per submateri per tingkatan).

## Ringkasan per Materi

| No | Kelompok | Kode | Materi UTBK-SNBT | Submateri | Mudah | Sedang | Sulit | Total | Dokumen |
|---:|---|---|---|---:|---:|---:|---:|---:|---|
| 1 | A. TPS | `PU` | Penalaran Umum | 7 | 140 | 140 | 140 | **420** | [01-PU-penalaran-umum.md](./01-PU-penalaran-umum.md) |
| 2 | A. TPS | `PPU` | Pengetahuan & Pemahaman Umum | 5 | 100 | 100 | 100 | **300** | [02-PPU-pengetahuan-pemahaman-umum.md](./02-PPU-pengetahuan-pemahaman-umum.md) |
| 3 | A. TPS | `PBM` | Pemahaman Bacaan & Menulis | 6 | 120 | 120 | 120 | **360** | [03-PBM-pemahaman-bacaan-menulis.md](./03-PBM-pemahaman-bacaan-menulis.md) |
| 4 | A. TPS | `PK` | Pengetahuan Kuantitatif | 4 | 80 | 80 | 80 | **240** | [04-PK-pengetahuan-kuantitatif.md](./04-PK-pengetahuan-kuantitatif.md) |
| 5 | B. Tes Literasi | `LBI` | Literasi Bahasa Indonesia | 8 | 160 | 160 | 160 | **480** | [05-LBI-literasi-bahasa-indonesia.md](./05-LBI-literasi-bahasa-indonesia.md) |
| 6 | B. Tes Literasi | `LBE` | Literasi Bahasa Inggris | 8 | 160 | 160 | 160 | **480** | [06-LBE-literasi-bahasa-inggris.md](./06-LBE-literasi-bahasa-inggris.md) |
| 7 | B. Tes Literasi | `PM` | Penalaran Matematika | 13 | 260 | 260 | 260 | **780** | [07-PM-penalaran-matematika.md](./07-PM-penalaran-matematika.md) |
| | **Total** | **7 Materi** | **Seluruh UTBK-SNBT 2026** | **51** | **1020** | **1020** | **1020** | **3060** | |

## Cara Memuat Ulang ke Aplikasi

- Melalui antarmuka Tutor: buka `/tutor/bank-soal` lalu klik **Muat Soal Dummy** (bersifat idempoten, soal buatan lokal tetap aman).
- Melalui terminal Artisan: jalankan `php artisan db:seed --class=QuestionJsonSeeder`.
