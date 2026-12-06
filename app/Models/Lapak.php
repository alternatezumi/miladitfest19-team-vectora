<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Lapak extends Model
{
    public const LABEL_MERAH = 'Tidak Sesuai Ketentuan';
    public const LABEL_KUNING = 'Menunggu Verifikasi';
    public const LABEL_HIJAU = 'Legal / Berizin';

    protected $table = 'lapak';

    protected $fillable = [
        'pemilik_id', 'zona_id', 'paguyuban_id', 'nama_usaha', 'jenis_dagangan',
        'panjang', 'lebar', 'latitude', 'longitude', 'foto',
        'jam_mulai', 'jam_selesai', 'status_peta',
    ];

    protected $casts = [
        'panjang' => 'decimal:2',
        'lebar' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pemilik_id');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    public function paguyuban(): BelongsTo
    {
        return $this->belongsTo(Paguyuban::class, 'paguyuban_id');
    }

    public function perizinan(): HasMany
    {
        return $this->hasMany(Perizinan::class, 'lapak_id');
    }

    public function perizinanTerakhir(): HasOne
    {
        return $this->hasOne(Perizinan::class, 'lapak_id')->latestOfMany();
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(TagihanRetribusi::class, 'lapak_id');
    }

    /**
     * Hitung warna marker sesuai 5 urutan cek resmi (lihat CONTEXT_TIM.md).
     * Mengembalikan 'hijau' | 'kuning' | 'merah'.
     */
    public function hitungStatusPeta(): string
    {
        $zona = $this->zona;
        $izin = $this->perizinanTerakhir;

        // 1. Zona dilarang
        if (! $zona || $zona->status_zona === Zona::STATUS_DILARANG) {
            return 'merah';
        }
        // 2. Belum ada izin atau Rejected
        if (! $izin || $izin->status === Perizinan::REJECTED) {
            return 'merah';
        }
        // 3. Approved tetapi jam di luar jam zona atau masa berlaku lewat
        if ($izin->status === Perizinan::APPROVED
            && (! $this->jamDalamZona() || $this->masaBerlakuLewat($izin))) {
            return 'merah';
        }
        // 4. Pending
        if ($izin->status === Perizinan::PENDING) {
            return 'kuning';
        }
        // 5. Approved + zona diizinkan + jam & masa berlaku sesuai
        return 'hijau';
    }

    public static function labelStatus(string $statusPeta): string
    {
        return match ($statusPeta) {
            'hijau' => self::LABEL_HIJAU,
            'kuning' => self::LABEL_KUNING,
            default => self::LABEL_MERAH,
        };
    }

    public function hitungLabelStatus(): string
    {
        return self::labelStatus($this->hitungStatusPeta());
    }

    /** Hitung ulang lalu simpan ke kolom status_peta. */
    public function perbaruiStatusPeta(): string
    {
        $this->unsetRelation('perizinanTerakhir');
        $status = $this->hitungStatusPeta();
        if ($this->status_peta !== $status) {
            $this->forceFill(['status_peta' => $status])->save();
        }

        return $status;
    }

    /** Jam berjualan lapak harus berada di dalam jam zona (jam zona null = bebas). */
    public function jamDalamZona(): bool
    {
        $zona = $this->zona;
        if (! $zona || ! $zona->jam_mulai || ! $zona->jam_selesai) {
            return true;
        }

        return substr($this->jam_mulai, 0, 5) >= substr($zona->jam_mulai, 0, 5)
            && substr($this->jam_selesai, 0, 5) <= substr($zona->jam_selesai, 0, 5);
    }

    protected function masaBerlakuLewat(Perizinan $izin): bool
    {
        return $izin->masa_berlaku !== null
            && $izin->masa_berlaku->lt(Carbon::today());
    }
}
