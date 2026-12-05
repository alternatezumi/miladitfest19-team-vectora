<?php

namespace App\Http\Controllers;

use App\Helpers\LogAuditHelper;
use App\Models\Lapak;
use App\Models\TagihanRetribusi;
use App\Models\Zona;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RetribusiController extends Controller
{
    public function index(Request $request): View
    {
        $filterPeriode = $request->string('periode')->toString();
        $filterZona = $request->integer('zona_id') ?: null;

        $query = TagihanRetribusi::query()
            ->with([
                'lapak.zona',
                'petugas:id,nama',
            ])
            ->latest('id');

        if ($filterPeriode !== '') {
            $query->where('periode', $filterPeriode);
        }

        if ($filterZona) {
            $query->whereHas('lapak', function ($lapakQuery) use ($filterZona) {
                $lapakQuery->where('zona_id', $filterZona);
            });
        }

        $tagihan = $query->paginate(15)->withQueryString();

        $ringkasanQuery = TagihanRetribusi::query();

        if ($filterPeriode !== '') {
            $ringkasanQuery->where('periode', $filterPeriode);
        }

        if ($filterZona) {
            $ringkasanQuery->whereHas('lapak', function ($lapakQuery) use ($filterZona) {
                $lapakQuery->where('zona_id', $filterZona);
            });
        }

        $ringkasan = [
            'total' => (clone $ringkasanQuery)->count(),

            'lunas' => (clone $ringkasanQuery)
                ->where('status', 'Lunas')
                ->count(),

            'belum_lunas' => (clone $ringkasanQuery)
                ->where('status', 'Belum Lunas')
                ->count(),

            'nominal_total' => (clone $ringkasanQuery)
                ->sum('nominal'),

            'nominal_lunas' => (clone $ringkasanQuery)
                ->where('status', 'Lunas')
                ->sum('nominal'),
        ];

        $zonaList = Zona::query()
            ->orderBy('nama_ruas')
            ->get([
                'id',
                'nama_ruas',
                'tarif_resmi',
                'satuan_periode',
            ]);

        $periodeList = TagihanRetribusi::query()
            ->select('periode')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode')
            ->values()
            ->all();

        return view('retribusi.index', compact(
            'tagihan',
            'ringkasan',
            'zonaList',
            'periodeList',
            'filterPeriode',
            'filterZona'
        ));
    }

    public function terbit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periode' => [
                'required',
                'date_format:Y-m',
            ],
            'zona_id' => [
                'nullable',
                'integer',
                'exists:zona,id',
            ],
        ]);

        $periode = $data['periode'];
        $zonaId = $data['zona_id'] ?? null;

        $lapakQuery = Lapak::query()
            ->with('zona')
            ->whereHas('zona', function ($query) {
                $query->where('status_zona', 'diizinkan');
            });

        if ($zonaId) {
            $lapakQuery->where('zona_id', $zonaId);
        }

        $lapakList = $lapakQuery
            ->orderBy('id')
            ->get();

        if ($lapakList->isEmpty()) {
            return back()->with('galat', 'Tidak ada lapak pada kriteria tersebut.');
        }

        $jumlahTerbit = 0;

        DB::transaction(function () use (
            $lapakList,
            $periode,
            &$jumlahTerbit
        ) {
            foreach ($lapakList as $lapak) {
                $sudahAda = TagihanRetribusi::query()
                    ->where('lapak_id', $lapak->id)
                    ->where('periode', $periode)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                $zona = $lapak->zona;

                $tagihan = TagihanRetribusi::create([
                    'lapak_id' => $lapak->id,
                    'periode' => $periode,
                    'nominal' => $zona->tarif_resmi,
                    'status' => 'Belum Lunas',
                    'tanggal_pelunasan' => null,
                    'petugas_id' => null,
                    'kode_referensi' => $this->buatKodeReferensi($periode),
                ]);

                LogAuditHelper::dariModel(
                    aksi: 'terbit_tagihan',
                    jenisObjek: 'tagihan',
                    model: $tagihan,
                    keterangan: "Menerbitkan tagihan {$tagihan->kode_referensi} untuk periode {$periode}."
                );

                $jumlahTerbit++;
            }
        });

        if ($jumlahTerbit === 0) {
            return back()->with(
                'galat',
                "Tidak ada tagihan baru yang diterbitkan. Semua lapak sudah memiliki tagihan periode {$periode}."
            );
        }

        return back()->with(
            'sukses',
            "{$jumlahTerbit} tagihan berhasil diterbitkan."
        );
    }

    public function lunas(
        Request $request,
        TagihanRetribusi $tagihan
    ): RedirectResponse {
        if ($tagihan->status === 'Lunas') {
            return back()->with('galat', 'Tagihan tersebut sudah lunas.');
        }

        DB::transaction(function () use ($tagihan) {
            $tagihan->update([
                'status' => 'Lunas',
                'tanggal_pelunasan' => now(),
                'petugas_id' => auth()->id(),
            ]);

            LogAuditHelper::dariModel(
                aksi: 'tandai_lunas',
                jenisObjek: 'tagihan',
                model: $tagihan,
                keterangan: "Tagihan {$tagihan->kode_referensi} ditandai lunas."
            );
        });

        return back()->with('sukses', 'Tagihan berhasil ditandai lunas.');
    }

    private function buatKodeReferensi(string $periode): string
    {
        do {
            $kode = 'RET-'
                . str_replace('-', '', $periode)
                . '-'
                . strtoupper(Str::random(6));
        } while (
            TagihanRetribusi::query()
                ->where('kode_referensi', $kode)
                ->exists()
        );

        return $kode;
    }
    public function riwayat(Request $request): View
    {
        $pengguna = auth()->user();

        $query = TagihanRetribusi::query()
            ->with([
                'lapak.zona',
            ])
            ->latest('id');

        if ($pengguna->peran === 'pkl') {
            $query->whereHas('lapak', function ($lapakQuery) use ($pengguna) {
                $lapakQuery->where('pemilik_id', $pengguna->id);
            });
        } elseif ($pengguna->peran === 'ketua_paguyuban') {
            $query->whereHas('lapak', function ($lapakQuery) use ($pengguna) {
                $lapakQuery->where(function ($subQuery) use ($pengguna) {
                    if ($pengguna->paguyuban_id !== null) {
                        $subQuery->where('paguyuban_id', $pengguna->paguyuban_id)
                            ->orWhere('pemilik_id', $pengguna->id);
                    } else {
                        $subQuery->where('pemilik_id', $pengguna->id);
                    }
                });
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        $riwayat = $query
            ->paginate(15)
            ->withQueryString();

        return view('retribusi.riwayat', compact('riwayat'));
    }
}