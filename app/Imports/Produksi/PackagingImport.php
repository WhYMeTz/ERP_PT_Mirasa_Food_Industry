<?php

namespace App\Imports\Produksi;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Services\Produksi\PackagingService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class PackagingImport
{
    public array $results = [];
    public int $successCount = 0;
    public int $errorCount = 0;

    const DATA_START_ROW = 7;

    public function __construct(
        protected PackagingService $packagingService
    ) {}

    public function import(UploadedFile $file): void
    {
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();

        if ($highestRow < self::DATA_START_ROW) {
            throw new Exception('File Excel tidak memiliki baris data pengemasan (dimulai dari baris 7).');
        }

        $barangMap = MstBarang::with('satuanDasar')
            ->where('deleted_st', false)
            ->get()
            ->keyBy(fn($b) => strtoupper(trim((string) $b->barang_cd)));

        $gudangList = MstGudang::where('deleted_st', false)->where('active_st', true)->get();
        $defaultFgGudang = $gudangList->first(fn($g) => strtoupper((string) $g->tipe_gudang_cd) === 'FG')
            ?: $gudangList->first();

        $userName = Auth::user()?->karyawan?->karyawan_nm
            ?? Auth::user()?->name
            ?? 'Admin Import';

        for ($r = self::DATA_START_ROW; $r <= $highestRow; $r++) {
            $kodeFg    = strtoupper(trim((string) $sheet->getCell('D' . $r)->getValue()));
            $qtyKarton = (float) $sheet->getCell('F' . $r)->getValue();

            if ($kodeFg === '' && $qtyKarton <= 0) {
                continue;
            }

            try {
                if ($kodeFg === '') {
                    throw new Exception('Kode Produk FG wajib diisi.');
                }
                if ($qtyKarton <= 0) {
                    throw new Exception('Hasil Kemas (Karton) harus lebih dari 0.');
                }

                $barangFg = $barangMap->get($kodeFg);
                if (!$barangFg) {
                    throw new Exception("Kode Produk FG '{$kodeFg}' tidak ditemukan di Master Barang.");
                }

                $tglVal = $sheet->getCell('B' . $r)->getValue();
                if (is_numeric($tglVal)) {
                    $packTgl = Carbon::instance(Date::excelToDateTimeObject($tglVal))->format('Y-m-d');
                } elseif (!empty($tglVal)) {
                    $packTgl = Carbon::parse((string) $tglVal)->format('Y-m-d');
                } else {
                    $packTgl = date('Y-m-d');
                }

                $shift      = strtoupper(trim((string) $sheet->getCell('C' . $r)->getValue())) ?: 'A';
                $sisaPack   = max(0, (float) $sheet->getCell('G' . $r)->getValue());
                $kodeGdg    = strtoupper(trim((string) $sheet->getCell('H' . $r)->getValue()));
                $kodeWip    = strtoupper(trim((string) $sheet->getCell('I' . $r)->getValue()));
                $qtyWipKg   = max(0, (float) $sheet->getCell('J' . $r)->getValue());
                $operatorNm = trim((string) $sheet->getCell('K' . $r)->getValue()) ?: $userName;
                $catatan    = trim((string) $sheet->getCell('L' . $r)->getValue());

                $gudang = $defaultFgGudang;
                if ($kodeGdg !== '') {
                    $matchedGdg = $gudangList->first(fn($g) => strtoupper(trim((string) $g->gudang_cd)) === $kodeGdg);
                    if ($matchedGdg) {
                        $gudang = $matchedGdg;
                    }
                }
                if (!$gudang) {
                    throw new Exception('Gudang FG tidak ditemukan.');
                }

                $items = [];
                if ($kodeWip !== '' && $qtyWipKg > 0) {
                    $barangWip = $barangMap->get($kodeWip);
                    if (!$barangWip) {
                        throw new Exception("Kode WIP '{$kodeWip}' tidak ditemukan di Master Barang.");
                    }
                    $items[] = [
                        'barang_id'      => (int) $barangWip->barang_id,
                        'kategori_bahan' => 'WIP',
                        'batch_no'       => null,
                        'qty_standar'    => $qtyWipKg,
                        'qty_aktual'     => $qtyWipKg,
                        'satuan_cd'      => $barangWip->satuanDasar?->satuan_cd ?? 'KG',
                        'harga_satuan'   => (float) ($barangWip->harga_beli_standar ?? 0),
                    ];
                }

                $payload = [
                    'pack_tgl'          => $packTgl,
                    'shift'             => $shift,
                    'operator_nama'     => $operatorNm,
                    'gudang_id'         => (int) $gudang->gudang_id,
                    'gudang_asal_id'    => (int) $gudang->gudang_id,
                    'barang_jadi_id'    => (int) $barangFg->barang_id,
                    'target_karton_qty' => $qtyKarton,
                    'hasil_karton_qty'  => $qtyKarton,
                    'hasil_pack_qty'    => $sisaPack,
                    'satuan_hasil'      => 'KARTON',
                    'catatan_txt'       => $catatan ?: 'Import Excel Riwayat Pengemasan',
                    'items'             => $items,
                ];

                $hdr = $this->packagingService->storePackaging($payload, $userName);
                $this->successCount++;
                $this->results[] = [
                    'row'     => $r,
                    'status'  => 'success',
                    'message' => "Baris {$r}: {$hdr->pack_no} berhasil diimport (Menunggu Verifikasi Gudang).",
                ];
            } catch (Exception $e) {
                $this->errorCount++;
                $this->results[] = [
                    'row'     => $r,
                    'status'  => 'error',
                    'message' => "Baris {$r}: {$e->getMessage()}",
                ];
            }
        }
    }
}
