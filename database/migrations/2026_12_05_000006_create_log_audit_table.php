<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('aksi');
            $table->enum('jenis_objek', ['lapak', 'perizinan', 'tagihan', 'zona', 'auth']);
            $table->unsignedBigInteger('objek_id')->nullable();
            $table->dateTime('waktu');
            $table->text('keterangan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audit');
    }
};
