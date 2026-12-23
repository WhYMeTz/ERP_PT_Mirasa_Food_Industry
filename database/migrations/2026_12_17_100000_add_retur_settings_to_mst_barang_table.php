<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mst_barang', function (Blueprint $table) {
            if (!Schema::hasColumn('mst_barang', 'bisa_retur')) {
                $table->boolean('bisa_retur')->default(true);
            }
            if (!Schema::hasColumn('mst_barang', 'batas_hari_retur')) {
                $table->integer('batas_hari_retur')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('mst_barang', function (Blueprint $table) {
            foreach (['batas_hari_retur', 'bisa_retur'] as $col) {
                if (Schema::hasColumn('mst_barang', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
