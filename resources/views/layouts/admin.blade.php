<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Creative Hub') }} - Player HQ</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito:400,700,800,900&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles 

    <style>
        body { font-family: 'Nunito', sans-serif; }
        [x-cloak] { display: none !important; }
        
        /* Background Kotak Blueprint Khas Game */
        .bg-blueprint {
            background-color: #3b82f6;
            background-image: 
                linear-gradient(rgba(255,255,255,0.2) 2px, transparent 2px),
                linear-gradient(90deg, rgba(255,255,255,0.2) 2px, transparent 2px);
            background-size: 40px 40px;
        }
        
        /* Custom Scrollbar bergaya Game */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background-color: #93c5fd; border-radius: 20px; border: 2px solid #eff6ff; }
    </style>
</head>
<body class="antialiased bg-blueprint text-gray-900">
    
    <!-- Alpine.js dipindah ke sini agar tidak bentrok -->
    <div class="flex h-screen overflow-hidden" x-data="{ sidebarOpen: false }">

        <!-- Overlay Gelap (Backdrop) -->
        <div x-cloak x-show="sidebarOpen" 
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-40 bg-blue-950/80 backdrop-blur-sm lg:hidden" 
             @click.prevent.stop="sidebarOpen = false"></div>

        <!-- Sidebar Game Panel (Melengkung) -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" 
               class="fixed inset-y-0 left-0 z-50 w-72 bg-white flex flex-col shadow-[10px_0_20px_rgba(0,0,0,0.2)] transition-transform duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] lg:translate-x-0 lg:static lg:inset-0 rounded-r-[2rem] lg:rounded-none border-r-8 lg:border-r-0 border-blue-900 overflow-hidden my-0 lg:my-0 h-full">
            
            <!-- 1. ZONA AMAN HEADER SIDEBAR (Flex Justify-Between) -->
            <div class="flex items-center justify-between p-4 bg-gray-50 border-b-4 border-gray-200 shrink-0">
                <!-- Logo -->
                <div class="bg-yellow-400 border-b-4 border-yellow-600 rounded-2xl px-4 py-2 transform -rotate-2 shadow-sm">
                    <span class="text-lg sm:text-xl font-black text-white uppercase tracking-wider text-shadow-sm">HUB HQ</span>
                </div>

                <!-- Tombol X (Hanya muncul di HP) -->
                <button @click.prevent.stop="sidebarOpen = false" type="button" class="relative z-[60] lg:hidden w-10 h-10 bg-red-500 rounded-full border-4 border-white shadow-[0_4px_0_#991b1b] flex items-center justify-center cursor-pointer active:translate-y-1 active:shadow-none transition-all flex-shrink-0">
                    <svg class="w-6 h-6 text-white shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- 2. ZONA AMAN SCROLL (MENU NAVIGASI) -->
            <nav class="flex-1 overflow-y-auto p-4 space-y-4 bg-white">
                <!-- Menu Dashboard -->
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'bg-green-400 border-green-600 text-white' : 'bg-gray-100 border-gray-300 text-gray-600 hover:bg-gray-200' }} flex items-center px-4 py-3 border-b-4 rounded-2xl transform transition active:translate-y-1 active:border-b-0 shadow-sm">
                    <div class="{{ request()->routeIs('dashboard') ? 'bg-white/30' : 'bg-gray-300' }} rounded-lg p-1 mr-3 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    </div>
                    <span class="font-black uppercase tracking-wide">Dashboard</span>
                </a>

                <!-- Menu Mission Board -->
                <a href="{{ route('missions') }}" class="{{ request()->routeIs('missions') ? 'bg-green-400 border-green-600 text-white' : 'bg-gray-100 border-gray-300 text-gray-600 hover:bg-gray-200' }} flex items-center px-4 py-3 border-b-4 rounded-2xl transform transition active:translate-y-1 active:border-b-0 shadow-sm">
                    <div class="{{ request()->routeIs('missions') ? 'bg-white/30' : 'bg-gray-300' }} rounded-lg p-1 mr-3 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    </div>
                    <span class="font-black uppercase tracking-wide flex-1">Mission Board</span>
                </a>

                <!-- Menu Analytics -->
                <a href="{{ route('analytics') }}" class="{{ request()->routeIs('analytics') ? 'bg-green-400 border-green-600 text-white' : 'bg-gray-100 border-gray-300 text-gray-600 hover:bg-gray-200' }} flex items-center px-4 py-3 border-b-4 rounded-2xl transform transition active:translate-y-1 active:border-b-0 shadow-sm">
                    <div class="{{ request()->routeIs('analytics') ? 'bg-white/30' : 'bg-gray-300' }} rounded-lg p-1 mr-3 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                    </div>
                    <span class="font-black uppercase tracking-wide flex-1">Analytics</span>
                </a>
                
                <!-- Menu Crew Management (Hanya Muncul Untuk Super Admin) -->
                @hasrole('Super Admin')
                <a href="{{ route('crew') }}" class="{{ request()->routeIs('crew') ? 'bg-purple-500 border-purple-700 text-white' : 'bg-gray-100 border-gray-300 text-gray-600 hover:bg-gray-200' }} flex items-center px-4 py-3 border-b-4 rounded-2xl transform transition active:translate-y-1 active:border-b-0 shadow-sm">
                    <div class="{{ request()->routeIs('crew') ? 'bg-white/30' : 'bg-gray-300' }} rounded-lg p-1 mr-3 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                    <span class="font-black uppercase tracking-wide flex-1">Crew HQ</span>
                </a>
                @endhasrole

                <!-- Menu Calendar -->
                <a href="{{ route('calendar') }}" class="{{ request()->routeIs('calendar') ? 'bg-green-400 border-green-600 text-white' : 'bg-gray-100 border-gray-300 text-gray-600 hover:bg-gray-200' }} flex items-center px-4 py-3 border-b-4 rounded-2xl transform transition active:translate-y-1 active:border-b-0 shadow-sm">
                    <div class="{{ request()->routeIs('calendar') ? 'bg-white/30' : 'bg-gray-300' }} rounded-lg p-1 mr-3 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <span class="font-black uppercase tracking-wide flex-1">Calendar</span>
                </a>
            </nav>

            <!-- 3. ZONA AMAN FOOTER (Tombol Tutup Ekstra) -->
            <div class="p-4 bg-gray-100 border-t-4 border-gray-200 shrink-0 lg:hidden relative z-50">
                <button @click.prevent.stop="sidebarOpen = false" type="button" class="w-full py-3 bg-gray-400 border-b-4 border-gray-500 text-white rounded-xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 transition flex justify-center items-center cursor-pointer">
                    Tutup Menu
                </button>
            </div>
        </aside>

        <!-- Area Utama Konten -->
        <div class="flex flex-col flex-1 w-full overflow-hidden">
            
            <header class="relative z-30 flex items-center justify-between px-4 sm:px-6 py-4 bg-transparent shrink-0">
                <!-- Tombol Hamburger -->
                <div class="flex items-center">
                    <button @click.prevent.stop="sidebarOpen = true" type="button" class="p-2 text-white bg-blue-500 border-4 border-white rounded-xl shadow-[0_4px_0_#1d4ed8] lg:hidden active:translate-y-1 active:shadow-none transition shrink-0 cursor-pointer">
                        <svg class="w-7 h-7 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>
                </div>

                <div class="flex items-center space-x-2 sm:space-x-4">
                    <!-- Koin UI Game (Dengan Sihir Alpine.js) -->
                    <div class="flex items-center bg-blue-900 border-2 border-blue-400 rounded-full px-2 sm:px-3 py-1 shadow-inner">
                        <div class="w-5 h-5 sm:w-6 sm:h-6 bg-yellow-400 rounded-full border-2 border-yellow-600 flex items-center justify-center mr-1 sm:mr-2 shrink-0">
                            <span class="text-[10px] sm:text-xs font-black text-yellow-800">C</span>
                        </div>
                        <span x-data="{ koin: {{ Auth::user()->coins }} }" 
                              @koin-nambah.window="koin += $event.detail.jumlah" 
                              x-text="koin" 
                              class="text-white font-black text-xs sm:text-base transition-all duration-300">
                        </span>
                    </div>

                    <!-- Dropdown Profil -->
                    <div x-data="{ dropdownOpen: false }" class="relative z-50">
                        <button @click.prevent.stop="dropdownOpen = !dropdownOpen" class="flex items-center bg-white border-b-4 border-gray-300 rounded-full p-1 sm:pr-4 focus:outline-none transform transition active:translate-y-1 active:border-b-0 shadow-sm shrink-0 cursor-pointer">
                            <img class="object-cover w-8 h-8 sm:w-10 sm:h-10 rounded-full border-2 border-blue-200" src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name) }}&background=3b82f6&color=fff&font-weight=bold" alt="Avatar">
                            <span class="ml-2 text-sm font-black text-gray-700 hidden sm:block uppercase truncate max-w-[150px]">{{ Auth::user()->name }}</span>
                        </button>

                        <div x-cloak x-show="dropdownOpen" @click.away="dropdownOpen = false" 
                             x-transition:enter="transition ease-[cubic-bezier(0.34,1.56,0.64,1)] duration-300"
                             x-transition:enter-start="opacity-0 scale-90 -translate-y-4"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                             class="absolute right-0 w-56 mt-3 bg-white border-4 border-gray-200 rounded-2xl shadow-[0_10px_25px_rgba(0,0,0,0.3)] origin-top-right overflow-hidden">
                            <div class="px-4 py-3 bg-gray-50 border-b-4 border-gray-200 text-center">
                                <p class="font-black text-gray-800 uppercase truncate">{{ Auth::user()->name }}</p>
                                <span class="inline-block mt-1 px-3 py-1 text-[10px] font-black text-white bg-purple-500 rounded-full border-b-2 border-purple-700 uppercase tracking-wider">{{ Auth::user()->roles->pluck('name')->first() ?? 'PLAYER' }}</span>
                            </div>
                            
                            <!-- TOMBOL BARU: PLAYER SETTINGS -->
                            <div class="px-3 py-2 bg-white">
                                <a href="{{ route('profile') }}" class="block w-full px-4 py-2 text-sm font-black text-teal-800 uppercase tracking-widest bg-teal-100 hover:bg-teal-200 border-b-4 border-teal-300 rounded-xl active:translate-y-1 active:border-b-0 transition text-center cursor-pointer">
                                    ⚙️ Player Settings
                                </a>
                            </div>

                            <form method="POST" action="{{ route('logout') }}" class="px-3 pb-3 bg-white">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2 text-sm font-black text-white uppercase tracking-widest bg-red-500 border-b-4 border-red-700 rounded-xl active:translate-y-1 active:border-b-0 transition flex justify-center items-center cursor-pointer">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-x-hidden overflow-y-auto scroll-smooth relative z-10 w-full">
                <!-- Container Tengah dengan Padding Ekstra Lega di Bawah -->
                <div class="container px-4 sm:px-6 md:px-8 pt-6 pb-32 sm:pt-10 sm:pb-40 mx-auto max-w-5xl flex flex-col items-center justify-start">
                    <div class="w-full">
                        {{ $slot }}
                    </div>
                </div>
            </main>
            
        </div>
    </div>

    <!-- PENYELAMAT NYAWA: Memaksa mesin Alpine.js menyala -->
    @livewireScripts
</body>
</html>