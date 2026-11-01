<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0E2240">
    <title>{{ config('app.name', 'Creativly') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="hq-bg flex min-h-dvh flex-col overflow-x-clip">

    <header class="container-hq flex items-center justify-between gap-4 pt-6 sm:pt-8">
        <a href="{{ url('/') }}" class="wordmark">
            <span class="wordmark-mark" aria-hidden="true"></span>
            Creativly
        </a>

        <a href="{{ url('/') }}" class="btn btn-ghost h-11 px-4">
            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
            Halaman awal
        </a>
    </header>

    <main class="container-hq flex flex-1 items-center justify-center py-12 sm:py-16">
        <div class="auth-stack">
            {{-- dua kartu di belakang, dekoratif --}}
            <div class="art auth-stack-back" data-status="avail" aria-hidden="true"></div>
            <div class="art auth-stack-back" data-status="review" aria-hidden="true"></div>

            <div class="auth-card">
                {{ $slot }}
            </div>
        </div>
    </main>

    <footer class="container-hq pb-6 text-center text-sm text-moon-2">
        &copy; {{ date('Y') }} Creativly
    </footer>
</div>
</body>
</html>