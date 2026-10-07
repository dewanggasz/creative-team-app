<div>
    <!-- Header Title -->
    <div class="mb-8 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-purple-600 border-4 border-purple-800 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#4c1d95] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #4c1d95;">
                Mission Board
            </h1>
        </div>
    </div>

    <!-- Area Notifikasi Sukses / Warning -->
    @if (session()->has('message'))
        <div class="max-w-4xl mx-auto mb-6 bg-green-400 border-4 border-green-600 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#166534] text-center transform animate-bounce">
            {{ session('message') }}
        </div>
    @endif
    @if (session()->has('warning'))
        <div class="max-w-4xl mx-auto mb-6 bg-orange-400 border-4 border-orange-600 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#c2410c] text-center">
            {{ session('warning') }}
        </div>
    @endif

    <!-- Container Grid (Form & List) -->
    <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8 relative z-10 px-2 sm:px-0">
        
        <!-- KOLOM KIRI: FORM MISI (Dibatasi dengan Role) -->
        <div class="col-span-1">
            @hasrole('Super Admin')
                <div class="bg-blue-100 border-8 border-blue-400 rounded-3xl p-5 shadow-[0_10px_0_#1e40af]">
                    <h2 class="text-blue-900 font-black uppercase text-xl mb-4 border-b-4 border-blue-300 pb-2">➕ Add New Mission</h2>
                    
                    <form wire:submit="createMission" class="space-y-4">
                        
                        <div>
                            <label class="block text-blue-800 font-bold text-sm uppercase mb-1">Judul Misi</label>
                            <input type="text" wire:model="title" class="w-full bg-white border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-yellow-400 transition" placeholder="Contoh: Reels Diskon">
                            @error('title') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-blue-800 font-bold text-sm uppercase mb-1">Platform</label>
                            <select wire:model="platform" class="w-full bg-white border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-yellow-400 appearance-none cursor-pointer">
                                <option value="Instagram">Instagram</option>
                                <option value="TikTok">TikTok</option>
                                <option value="LinkedIn">LinkedIn</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-blue-800 font-bold text-sm uppercase mb-1">Deadline / Tayang</label>
                            <input type="date" wire:model="due_date" class="w-full bg-white border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-yellow-400 transition">
                            @error('due_date') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Input Upload File -->
                        <div>
                            <label class="block text-blue-800 font-bold text-sm uppercase mb-1">Aset Visual / Dokumen</label>
                            <div class="w-full bg-blue-50 border-4 border-dashed border-blue-300 rounded-xl px-4 py-3 text-center cursor-pointer hover:bg-blue-100 transition relative">
                                <input type="file" wire:model="file" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                <span class="text-blue-600 font-bold text-sm" wire:loading.remove wire:target="file">
                                    @if($file) {{ $file->getClientOriginalName() }} @else 📁 Klik untuk Upload @endif
                                </span>
                                <span class="text-blue-600 font-bold text-sm animate-pulse" wire:loading wire:target="file">
                                    Mengunggah... ⏳
                                </span>
                            </div>
                            @error('file') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <button type="submit" class="w-full bg-yellow-400 border-b-4 border-yellow-600 text-yellow-900 px-6 py-3 rounded-xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 transition flex justify-center items-center mt-2 hover:bg-yellow-300">
                            <svg wire:loading wire:target="createMission" class="animate-spin -ml-1 mr-3 h-5 w-5 text-yellow-900" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            CREATE MISSION
                        </button>
                    </form>
                </div>
            @else
                <!-- Tampilan untuk Player Biasa (Bukan Admin) -->
                <div class="bg-gray-200 border-8 border-gray-400 rounded-3xl p-8 shadow-[0_10px_0_#9ca3af] text-center flex flex-col items-center justify-center h-full opacity-90">
                    <div class="w-24 h-24 bg-gray-300 rounded-full border-4 border-gray-400 flex items-center justify-center mb-4 transform -rotate-12 shadow-inner">
                        <span class="text-5xl">🔒</span>
                    </div>
                    <h2 class="text-gray-600 font-black uppercase text-2xl mb-2 text-shadow-sm">Akses Terbatas</h2>
                    <p class="text-gray-500 font-bold text-sm leading-relaxed">Hanya <strong>Commander (Admin)</strong> yang memiliki akses untuk menjatuhkan misi baru. Silakan kerjakan misi yang tersedia di sebelah kanan untuk meraih EXP!</p>
                </div>
            @endhasrole
        </div>

        <!-- KOLOM KANAN: DAFTAR MISI -->
        <div class="col-span-1 lg:col-span-2 space-y-4">
            @forelse ($tasks as $task)
                <div class="bg-white border-b-[6px] border-gray-300 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 transition transform hover:-translate-y-1 hover:shadow-lg">
                    <div class="flex items-center w-full">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 bg-gray-100 rounded-xl border-2 border-gray-300 flex items-center justify-center mr-3 sm:mr-4 shrink-0">
                            @if($task->platform === 'Instagram') <span class="text-2xl">📷</span>
                            @elseif($task->platform === 'TikTok') <span class="text-2xl">🎵</span>
                            @else <span class="text-2xl">💼</span> @endif
                        </div>
                        
                        <div class="flex-1">
                            <h3 class="font-black text-gray-800 uppercase text-base sm:text-lg leading-tight">{{ $task->title }}</h3>
                            <div class="flex items-center mt-1 space-x-2">
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 font-bold text-[10px] sm:text-xs uppercase rounded-md border border-blue-300">
                                    {{ $task->platform }}
                                </span>
                                <span class="px-2 py-0.5 bg-yellow-100 text-yellow-800 font-bold text-[10px] sm:text-xs uppercase rounded-md border border-yellow-300">
                                    {{ \Carbon\Carbon::parse($task->due_date)->format('d M Y') }}
                                </span>
                                @if($task->file_path)
                                    <span class="px-2 py-0.5 bg-green-100 text-green-800 font-bold text-[10px] sm:text-xs uppercase rounded-md border border-green-300">
                                        📎 File Attached
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <div class="w-full sm:w-auto text-center shrink-0">
                        <div class="bg-gray-200 border-2 border-gray-400 text-gray-600 px-4 py-2 rounded-xl font-black uppercase text-xs sm:text-sm">
                            {{ $task->status }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white/50 border-4 border-dashed border-blue-300 rounded-3xl p-10 text-center backdrop-blur-sm">
                    <span class="text-5xl mb-4 block">🏜️</span>
                    <h3 class="text-xl font-black text-blue-900 uppercase">Belum Ada Misi</h3>
                    <p class="text-blue-700 font-bold mt-2">Buat misi pertamamu melalui form di sebelah kiri!</p>
                </div>
            @endforelse
        </div>
    </div>
</div>