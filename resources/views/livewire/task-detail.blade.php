<div>
    <!-- Tombol Kembali -->
    <div class="max-w-6xl mx-auto px-4 sm:px-0 mb-6">
        <a href="{{ route('missions') }}" wire:navigate class="inline-flex items-center gap-2 bg-white border-b-4 border-gray-300 text-gray-700 px-4 py-2 rounded-xl font-black uppercase text-xs sm:text-sm hover:bg-gray-50 active:translate-y-1 active:border-b-0 transition shadow-sm cursor-pointer">
            <span class="text-lg">🔙</span> KEMBALI KE BOARD
        </a>
    </div>

    @if (session()->has('message'))
        <div class="max-w-6xl mx-auto mb-6 bg-green-400 border-4 border-green-600 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#166534] text-center transform animate-bounce z-20 relative px-4">
            {{ session('message') }}
        </div>
    @endif
    
    @if (session()->has('error'))
        <div class="max-w-6xl mx-auto mb-6 bg-red-500 border-4 border-red-700 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#991b1b] text-center z-20 relative px-4">
            {{ session('error') }}
        </div>
    @endif

    <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8 relative z-10 px-2 sm:px-0 mb-16">
        
        <!-- KOLOM KIRI: INFO UTAMA & FILE -->
        <div class="col-span-1 lg:col-span-1 space-y-6">
            
            <!-- Kartu Status & Info Dasar -->
            <div class="bg-blue-100 border-8 border-blue-400 rounded-3xl p-5 sm:p-6 shadow-[0_10px_0_#1e40af]">
                
                <div class="flex justify-between items-start mb-4">
                    <div class="w-16 h-16 bg-white rounded-2xl border-4 border-blue-300 flex items-center justify-center text-4xl shadow-inner shrink-0">
                        🎯
                    </div>
                    @php
                        $statusColor = 'bg-gray-200 text-gray-700 border-gray-400';
                        if($task->status === 'In Progress') $statusColor = 'bg-blue-200 text-blue-800 border-blue-400 animate-pulse';
                        if($task->status === 'Submitted') $statusColor = 'bg-yellow-200 text-yellow-800 border-yellow-500';
                        if($task->status === 'Completed') $statusColor = 'bg-green-200 text-green-800 border-green-500';
                    @endphp
                    <span class="px-3 py-1.5 {{ $statusColor }} font-black text-[10px] uppercase rounded-xl border-2 shadow-sm whitespace-nowrap">
                        {{ $task->status }}
                    </span>
                </div>

                <h1 class="text-blue-900 font-black uppercase text-xl sm:text-2xl leading-tight mb-2">{{ $task->title }}</h1>
                
                <div class="flex flex-wrap gap-2 mb-4">
                    @foreach($taskPlats as $plat)
                        <span class="px-2 py-0.5 bg-white text-blue-800 font-black text-[10px] uppercase rounded-md border-2 border-blue-200 shadow-sm">
                            {{ $plat }}
                        </span>
                    @endforeach
                </div>

                <div class="bg-white/60 p-3 rounded-xl border-2 border-blue-200 space-y-3">
                    <div class="flex justify-between items-center border-b-2 border-blue-100 pb-2">
                        <span class="text-xs font-bold text-blue-800 uppercase">Deadline:</span>
                        <span class="text-sm font-black text-red-600 bg-red-100 px-2 rounded">{{ \Carbon\Carbon::parse($task->due_date)->format('d M Y') }}</span>
                    </div>
                    <div class="flex justify-between items-center border-b-2 border-blue-100 pb-2">
                        <span class="text-xs font-bold text-blue-800 uppercase">Hadiah:</span>
                        <span class="text-sm font-black text-yellow-600 bg-yellow-100 px-2 rounded border border-yellow-300">🪙 {{ $task->reward_coins }} C</span>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-blue-800 uppercase block mb-1">Dibuat Oleh:</span>
                        @if($task->creator_id)
                            <div class="flex items-center gap-2 bg-purple-50 border-2 border-purple-200 rounded-full p-1 w-max mb-2">
                                <img class="w-6 h-6 rounded-full" src="https://ui-avatars.com/api/?name={{ urlencode($task->creator->name) }}&background=8b5cf6&color=fff" alt="Avatar">
                                <span class="text-xs font-black text-purple-800 pr-3">{{ $task->creator->name }}</span>
                            </div>
                        @else
                            <span class="text-xs font-black text-gray-400 italic block mb-2">Sistem (Legacy)</span>
                        @endif

                        <span class="text-xs font-bold text-blue-800 uppercase block mb-1">Dikerjakan Oleh:</span>
                        @if($task->assignee_id)
                            <div class="flex items-center gap-2 bg-white border-2 border-blue-200 rounded-full p-1 w-max">
                                <img class="w-6 h-6 rounded-full" src="https://ui-avatars.com/api/?name={{ urlencode($task->assignee->name) }}&background=random" alt="Avatar">
                                <span class="text-xs font-black text-gray-700 pr-3">{{ $task->assignee->name }}</span>
                            </div>
                        @else
                            <span class="text-xs font-black text-gray-400 italic">Belum ada player yang mengambil</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Kartu Lampiran & File Mentahan -->
            <div class="bg-gray-50 border-8 border-gray-200 rounded-3xl p-5 sm:p-6 shadow-[0_10px_0_#d1d5db]">
                <h3 class="text-gray-700 font-black uppercase text-sm mb-4 flex items-center gap-2 border-b-4 border-gray-200 pb-2">
                    <span>📁</span> Aset & Lampiran
                </h3>
                
                <div class="space-y-3">
                    <p class="text-[10px] font-bold text-gray-500 uppercase">Bahan Mentahan (Dari Pembuat Misi):</p>
                    <div class="flex flex-col gap-2">
                        @if(is_array($task->file_path) && count($task->file_path) > 0)
                            @foreach($task->file_path as $index => $fileData)
                                @php $link = is_array($fileData) ? ($fileData['url'] ?? '#') : $fileData; @endphp
                                <a href="{{ $link }}" target="_blank" class="w-full bg-blue-100 text-blue-800 border-2 border-blue-300 p-2 rounded-xl font-black text-xs uppercase hover:bg-blue-200 transition flex items-center justify-between cursor-pointer">
                                    <span>📎 Bahan {{ $index + 1 }}</span>
                                    <span>⬇️</span>
                                </a>
                            @endforeach
                        @else
                            <span class="text-xs font-bold text-gray-400 italic bg-white p-2 rounded-lg border-2 border-dashed border-gray-200 text-center">Tidak ada bahan mentahan</span>
                        @endif
                    </div>
                </div>

                @if(in_array($task->status, ['Submitted', 'Completed']))
                    <div class="space-y-3 mt-6 border-t-4 border-gray-200 pt-4">
                        <p class="text-[10px] font-bold text-green-600 uppercase">Hasil Karya (Dari Staf):</p>
                        <div class="flex flex-col gap-2">
                            @if(is_array($task->submission_file_path) && count($task->submission_file_path) > 0)
                                @foreach($task->submission_file_path as $index => $fileData)
                                    @php $link = is_array($fileData) ? ($fileData['url'] ?? '#') : $fileData; @endphp
                                    <a href="{{ $link }}" target="_blank" class="w-full bg-green-100 text-green-800 border-2 border-green-300 p-2 rounded-xl font-black text-xs uppercase hover:bg-green-200 transition flex items-center justify-between cursor-pointer">
                                        <span>🚀 Hasil Karya {{ $index + 1 }}</span>
                                        <span>👀</span>
                                    </a>
                                @endforeach
                            @else
                                <span class="text-xs font-bold text-gray-400 italic">Dikirim tanpa file</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

        </div>

        <!-- KOLOM KANAN: WORKSPACE (COPYWRITING & DETAIL) -->
        <div class="col-span-1 lg:col-span-2 flex flex-col h-full">
            <div class="bg-white border-8 border-gray-200 rounded-3xl p-6 sm:p-8 shadow-[0_12px_0_#9ca3af] flex-1 flex flex-col relative">
                
                <div class="flex items-center gap-3 mb-6 border-b-4 border-gray-100 pb-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-xl border-4 border-purple-300 flex items-center justify-center text-2xl shadow-sm shrink-0">✍️</div>
                    <h2 class="text-2xl font-black text-gray-800 uppercase tracking-wide">Workspace & Copywriting</h2>
                </div>

                <form wire:submit="saveDetails" class="flex-1 flex flex-col space-y-5">
                    
                    <div>
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-2 flex items-center gap-1"><span>📋</span> Brief / Deskripsi Tugas</label>
                        <textarea wire:model="description" rows="3" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-3 font-bold text-gray-700 focus:outline-none focus:border-purple-400 transition" placeholder="Tulis catatan, instruksi, atau konsep konten di sini..."></textarea>
                    </div>

                    <div class="flex-1 flex flex-col">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-2 flex items-center gap-1"><span>📝</span> Caption Konten (Untuk Sosmed)</label>
                        <textarea wire:model="caption" class="w-full flex-1 bg-yellow-50 border-4 border-yellow-300 rounded-xl px-4 py-3 font-bold text-gray-700 focus:outline-none focus:border-yellow-500 transition shadow-inner min-h-[150px]" placeholder="Tulis caption memikatmu di sini..."></textarea>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-2 flex items-center gap-1"><span>#️⃣</span> Hashtags</label>
                        <input type="text" wire:model="hashtags" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-3 font-bold text-blue-600 focus:outline-none focus:border-purple-400 transition" placeholder="Contoh: #PromoMurah #DiskonBesar #Gajian">
                    </div>
                    
                    <!-- Pengecekan Otorisasi Berjenjang Sesuai Permintaanmu -->
                    @if(Auth::id() === $task->assignee_id || Auth::id() === $task->creator_id || Auth::user()->hasRole('Super Admin') || Auth::user()->can('Edit Semua Misi'))
                        <div class="mt-6 pt-4 border-t-4 border-gray-100">
                            <button type="submit" class="w-full bg-purple-600 border-b-4 border-purple-800 text-white px-6 py-4 rounded-xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 transition flex justify-center items-center hover:bg-purple-500 cursor-pointer shadow-sm">
                                <span wire:loading.remove wire:target="saveDetails">💾 SIMPAN DRAFT KONTEN</span>
                                <span wire:loading wire:target="saveDetails">MENYIMPAN... ⏳</span>
                            </button>
                        </div>
                    @endif

                </form>

            </div>
        </div>
    </div>
</div>