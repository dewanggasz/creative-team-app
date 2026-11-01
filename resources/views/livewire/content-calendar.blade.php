<div class="flex flex-col gap-10 sm:gap-12">
    {{-- FullCalendar dimuat sekali saja, walaupun halaman dibuka berkali-kali --}}
    @assets
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    @endassets

    {{-- ── Judul ───────────────────────────────────────────────── --}}
    <section class="pt-4 sm:pt-8">
        <h1 class="display-page text-moon">Kalender</h1>
        <p class="lede mt-5">Jadwal tayang semua misi dalam satu tampilan. Klik sebuah jadwal untuk membuka detail misinya.</p>
    </section>

    <div
        class="flex flex-col gap-6"
        x-data="{
            calendar: null,
            title: 'Memuat...',
            view: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
            events: @js($events),
            detailUrl: @js(route('mission.detail', '__ID__')),
            statusClass: { 'Available': 'ev-avail', 'In Progress': 'ev-prog', 'Submitted': 'ev-review', 'Completed': 'ev-done' },

            init() {
                // tunggu pustaka FullCalendar selesai dimuat
                if (! window.FullCalendar) { setTimeout(() => this.init(), 50); return; }

                this.calendar = new FullCalendar.Calendar(this.$refs.cal, {
                    // bahasa Indonesia untuk nama bulan & hari (lewat Intl bawaan browser)
                    locale: { code: 'id', week: { dow: 1, doy: 4 } },
                    headerToolbar: false,
                    initialView: this.view,
                    events: this.events,
                    height: 'auto',
                    dayMaxEventRows: 3,
                    moreLinkText: (n) => '+' + n + ' lagi',
                    noEventsText: 'Tidak ada jadwal tayang di bulan ini.',
                    datesSet: (info) => { this.title = info.view.title; },
                    eventClassNames: (arg) => {
                        const cls = this.statusClass[arg.event.extendedProps.status];
                        return cls ? ['ev', cls] : ['ev'];
                    },
                    eventClick: (info) => {
                        if (info.event.url) return; // FullCalendar membuka url bawaan event
                        const id = info.event.extendedProps.task_id ?? info.event.id;
                        if (id) window.location.href = this.detailUrl.replace('__ID__', id);
                    },
                });
                this.calendar.render();
            },
            prev()  { this.calendar?.prev(); },
            next()  { this.calendar?.next(); },
            today() { this.calendar?.today(); },
            setView(name) { this.view = name; this.calendar?.changeView(name); },
        }"
    >
        {{-- ── Kontrol ─────────────────────────────────────────── --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-ghost h-11 px-4" x-on:click="today()">Hari ini</button>
                <div class="flex gap-1 rounded-full border border-mat-line bg-mat-2 p-1">
                    <button type="button" class="icon-toggle" x-on:click="prev()" aria-label="Bulan sebelumnya">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                    </button>
                    <button type="button" class="icon-toggle" x-on:click="next()" aria-label="Bulan berikutnya">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </button>
                </div>
                <h2 class="ml-2 truncate font-display text-2xl font-bold capitalize tracking-title text-moon sm:text-[28px]"
                    x-text="title" aria-live="polite" style="font-variation-settings: 'wdth' 90">Memuat...</h2>
            </div>

            <div class="tabs self-start md:self-auto" role="group" aria-label="Tampilan kalender">
                <button type="button" class="tab" x-on:click="setView('dayGridMonth')" :aria-pressed="(view === 'dayGridMonth').toString()">Bulan</button>
                <button type="button" class="tab" x-on:click="setView('listMonth')" :aria-pressed="(view === 'listMonth').toString()">Daftar</button>
            </div>
        </div>

        {{-- ── Kalender ────────────────────────────────────────── --}}
        <div class="card-ivory p-3 sm:p-5">
            <div wire:ignore class="cal overflow-x-auto">
                <div x-ref="cal" :class="view === 'listMonth' ? 'min-w-0' : 'min-w-[640px] md:min-w-0'"></div>
            </div>
        </div>

        {{-- ── Keterangan warna ────────────────────────────────── --}}
        <ul class="flex flex-wrap gap-x-6 gap-y-3 text-sm font-semibold text-moon-2" role="list" aria-label="Keterangan warna status">
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-status-avail"></span>Tersedia</li>
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-status-prog"></span>Dikerjakan</li>
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-status-review"></span>Review</li>
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-status-done"></span>Selesai</li>
        </ul>
    </div>
</div>