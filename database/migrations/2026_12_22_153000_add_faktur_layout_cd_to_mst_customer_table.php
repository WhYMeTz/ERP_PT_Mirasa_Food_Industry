<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mst_customer', 'faktur_layout_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->string('faktur_layout_cd', 30)
                    ->nullable()
                    ->default(null)
                    ->after('default_ppn')
                    ->comment('Override layout PDF faktur: null/AUTO (ikut kategori), IFM, MODERN_TRADE, SALES, PPN_UMUM, NON_PPN');
                $table->index('faktur_layout_cd', 'idx_mst_customer_faktur_layout');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mst_customer', 'faktur_layout_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->dropIndex('idx_mst_customer_faktur_layout');
                $table->dropColumn('faktur_layout_cd');
            });
        }
    }
};
