<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_packaging_hdr') || !Schema::hasTable('mst_barang')) {
            return;
        }

        DB::transaction(function () {
            $packIds = DB::table('dat_packaging_hdr as h')
                ->join('mst_barang as b', 'b.barang_id', '=', 'h.barang_jadi_id')
                ->where('h.isi_per_karton_pcs', 20)
                ->where('b.konversi_qty', '<=', 1)
                ->pluck('h.pack_id');

            if ($packIds->isNotEmpty()) {
                DB::table('dat_packaging_hdr')
                    ->whereIn('pack_id', $packIds)
                    ->update([
                        'isi_per_karton_pcs' => 0,
                        'hasil_pcs_qty'      => 0,
                        'hpp_per_pcs'        => 0,
                    ]);
            }
        });
    }

    public function down(): void
    {
        // Pembersihan data hardcode isi_per_karton_pcs = 20 satu arah; tidak dikembalikan.
    }
};
