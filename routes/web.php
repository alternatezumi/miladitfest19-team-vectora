<?php

use Illuminate\Support\Facades\Route;

// =====================================================================
// JANGAN pindahkan/format ulang baris di luar blok milik sendiri.
// Tambahkan rute baru di BARIS PALING BAWAH blok masing-masing.
// Nama route wajib tercatat di CONTEXT_TIM.md sebelum dipakai Frontend.
// =====================================================================

// ===== BLOK A: PUBLIK DAN AUTH (be-core) — MULAI =====
Route::get('/', function () {
    return view('welcome');
})->name('beranda');
// ===== BLOK A: PUBLIK DAN AUTH (be-core) — SELESAI =====


// ===== BLOK B: PENDAFTARAN DAN VERIFIKASI (be-core) — MULAI =====
// (kosong: diisi be-core pada Blok 2)
// ===== BLOK B: PENDAFTARAN DAN VERIFIKASI (be-core) — SELESAI =====


// ===== BLOK C: RETRIBUSI (be-retribusi) — MULAI =====
// (kosong: diisi be-retribusi)
// ===== BLOK C: RETRIBUSI (be-retribusi) — SELESAI =====


// ===== BLOK D1: HALAMAN FRONTEND PETA (fe-peta) — MULAI =====
// (kosong: diisi fe-peta)
// ===== BLOK D1: HALAMAN FRONTEND PETA (fe-peta) — SELESAI =====


// ===== BLOK D2: HALAMAN FRONTEND DASHBOARD (fe-dashboard) — MULAI =====
// (kosong: diisi fe-dashboard)
// ===== BLOK D2: HALAMAN FRONTEND DASHBOARD (fe-dashboard) — SELESAI =====
