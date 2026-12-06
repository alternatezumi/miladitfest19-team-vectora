<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\Paguyuban;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Kata sandi akun demo (data fiktif, lihat CONTEXT_TIM.md seksi 7). */
    private const PASSWORD_DEMO = 'password123';

    public function showLogin(): View
    {
        // Akun demo diambil dari database (domain @demo.test), hanya di luar produksi.
        $akunDemo = app()->isProduction()
            ? collect()
            : Pengguna::where('email', 'like', '%@demo.test')
                ->orderBy('id')
                ->get(['nama', 'email', 'peran'])
                ->map(fn ($p) => ['nama' => $p->nama, 'email' => $p->email, 'peran' => $p->peran]);

        return view('auth.login', [
            'akunDemo' => $akunDemo,
            'passwordDemo' => app()->isProduction() ? null : self::PASSWORD_DEMO,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($kredensial, $request->boolean('ingat'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();

        if ($pengguna->punyaPeran(Pengguna::PERAN_SATPOL, Pengguna::PERAN_DISPERINDAG)) {
            LogAudit::create([
                'pengguna_id' => $pengguna->id,
                'aksi' => 'login',
                'jenis_objek' => 'auth',
                'objek_id' => $pengguna->id,
                'waktu' => now(),
                'keterangan' => "Login admin ({$pengguna->peran}): {$pengguna->email}",
            ]);
        }

        return redirect($this->tujuanSetelahLogin($pengguna))
            ->with('sukses', "Selamat datang, {$pengguna->nama}.");
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $tervalidasi = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:pengguna,email'],
            'no_hp' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'peran' => ['required', Rule::in([Pengguna::PERAN_PKL, Pengguna::PERAN_KETUA])],
            'nama_paguyuban' => ['required_if:peran,ketua_paguyuban', 'nullable', 'string', 'max:120'],
            'kawasan' => ['required_if:peran,ketua_paguyuban', 'nullable', 'string', 'max:120'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 120 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.max' => 'Nomor HP maksimal 25 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'peran.required' => 'Tipe akun wajib dipilih.',
            'peran.in' => 'Tipe akun hanya boleh PKL Mandiri atau Ketua Paguyuban.',
            'nama_paguyuban.required_if' => 'Nama kelompok paguyuban wajib diisi untuk Ketua Paguyuban.',
            'nama_paguyuban.max' => 'Nama kelompok paguyuban maksimal 120 karakter.',
            'kawasan.required_if' => 'Kawasan paguyuban wajib diisi untuk Ketua Paguyuban.',
            'kawasan.max' => 'Kawasan paguyuban maksimal 120 karakter.',
        ]);

        $pengguna = DB::transaction(function () use ($tervalidasi): Pengguna {
            $pengguna = Pengguna::create([
                'nama' => $tervalidasi['nama'],
                'email' => $tervalidasi['email'],
                'no_hp' => $tervalidasi['no_hp'],
                'password' => Hash::make($tervalidasi['password']),
                'peran' => $tervalidasi['peran'],
            ]);

            if ($tervalidasi['peran'] === Pengguna::PERAN_KETUA) {
                $paguyuban = Paguyuban::create([
                    'nama_kelompok' => $tervalidasi['nama_paguyuban'],
                    'kawasan' => $tervalidasi['kawasan'],
                    'ketua_id' => $pengguna->id,
                ]);

                $pengguna->update(['paguyuban_id' => $paguyuban->id]);
            }

            LogAudit::create([
                'pengguna_id' => $pengguna->id,
                'aksi' => 'registrasi_akun',
                'jenis_objek' => 'auth',
                'objek_id' => $pengguna->id,
                'waktu' => now(),
                'keterangan' => "Registrasi akun baru ({$pengguna->peran}): {$pengguna->email}",
            ]);

            return $pengguna;
        });

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->route('pendaftaran.create')
            ->with('sukses', 'Akun berhasil dibuat. Silakan lengkapi data lapak Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(Route::has('peta.index') ? route('peta.index') : route('beranda'))
            ->with('sukses', 'Anda telah keluar.');
    }

    private function tujuanSetelahLogin(Pengguna $pengguna): string
    {
        return match ($pengguna->peran) {
            Pengguna::PERAN_SATPOL => route('verifikasi.index'),
            Pengguna::PERAN_DISPERINDAG => Route::has('retribusi.index')
                ? route('retribusi.index')
                : url('/retribusi'),
            default => route('pendaftaran.saya'),
        };
    }
}
