<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paguyuban extends Model
{
    protected $table = 'paguyuban';

    protected $fillable = ['nama_kelompok', 'kawasan', 'ketua_id'];

    protected $casts = ['ketua_id' => 'integer'];

    public function ketua(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'ketua_id');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'paguyuban_id');
    }

    public function lapak(): HasMany
    {
        return $this->hasMany(Lapak::class, 'paguyuban_id');
    }
}
