<?php

namespace Tests\Feature;

use App\Http\Controllers\PetaController;
use App\Models\Lapak;
use App\Models\LogAudit;
use App\Models\Paguyuban;
use App\Models\Pengguna;
use App\Models\Perizinan;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class BeCoreP0Test extends TestCase
{
    use RefreshDatabase;

    private string $tempViewDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // Sediakan stub view sementara di temp agar test tidak menyentuh resources/views (zona fe).
        $this->tempViewDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pkl_tertata_test_views';
        foreach (['auth', 'pendaftaran', 'verifikasi', 'peta', 'lapak-detail'] as $dir) {
            @mkdir($this->tempViewDir.DIRECTORY_SEPARATOR.$dir, 0777, true);
        }
        foreach ([
            'auth/login.blade.php',
            'pendaftaran/create.blade.php',
            'pendaftaran/saya.blade.php',
            'verifikasi/index.blade.php',
            'verifikasi/show.blade.php',
            'peta/index.blade.php',
            'lapak-detail/show.blade.php',
        ] as $file) {
            file_put_contents($this->tempViewDir.DIRECTORY_SEPARATOR.$file, 'OK');
        }
        View::addLocation($this->tempViewDir);
    }

    public function test_login_empat_peran_redirect_dan_rbac_403(): void
    {
        // Guest diarahkan ke login saat mengakses rute terproteksi
        $this->get('/pendaftaran')->assertRedirect(route('login'));
        $this->get('/verifikasi')->assertRedirect(route('login'));

        // Halaman login bisa diakses guest
        $this->get('/login')->assertOk()->assertViewHasAll(['akunDemo', 'passwordDemo']);

        // 1. PKL -> /pendaftaran/saya
        $this->post('/login', ['email' => 'pkl@demo.test', 'password' => 'password123'])
            ->assertRedirect(route('pendaftaran.saya'));
        $this->get('/verifikasi')->assertForbidden();
        $this->post('/logout')->assertRedirect();

        // 2. Ketua Paguyuban -> /pendaftaran/saya
        $this->post('/login', ['email' => 'paguyuban@demo.test', 'password' => 'password123'])
            ->assertRedirect(route('pendaftaran.saya'));
        $this->get('/verifikasi')->assertForbidden();
        $this->post('/logout')->assertRedirect();

        // 3. Admin Satpol PP -> /verifikasi + LogAudit login
        $this->post('/login', ['email' => 'satpol@demo.test', 'password' => 'password123'])
            ->assertRedirect(route('verifikasi.index'));
        $this->get('/pendaftaran')->assertForbidden();
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'login',
            'jenis_objek' => 'auth',
        ]);
        $this->post('/logout')->assertRedirect();

        // 4. Admin Disperindag -> /retribusi + LogAudit login
        $this->post('/login', ['email' => 'disperindag@demo.test', 'password' => 'password123'])
            ->assertRedirect('/retribusi');
        $this->get('/verifikasi')->assertForbidden();
        $this->get('/pendaftaran')->assertForbidden();
    }

    public function test_api_peta_publik_filter_dan_patuh_privasi_uu_pdp(): void
    {
        $response = $this->getJson('/api/peta/lapak');
        $response->assertOk()->assertJsonStructure(['data']);

        $items = $response->json('data');
        $this->assertNotEmpty($items);

        $boleh = [
            'id', 'nama_usaha', 'jenis_dagangan', 'status_peta', 'label_status',
            'jam_mulai', 'jam_selesai', 'latitude', 'longitude', 'nama_zona',
            'kecamatan', 'foto_url',
        ];
        $dilarang = [
            'pemilik', 'pemilik_id', 'nama_pemilik', 'no_hp', 'email', 'password',
            'catatan', 'tagihan', 'nominal', 'kode_referensi', 'pengguna_id',
            'paguyuban_id', 'pemeriksa_id', 'remember_token', 'created_at', 'updated_at', 'foto',
        ];

        foreach ($items as $item) {
            $this->assertEqualsCanonicalizing($boleh, array_keys($item));
            foreach ($dilarang as $key) {
                $this->assertArrayNotHasKey($key, $item);
            }
            if ($item['status_peta'] === 'merah') {
                $this->assertSame('Tidak Sesuai Ketentuan', $item['label_status']);
            }
        }

        // Tidak boleh ada kata "Ilegal" di respons publik
        $this->assertStringNotContainsStringIgnoringCase('Ilegal', $response->getContent());

        // Test filter status_peta & kecamatan
        $filtered = $this->getJson('/api/peta/lapak?status_peta=hijau&kecamatan=Sukajadi');
        $filtered->assertOk();
        foreach ($filtered->json('data') as $item) {
            $this->assertSame('hijau', $item['status_peta']);
            $this->assertSame('Sukajadi', $item['kecamatan']);
        }
    }

    public function test_pendaftaran_mandiri_wajib_foto_dan_simpan_pending_serta_audit(): void
    {
        Storage::fake('public');
        $pkl = Pengguna::where('email', 'pkl5@demo.test')->firstOrFail();
        $zonaDiizinkan = Zona::where('status_zona', Zona::STATUS_DIIZINKAN)->firstOrFail();
        $zonaDilarang = Zona::where('status_zona', Zona::STATUS_DILARANG)->firstOrFail();

        // Tanpa foto ditolak validasi
        $this->actingAs($pkl)
            ->post('/pendaftaran', [
                'nama_usaha' => 'Bakso Tanpa Foto',
                'jenis_dagangan' => 'Bakso',
                'panjang' => 2.5,
                'lebar' => 1.5,
                'zona_id' => $zonaDiizinkan->id,
                'jam_mulai' => '17:00',
                'jam_selesai' => '21:00',
                'latitude' => 0.517,
                'longitude' => 101.447,
            ])
            ->assertSessionHasErrors(['foto']);

        // Dengan foto berhasil tersimpan
        $foto = UploadedFile::fake()->image('lapak.jpg');
        $this->actingAs($pkl)
            ->post('/pendaftaran', [
                'nama_usaha' => 'Bakso Uji Mandiri',
                'jenis_dagangan' => 'Bakso',
                'panjang' => 2.5,
                'lebar' => 1.5,
                'zona_id' => $zonaDiizinkan->id,
                'jam_mulai' => '17:00',
                'jam_selesai' => '21:00',
                'latitude' => 0.517,
                'longitude' => 101.447,
                'foto' => $foto,
            ])
            ->assertRedirect(route('pendaftaran.saya'))
            ->assertSessionHas('sukses');

        $lapak = Lapak::where('nama_usaha', 'Bakso Uji Mandiri')->firstOrFail();
        $this->assertSame('kuning', $lapak->status_peta);
        $this->assertNotNull($lapak->foto);
        Storage::disk('public')->assertExists($lapak->foto);

        $this->assertDatabaseHas('perizinan', [
            'lapak_id' => $lapak->id,
            'status' => Perizinan::PENDING,
        ]);
        $this->assertDatabaseHas('log_audit', [
            'pengguna_id' => $pkl->id,
            'aksi' => 'pengajuan_lapak',
            'jenis_objek' => 'lapak',
            'objek_id' => $lapak->id,
        ]);

        // Pendaftaran baru ke zona dilarang ditolak validasi
        $this->actingAs($pkl)
            ->post('/pendaftaran', [
                'nama_usaha' => 'Lapak Zona Merah',
                'jenis_dagangan' => 'Minuman',
                'panjang' => 2,
                'lebar' => 1,
                'zona_id' => $zonaDilarang->id,
                'jam_mulai' => '17:00',
                'jam_selesai' => '21:00',
                'latitude' => 0.465,
                'longitude' => 101.390,
                'foto' => UploadedFile::fake()->image('merah.png'),
            ])
            ->assertSessionHasErrors('zona_id');

        // Lapak di zona dilarang (dari model/seeder) otomatis status_peta = merah & label publik netral
        $lapakZonaDilarang = Lapak::where('zona_id', $zonaDilarang->id)->firstOrFail();
        $this->assertSame('merah', $lapakZonaDilarang->hitungStatusPeta());
        $this->assertSame('Tidak Sesuai Ketentuan', $lapakZonaDilarang->hitungLabelStatus());
    }

    public function test_pendaftaran_kolektif_ditolak_pkl_dan_berhasil_ketua_paguyuban(): void
    {
        Storage::fake('public');
        $pkl = Pengguna::where('email', 'pkl@demo.test')->firstOrFail();
        $ketua = Pengguna::where('email', 'paguyuban@demo.test')->firstOrFail();
        $zona = Zona::where('status_zona', Zona::STATUS_DIIZINKAN)->firstOrFail();

        // PKL biasa ditolak 403
        $this->actingAs($pkl)
            ->post('/pendaftaran/kolektif', [])
            ->assertForbidden();

        // Ketua paguyuban berhasil mengajukan 2 lapak sekaligus
        $this->actingAs($ketua)
            ->post('/pendaftaran/kolektif', [
                'lapak' => [
                    [
                        'pemilik_id' => $pkl->id,
                        'nama_usaha' => 'Kolektif Anggota Lama',
                        'jenis_dagangan' => 'Sate',
                        'panjang' => 2,
                        'lebar' => 1.5,
                        'zona_id' => $zona->id,
                        'jam_mulai' => '17:00',
                        'jam_selesai' => '22:00',
                        'latitude' => 0.5171,
                        'longitude' => 101.4471,
                        'foto' => UploadedFile::fake()->image('k1.jpg'),
                    ],
                    [
                        'nama_pemilik' => 'Anggota Baru Kolektif',
                        'no_hp_pemilik' => '081299998888',
                        'nama_usaha' => 'Kolektif Anggota Baru',
                        'jenis_dagangan' => 'Es Teh',
                        'panjang' => 1.5,
                        'lebar' => 1.5,
                        'zona_id' => $zona->id,
                        'jam_mulai' => '17:00',
                        'jam_selesai' => '22:00',
                        'latitude' => 0.5172,
                        'longitude' => 101.4472,
                        'foto' => UploadedFile::fake()->image('k2.jpg'),
                    ],
                ],
            ])
            ->assertRedirect(route('pendaftaran.saya'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('lapak', ['nama_usaha' => 'Kolektif Anggota Lama']);
        $this->assertDatabaseHas('lapak', ['nama_usaha' => 'Kolektif Anggota Baru']);
        $this->assertDatabaseHas('pengguna', [
            'nama' => 'Anggota Baru Kolektif',
            'peran' => Pengguna::PERAN_PKL,
            'paguyuban_id' => $ketua->paguyuban_id,
        ]);
    }

    public function test_verifikasi_satpol_pp_approved_dan_rejected(): void
    {
        $satpol = Pengguna::where('email', 'satpol@demo.test')->firstOrFail();
        $zonaDiizinkan = Zona::where('status_zona', Zona::STATUS_DIIZINKAN)->firstOrFail();
        $pkl = Pengguna::where('email', 'pkl@demo.test')->firstOrFail();

        $lapak1 = Lapak::create([
            'pemilik_id' => $pkl->id,
            'zona_id' => $zonaDiizinkan->id,
            'nama_usaha' => 'Lapak Uji Approve',
            'jenis_dagangan' => 'Gorengan',
            'panjang' => 2,
            'lebar' => 1,
            'latitude' => 0.517,
            'longitude' => 101.447,
            'jam_mulai' => '17:00',
            'jam_selesai' => '22:00',
            'status_peta' => 'kuning',
        ]);
        $izin1 = Perizinan::create(['lapak_id' => $lapak1->id, 'status' => Perizinan::PENDING]);

        $lapak2 = Lapak::create([
            'pemilik_id' => $pkl->id,
            'zona_id' => $zonaDiizinkan->id,
            'nama_usaha' => 'Lapak Uji Reject',
            'jenis_dagangan' => 'Minuman',
            'panjang' => 2,
            'lebar' => 1,
            'latitude' => 0.517,
            'longitude' => 101.447,
            'jam_mulai' => '17:00',
            'jam_selesai' => '22:00',
            'status_peta' => 'kuning',
        ]);
        $izin2 = Perizinan::create(['lapak_id' => $lapak2->id, 'status' => Perizinan::PENDING]);

        // Rejected tanpa catatan ditolak validasi
        $this->actingAs($satpol)
            ->post("/verifikasi/{$izin2->id}/keputusan", [
                'status' => Perizinan::REJECTED,
                'catatan' => '',
            ])
            ->assertSessionHasErrors(['catatan']);

        // Approved -> hijau + LogAudit
        $this->actingAs($satpol)
            ->post("/verifikasi/{$izin1->id}/keputusan", [
                'status' => Perizinan::APPROVED,
                'catatan' => 'Lengkap dan sesuai jam zona.',
            ])
            ->assertRedirect(route('verifikasi.index'))
            ->assertSessionHas('sukses');

        $this->assertSame('hijau', $lapak1->fresh()->status_peta);
        $this->assertSame(Perizinan::APPROVED, $izin1->fresh()->status);
        $this->assertNotNull($izin1->fresh()->masa_berlaku);
        $this->assertDatabaseHas('log_audit', [
            'pengguna_id' => $satpol->id,
            'aksi' => 'verifikasi_approved',
            'jenis_objek' => 'perizinan',
            'objek_id' => $izin1->id,
        ]);

        // Rejected dengan catatan -> merah + LogAudit
        $this->actingAs($satpol)
            ->post("/verifikasi/{$izin2->id}/keputusan", [
                'status' => Perizinan::REJECTED,
                'catatan' => 'Menghalangi akses pejalan kaki.',
            ])
            ->assertRedirect(route('verifikasi.index'));

        $this->assertSame('merah', $lapak2->fresh()->status_peta);
        $this->assertSame(Perizinan::REJECTED, $izin2->fresh()->status);
        $this->assertDatabaseHas('log_audit', [
            'pengguna_id' => $satpol->id,
            'aksi' => 'verifikasi_rejected',
            'jenis_objek' => 'perizinan',
            'objek_id' => $izin2->id,
        ]);
    }

    public function test_detail_lapak_menyembunyikan_data_sensitif_untuk_guest(): void
    {
        $lapak = Lapak::whereHas('tagihan')->firstOrFail();
        $controller = app(PetaController::class);

        // 1. Guest: pemilik, riwayatTagihan, logAudit wajib null
        Auth::logout();
        $guestData = $controller->show($lapak)->getData();
        $this->assertFalse($guestData['bolehLihatPribadi']);
        $this->assertNull($guestData['pemilik']);
        $this->assertNull($guestData['riwayatTagihan']);
        $this->assertNull($guestData['logAudit']);
        foreach ($guestData['riwayatPerizinan'] as $izin) {
            $this->assertArrayNotHasKey('catatan', $izin->getAttributes());
        }

        // 2. Pemilik: boleh lihat pemilik & tagihan, tapi logAudit tetap null
        $this->actingAs($lapak->pemilik);
        $ownerData = $controller->show($lapak)->getData();
        $this->assertTrue($ownerData['bolehLihatPribadi']);
        $this->assertNotNull($ownerData['pemilik']);
        $this->assertNotNull($ownerData['riwayatTagihan']);
        $this->assertNull($ownerData['logAudit']);

        // 3. Admin Satpol PP: semua lengkap termasuk logAudit
        $satpol = Pengguna::where('email', 'satpol@demo.test')->firstOrFail();
        $this->actingAs($satpol);
        $adminData = $controller->show($lapak)->getData();
        $this->assertTrue($adminData['bolehLihatPribadi']);
        $this->assertNotNull($adminData['pemilik']);
        $this->assertNotNull($adminData['riwayatTagihan']);
        $this->assertNotNull($adminData['logAudit']);
    }
}
