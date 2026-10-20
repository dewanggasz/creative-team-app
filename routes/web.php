<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Livewire\MissionBoard; 
use App\Livewire\AnalyticsBoard;
use App\Livewire\PlayerDashboard; // <-- Tambahan untuk Livewire Dashboard
use Illuminate\Support\Facades\Http;


// Route halaman awal (Welcome)
Route::view('/', 'welcome');

// Route halaman Dashboard (Sudah diganti ke Livewire Component)
Route::get('/dashboard', PlayerDashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Route halaman Mission Board
Route::get('/missions', MissionBoard::class)
    ->middleware(['auth', 'verified'])
    ->name('missions');

// Route Halaman DETAIL MISI (BARU)
Route::get('/missions/{id}', App\Livewire\TaskDetail::class)
    ->middleware(['auth', 'verified'])
    ->name('mission.detail');

// Route halaman Analytics
Route::get('/analytics', AnalyticsBoard::class)
    ->middleware(['auth', 'verified'])
    ->name('analytics');

// Route halaman Crew Management (Khusus Admin)
Route::get('/crew', App\Livewire\UserManagement::class)
    ->middleware(['auth', 'verified'])
    ->name('crew');

// Route halaman Calendar
Route::get('/calendar', App\Livewire\ContentCalendar::class)
    ->middleware(['auth', 'verified'])
    ->name('calendar');

// Route halaman Profil bawaan Breeze
Route::view('/profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Route Logout Custom kita
Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// Memanggil route bawaan Breeze (login, register, dll)
require __DIR__.'/auth.php';