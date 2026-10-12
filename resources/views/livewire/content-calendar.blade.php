<div>
    <!-- Import Library FullCalendar dari CDN -->
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js'></script>

    <!-- Header Title -->
    <div class="mb-6 sm:mb-8 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-blue-500 border-4 border-blue-700 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#1d4ed8] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #1d4ed8;">
                Jadwal Tayang
            </h1>
        </div>
    </div>

    <!-- Papan Penjelasan Warna (Legend) -->
    <div class="max-w-5xl mx-auto mb-6 flex flex-wrap justify-center gap-3 sm:gap-6 bg-white/80 backdrop-blur-sm p-3 sm:p-4 rounded-3xl border-4 border-blue-200 shadow-sm z-10 relative mx-4 sm:mx-auto">
        <div class="flex items-center space-x-1.5 sm:space-x-2">
            <div class="w-3 h-3 sm:w-4 sm:h-4 bg-blue-500 rounded sm:rounded-md border-2 border-blue-700 shadow-sm"></div>
            <span class="text-[10px] sm:text-sm font-black text-blue-900 uppercase">Tersedia</span>
        </div>
        <div class="flex items-center space-x-1.5 sm:space-x-2">
            <div class="w-3 h-3 sm:w-4 sm:h-4 bg-orange-500 rounded sm:rounded-md border-2 border-orange-700 shadow-sm"></div>
            <span class="text-[10px] sm:text-sm font-black text-orange-900 uppercase">Dikerjakan</span>
        </div>
        <div class="flex items-center space-x-1.5 sm:space-x-2">
            <div class="w-3 h-3 sm:w-4 sm:h-4 bg-yellow-500 rounded sm:rounded-md border-2 border-yellow-700 shadow-sm"></div>
            <span class="text-[10px] sm:text-sm font-black text-yellow-900 uppercase">Review</span>
        </div>
        <div class="flex items-center space-x-1.5 sm:space-x-2">
            <div class="w-3 h-3 sm:w-4 sm:h-4 bg-green-500 rounded sm:rounded-md border-2 border-green-700 shadow-sm"></div>
            <span class="text-[10px] sm:text-sm font-black text-green-900 uppercase">Selesai</span>
        </div>
    </div>

    <!-- 💡 SUNTIKAN DATA AMAN: Memisahkan PHP JSON dari HTML Attribute -->
    <script>
        window.misiKalender = @json($events);
    </script>

    <!-- Kotak Utama Kalender & Navigasi Kustom -->
    <div class="max-w-5xl mx-auto bg-white border-4 sm:border-8 border-gray-200 rounded-[2rem] sm:rounded-3xl p-3 sm:p-6 shadow-[0_8px_0_#9ca3af] sm:shadow-[0_12px_0_#9ca3af] relative z-10 mx-2 sm:mx-auto mb-20"
         x-data="{
            calendar: null,
            title: 'MEMUAT...',
            currentView: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
            
            init() {
                const calendarEl = document.getElementById('calendar');
                
                this.calendar = new FullCalendar.Calendar(calendarEl, {
                    headerToolbar: false,
                    initialView: this.currentView,
                    events: window.misiKalender, 
                    height: window.innerWidth < 768 ? 'auto' : 650,
                    datesSet: (info) => {
                        this.title = info.view.title;
                    },
                    eventClassNames: function(arg) {
                        return ['font-black', 'text-[9px]', 'sm:text-xs', 'p-1', 'rounded-md', 'shadow-sm', 'border-b-2', 'border-black/20', 'whitespace-normal'];
                    }
                });
                this.calendar.render();
            },
            prev() { this.calendar.prev(); },
            next() { this.calendar.next(); },
            today() { this.calendar.today(); },
            changeView(viewName) {
                this.currentView = viewName;
                this.calendar.changeView(viewName);
            }
         }">
        
        <!-- KONTROL NAVIGASI CUSTOM (Diperbarui untuk Mobile) -->
        <div class="flex flex-col md:flex-row items-center justify-between gap-3 sm:gap-4 mb-4 sm:mb-6 bg-blue-50/50 p-3 sm:p-4 rounded-[1.5rem] sm:rounded-[2rem] border-4 border-blue-100">
            
            <!-- Tombol Kiri (Desktop) -->
            <div class="hidden md:block w-32 shrink-0">
                <button @click="today" class="w-full bg-yellow-400 border-b-4 border-yellow-600 text-yellow-900 px-4 py-2 rounded-xl font-black uppercase text-xs active:translate-y-1 active:border-b-0 hover:bg-yellow-300 transition cursor-pointer shadow-sm">
                    HARI INI
                </button>
            </div>

            <!-- Bagian Tengah: Panah & Judul (Memadat di HP) -->
            <div class="flex items-center justify-between w-full md:w-auto bg-white px-2 sm:px-6 py-2 rounded-xl sm:rounded-2xl border-4 border-blue-200 shadow-sm gap-2 sm:gap-6">
                <button @click="prev" class="w-8 h-8 sm:w-12 sm:h-12 bg-blue-500 border-b-4 border-blue-700 rounded-lg sm:rounded-xl text-white font-black flex items-center justify-center active:translate-y-1 active:border-b-0 hover:bg-blue-400 transition shrink-0 cursor-pointer">
                    <svg class="w-5 h-5 sm:w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M15 19l-7-7 7-7"></path></svg>
                </button>
                
                <!-- Trucate di HP agar tidak luber -->
                <h2 x-text="title" class="text-blue-900 font-black uppercase text-[11px] sm:text-xl md:text-2xl text-center tracking-widest leading-none truncate w-full min-w-[100px] sm:min-w-[180px]"></h2>
                
                <button @click="next" class="w-8 h-8 sm:w-12 sm:h-12 bg-blue-500 border-b-4 border-blue-700 rounded-lg sm:rounded-xl text-white font-black flex items-center justify-center active:translate-y-1 active:border-b-0 hover:bg-blue-400 transition shrink-0 cursor-pointer">
                    <svg class="w-5 h-5 sm:w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>

            <!-- Tombol Kanan: Pilihan View & Hari Ini di HP -->
            <div class="flex items-center justify-between gap-2 w-full md:w-auto shrink-0">
                <button @click="today" class="md:hidden flex-1 bg-yellow-400 border-b-4 border-yellow-600 text-yellow-900 px-2 py-2 rounded-lg sm:rounded-xl font-black uppercase text-[10px] active:translate-y-1 active:border-b-0 hover:bg-yellow-300 transition cursor-pointer">
                    HARI INI
                </button>
                <div class="flex gap-2 flex-1 md:flex-none">
                    <button @click="changeView('dayGridMonth')" 
                            :class="currentView === 'dayGridMonth' ? 'bg-blue-700 border-b-0 translate-y-1 shadow-inner' : 'bg-blue-400 border-b-4 border-blue-600 hover:bg-blue-300'" 
                            class="flex-1 md:flex-none text-white px-2 sm:px-4 py-2 rounded-lg sm:rounded-xl font-black uppercase text-[10px] sm:text-xs transition cursor-pointer">
                        BULAN
                    </button>
                    <button @click="changeView('listMonth')" 
                            :class="currentView === 'listMonth' ? 'bg-blue-700 border-b-0 translate-y-1 shadow-inner' : 'bg-blue-400 border-b-4 border-blue-600 hover:bg-blue-300'" 
                            class="flex-1 md:flex-none text-white px-2 sm:px-4 py-2 rounded-lg sm:rounded-xl font-black uppercase text-[10px] sm:text-xs transition cursor-pointer">
                        DAFTAR
                    </button>
                </div>
            </div>
        </div>

        <!-- Wadah Kalender (Scrollable x jika terpaksa) -->
        <div wire:ignore class="overflow-x-auto w-full bg-gray-50 rounded-xl sm:rounded-2xl border-2 sm:border-4 border-gray-100 p-1 sm:p-4">
            <div id="calendar" class="min-w-[280px]"></div>
        </div>

    </div>

    <!-- Sisa CSS untuk mendandani isi Kalendernya dan Fix Wrap Text -->
    <style>
        .fc-col-header-cell-cushion { font-weight: 900; color: #1e3a8a; text-transform: uppercase; padding: 6px sm:10px !important; font-size: 0.7rem; }
        @media (min-width: 640px) { .fc-col-header-cell-cushion { font-size: 0.875rem; } }
        .fc-daygrid-day-number { font-weight: 800; color: #6b7280; text-decoration: none !important; font-size: 0.8rem; }
        .fc-theme-standard td, .fc-theme-standard th { border-color: #e5e7eb; }
        .fc-day-today { background-color: #eff6ff !important; }
        
        /* Memaksa Event Kalender untuk bisa turun baris (word-wrap) jika kepanjangan */
        .fc-event { cursor: pointer; transition: transform 0.1s; white-space: normal !important; }
        .fc-event:hover { transform: scale(1.02) translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .fc-event-title { white-space: normal !important; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        
        .fc-list-day-cushion { background-color: #e0f2fe !important; padding: 8px !important; }
        .fc-list-event-title { font-weight: 800; color: #1e3a8a; white-space: normal !important; }
        .fc-list-day-text, .fc-list-day-side-text { font-weight: 900; color: #1e40af; text-transform: uppercase; font-size: 0.75rem; }
        .fc-list-event:hover td { background-color: #f3f4f6 !important; }
    </style>
</div>