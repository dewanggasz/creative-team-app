<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section class="flex flex-col gap-8">
    <header>
        <h2 class="font-display text-[28px] font-extrabold leading-tight tracking-display" style="font-variation-settings: 'wdth' 88">Kata sandi</h2>
        <p class="mt-2 text-[15px] leading-relaxed text-ink-2">Pakai kata sandi yang panjang dan unik supaya akunmu tetap aman.</p>
    </header>

    <form wire:submit="updatePassword" class="flex flex-col gap-6">
        <div class="flex flex-col gap-2 sm:max-w-md">
            <x-input-label for="update_password_current_password" value="Kata sandi saat ini" />
            <x-text-input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                          :aria-invalid="$errors->has('current_password') ? 'true' : 'false'" />
            <x-input-error :messages="$errors->get('current_password')" />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div class="flex flex-col gap-2">
                <x-input-label for="update_password_password" value="Kata sandi baru" />
                <x-text-input wire:model="password" id="update_password_password" name="password" type="password" autocomplete="new-password"
                              :aria-invalid="$errors->has('password') ? 'true' : 'false'" />
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <div class="flex flex-col gap-2">
                <x-input-label for="update_password_password_confirmation" value="Ulangi kata sandi baru" />
                <x-text-input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                              :aria-invalid="$errors->has('password_confirmation') ? 'true' : 'false'" />
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        </div>

        <div class="flex items-center gap-4 border-t border-ink/10 pt-6">
            <x-primary-button wire:loading.attr="disabled" wire:target="updatePassword">Ganti kata sandi</x-primary-button>
            <x-action-message on="password-updated">Kata sandi diperbarui.</x-action-message>
        </div>
    </form>
</section>