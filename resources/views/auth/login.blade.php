@php
    $innerPtn = [
        ['code' => 'UI', 'name' => 'Universitas Indonesia', 'logo' => 'images/ptn/ui.png'],
        ['code' => 'UGM', 'name' => 'Universitas Gadjah Mada', 'logo' => 'images/ptn/ugm.png'],
        ['code' => 'ITB', 'name' => 'Institut Teknologi Bandung', 'logo' => 'images/ptn/itb.png'],
        ['code' => 'IPB', 'name' => 'IPB University', 'logo' => 'images/ptn/ipb.png'],
        ['code' => 'UNJ', 'name' => 'Universitas Negeri Jakarta', 'logo' => 'images/ptn/unj.png'],
    ];
    $outerPtn = [
        ['code' => 'UNAIR', 'name' => 'Universitas Airlangga', 'logo' => 'images/ptn/unair.png'],
        ['code' => 'ITS', 'name' => 'Institut Teknologi Sepuluh Nopember', 'logo' => 'images/ptn/its.png'],
        ['code' => 'UNDIP', 'name' => 'Universitas Diponegoro', 'logo' => 'images/ptn/undip.png'],
        ['code' => 'UNS', 'name' => 'Universitas Sebelas Maret', 'logo' => 'images/ptn/uns.png'],
        ['code' => 'UB', 'name' => 'Universitas Brawijaya', 'logo' => 'images/ptn/ub.png'],
        ['code' => 'UNPAD', 'name' => 'Universitas Padjadjaran', 'logo' => 'images/ptn/unpad.png'],
        ['code' => 'UPI', 'name' => 'Universitas Pendidikan Indonesia', 'logo' => 'images/ptn/upi.png'],
    ];
    $scenarioHints = [
        'admin@konstanta.test' => 'Kelola ELC',
        'tutor@konstanta.test' => '12 ELC A',
        'ortu@konstanta.test' => 'Ortu Siswa 2',
        'siswa1@konstanta.test' => 'Unggul',
        'siswa2@konstanta.test' => 'Remedial',
        'siswa3@konstanta.test' => 'Berkembang',
        'siswa4@konstanta.test' => 'Empty State',
        'siswa5@konstanta.test' => 'Tugas Campur',
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | Dynamic LMS Konstanta Education</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="lms-login-canvas min-h-dvh text-brand-navy antialiased">
    <a
        href="#login-form-card"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-brand-navy focus:px-4 focus:py-2.5 focus:text-sm focus:font-bold focus:text-white"
    >
        Langsung ke form masuk
    </a>

    <main class="flex min-h-dvh items-center justify-center px-4 py-8 lg:px-8">
        <div class="mx-auto grid w-full max-w-6xl items-stretch gap-6 lg:grid-cols-[1.08fr_0.92fr] lg:gap-8">
            {{-- Left Column: Konstanta Top PTN showcase (desktop >= 1024px), geometry 1:1 with lms.konstantaedu.com/login --}}
            <section
                x-data="{ orbitPaused: window.matchMedia('(prefers-reduced-motion: reduce)').matches }"
                aria-label="Target kampus impian Konstanta Education"
                class="hidden w-full lg:flex"
            >
                <div
                    :class="orbitPaused ? 'ptn-orbit-paused' : 'ptn-orbit-running'"
                    class="lms-showcase-panel relative flex w-full flex-col justify-between overflow-hidden rounded-[28px] p-7 text-white xl:p-9"
                >
                    {{-- Warm amber glow rising from below the orbit --}}
                    <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/2 size-112 -translate-x-1/2 rounded-full bg-amber-300/20 blur-3xl"></div>

                    <div class="relative z-30 max-w-lg">
                        <span class="inline-flex items-center gap-2 rounded-full border-[1.5px] border-brand-navy/80 bg-lms-secondary px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-brand-navy shadow-xs">
                            <span aria-hidden="true" class="size-2 rounded-full bg-[#006E78]"></span>
                            Target Kampus Impian
                        </span>

                        <p class="mt-4 text-4xl font-black leading-[1.08] tracking-tight text-white drop-shadow-[0_2px_10px_rgba(8,47,73,0.25)] xl:text-5xl">
                            Top PTN
                            <span class="mt-1 inline-block -rotate-1 rounded-xl border-[1.5px] border-brand-navy/85 bg-lms-secondary px-3 py-1 text-brand-navy shadow-[0_6px_16px_rgba(8,47,73,0.25)]">Indonesia</span>
                        </p>

                        <p class="mt-3.5 max-w-md text-sm font-semibold leading-6 text-white sm:text-base">
                            Pantau peta keterampilan, latihan adaptif, tugas, dan progres belajar menuju PTN impianmu bersama Konstanta!
                        </p>
                    </div>

                    {{-- 3D orbital stage: tilted plane, 2 static rings, gyro ring, billboarded core and PTN tiles --}}
                    <div aria-hidden="true" class="ptn-3d-stage relative z-20 mx-auto flex min-h-104 w-full flex-1 items-center justify-center xl:min-h-112">
                        <div class="ptn-3d-plane relative flex size-full items-center justify-center">
                            <div class="pointer-events-none absolute left-1/2 top-1/2 size-69 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white/50 shadow-[0_0_28px_rgba(255,255,255,0.22)]"></div>
                            <div class="pointer-events-none absolute left-1/2 top-1/2 size-122 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-dashed border-lms-secondary/80"></div>
                            <div class="ptn-3d-gyro pointer-events-none absolute left-1/2 top-1/2 size-48 -translate-x-1/2 -translate-y-1/2 rounded-full border-[1.5px] border-lms-secondary/75"></div>

                            <div class="ptn-3d-core relative z-10 flex size-28 flex-col items-center justify-center rounded-full border-2 border-white bg-white p-3 shadow-[0_18px_38px_rgba(16,42,67,0.32),0_0_0_8px_rgba(255,209,71,0.55)]">
                                <img
                                    src="{{ asset('images/brand/konstanta-logo-icon.png') }}"
                                    alt=""
                                    width="68"
                                    height="68"
                                    fetchpriority="high"
                                    class="size-17 object-contain"
                                >
                            </div>

                            @foreach ($innerPtn as $index => $ptn)
                                <div class="ptn-3d-arm pointer-events-none absolute left-1/2 top-1/2" style="--orbit-duration: 38s; --orbit-delay: {{ -7.6 * $index }}s;">
                                    <div class="ptn-3d-node" style="--orbit-radius: 138px;">
                                        <div class="ptn-3d-billboard pointer-events-auto -ml-7.5 -mt-7.5 flex size-15 flex-col items-center justify-center rounded-2xl border border-brand-navy/20 bg-white p-1.5 shadow-[0_12px_26px_rgba(8,47,73,0.3)] transition-transform duration-200 hover:scale-115" title="{{ $ptn['name'] }}">
                                            <img src="{{ asset($ptn['logo']) }}" alt="" width="36" height="36" decoding="async" class="size-9 object-contain">
                                            <span class="mt-0.5 text-[9px] font-black leading-none text-brand-navy">{{ $ptn['code'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            @foreach ($outerPtn as $index => $ptn)
                                <div class="ptn-3d-arm-reverse pointer-events-none absolute left-1/2 top-1/2" style="--orbit-duration: 56s; --orbit-delay: {{ -4 - 8 * $index }}s;">
                                    <div class="ptn-3d-node" style="--orbit-radius: 244px;">
                                        <div class="ptn-3d-billboard-reverse pointer-events-auto -ml-8 -mt-8 flex size-16 flex-col items-center justify-center rounded-2xl border border-brand-navy/20 bg-white p-1.5 shadow-[0_14px_30px_rgba(8,47,73,0.32)] transition-transform duration-200 hover:scale-115" title="{{ $ptn['name'] }}">
                                            <img src="{{ asset($ptn['logo']) }}" alt="" width="40" height="40" decoding="async" class="size-10 object-contain">
                                            <span class="mt-0.5 text-[9px] font-black leading-none text-brand-navy">{{ $ptn['code'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="relative z-30 mt-2 flex items-center justify-between gap-3 border-t border-white/25 pt-3">
                        {{-- Pause control: required for motion longer than 5s (not present on the reference) --}}
                        <button
                            type="button"
                            @click="orbitPaused = !orbitPaused"
                            :aria-pressed="orbitPaused.toString()"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-white/30 bg-white/15 px-3 text-xs font-bold text-white hover:bg-white/25"
                        >
                            <span x-show="!orbitPaused" class="inline-flex items-center gap-1.5">
                                <x-lms.icon name="pause" class="size-3.5" />
                                <span>Jeda Orbit</span>
                            </span>
                            <span x-show="orbitPaused" x-cloak class="inline-flex items-center gap-1.5">
                                <x-lms.icon name="play" class="size-3.5" />
                                <span>Putar Orbit</span>
                            </span>
                        </button>

                        <span class="rounded-full border-[1.5px] border-brand-navy/80 bg-lms-secondary px-3 py-0.5 text-[10px] font-extrabold text-brand-navy shadow-xs">
                            TKA &middot; SNBP &middot; SNBT &middot; Mandiri
                        </span>
                    </div>
                </div>
            </section>

            {{-- Right Column: Login Card + Local Quick Login --}}
            <div class="mx-auto flex w-full max-w-lg flex-col justify-between gap-4">
                <section
                    id="login-form-card"
                    class="lms-login-card flex flex-1 flex-col rounded-[28px] bg-white p-6 md:p-7"
                >
                    <div class="flex items-center justify-between gap-3">
                        <span class="flex size-11 items-center justify-center rounded-2xl border-[1.5px] border-brand-navy/75 bg-linear-to-br from-[#FFE066] to-[#FFC11E] text-brand-navy">
                            <x-lms.icon name="lock-keyhole" class="size-5" />
                        </span>
                        <span class="rounded-full bg-linear-to-r from-[#007F87] to-[#0369A1] px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-widest text-white">
                            Dynamic LMS
                        </span>
                    </div>

                    <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-brand-navy sm:text-3xl">
                        Masuk
                        <span class="ml-1 inline-block -rotate-1 rounded-xl border-[1.5px] border-brand-navy/75 bg-lms-secondary px-2.5 pb-0.5 text-brand-navy">
                            My KE
                        </span>
                    </h1>

                    <p class="mt-2 text-sm font-medium leading-relaxed text-[#334E68]">
                        Masukkan email dan password akun terdaftar Anda.
                    </p>

                    @if (session('status'))
                        <div role="status" class="mt-4 flex items-start gap-2.5 rounded-xl border border-lms-primary/30 bg-lms-primary-soft p-3.5 text-xs font-semibold text-lms-primary-strong sm:text-sm">
                            <x-lms.icon name="circle-check" class="mt-0.5 size-4 shrink-0" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="mt-4 flex items-start gap-2.5 rounded-xl border border-destructive/40 bg-destructive-bg p-3.5 text-xs font-semibold text-destructive-text sm:text-sm">
                            <x-lms.icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
                            <div>
                                <p class="font-bold">Gagal masuk ke akun</p>
                                <p class="mt-0.5">{{ $errors->first() }}</p>
                            </div>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('login') }}"
                        x-data="{ showPassword: false, submitting: false }"
                        @submit="submitting = true"
                        @pageshow.window="submitting = false; if ($event.persisted) { window.location.reload(); }"
                        class="mt-6 flex flex-1 flex-col justify-between gap-6"
                    >
                        @csrf

                        <div class="space-y-4">
                            <div>
                                <label for="email" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                    Email
                                </label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    required
                                    autocomplete="username"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    enterkeyhint="next"
                                    placeholder="Contoh: siswa1@konstanta.test"
                                    @if ($errors->has('email'))
                                        aria-invalid="true"
                                        aria-describedby="email-error"
                                    @endif
                                    class="h-11 w-full rounded-xl border-[1.5px] bg-white px-4 py-2 text-sm font-medium text-brand-navy placeholder:text-[#5F7282] focus-visible:border-lms-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lms-primary/35 {{ $errors->has('email') ? 'border-destructive bg-destructive-bg ring-2 ring-destructive/20' : 'border-[#6E9694]' }}"
                                >
                                @error('email')
                                    <p id="email-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-brand-navy">
                                    Password
                                </label>
                                <div class="relative">
                                    <input
                                        id="password"
                                        name="password"
                                        :type="showPassword ? 'text' : 'password'"
                                        required
                                        autocomplete="current-password"
                                        enterkeyhint="done"
                                        placeholder="Masukkan password"
                                        @if ($errors->has('password'))
                                            aria-invalid="true"
                                            aria-describedby="password-error"
                                        @endif
                                        class="h-11 w-full rounded-xl border-[1.5px] bg-white py-2 pl-4 pr-12 text-sm font-medium text-brand-navy placeholder:text-[#5F7282] focus-visible:border-lms-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lms-primary/35 {{ $errors->has('password') ? 'border-destructive bg-destructive-bg ring-2 ring-destructive/20' : 'border-[#6E9694]' }}"
                                    >
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                        :aria-pressed="showPassword.toString()"
                                        class="absolute right-0 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-r-xl text-[#334E68] hover:text-lms-primary-strong"
                                    >
                                        <span x-show="!showPassword">
                                            <x-lms.icon name="eye" class="size-4" />
                                        </span>
                                        <span x-show="showPassword" x-cloak>
                                            <x-lms.icon name="eye-off" class="size-4" />
                                        </span>
                                    </button>
                                </div>
                                @error('password')
                                    <p id="password-error" class="mt-1.5 text-xs font-semibold text-destructive-text">{{ $message }}</p>
                                @enderror
                            </div>

                            <label for="remember" class="inline-flex min-h-11 items-center gap-2.5 text-xs font-semibold text-[#334E68]">
                                <input
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    @checked(old('remember'))
                                    class="size-4 rounded border-[#6E9694] accent-lms-primary"
                                >
                                <span>Ingat sesi saya di perangkat ini</span>
                            </label>
                        </div>

                        <div class="space-y-3">
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="btn-login-gold"
                            >
                                <x-lms.icon name="log-in" class="size-4" />
                                <span x-show="!submitting">Masuk</span>
                                <span x-show="submitting" x-cloak>Memeriksa akun...</span>
                            </button>

                            <p class="text-center text-xs font-medium text-[#486581]">
                                Butuh bantuan akses? Hubungi tim akademik Konstanta.
                            </p>
                        </div>
                    </form>
                </section>

                {{-- Local-only Quick Login Panel (removed automatically outside APP_ENV=local) --}}
                @env('local')
                    @if ($quickLoginUsers->isNotEmpty())
                        <section
                            aria-label="Login cepat pengembangan lokal"
                            class="rounded-card border border-border bg-white/95 p-4 shadow-soft"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-extrabold uppercase tracking-wider text-lms-primary-strong">
                                    Login Cepat (Mode Lokal)
                                </p>
                                <span class="font-mono text-xs text-muted-foreground">password: password</span>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ($quickLoginUsers as $devUser)
                                    @php $devRole = $devUser->primaryRole(); @endphp
                                    <form method="POST" action="{{ route('dev.quick-login', $devUser) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="flex min-h-11 w-full flex-col items-start justify-center rounded-xl border border-border bg-brand-off-white px-2.5 py-1.5 text-left transition-colors hover:border-lms-primary hover:bg-lms-primary-soft/50"
                                        >
                                            <span class="text-xs font-extrabold text-brand-navy">
                                                {{ $devRole->label() }}
                                                @if ($devUser->student_code)
                                                    {{ substr($devUser->student_code, -1) }}
                                                @endif
                                            </span>
                                            <span class="w-full truncate text-[11px] font-medium text-muted-foreground">
                                                {{ $scenarioHints[$devUser->email] ?? $devUser->name }}
                                            </span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endenv
            </div>
        </div>
    </main>

    @livewireScripts
</body>
</html>
