<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan_retribusi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapak_id')->constrained('lapak')->cascadeOnDelete();
            $table->string('periode', 20); // contoh: 2026-12
            $table->unsignedBigInteger('nominal');
            $table->enum('status', ['Belum Lunas', 'Lunas'])->default('Belum Lunas');
            $table->dateTime('tanggal_pelunasan')->nullable();
            $table->foreignId('petugas_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('kode_referensi')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_retribusi');
    }
};
