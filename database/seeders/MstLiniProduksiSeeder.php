<?php

namespace Database\Seeders;

use App\Models\MasterData\MstLiniProduksi;
use Illuminate\Database\Seeder;

class MstLiniProduksiSeeder extends Seeder
{
    /**
     * Isi data awal Master Lini Produksi resmi pabrik PT Mirasa Food Industry:
     * IFM (WIP), MANUAL (WIP), dan PACKAGING (FG).
     */
    public function run(): void
    {
        $liniData = [
            [
                'lini_cd'       => 'IFM',
                'lini_nm'       => 'PRODUKSI IFM',
                'kategori_lini' => 'WORK IN PROGRESS (WIP)',
                'tipe_batch'    => 'IFM',
                'keterangan'    => 'Indofood IFM (WIP-FCC Keripik Singkong Netto 6 Kg/Box)',
                'active_st'     => true,
                'deleted_st'    => false,
            ],
            [
                'lini_cd'       => 'MANUAL',
                'lini_nm'       => 'PRODUKSI MANUAL',
                'kategori_lini' => 'WORK IN PROGRESS (WIP)',
                'tipe_batch'    => 'REGULER',
                'keterangan'    => 'Lini Penggorengan Manual (Non-Indofood)',
                'active_st'     => true,
                'deleted_st'    => false,
            ],
            [
                'lini_cd'       => 'PACKAGING',
                'lini_nm'       => 'PACKAGING',
                'kategori_lini' => 'FINISH GOOD (FG)',
                'tipe_batch'    => 'REGULER',
                'keterangan'    => 'Lini pengemasan',
                'active_st'     => true,
                'deleted_st'    => false,
            ],
        ];

        foreach ($liniData as $item) {
            MstLiniProduksi::firstOrCreate(
                ['lini_cd' => $item['lini_cd']],
                $item
            );
        }
    }
}
