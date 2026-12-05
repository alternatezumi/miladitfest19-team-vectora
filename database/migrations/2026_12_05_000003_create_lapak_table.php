<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemilik_id')->constrained('pengguna')->cascadeOnDelete();
            $table->foreignId('zona_id')->constrained('zona');
            $table->foreignId('paguyuban_id')->nullable()->constrained('paguyuban')->nullOnDelete();
            $table->string('nama_usaha');
            $table->string('jenis_dagangan');
            $table->decimal('panjang', 5, 2);
            $table->decimal('lebar', 5, 2);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('foto')->nullable();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('status_peta', ['hijau', 'kuning', 'merah'])->default('kuning');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapak');
    }
};
