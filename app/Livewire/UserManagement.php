<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

#[Layout('layouts.admin')]
class UserManagement extends Component
{
    // Variabel Form Tambah/Edit Karyawan
    public $name = '';
    public $email = '';
    public $password = '';
    public $selectedRole = '';
    
    public $showAddModal = false;

    // Memastikan hanya Super Admin yang bisa mengakses komponen ini
    public function mount()
    {
        if (!Auth::user()->hasRole('Super Admin')) {
            abort(403, 'Akses Ditolak. Hanya Bos yang boleh masuk ke sini.');
        }
    }

    public function openAddModal()
    {
        $this->reset(['name', 'email', 'password', 'selectedRole']);
        $this->resetErrorBag();
        $this->showAddModal = true;
    }

    public function closeAddModal()
    {
        $this->showAddModal = false;
    }

    public function createPlayer()
    {
        $this->validate([
            'name' => 'required|min:3',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'selectedRole' => 'required'
        ]);

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'coins' => 50, // Modal awal koin
        ]);

        $user->assignRole($this->selectedRole);

        $this->closeAddModal();
        session()->flash('message', 'Player Baru Berhasil Direkrut! 🎮');
    }

    public function deletePlayer($userId)
    {
        $user = User::findOrFail($userId);
        
        // Mencegah Super Admin menghapus dirinya sendiri
        if ($user->id === Auth::id()) {
            session()->flash('error', 'Kamu tidak bisa menghapus akunmu sendiri!');
            return;
        }

        $user->delete();
        session()->flash('message', 'Player telah dikeluarkan dari party! 🚪');
    }

    // FUNGSI BARU: Mereset password karyawan kembali ke bawaan (Player123!)
    public function resetPassword($userId)
    {
        $user = User::findOrFail($userId);
        
        $user->update([
            'password' => Hash::make('Player123!')
        ]);

        session()->flash('message', "Sandi {$user->name} berhasil direset menjadi: Player123! 🔑");
    }

    public function render()
    {
        $users = User::with('roles')->latest()->get();
        $roles = Role::where('name', '!=', 'Super Admin')->get(); // Jangan munculkan Super Admin di pilihan form

        return view('livewire.user-management', [
            'users' => $users,
            'roles' => $roles
        ]);
    }
}