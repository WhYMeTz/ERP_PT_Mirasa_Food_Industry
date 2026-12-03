<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_produksi_hdr') && !Schema::hasColumn('dat_produksi_hdr', 'lini_id')) {
            Schema::table('dat_produksi_hdr', function (Blueprint $table) {
                $table->unsignedBigInteger('lini_id')->nullable()->after('gudang_id');
                $table->foreign('lini_id', 'fk_dat_produksi_hdr_lini')
                    ->references('lini_id')
                    ->on('mst_lini_produksi')
                    ->nullOnDelete();
                $table->index('lini_id', 'idx_dat_produksi_hdr_lini_id');
            });

            // Backfill aman untuk data lama berdasarkan nama / kode lini tanpa mengubah teks lini_produksi
            DB::statement("
                UPDATE dat_produksi_hdr AS d
                SET lini_id = m.lini_id
                FROM mst_lini_produksi AS m
                WHERE d.lini_id IS NULL
                  AND d.lini_produksi IS NOT NULL
                  AND (
                      UPPER(TRIM(d.lini_produksi)) = UPPER(TRIM(m.lini_nm))
                      OR UPPER(TRIM(d.lini_produksi)) = UPPER(TRIM(m.lini_cd))
                      OR UPPER(TRIM(d.lini_produksi)) = 'PRODUKSI ' || UPPER(TRIM(m.lini_cd))
                  )
            ");
        }

        if (Schema::hasTable('dat_pakai_hdr') && !Schema::hasColumn('dat_pakai_hdr', 'lini_id')) {
            Schema::table('dat_pakai_hdr', function (Blueprint $table) {
                $table->unsignedBigInteger('lini_id')->nullable()->after('gudang_tujuan_id');
                $table->foreign('lini_id', 'fk_dat_pakai_hdr_lini')
                    ->references('lini_id')
                    ->on('mst_lini_produksi')
                    ->nullOnDelete();
                $table->index('lini_id', 'idx_dat_pakai_hdr_lini_id');
            });

            // Backfill aman untuk data BPPB lama berdasarkan tujuan_pemakaian
            DB::statement("
                UPDATE dat_pakai_hdr AS p
                SET lini_id = m.lini_id
                FROM mst_lini_produksi AS m
                WHERE p.lini_id IS NULL
                  AND p.tujuan_pemakaian IS NOT NULL
                  AND (
                      UPPER(TRIM(p.tujuan_pemakaian)) = UPPER(TRIM(m.lini_nm))
                      OR UPPER(TRIM(p.tujuan_pemakaian)) = UPPER(TRIM(m.lini_cd))
                      OR UPPER(TRIM(p.tujuan_pemakaian)) = 'PRODUKSI ' || UPPER(TRIM(m.lini_cd))
                  )
            ");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_produksi_hdr') && Schema::hasColumn('dat_produksi_hdr', 'lini_id')) {
            Schema::table('dat_produksi_hdr', function (Blueprint $table) {
                $table->dropForeign('fk_dat_produksi_hdr_lini');
                $table->dropIndex('idx_dat_produksi_hdr_lini_id');
                $table->dropColumn('lini_id');
            });
        }

        if (Schema::hasTable('dat_pakai_hdr') && Schema::hasColumn('dat_pakai_hdr', 'lini_id')) {
            Schema::table('dat_pakai_hdr', function (Blueprint $table) {
                $table->dropForeign('fk_dat_pakai_hdr_lini');
                $table->dropIndex('idx_dat_pakai_hdr_lini_id');
                $table->dropColumn('lini_id');
            });
        }
    }
};
