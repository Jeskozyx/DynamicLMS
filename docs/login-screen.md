# Spesifikasi Desain & Implementasi Layar Login (`login-screen.md`)

Dokumen ini merupakan hasil inspeksi langsung terhadap halaman login produksi **`https://lms.konstantaedu.com/login`** (*Konstanta Education LMS / My KE*) yang diselaraskan dengan tumpukan **`Laravel 13 + Laravel Fortify + Livewire v4 + Alpine.js + Tailwind CSS v4`** serta spesifikasi 8 akun uji pada [roadmap-fitur-awal.md](./roadmap-fitur-awal.md) dan token desain pada [desain-sistem-fe.md](./desain-sistem-fe.md).

> **Arah Desain (*Design Read*):** Halaman autentikasi split-screen 2 kolom untuk 4 peran *Dynamic LMS* Konstanta Education (`Admin`, `Tutor`, `Siswa`, `Orang Tua`), memadukan panel showcase kampus impian khas Konstanta (`#006E78` ke `#0369A1` + aksen kuning `#FFD147`) dengan kartu form masuk putih bergaya *neo-tactile*, dial **ENERGY 2 / RHYTHM 2 / MOTION 1** (motion orbital dikendalikan oleh `prefers-reduced-motion` dan tombol jeda).

---

## 1. Hasil Scraping & Audit Aktual `https://lms.konstantaedu.com/login`

### 1.1 Metadata & Karakter Halaman Produksi
- **URL Sumber:** `https://lms.konstantaedu.com/login` (HTTP `200 OK`, tanpa *redirect*)
- **Judul Halaman:** `Login LMS | Konstanta Education`
- **Framework CSS Sumber:** Tailwind CSS v4.3.0 (`/.lms-theme` di atas `:root`)
- **Tipografi Sumber:** **`Plus Jakarta Sans`** (`wght: 500, 600, 700, 800`, Google Fonts) dengan *fallback* `Segoe UI, system-ui, -apple-system, sans-serif`.
- **Komposisi Utama:**
  - **Desktop (`>= 1024px`):** Grid 2 kolom asimetris `max-w-6xl` (`1152px`), rasio kolom **`1.08fr : 0.92fr`**, `gap: 32px` (`lg:gap-8`).
    - **Kolom Kiri (`604.8 × 727.1 px`, `hidden lg:flex`):** Panel *showcase* gelap-teal bertajuk *"Top PTN Indonesia"* dengan panggung 3D orbital 12 PTN mengelilingi logo Konstanta.
    - **Kolom Kanan (`512 × 727.1 px`, `max-w-lg`):** Kartu form login putih (`rounded-[28px]`) dengan form `Username`, `Password` + tombol mata, tombol kuning **`Masuk`**, dan teks bantuan tim akademik.
  - **Mobile (`390 × 844 px`):** Panel kiri disembunyikan total (`hidden lg:flex`), kartu login penuh lebar (`358 × 495.5 px`, padding halaman `px-4`, padding kartu `p-6`), **0 horizontal overflow**.

### 1.2 Token Warna Aktual (`.lms-theme` & `:root`) + Audit Kontras WCAG AA

Seluruh pasangan warna utama dari halaman produksi telah diukur rasio kontrasnya menggunakan alat pemeriksa kontras WCAG (`check_contrast`):

| Token / Elemen | Warna Teks | Warna Latar | Rasio Terukur | Status WCAG AA | Keputusan Implementasi di *Dynamic LMS* |
| --- | --- | --- | --- | --- | --- |
| Judul & Label Form (`--lms-ink`) | `#102A43` | `#FFFFFF` | **14,64:1** | Lulus | Pertahankan 1:1. |
| Tombol `Masuk` (ujung terang) | `#102A43` | `#FFD859` | **10,61:1** | Lulus | Pertahankan gradien kuning khas Konstanta. |
| Lencana Miring `"My KE"` / `"Indonesia"` | `#102A43` | `#FFD147` | **10,08:1** | Lulus | Pertahankan (rasio sangat kuat). |
| Subjudul Kartu (`--muted-foreground`) | `#334E68` | `#FFFFFF` | **8,64:1** | Lulus | Pertahankan 1:1. |
| Tombol `Masuk` (ujung gelap) | `#102A43` | `#FFB703` | **8,39:1** | Lulus | Pertahankan 1:1. |
| Teks Bantuan Footer Kartu | `#486581` | `#FFFFFF` | **6,08:1** | Lulus | Pertahankan 1:1. |
| Panel Kiri (ujung awal gradien) | `#FFFFFF` | `#006E78` | **6,00:1** | Lulus | Pertahankan 1:1. |
| Lencana `"LMS Portal"` & Panel Kiri (ujung biru) | `#FFFFFF` | `#0369A1` | **5,93:1** | Lulus | Pertahankan 1:1. |
| Panel Kiri (tengah gradien) | `#FFFFFF` | `#00838F` | **4,52:1** | Lulus (tipis) | Pertahankan, jaga agar *glow* kuning tidak menimpa area teks putih. |
| Pesan Galat Validasi Fortify | `#B91C1C` | `#FEF2F2` | **5,91:1** | Lulus | Ditambahkan (situs produksi hanya mengandalkan tooltip HTML5). |
| *Placeholder* Input (`slate-400` produksi) | `#94A3B8` | `#FFFFFF` | **2,56:1** | **Gagal** | **Perbaiki** ke `#5F7282` (`4,98:1`, Lulus AA). |
| Token `--input` produksi (`#9FD2CE`) | `#9FD2CE` | `#FFFFFF` | **1,67:1** | **Gagal** | **Perbaiki** border input ke `#6E9694` (`3,25:1`) atau `border-lms-ink/45` (`> 3:1` non-teks). |

**Token Warna Tambahan dari `.lms-theme` Produksi:**
- Kanvas & Permukaan: `--lms-canvas: #eef9f8`, `--lms-paper: #ffffff`, `--muted: #e3f4f3`, `--border: #b8dfdc`
- Aksen Sekunder & Ambient: `--lms-primary: #007f87`, `--lms-primary-strong: #00656c`, `--lms-primary-soft: #dff7f6`, `--lms-primary-mid: #14b8a6`, `--lms-secondary: #ffd147`, `--lms-secondary-hover: #ffc11e`, `--lms-secondary-soft: #fff6cc`, `--lms-secondary-mid: #ffe066`, `--lms-peach: #ff9466`, `--lms-sky: #8ce0ff`, `--lms-lavender: #dfd0ff`, `--destructive: #dc2626`.

### 1.3 Inventaris Teks Antarmuka (*Copy* Verbatim di Produksi)

| Area | Elemen | Teks di `lms.konstantaedu.com/login` | Penyesuaian di *Dynamic LMS* (Laravel Fortify) |
| --- | --- | --- | --- |
| **Panel Kiri** | Eyebrow Pill | `Target Kampus Impian` | Tetap `Target Kampus Impian` |
| **Panel Kiri** | Judul Utama | `Top PTN` + pill miring `Indonesia` | Tetap `Top PTN` + pill `Indonesia` |
| **Panel Kiri** | Subjudul | `Pantau jadwal, latihan mandiri, Try Out, dan progres belajar menuju kampus tujuanmu bersama Konstanta!` | Tetap (atau selaraskan dengan fokus ELC: `Pantau peta keterampilan, latihan adaptif, tugas, dan progres belajar menuju PTN impianmu bersama Konstanta.`) |
| **Panel Kiri** | Footer Pill | `SNBP · SNBT · Mandiri` | Tetap `TKA · SNBP · SNBT · Mandiri` |
| **Kartu Login** | Pill Kanan Atas | `LMS Portal` | `Dynamic LMS` atau `LMS Portal` |
| **Kartu Login** | Judul Form | `Masuk` + pill miring `My KE` | `Masuk` + pill miring `My KE` *(atau `Dynamic LMS`)* |
| **Kartu Login** | Subjudul Form | `Masukkan username dan password akun terdaftar Anda.` | `Masukkan email dan password akun terdaftar Anda.` *(selaras Fortify default `email`)* |
| **Kartu Login** | Input 1 | Label `Username`, placeholder `Contoh: anisa.zunayah atau kenz.rakha` | Label `Email`, placeholder `Contoh: siswa1@konstanta.test` *(atau `Username / Email` jika Fortify dikonfigurasi ganda)* |
| **Kartu Login** | Input 2 | Label `Password`, placeholder `Masukkan password`, toggle `Lihat password` / `Sembunyikan password` | Sama persis |
| **Kartu Login** | Tombol Submit | `Masuk` (ikon kiri `LogIn`) | `Masuk` (saat loading: `Memeriksa akun...`) |
| **Kartu Login** | Footer Bantuan | `Butuh bantuan akses? Hubungi tim akademik Konstanta.` | Sama persis |

**Elemen yang Sengaja Tidak Ada di Produksi (dan Tetap Tidak Ditampilkan):**
- Tidak ada tautan **"Daftar Akun"** (registrasi publik dimatikan di Fortify karena akun dibuat Admin).
- Tidak ada tombol OAuth/SSO pihak ketiga (Google/GitHub) dan tidak ada dropdown pemilih peran (peran terdeteksi otomatis dari database `spatie/laravel-permission`).

---

## 2. Anatomi & Spesifikasi Ukuran Komponen (Hasil Ukur Pixel/Rem)

### 2.1 Kanvas Halaman (`<main>`)
- **Latar Belakang `.lms-theme`:** `#eef9f8` dilengkapi 4 gradien ambient sudut lembut (`#38bdf833`, `#ffd1473d`, `#ff946624`, `#14b8a629`) + pola titik halus `radial-gradient(#007f871c 1px, transparent 0)` berukuran `22px × 22px`.
  - *Alasan Tujuan (R-07):* Mempertahankan identitas visual khas portal resmi `lms.konstantaedu.com` agar pengguna mengenal lingkungan Konstanta Education seketika.
- **Koreksi Tinggi Layar:** Produksi memakai `min-h-[calc(100dvh-5rem)]` yang menyisakan ruang putih `80px` di bawah layar (sisa tinggi navbar). Di *Dynamic LMS*, gunakan **`min-h-dvh`** penuh agar kanvas mint menyelimuti seluruh viewport tanpa celah putih di bawah.

### 2.2 Panel Showcase Kiri (Desktop `lg+`)

> Seluruh nilai di bagian ini diambil langsung dari markup SSR dan stylesheet produksi (`/_next/static/css/8bd30ffe8cefdd09.css`) pada 30 Desember 2026, bukan perkiraan visual.

- **Kontainer:** `<section class="hidden w-full lg:flex">` berisi satu kartu `relative flex w-full flex-col justify-between overflow-hidden`. `overflow-hidden` ada di **kartu panel**, bukan di panggung orbit, sehingga ubin orbit luar boleh melebar sampai tepi kartu.
- **Kartu Panel:** `rounded-[28px]`, `border-[1.5px] border-[#0C4A6E]/35`, `bg-[#007680]`, padding `p-7 xl:p-9`, shadow `0 22px 48px -14px rgba(3,105,161,0.45)`. `background-image` (urutan lapisan penting):
  1. `radial-gradient(circle at 86% 14%, rgba(255,209,71,0.24), transparent 40%)` (sorotan emas kanan atas)
  2. `linear-gradient(rgba(255,255,255,0.11) 1px, transparent 1px)` + versi `90deg` (kisi `28px × 28px`)
  3. `linear-gradient(140deg, #006E78 0%, #00838F 48%, #0369A1 100%)`
- **Pencahayaan Bawah (*amber glow*):** `<div aria-hidden class="pointer-events-none absolute -bottom-24 left-1/2 size-112 -translate-x-1/2 rounded-full bg-amber-300/20 blur-3xl">` (lingkaran `448px`, `#FFD236` alfa `0.2`, blur `64px`, menyembul `96px` dari bawah kartu). Inilah yang membuat orbit tampak "disinari" dari bawah.
- **Blok Teks (`relative z-30 max-w-lg`):**
  - Eyebrow pill: `inline-flex items-center gap-2 rounded-full border-[1.5px] border-lms-ink/80 bg-lms-secondary px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-lms-ink shadow-xs` + titik `size-2 bg-[#006E78]`.
  - Judul: `mt-4 text-4xl font-black leading-[1.08] tracking-tight text-white drop-shadow-[0_2px_10px_rgba(8,47,73,0.25)] xl:text-5xl`. Di produksi berupa `<h1>`; di *Dynamic LMS* dijadikan `<p>` (perbaikan No. 4).
  - Pill `Indonesia`: `mt-1 inline-block -rotate-1 rounded-xl border-[1.5px] border-lms-ink/85 bg-lms-secondary px-3 py-1 text-lms-ink shadow-[0_6px_16px_rgba(8,47,73,0.25)]`.
  - Subjudul: `mt-3.5 max-w-md text-sm font-semibold leading-6 text-white sm:text-base`.
- **Footer Panel:** `relative z-30 flex items-center border-t border-white/25 pt-3`, pill `rounded-full border-[1.5px] border-lms-ink/80 bg-lms-secondary px-3 py-0.5 text-[10px] font-extrabold text-lms-ink shadow-xs`. Produksi: `justify-end` dengan pill saja. *Dynamic LMS*: `justify-between`, tombol `Jeda Orbit` di kiri (perbaikan No. 6), pill di kanan.

#### 2.2.1 Panggung Orbit 3D (Anatomi Lengkap)

| Lapisan | Kelas / Nilai Produksi | Ukuran Render |
| --- | --- | --- |
| Panggung `.ptn-3d-stage` | `relative z-20 mx-auto flex min-h-104 w-full flex-1 items-center justify-center xl:min-h-112`; CSS `perspective: 1100px; perspective-origin: 50%` | tinggi min `416px` (`448px` di `xl`), mengisi sisa tinggi kartu (`flex-1`) |
| Bidang `.ptn-3d-plane` | `relative flex size-full items-center justify-center`; CSS `transform-style: preserve-3d; transform: rotateX(44deg) rotate(-5deg)` | bidang dimiringkan `44°` ke belakang dan diputar `-5°` |
| Cincin dalam (jalur orbit dalam) | `absolute left-1/2 top-1/2 size-69 -translate-1/2 rounded-full border-2 border-white/50 shadow-[0_0_28px_rgba(255,255,255,0.22)]` | diameter `276px` (= `2 × 138px`), garis putih solid + pendar putih |
| Cincin luar (jalur orbit luar) | `size-122 rounded-full border-2 border-dashed border-lms-secondary/80` | diameter `488px` (= `2 × 244px`), garis putus-putus emas |
| Cincin giroskop `.ptn-3d-gyro` | `size-48 rounded-full border-[1.5px] border-lms-secondary/75`; animasi `ptn-3d-gyro-spin 28s linear infinite` = `rotateX(72deg) rotateY(18deg) rotate(0 → 1turn)` | diameter `192px`, elips emas yang berputar di sekitar inti |
| Inti `.ptn-3d-core` | `relative z-10 flex size-28 rounded-full border-2 border-white bg-white p-3 shadow-[0_18px_38px_rgba(16,42,67,0.32),0_0_0_8px_rgba(255,209,71,0.55)]`; CSS `transform: rotate(5deg) rotateX(-44deg)` (berdiri tegak menghadap layar) | lingkaran `112px` + cincin emas `8px` dari `box-shadow`; logo `konstanta-logo-icon.png` asli (beserta margin transparannya) di `size-17` (`68px`) |
| Lengan orbit dalam `.ptn-3d-arm` | `absolute left-1/2 top-1/2`, `--orbit-duration: 38s`, `--orbit-delay: 0s, -7.6s, -15.2s, -22.8s, -30.4s`; animasi `ptn-3d-spin` (searah jarum jam) | 5 PTN berjarak `72°` |
| Lengan orbit luar `.ptn-3d-arm-reverse` | `--orbit-duration: 56s`, `--orbit-delay: -4s, -12s, -20s, -28s, -36s, -44s, -52s`; animasi `ptn-3d-spin-reverse` (berlawanan jarum jam) | 7 PTN berjarak `~51.4°` |
| Simpul `.ptn-3d-node` | `transform: translateX(var(--orbit-radius))`, `--orbit-radius: 138px` (dalam) / `244px` (luar) | |
| Ubin dalam `.ptn-3d-billboard` | `-ml-7.5 -mt-7.5 flex size-15 flex-col items-center justify-center rounded-2xl border border-lms-ink/20 bg-white p-1.5 shadow-[0_12px_26px_rgba(8,47,73,0.3)] transition-transform duration-200 hover:scale-115` | ubin `60px`, logo `size-9` (`36px`) |
| Ubin luar `.ptn-3d-billboard-reverse` | `-ml-8 -mt-8 flex size-16 ... shadow-[0_14px_30px_rgba(8,47,73,0.32)] ... hover:scale-115` | ubin `64px`, logo `size-10` (`40px`) |
| Label kode PTN | `<span class="mt-0.5 text-[9px] font-black leading-none text-lms-ink">UI</span>` di bawah logo | teks `9px`, `font-black`, `#102A43` |

**Keyframes produksi (disalin 1:1):**

```css
@keyframes ptn-3d-spin { from { transform: rotate(0); } to { transform: rotate(1turn); } }
@keyframes ptn-3d-spin-reverse { from { transform: rotate(1turn); } to { transform: rotate(0); } }
@keyframes ptn-3d-counter { from { transform: rotate(5deg) rotateX(-44deg); } to { transform: rotate(-355deg) rotateX(-44deg); } }
@keyframes ptn-3d-counter-reverse { from { transform: rotate(-355deg) rotateX(-44deg); } to { transform: rotate(5deg) rotateX(-44deg); } }
@keyframes ptn-3d-gyro-spin { from { transform: rotateX(72deg) rotateY(18deg) rotate(0); } to { transform: rotateX(72deg) rotateY(18deg) rotate(1turn); } }
```

`ptn-3d-counter` membatalkan putaran lengan (`-360°`) sekaligus kemiringan bidang (`rotate(5deg) rotateX(-44deg)`) sehingga ubin selalu tegak menghadap pengguna. Delay negatif menyebar posisi awal tiap ubin tanpa JavaScript.

**Urutan & berkas logo (`public/images/ptn/`, diambil dari aset produksi `/images/Logo PTN/`, diperkecil ke sisi terpanjang `128px`):**

| Orbit | Kode | Nama (`title`) | Berkas produksi | Berkas *Dynamic LMS* |
| --- | --- | --- | --- | --- |
| Dalam | UI | Universitas Indonesia | `Logo UI.png` | `ui.png` |
| Dalam | UGM | Universitas Gadjah Mada | `Logo UGM.png` | `ugm.png` |
| Dalam | ITB | Institut Teknologi Bandung | `Logo ITB.png` | `itb.png` |
| Dalam | IPB | IPB University | `Logo IPB.png` | `ipb.png` |
| Dalam | UNJ | Universitas Negeri Jakarta | `Logo UNJ.png` | `unj.png` |
| Luar | UNAIR | Universitas Airlangga | `Logo UNAIR.png` | `unair.png` |
| Luar | ITS | Institut Teknologi Sepuluh Nopember | `Logo ITS.png` | `its.png` |
| Luar | UNDIP | Universitas Diponegoro | `Logo UNDIP.png` | `undip.png` |
| Luar | UNS | Universitas Sebelas Maret | `Logo UNS clean.png` | `uns.png` |
| Luar | UB | Universitas Brawijaya | `Logo UB clean.png` | `ub.png` |
| Luar | UNPAD | Universitas Padjadjaran | `Logo UNPAD clean.png` | `unpad.png` |
| Luar | UPI | Universitas Pendidikan Indonesia | `Logo UPI.png` | `upi.png` |

**Perbedaan yang disengaja di *Dynamic LMS*:**
- Panggung orbit diberi `aria-hidden="true"` dan semua `<img>` di dalamnya `alt=""` (dekoratif; nama kampus tetap tersedia lewat `title` untuk *hover*).
- *Reduced motion*: produksi memakai `animation: none`, yang membuat ke-12 ubin menumpuk di sudut `0°` dan kehilangan rotasi balik (ubin ikut miring). *Dynamic LMS* memakai `animation-play-state: paused`, jadi ubin tetap tersebar dan tegak. Reset global `prefers-reduced-motion` di `@layer base` mengecualikan `.ptn-3d-stage *` agar durasi animasi tidak dipaksa `0.01ms`.
- Tombol `Jeda Orbit` / `Putar Orbit` (`aria-pressed`) mengganti kelas `ptn-orbit-paused` / `ptn-orbit-running` pada kartu panel; `ptn-orbit-running` menang atas jeda otomatis *reduced motion* bila pengguna sengaja menekan `Putar Orbit`.

### 2.3 Kartu Login Kanan (Desktop & Mobile)
- **Kontainer Kartu:** `w-full max-w-lg` (`512px` desktop, `358px` di mobile `390px`), `rounded-[28px]`, `p-6 md:p-7` (`24px` mobile / `28px` desktop), `bg-white`, `border-[1.5px] border-lms-ink/25`, shadow `0 20px 44px -14px rgba(16,42,67,0.16), 0 3px 0 0 rgba(0,127,135,0.28)`.
- **Baris Header Kartu (`flex items-center justify-between`):**
  - Lencana Gembok Kiri (`44 × 44 px`): `size-11 rounded-2xl border-[1.5px] border-lms-ink/75 bg-gradient-to-br from-[#FFE066] to-[#FFC11E] text-lms-ink`, berisi ikon Lucide `lock-keyhole` (`20 × 20 px`).
  - Lencana Kanan (`~108 × 24.5 px`): `rounded-full px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-widest bg-gradient-to-r from-[#007F87] to-[#0369A1] text-white`.
- **Judul Kartu (`<h1>`):** `mt-5 text-2xl sm:text-3xl font-black tracking-tight text-lms-ink` dengan span miring `"My KE"` (`inline-block -rotate-1 rounded-xl border-[1.5px] border-lms-ink/75 bg-lms-secondary px-2.5 pb-0.5 text-lms-ink`).
- **Subjudul Kartu:** `mt-2 text-sm font-medium leading-relaxed text-[#334E68]`.
- **Form (`<form method="POST" action="{{ route('login') }}">`):** `mt-6 flex flex-1 flex-col justify-between gap-6`.
  - **Label Field:** `text-xs font-extrabold uppercase tracking-wider text-lms-ink` (`gap-1.5` = `6px` di atas input; `space-y-4` = `16px` antar grup field).
  - **Input Email / Username & Password:**
    - Tinggi: **`h-11` (`44px`)**, lebar penuh `w-full`, padding `px-4 py-2` (khusus password `pr-12` untuk ruang tombol mata `44px`).
    - Radius: `rounded-xl` (`12px`), border `border-[1.5px] border-[#6E9694]` (lulus kontras non-teks `3,25:1`), `bg-white text-sm font-medium text-lms-ink placeholder:text-[#5F7282]`.
    - Fokus: `focus-visible:outline-none focus-visible:border-lms-primary focus-visible:ring-2 focus-visible:ring-lms-primary/35`.
    - Galat (`@error`): `border-destructive bg-destructive-bg ring-2 ring-destructive/20` + `aria-invalid="true"` + `aria-describedby="email-error"`.
    - Atribut: `autocomplete="username"` / `autocomplete="current-password"`, `autocapitalize="none"`, `spellcheck="false"`.
  - **Tombol Tampil/Sembunyikan Password (Diperbaiki dari `16×16px` Produksi):**
    - Hit-area **`size-11` (`44 × 44 px`)** diposisikan `absolute right-0 top-1/2 -translate-y-1/2 flex items-center justify-center rounded-r-xl text-[#334E68] hover:text-lms-primary` (ikon di dalamnya tetap `size-4` = `16 × 16 px` Lucide `eye` / `eye-off` dengan `aria-hidden="true"`).
    - Atribut aksesibel: `type="button"`, `:aria-label="show ? 'Sembunyikan password' : 'Lihat password'"`, `:aria-pressed="show.toString()"`.
  - **Checkbox "Ingat Saya" (Opsional Fortify):** Jika diaktifkan, gunakan `<label>` pembungkus dengan target sentuh minimal `min-h-11`, `name="remember"`.
  - **Tombol Submit `Masuk`:**
    - Ukuran: **`h-12 w-full` (`48px` tinggi)**, `px-6`, `rounded-xl` (`12px`), `text-sm font-extrabold`.
    - Warna & Bibir 3D: `border-[1.5px] border-lms-ink/85 bg-gradient-to-r from-[#FFD859] to-[#FFB703] text-lms-ink shadow-[0_8px_18px_-6px_rgba(180,83,9,0.45),0_2px_0_0_rgba(16,42,67,0.8)] hover:-translate-y-0.5 hover:brightness-103 active:translate-y-0 disabled:opacity-60 disabled:cursor-not-allowed`.
    - Ikon Kiri (*Leading*): Lucide `log-in` (`16 × 16 px`, `gap-2` = `8px`).
  - **Footer Bantuan Kartu:** `mt-3 text-center text-xs font-medium text-[#486581]`.

### 2.4 Daftar Ikon Lucide yang Dipakai
Semua SVG memakai atribut standar `viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"`:
1. `lock-keyhole` (`size-5`, `20×20px`): lencana kuning kiri atas kartu login.
2. `eye` (`size-4`, `16×16px`): status default tombol lihat password.
3. `eye-off` (`size-4`, `16×16px`): status aktif saat password terlihat.
4. `log-in` (`size-4`, `16×16px`): ikon kiri pada tombol submit `Masuk`.
5. `alert-circle` (`size-4`, `16×16px`): ikon pada banner galat validasi Fortify (tambahan agar umpan balik tidak hanya warna).

---

## 3. Enam Perbaikan Wajib Saat Implementasi di Laravel 13 (Dibanding Produksi)

| No | Temuan di `lms.konstantaedu.com/login` | Perbaikan Wajib di `DynamicLMS` |
| --- | --- | --- |
| 1 | Tombol mata password berukuran `16×16px` (terlalu kecil untuk jempol mobile) | Perbesar area klik `<button>` menjadi `44×44px` (`size-11`) sambil menjaga ikon `16×16px` tetap rapi di tengah. |
| 2 | *Placeholder* `slate-400` (`#94A3B8`) gagal AA (`2,56:1`) & `--input` (`#9FD2CE`) gagal non-teks (`1,67:1`) | Gunakan `placeholder:text-[#5F7282]` (`4,98:1`) dan `border-[#6E9694]` (`3,25:1`). |
| 3 | `<main>` memakai `min-h-[calc(100dvh-5rem)]` sehingga menyisakan celah putih `80px` di bagian bawah | Ubah ke `min-h-dvh` agar latar kanvas mint menutupi seluruh tinggi layar. |
| 4 | Panel kiri memakai `<h1>` yang disembunyikan di mobile sehingga mobile kehilangan `<h1>` | Jadikan `"Masuk My KE"` / `"Masuk Dynamic LMS"` sebagai satu-satunya `<h1>`, dan judul panel kiri sebagai `<p>` bergaya display. |
| 5 | Validasi kosong hanya memakai tooltip bawaan browser tanpa pesan error inline/server | Tambahkan banner error Fortify (`role="alert"`), pesan galat per field (`@error`), serta state loading saat form disubmit (`Alpine.js` mencegah double-submit). |
| 6 | Animasi orbit 3D berputar terus-menerus tanpa kontrol jeda; `prefers-reduced-motion` memakai `animation: none` sehingga ubin menumpuk di satu titik | Jeda dengan `animation-play-state: paused` (ubin tetap tersebar dan tegak) dan tambahkan tombol `Jeda Orbit` / `Putar Orbit` di pojok bawah kiri footer panel showcase. |

---

## 4. Integrasi Laravel Fortify, 4 Peran, & Panel *Quick Login* Lokal (8 Akun)

Selaras dengan [roadmap-fitur-awal.md](./roadmap-fitur-awal.md) Gelombang 0.3:

1. **Konfigurasi Fortify (`config/fortify.php`):**
   - Pastikan `'features'` **tidak** menyertakan `Features::registration()`.
   - Daftarkan tampilan login di `FortifyServiceProvider::boot()`:
     ```php
     Fortify::loginView(fn () => view('auth.login'));
     ```
   - Daftarkan `RoleBasedLoginResponse` agar pasca-login pengguna langsung diarahkan ke portal perannya:
     - `admin` → `/admin`
     - `tutor` → `/tutor`
     - `student` → `/siswa`
     - `parent` → `/orang-tua`
2. **Panel *Quick Login* Khusus `@env('local')` (Di Bawah Form Kartu Login):**
   - Hanya dirender saat `APP_ENV=local` (`@env('local') ... @endenv`), sehingga **hilang total** saat produksi/demo resmi.
   - Berisi 8 tombol kompak (dikelompokkan ringkas: `Admin (1)`, `Tutor (1)`, `Orang Tua (1)`, `Siswa (1–5)`) yang mengisi otomatis kolom `email` + `password` (`password`) lewat Alpine.js (atau memicu rute `POST /dev/quick-login/{user}` khusus lokal) agar Anda dapat menguji seluruh 8 akun seeder dalam 1 klik:
     - `admin@konstanta.test` (Admin)
     - `tutor@konstanta.test` (Tutor kelas `12 ELC A`)
     - `siswa1@konstanta.test` s.d. `siswa5@konstanta.test` (5 Siswa kelas `12 ELC A`)
     - `ortu@konstanta.test` (Orang Tua dari Siswa 2)

---

## 5. Starter CSS Tambahan Khusus Layar Login (Tambahan di `resources/css/app.css`)

```css
/* Muat font Plus Jakarta Sans pada layout auth/app (Google Fonts atau font lokal) */
.lms-login-canvas {
  font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, sans-serif;
  background-color: var(--lms-canvas, #eef9f8);
  background-image:
    radial-gradient(780px 440px at 6% -6%, rgba(56, 189, 248, 0.2), transparent 62%),
    radial-gradient(720px 420px at 95% 2%, rgba(255, 209, 71, 0.24), transparent 60%),
    radial-gradient(640px 400px at 90% 96%, rgba(255, 148, 102, 0.14), transparent 60%),
    radial-gradient(620px 380px at 10% 94%, rgba(20, 184, 166, 0.16), transparent 60%),
    radial-gradient(rgba(0, 127, 135, 0.11) 1px, transparent 0);
  background-size: auto, auto, auto, auto, 22px 22px;
  background-attachment: fixed;
}

.lms-showcase-panel {
  background-color: #007680;
  background-image:
    radial-gradient(circle at 86% 14%, rgba(255, 209, 71, 0.24), transparent 40%),
    linear-gradient(rgba(255, 255, 255, 0.11) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.11) 1px, transparent 1px),
    linear-gradient(140deg, #006e78 0%, #00838f 48%, #0369a1 100%);
  background-size: 100% 100%, 28px 28px, 28px 28px, 100% 100%;
}

.lms-login-card {
  border: 1.5px solid rgba(16, 42, 67, 0.25);
  box-shadow:
    0 20px 44px -14px rgba(16, 42, 67, 0.16),
    0 3px 0 0 rgba(0, 127, 135, 0.28);
}

.btn-login-gold {
  border: 1.5px solid rgba(16, 42, 67, 0.85);
  background-image: linear-gradient(to right, #ffd859, #ffb703);
  color: #102a43;
  box-shadow:
    0 8px 18px -6px rgba(180, 83, 9, 0.45),
    0 2px 0 0 rgba(16, 42, 67, 0.8);
  transition: transform 150ms ease, filter 150ms ease;
}

.btn-login-gold:hover:not(:disabled) {
  transform: translateY(-2px);
  filter: brightness(1.03);
}

.btn-login-gold:active:not(:disabled) {
  transform: translateY(0);
}

/* Orbit: salin aturan .ptn-3d-* dan 5 keyframes dari Bagian 2.2.1, lalu: */
.ptn-orbit-paused :is(.ptn-3d-arm, .ptn-3d-arm-reverse, .ptn-3d-billboard, .ptn-3d-billboard-reverse, .ptn-3d-gyro) {
  animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
  :is(.ptn-3d-arm, .ptn-3d-arm-reverse, .ptn-3d-billboard, .ptn-3d-billboard-reverse, .ptn-3d-gyro) {
    animation-play-state: paused;
  }

  .ptn-orbit-running :is(.ptn-3d-arm, .ptn-3d-arm-reverse, .ptn-3d-billboard, .ptn-3d-billboard-reverse, .ptn-3d-gyro) {
    animation-play-state: running;
  }
}
```

---

## 6. Checklist Implementasi & Verifikasi Layar Login

- [ ] Rute `GET /login` dan `POST /login` aktif melalui **Laravel Fortify**, `GET /register` mengembalikan `404`.
- [ ] Desktop (`>= 1024px`) menampilkan 2 kolom `1.08fr : 0.92fr` (`max-w-6xl`); Mobile (`390px`) menyembunyikan panel kiri dan menampilkan kartu login terpusat tanpa *horizontal scroll*.
- [ ] Tombol tampil/sembunyikan password memakai target sentuh `44×44px`, berubah ikon `eye` ↔ `eye-off` serta `aria-label` + `aria-pressed` lewat Alpine.js.
- [ ] Submit kosong atau kredensial salah menampilkan banner error `role="alert"` + pesan inline per kolom + `aria-invalid="true"`.
- [ ] Login berhasil dengan 1 Admin, 1 Tutor, 5 Siswa, dan 1 Orang Tua mengarahkan otomatis ke `/admin`, `/tutor`, `/siswa`, dan `/orang-tua`.
- [ ] Panel **Login Cepat** hanya muncul saat `APP_ENV=local` dan tidak muncul ketika `APP_ENV=production`.
- [ ] Orbit kiri cocok dengan produksi: cincin dalam putih `276px` + cincin luar emas putus-putus `488px` + giroskop `192px` di bidang `rotateX(44deg) rotate(-5deg)`, inti `112px` dengan cincin emas `8px`, ubin `60px`/`64px` (logo `36px`/`40px` + label kode `9px`), *amber glow* `448px` di bawah, dan ubin tetap tersebar serta tegak saat dijeda maupun saat `prefers-reduced-motion: reduce`.
