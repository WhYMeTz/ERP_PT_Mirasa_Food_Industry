<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstJenisBarang;
use App\Models\MasterData\MstSatuan;
use Illuminate\Support\Facades\DB;

class MasterKartonSirkularSeeder extends Seeder
{
    /**
     * Run the database seeds untuk Master Data Kemasan Karton Sirkular (PT Mirasa Food Industry).
     */
    public function run(): void
    {
        // 1. Ambil ID Jenis Barang Kemasan / Bahan Penolong
        $jenisId = MstJenisBarang::where('jenis_barang_cd', 'BP')->value('jenis_barang_id') 
            ?? MstJenisBarang::where('jenis_barang_cd', 'PACK')->value('jenis_barang_id') 
            ?? 3;

        // 2. Ambil ID Satuan Lembar / PCS
        $satuanId = MstSatuan::where('satuan_cd', 'LEMBAR')->value('satuan_id') 
            ?? MstSatuan::where('satuan_cd', 'PCS')->value('satuan_id') 
            ?? 14;

        DB::transaction(function () use ($jenisId, $satuanId) {
            // A. Update nama Karton Baru IFM (ID 29 jika ada) agar spesifik
            $kartonBaru = MstBarang::where('barang_cd', 'KIF00G-BP1')->first();
            if ($kartonBaru) {
                $kartonBaru->update([
                    'barang_nm'          => 'KARTON POLOS IFM (BARU)',
                    'sirkular_role'      => 'KARTON_BARU',
                    'harga_beli_standar' => 8741.00,
                    'active_st'          => true,
                    'deleted_st'         => false,
                ]);
            } else {
                MstBarang::create([
                    'barang_cd'          => 'KIF00G-BP1',
                    'barang_nm'          => 'KARTON POLOS IFM (BARU)',
                    'jenis_barang_id'    => $jenisId,
                    'satuan_dasar_id'    => $satuanId,
                    'sirkular_role'      => 'KARTON_BARU',
                    'harga_beli_standar' => 8741.00,
                    'batas_minimum_qty'  => 100,
                    'konversi_qty'       => 1.0,
                    'active_st'          => true,
                    'deleted_st'         => false,
                    'created_by'         => '1',
                ]);
            }

            // B. Daftarkan Karton Bekas IFM (gabungan puteran & retur layak pakai - Rp 0)
            MstBarang::updateOrCreate(
                ['barang_cd' => 'KIF00G-BKS'],
                [
                    'barang_nm'          => 'KARTON POLOS IFM (BEKAS)',
                    'jenis_barang_id'    => $jenisId,
                    'satuan_dasar_id'    => $satuanId,
                    'sirkular_role'      => 'KARTON_BEKAS',
                    'harga_beli_standar' => 0.00, // Beban lunas saat karton baru, bekas/puteran Rp 0
                    'batas_minimum_qty'  => 50,
                    'konversi_qty'       => 1.0,
                    'active_st'          => true,
                    'deleted_st'         => false,
                    'created_by'         => '1',
                ]
            );

            // C. Daftarkan Karton Reject / Rusak (Khusus Alokasi Produksi Manual)
            MstBarang::updateOrCreate(
                ['barang_cd' => 'KMS-KTN-REJ'],
                [
                    'barang_nm'          => 'KARTON REJECT / RUSAK (MANUAL)',
                    'jenis_barang_id'    => $jenisId,
                    'satuan_dasar_id'    => $satuanId,
                    'sirkular_role'      => 'KARTON_RUSAK',
                    'harga_beli_standar' => 0.00, // Rp 0 (Tidak masuk hitungan HPP Manual)
                    'batas_minimum_qty'  => 0,
                    'konversi_qty'       => 1.0,
                    'active_st'          => true,
                    'deleted_st'         => false,
                    'created_by'         => '1',
                ]
            );

            // D. Konsolidasi otomatis & idempoten: jika KIF00G-BMG masih aktif, pindahkan ke KIF00G-BKS
            $kartonBekas = MstBarang::where('barang_cd', 'KIF00G-BKS')->first();
            $kartonBmg = MstBarang::where('barang_cd', 'KIF00G-BMG')
                ->where('deleted_st', false)
                ->first();

            if ($kartonBekas && $kartonBmg && (int) $kartonBmg->barang_id !== (int) $kartonBekas->barang_id) {
                $oldId = (int) $kartonBmg->barang_id;
                $newId = (int) $kartonBekas->barang_id;

                foreach (['dat_stok_batch', 'dat_stok_ledger', 'dat_pakai_dtl', 'dat_terima_dtl', 'dat_packaging_dtl', 'dat_so_dtl'] as $tbl) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($tbl) && \Illuminate\Support\Facades\Schema::hasColumn($tbl, 'barang_id')) {
                        DB::table($tbl)->where('barang_id', $oldId)->update(['barang_id' => $newId]);
                    }
                }

                $kartonBmg->update([
                    'active_st'  => false,
                    'deleted_st' => true,
                    'updated_by' => '1',
                ]);
            }
        });
    }
}

