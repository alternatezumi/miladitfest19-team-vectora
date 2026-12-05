<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menutup relasi melingkar pengguna.paguyuban_id <-> paguyuban.ketua_id.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->foreign('paguyuban_id')->references('id')->on('paguyuban')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropForeign(['paguyuban_id']);
        });
    }
};
