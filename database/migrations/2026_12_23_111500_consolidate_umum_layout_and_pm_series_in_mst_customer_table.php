<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Gabungkan layout faktur PPN_UMUM & NON_PPN menjadi satu keluarga UMUM
        // agar 1 customer dapat menggunakan PM.A (PPN) maupun PM.B (Non-PPN) sesuai pajak PO.
        DB::table('mst_customer')
            ->whereIn('faktur_layout_cd', ['PPN_UMUM', 'NON_PPN'])
            ->update(['faktur_layout_cd' => 'UMUM']);

        // Gabungkan seri nomor faktur PM_A & PM_B menjadi PM (otomatis mengikuti status pajak PO).
        DB::table('mst_customer')
            ->whereIn('faktur_series_cd', ['PM_A', 'PM_B'])
            ->update(['faktur_series_cd' => 'PM']);
    }

    public function down(): void
    {
        // Kembalikan berdasarkan default_ppn customer
        DB::table('mst_customer')
            ->where('faktur_layout_cd', 'UMUM')
            ->whereIn('default_ppn', ['PPN_11', 'PPN_12'])
            ->update(['faktur_layout_cd' => 'PPN_UMUM']);

        DB::table('mst_customer')
            ->where('faktur_layout_cd', 'UMUM')
            ->where(function ($q) {
                $q->whereNull('default_ppn')
                  ->orWhereNotIn('default_ppn', ['PPN_11', 'PPN_12']);
            })
            ->update(['faktur_layout_cd' => 'NON_PPN']);

        DB::table('mst_customer')
            ->where('faktur_series_cd', 'PM')
            ->whereIn('default_ppn', ['PPN_11', 'PPN_12'])
            ->update(['faktur_series_cd' => 'PM_A']);

        DB::table('mst_customer')
            ->where('faktur_series_cd', 'PM')
            ->where(function ($q) {
                $q->whereNull('default_ppn')
                  ->orWhereNotIn('default_ppn', ['PPN_11', 'PPN_12']);
            })
            ->update(['faktur_series_cd' => 'PM_B']);
    }
};
