@php
    $me         = Auth::user();
    $isSuper    = $me->hasRole('Super Admin');
    $canCreate  = $isSuper || $me->can('Buat Misi');
    $canApprove = $isSuper || $me->can('Approve Misi');
    $canRevise  = $isSuper || $me->can('Minta Revisi');
    $isList     = $viewType === 'list';

    $filters = [
        'all'         => ['Semua', null],
        'Available'   => ['Tersedia', 'bg-status-avail'],
        'In Progress' => ['Dikerjakan', 'bg-status-prog'],
        'Submitted'   => ['Review', 'bg-status-review'],
        'Completed'   => ['Selesai', 'bg-status-done'],
    ];
    $platformOptions = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Website', 'Email', 'Internal Design', 'Print Out'];

    $fileLink = fn ($fileData) => is_array($fileData) ? ($fileData['url'] ?? '#') : $fileData;
@endphp

<div x-data="{ createOpen: false, deleteId: null, deleteTitle: '' }"
     x-on:close-create.window="createOpen = false"
     class="flex flex-col gap-10 sm:gap-12">

    {{-- ── Judul ───────────────────────────────────────────────── --}}
    <section class="pt-4 sm:pt-8">
        <h1 class="display-page text-moon">Papan Misi</h1>
        <p class="lede mt-5">Pilih kartu, selesaikan misinya, dan kumpulkan koin untuk membuka hadiah minggu ini.</p>
    </section>

    {{-- ── Pesan ───────────────────────────────────────────────── --}}
    @if (session()->has('message'))
        {{-- tutup modal "Buat Misi" kalau baru saja berhasil --}}
        <div x-init="$dispatch('close-create')" class="flash self-start" role="status">
            <span class="token" style="--s: 36px" aria-hidden="true">C</span>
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

    <div class="flex flex-col gap-6">
        {{-- ── Kontrol ─────────────────────────────────────────── --}}
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="tabs" role="group" aria-label="Filter status misi">
                @foreach ($filters as $value => [$label, $dot])
                    <button type="button" class="tab"
                            wire:click="$set('filterStatus', '{{ $value }}')"
                            aria-pressed="{{ $filterStatus === $value ? 'true' : 'false' }}">
                        @if ($dot)
                            <span class="tab-dot {{ $dot }}"></span>
                        @endif
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-3">
                <x-select-menu model="sortDeadline" label="Urutkan" class="min-w-0 flex-1 lg:w-60 lg:flex-none"
                               :options="['asc' => 'Deadline terdekat', 'desc' => 'Deadline terjauh']">
                    <x-slot:icon>
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4v16M3 16l4 4 4-4M17 20V4M13 8l4-4 4 4"/></svg>
                    </x-slot:icon>
                </x-select-menu>

                <div class="flex shrink-0 gap-1 rounded-full border border-mat-line bg-mat-2 p-1" role="group" aria-label="Tampilan">
                    <button type="button" class="icon-toggle" wire:click="$set('viewType', 'grid')"
                            aria-pressed="{{ $isList ? 'false' : 'true' }}" aria-label="Tampilan kartu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg>
                    </button>
                    <button type="button" class="icon-toggle" wire:click="$set('viewType', 'list')"
                            aria-pressed="{{ $isList ? 'true' : 'false' }}" aria-label="Tampilan daftar">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01"/></svg>
                    </button>
                </div>

                @if ($canCreate)
                    <button type="button" class="btn btn-gold shrink-0 max-sm:w-12 max-sm:px-0" x-on:click="createOpen = true" aria-label="Buat misi baru">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        <span class="max-sm:hidden">Buat Misi</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- ── Kartu misi ──────────────────────────────────────── --}}
        <div wire:loading.class="opacity-60" wire:target="filterStatus,sortDeadline,viewType,gotoPage,nextPage,previousPage"
             class="transition-opacity {{ $isList ? 'flex flex-col gap-4' : 'grid gap-6 sm:grid-cols-2 lg:grid-cols-3' }}">

            @forelse ($tasks as $task)
                @php
                    $statusKey = \App\Support\MissionStatus::key($task->status);
                    $plats     = is_array($task->platform) ? $task->platform : (json_decode($task->platform, true) ?? []);
                    $rawFiles_ = is_array($task->file_path) ? $task->file_path : [];
                    $results   = is_array($task->submission_file_path) ? $task->submission_file_path : [];
                    $assignee  = $task->assignee_id ? ($task->assignee?->name ?? 'Mantan player') : null;
                    $isMine    = $me->id === $task->assignee_id;
                @endphp

                <article wire:key="task-{{ $task->id }}" data-tilt
                         class="card-mission deal {{ $isList ? 'md:flex-row md:items-stretch' : '' }}"
                         style="--i: {{ $loop->index }}">

                    {{-- Gambar kartu: motif status + koin hadiah --}}
                    <div class="art shrink-0 {{ $isList ? 'h-36 md:h-auto md:min-h-[176px] md:w-56' : 'h-40' }}" data-status="{{ $statusKey }}">
                        <div class="absolute inset-x-3 top-3 z-10 flex items-start justify-between gap-2">
                            <x-status-pill :status="$task->status" />
                            <span class="token" style="--s: 52px" aria-label="Hadiah {{ $task->reward_coins }} koin">{{ $task->reward_coins }}</span>
                        </div>
                        @if (count($plats))
                            <span class="card-watermark" aria-hidden="true">{{ $plats[0] }}</span>
                        @endif
                    </div>

                    {{-- Isi kartu --}}
                    <div class="flex flex-1 flex-col gap-3 px-2 pb-2 {{ $isList ? 'md:py-2' : '' }}">
                        <h2 class="font-display text-2xl font-bold leading-[1.1] tracking-title" style="font-variation-settings: 'wdth' 90">
                            <a href="{{ route('mission.detail', $task->id) }}" wire:navigate class="text-ink no-underline hover:underline hover:decoration-2 hover:underline-offset-4">
                                {{ $task->title }}
                            </a>
                        </h2>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm font-semibold text-ink-2">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg>
                                Tayang {{ \Carbon\Carbon::parse($task->due_date)->translatedFormat('j M') }}
                            </span>
                            @if (count($plats))
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12V4h8l9 9-8 8z"/><circle cx="7.5" cy="8.5" r="1"/></svg>
                                    {{ implode(', ', $plats) }}
                                </span>
                            @endif
                        </div>

                        {{-- Catatan revisi dari atasan --}}
                        @if ($task->status === 'In Progress' && $task->revision_notes)
                            <div class="note note-revision">
                                <svg class="mt-px h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 4l-8 14a2 2 0 001.7 3h16a2 2 0 001.7-3l-8-14a2 2 0 00-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>
                                <span><b class="font-extrabold">Revisi:</b> {{ $task->revision_notes }}</span>
                            </div>
                        @endif

                        {{-- Catatan dari staf --}}
                        @if ($task->submission_notes && in_array($task->status, ['Submitted', 'Completed', 'In Progress']))
                            <div class="note note-info">
                                <svg class="mt-px h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 01-11.6 7.1L4 20l1-4.6A8 8 0 1121 12z"/></svg>
                                <span><b class="font-extrabold">Catatan staf:</b> {{ $task->submission_notes }}</span>
                            </div>
                        @endif

                        {{-- File mentahan & hasil karya --}}
                        @if (count($rawFiles_) || ($task->status === 'Submitted' && ($canApprove || $canRevise) && count($results)))
                            <div class="flex flex-wrap gap-2">
                                @foreach ($rawFiles_ as $i => $fileData)
                                    <a href="{{ $fileLink($fileData) }}" target="_blank" rel="noopener" class="chip-link">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11l-8.5 8.5a5 5 0 01-7-7L14 4a3.5 3.5 0 015 5l-8.5 8.5a2 2 0 01-3-3L15 7"/></svg>
                                        Bahan {{ $i + 1 }}
                                    </a>
                                @endforeach
                                @if ($task->status === 'Submitted' && ($canApprove || $canRevise))
                                    @foreach ($results as $i => $fileData)
                                        <a href="{{ $fileLink($fileData) }}" target="_blank" rel="noopener" class="chip-link bg-status-review/20 hover:bg-status-review/30">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Hasil {{ $i + 1 }}
                                        </a>
                                    @endforeach
                                @endif
                            </div>
                        @endif

                        {{-- Pemegang misi --}}
                        <div class="flex items-center gap-2 text-sm font-semibold text-ink-2">
                            @if ($assignee)
                                <span class="grid h-[26px] w-[26px] place-items-center rounded-full bg-ink text-xs font-extrabold text-ivory">{{ mb_strtoupper(mb_substr($assignee, 0, 1)) }}</span>
                                {{ $assignee }}{{ $isMine ? ' (kamu)' : '' }}
                            @else
                                Belum ada yang mengambil
                            @endif
                        </div>

                        {{-- Aksi --}}
                        <div class="mt-auto flex flex-wrap gap-2 pt-2">
                            <a href="{{ route('mission.detail', $task->id) }}" wire:navigate class="btn btn-line">Detail</a>

                            @if ($task->status === 'Available')
                                <button type="button" class="btn btn-ink flex-1"
                                        wire:click="takeMission({{ $task->id }})" wire:loading.attr="disabled" wire:target="takeMission({{ $task->id }})">
                                    Ambil Misi
                                </button>

                            @elseif ($task->status === 'In Progress')
                                @if ($isMine)
                                    <button type="button" class="btn btn-prog flex-1" wire:click="openSubmitModal({{ $task->id }})">
                                        Kumpulkan Hasil
                                    </button>
                                @else
                                    <span class="btn btn-soft flex-1 cursor-default">Dikerjakan {{ $assignee }}</span>
                                @endif

                            @elseif ($task->status === 'Submitted')
                                @if ($canApprove)
                                    <button type="button" class="btn btn-done flex-1"
                                            wire:click="approveMission({{ $task->id }})" wire:loading.attr="disabled" wire:target="approveMission({{ $task->id }})">
                                        Setujui
                                    </button>
                                @endif
                                @if ($canRevise)
                                    <button type="button" class="btn btn-line" wire:click="openRevisionModal({{ $task->id }})">Revisi</button>
                                @endif
                                @if (! $canApprove && ! $canRevise)
                                    <span class="btn btn-soft flex-1 cursor-default">Menunggu review</span>
                                @endif

                            @elseif ($task->status === 'Completed')
                                <span class="btn btn-soft flex-1 cursor-default">Selesai, +{{ $task->reward_coins }} koin</span>
                            @endif

                            @if ($isSuper)
                                <button type="button" class="btn btn-line btn-icon text-[#B42318]"
                                        x-on:click="deleteId = {{ $task->id }}; deleteTitle = @js($task->title)"
                                        aria-label="Hapus misi {{ $task->title }}">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 002 2h8a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-card border border-dashed border-moon/25 px-6 py-16 text-center">
                    <p class="font-display text-[26px] font-bold tracking-title">Belum ada kartu di sini</p>
                    <p class="mx-auto mt-2 max-w-[40ch] text-[15px] text-moon-2">Tidak ada misi yang cocok dengan filter ini. Coba pilih status lain.</p>
                </div>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $tasks->links('partials.pagination', ['scrollTo' => false]) }}
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════
         MODAL: Buat misi (dibuka di sisi browser, tanpa reload)
         ══════════════════════════════════════════════════════════ --}}
    @if ($canCreate)
        <div x-cloak x-show="createOpen" x-transition.opacity class="modal-backdrop"
             x-on:keydown.escape.window="createOpen = false" x-on:click.self="createOpen = false">
            <div class="modal-panel max-w-xl" role="dialog" aria-modal="true" aria-labelledby="judul-buat-misi"
                 x-show="createOpen" x-trap.noscroll="createOpen"
                 x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0">
                <form wire:submit="createMission" class="flex min-h-0 flex-col">
                    <div class="modal-head">
                        <div>
                            <h2 id="judul-buat-misi" class="modal-title">Buat misi baru</h2>
                            <p class="mt-1 text-[15px] text-ink-2">Kartu ini langsung muncul di Papan Misi untuk semua player.</p>
                        </div>
                        <button type="button" class="modal-close" x-on:click="createOpen = false" aria-label="Tutup">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="flex flex-col gap-2">
                            <label for="m-title" class="field-label">Judul misi</label>
                            <input id="m-title" type="text" wire:model="title" class="field-input" placeholder="Contoh: Newsletter Gajian"
                                   @error('title') aria-invalid="true" @enderror>
                            <x-input-error :messages="$errors->get('title')" />
                        </div>

                        <fieldset class="flex flex-col gap-2">
                            <legend class="field-label mb-2">Target platform <span class="font-semibold text-ink-2">(boleh lebih dari satu)</span></legend>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                @foreach ($platformOptions as $plat)
                                    <label class="check-tile">
                                        <input type="checkbox" wire:model="platform" value="{{ $plat }}" class="field-checkbox">
                                        <span class="leading-tight">{{ $plat }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('platform')" />
                        </fieldset>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <label for="m-reward" class="field-label">Hadiah koin</label>
                                <div class="relative">
                                    <span class="token pointer-events-none absolute left-2 top-1/2 -translate-y-1/2" style="--s: 30px" aria-hidden="true">C</span>
                                    <input id="m-reward" type="number" min="0" inputmode="numeric" wire:model="reward_coins" class="field-input pl-12"
                                           @error('reward_coins') aria-invalid="true" @enderror>
                                </div>
                                <x-input-error :messages="$errors->get('reward_coins')" />
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="m-due" class="field-label">Deadline tayang</label>
                                {{-- Ikon kalender dibuat sendiri: ikon bawaan browser sering tidak tampil. --}}
                                <div class="relative"
                                     x-data="{ openPicker() { const el = this.$refs.due; try { el.showPicker(); } catch (e) { el.focus(); } } }">
                                    <input id="m-due" type="date" wire:model="due_date" x-ref="due"
                                           class="field-input pr-12 [&::-webkit-calendar-picker-indicator]:hidden"
                                           @error('due_date') aria-invalid="true" @enderror>
                                    <button type="button"
                                            class="absolute right-2 top-1/2 grid h-9 w-9 -translate-y-1/2 place-items-center rounded-xl text-ink-2 transition hover:bg-ink/5 hover:text-ink"
                                            aria-label="Pilih tanggal"
                                            x-on:click="openPicker()">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('due_date')" />
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <span class="field-label">File mentahan</span>
                            <label class="relative flex min-h-[96px] cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-ink/20 bg-white px-4 py-4 text-center transition hover:border-sky-deep hover:bg-sky-soft/30">
                                <input type="file" multiple wire:model="rawFiles" class="sr-only">
                                <span class="text-[15px] font-bold text-ink" wire:loading.remove wire:target="rawFiles">
                                    @if (count($rawFiles) > 0)
                                        {{ count($rawFiles) }} file siap diunggah
                                    @else
                                        Klik untuk memilih file
                                    @endif
                                </span>
                                <span class="text-[15px] font-bold text-ink" wire:loading wire:target="rawFiles">Mengunggah ke server...</span>
                                <span class="text-[13px] text-ink-2">Boleh lebih dari satu file</span>
                            </label>
                            
                            {{-- MUNCULKAN PREVIEW DAFTAR FILE MENTAHAN --}}
                            @if (count($rawFiles) > 0)
                                <div class="mt-1 flex flex-col gap-2 max-h-40 overflow-y-auto pr-1">
                                    @foreach ($rawFiles as $index => $file)
                                        <div class="flex items-center justify-between rounded-xl border border-ink/10 bg-ink/5 p-2 px-3 shadow-sm">
                                            <span class="flex flex-1 items-center gap-2 overflow-hidden text-[13px] font-semibold text-ink">
                                                <svg class="h-4 w-4 shrink-0 text-ink-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                                <span class="truncate">{{ $file->getClientOriginalName() }}</span>
                                            </span>
                                            <button type="button" wire:click.prevent="removeRawFile({{ $index }})" class="ml-3 shrink-0 rounded-lg p-1 text-ink-2 hover:bg-[#FEE4E2] hover:text-[#B42318] transition" aria-label="Batal upload">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            
                            <x-input-error :messages="array_merge($errors->get('rawFiles'), $errors->get('rawFiles.*') ? \Illuminate\Support\Arr::flatten($errors->get('rawFiles.*')) : [])" />
                        </div>
                    </div>

                    <div class="modal-foot">
                        <button type="button" class="btn btn-soft" x-on:click="createOpen = false">Batal</button>
                        <button type="submit" class="btn btn-gold" wire:loading.attr="disabled" wire:target="createMission,rawFiles">
                            <span wire:loading.remove wire:target="createMission">Terbitkan misi</span>
                            <span wire:loading wire:target="createMission">Menerbitkan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════
         MODAL: Kumpulkan hasil
         ══════════════════════════════════════════════════════════ --}}
    @if ($showSubmitModal)
        <div class="modal-backdrop" x-data x-on:keydown.escape.window="$wire.closeSubmitModal()" x-on:click.self="$wire.closeSubmitModal()">
            <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="judul-kumpul" x-trap.noscroll="true">
                <form wire:submit="submitMission" class="flex min-h-0 flex-col">
                    <div class="modal-head">
                        <div>
                            <h2 id="judul-kumpul" class="modal-title">Kumpulkan hasil</h2>
                            <p class="mt-1 text-[15px] text-ink-2">File akan langsung terkirim ke Google Drive untuk direview.</p>
                        </div>
                        <button type="button" class="modal-close" wire:click="closeSubmitModal" aria-label="Tutup">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="modal-body">
                        @if (in_array('Email', $selectedTaskPlatforms))
                            <div class="flex flex-col gap-2 rounded-2xl bg-gold/15 p-4">
                                <label for="s-email" class="field-label">Jumlah email terkirim</label>
                                <input id="s-email" type="number" min="0" inputmode="numeric" wire:model="email_sent" class="field-input" placeholder="Contoh: 1500"
                                       @error('email_sent') aria-invalid="true" @enderror>
                                <x-input-error :messages="$errors->get('email_sent')" />
                            </div>
                        @endif

                        <div class="flex flex-col gap-2">
                            <span class="field-label">File hasil karya</span>
                            <label class="relative flex min-h-[96px] cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-ink/20 bg-white px-4 py-4 text-center transition hover:border-sky-deep hover:bg-sky-soft/30">
                                <input type="file" multiple wire:model="submissionFiles" class="sr-only">
                                <span class="text-[15px] font-bold text-ink" wire:loading.remove wire:target="submissionFiles">
                                    @if (! empty($submissionFiles))
                                        {{ count($submissionFiles) }} file siap dikirim
                                    @else
                                        Klik untuk memilih file
                                    @endif
                                </span>
                                <span class="text-[15px] font-bold text-ink" wire:loading wire:target="submissionFiles">Mengunggah ke server...</span>
                                <span class="text-[13px] text-ink-2">Boleh lebih dari satu file</span>
                            </label>

                            {{-- MUNCULKAN PREVIEW DAFTAR HASIL KARYA --}}
                            @if (! empty($submissionFiles))
                                <div class="mt-1 flex flex-col gap-2 max-h-40 overflow-y-auto pr-1">
                                    @foreach ($submissionFiles as $index => $file)
                                        <div class="flex items-center justify-between rounded-xl border border-ink/10 bg-ink/5 p-2 px-3 shadow-sm">
                                            <span class="flex flex-1 items-center gap-2 overflow-hidden text-[13px] font-semibold text-ink">
                                                <svg class="h-4 w-4 shrink-0 text-ink-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                                <span class="truncate">{{ $file->getClientOriginalName() }}</span>
                                            </span>
                                            <button type="button" wire:click.prevent="removeSubmissionFile({{ $index }})" class="ml-3 shrink-0 rounded-lg p-1 text-ink-2 hover:bg-[#FEE4E2] hover:text-[#B42318] transition" aria-label="Batal upload">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            
                            <x-input-error :messages="array_merge($errors->get('submissionFiles'), $errors->get('submissionFiles.*') ? \Illuminate\Support\Arr::flatten($errors->get('submissionFiles.*')) : [])" />
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="s-notes" class="field-label">Catatan <span class="font-semibold text-ink-2">(opsional)</span></label>
                            <textarea id="s-notes" wire:model="submissionNotes" rows="3" class="field-input" placeholder="Hal yang perlu diketahui reviewer"></textarea>
                        </div>
                    </div>

                    <div class="modal-foot">
                        <button type="button" class="btn btn-soft" wire:click="closeSubmitModal">Batal</button>
                        <button type="submit" class="btn btn-prog" wire:loading.attr="disabled" wire:target="submitMission,submissionFiles">
                            <span wire:loading.remove wire:target="submitMission">Kirim untuk review</span>
                            <span wire:loading wire:target="submitMission">Mengirim...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════
         MODAL: Minta revisi
         ══════════════════════════════════════════════════════════ --}}
    @if ($showRevisionModal)
        <div class="modal-backdrop" x-data x-on:keydown.escape.window="$wire.closeRevisionModal()" x-on:click.self="$wire.closeRevisionModal()">
            <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="judul-revisi" x-trap.noscroll="true">
                <form wire:submit="requestRevision" class="flex min-h-0 flex-col">
                    <div class="modal-head">
                        <div>
                            <h2 id="judul-revisi" class="modal-title">Minta revisi</h2>
                            <p class="mt-1 text-[15px] text-ink-2">Misi kembali ke status Dikerjakan, dan catatanmu tampil di kartunya.</p>
                        </div>
                        <button type="button" class="modal-close" wire:click="closeRevisionModal" aria-label="Tutup">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="flex flex-col gap-2">
                            <label for="r-notes" class="field-label">Catatan untuk staf</label>
                            <textarea id="r-notes" wire:model="revisionNotes" rows="4" class="field-input" placeholder="Jelaskan bagian yang perlu diperbaiki"
                                      @error('revisionNotes') aria-invalid="true" @enderror></textarea>
                            <x-input-error :messages="$errors->get('revisionNotes')" />
                        </div>
                    </div>

                    <div class="modal-foot">
                        <button type="button" class="btn btn-soft" wire:click="closeRevisionModal">Batal</button>
                        <button type="submit" class="btn btn-danger" wire:loading.attr="disabled" wire:target="requestRevision">
                            <span wire:loading.remove wire:target="requestRevision">Kembalikan ke staf</span>
                            <span wire:loading wire:target="requestRevision">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════
         MODAL: Konfirmasi hapus (pengganti dialog bawaan browser)
         ══════════════════════════════════════════════════════════ --}}
    @if ($isSuper)
        <div x-cloak x-show="deleteId !== null" x-transition.opacity class="modal-backdrop"
             x-on:keydown.escape.window="deleteId = null" x-on:click.self="deleteId = null">
            <div class="modal-panel max-w-md" role="alertdialog" aria-modal="true" aria-labelledby="judul-hapus" aria-describedby="isi-hapus"
                 x-trap.noscroll="deleteId !== null">
                <div class="modal-head">
                    <h2 id="judul-hapus" class="modal-title">Hapus misi ini?</h2>
                </div>
                <div class="modal-body pb-6">
                    <p id="isi-hapus" class="text-[15px] leading-relaxed text-ink-2">
                        Misi <b class="font-bold text-ink" x-text="'“' + deleteTitle + '”'"></b> akan dihapus permanen,
                        termasuk semua filenya di Google Drive. Tindakan ini tidak bisa dibatalkan.
                    </p>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-soft" x-on:click="deleteId = null">Batal</button>
                    <button type="button" class="btn btn-danger" x-on:click="$wire.deleteMission(deleteId); deleteId = null">Ya, hapus misi</button>
                </div>
            </div>
        </div>
    @endif
</div>