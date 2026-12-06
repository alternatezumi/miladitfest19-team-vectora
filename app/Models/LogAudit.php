<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAudit extends Model
{
    protected $table = 'log_audit';

    protected $fillable = [
        'pengguna_id',
        'aksi',
        'jenis_objek',
        'objek_id',
        'waktu',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'objek_id' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}