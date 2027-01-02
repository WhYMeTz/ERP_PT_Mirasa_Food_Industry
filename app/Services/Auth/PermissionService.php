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
        'PEMBELIAN' => [
            'group_key'    => 'PEMBELIAN',
            'group_title'  => 'Pembelian',
            'group_desc'   => 'Purchase Order (PO Beli), Retur Pembelian Bahan, dan Faktur Pembelian (AP).',
            'badge'        => 'PEMBELIAN',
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
                'RETUR' => [
                    'label'   => 'Retur Pembelian Bahan',
                    'desc'    => 'Pengembalian barang reject atau tidak sesuai spesifikasi kembali ke supplier.',
                    'actions' => [
                        'view'   => ['key' => 'retur_view',   'label' => 'Lihat Retur'],
                        'create' => ['key' => 'retur_create', 'label' => 'Catat Retur Baru'],
                        'edit'   => ['key' => 'retur_edit',   'label' => 'Edit / Koreksi'],
                        'delete' => ['key' => 'retur_delete', 'label' => 'Hapus / Batal'],
                    ],
                ],
                'HUTANG' => [
                    'label'   => 'Faktur Pembelian',
                    'desc'    => 'Pencatatan faktur tagihan pembelian GRN, tagihan gas bulanan, jatuh tempo, dan potongan retur.',
                    'actions' => [
                        'view'   => ['key' => 'hutang_view',   'label' => 'Lihat Tagihan'],
                        'create' => ['key' => 'hutang_create', 'label' => 'Catat Tagihan Baru'],
                        'edit'   => ['key' => 'hutang_edit',   'label' => 'Edit / Koreksi Tagihan'],
                        'delete' => ['key' => 'hutang_delete', 'label' => 'Hapus / Batalkan'],
                    ],
                ],
            ],
        ],
        'PENERIMAAN_QC' => [
            'group_key'    => 'PENERIMAAN_QC',
            'group_title'  => 'Penerimaan & QC',
            'group_desc'   => 'QC Inbound & Laborat, Penerimaan Barang (GRN), Terima Karton Balikan, dan QC Lapangan (Mobile).',
            'badge'        => 'PENERIMAAN & QC',
            'badge_color'  => '#0284c7',
            'bg_color'     => '#f0f9ff',
            'border_color' => '#bae6fd',
            'modules'      => [
                'QC_WEB' => [
                    'label'   => 'QC Inbound & Laborat',
                    'desc'    => 'Monitoring portal web desktop, audit lembar dokumen HACCP resmi A4, Berita Acara, dan audit muatan truk.',
                    'actions' => [
                        'view'   => ['key' => 'qc_web_view',   'label' => 'Buka Riwayat & Dokumen Web'],
                        'edit'   => ['key' => 'qc_web_edit',   'label' => 'Edit Dokumen HACCP di Web'],
                        'delete' => ['key' => 'qc_web_delete', 'label' => 'Batalkan Tiket di Web'],
                    ],
                ],
                'TERIMA' => [
                    'label'   => 'Penerimaan Barang (GRN)',
                    'desc'    => 'Bongkar muat fisik barang, Terima Karton Balikan, Checker Karton, dan penimbangan akhir.',
                    'actions' => [
                        'view'   => ['key' => 'terima_view',   'label' => 'Lihat Penerimaan'],
                        'create' => ['key' => 'terima_create', 'label' => 'Catat Penerimaan'],
                        'edit'   => ['key' => 'terima_edit',   'label' => 'Edit / Koreksi'],
                        'delete' => ['key' => 'terima_delete', 'label' => 'Hapus / Batal'],
                    ],
                ],
                'QC_MOBILE' => [
                    'label'   => 'QC Lapangan (Mobile)',
                    'desc'    => 'Pemeriksaan sampling kedatangan truk di gerbang, checklist hygiene, dan uji wajan via HP/tablet.',
                    'actions' => [
                        'view'   => ['key' => 'qc_mobile_view',   'label' => 'Buka Riwayat Mobile'],
                        'create' => ['key' => 'qc_mobile_create', 'label' => 'Input Uji Baru (+QC 1 / +QC 2)'],
                        'edit'   => ['key' => 'qc_mobile_edit',   'label' => 'Edit / Koreksi di HP'],
                        'delete' => ['key' => 'qc_mobile_delete', 'label' => 'Hapus / Batal di HP'],
                    ],
                ],
            ],
        ],
        'GUDANG' => [
            'group_key'    => 'GUDANG',
            'group_title'  => 'Gudang & Stok',
            'group_desc'   => 'Stok Bahan Baku & Penolong, Stock Opname Fisik, Transfer Antar-Gudang, dan Stok WIP & Barang Jadi.',
            'badge'        => 'GUDANG & STOK',
            'badge_color'  => '#059669',
            'bg_color'     => '#f0fdf4',
            'border_color' => '#a7f3d0',
            'modules'      => [
                'STOK_BAHAN' => [
                    'label'   => 'Stok Bahan Baku & Penolong',
                    'desc'    => 'Mencakup Kartu Stok Bahan dan Rekap Saldo & Nilai persediaan secara real-time.',
                    'actions' => [
                        'view'        => ['key' => 'stok_view',        'label' => 'Buka / Lihat Stok'],
                        'lihat_harga' => ['key' => 'stok_lihat_harga', 'label' => 'Lihat Harga Satuan di Modul Stok'],
                        'lihat_nilai' => ['key' => 'stok_lihat_nilai', 'label' => 'Lihat Total Nilai Persediaan di Modul Stok'],
                    ],
                ],
                'ADJUSTMENT' => [
                    'label'   => 'Stock Opname Fisik',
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
                'STOK_FG' => [
                    'label'   => 'Stok WIP & Barang Jadi',
                    'desc'    => 'Mencakup Kartu Stok WIP & FG serta saldo fisik olahan keripik matang siap kemas/jual.',
                    'actions' => [
                        'view' => ['key' => 'stok_fg_view', 'label' => 'Buka / Lihat Stok WIP/FG'],
                    ],
                ],
            ],
        ],
        'PRODUKSI' => [
            'group_key'    => 'PRODUKSI',
            'group_title'  => 'Produksi',
            'group_desc'   => 'Pemakaian Bahan (SPK), Hasil Olahan Masak (WIP), Pengemasan, Sortir Ulang, HPP, CNG, dan Form HP.',
            'badge'        => 'PRODUKSI',
            'badge_color'  => '#ea580c',
            'bg_color'     => '#fff7ed',
            'border_color' => '#fed7aa',
            'modules'      => [
                'SPK' => [
                    'label'   => 'Pemakaian Bahan (SPK)',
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
                    'label'   => 'Hasil Olahan Masak (WIP)',
                    'desc'    => 'Pencatatan dan verifikasi hasil olahan masak keripik setengah jadi (WIP).',
                    'actions' => [
                        'view'   => ['key' => 'produksi_view',   'label' => 'Lihat Hasil Masak'],
                        'create' => ['key' => 'produksi_create', 'label' => 'Input Hasil Masak'],
                        'verify' => ['key' => 'produksi_verify', 'label' => 'Verifikasi Gudang WIP'],
                    ],
                ],
                'PACKAGING' => [
                    'label'   => 'Pengemasan Barang Jadi',
                    'desc'    => 'Riwayat pengemasan barang jadi (FG), buffer ruang kemas, dan verifikasi Gudang FG.',
                    'actions' => [
                        'view'   => ['key' => 'packaging_view',   'label' => 'Lihat Riwayat Kemas'],
                        'create' => ['key' => 'packaging_create', 'label' => 'Input Hasil Kemas'],
                        'verify' => ['key' => 'packaging_verify', 'label' => 'Verifikasi Gudang FG'],
                    ],
                ],
                'REWORK' => [
                    'label'   => 'Sortir Ulang (Rework)',
                    'desc'    => 'Pembongkaran dan sortir ulang batch barang retur atau hold QC.',
                    'actions' => [
                        'view'   => ['key' => 'rework_view',   'label' => 'Lihat Riwayat Sortir'],
                        'create' => ['key' => 'rework_create', 'label' => 'Input Sortir Ulang'],
                    ],
                ],
                'REKAP_HPP' => [
                    'label'   => 'Buku Rekapitulasi HPP',
                    'desc'    => 'Evaluasi biaya produksi, rendemen, HPP per kg/karton, dan cetak buku HPP.',
                    'actions' => [
                        'view' => ['key' => 'rekap_hpp_view', 'label' => 'Lihat & Cetak Buku HPP'],
                    ],
                ],
                'CNG_MONITORING' => [
                    'label'   => 'Monitoring Gas CNG',
                    'desc'    => 'Pemantauan pemakaian gas CNG harian, adjust utilitas, dan rekonsiliasi tagihan gas.',
                    'actions' => [
                        'view'   => ['key' => 'cng_monitoring_view',   'label' => 'Lihat Monitoring CNG'],
                        'create' => ['key' => 'cng_monitoring_manage', 'label' => 'Input / Adjust Gas CNG'],
                    ],
                ],
                'PRODUKSI_MOBILE' => [
                    'label'   => 'Form Hasil Produksi (HP)',
                    'desc'    => 'Akses form mobile lapangan untuk input hasil masak produksi harian via HP/tablet.',
                    'actions' => [
                        'view' => ['key' => 'produksi_mobile_view', 'label' => 'Buka Form Hasil Produksi HP'],
                    ],
                ],
                'PACKAGING_MOBILE' => [
                    'label'   => 'Form Packaging (HP)',
                    'desc'    => 'Akses form mobile lapangan untuk input hasil pengemasan harian via HP/tablet.',
                    'actions' => [
                        'view' => ['key' => 'packaging_mobile_view', 'label' => 'Buka Form Packaging HP'],
                    ],
                ],
            ],
        ],
        'PENJUALAN' => [
            'group_key'    => 'PENJUALAN',
            'group_title'  => 'Penjualan',
            'group_desc'   => 'PO Penjualan (SO), Penjualan Langsung, Penjualan Bumbu & BP, Surat Jalan, Faktur, dan Retur Penjualan.',
            'badge'        => 'PENJUALAN',
            'badge_color'  => '#2563eb',
            'bg_color'     => '#eff6ff',
            'border_color' => '#bfdbfe',
            'modules'      => [
                'SO' => [
                    'label'   => 'PO Penjualan (SO)',
                    'desc'    => 'Pencatatan pesanan produk jadi (SO) dari mitra customer dan rekapitulasi penjualan.',
                    'actions' => [
                        'view'   => ['key' => 'so_view',   'label' => 'Lihat Pesanan'],
                        'create' => ['key' => 'so_create', 'label' => 'Buat SO Baru'],
                        'edit'   => ['key' => 'so_edit',   'label' => 'Edit Pesanan'],
                        'delete' => ['key' => 'so_delete', 'label' => 'Hapus / Batal'],
                    ],
                ],
                'PENJUALAN_LANGSUNG' => [
                    'label'   => 'Penjualan Langsung',
                    'desc'    => 'Transaksi penjualan tunai/langsung produk jadi di pabrik tanpa melalui PO/SO.',
                    'actions' => [
                        'view'   => ['key' => 'direct_sales_view',   'label' => 'Lihat Penjualan Langsung'],
                        'create' => ['key' => 'direct_sales_create', 'label' => 'Input Penjualan Langsung'],
                        'delete' => ['key' => 'direct_sales_delete', 'label' => 'Batalkan / Void'],
                    ],
                ],
                'PENJUALAN_BP' => [
                    'label'   => 'Penjualan Bumbu & BP',
                    'desc'    => 'Transaksi penjualan bahan penolong, bumbu, dan kemasan (non-core sales).',
                    'actions' => [
                        'view'   => ['key' => 'penjualan_bp_view',   'label' => 'Lihat Penjualan Bumbu & BP'],
                        'create' => ['key' => 'penjualan_bp_create', 'label' => 'Input Penjualan Bumbu & BP'],
                        'delete' => ['key' => 'penjualan_bp_delete', 'label' => 'Batalkan / Void'],
                    ],
                ],
                'PENGELUARAN' => [
                    'label'   => 'Pengeluaran Barang (SJ)',
                    'desc'    => 'Penerbitan Surat Jalan outbound pengiriman barang jadi ke mitra customer.',
                    'actions' => [
                        'view'   => ['key' => 'pengeluaran_view',   'label' => 'Lihat Surat Jalan'],
                        'create' => ['key' => 'pengeluaran_create', 'label' => 'Buat Surat Jalan'],
                        'delete' => ['key' => 'pengeluaran_void',   'label' => 'Batalkan / Void SJ'],
                    ],
                ],
                'FAKTUR' => [
                    'label'   => 'Faktur Penjualan & Piutang',
                    'desc'    => 'Penerbitan faktur komersial (invoice), cetak faktur PDF, dan daftar tagihan customer.',
                    'actions' => [
                        'view' => ['key' => 'faktur_view', 'label' => 'Lihat & Cetak Faktur'],
                    ],
                ],
                'RETUR_PENJUALAN' => [
                    'label'   => 'Retur Penjualan',
                    'desc'    => 'Pencatatan pengembalian barang jadi dari customer dan penerimaan stok retur.',
                    'actions' => [
                        'view'   => ['key' => 'retur_penjualan_view',   'label' => 'Lihat Retur Penjualan'],
                        'create' => ['key' => 'retur_penjualan_create', 'label' => 'Input Retur Penjualan'],
                        'delete' => ['key' => 'retur_penjualan_delete', 'label' => 'Batalkan / Void Retur'],
                    ],
                ],
            ],
        ],
        'KEUANGAN' => [
            'group_key'    => 'KEUANGAN',
            'group_title'  => 'Keuangan (Kasir)',
            'group_desc'   => 'Saldo & Mutasi Kas/Bank, Kas Masuk (BKM), Terima Pembayaran Customer, dan Bayar Hutang / Kas Keluar.',
            'badge'        => 'KEUANGAN (KASIR)',
            'badge_color'  => '#059669',
            'bg_color'     => '#f0fdf4',
            'border_color' => '#a7f3d0',
            'modules'      => [
                'KAS_BANK' => [
                    'label'   => 'Saldo & Mutasi Kas/Bank',
                    'desc'    => 'Monitoring saldo kas kecil kantor pabrik, rekening bank, serta riwayat mutasi arus kas.',
                    'actions' => [
                        'view'   => ['key' => 'kas_bank_view',   'label' => 'Lihat Saldo & Mutasi'],
                        'create' => ['key' => 'kas_bank_manage', 'label' => 'Kelola Akun & Penyesuaian Saldo'],
                    ],
                ],
                'KAS_MASUK' => [
                    'label'   => 'Kas Masuk (BKM)',
                    'desc'    => 'Pencatatan uang masuk dari penjualan limbah, modal owner, dan pendapatan lain.',
                    'actions' => [
                        'view'   => ['key' => 'kas_masuk_view',   'label' => 'Lihat Bukti Kas Masuk'],
                        'create' => ['key' => 'kas_masuk_create', 'label' => 'Input Kas Masuk (BKM)'],
                        'delete' => ['key' => 'kas_masuk_void',   'label' => 'Batalkan / Void BKM'],
                    ],
                ],
                'BAYAR_PIUTANG' => [
                    'label'   => 'Terima Pembayaran Customer',
                    'desc'    => 'Pencatatan pelunasan faktur penjualan dari mitra customer dan monitoring sisa piutang.',
                    'actions' => [
                        'view'   => ['key' => 'bayar_piutang_view',   'label' => 'Lihat Pelunasan Piutang'],
                        'create' => ['key' => 'bayar_piutang_create', 'label' => 'Input Pelunasan Piutang'],
                        'delete' => ['key' => 'bayar_piutang_void',   'label' => 'Batalkan / Void Pelunasan'],
                    ],
                ],
                'BAYAR_HUTANG' => [
                    'label'   => 'Bayar Hutang Supplier',
                    'desc'    => 'Pengajuan dan pencatatan pembayaran hutang tagihan supplier (BKK).',
                    'actions' => [
                        'view'            => ['key' => 'bayar_hutang_view',            'label' => 'Lihat Bukti Bayar'],
                        'create'          => ['key' => 'bayar_hutang_create',          'label' => 'Input Pembayaran / BKK'],
                        'pengajuan_edit'  => ['key' => 'bayar_hutang_pengajuan_edit',  'label' => 'Edit Pengajuan Menunggu Approval'],
                        'pengajuan_batal' => ['key' => 'bayar_hutang_pengajuan_batal', 'label' => 'Batalkan Pengajuan Menunggu Approval'],
                        'delete'          => ['key' => 'bayar_hutang_void',            'label' => 'Batalkan / Void Pembayaran'],
                    ],
                ],
                'KAS_KELUAR' => [
                    'label'   => 'Kas Keluar Operasional',
                    'desc'    => 'Pencatatan pengeluaran kas operasional harian pabrik (biaya umum, utilitas, dan kas kecil).',
                    'actions' => [
                        'view'   => ['key' => 'kas_keluar_view',   'label' => 'Lihat Kas Keluar'],
                        'create' => ['key' => 'kas_keluar_create', 'label' => 'Input Kas Keluar'],
                        'delete' => ['key' => 'kas_keluar_void',   'label' => 'Batalkan / Void Kas Keluar'],
                    ],
                ],
            ],
        ],
        'AKUNTANSI' => [
            'group_key'    => 'AKUNTANSI',
            'group_title'  => 'Akuntansi',
            'group_desc'   => 'Verifikasi Jurnal, Jurnal Umum, Buku Besar, Daftar Akun (COA), Kategori Kas, dan Laporan Keuangan.',
            'badge'        => 'AKUNTANSI',
            'badge_color'  => '#0f172a',
            'bg_color'     => '#f8fafc',
            'border_color' => '#cbd5e1',
            'modules'      => [
                'VERIFIKASI_JURNAL' => [
                    'label'   => 'Verifikasi Jurnal',
                    'desc'    => 'Pemeriksaan, verifikasi, dan posting jurnal otomatis dari transaksi operasional.',
                    'actions' => [
                        'view'    => ['key' => 'verifikasi_jurnal_view',    'label' => 'Lihat Antrean Verifikasi'],
                        'approve' => ['key' => 'verifikasi_jurnal_approve', 'label' => 'Verifikasi & Posting Jurnal'],
                    ],
                ],
                'JURNAL_AKUNTANSI' => [
                    'label'   => 'Jurnal Umum',
                    'desc'    => 'Pencatatan jurnal umum manual, koreksi pembukuan, dan pengaturan pemetaan jurnal otomatis.',
                    'actions' => [
                        'view'   => ['key' => 'jurnal_view',   'label' => 'Lihat Jurnal Umum'],
                        'create' => ['key' => 'jurnal_create', 'label' => 'Input Jurnal Manual & Pemetaan'],
                    ],
                ],
                'BUKU_BESAR' => [
                    'label'   => 'Buku Besar',
                    'desc'    => 'Riwayat mutasi debet/kredit dan saldo berjalan per akun akuntansi (General Ledger).',
                    'actions' => [
                        'view' => ['key' => 'buku_besar_view', 'label' => 'Lihat Buku Besar'],
                    ],
                ],
                'COA' => [
                    'label'   => 'Daftar Akun (COA)',
                    'desc'    => 'Pengelolaan kode dan struktur bagan akun akuntansi (Chart of Accounts).',
                    'actions' => [
                        'view'   => ['key' => 'coa_view',   'label' => 'Lihat Daftar Akun (COA)'],
                        'create' => ['key' => 'coa_manage', 'label' => 'Kelola Akun COA'],
                    ],
                ],
                'KATEGORI_PENGELUARAN' => [
                    'label'   => 'Kategori Kas Keluar',
                    'desc'    => 'Pengelompokan pos biaya operasional kas keluar harian pabrik.',
                    'actions' => [
                        'view'   => ['key' => 'master_kategori_pengeluaran_view',   'label' => 'Lihat Kategori'],
                        'create' => ['key' => 'master_kategori_pengeluaran_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_kategori_pengeluaran_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_kategori_pengeluaran_delete', 'label' => 'Hapus'],
                    ],
                ],
                'KATEGORI_PENERIMAAN' => [
                    'label'   => 'Kategori Kas Masuk',
                    'desc'    => 'Pengelompokan sumber kas masuk non-penjualan dan pendapatan lain.',
                    'actions' => [
                        'view'   => ['key' => 'master_kategori_penerimaan_view',   'label' => 'Lihat Kategori'],
                        'create' => ['key' => 'master_kategori_penerimaan_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_kategori_penerimaan_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_kategori_penerimaan_delete', 'label' => 'Hapus'],
                    ],
                ],
                'LAPORAN_RINGKASAN' => [
                    'label'   => 'Ringkasan Eksekutif',
                    'desc'    => 'Ikhtisar kinerja keuangan, grafik tren pendapatan/beban, dan rasio keuangan utama.',
                    'actions' => [
                        'view' => ['key' => 'laporan_keuangan_view', 'label' => 'Lihat Ringkasan Eksekutif'],
                    ],
                ],
                'LAPORAN_LABA_RUGI' => [
                    'label'   => 'Laporan Laba Rugi',
                    'desc'    => 'Laporan pendapatan, HPP, beban operasional, dan laba bersih periode berjalan.',
                    'actions' => [
                        'view' => ['key' => 'laporan_laba_rugi_view', 'label' => 'Lihat Laba Rugi'],
                    ],
                ],
                'LAPORAN_NERACA' => [
                    'label'   => 'Neraca Keuangan',
                    'desc'    => 'Laporan posisi keuangan aset, kewajiban (liabilitas), dan ekuitas perusahaan.',
                    'actions' => [
                        'view' => ['key' => 'laporan_neraca_view', 'label' => 'Lihat Neraca Keuangan'],
                    ],
                ],
                'LAPORAN_ARUS_KAS' => [
                    'label'   => 'Laporan Arus Kas',
                    'desc'    => 'Laporan arus kas masuk dan keluar dari aktivitas operasi, investasi, dan pendanaan.',
                    'actions' => [
                        'view' => ['key' => 'laporan_arus_kas_view', 'label' => 'Lihat Laporan Arus Kas'],
                    ],
                ],
                'LAPORAN_NERACA_SALDO' => [
                    'label'   => 'Neraca Saldo',
                    'desc'    => 'Rekapitulasi saldo debet dan kredit seluruh akun akuntansi (Trial Balance).',
                    'actions' => [
                        'view' => ['key' => 'laporan_neraca_saldo_view', 'label' => 'Lihat Neraca Saldo'],
                    ],
                ],
            ],
        ],
        'SDM' => [
            'group_key'    => 'SDM',
            'group_title'  => 'Karyawan / SDM',
            'group_desc'   => 'Data Master Karyawan, Fingerprint Karyawan, Jadwal & Shift Kerja, Presensi, dan Rekap Gaji & Payroll.',
            'badge'        => 'KARYAWAN / SDM',
            'badge_color'  => '#475569',
            'bg_color'     => '#f8fafc',
            'border_color' => '#cbd5e1',
            'modules'      => [
                'KARYAWAN' => [
                    'label'   => 'Data Master Karyawan',
                    'desc'    => 'Profil staf, jabatan, departemen, dan data induk karyawan.',
                    'actions' => [
                        'view'   => ['key' => 'master_karyawan_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_karyawan_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_karyawan_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_karyawan_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'FINGERPRINT' => [
                    'label'   => 'Fingerprint Karyawan',
                    'desc'    => 'Koneksi perangkat absensi sidik jari dan penarikan log kehadiran otomatis.',
                    'actions' => [
                        'view'   => ['key' => 'fingerprint_view',   'label' => 'Lihat Log Fingerprint'],
                        'create' => ['key' => 'fingerprint_manage', 'label' => 'Kelola & Tarik Data Mesin'],
                    ],
                ],
                'ABSENSI' => [
                    'label'   => 'Jadwal Shift & Presensi Kehadiran',
                    'desc'    => 'Mencakup Jadwal & Shift Kerja serta Presensi & Kehadiran harian karyawan.',
                    'actions' => [
                        'view'   => ['key' => 'absensi_view',   'label' => 'Lihat Absensi'],
                        'create' => ['key' => 'absensi_manage', 'label' => 'Kelola / Koreksi Absensi'],
                    ],
                ],
                'PAYROLL' => [
                    'label'   => 'Rekap Gaji & Payroll',
                    'desc'    => 'Mencakup Rekap Gaji & Payroll, Rincian Payroll Harian, dan penerbitan slip gaji.',
                    'actions' => [
                        'view'   => ['key' => 'payroll_view',   'label' => 'Lihat Data Gaji'],
                        'create' => ['key' => 'payroll_manage', 'label' => 'Proses & Kelola Payroll'],
                    ],
                ],
            ],
        ],
        'MASTER' => [
            'group_key'    => 'MASTER',
            'group_title'  => 'Master & Sistem',
            'group_desc'   => 'Katalog Master Barang, Satuan Ukur, Formula Resep, Lini Produksi, Mitra, Pajak, dan Pengguna Sistem.',
            'badge'        => 'MASTER & SISTEM',
            'badge_color'  => '#7c3aed',
            'bg_color'     => '#faf5ff',
            'border_color' => '#e9d5ff',
            'modules'      => [
                'BARANG' => [
                    'label'   => 'Katalog Master Barang',
                    'desc'    => 'Master singkong, minyak, bumbu, kemasan, WIP & barang jadi.',
                    'actions' => [
                        'view'   => ['key' => 'master_barang_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_barang_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_barang_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_barang_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'SATUAN' => [
                    'label'   => 'Satuan Ukur (UoM)',
                    'desc'    => 'Unit ukuran standar (kg, roll, bal, pack, liter, sak, karton).',
                    'actions' => [
                        'view'   => ['key' => 'master_satuan_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_satuan_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_satuan_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_satuan_delete', 'label' => 'Hapus'],
                    ],
                ],
                'RESEP' => [
                    'label'   => 'Formula Resep (BOM)',
                    'desc'    => 'Standar komposisi bahan baku & penolong per batch keripik.',
                    'actions' => [
                        'view'   => ['key' => 'master_resep_view',   'label' => 'Lihat Resep'],
                        'create' => ['key' => 'master_resep_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_resep_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_resep_delete', 'label' => 'Hapus'],
                    ],
                ],
                'TARIF' => [
                    'label'   => 'Tarif Gas CNG & Biaya Produksi',
                    'desc'    => 'Pengaturan tarif harga Gas CNG, upah tenaga kerja, dan biaya operasional produksi.',
                    'actions' => [
                        'view'   => ['key' => 'tarif_produksi_view',   'label' => 'Lihat Tarif'],
                        'create' => ['key' => 'tarif_produksi_manage', 'label' => 'Kelola Tarif'],
                    ],
                ],
                'LINI' => [
                    'label'   => 'Lini Produksi',
                    'desc'    => 'Pengaturan lini penggorengan IFM, produksi manual, dan lini pengemasan.',
                    'actions' => [
                        'view'   => ['key' => 'master_lini_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_lini_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_lini_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_lini_delete', 'label' => 'Hapus'],
                    ],
                ],
                'SUPPLIER' => [
                    'label'   => 'Master Supplier',
                    'desc'    => 'Data kontak, alamat, tempo (TOP), dan klasifikasi supplier pemasok.',
                    'actions' => [
                        'view'   => ['key' => 'master_supplier_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_supplier_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_supplier_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_supplier_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'CUSTOMER' => [
                    'label'   => 'Master Customer',
                    'desc'    => 'Data klien pembeli produk keripik, pengaturan layout faktur/SJ, dan kontak.',
                    'actions' => [
                        'view'   => ['key' => 'master_customer_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_customer_create', 'label' => 'Tambah'],
                        'edit'   => ['key' => 'master_customer_edit',   'label' => 'Edit'],
                        'delete' => ['key' => 'master_customer_delete', 'label' => 'Nonaktifkan'],
                    ],
                ],
                'PERUSAHAAN' => [
                    'label'   => 'Perusahaan & Fasilitas',
                    'desc'    => 'Entitas badan usaha PT / CV dan lokasi gudang dalam grup Mirasa.',
                    'actions' => [
                        'view'   => ['key' => 'master_perusahaan_view',   'label' => 'Lihat Data'],
                        'create' => ['key' => 'master_perusahaan_create', 'label' => 'Tambah Entitas'],
                        'edit'   => ['key' => 'master_perusahaan_edit',   'label' => 'Edit Data'],
                        'delete' => ['key' => 'master_perusahaan_delete', 'label' => 'Nonaktifkan'],
                        'manage' => ['key' => 'master_perusahaan_manage', 'label' => 'Kelola Penuh'],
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
                    'label'   => 'Manajemen Peran, Matriks & Pengguna Sistem',
                    'desc'    => 'Wewenang penuh atas menu Manajemen Peran (Roles), Matriks Hak Akses, dan Pengguna Sistem (Users).',
                    'actions' => [
                        'view' => ['key' => 'user_manage', 'label' => 'Kelola Hak Akses'],
                    ],
                ],
            ],
        ],
        'PORTAL_ATASAN' => [
            'group_key'    => 'PORTAL_ATASAN',
            'group_title'  => 'Portal Pimpinan (Approval & Monitoring)',
            'group_desc'   => 'Ruang kerja khusus eksekutif: persetujuan PO/SO/Bayar serta monitoring stok, produksi, HPP, penjualan, retur, selisih, dan ringkasan keuangan.',
            'badge'        => 'PORTAL PIMPINAN',
            'badge_color'  => '#0f172a',
            'bg_color'     => '#f8fafc',
            'border_color' => '#cbd5e1',
            'modules'      => [
                'PORTAL_PO' => [
                    'label'   => 'PO Pembelian (Approval)',
                    'desc'    => 'Tinjauan, revisi, persetujuan, dan penolakan dokumen Purchase Order (PO Beli) di Portal Pimpinan.',
                    'actions' => [
                        'view'    => ['key' => 'portal_po_view',    'label' => 'Lihat Antrean PO'],
                        'approve' => ['key' => 'portal_po_approve', 'label' => 'Setujui / Tolak PO'],
                    ],
                ],
                'PORTAL_SO' => [
                    'label'   => 'PO Penjualan (Approval)',
                    'desc'    => 'Verifikasi, revisi, persetujuan, dan penolakan Sales Order (SO) di Portal Pimpinan.',
                    'actions' => [
                        'view'    => ['key' => 'portal_so_view',    'label' => 'Lihat Antrean SO'],
                        'approve' => ['key' => 'portal_so_approve', 'label' => 'Setujui / Tolak SO'],
                    ],
                ],
                'PORTAL_BAYAR' => [
                    'label'   => 'Persetujuan Bayar Supplier',
                    'desc'    => 'Persetujuan atau penolakan pengajuan pembayaran hutang supplier dari bagian keuangan.',
                    'actions' => [
                        'view'    => ['key' => 'portal_bayar_view',    'label' => 'Lihat Pengajuan Bayar'],
                        'approve' => ['key' => 'portal_bayar_approve', 'label' => 'Setujui / Tolak Bayar'],
                    ],
                ],
                'PORTAL_HUTANG' => [
                    'label'   => 'Pengeluaran, Hutang & Jatuh Tempo',
                    'desc'    => 'Monitoring pengeluaran kas, daftar hutang dagang, dan tagihan supplier yang melewati jatuh tempo.',
                    'actions' => [
                        'view' => ['key' => 'portal_hutang_view', 'label' => 'Lihat Pengeluaran & Hutang'],
                    ],
                ],
                'PORTAL_PIUTANG' => [
                    'label'   => 'Monitoring Piutang Usaha',
                    'desc'    => 'Pantauan piutang customer dan umur tagihan penjualan di Portal Pimpinan.',
                    'actions' => [
                        'view' => ['key' => 'portal_piutang_view', 'label' => 'Lihat Piutang Usaha'],
                    ],
                ],
                'PORTAL_STOK' => [
                    'label'   => 'Stok Bahan Gudang',
                    'desc'    => 'Monitoring saldo stok bahan baku & penolong serta peringatan stok menipis.',
                    'actions' => [
                        'view' => ['key' => 'portal_stok_view', 'label' => 'Lihat Stok Bahan'],
                    ],
                ],
                'PORTAL_PRODUKSI' => [
                    'label'   => 'Hasil Produksi (WIP & FG)',
                    'desc'    => 'Monitoring capaian hasil produksi WIP dan pengemasan barang jadi (FG) seluruh lini.',
                    'actions' => [
                        'view' => ['key' => 'portal_produksi_view', 'label' => 'Lihat Hasil Produksi'],
                    ],
                ],
                'PORTAL_HPP' => [
                    'label'   => 'Laporan HPP Terpadu',
                    'desc'    => 'Audit rekapitulasi Harga Pokok Produksi (WIP & FG) beserta cetak PDF eksekutif.',
                    'actions' => [
                        'view' => ['key' => 'portal_hpp_view', 'label' => 'Lihat Laporan HPP'],
                    ],
                ],
                'PORTAL_PENJUALAN' => [
                    'label'   => 'Laporan Penjualan',
                    'desc'    => 'Monitoring omzet penjualan PO, penjualan langsung, dan penjualan bahan penolong.',
                    'actions' => [
                        'view' => ['key' => 'portal_penjualan_view', 'label' => 'Lihat Laporan Penjualan'],
                    ],
                ],
                'PORTAL_RETUR' => [
                    'label'   => 'Retur & Pemusnahan Penjualan',
                    'desc'    => 'Audit dokumen retur customer dan peninjauan berita acara pemusnahan barang retur.',
                    'actions' => [
                        'view'   => ['key' => 'portal_retur_view',   'label' => 'Lihat Retur Penjualan'],
                        'review' => ['key' => 'portal_retur_review', 'label' => 'Tinjau Retur'],
                    ],
                ],
                'PORTAL_SELISIH' => [
                    'label'   => 'Selisih Serah Terima (WIP & FG)',
                    'desc'    => 'Audit selisih kuantitas serah terima produksi/packaging dengan gudang dan penandaan tinjauan.',
                    'actions' => [
                        'view'   => ['key' => 'portal_selisih_view',   'label' => 'Lihat Selisih Serah Terima'],
                        'review' => ['key' => 'portal_selisih_review', 'label' => 'Tinjau Selisih'],
                    ],
                ],
                'PORTAL_RINGKASAN' => [
                    'label'   => 'Ringkasan Eksekutif (Keuangan)',
                    'desc'    => 'Akses baca laporan keuangan eksekutif (Laba Rugi, Neraca, Neraca Saldo, dan Arus Kas).',
                    'actions' => [
                        'view' => ['key' => 'portal_ringkasan_view', 'label' => 'Lihat Ringkasan Eksekutif'],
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
            'portal_po_view',
            'portal_po_approve',
            'portal_so_view',
            'portal_so_approve',
            'portal_bayar_view',
            'portal_bayar_approve',
            'portal_hutang_view',
            'portal_piutang_view',
            'portal_stok_view',
            'portal_produksi_view',
            'portal_hpp_view',
            'portal_penjualan_view',
            'portal_retur_view',
            'portal_retur_review',
            'portal_selisih_view',
            'portal_selisih_review',
            'portal_ringkasan_view',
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
            'portal_po_view',
            'portal_po_approve',
            'portal_so_view',
            'portal_so_approve',
            'portal_bayar_view',
            'portal_bayar_approve',
            'portal_hutang_view',
            'portal_piutang_view',
            'portal_stok_view',
            'portal_produksi_view',
            'portal_hpp_view',
            'portal_penjualan_view',
            'portal_retur_view',
            'portal_retur_review',
            'portal_selisih_view',
            'portal_selisih_review',
            'portal_ringkasan_view',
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
            'stok_lihat_harga',
            'stok_lihat_nilai',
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
     * Ambil peta izin seluruh peran yang sudah tersimpan di DB (termasuk peran dengan 0 izin aktif).
     */
    private function getCachedRolePermissionsMap(): array
    {
        return Cache::remember('mirasa_role_permissions', 3600, function () {
            $this->syncMissingKeysQuietly();
            $rows = SysRolePermission::select('role_cd', 'permission_cd', 'allowed_st')->get();
            $map = [];
            foreach ($rows as $row) {
                $rc = strtoupper((string) $row->role_cd);
                if (!array_key_exists($rc, $map)) {
                    $map[$rc] = [];
                }
                if ($row->allowed_st) {
                    $map[$rc][] = $row->permission_cd;
                }
            }
            return $map;
        });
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
        $permissions = $this->getCachedRolePermissionsMap();

        if (array_key_exists($roleCd, $permissions)) {
            return in_array($permissionCd, $permissions[$roleCd], true);
        }

        // Fallback ke default jika peran belum pernah tersimpan di DB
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

        $permissions = $this->getCachedRolePermissionsMap();

        if (array_key_exists($roleCd, $permissions)) {
            return $permissions[$roleCd];
        }

        return self::DEFAULT_PERMISSIONS[$roleCd] ?? [];
    }
}
