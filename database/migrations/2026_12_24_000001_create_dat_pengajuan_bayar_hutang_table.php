<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dat_pengajuan_bayar_hutang', function (Blueprint $table) {
            $table->id('pengajuan_id');
            $table->unsignedBigInteger('kas_bank_id');
            $table->date('tgl_bayar');
            $table->decimal('total_bayar', 18, 2);
            $table->json('payload'); // isi form pembayaran, dieksekusi saat disetujui
            $table->string('status', 20)->default('MENUNGGU')->index(); // MENUNGGU | DISETUJUI | DITOLAK
            $table->unsignedBigInteger('diajukan_oleh');
            $table->unsignedBigInteger('diproses_oleh')->nullable();
            $table->timestamp('diproses_pada')->nullable();
            $table->string('alasan_tolak')->nullable();
            $table->unsignedBigInteger('bayar_id')->nullable(); // BKK yang terbit
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dat_pengajuan_bayar_hutang');
    }
};
