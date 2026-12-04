<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RetribusiController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('login.post');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])
    ->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:6,1')
    ->name('password.reset');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:6,1')
    ->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [RetribusiController::class, 'index'])->name('dashboard');

    Route::post('/retribusi/store', [RetribusiController::class, 'store'])->name('retribusi.store');
    Route::put('/retribusi/{retribusi}', [RetribusiController::class, 'update'])->name('retribusi.update');
    Route::delete('/retribusi/{retribusi}', [RetribusiController::class, 'destroy'])->name('retribusi.destroy');

    Route::post('/pelanggan/store', [RetribusiController::class, 'storePelanggan'])->name('pelanggan.store');
    Route::put('/pelanggan/{pelanggan}', [RetribusiController::class, 'updatePelanggan'])->name('pelanggan.update');
    Route::delete('/pelanggan/{pelanggan}', [RetribusiController::class, 'destroyPelanggan'])->name('pelanggan.destroy');

    Route::get('/rekapitulasi/{jenis?}', [RetribusiController::class, 'rekapitulasi'])->name('rekapitulasi');
});
git init