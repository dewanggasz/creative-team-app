<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E2240">
    <title>{{ config('app.name', 'Creativly') }}: Ruang kerja tim kreatif</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="hq-bg flex min-h-dvh flex-col overflow-x-clip">

    {{-- ── Header ─────────────────────────────────────────────── --}}
    <header class="container-hq flex items-center justify-between gap-4 pt-6 sm:pt-8">
        <a href="{{ url('/') }}" class="wordmark">
            <span class="wordmark-mark" aria-hidden="true"></span>
            Creativly
        </a>

        @if (Route::has('login'))
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-ghost h-11 px-5">Buka Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost h-11 px-5">Masuk</a>
            @endauth
        @endif
    </header>

    {{-- ── Hero ───────────────────────────────────────────────── --}}
    <main class="container-hq grid flex-1 items-center gap-12 py-12 sm:py-16 lg:grid-cols-[1.05fr_1fr] lg:gap-16 lg:py-24">

        <section class="flex flex-col items-start">
            <p class="mb-4 text-[15px] font-semibold text-sky sm:mb-6">Ruang kerja tim kreatif</p>

            <h1 class="display-hero text-moon">
                Kerjakan misi.<br>
                Kumpulkan koin.
            </h1>

            <p class="lede mt-6">
                Di Creativly, setiap tugas konten jadi kartu misi. Ambil kartunya,
                kirim hasilnya, dan raih hadiah bersama tim.
            </p>

            <div class="mt-8 flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:mt-12">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-sky">
                        Buka Dashboard
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="btn btn-sky">
                            Mulai sekarang
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-ghost">Buat akun</a>
                    @endif
                @endauth
            </div>
        </section>

        {{-- Ilustrasi: kipas kartu misi (dekoratif) --}}
        <div class="fan" aria-hidden="true">
            <div class="fan-card">
                <div class="art" data-status="prog">
                    <div class="absolute inset-x-3 top-3 z-10 flex items-start justify-between">
                        <span class="status-pill">Dikerjakan</span>
                    </div>
                </div>
                <div class="flex flex-col gap-2 px-2 pb-2">
                    <span class="font-display text-lg font-bold leading-tight tracking-title sm:text-xl">Edit Video Reels</span>
                    <span class="fan-line w-2/3"></span>
                </div>
            </div>

            <div class="fan-card">
                <div class="art" data-status="done">
                    <div class="absolute inset-x-3 top-3 z-10 flex items-start justify-between">
                        <span class="status-pill">Selesai</span>
                    </div>
                </div>
                <div class="flex flex-col gap-2 px-2 pb-2">
                    <span class="font-display text-lg font-bold leading-tight tracking-title sm:text-xl">Newsletter Gajian</span>
                    <span class="fan-line w-1/2"></span>
                </div>
            </div>

            <div class="fan-card">
                <div class="art" data-status="avail">
                    <div class="absolute inset-x-3 top-3 z-10 flex items-start justify-between">
                        <span class="status-pill">Tersedia</span>
                        <span class="token" style="--s: 48px">50</span>
                    </div>
                    <span class="pointer-events-none absolute -bottom-3 left-4 whitespace-nowrap font-display text-6xl font-extrabold text-ink/15 sm:text-7xl" style="font-variation-settings: 'wdth' 78">Desain</span>
                </div>
                <div class="flex flex-col gap-3 px-2 pb-2">
                    <span class="font-display text-lg font-bold leading-tight tracking-title sm:text-xl">Desain Aset Visual</span>
                    <span class="btn btn-ink pointer-events-none h-10 w-full text-sm">Ambil Misi</span>
                </div>
            </div>
        </div>
    </main>

    {{-- ── Footer ─────────────────────────────────────────────── --}}
    <footer class="container-hq flex flex-col gap-2 border-t border-mat-line py-6 text-sm text-moon-2 sm:flex-row sm:items-center sm:justify-between">
        <span>&copy; {{ date('Y') }} Creativly</span>
        <span>Dibuat untuk tim kreatif yang suka tantangan.</span>
    </footer>
</div>
</body>
</html>