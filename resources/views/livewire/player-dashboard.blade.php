<div>
    <div class="relative bg-blue-100 border-8 border-blue-400 rounded-[2rem] sm:rounded-[3rem] p-4 sm:p-6 md:p-8 shadow-[0_12px_0_#1e40af] mt-16 sm:mt-20 mx-1 sm:mx-auto max-w-3xl">
        
        <div class="absolute -top-10 sm:-top-12 left-1/2 transform -translate-x-1/2 w-[95%] sm:w-max z-10">
            <div class="bg-yellow-400 border-4 border-yellow-200 rounded-full px-4 sm:px-8 py-3 sm:py-4 shadow-[0_8px_0_#b45309] flex justify-center items-center relative overflow-hidden text-center">
                <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
                <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #b45309, -1px -1px 0px #b45309, 1px -1px 0px #b45309, -1px 1px 0px #b45309;">
                    My Missions
                </h1>
            </div>
        </div>

        <div class="absolute -top-6 -right-3 sm:-right-4 w-10 h-10 sm:w-12 sm:h-12 bg-red-500 rounded-full border-4 border-white shadow-[0_4px_0_#991b1b] flex items-center justify-center transform rotate-12 cursor-pointer hover:scale-110 transition z-20">
            <svg class="w-6 h-6 sm:w-8 sm:h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
        </div>

        <div class="mt-8 sm:mt-10 mb-6 sm:mb-8 bg-blue-200 rounded-[1.5rem] p-4 sm:p-6 border-b-4 border-blue-300 relative">
            <div class="flex flex-col sm:flex-row justify-between items-center mb-3 sm:mb-2 gap-2">
                <span class="text-blue-800 font-black uppercase tracking-wide text-sm sm:text-base">Task Progress (Milestone)</span>
                <span class="bg-blue-600 text-white text-xs font-black px-3 py-1.5 rounded-lg w-full sm:w-auto text-center">
                    {{ $currentProgress }}/{{ $targetMilestone }} DONE
                </span>
            </div>
            
            <div class="h-6 w-full bg-blue-900 rounded-full border-2 border-blue-800 relative overflow-hidden">
                <!-- Bar kuning menyesuaikan persentase dari database -->
                <div class="h-full bg-yellow-400 relative transition-all duration-1000 ease-out" style="width: {{ $progressPercentage }}%;">
                    <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-30 pointer-events-none"></div>
                </div>
            </div>

            <!-- Ikon Hadiah Prize (Sekarang Hidup!) -->
            @if($canClaimPrize)
                <!-- Kondisi 1: Progress 100% & Belum Diklaim (Bisa Diklik, Bersinar) -->
                <button wire:click="claimPrize" class="absolute -right-2 sm:-right-4 -bottom-4 w-16 h-16 sm:w-20 sm:h-20 bg-yellow-400 rounded-2xl border-4 border-white shadow-[0_6px_0_#ca8a04] flex items-center justify-center transform rotate-6 z-10 animate-bounce cursor-pointer hover:bg-yellow-300 hover:scale-110 transition">
                    <svg class="w-8 h-8 sm:w-10 sm:h-10 text-white animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"></path></svg>
                    <div class="absolute -bottom-3 bg-green-400 text-green-900 text-[9px] sm:text-[10px] font-black px-2 py-0.5 rounded-md border-2 border-green-600">CLAIM!</div>
                </button>
            @else
                <!-- Kondisi 2: Progress Belum Sampai Target (Terkunci) -->
                <div class="absolute -right-2 sm:-right-4 -bottom-4 w-16 h-16 sm:w-20 sm:h-20 bg-gray-600 rounded-2xl border-4 border-white shadow-[0_6px_0_#374151] flex items-center justify-center transform rotate-6 z-10 opacity-80 cursor-not-allowed">
                    <span class="text-2xl sm:text-3xl grayscale">🔒</span>
                    <div class="absolute -bottom-3 bg-gray-500 text-gray-200 text-[9px] sm:text-[10px] font-black px-2 py-0.5 rounded-md border-2 border-gray-700">LOCKED</div>
                </div>
            @endif
        </div>

        <!-- Pesan Notifikasi jika berhasil jackpot -->
        @if (session()->has('message'))
            <div class="mt-4 bg-yellow-300 border-4 border-yellow-500 text-yellow-900 font-black p-3 rounded-xl shadow-sm text-center animate-bounce z-20 relative">
                {{ session('message') }}
            </div>
        @endif

        <div class="space-y-4 sm:space-y-5">
            
            <div class="flex flex-col sm:flex-row items-center justify-between bg-white border-b-[6px] border-gray-300 rounded-2xl p-4 sm:p-5 transition transform hover:-translate-y-1 gap-4">
                <div class="flex items-center w-full sm:w-auto">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 bg-green-100 rounded-xl border-2 border-green-300 flex items-center justify-center mr-3 sm:mr-4 flex-shrink-0">
                        <span class="text-2xl sm:text-3xl">🌞</span>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-black text-gray-800 uppercase text-base sm:text-lg leading-tight">Absen Harian (Daily Login)</h3>
                        <p class="text-xs sm:text-sm font-bold text-gray-500 uppercase mt-0.5">Reset setiap hari</p>
                    </div>
                </div>
                
                @if($dailyClaimed)
                    <button disabled class="w-full sm:w-auto bg-gray-400 border-b-4 border-gray-600 text-white px-6 py-3 rounded-xl font-black uppercase tracking-widest flex flex-col items-center justify-center cursor-not-allowed opacity-80">
                        <span class="text-shadow-sm text-base sm:text-lg">CLAIMED ✅</span>
                    </button>
                @else
                    <button wire:click="claimDaily" wire:loading.attr="disabled" class="w-full sm:w-auto bg-green-500 border-b-4 border-green-700 text-white px-6 py-3 rounded-xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 transition flex flex-col items-center justify-center hover:bg-green-400 cursor-pointer">
                        <span class="text-shadow-sm text-base sm:text-lg" wire:loading.remove wire:target="claimDaily">CLAIM +20 🪙</span>
                        <span class="text-shadow-sm text-base sm:text-lg" wire:loading wire:target="claimDaily">⏳...</span>
                    </button>
                @endif
            </div>

            @forelse($myMissions as $mission)
                @php
                    // Menentukan warna kotak berdasarkan status
                    $boxColor = 'bg-blue-50 border-blue-200';
                    $iconColor = 'bg-blue-100 border-blue-300';
                    $icon = '🔥';
                    
                    if($mission->status === 'Submitted') {
                        $boxColor = 'bg-yellow-50 border-yellow-200';
                        $iconColor = 'bg-yellow-100 border-yellow-300';
                        $icon = '⏳';
                    } elseif($mission->status === 'Completed') {
                        $boxColor = 'bg-green-50 border-green-200 opacity-70';
                        $iconColor = 'bg-green-100 border-green-300';
                        $icon = '✅';
                    }
                @endphp

                <div wire:key="dash-mission-{{ $mission->id }}" class="flex flex-col sm:flex-row items-center justify-between {{ $boxColor }} border-b-[6px] rounded-2xl p-4 sm:p-5 gap-4">
                    <div class="flex items-center w-full sm:flex-1">
                        <div class="w-12 h-12 sm:w-14 sm:h-14 {{ $iconColor }} rounded-xl border-2 flex items-center justify-center mr-3 sm:mr-4 flex-shrink-0">
                            <span class="text-2xl sm:text-3xl">{{ $icon }}</span>
                        </div>
                        <div class="w-full sm:pr-6">
                            <h3 class="font-black text-gray-800 uppercase text-base sm:text-lg leading-tight">{{ $mission->title }}</h3>
                            <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase mt-1">Status: {{ $mission->status }}</p>
                        </div>
                    </div>
                    
                    <div class="flex flex-row sm:flex-col items-center justify-center bg-gray-100 border-2 border-gray-200 rounded-xl w-full sm:w-24 py-2 gap-2 sm:gap-0 shrink-0 shadow-inner">
                        <span class="text-xl sm:text-2xl">🪙</span>
                        <span class="font-black text-gray-600 text-sm sm:text-base">{{ $mission->reward_coins }} C</span>
                    </div>
                </div>
            @empty
                <!-- Tampilan jika staf belum mengambil misi satupun -->
                <div class="text-center py-8 bg-white/50 border-4 border-dashed border-gray-300 rounded-2xl">
                    <span class="text-4xl mb-2 block">🏜️</span>
                    <h3 class="font-black text-gray-500 uppercase text-lg">Area Kosong</h3>
                    <p class="text-sm font-bold text-gray-400 mt-1">Kamu belum mengambil misi apapun dari Mission Board.</p>
                </div>
            @endforelse

        </div>
    </div>
</div>