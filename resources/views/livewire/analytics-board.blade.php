<selection-tag><div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- FULLSCREEN LOADING OVERLAY (UNTUK AI & PDF) -->
    <div wire:loading.flex wire:target="exportPDF, generateAIInsight" class="fixed top-0 left-0 w-screen h-screen z-[9999] bg-blue-950/95 backdrop-blur-md flex-col items-center justify-center overflow-hidden">
        <!-- Spinner SVG Keren -->
        <svg class="animate-spin h-20 w-20 sm:h-24 sm:w-24 text-purple-400 mb-6 sm:mb-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        
        <!-- Teks Berubah Tergantung Tombol yang Ditekan -->
        <div wire:loading.block wire:target="exportPDF" class="text-center px-4 w-full">
            <p class="text-white font-black text-xl sm:text-3xl tracking-widest animate-pulse">MENYIAPKAN PDF...</p>
            <p class="text-blue-300 font-bold text-xs sm:text-base mt-2">Menyusun halaman dan grafik laporan.</p>
        </div>
        
        <div wire:loading.block wire:target="generateAIInsight" class="text-center px-4 w-full">
            <p class="text-white font-black text-xl sm:text-3xl tracking-widest animate-pulse">AI SEDANG BERPIKIR...</p>
            <p class="text-purple-300 font-bold text-xs sm:text-base mt-2">Membaca data dan merumuskan strategi jitu.</p>
        </div>
    </div>

    <!-- TOAST NOTIFICATION -->
    <div x-data="{ show: false, message: '' }" 
         @metrik-tersimpan.window="show = true; message = 'Metrik ' + $event.detail.judul + ' tersimpan! 💾'; setTimeout(() => show = false, 3000)"
         x-cloak x-show="show" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform translate-x-8" x-transition:enter-end="opacity-100 transform translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 transform translate-x-0" x-transition:leave-end="opacity-0 transform translate-x-8"
         class="fixed top-24 right-4 sm:right-8 z-[100] bg-green-400 border-4 border-green-600 text-white font-black px-4 sm:px-6 py-3 sm:py-4 rounded-2xl shadow-[0_8px_0_#166534] flex items-center gap-3">
        <span class="text-2xl animate-bounce">✨</span><span x-text="message" class="text-xs sm:text-sm uppercase tracking-wide text-shadow-sm"></span>
    </div>

    <div class="mb-6 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-blue-600 border-4 border-blue-800 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#1e3a8a] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #1e3a8a;">
                Analytics & Reports
            </h1>
        </div>
    </div>

    <!-- MUNCULKAN ERROR FLASH MESSAGE DI SINI -->
    @if (session()->has('error'))
        <div class="max-w-4xl mx-auto mb-6 bg-red-500 border-4 border-red-700 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#991b1b] text-center z-20 relative px-4 sm:px-0">
            {{ session('error') }}
        </div>
    @endif

    <!-- AREA FILTER & TOMBOL PDF -->
    <div class="max-w-6xl mx-auto mb-8 flex flex-col md:flex-row justify-center items-center gap-4 relative z-10 px-4 sm:px-0">
        
        <!-- Filter Waktu -->
        <div class="bg-white/90 backdrop-blur-sm border-4 border-blue-200 rounded-2xl p-3 shadow-sm flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto">
            <label class="font-black text-blue-900 uppercase text-sm flex items-center gap-2"><span class="text-lg">⏳</span> Filter Waktu:</label>
            <select wire:model.live="filterPeriod" class="bg-blue-50 border-2 border-blue-300 rounded-xl px-4 py-2 font-black text-blue-800 focus:outline-none focus:border-blue-500 transition cursor-pointer text-xs sm:text-sm uppercase shadow-inner w-full sm:w-auto">
                <option value="this_week">Minggu Ini</option><option value="this_month">Bulan Ini</option><option value="all_time">Sepanjang Waktu</option><option value="custom">Pilih Tanggal Bebas</option>
            </select>
            @if($filterPeriod === 'custom')
                <div class="flex items-center gap-2 mt-2 sm:mt-0 bg-yellow-50 p-1.5 rounded-xl border-2 border-yellow-200 w-full sm:w-auto">
                    <input type="date" wire:model.live="startDate" class="bg-white border-2 border-yellow-300 rounded-lg px-2 py-1 font-bold text-gray-700 text-xs focus:outline-none focus:border-yellow-500 w-full">
                    <span class="font-black text-yellow-600">-</span>
                    <input type="date" wire:model.live="endDate" class="bg-white border-2 border-yellow-300 rounded-lg px-2 py-1 font-bold text-gray-700 text-xs focus:outline-none focus:border-yellow-500 w-full">
                </div>
            @endif
        </div>

        <!-- TOMBOL EXPORT PDF -->
        @if($isSuperAdmin)
            <button wire:click="exportPDF" class="w-full md:w-auto bg-red-500 border-b-4 border-red-700 text-white px-6 py-4 md:py-3 rounded-2xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 hover:bg-red-400 transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                <span wire:loading.remove wire:target="exportPDF">📥 EXPORT PDF</span>
                <span wire:loading wire:target="exportPDF">MENYIAPKAN PDF... ⏳</span>
            </button>
        @endif
    </div>

    <div class="max-w-7xl mx-auto bg-white/95 backdrop-blur-xl border-8 border-white/40 rounded-[2.5rem] sm:rounded-[3.5rem] p-4 sm:p-8 lg:p-12 shadow-[0_20px_50px_rgba(0,0,0,0.1)] mb-20 relative z-10">
        
        <!-- BAGIAN 1: REPORT TASK (Kinerja Kru) -->
        <div class="mb-12">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-yellow-400 rounded-xl border-4 border-yellow-600 flex items-center justify-center text-2xl shadow-sm">🎯</div>
                <h2 class="text-2xl sm:text-3xl font-black text-gray-800 uppercase tracking-wide">Report Task</h2>
                <div class="h-1.5 flex-1 bg-gray-200 rounded-full ml-4"></div>
            </div>

            @if($isSuperAdmin)
                <div class="bg-gray-50 border-4 border-gray-200 rounded-3xl p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($topPlayers as $index => $player)
                            @php
                                $medal = ''; $bgClass = 'bg-white border-gray-200 hover:bg-gray-50';
                                if($index === 0) { $medal = '🥇'; $bgClass = 'bg-yellow-100 border-yellow-400 hover:bg-yellow-200 shadow-[0_4px_0_#ca8a04]'; }
                                elseif($index === 1) { $medal = '🥈'; $bgClass = 'bg-gray-200 border-gray-400 hover:bg-gray-300 shadow-[0_4px_0_#9ca3af]'; }
                                elseif($index === 2) { $medal = '🥉'; $bgClass = 'bg-orange-100 border-orange-400 hover:bg-orange-200 shadow-[0_4px_0_#ea580c]'; }
                                $isSelected = $selectedUserId === $player->id;
                                $borderClass = $isSelected ? 'ring-4 ring-blue-500 transform scale-105' : 'transform transition hover:-translate-y-1';
                            @endphp
                            
                            <div wire:click="selectUser({{ $player->id }})" class="flex items-center justify-between p-4 rounded-2xl border-4 {{ $bgClass }} {{ $borderClass }} cursor-pointer transition-all duration-200">
                                <div class="flex items-center gap-3 min-w-0 flex-1 mr-2">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-black text-lg shrink-0">{{ $medal ?: '#'.($index + 1) }}</div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-black text-gray-800 text-sm sm:text-base uppercase truncate">{{ $player->name }}</p>
                                        <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase mt-0.5 truncate">Selesai: {{ $player->completed_tasks }}</p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 bg-white px-2 sm:px-3 py-1 sm:py-1.5 rounded-xl border-2 border-gray-200 shadow-inner flex flex-col items-end">
                                    <span class="text-[8px] sm:text-[9px] font-black text-gray-400 uppercase leading-none mb-0.5">Total Pendapatan</span>
                                    <span class="font-black {{ $player->period_coins > 0 ? 'text-green-600' : ($player->period_coins < 0 ? 'text-red-600' : 'text-gray-600') }} text-xs sm:text-sm whitespace-nowrap">
                                        {{ $player->period_coins > 0 ? '+' : '' }}{{ $player->period_coins }} C
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="text-center font-bold text-gray-400 text-sm py-4 col-span-full">Belum ada tugas selesai atau pergerakan koin.</p>
                        @endforelse
                    </div>

                    <!-- RIWAYAT PENDAPATAN (TUGAS & MANUAL LOG) -->
                    @if($selectedUserHistory)
                        <div class="mt-6 bg-white border-4 border-blue-200 rounded-2xl p-5 shadow-inner transition-all duration-300 relative">
                            <button wire:click="selectUser(null)" class="absolute top-3 right-3 text-gray-400 hover:text-red-500 transition"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                            <h3 class="font-black text-blue-900 uppercase text-sm mb-4 border-b-2 border-blue-100 pb-2 flex items-center gap-2"><span>📜</span> Riwayat Pendapatan: {{ $selectedUserName }}</h3>
                            <div class="space-y-3">
                                @forelse($selectedUserHistory as $item)
                                    @php
                                        $isTask = $item->type === 'Task';
                                        $isPositive = $item->coins > 0;
                                        $icon = $isTask ? '🎯' : ($isPositive ? '🎁' : '⚡');
                                        $bgClass = $isTask ? 'bg-blue-50/50 hover:bg-blue-100 border-blue-100' : ($isPositive ? 'bg-green-50/50 hover:bg-green-100 border-green-100' : 'bg-red-50/50 hover:bg-red-100 border-red-100');
                                        $titleColor = $isTask ? 'text-gray-800' : ($isPositive ? 'text-green-800' : 'text-red-800');
                                        $coinColor = $isPositive ? 'text-yellow-600 border-gray-200' : 'text-red-600 border-red-200 bg-red-50';
                                    @endphp
                                    <div class="flex items-center justify-between p-3 rounded-xl border transition {{ $bgClass }}">
                                        <div class="flex-1 pr-4">
                                            <p class="font-bold {{ $titleColor }} text-sm leading-tight">{{ $icon }} {{ $item->title }}</p>
                                            <p class="text-[10px] text-gray-500 font-bold uppercase mt-1">
                                                {{ $isTask ? 'Gaji Tugas' : 'Penyesuaian Manual' }} • {{ \Carbon\Carbon::parse($item->date)->format('d M Y, H:i') }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 font-black {{ $coinColor }} bg-white px-2 py-1 rounded border text-xs">
                                            {{ $isPositive ? '+' : '' }}{{ $item->coins }} 🪙
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-center text-sm font-bold text-gray-400 italic">Belum ada riwayat pendapatan.</p>
                                @endforelse
                            </div>
                            <div class="mt-4">{{ $selectedUserHistory->links(data: ['scrollTo' => false]) }}</div>
                        </div>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-green-400 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#166534] flex items-center justify-between"><div><h3 class="text-white font-black uppercase text-sm opacity-90">Selesai</h3><p class="text-white font-black text-4xl mt-1 text-shadow-sm">{{ $myStats['completed'] }}</p></div><span class="text-5xl opacity-80">✅</span></div>
                    <div class="bg-blue-400 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#1d4ed8] flex items-center justify-between"><div><h3 class="text-white font-black uppercase text-sm opacity-90">Aktif</h3><p class="text-white font-black text-4xl mt-1 text-shadow-sm">{{ $myStats['in_progress'] + $myStats['submitted'] }}</p></div><span class="text-5xl opacity-80">⏳</span></div>
                    <div class="bg-yellow-400 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#b45309] flex items-center justify-between"><div><h3 class="text-yellow-900 font-black uppercase text-sm">Koin</h3><p class="text-white font-black text-4xl mt-1 text-shadow-sm">{{ $myStats['total_earned'] }}</p></div><span class="text-5xl opacity-80">💰</span></div>
                </div>
            @endif
        </div>

        @if($isSuperAdmin)
        <div class="mb-12">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-yellow-500 rounded-xl border-4 border-yellow-700 flex items-center justify-center text-2xl shadow-sm">🏆</div>
                <h2 class="text-2xl sm:text-3xl font-black text-gray-800 uppercase tracking-wide">Papan Koin</h2>
                <div class="h-1.5 flex-1 bg-gray-200 rounded-full ml-4"></div>
            </div>

            <!-- Desain Grid 2 Baris -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 mb-6">
                <!-- TOP EARNER -->
                <div class="bg-green-50 border-4 border-green-300 rounded-[2rem] p-4 sm:p-6 shadow-sm flex flex-col">
                    <h3 class="font-black text-green-800 uppercase tracking-widest text-xs mb-4 border-b-2 border-green-200 pb-2 flex items-center gap-2"><span>📈</span> Top Earner</h3>
                    <div class="space-y-3 flex-1">
                        @forelse($topPlayers->take(3) as $idx => $p)
                            <div class="bg-white border-2 border-green-200 p-3 sm:p-4 rounded-xl flex items-center justify-between shadow-sm gap-3">
                                <div class="flex items-center gap-3 flex-1">
                                    <span class="text-lg sm:text-2xl shrink-0">{{ $idx == 0 ? '🥇' : ($idx == 1 ? '🥈' : '🥉') }}</span>
                                    <span class="font-black text-gray-700 text-sm sm:text-base uppercase break-words leading-tight">{{ $p->name }}</span>
                                </div>
                                <div class="flex flex-col items-end shrink-0">
                                    <span class="text-[8px] sm:text-[9px] font-black text-green-500 uppercase leading-none mb-1">Pendapatan</span>
                                    <span class="font-black {{ $p->period_coins > 0 ? 'text-green-700 bg-green-100 border-green-300' : ($p->period_coins < 0 ? 'text-red-700 bg-red-100 border-red-300' : 'text-gray-700 bg-gray-100 border-gray-300') }} text-xs sm:text-sm px-2 py-1 rounded-lg border whitespace-nowrap">
                                        {{ $p->period_coins > 0 ? '+' : '' }}{{ $p->period_coins }} C
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs font-bold text-green-600 text-center italic mt-4">Belum ada pendapatan koin.</p>
                        @endforelse
                    </div>
                </div>

                <!-- NEEDS BOOST -->
                <div class="bg-red-50 border-4 border-red-300 rounded-[2rem] p-4 sm:p-6 shadow-sm flex flex-col">
                    <h3 class="font-black text-red-800 uppercase tracking-widest text-xs mb-4 border-b-2 border-red-200 pb-2 flex items-center gap-2"><span>📉</span> Perlu Semangat</h3>
                    <div class="space-y-3 flex-1">
                        @php
                            $topEarnerIds = $topPlayers->take(3)->pluck('id')->toArray();
                            $bottomPlayers = collect($topPlayers)->reject(function($p) use ($topEarnerIds) {
                                return in_array($p->id, $topEarnerIds);
                            })->sortBy('period_coins')->take(3)->values();
                        @endphp
                        @forelse($bottomPlayers as $idx => $p)
                            <div class="bg-white border-2 border-red-200 p-3 sm:p-4 rounded-xl flex items-center justify-between shadow-sm gap-3">
                                <div class="flex items-center gap-3 flex-1">
                                    <span class="text-lg sm:text-2xl shrink-0">⚠️</span>
                                    <span class="font-black text-gray-700 text-sm sm:text-base uppercase break-words leading-tight">{{ $p->name }}</span>
                                </div>
                                <div class="flex flex-col items-end shrink-0">
                                    <span class="text-[8px] sm:text-[9px] font-black text-red-400 uppercase leading-none mb-1">Pendapatan</span>
                                    <span class="font-black {{ $p->period_coins > 0 ? 'text-green-700 bg-green-100 border-green-300' : ($p->period_coins < 0 ? 'text-red-700 bg-red-100 border-red-300' : 'text-gray-700 bg-gray-100 border-gray-300') }} text-xs sm:text-sm px-2 py-1 rounded-lg border whitespace-nowrap">
                                        {{ $p->period_coins > 0 ? '+' : '' }}{{ $p->period_coins }} C
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="flex items-center justify-center h-full">
                                <p class="text-xs font-bold text-red-600 text-center italic">Semua staf sudah masuk nominasi Top Earner!</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- KARTU GRAFIK BAR KOIN -->
            <div class="bg-gray-50 border-4 border-gray-200 rounded-[2rem] p-4 sm:p-6 shadow-sm flex flex-col w-full h-[350px]">
                <h3 class="text-center font-black text-gray-600 uppercase tracking-widest text-xs mb-4 border-b-2 border-gray-200 pb-2">Perolehan Koin Keseluruhan</h3>
                <div class="relative w-full flex-1" wire:ignore>
                    <canvas id="coinChart"></canvas>
                </div>
            </div>
        </div>
        @endif

        <div>
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-pink-500 rounded-xl border-4 border-pink-700 flex items-center justify-center text-2xl shadow-sm">📱</div>
                <h2 class="text-2xl sm:text-3xl font-black text-gray-800 uppercase tracking-wide">Report Kampanye</h2>
                <div class="h-1.5 flex-1 bg-gray-200 rounded-full ml-4"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 mb-10">
                <!-- Kartu Digital -->
                <div class="bg-purple-100 border-4 border-purple-300 rounded-[2rem] p-4 sm:p-5 shadow-sm transform hover:scale-105 transition flex flex-col">
                    <div class="flex items-center gap-4 border-b-2 border-purple-200 pb-3 mb-3">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 bg-white rounded-full border-4 border-purple-400 flex items-center justify-center text-xl sm:text-2xl shadow-inner shrink-0">📱</div>
                        <div>
                            <h3 class="font-black text-purple-800 uppercase tracking-widest text-[10px] sm:text-xs">Sosmed & Web</h3>
                            <p class="font-black text-purple-600 text-2xl sm:text-3xl leading-none mt-1">{{ $stats['digital']['total'] }} <span class="text-[10px] sm:text-xs uppercase tracking-wide">Total Misi</span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center mt-auto">
                        <div class="bg-purple-50 rounded-lg py-1 border border-purple-200"><span class="block font-black text-sm sm:text-base text-purple-700">{{ $stats['digital']['available'] }}</span><span class="text-[8px] font-bold text-purple-500 uppercase">Available</span></div>
                        <div class="bg-purple-200 rounded-lg py-1 border border-purple-300"><span class="block font-black text-sm sm:text-base text-purple-800">{{ $stats['digital']['progress'] }}</span><span class="text-[8px] font-bold text-purple-600 uppercase">Proses</span></div>
                        <div class="bg-purple-500 rounded-lg py-1 border border-purple-600 text-white"><span class="block font-black text-sm sm:text-base">{{ $stats['digital']['completed'] }}</span><span class="text-[8px] font-bold uppercase">Selesai</span></div>
                    </div>
                </div>

                <!-- Kartu Email -->
                <div class="bg-yellow-100 border-4 border-yellow-300 rounded-[2rem] p-4 sm:p-5 shadow-sm transform hover:scale-105 transition flex flex-col">
                    <div class="flex items-center gap-4 border-b-2 border-yellow-200 pb-3 mb-3">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 bg-white rounded-full border-4 border-yellow-400 flex items-center justify-center text-xl sm:text-2xl shadow-inner shrink-0">📧</div>
                        <div>
                            <h3 class="font-black text-yellow-800 uppercase tracking-widest text-[10px] sm:text-xs">Email Marketing</h3>
                            <p class="font-black text-yellow-600 text-2xl sm:text-3xl leading-none mt-1">{{ $stats['email']['total'] }} <span class="text-[10px] sm:text-xs uppercase tracking-wide">Total Misi</span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center mb-2">
                        <div class="bg-yellow-50 rounded-lg py-1 border border-yellow-200"><span class="block font-black text-sm text-yellow-700">{{ $stats['email']['available'] }}</span><span class="text-[8px] font-bold text-yellow-600 uppercase">Avail</span></div>
                        <div class="bg-yellow-200 rounded-lg py-1 border border-yellow-400"><span class="block font-black text-sm text-yellow-800">{{ $stats['email']['progress'] }}</span><span class="text-[8px] font-bold text-yellow-700 uppercase">Proses</span></div>
                        <div class="bg-yellow-500 rounded-lg py-1 border border-yellow-600 text-yellow-900"><span class="block font-black text-sm">{{ $stats['email']['completed'] }}</span><span class="text-[8px] font-black uppercase">Selesai</span></div>
                    </div>
                    <div class="mt-auto bg-white rounded-lg p-1 text-center border-2 border-yellow-200 shadow-inner">
                        <span class="text-[9px] sm:text-[10px] font-black text-yellow-700 uppercase">Total Terkirim: {{ number_format($stats['email']['sent']) }} Emails</span>
                    </div>
                </div>

                <!-- Kartu Internal -->
                <div class="bg-teal-100 border-4 border-teal-300 rounded-[2rem] p-4 sm:p-5 shadow-sm transform hover:scale-105 transition flex flex-col">
                    <div class="flex items-center gap-4 border-b-2 border-teal-200 pb-3 mb-3">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 bg-white rounded-full border-4 border-teal-400 flex items-center justify-center text-xl sm:text-2xl shadow-inner shrink-0">🎨</div>
                        <div>
                            <h3 class="font-black text-teal-800 uppercase tracking-widest text-[10px] sm:text-xs">Desain Internal</h3>
                            <p class="font-black text-teal-600 text-2xl sm:text-3xl leading-none mt-1">{{ $stats['internal']['total'] }} <span class="text-[10px] sm:text-xs uppercase tracking-wide">Total Misi</span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center mt-auto">
                        <div class="bg-teal-50 rounded-lg py-1 border border-teal-200"><span class="block font-black text-sm sm:text-base text-teal-700">{{ $stats['internal']['available'] }}</span><span class="text-[8px] font-bold text-teal-500 uppercase">Available</span></div>
                        <div class="bg-teal-200 rounded-lg py-1 border border-teal-300"><span class="block font-black text-sm sm:text-base text-teal-800">{{ $stats['internal']['progress'] }}</span><span class="text-[8px] font-bold text-teal-600 uppercase">Proses</span></div>
                        <div class="bg-teal-500 rounded-lg py-1 border border-teal-600 text-white"><span class="block font-black text-sm sm:text-base">{{ $stats['internal']['completed'] }}</span><span class="text-[8px] font-bold uppercase">Selesai</span></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
                <div class="bg-gray-50 border-4 border-gray-200 rounded-3xl p-6 shadow-sm">
                    <h3 class="text-center font-black text-gray-600 uppercase mb-4 border-b-2 border-gray-200 pb-2 tracking-widest">Distribusi Sosmed</h3>
                    <div class="relative w-full h-[250px]" wire:ignore><canvas id="contentCountChart"></canvas></div>
                </div>
                <div class="bg-gray-50 border-4 border-gray-200 rounded-3xl p-6 shadow-sm">
                    <h3 class="text-center font-black text-gray-600 uppercase mb-4 border-b-2 border-gray-200 pb-2 tracking-widest">Rata-Rata ER (%)</h3>
                    <div class="relative w-full h-[250px]" wire:ignore><canvas id="erChart"></canvas></div>
                </div>
            </div>

            <div class="bg-white border-4 border-blue-200 rounded-3xl overflow-hidden shadow-[0_10px_0_#bfdbfe]">
                <div class="bg-blue-100 p-4 sm:p-5 border-b-4 border-blue-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                    <h3 class="font-black text-blue-900 uppercase tracking-wide">Analisis Detail (Data Input)</h3>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <span class="text-xs font-bold text-blue-800 uppercase whitespace-nowrap">Filter Tabel:</span>
                        <select wire:model.live="filterPlatform" class="w-full sm:w-auto bg-white border-2 border-blue-300 rounded-lg px-3 py-1.5 font-bold text-blue-900 text-xs focus:outline-none focus:border-blue-500 shadow-sm cursor-pointer">
                            <option value="All">Tampilkan Semua</option>
                            <option value="Email">Email Only</option>
                            @foreach($socialPlatforms as $p) <option value="{{ $p }}">{{ $p }}</option> @endforeach
                        </select>
                    </div>
                </div>

                <div class="overflow-hidden w-full">
                    <table class="w-full table-fixed text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b-4 border-gray-200">
                                <th class="w-1/3 sm:w-[30%] p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs">Misi / Konten</th>
                                <th class="w-1/4 sm:w-[15%] p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs text-center border-l-2 border-gray-200">Total ER Avg</th>
                                @if($isSuperAdmin) <th class="w-auto p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs border-l-2 border-gray-200">Input Data Per-Platform (Admin Only)</th> @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paginatedTasksForMetrics as $task)
                                <tr class="border-b-2 border-gray-100 hover:bg-blue-50/50 transition">
                                    <td class="p-4 align-top">
                                        <p class="font-black text-gray-800 text-sm sm:text-base leading-tight">{{ $task->title }}</p>
                                        <p class="text-[10px] font-bold text-gray-400 mt-1 uppercase">PIC: {{ $task->assignee?->name ?? 'Mantan Player' }}</p>
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @foreach($task->parsed_platforms as $p)
                                                @if(in_array($p, $socialPlatforms) || $p === 'Email')
                                                    <span class="text-[9px] font-black bg-purple-100 text-purple-700 px-2 py-0.5 rounded border border-purple-200 uppercase">{{ $p }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                    
                                    <td class="p-4 align-top text-center border-l-2 border-gray-100">
                                        <div class="bg-{{ $task->calculated_er > 3 ? 'green' : 'gray' }}-100 text-{{ $task->calculated_er > 3 ? 'green' : 'gray' }}-800 border-2 border-{{ $task->calculated_er > 3 ? 'green' : 'gray' }}-300 font-black text-sm px-3 py-1.5 rounded-xl shadow-inner inline-block mt-2">
                                            {{ count(array_intersect($task->parsed_platforms, $socialPlatforms)) > 0 ? $task->calculated_er . '%' : '-' }}
                                        </div>
                                    </td>
                                    
                                    @if($isSuperAdmin)
                                        <td class="p-4 bg-gray-50/50 border-l-2 border-gray-100 align-top">
                                            <div class="flex flex-col gap-3">
                                                @foreach($task->parsed_platforms as $plat)
                                                    @if(in_array($plat, $socialPlatforms))
                                                        <div class="bg-white p-3 rounded-2xl border-2 border-gray-200 shadow-sm flex flex-col xl:flex-row xl:items-center gap-3 justify-between hover:border-blue-300 transition-colors">
                                                            
                                                            <div class="flex items-center gap-2 shrink-0">
                                                                <span class="text-xl">{{ $plat == 'Instagram' ? '📸' : ($plat == 'TikTok' ? '🎵' : '🌐') }}</span>
                                                                <div class="flex flex-col">
                                                                    <span class="font-black text-gray-700 uppercase text-[10px]">{{ $plat }}</span>
                                                                    <span class="font-black text-[9px] text-green-700 bg-green-100 px-1.5 py-0.5 rounded-md border border-green-300 mt-0.5 w-max">ER: {{ $task->platform_ers[$plat] ?? 0 }}%</span>
                                                                </div>
                                                            </div>

                                                            <div class="flex flex-row flex-wrap items-center gap-2 md:gap-4 w-full xl:w-auto xl:justify-end">
                                                                <div class="flex flex-col items-center flex-1 min-w-[60px]"><label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">👁️ Views</label><input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.views" class="w-full bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1 text-xs sm:text-sm font-black text-gray-700 text-center focus:border-blue-500 outline-none transition"></div>
                                                                <div class="flex flex-col items-center flex-1 min-w-[60px]"><label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">❤️ Likes</label><input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.likes" class="w-full bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1 text-xs sm:text-sm font-black text-gray-700 text-center focus:border-blue-500 outline-none transition"></div>
                                                                <div class="flex flex-col items-center flex-1 min-w-[60px]"><label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">💬 Komen</label><input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.comments" class="w-full bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1 text-xs sm:text-sm font-black text-gray-700 text-center focus:border-blue-500 outline-none transition"></div>
                                                            </div>
                                                        </div>
                                                    @elseif($plat === 'Email')
                                                        <div class="bg-yellow-50 p-3 rounded-2xl border-2 border-yellow-200 shadow-sm flex flex-col md:flex-row md:items-center gap-3 justify-between hover:border-yellow-400 transition-colors">
                                                            <div class="flex items-center gap-2 shrink-0"><span class="text-xl">📧</span><span class="font-black text-yellow-800 uppercase text-[10px]">EMAIL</span></div>
                                                            <div class="flex flex-col items-center w-full md:w-auto"><label class="text-[8px] font-bold text-yellow-700 uppercase mb-0.5">Terkirim (Sent)</label><input type="number" wire:model="metrics.{{ $task->id }}.Email.sent" class="w-full md:w-24 bg-white border-2 border-yellow-400 rounded-lg px-2 py-1 text-xs sm:text-sm font-black text-gray-700 text-center focus:border-yellow-600 outline-none transition"></div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                                
                                                <button wire:click="saveMetrics({{ $task->id }})" class="mt-2 self-end bg-blue-500 border-b-4 border-blue-700 text-white px-4 py-2 rounded-xl font-black uppercase text-[10px] hover:bg-blue-400 active:translate-y-1 active:border-b-0 transition flex items-center gap-2 shrink-0 cursor-pointer">
                                                    <span>💾 SIMPAN METRIK</span><span wire:loading wire:target="saveMetrics({{ $task->id }})">⏳</span>
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="3" class="p-10 text-center font-bold text-gray-400 text-sm">Belum ada data untuk kriteria tersebut.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($paginatedTasksForMetrics->hasPages()) 
                    <div class="p-4 border-t-4 border-gray-200 bg-gray-50">
                        {{ $paginatedTasksForMetrics->links(data: ['scrollTo' => false]) }}
                    </div> 
                @endif
            </div>
        </div>

        <!-- BAGIAN BARU: STRATEGIC AI INSIGHTS -->
        @if($isSuperAdmin)
        <div class="mt-12 bg-indigo-950 border-8 border-indigo-900 rounded-[2.5rem] p-6 sm:p-10 shadow-[0_15px_30px_rgba(0,0,0,0.4)] relative overflow-hidden text-white">
            <!-- Background Decoration -->
            <div class="absolute top-0 right-0 w-64 h-64 bg-purple-600 rounded-full mix-blend-multiply filter blur-3xl opacity-30 pointer-events-none"></div>
            <div class="absolute bottom-0 left-0 w-64 h-64 bg-blue-600 rounded-full mix-blend-multiply filter blur-3xl opacity-30 pointer-events-none"></div>

            <div class="relative z-10">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b-2 border-indigo-800 pb-6 mb-6">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 bg-indigo-800 rounded-2xl border-4 border-indigo-600 flex items-center justify-center text-2xl shadow-inner shrink-0">🤖</div>
                        <div>
                            <h2 class="text-2xl font-black text-indigo-100 uppercase tracking-wide flex items-center gap-2">
                                Strategic AI Insights <span class="bg-indigo-600 text-[10px] px-2 py-0.5 rounded-full border border-indigo-400">Powered by Gemini</span>
                            </h2>
                            <p class="text-indigo-300 font-bold text-xs mt-1">Hasilkan analisis masalah dan solusi strategis secara instan berdasarkan data saat ini.</p>
                        </div>
                    </div>
                    
                    <button wire:click="generateAIInsight" class="w-full sm:w-auto bg-gradient-to-r from-purple-500 to-indigo-500 border-b-4 border-indigo-700 text-white px-6 py-3 rounded-2xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 hover:from-purple-400 hover:to-indigo-400 transition shadow-[0_5px_15px_rgba(79,70,229,0.4)] flex justify-center items-center gap-2 cursor-pointer shrink-0">
                        <span wire:loading.remove wire:target="generateAIInsight">✨ GENERATE AI INSIGHT</span>
                        <span wire:loading wire:target="generateAIInsight">🧠 MENGANALISIS... ⏳</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Textarea Issue -->
                    <div class="flex flex-col">
                        <label class="font-black text-indigo-200 uppercase text-xs tracking-widest mb-3 flex items-center gap-2"><span class="text-lg">⚠️</span> Identifikasi Masalah (Issues)</label>
                        <textarea wire:model="aiIssue" rows="6" class="w-full bg-indigo-900/50 border-4 border-indigo-700 rounded-2xl p-4 font-bold text-indigo-50 focus:outline-none focus:border-purple-400 transition leading-relaxed shadow-inner placeholder-indigo-700" placeholder="AI akan menuliskan identifikasi masalah dan tren di sini... Bisa diedit secara manual."></textarea>
                    </div>

                    <!-- Textarea Solution -->
                    <div class="flex flex-col">
                        <label class="font-black text-indigo-200 uppercase text-xs tracking-widest mb-3 flex items-center gap-2"><span class="text-lg">💡</span> Solusi Strategis (Solutions)</label>
                        <textarea wire:model="aiSolution" rows="6" class="w-full bg-indigo-900/50 border-4 border-indigo-700 rounded-2xl p-4 font-bold text-indigo-50 focus:outline-none focus:border-green-400 transition leading-relaxed shadow-inner placeholder-indigo-700" placeholder="AI akan menuliskan strategi taktis dan solusi di sini... Bisa diedit secara manual."></textarea>
                    </div>
                </div>
                <p class="text-center text-indigo-400 font-bold text-[10px] uppercase mt-6 tracking-widest">Catatan yang ada di atas akan otomatis disematkan di halaman terakhir PDF Export.</p>
            </div>
        </div>
        @endif

    </div>

    <!-- SCRIPT ALPINE & CHART.JS -->
    <script type="application/json" id="chartLabelsData">{!! json_encode($chartLabels) !!}</script>
    <script type="application/json" id="chartCountsData">{!! json_encode($chartContentCount) !!}</script>
    <script type="application/json" id="chartErsData">{!! json_encode($chartER) !!}</script>
    
    <!-- DATA AMAN UNTUK CHART KOIN -->
    @if($isSuperAdmin)
        <script type="application/json" id="coinLabelsData">{!! json_encode($topPlayers->pluck('name')) !!}</script>
        <script type="application/json" id="coinValuesData">{!! json_encode($topPlayers->pluck('period_coins')) !!}</script>
    @endif

    <div x-data="{
        countChart: null, erChart: null, coinChart: null,
        init() { 
            this.renderCharts(); 
            Livewire.hook('commit', ({ component, succeed }) => { 
                succeed(() => { setTimeout(() => { this.renderCharts(); }, 150); }) 
            }) 
        },
        renderCharts() {
            if(this.countChart) this.countChart.destroy(); 
            if(this.erChart) this.erChart.destroy();
            if(this.coinChart) this.coinChart.destroy();
            
            const labels = JSON.parse(document.getElementById('chartLabelsData').textContent);
            const counts = JSON.parse(document.getElementById('chartCountsData').textContent);
            const ers = JSON.parse(document.getElementById('chartErsData').textContent);
            
            const ctx1 = document.getElementById('contentCountChart');
            if(ctx1 && labels.length !== 0) { 
                this.countChart = new Chart(ctx1, { 
                    type: 'doughnut', 
                    data: { labels: labels, datasets: [{ data: counts, backgroundColor: ['#3b82f6', '#ec4899', '#ef4444', '#f59e0b', '#000000', '#0ea5e9'], borderWidth: 4, hoverOffset: 6 }] }, 
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: {font: {family: 'Nunito', weight: 'bold', size: 11}, padding: 20} } }, cutout: '65%' } 
                }); 
            }
            
            const ctx2 = document.getElementById('erChart');
            if(ctx2 && labels.length !== 0) { 
                this.erChart = new Chart(ctx2, { 
                    type: 'bar', 
                    data: { labels: labels, datasets: [{ label: 'Avg ER (%)', data: ers, backgroundColor: '#8b5cf6', borderColor: '#6d28d9', borderWidth: 2, borderRadius: 6, barPercentage: 0.6 }] }, 
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#e5e7eb', borderDash: [5, 5] }, ticks: { font: { family: 'Nunito', weight: 'bold' } } }, x: { grid: { display: false }, ticks: { font: { family: 'Nunito', weight: 'bold' } } } } } 
                }); 
            }

            @if($isSuperAdmin)
                const ctx3 = document.getElementById('coinChart');
                const cL = document.getElementById('coinLabelsData');
                const cV = document.getElementById('coinValuesData');
                
                if(ctx3 && cL && cV) {
                    const coinLabels = JSON.parse(cL.textContent);
                    const coinData = JSON.parse(cV.textContent);
                    
                    if(coinLabels.length > 0) { 
                        this.coinChart = new Chart(ctx3, { 
                            type: 'bar', 
                            data: { labels: coinLabels, datasets: [{ label: 'Total Pendapatan', data: coinData, backgroundColor: '#eab308', borderColor: '#ca8a04', borderWidth: 2, borderRadius: 6, barPercentage: 0.6 }] }, 
                            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { grid: { color: '#e5e7eb', borderDash: [5, 5] }, ticks: { font: { family: 'Nunito', weight: 'bold' } } }, x: { grid: { display: false }, ticks: { font: { family: 'Nunito', weight: 'bold' } } } } } 
                        }); 
                    }
                }
            @endif
        }
    }"></div>
</div>