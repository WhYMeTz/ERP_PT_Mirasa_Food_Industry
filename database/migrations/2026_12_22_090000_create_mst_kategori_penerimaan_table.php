<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mst_kategori_penerimaan', function (Blueprint $table) {
            $table->id('kategori_id');
            $table->string('kode_kategori', 30)->unique();
            $table->string('nama_kategori', 100);
            $table->foreignId('coa_id_default')
                ->nullable()
                ->constrained('mst_coa', 'coa_id')
                ->onDelete('set null')
                ->comment('Akun COA kredit default untuk otomatisasi verifikasi jurnal BKM');
            $table->string('keterangan', 255)->nullable();

            $table->timestamp('created_at')->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->string('deleted_by', 100)->nullable();
            $table->boolean('deleted_st')->default(false);
            $table->boolean('active_st')->default(true);
            $table->integer('version_no')->default(1);

            $table->index(['active_st', 'deleted_st'], 'idx_kat_penerimaan_active');
            $table->index('coa_id_default', 'idx_kat_penerimaan_coa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mst_kategori_penerimaan');
    }
};
