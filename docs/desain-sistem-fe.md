# Desain Sistem *Frontend* : *Dynamic LMS* Konstanta Education

Dokumen ini merupakan rancangan *Design System* dan spesifikasi antarmuka *frontend* untuk ***Dynamic LMS* Konstanta Education** (`Laravel 13 + Livewire v4 + Alpine.js + Tailwind CSS v4`). Token dasar dan pola visual diekstrak langsung dari situs produksi **`konstantaedu.com`** (beranda `/`, bagian `#program`, footer, `/tryout/hasil/elc/kelas-12`, `/tryout/hasil/elc/kelas-12/to-6-snbt-elc-12`, dan `/latihan-soal/snbt-pu-paket-1`, termasuk token `--lms-*` pada stylesheet produksi), lalu diperluas dan diselaraskan dengan kebutuhan **4 peran** (*Admin, Tutor, Siswa, Orang Tua*), pedoman aksesibilitas WCAG 2.2 AA, serta ruang lingkup Bab II dan *Naskah Akademik Dynamic LMS*.

> **Arah Desain (*Design Read*):** Aplikasi *Dynamic LMS* akademik kelas reguler *Exclusive Learning Class* (ELC) untuk 4 peran (`Admin`, `Tutor`, `Siswa`, `Orang Tua`), berakar pada identitas tenang-terstruktur Konstanta Education (`--lms-primary` teal tua, `--brand-navy`, dan kanvas mint lembut), dengan dial **ENERGY 1 / RHYTHM 2 / MOTION 1**.
>
> - **ENERGY 1 (Tenang):** Antarmuka belajar dan analisis dipakai dalam sesi panjang (latihan soal dan tinjauan ~70 siswa per kelas), sehingga kontras dan ruang kosong diutamakan dibanding dekorasi ramai.
> - **RHYTHM 2 (Seimbang):** Struktur tiap layar ditentukan oleh keputusan utama penggunanya (bukan menyalin pola seragam "4 kartu KPI + grafik + tabel" di setiap halaman).
> - **MOTION 1 (Minimal):** Hanya transisi hover, focus, drawer, dan dialog yang bermakna; tanpa animasi mengambang (*float*), *bounce*, atau *pulse* berulang, serta menghormati `prefers-reduced-motion: reduce`.

---

## 1. Pondasi Teknologi *Frontend*

| Aspek | Referensi di `konstantaedu.com` | Implementasi di *Dynamic LMS* | Alasan Teknis |
| --- | --- | --- | --- |
| **Framework & Reaktivitas** | Next.js App Router | **Laravel 13 + Livewire v4 + Alpine.js** | Menjaga tumpukan tunggal PHP 8.5 sesuai [spesifikasi-teknis.md](./spesifikasi-teknis.md); Alpine.js menjalankan timer dan interaksi lokal tanpa membebani server. |
| **CSS Framework** | **Tailwind CSS v4.3.0** (`@theme` + utilitas) | **Tailwind CSS v4** via Vite | Token CSS langsung terpetakan ke kelas utilitas melalui blok `@theme inline`. |
| **Autentikasi & Otorisasi** | Gerbang kode akses publik | **Laravel Fortify** (*Livewire Starter Kit*) + **`spatie/laravel-permission`** + **Policy** | Registrasi publik dinonaktifkan (akun dikelola Admin); Policy mengisolasi data per peran (mis. Orang Tua hanya mengakses data anaknya). |
| **Lapisan *Realtime*** | Tidak ada | **Laravel Reverb v1.x** + Laravel Echo *(fallback: `wire:poll`)* | Memperbarui notifikasi rekomendasi remedial dan dasbor Tutor/Orang Tua tanpa *reload* manual. |
| **Ikon Antarmuka** | **Lucide Icons** (`lucide-react`, inline `<svg>` dengan `stroke-width="2"`) | **Lucide Blade Icons** / inline SVG (`stroke-width="2"`, `aria-hidden="true"`) | Menjaga keselarasan visual 1:1 dengan situs produksi; ikon dipilih hanya jika memperjelas aksi/status, tanpa ikon dekoratif generik atau emoji. |
| **Overlay, Dialog & Toast** | Sonner (`[data-sonner-toaster]`) | Elemen native **`<dialog>`** (`showModal()`), **`popover`**, dan komponen Toast Alpine/Livewire (`aria-live="polite"`) | Memanfaatkan *top layer*, *focus trapping*, dan tombol `Esc` bawaan browser tanpa dependensi berat. |
| **Visualisasi Data** | HTML + Tailwind CSS murni (`0` library grafik pihak ketiga) | **HTML + Tailwind CSS** (bar penguasaan & distribusi) + **Inline Blade SVG** (grafik garis tren *time-decay*) | Reaktif penuh terhadap pembaruan Livewire v4 tanpa masalah inisialisasi ulang objek JS. |

---

## 2. Token Desain & Audit Kontras WCAG AA

### 2.1 Palet Warna Terstruktur (Konstanta + `--lms-*` Produksi)

Sesuai prinsip kesederhanaan palet, antarmuka *Dynamic LMS* dibatasi pada **2 warna inti** (`--lms-primary` teal tua & `--brand-navy`), **1 kelompok netral** (`#FFFFFF` / `#EEF9F8` / `#F8FAFC`), dan **1 aksen terkendali** (`--lms-secondary` kuning hangat), ditambah penanda semantik status (*Perlu Perhatian* dan *Galat*) yang hanya muncul pada kondisi data nyata.

> **Temuan Penting Audit Kontras:** Warna teal terang situs publik `--brand-teal` (`#00A8A8`) hanya mencapai rasio **2,93:1** terhadap putih dan **2,72:1** di atas `--brand-mint` (`#E9FAF8`), sehingga **gagal WCAG AA** untuk teks maupun label tombol. Namun stylesheet produksi `konstantaedu.com` sendiri sudah mendefinisikan token **`--lms-primary: #007F87`** (`4,79:1`) dan **`--lms-primary-strong: #00656C`** (`6,82:1`). Karena itu, *Dynamic LMS* memakai `--lms-primary` dan `--lms-primary-strong` untuk seluruh teks, tautan, dan tombol, sementara `#00A8A8` hanya dipakai pada elemen pengisi grafis non-teks (mis. isian *progress bar*).

| Token CSS | Nilai HEX | Peran di *Dynamic LMS* | Alasan Pemilihan (1 Baris) |
| --- | --- | --- | --- |
| `--lms-primary` / `--primary` | **`#007F87`** | Tombol aksi utama, tautan aktif, tab aktif, *focus ring* | Token LMS resmi Konstanta yang lulus WCAG AA (`4,79:1`) di atas putih dan dengan teks putih. |
| `--lms-primary-strong` | **`#00656C`** | Kondisi *hover*/*active* tombol utama, teks *pill* mint, menu aktif | Memberi umpan balik interaksi jelas dan kontras tinggi (`6,10:1` di atas `#DFF7F6`). |
| `--lms-primary-soft` | **`#DFF7F6`** | Latar *pill* tuntas, sorotan item navigasi aktif, latar kotak info | Menandai elemen aktif secara halus tanpa mengganggu keterbacaan teks. |
| `--brand-teal` | **`#00A8A8`** | Pengisi *progress bar*, batang grafik, aksen grafis non-teks | Mempertahankan nuansa teal cerah khas `konstantaedu.com` tanpa melanggar kontras teks. |
| `--brand-navy` / `--foreground` | **`#102A43`** | Teks utama, judul halaman, kepala tabel, latar footer | Kontras sangat tinggi (`14,64:1` di atas putih) untuk kenyamanan baca jangka panjang. |
| `--lms-canvas` | **`#EEF9F8`** | Latar halaman kanvas aplikasi (di luar kartu putih) | Memisahkan kartu konten putih dari latar tanpa membutuhkan bayangan tebal di setiap kartu. |
| `--brand-white` / `--card` | **`#FFFFFF`** | Permukaan kartu utama, sidebar, dialog, panel soal | Memberi permukaan bersih agar teks soal dan tabel nilai mudah dipindai. |
| `--brand-off-white` | **`#F8FAFC`** | Latar wacana soal, baris tabel bergantian, panel sekunder | Membedakan blok konteks soal dari area opsi jawaban. |
| `--muted` | **`#EEF6F6`** | Latar tombol pasif, chip soal belum dijawab, *track* bar | Menunjukkan kondisi netral/belum terisi secara konsisten. |
| `--muted-foreground` | **`#5F7282`** | Label sekunder, subjudul, metadata waktu, label sumbu | Lulus AA di atas putih (`4,98:1`) dan kanvas (`4,64:1`). |
| `--border` | **`#D7ECEA`** | Garis pemisah struktural kartu, header, dan baris tabel | Pembatas visual lembut agar kartu tidak terasa berat oleh kotak bertumpuk. |
| `--input-border` | **`#6E9694`** | Garis tepi kontrol interaktif (`input`, `select`, `textarea`, checkbox) | Menggantikan `#C9E3E0` (`1,35:1`) agar memenuhi batas kontras non-teks WCAG 1.4.11 (`3,25:1`). |
| `--lms-secondary` / `--brand-yellow` | **`#FFD147`** / **`#FFD166`** | Aksen terkendali (*Trik Cepat*, penanda pengumuman penting) | Satu aksen hangat khas Konstanta untuk momen sorotan kunci. |
| `--lms-secondary-soft` | **`#FFF6CC`** | Latar badge **Sedang Berkembang**, kotak *Trik Cepat* | Kontras tinggi (`13,46:1`) saat dipadukan dengan teks `--brand-navy`. |
| `--brand-pink` | **`#FF5DA2`** | Penanda grafis non-teks untuk prioritas / nilai puncak | Dipertahankan hanya sebagai aksen grafis agar konsisten dengan situs produksi. |
| `--priority-bg` / `--priority-text` | **`#FFF1F5`** / **`#BE185D`** | Badge & peringatan **Perlu Perhatian** / pemicu remedial | Turunan ramah kontras (`5,51:1`) dari `--brand-pink` agar teks prioritas terbaca jelas. |
| `--destructive` / `--destructive-bg` / `--destructive-text` | **`#DC2626`** / **`#FEF2F2`** / **`#B91C1C`** | Pesan galat validasi form, jawaban salah, aksi hapus | Memisahkan status galat sistem dari status akademik dengan rasio >= `4,83:1`. |
| `--hero-dark-start` / `--hero-dark-end` | **`#062E36`** / **`#0D6E68`** | Banner ringkasan skor personal & header evaluasi akhir | Memberi titik fokus tunggal pada rangkuman capaian evaluasi. |

### 2.2 Tabel Verifikasi Kontras WCAG 2.2 AA (Terukur)

Seluruh pasangan warna utama telah diukur memakai alat pengecek kontras WCAG (`check_contrast`):

| Pasangan (Teks / Elemen di atas Latar) | Rasio Terukur | Teks Normal (>= 4,5:1) | Teks Besar / Non-Teks (>= 3,0:1) | Keputusan Pemakaian |
| --- | --- | --- | --- | --- |
| `#102A43` di atas `#FFFFFF` | **14,64:1** | Lulus | Lulus | Teks utama, judul, isi soal |
| `#FFFFFF` di atas `#082E36` | **14,44:1** | Lulus | Lulus | Tombol CTA kartu paket Bank Soal & chip filter aktif |
| `#102A43` di atas `#EEF9F8` | **13,62:1** | Lulus | Lulus | Judul di atas kanvas aplikasi |
| `#102A43` di atas `#FFF6CC` | **13,46:1** | Lulus | Lulus | Badge *Sedang Berkembang* & *Trik Cepat* |
| `#FFD166` di atas `#062E36` | **10,03:1** | Lulus | Lulus | Label sorotan di atas banner gelap |
| `#FFD166` di atas `#082E36` | **10,01:1** | Lulus | Lulus | Lencana centang/langkah aktif pada filter Bank Soal |
| `#FFFFFF` di atas `#00656C` | **6,82:1** | Lulus | Lulus | Tombol utama (*hover*/*active*), header gelap |
| `#FFFFFF` di atas `#0B6E63` | **6,13:1** | Lulus | Lulus | Kondisi *hover* tombol CTA kartu paket Bank Soal |
| `#00656C` di atas `#DFF7F6` | **6,10:1** | Lulus | Lulus | Badge *Sudah Dikuasai*, tautan menu aktif |
| `#FFFFFF` di atas `#0D6E68` | **6,09:1** | Lulus | Lulus | Teks di ujung terang gradien banner skor |
| `#B91C1C` di atas `#FEF2F2` | **5,91:1** | Lulus | Lulus | Banner galat & opsi jawaban salah |
| `#BE185D` di atas `#FFF1F5` | **5,51:1** | Lulus | Lulus | Badge *Perlu Perhatian* / prioritas remedial |
| `#5F7282` di atas `#FFFFFF` | **4,98:1** | Lulus | Lulus | Teks sekunder di atas kartu putih |
| `#DC2626` di atas `#FFFFFF` | **4,83:1** | Lulus | Lulus | Pesan kesalahan validasi di bawah input |
| `#007F87` di atas `#FFFFFF` (dan sebaliknya) | **4,79:1** | Lulus | Lulus | Tombol aksi primer, tautan, *focus ring* |
| `#5F7282` di atas `#EEF9F8` | **4,64:1** | Lulus | Lulus | Subjudul / *breadcrumb* di atas kanvas |
| `#6E9694` di atas `#FFFFFF` | **3,25:1** | Gagal | **Lulus (Non-Teks)** | Garis tepi kotak `input`/`select`/`textarea` |
| `#00A8A8` di atas `#FFFFFF` | **2,93:1** | Gagal | Gagal | **Dilarang untuk teks**; hanya isian bar/grafik |
| `#FF5DA2` di atas `#FFFFFF` | **2,86:1** | Gagal | Gagal | **Dilarang untuk teks**; ganti ke `#BE185D` |
| `#C9E3E0` di atas `#FFFFFF` | **1,35:1** | Gagal | Gagal | **Dilarang untuk border input**; ganti ke `#6E9694` |

### 2.3 Pemetaan Warna Status Penguasaan (Subbab `2.5.4` *Dynamic LMS*)

Setiap indikator status **wajib** menyertakan label teks dan/atau ikon bentuk (tidak pernah mengandalkan warna semata, sesuai WCAG 1.4.1):

| Rentang Skor ($P_k$) | Kategori Penguasaan | Tindak Lanjut Sistem | Kelas & Token AA | Penanda Bentuk / Ikon |
| --- | --- | --- | --- | --- |
| **`>= 75%`** | **Sudah Dikuasai** | Kompetensi tuntas; diarahkan menjaga retensi atau pengayaan | `bg-lms-primary-soft text-lms-primary-strong border border-lms-primary/30` (`6,10:1`) | Ikon centang (`CheckCircle2`) + label `"Sudah Dikuasai"` |
| **`50% - 74%`** | **Sedang Berkembang** | Dianjurkan melanjutkan latihan mandiri berjenjang | `bg-lms-secondary-soft text-brand-navy border border-amber-400/60` (`13,46:1`) | Ikon progres (`TrendingUp`) + label `"Sedang Berkembang"` |
| **`< 50%`** | **Perlu Perhatian** | Memicu prioritas remedial otomatis & saran tinjauan Tutor (*Human-in-the-Loop*) | `bg-priority-bg text-priority-text border border-priority-text/30` (`5,51:1`) | Ikon peringatan (`AlertTriangle`) + label `"Perlu Perhatian"` |

### 2.4 Tipografi

- **Sans Utama (`--font-sans-stack`):** `Arial, Helvetica, sans-serif` (selaras penuh dengan `konstantaedu.com`; memakai font sistem bebas muatan jaringan sehingga tidak memicu *layout shift* / CLS pada halaman latihan dan dasbor).
- **Monospace (`--font-mono-stack`):** `"Courier New", Courier, monospace` (khusus angka penghitung waktu ujian `Sisa Waktu: 20:00`, kode soal, dan kode keterampilan Q-matrix seperti `MAT-STAT-01`; tidak dipakai untuk judul besar dekoratif).
- **Skala Tipografi Responsif (`rem` agar mendukung zoom teks 200% tanpa terpotong):**
  - *Page Title (`<h1>`)*: `clamp(1.5rem, 2.4vw, 2rem)` (`24px` mobile hingga `32px` desktop), `font-bold` / `font-black`, `leading-tight`, `--brand-navy`.
  - *Section Heading (`<h2>`)*: `1.25rem` (`20px`) hingga `1.5rem` (`24px`), `font-bold`, `--brand-navy`.
  - *Card Title / Header Soal (`<h3>`)*: `1.0625rem`–`1.125rem` (`17px`–`18px`), `font-bold`.
  - *Body / Teks Soal*: `0.9375rem`–`1rem` (`15px`–`16px`), `leading-relaxed` (`1.625`), lebar baca ideal `max-w-[68ch]` untuk wacana panjang.
  - *KPI / Skor Utama*: `clamp(1.75rem, 3vw, 2.25rem)`, `font-black`, `tabular-nums`, `tracking-tight`.
  - *Caption / Label Tabel / Metadata*: `0.75rem`–`0.8125rem` (`12px`–`13px`), `font-semibold`, warna `--muted-foreground` (minimal `12px` agar tetap nyaman dibaca; hindari teks `10px` pada konten operasional).
  - *Section Kicker*: dipakai hanya jika menambah konteks kelompok/fase (bukan mengulang judul `<h1>` tepat di bawahnya); `0.75rem`, `font-bold`, `uppercase`, `tracking-[0.12em]`, warna `--lms-primary`.

### 2.5 Skala *Spacing*, *Border Radius*, *Shadow*, & *Dose Caps*

- **Container & Breakpoint Konten (3 State Responsif):**
  - **Mobile (`< 640px`):** 1 kolom penuh, padding halaman `1rem` (`16px`), *gap* kartu `0.75rem` (`12px`), target sentuh minimal `44px x 44px` (`min-h-11 min-w-11`).
  - **Tablet / Laptop Kecil (`640px - 1023px`):** 2 kolom untuk grid kartu/soal bila relevan, padding halaman `1.5rem` (`24px`), navigasi tetap via drawer yang dapat dipanggil dari topbar.
  - **Desktop (`>= 1024px`):** *App shell* dengan sidebar kiri (`256px` terbuka / `72px` *collapsed*) + area konten `max-w-6xl` (`1152px`), padding halaman `2rem` (`32px`).
- **Hierarki Radius (bukan semua kapsul):**
  - `rounded-lg` (`8px`): *input*, *select*, tombol nomor soal, sel matriks Q-matrix.
  - `rounded-xl` (`12px`): opsi jawaban, kotak wacana, baris aksi, tombol sekunder di dalam form.
  - `rounded-card` (`16px`): kartu konten standar, tabel data.
  - `rounded-panel` (`24px`): modal `<dialog>`, panel ringkasan utama, kartu login.
  - `rounded-full` (`9999px`): **khusus** tombol CTA primer 3D, badge status penguasaan, dan avatar inisial.
- **Batasan Dosis (*Dose Caps*) untuk Efek Visual:**
  - *Glassmorphism* (`backdrop-blur-md`): **maksimal 1 elemen** (hanya *sticky topbar*). Kartu, sidebar, dan modal tetap solid `#FFFFFF`.
  - *Shadow*: kartu standar **datar** (`border border-border bg-white`); `.shadow-soft` hanya dipakai untuk elevasi bermakna (kartu login, dropdown/popover, modal `<dialog>`, dan *sticky action bar*).
  - *Glow*: tidak dipakai di seluruh antarmuka LMS.
  - *Nested boxes*: maksimal 1 lapisan kartu per kelompok konten; pisahkan subbagian di dalam kartu memakai ruang kosong (`gap-4`/`space-y-4`) atau garis pemisah tipis (`border-t border-border`), bukan kartu berbingkai di dalam kartu.

### 2.6 Spesifikasi Ukuran & Anatomi Komponen (*Measured Pixel/Rem Specs*)

Tabel berikut merangkum ukuran eksak hasil pengukuran `getBoundingClientRect()` dan aturan CSS terkompilasi pada `konstantaedu.com` (`1rem = 16px`), disandingkan dengan ukuran standar yang dikunci untuk ***Dynamic LMS*** (termasuk penyesuaian target sentuh minimal `44x44px` di mobile sesuai WCAG / R-03):

#### A. Varian *Card* (Kartu Konten, Soal, KPI, & Login)

| Varian Komponen | Hasil Ukur di `konstantaedu.com` (`W x H`, Padding, Radius) | Standar Dikunci di *Dynamic LMS* |
| --- | --- | --- |
| **Kartu Standar (`.card-lms` / `.brand-card`)** | Aturan CSS `.brand-card`: `radius: 16px`, `border: 1px solid #e9faf8`, `shadow: 0 18px 60px rgba(16,42,67,0.10)` (situs tidak memakai `[data-slot="card"]`). | Lebar `100%` mengikuti kolom grid; `padding: 20px` (`p-5`, mobile `16px` / `p-4`); `radius: 16px` (`rounded-card`); `border: 1px solid var(--border)`; latar `#FFFFFF` datar tanpa shadow tebal. |
| **Kartu Auth / Login / Gerbang Kode** | `448 x 434 px` (`max-w-md`), `p-8` (`32px`), `radius: 16px`, lencana logo `56 x 56 px` (`size-14`, `radius: 24px`). | `max-w-md` (`448px`), `w-full`, `p-6 sm:p-8` (`24px` mobile / `32px` desktop), `radius: 24px` (`rounded-panel`), `shadow-soft`, lencana logo `56 x 56 px`. |
| **Kartu KPI / Metrik Ringkasan** | `min-h-40` (`160px`), `p-5` (`20px`), `radius: 16px`, strip atas `4px` (`h-1`), kotak ikon `40 x 40 px` (`size-10 rounded-2xl`), angka `36px`. | `min-h-[136px]`, `p-4 sm:p-5` (`16px`/`20px`), `radius: 16px`, kotak ikon `40 x 40 px` (`radius: 12px`), angka `28px-36px` (`tabular-nums`); strip atas `4px` hanya jika menandai kategori status nyata. |
| **Kartu Program / Modul Besar** | `#program article`: `466 x 538 px` (2 kolom), `p-5` (`20px`), `gap-5` (`20px`), `radius: 32px` (`rounded-section`), panel dalam `424 x 112 px` (`p-4`, `radius: 24px`). | Untuk kartu kelas ELC / paket utama: `p-5` (`20px`), `gap-4` (`16px`), `radius: 20px-24px` (`rounded-panel`), tanpa penumpukan kotak berlapis. |
| **Kartu Soal (`<article>`)** | Lebar kontainer `952px` (`max-w-5xl`), tinggi mengikuti isi (`675-995px`), `p-5 sm:p-7` (`20px` / `28px`), `radius: 16px`, lencana nomor `28 x 28 px` (`size-7 rounded-lg`). | `max-w-4xl` (`896px`), `p-4 sm:p-6` (`16px` mobile / `24px` desktop), `radius: 16px` (`rounded-card`), header soal `pb-3.5` (`14px`), lencana nomor `28 x 28 px` (`radius: 8px`). |
| **Kotak Wacana / Konteks Soal** | `894 x 138 px`, `mt-4`, `p-4 sm:p-5` (`16px` / `20px`), `radius: 12px` (`rounded-xl`), `border: 1px`, teks `14px`. | `p-4 sm:p-5` (`16px` / `20px`), `radius: 12px` (`rounded-xl`), latar `--brand-off-white` (`#F8FAFC`), `border: 1px solid var(--border)`, lebar teks `max-w-[68ch]`. |
| **Kartu Opsi Jawaban (`<label>`)** | `894 x 62 px` (1 baris), `p-3 sm:p-4` (`12px` / `16px`), `gap-3` (`12px`), `radius: 12px` (`rounded-xl`), chip huruf `28 x 28 px` (`size-7 rounded-lg`). | `min-h-[56px]`, `p-3 sm:p-4` (`12px` / `16px`), `gap-3` (`12px`), `radius: 12px` (`rounded-xl`), `border: 1px`, chip huruf `28 x 28 px` (`radius: 8px`). |
| **Kartu Navigasi Nomor Soal & Chip** | Kartu `952 x 86 px` (`p-3.5` = `14px`, `radius: 16px`); chip nomor `32 x 32 px` (`size-8`, `radius: 8px`, teks `12px`). | Kartu `p-3.5` (`14px`), `radius: 16px`; chip nomor **`40 x 40 px`** desktop dan **`44 x 44 px`** mobile (`gap-2` = `8px`, `radius: 8px`, teks `12px font-bold`) agar aman disentuh jempol. |

#### B. *Alert*, *Callout*, *Banner*, & *Toast*

Pada `konstantaedu.com` tidak terdapat primitif `[data-slot="alert"]` terpisah, melainkan 4 varian *callout/banner* kontekstual dan *Sonner Toast*. Ukuran tersebut distandarkan menjadi komponen `.alert-lms` dan `.toast-lms` berikut:

| Komponen | Hasil Ukur di `konstantaedu.com` | Standar Dikunci di *Dynamic LMS* |
| --- | --- | --- |
| **Inline Alert / Info Callout (dalam Form/Kartu)** | Kotak info Access Gate: `382 x 80 px`, `p-4` (`16px`), `gap-3` (`12px`), `radius: 16px`, ikon `16 x 16 px` (`size-4`), teks `14px` (`leading-6`). | Lebar `100%`, `min-h-[52px]`, `p-3.5 sm:p-4` (`14px`/`16px`), `gap-3` (`12px`), `radius: 12px` (`rounded-xl`), `border: 1px`, ikon `18 x 18 px` (`shrink-0 mt-0.5`), judul `14px font-bold`, isi `13px-14px leading-5`. |
| **Page Banner Alert (Lebar Penuh Halaman)** | Mode Info Banner latihan: `952 x 74 px`, `p-4` (`16px`), `gap-3` (`12px`), `radius: 16px` (`rounded-2xl`), `border: 1px`. | Lebar `100%` kontainer, `min-h-[60px]`, `p-4` (`16px`), `gap-3` (`12px`), `radius: 16px` (`rounded-card`), `border: 1px`; memakai `role="alert"` untuk galat/peringatan kritis atau `role="status"` untuk info. |
| **Callout *Trik Cepat* / Catatan Pedagogis** | `852 x 101.5 px`, `p-3.5 sm:p-4` (`14px`/`16px`), `radius: 8px` (`rounded-lg`), `border: 1px`, header `12px` (`gap: 6px`), isi `13px-14px`. | `p-3.5 sm:p-4` (`14px`/`16px`), `radius: 12px` (`rounded-xl`), latar `--lms-secondary-soft` (`#FFF6CC`), `border: 1px solid` amber, teks `--brand-navy` (`13,46:1`). |
| **Toast Notifikasi (`Sonner` -> Alpine/Livewire)** | CSS `[data-sonner-toast]`: lebar `--width` (`356px`), `padding: 16px`, `gap: 6px`, `radius: 8px`, `border: 1px`, `font-size: 13px`, ikon `16 x 16 px`, `shadow: 0 4px 12px rgba(0,0,0,0.10)`. | Pojok kanan-bawah desktop / atas-tengah mobile: `w-[min(360px,calc(100vw-2rem))]`, `min-h-[52px]`, `p-4` (`16px`), `gap-2.5` (`10px`), `radius: 12px` (`rounded-xl`), `border: 1px`, teks `13px`, ikon `16 x 16 px`, tombol tutup `32 x 32 px` (hit-area `44px`), `aria-live="polite"`. |

#### C. *Modal / Dialog*, *Button*, *Badge*, *Input*, *Tabs*, & *Table*

| Komponen | Hasil Ukur di `konstantaedu.com` | Standar Dikunci di *Dynamic LMS* |
| --- | --- | --- |
| **Modal Konfirmasi (`sm`, `<dialog>`)** | *(Tidak terobservasi terpisah)* | `w-[calc(100%-2rem)] max-w-md` (`448px`), `p-6` (`24px`), `gap-4` (`16px`), `radius: 20px-24px` (`rounded-panel`), `shadow-lift` (untuk konfirmasi persetujuan/tolak remedial & hapus data). |
| **Modal Evaluasi / Form (`md`, `<dialog>`)** | Modal Hasil Evaluasi: `512 x 734.5 px` (`max-w-lg`), header `p-6` (`24px`, ikon `56 x 56 px`), isi `p-6` (`24px`), `radius: 16px`, 3 ubin metrik `147 x 78 px` (`p-3`, `gap-2.5` = `10px`, `radius: 12px`). | `w-[calc(100%-2rem)] max-w-lg` (`512px`), `max-h-[calc(100dvh-2rem)]`, header & isi `p-5 sm:p-6` (`20px`/`24px`), `radius: 24px` (`rounded-panel`). |
| **Modal Detail / Pratinjau Lebar (`lg`, `<dialog>`)** | Promo/Info Dialog: `768 x 631 px` (`max-w-3xl`), `max-h-[calc(100dvh-2rem)]`, `p-5 sm:p-7` (`20px`/`28px`), `gap-5` (`20px`), `radius: 24px`. | `w-[calc(100%-2rem)] max-w-3xl` (`768px`), `max-h-[calc(100dvh-2rem)]`, `overflow-y-auto`, `p-5 sm:p-7` (`20px`/`28px`), `radius: 24px` (untuk pratinjau paket soal/berkas tugas). |
| **Button (`sm` / `md` / `lg` / `icon`)** | `sm`: `h-9` (`36px`, `px-4` `16px`, `12px`); `md`: `h-11` (`44px`, `px-5` `20px`, `14px`); `lg`: `h-12` (`48px`, `px-6` `24px`, `14px`); `icon`: `40 x 40 px` (`size-10`); ikon dalam tombol `16 x 16 px`; bibir 3D `4px` (primer) & `2px` (sekunder). | Default menggunakan **`md` (`h-11` = `44px`, `px-5` = `20px`, teks `14px`)**; `lg` (`48px`) untuk CTA utama halaman; `sm` (`36px`) hanya untuk aksi sekunder tabel desktop; tombol khusus ikon dinaikkan ke **`44 x 44 px` (`size-11`)**; bibir 3D primer `3px` (`#00656C`). |
| **Badge Status (`[data-slot="badge"]`)** | Tinggi `26px`, `px-3 py-1` (`12px x 4px`), `text-xs` (`12px`, atau `11px` pada topik soal), `radius: 9999px`, `border: 1px`. | Tinggi `26px` (`min-h-[26px]`), `px-3 py-1` (`12px x 4px`), `gap-1.5` (`6px`), `text-xs` (`12px font-semibold`), ikon `14 x 14 px`, `radius: 9999px`, `border: 1px`. |
| **Input, Select, & Textarea** | Input utama: tinggi **`44px` (`h-11`)**, `px-4 py-2` (`16px x 8px`), `text-sm` (`14px`), `border: 1px`, `radius: 16px` (input kompak simulasi `32px`). | Tinggi standar **`44px` (`min-h-11`)**, `px-3.5 py-2` (`14px x 8px`), `text-sm` (`14px`, di mobile `16px` bila perlu mencegah auto-zoom iOS), `border: 1px solid #6E9694`, **`radius: 8px` (`rounded-lg`)** agar tegas terbedakan dari kartu (`16px`) dan tombol (`full`). |
| **Segmented Control / Tabs** | Kontainer `p-1` (`4px`), `radius: 12px`, tinggi `~38px`; tombol tab `h-7` (`28px`, `px-3 py-1.5`, teks `12px`, ikon `14px`). | Kontainer `p-1` (`4px`), `radius: 12px` (`rounded-xl`); tombol tab dinaikkan ke **`min-h-9` (`36px` desktop) / `min-h-10` (`40px` mobile)**, `px-3.5` (`14px`), teks `13px-14px font-semibold`. |
| **Sticky Bars (Topbar, Sub-Header, Bottom Bar)** | Header utama `80px` (`h-20`); Sub-header latihan `py-3 px-4 sm:px-6` + kotak timer `179 x 30 px` (`px-3 py-1.5`, `radius: 12px`); Sticky bottom bar `73px` (`p-3.5` = `14px`). | Topbar LMS **`64px` (`h-16`)** (lebih hemat ruang vertikal dari `80px`); Sub-header latihan `min-h-[52px]` (`py-2.5 px-4`), kotak timer `min-h-[34px] px-3 py-1.5`; Sticky bottom bar `min-h-[68px] p-3.5`. |
| **Tabel Data & Baris Matriks** | Baris pernyataan Benar/Salah: `p-3.5` (`14px`), `gap-3` (`12px`), lencana nomor `20 x 20 px`. | Header `<thead>` tinggi **`44px`** (`px-4 py-3`, teks `12px uppercase`); baris `<tbody>` tinggi minimal **`52px`** (`px-4 py-3.5`, teks `14px`); sel checkbox *Q-Matrix* `min-w-11 h-11` (`44 x 44 px`). |

### 2.7 Sistem Ikon Lucide (Atribut SVG, Skala Ukuran, & Katalog Semantik)

Hasil inspeksi seluruh rute `konstantaedu.com` (`/`, `/latihan-soal`, dan halaman pengerjaan soal) menunjukkan bahwa **hampir 100% ikon antarmuka berasal dari pustaka Lucide** (`class="lucide lucide-<nama>"`), dengan hanya 2 pengecualian chevron tipis kustom pada *carousel* testimoni beranda.

#### A. Atribut SVG Standar
Seluruh ikon menggunakan atribut bawaan Lucide berikut:
```html
<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="2"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
```
- **Pengecualian ketebalan garis:** lencana centang kecil (`14x14 px`) pada kartu *Jalur Ujian* aktif memakai `stroke-width="3"` agar tetap tegas pada ukuran mikro.
- **Aturan aksesibilitas:** seluruh SVG di samping teks wajib diberi `aria-hidden="true"`; untuk tombol khusus ikon tanpa teks terlihat, wajib diberi `aria-label` pada elemen `<button>` pembungkusnya.

#### B. Skala Ukuran Ikon & Konteks Pemakaian

| Kelas Tailwind | Ukuran (`px`) | Konteks Pemakaian di `konstantaedu.com` & *Dynamic LMS* |
| --- | --- | --- |
| `size-3` | `12 x 12` | Aksi sekunder ekstra-ringkas (`rotate-ccw` pada tombol *Ulangi* pasca-evaluasi). |
| `size-3.5` | `14 x 14` | Tab pemilih mode, kotak timer (`clock`), tombol jeda/lanjut (`pause`/`play`), metadata 3 kolom kartu paket (`book-open`, `clock`, `circle-check`), header *Konsep Kunci*, ubin metrik modal evaluasi. |
| `size-4` | **`16 x 16`** | **Ukuran default seluruh tombol** (`[&_svg]:size-4`), ikon umpan balik opsi (`check`/`x`), header kotak wacana (`file-text`), pemicu pembahasan (`lightbulb`, `chevron-down`), tombol tutup modal (`x`). |
| `size-5` | `20 x 20` | Ikon kolom pencarian (`search`), kartu pilihan jalur ujian, poin daftar fitur (`circle-check`), ikon utama pada *Page Banner Alert*. |
| `size-7` | `28 x 28` | Ikon *Empty State* katalog (`book-open` di dalam kotak `56 x 56 px` `rounded-2xl`). |
| `size-8` | `32 x 32` | Ikon tajuk modal evaluasi akhir (`trophy` di dalam kotak `56 x 56 px` `rounded-2xl`). |

#### C. Pemetaan Ikon Semantik yang Dikunci untuk *Dynamic LMS*

| Kelompok Fungsi | Nama Ikon Lucide (`lucide-*`) & Maknanya |
| --- | --- |
| **Navigasi & Aksi** | `menu` (buka drawer mobile), `chevron-left` (kembali ke daftar), `arrow-right` (lanjut / mulai sesi / buka halaman), `chevron-down` (buka/tutup *accordion* pembahasan dengan `rotate-180`), `search` (cari soal/siswa), `x` (tutup modal / batalkan), `log-in` / `log-out` (masuk/keluar), `external-link` (tautan keluar). |
| **Status, Kuis & Timer** | `check` (opsi terpilih / kunci benar), `circle-check` (kompetensi *Sudah Dikuasai* / *Konsep Kunci*), `circle-check-big` (ubin jawaban *Benar*), `circle-x` (ubin jawaban *Salah*), `circle-question-mark` (ubin jawaban *Kosong*), `trending-up` (*Sedang Berkembang*), `alert-triangle` (*Perlu Perhatian* / galat), `clock` / `timer` (durasi & hitung mundur), `pause` / `play` (jeda & lanjutkan timer), `rotate-ccw` (ulangi latihan / reset filter). |
| **Akademik & Kurikulum** | `book-open` (jumlah soal / pustaka materi / *empty state*), `book-open-check` (fondasi konsep / tugas dinilai), `file-text` (kotak wacana soal / berkas tugas / rapor), `layers` (subtes / pemetaan topik *Q-Matrix*), `clipboard-list` (antrean remedial / rubrik), `lightbulb` (pembahasan & *Trik Cepat*), `target` (target tuntas `75%`), `trophy` (ringkasan evaluasi akhir), `chart-column` / `chart-line` (analitik & grafik tren *time-decay*). |
| **Peran & Komunikasi** | `users` (kelas ELC / pantauan orang tua), `graduation-cap` / `award` (jenjang & capaian siswa), `message-circle` (konsultasi / catatan diskusi tutor), `shield-check` (hak akses peran). |

> **Koreksi Kebersihan Ikon untuk *Dynamic LMS*:** Pada situs publik masih ditemukan `lucide-sparkles` di tab *Belajar Mandiri* dan karakter emoji lampu pada tombol `Selesaikan & Evaluasi Jawaban`. Di *Dynamic LMS*, seluruh karakter emoji dalam tombol dihapus (diganti SVG `circle-check`), dan `sparkles` diganti `book-open-check` atau `lightbulb` agar bebas dari klise ikon AI generik.

---

### 2.8 Sistem Tombol Kontekstual & Aturan Posisi Ikon (*Leading vs Trailing*)

Pada `konstantaedu.com`, pemilihan gaya tombol tidak ditentukan secara acak, melainkan **mengikuti konteks aksi dan warna permukaan kartu pembungkusnya** (terlihat jelas pada grid 3 kartu *Info dari Konstanta*: tombol teal **`Lihat Buku TKA ->`** di atas kartu mint, disandingkan dengan tombol putih **`Tanya via WhatsApp`** di atas kartu kuning/krem dan kartu pink).

#### A. Aturan Kontekstual Pemilihan Varian Tombol

| Varian Tombol | Konteks Pemakaian & Permukaan Kartu | Kelas & Spesifikasi Visual (*Dynamic LMS* AA) |
| --- | --- | --- |
| **1. Primary 3D Teal Pill** (`.btn-primary-lms`) | Aksi utama halaman atau CTA produk/fitur internal pada permukaan putih maupun kartu mint (`#DFF7F6` / `#E9FAF8`), contoh: *Lihat Buku TKA*, *Masuk*, *Periksa Jawaban*, *Setujui & Kirim ke Siswa*. | `rounded-full bg-lms-primary text-white font-bold shadow-[0_3px_0_0_#00656c] hover:bg-lms-primary-strong active:translate-y-[1px] h-11 px-5 text-sm` (`4,79:1` hingga `6,82:1`). |
| **2. Surface White 3D Outline Pill** (`.btn-surface-lms`) | Aksi sekunder atau aksi kanal komunikasi (*Tanya via WhatsApp*, *Sesuaikan Paket*, *Lihat Semua*) **terutama saat berada di atas kartu berwarna hangat (kuning/krem `#FFF6CC` atau pink `#FFF1F5`)** agar warna teal tidak bertabrakan dengan latar kartu. | `rounded-full border border-border bg-white text-brand-navy font-semibold shadow-[0_2px_0_0_#d7ecea] hover:border-lms-primary hover:text-lms-primary-strong active:translate-y-[1px] h-11 px-5 text-sm`. |
| **3. Catalog Action Dark Teal-Navy** (`.btn-catalog-lms`) | Tombol aksi penuh lebar di kaki **Kartu Paket Bank Soal / Latihan** (`418 x 44 px` di `/latihan-soal`) untuk membedakan tindakan *"mulai masuk ruang pengerjaan soal"* dari navigasi biasa. | `w-full h-11 rounded-2xl bg-[#082E36] text-white font-extrabold px-4 hover:bg-[#0B6E63] transition-colors` (kontras `14,44:1`, hover `6,13:1`). |
| **4. Soft Mint Tinted Pill** | Aksi pendamping bernuansa merek di dalam modal evaluasi (contoh: *Tanya Tutor*, *Pratinjau Materi*). | `rounded-full border border-border bg-lms-primary-soft text-lms-primary-strong font-semibold shadow-[0_2px_0_0_#d7ecea] hover:border-lms-primary h-11 px-5 text-xs sm:text-sm` (`6,10:1`). |
| **5. Ghost / Quiet Pill** | Aksi pembatalan halus atau ulangi sekunder (*Nanti saja*, *Ulangi*, *Reset Filter*). | `rounded-full text-muted-foreground hover:bg-lms-primary-soft hover:text-lms-primary-strong font-semibold h-9 sm:h-11 px-4 text-xs sm:text-sm` (tanpa bibir 3D). |
| **6. Filter Chip & Mode Switcher** | Pemilihan subtes/mapel di katalog (`38px`, `rounded-2xl`) dan pemindah mode di sub-header latihan (`36px-40px`, `rounded-lg` di dalam kontainer `rounded-xl p-1`). | *Filter Aktif:* `bg-[#082E36] text-white border-[#082E36]` + pill angka `#FFD166`. *Filter Pasif:* `bg-white text-brand-navy border-border hover:bg-lms-primary-soft/50`. |
| **7. Spoiler / Disclosure Bar** | Pemicu buka/tutup pembahasan di bawah kartu soal (`46px` tinggi). | `w-full rounded-xl border border-lms-primary/25 bg-lms-primary-soft/40 px-4 py-3 text-xs sm:text-sm font-semibold text-brand-navy hover:bg-lms-primary-soft/70 flex items-center justify-between`. |
| **8. Toggle Evaluasi (`Benar` / `Salah`)** | Pilihan matriks pernyataan majemuk (`30px` desktop / hit-area `44px` mobile, `rounded-lg px-3 py-1.5 text-xs font-bold`). | *Pasif:* `bg-white text-muted-foreground border-border`. *Terpilih Benar:* `bg-emerald-700 text-white border-emerald-700`. *Terpilih Salah:* `bg-rose-700 text-white border-rose-700`. *Kunci:* `ring-2 ring-emerald-600 ring-offset-1`. |

#### B. Aturan Posisi Ikon pada Tombol (*Leading* Kiri vs *Trailing* Kanan)
Berdasarkan pola konsisten di seluruh `konstantaedu.com`:
1. **Ikon di Kiri (*Leading Icon*):** Dipakai bila ikon menjelaskan **jenis tindakan, objek, atau saluran komunikasi** sebelum kata kerja dibaca, contoh:
   - `message-circle` + *Tanya via WhatsApp* / *Diskusi Tutor*
   - `rotate-ccw` + *Ulangi Tes*
   - `search` + *Review Kunci & Pembahasan*
   - `lightbulb` + *Buka Pembahasan*
   - `chevron-left` + *Kembali ke Bank Soal*
   - `pause` / `play` + *Jeda / Lanjutkan Timer*
2. **Ikon di Kanan (*Trailing Icon*):** Dipakai bila ikon menunjukkan **arah perpindahan maju ke halaman/tahap berikutnya, keluar ke tab baru, atau ekspansi panel**, contoh:
   - *Lihat Buku TKA* + `arrow-right` (`group-hover:translate-x-0.5`)
   - *Mulai Kerjakan & Lihat Pembahasan* + `arrow-right`
   - *Simpan & Lanjut Siswa Berikutnya* + `arrow-right`
   - *Buka Pembahasan* + `chevron-down` (berputar `rotate-180` saat terbuka)
   - *Buka Lampiran* + `external-link`
3. **State Disabled Seragam:** Semua tombol menonaktifkan klik dan menurunkan opasitas (`disabled:opacity-50` di komponen terisolasi atau `cursor: not-allowed` pada form, misalnya tombol submit gerbang kode / *Periksa Jawaban* saat belum ada input/opsi dipilih).

---

## 3. Referensi Komponen dari Situs Produksi `konstantaedu.com`

Bagian ini mendokumentasikan pola aktual di `konstantaedu.com` sebagai acuan visual merek (termasuk temuan inspeksi beranda `/` dan `#program` sebagai pelengkap/backup).

### 3.1 Beranda (`/`), Bagian `#program` (ELC), & Footer *(Backup Referensi Visual)*
- **Beranda (`#beranda`):** Menggunakan latar `#299BA0` dengan tipografi responsif `clamp(2rem, 5.5vw, 4.5rem)`, *watermark* besar `KONSTANTA` (`white/[0.14]`), dan strip 4 kartu nilai di bawahnya (`rounded-section border border-border bg-white shadow-soft`).
- **Kartu Program ELC (`#program`):** Grid `md:grid-cols-2 xl:grid-cols-3` berisi 3 kartu (`12 ELC`, `11 ELC`, `10 ELC`) dengan bingkai `rounded-section border border-border bg-white p-5`, panel sorotan `rounded-panel bg-brand-mint/70 p-4`, daftar fitur berikon `CircleCheck`, dan tombol outline penuh lebar di bagian bawah (`mt-auto`).
  - *Catatan Adaptasi LMS:* Pada `konstantaedu.com`, kartu program memakai beberapa badge pil sekaligus (termasuk badge `bg-brand-pink text-brand-navy` dan pil kuning kosong). Di *Dynamic LMS*, badge dibatasi maksimal **1-2 badge fungsional** per kartu (mis. jenjang kelas + status penguasaan).
- **Footer (`<footer>`):** Latar `bg-brand-navy` (`#102A43`), teks putih dengan tautan `text-white/70 hover:text-brand-yellow`, 3 kelompok tautan + informasi kontak. Di *Dynamic LMS*, footer dalam *app shell* terautentikasi tidak memakai footer pemasaran 3 kolom; cukup baris status ringkas (*copyright* Konstanta Education + tautan panduan/bantuan bila tersedia).
- **Sistem Tombol 3D Khas Konstanta (`data-slot="button"`):**
  - **Primer (diadaptasi ke AA):** `bg-lms-primary text-white rounded-full shadow-[0_3px_0_0_#00656c] hover:bg-lms-primary-strong active:translate-y-0.5` (mempertahankan efek *tactile bottom lip* khas Konstanta dengan kontras `4,79:1` hingga `6,82:1`).
  - **Sekunder / Outline:** `border border-input-border bg-white text-brand-navy rounded-xl hover:border-lms-primary hover:bg-lms-primary-soft/50`.

### 3.2 Gerbang Akses, Rapor Try Out, & Analitik (`/tryout/hasil/elc/...`)
- **Access Code Card:** Kartu putih terpusat `max-w-md rounded-panel border border-border p-8 shadow-soft` dengan kotak info `bg-lms-primary-soft/60` berikon gembok dan tombol aksi penuh lebar. Pola ini menjadi basis desain layar **Login Fortify** di *Dynamic LMS*.
- **Hero Banner Hasil Kelas:** Kontainer gelap `from-[#062E36] via-[#0A4750] to-[#0D6E68]` berteks putih dan aksen `#FFD166` (`10,03:1`). Di *Dynamic LMS*, dipakai selektif pada ringkasan hasil akhir evaluasi/Try Out saja.
- **Tabel Peringkat / Data:** `<thead>` berlatar `bg-brand-navy` teks putih `uppercase text-xs`, pemisah `divide-y divide-border`, angka sejajar dengan `tabular-nums`, dibungkus `overflow-x-auto` agar tidak memicu *horizontal scroll* halaman di mobile.

### 3.3 Audit Lengkap Katalog / Hub Bank Soal (`/latihan-soal`)
Halaman katalog latihan (`min-h-screen bg-[#F2F6F9] pb-24`) memiliki struktur 4 bagian berurutan yang menjadi acuan langsung modul **Bank Soal & Katalog Paket Latihan** di *Dynamic LMS*:

1. **Hero & Pencarian Utama:**
   - Banner gelap `bg-linear-to-br from-[#062E36] via-[#094750] to-[#0D6E68] text-white pb-20 pt-10 sm:pb-24 sm:pt-14`.
   - **Kolom Pencarian Besar (`672 x 56 px`):** `max-w-2xl`, `<input type="search" class="h-14 w-full rounded-2xl border-2 border-white/25 bg-white pl-12 pr-12 text-sm sm:text-base font-medium text-brand-navy focus:border-[#FFD166]">` dengan ikon `search` (`20x20 px`) di kiri.
   - Strip 3 ubin metrik ringkasan (`max-w-3xl grid-cols-3 gap-2.5 sm:gap-4`, `rounded-2xl border border-white/15 bg-white/10 px-3 py-3`).
2. **Kontainer Filter Bertingkat (*Overlapping Card*, `-mt-10 max-w-6xl`):**
   - Pembungkus: `rounded-3xl bg-white p-5 sm:p-6 ring-1 ring-slate-200/80 shadow-soft`.
   - **Langkah 1 (`Pilih Jalur / Kategori`):** lencana nomor langkah `32 x 32 px` (`rounded-xl bg-[#082E36] text-[#FFD166] font-extrabold`), diikuti grid `grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3`. Tiap kartu jalur berukuran **`293 x 127 px`** (`rounded-2xl border p-4`); saat aktif memunculkan lencana centang bulat `24 x 24 px` (`bg-[#082E36] text-[#FFD166]`, `lucide-check` `14px` `stroke-width="3"`).
   - **Langkah 2 (`Pilih Mata Pelajaran / Subtes`):** barisan chip fleksibel `flex-wrap gap-2` bertinggi **`38px`** (`rounded-2xl border px-4 py-2 text-xs sm:text-sm font-bold`). Chip aktif memakai `bg-[#082E36] text-white` dengan pill jumlah `bg-white/18 text-[#FFD166]`; chip pasif memakai `bg-white text-brand-navy` dengan pill jumlah `bg-[#E6F8F6] text-[#007E7E]`.
3. **Grid & Anatomi Kartu Paket Soal (`466 x 401 px` pada `md:grid-cols-2 gap-5`):**
   - Bingkai kartu: `rounded-3xl bg-white ring-1 ring-slate-200/85 overflow-hidden flex flex-col justify-between transition hover:-translate-y-1 hover:ring-[#00A8A8]/50`.
   - Strip aksen atas: `h-1.5 w-full` (`6px`, di *Dynamic LMS* warnanya memetakan status penguasaan topik terkait).
   - Isi kartu (`p-6` = `24px`):
     - **Baris Badge Atas:** Jenjang (`bg-[#E6F8F6] text-[#007E7E]`), Mapel (`bg-slate-100 text-slate-700`), dan Tingkat Kesulitan (`bg-rose-50 text-rose-700 ring-1 ring-rose-200` untuk Sulit/HOTS, amber untuk Sedang, emerald/mint untuk Mudah) berukuran `rounded-full px-2.5 py-0.5 text-[11px]`.
     - **Judul & Deskripsi:** `<h3>` (`18px-20px font-extrabold text-brand-navy`), subjudul kode/kategori (`12px font-semibold text-slate-500`), dan deskripsi singkat (`14px leading-6 text-slate-600`).
     - **Kotak Metadata 3 Kolom:** `mt-5 grid grid-cols-3 gap-2 rounded-2xl bg-slate-50 p-3 text-center ring-1 ring-slate-200/70` (*Jumlah Soal* `book-open`, *Estimasi Menit* `clock`, *Mode/Status* `circle-check` dengan ikon `14px`; kolom tengah ber-`border-x border-slate-200/80`).
     - **Baris Tag Keterampilan:** `mt-3.5 flex flex-wrap gap-1.5` berisi chip `rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600`.
     - **Tombol Kaki Kartu (`418 x 44 px`):** `.btn-catalog-lms` (`rounded-2xl bg-[#082E36] hover:bg-[#0B6E63] text-white font-extrabold`) dengan ikon `arrow-right` di kanan.
4. **Empty State Pencarian / Filter Kosong (Terverifikasi):**
   - Kartu garis putus-putus `rounded-3xl border border-dashed border-slate-300 bg-white p-12 text-center`, kotak ikon `56 x 56 px` (`rounded-2xl bg-slate-100 text-slate-400`, `book-open` `28px`), judul `18px font-extrabold text-brand-navy`, deskripsi penyebab `max-w-md text-sm text-slate-500`, dan tombol reset 3D (`h-11 px-5 rounded-2xl`) untuk menampilkan kembali seluruh paket.

### 3.4 Audit Lengkap Player Pengerjaan Soal (`/latihan-soal/<paket>`)
Inspeksi lintas paket (`snbt-pu-paket-1`, `pengetahuan-kuantitatif-kilat`, dan `snbt-literasi-indonesia`) merinci seluruh komponen, tipe soal, dan transisi state pada ruang latihan:

1. **Format Teks & Rumus Soal:**
   - Pada situs referensi, notasi matematika sederhana ditulis memakai karakter Unicode (`x²`, `x₁`, `∛`, `×`) dan `font-mono` pada langkah perhitungan. *(Untuk Dynamic LMS kelas ELC, dukungan opsional KaTeX dapat dimuat khusus pada soal Matematika/Sains yang memiliki pecahan bertingkat atau matriks).*
2. **Alur & State Mode *Belajar Mandiri*:**
   - **Sticky Sub-Header (`top-20`, tinggi `~119px` di publik / dipadatkan `52px-60px` di LMS):** tautan *Kembali ke Bank Soal* (`chevron-left` `16px`) + judul paket + *Mode Segmented Switcher* (`rounded-xl border p-1`).
   - **Banner Info Mode:** `rounded-xl border border-brand-teal/25 bg-brand-mint/25 p-4 text-xs sm:text-sm text-brand-navy`.
   - **Header Kartu Soal (`pb-3.5 border-b`):** lencana nomor `28 x 28 px` (`rounded-lg bg-lms-primary text-white font-bold`), nama subtes/mapel (`font-semibold text-brand-navy`), *pill* topik/keterampilan (`rounded-full px-3 py-1 text-[11px] bg-lms-primary-soft text-lms-primary-strong`), dan label tipe soal (`Pilihan Ganda` / `Benar / Salah`).
   - **Kotak Wacana / Studi Kasus:** `mt-4 rounded-xl border border-border bg-slate-50/70 p-4 sm:p-5` dengan header berikon `file-text` (`16px`).
   - **4 State Opsi Pilihan Ganda (`A-E`, tinggi `~62px`):**
     - *Default:* `border-border bg-white hover:border-lms-primary/50 hover:bg-lms-primary-soft/20`, chip huruf `28 x 28 px` (`bg-muted/30 text-muted-foreground`).
     - *Dipilih (saat mengerjakan):* `border-lms-primary bg-lms-primary-soft/30`, chip huruf `bg-lms-primary text-white`.
     - *Kunci Benar:* `border-emerald-600 bg-emerald-50/80 text-emerald-950 font-semibold ring-1 ring-emerald-600`, dilengkapi label kanan `lucide-check` + **`"Kunci Benar"`** (`text-xs font-bold text-emerald-800`).
     - *Jawaban Salah:* `border-rose-500 bg-rose-50/80 text-rose-950 font-semibold`, dilengkapi label kanan `lucide-x` + **`"Jawaban Anda"`** (`text-xs font-bold text-rose-800`).
   - **Tipe Soal Matriks Pernyataan `Benar / Salah`:** kontainer `divide-y divide-border/60 rounded-xl border border-border bg-white overflow-hidden`; tiap baris (`p-3.5 gap-3`) memuat nomor bulat `20 x 20 px`, teks pernyataan, sepasang tombol toggle `Benar` & `Salah`, serta ikon feedback `check`/`x` (`16px`).
   - **Panel Spoiler Pembahasan:**
     - Tombol pemicu (`46px` tinggi): ikon `lightbulb` di kiri + teks *"Buka Pembahasan..."* (berubah menjadi *"Tutup Pembahasan"* saat aktif) + `chevron-down` (`rotate-180`) di kanan.
     - Isi pembahasan terbuka: (a) **Konsep Kunci** (`circle-check` `14px`), (b) `<ol class="mt-2 space-y-2">` **Langkah Penyelesaian** dengan nomor bulat `20 x 20 px` dan rincian hitung `font-mono text-xs sm:text-sm`, (c) kotak kuning **Trik Cepat Konstanta** (`p-3.5 sm:p-4 rounded-xl bg-lms-secondary-soft`), serta (d) baris simpulan jawaban di bawah (`border-t pt-3 font-semibold`).
3. **Alur & State Mode *Simulasi Ujian* (hingga Review Pasca-Evaluasi):**
   - **Timer & State Jeda (*Pause*):** Pill timer `font-mono font-bold rounded-xl px-3 py-1.5 text-xs` (`30px-34px` tinggi) didampingi tombol ikon *Jeda/Lanjutkan*. Saat dijeda, penghitung waktu berhenti dan ikon berganti dari `pause` ke `play` (*di Dynamic LMS, saat sesi latihan berbatas waktu dijeda, area teks soal ikut disamarkan/ditutup sementara agar waktu jeda tidak disalahgunakan membaca soal*).
   - **Kartu Metadata Sesi (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-4 sm:p-6 rounded-2xl`):** menampilkan identitas siswa, tanggal, jumlah soal, dan aturan penskoran.
   - **Kartu Navigasi Nomor Soal:** chip nomor menampilkan 3 state jelas di *Dynamic LMS*: *Belum Dijawab* (`bg-muted/40 text-muted-foreground`), *Sudah Dijawab* (`bg-lms-primary text-white`), dan *Sedang Dibuka* (`ring-2 ring-brand-navy ring-offset-1`).
   - **Sticky Bottom Bar Evaluasi (`68px-73px` tinggi):** menampilkan penghitung `"X dari N soal telah dijawab"` di kiri dan tombol primer `"Selesaikan & Evaluasi Jawaban"` (berikon SVG `circle-check`, tanpa emoji) di kanan.
   - **Modal `Hasil Evaluasi Ujian` (`max-w-lg`, `512 x 734.5 px`):** header gradien gelap + ikon `trophy` (`32px` dalam kotak `56x56 px`), skor skala 100, 3 ubin metrik (`147 x 78 px`: *Benar*, *Salah*, *Kosong*), kotak pesan tindak lanjut, dan tombol aksi kontekstual (*Review Kunci & Pembahasan*, *Ulangi Latihan*, *Kembali ke Skill Map*).
   - **State Review Pasca-Evaluasi:** setelah memilih *Review Kunci & Pembahasan*, sticky bottom bar dan tombol jeda dihapus, seluruh radio/toggle jawaban dikunci (`disabled`), penanda *Kunci Benar* + *Jawaban Anda* serta spoiler pembahasan ditampilkan di setiap butir, dan bagian bawah kartu metadata menampilkan pita ringkasan skor akhir beserta tombol *Lihat Rincian Nilai* dan *Ulangi*.

---

## 4. Arsitektur Antarmuka & Komponen Khusus *Dynamic LMS* (4 Peran)

Bagian ini menutup seluruh gap desain yang belum terdapat pada situs publik `konstantaedu.com`, diturunkan langsung dari *Naskah Akademik Dynamic LMS* (Bab 5–7) dan Bab II skripsi (`2.1`–`2.5`, `2.8`).

### 4.1 Layar Autentikasi (Laravel Fortify) & *App Shell* Responsif

#### A. Layar Login (`/login`)
- **Komposisi:** Halaman bersih berlatar `--lms-canvas` (`#EEF9F8`), 1 kartu solid terpusat (`max-w-md rounded-panel border border-border bg-white p-6 sm:p-8 shadow-soft`) berisi logo Konstanta Education, `<h1>` *"Masuk ke Dynamic LMS"*, subjudul singkat *"Gunakan akun yang terdaftar oleh Admin Konstanta Education."*, kolom **Email**, kolom **Kata Sandi** (dengan tombol tampil/sembunyikan ber-`aria-label`), checkbox *"Ingat saya"*, tautan *"Lupa kata sandi?"* (jika rute reset Fortify aktif), dan tombol submit primer **"Masuk"**.
- **Tanpa Registrasi Publik:** Tidak menampilkan tab/tautan *"Daftar Akun"* karena pendaftaran akun 4 peran dikelola terpusat oleh Admin.
- **Validasi Aksesibel:** Setiap input memakai `<label for>` eksplisit, petunjuk format di atas kolom bila perlu, validasi pasca-interaksi `:user-invalid` + sinkronisasi `aria-invalid` dan `aria-describedby`, serta pesan galat spesifik (`"Email atau kata sandi tidak sesuai."`) dengan teks `#B91C1C` di atas `#FEF2F2`.

#### B. *App Shell* & Navigasi 4 Peran (Bukan *Scaffold Sidebar* Datar)
Struktur satu pohon navigasi semantik `<nav aria-label="Navigasi Utama">` yang beradaptasi pada 3 rentang layar:

1. **Desktop (`>= 1024px`):**
   - **Sidebar Kiri Solid (`bg-white border-r border-border`, lebar `256px`, bisa diciutkan menjadi `72px`):**
     - Header sidebar: logo Konstanta + lencana peran aktif (mis. `Portal Siswa`, `Portal Tutor`, `Admin ELC`, `Portal Orang Tua`).
     - Item menu dikelompokkan per fungsi dengan label kelompok tenang (`text-xs font-bold uppercase text-muted-foreground`), misalnya *Pembelajaran* dan *Evaluasi*.
     - **Penanda Halaman Aktif (`aria-current="page"`):** tidak hanya mengubah warna, tetapi menggabungkan latar `bg-lms-primary-soft`, teks `text-lms-primary-strong font-bold`, dan indikator bilah/bentuk solid `3px` di tepi kiri yang tetap terlihat jelas saat sidebar diciutkan ke mode ikon saja.
     - Tombol ciutkan sidebar berupa `<button type="button" aria-expanded="true" aria-controls="sidebar-nav">` dengan *tooltip* / `aria-label` pada setiap tautan saat mode ikon.
   - **Sticky Topbar (`h-16 sticky top-0 z-30 bg-white/90 backdrop-blur-md border-b border-border`):** Menampilkan *breadcrumb*/judul halaman aktif di kiri, indikator status koneksi/notifikasi remedial (khusus peran terkait, dengan titik status hanya saat ada notifikasi nyata tanpa *pulse*), serta menu akun (`Profil` & `Keluar` lewat `popover`).
2. **Tablet & Mobile (`< 1024px`):**
   - Sidebar desktop disembunyikan; topbar menampilkan tombol **`Menu`** (ikon + teks `"Menu"`, ukuran >= `44x44px`, `aria-controls="mobile-drawer"`, `aria-expanded`) di kiri agar selalu mudah ditemukan.
   - Membuka **Navigation Drawer** berbasis elemen `<dialog>` modal (`showModal()`) dengan *scroll-snap* horizontal atau transisi masuk lembut, tombol tutup eksplisit (`autofocus`), dukungan tombol `Esc`, klik area luar untuk menutup, dan fokus kembali ke tombol `"Menu"` saat ditutup.
   - Khusus peran **Siswa** di mobile (`< 640px`), dapat ditambahkan *bottom navigation* ringkas (maks 4 tujuan inti: *Beranda*, *Latihan*, *Tugas*, *Rapor*) dengan `padding-bottom: calc(4.5rem + env(safe-area-inset-bottom))` pada `<main>` agar konten terbawah tidak pernah tertutup bar.

#### C. Matriks Menu Navigasi per Peran (Hanya Tujuan Nyata)

| Peran | Kelompok & Tujuan Navigasi | Tujuan Utama Halaman Beranda (*Decision-First*) |
| --- | --- | --- |
| **Siswa** | *Belajar:* Beranda & Skill Map, Latihan Adaptif, Kuis & Tugas<br>*Progres:* Rapor & Analisis Butir, Riwayat Remedial | Menjawab: *"Keterampilan mana yang paling perlu saya latih hari ini dan mengapa?"* (kartu fokus aksi prioritas + peta keterampilan per mapel). |
| **Tutor** | *Intervensi:* Antrean Remedial (*Human-in-the-Loop*), Pantauan Kelas ELC<br>*Kurikulum:* Bank Soal & Q-Matrix, Penilaian Tugas, Kehadiran Tatap Muka | Menjawab: *"Siswa mana yang butuh intervensi sekarang dan rekomendasi remedial apa yang perlu saya putuskan?"* (antrean keputusan remedial berada di bagian paling atas). |
| **Admin** | *Operasional:* Ringkasan Kelas ELC, Akun & Relasi Peran<br>*Master Data:* Struktur Skill Map, Impor Skor Try Out, Pengaturan Parameter | Menjawab: *"Apakah data kelas, relasi akun Orang Tua-Siswa, dan impor skor Try Out terbaru sudah sinkron?"* |
| **Orang Tua** | *Pantauan:* Ringkasan Progres Anak, Tugas & Kehadiran, Catatan Tutor & Remedial | Menjawab: *"Bagaimana perkembangan belajar anak saya minggu ini dan di bagian mana ia perlu pendampingan?"* (ringkasan non-teknis 1 layar, *read-only*). |

---

### 4.2 Spesifikasi Komponen Modul Inti *Dynamic LMS*

#### 1. Peta Keterampilan (*Skill Map*) & Kartu Prioritas Belajar (Siswa)
- **Hierarki 3 Tingkat (sesuai *Naskah Akademik* 6.3):** Tab atau filter **Mata Pelajaran** -> kelompok **Topik** -> daftar **Keterampilan** terukur.
- **Setiap baris keterampilan memuat:**
  - Nama keterampilan + prasyarat (bila prasyarat belum tuntas, tandai secara jujur *"Prasyarat: [Nama Keterampilan] belum tuntas"*).
  - Bar penguasaan horizontal HTML+CSS (`h-2.5 rounded-full bg-muted`, isian `bg-brand-teal` dengan lebar `P_k%`, ditambah garis vertikal penanda ambang tuntas di `left: 75%`).
  - Nilai persentase `tabular-nums` + badge status AA (`Sudah Dikuasai` / `Sedang Berkembang` / `Perlu Perhatian`) + penanda umur evaluasi terakhir (mis. *"Terakhir dilatih 12 hari lalu"* agar konsep *time decay* transparan bagi siswa).
  - Satu tombol aksi kontekstual: **"Latih Keterampilan Ini"** (atau **"Mulai Remedial"** bila sudah disetujui tutor).

#### 2. Antarmuka Latihan Adaptif Berjenjang (3 Level: Mudah, Sedang, Sulit, Tanpa Lewati)
Berbeda dengan simulasi Try Out yang memiliki panel navigasi bebas loncat nomor, latihan adaptif berjenjang dirancang berfokus penuh pada **1 butir soal aktif**:
- **Header Fokus Latihan (ringkas, tinggi <= `56px` di mobile):**
  - Nama keterampilan yang dilatih (mis. *Statistika Data Kelompok*).
  - **Indikator Jenjang Adaptif (3 langkah berurutan):** `Mudah` -> `Sedang` -> `Sulit`, menandai level saat ini dengan bentuk + label (`aria-current="step"`), bukan warna saja.
  - **Aturan Tanpa Lewati:** Tidak ada tombol *"Lewati"* dan tidak ada navigator nomor bebas klik; tombol aksi tunggal adalah **"Periksa Jawaban"** (aktif setelah siswa memilih opsi).
  - Timer sesi (bila berlaku pada sesi tersebut) berjalan sepenuhnya di **Alpine.js** (`font-mono tabular-nums`).
- **Umpan Balik Segera & Transisi Level:**
  - Setelah klik **"Periksa Jawaban"**, sistem langsung menampilkan status Benar/Salah (ikon + teks, bukan warna saja), pembahasan (`Konsep Kunci`, `Langkah Penyelesaian`, `Trik Cepat`), dan **alasan perpindahan level** (mis. *"Jawaban benar beruntun terpenuhi: lanjut ke level Sedang"* atau *"Kesalahan berulang pada level Mudah: disarankan meninjau materi dasar"*).
  - Nilai jumlah benar/salah pemicu naik/turun level atau pemicu remedial mengikuti ketetapan tim akademik (`[PERLU DATA: ambang batas transisi level dan pemicu kesalahan remedial final di Bab III]`).

#### 3. Rapor Analisis Butir Soal (Menutup Gap 5.2)
Untuk rute rapor personal (Siswa, Tutor, dan detail evaluasi Try Out/Kuis):
- **Ringkasan Atas:** 1 panel gelap Konstanta (`#062E36` ke `#0D6E68`) berisi skor evaluasi, tanggal, dan 3 hitungan (*Benar*, *Salah*, *Kosong*) dalam `tabular-nums`.
- **Filter Cepat:** Segmented control (*Semua*, *Salah Saja*, *Per Keterampilan*) yang langsung memfilter daftar butir di bawahnya.
- **Tabel / Accordion Analisis Butir:**
  - Desktop: tabel semantik dengan kolom yang mendukung keputusan (*No.*, *Keterampilan Q-Matrix*, *Level*, *Jawaban Siswa*, *Kunci*, *Status*, *Aksi: Lihat Pembahasan*).
  - Mobile (`< 640px`): otomatis bertransformasi menjadi tumpukan kartu butir ringkas agar tidak perlu *scroll* horizontal lebar.
  - Mengklik **"Lihat Pembahasan"** membuka panel pembahasan soal terkait tepat di bawah baris atau dalam `<dialog>` modal.

#### 4. Antrean Persetujuan Remedial *Human-in-the-Loop* (Tutor)
Mengikuti prinsip inti *Naskah Akademik* (*"Tutor memutuskan, sistem menyarankan; setiap rekomendasi disertai alasan yang bisa dibaca"*):
- **Daftar Antrean Prioritas:** Diurutkan dari skor penguasaan terendah (`< 50%`) atau kesalahan beruntun terbaru.
- **Struktur Kartu Rekomendasi:**
  - Identitas siswa + kelas ELC + nama keterampilan bermasalah + skor $P_k$ saat ini.
  - **Blok Alasan Sistem (Wajib transparan):** 1-2 kalimat konkret berdasar log data (mis. *"Skor penguasaan 42% (Perlu Perhatian); 3 kesalahan pada soal level Mudah dan nilai Try Out terakhir 45%."*).
  - **Paket Remedial yang Disarankan:** tautan pratinjau materi/paket soal remedial.
  - **3 Aksi Nyata Tutor:**
    1. **"Setujui & Kirim ke Siswa"** (tombol primer `#007F87`, mengirim tugas remedial ke dasbor Siswa & notifikasi).
    2. **"Sesuaikan Paket / Catatan"** (membuka `<dialog>` untuk mengganti paket atau menambahkan catatan pribadi tutor).
    3. **"Tunda / Tolak"** (membuka konfirmasi alasan singkat agar tercatat di log evaluasi ketepatan rekomendasi).

#### 5. Editor Pemetaan *Q-Matrix* & Bank Soal (Tutor / Admin)
- **Tata Letak:** Panel filter atas (*Mata Pelajaran*, *Topik*, *Level Kesulitan*, pencarian kata kunci soal) + tabel matriks dengan kolom kiri `sticky` (Kode & Cuplikan Soal + Level) dan kolom kanan berupa **Keterampilan** pada topik terpilih.
- **Interaksi Sel Q-Matrix:** Setiap sel berupa `<input type="checkbox">` (atau `<button role="switch" aria-checked>`) berukuran minimal `44x44px` hit-area, membedakan **Keterampilan Utama** (`1`) dan opsional **Keterampilan Tambahan** sesuai *Naskah Akademik* 6.3, dapat dioperasikan penuh lewat keyboard (`Tab` + `Space`).
- **Penyimpanan Eksplisit:** Bar aksi mengambang muncul hanya saat ada perubahan belum disimpan (*"3 pemetaan berubah"* + tombol **"Simpan Q-Matrix"** dan **"Batalkan"**), disertai konfirmasi `aria-live="polite"` saat tersimpan.

#### 6. Modul Tugas, Berkas Siswa, & Impor Skor Try Out (Siswa, Tutor, Admin)
- **Unggah Berkas Tugas (Siswa):** Zona pilih berkas (`<input type="file">` dengan label jelas format & ukuran maksimum), menampilkan nama berkas, progres unggah, serta status penilaian (*Belum Dikumpulkan*, *Terkumpul Tepat Waktu*, *Terlambat*, *Sudah Dinilai*).
- **Antrean Penilaian Rubrik Ringkas (Tutor):** Fokus menampilkan siswa yang belum dinilai untuk menekan beban koreksi ~70 siswa; panel kiri pratinjau berkas/jawaban, panel kanan skor rubrik ringkas + komentar tutor + tombol **"Simpan & Lanjut Siswa Berikutnya"**.
- **Impor Skor Try Out Tervalidasi (Admin):** Alur 3 langkah terverifikasi: (1) Unggah CSV/Excel ringkasan skor tervalidasi, (2) Pratinjau & validasi kecocokan NIS/nama siswa + keterampilan sebelum simpan (menandai baris galat dengan jelas), (3) Konfirmasi impor & hitung ulang skor penguasaan $P_k$.

#### 7. Dasbor Orang Tua (1-Layar Non-Teknis)
- **Bahasa Bebas Jargon:** Istilah seperti *Q-matrix* atau *exponential time decay* diterjemahkan menjadi bahasa sehari-hari yang mudah dipahami orang tua (*"Peta Kemampuan per Topik"*, *"Tren Nilai 4 Minggu Terakhir"*).
- **Susunan Konten:**
  1. **Ringkasan Kondisi Anak:** Nama siswa, kelas ELC, jumlah keterampilan pada 3 kategori (*Sudah Dikuasai*, *Sedang Berkembang*, *Perlu Perhatian*), dan ringkasan kehadiran/ketepatan tugas.
  2. **Grafik Tren Penguasaan Lintas Waktu:** Menjawab pertanyaan eksplisit *"Bagaimana perkembangan penguasaan topik prioritas anak dalam 4 minggu terakhir?"*.
  3. **Tindak Lanjut & Catatan Tutor:** Daftar remedial yang sudah disetujui tutor beserta catatan pendampingan.

---

### 4.3 Visualisasi Data, Grafik Tren *Time Decay*, & Kebijakan Tema

1. **Grafik Bar Penguasaan & Distribusi (HTML + Tailwind CSS murni):**
   - Dipertahankan persis seperti pola `konstantaedu.com` karena nol beban JS dan langsung sinkron dengan Livewire v4.
   - Setiap bar diberi `role="progressbar"` dengan `aria-valuenow`, `aria-valuemin="0"`, `aria-valuemax="100"`, dan `aria-label`.
2. **Grafik Garis Tren Lintas Waktu / Peluruhan Waktu (*Time Decay*) (Menutup Gap 5.5):**
   - **Solusi Utama (Ringan & Native Livewire):** **Inline Blade SVG responsif** (`viewBox` tetap, lebar `100%`, garis tren memakai `--lms-primary: #007F87` berketebalan `2.5px`, garis ambang tuntas `75%` putus-putus `#5F7282`, titik data berfokus/hover menampilkan nilai lewat Alpine.js).
   - **Aksesibilitas Grafik:** Judul grafik harus menyatakan pertanyaan yang dijawab (mis. *"Tren skor penguasaan Statistika Data Kelompok (30 hari terakhir)"*), menyertakan `<title>`/`<desc>` pada `<svg>`, serta tombol toggle *"Lihat sebagai tabel"* untuk pembaca layar.
   - **Cadangan (*Backup*):** Jika pada tahap pengembangan lanjut dibutuhkan grafik multiseri interaktif dengan *zoom/pan*, pasang **Chart.js** secara *lazy* hanya pada rute analitik yang membutuhkannya.
3. **Kebijakan Tema (Light Mode Utama):**
   - *Dynamic LMS* menetapkan **Light Mode** sebagai tema tunggal resmi karena (a) seluruh identitas `konstantaedu.com` dan materi ujian TKA/UTBK berbasis kertas terang, serta (b) teks soal panjang, rumus persamaan, dan tabel Q-matrix lebih nyaman dibaca dalam mode terang. Dengan keputusan tema tetap ini, tidak ada tombol *dark mode* setengah matang yang berisiko merusak kontras.

---

### 4.4 Standar State Data (`Empty`, `Loading`, `Error`) & Aksesibilitas Interaktif

Setiap tampilan data (tabel, daftar keterampilan, antrean remedial, laporan orang tua) **wajib** mendefinisikan 3 state informatif:

| State | Ketentuan Visual & Salinan (*Copy*) | Contoh Penerapan di *Dynamic LMS* |
| --- | --- | --- |
| **Empty State** | Jelaskan penyebab kosong + beri 1 aksi nyata untuk mengisinya (jangan sekadar *"Tidak ada data"*). | *"Belum ada data penguasaan keterampilan. Mulai asesmen diagnostik awal untuk memetakan kemampuan Anda."* + tombol **"Mulai Tes Diagnostik"**. |
| **Loading State** | Gunakan `wire:loading` dengan teks deskriptif tentang apa yang sedang dimuat + `aria-busy="true"`; gunakan *skeleton* yang bentuknya sesuai konten asli. | *"Memuat peta keterampilan kelas ELC..."* atau tombol submit berubah menjadi *"Menyimpan keputusan..."* dalam keadaan `disabled`. |
| **Error State** | Jelaskan apa yang gagal + langkah pemulihan (teks + ikon peringatan `#B91C1C` di atas `#FEF2F2`, `role="alert"`). | *"Gagal memuat hasil evaluasi karena koneksi terputus."* + tombol **"Muat Ulang Data"**. |

**Aturan Interaksi & Kinerja Wajib:**
- Semua tombol aksi memakai `<button type="button|submit">`, semua perpindahan halaman memakai `<a href>` (tidak ada `<div wire:click>` tanpa peran & dukungan keyboard).
- Modal konfirmasi memakai elemen native `<dialog>` dengan `overscroll-behavior: contain` (mencegah halaman di belakang ikut tergulir) dan `autofocus` diletakkan pada tombol aman (*"Batal"*) untuk konfirmasi destruktif.
- Media (`<img>` pada soal bergambar atau diagram) wajib mencantumkan atribut `width` dan `height` (atau `aspect-ratio`) agar soal tidak melompat saat dimuat.
- Tidak ada kontrol *placebo*: setiap tombol filter, cari, ekspor, atau sortir harus benar-benar menjalankan fungsinya (atau tidak ditampilkan sampai siap).

---

## 5. Starter CSS Lengkap (`resources/css/app.css`) untuk Laravel 13 + Tailwind CSS v4

Berbeda dengan potongan awal sebelumnya, kode di bawah sudah menyertakan blok **`@theme inline`** Tailwind CSS v4 (agar seluruh token menjadi kelas utilitas seperti `bg-lms-primary`, `text-brand-navy`, `rounded-card`, `shadow-soft`), lapisan aksesibilitas dasar (`cursor: pointer`, `:focus-visible`, `:user-invalid`, `prefers-reduced-motion`), serta aturan modal `<dialog>` native:

```css
@import "tailwindcss";

:root {
  /* Identitas Inti Konstanta & LMS (Terverifikasi WCAG AA) */
  --lms-primary: #007f87;
  --lms-primary-strong: #00656c;
  --lms-primary-soft: #dff7f6;
  --lms-canvas: #eef9f8;
  --lms-secondary: #ffd147;
  --lms-secondary-soft: #fff6cc;

  /* Token Merek Tambahan (Non-Teks / Permukaan) */
  --brand-teal: #00a8a8;
  --brand-teal-hover: #008585;
  --brand-navy: #102a43;
  --brand-mint: #e9faf8;
  --brand-yellow: #ffd166;
  --brand-pink: #ff5da2;
  --brand-white: #ffffff;
  --brand-off-white: #f8fafc;

  /* Token Semantik Antarmuka */
  --background: #eef9f8;
  --foreground: #102a43;
  --card: #ffffff;
  --card-foreground: #102a43;
  --primary: #007f87;
  --primary-foreground: #ffffff;
  --secondary: #dff7f6;
  --secondary-foreground: #00656c;
  --muted: #eef6f6;
  --muted-foreground: #5f7282;
  --accent: #ffd147;
  --accent-foreground: #102a43;
  --border: #d7ecea;
  --input-border: #6e9694;
  --ring: #007f87;

  /* Status Prioritas & Galat (Terverifikasi WCAG AA) */
  --priority-bg: #fff1f5;
  --priority-text: #be185d;
  --destructive: #dc2626;
  --destructive-bg: #fef2f2;
  --destructive-text: #b91c1c;

  /* Tipografi */
  --font-sans-stack: Arial, Helvetica, sans-serif;
  --font-mono-stack: "Courier New", Courier, monospace;

  /* Radius & Elevasi */
  --brand-radius-card: 1rem;
  --brand-radius-panel: 1.5rem;
  --brand-radius-section: 2rem;

  --brand-shadow-soft: 0 12px 36px rgba(16, 42, 67, 0.08);
  --brand-shadow-lift: 0 20px 56px rgba(16, 42, 67, 0.12);
}

@theme inline {
  --color-lms-primary: var(--lms-primary);
  --color-lms-primary-strong: var(--lms-primary-strong);
  --color-lms-primary-soft: var(--lms-primary-soft);
  --color-lms-canvas: var(--lms-canvas);
  --color-lms-secondary: var(--lms-secondary);
  --color-lms-secondary-soft: var(--lms-secondary-soft);

  --color-brand-teal: var(--brand-teal);
  --color-brand-teal-hover: var(--brand-teal-hover);
  --color-brand-navy: var(--brand-navy);
  --color-brand-mint: var(--brand-mint);
  --color-brand-yellow: var(--brand-yellow);
  --color-brand-pink: var(--brand-pink);
  --color-brand-off-white: var(--brand-off-white);

  --color-background: var(--background);
  --color-foreground: var(--foreground);
  --color-card: var(--card);
  --color-card-foreground: var(--card-foreground);
  --color-primary: var(--primary);
  --color-primary-foreground: var(--primary-foreground);
  --color-secondary: var(--secondary);
  --color-secondary-foreground: var(--secondary-foreground);
  --color-muted: var(--muted);
  --color-muted-foreground: var(--muted-foreground);
  --color-accent: var(--accent);
  --color-accent-foreground: var(--accent-foreground);
  --color-border: var(--border);
  --color-input-border: var(--input-border);
  --color-ring: var(--ring);
  --color-priority-bg: var(--priority-bg);
  --color-priority-text: var(--priority-text);
  --color-destructive: var(--destructive);
  --color-destructive-bg: var(--destructive-bg);
  --color-destructive-text: var(--destructive-text);

  --font-sans: var(--font-sans-stack);
  --font-mono: var(--font-mono-stack);

  --radius-card: var(--brand-radius-card);
  --radius-panel: var(--brand-radius-panel);
  --radius-section: var(--brand-radius-section);

  --shadow-soft: var(--brand-shadow-soft);
  --shadow-lift: var(--brand-shadow-lift);
}

@layer base {
  html {
    font-family: var(--font-sans-stack);
    color: var(--foreground);
    background-color: var(--background);
    -webkit-font-smoothing: antialiased;
  }

  /* Affordance kursor seragam untuk seluruh elemen interaktif aktif */
  a[href],
  button:not(:disabled),
  summary,
  select:not(:disabled),
  label[for],
  input[type="checkbox"]:not(:disabled),
  input[type="radio"]:not(:disabled),
  [role="button"]:not([aria-disabled="true"]),
  [role="tab"]:not([aria-disabled="true"]),
  [role="switch"]:not([aria-disabled="true"]) {
    cursor: pointer;
  }

  button:disabled,
  input:disabled,
  select:disabled,
  textarea:disabled,
  [aria-disabled="true"] {
    cursor: not-allowed;
    opacity: 0.6;
  }

  /* Indikator fokus jelas (>= 3:1) untuk navigasi keyboard */
  :is(a, button, input, select, textarea, summary, [tabindex]):focus-visible {
    outline: 2px solid var(--ring);
    outline-offset: 2px;
  }

  /* Validasi form hanya setelah interaksi pengguna */
  :is(input, select, textarea):user-invalid {
    border-color: var(--destructive);
    background-color: var(--destructive-bg);
  }

  /* Modal <dialog> native: cegah gulir halaman latar belakang */
  dialog:modal {
    overscroll-behavior: contain;
  }

  dialog::backdrop {
    background-color: rgba(16, 42, 67, 0.48);
    overflow: hidden;
    overscroll-behavior: contain;
  }

  @media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
      scroll-behavior: auto !important;
    }
  }
}

@layer components {
  .btn-primary-lms {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 2.75rem;
    padding: 0.5rem 1.25rem;
    border-radius: 9999px;
    font-weight: 700;
    color: var(--primary-foreground);
    background-color: var(--lms-primary);
    box-shadow: 0 3px 0 0 var(--lms-primary-strong);
    transition: background-color 150ms ease, transform 150ms ease;
  }

  .btn-primary-lms:hover:not(:disabled) {
    background-color: var(--lms-primary-strong);
  }

  .btn-primary-lms:active:not(:disabled) {
    transform: translateY(1px);
  }

  .btn-surface-lms {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 2.75rem;
    padding: 0.5rem 1.25rem;
    border-radius: 9999px;
    font-weight: 600;
    color: var(--brand-navy);
    background-color: var(--brand-white);
    border: 1px solid var(--border);
    box-shadow: 0 2px 0 0 var(--border);
    transition: border-color 150ms ease, color 150ms ease, transform 150ms ease;
  }

  .btn-surface-lms:hover:not(:disabled) {
    border-color: var(--lms-primary);
    color: var(--lms-primary-strong);
  }

  .btn-surface-lms:active:not(:disabled) {
    transform: translateY(1px);
  }

  .btn-catalog-lms {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    min-height: 2.75rem;
    padding: 0.5rem 1rem;
    border-radius: 1rem;
    font-weight: 800;
    color: var(--brand-white);
    background-color: #082e36;
    transition: background-color 150ms ease;
  }

  .btn-catalog-lms:hover:not(:disabled) {
    background-color: #0b6e63;
  }

  .field-input-lms {
    width: 100%;
    min-height: 2.75rem;
    padding: 0.5rem 0.875rem;
    border: 1px solid var(--input-border);
    border-radius: 0.5rem;
    background-color: var(--brand-white);
    color: var(--foreground);
  }

  .field-input-lms:focus-visible {
    border-color: var(--lms-primary);
  }

  .card-lms {
    background-color: var(--card);
    color: var(--card-foreground);
    border: 1px solid var(--border);
    border-radius: var(--brand-radius-card);
    padding: 1rem;
  }

  @media (min-width: 640px) {
    .card-lms {
      padding: 1.25rem;
    }
  }

  .alert-lms {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    width: 100%;
    min-height: 3.25rem;
    padding: 0.875rem 1rem;
    border-radius: 0.75rem;
    border: 1px solid var(--border);
    font-size: 0.875rem;
    line-height: 1.45;
  }

  .toast-lms {
    display: flex;
    align-items: flex-start;
    gap: 0.625rem;
    width: min(22.5rem, calc(100vw - 2rem));
    min-height: 3.25rem;
    padding: 1rem;
    border-radius: 0.75rem;
    border: 1px solid var(--border);
    background-color: var(--card);
    color: var(--card-foreground);
    font-size: 0.8125rem;
    line-height: 1.45;
    box-shadow: var(--brand-shadow-soft);
  }
}
```

---

## 6. Status Penutupan Gap & Item yang Menunggu Data Akademik

Seluruh 6 catatan gap pada versi sementara sebelumnya kini berstatus sebagai berikut:

| No. | Gap pada Versi Sementara | Status Kini |
| --- | --- | --- |
| 1 | Beranda `/` & `#program` `konstantaedu.com` belum diinspeksi | **Selesai (Backup):** pola hero `#299BA0`, kartu `10/11/12 ELC`, tombol 3D, dan footer navy sudah terdokumentasi di Bagian 3.1. |
| 2 | UI detail *Analisis Butir Soal* pada Mode Personal belum terlihat | **Selesai:** rancangan tabel/accordion responsif analisis butir per nomor + tautan keterampilan Q-matrix ditetapkan di Bagian 4.2 poin 3. |
| 3 | Pola sidebar & komponen halaman Admin, Tutor, Siswa, dan Orang Tua belum dirancang | **Selesai:** *App shell* 3-breakpoint, matriks navigasi 4 peran, *Skill Map*, Latihan Adaptif 3 level, Antrean Remedial *Human-in-the-Loop*, Editor *Q-Matrix*, Tugas/Rubrik, Impor Try Out, dan Dasbor Orang Tua ditetapkan di Bagian 4.1–4.2. |
| 4 | Layar Login / Autentikasi 4 peran belum dirancang | **Selesai:** rancangan layar Login Laravel Fortify tanpa registrasi publik dengan validasi `:user-invalid` ditetapkan di Bagian 4.1.A. |
| 5 | Komponen *Line Chart* tren lintas waktu & keputusan tema gelap belum ditentukan | **Selesai:** ditetapkan **Inline Blade SVG** (dengan tabel aksesibel) untuk tren *time-decay* dan **Light Mode** sebagai tema tunggal resmi di Bagian 4.3. |
| 6 | Utilitas kustom & token `--lms-*` di CSS produksi belum diekstrak menyeluruh | **Selesai:** token `--lms-*` resmi (`#007F87`, `#00656C`, `#DFF7F6`, `#EEF9F8`, `#FFD147`, `#FFF6CC`) telah diekstrak, diverifikasi kontras WCAG AA, dan dituangkan ke blok `@theme inline` pada Bagian 5. |

**Data Operasional yang Sengaja Belum Dikunci (Menunggu Kesepakatan Bab III dengan Tim Akademik Konstanta Education):**
- `[PERLU DATA: nilai bobot dasar final (w_dasar) per jenis aktivitas (latihan mandiri, kuis, tugas, Try Out)]`
- `[PERLU DATA: nilai waktu paruh peluruhan (t_1/2) dalam hari untuk Persamaan 2.2]`
- `[PERLU DATA: ambang batas jawaban benar/salah untuk transisi level Mudah-Sedang-Sulit dan pemicu rekomendasi remedial otomatis]`
- `[PERLU DATA: daftar mata pelajaran pilot dan struktur awal unit keterampilan Q-matrix kelas ELC]`
