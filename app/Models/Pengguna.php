<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    public const PERAN_PKL = 'pkl';
    public const PERAN_KETUA = 'ketua_paguyuban';
    public const PERAN_SATPOL = 'admin_satpol';
    public const PERAN_DISPERINDAG = 'admin_disperindag';

    protected $table = 'pengguna';

    protected $fillable = [
        'nama', 'email', 'password', 'no_hp', 'peran', 'paguyuban_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function paguyuban(): BelongsTo
    {
        return $this->belongsTo(Paguyuban::class, 'paguyuban_id');
    }

    public function paguyubanDipimpin(): HasMany
    {
        return $this->hasMany(Paguyuban::class, 'ketua_id');
    }

    public function lapak(): HasMany
    {
        return $this->hasMany(Lapak::class, 'pemilik_id');
    }

    public function logAudit(): HasMany
    {
        return $this->hasMany(LogAudit::class, 'pengguna_id');
    }

    public function perizinanDiperiksa(): HasMany
    {
        return $this->hasMany(Perizinan::class, 'pemeriksa_id');
    }

    public function tagihanDicatat(): HasMany
    {
        return $this->hasMany(TagihanRetribusi::class, 'petugas_id');
    }

    public function punyaPeran(string ...$peran): bool
    {
        return in_array($this->peran, $peran, true);
    }
}
