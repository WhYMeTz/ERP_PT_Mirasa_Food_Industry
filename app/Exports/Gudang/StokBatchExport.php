<?php

namespace App\Exports\Gudang;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StokBatchExport
{
    protected $batches;
    protected string $gudangNm;
    protected ?string $statusFilter;
    protected ?string $fefoFilter;
    protected ?string $search;
    protected string $printedBy;
    protected string $printedAt;
    protected bool $canViewNilai;

    public function __construct(
        $batches,
        string $gudangNm,
        ?string $statusFilter,
        ?string $fefoFilter,
        ?string $search,
        string $printedBy,
        string $printedAt,
        bool $canViewNilai = true
    ) {
        $this->batches = $batches;
        $this->gudangNm = $gudangNm;
        $this->statusFilter = $statusFilter;
        $this->fefoFilter = $fefoFilter;
        $this->search = $search;
        $this->printedBy = $printedBy;
        $this->printedAt = $printedAt;
        $this->canViewNilai = $canViewNilai;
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
        $sheet->setTitle('Lacak Stok Batch');

        $lastCol = $this->canViewNilai ? 'K' : 'J';

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'PT MIRASA FOOD INDUSTRY');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'LAPORAN LACAK STOK BAHAN BAKU & PENOLONG (PER BATCH FIFO/FEFO)');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));

        $sheet->setCellValue('A4', 'Lokasi Gudang: ' . ($this->gudangNm ?: 'Semua Gudang'));
        $sheet->setCellValue('A5', 'Filter Status: ' . ($this->statusFilter ? strtoupper($this->statusFilter) : 'SEMUA') . ($this->fefoFilter ? ' | FEFO: ' . strtoupper($this->fefoFilter) : ''));
        $sheet->setCellValue('G4', 'Dicetak Oleh: ' . $this->printedBy);
        $sheet->setCellValue('G5', 'Tanggal Cetak: ' . $this->printedAt);
        $sheet->getStyle("A4:{$lastCol}5")->getFont()->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));

        $headers = [
            'A7' => 'NO',
            'B7' => 'KODE BARANG',
            'C7' => 'NAMA BARANG',
            'D7' => 'GUDANG',
            'E7' => 'NO. BATCH',
            'F7' => 'GRADE',
            'G7' => 'TGL EXPIRED',
            'H7' => 'STATUS BATCH',
            'I7' => 'SISA STOK',
            'J7' => 'SATUAN',
        ];
        if ($this->canViewNilai) {
            $headers['K7'] = 'NILAI PERSEDIAAN (RP)';
        }

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle("A7:{$lastCol}7")->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 9,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF0F172A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']],
            ],
        ]);
        $sheet->getRowDimension(7)->setRowHeight(24);

        $row = 8;
        $no = 1;
        $totalSisa = 0.0;
        $totalNilai = 0.0;

        foreach ($this->batches as $b) {
            $sisa = (float) ($b->sisa_qty ?? 0);
            $harga = (float) ($b->harga_satuan ?? 0);
            $nilai = $sisa * $harga;
            $totalSisa += $sisa;
            $totalNilai += $nilai;

            $expStr = $b->expired_tgl ? Carbon::parse($b->expired_tgl)->format('d/m/Y') : '-';
            $statusBatch = strtoupper($b->status_batch ?? 'RELEASED');

            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $b->barang?->barang_cd ?? '-');
            $sheet->setCellValue('C' . $row, $b->barang?->barang_nm ?? '-');
            $sheet->setCellValue('D' . $row, $b->gudang?->gudang_nm ?? '-');
            $sheet->setCellValue('E' . $row, $b->batch_no ?? '-');
            $sheet->setCellValue('F' . $row, $b->grade_cd ?? 'NON-GRADE');
            $sheet->setCellValue('G' . $row, $expStr);
            $sheet->setCellValue('H' . $row, $statusBatch);
            $sheet->setCellValue('I' . $row, $sisa);
            $sheet->setCellValue('J' . $row, $b->barang?->satuanDasar?->satuan_cd ?? 'KG');
            if ($this->canViewNilai) {
                $sheet->setCellValue('K' . $row, $nilai);
            }

            $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->applyFromArray([
                'font' => ['size' => 9],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']],
                ],
                'fill' => ($row % 2 === 0)
                    ? ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF8FAFC']]
                    : ['fillType' => Fill::FILL_NONE],
            ]);

            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $row . ':H' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('J' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('I' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            if ($this->canViewNilai) {
                $sheet->getStyle('K' . $row)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
                $sheet->getStyle('K' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }

            $row++;
        }

        // Baris Total
        $sheet->mergeCells('A' . $row . ':H' . $row);
        $sheet->setCellValue('A' . $row, 'TOTAL KESELURUHAN');
        $sheet->setCellValue('I' . $row, $totalSisa);
        $sheet->setCellValue('J' . $row, '');
        if ($this->canViewNilai) {
            $sheet->setCellValue('K' . $row, $totalNilai);
        }

        $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE2E8F0']],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']],
            ],
        ]);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        if ($this->canViewNilai) {
            $sheet->getStyle('K' . $row)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        }

        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
