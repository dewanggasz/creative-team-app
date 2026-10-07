<div>
    <div class="relative bg-blue-100 border-8 border-blue-400 rounded-[2rem] sm:rounded-[3rem] p-4 sm:p-6 md:p-8 shadow-[0_12px_0_#1e40af] mt-16 sm:mt-20 mx-1 sm:mx-auto max-w-3xl">
        
        <div class="absolute -top-10 sm:-top-12 left-1/2 transform -translate-x-1/2 w-[95%] sm:w-max z-10">
            <div class="bg-yellow-400 border-4 border-yellow-200 rounded-full px-4 sm:px-8 py-3 sm:py-4 shadow-[0_8px_0_#b45309] flex justify-center items-center relative overflow-hidden text-center">
                <!-- Efek kilauan kuning -->
                <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
                <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #b45309, -1px -1px 0px #b45309, 1px -1px 0px #b45309, -1px 1px 0px #b45309;">
                    Weekly Missions
                </h1>
            </div>
        </div>

        <div class="absolute -top-6 -right-3 sm:-right-4 w-10 h-10 sm:w-12 sm:h-12 bg-red-500 rounded-full border-4 border-white shadow-[0_4px_0_#991b1b] flex items-center justify-center transform rotate-12 cursor-pointer hover:scale-110 transition z-20">
            <svg class="w-6 h-6 sm:w-8 sm:h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
        </div>

        <div class="mt-8 sm:mt-10 mb-6 sm:mb-8 bg-blue-200 rounded-[1.5rem] p-4 sm:p-6 border-b-4 border-blue-300 relative">
            <div class="flex flex-col sm:flex-row justify-between items-center mb-3 sm:mb-2 gap-2">
                <span class="text-blue-800 font-black uppercase tracking-wide text-sm sm:text-base">Task Progress</span>
                <span class="bg-blue-600 text-white text-xs font-black px-3 py-1.5 rounded-lg w-full sm:w-auto text-center">1/5 DONE</span>
            </div>
            
            <div class="h-6 w-full bg-blue-900 rounded-full border-2 border-blue-800 relative overflow-hidden">
                <div class="h-full bg-yellow-400 w-1/5 relative">
                    <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-30 pointer-events-none"></div>
                </div>
            </div>

            <!-- Ikon Hadiah Prize melayang di ujung bar -->
            <div class="absolute -right-2 sm:-right-4 -bottom-4 w-16 h-16 sm:w-20 sm:h-20 bg-orange-500 rounded-2xl border-4 border-white shadow-[0_6px_0_#c2410c] flex items-center justify-center transform rotate-6 z-10 animate-bounce">
                <svg class="w-8 h-8 sm:w-10 sm:h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"></path></svg>
                <div class="absolute -bottom-3 bg-yellow-300 text-yellow-900 text-[9px] sm:text-[10px] font-black px-2 py-0.5 rounded-md border-2 border-yellow-500">PRIZE</div>
            </div>
        </div>

        <div class="space-y-4 sm:space-y-5">
            
            <!-- Misi 1: Status Selesai (Bisa di Claim) -->
            <div class="flex flex-col sm:flex-row items-center justify-between bg-white border-b-[6px] border-gray-300 rounded-2xl p-4 sm:p-5 transition transform hover:-translate-y-1 gap-4">
                <div class="flex items-center w-full sm:w-auto">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 bg-green-100 rounded-xl border-2 border-green-300 flex items-center justify-center mr-3 sm:mr-4 flex-shrink-0">
                        <span class="text-2xl sm:text-3xl">📅</span>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-black text-gray-800 uppercase text-base sm:text-lg leading-tight">Buat Draft Konten</h3>
                        <p class="text-xs sm:text-sm font-bold text-gray-500 uppercase mt-0.5">Login 1 Day</p>
                    </div>
                </div>
                
                <!-- TOMBOL AJAIB LIVEWIRE -->
                @if($dailyClaimed)
                    <button disabled class="w-full sm:w-auto bg-gray-400 border-b-4 border-gray-600 text-white px-6 py-3 rounded-xl font-black uppercase tracking-widest flex flex-col items-center justify-center cursor-not-allowed opacity-80">
                        <span class="text-shadow-sm text-base sm:text-lg">CLAIMED ✅</span>
                    </button>
                @else
                    <button wire:click="claimDaily" wire:loading.attr="disabled" class="w-full sm:w-auto bg-green-500 border-b-4 border-green-700 text-white px-6 py-3 rounded-xl font-black uppercase tracking-widest active:translate-y-1 active:border-b-0 transition flex flex-col items-center justify-center hover:bg-green-400">
                        <span class="text-shadow-sm text-base sm:text-lg" wire:loading.remove wire:target="claimDaily">CLAIM +20 🪙</span>
                        <span class="text-shadow-sm text-base sm:text-lg" wire:loading wire:target="claimDaily">⏳...</span>
                    </button>
                @endif
            </div>

            <!-- Misi 2: Status Progress (Belum selesai) -->
            <div class="flex flex-col sm:flex-row items-center justify-between bg-blue-50 border-b-[6px] border-blue-200 rounded-2xl p-4 sm:p-5 gap-4">
                <div class="flex items-center w-full sm:flex-1">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 bg-blue-100 rounded-xl border-2 border-blue-300 flex items-center justify-center mr-3 sm:mr-4 flex-shrink-0">
                        <span class="text-2xl sm:text-3xl">🎨</span>
                    </div>
                    <div class="w-full sm:pr-6">
                        <h3 class="font-black text-gray-800 uppercase text-base sm:text-lg leading-tight">Desain Aset Visual</h3>
                        <div class="w-full h-3 sm:h-4 bg-gray-300 rounded-full mt-2 border border-gray-400">
                            <div class="h-full bg-orange-500 rounded-full w-[30%]"></div>
                        </div>
                        <p class="text-[10px] sm:text-xs font-bold text-gray-500 uppercase mt-1 text-right">3/10 DONE</p>
                    </div>
                </div>
                <div class="flex flex-row sm:flex-col items-center justify-center bg-gray-100 border-2 border-gray-200 rounded-xl w-full sm:w-24 py-2 gap-2 sm:gap-0">
                    <span class="text-xl sm:text-2xl">🪙</span>
                    <span class="font-black text-gray-600 text-sm sm:text-base">30 Coins</span>
                </div>
            </div>

            <!-- Misi 3: Status Terkunci (Locked) -->
            <div class="flex flex-col sm:flex-row items-center justify-between bg-gray-200 border-b-[6px] border-gray-300 rounded-2xl p-4 sm:p-5 opacity-70 gap-4">
                <div class="flex items-center w-full sm:w-auto">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 bg-gray-300 rounded-xl border-2 border-gray-400 flex items-center justify-center mr-3 sm:mr-4 flex-shrink-0">
                        <span class="text-2xl sm:text-3xl">🎬</span>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-black text-gray-600 uppercase text-base sm:text-lg leading-tight">Edit Video Reels</h3>
                        <p class="text-xs sm:text-sm font-bold text-gray-500 uppercase mt-0.5">Terkunci</p>
                    </div>
                </div>
                <div class="w-full sm:w-auto bg-gray-400 border-b-4 border-gray-500 text-white px-6 py-3 rounded-xl font-black uppercase tracking-widest flex items-center justify-center">
                    <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"></path></svg>
                </div>
            </div>

        </div>
    </div>
</div>