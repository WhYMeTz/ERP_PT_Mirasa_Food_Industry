<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Services\Penjualan\LaporanPenjualanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanPenjualanController extends Controller
{
    public function __construct(
        protected LaporanPenjualanService $laporanService
    ) {}

    /**
     * Kumpulkan seluruh data laporan penjualan (digunakan bersama oleh ERP Operasional & Portal Atasan)
     */
    protected function buildReportData(Request $request): array
    {
        $preset = $request->input('preset');
        if (!$preset) {
            $hasThisMonth = \App\Models\Penjualan\DatSoHdr::where('deleted_st', false)
                ->whereDate('so_tgl', '>=', now()->startOfMonth()->toDateString())
                ->whereDate('so_tgl', '<=', now()->endOfMonth()->toDateString())
                ->exists();
            $preset = $hasThisMonth ? 'this_month' : 'all';
        }

        $startDate     = $request->input('start_date');
        $endDate       = $request->input('end_date');
        $channel       = $request->input('channel', 'ALL'); // 'ALL', 'PO', 'DIRECT', 'BAHAN_PENOLONG'
        $search        = $request->input('search');
        $kategori      = $request->input('kategori');
        $klasifikasi   = $request->input('klasifikasi');
        $paymentStatus = $request->input('payment_status');
        $tab           = $request->input('tab', 'ringkasan'); // 'ringkasan', 'pelanggan', 'transaksi'

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $dateInfo = $this->laporanService->resolveDateRange($preset, $startDate, $endDate);
        $channelFilter = $channel !== 'ALL' ? $channel : null;

        $metrics = $this->laporanService->getExecutiveMetrics(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter
        );

        $trendChart = $this->laporanService->getSalesTrendChart(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter,
            $dateInfo['preset']
        );

        // Opsi filter dropdown kontekstual
        $allProductsUnfiltered = $this->laporanService->getSalesByProduct(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter
        );
        $availableCategories = $allProductsUnfiltered->pluck('jenis_barang_nm')->filter()->unique()->sort()->values();

        $allCustomersUnfiltered = $this->laporanService->getSalesByCustomer(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter
        );
        $availableClassifications = $allCustomersUnfiltered->pluck('klasifikasi')->filter()->unique()->sort()->values();

        // Data tersaring untuk masing-masing tab
        $salesByProductAll = $this->laporanService->getSalesByProduct(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter,
            $search,
            $kategori
        );
        $productTotals = [
            'qty'   => (float) $salesByProductAll->sum('total_qty'),
            'omzet' => (float) $salesByProductAll->sum('total_omzet'),
        ];
        $salesByProduct = $this->laporanService->paginateCollection(
            $salesByProductAll,
            $perPage,
            $tab === 'ringkasan' || $tab === 'produk' ? null : 1
        );

        $salesByCustomerAll = $this->laporanService->getSalesByCustomer(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter,
            $search,
            $klasifikasi
        );
        $customerTotals = [
            'transaksi' => (int) $salesByCustomerAll->sum('total_transaksi'),
            'omzet'     => (float) $salesByCustomerAll->sum('total_omzet'),
            'piutang'   => (float) $salesByCustomerAll->sum('total_sisa_piutang'),
        ];
        $salesByCustomer = $this->laporanService->paginateCollection(
            $salesByCustomerAll,
            $perPage,
            $tab === 'pelanggan' ? null : 1
        );

        $transactions = $this->laporanService->getTransactionLedger(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter,
            $search,
            $perPage,
            $paymentStatus
        );

        return compact(
            'dateInfo',
            'channel',
            'tab',
            'search',
            'kategori',
            'klasifikasi',
            'paymentStatus',
            'availableCategories',
            'availableClassifications',
            'metrics',
            'trendChart',
            'salesByProduct',
            'productTotals',
            'salesByCustomer',
            'customerTotals',
            'transactions'
        );
    }

    /**
     * Dashboard Rekapitulasi & Analisis Penjualan (ERP Operasional)
     */
    public function index(Request $request): View
    {
        return view('penjualan.laporan.index', $this->buildReportData($request));
    }

    /**
     * Monitoring Laporan Penjualan di Portal Atasan (Executive Portal)
     */
    public function executiveIndex(Request $request): View
    {
        return view('approval.penjualan.laporan', $this->buildReportData($request));
    }

    /**
     * Cetak Dokumen Rekapitulasi Eksekutif Penjualan (PDF)
     */
    public function exportPdf(Request $request): Response
    {
        $preset = $request->input('preset', 'this_month');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $channel = $request->input('channel', 'ALL');
        $search = $request->input('search');
        $kategori = $request->input('kategori');
        $klasifikasi = $request->input('klasifikasi');

        $dateInfo = $this->laporanService->resolveDateRange($preset, $startDate, $endDate);
        $channelFilter = $channel !== 'ALL' ? $channel : null;

        $metrics = $this->laporanService->getExecutiveMetrics(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter
        );

        $salesByProduct = $this->laporanService->getSalesByProduct(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter,
            $search,
            $kategori
        );

        $salesByCustomer = $this->laporanService->getSalesByCustomer(
            $dateInfo['start_date'],
            $dateInfo['end_date'],
            $channelFilter,
            $search,
            $klasifikasi
        );

        $logoPath = public_path('images/logo.png');
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('penjualan.laporan.pdf', compact(
            'dateInfo',
            'channel',
            'metrics',
            'salesByProduct',
            'salesByCustomer',
            'logoBase64'
        ))->setPaper('a4', 'portrait');

        $filename = 'Rekap_Penjualan_' . $dateInfo['start_date'] . '_' . $dateInfo['end_date'] . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Export Rekapitulasi Penjualan ke Excel (.xlsx) — 3 Sheet (Produk, Pelanggan, Buku Transaksi)
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $preset        = $request->input('preset', 'all');
        $startDate     = $request->input('start_date');
        $endDate       = $request->input('end_date');
        $channel       = $request->input('channel', 'ALL');
        $search        = $request->input('search');
        $kategori      = $request->input('kategori');
        $klasifikasi   = $request->input('klasifikasi');
        $paymentStatus = $request->input('payment_status');

        $dateInfo = $this->laporanService->resolveDateRange($preset, $startDate, $endDate);
        $channelFilter = $channel !== 'ALL' ? $channel : null;

        $products = $this->laporanService->getSalesByProduct($dateInfo['start_date'], $dateInfo['end_date'], $channelFilter, $search, $kategori);
        $customers = $this->laporanService->getSalesByCustomer($dateInfo['start_date'], $dateInfo['end_date'], $channelFilter, $search, $klasifikasi);
        $transactions = $this->laporanService->getTransactionsForExport($dateInfo['start_date'], $dateInfo['end_date'], $channelFilter, $search, $paymentStatus);

        $spreadsheet = new Spreadsheet();
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $cellBorder = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ];

        // ── SHEET 1: REKAP PRODUK ──
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Rekap Produk');
        $sheet1->setCellValue('A1', 'REKAPITULASI PENJUALAN PER PRODUK — PT MIRASA FOOD INDUSTRY');
        $sheet1->mergeCells('A1:H1');
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet1->setCellValue('A2', 'Periode: ' . $dateInfo['label'] . ' | Saluran: ' . $channel);
        $sheet1->mergeCells('A2:H2');

        $headers1 = ['No', 'Kode Produk', 'Nama Produk', 'Kategori', 'Qty Terjual', 'Satuan', 'Rata-rata Harga', 'Total Omzet (Rp)'];
        $sheet1->fromArray($headers1, null, 'A4');
        $sheet1->getStyle('A4:H4')->applyFromArray($headerStyle);
        $sheet1->getRowDimension(4)->setRowHeight(24);

        $row = 5;
        foreach ($products as $i => $item) {
            $sheet1->fromArray([
                $i + 1,
                $item->barang_cd,
                $item->barang_nm,
                $item->jenis_barang_nm,
                (float) $item->total_qty,
                $item->satuan_nm,
                (float) $item->avg_harga,
                (float) $item->total_omzet,
            ], null, 'A' . $row);
            $sheet1->getStyle("E{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("G{$row}:H{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("A{$row}:H{$row}")->applyFromArray($cellBorder);
            $row++;
        }
        foreach (range('A', 'H') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // ── SHEET 2: REKAP PELANGGAN ──
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Pelanggan');
        $sheet2->setCellValue('A1', 'REKAPITULASI PENJUALAN PER PELANGGAN — PT MIRASA FOOD INDUSTRY');
        $sheet2->mergeCells('A1:H1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet2->setCellValue('A2', 'Periode: ' . $dateInfo['label'] . ' | Saluran: ' . $channel);
        $sheet2->mergeCells('A2:H2');

        $headers2 = ['No', 'Kode Customer', 'Nama Pelanggan', 'Klasifikasi', 'Jumlah Transaksi', 'Total Pembelian (Rp)', 'Sisa Piutang (Rp)', 'Pangsa (%)'];
        $sheet2->fromArray($headers2, null, 'A4');
        $sheet2->getStyle('A4:H4')->applyFromArray($headerStyle);
        $sheet2->getRowDimension(4)->setRowHeight(24);

        $row = 5;
        foreach ($customers as $i => $cust) {
            $sheet2->fromArray([
                $i + 1,
                $cust->customer_cd,
                $cust->customer_nm,
                $cust->klasifikasi,
                (int) $cust->total_transaksi,
                (float) $cust->total_omzet,
                (float) $cust->total_sisa_piutang,
                (float) $cust->kontribusi_pct,
            ], null, 'A' . $row);
            $sheet2->getStyle("F{$row}:G{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet2->getStyle("A{$row}:H{$row}")->applyFromArray($cellBorder);
            $row++;
        }
        foreach (range('A', 'H') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        // ── SHEET 3: BUKU TRANSAKSI ──
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Buku Transaksi');
        $sheet3->setCellValue('A1', 'BUKU TRANSAKSI PENJUALAN — PT MIRASA FOOD INDUSTRY');
        $sheet3->mergeCells('A1:H1');
        $sheet3->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet3->setCellValue('A2', 'Periode: ' . $dateInfo['label'] . ' | Saluran: ' . $channel);
        $sheet3->mergeCells('A2:H2');

        $headers3 = ['No', 'No. Transaksi', 'Saluran', 'Tanggal', 'Pelanggan', 'No. Faktur / SJ', 'Total Nilai (Rp)', 'Status Pembayaran'];
        $sheet3->fromArray($headers3, null, 'A4');
        $sheet3->getStyle('A4:H4')->applyFromArray($headerStyle);
        $sheet3->getRowDimension(4)->setRowHeight(24);

        $row = 5;
        foreach ($transactions as $i => $trx) {
            $ch = $this->laporanService->detectOrderChannel($trx);
            $chLabel = match ($ch) {
                'BAHAN_PENOLONG' => 'Bahan Penolong & Bumbu',
                'DIRECT'         => 'Penjualan Langsung',
                default          => 'PO Langganan (B2B)',
            };
            $faktur = $trx->faktur;
            $statusLabel = 'Belum Ditagih';
            if ($ch !== 'PO' || ($faktur && $faktur->status_pembayaran === 'LUNAS')) {
                $statusLabel = 'Lunas';
            } elseif ($faktur && $faktur->status_pembayaran === 'TAK_TERTAGIH') {
                $statusLabel = 'Tak Tertagih';
            } elseif ($faktur && (float) $faktur->sisa_piutang > 0) {
                $statusLabel = 'Piutang';
            }
            $refDoc = $ch !== 'PO' ? 'Nota Kontan' : trim(($faktur?->faktur_no ?: $trx->faktur_no ?: '-') . ($trx->surat_jalan_no ? ' / ' . $trx->surat_jalan_no : ''));

            $sheet3->fromArray([
                $i + 1,
                $trx->so_no,
                $chLabel,
                Carbon::parse($trx->so_tgl)->format('d/m/Y'),
                $trx->customer?->customer_nm ?? 'Pelanggan Umum',
                $refDoc,
                (float) $trx->total_tagihan,
                $statusLabel,
            ], null, 'A' . $row);
            $sheet3->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet3->getStyle("A{$row}:H{$row}")->applyFromArray($cellBorder);
            $row++;
        }
        foreach (range('A', 'H') as $col) {
            $sheet3->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'Rekap_Penjualan_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
