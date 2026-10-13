<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\User;
use App\Models\CoinLog;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

#[Layout('layouts.admin')]
class UserManagement extends Component
{
    public $name = '';
    public $email = '';
    public $password = '';
    public $selectedRole = '';
    public $showAddModal = false;

    public $showCoinModal = false;
    public $showHistoryModal = false; // Modal Buku Catatan
    public $historyLogs = []; // Penyimpan data mutasi
    
    public $selectedPlayerId = null;
    public $selectedPlayerName = '';
    public $coinAction = 'add';
    public $coinAmount = '';
    public $coinDescription = '';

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
            'coins' => 0, // <-- Ubah modal awal jadi 0
        ]);

        $user->assignRole($this->selectedRole);

        // Catat di buku log bahwa akun dibuat dengan saldo 0
        CoinLog::create([
            'user_id' => $user->id,
            'amount' => 0,
            'balance_after' => 0,
            'source_type' => 'System',
            'description' => 'Akun resmi direkrut ke dalam party',
        ]);

        $this->closeAddModal();
        session()->flash('message', 'Player Baru Berhasil Direkrut! 🎮');
    }

    public function deletePlayer($userId)
    {
        $user = User::findOrFail($userId);
        if ($user->id === Auth::id()) {
            session()->flash('error', 'Kamu tidak bisa menghapus akunmu sendiri!');
            return;
        }
        $user->delete();
        session()->flash('message', 'Player telah dikeluarkan dari party! 🚪');
    }

    public function resetPassword($userId)
    {
        $user = User::findOrFail($userId);
        $user->update(['password' => Hash::make('Player123!')]);
        session()->flash('message', "Sandi {$user->name} berhasil direset menjadi: Player123! 🔑");
    }

    public function openCoinModal($userId)
    {
        $user = User::findOrFail($userId);
        $this->selectedPlayerId = $user->id;
        $this->selectedPlayerName = $user->name;
        $this->coinAction = 'add';
        $this->coinAmount = '';
        $this->coinDescription = '';
        
        $this->resetErrorBag();
        $this->showCoinModal = true;
    }

    public function closeCoinModal()
    {
        $this->showCoinModal = false;
        $this->reset(['selectedPlayerId', 'selectedPlayerName', 'coinAction', 'coinAmount', 'coinDescription']);
    }

    public function processCoinTransaction()
    {
        $this->validate([
            'coinAction' => 'required|in:add,deduct',
            'coinAmount' => 'required|integer|min:1',
            'coinDescription' => 'nullable|string|max:255',
        ]);

        $user = User::findOrFail($this->selectedPlayerId);

        $amount = $this->coinAction === 'add' ? $this->coinAmount : -($this->coinAmount);
        
        $user->coins += $amount;
        $user->save();

        CoinLog::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'balance_after' => $user->coins,
            'source_type' => $this->coinAction === 'add' ? 'Manual Add' : 'Manual Deduct',
            'description' => $this->coinDescription ?: ($this->coinAction === 'add' ? 'Bonus Manual dari Bos' : 'Potongan/Tarik Manual oleh Bos'),
        ]);

        $this->closeCoinModal();
        session()->flash('message', "Transaksi koin untuk {$this->selectedPlayerName} berhasil diproses! 💰");
    }

    public function openHistoryModal($userId)
    {
        $user = User::with('coinLogs')->findOrFail($userId);
        $this->selectedPlayerId = $user->id;
        $this->selectedPlayerName = $user->name;
        
        // Kita simpan sebagai array agar lebih mudah diproses oleh Livewire
        $this->historyLogs = $user->coinLogs->toArray();
        $this->showHistoryModal = true;
    }

    public function closeHistoryModal()
    {
        $this->showHistoryModal = false;
        $this->reset(['selectedPlayerId', 'selectedPlayerName', 'historyLogs']);
    }

    public function render()
    {
        $users = User::with('roles')->latest()->get();
        $roles = Role::where('name', '!=', 'Super Admin')->get();

        return view('livewire.user-management', [
            'users' => $users,
            'roles' => $roles
        ]);
    }
}