@php
    $initials = fn ($name) => collect(explode(' ', trim((string) $name)))
        ->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: '?';
    $fmt = fn ($n) => number_format((float) $n, 0, ',', '.');
@endphp

<div x-data="{
        q: '',
        match(name, email) {
            const s = this.q.trim().toLowerCase();
            return ! s || name.toLowerCase().includes(s) || email.toLowerCase().includes(s);
        },
        confirm: null,   // { type: 'reset' | 'delete', id, name }
     }"
     class="flex flex-col gap-10 sm:gap-12">

    {{-- ── Judul ───────────────────────────────────────────────── --}}
    <section class="flex flex-col gap-6 pt-4 sm:flex-row sm:items-end sm:justify-between sm:pt-8">
        <div>
            <h1 class="display-page text-moon">Crew</h1>
            <p class="lede mt-5">Kelola anggota tim, peran, hak akses, dan saldo koin mereka.</p>
        </div>
        <button type="button" class="btn btn-sky shrink-0 self-start sm:self-auto" wire:click="openAddModal">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah anggota
        </button>
    </section>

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

    <div class="flex flex-col gap-6">
        {{-- ── Cari ────────────────────────────────────────────── --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-sm">
                <label for="cari-crew" class="sr-only">Cari anggota</label>
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-moon-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input id="cari-crew" type="search" x-model="q" placeholder="Cari nama atau email"
                       class="select-dark w-full cursor-text pl-12 pr-4 placeholder:text-moon-2/70">
            </div>
            <p class="text-sm text-moon-2">{{ $fmt(count($users)) }} anggota</p>
        </div>

        {{-- ── Kartu anggota ───────────────────────────────────── --}}
        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @forelse ($users as $user)
                @php
                    $roleName = $user->roles->pluck('name')->first();
                    $isSuperRole = $roleName === 'Super Admin';
                    $isMe = $user->id === Auth::id();
                @endphp
                <li wire:key="user-{{ $user->id }}"
                    x-show="match(@js($user->name), @js($user->email))"
                    class="card-ivory flex flex-col gap-5 p-5">

                    <div class="flex items-start gap-4">
                        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl font-display text-xl font-extrabold {{ $isSuperRole ? 'bg-gold text-gold-ink' : 'bg-ink text-ivory' }}" aria-hidden="true">
                            {{ $initials($user->name) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-xl font-bold leading-tight tracking-title">{{ $user->name }}</p>
                            <p class="truncate text-sm text-ink-2">{{ $user->email }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $isSuperRole ? 'bg-gold/25 text-gold-ink' : 'bg-ink/5 text-ink' }}">{{ $roleName ?? 'Tanpa peran' }}</span>
                                @if ($isMe)
                                    <span class="rounded-full bg-sky-soft px-2.5 py-1 text-xs font-bold text-ink">Ini kamu</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-2xl bg-ink/5 px-4 py-3">
                        <span class="token" style="--s: 32px" aria-hidden="true">C</span>
                        <span class="stat-number text-2xl">{{ $fmt($user->coins) }}</span>
                        <span class="text-sm text-ink-2">koin</span>
                    </div>

                    @unless ($isMe)
                        <div class="mt-auto flex gap-2">
                            <button type="button" class="btn btn-ink flex-1 px-3" wire:click="openCoinModal({{ $user->id }})">Atur koin</button>
                            <button type="button" class="btn btn-line flex-1 px-3" wire:click="openPermissionModal({{ $user->id }})">Hak akses</button>

                            {{-- Menu lainnya --}}
                            <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                <button type="button" class="btn btn-line btn-icon" x-on:click="open = !open"
                                        :aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="true"
                                        aria-label="Aksi lain untuk {{ $user->name }}">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
                                </button>
                                <div x-cloak x-show="open" x-transition.origin.bottom.right
                                     class="menu-panel bottom-full top-auto mb-2 mt-0 w-56 border border-ink/10">
                                    <button type="button" class="menu-item" x-on:click="open = false" wire:click="openHistoryModal({{ $user->id }})">
                                        <svg class="h-5 w-5 text-ink-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 103-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>
                                        Riwayat koin
                                    </button>
                                    <button type="button" class="menu-item"
                                            x-on:click="open = false; confirm = { type: 'reset', id: {{ $user->id }}, name: @js($user->name) }">
                                        <svg class="h-5 w-5 text-ink-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3"/></svg>
                                        Reset kata sandi
                                    </button>
                                    <button type="button" class="menu-item text-[#B42318]"
                                            x-on:click="open = false; confirm = { type: 'delete', id: {{ $user->id }}, name: @js($user->name) }">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 002 2h8a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>
                                        Keluarkan dari tim
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endunless
                </li>
            @empty
                <li class="col-span-full rounded-card border border-dashed border-moon/25 px-6 py-16 text-center">
                    <p class="font-display text-[26px] font-bold tracking-title">Belum ada anggota lain</p>
                    <p class="mx-auto mt-2 max-w-[40ch] text-[15px] text-moon-2">Tambahkan anggota pertama untuk mulai membagikan misi.</p>
                </li>
            @endforelse
        </ul>
    </div>

    {{-- ══════════ MODAL: Tambah anggota ══════════ --}}
    @if ($showAddModal)
        <div class="modal-backdrop" x-data x-on:keydown.escape.window="$wire.closeAddModal()" x-on:click.self="$wire.closeAddModal()">
            <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="judul-tambah" x-trap.noscroll="true">
                <form wire:submit="createPlayer" class="flex min-h-0 flex-col">
                    <div class="modal-head">
                        <div>
                            <h2 id="judul-tambah" class="modal-title">Tambah anggota</h2>
                            <p class="mt-1 text-[15px] text-ink-2">Buatkan akun untuk anggota tim barumu.</p>
                        </div>
                        <button type="button" class="modal-close" wire:click="closeAddModal" aria-label="Tutup">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div class="flex flex-col gap-2">
                            <label for="u-name" class="field-label">Nama lengkap</label>
                            <input id="u-name" type="text" wire:model="name" class="field-input" placeholder="Budi Santoso" autocomplete="off" @error('name') aria-invalid="true" @enderror>
                            <x-input-error :messages="$errors->get('name')" />
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="u-email" class="field-label">Email untuk login</label>
                            <input id="u-email" type="email" wire:model="email" class="field-input" placeholder="budi@kantor.com" autocomplete="off" @error('email') aria-invalid="true" @enderror>
                            <x-input-error :messages="$errors->get('email')" />
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="u-role" class="field-label">Peran</label>
                            <select id="u-role" wire:model="selectedRole" class="field-input cursor-pointer" @error('selectedRole') aria-invalid="true" @enderror>
                                <option value="">Pilih peran</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('selectedRole')" />
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="u-pass" class="field-label">Kata sandi sementara</label>
                            <input id="u-pass" type="text" wire:model="password" class="field-input" placeholder="Minimal 6 karakter" autocomplete="off" @error('password') aria-invalid="true" @enderror>
                            <p class="text-[13px] text-ink-2">Minta anggota menggantinya di Pengaturan akun setelah login pertama.</p>
                            <x-input-error :messages="$errors->get('password')" />
                        </div>
                    </div>

                    <div class="modal-foot">
                        <button type="button" class="btn btn-soft" wire:click="closeAddModal">Batal</button>
                        <button type="submit" class="btn btn-sky" wire:loading.attr="disabled" wire:target="createPlayer">
                            <span wire:loading.remove wire:target="createPlayer">Buat akun</span>
                            <span wire:loading wire:target="createPlayer">Membuat akun...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════ MODAL: Atur koin ══════════ --}}
    @if ($showCoinModal)
        <div class="modal-backdrop" x-data x-on:keydown.escape.window="$wire.closeCoinModal()" x-on:click.self="$wire.closeCoinModal()">
            <div class="modal-panel max-w-md" role="dialog" aria-modal="true" aria-labelledby="judul-koin" x-trap.noscroll="true">
                <form wire:submit="processCoinTransaction" class="flex min-h-0 flex-col">
                    <div class="modal-head">
                        <div>
                            <h2 id="judul-koin" class="modal-title">Atur koin</h2>
                            <p class="mt-1 text-[15px] text-ink-2">Untuk <b class="font-bold text-ink">{{ $selectedPlayerName }}</b></p>
                        </div>
                        <button type="button" class="modal-close" wire:click="closeCoinModal" aria-label="Tutup">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="modal-body">
                        <fieldset class="flex flex-col gap-2">
                            <legend class="field-label mb-2">Tindakan</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="check-tile justify-center">
                                    <input type="radio" wire:model.live="coinAction" value="add" class="sr-only">
                                    <svg class="h-5 w-5 text-[#15803D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                    Tambah (bonus)
                                </label>
                                <label class="check-tile justify-center">
                                    <input type="radio" wire:model.live="coinAction" value="deduct" class="sr-only">
                                    <svg class="h-5 w-5 text-[#B42318]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                                    Kurangi (penalti)
                                </label>
                            </div>
                        </fieldset>

                        <div class="flex flex-col gap-2">
                            <label for="c-amount" class="field-label">Jumlah koin</label>
                            <div class="relative">
                                <span class="token pointer-events-none absolute left-2 top-1/2 -translate-y-1/2" style="--s: 30px" aria-hidden="true">C</span>
                                <input id="c-amount" type="number" min="1" inputmode="numeric" wire:model="coinAmount" class="field-input pl-12 text-lg font-bold tabular-nums" placeholder="0" @error('coinAmount') aria-invalid="true" @enderror>
                            </div>
                            <x-input-error :messages="$errors->get('coinAmount')" />
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="c-desc" class="field-label">Alasan</label>
                            <input id="c-desc" type="text" wire:model="coinDescription" class="field-input" placeholder="Contoh: Bonus konten viral" @error('coinDescription') aria-invalid="true" @enderror>
                            <p class="text-[13px] text-ink-2">Wajib diisi. Alasan ini tercatat di riwayat koin anggota.</p>
                            <x-input-error :messages="$errors->get('coinDescription')" />
                        </div>
                    </div>

                    <div class="modal-foot">
                        <button type="button" class="btn btn-soft" wire:click="closeCoinModal">Batal</button>
                        <button type="submit" class="btn {{ $coinAction === 'add' ? 'btn-done' : 'btn-danger' }}" wire:loading.attr="disabled" wire:target="processCoinTransaction">
                            <span wire:loading.remove wire:target="processCoinTransaction">{{ $coinAction === 'add' ? 'Tambahkan koin' : 'Kurangi koin' }}</span>
                            <span wire:loading wire:target="processCoinTransaction">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════ MODAL: Riwayat koin ══════════ --}}
    @if ($showHistoryModal)
        <div class="modal-backdrop" x-data x-on:keydown.escape.window="$wire.closeHistoryModal()" x-on:click.self="$wire.closeHistoryModal()">
            <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="judul-riwayat" x-trap.noscroll="true">
                <div class="modal-head">
                    <div>
                        <h2 id="judul-riwayat" class="modal-title">Riwayat koin</h2>
                        <p class="mt-1 text-[15px] text-ink-2">{{ $selectedPlayerName }}</p>
                    </div>
                    <button type="button" class="modal-close" wire:click="closeHistoryModal" aria-label="Tutup">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>

                <div class="modal-body pb-6">
                    <ul class="flex flex-col gap-2" role="list">
                        @forelse ($historyLogs as $log)
                            @php $isPositive = $log['amount'] > 0; @endphp
                            <li class="flex items-start gap-3 rounded-2xl bg-ink/5 p-4">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $isPositive ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEE4E2] text-[#B42318]' }}" aria-hidden="true">
                                    @if ($isPositive)
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                                    @else
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M5 12h14"/></svg>
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold leading-snug">{{ $log['description'] ?: 'Tanpa catatan' }}</p>
                                    <p class="mt-0.5 text-[13px] text-ink-2">
                                        {{ $log['source_type'] }}, {{ \Carbon\Carbon::parse($log['created_at'])->translatedFormat('j M Y, H.i') }}
                                    </p>
                                </div>
                                <span class="stat-number shrink-0 text-lg {{ $isPositive ? 'text-[#15803D]' : 'text-[#B42318]' }}">
                                    {{ $isPositive ? '+' : '' }}{{ $fmt($log['amount']) }}
                                </span>
                            </li>
                        @empty
                            <li class="rounded-2xl border border-dashed border-ink/20 px-4 py-10 text-center text-[15px] text-ink-2">Belum ada riwayat transaksi koin.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ MODAL: Hak akses ══════════ --}}
    @if ($showPermissionModal)
        <div class="modal-backdrop" x-data x-on:keydown.escape.window="$wire.closePermissionModal()" x-on:click.self="$wire.closePermissionModal()">
            <div class="modal-panel max-w-xl" role="dialog" aria-modal="true" aria-labelledby="judul-akses" x-trap.noscroll="true">
                <form wire:submit="savePermissions" class="flex min-h-0 flex-col">
                    <div class="modal-head">
                        <div>
                            <h2 id="judul-akses" class="modal-title">Hak akses</h2>
                            <p class="mt-1 text-[15px] text-ink-2">Pilih akses khusus untuk <b class="font-bold text-ink">{{ $selectedPlayerName }}</b>.</p>
                        </div>
                        <button type="button" class="modal-close" wire:click="closePermissionModal" aria-label="Tutup">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div class="modal-body">
                        <fieldset>
                            <legend class="sr-only">Daftar hak akses</legend>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($allPermissions as $perm)
                                    <label class="check-tile">
                                        <input type="checkbox" wire:model="userPermissions" value="{{ $perm->name }}" class="field-checkbox">
                                        <span class="leading-tight">{{ $perm->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    <div class="modal-foot">
                        <button type="button" class="btn btn-soft" wire:click="closePermissionModal">Batal</button>
                        <button type="submit" class="btn btn-sky" wire:loading.attr="disabled" wire:target="savePermissions">
                            <span wire:loading.remove wire:target="savePermissions">Simpan akses</span>
                            <span wire:loading wire:target="savePermissions">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ══════════ MODAL: Konfirmasi reset sandi / keluarkan ══════════ --}}
    <div x-cloak x-show="confirm !== null" x-transition.opacity class="modal-backdrop"
         x-on:keydown.escape.window="confirm = null" x-on:click.self="confirm = null">
        <div class="modal-panel max-w-md" role="alertdialog" aria-modal="true" aria-labelledby="judul-konfirmasi" aria-describedby="isi-konfirmasi"
             x-trap.noscroll="confirm !== null">
            <div class="modal-head">
                <h2 id="judul-konfirmasi" class="modal-title"
                    x-text="confirm?.type === 'delete' ? 'Keluarkan dari tim?' : 'Reset kata sandi?'"></h2>
            </div>
            <div class="modal-body pb-6">
                <p id="isi-konfirmasi" class="text-[15px] leading-relaxed text-ink-2">
                    <template x-if="confirm?.type === 'reset'">
                        <span>Kata sandi <b class="font-bold text-ink" x-text="confirm.name"></b> akan diganti menjadi <b class="font-bold text-ink">Player123!</b> Beri tahu anggota ini supaya segera menggantinya.</span>
                    </template>
                    <template x-if="confirm?.type === 'delete'">
                        <span>Akun <b class="font-bold text-ink" x-text="confirm.name"></b> beserta seluruh datanya akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.</span>
                    </template>
                </p>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-soft" x-on:click="confirm = null">Batal</button>
                <button type="button" class="btn"
                        :class="confirm?.type === 'delete' ? 'btn-danger' : 'btn-ink'"
                        x-on:click="confirm.type === 'delete' ? $wire.deletePlayer(confirm.id) : $wire.resetPassword(confirm.id); confirm = null"
                        x-text="confirm?.type === 'delete' ? 'Ya, keluarkan' : 'Ya, reset sandi'"></button>
            </div>
        </div>
    </div>
</div>