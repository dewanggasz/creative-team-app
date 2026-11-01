<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="flex flex-col gap-6">
    <header>
        <h2 class="font-display text-[28px] font-extrabold leading-tight tracking-display text-[#912018]" style="font-variation-settings: 'wdth' 88">Hapus akun</h2>
        <p class="mt-2 max-w-[60ch] text-[15px] leading-relaxed text-ink-2">
            Setelah akun dihapus, seluruh koin, misi, dan riwayatmu ikut hilang permanen dan tidak bisa dikembalikan.
        </p>
    </header>

    <div>
        <x-danger-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
            Hapus akun saya
        </x-danger-button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable maxWidth="md">
        <form wire:submit="deleteUser" class="flex flex-col">
            <div class="modal-head">
                <div>
                    <h2 class="modal-title">Yakin hapus akunmu?</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">
                        Semua data akan hilang permanen. Masukkan kata sandimu untuk mengonfirmasi.
                    </p>
                </div>
            </div>

            <div class="modal-body pb-6">
                <div class="flex flex-col gap-2">
                    <x-input-label for="delete_password" value="Kata sandi" />
                    <x-text-input wire:model="password" id="delete_password" name="password" type="password" autocomplete="current-password"
                                  :aria-invalid="$errors->has('password') ? 'true' : 'false'" />
                    <x-input-error :messages="$errors->get('password')" />
                </div>
            </div>

            <div class="modal-foot">
                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                <x-danger-button wire:loading.attr="disabled" wire:target="deleteUser">Ya, hapus akun</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>