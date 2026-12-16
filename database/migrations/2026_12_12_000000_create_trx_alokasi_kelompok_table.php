<?php
// database/migrations/2026_12_12_000000_create_trx_alokasi_kelompok_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trx_alokasi_kelompok', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('id_absen', 20);
            $t->string('kelompok', 50);
            $t->time('jam_mulai');
            $t->time('jam_selesai');
            $t->timestamps();
            $t->index(['tanggal', 'id_absen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trx_alokasi_kelompok');
    }
};
