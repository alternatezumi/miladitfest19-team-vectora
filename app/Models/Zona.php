<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zona extends Model
{
    public const STATUS_DIIZINKAN = 'diizinkan';
    public const STATUS_DILARANG = 'dilarang';

    protected $table = 'zona';

    protected $fillable = [
        'nama_ruas', 'kecamatan', 'status_zona', 'jam_mulai', 'jam_selesai',
        'tarif_resmi', 'satuan_periode',
    ];

    protected $casts = ['tarif_resmi' => 'integer'];

    public function lapak(): HasMany
    {
        return $this->hasMany(Lapak::class, 'zona_id');
    }
}
