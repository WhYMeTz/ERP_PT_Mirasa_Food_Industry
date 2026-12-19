<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mst_barang', 'sirkular_role')) {
            Schema::table('mst_barang', function (Blueprint $table) {
                $table->string('sirkular_role', 30)->nullable()->index()->after('kategori_output_cd');
            });
        }

        // Backfill peran kemasan sirkular pada item karton eksisting tanpa bergantung hardcode kode selamanya
        DB::table('mst_barang')->where('barang_cd', 'KIF00G-BP1')->whereNull('sirkular_role')->update(['sirkular_role' => 'KARTON_BARU']);
        DB::table('mst_barang')->whereIn('barang_cd', ['KIF00G-PUT', 'KIF00G-BMG'])->whereNull('sirkular_role')->update(['sirkular_role' => 'KARTON_BEKAS']);
        DB::table('mst_barang')->whereIn('barang_cd', ['KMS-KTN-REJ', 'RSK-KTN01'])->whereNull('sirkular_role')->update(['sirkular_role' => 'KARTON_RUSAK']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('mst_barang', 'sirkular_role')) {
            Schema::table('mst_barang', function (Blueprint $table) {
                $table->dropIndex(['sirkular_role']);
                $table->dropColumn('sirkular_role');
            });
        }
    }
};
