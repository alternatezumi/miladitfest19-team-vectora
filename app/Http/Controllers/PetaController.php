<?php

namespace App\Http\Controllers;

use App\Models\Lapak;
use App\Models\LogAudit;
use App\Models\Perizinan;
use App\Models\Pengguna;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Peta publik + detail lapak (data dari be-core, view milik fe-peta).
 * Route `peta.index` & `lapak.detail` didaftarkan fe-peta di Blok D1.
 */
class PetaController extends Controller
{
    public const PUSAT_PETA = ['lat' => 0.5170, 'lng' => 101.4470, 'zoom' => 14];

    /** H1 Peta Publik. */
    public function index(): View
    {
        return view('peta.index', [
            'zonaList' => Zona::orderBy('nama_ruas')->get(['id', 'nama_ruas', 'kecamatan']),
            'kecamatanList' => Zona::query()->distinct()->orderBy('kecamatan')->pluck('kecamatan')->all(),
            'urlApiPeta' => route('api.peta.lapak'),
            'pusatPeta' => self::PUSAT_PETA,
        ]);
    }

    /**
     * JSON API Peta Publik. PRIVASI (UU 27/2022): hanya 12 field whitelist,
     * tidak pernah memakai toArray() model, relasi pemilik tidak dimuat.
     */
    public function api(Request $request): JsonResponse
    {
        $query = Lapak::query()
            ->select(['id', 'zona_id', 'nama_usaha', 'jenis_dagangan', 'status_peta',
                'jam_mulai', 'jam_selesai', 'latitude', 'longitude', 'foto'])
            ->with('zona:id,nama_ruas,kecamatan')
            ->orderBy('id');

        if ($kecamatan = $this->daftar($request->input('kecamatan'))) {
            $query->whereHas('zona', fn ($q) => $q->whereIn('kecamatan', $kecamatan));
        }
        if ($zonaId = array_filter(array_map('intval', $this->daftar($request->input('zona_id'))))) {
            $query->whereIn('zona_id', $zonaId);
        }
        // `status` sesuai kontrak; `status_peta` diterima sebagai alias.
        $status = array_intersect(
            $this->daftar($request->input('status', $request->input('status_peta'))),
            ['hijau', 'kuning', 'merah']
        );
        if ($status) {
            $query->whereIn('status_peta', $status);
        }

        $data = $query->get()->map(fn (Lapak $l) => [
            'id' => $l->id,
            'nama_usaha' => $l->nama_usaha,
            'jenis_dagangan' => $l->jenis_dagangan,
            'status_peta' => $l->status_peta,
            'label_status' => Lapak::labelStatus($l->status_peta),
            'jam_mulai' => substr((string) $l->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $l->jam_selesai, 0, 5),
            'latitude' => (float) $l->latitude,
            'longitude' => (float) $l->longitude,
            'nama_zona' => $l->zona?->nama_ruas,
            'kecamatan' => $l->zona?->kecamatan,
            'foto_url' => $this->urlFoto($l->foto),
        ])->values();

        return response()->json(['data' => $data]);
    }

    /** H5 Detail Lapak, data sensitif sesuai peran. */
    public function show(Lapak $lapak): View
    {
        /** @var Pengguna|null $user */
        $user = auth()->user();
        $lapak->load('zona');

        $admin = $user?->punyaPeran(Pengguna::PERAN_SATPOL, Pengguna::PERAN_DISPERINDAG) ?? false;
        $pemilikSendiri = $user && $user->id === $lapak->pemilik_id;
        $ketuaTerkait = $user
            && $user->peran === Pengguna::PERAN_KETUA
            && $user->paguyuban_id !== null
            && $user->paguyuban_id === $lapak->paguyuban_id;
        $bolehLihatPribadi = $admin || $pemilikSendiri || $ketuaTerkait;

        if ($bolehLihatPribadi) {
            $riwayatPerizinan = $lapak->perizinan()->with('pemeriksa:id,nama')->orderByDesc('id')->get();
            $pemilik = $lapak->pemilik;
            $riwayatTagihan = $lapak->tagihan()->orderByDesc('id')->get();
        } else {
            // Publik: hanya status + tanggal, tanpa catatan internal / pemeriksa.
            $riwayatPerizinan = $lapak->perizinan()
                ->select('id', 'lapak_id', 'status', 'tanggal_keputusan', 'created_at')
                ->orderByDesc('id')->get();
            $pemilik = null;
            $riwayatTagihan = null;
        }

        $logAudit = null;
        if ($admin) {
            $izinIds = $lapak->perizinan()->pluck('id');
            $logAudit = LogAudit::with('pengguna:id,nama')
                ->where(fn ($q) => $q
                    ->where(fn ($w) => $w->where('jenis_objek', 'lapak')->where('objek_id', $lapak->id))
                    ->orWhere(fn ($w) => $w->where('jenis_objek', 'perizinan')->whereIn('objek_id', $izinIds)))
                ->orderByDesc('waktu')->orderByDesc('id')->get();
        }

        return view('lapak-detail.show', [
            'lapak' => $lapak,
            'labelStatus' => Lapak::labelStatus($lapak->status_peta),
            'riwayatPerizinan' => $riwayatPerizinan,
            'bolehLihatPribadi' => $bolehLihatPribadi,
            'pemilik' => $pemilik,
            'riwayatTagihan' => $riwayatTagihan,
            'logAudit' => $logAudit,
            'fotoUrl' => $this->urlFoto($lapak->foto),
        ]);
    }

    private function urlFoto(?string $foto): ?string
    {
        return $foto ? Storage::disk('public')->url($foto) : null;
    }

    /** Terima nilai tunggal, array, atau "a,b,c" menjadi array string bersih. */
    private function daftar(mixed $nilai): array
    {
        $nilai = is_array($nilai) ? $nilai : explode(',', (string) $nilai);

        return array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $nilai),
            fn ($v) => $v !== ''
        ));
    }
}
