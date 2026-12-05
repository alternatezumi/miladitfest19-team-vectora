<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zona', function (Blueprint $table) {
            $table->id();
            $table->string('nama_ruas');
            $table->string('kecamatan');
            $table->enum('status_zona', ['diizinkan', 'dilarang'])->default('diizinkan');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->unsignedBigInteger('tarif_resmi')->default(0);
            $table->string('satuan_periode', 20)->default('harian'); // harian / bulanan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zona');
    }
};
