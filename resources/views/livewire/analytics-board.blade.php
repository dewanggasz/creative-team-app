@php
    $periods = [
        'this_week'  => 'Minggu ini',
        'this_month' => 'Bulan ini',
        'all_time'   => 'Sepanjang waktu',
        'custom'     => 'Pilih tanggal',
    ];
    $fmt   = fn ($n) => number_format((float) $n, 0, ',', '.');
    $delta = fn ($n) => ($n > 0 ? '+' : '') . number_format((float) $n, 0, ',', '.');
    $deltaClass = fn ($n) => $n > 0 ? 'delta-up' : ($n < 0 ? 'delta-down' : 'delta-zero');
    $initial = fn ($name) => mb_strtoupper(mb_substr(trim((string) $name), 0, 1));
    // nama class ditulis utuh supaya terbaca oleh Tailwind
    $medalClass = fn ($i) => ['medal-1', 'medal-2', 'medal-3'][$i] ?? 'medal-n';

    $campaigns = [
        ['key' => 'digital',  'label' => 'Sosmed & web',     'icon' => '<rect x="6" y="3" width="12" height="18" rx="2.5"/><path d="M11 17h2"/>'],
        ['key' => 'email',    'label' => 'Email marketing',  'icon' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'],
        ['key' => 'internal', 'label' => 'Desain internal',  'icon' => '<path d="M12 3a9 9 0 100 18c1 0 1.5-.7 1.5-1.5 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.8.7-1.5 1.5-1.5H16a5 5 0 005-5c0-4.4-4-7.8-9-7.8z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10.5" cy="7.5" r="1"/><circle cx="15" cy="8" r="1"/>'],
    ];
@endphp

<div class="flex flex-col gap-12 sm:gap-16">
    @assets
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    @endassets

    {{-- ── Layar tunggu (PDF & AI) ─────────────────────────────── --}}
    <div wire:loading.flex wire:target="exportPDF,generateAIInsight"
         class="fixed inset-0 z-[80] items-center justify-center bg-mat-night/85 p-6 backdrop-blur-sm" role="status" aria-live="assertive">
        <div class="card-ivory flex w-full max-w-sm flex-col items-center gap-4 px-8 py-10 text-center">
            <span class="spinner" aria-hidden="true"></span>
            <div wire:loading.block wire:target="exportPDF">
                <p class="font-display text-2xl font-bold tracking-title">Menyiapkan PDF</p>
                <p class="mt-1 text-[15px] text-ink-2">Menyusun halaman dan grafik laporan.</p>
            </div>
            <div wire:loading.block wire:target="generateAIInsight">
                <p class="font-display text-2xl font-bold tracking-title">AI sedang menganalisis</p>
                <p class="mt-1 text-[15px] text-ink-2">Membaca data dan merumuskan strategi. Bila AI utama sibuk, sistem otomatis beralih ke AI cadangan, jadi bisa butuh hingga satu menit.</p>
            </div>
        </div>
    </div>

    {{-- ── Notifikasi metrik tersimpan ─────────────────────────── --}}
    <div x-data="{ show: false, message: '', t: null, tampil(pesan) { this.message = pesan; this.show = true; clearTimeout(this.t); this.t = setTimeout(() => this.show = false, 3000) } }"
         x-on:metrik-tersimpan.window="tampil('Metrik ' + $event.detail.judul + ' tersimpan.')"
         x-on:notifikasi.window="tampil($event.detail.pesan)"
         x-cloak x-show="show"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="flash fixed bottom-28 left-1/2 z-[60] -translate-x-1/2 sm:bottom-32" role="status">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#DCFCE7] text-[#15803D]">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
        </span>
        <span x-text="message"></span>
    </div>

    {{-- ── Judul & periode ─────────────────────────────────────── --}}
    <section class="flex flex-col gap-8 pt-4 sm:pt-8">
        <div>
            <h1 class="display-page text-moon">Analitik</h1>
            <p class="lede mt-5">Kinerja tim, perolehan koin, dan hasil kampanye dalam satu halaman.</p>
        </div>

        @if (session()->has('error'))
            <div class="flash self-start text-[#912018]" role="alert">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#FEE4E2]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                </span>
                {{ session('error') }}
            </div>
        @endif

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="tabs" role="group" aria-label="Periode data">
                    @foreach ($periods as $value => $label)
                        <button type="button" class="tab" wire:click="$set('filterPeriod', '{{ $value }}')"
                                aria-pressed="{{ $filterPeriod === $value ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>

                @if ($filterPeriod === 'custom')
                    <div class="date-range w-full sm:w-auto sm:min-w-[340px]" role="group" aria-label="Rentang tanggal">
                        <x-date-field model="startDate" label="Dari" max="endDate" />
                        <span class="grid w-8 shrink-0 place-items-center text-moon-2" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </span>
                        <x-date-field model="endDate" label="Sampai" min="startDate" />
                    </div>
                @endif
            </div>

            @if ($isSuperAdmin)
                <button type="button" class="btn btn-sky shrink-0" wire:click="exportPDF" wire:loading.attr="disabled" wire:target="exportPDF">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg>
                    Unduh laporan PDF
                </button>
            @endif
        </div>
    </section>

    <div wire:loading.class="opacity-60" wire:target="filterPeriod,startDate,endDate" class="flex flex-col gap-12 transition-opacity sm:gap-16">

        {{-- ══════════ 1. KAMPANYE ══════════ --}}
        <section class="flex flex-col gap-6" aria-labelledby="judul-kampanye">
            <h2 id="judul-kampanye" class="section-title">Kampanye</h2>

            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($campaigns as $c)
                    @php $s = $stats[$c['key']]; @endphp
                    <div class="panel flex flex-col gap-5">
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-sky/15 text-sky" aria-hidden="true">
                                <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $c['icon'] !!}</svg>
                            </span>
                            <h3 class="font-bold text-moon">{{ $c['label'] }}</h3>
                        </div>
                        <p class="flex items-baseline gap-2">
                            <span class="stat-number text-5xl text-moon">{{ $fmt($s['total']) }}</span>
                            <span class="text-[15px] text-moon-2">misi</span>
                        </p>
                        <dl class="grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-mat px-2 py-2">
                                <dd class="stat-number text-xl text-moon">{{ $fmt($s['available']) }}</dd>
                                <dt class="mt-1 flex items-center justify-center gap-1 text-xs text-moon-2"><span class="h-1.5 w-1.5 rounded-full bg-status-avail"></span>Tersedia</dt>
                            </div>
                            <div class="rounded-xl bg-mat px-2 py-2">
                                <dd class="stat-number text-xl text-moon">{{ $fmt($s['progress']) }}</dd>
                                <dt class="mt-1 flex items-center justify-center gap-1 text-xs text-moon-2"><span class="h-1.5 w-1.5 rounded-full bg-status-prog"></span>Proses</dt>
                            </div>
                            <div class="rounded-xl bg-mat px-2 py-2">
                                <dd class="stat-number text-xl text-moon">{{ $fmt($s['completed']) }}</dd>
                                <dt class="mt-1 flex items-center justify-center gap-1 text-xs text-moon-2"><span class="h-1.5 w-1.5 rounded-full bg-status-done"></span>Selesai</dt>
                            </div>
                        </dl>
                        @if ($c['key'] === 'email')
                            <p class="mt-auto rounded-xl border border-mat-line px-3 py-2 text-center text-sm text-moon-2">
                                <b class="font-bold text-moon">{{ $fmt($s['sent']) }}</b> email terkirim
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="panel flex flex-col gap-4">
                    <h3 class="font-bold text-moon">Distribusi konten per platform</h3>
                    <div class="relative h-[280px] w-full min-w-0" wire:ignore>
                        <canvas id="contentCountChart" aria-label="Grafik distribusi konten per platform" role="img"></canvas>
                    </div>
                </div>
                <div class="panel flex flex-col gap-4">
                    <h3 class="font-bold text-moon">Rata-rata engagement rate (%)</h3>
                    <div class="relative h-[280px] w-full min-w-0" wire:ignore>
                        <canvas id="erChart" aria-label="Grafik rata-rata engagement rate per platform" role="img"></canvas>
                    </div>
                </div>
            </div>
        </section>

        {{-- ══════════ 2. KINERJA TIM ══════════ --}}
        <section class="flex flex-col gap-6" aria-labelledby="judul-kinerja">
            <h2 id="judul-kinerja" class="section-title">{{ $isSuperAdmin ? 'Kinerja tim' : 'Kinerjamu' }}</h2>

            @if ($isSuperAdmin)
                <div class="panel flex flex-col gap-6">
                    <p class="text-[15px] text-moon-2">Klik nama untuk melihat riwayat pendapatannya.</p>

                    @if (count($topPlayers))
                        <ol class="grid gap-3 md:grid-cols-2 xl:grid-cols-3" role="list">
                            @foreach ($topPlayers as $index => $player)
                                @php $isSelected = $selectedUserId === $player->id; @endphp
                                <li wire:key="player-{{ $player->id }}">
                                    <button type="button"
                                            wire:click="selectUser({{ $isSelected ? 'null' : $player->id }})"
                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                            class="flex w-full items-center gap-4 rounded-2xl border px-4 py-3 text-left transition {{ $isSelected ? 'border-sky bg-sky/10' : 'border-mat-line bg-mat hover:border-sky/40' }}">
                                        <span class="medal {{ $medalClass($index) }}" aria-label="Peringkat {{ $index + 1 }}">{{ $index + 1 }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-bold text-moon">{{ $player->name }}</span>
                                            <span class="block text-[13px] text-moon-2">{{ $fmt($player->completed_tasks) }} misi selesai</span>
                                        </span>
                                        <span class="shrink-0 text-right">
                                            <span class="stat-number block text-xl {{ $deltaClass($player->period_coins) }}">{{ $delta($player->period_coins) }}</span>
                                            <span class="block text-xs text-moon-2">koin</span>
                                        </span>
                                    </button>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="rounded-2xl border border-dashed border-moon/20 px-4 py-10 text-center text-[15px] text-moon-2">Belum ada misi selesai atau pergerakan koin di periode ini.</p>
                    @endif

                    {{-- Riwayat pendapatan --}}
                    @if ($selectedUserHistory)
                        <div class="flex flex-col gap-4 border-t border-mat-line pt-6">
                            <div class="flex items-center justify-between gap-4">
                                <h3 class="font-display text-xl font-bold tracking-title">Riwayat pendapatan: {{ $selectedUserName }}</h3>
                                <button type="button" class="icon-toggle shrink-0" wire:click="selectUser(null)" aria-label="Tutup riwayat">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                </button>
                            </div>

                            <ul class="flex flex-col gap-2" role="list">
                                @forelse ($selectedUserHistory as $item)
                                    @php
                                        $isTask = $item->type === 'Task';
                                        $isPositive = $item->coins > 0;
                                    @endphp
                                    <li class="flex items-center gap-4 rounded-2xl bg-mat px-4 py-3">
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $isTask ? 'bg-sky/15 text-sky' : ($isPositive ? 'bg-status-done/15 text-status-done' : 'bg-[#FF9C8F]/15 text-[#FF9C8F]') }}" aria-hidden="true">
                                            @if ($isTask)
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M9 8h6M9 12h6"/></svg>
                                            @elseif ($isPositive)
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                                            @else
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14"/></svg>
                                            @endif
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-semibold leading-snug text-moon">{{ $item->title }}</span>
                                            <span class="block text-[13px] text-moon-2">
                                                {{ $isTask ? 'Hadiah misi' : 'Penyesuaian manual' }},
                                                {{ \Carbon\Carbon::parse($item->date)->translatedFormat('j M Y, H.i') }}
                                            </span>
                                        </span>
                                        <span class="stat-number shrink-0 text-lg {{ $deltaClass($item->coins) }}">{{ $delta($item->coins) }}</span>
                                    </li>
                                @empty
                                    <li class="rounded-2xl border border-dashed border-moon/20 px-4 py-8 text-center text-[15px] text-moon-2">Belum ada riwayat pendapatan.</li>
                                @endforelse
                            </ul>

                            {{ $selectedUserHistory->links('partials.pagination', ['scrollTo' => false]) }}
                        </div>
                    @endif
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="panel flex flex-col gap-3">
                        <span class="flex items-center gap-2 text-[15px] font-semibold text-moon-2"><span class="h-2.5 w-2.5 rounded-full bg-status-done"></span>Misi selesai</span>
                        <span class="stat-number text-5xl text-moon">{{ $fmt($myStats['completed']) }}</span>
                    </div>
                    <div class="panel flex flex-col gap-3">
                        <span class="flex items-center gap-2 text-[15px] font-semibold text-moon-2"><span class="h-2.5 w-2.5 rounded-full bg-status-prog"></span>Misi aktif</span>
                        <span class="stat-number text-5xl text-moon">{{ $fmt($myStats['in_progress'] + $myStats['submitted']) }}</span>
                    </div>
                    <div class="panel flex flex-col gap-3">
                        <span class="flex items-center gap-2 text-[15px] font-semibold text-moon-2"><span class="token" style="--s: 20px" aria-hidden="true"></span>Koin diperoleh</span>
                        <span class="stat-number text-5xl text-gold">{{ $fmt($myStats['total_earned']) }}</span>
                    </div>
                </div>
            @endif
        </section>

        {{-- ══════════ 3. PAPAN KOIN (admin) ══════════ --}}
        @if ($isSuperAdmin)
            @php
                $topEarners = $topPlayers->take(3);
                $topEarnerIds = $topEarners->pluck('id')->toArray();
                $bottomPlayers = collect($topPlayers)
                    ->reject(fn ($p) => in_array($p->id, $topEarnerIds))
                    ->sortBy('period_coins')->take(3)->values();
            @endphp

            <section class="flex flex-col gap-6" aria-labelledby="judul-koin">
                <h2 id="judul-koin" class="section-title">Papan koin</h2>

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="panel flex flex-col gap-4">
                        <h3 class="flex items-center gap-2 font-bold text-moon">
                            <svg class="h-5 w-5 text-status-done" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l6-6 4 4 8-8M15 7h6v6"/></svg>
                            Pendapatan tertinggi
                        </h3>
                        <ul class="flex flex-col gap-2" role="list">
                            @forelse ($topEarners as $idx => $p)
                                <li class="flex items-center gap-3 rounded-2xl bg-mat px-4 py-3">
                                    <span class="medal {{ $medalClass($idx) }} h-8 w-8 text-sm">{{ $idx + 1 }}</span>
                                    <span class="min-w-0 flex-1 truncate font-semibold text-moon">{{ $p->name }}</span>
                                    <span class="stat-number text-lg {{ $deltaClass($p->period_coins) }}">{{ $delta($p->period_coins) }}</span>
                                </li>
                            @empty
                                <li class="px-4 py-6 text-center text-[15px] text-moon-2">Belum ada pendapatan koin.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="panel flex flex-col gap-4">
                        <h3 class="flex items-center gap-2 font-bold text-moon">
                            <svg class="h-5 w-5 text-[#FF9C8F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7l6 6 4-4 8 8M15 17h6v-6"/></svg>
                            Perlu dukungan
                        </h3>
                        <ul class="flex flex-col gap-2" role="list">
                            @forelse ($bottomPlayers as $p)
                                <li class="flex items-center gap-3 rounded-2xl bg-mat px-4 py-3">
                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-moon/10 text-sm font-bold text-moon">{{ $initial($p->name) }}</span>
                                    <span class="min-w-0 flex-1 truncate font-semibold text-moon">{{ $p->name }}</span>
                                    <span class="stat-number text-lg {{ $deltaClass($p->period_coins) }}">{{ $delta($p->period_coins) }}</span>
                                </li>
                            @empty
                                <li class="px-4 py-6 text-center text-[15px] text-moon-2">Semua anggota sudah masuk daftar pendapatan tertinggi.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="panel flex flex-col gap-4">
                    <h3 class="font-bold text-moon">Perolehan koin per anggota</h3>
                    <div class="relative h-[300px] w-full min-w-0" wire:ignore>
                        <canvas id="coinChart" aria-label="Grafik batang perolehan koin per anggota" role="img"></canvas>
                    </div>
                </div>
            </section>
        @endif

        {{-- ══════════ 4. DETAIL METRIK KONTEN (sosial media) ══════════ --}}
        <section class="flex flex-col gap-6" aria-labelledby="judul-metrik">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="judul-metrik" class="section-title">Detail metrik konten</h2>
                    <p class="mt-2 text-[15px] text-moon-2">
                        {{ $isSuperAdmin
                            ? 'Khusus misi sosial media. Isi angka dari setiap platform, lalu simpan per konten.'
                            : 'Hasil konten dari misi sosial media.' }}
                    </p>
                </div>
                @php
                    $platformChoices = ['All' => 'Semua platform']
                        + collect($socialPlatforms)->mapWithKeys(fn ($p) => [$p => $p])->all();
                @endphp
                <x-select-menu model="filterPlatform" label="Platform" class="w-full sm:w-60" :options="$platformChoices">
                    <x-slot:icon>
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16l-6 8v5l-4 2v-7z"/></svg>
                    </x-slot:icon>
                </x-select-menu>
            </div>

            <div wire:loading.class="opacity-60" wire:target="filterPlatform" class="flex flex-col gap-4 transition-opacity">
                @forelse ($paginatedTasksForMetrics as $task)
                    @php
                        $hasSocial = count(array_intersect($task->parsed_platforms, $socialPlatforms)) > 0;
                        $erGood = $task->calculated_er > 3;
                    @endphp
                    <article wire:key="metric-{{ $task->id }}"
                             class="card-ivory grid gap-6 p-5 sm:p-6 {{ $isSuperAdmin ? 'lg:grid-cols-[minmax(0,300px)_minmax(0,1fr)]' : '' }}">

                        {{-- Info konten --}}
                        <div class="flex flex-col gap-3">
                            <h3 class="font-display text-xl font-bold leading-tight tracking-title">{{ $task->title }}</h3>
                            <p class="text-sm text-ink-2">PIC: <span class="font-semibold text-ink">{{ $task->assignee?->name ?? 'Mantan player' }}</span></p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($task->parsed_platforms as $p)
                                    <span class="rounded-lg bg-ink/5 px-2.5 py-1 text-[13px] font-bold text-ink">{{ $p }}</span>
                                @endforeach
                            </div>
                            <div class="mt-1 flex items-center gap-3 rounded-2xl px-4 py-3 {{ $hasSocial && $erGood ? 'bg-[#DCFCE7]' : 'bg-ink/5' }}">
                                <span class="text-sm font-semibold text-ink-2">ER rata-rata</span>
                                <span class="stat-number ml-auto text-2xl {{ $hasSocial && $erGood ? 'text-[#15803D]' : 'text-ink' }}">
                                    {{ $hasSocial ? $task->calculated_er . '%' : '–' }}
                                </span>
                            </div>
                        </div>

                        {{-- Input metrik (admin) --}}
                        @if ($isSuperAdmin)
                            <div class="flex flex-col gap-3">
                                @foreach ($task->parsed_platforms as $plat)
                                    @if (in_array($plat, $socialPlatforms))
                                        <fieldset class="rounded-2xl border border-ink/10 p-4">
                                            <legend class="sr-only">Metrik {{ $plat }}</legend>
                                            <div class="mb-3 flex items-center justify-between gap-3">
                                                <span class="font-bold text-ink">{{ $plat }}</span>
                                                <span class="rounded-full bg-ink/5 px-2.5 py-1 text-xs font-bold text-ink-2">ER {{ $task->platform_ers[$plat] ?? 0 }}%</span>
                                            </div>
                                            <div class="grid grid-cols-3 gap-3">
                                                @foreach (['views' => 'Views', 'likes' => 'Likes', 'comments' => 'Komentar'] as $field => $label)
                                                    <div class="flex flex-col gap-1.5">
                                                        <label for="m-{{ $task->id }}-{{ \Illuminate\Support\Str::slug($plat) }}-{{ $field }}" class="text-xs font-bold text-ink-2">{{ $label }}</label>
                                                        <input id="m-{{ $task->id }}-{{ \Illuminate\Support\Str::slug($plat) }}-{{ $field }}"
                                                               type="number" min="0" inputmode="numeric"
                                                               wire:model="metrics.{{ $task->id }}.{{ $plat }}.{{ $field }}"
                                                               class="field-input h-11 px-3 text-center tabular-nums">
                                                    </div>
                                                @endforeach
                                            </div>
                                        </fieldset>
                                    @endif
                                @endforeach

                                <button type="button" class="btn btn-ink self-end"
                                        wire:click="saveMetrics({{ $task->id }})" wire:loading.attr="disabled" wire:target="saveMetrics({{ $task->id }})">
                                    <span wire:loading.remove wire:target="saveMetrics({{ $task->id }})">Simpan metrik</span>
                                    <span wire:loading wire:target="saveMetrics({{ $task->id }})">Menyimpan...</span>
                                </button>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-card border border-dashed border-moon/25 px-6 py-16 text-center">
                        <p class="font-display text-[26px] font-bold tracking-title">Belum ada data</p>
                        <p class="mx-auto mt-2 max-w-[40ch] text-[15px] text-moon-2">Tidak ada konten sosial media yang cocok dengan periode atau platform ini.</p>
                    </div>
                @endforelse
            </div>

            {{ $paginatedTasksForMetrics->links('partials.pagination', ['scrollTo' => false]) }}
        </section>

        {{-- ══════════ 5. DETAIL KONTEN (non sosial media) ══════════ --}}
        <section class="flex flex-col gap-6" aria-labelledby="judul-konten">
            <div>
                <h2 id="judul-konten" class="section-title">Detail konten</h2>
                <p class="mt-2 text-[15px] text-moon-2">Misi selain sosial media: email, website, desain internal, dan print out.</p>
            </div>

            <div class="flex flex-col gap-4">
                @forelse ($paginatedKontenTasks as $task)
                    @php
                        $hasEmail = in_array('Email', $task->konten_platforms, true);
                        $withInput = $isSuperAdmin && $hasEmail;
                    @endphp
                    <article wire:key="konten-{{ $task->id }}"
                             class="card-ivory grid gap-6 p-5 sm:p-6 {{ $withInput ? 'lg:grid-cols-[minmax(0,300px)_minmax(0,1fr)]' : '' }}">

                        {{-- Info konten --}}
                        <div class="flex flex-col gap-3">
                            <h3 class="font-display text-xl font-bold leading-tight tracking-title">{{ $task->title }}</h3>
                            <p class="text-sm text-ink-2">PIC: <span class="font-semibold text-ink">{{ $task->assignee?->name ?? 'Mantan player' }}</span></p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($task->konten_platforms as $p)
                                    <span class="rounded-lg bg-ink/5 px-2.5 py-1 text-[13px] font-bold text-ink">{{ $p }}</span>
                                @endforeach
                            </div>
                            <div class="mt-1 flex items-center gap-3 rounded-2xl bg-ink/5 px-4 py-3">
                                @if ($hasEmail)
                                    <span class="text-sm font-semibold text-ink-2">Email terkirim</span>
                                    <span class="stat-number ml-auto text-2xl text-ink">{{ $fmt($task->email_sent) }}</span>
                                @else
                                    <span class="text-sm font-semibold text-ink-2">Deadline</span>
                                    <span class="ml-auto font-bold text-ink">{{ $task->due_date ? \Carbon\Carbon::parse($task->due_date)->translatedFormat('j M Y') : '–' }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Input email terkirim (admin, hanya misi Email) --}}
                        @if ($withInput)
                            <div class="flex flex-col gap-3">
                                <div class="flex flex-col gap-3 rounded-2xl border border-ink/10 bg-gold/10 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <label for="k-{{ $task->id }}-email" class="font-bold text-ink">Email terkirim</label>
                                    <input id="k-{{ $task->id }}-email" type="number" min="0" inputmode="numeric"
                                           wire:model="metrics.{{ $task->id }}.Email.sent"
                                           class="field-input h-11 px-3 text-center tabular-nums sm:w-40">
                                </div>

                                <button type="button" class="btn btn-ink self-end"
                                        wire:click="saveMetrics({{ $task->id }})" wire:loading.attr="disabled" wire:target="saveMetrics({{ $task->id }})">
                                    <span wire:loading.remove wire:target="saveMetrics({{ $task->id }})">Simpan</span>
                                    <span wire:loading wire:target="saveMetrics({{ $task->id }})">Menyimpan...</span>
                                </button>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-card border border-dashed border-moon/25 px-6 py-16 text-center">
                        <p class="font-display text-[26px] font-bold tracking-title">Belum ada data</p>
                        <p class="mx-auto mt-2 max-w-[40ch] text-[15px] text-moon-2">Belum ada misi non sosial media yang selesai di periode ini.</p>
                    </div>
                @endforelse
            </div>

            {{ $paginatedKontenTasks->links('partials.pagination', ['scrollTo' => false]) }}
        </section>

        {{-- ══════════ 6. INSIGHT AI (admin) ══════════ --}}
        @if ($isSuperAdmin)
            <section class="card-ivory flex flex-col gap-6 p-6 sm:p-10" aria-labelledby="judul-ai">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 id="judul-ai" class="font-display text-[28px] font-extrabold leading-tight tracking-display sm:text-[34px]" style="font-variation-settings: 'wdth' 88">Insight strategis</h2>
                            <span class="rounded-full bg-sky-soft px-3 py-1 text-xs font-bold text-ink">Didukung Gemini</span>
                        </div>
                        <p class="mt-2 max-w-[56ch] text-[15px] leading-relaxed text-ink-2">AI membaca data di halaman ini lalu menuliskan masalah dan solusinya. Kamu tetap bisa mengedit hasilnya sebelum diekspor.</p>
                    </div>
                    <button type="button" class="btn btn-sky shrink-0" wire:click="generateAIInsight"
                            @if ($aiIssue || $aiSolution) wire:confirm="Insight yang sudah ada, termasuk hasil editmu, akan diganti. Lanjutkan?" @endif
                            wire:loading.attr="disabled" wire:target="generateAIInsight">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/></svg>
                        {{ ($aiIssue || $aiSolution) ? 'Buat ulang insight' : 'Buat insight' }}
                    </button>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="flex flex-col gap-2">
                        <label for="ai-issue" class="field-label">Masalah yang ditemukan</label>
                        <textarea id="ai-issue" wire:model="aiIssue" rows="8" class="field-input" placeholder="AI akan menuliskan masalah dan tren di sini. Bisa diedit manual."></textarea>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="ai-solution" class="field-label">Solusi strategis</label>
                        <textarea id="ai-solution" wire:model="aiSolution" rows="8" class="field-input" placeholder="AI akan menuliskan strategi dan solusi di sini. Bisa diedit manual."></textarea>
                    </div>
                </div>

                <div class="flex flex-col gap-4 border-t border-ink/10 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-col gap-1 text-sm text-ink-2">
                        @if ($aiMeta)
                            <p>{{ $aiMeta }}</p>
                        @endif
                        <p>Catatan ini ikut masuk ke halaman terakhir laporan PDF.</p>
                        <p wire:dirty wire:target="aiIssue,aiSolution" class="font-semibold text-[#912018]" role="status">
                            Ada perubahan yang belum disimpan. Simpan dulu sebelum mengganti periode.
                        </p>
                    </div>
                    <button type="button" class="btn btn-ink shrink-0 self-start sm:self-auto"
                            wire:click="saveInsight" wire:loading.attr="disabled" wire:target="saveInsight">
                        <span wire:loading.remove wire:target="saveInsight">Simpan catatan</span>
                        <span wire:loading wire:target="saveInsight">Menyimpan...</span>
                    </button>
                </div>
            </section>
        @endif
    </div>

    {{-- ── Data grafik (diperbarui Livewire setiap ada perubahan) ── --}}
    <script type="application/json" id="chartLabelsData">{!! json_encode($chartLabels) !!}</script>
    <script type="application/json" id="chartCountsData">{!! json_encode($chartContentCount) !!}</script>
    <script type="application/json" id="chartErsData">{!! json_encode($chartER) !!}</script>
    @if ($isSuperAdmin)
        <script type="application/json" id="coinLabelsData">{!! json_encode($topPlayers->pluck('name')) !!}</script>
        <script type="application/json" id="coinValuesData">{!! json_encode($topPlayers->pluck('period_coins')) !!}</script>
    @endif

    <div class="hidden" x-data="{
        charts: {},
        init() {
            if (! window.Chart) { setTimeout(() => this.init(), 50); return; }

            Chart.defaults.font.family = 'Figtree, system-ui, sans-serif';
            Chart.defaults.font.weight = 600;
            Chart.defaults.color = '#A3B8D6';
            Chart.defaults.borderColor = 'rgba(200, 225, 255, 0.10)';

            this.render();
            Livewire.hook('commit', ({ succeed }) => {
                succeed(() => setTimeout(() => this.render(), 150));
            });
        },
        read(id) {
            const el = document.getElementById(id);
            return el ? JSON.parse(el.textContent) : null;
        },
        draw(id, config) {
            if (this.charts[id]) { this.charts[id].destroy(); delete this.charts[id]; }
            const ctx = document.getElementById(id);
            if (ctx) this.charts[id] = new Chart(ctx, config);
        },
        render() {
            const labels = this.read('chartLabelsData') || [];
            const counts = this.read('chartCountsData') || [];
            const ers    = this.read('chartErsData') || [];
            const tooltip = { backgroundColor: '#FBFAF7', titleColor: '#0E2240', bodyColor: '#0E2240', padding: 12, cornerRadius: 12, displayColors: false };
            const grid = { color: 'rgba(200, 225, 255, 0.08)' };

            if (labels.length) {
                this.draw('contentCountChart', {
                    type: 'doughnut',
                    data: { labels, datasets: [{ data: counts,
                        backgroundColor: ['#7CC4FF', '#B583FF', '#FF8A3D', '#34D399', '#FFC94A', '#5B8CFF', '#F472B6'],
                        borderColor: '#15304F', borderWidth: 4, hoverOffset: 6 }] },
                    options: { responsive: true, maintainAspectRatio: false, resizeDelay: 100, cutout: '64%',
                        plugins: { tooltip, legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', padding: 16 } } } },
                });
                this.draw('erChart', {
                    type: 'bar',
                    data: { labels, datasets: [{ label: 'ER rata-rata (%)', data: ers, backgroundColor: '#7CC4FF', hoverBackgroundColor: '#D4E9FF', borderRadius: 8, barPercentage: 0.6 }] },
                    options: { responsive: true, maintainAspectRatio: false, resizeDelay: 100,
                        plugins: { tooltip, legend: { display: false } },
                        scales: { y: { beginAtZero: true, grid, border: { display: false } }, x: { grid: { display: false } } } },
                });
            }

            const coinLabels = this.read('coinLabelsData');
            const coinData   = this.read('coinValuesData');
            if (coinLabels && coinLabels.length) {
                this.draw('coinChart', {
                    type: 'bar',
                    data: { labels: coinLabels, datasets: [{ label: 'Koin', data: coinData,
                        backgroundColor: coinData.map(v => v < 0 ? '#FF9C8F' : '#FFC94A'), borderRadius: 8, barPercentage: 0.6 }] },
                    options: { responsive: true, maintainAspectRatio: false, resizeDelay: 100,
                        plugins: { tooltip, legend: { display: false } },
                        scales: { y: { grid, border: { display: false } }, x: { grid: { display: false } } } },
                });
            }
        },
    }"></div>
</div>