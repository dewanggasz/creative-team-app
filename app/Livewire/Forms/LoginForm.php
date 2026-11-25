<?php

namespace App\Livewire\Forms;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    // Mengubah nama variabel dari 'email' menjadi 'login_id'
    #[Validate('required|string')]
    public string $login_id = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    public int $lockoutSeconds = 0; // Tambahan properti untuk animasi hitung mundur

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $fieldType = filter_var($this->login_id, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (! Auth::attempt([$fieldType => $this->login_id, 'password' => $this->password], $this->remember)) {
            
            // 1. MENCATAT TOTAL KEGAGALAN (Diingat selama 24 Jam)
            $fails = RateLimiter::attempts($this->throttleKey() . '_count') + 1;
            RateLimiter::hit($this->throttleKey() . '_count', 86400); 

            // 2. PENALTI PROGRESIF (Mulai beraksi di kegagalan ke-5)
            if ($fails >= 5) {
                // Formula: 5x gagal = 30 dtk, 10x = 60 dtk, 15x = 90 dtk, dst.
                $penaltySeconds = floor($fails / 5) * 30;
                
                // 3. Menggembok pintu masuk selama waktu penalti
                RateLimiter::hit($this->throttleKey(), $penaltySeconds);
                
                // Kirim detik penalti ke UI untuk animasi Countdown
                $this->lockoutSeconds = $penaltySeconds;

                throw ValidationException::withMessages([
                    'form.login_id' => 'Terkunci', // Pesan error asli akan disembunyikan oleh animasi UI
                ]);
            }

            throw ValidationException::withMessages([
                'form.login_id' => trans('auth.failed'),
            ]);
        }

        // Jika berhasil login, bersihkan semua riwayat gembok dan kegagalan
        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->throttleKey() . '_count');
        $this->lockoutSeconds = 0;
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        // Mengecek apakah gembok utama (masa penalti) sedang aktif
        $seconds = RateLimiter::availableIn($this->throttleKey());

        if ($seconds > 0) {
            event(new Lockout(request()));

            $this->lockoutSeconds = $seconds;

            throw ValidationException::withMessages([
                'form.login_id' => 'Terkunci', // Pesan error asli akan disembunyikan oleh animasi UI
            ]);
        }
        
        $this->lockoutSeconds = 0;
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->login_id).'|'.request()->ip());
    }
}