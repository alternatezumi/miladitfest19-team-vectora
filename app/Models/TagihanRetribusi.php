<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanRetribusi extends Model
{
    protected $table = 'tagihan_retribusi';

    protected $fillable = [
        'lapak_id',
        'periode',
        'nominal',
        'status',
        'tanggal_pelunasan',
        'petugas_id',
        'kode_referensi',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'tanggal_pelunasan' => 'datetime',
        ];
    }

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'petugas_id');
    }

    public function scopeBelumLunas($query)
    {
        return $query->where('status', 'Belum Lunas');
    }

    public function scopeLunas($query)
    {
        return $query->where('status', 'Lunas');
    }

    public function sudahLunas(): bool
    {
        return $this->status === 'Lunas';
    }
}