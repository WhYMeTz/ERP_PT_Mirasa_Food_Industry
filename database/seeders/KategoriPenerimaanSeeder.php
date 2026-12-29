<?php

namespace Database\Seeders;

use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKategoriPenerimaan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriPenerimaanSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan kode COA memprioritaskan struktur COA 2026 (UpdateCoaBaruSeeder) dengan fallback kode lama.
        $categories = [
            [
                'kode_kategori' => 'PENJUALAN_LIMBAH',
                'nama_kategori' => 'Penjualan Limbah Pabrik',
                'coa_codes'     => ['6114', '4200'],
                'keterangan'    => 'Penjualan minyak jelantah, kulit singkong, ampas, dan hasil samping produksi pabrik',
            ],
            [
                'kode_kategori' => 'SETORAN_MODAL',
                'nama_kategori' => 'Setoran Modal Owner',
                'coa_codes'     => ['3100'],
                'keterangan'    => 'Tambahan setoran modal kerja operasional dari pemilik perusahaan',
            ],
            [
                'kode_kategori' => 'PENDAPATAN_LAIN',
                'nama_kategori' => 'Penerimaan Lain-lain',
                'coa_codes'     => ['6114', '4200'],
                'keterangan'    => 'Bunga simpanan bank, pengembalian biaya operasional, dan pendapatan non-usaha lainnya',
            ],
        ];

        DB::transaction(function () use ($categories) {
            foreach ($categories as $cat) {
                $coaId = null;
                foreach ($cat['coa_codes'] as $code) {
                    $coa = MstCoa::where('deleted_st', false)
                        ->where('kode_akun', $code)
                        ->first();
                    if ($coa) {
                        $coaId = $coa->coa_id;
                        break;
                    }
                }

                MstKategoriPenerimaan::updateOrCreate(
                    ['kode_kategori' => $cat['kode_kategori']],
                    [
                        'nama_kategori'  => $cat['nama_kategori'],
                        'coa_id_default' => $coaId,
                        'keterangan'     => $cat['keterangan'],
                        'active_st'      => true,
                        'deleted_st'     => false,
                        'version_no'     => 1,
                        'created_by'     => 'SEEDER',
                        'updated_by'     => 'SEEDER',
                    ]
                );
            }
        });
    }
}
