<div>
    <!-- Header Title -->
    <div class="mb-8 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-purple-600 border-4 border-purple-800 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#581c87] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #581c87;">
                Crew HQ
            </h1>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="max-w-4xl mx-auto mb-6 bg-green-400 border-4 border-green-600 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#166534] text-center transform animate-bounce z-20 relative px-4 sm:px-0">
            {{ session('message') }}
        </div>
    @endif
    
    @if (session()->has('error'))
        <div class="max-w-4xl mx-auto mb-6 bg-red-500 border-4 border-red-700 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#991b1b] text-center z-20 relative px-4 sm:px-0">
            {{ session('error') }}
        </div>
    @endif

    <div class="max-w-6xl mx-auto relative z-10 px-4 sm:px-0 mb-20">
        
        <!-- Tombol Rekrut Player -->
        <div class="flex justify-center sm:justify-end mb-6">
            <button wire:click="openAddModal" class="w-full sm:w-auto justify-center bg-yellow-400 border-b-4 border-yellow-600 text-yellow-900 px-6 py-3 rounded-xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 hover:bg-yellow-300 transition flex items-center gap-2 shadow-sm cursor-pointer">
                <span>➕</span> REKRUT PLAYER BARU
            </button>
        </div>

        <!-- Tabel Gamifikasi -->
        <div class="bg-white border-8 border-gray-200 rounded-3xl overflow-hidden shadow-[0_12px_0_#9ca3af]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-max sm:min-w-0">
                    <thead>
                        <tr class="bg-gray-100 border-b-4 border-gray-200">
                            <th class="p-4 text-gray-600 font-black uppercase text-sm">Player (Staf)</th>
                            <th class="p-4 text-gray-600 font-black uppercase text-sm text-center">Class (Role)</th>
                            <th class="p-4 text-gray-600 font-black uppercase text-sm text-center">Koin</th>
                            <th class="p-4 text-gray-600 font-black uppercase text-sm text-center">Aksi (Bos)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="border-b-2 border-gray-100 hover:bg-blue-50 transition">
                                <td class="p-4 flex items-center gap-3">
                                    <img class="w-10 h-10 rounded-full border-2 border-blue-200 shadow-sm shrink-0" src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=random" alt="Avatar">
                                    <div>
                                        <p class="font-black text-gray-800 uppercase">{{ $user->name }}</p>
                                        <p class="text-[10px] font-bold text-gray-500 uppercase">{{ $user->email }}</p>
                                    </div>
                                </td>
                                <td class="p-4 text-center">
                                    @php
                                        $roleName = $user->roles->pluck('name')->first();
                                        $roleColor = $roleName === 'Super Admin' ? 'bg-red-100 text-red-700 border-red-300' : 'bg-purple-100 text-purple-700 border-purple-300';
                                    @endphp
                                    <span class="inline-block px-3 py-1 rounded-full border-2 font-black text-xs uppercase shadow-sm {{ $roleColor }}">
                                        {{ $roleName ?? 'No Class' }}
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <div class="inline-flex items-center bg-yellow-100 border-2 border-yellow-400 rounded-full px-3 py-1">
                                        <span class="text-xs mr-1">🪙</span>
                                        <span class="font-black text-yellow-800 text-sm">{{ $user->coins }}</span>
                                    </div>
                                </td>
                                <td class="p-4 text-center">
                                    @if ($user->id !== Auth::id())
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            
                                            <!-- TOMBOL PENGATURAN HAK AKSES (PERMISSIONS) BARU! -->
                                            <button wire:click="openPermissionModal({{ $user->id }})" class="bg-teal-500 hover:bg-teal-400 text-white border-b-4 border-teal-700 active:border-b-0 active:translate-y-1 p-2 rounded-xl transition cursor-pointer shadow-sm" title="Atur Hak Akses (Permissions)">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.965 11.965 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                            </button>

                                            <!-- TOMBOL TAMBAH/KURANG KOIN -->
                                            <button wire:click="openCoinModal({{ $user->id }})" class="bg-yellow-500 hover:bg-yellow-400 text-white border-b-4 border-yellow-700 active:border-b-0 active:translate-y-1 p-2 rounded-xl transition cursor-pointer shadow-sm" title="Atur Saldo Koin">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            </button>

                                            <!-- TOMBOL RIWAYAT CATATAN KOIN -->
                                            <button wire:click="openHistoryModal({{ $user->id }})" class="bg-indigo-500 hover:bg-indigo-400 text-white border-b-4 border-indigo-700 active:border-b-0 active:translate-y-1 p-2 rounded-xl transition cursor-pointer shadow-sm" title="Riwayat Catatan Koin">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            </button>

                                            <!-- Tombol Reset Sandi -->
                                            <button wire:click="resetPassword({{ $user->id }})" wire:confirm="Yakin ingin mereset password staf ini menjadi: Player123! ?" class="bg-blue-500 hover:bg-blue-400 text-white border-b-4 border-blue-700 active:border-b-0 active:translate-y-1 p-2 rounded-xl transition cursor-pointer shadow-sm" title="Reset Sandi ke Default">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                            </button>
                                            
                                            <!-- Tombol Kick/Delete -->
                                            <button wire:click="deletePlayer({{ $user->id }})" wire:confirm="Yakin ingin memecat player ini? Semua datanya akan hangus!" class="bg-red-500 hover:bg-red-400 text-white border-b-4 border-red-700 active:border-b-0 active:translate-y-1 p-2 rounded-xl transition cursor-pointer shadow-sm" title="Keluarkan Player">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-[10px] sm:text-xs font-bold text-gray-400 uppercase bg-gray-100 px-3 py-1 rounded-full border-2 border-gray-200">You (Boss)</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-gray-500 font-bold">Belum ada player lain di tim ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL 1: TAMBAH PLAYER -->
    @if($showAddModal)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-blue-950/80 backdrop-blur-sm px-4">
            <div class="bg-white border-8 border-purple-500 rounded-3xl p-6 w-full max-w-md shadow-[0_15px_30px_rgba(0,0,0,0.5)] transform scale-100 transition-all">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-purple-100 rounded-full border-4 border-purple-300 flex items-center justify-center mx-auto mb-2 text-3xl shadow-inner">🧑‍💻</div>
                    <h2 class="text-purple-700 font-black uppercase text-2xl">Rekrut Player</h2>
                    <p class="text-gray-500 font-bold text-xs mt-1">Buatkan akun untuk anggota tim barumu.</p>
                </div>
                
                <form wire:submit="createPlayer">
                    <div class="mb-3">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-1">Nama Karakter (Staf)</label>
                        <input type="text" wire:model="name" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-purple-400 transition" placeholder="Budi Santoso">
                        @error('name') <span class="text-red-500 font-bold text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-1">Email Login</label>
                        <input type="email" wire:model="email" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-purple-400 transition" placeholder="budi@kantor.com">
                        @error('email') <span class="text-red-500 font-bold text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-1">Pilih Class (Role)</label>
                        <select wire:model="selectedRole" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-purple-400 transition uppercase text-sm appearance-none">
                            <option value="">-- Pilih Class --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->name }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('selectedRole') <span class="text-red-500 font-bold text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-5">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-1">Password Sementara</label>
                        <input type="text" wire:model="password" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-purple-400 transition" placeholder="Minimal 6 karakter">
                        @error('password') <span class="text-red-500 font-bold text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>
                    
                    <div class="flex space-x-3 mt-6">
                        <button type="button" wire:click="closeAddModal" class="w-1/3 bg-gray-400 border-b-4 border-gray-600 text-white px-4 py-3 rounded-xl font-black uppercase active:translate-y-1 active:border-b-0 hover:bg-gray-500 transition cursor-pointer">
                            BATAL
                        </button>
                        <button type="submit" class="w-2/3 bg-purple-600 border-b-4 border-purple-800 text-white px-4 py-3 rounded-xl font-black uppercase active:translate-y-1 active:border-b-0 hover:bg-purple-500 transition flex justify-center items-center cursor-pointer">
                            <span wire:loading.remove wire:target="createPlayer">REKRUT</span>
                            <span wire:loading wire:target="createPlayer">LOADING...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 2: TRANSAKSI KOIN -->
    @if($showCoinModal)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-blue-950/80 backdrop-blur-sm px-4">
            <div class="bg-white border-8 border-yellow-400 rounded-3xl p-6 w-full max-w-md shadow-[0_15px_30px_rgba(0,0,0,0.5)] transform scale-100 transition-all">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-yellow-100 rounded-full border-4 border-yellow-300 flex items-center justify-center mx-auto mb-2 text-3xl shadow-inner">💰</div>
                    <h2 class="text-yellow-700 font-black uppercase text-xl sm:text-2xl leading-tight">Atur Koin</h2>
                    <p class="text-gray-500 font-bold text-xs mt-1 uppercase">Target: <span class="text-blue-600">{{ $selectedPlayerName }}</span></p>
                </div>
                
                <form wire:submit="processCoinTransaction">
                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-1">Pilih Tindakan</label>
                        <select wire:model.live="coinAction" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-3 font-black text-gray-700 focus:outline-none focus:border-yellow-400 transition uppercase text-sm appearance-none cursor-pointer">
                            <option value="add">➕ Tambah Koin (Bonus)</option>
                            <option value="deduct">➖ Kurangi Koin (Penalti/Tarik)</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-1">Jumlah Koin</label>
                        <div class="relative">
                            <span class="absolute left-4 top-3 text-lg">🪙</span>
                            <input type="number" wire:model="coinAmount" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl pl-12 pr-4 py-3 font-black text-gray-700 focus:outline-none focus:border-yellow-400 transition text-lg" placeholder="0">
                        </div>
                        @error('coinAmount') <span class="text-red-500 font-bold text-[10px] block mt-1 uppercase">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-6">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-1">Catatan / Alasan (Wajib Diisi)</label>
                        <input type="text" wire:model="coinDescription" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-3 font-bold text-gray-700 focus:outline-none focus:border-yellow-400 transition text-sm" placeholder="Contoh: Denda telat ngantor">
                        @error('coinDescription') <span class="text-red-500 font-bold text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>
                    
                    <div class="flex space-x-3 mt-6 border-t-4 border-gray-100 pt-4">
                        <button type="button" wire:click="closeCoinModal" class="w-1/3 bg-gray-400 border-b-4 border-gray-600 text-white px-4 py-3 rounded-xl font-black uppercase active:translate-y-1 active:border-b-0 hover:bg-gray-500 transition cursor-pointer">
                            BATAL
                        </button>
                        <button type="submit" class="w-2/3 {{ $coinAction === 'add' ? 'bg-green-500 border-green-700 hover:bg-green-400' : 'bg-red-500 border-red-700 hover:bg-red-400' }} border-b-4 text-white px-4 py-3 rounded-xl font-black uppercase active:translate-y-1 active:border-b-0 transition flex justify-center items-center cursor-pointer shadow-sm">
                            <span wire:loading.remove wire:target="processCoinTransaction">PROSES</span>
                            <span wire:loading wire:target="processCoinTransaction">⏳...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 3: BUKU RIWAYAT CATATAN KOIN -->
    @if($showHistoryModal)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-blue-950/80 backdrop-blur-sm px-4">
            <div class="bg-white border-8 border-indigo-400 rounded-3xl p-6 w-full max-w-md shadow-[0_15px_30px_rgba(0,0,0,0.5)] transform scale-100 transition-all">
                
                <div class="flex justify-between items-start border-b-4 border-indigo-100 pb-4 mb-4">
                    <div>
                        <h2 class="text-indigo-800 font-black uppercase text-xl leading-tight flex items-center gap-2">
                            <span>📜</span> Buku Riwayat
                        </h2>
                        <p class="text-gray-500 font-bold text-xs mt-1 uppercase">Staf: <span class="text-indigo-600">{{ $selectedPlayerName }}</span></p>
                    </div>
                    <button wire:click="closeHistoryModal" class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center font-black text-gray-500 hover:bg-red-500 hover:text-white transition cursor-pointer">
                        ✕
                    </button>
                </div>
                
                <div class="max-h-[50vh] overflow-y-auto pr-2 space-y-3">
                    @forelse($historyLogs as $log)
                        @php
                            $isPositive = $log['amount'] > 0;
                            $boxColor = $isPositive ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200';
                            $textColor = $isPositive ? 'text-green-700' : 'text-red-700';
                            $sign = $isPositive ? '+' : '';
                        @endphp
                        
                        <div class="{{ $boxColor }} border-2 rounded-xl p-3 flex justify-between items-center shadow-sm">
                            <div class="flex-1 pr-3">
                                <p class="font-black text-gray-800 text-[11px] sm:text-xs uppercase">{{ $log['source_type'] }}</p>
                                <p class="text-[9px] font-bold text-gray-500 uppercase">{{ \Carbon\Carbon::parse($log['created_at'])->format('d M Y, H:i') }}</p>
                                <p class="text-[10px] text-gray-600 font-bold mt-1 leading-tight italic bg-white px-2 py-1 rounded border border-gray-200 shadow-inner">
                                    "{{ $log['description'] ?: 'Tanpa catatan' }}"
                                </p>
                            </div>
                            <div class="shrink-0 bg-white border-2 border-gray-200 {{ $textColor }} font-black px-3 py-1.5 rounded-lg shadow-sm text-sm">
                                {{ $sign }}{{ $log['amount'] }}
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-6">
                            <span class="text-3xl grayscale opacity-50 block mb-2">📭</span>
                            <p class="font-bold text-gray-400 text-xs uppercase">Belum ada riwayat transaksi.</p>
                        </div>
                    @endforelse
                </div>
                
            </div>
        </div>
    @endif

    <!-- MODAL 4: ATUR HAK AKSES (PERMISSIONS) -->
    @if($showPermissionModal)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-blue-950/80 backdrop-blur-sm px-4">
            <div class="bg-white border-8 border-teal-500 rounded-3xl p-6 w-full max-w-lg shadow-[0_15px_30px_rgba(0,0,0,0.5)] transform scale-100 transition-all">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-teal-100 rounded-full border-4 border-teal-300 flex items-center justify-center mx-auto mb-2 text-3xl shadow-inner">🛡️</div>
                    <h2 class="text-teal-700 font-black uppercase text-xl sm:text-2xl leading-tight">Hak Akses Player</h2>
                    <p class="text-gray-500 font-bold text-xs mt-1 uppercase">Target: <span class="text-teal-600">{{ $selectedPlayerName }}</span></p>
                </div>
                
                <form wire:submit="savePermissions">
                    
                    <div class="bg-teal-50 border-4 border-teal-200 p-4 rounded-2xl mb-6">
                        <label class="block text-teal-800 font-black text-xs uppercase mb-3 text-center border-b-2 border-teal-200 pb-2">
                            Pilih Akses Khusus
                        </label>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-[40vh] overflow-y-auto pr-2">
                            @foreach($allPermissions as $perm)
                                <label class="flex items-center space-x-3 bg-white border-2 border-gray-200 p-3 rounded-xl cursor-pointer hover:bg-teal-50 hover:border-teal-300 transition shadow-sm">
                                    <input type="checkbox" wire:model="userPermissions" value="{{ $perm->name }}" class="w-5 h-5 text-teal-600 rounded border-gray-300 focus:ring-teal-500 shrink-0">
                                    <span class="font-black text-gray-700 uppercase text-[10px] leading-tight">{{ $perm->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    
                    <div class="flex space-x-3 border-t-4 border-gray-100 pt-4">
                        <button type="button" wire:click="closePermissionModal" class="w-1/3 bg-gray-400 border-b-4 border-gray-600 text-white px-4 py-3 rounded-xl font-black uppercase active:translate-y-1 active:border-b-0 hover:bg-gray-500 transition cursor-pointer">
                            BATAL
                        </button>
                        <button type="submit" class="w-2/3 bg-teal-500 border-b-4 border-teal-700 text-white px-4 py-3 rounded-xl font-black uppercase active:translate-y-1 active:border-b-0 hover:bg-teal-400 transition flex justify-center items-center cursor-pointer shadow-sm">
                            <span wire:loading.remove wire:target="savePermissions">SIMPAN AKSES</span>
                            <span wire:loading wire:target="savePermissions">⏳...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>