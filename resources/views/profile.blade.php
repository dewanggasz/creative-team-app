<x-admin-layout>
    <!-- CSS SIHIR: Menyulap form bawaan Laravel Breeze menjadi UI Game -->
    <style>
        /* Mengubah Kotak Input */
        .game-profile-wrapper input[type="text"],
        .game-profile-wrapper input[type="email"],
        .game-profile-wrapper input[type="password"] {
            border: 4px solid #d1d5db !important;
            border-radius: 1rem !important;
            padding: 0.75rem 1rem !important;
            font-weight: 800 !important;
            color: #374151 !important;
            box-shadow: none !important;
            width: 100% !important;
            transition: all 0.2s !important;
            background-color: #f9fafb !important;
        }
        .game-profile-wrapper input:focus {
            border-color: #3b82f6 !important;
            outline: none !important;
            background-color: #ffffff !important;
            transform: scale(1.02) !important;
        }
        
        /* Mengubah Tulisan Label */
        .game-profile-wrapper label {
            font-weight: 900 !important;
            text-transform: uppercase !important;
            font-size: 0.75rem !important;
            color: #6b7280 !important;
            margin-bottom: 0.5rem !important;
            display: block !important;
            letter-spacing: 0.05em !important;
        }

        /* Mengubah Tombol Primary (Save) */
        .game-profile-wrapper button[type="submit"] {
            background-color: #3b82f6 !important;
            color: white !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            border-radius: 0.75rem !important;
            padding: 0.75rem 1.5rem !important;
            border: none !important;
            border-bottom: 4px solid #1d4ed8 !important;
            transition: all 0.1s !important;
            cursor: pointer !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
        }
        .game-profile-wrapper button[type="submit"]:active {
            transform: translateY(4px) !important;
            border-bottom-width: 0px !important;
            box-shadow: none !important;
        }
        .game-profile-wrapper button[type="submit"]:hover {
            background-color: #2563eb !important;
        }

        /* Mengubah Tombol Danger (Hapus Akun) */
        .game-profile-danger button[type="submit"],
        .game-profile-danger x-danger-button,
        .game-profile-danger button {
            background-color: #ef4444 !important;
            border-bottom: 4px solid #b91c1c !important;
            color: white !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            border-radius: 0.75rem !important;
            padding: 0.75rem 1.5rem !important;
            transition: all 0.1s !important;
        }
        .game-profile-danger button:active {
            transform: translateY(4px) !important;
            border-bottom-width: 0px !important;
        }
        .game-profile-danger button:hover {
            background-color: #dc2626 !important;
        }

        /* Menyembunyikan pesan sukses bawaan agar diganti dengan style kita */
        .game-profile-wrapper p.text-sm.text-gray-600 {
            font-weight: 900 !important;
            color: #10b981 !important; 
            text-transform: uppercase !important;
            background-color: #d1fae5 !important;
            padding: 0.5rem 1rem !important;
            border-radius: 0.5rem !important;
            border: 2px solid #34d399 !important;
            margin-left: 1rem !important;
            display: inline-block !important;
        }

        /* Teks deskripsi bawaan */
        .game-profile-wrapper header p {
            display: none !important; /* Sembunyikan deskripsi bawaan karena kita buat sendiri */
        }
        .game-profile-wrapper header h2 {
            display: none !important; /* Sembunyikan judul bawaan */
        }
    </style>

    <!-- Header Title -->
    <div class="mb-8 flex justify-center relative z-10 mt-6 sm:mt-10">
        <div class="bg-teal-500 border-4 border-teal-700 rounded-full px-6 sm:px-10 py-3 sm:py-4 shadow-[0_8px_0_#0f766e] text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1/2 bg-white opacity-20 rounded-t-full pointer-events-none"></div>
            <h1 class="text-white font-black text-xl sm:text-3xl uppercase tracking-widest whitespace-nowrap" style="text-shadow: 2px 2px 0px #0f766e;">
                Player Settings
            </h1>
        </div>
    </div>

    <!-- Container Utama -->
    <div class="max-w-5xl mx-auto space-y-6 sm:space-y-8 relative z-10 px-4 sm:px-0 mb-20">
        
        <!-- BAGIAN 1: KARTU IDENTITAS & UPDATE PROFIL -->
        <div class="bg-white border-8 border-teal-300 rounded-[2rem] p-6 sm:p-8 shadow-[0_12px_0_#5eead4] flex flex-col md:flex-row items-start gap-8 sm:gap-10">
            
            <!-- Avatar Karakter -->
            <div class="relative shrink-0 mx-auto md:mx-0 transform hover:scale-105 transition duration-300">
                <img class="w-32 h-32 sm:w-48 sm:h-48 rounded-full border-8 border-teal-100 shadow-[0_6px_0_#ccfbf1]" src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name) }}&background=14b8a6&color=fff&font-weight=bold&size=200" alt="Avatar">
                
                <!-- Badge Role/Class -->
                <div class="absolute -bottom-4 left-1/2 transform -translate-x-1/2 bg-yellow-400 text-yellow-900 border-4 border-yellow-200 px-5 py-1.5 rounded-full font-black text-[10px] sm:text-xs uppercase tracking-widest shadow-sm whitespace-nowrap">
                    {{ Auth::user()->roles->pluck('name')->first() ?? 'PLAYER' }}
                </div>
            </div>
            
            <!-- Form Update Karakter -->
            <div class="flex-1 w-full game-profile-wrapper">
                <div class="bg-teal-50 border-4 border-teal-100 rounded-3xl p-5 sm:p-8 w-full shadow-inner">
                    <h2 class="text-teal-800 font-black uppercase text-xl sm:text-2xl mb-2 flex items-center gap-3 border-b-4 border-teal-200 pb-3">
                        <span class="text-3xl">📝</span> Ubah Data Karakter
                    </h2>
                    <p class="text-teal-600 font-bold text-xs sm:text-sm uppercase mb-6 tracking-wide">Perbarui nama panggilan dan email login-mu di sini.</p>
                    
                    <!-- Ini memanggil form bawaan Laravel Breeze -->
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>
        </div>

        <!-- BAGIAN 2: KARTU GANTI PASSWORD -->
        <div class="bg-white border-8 border-purple-300 rounded-[2rem] p-6 sm:p-8 shadow-[0_12px_0_#d8b4fe] game-profile-wrapper">
            <div class="flex items-start gap-4 sm:gap-6 flex-col sm:flex-row">
                <div class="w-16 h-16 bg-purple-100 border-4 border-purple-300 rounded-2xl flex items-center justify-center text-3xl shrink-0 shadow-inner mx-auto sm:mx-0">
                    🔑
                </div>
                <div class="flex-1 w-full">
                    <h2 class="text-purple-800 font-black uppercase text-xl sm:text-2xl mb-2 border-b-4 border-purple-200 pb-3 text-center sm:text-left">
                        Ganti Kata Sandi
                    </h2>
                    <p class="text-purple-600 font-bold text-xs sm:text-sm uppercase mb-6 tracking-wide text-center sm:text-left">Pastikan akunmu aman dengan password yang panjang dan unik.</p>
                    
                    <div class="max-w-2xl bg-purple-50 p-6 rounded-3xl border-4 border-purple-100 shadow-inner mx-auto sm:mx-0">
                        <!-- Form ganti password bawaan Laravel Breeze -->
                        <livewire:profile.update-password-form />
                    </div>
                </div>
            </div>
        </div>

        <!-- BAGIAN 3: KARTU ZONA BERBAHAYA (DELETE ACCOUNT) -->
        <div class="bg-red-50 border-8 border-red-200 rounded-[2rem] p-6 sm:p-8 shadow-[0_12px_0_#fecaca] game-profile-danger game-profile-wrapper">
            <div class="flex items-start gap-4 sm:gap-6 flex-col sm:flex-row">
                <div class="w-16 h-16 bg-red-200 border-4 border-red-400 rounded-2xl flex items-center justify-center text-3xl shrink-0 shadow-inner mx-auto sm:mx-0 animate-pulse">
                    ⚠️
                </div>
                <div class="flex-1 w-full">
                    <h2 class="text-red-800 font-black uppercase text-xl sm:text-2xl mb-2 border-b-4 border-red-300 pb-3 text-center sm:text-left">
                        Danger Zone
                    </h2>
                    <p class="text-red-600 font-bold text-xs sm:text-sm mb-6 uppercase tracking-wide text-center sm:text-left">Jika kamu menghapus akun, seluruh data koin, misi, dan pencapaianmu akan hangus selamanya tanpa bisa dikembalikan!</p>
                    
                    <div class="max-w-2xl bg-white p-6 rounded-3xl border-4 border-red-200 shadow-sm mx-auto sm:mx-0">
                        <!-- Tombol Hapus Akun bawaan Laravel Breeze -->
                        <livewire:profile.delete-user-form />
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-admin-layout>