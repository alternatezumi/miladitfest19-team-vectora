<?php

namespace Database\Seeders;

use App\Models\Lapak;
use App\Models\LogAudit;
use App\Models\Paguyuban;
use App\Models\Pengguna;
use App\Models\Perizinan;
use App\Models\TagihanRetribusi;
use App\Models\Zona;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Data simulasi Pekanbaru. Semua nama & nomor HP FIKTIF.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pw = 'password123'; // di-hash otomatis oleh cast 'hashed' pada model Pengguna

        // ---- Pengguna ----
        $mk = fn (string $nama, string $email, string $peran, string $hp) => Pengguna::create([
            'nama' => $nama, 'email' => $email, 'password' => $pw, 'peran' => $peran, 'no_hp' => $hp,
        ]);

        $pkl = $mk('Budi Santoso (Demo)', 'pkl@demo.test', 'pkl', '081200000001');
        $pkl2 = $mk('Siti Rahma (Demo)', 'pkl2@demo.test', 'pkl', '081200000002');
        $pkl3 = $mk('Anto Wijaya (Demo)', 'pkl3@demo.test', 'pkl', '081200000003');
        $pkl4 = $mk('Dewi Lestari (Demo)', 'pkl4@demo.test', 'pkl', '081200000004');
        $pkl5 = $mk('Joko Prasetyo (Demo)', 'pkl5@demo.test', 'pkl', '081200000005');
        $ketua = $mk('Hendra Pratama (Demo)', 'paguyuban@demo.test', 'ketua_paguyuban', '081200000010');
        $satpol = $mk('Petugas Satpol PP (Demo)', 'satpol@demo.test', 'admin_satpol', '081200000020');
        $disperindag = $mk('Petugas Disperindag (Demo)', 'disperindag@demo.test', 'admin_disperindag', '081200000030');

        // ---- Paguyuban (relasi melingkar ketua <-> anggota) ----
        $pag = Paguyuban::create([
            'nama_kelompok' => 'Paguyuban PKL Kuliner Cut Nyak Dhien',
            'kawasan' => 'Jl. Cut Nyak Dhien, Kec. Sukajadi',
            'ketua_id' => $ketua->id,
        ]);
        Pengguna::whereIn('id', [$pkl->id, $pkl2->id, $pkl3->id, $pkl4->id, $ketua->id])
            ->update(['paguyuban_id' => $pag->id]);

        // ---- Zona ----
        $z1 = Zona::create(['nama_ruas' => 'Jl. Cut Nyak Dhien (Kawasan Kuliner)', 'kecamatan' => 'Sukajadi',
            'status_zona' => 'diizinkan', 'jam_mulai' => '16:00:00', 'jam_selesai' => '23:00:00',
            'tarif_resmi' => 5000, 'satuan_periode' => 'harian']);
        $z2 = Zona::create(['nama_ruas' => 'Kawasan Kuliner Jl. Arifin Ahmad', 'kecamatan' => 'Marpoyan Damai',
            'status_zona' => 'diizinkan', 'jam_mulai' => '06:00:00', 'jam_selesai' => '22:00:00',
            'tarif_resmi' => 4000, 'satuan_periode' => 'harian']);
        $z3 = Zona::create(['nama_ruas' => 'Taman Kota Jl. Diponegoro', 'kecamatan' => 'Sail',
            'status_zona' => 'diizinkan', 'jam_mulai' => '15:00:00', 'jam_selesai' => '23:00:00',
            'tarif_resmi' => 120000, 'satuan_periode' => 'bulanan']);
        $z4 = Zona::create(['nama_ruas' => 'Trotoar Protokol Jl. HR Soebrantas', 'kecamatan' => 'Tuah Madani',
            'status_zona' => 'dilarang', 'jam_mulai' => null, 'jam_selesai' => null,
            'tarif_resmi' => 0, 'satuan_periode' => 'harian']);

        // ---- Lapak ----
        // [pemilik, zona, paguyuban?, nama, dagangan, p, l, lat, lng, jam_mulai, jam_selesai, skenario]
        // skenario: approved | pending | rejected | rejected_lalu_pending | kedaluwarsa | tanpa
        $data = [
            [$pkl, $z1, $pag, 'Pecel Lele Bu Siti', 'Pecel lele', 3.0, 2.0, 0.5170000, 101.4470000, '17:00', '22:00', 'approved'],
            [$pkl2, $z1, $pag, 'Bakso Mas Anto', 'Bakso', 2.5, 2.0, 0.5172500, 101.4474000, '16:00', '22:00', 'approved'],
            [$pkl3, $z1, $pag, 'Es Kelapa Muda Segar', 'Es kelapa', 2.0, 1.5, 0.5166800, 101.4466500, '16:30', '22:30', 'approved'],
            [$pkl4, $z1, $pag, 'Nasi Goreng Dewi', 'Nasi goreng', 3.0, 2.0, 0.5175000, 101.4479000, '17:00', '23:00', 'pending'],
            [$pkl, $z1, $pag, 'Kopi Senja Cut Nyak Dhien', 'Kopi', 2.0, 2.0, 0.5163500, 101.4462000, '16:00', '23:00', 'pending'],
            [$pkl5, $z2, null, 'Gorengan Pak Joko', 'Gorengan', 2.0, 1.5, 0.4991000, 101.4558000, '06:00', '14:00', 'approved'],
            [$pkl2, $z2, null, 'Bakso Bakar Arifin', 'Bakso bakar', 2.5, 2.0, 0.4986500, 101.4563500, '10:00', '21:00', 'approved'],
            [$pkl3, $z2, null, 'Kopi Pagi Marpoyan', 'Kopi', 2.0, 1.5, 0.4995500, 101.4552000, '06:30', '12:00', 'rejected'],
            [$pkl4, $z2, null, 'Pecel Lele Arifin 2', 'Pecel lele', 3.0, 2.0, 0.4980000, 101.4570000, '17:00', '22:00', 'rejected_lalu_pending'],
            [$pkl5, $z3, null, 'Es Kelapa Taman Kota', 'Es kelapa', 2.0, 1.5, 0.5307000, 101.4421000, '15:30', '22:00', 'approved'],
            [$pkl, $z3, null, 'Nasi Goreng Diponegoro', 'Nasi goreng', 3.0, 2.0, 0.5312000, 101.4428000, '16:00', '23:00', 'pending'],
            [$pkl2, $z4, null, 'Gorengan Trotoar Soebrantas', 'Gorengan', 1.5, 1.5, 0.4663000, 101.3792000, '07:00', '17:00', 'approved'],
            [$pkl3, $z1, $pag, 'Kopi Siang Cut Nyak Dhien', 'Kopi', 2.0, 2.0, 0.5168500, 101.4468500, '10:00', '15:00', 'approved'], // di luar jam zona
            [$pkl4, $z2, null, 'Bakso Lama Arifin', 'Bakso', 2.5, 2.0, 0.4984000, 101.4566000, '08:00', '20:00', 'kedaluwarsa'],
            [$pkl5, $z3, null, 'Gorengan Diponegoro Baru', 'Gorengan', 2.0, 1.5, 0.5303500, 101.4416500, '16:00', '22:00', 'tanpa'],
        ];

        $now = Carbon::now();
        $lapakList = [];
        foreach ($data as [$pemilik, $zona, $pg, $nama, $dagangan, $p, $l, $lat, $lng, $mulai, $selesai, $skenario]) {
            $lapak = Lapak::create([
                'pemilik_id' => $pemilik->id, 'zona_id' => $zona->id, 'paguyuban_id' => $pg?->id,
                'nama_usaha' => $nama, 'jenis_dagangan' => $dagangan, 'panjang' => $p, 'lebar' => $l,
                'latitude' => $lat, 'longitude' => $lng, 'foto' => null,
                'jam_mulai' => $mulai.':00', 'jam_selesai' => $selesai.':00',
            ]);

            $buat = fn (array $x) => Perizinan::create($x + ['lapak_id' => $lapak->id]);
            $ok = ['pemeriksa_id' => $satpol->id, 'tanggal_keputusan' => $now->copy()->subDays(5)];

            match ($skenario) {
                'approved' => $buat($ok + ['status' => 'Approved', 'catatan' => 'Foto dan lokasi sesuai.', 'masa_berlaku' => '2027-12-31']),
                'pending' => $buat(['status' => 'Pending']),
                'rejected' => $buat($ok + ['status' => 'Rejected', 'catatan' => 'Titik lokasi tidak sesuai foto lapak.']),
                'rejected_lalu_pending' => [
                    $buat($ok + ['status' => 'Rejected', 'catatan' => 'Foto tidak jelas, silakan unggah ulang.']),
                    $buat(['status' => 'Pending']),
                ],
                'kedaluwarsa' => $buat($ok + ['status' => 'Approved', 'catatan' => 'Izin periode lama.', 'masa_berlaku' => '2026-10-31']),
                default => null,
            };

            $lapak->perbaruiStatusPeta();
            $lapakList[$nama] = $lapak->fresh(['zona']);
        }

        // ---- Tagihan retribusi (hanya lapak berizin Approved) ----
        $kode = fn (string $periode) => 'RET-'.str_replace('-', '', $periode).'-'.strtoupper(Str::random(6));
        $nominal = fn (Lapak $lp) => $lp->zona->tarif_resmi * ($lp->zona->satuan_periode === 'harian' ? 30 : 1);

        $tagihanDef = [
            ['Pecel Lele Bu Siti', '2026-11', 'Lunas'], ['Pecel Lele Bu Siti', '2026-12', 'Belum Lunas'],
            ['Bakso Mas Anto', '2026-12', 'Lunas'], ['Es Kelapa Muda Segar', '2026-12', 'Belum Lunas'],
            ['Gorengan Pak Joko', '2026-12', 'Lunas'], ['Bakso Bakar Arifin', '2026-12', 'Belum Lunas'],
            ['Es Kelapa Taman Kota', '2026-12', 'Belum Lunas'],
        ];
        foreach ($tagihanDef as [$nm, $periode, $status]) {
            $lp = $lapakList[$nm];
            $lunas = $status === 'Lunas';
            TagihanRetribusi::create([
                'lapak_id' => $lp->id, 'periode' => $periode, 'nominal' => $nominal($lp), 'status' => $status,
                'tanggal_pelunasan' => $lunas ? $now->copy()->subDays(2) : null,
                'petugas_id' => $lunas ? $disperindag->id : null,
                'kode_referensi' => $kode($periode),
            ]);
        }

        // ---- Log audit contoh ----
        $log = fn (?Pengguna $u, string $aksi, string $jenis, ?int $objek, string $ket, int $hariLalu) => LogAudit::create([
            'pengguna_id' => $u?->id, 'aksi' => $aksi, 'jenis_objek' => $jenis, 'objek_id' => $objek,
            'waktu' => $now->copy()->subDays($hariLalu), 'keterangan' => $ket,
        ]);
        $l1 = $lapakList['Pecel Lele Bu Siti'];
        $log($satpol, 'login', 'auth', $satpol->id, 'Login admin Satpol PP.', 6);
        $log($pkl, 'ajukan_lapak', 'lapak', $l1->id, 'Pengajuan lapak "Pecel Lele Bu Siti" (status Pending).', 7);
        $log($satpol, 'setujui_izin', 'perizinan', $l1->perizinanTerakhir?->id, 'Izin lapak Approved oleh Satpol PP.', 5);
        $log($disperindag, 'ubah_zona', 'zona', $z1->id, 'Jam berjualan zona Cut Nyak Dhien diatur 16:00-23:00.', 4);
        $log($disperindag, 'terbit_tagihan', 'tagihan', TagihanRetribusi::first()?->id, 'Penerbitan tagihan periode 2026-12.', 3);
        $log($disperindag, 'tandai_lunas', 'tagihan', TagihanRetribusi::where('status', 'Lunas')->first()?->id, 'Tagihan ditandai Lunas.', 2);
    }
}
