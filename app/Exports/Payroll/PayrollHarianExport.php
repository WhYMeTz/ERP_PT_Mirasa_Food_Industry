<?php

namespace App\Exports\Payroll;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PayrollHarianExport implements FromArray, WithHeadings, ShouldAutoSize, WithColumnFormatting, WithStyles, WithStrictNullComparison
{
    public function __construct(private array $laporan)
    {
    }

    public function headings(): array
    {
        $periode = Carbon::createFromFormat('!Y-m', $this->laporan['periode'])->locale('id')->translatedFormat('F Y');
        $kolom = ['Tanggal'];
        foreach (['IFM', 'Manual', 'Packing', 'Rengginang', 'Total Langsung', 'Tidak Langsung', 'Total'] as $nama) {
            array_push($kolom, "$nama (orang)", "$nama (Rp)");
        }

        return [
            ['REKAPITULASI PAYROLL HARIAN'],
            ['PT Mirasa Food Industry'],
            ['Periode: ' . $periode],
            [''],
            $kolom,
        ];
    }

    public function array(): array
    {
        $data = [];
        foreach (array_reverse($this->laporan['hari']) as $h) {
            $data[] = $this->baris(Carbon::parse($h['tanggal'])->format('d-m-Y'), $h);
        }
        $data[] = $this->baris('TOTAL', $this->laporan['total']);

        return $data;
    }

    private function baris(string $label, array $h): array
    {
        $p = fn (array $s) => [$s['orang'], $s['biaya']];

        return array_merge(
            [$label],
            $p($h['kel']['LANGSUNG IFM']), $p($h['kel']['LANGSUNG MANUAL']), $p($h['kel']['LANGSUNG PACKING']), $p($h['kel']['LANGSUNG RENGGINANG']),
            $p($h['langsung']), $p($h['tidak']), $p($h['total'])
        );
    }

    public function columnFormats(): array
    {
        $rp = '#,##0';

        return ['C' => $rp, 'E' => $rp, 'G' => $rp, 'I' => $rp, 'K' => $rp, 'M' => $rp, 'O' => $rp];
    }

    public function styles(Worksheet $sheet): array
    {
        $akhir = count($this->laporan['hari']) + 6;   // baris TOTAL: 5 baris header + data

        foreach ([1, 2, 3] as $baris) {
            $sheet->mergeCells("A{$baris}:O{$baris}");
        }
        $sheet->getStyle('A1:O3')->getAlignment()->setHorizontal('center');

        $sheet->getStyle('A5:O5')->getAlignment()->setHorizontal('center')->setVertical('center');
        $sheet->getStyle("A5:O{$akhir}")->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setRGB('CBD5E1');
        $sheet->getRowDimension(5)->setRowHeight(32);
        $sheet->setAutoFilter('A5:O' . ($akhir - 1));   // baris TOTAL tidak ikut difilter
        $sheet->freezePane('B6');

        return [
            1      => ['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1F4E78']]],
            2      => ['font' => ['bold' => true]],
            3      => ['font' => ['color' => ['rgb' => '64748B']]],
            5      => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F4E78']]],
            $akhir => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DDEBF7']]],
        ];
    }
}
