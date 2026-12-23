<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mst_barang', 'is_graded')) {
            Schema::table('mst_barang', function (Blueprint $table) {
                $table->boolean('is_graded')->default(false)->after('grade_cd');
            });
        }

        // One-time backfill agar status ber-grade tersimpan eksplisit di database (bukan tebak nama di runtime).
        DB::transaction(function () {
            $wipRawIds = DB::table('mst_jenis_barang')
                ->whereIn('jenis_barang_cd', ['WIP', 'RAW'])
                ->pluck('jenis_barang_id')
                ->all();

            if (!empty($wipRawIds)) {
                DB::table('mst_barang')
                    ->whereIn('jenis_barang_id', $wipRawIds)
                    ->update(['is_graded' => true]);
            }

            DB::table('mst_barang')
                ->whereNotNull('grade_cd')
                ->whereRaw("TRIM(grade_cd) != ''")
                ->update(['is_graded' => true]);

            DB::table('mst_barang')
                ->where('is_graded', false)
                ->where(function ($q) {
                    $q->whereRaw("UPPER(COALESCE(barang_nm, '')) LIKE '%SINGKONG%'")
                      ->orWhereRaw("UPPER(COALESCE(barang_nm, '')) LIKE '%KARTON%'")
                      ->orWhereRaw("UPPER(COALESCE(barang_nm, '')) LIKE '%DUS%'")
                      ->orWhereRaw("UPPER(COALESCE(barang_nm, '')) LIKE '%BOX%'")
                      ->orWhereRaw("UPPER(COALESCE(barang_cd, '')) LIKE 'BB-SK%'")
                      ->orWhereRaw("UPPER(COALESCE(barang_cd, '')) LIKE 'BP-KT%'")
                      ->orWhereRaw("UPPER(COALESCE(barang_cd, '')) LIKE 'BP-BX%'");
                })
                ->update(['is_graded' => true]);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('mst_barang', 'is_graded')) {
            Schema::table('mst_barang', function (Blueprint $table) {
                $table->dropColumn('is_graded');
            });
        }
    }
};
