<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-8">
        <h1 class="font-display text-[34px] font-extrabold leading-[1.02] tracking-display sm:text-[40px]" style="font-variation-settings: 'wdth' 88">
            Selamat datang kembali
        </h1>
        <p class="mt-3 text-[15px] leading-relaxed text-ink-2">
            Masuk untuk melihat misi dan koinmu.
        </p>
    </div>

    <x-auth-session-status class="mb-6" :status="session('status')" />

    <form wire:submit="login" class="flex flex-col gap-5" novalidate>
        
        {{-- Email atau User ID (MODIFIKASI DI SINI) --}}
        <div class="flex flex-col gap-2">
            <x-input-label for="login_id" value="Email atau User ID" />
            <x-text-input
                wire:model="form.login_id"
                id="login_id"
                type="text" 
                name="login_id"
                placeholder="nama@perusahaan.com atau budi123"
                required
                autofocus
                autocomplete="username"
                :aria-invalid="$errors->has('form.login_id') ? 'true' : 'false'"
                aria-describedby="login_id-error"
            />
            
            {{-- KOTAK ANIMASI COUNTDOWN ALPINE.JS --}}
            @if ($form->lockoutSeconds > 0)
                <div x-data="{ 
                        seconds: {{ $form->lockoutSeconds }}, 
                        init() { 
                            let interval = setInterval(() => { 
                                if (this.seconds > 1) { 
                                    this.seconds--; 
                                } else { 
                                    clearInterval(interval); 
                                    $wire.set('form.lockoutSeconds', 0); // Buka kunci otomatis saat waktu habis
                                } 
                            }, 1000); 
                        } 
                    }" 
                    class="mt-1 flex items-center gap-3 bg-red-50 p-3 rounded-xl border-2 border-red-200 shadow-inner">
                    <span class="text-2xl animate-pulse">⏳</span>
                    <div>
                        <span class="block text-red-800 font-black uppercase tracking-widest text-[10px]">Akses Ditangguhkan</span>
                        <span class="text-sm font-bold text-red-600">Coba lagi dalam <span x-text="seconds" class="font-black text-lg"></span> detik</span>
                    </div>
                </div>
            @else
                <x-input-error id="login_id-error" :messages="$errors->get('form.login_id')" />
            @endif
        </div>

        {{-- Kata sandi, dengan tombol lihat/sembunyikan --}}
        <div class="flex flex-col gap-2" x-data="{ show: false }">
            <x-input-label for="password" value="Kata sandi" />
            <div class="relative">
                <x-text-input
                    wire:model="form.password"
                    id="password"
                    type="password"
                    x-bind:type="show ? 'text' : 'password'"
                    name="password"
                    class="pr-14"
                    required
                    autocomplete="current-password"
                    :aria-invalid="$errors->has('form.password') ? 'true' : 'false'"
                    aria-describedby="password-error"
                />
                <button
                    type="button"
                    x-on:click="show = !show"
                    x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    x-bind:aria-pressed="show.toString()"
                    aria-label="Tampilkan kata sandi"
                    class="absolute inset-y-0 right-1 my-auto grid h-10 w-12 place-items-center rounded-xl text-ink-2 transition hover:bg-ink/5 hover:text-ink"
                >
                    <svg x-show="!show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="show" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.8 10.8 0 0112 5c6.5 0 10 7 10 7a17.6 17.6 0 01-3.2 4.2M6.6 6.6C3.9 8.4 2 12 2 12s3.5 7 10 7a9.8 9.8 0 005.4-1.6"/><path d="M9.9 9.9a3 3 0 004.2 4.2"/></svg>
                </button>
            </div>
            <x-input-error id="password-error" :messages="$errors->get('form.password')" />
        </div>

        {{-- Ingat saya + lupa kata sandi --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="remember" class="inline-flex min-h-[44px] cursor-pointer items-center gap-3 text-[15px] font-semibold text-ink">
                <input wire:model="form.remember" id="remember" type="checkbox" name="remember" class="field-checkbox">
                Ingat saya
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="link-ink text-[15px]" wire:navigate>
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        {{-- MATIKAN TOMBOL KETIKA WAKTU PENALTI MASIH BERJALAN --}}
        <button type="submit" class="btn btn-sky mt-2 w-full disabled:opacity-50 disabled:grayscale disabled:cursor-not-allowed" wire:loading.attr="disabled" wire:target="login" @if($form->lockoutSeconds > 0) disabled @endif>
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memeriksa...</span>
        </button>
    </form>

    @if (Route::has('register'))
        <p class="mt-8 border-t border-ink/10 pt-6 text-center text-[15px] text-ink-2">
            Belum punya akun?
            <a href="{{ route('register') }}" class="link-ink" wire:navigate>Daftar di sini</a>
        </p>
    @endif
</div>