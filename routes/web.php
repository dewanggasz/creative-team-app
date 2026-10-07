<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Route halaman awal (Welcome)
Route::view('/', 'welcome');

// Route halaman Dashboard (Dilindungi middleware auth, jadi harus login)
Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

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