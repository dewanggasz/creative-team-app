<div>
    <!-- Kita import script Chart.js secara online -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Header Title -->
    <div class="mb-8 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-blue-600 border-4 border-blue-800 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#1e3a8a] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #1e3a8a;">
                Player Stats
            </h1>
        </div>
    </div>

    <!-- Container Grid Utama -->
    <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8 relative z-10 px-2 sm:px-0">
        
        <!-- KOLOM KIRI: Kartu Skor Cepat -->
        <div class="col-span-1 space-y-6">
            <!-- Kartu Instagram -->
            <div class="bg-gradient-to-br from-pink-500 to-purple-600 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#701a75] transform transition hover:-translate-y-1 flex items-center justify-between">
                <div>
                    <h3 class="text-white font-black uppercase text-sm opacity-80">Instagram</h3>
                    <p class="text-white font-black text-3xl mt-1 text-shadow-sm">8,500</p>
                    <p class="text-green-300 font-bold text-xs mt-1">▲ +2,500 Followers</p>
                </div>
                <div class="w-14 h-14 bg-white/20 rounded-2xl flex items-center justify-center backdrop-blur-sm border-2 border-white/40">
                    <span class="text-3xl">📷</span>
                </div>
            </div>

            <!-- Kartu TikTok -->
            <div class="bg-gradient-to-br from-gray-800 to-black border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#374151] transform transition hover:-translate-y-1 flex items-center justify-between">
                <div>
                    <h3 class="text-white font-black uppercase text-sm opacity-80">TikTok</h3>
                    <p class="text-white font-black text-3xl mt-1 text-shadow-sm">25,000</p>
                    <p class="text-green-400 font-bold text-xs mt-1">▲ +7,000 Followers</p>
                </div>
                <div class="w-14 h-14 bg-white/20 rounded-2xl flex items-center justify-center backdrop-blur-sm border-2 border-white/40">
                    <span class="text-3xl">🎵</span>
                </div>
            </div>
            
            <!-- Kartu EXP (Engagement) -->
            <div class="bg-yellow-400 border-4 border-white rounded-3xl p-5 shadow-[0_8px_0_#b45309] transform transition hover:-translate-y-1 text-center relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-white opacity-20 rounded-full -mr-10 -mt-10 pointer-events-none"></div>
                <h3 class="text-yellow-900 font-black uppercase text-sm">Engagement Rate (EXP)</h3>
                <div class="text-5xl my-2">🔥</div>
                <p class="text-white font-black text-4xl text-shadow-sm">12.4%</p>
                <p class="text-yellow-800 font-bold text-xs mt-1">Sangat Aktif!</p>
            </div>
        </div>

        <!-- KOLOM KANAN: Grafik Chart.js -->
        <div class="col-span-1 lg:col-span-2">
            <div class="bg-white border-8 border-gray-200 rounded-3xl p-4 sm:p-6 shadow-[0_10px_0_#9ca3af] h-full flex flex-col">
                <div class="flex justify-between items-center border-b-4 border-gray-100 pb-4 mb-4">
                    <h2 class="text-gray-800 font-black uppercase text-lg sm:text-xl flex items-center gap-2">
                        <span>📈</span> Growth Chart
                    </h2>
                    <span class="bg-blue-100 text-blue-800 text-xs font-black px-3 py-1 rounded-lg border border-blue-200 uppercase">Year 2026</span>
                </div>
                
                <!-- Kanvas untuk Grafik -->
                <div class="flex-1 relative w-full min-h-[300px]">
                    <canvas id="growthChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Alpine.js untuk menjalankan Chart.js secara dinamis -->
    <!-- Mengambil data dari variabel PHP Livewire -->
    <div x-data="{
        init() {
            const ctx = document.getElementById('growthChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: {{ json_encode($chartLabels) }},
                    datasets: [
                        {
                            label: 'Instagram',
                            data: {{ json_encode($instagramData) }},
                            borderColor: '#ec4899', // Pink Tailwind
                            backgroundColor: 'rgba(236, 72, 153, 0.2)',
                            borderWidth: 4,
                            tension: 0.4, // Membuat garis melengkung halus
                            fill: true,
                            pointBackgroundColor: '#ec4899',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 6,
                            pointHoverRadius: 8
                        },
                        {
                            label: 'TikTok',
                            data: {{ json_encode($tiktokData) }},
                            borderColor: '#1f2937', // Gray-800 Tailwind
                            backgroundColor: 'rgba(31, 41, 55, 0.1)',
                            borderWidth: 4,
                            borderDash: [5, 5], // Garis putus-putus
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#1f2937',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 6,
                            pointHoverRadius: 8
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { font: { family: 'Nunito', weight: 'bold', size: 14 } }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f3f4f6', drawBorder: false },
                            ticks: { font: { family: 'Nunito', weight: 'bold' } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: 'Nunito', weight: 'bold' } }
                        }
                    }
                }
            });
        }
    }">
    </div>
</div>