<?php

namespace App\Http\Controllers;

use App\Models\Lapak;
use App\Models\LogAudit;
use App\Models\Perizinan;
use App\Models\Zona;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    /** H3 Antrean Verifikasi Satpol PP. */
    public function index(Request $request): View
    {
        $filterZona = $request->filled('zona_id') ? (int) $request->input('zona_id') : null;
        $filterStatus = $request->input('status', Perizinan::PENDING);

        $query = Perizinan::with(['lapak.zona', 'lapak.pemilik:id,nama,no_hp,email', 'lapak.paguyuban:id,nama_kelompok'])
            ->orderByDesc('id');

        if ($filterStatus && $filterStatus !== 'semua' && in_array($filterStatus, [Perizinan::PENDING, Perizinan::APPROVED, Perizinan::REJECTED], true)) {
            $query->where('status', $filterStatus);
        }

        if ($filterZona) {
            $query->whereHas('lapak', fn ($q) => $q->where('zona_id', $filterZona));
        }

        $antrean = $query->paginate(15)->withQueryString();

        $ringkasan = [
            'pending' => Perizinan::where('status', Perizinan::PENDING)->count(),
            'approved' => Perizinan::where('status', Perizinan::APPROVED)->count(),
            'rejected' => Perizinan::where('status', Perizinan::REJECTED)->count(),
        ];

        return view('verifikasi.index', [
            'antrean' => $antrean,
            'zonaList' => Zona::orderBy('nama_ruas')->get(['id', 'nama_ruas', 'kecamatan', 'status_zona']),
            'filterZona' => $filterZona,
            'filterStatus' => $filterStatus,
            'ringkasan' => $ringkasan,
        ]);
    }

    /** Detail pengajuan perizinan untuk panel verifikasi Satpol PP. */
    public function show(Perizinan $perizinan): View
    {
        $perizinan->load(['lapak.zona', 'lapak.pemilik:id,nama,no_hp,email', 'lapak.paguyuban:id,nama_kelompok', 'pemeriksa:id,nama']);

        $fotoUrl = $perizinan->lapak?->foto
            ? Storage::disk('public')->url($perizinan->lapak->foto)
            : null;

        return view('verifikasi.show', [
            'perizinan' => $perizinan,
            'fotoUrl' => $fotoUrl,
        ]);
    }

    /** Simpan keputusan verifikasi (Approved / Rejected). */
    public function keputusan(Request $request, Perizinan $perizinan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Approved,Rejected'],
            'catatan' => ['required_if:status,Rejected', 'nullable', 'string', 'max:1000'],
            'masa_berlaku' => ['nullable', 'date'],
        ], [
            'status.required' => 'Keputusan verifikasi wajib dipilih.',
            'status.in' => 'Status keputusan harus Approved atau Rejected.',
            'catatan.required_if' => 'Catatan alasan penolakan wajib diisi jika status Rejected.',
            'masa_berlaku.date' => 'Format tanggal masa berlaku tidak valid.',
        ]);

        $statusPetaBaru = DB::transaction(function () use ($data, $perizinan, $request) {
            $masaBerlaku = $data['status'] === Perizinan::APPROVED
                ? ($data['masa_berlaku'] ?? now()->addYear()->toDateString())
                : null;

            $perizinan->update([
                'status' => $data['status'],
                'pemeriksa_id' => $request->user()->id,
                'tanggal_keputusan' => now(),
                'catatan' => $data['catatan'] ?? null,
                'masa_berlaku' => $masaBerlaku,
            ]);

            /** @var Lapak $lapak */
            $lapak = $perizinan->lapak()->with('zona')->firstOrFail();
            $statusPeta = $lapak->perbaruiStatusPeta();

            $aksi = $data['status'] === Perizinan::APPROVED
                ? 'verifikasi_approved'
                : 'verifikasi_rejected';

            LogAudit::create([
                'pengguna_id' => $request->user()->id,
                'aksi' => $aksi,
                'jenis_objek' => 'perizinan',
                'objek_id' => $perizinan->id,
                'waktu' => now(),
                'keterangan' => "Verifikasi {$data['status']} untuk lapak {$lapak->nama_usaha} (status peta: {$statusPeta})",
            ]);

            return $statusPeta;
        });

        $pesan = $data['status'] === Perizinan::APPROVED
            ? "Pengajuan disetujui. Status peta lapak diperbarui menjadi {$statusPetaBaru}."
            : 'Pengajuan ditolak dan status peta lapak diperbarui menjadi merah.';

        return redirect()->route('verifikasi.index')->with('sukses', $pesan);
    }
}
