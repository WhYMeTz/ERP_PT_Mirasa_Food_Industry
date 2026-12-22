<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            if (Schema::hasColumn('dat_produksi_dtl', 'grade_cd')) {
                DB::table('dat_produksi_dtl')
                    ->whereRaw("UPPER(TRIM(grade_cd)) IN ('KW1', 'KW 1')")
                    ->update(['grade_cd' => 'RILIS']);
            }

            if (Schema::hasColumn('dat_stok_ledger', 'grade_cd')) {
                DB::table('dat_stok_ledger')
                    ->whereRaw("UPPER(TRIM(grade_cd)) IN ('KW1', 'KW 1')")
                    ->update(['grade_cd' => 'RILIS']);
            }

            if (Schema::hasColumn('dat_stok_batch', 'grade_cd')) {
                $kw1Rows = DB::table('dat_stok_batch')
                    ->whereRaw("UPPER(TRIM(grade_cd)) IN ('KW1', 'KW 1')")
                    ->get();

                foreach ($kw1Rows as $row) {
                    if ($row->deleted_st) {
                        DB::table('dat_stok_batch')
                            ->where('stok_id', $row->stok_id)
                            ->update(['grade_cd' => 'RILIS']);
                        continue;
                    }

                    $existingRilis = DB::table('dat_stok_batch')
                        ->where('gudang_id', $row->gudang_id)
                        ->where('barang_id', $row->barang_id)
                        ->where('batch_no', $row->batch_no)
                        ->where('grade_cd', 'RILIS')
                        ->where('deleted_st', false)
                        ->where('stok_id', '!=', $row->stok_id)
                        ->lockForUpdate()
                        ->first();

                    if ($existingRilis) {
                        DB::table('dat_stok_batch')
                            ->where('stok_id', $existingRilis->stok_id)
                            ->update([
                                'qty_awal' => DB::raw('qty_awal + ' . (float) $row->qty_awal),
                                'sisa_qty' => DB::raw('sisa_qty + ' . (float) $row->sisa_qty),
                            ]);

                        DB::table('dat_stok_batch')
                            ->where('stok_id', $row->stok_id)
                            ->update([
                                'grade_cd'   => 'RILIS',
                                'qty_awal'   => 0,
                                'sisa_qty'   => 0,
                                'active_st'  => false,
                                'deleted_st' => true,
                                'deleted_at' => now(),
                                'deleted_by' => 'SYSTEM',
                            ]);
                    } else {
                        DB::table('dat_stok_batch')
                            ->where('stok_id', $row->stok_id)
                            ->update(['grade_cd' => 'RILIS']);
                    }
                }
            }

            foreach (['dat_pakai_dtl', 'dat_transfer_dtl', 'dat_adjustment_dtl', 'mst_barang'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'grade_cd')) {
                    DB::table($table)
                        ->whereRaw("UPPER(TRIM(grade_cd)) IN ('KW1', 'KW 1')")
                        ->update(['grade_cd' => 'RILIS']);
                }
            }
        });
    }

    public function down(): void
    {
        // Normalisasi data legacy satu arah dari KW1 ke RILIS; tidak dikembalikan ke KW1.
    }
};
