<div>
    <div class="mb-8 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-purple-600 border-4 border-purple-800 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#4c1d95] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #4c1d95;">
                Mission Board
            </h1>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="max-w-4xl mx-auto mb-6 bg-green-400 border-4 border-green-600 text-white font-black p-4 rounded-2xl shadow-[0_6px_0_#166534] text-center transform animate-bounce z-20 relative px-4">
            {{ session('message') }}
        </div>
    @endif

    <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8 relative z-10 px-2 sm:px-0 mb-16">
        
        <div class="col-span-1">
            @hasrole('Super Admin')
                <div class="bg-blue-100 border-8 border-blue-400 rounded-3xl p-5 shadow-[0_10px_0_#1e40af] sticky top-4">
                    <h2 class="text-blue-900 font-black uppercase text-xl mb-4 border-b-4 border-blue-300 pb-2">➕ Drop New Mission</h2>
                    
                    <form wire:submit="createMission" class="space-y-4">
                        <div>
                            <label class="block text-blue-800 font-bold text-sm uppercase mb-1">Judul Misi</label>
                            <input type="text" wire:model="title" class="w-full bg-white border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-yellow-400 transition" placeholder="Contoh: Newsletter Gajian">
                            @error('title') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-2">
                            <div>
                                <label class="block text-blue-800 font-bold text-[11px] uppercase mb-1">Target Platform (Bisa Pilih Banyak)</label>
                                <div class="grid grid-cols-2 gap-2">
                                    @php
                                        $platformOptions = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Website', 'Email', 'Internal Design', 'Print Out'];
                                    @endphp
                                    @foreach($platformOptions as $plat)
                                        <label class="flex items-center space-x-2 bg-white border-2 border-gray-300 p-2 rounded-xl cursor-pointer hover:bg-blue-50 transition shadow-sm">
                                            <input type="checkbox" wire:model="platform" value="{{ $plat }}" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 shrink-0">
                                            <span class="text-[10px] sm:text-[11px] font-black text-gray-700 uppercase leading-tight">{{ $plat }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('platform') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-blue-800 font-bold text-[11px] uppercase mb-1">Hadiah Koin</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-2 text-yellow-500 font-black">🪙</span>
                                    <input type="number" wire:model="reward_coins" class="w-full bg-white border-4 border-gray-300 rounded-xl pl-8 pr-2 py-2 font-bold text-gray-700 focus:outline-none focus:border-yellow-400 transition text-sm">
                                </div>
                                @error('reward_coins') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-blue-800 font-bold text-sm uppercase mb-1">Deadline Tayang</label>
                            <input type="date" wire:model="due_date" class="w-full bg-white border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-yellow-400 transition">
                            @error('due_date') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-blue-800 font-bold text-sm uppercase mb-1">Upload File Mentahan</label>
                            <div class="w-full bg-blue-50 border-4 border-dashed border-blue-300 rounded-xl px-4 py-3 text-center cursor-pointer hover:bg-blue-100 transition relative">
                                <input type="file" multiple wire:model="rawFiles" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                <span class="text-blue-600 font-bold text-sm" wire:loading.remove wire:target="rawFiles">
                                    @if(count($rawFiles) > 0) {{ count($rawFiles) }} File Terpilih ✅ @else 📁 Klik/Seret File Kesini @endif
                                </span>
                                <span class="text-blue-600 font-bold text-sm animate-pulse" wire:loading wire:target="rawFiles">
                                    Transit Server... ⏳
                                </span>
                            </div>
                            @error('rawFiles') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                            @error('rawFiles.*') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <button type="submit" class="w-full bg-yellow-400 border-b-4 border-yellow-600 text-yellow-900 px-6 py-3 rounded-xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 transition flex justify-center items-center mt-2 hover:bg-yellow-300 cursor-pointer">
                            <span wire:loading.remove wire:target="createMission">DROP MISSION</span>
                            <span wire:loading wire:target="createMission">UPLOADING... 🚀</span>
                        </button>
                    </form>
                </div>
            @else
                <div class="bg-gray-200 border-8 border-gray-400 rounded-3xl p-8 shadow-[0_10px_0_#9ca3af] text-center flex flex-col items-center justify-center h-full opacity-90">
                    <div class="w-24 h-24 bg-gray-300 rounded-full border-4 border-gray-400 flex items-center justify-center mb-4 transform -rotate-12 shadow-inner">
                        <span class="text-5xl">🎮</span>
                    </div>
                    <h2 class="text-gray-600 font-black uppercase text-2xl mb-2 text-shadow-sm">Player Zone</h2>
                    <p class="text-gray-500 font-bold text-sm leading-relaxed">Ambil misi yang tersedia, laporkan hasil kerjamu, dan kumpulkan koin sebanyak-banyaknya!</p>
                </div>
            @endhasrole
        </div>

        <div class="col-span-1 lg:col-span-2 flex flex-col h-full">
            <div class="space-y-4 flex-1">
                @forelse ($tasks as $task)
                    @php
                        $bgClass = 'bg-white border-gray-300'; 
                        if($task->status === 'In Progress') $bgClass = 'bg-blue-50 border-blue-300';
                        if($task->status === 'Submitted') $bgClass = 'bg-yellow-50 border-yellow-300';
                        if($task->status === 'Completed') $bgClass = 'bg-green-50 border-green-300 opacity-70';
                        $taskPlats = is_array($task->platform) ? $task->platform : (json_decode($task->platform, true) ?? []);
                    @endphp

                    <div wire:key="task-{{ $task->id }}" class="{{ $bgClass }} relative border-b-[6px] rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 transition transform hover:-translate-y-1 hover:shadow-lg">
                        
                        <!-- TOMBOL HAPUS (Otomatis Bersihkan G-Drive) -->
                        @hasrole('Super Admin')
                            <button wire:click="deleteMission({{ $task->id }})" wire:confirm="Yakin ingin menghapus misi ini? File di Google Drive juga akan dimusnahkan secara permanen!" class="absolute -top-3 -right-3 w-8 h-8 bg-red-500 rounded-full border-2 border-white flex items-center justify-center text-white hover:bg-red-600 active:translate-y-1 transition shadow-md z-10 cursor-pointer" title="Hapus & Bersihkan File">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        @endhasrole

                        <div class="flex items-center w-full">
                            <div class="w-14 h-14 bg-gray-100 rounded-xl border-2 border-gray-300 flex items-center justify-center mr-3 sm:mr-4 shrink-0 shadow-inner">
                                <span class="text-3xl">🎯</span>
                            </div>
                            
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <h3 class="font-black text-gray-800 uppercase text-base sm:text-lg leading-tight">{{ $task->title }}</h3>
                                    <span class="flex items-center bg-yellow-100 text-yellow-800 border-2 border-yellow-400 font-black text-[10px] px-2 py-0.5 rounded-full shadow-sm shrink-0">
                                        🪙 {{ $task->reward_coins }}
                                    </span>
                                </div>
                                
                                <div class="flex items-center space-x-2 flex-wrap gap-y-1">
                                    <span class="px-2 py-0.5 bg-gray-200 text-gray-700 font-bold text-[10px] sm:text-xs uppercase rounded-md border border-gray-300 shrink-0">
                                        ⏳ {{ \Carbon\Carbon::parse($task->due_date)->format('d M') }}
                                    </span>
                                    
                                    @foreach($taskPlats as $plat)
                                        <span class="px-2 py-0.5 bg-purple-100 text-purple-800 font-black text-[10px] uppercase rounded-md border border-purple-300 shadow-sm shrink-0">
                                            {{ $plat }}
                                        </span>
                                    @endforeach
                                    
                                    <!-- FILE MENTAHAN (G-Drive URL) -->
                                    @if(is_array($task->file_path) && count($task->file_path) > 0)
                                        @foreach($task->file_path as $index => $fileData)
                                            @php
                                                // Cek jika datanya adalah array format baru (ada 'url'), atau format string lama
                                                $link = is_array($fileData) ? ($fileData['url'] ?? '#') : $fileData;
                                            @endphp
                                            <a href="{{ $link }}" target="_blank" class="px-2 py-0.5 bg-blue-100 text-blue-800 font-bold text-[10px] sm:text-xs uppercase rounded-md border border-blue-300 shrink-0 hover:bg-blue-200 cursor-pointer transition shadow-sm flex items-center gap-1">
                                                <span>📎</span> Mentahan {{ $index + 1 }}
                                            </a>
                                        @endforeach
                                    @endif

                                    @if($task->assignee_id)
                                        <div class="flex items-center bg-white border border-gray-300 rounded-full pr-2 pl-1 py-0.5 shadow-sm shrink-0">
                                            <img class="w-4 h-4 rounded-full mr-1" src="https://ui-avatars.com/api/?name={{ urlencode($task->assignee?->name ?? 'Mantan Player') }}&background=random" alt="Avatar">
                                            <span class="text-[10px] font-bold text-gray-600 truncate max-w-[80px]">{{ $task->assignee?->name ?? 'Mantan Player' }}</span>
                                        </div>
                                    @endif
                                </div>

                                @if($task->status === 'In Progress' && $task->revision_notes)
                                    <div class="mt-3 bg-red-100 border-l-4 border-red-500 p-2 sm:p-3 rounded-r-lg shadow-sm">
                                        <div class="flex items-center mb-1">
                                            <span class="text-red-500 mr-2 text-sm">⚠️</span>
                                            <h4 class="text-red-700 font-black text-[10px] uppercase tracking-wider">Bos Minta Revisi:</h4>
                                        </div>
                                        <p class="text-red-600 font-bold text-xs italic">"{{ $task->revision_notes }}"</p>
                                    </div>
                                @endif

                                @if($task->submission_notes && in_array($task->status, ['Submitted', 'Completed', 'In Progress']))
                                    <div class="mt-2 bg-blue-50 border-l-4 border-blue-400 p-2 sm:p-3 rounded-r-lg shadow-sm">
                                        <div class="flex items-center mb-1">
                                            <span class="text-blue-500 mr-2 text-sm">💬</span>
                                            <h4 class="text-blue-700 font-black text-[10px] uppercase tracking-wider">Catatan Staf:</h4>
                                        </div>
                                        <p class="text-blue-600 font-bold text-xs italic">"{{ $task->submission_notes }}"</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                        
                        <div class="w-full sm:w-auto text-center shrink-0 flex flex-col gap-2">
                            
                            <!-- TOMBOL MASUK KE HALAMAN DETAIL (BARU) -->
                            <a href="{{ route('mission.detail', $task->id) }}" wire:navigate class="w-full bg-purple-100 border-2 border-purple-300 text-purple-700 px-5 py-2 rounded-xl font-black uppercase text-xs sm:text-sm hover:bg-purple-200 transition cursor-pointer flex items-center justify-center gap-2">
                                <span>🔎</span> LIHAT DETAIL
                            </a>

                            @if($task->status === 'Available')
                                <button wire:click="takeMission({{ $task->id }})" class="w-full bg-blue-500 border-b-4 border-blue-700 text-white px-5 py-2 rounded-xl font-black uppercase text-sm active:translate-y-1 active:border-b-0 hover:bg-blue-400 transition cursor-pointer">
                                    AMBIL MISI 🎮
                                </button>
                            
                            @elseif($task->status === 'In Progress')
                                @if(Auth::id() === $task->assignee_id)
                                    <button wire:click="openSubmitModal({{ $task->id }})" class="w-full bg-orange-500 border-b-4 border-orange-700 text-white px-5 py-2 rounded-xl font-black uppercase text-sm active:translate-y-1 active:border-b-0 hover:bg-orange-400 transition cursor-pointer">
                                        KUMPUL TUGAS 📤
                                    </button>
                                @else
                                    <span class="bg-gray-200 text-gray-500 border-2 border-gray-300 px-4 py-2 rounded-xl font-black uppercase text-xs inline-block">Dikerjakan Orang</span>
                                @endif

                            @elseif($task->status === 'Submitted')
                                @hasrole('Super Admin')
                                    <button wire:click="approveMission({{ $task->id }})" class="w-full bg-green-500 border-b-4 border-green-700 text-white px-5 py-2 rounded-xl font-black uppercase text-xs sm:text-sm active:translate-y-1 active:border-b-0 hover:bg-green-400 transition cursor-pointer">
                                        APPROVE ✅
                                    </button>
                                    <button wire:click="openRevisionModal({{ $task->id }})" class="w-full bg-red-500 border-b-4 border-red-700 text-white px-5 py-2 rounded-xl font-black uppercase text-xs sm:text-sm active:translate-y-1 active:border-b-0 hover:bg-red-400 transition cursor-pointer">
                                        MINTA REVISI ⚠️
                                    </button>
                                    
                                    <div class="mt-2 flex flex-col gap-1">
                                        <!-- FILE HASIL KARYA KARYAWAN (G-Drive URL) -->
                                        @if(is_array($task->submission_file_path) && count($task->submission_file_path) > 0)
                                            @foreach($task->submission_file_path as $index => $fileData)
                                                @php
                                                    $link = is_array($fileData) ? ($fileData['url'] ?? '#') : $fileData;
                                                @endphp
                                                <a href="{{ $link }}" target="_blank" class="text-[10px] bg-purple-100 text-purple-700 px-2 py-1 rounded border border-purple-300 font-bold hover:bg-purple-200 transition flex items-center justify-center gap-1 cursor-pointer">
                                                    <span>🚀</span> Cek Hasil Karya {{ $index + 1 }}
                                                </a>
                                            @endforeach
                                        @endif
                                    </div>
                                @else
                                    <span class="bg-yellow-200 text-yellow-700 border-2 border-yellow-400 px-4 py-2 rounded-xl font-black uppercase text-xs inline-block shadow-inner animate-pulse">Menunggu Review ⏳</span>
                                @endhasrole

                            @elseif($task->status === 'Completed')
                                <span class="bg-green-100 text-green-700 border-2 border-green-400 px-5 py-2 rounded-xl font-black uppercase text-sm inline-block shadow-inner">
                                    MISI SELESAI 🎉
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-white/50 border-4 border-dashed border-blue-300 rounded-3xl p-10 text-center backdrop-blur-sm">
                        <span class="text-5xl mb-4 block">🏜️</span>
                        <h3 class="text-xl font-black text-blue-900 uppercase">Belum Ada Misi</h3>
                        <p class="text-blue-700 font-bold mt-2">Komandan belum menjatuhkan misi baru.</p>
                    </div>
                @endforelse
            </div>
            
            <!-- PAGINASI (Navigation Keren Livewire) -->
            <div class="mt-6">
                {{ $tasks->links(data: ['scrollTo' => false]) }}
            </div>
        </div>
    </div>

    <!-- MODAL SUBMIT KARYAWAN -->
    @if($showSubmitModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-blue-950/80 backdrop-blur-sm px-4">
            <div class="bg-white border-8 border-orange-400 rounded-3xl p-6 w-full max-w-md shadow-[0_15px_30px_rgba(0,0,0,0.5)] transform scale-100 transition-all">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-orange-100 rounded-full border-4 border-orange-300 flex items-center justify-center mx-auto mb-2 text-3xl shadow-inner">📤</div>
                    <h2 class="text-orange-600 font-black uppercase text-2xl">Kumpul Hasil</h2>
                    <p class="text-gray-500 font-bold text-xs mt-1">Upload karya terbaikmu, langsung mendarat di G-Drive Bos.</p>
                </div>
                
                <form wire:submit="submitMission">
                    @if(in_array('Email', $selectedTaskPlatforms))
                        <div class="mb-4 bg-yellow-50 p-3 rounded-xl border-2 border-yellow-300">
                            <label class="block text-yellow-900 font-black text-xs uppercase mb-2 flex items-center gap-1"><span>📧</span> Laporan: Jumlah Email Terkirim</label>
                            <input type="number" wire:model="email_sent" class="w-full bg-white border-4 border-yellow-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-yellow-500 transition text-sm" placeholder="Contoh: 1500">
                            @error('email_sent') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div class="mb-4 bg-gray-100 p-3 rounded-xl border-2 border-dashed border-gray-300">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-2">Upload Karya (Bisa Banyak File)</label>
                        <input type="file" multiple wire:model="submissionFiles" class="w-full text-xs text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-black file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 cursor-pointer">
                        <span class="text-orange-500 font-bold text-xs mt-1 block animate-pulse" wire:loading wire:target="submissionFiles">Transit Server... ⏳</span>
                        @error('submissionFiles') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                        @error('submissionFiles.*') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold text-xs uppercase mb-2">Catatan (Opsional)</label>
                        <textarea wire:model="submissionNotes" rows="2" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-2 font-bold text-gray-700 focus:outline-none focus:border-orange-400 transition text-sm"></textarea>
                    </div>
                    
                    <div class="flex space-x-3 mt-6">
                        <button type="button" wire:click="closeSubmitModal" class="w-1/3 bg-gray-400 border-b-4 border-gray-600 text-white px-4 py-3 rounded-xl font-black uppercase hover:bg-gray-500 transition cursor-pointer">BATAL</button>
                        <button type="submit" class="w-2/3 bg-orange-500 border-b-4 border-orange-700 text-white px-4 py-3 rounded-xl font-black uppercase hover:bg-orange-400 transition flex justify-center items-center cursor-pointer">
                            <span wire:loading.remove wire:target="submitMission">SUBMIT 🚀</span>
                            <span wire:loading wire:target="submitMission">UPLOADING... ⏳</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL MINTA REVISI -->
    @if($showRevisionModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-red-950/80 backdrop-blur-sm px-4">
            <div class="bg-white border-8 border-red-500 rounded-3xl p-6 w-full max-w-md shadow-[0_15px_30px_rgba(0,0,0,0.5)] transform scale-100 transition-all">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-red-100 rounded-full border-4 border-red-300 flex items-center justify-center mx-auto mb-2 text-3xl shadow-inner">⚠️</div>
                    <h2 class="text-red-600 font-black uppercase text-2xl">Minta Revisi</h2>
                </div>
                <form wire:submit="requestRevision">
                    <div class="mb-4">
                        <label class="block text-gray-700 font-bold text-sm uppercase mb-2">Catatan Untuk Staf</label>
                        <textarea wire:model="revisionNotes" rows="3" class="w-full bg-gray-50 border-4 border-gray-300 rounded-xl px-4 py-3 font-bold text-gray-700 focus:outline-none focus:border-red-400 transition"></textarea>
                        @error('revisionNotes') <span class="text-red-500 font-bold text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex space-x-3 mt-6">
                        <button type="button" wire:click="closeRevisionModal" class="w-1/3 bg-gray-400 border-b-4 border-gray-600 text-white px-4 py-3 rounded-xl font-black uppercase hover:bg-gray-500 transition cursor-pointer">BATAL</button>
                        <button type="submit" class="w-2/3 bg-red-500 border-b-4 border-red-700 text-white px-4 py-3 rounded-xl font-black uppercase hover:bg-red-400 transition flex justify-center items-center cursor-pointer">
                            <span wire:loading.remove wire:target="requestRevision">KEMBALIKAN 🔙</span>
                            <span wire:loading wire:target="requestRevision">PROSES... ⏳</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>