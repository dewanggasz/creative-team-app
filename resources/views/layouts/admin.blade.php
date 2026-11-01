@php
    $user = Auth::user();
    $roleName = $user->roles->pluck('name')->first() ?? 'Player';
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $canAnalytics = $user->hasRole('Super Admin') || $user->can('Lihat Analytics');
    $canCrew = $user->hasRole('Super Admin') || $user->can('Kelola Crew');

    // Menu dock. 'active' boleh berisi beberapa nama route.
    $navItems = [
        ['route' => 'dashboard', 'active' => ['dashboard'], 'label' => 'Beranda',
         'icon' => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/>'],
        ['route' => 'missions', 'active' => ['missions', 'mission.detail'], 'label' => 'Misi',
         'icon' => '<rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M9 8h6M9 12h6"/>'],
        ['route' => 'calendar', 'active' => ['calendar'], 'label' => 'Kalender',
         'icon' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>'],
    ];
    if ($canAnalytics) {
        $navItems[] = ['route' => 'analytics', 'active' => ['analytics'], 'label' => 'Analitik',
            'icon' => '<path d="M5 20V11M12 20V4M19 20v-7"/>'];
    }
    if ($canCrew) {
        $navItems[] = ['route' => 'crew', 'active' => ['crew'], 'label' => 'Crew',
            'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 4.5a3.5 3.5 0 010 7M21 20c0-2.6-1.6-4.8-4-5.6"/>'];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0E2240">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ config('app.name', 'Creativly') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-xl focus:bg-ivory focus:px-4 focus:py-3 focus:font-bold focus:text-ink">
    Langsung ke konten
</a>

<div class="hq-bg flex min-h-dvh flex-col overflow-x-clip">

    {{-- ── HUD ──────────────────────────────────────────────────── --}}
    <header class="container-hq relative z-30 flex items-center justify-between gap-4 pt-5 sm:pt-8">
        <a href="{{ route('dashboard') }}" class="wordmark">
            <span class="wordmark-mark" aria-hidden="true"></span>
            <span class="hidden min-[380px]:inline">Creativly</span>
        </a>

        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Dompet koin: bertambah otomatis lewat event "koin-nambah" --}}
            <div
                class="wallet"
                x-data="{
                    koin: {{ (int) $user->coins }},
                    bump: false,
                    tambah(jumlah) {
                        this.koin += Number(jumlah) || 0;
                        this.bump = true;
                        setTimeout(() => this.bump = false, 450);
                    }
                }"
                x-on:koin-nambah.window="tambah($event.detail.jumlah)"
            >
                <span class="token" style="--s: 34px" aria-hidden="true">C</span>
                <span class="wallet-amount" :class="{ 'is-bumping': bump }" x-text="koin.toLocaleString('id-ID')">{{ number_format($user->coins, 0, ',', '.') }}</span>
                <span class="hidden text-[13px] font-semibold text-moon-2 sm:inline">koin</span>
                <span class="sr-only" aria-live="polite" x-text="koin + ' koin'"></span>
            </div>

            {{-- Menu akun --}}
            <div
                class="relative"
                x-data="{ open: false }"
                x-on:keydown.escape.window="open = false"
                x-on:click.outside="open = false"
            >
                <button
                    type="button"
                    class="avatar-btn"
                    x-on:click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-expanded="false"
                    aria-haspopup="true"
                    aria-label="Menu akun {{ $user->name }}"
                >
                    {{ $initials ?: 'P' }}
                </button>

                <div
                    x-cloak
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="menu-panel"
                >
                    <div class="flex items-center gap-3 border-b border-ink/10 px-3 pb-3 pt-2">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink font-display font-bold text-ivory">{{ $initials ?: 'P' }}</span>
                        <div class="min-w-0">
                            <p class="truncate font-bold text-ink">{{ $user->name }}</p>
                            <p class="truncate text-[13px] font-semibold text-ink-2">{{ $roleName }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1 pt-2">
                        <a href="{{ route('profile') }}" class="menu-item">
                            <svg class="h-5 w-5 text-ink-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
                            Pengaturan akun
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="menu-item text-[#B42318]">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 012 2v12a2 2 0 01-2 2h-3"/><path d="M10 16l-4-4 4-4M6 12h10"/></svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- ── Konten halaman ───────────────────────────────────────── --}}
    <main id="konten" class="container-hq flex-1 pb-36 pt-8 sm:pb-40 sm:pt-12">
        {{ $slot }}
    </main>

    {{-- ── Dock navigasi ──────────────────────────────────────────
         Sengaja berada DI DALAM .hq-bg (satu stacking context dengan
         konten), supaya jendela pop-up (z-70) bisa tampil di atasnya. --}}
    <nav class="dock" aria-label="Menu utama">
        @foreach ($navItems as $item)
            @php $isActive = request()->routeIs(...$item['active']); @endphp
            <a
                href="{{ route($item['route']) }}"
                class="dock-link"
                @if ($isActive) aria-current="page" @endif
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
</div>


@livewireScripts
</body>
</html>