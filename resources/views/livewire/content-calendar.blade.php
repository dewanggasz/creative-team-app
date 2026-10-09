<div>
    <!-- Import Library FullCalendar dari CDN -->
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js'></script>

    <!-- Header Title -->
    <div class="mb-8 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-blue-500 border-4 border-blue-700 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#1d4ed8] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #1d4ed8;">
                Jadwal Tayang
            </h1>
        </div>
    </div>

    <!-- Papan Penjelasan Warna (Legend) -->
    <div class="max-w-5xl mx-auto mb-6 flex flex-wrap justify-center gap-3 sm:gap-6 bg-white/80 backdrop-blur-sm p-4 rounded-3xl border-4 border-blue-200 shadow-sm z-10 relative">
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-blue-500 rounded-md border-2 border-blue-700 shadow-sm"></div>
            <span class="text-xs sm:text-sm font-black text-blue-900 uppercase">Tersedia</span>
        </div>
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-orange-500 rounded-md border-2 border-orange-700 shadow-sm"></div>
            <span class="text-xs sm:text-sm font-black text-orange-900 uppercase">Dikerjakan</span>
        </div>
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-yellow-500 rounded-md border-2 border-yellow-700 shadow-sm"></div>
            <span class="text-xs sm:text-sm font-black text-yellow-900 uppercase">Review</span>
        </div>
        <div class="flex items-center space-x-2">
            <div class="w-4 h-4 bg-green-500 rounded-md border-2 border-green-700 shadow-sm"></div>
            <span class="text-xs sm:text-sm font-black text-green-900 uppercase">Selesai</span>
        </div>
    </div>

    <!-- Kotak Utama Kalender -->
    <div class="max-w-5xl mx-auto bg-white border-8 border-gray-200 rounded-3xl p-3 sm:p-6 shadow-[0_12px_0_#9ca3af] relative z-10 overflow-hidden">
        
        <!-- wire:ignore mencegah Livewire merusak HTML kalender yang dibuat oleh Javascript -->
        <div wire:ignore class="overflow-x-auto w-full">
            <!-- Alpine.js menjalankan FullCalendar dengan deteksi layar -->
            <div id="calendar" class="min-w-[300px]"
                 x-data="{
                    eventsData: {{ $events }},
                    init() {
                        const isMobile = window.innerWidth < 768;
                        const calendarEl = document.getElementById('calendar');
                        const calendar = new FullCalendar.Calendar(calendarEl, {
                            // Jika layar HP (mobile), otomatis buka mode Daftar (List). Jika laptop, mode Kotak (Grid)
                            initialView: isMobile ? 'listMonth' : 'dayGridMonth',
                            events: this.eventsData,
                            headerToolbar: {
                                left: isMobile ? 'prev,next' : 'prev,next today',
                                center: 'title',
                                right: isMobile ? 'dayGridMonth,listMonth' : 'dayGridMonth,timeGridWeek,listWeek'
                            },
                            buttonText: {
                                today: 'Hari Ini',
                                month: 'Bulan',
                                week: 'Minggu',
                                list: 'Daftar'
                            },
                            height: isMobile ? 'auto' : 650, // Tinggi menyesuaikan konten di HP
                            eventClassNames: function(arg) {
                                return ['font-black', 'text-xs', 'p-1', 'rounded-md', 'shadow-sm', 'border-b-2', 'border-black/20'];
                            }
                        });
                        calendar.render();
                    }
                 }">
            </div>
        </div>

    </div>

    <!-- Tambahan CSS agar tombol kalender bergaya Game UI dan responsif -->
    <style>
        /* Memaksa toolbar kalender untuk turun ke bawah jika layarnya sempit */
        .fc .fc-toolbar { flex-wrap: wrap !important; gap: 10px; justify-content: center !important; }
        .fc .fc-toolbar-title { font-family: 'Nunito', sans-serif; font-weight: 900; text-transform: uppercase; color: #1e3a8a; font-size: 1.25rem !important; }
        .fc .fc-button-primary { background-color: #3b82f6 !important; border-color: #1d4ed8 !important; font-family: 'Nunito', sans-serif; font-weight: 900; text-transform: uppercase; border-bottom-width: 4px !important; border-radius: 0.75rem !important; transition: all 0.1s; font-size: 0.75rem !important; padding: 0.5rem 0.75rem !important; }
        .fc-daygrid-day-number { font-weight: 800; color: #6b7280; }
        .fc-day-today { background-color: #eff6ff !important; }
        .fc-event { cursor: pointer; transition: transform 0.1s; }
        .fc-event:hover { transform: scale(1.02) translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
    </style>
</div>