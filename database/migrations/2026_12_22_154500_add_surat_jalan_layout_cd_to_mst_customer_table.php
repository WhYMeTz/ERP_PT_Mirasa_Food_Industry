<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mst_customer', 'surat_jalan_layout_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->string('surat_jalan_layout_cd', 30)
                    ->nullable()
                    ->default(null)
                    ->after('faktur_layout_cd')
                    ->comment('Override layout PDF surat jalan: null/AUTO (ikut kategori), IFM, ALFA, IDM, PPN_UMUM, NON_PPN');
                $table->index('surat_jalan_layout_cd', 'idx_mst_customer_sj_layout');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mst_customer', 'surat_jalan_layout_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->dropIndex('idx_mst_customer_sj_layout');
                $table->dropColumn('surat_jalan_layout_cd');
            });
        }
    }
};
