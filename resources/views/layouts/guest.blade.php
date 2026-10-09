<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Creative Hub HQ') }} - Player Access</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=nunito:400,700,800,900&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body { font-family: 'Nunito', sans-serif; }
            
            /* Background Kotak Blueprint Khas Game */
            .bg-blueprint {
                background-color: #3b82f6; /* Biru terang */
                background-image: 
                    linear-gradient(rgba(255,255,255,0.2) 2px, transparent 2px),
                    linear-gradient(90deg, rgba(255,255,255,0.2) 2px, transparent 2px);
                background-size: 40px 40px;
            }

            /* CSS SIHIR: Menyulap form login bawaan Laravel jadi UI Game */
            .game-form-wrapper input[type="text"],
            .game-form-wrapper input[type="email"],
            .game-form-wrapper input[type="password"] {
                border: 4px solid #d1d5db !important;
                border-radius: 0.75rem !important;
                padding: 0.75rem 1rem !important;
                font-weight: 900 !important;
                color: #374151 !important;
                box-shadow: none !important;
                width: 100% !important;
                transition: all 0.2s !important;
                background-color: #f9fafb !important;
            }
            .game-form-wrapper input:focus {
                border-color: #3b82f6 !important;
                background-color: #ffffff !important;
                transform: scale(1.02);
            }
            
            .game-form-wrapper label {
                font-weight: 900 !important;
                text-transform: uppercase !important;
                font-size: 0.75rem !important;
                color: #4b5563 !important;
                letter-spacing: 0.05em !important;
            }

            .game-form-wrapper button {
                background-color: #3b82f6 !important;
                color: white !important;
                font-weight: 900 !important;
                text-transform: uppercase !important;
                letter-spacing: 0.05em !important;
                border-radius: 0.75rem !important;
                padding: 0.75rem 1.5rem !important;
                border: none !important;
                border-bottom: 4px solid #1d4ed8 !important;
                transition: all 0.1s !important;
                cursor: pointer !important;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
                width: 100%;
                margin-top: 1rem;
            }
            .game-form-wrapper button:active {
                transform: translateY(4px) !important;
                border-bottom-width: 0px !important;
                box-shadow: none !important;
            }
            .game-form-wrapper button:hover {
                background-color: #2563eb !important;
            }
            
            /* Teks "Forgot your password?" */
            .game-form-wrapper a {
                font-weight: 800 !important;
                color: #6b7280 !important;
                text-decoration: underline !important;
            }
            .game-form-wrapper a:hover {
                color: #3b82f6 !important;
            }
        </style>
    </head>
    <body class="font-sans antialiased text-gray-900 bg-blueprint min-h-screen flex flex-col sm:justify-center items-center pt-16 sm:pt-0 px-4 sm:px-0 relative">
        
        <!-- Tombol Kembali ke Awal (Disesuaikan posisinya untuk HP) -->
        <a href="/" class="absolute top-4 left-4 sm:top-6 sm:left-6 bg-white border-b-4 border-gray-300 text-gray-700 px-3 py-1.5 sm:px-4 sm:py-2 rounded-xl font-black uppercase text-[10px] sm:text-xs hover:bg-gray-50 active:translate-y-1 active:border-b-0 transition flex items-center gap-1 sm:gap-2 shadow-sm z-50">
            <span>🔙</span> <span class="hidden sm:inline">HOME</span>
        </a>

        <!-- Logo Area -->
        <div class="mb-6 transform hover:scale-105 transition duration-300 mt-4 sm:mt-0">
            <a href="/">
                <div class="bg-yellow-400 border-4 border-yellow-600 rounded-2xl px-6 py-3 shadow-[0_8px_0_#b45309] relative overflow-hidden transform -rotate-2">
                    <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 pointer-events-none"></div>
                    <span class="text-white font-black text-2xl uppercase tracking-widest text-shadow-sm">
                        PLAYER LOGIN
                    </span>
                </div>
            </a>
        </div>

        <!-- Kartu Form Login (Padding dikecilkan di layar HP) -->
        <div class="w-full sm:max-w-md mt-6 px-5 sm:px-8 py-8 sm:py-10 bg-white border-8 border-gray-200 shadow-[0_15px_0_#9ca3af] rounded-[2rem] relative z-10 game-form-wrapper">
            <!-- Ikon Avatar di atas Form -->
            <div class="absolute -top-8 sm:-top-10 left-1/2 transform -translate-x-1/2 w-16 h-16 sm:w-20 sm:h-20 bg-blue-100 rounded-full border-4 border-blue-300 flex items-center justify-center text-3xl sm:text-4xl shadow-inner">
                🕹️
            </div>
            
            {{ $slot }}
        </div>
        
    </body>
</html>