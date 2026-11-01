{{--
    Layout bersama untuk semua halaman error Creativly.
    Sengaja tidak memakai auth() atau query database, supaya halaman ini
    tetap bisa tampil walaupun error-nya berasal dari sesi atau database.

    Section yang dipakai: code, title, message, dan (opsional) actions.
--}}
@php
    $code = trim($__env->yieldContent('code'));
    $patterns = ['avail', 'review', 'prog'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E2240">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name', 'Creativly') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
</head>
<body>
<div class="hq-bg flex min-h-dvh flex-col overflow-x-clip">

    <header class="container-hq flex items-center pt-6 sm:pt-8">
        <a href="{{ url('/') }}" class="wordmark">
            <span class="wordmark-mark" aria-hidden="true"></span>
            Creativly
        </a>
    </header>

    <main class="container-hq flex flex-1 flex-col items-center justify-center gap-12 py-12 text-center sm:py-16">

        {{-- Kode error di atas kartu (dekoratif, kodenya juga ditulis di bawah) --}}
        <div class="err-deck" aria-hidden="true">
            @foreach (mb_str_split($code) as $i => $digit)
                <div class="err-card" style="--i: {{ $i }}">
                    <div class="art err-art" data-status="{{ $patterns[$i % 3] }}">
                        <span class="err-digit">{{ $digit }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex max-w-xl flex-col items-center">
            <p class="mb-4 text-[15px] font-semibold text-sky">Error {{ $code }}</p>
            <h1 class="font-display text-[40px] font-extrabold leading-[1.02] tracking-display text-moon sm:text-[56px]"
                style="font-variation-settings: 'wdth' 85">
                @yield('title')
            </h1>
            <p class="lede mt-5 text-center">@yield('message')</p>
        </div>

        <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
            @hasSection('actions')
                @yield('actions')
            @else
                <a href="{{ url('/dashboard') }}" class="btn btn-sky">Ke Beranda</a>
                <button type="button" class="btn btn-ghost"
                        onclick="history.length > 1 ? history.back() : (location.href = '{{ url('/') }}')">
                    Kembali
                </button>
            @endif
        </div>
    </main>

    <footer class="container-hq pb-6 text-center text-sm text-moon-2">
        &copy; {{ date('Y') }} Creativly
    </footer>
</div>
</body>
</html>