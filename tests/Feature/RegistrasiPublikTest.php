<?php

namespace Tests\Feature;

use App\Models\Paguyuban;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RegistrasiPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_dapat_membuka_halaman_daftar(): void
    {
        $this->withoutVite()
            ->get('/daftar')
            ->assertOk()
            ->assertSee('Daftar Akun Baru')
            ->assertSee('PKL Mandiri')
            ->assertSee('Ketua Paguyuban');
    }

    public function test_registrasi_pkl_berhasil_login_otomatis_dan_redirect_ke_pendaftaran(): void
    {
        $response = $this->post('/daftar', [
            'nama' => 'Siti Aminah',
            'email' => 'siti.pkl@example.test',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'peran' => 'pkl',
        ]);

        $response->assertRedirect(route('pendaftaran.create'))
            ->assertSessionHas('sukses');

        $pengguna = Pengguna::where('email', 'siti.pkl@example.test')->first();
        $this->assertNotNull($pengguna);
        $this->assertSame(Pengguna::PERAN_PKL, $pengguna->peran);
        $this->assertNull($pengguna->paguyuban_id);
        $this->assertTrue(Auth::check());
        $this->assertSame($pengguna->id, Auth::id());

        $this->assertDatabaseHas('log_audit', [
            'pengguna_id' => $pengguna->id,
            'aksi' => 'registrasi_akun',
            'jenis_objek' => 'auth',
            'objek_id' => $pengguna->id,
        ]);
    }

    public function test_registrasi_ketua_paguyuban_membuat_paguyuban_dan_mengikat_akun(): void
    {
        $response = $this->post('/daftar', [
            'nama' => 'Hendra Wijaya',
            'email' => 'hendra.ketua@example.test',
            'no_hp' => '081298765432',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'peran' => 'ketua_paguyuban',
            'nama_paguyuban' => 'Paguyuban Kuliner Sudirman',
            'kawasan' => 'Jl. Jend. Sudirman, Pekanbaru',
        ]);

        $response->assertRedirect(route('pendaftaran.create'))
            ->assertSessionHas('sukses');

        $pengguna = Pengguna::where('email', 'hendra.ketua@example.test')->first();
        $this->assertNotNull($pengguna);
        $this->assertSame(Pengguna::PERAN_KETUA, $pengguna->peran);
        $this->assertNotNull($pengguna->paguyuban_id);

        $paguyuban = Paguyuban::find($pengguna->paguyuban_id);
        $this->assertNotNull($paguyuban);
        $this->assertSame('Paguyuban Kuliner Sudirman', $paguyuban->nama_kelompok);
        $this->assertSame('Jl. Jend. Sudirman, Pekanbaru', $paguyuban->kawasan);
        $this->assertSame($pengguna->id, $paguyuban->ketua_id);

        $this->assertTrue(Auth::check());
        $this->assertSame($pengguna->id, Auth::id());
    }

    public function test_registrasi_menolak_suntikan_peran_admin(): void
    {
        foreach (['admin_satpol', 'admin_disperindag'] as $peranTerlarang) {
            $this->post('/daftar', [
                'nama' => 'Penyusup',
                'email' => "penyusup.{$peranTerlarang}@example.test",
                'no_hp' => '081200001111',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'peran' => $peranTerlarang,
            ])->assertSessionHasErrors('peran');

            $this->assertDatabaseMissing('pengguna', [
                'email' => "penyusup.{$peranTerlarang}@example.test",
            ]);
            $this->assertFalse(Auth::check());
        }
    }
}
