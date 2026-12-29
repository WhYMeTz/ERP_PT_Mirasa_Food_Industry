<?php

namespace App\Services\Auth;

use App\Models\Auth\SysRolePermission;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    /**
     * Matriks Hak Akses Berbasis Modul Alur Kerja Pabrik (Domain / Module-Based Matrix)
     */
    public const MODULE_GROUPS = [
        'INBOUND' => [
            'group_key'    => 'INBOUND',
            'group_title'  => '🚚 Pengadaan & Inbound (Bahan Masuk)',
            'group_desc'   => 'Pesanan PO pembelian, pemeriksaan mutu QC HACCP, penerimaan GRN, dan retur vendor.',
            'badge'        => 'INBOUND',
            'badge_color'  => '#d97706',
            'bg_color'     => '#fffbeb',
            'border_color' => '#fde68a',
            'modules'      => [
                'PO' => [
                    'label'   => 'Purchase Order (PO Beli)',
                    'desc'    => 'Pemesanan bahan baku singkong dan bahan penolong ke pemasok.',
                    'actions' => [
                        'view'    => ['key' => 'po_view',    'label' => 'Lihat Data'],
                        'create'  => ['key' => 'po_create',  'label' => 'Buat PO Baru'],
                        'edit'    => ['key' => 'po_edit',    'label' => 'Edit / Koreksi'],
                        'approve' => ['key' => 'po_approve', 'label' => 'Setujui (Approve) PO'],
                        'delete'  => ['key' => 'po_delete',  'label' => 'Hapus / Batal'],
                    ],
                ],
                'QC_MOBILE' => [
                    'label'   => '📱 QC Mobile (Sampling & Lapangan HP)',
                    'desc'    => 'Pemeriksaan sampling kedatangan truk di gerbang, checklist hygiene, dan uji wajan fryer via smartphone/tablet.',
                    'actions' => [
                        'view'   => ['key' => 'qc_mobile_view',   'label' => 'Buka Riwayat Mobile'],
                        'create' => ['key' => 'qc_mobile_create', 'label' => 'Input Uji Baru (+QC 1 / +QC 2)'],
                        'edit'   => ['key' => 'qc_mobile_edit',   'label' => 'Edit / Koreksi di HP'],
                        'delete' => ['key' => 'qc_mobile_delete', 'label' => 'Hapus / Batal di HP'],
                    ],
                ],
                'QC_WEB' => [
                    'label'   => '🖥️ QC Web (Portal HACCP, Dokumen & Cetak Desktop)',
                    'desc'    => 'Monitoring portal web desktop, audit lembar dokumen HACCP resmi A4, Berita Acara, dan audit muatan truk.',
                    'actions' => [
                        'view'   => ['key' => 'qc_web_view',   'label' => 'Buka Riwayat & Dokumen Web'],
                        'edit'   => ['key' => 'qc_web_edit',   'label' => 'Edit Dokumen HACCP di Web'],
                        'delete' => ['key' => 'qc_web_delete', 'label' => 'Batalkan Tiket di Web'],
                    ],
                ],
                'TERIMA' => [
                    'label'   => 'Penerimaan Barang (GRN)',
                    'desc'    => 'Bongkar muat fisik barang, nomor batch kedatangan, dan penimbangan akhir.',
                    'actions' => [
                        'view'   => ['key' => 'terima_view',   'label' => 'Lihat Penerimaan'],
                        'create' => ['key' => 'terima_create', 'label' => 'Catat Penerimaan'],
                        'edit'   => ['key' => 'terima_edit',   'label' => 'Edit / Koreksi'],
                        'delete' => ['key' => 'terima_delete', 'label' => 'Hapus / Batal'],
                    ],
                ],
                'RETUR' => [
                    'label'   => 'Retur Pembelian ke Vendor',
                    'desc'    => 'Pengembalian barang reject atau tidak sesuai spesifikasi kembali ke supplier.',
                    'actions' => [
                        'view'   => ['key' => 'retur_view',   'label' => 'Lihat Retur'],
                        'create' => ['key' => 'retur_create', 'label' => 'Catat Retur Baru'],
                        'edit'   => ['key' => 'retur_edit',   'label' => 'Edit / Koreksi'],
                        'delete' => ['key' => 'retur_delete', 'label' => 'Hapus / Batal'],
                    ],
                ],
            ],
        ],
        'GUDANG' => [
            'group_key'    => 'GUDANG',
            'group_title'  => '📦 Stok Gudang Bahan Baku & Penolong',
            'group_desc'   => 'Saldo fisik singkong, minyak, bumbu & kemasan, mutasi kartu stok, dan koreksi opname.',
            'badge'        => 'GUDANG BAHAN',
            'badge_color'  => '#059669',
            'bg_color'     => '#f0fdf4',
            'border_color' => '#a7f3d0',
            'modules'      => [
                'STOK_BAHAN' => [
                    'label'   => 'Lacak Stok & Kartu Stok Bahan',
                    'desc'    => 'Monitoring saldo fisik real-time, buku mutasi kartu stok ledger, dan rekap aset.',
                    'actions' => [
                        'view' => ['key' => 'stok_view', 'label' => 'Buka / Lihat Stok'],
                    ],
                ],
                'ADJUSTMENT' => [
                    'label'   => 'Adjustment Stok (Koreksi Opname)',
                    'desc'    => 'Penyesuaian selisih fisik stok, susut timbangan, dan opname persediaan bahan.',
                    'actions' => [
                        'view'    => ['key' => 'adjustment_view',    'label' => 'Lihat Koreksi'],
                        'create'  => ['key' => 'adjustment_create',  'label' => 'Input Penyesuaian'],
                        'delete'  => ['key' => 'adjustment_void',    'label' => 'Batalkan / Void'],
                        'approve' => ['key' => 'adjustment_approve', 'label' => 'Setujui Adjustment'],
                    ],
                ],
                'TRANSFER' => [
                    'label'   => 'Transfer Antar-Gudang',
                    'desc'    => 'Mutasi perpindahan stok bahan baku atau barang antar gudang/cabang.',
                    'actions' => [
                        'view'   => ['key' => 'transfer_view',   'label' => 'Lihat Transfer'],
                        'create' => ['key' => 'transfer_create', 'label' => 'Buat Transfer Baru'],
                        'delete' => ['key' => 'transfer_void',   'label' => 'Batalkan / Void'],
                    ],
                ],
            ],
        ],
        'PRODUKSI' => [
            'group_key'    => 'PRODUKSI',
            'group_title'  => '🏭 Operasional Produksi Pabrik',
            'group_desc'   => 'Pengeluaran bahan ke dapur penggorengan, input hasil masak olahan, dan buku HPP.',
            'badge'        => 'PRODUKSI',
            'badge_color'  => '#ea580c',
            'bg_color'     => '#fff7ed',
            'border_color' => '#fed7aa',
            'modules'      => [
                'SPK' => [
                    'label'   => 'Pemakaian Bahan (BPPB / Pengeluaran)',
                    'desc'    => 'Permintaan dan pengeluaran bahan baku / penolong ke lini produksi pabrik.',
                    'actions' => [
                        'view'   => ['key' => 'pemakaian_view',   'label' => 'Lihat SPK'],
                        'create' => ['key' => 'pemakaian_create', 'label' => 'Catat Pengeluaran (Draft)'],
                        'edit'   => ['key' => 'pemakaian_edit',   'label' => 'Edit / Koreksi'],
                        'delete' => ['key' => 'pemakaian_delete', 'label' => 'Hapus Dokumen'],
                        'verify' => ['key' => 'pemakaian_verify', 'label' => 'Verifikasi & Potong Stok'],
                    ],
                ],
                'HASIL_PRODUKSI' => [
                    'label'   => 'Hasil Olahan & Rekapitulasi HPP',
                    'desc'    => 'Pencatatan batch masak/kemas, borongan pekerja, gas LPG, dan evaluasi biaya HPP.',
                    'actions' => [
                        'view'   => ['key' => 'produksi_view',   'label' => 'Lihat Hasil & HPP'],
                        'create' => ['key' => 'produksi_create', 'label' => 'Input Hasil Masak'],
                        'verify' => ['key' => 'produksi_verify', 'label' => 'Verifikasi Gudang WIP'],
                    ],
                ],
                'PACKAGING' => [
                    'label'   => 'Pengemasan Barang Jadi (Packaging)',
                    'desc'    => 'Proses pengemasan WIP menjadi produk jadi (FG), buffer ruang kemas, dan histori packing.',
                    'actions' => [
                        'view'   => ['key' => 'packaging_view',   'label' => 'Lihat Riwayat Kemas'],
                        'create' => ['key' => 'packaging_create', 'label' => 'Input Hasil Kemas'],
                    ],
                ],
            ],
        ],
        'STOK_PRODUKSI' => [
            'group_key'    => 'STOK_PRODUKSI',
            'group_title'  => '🗃️ Stok Hasil Produksi (WIP & FG)',
            'group_desc'   => 'Persediaan keripik olahan setengah jadi (WIP) dan produk jadi siap jual (Finished Goods).',
            'badge'        => 'HASIL PRODUKSI',
            'badge_color'  => '#0891b2',
            'bg_color'     => '#ecfeff',
            'border_color' => '#a5f3fc',
            'modules'      => [
                'STOK_FG' => [
                    'label'   => 'Lacak Stok WIP & Barang Jadi (FG)',
                    'desc'    => 'Saldo fisik olahan keripik matang dan mutasi kartu stok keluar-masuk barang jadi.',
                    'actions' => [
                        'view' => ['key' => 'stok_fg_view', 'label' => 'Buka / Lihat Stok WIP/FG'],
                    ],
                ],
            ],
        ],
        'PENJUALAN' => [
            'group_key'    => 'PENJUALAN',
            'group_title'  => '🛒 Penjualan (Sales Order & Outbound)',
            'group_desc'   => 'Pesanan pembelian produk keripik jadi dari mitra customer, agen toko, dan distributor.',
            'badge'        => 'PENJUALAN',
            'badge_color'  => '#2563eb',
            'bg_color'     => '#eff6ff',
            'border_color' => '#bfdbfe',
            'modules'      => [
                'SO' => [
                    'label'   => 'PO Penjualan (SO Customer)',
                    'desc'    => 'Pencatatan pesanan produk jadi dari customer dan pengiriman barang.',
                    'actions' => [
                        'view'   => ['key' => 'so_view',   'label' => 'Lihat Pesanan'],
                        'create' => ['key' => 'so_create', 'label' => 'Buat SO Baru'],
                        'edit'   => ['key' => 'so_edit',   'label' => 'Edit Pesanan'],
                        'delete' => ['key' => 'so_delete', 'label' => 'Hapus / Batal'],
                    ],
                ],
                'PENGELUARAN' => [
                    'label'   => 'Pengeluaran Barang & Surat Jalan',
                    'desc'    => 'Penerbitan Surat Jalan outbound pengiriman barang jadi ke mitra customer.',
                    'actions' => [
                        'view'   => ['key' => 'pengeluaran_view',   'label' => 'Lihat Surat Jalan'],
                        'create' => ['key' => 'pengeluaran_create', 'label' => 'Buat Surat Jalan'],
                        'delete' => ['key' => 'pengeluaran_void',   'label' => 'Batalkan / Void SJ'],
                    ],
                ],
                'FAKTUR' => [
                    'label'   => 'Faktur Penjualan & Tagihan Piutang',
                    'desc'    => 'Penerbitan faktur komersial (invoice), cetak faktur PDF, dan daftar tagihan customer.',
                    'actions' => [
                        'view' => ['key' => 'faktur_view', 'label' => 'Lihat & Cetak Faktur'],
                    ],
                ],
            ],
        ],
        'KEUANGAN' => [
            'group_key'    => 'KEUANGAN',
            'group_title'  => '💰 Keuangan, Hutang & Kas/Bank',
            'group_desc'   => 'Pengelolaan hutang pembelian supplier, tagihan utilitas gas, pelunasan kas keluar (BKK), dan buku kas bank.',
            'badge'        => 'KEUANGAN',
            'badge_color'  => '#059669',
            'bg_color'     => '#f0fdf4',
            'border_color' => '#a7f3d0',
            'modules'      => [
                'HUTANG' => [
                    'label'   => 'Hutang Usaha & Tagihan Supplier (AP)',
                    'desc'    => 'Pencatatan faktur tagihan pembelian GRN, tagihan gas bulanan, jatuh tempo, dan potongan retur.',
                    'actions' => [
                        'view'   => ['key' => 'hutang_view',   'label' => 'Lihat Tagihan'],
                        'create' => ['key' => 'hutang_create', 'label' => 'Catat Tagihan Baru'],
                        'edit'   => ['key' => 'hutang_edit',   'label' => 'Edit / Koreksi Tagihan'],
                        'delete' => ['key' => 'hutang_delete', 'label' => 'Hapus / Batalkan'],
                    ],
                ],
                'BAYAR_HUTANG' => [
                    'label'   => 'Pelunasan Hutang (Bukti Kas Keluar - BKK)',
                    'desc'    => 'Eksekusi pembayaran tagihan secara tunai/cash, transfer bank, cicilan parsial, atau pelunasan batch.',
                    'actions' => [
                        'view'            => ['key' => 'bayar_hutang_view',            'label' => 'Lihat Daftar & Detail Bayar Hutang'],
                        'create'          => ['key' => 'bayar_hutang_create',          'label' => 'Ajukan Pembayaran Hutang'],
                        'pengajuan_edit'  => ['key' => 'bayar_hutang_pengajuan_edit',  'label' => 'Edit Pengajuan Menunggu Approval'],
                        'pengajuan_batal' => ['key' => 'bayar_hutang_pengajuan_batal', 'label' => 'Batalkan Pengajuan Menunggu Approval'],
                        'delete'          => ['key' => 'bayar_hutang_void',            'label' => 'Batalkan / VOID BKK Pembayaran'],
                    ],
                ],
                'BAYAR_PIUTANG' => [
                    'label'   => 'Pelunasan Piutang Customer (AR)',
                    'desc'    => 'Pencatatan pembayaran faktur penjualan dari mitra customer dan monitoring sisa piutang.',
                    'actions' => [
                        'view'   => ['key' => 'bayar_piutang_view',   'label' => 'Lihat Pelunasan Piutang'],
                        'create' => ['key' => 'bayar_piutang_create', 'label' => 'Input Pelunasan Piutang'],
                        'delete' => ['key' => 'bayar_piutang_void',   'label' => 'Batalkan / Void Pelunasan'],
                    ],
                ],
                'KAS_MASUK' => [
                    'label'   => 'Penerimaan Kas & Bank (Bukti Kas Masuk - BKM)',
                    'desc'    => 'Pencatatan uang masuk dari penjualan limbah, modal owner, pelunasan piutang, dan pendapatan lain.',
                    'actions' => [
                        'view'   => ['key' => 'kas_masuk_view',   'label' => 'Lihat Bukti Kas Masuk'],
                        'create' => ['key' => 'kas_masuk_create', 'label' => 'Input Kas Masuk (BKM)'],
                        'delete' => ['key' => 'kas_masuk_void',   'label' => 'Batalkan / Void BKM'],
                    ],
                ],
                'KAS_BANK' => [
                    'label'   => 'Kas & Rekening Bank (Buku Mutasi)',
                    'desc'    => 'Monitoring saldo kas kecil kantor pabrik, rekening BCA & Mandiri, serta riwayat mutasi arus kas.',
                    'actions' => [
                        'view'   => ['key' => 'kas_bank_view',   'label' => 'Lihat Saldo & Mutasi'],
                        'create' => ['key' => 'kas_bank_manage', 'label' => 'Kelola Akun & Penyesuaian Saldo'],
                    ],
                ],
                'JURNAL_AKUNTANSI' => [
                    'label'   => 'Jurnal Umum & Buku Besar (Akuntansi)',
                    'desc'    => 'Verifikasi pengeluaran kas ke Jurnal Umum, input jurnal manual/penyesuaian, dan akses Buku Besar.',
                    'actions' => [
                        'view'   => ['key' => 'jurnal_view',   'label' => 'Lihat Jurnal Umum & Buku Besar'],
                        'create' => ['key' => 'jurnal_create', 'label' => 'Verifikasi Jurnal BKK, Input Jurnal Manual & Pemetaan'],
                    ],
                ],
                'COA_LAPORAN' => [
                    'label'   => 'Daftar Akun (COA) & Laporan Keuangan Resmi',
                    'desc'    => 'Pengelolaan Bagan Akun (COA), pemetaan jurnal otomatis, serta akses Laba Rugi, Neraca, Arus Kas, dan Trial Balance.',
                    'actions' => [
                        'view'    => ['key' => 'coa_view',              'label' => 'Lihat COA'],
                        'create'  => ['key' => 'coa_manage',            'label' => 'Kelola Akun COA'],
                        'laporan' => ['key' => 'laporan_keuangan_view', 'label' => 'Buka Laporan Keuangan Resmi'],
                    ],
                ],
                'KATEGORI_PENGELUARAN' => [
                    'label'   => 'Kategori Pengeluaran Kas',
                    'desc'    => 'Pengelompokan pos biaya operasional kas keluar harian pabrik.',
                    'actions' => [
                        'view'   => ['key' => 'master_kategori_pengeluaran_view',   'label' => 'Lihat Kategori'],
                        'create' => ['key' => 'master_kategori_pengeluaran_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_kategori_pengeluaran_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_kategori_pengeluaran_delete', 'label' => 'Hapus'],
                    ],
                ],
                'KATEGORI_PENERIMAAN' => [
                    'label'   => 'Kategori Penerimaan Kas',
                    'desc'    => 'Pengelompokan sumber kas masuk non-penjualan dan pendapatan lain.',
                    'actions' => [
                        'view'   => ['key' => 'master_kategori_penerimaan_view',   'label' => 'Lihat Kategori'],
                        'create' => ['key' => 'master_kategori_penerimaan_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_kategori_penerimaan_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_kategori_penerimaan_delete', 'label' => 'Hapus'],
                    ],
                ],
            ],
        ],
        'SDM' => [
            'group_key'    => 'SDM',
            'group_title'  => 'SDM, Absensi & Penggajian (HRIS)',
            'group_desc'   => 'Pengelolaan presensi harian, integrasi mesin fingerprint pabrik, dan perhitungan gaji/payroll.',
            'badge'        => 'SDM / HRIS',
            'badge_color'  => '#475569',
            'bg_color'     => '#f8fafc',
            'border_color' => '#cbd5e1',
            'modules'      => [
                'ABSENSI' => [
                    'label'   => 'Absensi & Presensi Karyawan',
                    'desc'    => 'Monitoring kehadiran harian, shift kerja, izin/lembur, dan rekap absensi.',
                    'actions' => [
                        'view'   => ['key' => 'absensi_view',   'label' => 'Lihat Absensi'],
                        'create' => ['key' => 'absensi_manage', 'label' => 'Kelola / Koreksi Absensi'],
                    ],
                ],
                'FINGERPRINT' => [
                    'label'   => 'Mesin Fingerprint & Sinkronisasi',
                    'desc'    => 'Koneksi perangkat absensi sidik jari dan penarikan log kehadiran otomatis.',
                    'actions' => [
                        'view'   => ['key' => 'fingerprint_view',   'label' => 'Lihat Log Fingerprint'],
                        'create' => ['key' => 'fingerprint_manage', 'label' => 'Kelola & Tarik Data Mesin'],
                    ],
                ],
                'PAYROLL' => [
                    'label'   => 'Penggajian & Slip Gaji (Payroll)',
                    'desc'    => 'Perhitungan upah bulanan/borongan, tunjangan, potongan, dan penerbitan slip gaji.',
                    'actions' => [
                        'view'   => ['key' => 'payroll_view',   'label' => 'Lihat Data Gaji'],
                        'create' => ['key' => 'payroll_manage', 'label' => 'Proses & Kelola Payroll'],
                    ],
                ],
            ],
        ],
        'MASTER' => [
            'group_key'    => 'MASTER',
            'group_title'  => '🗂️ Master Data & Konfigurasi Pabrik',
            'group_desc'   => 'Katalog material barang, formula resep BOM, tarif upah/FOH, relasi mitra, dan fasilitas.',
            'badge'        => 'MASTER DATA',
            'badge_color'  => '#7c3aed',
            'bg_color'     => '#faf5ff',
            'border_color' => '#e9d5ff',
            'modules'      => [
                'BARANG' => [
                    'label'   => 'Katalog Barang & Bahan',
                    'desc'    => 'Master singkong, minyak, bumbu, kemasan, WIP & barang jadi.',
                    'actions' => [
                        'view'   => ['key' => 'master_barang_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_barang_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_barang_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_barang_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'RESEP' => [
                    'label'   => 'Formula Resep (BOM Pabrik)',
                    'desc'    => 'Standar komposisi bahan baku & penolong per batch keripik.',
                    'actions' => [
                        'view'   => ['key' => 'master_resep_view',   'label' => 'Lihat Resep'],
                        'create' => ['key' => 'master_resep_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_resep_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_resep_delete', 'label' => 'Hapus'],
                    ],
                ],
                'TARIF' => [
                    'label'   => 'Standar Tarif Produksi & FOH',
                    'desc'    => 'Tarif upah borongan masak, bumbu racik, gas LPG, dan FOH pabrik.',
                    'actions' => [
                        'view'   => ['key' => 'tarif_produksi_view',   'label' => 'Lihat Tarif'],
                        'create' => ['key' => 'tarif_produksi_manage', 'label' => 'Kelola Tarif'],
                    ],
                ],
                'LINI' => [
                    'label'   => 'Lini Produksi / Lokasi Masak',
                    'desc'    => 'Dapur penggorengan, stasiun perajangan, dan lini pengemasan.',
                    'actions' => [
                        'view'   => ['key' => 'master_lini_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_lini_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_lini_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_lini_delete', 'label' => 'Hapus'],
                    ],
                ],
                'SUPPLIER' => [
                    'label'   => 'Mitra Supplier & Petani',
                    'desc'    => 'Data kontak, alamat, dan klasifikasi supplier pemasok.',
                    'actions' => [
                        'view'   => ['key' => 'master_supplier_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_supplier_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_supplier_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_supplier_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'CUSTOMER' => [
                    'label'   => 'Mitra Customer (Toko / Agen)',
                    'desc'    => 'Data klien pembeli produk keripik dan kontak toko.',
                    'actions' => [
                        'view'   => ['key' => 'master_customer_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_customer_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_customer_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_customer_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'KARYAWAN' => [
                    'label'   => 'Data Karyawan & Operator',
                    'desc'    => 'Profil staf, jabatan, departemen, dan data absensi.',
                    'actions' => [
                        'view'   => ['key' => 'master_karyawan_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_karyawan_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_karyawan_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_karyawan_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'PERUSAHAAN' => [
                    'label'   => 'Master Perusahaan / Cabang',
                    'desc'    => 'Entitas badan usaha PT / CV dalam grup Mirasa.',
                    'actions' => [
                        'view'   => ['key' => 'master_perusahaan_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_perusahaan_create', 'label' => 'Tambah Entitas'],
                        'edit'   => ['key' => 'master_perusahaan_edit',   'label' => 'Edit Data'],
                        'delete' => ['key' => 'master_perusahaan_delete', 'label' => 'Nonaktifkan'],
                        'manage' => ['key' => 'master_perusahaan_manage', 'label' => 'Kelola Penuh'],
                    ],
                ],
                'SATUAN' => [
                    'label'   => 'Satuan Ukur Barang',
                    'desc'    => 'Unit ukuran standar (kg, roll, bal, pack, liter, sak).',
                    'actions' => [
                        'view'   => ['key' => 'master_satuan_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_satuan_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_satuan_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_satuan_delete', 'label' => 'Hapus'],
                    ],
                ],
                'JENIS' => [
                    'label'   => 'Kategori / Jenis Barang',
                    'desc'    => 'Klasifikasi kelompok barang (RAW, WIP, FG, PACK).',
                    'actions' => [
                        'view'   => ['key' => 'master_jenis_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_jenis_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_jenis_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_jenis_delete', 'label' => 'Hapus'],
                    ],
                ],
                'PAJAK' => [
                    'label'   => 'Master Pajak & Tarif',
                    'desc'    => 'Pengaturan tarif PPN penjualan/pembelian serta tarif pemotongan PPh.',
                    'actions' => [
                        'view'   => ['key' => 'master_pajak_view',   'label' => 'Lihat Tarif Pajak'],
                        'create' => ['key' => 'master_pajak_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_pajak_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_pajak_delete', 'label' => 'Hapus'],
                    ],
                ],
                'USERS' => [
                    'label'   => 'Hak Akses & Pengguna Sistem',
                    'desc'    => 'Wewenang akun login, role pengguna, dan matriks hak akses.',
                    'actions' => [
                        'view' => ['key' => 'user_manage', 'label' => 'Kelola Hak Akses'],
                    ],
                ],
            ],
        ],
    ];

    /**
     * Alias backwards compatibility
     */
    public const MODULES = self::MODULE_GROUPS;

    /**
     * Konfigurasi hak akses bawaan (default) saat database pertama kali diinisialisasi
     */
    public const DEFAULT_PERMISSIONS = [
        'DIREKSI' => [
            'po_view',
            'po_create',
            'po_edit',
            'po_delete',
            'po_approve',
            'qc_mobile_view',
            'qc_web_view',
            'terima_view',
            'retur_view',
            'stok_view',
            'adjustment_view',
            'pemakaian_view',
            'produksi_view',
            'stok_fg_view',
            'so_view',
            'hutang_view',
            'bayar_hutang_view',
            'kas_masuk_view',
            'kas_bank_view',
            'jurnal_view',
            'coa_view',
            'laporan_keuangan_view',
            'master_barang_view',
            'master_supplier_view',
            'master_customer_view',
            'master_perusahaan_view',
            'master_satuan_view',
            'master_jenis_view',
        ],
        'MANAJER' => [
            'po_view',
            'po_create',
            'po_edit',
            'po_delete',
            'po_approve',
            'qc_web_view',
            'terima_view',
            'terima_create',
            'terima_edit',
            'retur_view',
            'retur_create',
            'stok_view',
            'adjustment_view',
            'pemakaian_view',
            'produksi_view',
            'stok_fg_view',
            'master_barang_view',
            'master_supplier_view',
            'master_customer_view',
            'master_perusahaan_view',
            'master_satuan_view',
            'master_jenis_view',
        ],
        'ADMIN_GUDANG' => [
            'qc_mobile_view',
            'qc_web_view',
            'terima_view',
            'terima_create',
            'terima_edit',
            'terima_delete',
            'retur_view',
            'retur_create',
            'retur_delete',
            'stok_view',
            'adjustment_view',
            'adjustment_create',
            'pemakaian_view',
            'pemakaian_create',
            'master_barang_view',
            'master_satuan_view',
            'master_jenis_view',
            'master_perusahaan_view',
        ],
        'STAFF_PRODUKSI' => [
            'pemakaian_view',
            'pemakaian_create',
            'pemakaian_edit',
            'pemakaian_verify',
            'produksi_view',
            'produksi_create',
            'stok_fg_view',
            'master_barang_view',
            'master_resep_view',
            'master_lini_view',
        ],
        'PURCHASING' => [
            'po_view',
            'po_create',
            'po_edit',
            'po_delete',
            'qc_web_view',
            'terima_view',
            'retur_view',
            'retur_create',
            'stok_view',
            'master_barang_view',
            'master_supplier_view',
            'master_supplier_create',
            'master_supplier_edit',
            'master_perusahaan_view',
        ],
        'FINANCE' => [
            'po_view',
            'qc_web_view',
            'terima_view',
            'retur_view',
            'stok_view',
            'adjustment_view',
            'pemakaian_view',
            'produksi_view',
            'stok_fg_view',
            'so_view',
            'so_create',
            'so_edit',
            'tarif_produksi_view',
            'tarif_produksi_manage',
            'hutang_view',
            'hutang_create',
            'hutang_edit',
            'hutang_delete',
            'bayar_hutang_view',
            'bayar_hutang_create',
            'bayar_hutang_pengajuan_edit',
            'bayar_hutang_pengajuan_batal',
            'bayar_hutang_void',
            'kas_masuk_view',
            'kas_masuk_create',
            'kas_masuk_void',
            'kas_bank_view',
            'kas_bank_manage',
            'jurnal_view',
            'jurnal_create',
            'coa_view',
            'coa_manage',
            'laporan_keuangan_view',
            'master_barang_view',
            'master_customer_view',
            'master_supplier_view',
            'master_perusahaan_view',
            'master_perusahaan_create',
            'master_perusahaan_edit',
            'master_perusahaan_delete',
            'master_perusahaan_manage',
        ],
        'QC' => [
            'qc_mobile_view',
            'qc_mobile_create',
            'qc_mobile_edit',
            'qc_web_view',
            'qc_web_edit',
            'po_view',
            'terima_view',
            'retur_view',
            'stok_view',
            'master_barang_view',
        ],
    ];

    /**
     * Pastikan tabel hak akses memiliki data awal jika masih kosong,
     * serta menambahkan key baru jika ada fitur/modul baru yang ditambahkan ke sistem.
     */
    public function ensureInitialized(): void
    {
        if (SysRolePermission::count() === 0) {
            $this->seedDefaults();
            return;
        }

        $allKeys = self::getAllPermissionKeys();
        $roles = array_keys(app(RoleService::class)->getNonSuperAdminRoles());
        $existing = SysRolePermission::select('role_cd', 'permission_cd')->get();
        $keyed = [];
        foreach ($existing as $e) {
            $keyed[$e->role_cd . '_' . $e->permission_cd] = true;
        }

        $hasNew = false;
        foreach ($roles as $roleCd) {
            $defaultPerms = self::DEFAULT_PERMISSIONS[$roleCd] ?? [];
            foreach ($allKeys as $key) {
                if (!isset($keyed[$roleCd . '_' . $key])) {
                    $isAllowed = in_array($key, $defaultPerms, true);
                    SysRolePermission::create([
                        'role_cd'       => $roleCd,
                        'permission_cd' => $key,
                        'allowed_st'    => $isAllowed,
                        'updated_by'    => 'SYSTEM_INIT',
                    ]);
                    $hasNew = true;
                }
            }
        }

        if ($hasNew) {
            Cache::forget('mirasa_role_permissions');
        }
    }

    /**
     * Sinkronisasi key baru tanpa menghapus cache (dipanggil saat cache dibangun ulang)
     */
    protected function syncMissingKeysQuietly(): void
    {
        if (SysRolePermission::count() === 0) {
            foreach (self::DEFAULT_PERMISSIONS as $roleCd => $permissions) {
                foreach (self::getAllPermissionKeys() as $key) {
                    SysRolePermission::updateOrCreate(
                        ['role_cd' => $roleCd, 'permission_cd' => $key],
                        ['allowed_st' => in_array($key, $permissions, true), 'updated_by' => 'SYSTEM_INIT']
                    );
                }
            }
            return;
        }

        $allKeys = self::getAllPermissionKeys();
        $roles = array_keys(app(RoleService::class)->getNonSuperAdminRoles());
        $existing = SysRolePermission::select('role_cd', 'permission_cd')->get();
        $keyed = [];
        foreach ($existing as $e) {
            $keyed[$e->role_cd . '_' . $e->permission_cd] = true;
        }

        foreach ($roles as $roleCd) {
            $defaultPerms = self::DEFAULT_PERMISSIONS[$roleCd] ?? [];
            foreach ($allKeys as $key) {
                if (!isset($keyed[$roleCd . '_' . $key])) {
                    SysRolePermission::create([
                        'role_cd'       => $roleCd,
                        'permission_cd' => $key,
                        'allowed_st'    => in_array($key, $defaultPerms, true),
                        'updated_by'    => 'SYSTEM_INIT',
                    ]);
                }
            }
        }
    }

    /**
     * Isi nilai bawaan ke tabel sys_role_permissions
     */
    public function seedDefaults(): void
    {
        DB::transaction(function () {
            foreach (self::DEFAULT_PERMISSIONS as $roleCd => $permissions) {
                foreach (self::getAllPermissionKeys() as $key) {
                    $isAllowed = in_array($key, $permissions, true);
                    SysRolePermission::updateOrCreate(
                        ['role_cd' => $roleCd, 'permission_cd' => $key],
                        ['allowed_st' => $isAllowed, 'updated_by' => 'SYSTEM_INIT']
                    );
                }
            }
        });

        Cache::forget('mirasa_role_permissions');
    }

    /**
     * Ambil seluruh permission key yang tersedia
     */
    public static function getAllPermissionKeys(): array
    {
        $keys = [];
        foreach (self::MODULE_GROUPS as $group) {
            foreach ($group['modules'] as $module) {
                foreach ($module['actions'] as $act) {
                    $keys[] = $act['key'];
                }
            }
        }
        return array_values(array_unique($keys));
    }

    /**
     * Ambil matriks hak akses untuk seluruh role (untuk antarmuka Superadmin)
     */
    public function getPermissionMatrix(): array
    {
        $this->ensureInitialized();

        $roles = app(RoleService::class)->getNonSuperAdminRoles();

        $records = SysRolePermission::all()->groupBy('role_cd');

        $matrix = [];
        foreach ($roles as $roleCd => $roleName) {
            $rolePerms = $records->get($roleCd, collect());
            $matrix[$roleCd] = [
                'name'        => $roleName,
                'permissions' => $rolePerms->pluck('allowed_st', 'permission_cd')->toArray(),
            ];
        }

        return $matrix;
    }

    /**
     * Perbarui izin untuk satu role tertentu
     *
     * @param string $roleCd
     * @param array $allowedKeys Array of permission_cd yang dicentang
     * @param string|null $updatedBy Nama user yang mengubah
     */
    public function updateRolePermissions(string $roleCd, array $allowedKeys, ?string $updatedBy = null): void
    {
        DB::transaction(function () use ($roleCd, $allowedKeys, $updatedBy) {
            $allKeys = self::getAllPermissionKeys();

            foreach ($allKeys as $key) {
                $allowed = in_array($key, $allowedKeys, true);
                SysRolePermission::updateOrCreate(
                    ['role_cd' => $roleCd, 'permission_cd' => $key],
                    [
                        'allowed_st' => $allowed,
                        'updated_by' => $updatedBy ?? 'SUPERADMIN',
                    ]
                );
            }
        });

        $this->clearCache();
    }

    /**
     * Hapus cache hak akses peran
     */
    public function clearCache(): void
    {
        Cache::forget('mirasa_role_permissions');
    }

    /**
     * Cek apakah pengguna saat ini diizinkan melakukan tindakan / membuka menu tertentu
     */
    public function isAllowed(User $user, string $permissionCd): bool
    {
        // Superadmin selalu memiliki otoritas penuh ke semua fungsi
        if ($user->isSuperAdmin()) {
            return true;
        }

        $roleCd = strtoupper((string) $user->role_cd);

        // Ambil daftar izin dari cache untuk performa tinggi
        $permissions = Cache::remember('mirasa_role_permissions', 3600, function () {
            $this->syncMissingKeysQuietly();
            return SysRolePermission::where('allowed_st', true)
                ->get()
                ->groupBy('role_cd')
                ->map(fn ($items) => $items->pluck('permission_cd')->toArray())
                ->toArray();
        });

        if (isset($permissions[$roleCd])) {
            return in_array($permissionCd, $permissions[$roleCd], true);
        }

        // Fallback ke default jika belum tersimpan di DB
        $default = self::DEFAULT_PERMISSIONS[$roleCd] ?? [];
        return in_array($permissionCd, $default, true);
    }

    /**
     * Ambil seluruh izin yang aktif untuk suatu peran (role_cd)
     */
    public function getPermissionsForRole(string $roleCd): array
    {
        $roleCd = strtoupper(trim($roleCd));
        if ($roleCd === 'SUPERADMIN') {
            return self::getAllPermissionKeys();
        }

        $permissions = Cache::remember('mirasa_role_permissions', 3600, function () {
            return SysRolePermission::where('allowed_st', true)
                ->get()
                ->groupBy('role_cd')
                ->map(fn ($items) => $items->pluck('permission_cd')->toArray())
                ->toArray();
        });

        if (isset($permissions[$roleCd])) {
            return $permissions[$roleCd];
        }

        return self::DEFAULT_PERMISSIONS[$roleCd] ?? [];
    }
}
