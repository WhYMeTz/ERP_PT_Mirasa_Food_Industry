<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_kemasan_sirkular_do')) {
            Schema::create('dat_kemasan_sirkular_do', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kemasan_sirkular_id');
                $table->unsignedBigInteger('pengeluaran_id');
                $table->decimal('kirim_qty', 14, 4)->default(0);
                $table->timestamps();

                $table->unique(['kemasan_sirkular_id', 'pengeluaran_id'], 'uq_sirkular_do_pair');
                $table->index('pengeluaran_id', 'idx_sirkular_do_pengeluaran');

                $table->foreign('kemasan_sirkular_id')
                    ->references('kemasan_sirkular_id')
                    ->on('dat_kemasan_sirkular_hdr')
                    ->onDelete('cascade');

                $table->foreign('pengeluaran_id')
                    ->references('pengeluaran_id')
                    ->on('dat_pengeluaran_hdr')
                    ->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dat_kemasan_sirkular_do');
    }
};
