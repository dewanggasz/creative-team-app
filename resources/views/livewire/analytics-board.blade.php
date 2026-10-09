<div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- POPUP TOAST NOTIFICATION ALA GAME (ALPINE.JS) -->
    <div x-data="{ show: false, message: '' }" 
         @metrik-tersimpan.window="show = true; message = 'Metrik ' + $event.detail.judul + ' tersimpan! 💾'; setTimeout(() => show = false, 3000)"
         x-cloak
         x-show="show"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-x-8"
         x-transition:enter-end="opacity-100 transform translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 transform translate-x-0"
         x-transition:leave-end="opacity-0 transform translate-x-8"
         class="fixed top-24 right-4 sm:right-8 z-[100] bg-green-400 border-4 border-green-600 text-white font-black px-4 sm:px-6 py-3 sm:py-4 rounded-2xl shadow-[0_8px_0_#166534] flex items-center gap-3">
        <span class="text-2xl animate-bounce">✨</span>
        <span x-text="message" class="text-xs sm:text-sm uppercase tracking-wide text-shadow-sm"></span>
    </div>

    <!-- HEADER: Title & Filter Waktu -->
    <div class="mb-6 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-blue-600 border-4 border-blue-800 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#1e3a8a] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #1e3a8a;">
                Analytics & Reports
            </h1>
        </div>
    </div>

    <div class="max-w-6xl mx-auto mb-8 flex justify-center relative z-10 px-2 sm:px-0">
        <div class="bg-white/90 backdrop-blur-sm border-4 border-blue-200 rounded-2xl p-3 shadow-sm flex flex-col sm:flex-row items-center gap-3">
            <label class="font-black text-blue-900 uppercase text-sm flex items-center gap-2">
                <span class="text-lg">⏳</span> Filter Waktu:
            </label>
            <select wire:model.live="filterPeriod" class="bg-blue-50 border-2 border-blue-300 rounded-xl px-4 py-2 font-black text-blue-800 focus:outline-none focus:border-blue-500 transition cursor-pointer text-xs sm:text-sm uppercase shadow-inner">
                <option value="this_week">Minggu Ini</option>
                <option value="this_month">Bulan Ini</option>
                <option value="all_time">Sepanjang Waktu</option>
                <option value="custom">Pilih Tanggal Bebas</option>
            </select>
            @if($filterPeriod === 'custom')
                <div class="flex items-center gap-2 mt-2 sm:mt-0 bg-yellow-50 p-1.5 rounded-xl border-2 border-yellow-200">
                    <input type="date" wire:model.live="startDate" class="bg-white border-2 border-yellow-300 rounded-lg px-2 py-1 font-bold text-gray-700 text-xs focus:outline-none focus:border-yellow-500">
                    <span class="font-black text-yellow-600">-</span>
                    <input type="date" wire:model.live="endDate" class="bg-white border-2 border-yellow-300 rounded-lg px-2 py-1 font-bold text-gray-700 text-xs focus:outline-none focus:border-yellow-500">
                </div>
            @endif
        </div>
    </div>

    <!-- MAIN WHITE CARD CONTAINER -->
    <div class="max-w-7xl mx-auto bg-white/95 backdrop-blur-xl border-8 border-white/40 rounded-[2.5rem] sm:rounded-[3.5rem] p-4 sm:p-8 lg:p-12 shadow-[0_20px_50px_rgba(0,0,0,0.1)] mb-20 relative z-10">
        
        <!-- ============================================== -->
        <!-- BAGIAN 1: REPORT TASK (Kinerja Staf)           -->
        <!-- ============================================== -->
        <div class="mb-12">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-yellow-400 rounded-xl border-4 border-yellow-600 flex items-center justify-center text-2xl shadow-sm">🎯</div>
                <h2 class="text-2xl sm:text-3xl font-black text-gray-800 uppercase tracking-wide">Report Task</h2>
                <div class="h-1.5 flex-1 bg-gray-200 rounded-full ml-4"></div>
            </div>

            @if($isSuperAdmin)
                <!-- AREA BOS: LEADERBOARD -->
                <div class="bg-gray-50 border-4 border-gray-200 rounded-3xl p-5">
                    <!-- Kartu Klasemen -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($topPlayers as $index => $player)
                            @php
                                $medal = ''; $bgClass = 'bg-white border-gray-200 hover:bg-gray-50';
                                if($index === 0) { $medal = '🥇'; $bgClass = 'bg-yellow-100 border-yellow-400 hover:bg-yellow-200 shadow-[0_4px_0_#ca8a04]'; }
                                elseif($index === 1) { $medal = '🥈'; $bgClass = 'bg-gray-200 border-gray-400 hover:bg-gray-300 shadow-[0_4px_0_#9ca3af]'; }
                                elseif($index === 2) { $medal = '🥉'; $bgClass = 'bg-orange-100 border-orange-400 hover:bg-orange-200 shadow-[0_4px_0_#ea580c]'; }
                                
                                // Deteksi jika kartu ini sedang dipilih
                                $isSelected = $selectedUserId === $player->id;
                                $borderClass = $isSelected ? 'ring-4 ring-blue-500 transform scale-105' : 'transform transition hover:-translate-y-1';
                            @endphp
                            
                            <div wire:click="selectUser({{ $player->id }})" class="flex items-center justify-between p-4 rounded-2xl border-4 {{ $bgClass }} {{ $borderClass }} cursor-pointer transition-all duration-200">
                                <div class="flex items-center gap-3 min-w-0 flex-1 mr-2">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-black text-lg shrink-0">{{ $medal ?: '#'.($index + 1) }}</div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-black text-gray-800 text-sm sm:text-base uppercase truncate" title="{{ $player->name }}">{{ $player->name }}</p>
                                        <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase mt-0.5 truncate">Selesai: {{ $player->completed_tasks }}</p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 bg-white px-2 sm:px-3 py-1 sm:py-1.5 rounded-xl border-2 border-gray-200 shadow-inner">
                                    <span class="font-black text-yellow-600 text-xs sm:text-sm whitespace-nowrap">🪙 {{ $player->period_coins ?? 0 }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-center font-bold text-gray-400 text-sm py-4 col-span-full">Belum ada tugas selesai pada periode ini.</p>
                        @endforelse
                    </div>

                    <!-- Laci Putih: Detail Tugas (Muncul Saat Kartu Diklik) -->
                    @if($selectedUserTasks)
                        <div class="mt-6 bg-white border-4 border-blue-200 rounded-2xl p-5 shadow-inner transition-all duration-300 relative">
                            <!-- Tombol Tutup (Silang) di pojok kanan -->
                            <button wire:click="selectUser(null)" class="absolute top-3 right-3 text-gray-400 hover:text-red-500 transition">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                            
                            <h3 class="font-black text-blue-900 uppercase text-sm mb-4 border-b-2 border-blue-100 pb-2">
                                Riwayat Tugas: {{ $selectedUserName }}
                            </h3>
                            
                            <div class="space-y-3">
                                @forelse($selectedUserTasks as $task)
                                    <div class="flex items-center justify-between bg-blue-50/50 p-3 rounded-xl border border-blue-100 hover:bg-blue-100 transition">
                                        <div class="flex-1 pr-4">
                                            <p class="font-bold text-gray-800 text-sm leading-tight">{{ $task->title }}</p>
                                            <p class="text-[10px] text-gray-500 font-bold uppercase mt-1">Selesai: {{ $task->updated_at->format('d M Y') }}</p>
                                        </div>
                                        <span class="shrink-0 font-black text-yellow-600 bg-white px-2 py-1 rounded border border-gray-200 text-xs">
                                            +{{ $task->reward_coins }} 🪙
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-center text-sm font-bold text-gray-400 italic">Tidak ada tugas ditemukan di periode ini.</p>
                                @endforelse
                            </div>

                            <!-- Paginasi Khusus Detail -->
                            <div class="mt-4">
                                {{ $selectedUserTasks->links(data: ['scrollTo' => false]) }}
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <!-- AREA STAF: Statistik Pribadi -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-green-400 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#166534] flex items-center justify-between">
                        <div><h3 class="text-white font-black uppercase text-sm opacity-90">Misi Selesai</h3><p class="text-white font-black text-4xl mt-1 text-shadow-sm">{{ $myStats['completed'] }}</p></div><span class="text-5xl opacity-80">✅</span>
                    </div>
                    <div class="bg-blue-400 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#1d4ed8] flex items-center justify-between">
                        <div><h3 class="text-white font-black uppercase text-sm opacity-90">Aktif & Review</h3><p class="text-white font-black text-4xl mt-1 text-shadow-sm">{{ $myStats['in_progress'] + $myStats['submitted'] }}</p></div><span class="text-5xl opacity-80">⏳</span>
                    </div>
                    <div class="bg-yellow-400 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#b45309] flex items-center justify-between">
                        <div><h3 class="text-yellow-900 font-black uppercase text-sm">Koin Terkumpul</h3><p class="text-white font-black text-4xl mt-1 text-shadow-sm">{{ $myStats['total_earned'] }}</p></div><span class="text-5xl opacity-80">💰</span>
                    </div>
                </div>
            @endhasrole
        </div>

        <!-- ============================================== -->
        <!-- BAGIAN 2: REPORT SOSMED (Performa Konten)      -->
        <!-- ============================================== -->
        <div>
            <div class="flex items-center gap-3 mb-6">
                <div class="w-12 h-12 bg-pink-500 rounded-xl border-4 border-pink-700 flex items-center justify-center text-2xl shadow-sm">📱</div>
                <h2 class="text-2xl sm:text-3xl font-black text-gray-800 uppercase tracking-wide">Report Sosmed</h2>
                <div class="h-1.5 flex-1 bg-gray-200 rounded-full ml-4"></div>
            </div>

            <!-- 2 Chart Berdampingan (Data sudah Ter-Filter) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
                <div class="bg-gray-50 border-4 border-gray-200 rounded-3xl p-6 shadow-sm">
                    <h3 class="text-center font-black text-gray-600 uppercase mb-4 border-b-2 border-gray-200 pb-2 tracking-widest">Distribusi Platform</h3>
                    <div class="relative w-full h-[250px]" wire:ignore><canvas id="contentCountChart"></canvas></div>
                </div>
                <div class="bg-gray-50 border-4 border-gray-200 rounded-3xl p-6 shadow-sm">
                    <h3 class="text-center font-black text-gray-600 uppercase mb-4 border-b-2 border-gray-200 pb-2 tracking-widest">Rata-Rata ER (%)</h3>
                    <div class="relative w-full h-[250px]" wire:ignore><canvas id="erChart"></canvas></div>
                </div>
            </div>

            <!-- Tabel Dinamis Multi-Platform -->
            <div class="bg-white border-4 border-blue-200 rounded-3xl overflow-hidden shadow-[0_10px_0_#bfdbfe]">
                
                <div class="bg-blue-100 p-4 sm:p-5 border-b-4 border-blue-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                    <h3 class="font-black text-blue-900 uppercase tracking-wide">Analisis Performa Konten</h3>
                    
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <span class="text-xs font-bold text-blue-800 uppercase whitespace-nowrap">Filter Platform:</span>
                        <select wire:model.live="filterPlatform" class="w-full sm:w-auto bg-white border-2 border-blue-300 rounded-lg px-3 py-1.5 font-bold text-blue-900 text-xs focus:outline-none focus:border-blue-500 shadow-sm cursor-pointer">
                            <option value="All">Lihat Semua</option>
                            @foreach($socialPlatforms as $p)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto w-full">
                    <!-- PERBAIKAN: Menghapus min-w-max agar tabel tidak memanjang kaku ke kanan -->
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b-4 border-gray-200">
                                <th class="p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs">Misi / Konten</th>
                                <th class="p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs text-center border-l-2 border-gray-200">Total ER Avg</th>
                                @if($isSuperAdmin)
                                    <th class="p-4 text-gray-500 font-black uppercase text-[10px] sm:text-xs border-l-2 border-gray-200">Input Data Per-Platform (Bos Only)</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paginatedTasksForMetrics as $task)
                                @php $taskPlats = is_array($task->platform) ? $task->platform : (json_decode($task->platform, true) ?? []); @endphp
                                <tr class="border-b-2 border-gray-100 hover:bg-blue-50/50 transition">
                                    
                                    <td class="p-4 align-top w-1/4">
                                        <p class="font-black text-gray-800 text-sm sm:text-base leading-tight">{{ $task->title }}</p>
                                        <p class="text-[10px] font-bold text-gray-400 mt-1 uppercase">PIC: {{ $task->assignee?->name ?? 'Mantan Player' }}</p>
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @foreach($taskPlats as $p)
                                                @if(in_array($p, $socialPlatforms))
                                                    <span class="text-[9px] font-black bg-purple-100 text-purple-700 px-2 py-0.5 rounded border border-purple-200 uppercase tracking-wider">{{ $p }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                    
                                    <td class="p-4 align-top text-center border-l-2 border-gray-100 w-[100px]">
                                        <div class="bg-{{ $task->calculated_er > 3 ? 'green' : 'orange' }}-100 text-{{ $task->calculated_er > 3 ? 'green' : 'orange' }}-800 border-2 border-{{ $task->calculated_er > 3 ? 'green' : 'orange' }}-300 font-black text-sm px-3 py-1.5 rounded-xl shadow-inner inline-block mt-2">
                                            {{ $task->calculated_er }}%
                                        </div>
                                    </td>

                                    @if($isSuperAdmin)
                                        <td class="p-4 bg-gray-50/50 border-l-2 border-gray-100 align-top">
                                            <div class="flex flex-col gap-3">
                                                @foreach($taskPlats as $plat)
                                                    @if(in_array($plat, $socialPlatforms))
                                                        <div class="bg-white p-3 rounded-2xl border-2 border-gray-200 shadow-sm flex flex-col md:flex-row md:items-center gap-3 justify-between">
                                                            <div class="flex items-center gap-2 w-full md:w-auto shrink-0">
                                                                <span class="text-xl">
                                                                    {{ $plat == 'Instagram' ? '📸' : ($plat == 'TikTok' ? '🎵' : '🌐') }}
                                                                </span>
                                                                <span class="font-black text-gray-700 uppercase text-[10px] tracking-wider">{{ $plat }}</span>
                                                            </div>
                                                            <!-- PERBAIKAN: Menambahkan flex-wrap agar kotak input aman bertumpuk kalau layarnya sempit, dan menggunakan width yang responsif -->
                                                            <div class="flex flex-row flex-wrap items-center gap-2 md:gap-4 w-full justify-start md:justify-end">
                                                                <div class="flex flex-col items-center">
                                                                    <label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">👁️ Views</label>
                                                                    <input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.views" class="w-14 sm:w-20 bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1 text-xs sm:text-sm font-black text-gray-700 focus:outline-none focus:border-blue-500 transition text-center">
                                                                </div>
                                                                <div class="flex flex-col items-center">
                                                                    <label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">❤️ Likes</label>
                                                                    <input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.likes" class="w-14 sm:w-20 bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1 text-xs sm:text-sm font-black text-gray-700 focus:outline-none focus:border-blue-500 transition text-center">
                                                                </div>
                                                                <div class="flex flex-col items-center">
                                                                    <label class="text-[8px] font-bold text-gray-400 uppercase mb-0.5">💬 Komen</label>
                                                                    <input type="number" wire:model="metrics.{{ $task->id }}.{{ $plat }}.comments" class="w-14 sm:w-20 bg-gray-50 border-2 border-gray-300 rounded-lg px-1 sm:px-2 py-1 text-xs sm:text-sm font-black text-gray-700 focus:outline-none focus:border-blue-500 transition text-center">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                                
                                                <button wire:click="saveMetrics({{ $task->id }})" class="mt-2 self-end bg-blue-500 border-b-4 border-blue-700 text-white px-4 py-2 rounded-xl font-black uppercase text-[10px] tracking-widest hover:bg-blue-400 active:border-b-0 active:translate-y-1 transition shadow-sm flex items-center gap-2 cursor-pointer shrink-0">
                                                    <span>💾 SIMPAN METRIK</span>
                                                    <span wire:loading wire:target="saveMetrics({{ $task->id }})">⏳</span>
                                                </button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="p-10 text-center font-bold text-gray-400 text-sm">Belum ada data konten yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Bawaan Tailwind/Livewire -->
                @if($paginatedTasksForMetrics->hasPages())
                    <div class="p-4 border-t-4 border-gray-200 bg-gray-50">
                        {{ $paginatedTasksForMetrics->links(data: ['scrollTo' => false]) }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- SCRIPT ALPINE & CHART.JS -->
    <!-- Kotak Rahasia: Disembunyikan tapi menyimpan data terbaru dari Livewire -->
    <div id="chartDataContainer" class="hidden" 
         data-labels="{{ json_encode($chartLabels) }}" 
         data-counts="{{ json_encode($chartContentCount) }}" 
         data-ers="{{ json_encode($chartER) }}">
    </div>

    <div x-data="{
        countChart: null, erChart: null,
        init() {
            this.renderCharts();
            // Setiap Livewire selesai memperbarui halaman, gambar ulang grafiknya!
            Livewire.hook('commit', ({ component, succeed }) => {
                succeed(() => { setTimeout(() => { this.renderCharts(); }, 150); })
            })
        },
        renderCharts() {
            if(this.countChart) this.countChart.destroy();
            if(this.erChart) this.erChart.destroy();

            // Mengambil data terbaru dari Kotak Rahasia
            const container = document.getElementById('chartDataContainer');
            if(!container) return;

            const labels = JSON.parse(container.getAttribute('data-labels'));
            const counts = JSON.parse(container.getAttribute('data-counts'));
            const ers = JSON.parse(container.getAttribute('data-ers'));

            const ctx1 = document.getElementById('contentCountChart');
            if(ctx1) {
                this.countChart = new Chart(ctx1, {
                    type: 'doughnut',
                    data: { labels: labels, datasets: [{ data: counts, backgroundColor: ['#3b82f6', '#ec4899', '#ef4444', '#f59e0b', '#000000', '#0ea5e9'], borderWidth: 4, hoverOffset: 6 }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: {font: {family: 'Nunito', weight: 'bold', size: 11}, padding: 20} } }, cutout: '65%' }
                });
            }

            const ctx2 = document.getElementById('erChart');
            if(ctx2) {
                this.erChart = new Chart(ctx2, {
                    type: 'bar',
                    data: { labels: labels, datasets: [{ label: 'Avg ER (%)', data: ers, backgroundColor: '#8b5cf6', borderColor: '#6d28d9', borderWidth: 2, borderRadius: 6, barPercentage: 0.6 }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#e5e7eb', borderDash: [5, 5] }, ticks: { font: { family: 'Nunito', weight: 'bold' } } }, x: { grid: { display: false }, ticks: { font: { family: 'Nunito', weight: 'bold' } } } } }
                });
            }
        }
    }"></div>
</div>