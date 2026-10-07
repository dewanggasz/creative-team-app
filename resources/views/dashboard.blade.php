<x-admin-layout>
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">
                Welcome back, {{ explode(' ', Auth::user()->name)[0] }}! 👋
            </h2>
            <p class="text-sm text-gray-500 mt-1">Here's what's happening in your creative hub today.</p>
        </div>
        <div class="mt-4 md:mt-0">
            <button class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 shadow-sm transition-all">
                + New Task
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 mb-8 md:grid-cols-2 xl:grid-cols-4">
        <!-- Widget 1 -->
        <div class="p-6 bg-white rounded-xl shadow-sm border border-gray-100 flex items-center space-x-4">
            <div class="p-3 bg-blue-50 text-blue-600 rounded-lg">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500">Active Tasks</p>
                <p class="text-2xl font-bold text-gray-800">12</p>
            </div>
        </div>

        <!-- Widget 2 -->
        <div class="p-6 bg-white rounded-xl shadow-sm border border-gray-100 flex items-center space-x-4">
            <div class="p-3 bg-yellow-50 text-yellow-600 rounded-lg">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500">Pending Review</p>
                <p class="text-2xl font-bold text-gray-800">4</p>
            </div>
        </div>

        <!-- Widget 3 -->
        <div class="p-6 bg-white rounded-xl shadow-sm border border-gray-100 flex items-center space-x-4">
            <div class="p-3 bg-green-50 text-green-600 rounded-lg">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500">Approved</p>
                <p class="text-2xl font-bold text-gray-800">28</p>
            </div>
        </div>

        <!-- Widget 4 -->
        <div class="p-6 bg-white rounded-xl shadow-sm border border-gray-100 flex items-center space-x-4">
            <div class="p-3 bg-purple-50 text-purple-600 rounded-lg">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500">Team Members</p>
                <p class="text-2xl font-bold text-gray-800">6</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-4">Informasi Akun Anda</h3>
        <div class="p-4 bg-indigo-50 border border-indigo-100 rounded-lg">
            <p class="text-sm text-gray-700"><strong>Nama:</strong> {{ Auth::user()->name }}</p>
            <p class="text-sm text-gray-700 mt-2"><strong>Email:</strong> {{ Auth::user()->email }}</p>
            <p class="text-sm text-gray-700 mt-2">
                <strong>Role Sistem:</strong> 
                <span class="inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-indigo-100 bg-indigo-700 rounded-full">
                    {{ Auth::user()->roles->pluck('name')->first() ?? 'Tidak ada role' }}
                </span>
            </p>
        </div>
    </div>
</x-admin-layout>