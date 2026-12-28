<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perbaiki mapping COA PPh 22 pada mst_pajak yang masih menunjuk ke 2106 (Uang Muka Penjualan)
     * agar diarahkan ke 2107 (Hutang PPH 22).
     */
    public function up(): void
    {
        if (!Schema::hasTable('mst_pajak') || !Schema::hasTable('mst_coa')) {
            return;
        }

        $coa2106Id = DB::table('mst_coa')->where('kode_akun', '2106')->value('coa_id');
        $coa2107Id = DB::table('mst_coa')->where('kode_akun', '2107')->value('coa_id');

        if (!$coa2106Id || !$coa2107Id) {
            return;
        }

        $pph22Records = DB::table('mst_pajak')
            ->where(function ($q) {
                $q->whereRaw("UPPER(COALESCE(pajak_cd, '')) LIKE ?", ['%PPH%22%'])
                  ->orWhereRaw("UPPER(COALESCE(pajak_nm, '')) LIKE ?", ['%PPH%22%']);
            })
            ->where(function ($q) use ($coa2106Id) {
                $q->where('coa_id', $coa2106Id)
                  ->orWhere('coa_pembelian_id', $coa2106Id);
            })
            ->get();

        foreach ($pph22Records as $record) {
            $updateData = [];
            if ((int) ($record->coa_id ?? 0) === (int) $coa2106Id) {
                $updateData['coa_id'] = $coa2107Id;
            }
            if ((int) ($record->coa_pembelian_id ?? 0) === (int) $coa2106Id) {
                $updateData['coa_pembelian_id'] = $coa2107Id;
            }
            if (Schema::hasColumn('mst_pajak', 'updated_at')) {
                $updateData['updated_at'] = now();
            }

            if (!empty($updateData)) {
                DB::table('mst_pajak')
                    ->where('pajak_id', $record->pajak_id)
                    ->update($updateData);
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan mapping ke akun 2106 karena 2106 adalah Uang Muka Penjualan (keliru).
    }
};
