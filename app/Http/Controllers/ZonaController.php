<?php

namespace App\Http\Controllers;

use App\Helpers\LogAuditHelper;
use App\Models\Zona;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ZonaController extends Controller
{
    public function index(): View
    {
        $zonaList = Zona::query()
            ->orderBy('nama_ruas')
            ->get([
                'id',
                'nama_ruas',
                'kecamatan',
                'status_zona',
                'jam_mulai',
                'jam_selesai',
                'tarif_resmi',
                'satuan_periode',
            ]);

        return view('retribusi.zona', compact('zonaList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_ruas' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'status_zona' => ['required', 'in:diizinkan,dilarang'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i'],
            'tarif_resmi' => ['required', 'integer', 'min:0'],
            'satuan_periode' => ['required', 'in:harian,bulanan'],
        ]);

        if (
            $data['status_zona'] === 'diizinkan'
            && $data['jam_mulai']
            && $data['jam_selesai']
            && $data['jam_mulai'] >= $data['jam_selesai']
        ) {
            return back()
                ->withInput()
                ->with('galat', 'Jam mulai harus lebih awal dari jam selesai.');
        }

        if ($data['status_zona'] === 'dilarang') {
            $data['jam_mulai'] = null;
            $data['jam_selesai'] = null;
        }

        $zona = Zona::create($data);

        LogAuditHelper::dariModel(
            aksi: 'ubah_zona',
            jenisObjek: 'zona',
            model: $zona,
            keterangan: 'Membuat zona baru: ' . $zona->nama_ruas
        );

        return back()->with('sukses', 'Zona berhasil ditambahkan.');
    }

    public function update(Request $request, Zona $zona): RedirectResponse
    {
        $data = $request->validate([
            'nama_ruas' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'status_zona' => ['required', 'in:diizinkan,dilarang'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i'],
            'tarif_resmi' => ['required', 'integer', 'min:0'],
            'satuan_periode' => ['required', 'in:harian,bulanan'],
        ]);

        if (
            $data['status_zona'] === 'diizinkan'
            && $data['jam_mulai']
            && $data['jam_selesai']
            && $data['jam_mulai'] >= $data['jam_selesai']
        ) {
            return back()
                ->withInput()
                ->with('galat', 'Jam mulai harus lebih awal dari jam selesai.');
        }

        if ($data['status_zona'] === 'dilarang') {
            $data['jam_mulai'] = null;
            $data['jam_selesai'] = null;
        }

        $perubahan = [];

        foreach ($data as $field => $value) {
            if ($zona->getAttribute($field) != $value) {
                $perubahan[] = "{$field}: {$zona->getAttribute($field)} → {$value}";
            }
        }

        $zona->update($data);

        // Jika zona berubah, status peta lapak terkait harus dihitung ulang.
        $zona->load('lapak');

        foreach ($zona->lapak as $lapak) {
            $lapak->perbaruiStatusPeta();
        }

        LogAuditHelper::dariModel(
            aksi: 'ubah_zona',
            jenisObjek: 'zona',
            model: $zona,
            keterangan: empty($perubahan)
                ? 'Zona diperbarui tanpa perubahan nilai.'
                : 'Perubahan: ' . implode('; ', $perubahan)
        );

        return back()->with('sukses', 'Zona berhasil diperbarui.');
    }
}