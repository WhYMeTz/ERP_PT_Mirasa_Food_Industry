<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_packaging_material_buffer_log')) {
            return;
        }

        Schema::create('dat_packaging_material_buffer_log', function (Blueprint $table) {
            $table->bigIncrements('buffer_log_id');
            $table->unsignedBigInteger('barang_id')->index();
            $table->unsignedBigInteger('pakai_id')->nullable()->index();
            $table->unsignedBigInteger('pack_id')->nullable()->index();
            $table->date('transaksi_tgl');
            $table->string('tipe_transaksi', 20)->index(); // IN_BPPB, OUT_PACK, VOID_IN, VOID_OUT
            $table->decimal('qty', 14, 4)->default(0);
            $table->decimal('saldo_akhir', 14, 4)->default(0);
            $table->string('satuan_cd', 30)->nullable();
            $table->string('keterangan_txt', 255)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dat_packaging_material_buffer_log');
    }
};
