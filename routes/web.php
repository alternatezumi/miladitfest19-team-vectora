<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PetaController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

// =====================================================================
// JANGAN pindahkan/format ulang baris di luar blok milik sendiri.
// Tambahkan rute baru di BARIS PALING BAWAH blok masing-masing.
// Nama route wajib tercatat di CONTEXT_TIM.md sebelum dipakai Frontend.
// =====================================================================

// ===== BLOK A: PUBLIK DAN AUTH (be-core) — MULAI =====
Route::get('/', function () {
    return Route::has('peta.index') ? redirect()->route('peta.index') : view('welcome');
})->name('beranda');
Route::get('/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest')->name('login.proses');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/api/peta/lapak', [PetaController::class, 'api'])->name('api.peta.lapak');
Route::get('/daftar', [AuthController::class, 'showRegister'])->middleware('guest')->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('guest')->name('register.store');
// ===== BLOK A: PUBLIK DAN AUTH (be-core) — SELESAI =====


// ===== BLOK B: PENDAFTARAN DAN VERIFIKASI (be-core) — MULAI =====
Route::middleware(['auth', 'peran:pkl,ketua_paguyuban'])->group(function () {
    Route::get('/pendaftaran', [PendaftaranController::class, 'create'])->name('pendaftaran.create');
    Route::post('/pendaftaran', [PendaftaranController::class, 'store'])->name('pendaftaran.store');
    Route::get('/pendaftaran/saya', [PendaftaranController::class, 'saya'])->name('pendaftaran.saya');
});

Route::post('/pendaftaran/kolektif', [PendaftaranController::class, 'storeKolektif'])
    ->middleware(['auth', 'peran:ketua_paguyuban'])
    ->name('pendaftaran.kolektif.store');

Route::middleware(['auth', 'peran:admin_satpol'])->group(function () {
    Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
    Route::get('/verifikasi/{perizinan}', [VerifikasiController::class, 'show'])->name('verifikasi.show');
    Route::post('/verifikasi/{perizinan}/keputusan', [VerifikasiController::class, 'keputusan'])->name('verifikasi.keputusan');
});
// ===== BLOK B: PENDAFTARAN DAN VERIFIKASI (be-core) — SELESAI =====


// ===== BLOK C: RETRIBUSI (be-retribusi) — MULAI =====
use App\Http\Controllers\EksporRetribusiController;
use App\Http\Controllers\RetribusiController;
use App\Http\Controllers\ZonaController;

Route::middleware(['auth', 'peran:pkl,ketua_paguyuban'])
    ->prefix('retribusi')
    ->group(function () {
        Route::get('/riwayat', [RetribusiController::class, 'riwayat'])
            ->name('retribusi.riwayat');
    });

Route::middleware(['auth', 'peran:admin_disperindag,admin_satpol'])
    ->prefix('retribusi')
    ->group(function () {
        Route::get('/', [RetribusiController::class, 'index'])
            ->name('retribusi.index');
    });

Route::middleware(['auth', 'peran:admin_disperindag'])
    ->prefix('retribusi')
    ->group(function () {
        Route::get('/zona', [ZonaController::class, 'index'])
            ->name('zona.index');

        Route::post('/zona', [ZonaController::class, 'store'])
            ->name('zona.store');

        Route::put('/zona/{zona}', [ZonaController::class, 'update'])
            ->name('zona.update');

        Route::post('/terbit', [RetribusiController::class, 'terbit'])
            ->name('retribusi.terbit');

        Route::post('/{tagihan}/lunas', [RetribusiController::class, 'lunas'])
            ->name('retribusi.lunas');

        Route::get('/ekspor-pdf', [EksporRetribusiController::class, 'export'])
            ->name('retribusi.ekspor');
    });
// ===== BLOK C: RETRIBUSI (be-retribusi) — SELESAI =====


// ===== BLOK D1: HALAMAN FRONTEND PETA (fe-peta) — MULAI =====
Route::get('/peta', [\App\Http\Controllers\PetaController::class, 'index'])->name('peta.index');
Route::get('/lapak/{lapak}', [\App\Http\Controllers\PetaController::class, 'show'])->name('lapak.detail');
// ===== BLOK D1: HALAMAN FRONTEND PETA (fe-peta) — SELESAI =====


// ===== BLOK D2: HALAMAN FRONTEND DASHBOARD (fe-dashboard) — MULAI =====
// (kosong: diisi fe-dashboard)
// ===== BLOK D2: HALAMAN FRONTEND DASHBOARD (fe-dashboard) — SELESAI =====
