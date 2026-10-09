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

    <!-- Kotak Utama Kalender & Navigasi Kustom -->
    <div class="max-w-5xl mx-auto bg-white border-8 border-gray-200 rounded-3xl p-3 sm:p-6 shadow-[0_12px_0_#9ca3af] relative z-10"
         x-data="{
            calendar: null,
            title: 'MEMUAT...',
            currentView: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
            eventsData: {{ $events }},
            init() {
                const calendarEl = document.getElementById('calendar');
                
                // Menginisialisasi Kalender
                this.calendar = new FullCalendar.Calendar(calendarEl, {
                    headerToolbar: false, // ✨ MATIKAN TOOLBAR BAWAAN YANG BERANTAKAN!
                    initialView: this.currentView,
                    events: this.eventsData,
                    height: window.innerWidth < 768 ? 'auto' : 650,
                    datesSet: (info) => {
                        this.title = info.view.title; // Ambil judul bulan dari kalender
                    },
                    eventClassNames: function(arg) {
                        return ['font-black', 'text-[10px]', 'sm:text-xs', 'p-1', 'rounded-md', 'shadow-sm', 'border-b-2', 'border-black/20'];
                    }
                });
                this.calendar.render();
            },
            // Fungsi-fungsi tombol kustom
            prev() { this.calendar.prev(); },
            next() { this.calendar.next(); },
            today() { this.calendar.today(); },
            changeView(viewName) {
                this.currentView = viewName;
                this.calendar.changeView(viewName);
            }
         }">
        
        <!-- 🎮 KONTROL NAVIGASI CUSTOM (BUATAN KITA SENDIRI) -->
        <div class="flex flex-col md:flex-row items-center justify-between gap-4 mb-6 bg-blue-50/50 p-4 rounded-[2rem] border-4 border-blue-100">
            
            <!-- Tombol Kiri (Desktop) -->
            <div class="hidden md:block w-32">
                <button @click="today" class="w-full bg-yellow-400 border-b-4 border-yellow-600 text-yellow-900 px-4 py-2 rounded-xl font-black uppercase text-xs active:translate-y-1 active:border-b-0 hover:bg-yellow-300 transition">
                    HARI INI
                </button>
            </div>

            <!-- Bagian Tengah: Panah & Judul (Pasti Sejajar!) -->
            <div class="flex items-center justify-between sm:justify-center gap-3 sm:gap-6 bg-white px-3 sm:px-6 py-2 sm:py-3 rounded-2xl border-4 border-blue-200 shadow-sm w-full md:w-auto">
                <button @click="prev" class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-500 border-b-4 border-blue-700 rounded-xl text-white font-black text-xl flex items-center justify-center active:translate-y-1 active:border-b-0 hover:bg-blue-400 transition shrink-0 cursor-pointer">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M15 19l-7-7 7-7"></path></svg>
                </button>
                
                <h2 x-text="title" class="text-blue-900 font-black uppercase text-sm sm:text-xl md:text-2xl min-w-[120px] sm:min-w-[180px] text-center tracking-widest leading-tight"></h2>
                
                <button @click="next" class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-500 border-b-4 border-blue-700 rounded-xl text-white font-black text-xl flex items-center justify-center active:translate-y-1 active:border-b-0 hover:bg-blue-400 transition shrink-0 cursor-pointer">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>

            <!-- Tombol Kanan: Pilihan View -->
            <div class="flex items-center gap-2 w-full md:w-auto">
                <button @click="today" class="md:hidden flex-1 bg-yellow-400 border-b-4 border-yellow-600 text-yellow-900 px-4 py-2.5 rounded-xl font-black uppercase text-xs active:translate-y-1 active:border-b-0 hover:bg-yellow-300 transition">
                    HARI INI
                </button>
                <button @click="changeView('dayGridMonth')" 
                        :class="currentView === 'dayGridMonth' ? 'bg-blue-700 border-b-0 translate-y-1 shadow-inner' : 'bg-blue-400 border-b-4 border-blue-600 hover:bg-blue-300'" 
                        class="flex-1 md:flex-none text-white px-4 py-2.5 rounded-xl font-black uppercase text-xs transition">
                    BULAN
                </button>
                <button @click="changeView('listMonth')" 
                        :class="currentView === 'listMonth' ? 'bg-blue-700 border-b-0 translate-y-1 shadow-inner' : 'bg-blue-400 border-b-4 border-blue-600 hover:bg-blue-300'" 
                        class="flex-1 md:flex-none text-white px-4 py-2.5 rounded-xl font-black uppercase text-xs transition">
                    DAFTAR
                </button>
            </div>
        </div>

        <!-- Wadah Kalender Polos -->
        <div wire:ignore class="overflow-x-auto w-full bg-gray-50 rounded-2xl border-4 border-gray-100 p-2 sm:p-4">
            <div id="calendar" class="min-w-[300px]"></div>
        </div>

    </div>

    <!-- Sisa CSS untuk mendandani isi Kalendernya -->
    <style>
        /* Tampilan Angka, Hari, & Garis Tabel */
        .fc-col-header-cell-cushion { font-weight: 900; color: #1e3a8a; text-transform: uppercase; padding: 10px !important; }
        .fc-daygrid-day-number { font-weight: 800; color: #6b7280; text-decoration: none !important; }
        .fc-theme-standard td, .fc-theme-standard th { border-color: #e5e7eb; }
        .fc-day-today { background-color: #eff6ff !important; }
        
        /* Interaksi Misi/Event */
        .fc-event { cursor: pointer; transition: transform 0.1s; }
        .fc-event:hover { transform: scale(1.02) translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        
        /* Desain Khusus Mode Daftar (List View) */
        .fc-list-day-cushion { background-color: #e0f2fe !important; }
        .fc-list-event-title { font-weight: 800; color: #1e3a8a; }
        .fc-list-day-text, .fc-list-day-side-text { font-weight: 900; color: #1e40af; text-transform: uppercase; }
        .fc-list-event:hover td { background-color: #f3f4f6 !important; }
    </style>
</div>