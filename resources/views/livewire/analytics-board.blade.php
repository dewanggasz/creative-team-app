<div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- TOAST NOTIFICATION -->
    <div x-data="{ show: false, message: '' }" 
         @metrik-tersimpan.window="show = true; message = 'Metrik ' + $event.detail.judul + ' tersimpan! 💾'; setTimeout(() => show = false, 3000)"
         x-cloak x-show="show" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform translate-x-8" x-transition:enter-end="opacity-100 transform translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 transform translate-x-0" x-transition:leave-end="opacity-0 transform translate-x-8"
         class="fixed top-24 right-4 sm:right-8 z-[100] bg-green-400 border-4 border-green-600 text-white font-black px-4 sm:px-6 py-3 sm:py-4 rounded-2xl shadow-[0_8px_0_#166534] flex items-center gap-3">
        <span class="text-2xl animate-bounce">✨</span><span x-text="message" class="text-xs sm:text-sm uppercase tracking-wide text-shadow-sm"></span>
    </div>

    <!-- Judul Halaman -->
    <div class="mb-6 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-blue-600 border-4 border-blue-800 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#1e3a8a] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #1e3a8a;">
                Analytics & Reports
            </h1>
        </div>
    </div>

    <!-- Filter Waktu Utama -->
    <div class="max-w-6xl mx-auto mb-8 flex justify-center relative z-10 px-2 sm:px-0">
        <div class="bg-white/90 backdrop-blur-sm border-4 border-blue-200 rounded-2xl p-3 shadow-sm flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
            <label class="font-black text-blue-900 uppercase text-sm flex items-center gap-2"><span class="text-lg">⏳</span> Filter Waktu:</label>
            <select wire:model.live="filterPeriod" class="w-full sm:w-auto bg-blue-50 border-2 border-blue-300 rounded-xl px-4 py-2 font-black text-blue-800 focus:outline-none focus:border-blue-500 transition cursor-pointer text-xs sm:text-sm uppercase shadow-inner">
                <option value="this_week">Minggu Ini</option><option value="this_month">Bulan Ini</option><option value="all_time">Sepanjang Waktu</option><option value="custom">Pilih Tanggal Bebas</option>
            </select>
            @if($filterPeriod === 'custom')
                <div class="flex items-center gap-2 mt-2 sm:mt-0 bg-yellow-50 p-1.5 rounded-xl border-2 border-yellow-200 w-full sm:w-auto justify-center">
                    <input type="date" wire:model.live="startDate" class="w-full sm:w-auto bg-white border-2 border-yellow-300 rounded-lg px-2 py-1 font-bold text-gray-700 text-xs focus:outline-none focus:border-yellow-500">
                    <span class="font-black text-yellow-600">-</span>
                    <input type="date" wire:model.live="endDate" class="w-full sm:w-auto bg-white border-2 border-yellow-300 rounded-lg px-2 py-1 font-bold text-gray-700 text-xs focus:outline-none focus:border-yellow-500">
                </div>
            @endif
        </div>
    </div>

    <!-- Kontainer Utama -->
    <div class="max-w-7xl mx-auto bg-white/95 backdrop-blur-xl border-4 sm:border-8 border-white/40 rounded-[2rem] sm:rounded-[3.5rem] p-3 sm:p-8 lg:p-12 shadow-[0_10px_30px_rgba(0,0,0,0.1)] mb-20 relative z-10">
        
        <!-- BAGIAN 1: REPORT TASK (Kinerja Kru) -->
        <div class="mb-12">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-yellow-400 rounded-xl border-4 border-yellow-600 flex items-center justify-center text-xl sm:text-2xl shadow-sm">🎯</div>
                <h2 class="text-xl sm:text-3xl font-black text-gray-800 uppercase tracking-wide">Report Task</h2>
                <div class="h-1.5 flex-1 bg-gray-200 rounded-full ml-2 sm:ml-4"></div>
            </div>

            @if($isSuperAdmin)
                <div class="bg-gray-50 border-4 border-gray-200 rounded-2xl sm:rounded-3xl p-3 sm:p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                        @forelse($topPlayers as $index => $player)
                            @php
                                $medal = ''; $bgClass = 'bg-white border-gray-200 hover:bg-gray-50';
                                if($index === 0) { $medal = '🥇'; $bgClass = 'bg-yellow-100 border-yellow-400 hover:bg-yellow-200 shadow-[0_4px_0_#ca8a04]'; }
                                elseif($index === 1) { $medal = '🥈'; $bgClass = 'bg-gray-200 border-gray-400 hover:bg-gray-300 shadow-[0_4px_0_#9ca3af]'; }
                                elseif($index === 2) { $medal = '🥉'; $bgClass = 'bg-orange-100 border-orange-400 hover:bg-orange-200 shadow-[0_4px_0_#ea580c]'; }
                                $isSelected = $selectedUserId === $player->id;
                                $borderClass = $isSelected ? 'ring-4 ring-blue-500 transform scale-105' : 'transform transition hover:-translate-y-1';
                            @endphp
                            
                            <div wire:click="selectUser({{ $player->id }})" class="flex items-center justify-between p-3 sm:p-4 rounded-xl sm:rounded-2xl border-4 {{ $bgClass }} {{ $borderClass }} cursor-pointer transition-all duration-200">
                                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 mr-2">
                                    <div class="w-6 h-6 sm:w-8 sm:h-8 rounded-full flex items-center justify-center font-black text-sm sm:text-lg shrink-0">{{ $medal ?: '#'.($index + 1) }}</div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-black text-gray-800 text-xs sm:text-base uppercase truncate">{{ $player->name }}</p>
                                        <p class="text-[9px] sm:text-xs font-bold text-gray-500 uppercase mt-0.5 truncate">Selesai: {{ $player->completed_tasks }}</p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 bg-white px-2 sm:px-3 py-1 sm:py-1.5 rounded-lg sm:rounded-xl border-2 border-gray-200 shadow-inner">
                                    <span class="font-black text-yellow-600 text-[10px] sm:text-sm whitespace-nowrap">🪙 {{ $player->period_coins ?? 0 }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-center font-bold text-gray-400 text-sm py-4 col-span-full">Belum ada tugas selesai.</p>
                        @endforelse
                    </div>

                    @if($selectedUserTasks)
                        <div class="mt-6 bg-white border-4 border-blue-200 rounded-xl sm:rounded-2xl p-4 sm:p-5 shadow-inner transition-all duration-300 relative">
                            <button wire:click="selectUser(null)" class="absolute top-2 sm:top-3 right-2 sm:right-3 text-gray-400 hover:text-red-500 transition"><svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                            <h3 class="font-black text-blue-900 uppercase text-xs sm:text-sm mb-4 border-b-2 border-blue-100 pb-2 pr-6 truncate">Riwayat: {{ $selectedUserName }}</h3>
                            <div class="space-y-2 sm:space-y-3">
                                @forelse($selectedUserTasks as $task)
                                    <div class="flex items-center justify-between bg-blue-50/50 p-2 sm:p-3 rounded-lg sm:rounded-xl border border-blue-100 hover:bg-blue-100 transition">
                                        <div class="flex-1 pr-2 sm:pr-4 overflow-hidden">
                                            <p class="font-bold text-gray-800 text-[11px] sm:text-sm leading-tight truncate">{{ $task->title }}</p>
                                            <p class="text-[9px] sm:text-[10px] text-gray-500 font-bold uppercase mt-1">Selesai: {{ $task->updated_at->format('d M Y') }}</p>
                                        </div>
                                        <span class="shrink-0 font-black text-yellow-600 bg-white px-2 py-0.5 sm:py-1 rounded border border-gray-200 text-[10px] sm:text-xs shadow-sm">+{{ $task->reward_coins }} 🪙</span>
                                    </div>
                                @empty
                                    <p class="text-center text-xs sm:text-sm font-bold text-gray-400 italic">Tidak ada tugas.</p>
                                @endforelse
                            </div>
                            <div class="mt-4">{{ $selectedUserTasks->links(data: ['scrollTo' => false]) }}</div>
                        </div>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                    <div class="bg-green-400 border-4 border-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-[0_6px_0_#166534] sm:shadow-[0_8px_0_#166534] flex items-center justify-between"><div><h3 class="text-white font-black uppercase text-[10px] sm:text-sm opacity-90">Selesai</h3><p class="text-white font-black text-2xl sm:text-4xl mt-1 text-shadow-sm">{{ $myStats['completed'] }}</p></div><span class="text-4xl sm:text-5xl opacity-80">✅</span></div>
                    <div class="bg-blue-400 border-4 border-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-[0_6px_0_#1d4ed8] sm:shadow-[0_8px_0_#1d4ed8] flex items-center justify-between"><div><h3 class="text-white font-black uppercase text-[10px] sm:text-sm opacity-90">Aktif</h3><p class="text-white font-black text-2xl sm:text-4xl mt-1 text-shadow-sm">{{ $myStats['in_progress'] + $myStats['submitted'] }}</p></div><span class="text-4xl sm:text-5xl opacity-80">⏳</span></div>
                    <div class="bg-yellow-400 border-4 border-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-[0_6px_0_#b45309] sm:shadow-[0_8px_0_#b45309] flex items-center justify-between"><div><h3 class="text-yellow-900 font-black uppercase text-[10px] sm:text-sm">Koin</h3><p class="text-white font-black text-2xl sm:text-4xl mt-1 text-shadow-sm">{{ $myStats['total_earned'] }}</p></div><span class="text-4xl sm:text-5xl opacity-80">💰</span></div>
                </div>
            @endhasrole
        </div>

        <!-- BAGIAN 2: REPORT KAMPANYE (DEPARTEMEN) -->
        <div>
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 sm:w-12 sm:h-12 bg-pink-500 rounded-xl border-4 border-pink-700 flex items-center justify-center text-xl sm:text-2xl shadow-sm">📱</div>
                <h2 class="text-xl sm:text-3xl font-black text-gray-800 uppercase tracking-wide">Report Kampanye</h2>
                <div class="h-1.5 flex-1 bg-gray-200 rounded-full ml-2 sm:ml-4"></div>
            </div>

            <!-- KATEGORI KARTU 3 PILAR DEPARTEMEN -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 mb-10">
                
                <!-- Kartu Kiri: Sosmed & Digital -->
                <div class="bg-purple-100 border-4 border-purple-300 rounded-2xl sm:rounded-[2rem] p-4 sm:p-5 shadow-sm transform sm:hover:scale-105 transition flex flex-col">
                    <div class="flex items-center gap-3 sm:gap-4 border-b-2 border-purple-200 pb-3 mb-3">
                        <div class="w-10 h-10 sm:w-14 sm:h-14 bg-white rounded-full border-4 border-purple-400 flex items-center justify-center text-lg sm:text-2xl shadow-inner shrink-0">📱</div>
                        <div>
                            <h3 class="font-black text-purple-800 uppercase tracking-widest text-[9px] sm:text-xs">Sosmed & Web</h3>
                            <p class="font-black text-purple-600 text-xl sm:text-3xl leading-none mt-1">{{ $stats['digital']['total'] }} <span class="text-[8px] sm:text-xs uppercase tracking-wide">Misi</span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 sm:gap-2 text-center mt-auto">
                        <div class="bg-purple-50 rounded-lg py-1 border border-purple-200">
                            <span class="block font-black text-xs sm:text-base text-purple-700">{{ $stats['digital']['available'] }}</span>
                            <span class="text-[7px] sm:text-[8px] font-bold text-purple-500 uppercase">Available</span>
                        </div>
                        <div class="bg-purple-200 rounded-lg py-1 border border-purple-300">
                            <span class="block font-black text-xs sm:text-base text-purple-800">{{ $stats['digital']['progress'] }}</span>
                            <span class="text-[7px] sm:text-[8px] font-bold text-purple-600 uppercase">Proses</span>
                        </div>
                        <div class="bg-purple-500 rounded-lg py-1 border border-purple-600 text-white">
                            <span class="block font-black text-xs sm:text-base">{{ $stats['digital']['completed'] }}</span>
                            <span class="text-[7px] sm:text-[8px] font-bold uppercase">Selesai</span>
                        </div>
                    </div>
                </div>

                <!-- Kartu Tengah: Email Marketing -->
                <div class="bg-yellow-100 border-4 border-yellow-300 rounded-2xl sm:rounded-[2rem] p-4 sm:p-5 shadow-sm transform sm:hover:scale-105 transition flex flex-col">
                    <div class="flex items-center gap-3 sm:gap-4 border-b-2 border-yellow-200 pb-3 mb-3">
                        <div class="w-10 h-10 sm:w-14 sm:h-14 bg-white rounded-full border-4 border-yellow-400 flex items-center justify-center text-lg sm:text-2xl shadow-inner shrink-0">📧</div>
                        <div>
                            <h3 class="font-black text-yellow-800 uppercase tracking-widest text-[9px] sm:text-xs">Email Marketing</h3>
                            <p class="font-black text-yellow-600 text-xl sm:text-3xl leading-none mt-1">{{ $stats['email']['total'] }} <span class="text-[8px] sm:text-xs uppercase tracking-wide">Misi</span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 sm:gap-2 text-center mb-2 mt-auto">
                        <div class="bg-yellow-50 rounded-lg py-1 border border-yellow-200"><span class="block font-black text-xs sm:text-base text-yellow-700">{{ $stats['email']['available'] }}</span><span class="text-[7px] sm:text-[8px] font-bold text-yellow-600 uppercase">Avail</span></div>
                        <div class="bg-yellow-200 rounded-lg py-1 border border-yellow-400"><span class="block font-black text-xs sm:text-base text-yellow-800">{{ $stats['email']['progress'] }}</span><span class="text-[7px] sm:text-[8px] font-bold text-yellow-700 uppercase">Proses</span></div>
                        <div class="bg-yellow-500 rounded-lg py-1 border border-yellow-600 text-yellow-900"><span class="block font-black text-xs sm:text-base">{{ $stats['email']['completed'] }}</span><span class="text-[7px] sm:text-[8px] font-black uppercase">Selesai</span></div>
                    </div>
                    <div class="bg-white rounded-lg p-1 sm:p-1.5 text-center border-2 border-yellow-200 shadow-inner">
                        <span class="text-[8px] sm:text-[10px] font-black text-yellow-700 uppercase truncate block">Total Terkirim: {{ number_format($stats['email']['sent']) }}</span>
                    </div>
                </div>

                <!-- Kartu Kanan: Internal & Print -->
                <div class="bg-teal-100 border-4 border-teal-300 rounded-2xl sm:rounded-[2rem] p-4 sm:p-5 shadow-sm transform sm:hover:scale-105 transition flex flex-col">
                    <div class="flex items-center gap-3 sm:gap-4 border-b-2 border-teal-200 pb-3 mb-3">
                        <div class="w-10 h-10 sm:w-14 sm:h-14 bg-white rounded-full border-4 border-teal-400 flex items-center justify-center text-lg sm:text-2xl shadow-inner shrink-0">🎨</div>
                        <div>
                            <h3 class="font-black text-teal-800 uppercase tracking-widest text-[9px] sm:text-xs">Desain Internal</h3>
                            <p class="font-black text-teal-600 text-xl sm:text-3xl leading-none mt-1">{{ $stats['internal']['total'] }} <span class="text-[8px] sm:text-xs uppercase tracking-wide">Misi</span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 sm:gap-2 text-center mt-auto">
                        <div class="bg-teal-50 rounded-lg py-1 border border-teal-200">
                            <span class="block font-black text-xs sm:text-base text-teal-700">{{ $stats['internal']['available'] }}</span>
                            <span class="text-[7px] sm:text-[8px] font-bold text-teal-500 uppercase">Avail</span>
                        </div>
                        <div class="bg-teal-200 rounded-lg py-1 border border-teal-300">
                            <span class="block font-black text-xs sm:text-base text-teal-800">{{ $stats['internal']['progress'] }}</span>
                            <span class="text-[7px] sm:text-[8px] font-bold text-teal-600 uppercase">Proses</span>
                        </div>
                        <div class="bg-teal-500 rounded-lg py-1 border border-teal-600 text-white">
                            <span class="block font-black text-xs sm:text-base">{{ $stats['internal']['completed'] }}</span>
                            <span class="text-[7px] sm:text-[8px] font-bold uppercase">Selesai</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- BAGIAN 3: CHARTS -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sm:gap-8 mb-10">
                <div class="bg-gray-50 border-4 border-gray-200 rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-sm">
                    <h3 class="text-center font-black text-gray-600 uppercase text-[10px] sm:text-xs mb-4 border-b-2 border-gray-200 pb-2 tracking-widest">Distribusi Sosmed</h3>
                    <div class="relative w-full h-[200px] sm:h-[250px]" wire:ignore><canvas id="contentCountChart"></canvas></div>
                </div>
                <div class="bg-gray-50 border-4 border-gray-200 rounded-2xl sm:rounded-3xl p-4 sm:p-6 shadow-sm">
                    <h3 class="text-center font-black text-gray-600 uppercase text-[10px] sm:text-xs mb-4 border-b-2 border-gray-200 pb-2 tracking-widest">Rata-Rata ER (%)</h3>
                    <div class="relative w-full h-[200px] sm:h-[250px]" wire:ignore><canvas id="erChart"></canvas></div>
                </div>
            </div>

            <!-- BAGIAN 4: ANALISIS DETAIL (TABEL RESPONSIF JADI KARTU DI HP) -->
            <div class="bg-white border-4 border-blue-200 rounded-2xl sm:rounded-3xl overflow-hidden shadow-[0_6px_0_#bfdbfe] sm:shadow-[0_10px_0_#bfdbfe]">
                <div class="bg-blue-100 p-3 sm:p-5 border-b-4 border-blue-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                    <h3 class="font-black text-blue-900 uppercase tracking-wide text-xs sm:text-base">Analisis Detail (Data Input)</h3>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-2 w-full sm:w-auto">
                        <span class="text-[10px] sm:text-xs font-bold text-blue-800 uppercase whitespace-nowrap hidden sm:block">Filter:</span>
                        <select wire:model.live="filterPlatform" class="w-full sm:w-auto bg-white border-2 border-blue-300 rounded-lg px-2 sm:px-3 py-1.5 font-bold text-blue-900 text-[10px] sm:text-xs focus:outline-none focus:border-blue-500 shadow-sm cursor-pointer">
                            <option value="All">Semua Platform</option>
                            <option value="Email">Email Only</option>
                            @foreach($socialPlatforms as $p) <option value="{{ $p }}">{{ $p }}</option> @endforeach
                        </select>
                    </div>
                </div>

                <!-- TABEL RESPONSIF (BERUBAH JADI KARTU DI LAYAR HP) -->
                <div class="bg-gray-100 sm:bg-white w-full p-2 sm:p-0">
                    <table class="w-full sm:table-fixed text-left border-collapse block sm:table">
                        <thead class="hidden sm:table-header-group">
                            <tr class="bg-gray-50 border-b-4 border-gray-200">
                                <th class="w-1/3 sm:w-[30%] p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs">Misi / Konten</th>
                                <th class="w-1/4 sm:w-[15%] p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs text-center border-l-2 border-gray-200">Total ER Avg</th>
                                @if($isSuperAdmin) <th class="w-auto p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs border-l-2 border-gray-200">Input Data Per-Platform (Admin)</th> @endif
                            </tr>
                        </thead>
                        <tbody class="block sm:table-row-group">
                            @forelse($paginatedTasksForMetrics as $task)
                                <!-- Di layar HP, <tr> menjadi kotak terpisah -->
                                <tr class="block sm:table-row bg-white sm:bg-transparent border-4 sm:border-b-2 sm:border-x-0 border-gray-200 sm:border-gray-100 rounded-2xl sm:rounded-none mb-4 sm:mb-0 hover:bg-blue-50/50 transition shadow-sm sm:shadow-none" wire:key="row-{{ $task->id }}">
                                    
                                    <!-- Sel 1: Detail Misi -->
                                    <td class="block sm:table-cell p-4 align-top border-b-2 sm:border-b-0 border-gray-100">
                                        <span class="sm:hidden block text-[9px] font-black text-blue-500 uppercase tracking-widest mb-2 border-b border-blue-100 pb-1">Detail Misi</span>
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
                                    
                                    <!-- Sel 2: Rata-rata ER -->
                                    <td class="block sm:table-cell p-4 align-top sm:text-center border-b-2 sm:border-b-0 border-gray-100 sm:border-l-2">
                                        <span class="sm:hidden inline-block text-[9px] font-black text-blue-500 uppercase tracking-widest mr-2">Rata-Rata ER:</span>
                                        <div class="bg-{{ $task->calculated_er > 3 ? 'green' : 'gray' }}-100 text-{{ $task->calculated_er > 3 ? 'green' : 'gray' }}-800 border-2 border-{{ $task->calculated_er > 3 ? 'green' : 'gray' }}-300 font-black text-sm px-3 py-1.5 rounded-xl shadow-inner inline-block sm:mt-2">
                                            {{ count(array_intersect($task->parsed_platforms, $socialPlatforms)) > 0 ? $task->calculated_er . '%' : '-' }}
                                        </div>
                                    </td>
                                    
                                    <!-- Sel 3: Form Input -->
                                    @if($isSuperAdmin)
                                        <td class="block sm:table-cell p-4 bg-gray-50/50 sm:border-l-2 border-gray-100 align-top rounded-b-xl sm:rounded-none">
                                            <span class="sm:hidden block text-[9px] font-black text-blue-500 uppercase tracking-widest mb-3 border-b border-blue-100 pb-1">Input Data Metrik</span>
                                            <div class="flex flex-col gap-3 w-full">
                                                @foreach($task->parsed_platforms as $plat)
                                                    @if(in_array($plat, $socialPlatforms))
                                                        <div class="bg-white p-3 rounded-2xl border-2 border-gray-200 shadow-sm flex flex-col xl:flex-row xl:items-center gap-3 justify-between hover:border-blue-300 transition-colors w-full">
                                                            
                                                            <div class="flex items-center gap-2 shrink-0">
                                                                <span class="text-xl">{{ $plat == 'Instagram' ? '📸' : ($plat == 'TikTok' ? '🎵' : '🌐') }}</span>
                                                                <div class="flex flex-col">
                                                                    <span class="font-black text-gray-700 uppercase text-[10px]">{{ $plat }}</span>
                                                                    <span class="font-black text-[9px] text-green-700 bg-green-100 px-1.5 py-0.5 rounded-md border border-green-300 mt-0.5 w-max">ER: {{ $task->platform_ers[$plat] ?? 0 }}%</span>
                                                                </div>
                                                            </div>

                                                            <div class="flex flex-row flex-wrap items-end sm:items-center gap-2 md:gap-4 w-full xl:w-auto xl:justify-end">
                                                                <div class="flex flex-col items-center flex-1 min-w-[30%] sm:min-w-[60px]"><label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">👁️ Views</label><input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.views" class="w-full sm:w-20 bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1.5 sm:py-1 text-xs sm:text-sm font-black text-gray-700 text-center focus:border-blue-500 outline-none transition"></div>
                                                                <div class="flex flex-col items-center flex-1 min-w-[30%] sm:min-w-[60px]"><label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">❤️ Likes</label><input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.likes" class="w-full sm:w-20 bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1.5 sm:py-1 text-xs sm:text-sm font-black text-gray-700 text-center focus:border-blue-500 outline-none transition"></div>
                                                                <div class="flex flex-col items-center flex-1 min-w-[30%] sm:min-w-[60px]"><label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">💬 Komen</label><input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.comments" class="w-full sm:w-20 bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1.5 sm:py-1 text-xs sm:text-sm font-black text-gray-700 text-center focus:border-blue-500 outline-none transition"></div>
                                                            </div>
                                                        </div>
                                                    @elseif($plat === 'Email')
                                                        <div class="bg-yellow-50 p-3 rounded-2xl border-2 border-yellow-200 shadow-sm flex flex-col sm:flex-row sm:items-center gap-3 justify-between hover:border-yellow-400 transition-colors w-full">
                                                            <div class="flex items-center gap-2 shrink-0"><span class="text-xl">📧</span><span class="font-black text-yellow-800 uppercase text-[10px]">EMAIL</span></div>
                                                            <div class="flex flex-col items-start sm:items-center w-full sm:w-auto"><label class="text-[8px] font-bold text-yellow-700 uppercase mb-0.5">Terkirim (Sent)</label><input type="number" wire:model="metrics.{{ $task->id }}.Email.sent" class="w-full sm:w-24 bg-white border-2 border-yellow-400 rounded-lg px-2 py-1.5 sm:py-1 text-xs sm:text-sm font-black text-gray-700 sm:text-center focus:border-yellow-600 outline-none transition"></div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                                
                                                <button wire:click="saveMetrics({{ $task->id }})" class="mt-2 w-full sm:w-auto sm:self-end bg-blue-500 border-b-4 border-blue-700 text-white px-4 py-2 sm:py-2 rounded-xl font-black uppercase text-[10px] hover:bg-blue-400 active:translate-y-1 active:border-b-0 transition flex justify-center items-center gap-2 shrink-0 cursor-pointer shadow-sm">
                                                    <span>💾 SIMPAN METRIK</span><span wire:loading wire:target="saveMetrics({{ $task->id }})">⏳</span>
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr class="block sm:table-row"><td colspan="3" class="block sm:table-cell p-10 text-center font-bold text-gray-400 text-sm">Belum ada data untuk kriteria tersebut.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($paginatedTasksForMetrics->hasPages()) 
                    <div class="p-3 sm:p-4 border-t-4 border-gray-200 bg-gray-50">
                        {{ $paginatedTasksForMetrics->links(data: ['scrollTo' => false]) }}
                    </div> 
                @endif
            </div>
        </div>
    </div>

    <!-- PENYIMPANAN DATA JSON ANTI-BENTROK -->
    <script type="application/json" id="chartLabelsData">{!! json_encode($chartLabels) !!}</script>
    <script type="application/json" id="chartCountsData">{!! json_encode($chartContentCount) !!}</script>
    <script type="application/json" id="chartErsData">{!! json_encode($chartER) !!}</script>

    <!-- SCRIPT CHART ALPINE.JS -->
    <div x-data="{
        countChart: null, 
        erChart: null,
        init() { 
            this.renderCharts(); 
            Livewire.hook('commit', ({ component, succeed }) => { 
                succeed(() => { setTimeout(() => { this.renderCharts(); }, 150); }) 
            }) 
        },
        renderCharts() {
            if(this.countChart) this.countChart.destroy(); 
            if(this.erChart) this.erChart.destroy();
            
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
        }
    }"></div>
</div>