<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Livewire\MissionBoard; // <-- Tambahkan ini

// Route halaman awal (Welcome)
Route::view('/', 'welcome');

// Route halaman Dashboard
Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Route halaman Mission Board (Baru)
Route::get('/missions', MissionBoard::class)
    ->middleware(['auth', 'verified'])
    ->name('missions');

// Route halaman Analytics (Baru)
Route::get('/analytics', App\Livewire\AnalyticsBoard::class)
    ->middleware(['auth', 'verified'])
    ->name('analytics');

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