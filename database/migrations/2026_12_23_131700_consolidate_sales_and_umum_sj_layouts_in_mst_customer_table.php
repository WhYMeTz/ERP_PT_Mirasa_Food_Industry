<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Satukan layout Surat Jalan Sales & Umum agar konsisten dengan Faktur (PM.A / PM.B ikut status pajak PO)
        DB::table('mst_customer')
            ->where('surat_jalan_layout_cd', 'SALES_NON_PPN')
            ->update(['surat_jalan_layout_cd' => 'SALES']);

        DB::table('mst_customer')
            ->where('klasifikasi', 'SALES')
            ->whereIn('surat_jalan_layout_cd', ['PPN_UMUM', 'NON_PPN'])
            ->update(['surat_jalan_layout_cd' => 'SALES']);

        DB::table('mst_customer')
            ->whereIn('surat_jalan_layout_cd', ['PPN_UMUM', 'NON_PPN'])
            ->update(['surat_jalan_layout_cd' => 'UMUM']);
    }

    public function down(): void
    {
        DB::table('mst_customer')
            ->where('surat_jalan_layout_cd', 'SALES')
            ->whereIn('default_ppn', ['PPN_11', 'PPN_12'])
            ->update(['surat_jalan_layout_cd' => 'PPN_UMUM']);

        DB::table('mst_customer')
            ->where('surat_jalan_layout_cd', 'SALES')
            ->where(function ($q) {
                $q->whereNull('default_ppn')
                  ->orWhereNotIn('default_ppn', ['PPN_11', 'PPN_12']);
            })
            ->update(['surat_jalan_layout_cd' => 'SALES_NON_PPN']);

        DB::table('mst_customer')
            ->where('surat_jalan_layout_cd', 'UMUM')
            ->whereIn('default_ppn', ['PPN_11', 'PPN_12'])
            ->update(['surat_jalan_layout_cd' => 'PPN_UMUM']);

        DB::table('mst_customer')
            ->where('surat_jalan_layout_cd', 'UMUM')
            ->where(function ($q) {
                $q->whereNull('default_ppn')
                  ->orWhereNotIn('default_ppn', ['PPN_11', 'PPN_12']);
            })
            ->update(['surat_jalan_layout_cd' => 'NON_PPN']);
    }
};
