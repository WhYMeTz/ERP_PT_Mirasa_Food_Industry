<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mst_customer', 'harga_tier_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->string('harga_tier_cd', 30)->default('UMUM')->after('klasifikasi');
            });
        }

        // One-time backfill agar harga jual customer eksisting tetap sama tanpa hardcode ID/nama di kode aplikasi.
        DB::transaction(function () {
            DB::table('mst_customer')
                ->where('klasifikasi', 'IFM')
                ->where(function ($q) {
                    $q->whereRaw("UPPER(COALESCE(wilayah, '')) LIKE '%CIKOKOL%'")
                      ->orWhereRaw("UPPER(COALESCE(customer_nm, '')) LIKE '%CIKOKOL%'");
                })
                ->update(['harga_tier_cd' => 'IFM_CKL']);

            DB::table('mst_customer')
                ->where('klasifikasi', 'IFM')
                ->where('harga_tier_cd', 'UMUM')
                ->update(['harga_tier_cd' => 'IFM_SMG']);

            DB::table('mst_customer')
                ->whereRaw("UPPER(COALESCE(customer_nm, '')) LIKE '%MIDI%'")
                ->update(['harga_tier_cd' => 'ALFAMIDI']);

            DB::table('mst_customer')
                ->whereIn('klasifikasi', ['IDM', 'MIDI_ALFA', 'IDM_ALFA'])
                ->where('harga_tier_cd', 'UMUM')
                ->update(['harga_tier_cd' => 'IDM_ALFA']);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('mst_customer', 'harga_tier_cd')) {
            Schema::table('mst_customer', function (Blueprint $table) {
                $table->dropColumn('harga_tier_cd');
            });
        }
    }
};
