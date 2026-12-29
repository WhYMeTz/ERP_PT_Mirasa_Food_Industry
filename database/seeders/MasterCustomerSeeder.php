<?php

namespace Database\Seeders;

use App\Models\MasterData\MstCustomer;
use Illuminate\Database\Seeder;

class MasterCustomerSeeder extends Seeder
{
    /**
     * Isi data awal Master Customer:
     * 1. PT. Indofood Fortuna Makmur — Semarang (CUST-0001) & Cikokol Tangerang (CUST-0002) sebagai contoh konfigurasi B2B & Ber-PPN.
     * 2. Pelanggan Umum (CUST-UMUM) untuk transaksi Penjualan Langsung & Bahan Penolong.
     */
    public function run(): void
    {
        $customers = [
            [
                'customer_cd'           => 'CUST-0001',
                'customer_nm'           => 'PT. INDOFOOD FORTUNA MAKMUR',
                'klasifikasi'           => 'IFM',
                'wilayah'               => 'SEMARANG',
                'kode_pelanggan'        => 'IFM01.012007',
                'top_txt'               => '7 Hari',
                'default_ppn'           => 'PPN_11',
                'harga_tier_cd'         => 'IFM_SMG',
                'faktur_layout_cd'      => 'IFM',
                'surat_jalan_layout_cd' => 'IFM',
                'faktur_series_cd'      => 'MFI',
                'kontak_no'             => '024-8664119',
                'fax_no'                => '0248662648',
                'alamat_txt'            => "Jl. Tambak Aji IV No.10 Kec. Ngaliyan\nSEMARANG",
                'active_st'             => true,
                'deleted_st'            => false,
            ],
            [
                'customer_cd'           => 'CUST-0002',
                'customer_nm'           => 'PT. INDOFOOD FORTUNA MAKMUR',
                'klasifikasi'           => 'IFM',
                'wilayah'               => 'CIKOKOL - TANGERANG',
                'kode_pelanggan'        => 'IFM01.012007',
                'top_txt'               => '7 Hari',
                'default_ppn'           => 'PPN_11',
                'harga_tier_cd'         => 'IFM_CKL',
                'faktur_layout_cd'      => 'IFM',
                'surat_jalan_layout_cd' => 'IFM',
                'faktur_series_cd'      => 'MFI_CKL',
                'kontak_no'             => null,
                'fax_no'                => null,
                'alamat_txt'            => 'JL. WISMA DAMATEX, CIKOKOL, TANGERANG',
                'active_st'             => true,
                'deleted_st'            => false,
            ],
            [
                'customer_cd'           => 'CUST-UMUM',
                'customer_nm'           => 'PELANGGAN UMUM',
                'klasifikasi'           => 'UMUM',
                'wilayah'               => null,
                'kode_pelanggan'        => null,
                'top_txt'               => 'LANGSUNG',
                'default_ppn'           => 'NON_PPN',
                'harga_tier_cd'         => 'UMUM',
                'faktur_layout_cd'      => 'UMUM',
                'surat_jalan_layout_cd' => 'UMUM',
                'faktur_series_cd'      => 'PM',
                'kontak_no'             => '-',
                'fax_no'                => null,
                'alamat_txt'            => 'Transaksi Penjualan Langsung Pabrik',
                'active_st'             => true,
                'deleted_st'            => false,
            ],
        ];

        foreach ($customers as $customer) {
            MstCustomer::firstOrCreate(
                ['customer_cd' => $customer['customer_cd']],
                $customer
            );
        }
    }
}
