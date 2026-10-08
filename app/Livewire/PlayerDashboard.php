<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use App\Models\Task;

#[Layout('layouts.admin')]
class PlayerDashboard extends Component
{
    // HAPUS variabel $dailyClaimed dan $prizeClaimed yang lama (karena sekarang ambil dari database)

    // Fungsi Baru: Klaim Absen Harian Anti-Cheat
    public function claimDaily()
    {
        $user = Auth::user();
        
        // Cek apakah tanggal klaim terakhir BUKAN hari ini
        if ($user->last_daily_claim !== now()->toDateString()) {
            $user->coins += 20;
            $user->last_daily_claim = now()->toDateString();
            $user->save();

            $this->dispatch('koin-nambah', jumlah: 20);
            session()->flash('message', 'Daily Login Berhasil! 🌞 +20 Koin');
        }
    }

    // Fungsi Baru: Klaim Hadiah Utama (Milestone)
    public function claimPrize()
    {
        $user = Auth::user();
        $targetMilestone = 10; // Kamu bisa ganti angka ini jadi 20 sesuai keinginanmu
        
        $totalCompleted = Task::where('assignee_id', $user->id)->where('status', 'Completed')->count();
        $milestonesAchieved = floor($totalCompleted / $targetMilestone);

        // Pastikan mereka punya pencapaian yang belum diklaim
        if ($milestonesAchieved > $user->milestone_claims) {
            $user->coins += 100; // Bonus Jackpot 100 Koin!
            $user->milestone_claims += 1; // Catat bahwa mereka sudah klaim milestone ini
            $user->save();

            $this->dispatch('koin-nambah', jumlah: 100);
            session()->flash('message', 'JACKPOT! 🎁 Kamu mendapatkan Bonus 100 Koin!');
        }
    }

    public function render()
    {
        $user = Auth::user();
        $targetMilestone = 10; // Target jumlah tugas untuk 1x Jackpot (Bisa diganti 20)
        
        // 1. Ambil maksimal 5 misi terbaru yang DIAMBIL oleh user ini untuk ditampilkan di daftar bawah
        $myMissions = Task::where('assignee_id', $user->id)
            ->whereIn('status', ['In Progress', 'Submitted', 'Completed'])
            ->latest()
            ->take(5)
            ->get();

        // 2. LOGIKA BARU UNTUK PROGRESS BAR (Menghitung Total Semua Misi)
        $totalCompleted = Task::where('assignee_id', $user->id)->where('status', 'Completed')->count();
        $milestonesAchieved = floor($totalCompleted / $targetMilestone);
        $milestoneClaims = $user->milestone_claims;
        
        $canClaimPrize = $milestonesAchieved > $milestoneClaims;

        if ($canClaimPrize) {
            // Jika bisa klaim, Bar mentok di 100%
            $currentProgress = $targetMilestone; 
            $progressPercentage = 100;
        } else {
            // Jika belum, hitung sisanya. Misal selesai 15, target 10. Sisa = 5. (50%)
            $currentProgress = $totalCompleted % $targetMilestone;
            $progressPercentage = ($currentProgress / $targetMilestone) * 100;
        }

        // Cek apakah sudah absen hari ini
        $dailyClaimed = $user->last_daily_claim === now()->toDateString();

        return view('livewire.player-dashboard', [
            'myMissions' => $myMissions,
            'currentProgress' => $currentProgress,
            'targetMilestone' => $targetMilestone,
            'progressPercentage' => $progressPercentage,
            'canClaimPrize' => $canClaimPrize,
            'dailyClaimed' => $dailyClaimed,
        ]);
    }
}