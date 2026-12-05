<?php

namespace App\Helpers;

use App\Models\LogAudit;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Model;

class LogAuditHelper
{
    public static function catat(
        string $aksi,
        string $jenisObjek,
        ?int $objekId,
        string $keterangan,
        ?Pengguna $pengguna = null
    ): LogAudit {
        $pengguna ??= auth()->user();

        return LogAudit::create([
            'pengguna_id' => $pengguna?->id,
            'aksi' => $aksi,
            'jenis_objek' => $jenisObjek,
            'objek_id' => $objekId,
            'waktu' => now(),
            'keterangan' => $keterangan,
        ]);
    }

    public static function dariModel(
        string $aksi,
        string $jenisObjek,
        Model $model,
        string $keterangan,
        ?Pengguna $pengguna = null
    ): LogAudit {
        return self::catat(
            aksi: $aksi,
            jenisObjek: $jenisObjek,
            objekId: $model->getKey(),
            keterangan: $keterangan,
            pengguna: $pengguna
        );
    }
}