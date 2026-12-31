<?php

namespace App\Exports\Satuan;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class SatuanExport extends StringValueBinder implements FromArray, WithHeadings, WithEvents, WithColumnFormatting, WithCustomValueBinder
{
    public function __construct(
        private array $headings,
        private array $rows,
        private bool $template = false
    ) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnFormats(): array
    {
        $lastCol = chr(64 + max(count($this->headings), 2));

        return array_fill_keys(range('A', $lastCol), NumberFormat::FORMAT_TEXT);
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $colCount = max(count($this->headings), 2);
            $lastCol = chr(64 + $colCount);
            $lastRow = max(count($this->rows) + 1, $this->template ? 50 : 1);

            $sheet->setTitle('Data Satuan');

            $widths = $this->template
                ? [24, 44]
                : [22, 40, 14, 22, 26];

            foreach ($widths as $i => $width) {
                if ($i < $colCount) {
                    $sheet->getColumnDimension(chr(65 + $i))->setWidth($width);
                }
            }

            $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F172A']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ]);

            if ($this->template) {
                $sheet->getStyle('A1:B1')->getFill()->getStartColor()->setRGB('B91C1C');
            }

            $sheet->getRowDimension(1)->setRowHeight(26);
            $sheet->getStyle("A1:{$lastCol}{$lastRow}")
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle('thin')
                ->getColor()
                ->setRGB('CBD5E1');

            $sheet->freezePane('A2');
            $sheet->setAutoFilter("A1:{$lastCol}" . max($lastRow, 2));

            if (!$this->template) {
                $sheet->insertNewRowBefore(1, 4);
                $titles = [
                    'PT MIRASA FOOD INDUSTRY',
                    'LAPORAN MASTER DATA SATUAN',
                    'Dicetak: ' . date('d/m/Y H:i') . '   |   Total data: ' . count($this->rows),
                ];

                foreach ($titles as $i => $title) {
                    $row = $i + 1;
                    $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
                    $sheet->setCellValue("A{$row}", $title);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal('center')->setVertical('center');
                    $sheet->getRowDimension($row)->setRowHeight([26, 20, 18][$i]);
                }

                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('0F172A');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('334155');
                $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');
                $sheet->getStyle("A3:{$lastCol}3")->getBorders()->getBottom()->setBorderStyle('medium')->getColor()->setRGB('0F172A');
                $sheet->getRowDimension(4)->setRowHeight(10);
                $sheet->getRowDimension(5)->setRowHeight(26);

                foreach ($this->headings as $i => $heading) {
                    $label = ucwords(str_replace('_', ' ', $heading));
                    $sheet->setCellValue(chr(65 + $i) . '5', $label);
                }

                $end = count($this->rows) + 5;
                $sheet->getStyle("A6:{$lastCol}" . max($end, 6))->getAlignment()->setVertical('top')->setWrapText(true);
                $sheet->getStyle("C6:C" . max($end, 6))->getAlignment()->setHorizontal('center');
                $sheet->freezePane('A6');
                $sheet->setAutoFilter("A5:{$lastCol}" . max($end, 6));
                $sheet->getPageSetup()->setOrientation('portrait')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);
                $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(5, 5);
            } else {
                $this->addGuide($sheet);
            }
        }];
    }

    private function addGuide($sheet): void
    {
        $guide = $sheet->getParent()->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['PETUNJUK PENGISIAN TEMPLATE IMPORT SATUAN'],
            ['1. Kolom berwarna merah (kode_satuan, nama_satuan) wajib diisi pada setiap baris.'],
            ['2. kode_satuan maksimal 50 karakter (contoh: KG, PCS, DUS, SAK, BALL).'],
            ['3. nama_satuan maksimal 100 karakter (contoh: Kilogram, Pieces / Butir, Dus / Karton).'],
            ['4. Jangan mengubah baris judul kolom di baris pertama.'],
            ['5. Jika kode_satuan sudah terdaftar dan aktif, data nama_satuan akan diperbarui otomatis.'],
        ]);
        $guide->getColumnDimension('A')->setWidth(82);
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F172A');
        $sheet->getParent()->setActiveSheetIndex(0);
    }
}
