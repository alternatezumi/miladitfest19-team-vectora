<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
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
