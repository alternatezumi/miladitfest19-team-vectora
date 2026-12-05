<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanRetribusi extends Model
{
    public const BELUM_LUNAS = 'Belum Lunas';
    public const LUNAS = 'Lunas';

    protected $table = 'tagihan_retribusi';

    protected $fillable = [
        'lapak_id', 'periode', 'nominal', 'status', 'tanggal_pelunasan',
        'petugas_id', 'kode_referensi',
    ];

    protected $casts = [
        'nominal' => 'integer',
        'tanggal_pelunasan' => 'datetime',
    ];

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class, 'lapak_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'petugas_id');
    }
}
