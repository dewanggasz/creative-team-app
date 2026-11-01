@php
    $user = Auth::user();
    $roleName = $user->roles->pluck('name')->first() ?? 'Player';
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'P';
@endphp

<x-admin-layout>
    <div class="flex flex-col gap-10 sm:gap-12">

        <section class="pt-4 sm:pt-8">
            <h1 class="display-page text-moon">Pengaturan akun</h1>
            <p class="lede mt-5">Ubah nama, email, dan kata sandimu.</p>
        </section>

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,340px)_minmax(0,1fr)] lg:gap-10">

            {{-- ── Kartu identitas ───────────────────────────────── --}}
            <aside class="card-ivory flex flex-col gap-5 p-3 lg:sticky lg:top-6">
                <div class="art flex h-44 items-center justify-center" data-status="avail">
                    <span class="relative z-10 grid h-24 w-24 place-items-center rounded-full bg-ivory font-display text-4xl font-extrabold text-ink shadow-card"
                          style="font-variation-settings: 'wdth' 88" aria-hidden="true">{{ $initials }}</span>
                </div>
                <div class="flex flex-col gap-4 px-3 pb-3">
                    <div>
                        <p class="font-display text-2xl font-bold leading-tight tracking-title"
                           x-data="{ name: @js($user->name) }"
                           x-on:profile-updated.window="name = $event.detail.name"
                           x-text="name">{{ $user->name }}</p>
                        <p class="mt-1 truncate text-[15px] text-ink-2">{{ $user->email }}</p>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-ink/10 pt-4">
                        <span class="rounded-full bg-ink/5 px-3 py-1 text-sm font-bold text-ink">{{ $roleName }}</span>
                        <span class="flex items-center gap-2 font-bold">
                            <span class="token" style="--s: 28px" aria-hidden="true">C</span>
                            {{ number_format($user->coins, 0, ',', '.') }} koin
                        </span>
                    </div>
                </div>
            </aside>

            {{-- ── Form ──────────────────────────────────────────── --}}
            <div class="flex flex-col gap-6">
                <div class="card-ivory p-6 sm:p-10">
                    <livewire:profile.update-profile-information-form />
                </div>

                <div class="card-ivory p-6 sm:p-10">
                    <livewire:profile.update-password-form />
                </div>

                <div class="card-ivory border-2 border-[#F5C2BC] p-6 sm:p-10">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>