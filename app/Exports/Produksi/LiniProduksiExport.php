<?php

namespace App\Exports\Produksi;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class LiniProduksiExport implements FromArray, WithHeadings, WithEvents
{
    public function __construct(
        private array $rows
    ) {}

    public function headings(): array
    {
        return [
            'No',
            'Kode Lini',
            'Nama Lini / Tujuan',
            'Kategori',
            'Format Batch',
            'Keterangan',
            'Status',
        ];
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setTitle('Master Lini Produksi');

                foreach ([7, 16, 28, 24, 22, 42, 14] as $i => $width) {
                    $sheet->getColumnDimension(chr(65 + $i))->setWidth($width);
                }

                $sheet->insertNewRowBefore(1, 4);

                $titles = [
                    'PT MIRASA FOOD INDUSTRY',
                    'LAPORAN MASTER DATA LINI PRODUKSI',
                    'Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB   |   Total data: ' . count($this->rows) . ' lini',
                ];

                foreach ($titles as $i => $title) {
                    $row = $i + 1;
                    $sheet->mergeCells("A{$row}:G{$row}");
                    $sheet->setCellValue("A{$row}", $title);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal('center')->setVertical('center');
                    $sheet->getRowDimension($row)->setRowHeight([24, 19, 17][$i]);
                }

                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('0F172A');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('334155');
                $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');
                $sheet->getStyle('A3:G3')->getBorders()->getBottom()->setBorderStyle('medium')->getColor()->setRGB('0F172A');
                $sheet->getRowDimension(4)->setRowHeight(8);

                $sheet->getStyle('A5:G5')->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F172A']],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                ]);
                $sheet->getRowDimension(5)->setRowHeight(24);

                $lastRow = max(count($this->rows) + 5, 6);
                $sheet->getStyle("A5:G{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('CBD5E1');
                $sheet->getStyle("A6:G{$lastRow}")->getAlignment()->setVertical('center')->setWrapText(true);
                $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("G6:G{$lastRow}")->getAlignment()->setHorizontal('center');

                $sheet->freezePane('A6');
                $sheet->setAutoFilter("A5:G{$lastRow}");
                $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);
                $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(5, 5);
            },
        ];
    }
}
