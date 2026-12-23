<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_kas_masuk_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_kas_masuk_hdr', 'kategori_penerimaan_id')) {
                $table->foreignId('kategori_penerimaan_id')
                    ->nullable()
                    ->after('coa_id')
                    ->constrained('mst_kategori_penerimaan', 'kategori_id')
                    ->onDelete('set null');

                $table->index('kategori_penerimaan_id', 'idx_bkm_kategori_penerimaan_id');
            }
        });

        if (Schema::hasTable('mst_kategori_penerimaan') && Schema::hasColumn('dat_kas_masuk_hdr', 'kategori_penerimaan_id')) {
            DB::statement("
                UPDATE dat_kas_masuk_hdr h
                SET kategori_penerimaan_id = k.kategori_id
                FROM mst_kategori_penerimaan k
                WHERE h.kategori_penerimaan_id IS NULL
                  AND h.kategori_penerimaan = k.kode_kategori
                  AND k.deleted_st = false
            ");
        }
    }

    public function down(): void
    {
        Schema::table('dat_kas_masuk_hdr', function (Blueprint $table) {
            if (Schema::hasColumn('dat_kas_masuk_hdr', 'kategori_penerimaan_id')) {
                $table->dropForeign(['kategori_penerimaan_id']);
                $table->dropIndex('idx_bkm_kategori_penerimaan_id');
                $table->dropColumn('kategori_penerimaan_id');
            }
        });
    }
};
