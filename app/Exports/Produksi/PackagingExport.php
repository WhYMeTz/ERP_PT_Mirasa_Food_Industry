<?php

namespace App\Exports\Produksi;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackagingExport
{
    protected $items;
    protected array $filters;
    protected string $printedBy;
    protected string $printedAt;

    const COLOR_HEADER_BG = 'FF0F172A'; // Monochrome Obsidian Slate
    const COLOR_HEADER_FG = 'FFFFFFFF';
    const COLOR_ROW_EVEN  = 'FFF8FAFC';
    const COLOR_TOTAL_BG  = 'FFE2E8F0';
    const COLOR_BORDER    = 'FFCBD5E1';

    public function __construct($items, array $filters, string $printedBy, string $printedAt)
    {
        $this->items     = $items;
        $this->filters   = $filters;
        $this->printedBy = $printedBy;
        $this->printedAt = $printedAt;
    }

    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = $this->build();

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    protected function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Pengemasan FG');
        $sheet->setShowGridLines(true);

        $sheet->setCellValue('A1', 'PT MIRASA FOOD INDUSTRY');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->setCellValue('A2', 'LAPORAN RIWAYAT PENGEMASAN BARANG JADI (FG)');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

        $metaText = "Dicetak Oleh: {$this->printedBy} | Tanggal Cetak: {$this->printedAt}";
        if (!empty($this->filters['entitas_label'])) {
            $metaText .= ' | Lokasi: ' . $this->filters['entitas_label'];
        }
        if (!empty($this->filters['tgl_dari']) || !empty($this->filters['tgl_sampai'])) {
            $metaText .= ' | Periode: ' . ($this->filters['tgl_dari'] ?: '-') . ' s/d ' . ($this->filters['tgl_sampai'] ?: '-');
        } elseif (!empty($this->filters['pack_tgl'])) {
            $metaText .= ' | Tanggal: ' . $this->filters['pack_tgl'];
        }
        if (!empty($this->filters['status_cd'])) {
            $metaText .= ' | Status: ' . $this->filters['status_cd'];
        }
        if (!empty($this->filters['search'])) {
            $metaText .= ' | Pencarian: ' . $this->filters['search'];
        }
        $sheet->setCellValue('A3', $metaText);
        $sheet->getStyle('A3')->getFont()->setSize(9)->setItalic(true);

        $headers = [
            'A' => 'NO',
            'B' => 'TANGGAL',
            'C' => 'NO. DOKUMEN',
            'D' => 'SHIFT',
            'E' => 'NO. BATCH',
            'F' => 'GUDANG SIMPAN',
            'G' => 'KODE FG',
            'H' => 'NAMA PRODUK JADI (FG)',
            'I' => 'WIP TERPAKAI (KG)',
            'J' => 'HASIL KEMAS (KARTON)',
            'K' => 'HASIL ECERAN (PCS)',
            'L' => 'SISA PACK',
            'M' => 'STATUS',
            'N' => 'QTY TERIMA GUDANG',
            'O' => 'SELISIH (KARTON)',
            'P' => 'DICATAT OLEH',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue($col . '5', $label);
        }

        $sheet->getStyle('A5:P5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::COLOR_HEADER_FG]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(26);

        $rowNum = 6;
        $no = 1;
        $totalWip = 0.0;
        $totalKarton = 0.0;
        $totalPcs = 0.0;
        $totalPack = 0.0;
        $totalTerima = 0.0;
        $totalSelisih = 0.0;

        foreach ($this->items as $row) {
            $wipKg = (float) $row->details
                ->filter(fn($d) => strtoupper((string) $d->kategori_bahan) === 'WIP')
                ->sum('qty_aktual');
            $karton = (float) ($row->hasil_karton_qty ?? 0);
            $pcs = (float) ($row->hasil_pcs_qty ?? 0);
            $sisaPack = (float) ($row->hasil_pack_qty ?? 0);
            $qtyTerima = $row->qty_terima_gudang !== null ? (float) $row->qty_terima_gudang : null;
            $selisih = $row->selisih_karton !== null ? (float) $row->selisih_karton : 0.0;

            if ($row->status_cd === 'VOID') {
                $statusLabel = 'VOID';
            } elseif (($row->verif_status ?? '') === 'REVISI') {
                $statusLabel = 'Perlu Cek Ulang';
            } elseif ($row->status_cd === 'PENDING_VERIF') {
                $statusLabel = 'Menunggu Gudang';
            } else {
                $statusLabel = 'Terverifikasi';
            }

            $sheet->setCellValue('A' . $rowNum, $no++);
            $sheet->setCellValue('B' . $rowNum, $row->pack_tgl ? Carbon::parse($row->pack_tgl)->format('d/m/Y') : '-');
            $sheet->setCellValue('C' . $rowNum, $row->pack_no ?? '-');
            $sheet->setCellValue('D' . $rowNum, $row->shift ?: '-');
            $sheet->setCellValue('E' . $rowNum, $row->batch_no ?: '-');
            $entCd = \App\Models\MasterData\MstGudang::resolvePackagingEntityCode($row);
            $gudangNm = $row->gudang?->gudang_nm ?? 'Gudang FG';
            $sheet->setCellValue('F' . $rowNum, str_contains(strtoupper($gudangNm), "({$entCd})") ? $gudangNm : "{$gudangNm} ({$entCd})");
            $sheet->setCellValue('G' . $rowNum, $row->barangJadi?->barang_cd ?? '-');
            $sheet->setCellValue('H' . $rowNum, $row->barangJadi?->barang_nm ?? '-');
            $sheet->setCellValue('I' . $rowNum, $wipKg);
            $sheet->setCellValue('J' . $rowNum, $karton);
            $sheet->setCellValue('K' . $rowNum, $pcs);
            $sheet->setCellValue('L' . $rowNum, $sisaPack);
            $sheet->setCellValue('M' . $rowNum, $statusLabel);
            $sheet->setCellValue('N' . $rowNum, $qtyTerima !== null ? $qtyTerima : '-');
            $sheet->setCellValue('O' . $rowNum, $qtyTerima !== null ? $selisih : '-');
            $sheet->setCellValue('P' . $rowNum, $row->created_by ?? '-');

            if ($rowNum % 2 === 1) {
                $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::COLOR_ROW_EVEN);
            }

            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->applyFromArray([
                'font' => ['size' => 9],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("A{$rowNum}:E{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("M{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$rowNum}:L{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle("N{$rowNum}:O{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.##');

            if ($row->status_cd !== 'VOID') {
                $totalWip += $wipKg;
                $totalKarton += $karton;
                $totalPcs += $pcs;
                $totalPack += $sisaPack;
                if ($qtyTerima !== null) {
                    $totalTerima += $qtyTerima;
                    $totalSelisih += $selisih;
                }
            }

            $rowNum++;
        }

        // Baris Total
        $sheet->mergeCells("A{$rowNum}:H{$rowNum}");
        $sheet->setCellValue("A{$rowNum}", 'TOTAL AKUMULASI (DOKUMEN AKTIF)');
        $sheet->setCellValue("I{$rowNum}", $totalWip);
        $sheet->setCellValue("J{$rowNum}", $totalKarton);
        $sheet->setCellValue("K{$rowNum}", $totalPcs);
        $sheet->setCellValue("L{$rowNum}", $totalPack);
        $sheet->setCellValue("N{$rowNum}", $totalTerima);
        $sheet->setCellValue("O{$rowNum}", $totalSelisih);

        $sheet->getStyle("A{$rowNum}:P{$rowNum}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::COLOR_TOTAL_BG]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::COLOR_BORDER]]],
        ]);
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("I{$rowNum}:L{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.##');
        $sheet->getStyle("N{$rowNum}:O{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.##');

        $widths = [
            'A' => 6, 'B' => 13, 'C' => 22, 'D' => 8, 'E' => 16, 'F' => 24,
            'G' => 14, 'H' => 28, 'I' => 16, 'J' => 16, 'K' => 16, 'L' => 12,
            'M' => 18, 'N' => 16, 'O' => 14, 'P' => 20,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        return $spreadsheet;
    }
}
