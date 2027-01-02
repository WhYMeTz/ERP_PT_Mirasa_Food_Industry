<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RoleController;
use App\Http\Controllers\Auth\UserController;
use App\Http\Controllers\Common\CodeGeneratorController;
use App\Http\Controllers\Gudang\AdjustmentController;
use App\Http\Controllers\Gudang\PemakaianController;
use App\Http\Controllers\Gudang\PoApprovalController;
use App\Http\Controllers\Gudang\PoController;
use App\Http\Controllers\Gudang\QcInboundController;
use App\Http\Controllers\Gudang\ReturPembelianController;
use App\Http\Controllers\Gudang\StokController;
use App\Http\Controllers\Gudang\TerimaBarangController;
use App\Http\Controllers\MasterData\BarangController;
use App\Http\Controllers\MasterData\CustomerController;
use App\Http\Controllers\MasterData\GudangController;
use App\Http\Controllers\MasterData\JenisBarangController;
use App\Http\Controllers\MasterData\JenisSupplierController;
use App\Http\Controllers\MasterData\KaryawanController;
use App\Http\Controllers\MasterData\KategoriPenerimaanController;
use App\Http\Controllers\MasterData\KategoriPengeluaranController;
use App\Http\Controllers\MasterData\LiniProduksiController;
use App\Http\Controllers\MasterData\MesinController;
use App\Http\Controllers\MasterData\PajakController;
use App\Http\Controllers\MasterData\SatuanController;
use App\Http\Controllers\MasterData\SatuanImportExportController;
use App\Http\Controllers\MasterData\SupplierController;
use App\Http\Controllers\MasterData\TarifProduksiController;
use App\Http\Controllers\MasterData\TarifKemasanController;
use App\Http\Controllers\Keuangan\BayarHutangController;
use App\Http\Controllers\Keuangan\BayarPiutangController;
use App\Http\Controllers\Keuangan\KasKeluarController;
use App\Http\Controllers\Akuntansi\CoaController;
use App\Http\Controllers\Keuangan\HutangController;
use App\Http\Controllers\Keuangan\KasBankController;
use App\Http\Controllers\Keuangan\KasMasukController;
use App\Http\Controllers\Akuntansi\JurnalController;
use App\Http\Controllers\Akuntansi\VerifikasiJurnalController;
use App\Http\Controllers\Akuntansi\BukuBesarController;
use App\Http\Controllers\Akuntansi\LaporanKeuanganController;
use App\Http\Controllers\Akuntansi\PengaturanJurnalController;
use App\Http\Controllers\Penjualan\SoController;
use App\Http\Controllers\Penjualan\PengeluaranBarangController;
use App\Http\Controllers\Penjualan\FakturPenjualanController;
use App\Http\Controllers\Penjualan\SoReturController;
use App\Http\Controllers\Penjualan\DirectSalesController;
use App\Http\Controllers\Penjualan\PenjualanBahanPenolongController;
use App\Http\Controllers\Penjualan\LaporanPenjualanController;
use App\Http\Controllers\Produksi\BomController;
use App\Http\Controllers\Produksi\PackagingController;
use App\Http\Controllers\Produksi\PackagingOperatorController;
use App\Http\Controllers\Produksi\ProduksiController;
use App\Http\Controllers\Produksi\ProduksiStokController;
use App\Http\Controllers\Manajemen\FingerprintController;
use App\Http\Controllers\Manajemen\AbsensiController;
use App\Http\Controllers\Manajemen\PayrollController;
use App\Http\Controllers\Manajemen\PayrollHarianController;
use App\Http\Controllers\Manajemen\JadwalController;
use App\Http\Controllers\Manajemen\KodeShiftController;
use App\Http\Controllers\Manajemen\MultiPayrollController;
use App\Http\Controllers\Manajemen\WhatsAppWebhookController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\MasterData\SupplierImportExportController;
use App\Http\Controllers\MasterData\CustomerImportExportController;
use App\Http\Controllers\Manajemen\AlokasiKelompokController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public / Authentication Routes
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');
Route::get('quick-login/{id}', [AuthController::class, 'quickLogin'])->name('quick.login');

// Mobile (QC Lapangan & Operator Shopfloor) Authentication Routes
Route::get('mobile/login', [AuthController::class, 'showMobileLogin'])->name('mobile.login');
Route::post('mobile/login', [AuthController::class, 'mobileLogin'])->name('mobile.login.attempt');
Route::post('mobile/logout', [AuthController::class, 'mobileLogout'])->name('mobile.logout');
Route::get('qc/login', fn () => redirect()->route('mobile.login'))->name('qc.login');

// Root & Home Redirection
Route::get('/', function () {
    if (Auth::check()) {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return redirect()->route($user->getDashboardRoute());
    }
    return redirect()->route('login');
});

Route::get('/home', function () {
    if (Auth::check()) {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return redirect()->route($user->getDashboardRoute());
    }
    return redirect()->route('login');
})->name('home');

// Persetujuan Dokumen PO Langsung dari Tautan Email Atasan (Secure Token)
Route::get('po/approval-action/{token}', [PoApprovalController::class, 'directAction'])->name('po.approval.direct');
Route::post('po/approval-action/{token}/reject', [PoApprovalController::class, 'processReject'])->name('po.approval.reject.process');

// Verifikasi Keabsahan Dokumen PO Publik (Hasil Scan QR Code)
Route::get('verify-po/{token}', [PoApprovalController::class, 'verifyQr'])->name('po.verify.qr');

// Utility Routes (Bebas diakses oleh formulir web untuk live generator kode/batch)
Route::get('/ajax/generate-code', [CodeGeneratorController::class, 'generate'])->name('ajax.generate_code');

// Authenticated Routes (Harus Login)
Route::middleware('auth')->group(function () {
    Route::get('/ajax/check-batch-duplicate', [TerimaBarangController::class, 'checkBatchDuplicate'])
        ->name('ajax.check_batch_duplicate');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('akses-belum-diatur', function () {
        $user = auth()->user();
        if ($user && $user->hasAnySystemPermission()) {
            $target = $user->getDashboardRoute();
            if ($target !== 'no-access') {
                return redirect()->route($target);
            }
        }
        return view('auth.no-access');
    })->name('no-access');
    // Manajemen Pengguna & Pengaturan Hak Akses Sistem (Khusus Superadmin)
    Route::get('pengguna-sistem/hak-akses', [UserController::class, 'permissions'])
        ->name('admin.users.permissions')
        ->middleware('role:user_manage,SUPERADMIN');
    Route::post('pengguna-sistem/hak-akses', [UserController::class, 'updatePermissions'])
        ->name('admin.users.permissions.update')
        ->middleware('role:user_manage,SUPERADMIN');

    // Manajemen Peran (Roles) Dinamis
    Route::get('pengguna-sistem/roles', [RoleController::class, 'index'])
        ->name('admin.roles.index')
        ->middleware('role:user_manage,SUPERADMIN');
    Route::post('pengguna-sistem/roles', [RoleController::class, 'store'])
        ->name('admin.roles.store')
        ->middleware('role:user_manage,SUPERADMIN');
    Route::put('pengguna-sistem/roles/{id}', [RoleController::class, 'update'])
        ->name('admin.roles.update')
        ->middleware('role:user_manage,SUPERADMIN');
    Route::delete('pengguna-sistem/roles/{id}', [RoleController::class, 'destroy'])
        ->name('admin.roles.destroy')
        ->middleware('role:user_manage,SUPERADMIN');

    Route::patch('pengguna-sistem/{id}/toggle-status', [UserController::class, 'toggleStatus'])
        ->name('admin.users.toggle-status')
        ->middleware('role:user_manage,SUPERADMIN');

    Route::resource('pengguna-sistem', UserController::class)
        ->names('admin.users')
        ->middleware('role:user_manage,SUPERADMIN');

    // Master Data Routes
    Route::get('master-barang/export-pdf', [BarangController::class, 'exportPdf'])->name('master.barang.export.pdf');
    Route::get('master-barang/export', [BarangController::class, 'export'])->name('master.barang.export');
    Route::get('master-barang/template', [BarangController::class, 'template'])->name('master.barang.template');
    Route::post('master-barang/import', [BarangController::class, 'import'])->name('master.barang.import');
    Route::resource('master-barang', BarangController::class)->names('master.barang');
    Route::get('master-satuan/export', [SatuanImportExportController::class, 'export'])->name('master.satuan.export');
    Route::get('master-satuan/template', [SatuanImportExportController::class, 'template'])->name('master.satuan.template');
    Route::post('master-satuan/import', [SatuanImportExportController::class, 'import'])->name('master.satuan.import');
    Route::patch('master-satuan/{id}/toggle-status', [SatuanController::class, 'toggleStatus'])->name('master.satuan.toggle-status');
    Route::resource('master-satuan', SatuanController::class)->names('master.satuan');
    Route::resource('master-jenis', JenisBarangController::class)->names('master.jenis');
    Route::get('master-perusahaan/export-excel', [GudangController::class, 'exportExcel'])->name('master.perusahaan.export_excel');
    Route::resource('master-perusahaan', GudangController::class)->names('master.perusahaan');
    Route::resource('master-gudang', GudangController::class)->names('master.gudang');
    Route::resource('master-resep', BomController::class)
        ->names('master.resep')
        ->middleware('role:SUPERADMIN,STAFF_PRODUKSI,master_resep_view,master_resep_manage');
    Route::get('master-lini-produksi/export-excel', [LiniProduksiController::class, 'exportExcel'])
        ->name('master.lini_produksi.export_excel');
    Route::patch('master-lini-produksi/{id}/toggle-status', [LiniProduksiController::class, 'toggleStatus'])
        ->name('master.lini_produksi.toggle_status');
    Route::resource('master-lini-produksi', LiniProduksiController::class)
        ->names('master.lini_produksi');
    Route::patch('master-mesin/{id}/toggle-status', [MesinController::class, 'toggleStatus'])
        ->name('master.mesin.toggle_status');
    Route::resource('master-mesin', MesinController::class)
        ->names('master.mesin');
    Route::patch('master-pajak/{id}/toggle-status', [PajakController::class, 'toggleStatus'])
        ->name('master.pajak.toggle_status');
    Route::resource('master-pajak', PajakController::class)
        ->names('master.pajak');

    // Master Kategori Kas Keluar / Pengeluaran
    Route::patch('master-kategori-pengeluaran/{id}/toggle-status', [KategoriPengeluaranController::class, 'toggleStatus'])
        ->name('master.kategori_pengeluaran.toggle_status');
    Route::resource('master-kategori-pengeluaran', KategoriPengeluaranController::class)
        ->names('master.kategori_pengeluaran');

    // Master Kategori Kas Masuk / Penerimaan
    Route::patch('master-kategori-penerimaan/{id}/toggle-status', [KategoriPenerimaanController::class, 'toggleStatus'])
        ->name('master.kategori_penerimaan.toggle_status');
    Route::resource('master-kategori-penerimaan', KategoriPenerimaanController::class)
        ->names('master.kategori_penerimaan');

    // Master Standar Tarif Produksi & FOH Pabrik
    Route::get('master-tarif-produksi/api-rates', [TarifProduksiController::class, 'apiRates'])
        ->name('master.tarif_produksi.api-rates');
    Route::post('master-tarif-produksi/quick-update', [TarifProduksiController::class, 'quickUpdate'])
        ->name('master.tarif_produksi.quick-update');
    Route::post('master-tarif-produksi/sync-jisdor', [TarifProduksiController::class, 'syncJisdor'])
        ->name('master.tarif_produksi.sync-jisdor');
    Route::get('master-tarif-produksi', [TarifProduksiController::class, 'index'])
        ->name('master.tarif_produksi.index');
    Route::put('master-tarif-produksi/{id}', [TarifProduksiController::class, 'update'])
        ->name('master.tarif_produksi.update');

    // Master Standar Harga Kemasan & Packaging (Ping-Ping, Maksi, Lakban, Roll, Bumbu, dll)
    Route::get('master-tarif-kemasan/api-rates', [TarifKemasanController::class, 'apiRates'])
        ->name('master.tarif_kemasan.api-rates');
    Route::post('master-tarif-kemasan/quick-update', [TarifKemasanController::class, 'quickUpdate'])
        ->name('master.tarif_kemasan.quick-update');
    Route::get('master-tarif-kemasan', [TarifKemasanController::class, 'index'])
        ->name('master.tarif_kemasan.index');
    Route::put('master-tarif-kemasan/{id}', [TarifKemasanController::class, 'update'])
        ->name('master.tarif_kemasan.update');


    // Master Supplier
    Route::resource('master-jenis-supplier', JenisSupplierController::class)->names('master.jenis_supplier');
    Route::middleware('role:SUPERADMIN,PURCHASING')->group(function () {
        Route::get('master-supplier/export', [SupplierImportExportController::class, 'export']);
        Route::get('master-supplier/template', [SupplierImportExportController::class, 'template']);
        Route::post('master-supplier/import', [SupplierImportExportController::class, 'import']);
    });

    Route::resource('master-supplier', SupplierController::class)
        ->names('master.supplier')
        ->middleware('role:SUPERADMIN,PURCHASING');
    Route::post('master-supplier/jenis', [SupplierController::class, 'storeJenis'])
        ->middleware('role:SUPERADMIN,PURCHASING');
    Route::post('master-supplier/{id}/toggle-status', [SupplierController::class, 'toggleStatus'])
        ->name('master.supplier.toggle_status')
        ->middleware('role:SUPERADMIN,PURCHASING');

    // Master Customer
    Route::get('master-customer/export', [CustomerImportExportController::class, 'export']);
    Route::get('master-customer/template', [CustomerImportExportController::class, 'template']);
    Route::post('master-customer/import', [CustomerImportExportController::class, 'import']);
    Route::get('master-customer/{id}/preview-faktur', [CustomerController::class, 'previewFaktur'])->name('master.customer.preview-faktur');
    Route::get('master-customer/{id}/preview-surat-jalan', [CustomerController::class, 'previewSuratJalan'])->name('master.customer.preview-surat-jalan');
    Route::resource('master-customer', CustomerController::class)->names('master.customer');
    

    // Master Karyawan
    // Rute Master data karyawan
    Route::get('master-karyawan/export-excel', [KaryawanController::class, 'exportExcel'])->name('master.karyawan.export-excel');
    Route::post('master-karyawan/import', [KaryawanController::class, 'importExcel'])->name('master.karyawan.import');
    Route::get('master-karyawan/cetak-pdf', [KaryawanController::class, 'cetakPdf'])->name('master.karyawan.cetak-pdf');
    Route::get('master-karyawan/template-import', [KaryawanController::class, 'downloadTemplate'])
        ->name('master.karyawan.template-import');
    Route::post('master-karyawan/bulk-update', [KaryawanController::class, 'bulkUpdate'])->name('master.karyawan.bulk-update');

    Route::post('master-karyawan/hapus-massal', [KaryawanController::class, 'hapusMassal'])
    ->name('master.karyawan.hapus-massal')
    ->middleware('role:SUPERADMIN,HRD,master_karyawan_manage');
    
    Route::resource('master-karyawan', KaryawanController::class)
        ->names('master.karyawan')
        ->middleware('role:SUPERADMIN,HRD,master_karyawan_view,master_karyawan_manage');

     // Rute Manajemen Karyawan
        Route::prefix('manajemen')->name('manajemen.')
        ->middleware(['auth', 'role:SUPERADMIN,HRD,fingerprint_view,absensi_view,payroll_view'])
        ->group(function () {
            Route::get('/fingerprint',     [FingerprintController::class, 'index'])->name('fingerprint.index');
            Route::get('/fingerprint/export', [FingerprintController::class, 'export'])->name('fingerprint.export');
            Route::post('/fingerprint/import', [FingerprintController::class, 'import'])->name('fingerprint.import');
            Route::post('/fingerprint/manual', [FingerprintController::class, 'store'])->name('fingerprint.store');
            Route::post('/fingerprint/bulk-update', [FingerprintController::class, 'bulkUpdate'])->name('fingerprint.bulk-update');
            Route::post('/fingerprint/bulk-delete', [FingerprintController::class, 'bulkDelete'])->name('fingerprint.bulk-delete');
            Route::get('/absensi',         [AbsensiController::class, 'index'])->name('absensi.index');
            Route::post('/absensi/hitung', [AbsensiController::class, 'hitung'])->name('absensi.hitung');
            Route::get('/absensi/export', [AbsensiController::class, 'exportExcel'])->name('absensi.export');
            Route::get('/absensi/cetak-pdf', [AbsensiController::class, 'cetakPdf'])->name('absensi.cetak-pdf');
            Route::get('/absensi/kartu',       [AbsensiController::class, 'kartu'])->name('absensi.kartu');
            Route::get('/absensi/kartu-semua', [AbsensiController::class, 'kartuSemua'])->name('absensi.kartu-semua');
            Route::post('absensi/konfirmasi-lembur', [AbsensiController::class, 'konfirmasiLembur'])->name('absensi.konfirmasi-lembur');
            Route::post('absensi/konfirmasi-lembur-massal', [AbsensiController::class, 'konfirmasiLemburMassal'])->name('absensi.konfirmasi-lembur-massal');
            Route::get('/jadwal',         [JadwalController::class, 'index'])->name('jadwal.index');
            Route::post('/jadwal/import', [JadwalController::class, 'import'])->name('jadwal.import');
            Route::get('/jadwal/template', [JadwalController::class, 'template'])->name('jadwal.template');
            Route::post('/jadwal/bulk-update', [JadwalController::class, 'bulkUpdate'])->name('jadwal.bulk-update');
            Route::post('/jadwal/bulk-delete', [JadwalController::class, 'bulkDelete'])->name('jadwal.bulk-delete');
            Route::post('/jadwal/tambah', [JadwalController::class, 'store'])->name('jadwal.store');
            Route::post('/jadwal/dari-fingerprint', [JadwalController::class, 'dariFingerprint'])->name('jadwal.dari-fingerprint');
            Route::get('/jadwal/export', [JadwalController::class, 'export'])->name('jadwal.export');
            Route::get('/kode-shift',     [KodeShiftController::class, 'index'])->name('kode-shift.index');
            Route::get('/kode-shift/export', [KodeShiftController::class, 'export'])->name('kode-shift.export');
            Route::post('/kode-shift',                [KodeShiftController::class, 'store'])->name('kode-shift.store');
            Route::put('/kode-shift/{kodeShift}',     [KodeShiftController::class, 'update'])->name('kode-shift.update');
            Route::delete('/kode-shift/{kodeShift}',  [KodeShiftController::class, 'destroy'])->name('kode-shift.destroy');
            Route::get('/payroll-harian', [PayrollHarianController::class, 'index'])->name('payroll_harian.index');

            Route::middleware('role:SUPERADMIN,HRD,payroll_view')->group(function () {
                Route::get('/payroll',            [PayrollController::class, 'index'])->name('payroll.index');
                Route::get('/payroll/slip',       [PayrollController::class, 'slip'])->name('payroll.slip');
                Route::get('/payroll/slip-semua', [PayrollController::class, 'slipSemua'])->name('payroll.slip-semua');
                Route::get('/payroll/slip-pdf', [PayrollController::class, 'slipPdf'])->name('payroll.slip-pdf');
                Route::get('/payroll/export', [PayrollController::class, 'export'])->name('payroll.export');
                Route::get('/payroll/template', [PayrollController::class, 'template'])->name('payroll.template');
                Route::post('/payroll/import',  [PayrollController::class, 'import'])->name('payroll.import');
                Route::post('payroll-harian/alokasi', [AlokasiKelompokController::class, 'simpan'])->name('payroll_harian.alokasi.simpan');
                Route::delete('payroll-harian/alokasi', [AlokasiKelompokController::class, 'hapus'])->name('payroll_harian.alokasi.hapus');
                Route::get('/payroll-harian/rincian', [PayrollHarianController::class, 'rincian'])->name('payroll_harian.rincian');
                Route::get('/payroll-harian/export',  [PayrollHarianController::class, 'export'])->name('payroll_harian.export');
                Route::get('/payroll-harian/cetak', [PayrollHarianController::class, 'cetak'])->name('payroll_harian.cetak');
                Route::get('/payroll/multi-payroll',       [MultiPayrollController::class, 'index'])->name('payroll.multi.index');
                Route::get('/payroll/multi-payroll/excel', [MultiPayrollController::class, 'excel'])->name('payroll.multi.excel');
                Route::post('/payroll/kirim-wa', [PayrollController::class, 'kirimWa'])->name('payroll.kirim-wa');
            });

            Route::middleware('role:SUPERADMIN,HRD')->group(function () {
                Route::post('/payroll/komponen',   [PayrollController::class, 'simpan'])->name('payroll.simpan');
                Route::post('/payroll/finalkan',   [PayrollController::class, 'finalkan'])->name('payroll.finalkan');
                Route::post('/payroll/buka-kunci', [PayrollController::class, 'bukaKunci'])->name('payroll.buka-kunci');
                Route::post('/payroll/dibayar',    [PayrollController::class, 'dibayar'])->name('payroll.dibayar');
                Route::post('/payroll/multi-payroll/unduh', [MultiPayrollController::class, 'unduh'])->name('payroll.multi.unduh');
                Route::get('/payroll/multi-payroll/xml', [MultiPayrollController::class, 'xml'])->name('payroll.multi.xml');
            });
        });

    // Modul Transaksi Gudang (Inbound, Outbound & Inventory Engine)
    Route::prefix('gudang')->name('gudang.')->group(function () {
        Route::get('po/approval-center/stok-bahan', [\App\Http\Controllers\Gudang\ApprovalStokController::class, 'index'])
            ->name('po.approval_center.stok_bahan')
            ->middleware('role:SUPERADMIN,portal_stok_view');
        Route::get('po/approval-center/hasil-produksi', [\App\Http\Controllers\Gudang\ApprovalProduksiController::class, 'index'])
            ->name('po.approval_center.hasil_produksi')
            ->middleware('role:SUPERADMIN,portal_produksi_view');
        Route::get('po/approval-center/hasil-produksi/wip/{id}', [\App\Http\Controllers\Gudang\ApprovalProduksiController::class, 'showWip'])
            ->name('po.approval_center.hasil_produksi_wip_show')
            ->middleware('role:SUPERADMIN,portal_produksi_view')
            ->whereNumber('id');
        Route::get('po/approval-center/hasil-produksi/fg/{id}', [\App\Http\Controllers\Gudang\ApprovalProduksiController::class, 'showFg'])
            ->name('po.approval_center.hasil_produksi_fg_show')
            ->middleware('role:SUPERADMIN,portal_produksi_view')
            ->whereNumber('id');
        Route::get('po/approval-center/hpp', [\App\Http\Controllers\Gudang\ApprovalHppController::class, 'index'])
            ->name('po.approval_center.hpp')
            ->middleware('role:SUPERADMIN,portal_hpp_view');
        Route::get('po/approval-center/hpp/{id}', [\App\Http\Controllers\Gudang\ApprovalHppController::class, 'show'])
            ->name('po.approval_center.hpp_show')
            ->middleware('role:SUPERADMIN,portal_hpp_view')
            ->whereNumber('id');
        Route::get('po/approval-center/hpp/{id}/export-pdf', [\App\Http\Controllers\Gudang\ApprovalHppController::class, 'exportPdf'])
            ->name('po.approval_center.hpp_export_pdf')
            ->middleware('role:SUPERADMIN,portal_hpp_view')
            ->whereNumber('id');
        Route::get('po/approval-center/hpp/fg/{id}', [\App\Http\Controllers\Gudang\ApprovalHppController::class, 'showFg'])
            ->name('po.approval_center.hpp_fg_show')
            ->middleware('role:SUPERADMIN,portal_hpp_view')
            ->whereNumber('id');
        Route::get('po/approval-center/hpp/fg/{id}/export-pdf', [\App\Http\Controllers\Gudang\ApprovalHppController::class, 'exportFgPdf'])
            ->name('po.approval_center.hpp_fg_export_pdf')
            ->middleware('role:SUPERADMIN,portal_hpp_view')
            ->whereNumber('id');
        Route::get('po/approval-center/laporan-penjualan', [\App\Http\Controllers\Penjualan\LaporanPenjualanController::class, 'executiveIndex'])
            ->name('po.approval_center.laporan_penjualan')
            ->middleware('role:SUPERADMIN,portal_penjualan_view');
        // Laporan Keuangan Portal Pimpinan (hanya lihat), data sama dengan ERP
        Route::controller(\App\Http\Controllers\Gudang\ApprovalRingkasanController::class)
            ->prefix('po/approval-center/ringkasan-eksekutif')
            ->middleware('role:SUPERADMIN,portal_ringkasan_view,laporan_keuangan_view')
            ->group(function () {
                Route::get('/', 'index')->name('po.approval_center.ringkasan_eksekutif');
                Route::get('laba-rugi', 'labaRugi')->name('po.approval_center.ringkasan_eksekutif.laba_rugi');
                Route::get('neraca', 'neraca')->name('po.approval_center.ringkasan_eksekutif.neraca');
                Route::get('neraca-saldo', 'neracaSaldo')->name('po.approval_center.ringkasan_eksekutif.neraca_saldo');
                Route::get('arus-kas', 'arusKas')->name('po.approval_center.ringkasan_eksekutif.arus_kas');
            });
        Route::get('po/approval-center/retur-penjualan', [\App\Http\Controllers\Penjualan\LaporanPenjualanController::class, 'executiveReturIndex'])
            ->name('po.approval_center.retur_penjualan')
            ->middleware('role:SUPERADMIN,portal_retur_view,portal_retur_review');
        Route::get('po/approval-center/retur-penjualan/{id}', [\App\Http\Controllers\Penjualan\LaporanPenjualanController::class, 'executiveReturShow'])
            ->name('po.approval_center.retur_penjualan_show')
            ->middleware('role:SUPERADMIN,portal_retur_view,portal_retur_review')
            ->whereNumber('id');
        Route::post('po/approval-center/retur-penjualan/{id}/review', [\App\Http\Controllers\Penjualan\LaporanPenjualanController::class, 'reviewRetur'])
            ->name('po.approval_center.retur_penjualan_review')
            ->middleware('role:SUPERADMIN,portal_retur_review')
            ->whereNumber('id');
        // PO Penjualan (Sales Order): Verifikasi Khusus Eksekutif / Atasan
        Route::get('po/approval-center/so', [\App\Http\Controllers\Penjualan\ApprovalSoController::class, 'index'])
            ->name('po.approval_center.so')
            ->middleware('role:SUPERADMIN,portal_so_view,portal_so_approve');
        Route::get('po/approval-center/so/{id}', [\App\Http\Controllers\Penjualan\ApprovalSoController::class, 'show'])
            ->name('po.approval_center.so_show')
            ->middleware('role:SUPERADMIN,portal_so_view,portal_so_approve')
            ->whereNumber('id');
        Route::post('po/approval-center/so/{id}/approve', [\App\Http\Controllers\Penjualan\ApprovalSoController::class, 'approve'])
            ->name('po.approval_center.so_approve')
            ->middleware('role:SUPERADMIN,portal_so_approve')
            ->whereNumber('id');
        Route::post('po/approval-center/so/{id}/revision', [\App\Http\Controllers\Penjualan\ApprovalSoController::class, 'revision'])
            ->name('po.approval_center.so_revision')
            ->middleware('role:SUPERADMIN,portal_so_approve')
            ->whereNumber('id');
        Route::post('po/approval-center/so/{id}/reject', [\App\Http\Controllers\Penjualan\ApprovalSoController::class, 'reject'])
            ->name('po.approval_center.so_reject')
            ->middleware('role:SUPERADMIN,portal_so_approve')
            ->whereNumber('id');
        Route::get('po/approval-center/so/{id}/export-pdf', [\App\Http\Controllers\Penjualan\SoPdfController::class, 'exportPdf'])
            ->name('po.approval_center.so_export_pdf')
            ->middleware('role:SUPERADMIN,portal_so_view,portal_so_approve')
            ->whereNumber('id');
        // Purchase Order (PO): Approval Center Khusus Eksekutif / Atasan
        Route::get('po/approval-center', [PoApprovalController::class, 'approvalCenter'])
            ->name('po.approval_center')
            ->middleware('role:SUPERADMIN,portal_po_view,portal_po_approve,po_approve');
        Route::get('po/approval-center/selisih-produksi-gudang', [PoApprovalController::class, 'selisihProduksiPage'])
            ->name('po.approval_center.selisih_produksi_page')
            ->middleware('role:SUPERADMIN,portal_selisih_view,portal_selisih_review');
        Route::get('po/approval-center/selisih-produksi', [PoApprovalController::class, 'selisihProduksi'])
            ->name('po.approval_center.selisih_produksi')
            ->middleware('role:SUPERADMIN,portal_selisih_view,portal_selisih_review');
        Route::post('po/approval-center/selisih-produksi/{outputId}/tandai-ditinjau', [PoApprovalController::class, 'tandaiSelisihDitinjau'])
            ->name('po.approval_center.selisih_produksi_review')
            ->middleware('role:SUPERADMIN,portal_selisih_review')
            ->whereNumber('outputId');
        Route::post('po/approval-center/selisih-packaging/{packId}/tandai-ditinjau', [PoApprovalController::class, 'tandaiSelisihPackagingDitinjau'])
            ->name('po.approval_center.selisih_packaging_review')
            ->middleware('role:SUPERADMIN,portal_selisih_review')
            ->whereNumber('packId');
        Route::get('po/approval-center/hutang', [\App\Http\Controllers\Gudang\ApprovalHutangController::class, 'index'])
            ->name('po.approval_center.hutang')
            ->middleware('role:SUPERADMIN,portal_hutang_view');
        Route::get('po/approval-center/hutang-bayar', [\App\Http\Controllers\Gudang\ApprovalBayarController::class, 'index'])
            ->name('po.approval_center.hutang_bayar')
            ->middleware('role:SUPERADMIN,portal_bayar_view,portal_bayar_approve');
        Route::post('po/approval-center/hutang-bayar/{id}/setujui', [\App\Http\Controllers\Gudang\ApprovalBayarController::class, 'setujui'])
            ->name('po.approval_center.hutang_bayar.setujui')
            ->middleware('role:SUPERADMIN,portal_bayar_approve');
        Route::post('po/approval-center/hutang-bayar/{id}/tolak', [\App\Http\Controllers\Gudang\ApprovalBayarController::class, 'tolak'])
            ->name('po.approval_center.hutang_bayar.tolak')
            ->middleware('role:SUPERADMIN,portal_bayar_approve');
        Route::get('po/approval-center/piutang', [\App\Http\Controllers\Gudang\ApprovalPiutangController::class, 'index'])
            ->name('po.approval_center.piutang')
            ->middleware('role:SUPERADMIN,portal_piutang_view');

        // Purchase Order (PO): Create & Manage (Berdasarkan izin 'po_create')
        Route::post('po/{id}/cancel', [PoController::class, 'cancel'])
            ->name('po.cancel')
            ->middleware('role:po_create');
        Route::post('po/{id}/force-close', [PoController::class, 'forceClose'])
            ->name('po.force_close')
            ->middleware('role:po_create');
        Route::get('po/ajax-check-no', [PoController::class, 'ajaxCheckPoNo'])
            ->name('po.ajax_check_no')
            ->middleware('role:po_create,po_edit,po_view');
        Route::get('po/create', [PoController::class, 'create'])
            ->name('po.create')
            ->middleware('role:po_create');
        Route::post('po', [PoController::class, 'store'])
            ->name('po.store')
            ->middleware('role:po_create');
        Route::get('po/{id}/edit', [PoController::class, 'edit'])
            ->name('po.edit')
            ->middleware('role:po_edit,po_create');
        Route::put('po/{id}', [PoController::class, 'update'])
            ->name('po.update')
            ->middleware('role:po_edit,po_create');
        Route::patch('po/{id}', [PoController::class, 'update']);
        Route::delete('po/{id}', [PoController::class, 'destroy'])
            ->name('po.destroy')
            ->middleware('role:po_delete');
        Route::get('po/{id}/export-pdf', [PoController::class, 'exportPdf'])
            ->name('po.export-pdf')
            ->middleware('role:po_view');
        Route::get('po/{id}/berita-acara', [PoController::class, 'beritaAcara'])
            ->name('po.berita_acara')
            ->middleware('role:po_view');
        Route::get('po/{id}/review', [PoApprovalController::class, 'review'])
            ->name('po.review')
            ->middleware('role:po_view');
        Route::post('po/{id}/resend-approval', [PoApprovalController::class, 'resendApprovalEmail'])
            ->name('po.resend_approval');
        Route::post('po/{id}/send-supplier', [PoApprovalController::class, 'sendToSupplier'])
            ->name('po.send_supplier')
            ->middleware('role:po_view,po_create,po_approve');
        Route::post('po/{id}/send-atasan-copy', [PoApprovalController::class, 'sendAtasanCopy'])
            ->name('po.send_atasan_copy');
        Route::post('po/{id}/approve-internal', [PoApprovalController::class, 'approveInternal'])
            ->name('po.approve_internal');
        Route::post('po/{id}/reject-internal', [PoApprovalController::class, 'rejectInternal'])
            ->name('po.reject_internal');
        Route::post('po/{id}/request-revision', [PoApprovalController::class, 'requestRevision'])
            ->name('po.request_revision');
        Route::resource('po', PoController::class)->only(['index', 'show'])->middleware('role:po_view');

        // Antrean Tiket QC Inbound -> Dialihkan terpadu ke Riwayat QC & Dokumen HACCP
        Route::get('qc-antrean', function () {
            return redirect()->route('qc.inbound.index', ['status_qc' => 'SIAP_GUDANG']);
        })->name('qc.antrean')->middleware('role:terima_view,terima_create,gudang,qc_view');
        Route::get('qc-antrean/{id}/haccp-cetak', [QcInboundController::class, 'gudangHaccpCetak'])
            ->name('qc.haccp_cetak')
            ->middleware('role:terima_view,terima_create,gudang,qc_view');

        // Barang Masuk (GRN / Inbound): Terima Barang & Batch (Berdasarkan izin 'terima_create')
        Route::get('terima/create', [TerimaBarangController::class, 'create'])
            ->name('terima.create')
            ->middleware('role:terima_create');
        Route::post('terima', [TerimaBarangController::class, 'store'])
            ->name('terima.store')
            ->middleware('role:terima_create');
        Route::get('terima/{terima}/edit', [TerimaBarangController::class, 'edit'])
            ->name('terima.edit')
            ->middleware('role:terima_edit,terima_create');
        Route::put('terima/{terima}', [TerimaBarangController::class, 'update'])
            ->name('terima.update')
            ->middleware('role:terima_edit,terima_create');
        Route::delete('terima/{terima}', [TerimaBarangController::class, 'destroy'])
            ->name('terima.destroy')
            ->middleware('role:terima_delete,terima_create');
        Route::get('terima/export-rekap-pdf', [TerimaBarangController::class, 'exportRekapPdf'])
            ->name('terima.export-rekap-pdf')
            ->middleware('role:terima_view');
        Route::get('terima/export-excel', [TerimaBarangController::class, 'exportExcel'])
            ->name('terima.export-excel')
            ->middleware('role:terima_view');
        Route::get('terima/download-template', [TerimaBarangController::class, 'downloadTemplate'])
            ->name('terima.download-template')
            ->middleware('role:terima_view');
        Route::post('terima/import-excel', [TerimaBarangController::class, 'importExcel'])
            ->name('terima.import-excel')
            ->middleware('role:terima_create');
        Route::get('terima/{id}/export-pdf', [TerimaBarangController::class, 'exportPdf'])
            ->name('terima.export-pdf')
            ->whereNumber('id')
            ->middleware('role:terima_view');
        Route::resource('terima', TerimaBarangController::class)
            ->only(['index', 'show'])
            ->whereNumber('terima')
            ->middleware('role:terima_view');

        // Penerimaan Kemasan Sirkular (Karton, Palet & Wadah Balikan Customer):
        Route::get('kemasan-sirkular/mobile', [\App\Http\Controllers\Gudang\KemasanSirkularController::class, 'mobileCreate'])
            ->name('kemasan-sirkular.mobile')
            ->middleware('role:terima_create,gudang');
        Route::get('kemasan-sirkular/pengeluaran-detail/{id}', [\App\Http\Controllers\Gudang\KemasanSirkularController::class, 'ajaxPengeluaranDetail'])
            ->name('kemasan-sirkular.ajax-pengeluaran-detail');
        Route::post('kemasan-sirkular/{id}/void', [\App\Http\Controllers\Gudang\KemasanSirkularController::class, 'void'])
            ->name('kemasan-sirkular.void')
            ->middleware('role:terima_create,gudang');
        Route::get('kemasan-sirkular/{id}/pdf', [\App\Http\Controllers\Gudang\KemasanSirkularController::class, 'exportPdf'])
            ->name('kemasan-sirkular.pdf')
            ->middleware('role:terima_view,gudang');
        Route::resource('kemasan-sirkular', \App\Http\Controllers\Gudang\KemasanSirkularController::class)
            ->except(['edit', 'update', 'destroy'])
            ->middleware('role:terima_view,gudang');

        // Retur Pembelian ke Supplier (Outbound Retur Cacat/Reject): (Berdasarkan izin 'retur_create')
        Route::get('retur/batches', [ReturPembelianController::class, 'getBatches'])
            ->name('retur.batches')
            ->middleware('role:retur_view,retur_create');
        Route::get('retur/supplier-summary', [ReturPembelianController::class, 'getSupplierSummary'])
            ->name('retur.supplier-summary')
            ->middleware('role:retur_view,retur_create');
        Route::get('retur/non-po-grns', [ReturPembelianController::class, 'getNonPoGrns'])
            ->name('retur.non-po-grns')
            ->middleware('role:retur_view,retur_create');
        Route::get('retur/grn-data/{id}', [ReturPembelianController::class, 'getGrnData'])
            ->name('retur.grn-data')
            ->middleware('role:retur_view,retur_create');
        Route::get('retur/po-data/{poId}', [ReturPembelianController::class, 'getPoData'])
            ->name('retur.po-data')
            ->middleware('role:retur_view,retur_create');
        Route::get('retur/open-replace', [ReturPembelianController::class, 'getOpenReplaceReturs'])
            ->name('retur.open_replace');
        Route::get('retur/export', [ReturPembelianController::class, 'exportCsv'])
            ->name('retur.export')
            ->middleware('role:retur_view,retur_create');
        Route::get('retur/create', [ReturPembelianController::class, 'create'])
            ->name('retur.create')
            ->middleware('role:retur_create');
        Route::post('retur', [ReturPembelianController::class, 'store'])
            ->name('retur.store')
            ->middleware('role:retur_create');
        Route::get('retur/{id}/edit', [ReturPembelianController::class, 'edit'])
            ->name('retur.edit')
            ->middleware('role:retur_edit,retur_create');
        Route::match(['put', 'patch'], 'retur/{id}', [ReturPembelianController::class, 'update'])
            ->name('retur.update')
            ->middleware('role:retur_edit,retur_create');
        Route::get('retur/{id}/berita-acara', [ReturPembelianController::class, 'beritaAcara'])
            ->name('retur.berita_acara')
            ->middleware('role:retur_view,retur_create');
        Route::post('retur/{id}/void', [ReturPembelianController::class, 'void'])
            ->name('retur.void')
            ->middleware('role:retur_delete');
        Route::post('retur/{id}/settle-refund', [ReturPembelianController::class, 'settleRefund'])
            ->name('retur.settle-refund')
            ->middleware('role:retur_create,hutang_create,bayar_create');
        Route::post('retur/{id}/lampiran', [ReturPembelianController::class, 'uploadLampiran'])
            ->name('retur.lampiran.upload')
            ->middleware('role:retur_create');
        Route::delete('retur/{id}/lampiran', [ReturPembelianController::class, 'deleteLampiran'])
            ->name('retur.lampiran.delete')
            ->middleware('role:retur_create');
        Route::resource('retur', ReturPembelianController::class)->only(['index', 'show'])->middleware('role:retur_view,retur_create');

        // Barang Keluar (Pemakaian Bahan Baku / Outbound): (Berdasarkan izin 'pemakaian_create')
        Route::get('pemakaian/batches', [PemakaianController::class, 'getBatches'])
            ->name('pemakaian.batches')
            ->middleware('role:pemakaian_view,pemakaian_create');
        Route::get('pemakaian/alokasi-resep', [PemakaianController::class, 'alokasiResepFifo'])
            ->name('pemakaian.alokasi-resep')
            ->middleware('role:pemakaian_view,pemakaian_create');
        Route::get('pemakaian/check-duplicate', [PemakaianController::class, 'checkDuplicate'])
            ->name('pemakaian.check-duplicate')
            ->middleware('role:pemakaian_view,pemakaian_create');
        Route::get('pemakaian/export-rekap-pdf', [PemakaianController::class, 'exportRekapPdf'])
            ->name('pemakaian.export-rekap-pdf')
            ->middleware('role:pemakaian_view');
        Route::get('pemakaian/export-excel', [PemakaianController::class, 'exportExcel'])
            ->name('pemakaian.export-excel')
            ->middleware('role:pemakaian_view');
        Route::get('pemakaian/download-template', [PemakaianController::class, 'downloadTemplate'])
            ->name('pemakaian.download-template')
            ->middleware('role:pemakaian_view');
        Route::post('pemakaian/import-excel', [PemakaianController::class, 'importExcel'])
            ->name('pemakaian.import-excel')
            ->middleware('role:pemakaian_create');
        Route::get('pemakaian/create', [PemakaianController::class, 'create'])
            ->name('pemakaian.create')
            ->middleware('role:pemakaian_create');
        Route::post('pemakaian', [PemakaianController::class, 'store'])
            ->name('pemakaian.store')
            ->middleware('role:pemakaian_create');
        Route::get('pemakaian/{id}/edit', [PemakaianController::class, 'edit'])
            ->name('pemakaian.edit')
            ->middleware('role:pemakaian_edit,SUPERADMIN');
        Route::put('pemakaian/{id}', [PemakaianController::class, 'update'])
            ->name('pemakaian.update')
            ->middleware('role:pemakaian_edit,SUPERADMIN');
        Route::post('pemakaian/{id}/post', [PemakaianController::class, 'postPemakaian'])
            ->name('pemakaian.post')
            ->middleware('role:pemakaian_verify,SUPERADMIN');
        Route::delete('pemakaian/{id}', [PemakaianController::class, 'destroy'])
            ->name('pemakaian.destroy')
            ->middleware('role:pemakaian_delete,SUPERADMIN');
        Route::get('pemakaian/{id}/export-pdf', [PemakaianController::class, 'exportPdf'])
            ->name('pemakaian.export-pdf')
            ->middleware('role:pemakaian_view');
        Route::resource('pemakaian', PemakaianController::class)->only(['index', 'show'])->middleware('role:pemakaian_view');

        // Transfer Antar-Gudang (Mutasi Stok Real-Time Antar Lokasi Simpan)
        Route::get('transfer/batches', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'getBatches'])
            ->name('transfer.batches')
            ->middleware('role:transfer_view,transfer_create,stok_view,gudang,pemakaian_view');
        Route::get('transfer/export', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'exportCsv'])
            ->name('transfer.export')
            ->middleware('role:transfer_view,transfer_create,stok_view,gudang');
        Route::get('transfer/create', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'create'])
            ->name('transfer.create')
            ->middleware('role:transfer_create,gudang,pemakaian_create');
        Route::post('transfer', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'store'])
            ->name('transfer.store')
            ->middleware('role:transfer_create,gudang,pemakaian_create');
        Route::post('transfer/{id}/receive', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'receive'])
            ->name('transfer.receive')
            ->middleware('role:transfer_create,gudang,pemakaian_create');
        Route::get('transfer/{id}/pdf', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'pdf'])
            ->name('transfer.pdf')
            ->middleware('role:transfer_view,transfer_create,stok_view,gudang,pemakaian_view');
        Route::post('transfer/{id}/void', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'void'])
            ->name('transfer.void')
            ->middleware('role:transfer_void,gudang,pemakaian_delete,SUPERADMIN');
        Route::get('transfer/{id}/return-data', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'returnData'])
            ->name('transfer.return_data')
            ->middleware('role:transfer_view,transfer_create,stok_view,gudang,pemakaian_view');
        Route::post('transfer/{id}/return', [\App\Http\Controllers\Gudang\TransferGudangController::class, 'storeReturn'])
            ->name('transfer.return_store')
            ->middleware('role:transfer_create,gudang,pemakaian_create');
        Route::resource('transfer', \App\Http\Controllers\Gudang\TransferGudangController::class)
            ->only(['index', 'show'])
            ->middleware('role:transfer_view,transfer_create,stok_view,gudang,pemakaian_view');

        // Monitoring Persediaan: Lacak Stok, Kartu Stok & Rekapitulasi Persediaan (Berdasarkan izin 'stok_view')
        Route::get('stok', [StokController::class, 'index'])->name('stok.index')->middleware('role:stok_view');
        Route::get('stok/export-excel', [StokController::class, 'exportExcel'])->name('stok.export-excel')->middleware('role:stok_view');
        Route::get('stok/export-pdf', [StokController::class, 'exportPdf'])->name('stok.export-pdf')->middleware('role:stok_view');
        Route::post('stok/batch/{id}/status', [StokController::class, 'updateBatchStatus'])->name('stok.batch-status')->middleware('role:stok_view,adjustment_create,gudang');
        Route::get('stok/rekap', [StokController::class, 'rekap'])->name('stok.rekap')->middleware('role:stok_view');
        Route::get('stok/rekap/export-excel', [StokController::class, 'exportRekapExcel'])->name('stok.rekap.export-excel')->middleware('role:stok_view');
        Route::get('stok/rekap/export-pdf', [StokController::class, 'exportRekapPdf'])->name('stok.rekap.export-pdf')->middleware('role:stok_view');
        Route::get('stok/ledger', [StokController::class, 'ledger'])->name('stok.ledger')->middleware('role:stok_view');
        Route::get('stok/ledger/export-excel', [StokController::class, 'exportLedgerExcel'])->name('stok.ledger.export-excel')->middleware('role:stok_view');
        Route::get('stok/ledger/export-pdf', [StokController::class, 'exportLedgerPdf'])->name('stok.ledger.export-pdf')->middleware('role:stok_view');
        Route::get('stok/rekonsiliasi', [StokController::class, 'rekonsiliasi'])->name('stok.rekonsiliasi')->middleware('role:stok_view,gudang');
        Route::get('stok/batch-detail/{batch_no}', [StokController::class, 'batchDetail'])->name('stok.batch-detail')->middleware('role:stok_view');

        // Penyesuaian Persediaan (Stock Adjustment / Opname)
        Route::get('adjustment/ajax-item-info', [AdjustmentController::class, 'ajaxItemInfo'])->name('adjustment.ajax-item-info')->middleware('role:adjustment_view,adjustment_create');
        Route::get('adjustment/ajax-barang-by-gudang', [AdjustmentController::class, 'ajaxBarangByGudang'])->name('adjustment.ajax-barang-by-gudang')->middleware('role:adjustment_view,adjustment_create');
        Route::get('adjustment/ajax-bulk-stok', [AdjustmentController::class, 'ajaxBulkStok'])->name('adjustment.ajax_bulk_stok')->middleware('role:adjustment_view,adjustment_create');
        Route::get('adjustment', [AdjustmentController::class, 'index'])->name('adjustment.index')->middleware('role:adjustment_view,adjustment_create');
        Route::get('adjustment/create', [AdjustmentController::class, 'create'])->name('adjustment.create')->middleware('role:adjustment_create');
        Route::post('adjustment', [AdjustmentController::class, 'store'])->name('adjustment.store')->middleware('role:adjustment_create');
        Route::get('adjustment/{id}/edit', [AdjustmentController::class, 'edit'])->name('adjustment.edit')->middleware('role:adjustment_create');
        Route::match(['put', 'patch'], 'adjustment/{id}', [AdjustmentController::class, 'update'])->name('adjustment.update')->middleware('role:adjustment_create');
        Route::get('adjustment/{id}', [AdjustmentController::class, 'show'])->name('adjustment.show')->middleware('role:adjustment_view,adjustment_create');
        Route::post('adjustment/{id}/approve', [AdjustmentController::class, 'approve'])->name('adjustment.approve')->middleware('role:adjustment_create,adjustment_void,adjustment_approve');
        Route::get('adjustment/{id}/worksheet-pdf', [AdjustmentController::class, 'worksheetPdf'])->name('adjustment.worksheet-pdf')->middleware('role:adjustment_view,adjustment_create');
        Route::post('adjustment/{id}/void', [AdjustmentController::class, 'void'])->name('adjustment.void')->middleware('role:adjustment_void');
    });

    // Produksi & HPP Harian (Sesuai Excel Asli PT Mirasa)
    Route::prefix('produksi')->name('produksi.')->middleware('role:produksi_view')->group(function () {
        Route::get('/', [ProduksiController::class, 'index'])->name('index');
        Route::get('/stok', [ProduksiStokController::class, 'index'])->name('stok.index');
        Route::get('/stok/ledger', [ProduksiStokController::class, 'ledger'])->name('stok.ledger');
        Route::get('/stok/batch-detail/{batch_no}', [ProduksiStokController::class, 'batchDetail'])->name('stok.batch-detail');
        Route::get('/rekap', [ProduksiController::class, 'rekap'])->name('rekap');
        Route::get('/export-hasil', [ProduksiController::class, 'exportHasilProduksi'])->name('export-hasil');
        Route::get('/download-template', [ProduksiController::class, 'downloadHasilTemplate'])->name('download-template');
        Route::post('/import-excel', [ProduksiController::class, 'importHasilProduksi'])->name('import-excel')->middleware('role:produksi_create');
        Route::get('/export-rekap-excel', [ProduksiController::class, 'exportRekapExcel'])->name('export-rekap-excel');
        Route::get('/export-rekap-pdf', [ProduksiController::class, 'exportRekapPdf'])->name('export-rekap-pdf');
        Route::get('/download-rekap-template', [ProduksiController::class, 'downloadRekapTemplate'])->name('download-rekap-template');
        Route::post('/import-rekap-excel', [ProduksiController::class, 'importRekapExcel'])->name('import-rekap-excel')->middleware('role:produksi_create');
        Route::get('/cng-monitoring', [ProduksiController::class, 'cngMonitoringPage'])->name('cng-monitoring');
        Route::get('/adjust-utilitas', [ProduksiController::class, 'adjustUtilitasPage'])->name('adjust-utilitas');
        Route::post('/adjust-utilitas', [ProduksiController::class, 'adjustUtilitas'])->name('adjust-utilitas.store')->middleware('role:produksi_create');
        Route::get('/adjust-cng-harian', [ProduksiController::class, 'adjustCngHarianPage'])->name('adjust-cng-harian');
        Route::post('/adjust-cng-harian', [ProduksiController::class, 'adjustCngHarianStore'])->name('adjust-cng-harian.store')->middleware('role:produksi_create');

        // Kalkulasi HPP Produksi (Tahap 3 - Khusus Bagian Keuangan / Costing)
        Route::get('/hpp/create', [ProduksiController::class, 'createHpp'])->name('hpp.create')->middleware('role:produksi_create');
        Route::get('/hpp/kalkulasi', fn(\Illuminate\Http\Request $r) => redirect()->route('produksi.hpp.create', $r->all()))->name('hpp.kalkulasi');
        Route::get('/hpp/produksi-data/{id}', [ProduksiController::class, 'getProduksiDataForHpp'])->name('hpp.produksi-data');
        Route::post('/hpp/store', [ProduksiController::class, 'storeHpp'])->name('hpp.store')->middleware('role:produksi_create');
        Route::get('/hpp/{id}', [ProduksiController::class, 'showHpp'])->name('hpp.show')->whereNumber('id');
        Route::get('/hpp/{id}/terpadu', [ProduksiController::class, 'showHppTerpadu'])->name('hpp.terpadu')->whereNumber('id');
        Route::post('/hpp/{id}/restore-initial', [ProduksiController::class, 'restoreInitial'])->name('hpp.restore-initial')->middleware('role:produksi_create')->whereNumber('id');

        Route::get('/create', [ProduksiController::class, 'create'])->name('create')->middleware('role:produksi_create');
        Route::post('/', [ProduksiController::class, 'store'])->name('store')->middleware('role:produksi_create');
        Route::get('/mobile', [ProduksiController::class, 'mobileCreate'])->name('mobile')->middleware('role:produksi_create');
        Route::post('/mobile', [ProduksiController::class, 'mobileStore'])->name('mobile.store')->middleware('role:produksi_create');
        Route::get('/mobile/match-spk', [ProduksiController::class, 'mobileMatchSpk'])->name('mobile.match-spk')->middleware('role:produksi_create');
        Route::get('/mobile/riwayat', [ProduksiController::class, 'mobileRiwayat'])->name('mobile.riwayat')->middleware('role:produksi_create');
        Route::get('/mobile/check-duplicate', [ProduksiController::class, 'mobileCheckDuplicate'])->name('mobile.check-duplicate')->middleware('role:produksi_create');
        Route::get('/rework', [ProduksiController::class, 'reworkIndex'])->name('rework.index')->middleware('role:produksi_view,produksi_create');
        Route::get('/rework/create', [ProduksiController::class, 'createRework'])->name('rework.create')->middleware('role:produksi_create');
        Route::get('/ajax-batches-rework', [ProduksiController::class, 'ajaxBatchesRework'])->name('ajax-batches-rework');
        Route::post('/rework', [ProduksiController::class, 'storeRework'])->name('rework.store')->middleware('role:produksi_create');
        Route::get('/pakai-data/{pakaiId}', [ProduksiController::class, 'getPakaiData'])->name('pakai-data');
        Route::get('/next-karton', [ProduksiController::class, 'getNextKarton'])->name('next-karton');
        Route::get('/sync-karyawan', [ProduksiController::class, 'getKaryawanDataByDate'])->name('sync-karyawan');
        Route::get('/kurs-jisdor', [ProduksiController::class, 'getKursJisdor'])->name('kurs-jisdor');
        Route::get('/{id}', [ProduksiController::class, 'show'])->name('show')->whereNumber('id');
        Route::get('/{id}/edit', [ProduksiController::class, 'edit'])->name('edit')->whereNumber('id')->middleware('role:produksi_create');
        Route::put('/{id}', [ProduksiController::class, 'update'])->name('update')->whereNumber('id')->middleware('role:produksi_create');
        Route::post('/{id}/assign-batch', [ProduksiController::class, 'assignBatch'])->name('assign-batch')->middleware('role:produksi_create')->whereNumber('id');
        Route::post('/{id}/verifikasi-semua', [ProduksiController::class, 'verifikasiSemua'])->name('verifikasi-semua')->whereNumber('id');
        Route::post('/{id}/verifikasi-item/{outputId}', [ProduksiController::class, 'verifikasiItem'])->name('verifikasi-item')->whereNumber('id')->whereNumber('outputId');
        Route::post('/{id}/koreksi-grade/{outputId}', [ProduksiController::class, 'koreksiGradeOutput'])->name('koreksi-grade')->whereNumber('id')->whereNumber('outputId');
        Route::get('/{id}/adjust', [ProduksiController::class, 'adjustPage'])->name('adjust')->middleware('role:produksi_create')->whereNumber('id');
        Route::post('/{id}/adjust-hpp', [ProduksiController::class, 'adjustHpp'])->name('adjust-hpp')->middleware('role:produksi_create')->whereNumber('id');
        Route::get('/{id}/cetak-stiker', [ProduksiController::class, 'cetakStiker'])->name('cetak-stiker')->whereNumber('id');
        Route::delete('/{id}', [ProduksiController::class, 'destroy'])->name('destroy')->middleware('role:produksi_create')->whereNumber('id');

        // Pengemasan Barang Jadi & HPP (Packaging)
        Route::get('/packaging/hpp/create', [PackagingController::class, 'createHpp'])->name('packaging.hpp.create')->middleware('role:produksi_create');
        Route::get('/packaging/hpp/daily-data', [PackagingController::class, 'getDailyPackagingDataForHpp'])->name('packaging.hpp.daily-data');
        Route::get('/packaging/hpp/packaging-data/{id}', [PackagingController::class, 'getPackagingDataForHpp'])->name('packaging.hpp.packaging-data');
        Route::post('/packaging/hpp/store', [PackagingController::class, 'storeHpp'])->name('packaging.hpp.store')->middleware('role:produksi_create');
        Route::get('/packaging/ajax-bom-preview', [PackagingController::class, 'ajaxBomPreview'])->name('packaging.ajax-bom-preview');
        Route::get('/packaging/ajax-produksi-details', [PackagingController::class, 'ajaxProduksiDetails'])->name('packaging.ajax-produksi-details');
        Route::get('/packaging/ajax-pakai-details', [PackagingController::class, 'ajaxPakaiDetails'])->name('packaging.ajax-pakai-details');
        Route::get('/packaging', [PackagingController::class, 'index'])->name('packaging.index');
        Route::get('/packaging/floor-stock/ledger', [PackagingController::class, 'floorStockLedger'])->name('packaging.floor-stock-ledger');
        Route::post('/packaging/floor-stock/dispose', [PackagingController::class, 'disposeMaterialBuffer'])->name('packaging.floor-stock.dispose');
        Route::get('/packaging/export-excel', [PackagingController::class, 'exportExcel'])->name('packaging.export-excel');
        Route::get('/packaging/download-template', [PackagingController::class, 'downloadTemplate'])->name('packaging.download-template');
        Route::post('/packaging/import-excel', [PackagingController::class, 'importExcel'])->name('packaging.import-excel')->middleware('role:produksi_create');
        Route::get('/packaging/rekap', [PackagingController::class, 'rekap'])->name('packaging.rekap');
        Route::get('/packaging/export-rekap-excel', [PackagingController::class, 'exportRekapExcel'])->name('packaging.export-rekap-excel');
        Route::get('/packaging/export-rekap-pdf', [PackagingController::class, 'exportRekapPdf'])->name('packaging.export-rekap-pdf');
        Route::get('/packaging/catatan-operator', [PackagingController::class, 'catatanOperator'])->name('packaging.catatan-operator');
        Route::get('/packaging/catatan-operator/{id}', [PackagingController::class, 'showCatatanOperator'])->name('packaging.catatan-operator.show')->whereNumber('id');
        Route::get('/packaging/create', [PackagingController::class, 'create'])->name('packaging.create')->middleware('role:produksi_create');
        Route::post('/packaging', [PackagingController::class, 'store'])->name('packaging.store')->middleware('role:produksi_create');
        Route::get('/packaging/{id}', [PackagingController::class, 'show'])->name('packaging.show')->whereNumber('id');
        Route::get('/packaging/{id}/hpp', [PackagingController::class, 'showHpp'])->name('packaging.show-hpp')->whereNumber('id');
        Route::get('/packaging/{id}/hpp-terpadu', [PackagingController::class, 'showHppTerpadu'])->name('packaging.hpp.terpadu')->whereNumber('id');
        Route::get('/packaging/{id}/adjust', [PackagingController::class, 'adjustPage'])->name('packaging.adjust')->middleware('role:produksi_create')->whereNumber('id');
        Route::post('/packaging/{id}/adjust-hpp', [PackagingController::class, 'adjustHpp'])->name('packaging.adjust-hpp')->middleware('role:produksi_create')->whereNumber('id');
        Route::post('/packaging/{id}/finalize-hpp', [PackagingController::class, 'finalizeHpp'])->name('packaging.finalize-hpp')->middleware('role:produksi_create')->whereNumber('id');
        Route::post('/packaging/{id}/verifikasi', [PackagingController::class, 'verifikasi'])->name('packaging.verifikasi')->whereNumber('id');
        Route::post('/packaging/{id}/void', [PackagingController::class, 'void'])->name('packaging.void')->middleware('role:produksi_create')->whereNumber('id');
    });

    // Laporan Pengemasan Lapangan (Mobile-First Operator HP & Admin Office)
    Route::prefix('produksi')->name('produksi.')->group(function () {
        Route::get('/packaging/mobile', [PackagingOperatorController::class, 'create'])->name('packaging.mobile');
        Route::post('/packaging/mobile', [PackagingOperatorController::class, 'store'])->name('packaging.mobile.store');
        Route::get('/packaging/mobile/riwayat', [PackagingOperatorController::class, 'index'])->name('packaging.mobile.index');
        Route::get('/packaging/mobile/{id}', [PackagingOperatorController::class, 'show'])->name('packaging.mobile.show')->whereNumber('id');
        Route::get('/packaging/ajax-unprocessed-laporan', [PackagingOperatorController::class, 'ajaxUnprocessed'])->name('packaging.ajax-unprocessed-laporan');
        Route::get('/packaging/ajax-match-bppb', [PackagingController::class, 'ajaxMatchBppb'])->name('packaging.ajax-match-bppb');
        Route::get('/packaging/ajax-material-buffer', [PackagingController::class, 'ajaxMaterialBuffer'])->name('packaging.ajax-material-buffer');
        Route::get('/packaging/ajax-buffer-status', [PackagingController::class, 'ajaxBufferStatus'])->name('packaging.ajax-buffer-status');
    });

    // Quality Control (QC) Inbound Bahan Baku (Mobile-First / Google Form Style)
    Route::prefix('qc')->name('qc.')->group(function () {
        Route::get('inbound/ajax-open-pos', [QcInboundController::class, 'ajaxOpenPoList'])->name('inbound.ajax_open_pos');
        Route::get('inbound/siap-gudang', [QcInboundController::class, 'getSiapGudang'])->name('inbound.siap_gudang');
        Route::get('inbound/ticket-data/{id}', [QcInboundController::class, 'getTicketData'])->name('inbound.ticket_data');
        Route::get('inbound/pengujian-2', [QcInboundController::class, 'createPengujian2'])->name('inbound.create_pengujian_2')->middleware('role:qc_mobile_create,qc_create');
        Route::post('inbound/pengujian-2', [QcInboundController::class, 'storePengujian2'])->name('inbound.store_pengujian_2')->middleware('role:qc_mobile_create,qc_create');
        Route::get('inbound/create', [QcInboundController::class, 'create'])->name('inbound.create')->middleware('role:qc_mobile_create,qc_create');
        Route::post('inbound', [QcInboundController::class, 'store'])->name('inbound.store')->middleware('role:qc_mobile_create,qc_create');
        Route::get('inbound/{id}/edit', [QcInboundController::class, 'edit'])->name('inbound.edit')->middleware('role:qc_mobile_edit,qc_web_edit,qc_edit');
        Route::put('inbound/{id}', [QcInboundController::class, 'update'])->name('inbound.update')->middleware('role:qc_mobile_edit,qc_web_edit,qc_edit');
        Route::delete('inbound/{id}', [QcInboundController::class, 'destroy'])->name('inbound.destroy')->middleware('role:qc_mobile_delete,qc_web_delete,qc_delete');
        Route::get('inbound/{id}/berita-acara', [QcInboundController::class, 'beritaAcara'])->name('inbound.berita_acara')->middleware('role:qc_web_view,qc_view');
        Route::post('inbound/{id}/uji-goreng', [QcInboundController::class, 'updateUjiGoreng'])->name('inbound.update_uji_goreng')->middleware('role:qc_mobile_create,qc_create');
        Route::resource('inbound', QcInboundController::class)->only(['index', 'show'])->names('inbound')->middleware('role:qc_mobile_view,qc_web_view,qc_view');
    });

    // Modul Transaksi Penjualan (PO Penjualan / Sales Order)
    Route::prefix('penjualan')->name('penjualan.')->group(function () {
        // Modul Penjualan Langsung Pabrik (Direct Sales - Non-PO & Potong Stok Instan)
        Route::prefix('langsung')->name('langsung.')->group(function () {
            Route::get('/', [DirectSalesController::class, 'index'])->name('index');
            Route::get('/export-excel', [DirectSalesController::class, 'exportExcel'])->name('export-excel');
            Route::get('/create', [DirectSalesController::class, 'create'])->name('create');
            Route::post('/', [DirectSalesController::class, 'store'])->name('store');
            Route::get('/{id}', [DirectSalesController::class, 'show'])->name('show')->whereNumber('id');
            Route::get('/{id}/cetak-nota', [DirectSalesController::class, 'cetakNota'])->name('cetak-nota')->whereNumber('id');
        });

        // Modul Penjualan Bahan Penolong, Kemasan & Bumbu (Non-Core Sales)
        Route::prefix('bahan-penolong')->name('bahan-penolong.')->group(function () {
            Route::get('/', [PenjualanBahanPenolongController::class, 'index'])->name('index');
            Route::get('/export-excel', [PenjualanBahanPenolongController::class, 'exportExcel'])->name('export-excel');
            Route::get('/create', [PenjualanBahanPenolongController::class, 'create'])->name('create');
            Route::post('/', [PenjualanBahanPenolongController::class, 'store'])->name('store');
            Route::get('/{id}', [PenjualanBahanPenolongController::class, 'show'])->name('show')->whereNumber('id');
            Route::get('/{id}/cetak-nota', [PenjualanBahanPenolongController::class, 'cetakNota'])->name('cetak-nota')->whereNumber('id');
        });

        Route::get('so/{id}/ajax-detail', [SoController::class, 'ajaxDetail'])->name('so.ajax-detail');
        Route::get('so/{id}/export-faktur', [SoController::class, 'exportFakturPdf'])->name('so.export-faktur');
        Route::get('so/{id}/export-surat-jalan', [SoController::class, 'exportSuratJalanPdf'])->name('so.export-surat-jalan');
        Route::post('so/{id}/update-armada', [SoController::class, 'updateArmada'])->name('so.update-armada');
        Route::post('so/{id}/confirm-delivery', [SoController::class, 'confirmDelivery'])->name('so.confirm-delivery');
        Route::post('so/{id}/void-delivery', [SoController::class, 'voidDelivery'])->name('so.void-delivery');
        Route::post('so/{id}/record-payment', [SoController::class, 'recordPayment'])->name('so.record-payment');
        Route::post('so/{id}/retur', [SoController::class, 'storeReturn'])->name('so.retur');
        Route::post('so/retur/{returId}/void', [SoController::class, 'voidReturn'])->name('so.retur-void');
        Route::post('so/{id}/cancel', [SoController::class, 'cancel'])->name('so.cancel');
        Route::post('so/{id}/resubmit', [SoController::class, 'resubmit'])->name('so.resubmit');
        Route::get('so/ajax/stock-check', [SoController::class, 'ajaxStockCheck'])->name('so.ajax.stock-check');
        Route::get('so/ajax/generate-faktur-no', [SoController::class, 'ajaxGenerateFakturNo'])->name('so.ajax.generate-faktur-no');
        Route::get('so/ajax/customer-top-check', [SoController::class, 'ajaxCustomerTopCheck'])->name('so.ajax.customer-top-check');
        Route::get('so/export-excel', [SoController::class, 'exportExcel'])->name('so.export-excel');
        Route::resource('so', SoController::class);

        // Modul Pengeluaran Barang / Surat Jalan (Gudang FG - Outbound Delivery)
        Route::get('pengeluaran/create-sample', [PengeluaranBarangController::class, 'createSample'])->name('pengeluaran.create-sample');
        Route::post('pengeluaran/store-sample', [PengeluaranBarangController::class, 'storeSample'])->name('pengeluaran.store-sample');
        Route::get('pengeluaran/ajax-so-detail/{id}', [PengeluaranBarangController::class, 'ajaxSoDetail'])->name('pengeluaran.ajax-so-detail');
        Route::get('pengeluaran/{id}/export-pdf', [PengeluaranBarangController::class, 'exportPdf'])->name('pengeluaran.export-pdf');
        Route::get('pengeluaran/{id}/picking-list', [PengeluaranBarangController::class, 'exportPickingList'])->name('pengeluaran.picking-list');
        Route::post('pengeluaran/{id}/void', [PengeluaranBarangController::class, 'void'])->name('pengeluaran.void');
        Route::post('pengeluaran/{id}/correct-batch', [PengeluaranBarangController::class, 'correctBatch'])->name('pengeluaran.correct-batch');
        Route::resource('pengeluaran', PengeluaranBarangController::class)->except(['edit', 'update', 'destroy']);

        // Modul Faktur Penjualan (Commercial Invoice & AR Recognition)
        Route::get('faktur/ajax-surat-jalan-detail/{id}', [FakturPenjualanController::class, 'ajaxSuratJalanDetail'])->name('faktur.ajax-surat-jalan-detail');
        Route::get('faktur/{id}/export-pdf', [FakturPenjualanController::class, 'exportPdf'])->name('faktur.export-pdf');
        Route::post('faktur/{id}/record-payment', [FakturPenjualanController::class, 'recordPayment'])->name('faktur.record-payment');
        Route::post('faktur/{id}/mark-macet', [FakturPenjualanController::class, 'markMacet'])->name('faktur.mark-macet');
        Route::post('faktur/{id}/restore-macet', [FakturPenjualanController::class, 'restoreMacet'])->name('faktur.restore-macet');
        Route::post('faktur/{id}/void', [FakturPenjualanController::class, 'void'])->name('faktur.void');
        Route::resource('faktur', FakturPenjualanController::class)->except(['edit', 'update', 'destroy']);

        // Rekapitulasi Terpusat Retur Penjualan (Customer Returns)
        Route::get('retur', [SoReturController::class, 'index'])->name('retur.index');
        Route::get('retur/create', [SoReturController::class, 'create'])->name('retur.create');
        Route::get('retur/export-excel', [SoReturController::class, 'exportExcel'])->name('retur.export-excel');
        Route::post('retur', [SoReturController::class, 'store'])->name('retur.store');
        Route::get('retur/so-data/{id}', [SoReturController::class, 'getSoData'])->name('retur.so-data');
        Route::get('retur/{id}/edit', [SoReturController::class, 'edit'])->name('retur.edit');
        Route::match(['put', 'patch'], 'retur/{id}', [SoReturController::class, 'update'])->name('retur.update');
        Route::get('retur/{id}', [SoReturController::class, 'show'])->name('retur.show');
        Route::get('retur/{id}/berita-acara-pemusnahan', [SoReturController::class, 'beritaAcaraPemusnahanWeb'])->name('retur.berita-acara-pemusnahan');
        Route::get('retur/{id}/export-pdf', [SoReturController::class, 'exportPdf'])->name('retur.export-pdf');
        Route::get('retur/{id}/export-pemusnahan-pdf', [SoReturController::class, 'exportPemusnahanPdf'])->name('retur.export-pemusnahan-pdf');
        Route::post('retur/{id}/void', [SoReturController::class, 'void'])->name('retur.void');
        Route::post('retur/{id}/settle-refund', [SoReturController::class, 'settleRefund'])->name('retur.settle-refund');

        // Modul Rekapitulasi & Analisis Laporan Penjualan (PO & Non-PO)
        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [LaporanPenjualanController::class, 'index'])->name('index');
            Route::get('/export-pdf', [LaporanPenjualanController::class, 'exportPdf'])->name('export-pdf');
            Route::get('/export-excel', [LaporanPenjualanController::class, 'exportExcel'])->name('export-excel');
        });
    });

    // Modul Keuangan: Hutang Usaha (AP), Pelunasan Kas Keluar & Rekening Bank
    Route::prefix('keuangan')->name('keuangan.')->group(function () {
        // 1. Hutang Usaha & Tagihan Pembelian (AP)
        Route::get('hutang/ajax-unbilled-grn', [HutangController::class, 'ajaxUnbilledGrn'])->name('hutang.ajax-unbilled-grn')->middleware('role:hutang_view,hutang_create');
        Route::get('hutang/ajax-gas-summary', [HutangController::class, 'ajaxGasSummary'])->name('hutang.ajax-gas-summary')->middleware('role:hutang_view,hutang_create');
        Route::get('hutang/create-gas', [HutangController::class, 'createGas'])->name('hutang.create_gas')->middleware('role:hutang_create');
        Route::post('hutang/store-gas', [HutangController::class, 'storeGas'])->name('hutang.store_gas')->middleware('role:hutang_create');
        Route::patch('hutang/{id}/update-tempo', [HutangController::class, 'updateTempo'])->name('hutang.update-tempo')->middleware('role:hutang_create');
        Route::get('hutang', [HutangController::class, 'index'])->name('hutang.index')->middleware('role:hutang_view,hutang_create');
        Route::get('hutang/export', [HutangController::class, 'export'])->name('hutang.export')->middleware('role:hutang_view,hutang_create');
        Route::get('hutang/create', [HutangController::class, 'create'])->name('hutang.create')->middleware('role:hutang_create');
        Route::post('hutang', [HutangController::class, 'store'])->name('hutang.store')->middleware('role:hutang_create');
        Route::get('hutang/{id}/edit', [HutangController::class, 'edit'])->name('hutang.edit')->middleware('role:hutang_create');
        Route::put('hutang/{id}', [HutangController::class, 'update'])->name('hutang.update')->middleware('role:hutang_create');
        Route::get('hutang/{hutang}', [HutangController::class, 'show'])->name('hutang.show')->middleware('role:hutang_view,hutang_create');
        Route::delete('hutang/{hutang}', [HutangController::class, 'destroy'])->name('hutang.destroy')->middleware('role:hutang_delete');

        // 2. Pelunasan Hutang & Kas Keluar (Bukti Kas Keluar - BKK)
        Route::get('bayar/export-csv', [BayarHutangController::class, 'exportCsv'])->name('bayar.export_csv')->middleware('role:bayar_hutang_view,bayar_hutang_create');
        Route::get('bayar/hutang-supplier/{supplierId}', [BayarHutangController::class, 'hutangBySupplier'])->name('bayar.hutang_supplier')->middleware('role:bayar_hutang_create,bayar_hutang_pengajuan_edit');
        Route::post('bayar/{id}/void', [BayarHutangController::class, 'void'])->name('bayar.void')->middleware('role:bayar_hutang_void');
        Route::get('bayar/pengajuan/{id}/edit', [BayarHutangController::class, 'editPengajuan'])->name('bayar.pengajuan.edit')->middleware('role:bayar_hutang_pengajuan_edit');
        Route::put('bayar/pengajuan/{id}', [BayarHutangController::class, 'updatePengajuan'])->name('bayar.pengajuan.update')->middleware('role:bayar_hutang_pengajuan_edit');
        Route::post('bayar/pengajuan/{id}/batal', [BayarHutangController::class, 'batalPengajuan'])->name('bayar.pengajuan.batal')->middleware('role:bayar_hutang_pengajuan_batal');
        Route::get('bayar', [BayarHutangController::class, 'index'])->name('bayar.index')->middleware('role:bayar_hutang_view,bayar_hutang_create,bayar_hutang_pengajuan_edit,bayar_hutang_pengajuan_batal');
        Route::get('bayar/create', [BayarHutangController::class, 'create'])->name('bayar.create')->middleware('role:bayar_hutang_create');
        Route::post('bayar', [BayarHutangController::class, 'store'])->name('bayar.store')->middleware('role:bayar_hutang_create');
        Route::get('bayar/{id}', [BayarHutangController::class, 'show'])->name('bayar.show')->middleware('role:bayar_hutang_view,bayar_hutang_create');

        // 2b. Kas Keluar Operasional (BKK Pengeluaran Langsung / Non-Hutang)
        Route::get('kas-keluar', [KasKeluarController::class, 'index'])->name('kas_keluar.index')->middleware('role:bayar_hutang_view,bayar_hutang_create');
        Route::get('kas-keluar/create', [KasKeluarController::class, 'create'])->name('kas_keluar.create')->middleware('role:bayar_hutang_create');
        Route::post('kas-keluar', [KasKeluarController::class, 'store'])->name('kas_keluar.store')->middleware('role:bayar_hutang_create');
        Route::get('kas-keluar/{id}', [KasKeluarController::class, 'show'])->name('kas_keluar.show')->middleware('role:bayar_hutang_view,bayar_hutang_create');
        Route::post('kas-keluar/{id}/void', [KasKeluarController::class, 'void'])->name('kas_keluar.void')->middleware('role:bayar_hutang_void');

        // 2c. Verifikasi Jurnal Faktur Pembelian & Penjualan ke Jurnal Umum
        Route::get('verifikasi-jurnal', [VerifikasiJurnalController::class, 'index'])->name('verifikasi_jurnal.index')->middleware('role:jurnal_view,jurnal_create');
        Route::get('verifikasi-jurnal/faktur/{id}/preview', [VerifikasiJurnalController::class, 'previewFaktur'])->name('verifikasi_jurnal.faktur_preview')->middleware('role:jurnal_view,jurnal_create,coa_manage');
        Route::post('verifikasi-jurnal/faktur/{id}', [VerifikasiJurnalController::class, 'verifikasiFaktur'])->name('verifikasi_jurnal.faktur')->middleware('role:jurnal_create,coa_manage');
        Route::post('verifikasi-jurnal/faktur-batch', [VerifikasiJurnalController::class, 'verifikasiFakturBatch'])->name('verifikasi_jurnal.faktur.batch')->middleware('role:jurnal_create,coa_manage');
        Route::get('verifikasi-jurnal/penjualan/{id}/preview', [VerifikasiJurnalController::class, 'previewPenjualan'])->name('verifikasi_jurnal.penjualan_preview')->middleware('role:jurnal_view,jurnal_create,coa_manage');
        Route::post('verifikasi-jurnal/penjualan/{id}', [VerifikasiJurnalController::class, 'verifikasiPenjualan'])->name('verifikasi_jurnal.penjualan')->middleware('role:jurnal_create,coa_manage');
        Route::post('verifikasi-jurnal/penjualan-batch', [VerifikasiJurnalController::class, 'verifikasiPenjualanBatch'])->name('verifikasi_jurnal.penjualan.batch')->middleware('role:jurnal_create,coa_manage');

        // 3. Kas & Rekening Bank
        Route::get('kas-bank/rekening-koran', [KasBankController::class, 'rekeningKoran'])->name('kas_bank.rekening_koran')->middleware('role:kas_bank_view');
        Route::get('kas-bank/mutasi', [KasBankController::class, 'mutasi'])->name('kas_bank.mutasi')->middleware('role:kas_bank_view');
        Route::get('kas-bank', [KasBankController::class, 'index'])->name('kas_bank.index')->middleware('role:kas_bank_view');
        Route::post('kas-bank', [KasBankController::class, 'store'])->name('kas_bank.store')->middleware('role:kas_bank_manage');
        Route::put('kas-bank/{id}', [KasBankController::class, 'update'])->name('kas_bank.update')->middleware('role:kas_bank_manage');
        Route::delete('kas-bank/{id}', [KasBankController::class, 'destroy'])->name('kas_bank.destroy')->middleware('role:kas_bank_manage');
        Route::post('kas-bank/transfer', [KasBankController::class, 'transfer'])->name('kas_bank.transfer')->middleware('role:kas_bank_manage');
        Route::post('kas-bank/penyesuaian', [KasBankController::class, 'penyesuaian'])->name('kas_bank.penyesuaian')->middleware('role:kas_bank_manage');

        // 4. Penerimaan Kas & Bank (Bukti Kas Masuk - BKM)
        Route::post('kas-masuk/{id}/void', [KasMasukController::class, 'void'])->name('kas_masuk.void')->middleware('role:kas_masuk_void');
        Route::post('kas-masuk/{id}/verifikasi-jurnal', [KasMasukController::class, 'verifikasiJurnal'])->name('kas_masuk.verifikasi_jurnal')->middleware('role:jurnal_create,coa_manage,kas_masuk_view');
        Route::resource('kas-masuk', KasMasukController::class)->names('kas_masuk')->only(['index', 'create', 'store', 'show']);

        // 4b. Pelunasan Piutang Usaha (Bukti Kas Masuk AR - BKM)
        Route::get('bayar-piutang/export-csv', [BayarPiutangController::class, 'exportCsv'])->name('bayar_piutang.export_csv')->middleware('role:bayar_piutang_view,bayar_hutang_view');
        Route::get('bayar-piutang/faktur-customer/{customerId}', [BayarPiutangController::class, 'getFakturCustomer'])->name('bayar_piutang.faktur_customer')->middleware('role:bayar_piutang_view,bayar_piutang_create,bayar_hutang_view,bayar_hutang_create');
        Route::post('bayar-piutang/{id}/void', [BayarPiutangController::class, 'void'])->name('bayar_piutang.void')->middleware('role:bayar_piutang_void,bayar_hutang_void');
        Route::resource('bayar-piutang', BayarPiutangController::class)->names('bayar_piutang')->parameters(['bayar-piutang' => 'id'])->only(['index', 'create', 'store', 'show'])->middleware('role:bayar_piutang_view,bayar_piutang_create,bayar_hutang_view,bayar_hutang_create');

        // 5. Bagan Akun (Chart of Accounts / COA)
        Route::resource('coa', CoaController::class)->only(['index'])->middleware('role:coa_view,coa_manage');
        Route::resource('coa', CoaController::class)->only(['store', 'update', 'destroy'])->middleware('role:coa_manage');

        // 6. Jurnal Umum (General Journal Ledger)
        Route::get('jurnal', [JurnalController::class, 'index'])->name('jurnal.index')->middleware('role:jurnal_view,jurnal_create');
        Route::get('jurnal/create', [JurnalController::class, 'create'])->name('jurnal.create')->middleware('role:jurnal_create');
        Route::post('jurnal', [JurnalController::class, 'store'])->name('jurnal.store')->middleware('role:jurnal_create');
        Route::get('jurnal/{jurnal}', [JurnalController::class, 'show'])->name('jurnal.show')->middleware('role:jurnal_view,jurnal_create');

        // 7. Buku Besar Interaktif (Interactive General Ledger)
        Route::get('buku-besar', [BukuBesarController::class, 'index'])
            ->name('buku_besar.index')
            ->middleware('role:jurnal_view,jurnal_create,coa_view,coa_manage,laporan_keuangan_view');

        // 8. Laporan Keuangan Komprehensif (Financial Statements)
        Route::prefix('laporan')->name('laporan.')->middleware('role:laporan_keuangan_view,jurnal_view,jurnal_create,coa_view,coa_manage')->group(function () {
            Route::get('/', [LaporanKeuanganController::class, 'index'])->name('index');
            Route::get('laba-rugi', [LaporanKeuanganController::class, 'labaRugi'])->name('laba_rugi');
            Route::get('neraca', [LaporanKeuanganController::class, 'neraca'])->name('neraca');
            Route::get('neraca-saldo', [LaporanKeuanganController::class, 'neracaSaldo'])->name('neraca_saldo');
            Route::get('arus-kas', [LaporanKeuanganController::class, 'arusKas'])->name('arus_kas');
        });

        // 10. Pengaturan Pemetaan Akun Jurnal Otomatis
        Route::get('pengaturan-jurnal', [PengaturanJurnalController::class, 'index'])
            ->name('pengaturan_jurnal.index')
            ->middleware('role:coa_view,coa_manage,jurnal_view,jurnal_create');
        Route::post('pengaturan-jurnal', [PengaturanJurnalController::class, 'update'])
            ->name('pengaturan_jurnal.update')
            ->middleware('role:coa_manage,jurnal_create');
    });
});

Route::get('/webhook/whatsapp',  [WhatsAppWebhookController::class, 'verifikasi']);
Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'terima']);
