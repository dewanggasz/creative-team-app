<?php

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $username = ''; // <-- Variabel baru untuk User ID
    public string $email = '';
    public string $telegram_username = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->username = Auth::user()->username ?? '';
        $this->email = Auth::user()->email;
        $this->telegram_username = Auth::user()->telegram_username ?? '';
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            // Validasi alpha_dash memastikan username hanya berisi huruf, angka, strip, atau underscore
            'username' => ['nullable', 'string', 'alpha_dash', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'telegram_username' => ['nullable', 'string', 'max:255'],
        ]);

        if (!empty($validated['telegram_username'])) {
            $validated['telegram_username'] = str_replace('@', '', $validated['telegram_username']);
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="flex flex-col gap-8">
    <header>
        <h2 class="font-display text-[28px] font-extrabold leading-tight tracking-display" style="font-variation-settings: 'wdth' 88">Profil</h2>
        <p class="mt-2 text-[15px] leading-relaxed text-ink-2">Nama dan email yang dipakai untuk masuk ke Creativly.</p>
    </header>

    <form wire:submit="updateProfileInformation" class="flex flex-col gap-6">
        <!-- Mengubah layout menjadi Grid 2x2 yang Rapi -->
        <div class="grid gap-6 sm:grid-cols-2">
            
            <div class="flex flex-col gap-2">
                <x-input-label for="name" value="Nama" />
                <x-text-input wire:model="name" id="name" name="name" type="text" required autofocus autocomplete="name"
                              :aria-invalid="$errors->has('name') ? 'true' : 'false'" />
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div class="flex flex-col gap-2">
                <x-input-label for="username" value="User ID (Opsional untuk login)" />
                <x-text-input wire:model="username" id="username" name="username" type="text" autocomplete="username" placeholder="Contoh: budi123"
                              :aria-invalid="$errors->has('username') ? 'true' : 'false'" />
                <x-input-error :messages="$errors->get('username')" />
            </div>

            <div class="flex flex-col gap-2">
                <x-input-label for="email" value="Email" />
                <x-text-input wire:model="email" id="email" name="email" type="email" required autocomplete="email"
                              :aria-invalid="$errors->has('email') ? 'true' : 'false'" />
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div class="flex flex-col gap-2">
                <x-input-label for="telegram_username" value="Username Telegram (Tanpa @)" />
                <x-text-input wire:model="telegram_username" id="telegram_username" name="telegram_username" type="text" autocomplete="off" placeholder="Contoh: budisantoso"
                              :aria-invalid="$errors->has('telegram_username') ? 'true' : 'false'" />
                <x-input-error :messages="$errors->get('telegram_username')" />
            </div>

        </div>

        @if (auth()->user() instanceof MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
            <div class="flex flex-col gap-3 rounded-2xl bg-gold/15 p-4 text-[15px] text-ink">
                <p>
                    Email kamu belum diverifikasi.
                    <button type="button" wire:click.prevent="sendVerification" class="link-ink">Kirim ulang email verifikasi</button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="font-bold text-[#15803D]">Link verifikasi baru sudah dikirim ke email kamu.</p>
                @endif
            </div>
        @endif

        <div class="flex items-center gap-4 border-t border-ink/10 pt-6">
            <x-primary-button wire:loading.attr="disabled" wire:target="updateProfileInformation">Simpan perubahan</x-primary-button>
            <x-action-message on="profile-updated">Tersimpan.</x-action-message>
        </div>
    </form>
</section>