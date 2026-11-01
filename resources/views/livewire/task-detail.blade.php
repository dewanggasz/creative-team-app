@php
    $me      = Auth::user();
    $canEdit = $me->id === $task->assignee_id
        || $me->id === $task->creator_id
        || $me->hasRole('Super Admin')
        || $me->can('Edit Semua Misi');

    $statusKey = \App\Support\MissionStatus::key($task->status);
    $due       = \Carbon\Carbon::parse($task->due_date)->startOfDay();
    $daysLeft  = (int) now()->startOfDay()->diffInDays($due, false);
    $isDone    = $task->status === 'Completed';

    if ($isDone) {
        $dueHint = null;
    } elseif ($daysLeft > 1) {
        $dueHint = $daysLeft . ' hari lagi';
    } elseif ($daysLeft === 1) {
        $dueHint = 'Besok';
    } elseif ($daysLeft === 0) {
        $dueHint = 'Hari ini';
    } else {
        $dueHint = 'Lewat ' . abs($daysLeft) . ' hari';
    }
    $dueUrgent = ! $isDone && $daysLeft <= 1;

    $rawFiles_ = is_array($task->file_path) ? $task->file_path : [];
    $results   = is_array($task->submission_file_path) ? $task->submission_file_path : [];
    $fileLink  = fn ($fileData) => is_array($fileData) ? ($fileData['url'] ?? '#') : $fileData;
    $initial   = fn ($name) => mb_strtoupper(mb_substr(trim($name), 0, 1));
@endphp

<div class="flex flex-col gap-8 sm:gap-10">

    {{-- ── Kembali ─────────────────────────────────────────────── --}}
    <div>
        <a href="{{ route('missions') }}" wire:navigate class="btn btn-ghost h-11 px-4">
            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
            Papan Misi
        </a>
    </div>

    {{-- ── Pesan ───────────────────────────────────────────────── --}}
    @if (session()->has('message'))
        <div class="flash self-start" role="status">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#DCFCE7] text-[#15803D]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
            </span>
            {{ session('message') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="flash self-start text-[#912018]" role="alert">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#FEE4E2]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
            </span>
            {{ session('error') }}
        </div>
    @endif

    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,400px)_minmax(0,1fr)] lg:gap-10">

        {{-- ══════════ KIRI: kartu misi + file ══════════ --}}
        <aside class="flex flex-col gap-6 lg:sticky lg:top-6">

            <article data-tilt class="card-mission">
                <div class="art h-52" data-status="{{ $statusKey }}">
                    <div class="absolute inset-x-3 top-3 z-10 flex items-start justify-between gap-2">
                        <x-status-pill :status="$task->status" />
                        <span class="token" style="--s: 60px" aria-label="Hadiah {{ $task->reward_coins }} koin">{{ $task->reward_coins }}</span>
                    </div>
                    @if (count($taskPlats))
                        <span class="card-watermark text-[92px]" aria-hidden="true">{{ $taskPlats[0] }}</span>
                    @endif
                </div>

                <div class="flex flex-col gap-5 px-2 pb-2">
                    <div class="flex flex-col gap-3">
                        <h1 class="font-display text-[30px] font-extrabold leading-[1.05] tracking-display sm:text-[34px]" style="font-variation-settings: 'wdth' 88">
                            {{ $task->title }}
                        </h1>
                        @if (count($taskPlats))
                            <ul class="flex flex-wrap gap-2" role="list" aria-label="Platform">
                                @foreach ($taskPlats as $plat)
                                    <li class="rounded-lg bg-ink/5 px-2.5 py-1 text-[13px] font-bold text-ink">{{ $plat }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <dl class="flex flex-col divide-y divide-ink/10 border-y border-ink/10 text-[15px]">
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-semibold text-ink-2">Deadline tayang</dt>
                            <dd class="flex items-center gap-2 text-right font-bold">
                                {{ $due->translatedFormat('j M Y') }}
                                @if ($dueHint)
                                    <span class="rounded-full px-2 py-0.5 text-xs font-extrabold {{ $dueUrgent ? 'bg-[#FEE4E2] text-[#912018]' : 'bg-sky-soft text-ink' }}">{{ $dueHint }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-semibold text-ink-2">Hadiah</dt>
                            <dd class="font-bold">{{ number_format($task->reward_coins, 0, ',', '.') }} koin</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-semibold text-ink-2">Dibuat oleh</dt>
                            <dd class="flex min-w-0 items-center gap-2 font-bold">
                                @if ($task->creator_id && $task->creator)
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-status-review text-xs font-extrabold text-ink">{{ $initial($task->creator->name) }}</span>
                                    <span class="truncate">{{ $task->creator->name }}</span>
                                @else
                                    <span class="font-semibold text-ink-2">Sistem</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="font-semibold text-ink-2">Dikerjakan oleh</dt>
                            <dd class="flex min-w-0 items-center gap-2 font-bold">
                                @if ($task->assignee_id && $task->assignee)
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink text-xs font-extrabold text-ivory">{{ $initial($task->assignee->name) }}</span>
                                    <span class="truncate">{{ $task->assignee->name }}{{ $me->id === $task->assignee_id ? ' (kamu)' : '' }}</span>
                                @else
                                    <span class="font-semibold text-ink-2">Belum diambil</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </article>

            {{-- File --}}
            <section class="panel flex flex-col gap-5 p-6" aria-labelledby="judul-file">
                <h2 id="judul-file" class="font-display text-xl font-bold tracking-title">File</h2>

                <div class="flex flex-col gap-3">
                    <p class="text-sm font-semibold text-moon-2">Bahan mentahan</p>
                    @if (count($rawFiles_))
                        <ul class="flex flex-col gap-2" role="list">
                            @foreach ($rawFiles_ as $i => $fileData)
                                <li>
                                    <a href="{{ $fileLink($fileData) }}" target="_blank" rel="noopener"
                                       class="flex min-h-[48px] items-center justify-between gap-3 rounded-2xl border border-mat-line bg-mat px-4 font-bold text-moon no-underline transition hover:border-sky/50">
                                        <span class="flex items-center gap-3">
                                            <svg class="h-5 w-5 text-sky" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11l-8.5 8.5a5 5 0 01-7-7L14 4a3.5 3.5 0 015 5l-8.5 8.5a2 2 0 01-3-3L15 7"/></svg>
                                            Bahan {{ $i + 1 }}
                                        </span>
                                        <svg class="h-[18px] w-[18px] text-moon-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="rounded-2xl border border-dashed border-moon/20 px-4 py-3 text-sm text-moon-2">Tidak ada bahan mentahan.</p>
                    @endif
                </div>

                @if (in_array($task->status, ['Submitted', 'Completed']))
                    <div class="flex flex-col gap-3 border-t border-mat-line pt-5">
                        <p class="text-sm font-semibold text-moon-2">Hasil karya dari staf</p>
                        @if (count($results))
                            <ul class="flex flex-col gap-2" role="list">
                                @foreach ($results as $i => $fileData)
                                    <li>
                                        <a href="{{ $fileLink($fileData) }}" target="_blank" rel="noopener"
                                           class="flex min-h-[48px] items-center justify-between gap-3 rounded-2xl border border-mat-line bg-mat px-4 font-bold text-moon no-underline transition hover:border-status-done/60">
                                            <span class="flex items-center gap-3">
                                                <svg class="h-5 w-5 text-status-done" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                                Hasil {{ $i + 1 }}
                                            </span>
                                            <svg class="h-[18px] w-[18px] text-moon-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/></svg>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="rounded-2xl border border-dashed border-moon/20 px-4 py-3 text-sm text-moon-2">Dikirim tanpa file.</p>
                        @endif
                    </div>
                @endif
            </section>
        </aside>

        {{-- ══════════ KANAN: ruang kerja ══════════ --}}
        <section class="card-ivory flex flex-col p-6 sm:p-10" aria-labelledby="judul-ruang-kerja"
                 x-data="{
                     copied: false,
                     salin() {
                         const teks = [$wire.caption, $wire.hashtags].filter(Boolean).join('\n\n');
                         navigator.clipboard.writeText(teks).then(() => {
                             this.copied = true;
                             setTimeout(() => this.copied = false, 2000);
                         });
                     }
                 }">
            <div class="mb-8 flex flex-col gap-2">
                <h2 id="judul-ruang-kerja" class="font-display text-[32px] font-extrabold leading-none tracking-display sm:text-[40px]" style="font-variation-settings: 'wdth' 88">Ruang kerja</h2>
                <p class="text-[15px] leading-relaxed text-ink-2">
                    @if ($canEdit)
                        Tulis brief, caption, dan hashtag untuk konten ini. Jangan lupa simpan setelah selesai.
                    @else
                        Kamu bisa membaca isi ruang kerja ini, tapi hanya pembuat, pemegang misi, atau admin yang bisa mengubahnya.
                    @endif
                </p>
            </div>

            <form wire:submit="saveDetails" class="flex flex-1 flex-col gap-6">
                <div class="flex flex-col gap-2">
                    <label for="d-brief" class="field-label">Brief atau deskripsi tugas</label>
                    <textarea id="d-brief" wire:model="description" rows="4" class="field-input"
                              placeholder="Catatan, instruksi, atau konsep konten" @disabled(! $canEdit)></textarea>
                </div>

                <div class="flex flex-col gap-2" x-data="{ n: ($wire.caption || '').length }">
                    <div class="flex items-end justify-between gap-3">
                        <label for="d-caption" class="field-label">Caption media sosial</label>
                        <span class="text-[13px] font-semibold tabular-nums text-ink-2" :class="n > 2200 && 'text-[#B42318]'">
                            <span x-text="n.toLocaleString('id-ID')">0</span> / 2.200
                        </span>
                    </div>
                    <textarea id="d-caption" wire:model="caption" rows="9" class="field-input min-h-[220px] bg-[#FFFCF2]"
                              x-on:input="n = $event.target.value.length"
                              placeholder="Tulis caption yang memikat di sini" @disabled(! $canEdit)></textarea>
                    <p class="text-[13px] text-ink-2">Batas caption Instagram 2.200 karakter.</p>
                </div>

                <div class="flex flex-col gap-2" x-data="{ tags: (($wire.hashtags || '').match(/#[^\s#]+/g) || []).length }">
                    <div class="flex items-end justify-between gap-3">
                        <label for="d-tags" class="field-label">Hashtag</label>
                        <span class="text-[13px] font-semibold tabular-nums text-ink-2"><span x-text="tags">0</span> hashtag</span>
                    </div>
                    <input id="d-tags" type="text" wire:model="hashtags" class="field-input font-semibold text-sky-deep"
                           x-on:input="tags = ($event.target.value.match(/#[^\s#]+/g) || []).length"
                           placeholder="#PromoMurah #DiskonBesar #Gajian" @disabled(! $canEdit)>
                </div>

                <div class="mt-auto flex flex-col gap-3 border-t border-ink/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-semibold text-[#9A3412]" wire:dirty wire:target="description,caption,hashtags">
                        Ada perubahan yang belum disimpan.
                    </p>
                    <span class="hidden sm:block" wire:dirty.remove wire:target="description,caption,hashtags"></span>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <button type="button" class="btn btn-soft" x-on:click="salin()">
                            <svg x-show="!copied" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 011-1h10"/></svg>
                            <svg x-show="copied" x-cloak class="h-5 w-5 text-[#15803D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                            <span x-text="copied ? 'Tersalin' : 'Salin caption'">Salin caption</span>
                        </button>

                        @if ($canEdit)
                            <button type="submit" class="btn btn-sky" wire:loading.attr="disabled" wire:target="saveDetails">
                                <span wire:loading.remove wire:target="saveDetails">Simpan draft</span>
                                <span wire:loading wire:target="saveDetails">Menyimpan...</span>
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </section>
    </div>
</div>