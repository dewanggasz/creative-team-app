@php
    $firstName = \Illuminate\Support\Str::of(Auth::user()->name)->trim()->explode(' ')->first();
    $target    = max(1, (int) $targetMilestone);
    $current   = min((int) $currentProgress, $target);
    $remaining = max(0, $target - $current);
    $showNodes = $target <= 8; // lebih dari 8 langkah: pakai progress bar biasa
@endphp

<div class="flex flex-col gap-12 sm:gap-16">

    {{-- ── Sapaan ──────────────────────────────────────────────── --}}
    <section>
        <p class="mb-4 text-[15px] font-semibold text-sky">{{ now()->translatedFormat('l, j F Y') }}</p>
        <h1 class="display-page text-moon">Halo, {{ $firstName }}.</h1>
        <p class="lede mt-5">Ini ringkasan minggumu: progres milestone, absen harian, dan misi yang sedang kamu kerjakan.</p>
    </section>

    @if (session()->has('message'))
        <div class="flash self-start" role="status">
            <span class="token" style="--s: 36px" aria-hidden="true">C</span>
            {{ session('message') }}
        </div>
    @endif

    {{-- ── Milestone & absen harian ────────────────────────────── --}}
    <section class="grid gap-6 lg:grid-cols-[1.45fr_1fr]" aria-label="Milestone dan absen harian">

        {{-- Milestone mingguan --}}
        <div class="panel flex flex-col gap-6">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-[15px] font-bold text-moon-2">Milestone minggu ini</h2>
                <p class="font-display text-[40px] font-extrabold leading-none tracking-display tabular-nums text-moon">
                    {{ $current }}<span class="font-semibold text-moon-2">/{{ $target }}</span>
                </p>
            </div>

            @if ($showNodes)
                <div class="track" aria-hidden="true">
                    @for ($i = 1; $i <= $target; $i++)
                        @if ($i <= $current)
                            <span class="token" style="--s: 34px">{{ $i }}</span>
                        @else
                            <span class="track-node-empty"></span>
                        @endif
                        <span class="track-line {{ $i < $current || ($i === $current && $current === $target) ? 'is-on' : '' }}"></span>
                    @endfor
                    <span class="track-chest {{ $canClaimPrize ? 'is-open' : '' }}">
                        <svg class="h-[26px] w-[26px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h16v9a1 1 0 01-1 1H5a1 1 0 01-1-1z"/><path d="M4 10V8a4 4 0 014-4h8a4 4 0 014 4v2"/><path d="M10 13h4v3h-4z"/></svg>
                    </span>
                </div>
            @else
                <div class="h-3 overflow-hidden rounded-full bg-moon/15" aria-hidden="true">
                    <div class="h-full rounded-full bg-gold transition-[width] duration-700 ease-out" style="width: {{ (int) $progressPercentage }}%"></div>
                </div>
            @endif

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[15px] leading-relaxed text-moon" role="status">
                    @if ($canClaimPrize)
                        Peti hadiah sudah terbuka. Klaim hadiahmu sekarang!
                    @elseif ($remaining > 0)
                        Selesaikan <b class="font-bold text-gold">{{ $remaining }} misi lagi</b> untuk membuka peti hadiah.
                    @else
                        Hadiah minggu ini sudah kamu klaim. Sampai jumpa minggu depan!
                    @endif
                </p>

                @if ($canClaimPrize)
                    <button type="button" wire:click="claimPrize" wire:loading.attr="disabled" wire:target="claimPrize" class="btn btn-gold shrink-0">
                        <span wire:loading.remove wire:target="claimPrize">Buka peti hadiah</span>
                        <span wire:loading wire:target="claimPrize">Membuka...</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Absen harian --}}
        <div class="card-ivory flex flex-col gap-4 p-3">
            <div class="art h-28" data-status="{{ $dailyClaimed ? 'done' : 'avail' }}">
                <div class="absolute inset-x-3 top-3 z-10 flex items-start justify-between">
                    <span class="status-pill">{{ $dailyClaimed ? 'Sudah absen' : 'Belum absen' }}</span>
                    <span class="token" style="--s: 48px" aria-label="Hadiah 20 koin">20</span>
                </div>
            </div>
            <div class="flex flex-1 flex-col gap-3 px-2 pb-2">
                <h2 class="font-display text-2xl font-bold leading-tight tracking-title" style="font-variation-settings: 'wdth' 90">Absen harian</h2>
                <p class="text-[15px] leading-relaxed text-ink-2">Klaim 20 koin setiap hari. Kesempatan baru dibuka lagi besok.</p>

                <div class="mt-auto pt-2">
                    @if ($dailyClaimed)
                        <button type="button" disabled class="btn w-full bg-ink/5 text-ink-2">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            Sudah diklaim hari ini
                        </button>
                    @else
                        <button type="button" wire:click="claimDaily" wire:loading.attr="disabled" wire:target="claimDaily" class="btn btn-gold w-full">
                            <span wire:loading.remove wire:target="claimDaily">Klaim 20 koin</span>
                            <span wire:loading wire:target="claimDaily">Mengklaim...</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ── Misi aktif ──────────────────────────────────────────── --}}
    <section class="flex flex-col gap-6" aria-labelledby="judul-misi-saya">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="judul-misi-saya" class="section-title">Misi milikmu</h2>
            <a href="{{ route('missions') }}" class="btn btn-ghost h-11 px-5">
                Buka Papan Misi
                <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>

        @if (count($myMissions) === 0)
            <div class="rounded-card border border-dashed border-moon/25 px-6 py-16 text-center">
                <p class="font-display text-[26px] font-bold tracking-title">Belum ada misi</p>
                <p class="mx-auto mt-2 max-w-[40ch] text-[15px] text-moon-2">Ambil kartu pertamamu di Papan Misi dan mulai kumpulkan koin.</p>
            </div>
        @else
            <ul class="grid gap-4 md:grid-cols-2" role="list">
                @foreach ($myMissions as $mission)
                    <li wire:key="dash-mission-{{ $mission->id }}">
                        <a href="{{ route('mission.detail', $mission->id) }}"
                           class="card-ivory group flex items-center gap-4 p-3 pr-5 no-underline transition-shadow duration-300 hover:shadow-card-hover">
                            <span class="art h-20 w-20 shrink-0" data-status="{{ \App\Support\MissionStatus::key($mission->status) }}" aria-hidden="true"></span>

                            <span class="flex min-w-0 flex-1 flex-col items-start gap-2">
                                <x-status-pill :status="$mission->status" class="h-7 text-xs" />
                                <span class="w-full truncate font-display text-lg font-bold leading-tight tracking-title text-ink group-hover:underline group-hover:decoration-2 group-hover:underline-offset-4">
                                    {{ $mission->title }}
                                </span>
                            </span>

                            <span class="token" style="--s: 44px" aria-label="Hadiah {{ $mission->reward_coins }} koin">{{ $mission->reward_coins }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>