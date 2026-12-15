<?php

namespace App\Exports\Gudang;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StokLedgerExport
{
    protected $ledgers;
    protected $barang;
    protected string $gudangNm;
    protected ?string $startDate;
    protected ?string $endDate;
    protected float $totalStok;
    protected string $printedBy;
    protected string $printedAt;

    public function __construct(
        $ledgers,
        $barang,
        string $gudangNm,
        ?string $startDate,
        ?string $endDate,
        float $totalStok,
        string $printedBy,
        string $printedAt
    ) {
        $this->ledgers = $ledgers;
        $this->barang = $barang;
        $this->gudangNm = $gudangNm;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->totalStok = $totalStok;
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
        $sheet->setTitle('Kartu Stok');

        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'PT MIRASA FOOD INDUSTRY');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'KARTU STOK MUTASI BARANG (STOCK LEDGER)');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));

        $barangLabel = $this->barang ? "{$this->barang->barang_nm} ({$this->barang->barang_cd})" : '-';
        $satuan = $this->barang?->satuanDasar?->satuan_cd ?? '';
        $periodeLabel = ($this->startDate || $this->endDate)
            ? (($this->startDate ? Carbon::parse($this->startDate)->format('d/m/Y') : 'Awal') . ' s/d ' . ($this->endDate ? Carbon::parse($this->endDate)->format('d/m/Y') : 'Sekarang'))
            : 'Semua Periode';

        $sheet->setCellValue('A4', 'Komoditas: ' . $barangLabel);
        $sheet->setCellValue('A5', 'Lokasi Gudang: ' . $this->gudangNm);
        $sheet->setCellValue('A6', 'Periode: ' . $periodeLabel);
        $sheet->setCellValue('G4', 'Saldo Saat Ini: ' . number_format($this->totalStok, 2, ',', '.') . ' ' . $satuan);
        $sheet->setCellValue('G5', 'Dicetak Oleh: ' . $this->printedBy);
        $sheet->setCellValue('G6', 'Tanggal Cetak: ' . $this->printedAt);
        $sheet->getStyle('A4:J6')->getFont()->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));

        $headers = [
            'A8'  => 'NO',
            'B8'  => 'TANGGAL',
            'C8'  => 'NO. DOKUMEN REF',
            'D8'  => 'TIPE',
            'E8'  => 'NO. BATCH',
            'F8'  => 'GRADE',
            'G8'  => 'GUDANG / LOKASI',
            'H8'  => 'MASUK (+)',
            'I8'  => 'KELUAR (-)',
            'J8'  => 'SALDO BERJALAN',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A8:J8')->applyFromArray([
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
        $sheet->getRowDimension(8)->setRowHeight(24);

        $row = 9;
        $no = 1;
        $totalIn = 0.0;
        $totalOut = 0.0;

        foreach ($this->ledgers as $lg) {
            $isIn = $lg->tipe_transaksi_cd === 'IN';
            $qty = (float) ($lg->qty ?? 0);
            $masuk = $isIn ? $qty : 0.0;
            $keluar = !$isIn ? $qty : 0.0;
            $saldo = (float) ($lg->saldoakhir_qty ?? $lg->saldo_akhir ?? 0);

            $totalIn += $masuk;
            $totalOut += $keluar;

            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $lg->transaksi_tgl ? Carbon::parse($lg->transaksi_tgl)->format('d/m/Y') : '-');
            $sheet->setCellValue('C' . $row, $lg->dokumen_no ?? '-');
            $sheet->setCellValue('D' . $row, $lg->tipe_transaksi_cd ?? '-');
            $sheet->setCellValue('E' . $row, $lg->batch_no ?? '-');
            $sheet->setCellValue('F' . $row, $lg->grade_cd ?? 'NON-GRADE');
            $sheet->setCellValue('G' . $row, $lg->gudang?->gudang_nm ?? '-');
            $sheet->setCellValue('H' . $row, $masuk);
            $sheet->setCellValue('I' . $row, $keluar);
            $sheet->setCellValue('J' . $row, $saldo);

            $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray([
                'font' => ['size' => 9],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']],
                ],
                'fill' => ($row % 2 === 0)
                    ? ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF8FAFC']]
                    : ['fillType' => Fill::FILL_NONE],
            ]);

            $sheet->getStyle('A' . $row . ':B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $row . ':J' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('H' . $row . ':J' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $row++;
        }

        $sheet->mergeCells('A' . $row . ':G' . $row);
        $sheet->setCellValue('A' . $row, 'TOTAL MUTASI');
        $sheet->setCellValue('H' . $row, $totalIn);
        $sheet->setCellValue('I' . $row, $totalOut);
        $sheet->setCellValue('J' . $row, $this->totalStok);

        $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE2E8F0']],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']],
            ],
        ]);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('H' . $row . ':J' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
