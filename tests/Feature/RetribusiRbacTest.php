<?php

namespace Tests\Feature;

use App\Models\Lapak;
use App\Models\Paguyuban;
use App\Models\Pengguna;
use App\Models\TagihanRetribusi;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetribusiRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_pkl_dapat_membuka_riwayat_dan_hanya_melihat_tagihan_miliknya(): void
    {
        $pkl = Pengguna::where('email', 'pkl@demo.test')->firstOrFail();
        $pklLain = Pengguna::where('email', 'pkl5@demo.test')->firstOrFail();

        $tagihanMilikSendiri = TagihanRetribusi::whereHas('lapak', fn ($q) => $q->where('pemilik_id', $pkl->id))->get();
        $tagihanMilikLain = TagihanRetribusi::whereHas('lapak', fn ($q) => $q->where('pemilik_id', $pklLain->id))->get();

        $this->assertNotEmpty($tagihanMilikSendiri);
        $this->assertNotEmpty($tagihanMilikLain);

        $response = $this->actingAs($pkl)->get(route('retribusi.riwayat'));
        $response->assertOk();

        $response->assertViewHas('riwayat', function ($riwayat) use ($pkl, $tagihanMilikSendiri) {
            $ids = $riwayat->pluck('id')->all();
            foreach ($tagihanMilikSendiri as $tagihan) {
                if (! in_array($tagihan->id, $ids, true)) {
                    return false;
                }
            }

            return $riwayat->every(fn ($row) => $row->lapak->pemilik_id === $pkl->id);
        });

        foreach ($tagihanMilikSendiri as $tagihan) {
            $response->assertSee($tagihan->kode_referensi);
        }

        foreach ($tagihanMilikLain as $tagihan) {
            $response->assertDontSee($tagihan->kode_referensi);
        }
    }

    public function test_ketua_paguyuban_dapat_membuka_riwayat_dan_terisolasi_ke_paguyubannya(): void
    {
        $ketua = Pengguna::where('email', 'paguyuban@demo.test')->firstOrFail();
        $zona = Zona::where('status_zona', Zona::STATUS_DIIZINKAN)->firstOrFail();

        // Buat lapak atas nama ketua sendiri (tanpa paguyuban_id) untuk memastikan tetap terlihat oleh ketua
        $lapakKetua = Lapak::create([
            'pemilik_id' => $ketua->id,
            'zona_id' => $zona->id,
            'paguyuban_id' => null,
            'nama_usaha' => 'Lapak Pribadi Ketua',
            'jenis_dagangan' => 'Minuman',
            'panjang' => 2.0,
            'lebar' => 1.5,
            'latitude' => 0.5171000,
            'longitude' => 101.4471000,
            'jam_mulai' => '17:00:00',
            'jam_selesai' => '22:00:00',
            'status_peta' => 'hijau',
        ]);

        $tagihanKetuaSendiri = TagihanRetribusi::create([
            'lapak_id' => $lapakKetua->id,
            'periode' => '2026-12',
            'nominal' => $zona->tarif_resmi,
            'status' => 'Belum Lunas',
            'kode_referensi' => 'RET-202612-KETUA1',
        ]);

        // Buat paguyuban lain + anggota + tagihan yang tidak boleh terlihat oleh $ketua
        $paguyubanLain = Paguyuban::create([
            'nama_kelompok' => 'Paguyuban Lain',
            'kawasan' => 'Jl. Sudirman',
            'ketua_id' => null,
        ]);

        $pklPaguyubanLain = Pengguna::create([
            'nama' => 'PKL Paguyuban Lain',
            'email' => 'pkl-lain@demo.test',
            'password' => 'password123',
            'peran' => Pengguna::PERAN_PKL,
            'paguyuban_id' => $paguyubanLain->id,
        ]);

        $lapakPaguyubanLain = Lapak::create([
            'pemilik_id' => $pklPaguyubanLain->id,
            'zona_id' => $zona->id,
            'paguyuban_id' => $paguyubanLain->id,
            'nama_usaha' => 'Lapak Paguyuban Lain',
            'jenis_dagangan' => 'Sate',
            'panjang' => 2.0,
            'lebar' => 1.5,
            'latitude' => 0.5172000,
            'longitude' => 101.4472000,
            'jam_mulai' => '17:00:00',
            'jam_selesai' => '22:00:00',
            'status_peta' => 'hijau',
        ]);

        $tagihanPaguyubanLain = TagihanRetribusi::create([
            'lapak_id' => $lapakPaguyubanLain->id,
            'periode' => '2026-12',
            'nominal' => $zona->tarif_resmi,
            'status' => 'Belum Lunas',
            'kode_referensi' => 'RET-202612-LAIN01',
        ]);

        $tagihanAnggota = TagihanRetribusi::whereHas('lapak', fn ($q) => $q->where('paguyuban_id', $ketua->paguyuban_id))->get();
        $tagihanLuar = TagihanRetribusi::whereHas('lapak', fn ($q) => $q->whereNull('paguyuban_id')->where('pemilik_id', '!=', $ketua->id))->get();

        $response = $this->actingAs($ketua)->get(route('retribusi.riwayat'));
        $response->assertOk();

        foreach ($tagihanAnggota as $tagihan) {
            $response->assertSee($tagihan->kode_referensi);
        }
        $response->assertSee($tagihanKetuaSendiri->kode_referensi);

        foreach ($tagihanLuar as $tagihan) {
            $response->assertDontSee($tagihan->kode_referensi);
        }
        $response->assertDontSee($tagihanPaguyubanLain->kode_referensi);

        // Edge case: ketua_paguyuban dengan paguyuban_id null tidak boleh melihat tagihan PKL mandiri (paguyuban_id null)
        $ketuaTanpaPaguyuban = Pengguna::create([
            'nama' => 'Ketua Tanpa Paguyuban',
            'email' => 'ketua-kosong@demo.test',
            'password' => 'password123',
            'peran' => Pengguna::PERAN_KETUA,
            'paguyuban_id' => null,
        ]);

        $responseKosong = $this->actingAs($ketuaTanpaPaguyuban)->get(route('retribusi.riwayat'));
        $responseKosong->assertOk();
        foreach ($tagihanLuar as $tagihan) {
            $responseKosong->assertDontSee($tagihan->kode_referensi);
        }
    }

    public function test_pkl_dan_ketua_paguyuban_ditolak_403_pada_rute_admin_retribusi_dan_zona(): void
    {
        $pkl = Pengguna::where('email', 'pkl@demo.test')->firstOrFail();
        $ketua = Pengguna::where('email', 'paguyuban@demo.test')->firstOrFail();
        $zona = Zona::firstOrFail();
        $tagihan = TagihanRetribusi::where('status', 'Belum Lunas')->firstOrFail();

        foreach ([$pkl, $ketua] as $pengguna) {
            $this->actingAs($pengguna)->get(route('retribusi.index'))->assertForbidden();
            $this->actingAs($pengguna)->get(route('zona.index'))->assertForbidden();
            $this->actingAs($pengguna)->post(route('zona.store'), [])->assertForbidden();
            $this->actingAs($pengguna)->put(route('zona.update', $zona), [])->assertForbidden();
            $this->actingAs($pengguna)->post(route('retribusi.terbit'), ['periode' => '2027-01'])->assertForbidden();
            $this->actingAs($pengguna)->post(route('retribusi.lunas', $tagihan))->assertForbidden();
            $this->actingAs($pengguna)->get(route('retribusi.ekspor'))->assertForbidden();
        }
    }

    public function test_admin_satpol_bisa_baca_retribusi_index_tetapi_ditolak_pada_riwayat_dan_aksi_tulis(): void
    {
        $satpol = Pengguna::where('email', 'satpol@demo.test')->firstOrFail();
        $zona = Zona::firstOrFail();
        $tagihan = TagihanRetribusi::where('status', 'Belum Lunas')->firstOrFail();

        $indexResponse = $this->actingAs($satpol)->get(route('retribusi.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSee('Terbitkan Tagihan Periode');
        $indexResponse->assertDontSee('Tandai Lunas');
        $indexResponse->assertDontSee('Ekspor PDF');

        $this->actingAs($satpol)->get(route('retribusi.riwayat'))->assertForbidden();
        $this->actingAs($satpol)->get(route('zona.index'))->assertForbidden();
        $this->actingAs($satpol)->post(route('zona.store'), [])->assertForbidden();
        $this->actingAs($satpol)->put(route('zona.update', $zona), [])->assertForbidden();
        $this->actingAs($satpol)->post(route('retribusi.terbit'), ['periode' => '2027-01'])->assertForbidden();
        $this->actingAs($satpol)->post(route('retribusi.lunas', $tagihan))->assertForbidden();
        $this->actingAs($satpol)->get(route('retribusi.ekspor'))->assertForbidden();
    }

    public function test_admin_disperindag_akses_penuh_blok_c_kecuali_riwayat(): void
    {
        $disperindag = Pengguna::where('email', 'disperindag@demo.test')->firstOrFail();
        $tagihanBelumLunas = TagihanRetribusi::where('status', 'Belum Lunas')->firstOrFail();

        $this->actingAs($disperindag)->get(route('retribusi.index'))->assertOk();
        $this->actingAs($disperindag)->get(route('zona.index'))->assertOk();
        $this->actingAs($disperindag)->get(route('retribusi.riwayat'))->assertForbidden();

        // Terbitkan tagihan periode baru
        $this->actingAs($disperindag)
            ->post(route('retribusi.terbit'), ['periode' => '2027-01'])
            ->assertRedirect();

        $this->assertDatabaseHas('tagihan_retribusi', [
            'periode' => '2027-01',
            'status' => 'Belum Lunas',
        ]);

        // Tandai lunas -> tercatat tanggal_pelunasan, petugas_id, dan LogAudit
        $this->actingAs($disperindag)
            ->post(route('retribusi.lunas', $tagihanBelumLunas))
            ->assertRedirect();

        $tagihanBelumLunas->refresh();
        $this->assertSame('Lunas', $tagihanBelumLunas->status);
        $this->assertNotNull($tagihanBelumLunas->tanggal_pelunasan);
        $this->assertSame($disperindag->id, $tagihanBelumLunas->petugas_id);

        $this->assertDatabaseHas('log_audit', [
            'pengguna_id' => $disperindag->id,
            'aksi' => 'tandai_lunas',
            'jenis_objek' => 'tagihan',
            'objek_id' => $tagihanBelumLunas->id,
        ]);

        // Ekspor PDF
        $eksporResponse = $this->actingAs($disperindag)
            ->get(route('retribusi.ekspor', ['periode' => '2026-12']));
        $eksporResponse->assertOk();
        $eksporResponse->assertHeader('content-type', 'application/pdf');
    }
}
