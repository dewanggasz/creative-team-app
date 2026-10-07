<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;

#[Layout('layouts.admin')]
class PlayerDashboard extends Component
{
    // Variabel untuk melacak apakah misi hari ini sudah diklaim
    public $dailyClaimed = false;

    public function claimDaily()
    {
        // 1. Ambil data user yang sedang login
        $user = Auth::user();
        
        // 2. Tambahkan koinnya sebesar 20
        $user->coins += 20;
        
        // 3. Simpan perubahan ke database
        $user->save();

        // 4. Ubah status tombol menjadi "Sudah Diklaim"
        $this->dailyClaimed = true;

        // 5. Kirim event/sinyal ke Alpine.js di header agar angka bertambah tanpa loading layar
        $this->dispatch('koin-nambah', jumlah: 20);
    }

    public function render()
    {
        return view('livewire.player-dashboard');
    }
}