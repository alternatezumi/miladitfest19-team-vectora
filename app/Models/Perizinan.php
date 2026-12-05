<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Perizinan extends Model
{
    public const PENDING = 'Pending';
    public const APPROVED = 'Approved';
    public const REJECTED = 'Rejected';

    protected $table = 'perizinan';

    protected $fillable = [
        'lapak_id', 'status', 'pemeriksa_id', 'tanggal_keputusan', 'catatan', 'masa_berlaku',
    ];

    protected $casts = [
        'tanggal_keputusan' => 'datetime',
        'masa_berlaku' => 'date',
    ];

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class, 'lapak_id');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pemeriksa_id');
    }
}
