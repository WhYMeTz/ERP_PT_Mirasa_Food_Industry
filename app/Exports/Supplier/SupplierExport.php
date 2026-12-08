<?php

namespace App\Exports\Supplier;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

// Semua sel disimpan sebagai teks agar angka 0 di depan (telepon, rekening) tidak hilang
class SupplierExport extends StringValueBinder implements FromArray, WithHeadings, WithEvents, WithColumnFormatting, WithCustomValueBinder
{
    public function __construct(private array $headings, private array $rows, private ?array $jenis = null) {}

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
        return array_fill_keys(range('A', 'L'), NumberFormat::FORMAT_TEXT);
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $last = max(count($this->rows) + 1, $this->jenis === null ? 1 : 50);
            $sheet->setTitle('Data Supplier');

            foreach ([18, 34, 14, 22, 18, 28, 22, 14, 22, 12, 45, 18] as $i => $width) {
                $sheet->getColumnDimension(chr(65 + $i))->setWidth($width);
            }

            $sheet->getStyle('A1:L1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0369A1']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ]);
            // Kolom wajib diberi warna berbeda
            $sheet->getStyle('A1:B1')->getFill()->getStartColor()->setRGB('B91C1C');
            $sheet->getRowDimension(1)->setRowHeight(26);
            $sheet->getStyle("A1:L$last")->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('CBD5E1');
            $sheet->freezePane('C2');
            $sheet->setAutoFilter('A1:L' . max($last, 2));

            // Kop laporan hanya untuk hasil export, template tetap polos
            if ($this->jenis === null) {
                $sheet->insertNewRowBefore(1, 4);
                $titles = ['PT MIRASA FOOD INDUSTRY', 'LAPORAN MASTER DATA SUPPLIER',
                    'Dicetak: ' . date('d/m/Y H:i') . '   |   Total data: ' . count($this->rows)];

                foreach ($titles as $i => $title) {
                    $row = $i + 1;
                    $sheet->mergeCells("A$row:L$row");
                    $sheet->setCellValue("A$row", $title);
                    $sheet->getStyle("A$row")->getAlignment()->setHorizontal('center')->setVertical('center');
                    $sheet->getRowDimension($row)->setRowHeight([26, 20, 18][$i]);
                }
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('0369A1');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');
                $sheet->getStyle('A3:L3')->getBorders()->getBottom()->setBorderStyle('medium')->getColor()->setRGB('0369A1');
                $sheet->getRowDimension(4)->setRowHeight(10);
                $sheet->getRowDimension(5)->setRowHeight(26);

                foreach ($this->headings as $i => $heading) {
                    $label = strtr(ucwords(str_replace('_', ' ', $heading)), ['Cp' => 'CP', 'Npwp' => 'NPWP', 'Ppn' => 'PPN', 'Top' => 'TOP']);
                    $sheet->setCellValue(chr(65 + $i) . '5', $label);
                }

                $end = count($this->rows) + 5;
                $sheet->getStyle('A6:L' . max($end, 6))->getAlignment()->setVertical('top')->setWrapText(true);
                $sheet->freezePane('C6');
                $sheet->setAutoFilter('A5:L' . max($end, 6));
                $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);
                $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(5, 5);
            }

            if ($this->jenis !== null) {
                $this->addGuide($sheet);
            }
        }];
    }

    // Sheet petunjuk + dropdown kode jenis (khusus template)
    private function addGuide($sheet): void
    {
        $guide = $sheet->getParent()->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['PETUNJUK PENGISIAN'],
            ['Kolom merah (kode_supplier, nama_supplier) wajib diisi.'],
            ['Jangan mengubah judul kolom. Isi data pada sheet "Data Supplier".'],
            ['top_hari diisi angka 0 - 365 (0 = tunai).'],
            ['Kode supplier yang sudah terdaftar akan diperbarui.'],
            [],
            ['Kode Jenis', 'Nama Jenis'],
        ]);
        $row = 8;
        foreach ($this->jenis as $code => $name) {
            $guide->setCellValueExplicit("A$row", (string) $code, 's');
            $guide->setCellValueExplicit("B$row", (string) $name, 's');
            $row++;
        }
        $guide->getColumnDimension('A')->setWidth(18);
        $guide->getColumnDimension('B')->setWidth(55);
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $guide->getStyle('A7:B7')->getFont()->setBold(true);

        if ($this->jenis) {
            $list = new DataValidation();
            $list->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                ->setShowErrorMessage(true)->setFormula1('Petunjuk!$A$8:$A$' . ($row - 1));
            for ($i = 2; $i <= 500; $i++) {
                $sheet->getCell("C$i")->setDataValidation(clone $list);
            }
        }
        $sheet->getParent()->setActiveSheetIndex(0);
    }
}
