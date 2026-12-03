<?php

namespace App\Exports\Manajemen;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Export Kode Shift: kolom sama dengan tabel di halaman Kode Shift. */
class KodeShiftExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnFormatting, WithTitle, ShouldAutoSize
{
    /**
     * @param Collection $shifts  koleksi MstKodeShift (urut seperti di halaman)
     * @param Collection $pakai   kode => jumlah baris jadwal yang memakai
     */
    public function __construct(private Collection $shifts, private Collection $pakai) {}

    public function collection(): Collection
    {
        return $this->shifts;
    }

    public function title(): string
    {
        return 'Kode Shift';
    }

    public function headings(): array
    {
        return [
            'Kode', 'Hari Berlaku', 'Jam Masuk', 'Jam Pulang', 'Pulang Hari Berikutnya',
            'Istirahat Sen-Kam (jam)', 'Istirahat Jumat (jam)', 'Istirahat Sabtu (jam)', 'Standar (jam)',
            'Jenis', 'Keterangan', 'Dipakai (baris jadwal)', 'Status',
        ];
    }

    public function map($s): array
    {
        return [
            $s->kode,
            $s->hari,
            $s->jam_masuk ? substr($s->jam_masuk, 0, 5) : '-',
            $s->jam_pulang ? substr($s->jam_pulang, 0, 5) : '-',
            $s->lintas_hari ? 'Ya' : 'Tidak',
            (float) $s->istirahat_default,
            $s->istirahat_jumat !== null ? (float) $s->istirahat_jumat : null,   // kosong = sama dengan Sen-Kam
            $s->istirahat_sabtu !== null ? (float) $s->istirahat_sabtu : null,
            $s->standar_jam !== null ? (float) $s->standar_jam : null,
            ucfirst($s->jenis),
            $s->keterangan,
            (int) ($this->pakai[$s->kode] ?? 0),
            $s->aktif ? 'Aktif' : 'Nonaktif',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'F' => '0.0', 'G' => '0.0', 'H' => '0.0', 'I' => '0.0',
            'L' => '#,##0',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $akhir = max(1, $sheet->getHighestRow());

        $sheet->getStyle('A1:M1')->getFill()->setFillType('solid')->getStartColor()->setRGB('9DC3E6');
        $sheet->getStyle('A1:M1')->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
        $sheet->getStyle("A1:M{$akhir}")->getBorders()->getAllBorders()->setBorderStyle('thin');
        $sheet->getStyle("C2:E{$akhir}")->getAlignment()->setHorizontal('center');
        $sheet->getStyle("F2:I{$akhir}")->getAlignment()->setHorizontal('center');
        $sheet->getStyle("M2:M{$akhir}")->getAlignment()->setHorizontal('center');
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->freezePane('B2');
        $sheet->setAutoFilter("A1:M{$akhir}");

        return [1 => ['font' => ['bold' => true]]];
    }
}
