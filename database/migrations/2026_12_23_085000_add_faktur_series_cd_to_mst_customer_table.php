<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mst_customer', 'faktur_series_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->string('faktur_series_cd', 15)
                    ->nullable()
                    ->default(null)
                    ->after('surat_jalan_layout_cd')
                    ->comment('Kode seri cabang opsional pada nomor faktur (contoh: CKL => 001/MFI-CKL/MM/YY). Kosong = standar entitas.');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mst_customer', 'faktur_series_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->dropColumn('faktur_series_cd');
            });
        }
    }
};
