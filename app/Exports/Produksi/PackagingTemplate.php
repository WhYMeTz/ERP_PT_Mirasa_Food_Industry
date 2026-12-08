<?php

namespace App\Exports\Produksi;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackagingTemplate
{
    const COLOR_HEADER_BG = 'FF0F172A'; // Monochrome Obsidian Slate
    const COLOR_HEADER_FG = 'FFFFFFFF';
    const COLOR_REQUIRED  = 'FFFFF3CD';
    const COLOR_OPTIONAL  = 'FFF8FAFC';
    const COLOR_LOCKED    = 'FFF1F5F9';
    const COLOR_BORDER    = 'FFCBD5E1';
    const COLOR_DARK      = 'FF0F172A';
    const COLOR_MUTED     = 'FF64748B';

    public function download(): StreamedResponse
    {
        $spreadsheet = $this->build();

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="Template_Import_Pengemasan_FG.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    private function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Template Pengemasan
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Pengemasan');

        $colWidths = [
            'A' => 20, // No. Dokumen (opsional)
            'B' => 15, // Tanggal (wajib)
            'C' => 10, // Shift
            'D' => 16, // Kode Produk FG (wajib)
            'E' => 28, // Nama Produk FG (referensi)
            'F' => 18, // Hasil Kemas Karton (wajib)
            'G' => 15, // Sisa Pack (opsional)
            'H' => 16, // Kode Gudang FG (opsional)
            'I' => 16, // Kode WIP (opsional)
            'J' => 16, // Qty WIP Kg (opsional)
            'K' => 20, // Operator / Leader
            'L' => 26, // Catatan
        ];
        foreach ($colWidths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'PT. MIRASA FOOD INDUSTRY — TEMPLATE IMPORT PENGEMASAN BARANG JADI (FG)');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['argb' => self::COLOR_DARK]],
        ]);

        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', 'Isi data pengemasan mulai baris ke-7. Dokumen yang diimport akan berstatus Menunggu Verifikasi Gudang FG.');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 9, 'italic' => true, 'color' => ['argb' => self::COLOR_MUTED]],
        ]);

        $sheet->setCellValue('A3', 'Kolom WAJIB diisi');
        $sheet->setCellValue('C3', 'Kolom Opsional');
        $sheet->setCellValue('E3', 'Referensi (tidak perlu diisi)');
        $sheet->getStyle('A3:B3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_REQUIRED);
        $sheet->getStyle('C3:D3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_OPTIONAL);
        $sheet->getStyle('E3:F3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_LOCKED);
        $sheet->getStyle('A3:F3')->getFont()->setBold(true)->setSize(8);

        $headers = [
            'A' => 'NO. DOKUMEN (OPSIONAL)',
            'B' => 'TANGGAL (YYYY-MM-DD) *',
            'C' => 'SHIFT',
            'D' => 'KODE PRODUK FG *',
            'E' => 'NAMA PRODUK FG (REF)',
            'F' => 'HASIL KEMAS (KARTON) *',
            'G' => 'SISA PACK',
            'H' => 'KODE GUDANG FG',
            'I' => 'KODE WIP TERPAKAI',
            'J' => 'QTY WIP (KG)',
            'K' => 'OPERATOR / LEADER',
            'L' => 'CATATAN',
        ];

        foreach ($headers as $col => $text) {
            $sheet->setCellValue($col . '5', $text);
        }
        $sheet->getStyle('A5:L5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::COLOR_HEADER_FG]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(26);

        // Baris 6: Contoh format (hint)
        $hints = [
            'A' => 'Kosongkan = Auto',
            'B' => date('Y-m-d'),
            'C' => 'A / B',
            'D' => 'Lihat Ref. Produk FG',
            'E' => 'Otomatis dari kode',
            'F' => 'Angka > 0',
            'G' => '0',
            'H' => 'Lihat Ref. Gudang',
            'I' => 'Opsional',
            'J' => '0',
            'K' => 'Nama Operator',
            'L' => 'Opsional',
        ];
        foreach ($hints as $col => $hint) {
            $sheet->setCellValue($col . '6', $hint);
        }
        $sheet->getStyle('A6:L6')->applyFromArray([
            'font' => ['italic' => true, 'size' => 8, 'color' => ['argb' => self::COLOR_MUTED]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_LOCKED]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
        ]);

        // Styling baris input 7..36
        $requiredCols = ['B', 'D', 'F'];
        for ($r = 7; $r <= 36; $r++) {
            foreach (array_keys($headers) as $col) {
                $bg = in_array($col, $requiredCols, true)
                    ? self::COLOR_REQUIRED
                    : ($col === 'E' ? self::COLOR_LOCKED : self::COLOR_OPTIONAL);
                $sheet->getStyle($col . $r)->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
                ]);
            }
        }

        // Sheet 2: Ref. Produk FG
        $refFg = $spreadsheet->createSheet();
        $refFg->setTitle('Ref. Produk FG');
        $refFg->setCellValue('A1', 'KODE BARANG');
        $refFg->setCellValue('B1', 'NAMA PRODUK JADI (FG)');
        $refFg->setCellValue('C1', 'ISI PER KARTON (PCS)');
        $refFg->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => self::COLOR_HEADER_FG]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_HEADER_BG]],
        ]);

        $fgList = MstBarang::whereHas('jenisBarang', fn($q) => $q->where('jenis_barang_cd', 'FG'))
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('barang_nm')
            ->get();

        $r = 2;
        foreach ($fgList as $fg) {
            $refFg->setCellValue('A' . $r, $fg->barang_cd);
            $refFg->setCellValue('B' . $r, $fg->barang_nm);
            $refFg->setCellValue('C' . $r, (float) ($fg->isi_per_karton ?? 0));
            $r++;
        }
        $refFg->getColumnDimension('A')->setWidth(18);
        $refFg->getColumnDimension('B')->setWidth(36);
        $refFg->getColumnDimension('C')->setWidth(22);

        // Sheet 3: Ref. Gudang
        $refGdg = $spreadsheet->createSheet();
        $refGdg->setTitle('Ref. Gudang');
        $refGdg->setCellValue('A1', 'KODE GUDANG');
        $refGdg->setCellValue('B1', 'NAMA GUDANG');
        $refGdg->setCellValue('C1', 'TIPE');
        $refGdg->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => self::COLOR_HEADER_FG]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_HEADER_BG]],
        ]);

        $gdgList = MstGudang::where('deleted_st', false)->where('active_st', true)->orderBy('gudang_nm')->get();
        $r = 2;
        foreach ($gdgList as $g) {
            $refGdg->setCellValue('A' . $r, $g->gudang_cd);
            $refGdg->setCellValue('B' . $r, $g->gudang_nm);
            $refGdg->setCellValue('C' . $r, $g->tipe_gudang_cd ?? '-');
            $r++;
        }
        $refGdg->getColumnDimension('A')->setWidth(18);
        $refGdg->getColumnDimension('B')->setWidth(32);
        $refGdg->getColumnDimension('C')->setWidth(14);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
