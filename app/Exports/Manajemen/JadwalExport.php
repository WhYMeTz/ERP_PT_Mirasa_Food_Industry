<?php

namespace App\Exports\Manajemen;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/**
 * Export Jadwal Karyawan sesuai filter halaman Jadwal.
 * Tata letak: judul (baris 1-3), info filter (baris 4), tabel mulai baris 5, sama seperti export Finger Print.
 */
class JadwalExport implements FromCollection, WithHeadings, WithMapping, WithCustomStartCell, WithColumnFormatting, WithTitle, WithEvents
{
    private const BIRU_TUA = '1F4E78';
    private const BARIS_HEADER = 5;
    private const KOLOM_AKHIR = 'K';

    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private int $no = 0;

    /**
     * @param Collection $rows      koleksi TrxJadwalKaryawan (sudah terfilter dan terurut)
     * @param Collection $shiftMap  kode => MstKodeShift
     * @param string     $filter    keterangan filter aktif (kosong = tanpa filter tambahan)
     */
    public function __construct(
        private Collection $rows,
        private Collection $shiftMap,
        private string $dari,
        private string $sampai,
        private string $filter = '',
    ) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function startCell(): string
    {
        return 'A' . self::BARIS_HEADER;
    }

    public function title(): string
    {
        return 'Jadwal';
    }

    public function headings(): array
    {
        return ['No', 'Tanggal', 'Hari', 'ID Absen', 'Nama Karyawan', 'Kelompok Kerja', 'Kode Shift', 'Jam Masuk', 'Jam Pulang', 'Istirahat (jam)', 'Sumber Istirahat'];
    }

    public function map($j): array
    {
        $s = $this->shiftMap[$j->kode_shift] ?? null;

        $bawaan = null;
        if ($s) {
            $bawaan = match ($j->tanggal->dayOfWeek) {
                Carbon::FRIDAY   => $s->istirahat_jumat,
                Carbon::SATURDAY => $s->istirahat_sabtu,
                default          => null,
            } ?? $s->istirahat_default;
        }
        $ist = $j->istirahat_jam ?? $bawaan;

        return [
            ++$this->no,
            Date::dateTimeToExcel($j->tanggal),
            self::HARI[$j->tanggal->dayOfWeek],
            (string) $j->id_absen,
            $j->nama,
            $j->kelompok_kerja,
            $j->kode_shift,
            $s?->jam_masuk ? substr($s->jam_masuk, 0, 5) : '-',
            $s?->jam_pulang ? substr($s->jam_pulang, 0, 5) . ($s->lintas_hari ? ' (+1)' : '') : '-',
            $ist !== null ? (float) $ist : null,
            $j->istirahat_jam === null ? 'Bawaan shift' : 'Diatur manual',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_DATE_DDMMYYYY,
            'D' => NumberFormat::FORMAT_TEXT,   // ID absen: angka 0 di depan dipertahankan
            'J' => '0.0',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $ws    = $event->sheet->getDelegate();
                $h     = self::BARIS_HEADER;
                $k     = self::KOLOM_AKHIR;
                $awal  = $h + 1;
                $akhir = $h + $this->rows->count();
                $akhir = max($akhir, $awal);

                $tgl = fn (string $s) => Carbon::parse($s)->locale('id')->translatedFormat('d F Y');

                // ---- judul ----
                foreach ([1, 2, 3, 4] as $r) {
                    $ws->mergeCells("A{$r}:{$k}{$r}");
                    $ws->getStyle("A{$r}")->getAlignment()->setHorizontal('center')->setVertical('center');
                }
                $ws->setCellValue('A1', 'LAPORAN JADWAL KARYAWAN');
                $ws->setCellValue('A2', 'PT Mirasa Food Industry');
                $ws->setCellValue('A3', 'Periode: ' . $tgl($this->dari) . ' s/d ' . $tgl($this->sampai));
                $ws->setCellValue('A4', $this->filter !== '' ? 'Filter: ' . $this->filter : '');

                $ws->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::BIRU_TUA);
                $ws->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                $ws->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('666666');
                $ws->getStyle('A4')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('888888');
                $ws->getRowDimension(1)->setRowHeight(26);

                // ---- header tabel ----
                $head = "A{$h}:{$k}{$h}";
                $ws->getStyle($head)->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                    'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::BIRU_TUA]],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
                ]);
                $ws->getRowDimension($h)->setRowHeight(28);

                // ---- isi tabel: sedikit pemanggilan gaya (per blok, bukan per baris) supaya cepat ----
                $tabel = "A{$h}:{$k}{$akhir}";
                $ws->getStyle($tabel)->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => 'BFBFBF']]],
                ]);
                $ws->getStyle("A{$awal}:D{$akhir}")->getAlignment()->setHorizontal('center')->setVertical('center');
                $ws->getStyle("E{$awal}:F{$akhir}")->getAlignment()->setHorizontal('left')->setVertical('center');
                $ws->getStyle("G{$awal}:{$k}{$akhir}")->getAlignment()->setHorizontal('center')->setVertical('center');
                $ws->getDefaultRowDimension()->setRowHeight(19);

                // baris selang-seling lewat satu aturan format bersyarat (jauh lebih ringan daripada mewarnai tiap baris)
                $selang = new Conditional();
                $selang->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('MOD(ROW(),2)=1');
                $selang->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)
                    ->setStartColor(new Color('FFEAF2FA'))
                    ->setEndColor(new Color('FFEAF2FA'));
                $ws->getStyle("A{$awal}:{$k}{$akhir}")->setConditionalStyles([$selang]);

                // ---- ringkasan di bawah tabel ----
                $total = $akhir + 2;
                $karyawan = $this->rows->pluck('id_absen')->unique()->count();
                $ws->mergeCells("A{$total}:{$k}{$total}");
                $ws->setCellValue("A{$total}", 'Total: ' . number_format($this->rows->count(), 0, ',', '.') . ' baris jadwal, ' . number_format($karyawan, 0, ',', '.') . ' karyawan');
                $ws->getStyle("A{$total}")->getFont()->setBold(true);

                // ---- lebar kolom (cukup lebar agar tombol filter tidak menutup judul) ----
                foreach (['A' => 7, 'B' => 14, 'C' => 12, 'D' => 14, 'E' => 34, 'F' => 22, 'G' => 13, 'H' => 13, 'I' => 14, 'J' => 15, 'K' => 18] as $kol => $w) {
                    $ws->getColumnDimension($kol)->setWidth($w);
                }

                // ---- filter, bekukan header, pengaturan cetak ----
                $ws->setAutoFilter($tabel);
                $ws->freezePane('A' . $awal);

                $ws->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setPaperSize(PageSetup::PAPERSIZE_A4)
                    ->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(0)
                    ->setRowsToRepeatAtTopByStartAndEnd($h, $h);
                $ws->getHeaderFooter()->setOddFooter('&L&8Dokumen dihasilkan otomatis oleh sistem ERP PT Mirasa Food Industry&R&8Halaman &P dari &N');
            },
        ];
    }
}
