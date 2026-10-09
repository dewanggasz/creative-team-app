<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Creative Hub HQ') }} - Press Start</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito:400,700,800,900&display=swap" rel="stylesheet" />
    
    <!-- Import Font Pixel/Arcade dari Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap" rel="stylesheet">

    <!-- Styles / Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Nunito', sans-serif; }
        
        /* Background Kotak Blueprint Khas Game */
        .bg-blueprint {
            background-color: #1e3a8a; /* Biru gelap */
            background-image: 
                linear-gradient(rgba(255,255,255,0.1) 2px, transparent 2px),
                linear-gradient(90deg, rgba(255,255,255,0.1) 2px, transparent 2px);
            background-size: 40px 40px;
        }

        .font-arcade { font-family: 'Press Start 2P', cursive; }
        
        /* Animasi Mengambang */
        .animate-float {
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
            100% { transform: translateY(0px); }
        }
    </style>
</head>
<body class="antialiased bg-blueprint min-h-screen flex flex-col items-center justify-center overflow-hidden relative selection:bg-yellow-400 selection:text-yellow-900">

    <!-- Ornamen Latar Belakang (Dibuat hidden di HP agar layar tidak sumpek) -->
    <div class="hidden sm:block absolute top-20 left-10 text-5xl animate-float opacity-50 blur-[2px]" style="animation-delay: 0s;">🪙</div>
    <div class="hidden sm:block absolute bottom-32 left-32 text-6xl animate-float opacity-30 blur-[1px]" style="animation-delay: 1s;">🎯</div>
    <div class="hidden sm:block absolute top-40 right-20 text-7xl animate-float opacity-40 blur-[3px]" style="animation-delay: 2s;">🚀</div>
    <div class="hidden sm:block absolute bottom-20 right-40 text-5xl animate-float opacity-60 blur-[1px]" style="animation-delay: 0.5s;">⭐</div>

    <!-- Area Konten Utama -->
    <div class="relative z-10 text-center px-4 flex flex-col items-center w-full">
        
        <!-- Logo / Judul Game -->
        <div class="mb-12 transform hover:scale-105 transition duration-300 w-[95%] sm:w-auto">
            <div class="bg-yellow-400 border-8 border-yellow-600 rounded-3xl px-4 py-5 sm:px-16 sm:py-10 shadow-[0_10px_0_#b45309] sm:shadow-[0_15px_0_#b45309] relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 pointer-events-none"></div>
                <h1 class="text-white font-black text-3xl sm:text-5xl md:text-7xl uppercase tracking-widest text-center leading-tight" style="text-shadow: 4px 4px 0px #b45309, -2px -2px 0px #b45309, 2px -2px 0px #b45309, -2px 2px 0px #b45309;">
                    CREATIVE<br>TEAM HQ
                </h1>
                <div class="mt-4 inline-block bg-yellow-900 text-yellow-400 font-black px-3 sm:px-4 py-1 rounded-full text-[10px] sm:text-base border-2 border-yellow-700 uppercase tracking-widest">
                    Version 1.0.0
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Utama -->
        @if (Route::has('login'))
            <div class="mt-8 flex flex-col sm:flex-row gap-6 items-center justify-center">
                @auth
                    <!-- Jika sudah Login -->
                    <a href="{{ url('/dashboard') }}" class="group relative inline-flex items-center justify-center px-8 py-5 bg-green-500 border-b-[8px] border-green-700 rounded-2xl overflow-hidden hover:bg-green-400 active:translate-y-2 active:border-b-0 transition-all cursor-pointer shadow-[0_10px_25px_rgba(34,197,94,0.5)]">
                        <span class="absolute w-0 h-0 transition-all duration-500 ease-out bg-white rounded-full group-hover:w-56 group-hover:h-56 opacity-10"></span>
                        <span class="font-arcade text-white text-sm sm:text-base text-shadow-sm flex items-center gap-3">
                            <span>🎮</span> ENTER HQ
                        </span>
                    </a>
                @else
                    <!-- Tombol Utama (Berdut / Pulse) -->
                    <a href="{{ route('login') }}" class="group animate-pulse hover:animate-none relative inline-flex items-center justify-center px-8 py-5 bg-blue-500 border-b-[8px] border-blue-700 rounded-2xl overflow-hidden hover:bg-blue-400 active:translate-y-2 active:border-b-0 transition-all cursor-pointer shadow-[0_10px_25px_rgba(59,130,246,0.5)]">
                        <span class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 pointer-events-none"></span>
                        <span class="font-arcade text-white text-xs sm:text-sm text-shadow-sm leading-relaxed text-center">
                            PRESS START<br>TO LOGIN
                        </span>
                    </a>
                @endauth
            </div>
        @endif
        
        <!-- Pesan Bawah -->
        <p class="mt-16 text-blue-200 font-bold text-xs sm:text-sm uppercase tracking-widest opacity-80 flex items-center justify-center gap-2">
            <span>© 2026 Creative Hub</span> 
            <span class="w-1.5 h-1.5 bg-blue-200 rounded-full"></span> 
            <span>Insert Coin to Play</span>
        </p>

    </div>
</body>
</html>