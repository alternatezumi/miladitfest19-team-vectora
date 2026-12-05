<?php

namespace App\Http\Controllers;

use App\Models\Lapak;
use App\Models\LogAudit;
use App\Models\Paguyuban;
use App\Models\Pengguna;
use App\Models\Perizinan;
use App\Models\Zona;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    /** H2 Form Pendaftaran Lapak (Mandiri & Kolektif untuk Ketua Paguyuban). */
    public function create(Request $request): View
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $zonaList = Zona::orderBy('nama_ruas')
            ->get(['id', 'nama_ruas', 'kecamatan', 'status_zona', 'jam_mulai', 'jam_selesai']);

        $bolehKolektif = $user->peran === Pengguna::PERAN_KETUA;
        $paguyuban = $user->paguyuban_id
            ? Paguyuban::with('anggota:id,nama,email,no_hp,paguyuban_id')->find($user->paguyuban_id)
            : Paguyuban::with('anggota:id,nama,email,no_hp,paguyuban_id')->where('ketua_id', $user->id)->first();

        return view('pendaftaran.create', [
            'zonaList' => $zonaList,
            'bolehKolektif' => $bolehKolektif,
            'paguyuban' => $paguyuban,
            'pusatPeta' => PetaController::PUSAT_PETA,
        ]);
    }

    /** Daftar Lapak Saya (untuk PKL) atau Lapak Anggota Paguyuban (untuk Ketua Paguyuban). */
    public function saya(Request $request): View
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $query = Lapak::with(['zona', 'pemilik:id,nama,no_hp', 'perizinanTerakhir'])
            ->orderByDesc('id');

        if ($user->peran === Pengguna::PERAN_KETUA) {
            $paguyubanId = $this->resolvePaguyubanId($user);
            $query->where(function ($q) use ($user, $paguyubanId) {
                $q->where('pemilik_id', $user->id);
                if ($paguyubanId) {
                    $q->orWhere('paguyuban_id', $paguyubanId);
                }
            });
        } else {
            $query->where('pemilik_id', $user->id);
        }

        $lapakList = $query->get();

        return view('pendaftaran.saya', [
            'lapakList' => $lapakList,
            'bolehKolektif' => $user->peran === Pengguna::PERAN_KETUA,
            'paguyuban' => $user->paguyuban,
        ]);
    }

    /** Simpan pendaftaran mandiri. */
    public function store(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        $data = $request->validate([
            'nama_usaha' => ['required', 'string', 'max:255'],
            'jenis_dagangan' => ['required', 'string', 'max:255'],
            'panjang' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'lebar' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'zona_id' => ['required', $this->aturanZonaBoleh()],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], $this->pesanValidasi());

        $pathFoto = $request->file('foto')->store('lapak', 'public');

        try {
            DB::transaction(function () use ($data, $pathFoto, $user) {
                $lapak = Lapak::create([
                    'pemilik_id' => $user->id,
                    'zona_id' => $data['zona_id'],
                    'paguyuban_id' => $user->paguyuban_id,
                    'nama_usaha' => $data['nama_usaha'],
                    'jenis_dagangan' => $data['jenis_dagangan'],
                    'panjang' => $data['panjang'],
                    'lebar' => $data['lebar'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'foto' => $pathFoto,
                    'jam_mulai' => $data['jam_mulai'],
                    'jam_selesai' => $data['jam_selesai'],
                    'status_peta' => 'kuning',
                ]);

                Perizinan::create([
                    'lapak_id' => $lapak->id,
                    'status' => Perizinan::PENDING,
                ]);

                $lapak->load('zona');
                $lapak->perbaruiStatusPeta();

                LogAudit::create([
                    'pengguna_id' => $user->id,
                    'aksi' => 'pengajuan_lapak',
                    'jenis_objek' => 'lapak',
                    'objek_id' => $lapak->id,
                    'waktu' => now(),
                    'keterangan' => "Pengajuan lapak mandiri: {$lapak->nama_usaha}",
                ]);
            });
        } catch (\Throwable $e) {
            // Transaksi gagal: hapus foto agar tidak menjadi file yatim.
            Storage::disk('public')->delete($pathFoto);
            throw $e;
        }

        return redirect()->route('pendaftaran.saya')
            ->with('sukses', 'Pendaftaran lapak berhasil diajukan dan menunggu verifikasi Satpol PP.');
    }

    /** Simpan pendaftaran kolektif (KHUSUS Ketua Paguyuban). */
    public function storeKolektif(Request $request): RedirectResponse
    {
        /** @var Pengguna $user */
        $user = $request->user();

        if ($user->peran !== Pengguna::PERAN_KETUA) {
            abort(403, 'Pendaftaran kolektif hanya dapat dilakukan oleh Ketua Paguyuban.');
        }

        $paguyubanId = $this->resolvePaguyubanId($user);

        $validated = $request->validate([
            'lapak' => ['required', 'array', 'min:1'],
            // pemilik hanya boleh anggota paguyuban yang sama (atau ketua sendiri)
            'lapak.*.pemilik_id' => ['nullable', 'integer', $this->aturanPemilikBoleh($user, $paguyubanId)],
            'lapak.*.nama_pemilik' => ['nullable', 'string', 'max:255'],
            'lapak.*.email_pemilik' => ['nullable', 'email', 'max:255'],
            'lapak.*.no_hp_pemilik' => ['nullable', 'string', 'max:20'],
            'lapak.*.nama_usaha' => ['required', 'string', 'max:255'],
            'lapak.*.jenis_dagangan' => ['required', 'string', 'max:255'],
            'lapak.*.panjang' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'lapak.*.lebar' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'lapak.*.zona_id' => ['required', $this->aturanZonaBoleh()],
            'lapak.*.jam_mulai' => ['required', 'date_format:H:i'],
            'lapak.*.jam_selesai' => ['required', 'date_format:H:i', 'after:lapak.*.jam_mulai'],
            'lapak.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'lapak.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'lapak.*.foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], $this->pesanValidasiKolektif());

        // Simpan file sebelum transaksi DB; hapus semuanya bila transaksi gagal.
        $fotoPaths = [];
        foreach ($validated['lapak'] as $idx => $item) {
            $fotoPaths[$idx] = $request->file("lapak.{$idx}.foto")->store('lapak', 'public');
        }

        try {
            DB::transaction(function () use ($validated, $fotoPaths, $user, $paguyubanId) {
                foreach ($validated['lapak'] as $idx => $item) {
                    $pemilikId = $this->resolvePemilikKolektif($item, $idx, $user, $paguyubanId);

                    $lapak = Lapak::create([
                        'pemilik_id' => $pemilikId,
                        'zona_id' => $item['zona_id'],
                        'paguyuban_id' => $paguyubanId,
                        'nama_usaha' => $item['nama_usaha'],
                        'jenis_dagangan' => $item['jenis_dagangan'],
                        'panjang' => $item['panjang'],
                        'lebar' => $item['lebar'],
                        'latitude' => $item['latitude'],
                        'longitude' => $item['longitude'],
                        'foto' => $fotoPaths[$idx],
                        'jam_mulai' => $item['jam_mulai'],
                        'jam_selesai' => $item['jam_selesai'],
                        'status_peta' => 'kuning',
                    ]);

                    Perizinan::create([
                        'lapak_id' => $lapak->id,
                        'status' => Perizinan::PENDING,
                    ]);

                    $lapak->load('zona');
                    $lapak->perbaruiStatusPeta();

                    LogAudit::create([
                        'pengguna_id' => $user->id,
                        'aksi' => 'pengajuan_lapak',
                        'jenis_objek' => 'lapak',
                        'objek_id' => $lapak->id,
                        'waktu' => now(),
                        'keterangan' => "Pengajuan lapak kolektif oleh {$user->nama}: {$lapak->nama_usaha}",
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete(array_values($fotoPaths));
            throw $e;
        }

        $jumlah = count($validated['lapak']);

        return redirect()->route('pendaftaran.saya')
            ->with('sukses', "Berhasil mengajukan {$jumlah} lapak secara kolektif.");
    }

    /**
     * Zona harus ada DAN bukan zona berstatus "dilarang".
     * Sebelumnya zona dilarang hanya diblokir di tampilan (option disabled),
     * sehingga masih bisa dikirim lewat request manual.
     */
    private function aturanZonaBoleh()
    {
        return Rule::exists('zona', 'id')->where(function ($q) {
            $q->whereNull('status_zona')->orWhere('status_zona', '!=', 'dilarang');
        });
    }

    /**
     * Pemilik yang dipilih ketua harus anggota paguyuban yang sama (atau ketua itu sendiri).
     * Jika ketua belum terhubung ke paguyuban, hanya dirinya sendiri yang boleh dipilih.
     */
    private function aturanPemilikBoleh(Pengguna $ketua, ?int $paguyubanId)
    {
        return Rule::exists('pengguna', 'id')->where(function ($q) use ($ketua, $paguyubanId) {
            $q->where(function ($qq) use ($ketua, $paguyubanId) {
                $qq->where('id', $ketua->id);
                if ($paguyubanId) {
                    $qq->orWhere('paguyuban_id', $paguyubanId);
                }
            });
        });
    }

    private function resolvePaguyubanId(Pengguna $user): ?int
    {
        if ($user->paguyuban_id) {
            return $user->paguyuban_id;
        }

        return Paguyuban::where('ketua_id', $user->id)->value('id');
    }

    private function resolvePemilikKolektif(array $item, int|string $idx, Pengguna $ketua, ?int $paguyubanId): int
    {
        if (! empty($item['pemilik_id'])) {
            return (int) $item['pemilik_id'];
        }

        if (! empty($item['nama_pemilik'])) {
            $email = $item['email_pemilik'] ?? null;
            if ($email) {
                $existing = Pengguna::where('email', $email)->first();
                if ($existing) {
                    // Jangan menempelkan lapak ke akun milik peran/paguyuban lain
                    // (mis. admin atau PKL paguyuban berbeda) hanya karena emailnya sama.
                    $milikPkl = $existing->peran === Pengguna::PERAN_PKL;
                    $paguyubanCocok = empty($existing->paguyuban_id) || $existing->paguyuban_id === $paguyubanId;

                    if (! $milikPkl || ! $paguyubanCocok) {
                        throw ValidationException::withMessages([
                            "lapak.{$idx}.email_pemilik" => 'Email ini sudah terdaftar pada akun lain dan tidak dapat dipakai untuk anggota paguyuban Anda.',
                        ]);
                    }

                    return $existing->id;
                }
            } else {
                $email = 'anggota.'.Str::lower(Str::random(8)).'@pkl.local';
            }

            $anggota = Pengguna::create([
                'nama' => $item['nama_pemilik'],
                'email' => $email,
                'password' => Str::random(16),
                'no_hp' => $item['no_hp_pemilik'] ?? null,
                'peran' => Pengguna::PERAN_PKL,
                'paguyuban_id' => $paguyubanId,
            ]);

            return $anggota->id;
        }

        return $ketua->id;
    }

    private function pesanValidasi(): array
    {
        return [
            'nama_usaha.required' => 'Nama usaha wajib diisi.',
            'jenis_dagangan.required' => 'Jenis dagangan wajib diisi.',
            'panjang.required' => 'Panjang lapak wajib diisi.',
            'panjang.numeric' => 'Panjang lapak harus berupa angka.',
            'panjang.max' => 'Panjang lapak maksimal 20 meter.',
            'lebar.required' => 'Lebar lapak wajib diisi.',
            'lebar.numeric' => 'Lebar lapak harus berupa angka.',
            'lebar.max' => 'Lebar lapak maksimal 20 meter.',
            'zona_id.required' => 'Zona lokasi wajib dipilih.',
            'zona_id.exists' => 'Zona tidak ditemukan atau tidak diperbolehkan untuk lapak.',
            'jam_mulai.required' => 'Jam mulai berjualan wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus JJ:MM.',
            'jam_selesai.required' => 'Jam selesai berjualan wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus JJ:MM.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'latitude.required' => 'Koordinat latitude wajib diisi. Klik peta untuk menandai lokasi.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'longitude.required' => 'Koordinat longitude wajib diisi. Klik peta untuk menandai lokasi.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'foto.required' => 'Foto lapak wajib diunggah.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    private function pesanValidasiKolektif(): array
    {
        return [
            'lapak.required' => 'Minimal satu data lapak harus diisi.',
            'lapak.*.pemilik_id.exists' => 'Pemilik yang dipilih bukan anggota paguyuban Anda.',
            'lapak.*.nama_usaha.required' => 'Nama usaha pada setiap baris wajib diisi.',
            'lapak.*.jenis_dagangan.required' => 'Jenis dagangan pada setiap baris wajib diisi.',
            'lapak.*.panjang.required' => 'Panjang lapak pada setiap baris wajib diisi.',
            'lapak.*.panjang.max' => 'Panjang lapak maksimal 20 meter.',
            'lapak.*.lebar.required' => 'Lebar lapak pada setiap baris wajib diisi.',
            'lapak.*.lebar.max' => 'Lebar lapak maksimal 20 meter.',
            'lapak.*.zona_id.required' => 'Zona pada setiap baris wajib dipilih.',
            'lapak.*.zona_id.exists' => 'Zona pada salah satu baris tidak ditemukan atau tidak diperbolehkan untuk lapak.',
            'lapak.*.jam_mulai.required' => 'Jam mulai pada setiap baris wajib diisi.',
            'lapak.*.jam_selesai.required' => 'Jam selesai pada setiap baris wajib diisi.',
            'lapak.*.jam_selesai.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'lapak.*.latitude.required' => 'Latitude pada setiap baris wajib diisi.',
            'lapak.*.longitude.required' => 'Longitude pada setiap baris wajib diisi.',
            'lapak.*.foto.required' => 'Foto lapak pada setiap baris wajib diunggah.',
            'lapak.*.foto.image' => 'Foto lapak harus berupa gambar.',
            'lapak.*.foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'lapak.*.foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}