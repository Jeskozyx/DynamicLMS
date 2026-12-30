@props([
    'title' => 'Dynamic LMS Konstanta',
    'pageHeading' => null,
])

@php
    $activeUser = auth()->user();
    $role = $activeUser?->role ?? \App\Enums\UserRole::Student;
    $navGroups = \App\Support\NavigationMenu::forRole($role);
    $devContext = app(\App\Services\DevContext\ActiveUserContext::class);
    $devSwitcherEnabled = $devContext->isEnabled();
    $switchableUsers = $devSwitcherEnabled ? $devContext->switchableUsers() : collect();
    $initials = collect(explode(' ', trim($activeUser?->name ?? 'KE')))
        ->filter()
        ->take(2)
        ->map(static fn (string $part): string => strtoupper(substr($part, 0, 1)))
        ->implode('');
    $isStudent = $role === \App\Enums\UserRole::Student;
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Dynamic LMS Konstanta Education</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    class="min-h-dvh bg-lms-canvas text-brand-navy antialiased"
    x-data="{ sidebarCollapsed: localStorage.getItem('lms_sidebar_collapsed') === '1' }"
    x-effect="localStorage.setItem('lms_sidebar_collapsed', sidebarCollapsed ? '1' : '0')"
>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-brand-navy focus:px-4 focus:py-2.5 focus:text-sm focus:font-bold focus:text-white"
    >
        Langsung ke konten utama
    </a>

    <div class="flex min-h-dvh w-full">
        {{-- Desktop collapsible sidebar (>= 1024px) --}}
        <aside
            id="desktop-sidebar"
            class="hidden shrink-0 border-r border-border bg-white transition-[width] duration-150 lg:flex lg:flex-col"
            :class="sidebarCollapsed ? 'w-[72px]' : 'w-64'"
            aria-label="Sidebar navigasi"
        >
            <div class="flex h-16 items-center justify-between border-b border-border px-3.5">
                <a
                    href="{{ route($role->homeRoute()) }}"
                    class="flex min-w-0 items-center gap-2.5 rounded-lg py-1"
                    :aria-label="sidebarCollapsed ? 'Konstanta Education - {{ $role->portalTitle() }}' : null"
                >
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-lms-primary text-sm font-black text-white">
                        KE
                    </span>
                    <span class="min-w-0 truncate" x-show="!sidebarCollapsed">
                        <span class="block truncate text-sm font-extrabold text-brand-navy">Konstanta LMS</span>
                        <span class="block truncate text-xs font-semibold text-lms-primary-strong">{{ $role->portalTitle() }}</span>
                    </span>
                </a>

                <button
                    type="button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    :aria-expanded="(!sidebarCollapsed).toString()"
                    aria-controls="desktop-sidebar-nav"
                    :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                    class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg border border-border bg-white text-muted-foreground hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="panel-left" class="size-4" />
                </button>
            </div>

            <nav id="desktop-sidebar-nav" aria-label="Navigasi Utama" class="flex-1 space-y-5 overflow-y-auto px-2.5 py-4">
                @foreach ($navGroups as $group)
                    <div>
                        <p
                            class="mb-1.5 px-3 text-xs font-bold uppercase tracking-wider text-muted-foreground"
                            x-show="!sidebarCollapsed"
                        >
                            {{ $group['group'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($group['items'] as $item)
                                @php $isActive = request()->routeIs($item['route']); @endphp
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @if ($isActive) aria-current="page" @endif
                                        title="{{ $item['label'] }}"
                                        class="lms-nav-link"
                                        :class="sidebarCollapsed ? 'justify-center px-0' : ''"
                                    >
                                        <x-lms.icon :name="$item['icon']" class="size-5 shrink-0" />
                                        <span class="truncate" x-show="!sidebarCollapsed">{{ $item['label'] }}</span>
                                        <span class="sr-only" x-show="sidebarCollapsed">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-border p-3">
                <div class="flex items-center gap-2.5" :class="sidebarCollapsed ? 'justify-center' : ''">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-navy text-xs font-bold text-white">
                        {{ $initials }}
                    </span>
                    <div class="min-w-0 flex-1" x-show="!sidebarCollapsed">
                        <p class="truncate text-xs font-bold text-brand-navy">{{ $activeUser?->name ?? 'Pengguna Lokal' }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ $role->label() }}</p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Right column: sticky topbar + main content + compact footer --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-border bg-white/90 backdrop-blur-md">
                <div class="mx-auto flex min-h-16 max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-2 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            id="mobile-menu-trigger"
                            type="button"
                            aria-controls="mobile-nav-drawer"
                            aria-expanded="false"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-border bg-white px-3 text-sm font-bold text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong lg:hidden"
                        >
                            <x-lms.icon name="menu" class="size-5" />
                            <span>Menu</span>
                        </button>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-brand-navy sm:text-base">
                                {{ $pageHeading ?? $title }}
                            </p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ $role->portalTitle() }}
                                @if ($activeUser?->student_code)
                                    &middot; <span class="font-mono">{{ $activeUser->student_code }}</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($devSwitcherEnabled && $switchableUsers->isNotEmpty())
                        <form
                            method="POST"
                            action="{{ route('dev.switch-user') }}"
                            class="flex items-center gap-2"
                            aria-label="Pengalih peran simulasi lokal"
                        >
                            @csrf
                            <label for="dev-role-select" class="text-xs font-bold text-muted-foreground">
                                Peran:
                            </label>
                            <select
                                id="dev-role-select"
                                name="user_id"
                                onchange="this.form.submit()"
                                class="field-input-lms max-w-[14rem] py-1.5 text-xs font-semibold sm:max-w-xs sm:text-sm"
                            >
                                @foreach ($switchableUsers as $candidate)
                                    <option
                                        value="{{ $candidate->id }}"
                                        @selected($activeUser && $activeUser->id === $candidate->id)
                                    >
                                        [{{ $candidate->role->label() }}] {{ $candidate->name }}
                                    </option>
                                @endforeach
                            </select>
                            <noscript>
                                <x-lms.button type="submit" size="sm" variant="surface">Ganti</x-lms.button>
                            </noscript>
                        </form>
                    @endif
                </div>
            </header>

            <main
                id="main-content"
                tabindex="-1"
                class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 sm:px-6 sm:py-7 lg:px-8 {{ $isStudent ? 'lms-safe-bottom-main' : 'pb-10' }}"
            >
                {{ $slot }}
            </main>

            <footer class="border-t border-border bg-white/70 px-4 py-3 text-xs text-muted-foreground sm:px-6 lg:px-8 {{ $isStudent ? 'mb-16 sm:mb-0' : '' }}">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2">
                    <p>Dynamic LMS Konstanta Education &middot; Kelas Exclusive Learning Class (ELC)</p>
                    <p>Gelombang 2 (Mesin Adaptif, Rapor, &amp; Analitik) &middot; Mode Simulasi Lokal</p>
                </div>
            </footer>
        </div>
    </div>

    {{-- Mobile & tablet navigation drawer (< 1024px) using native modal <dialog> --}}
    <dialog
        id="mobile-nav-drawer"
        aria-label="Navigasi Utama"
        class="lms-drawer-dialog lg:hidden"
    >
        <div id="mobile-nav-sheet" class="lms-drawer-sheet">
            <div class="flex h-16 items-center justify-between border-b border-border px-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-lms-primary text-sm font-black text-white">
                        KE
                    </span>
                    <div>
                        <p class="text-sm font-extrabold text-brand-navy">Konstanta LMS</p>
                        <p class="text-xs font-semibold text-lms-primary-strong">{{ $role->portalTitle() }}</p>
                    </div>
                </div>
                <button
                    id="mobile-menu-close"
                    type="button"
                    aria-label="Tutup menu"
                    autofocus
                    class="inline-flex size-11 items-center justify-center rounded-xl border border-border bg-white text-brand-navy hover:border-lms-primary hover:text-lms-primary-strong"
                >
                    <x-lms.icon name="x" class="size-5" />
                </button>
            </div>

            <nav aria-label="Navigasi Mobile" class="flex-1 space-y-5 px-3 py-4">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="mb-1.5 px-3 text-xs font-bold uppercase tracking-wider text-muted-foreground">
                            {{ $group['group'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($group['items'] as $item)
                                @php $isActive = request()->routeIs($item['route']); @endphp
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @if ($isActive) aria-current="page" @endif
                                        class="lms-nav-link"
                                    >
                                        <x-lms.icon :name="$item['icon']" class="size-5 shrink-0" />
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="border-t border-border p-4">
                <p class="text-xs font-bold text-brand-navy">{{ $activeUser?->name ?? 'Pengguna Lokal' }}</p>
                <p class="text-xs text-muted-foreground">{{ $activeUser?->email }}</p>
            </div>
        </div>
    </dialog>

    {{-- Compact bottom navigation for Siswa on small mobile viewports (< 640px) --}}
    @if ($isStudent)
        <nav
            aria-label="Navigasi cepat siswa"
            class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-white px-2 pt-1.5 pb-[calc(0.375rem+env(safe-area-inset-bottom))] shadow-soft sm:hidden"
        >
            <ul class="grid grid-cols-3 gap-1">
                <li>
                    <a
                        href="{{ route('student.dashboard') }}"
                        @if (request()->routeIs('student.dashboard') || request()->routeIs('student.practice')) aria-current="page" @endif
                        class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold {{ request()->routeIs('student.dashboard') || request()->routeIs('student.practice') ? 'bg-lms-primary-soft text-lms-primary-strong font-bold' : 'text-muted-foreground' }}"
                    >
                        <x-lms.icon name="target" class="size-5" />
                        <span>Skill Map</span>
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('student.catalog') }}"
                        @if (request()->routeIs('student.catalog')) aria-current="page" @endif
                        class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold {{ request()->routeIs('student.catalog') ? 'bg-lms-primary-soft text-lms-primary-strong font-bold' : 'text-muted-foreground' }}"
                    >
                        <x-lms.icon name="book-open" class="size-5" />
                        <span>Bank Soal</span>
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('student.reports') }}"
                        @if (request()->routeIs('student.reports')) aria-current="page" @endif
                        class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold {{ request()->routeIs('student.reports') ? 'bg-lms-primary-soft text-lms-primary-strong font-bold' : 'text-muted-foreground' }}"
                    >
                        <x-lms.icon name="file-text" class="size-5" />
                        <span>Rapor</span>
                    </a>
                </li>
            </ul>
        </nav>
    @endif

    @livewireScripts
</body>
</html>
