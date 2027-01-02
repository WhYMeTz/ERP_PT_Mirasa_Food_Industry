<?php

namespace App\Services\Produksi;

use App\Models\Gudang\DatPakaiHdr;
use App\Models\Gudang\DatStokBatch;
use App\Models\Gudang\DatStokLedger;
use App\Models\MasterData\MstBarang;
use App\Models\Produksi\DatProduksiHdr;
use App\Models\Produksi\DatProduksiDtl;
use App\Models\Produksi\DatProduksiAdjustmentLog;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\StokService;
use App\Services\Manajemen\PayrollHarianService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use App\Services\Produksi\TarifProduksiService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProduksiService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
        protected StokService $stokService,
        protected TarifProduksiService $tarifService,
        protected JurnalService $jurnalService,
        protected PengaturanJurnalService $pengaturanJurnalService
    ) {}

    /**
     * Mengambil laporan bulanan HPP Harian & Rendemen (Format Excel Asli PT Mirasa).
     */
    public function getMonthlyReport(int $year, int $month, ?string $lokasiPabrik = null, ?string $liniFilter = null, ?string $shiftFilter = null, ?array $allowedLiniIds = null): array
    {
        $allRecords = DatProduksiHdr::with(['pemakaianBahan.details.barang', 'gudang', 'outputs.barang'])
            ->whereYear('produksi_tgl', $year)
            ->whereMonth('produksi_tgl', $month)
            ->where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->orderBy('produksi_tgl', 'asc')
            ->orderBy('shift_cd', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        $resolveEntityFn = fn($r): string => \App\Models\MasterData\MstGudang::resolveRecordFilterCode($r->lokasi_pabrik, $r->gudang);
        $isBmbFn = fn($r) => $resolveEntityFn($r) === 'BMB';
        $isIfmFn = function ($r): bool {
            $u = strtoupper(trim((string) ($r->lini_produksi ?? '')));
            return str_contains($u, 'IFM') || str_contains($u, 'IFL') || str_contains($u, 'INDOFOOD');
        };

        $entityNameMap = collect(\App\Models\MasterData\MstGudang::getEntityFilterOptions())
            ->pluck('name', 'code')
            ->all();

        $countTotalHari = $allRecords->groupBy(fn($r) => Carbon::parse($r->produksi_tgl)->toDateString())->count();
        $countBaratHari = $allRecords->filter(fn($r) => $resolveEntityFn($r) === 'MFI')->groupBy(fn($r) => Carbon::parse($r->produksi_tgl)->toDateString())->count();
        $countTimurHari = $allRecords->filter($isBmbFn)->groupBy(fn($r) => Carbon::parse($r->produksi_tgl)->toDateString())->count();
        $entityDayCounts = [];
        foreach ($allRecords->groupBy($resolveEntityFn) as $eCd => $eRows) {
            $entityDayCounts[$eCd] = $eRows->groupBy(fn($r) => Carbon::parse($r->produksi_tgl)->toDateString())->count();
        }

        // Filter Pabrik / Entitas Dinamis dari Master Perusahaan
        $records = $allRecords;
        $targetEntityRaw = strtoupper(trim((string) ($lokasiPabrik ?? '')));
        if ($targetEntityRaw !== '' && $targetEntityRaw !== 'ALL') {
            $targetEntity = \App\Models\MasterData\MstGudang::normalizeFilterCode($targetEntityRaw);
            $records = $records->filter(fn($r) => $resolveEntityFn($r) === $targetEntity);
        }

        // Filter Lini Dinamis dari Master Lini Produksi
        $wipLiniOpts = \App\Models\MasterData\MstLiniProduksi::getWipFilterOptions();
        if (is_array($allowedLiniIds)) {
            if (empty($allowedLiniIds)) {
                $records = collect();
            } else {
                $records = $records->filter(function ($r) use ($allowedLiniIds, $wipLiniOpts) {
                    if (!empty($r->lini_id)) {
                        return in_array((int) $r->lini_id, $allowedLiniIds, true);
                    }
                    foreach ($wipLiniOpts as $opt) {
                        if (in_array((int) $opt['lini_id'], $allowedLiniIds, true)
                            && \App\Models\MasterData\MstLiniProduksi::matchesLiniFilter($r, $opt['code'], $wipLiniOpts)) {
                            return true;
                        }
                    }
                    return false;
                });
            }
        }
        $liniNorm = strtoupper(trim((string) ($liniFilter ?? '')));
        if ($liniNorm !== '' && $liniNorm !== 'ALL') {
            $records = $records->filter(fn($r) => \App\Models\MasterData\MstLiniProduksi::matchesLiniFilter($r, $liniNorm, $wipLiniOpts));
        }

        // Filter Shift (A / B)
        $shiftNorm = strtoupper(trim((string) ($shiftFilter ?? '')));
        if (in_array($shiftNorm, ['A', 'B'], true)) {
            $records = $records->filter(function ($r) use ($shiftNorm) {
                $sc = strtoupper(trim((string) ($r->shift_cd ?? '')));
                return $sc === $shiftNorm || str_contains($sc, $shiftNorm);
            });
        }

        // Filter dokumen yang telah selesai dilakukan penarikan & finalisasi HPP oleh Finance
        $finalizedRecords = $records->filter(function ($r) {
            return ((float) $r->cng_nilai > 0 || (float) $r->tk_total_nilai > 0 || str_contains($r->catatan_txt ?? '', '[HPP FINAL') || str_contains($r->catatan_txt ?? '', 'HPP Finance'));
        });
        $hasFinalized = $finalizedRecords->isNotEmpty();

        // Hitung Grand Total Kumulatif Bulanan
        $totalWipSum = 0;
        foreach ($records as $r) {
            $w = (float) $r->total_wip_qty;
            if ($w <= 0 && $r->outputs && $r->outputs->isNotEmpty()) {
                $w = (float) $r->outputs->sum('qty_kg');
            }
            $totalWipSum += $w;
        }

        // Hitung Grand Total WIP khusus dari dokumen yang telah final HPP
        $finalizedWipSum = 0;
        foreach ($finalizedRecords as $r) {
            $w = (float) $r->total_wip_qty;
            if ($w <= 0 && $r->outputs && $r->outputs->isNotEmpty()) {
                $w = (float) $r->outputs->sum('qty_kg');
            }
            $finalizedWipSum += $w;
        }

        $totals = [
            'total_karton'                => $hasFinalized ? (int) $finalizedRecords->sum('qty_karton') : 0,
            'singkong_qty'                => $hasFinalized ? (float) $finalizedRecords->sum('singkong_qty') : 0,
            'singkong_nilai'              => $hasFinalized ? (float) $finalizedRecords->sum('singkong_nilai') : 0,
            'minyak_sawit_qty'            => $hasFinalized ? (float) $finalizedRecords->sum('minyak_sawit_qty') : 0,
            'minyak_kelapa_qty'           => $hasFinalized ? (float) $finalizedRecords->sum('minyak_kelapa_qty') : 0,
            'minyak_nilai'                => $hasFinalized ? (float) $finalizedRecords->sum('minyak_nilai') : 0,
            'cng_nm3'                     => $hasFinalized ? (float) $finalizedRecords->sum('cng_nm3') : 0,
            'cng_mmbtu'                   => $hasFinalized ? (float) $finalizedRecords->sum('cng_mmbtu') : 0,
            'cng_nilai'                   => $hasFinalized ? (float) $finalizedRecords->sum('cng_nilai') : 0,
            'tk_jumlah_org'               => $hasFinalized ? (int) $finalizedRecords->sum(function ($r) {
                return $r->tk_jumlah_org ?: ($r->tk_langsung_org + $r->tk_tidak_langsung_org + $r->tk_training_org);
            }) : 0,
            'tk_langsung_org'             => $hasFinalized ? (int) $finalizedRecords->sum('tk_langsung_org') : 0,
            'tk_tidak_langsung_org'       => $hasFinalized ? (int) $finalizedRecords->sum('tk_tidak_langsung_org') : 0,
            'tk_training_org'             => $hasFinalized ? (int) $finalizedRecords->sum('tk_training_org') : 0,
            'tk_total_nilai'              => $hasFinalized ? (float) $finalizedRecords->sum('tk_total_nilai') : 0,
            'bumbu_nilai'                 => $hasFinalized ? (float) $finalizedRecords->sum('bumbu_nilai') : 0,
            'karton_baru_nilai'           => $hasFinalized ? (float) $finalizedRecords->sum('karton_baru_nilai') : 0,
            'karton_bekas_nilai'          => $hasFinalized ? (float) $finalizedRecords->sum('karton_bekas_nilai') : 0,
            'plastik_hd_nilai'            => $hasFinalized ? (float) $finalizedRecords->sum('plastik_hd_nilai') : 0,
            'lakban_besar_nilai'          => $hasFinalized ? (float) $finalizedRecords->sum('lakban_besar_nilai') : 0,
            'lakban_kecil_nilai'          => $hasFinalized ? (float) $finalizedRecords->sum('lakban_kecil_nilai') : 0,
            'tali_rafia_nilai'            => $hasFinalized ? (float) $finalizedRecords->sum('tali_rafia_nilai') : 0,
            'fotocopy_nilai'              => $hasFinalized ? (float) $finalizedRecords->sum('fotocopy_nilai') : 0,
            'sarung_tangan_plastik_nilai' => $hasFinalized ? (float) $finalizedRecords->sum('sarung_tangan_plastik_nilai') : 0,
            'sarung_tangan_kain_nilai'    => $hasFinalized ? (float) $finalizedRecords->sum('sarung_tangan_kain_nilai') : 0,
            'qc_pengawasan_nilai'         => $hasFinalized ? (float) $finalizedRecords->sum('qc_pengawasan_nilai') : 0,
            'listrik_air_telp_nilai'      => $hasFinalized ? (float) $finalizedRecords->sum('listrik_air_telp_nilai') : 0,
            'pemeliharaan_mesin_nilai'    => $hasFinalized ? (float) $finalizedRecords->sum('pemeliharaan_mesin_nilai') : 0,
            'penyusutan_mesin_nilai'      => $hasFinalized ? (float) $finalizedRecords->sum('penyusutan_mesin_nilai') : 0,
            'limbah_padat_nilai'          => $hasFinalized ? (float) $finalizedRecords->sum('limbah_padat_nilai') : 0,
            'limbah_kimia_nilai'          => $hasFinalized ? (float) $finalizedRecords->sum('limbah_kimia_nilai') : 0,
            'total_biaya_produksi'        => $hasFinalized ? (float) $finalizedRecords->sum('total_biaya_produksi') : 0,

            // Hasil Output WIP (Kg) Sesuai Format Asli Excel - Hanya akumulasi jika sudah final HPP
            'ifl_qty'                     => $hasFinalized ? (float) $finalizedRecords->sum('ifl_qty') : 0,
            'asin_barco_qty'              => $hasFinalized ? (float) $finalizedRecords->sum('asin_barco_qty') : 0,
            'asin_sawit_qty'              => $hasFinalized ? (float) $finalizedRecords->sum('asin_sawit_qty') : 0,
            'no_salt_qty'                 => $hasFinalized ? (float) $finalizedRecords->sum('no_salt_qty') : 0,
            'ucamp_qty'                   => $hasFinalized ? (float) $finalizedRecords->sum('ucamp_qty') : 0,
            'balo_gelombang_qty'          => $hasFinalized ? (float) $finalizedRecords->sum('balo_gelombang_qty') : 0,
            'balqi_qty'                   => $hasFinalized ? (float) $finalizedRecords->sum('balqi_qty') : 0,
            'berko_qty'                   => $hasFinalized ? (float) $finalizedRecords->sum('berko_qty') : 0,
            'berko_me_qty'                => $hasFinalized ? (float) $finalizedRecords->sum('berko_me_qty') : 0,
            'total_berko_qty'             => $hasFinalized ? (float) $finalizedRecords->sum('total_berko_qty') : 0,
            'total_wip_qty'               => $hasFinalized ? (float) $finalizedWipSum : 0,
            'finalized_wip_qty'           => (float) $finalizedWipSum,
        ];

        // Rasio & Rata-rata Tertimbang (Weighted Averages)
        $totals['minyak_rasio_persen'] = $totals['singkong_qty'] > 0
            ? (($totals['minyak_sawit_qty'] + $totals['minyak_kelapa_qty']) / $totals['singkong_qty']) * 100
            : 0;

        $totals['berko_persen'] = $totals['total_wip_qty'] > 0
            ? ($totals['total_berko_qty'] / $totals['total_wip_qty']) * 100
            : 0;

        $totals['berko_biasa_persen'] = $totals['total_wip_qty'] > 0
            ? ($totals['berko_qty'] / $totals['total_wip_qty']) * 100
            : 0;

        $totals['berko_me_persen'] = $totals['total_wip_qty'] > 0
            ? ($totals['berko_me_qty'] / $totals['total_wip_qty']) * 100
            : 0;

        $totals['rendemen_persen'] = $totals['singkong_qty'] > 0
            ? ($totals['total_wip_qty'] / $totals['singkong_qty']) * 100
            : 0;

        // Hitung terpisah Rendemen Singkong Kulit vs Kupas
        $kulitRecords = $hasFinalized ? $finalizedRecords->filter(function($r) {
            return strtoupper($r->singkong_tipe ?? '') !== 'KUPAS' && (float)($r->kupasan_qty ?? 0) <= 0;
        }) : collect();
        $kupasRecords = $hasFinalized ? $finalizedRecords->filter(function($r) {
            return strtoupper($r->singkong_tipe ?? '') === 'KUPAS' || (float)($r->kupasan_qty ?? 0) > 0;
        }) : collect();

        $totals['kulit_singkong_qty'] = (float) $kulitRecords->sum('singkong_qty');
        $totals['kulit_wip_qty'] = (float) $kulitRecords->sum('total_wip_qty');
        $totals['rendemen_kulit_persen'] = $totals['kulit_singkong_qty'] > 0
            ? ($totals['kulit_wip_qty'] / $totals['kulit_singkong_qty']) * 100
            : 0;

        $totals['kupas_singkong_qty'] = (float) $kupasRecords->sum('singkong_qty');
        $totals['kupas_wip_qty'] = (float) $kupasRecords->sum('total_wip_qty');
        $totals['rendemen_kupas_persen'] = $totals['kupas_singkong_qty'] > 0
            ? ($totals['kupas_wip_qty'] / $totals['kupas_singkong_qty']) * 100
            : 0;

        // HPP per kg dihitung riil hanya dari dokumen yang sudah difinalisasi HPP oleh Finance
        $totals['hpp_per_kg'] = ($hasFinalized && $finalizedWipSum > 0)
            ? ($totals['total_biaya_produksi'] / $finalizedWipSum)
            : 0;

        // Susun daftar baris kalender per hari (1 s/d 28/30/31) seperti format spreadsheet Mirasa
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $dayNamesIndo = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $days = [];
        $calcEntityData = function($eRecords, $entityCd) {
            if ($eRecords->isEmpty()) {
                return [
                    'exists'          => false,
                    'entity_cd'       => $entityCd,
                    'entity_nm'       => $entityCd === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry',
                    'produksi_id'     => null,
                    'produksi_no'     => null,
                    'is_hpp_final'    => false,
                    'bf_aktif_count'  => 0,
                    'singkong_qty'    => 0,
                    'singkong_nilai'  => 0,
                    'minyak_qty'      => 0,
                    'minyak_nilai'    => 0,
                    'cng_mmbtu'       => 0,
                    'cng_nilai'       => 0,
                    'tk_jumlah_org'   => 0,
                    'tk_total_nilai'  => 0,
                    'total_wip_qty'   => 0,
                    'rendemen_persen' => 0,
                    'total_biaya'     => 0,
                    'hpp_per_kg'      => 0,
                ];
            }

            $first = $eRecords->first();
            $singkongQty = (float) $eRecords->sum('singkong_qty');
            $singkongNilai = (float) $eRecords->sum('singkong_nilai');
            $sawitQty = (float) $eRecords->sum('minyak_sawit_qty');
            $kelapaQty = (float) $eRecords->sum('minyak_kelapa_qty');
            $minyakNilai = (float) $eRecords->sum('minyak_nilai');
            $cngMmbtu = (float) $eRecords->sum('cng_mmbtu');
            $cngNilai = (float) $eRecords->sum('cng_nilai');
            $tkJumlah = (int) $eRecords->sum(fn($r) => $r->tk_jumlah_org ?: ($r->tk_langsung_org + $r->tk_tidak_langsung_org + $r->tk_training_org));
            $tkNilai = (float) $eRecords->sum('tk_total_nilai');
            $bfAktif = (int) $eRecords->sum('bf_aktif_count');

            $wipSum = 0;
            foreach ($eRecords as $rec) {
                $w = (float) $rec->total_wip_qty;
                if ($w <= 0 && $rec->outputs && $rec->outputs->isNotEmpty()) {
                    $w = (float) $rec->outputs->sum('qty_kg');
                }
                $wipSum += $w;
            }

            $rendemen = $singkongQty > 0 ? round(($wipSum / $singkongQty) * 100, 2) : 0;
            $totalBiaya = (float) $eRecords->sum('total_biaya_produksi');
            if ($totalBiaya <= 0) {
                $totalBiaya = (float) $eRecords->sum(function($r) {
                    return (float)$r->singkong_nilai + (float)$r->minyak_nilai + (float)$r->cng_nilai
                        + (float)$r->tk_total_nilai + (float)$r->bumbu_nilai + (float)$r->karton_baru_nilai
                        + (float)$r->karton_bekas_nilai + (float)$r->plastik_hd_nilai + (float)$r->lakban_besar_nilai
                        + (float)$r->lakban_kecil_nilai + (float)$r->tali_rafia_nilai + (float)$r->fotocopy_nilai
                        + (float)$r->sarung_tangan_plastik_nilai + (float)$r->sarung_tangan_kain_nilai
                        + (float)$r->qc_pengawasan_nilai + (float)$r->listrik_air_telp_nilai
                        + (float)$r->pemeliharaan_mesin_nilai + (float)$r->penyusutan_mesin_nilai
                        + (float)$r->limbah_padat_nilai + (float)$r->limbah_kimia_nilai;
                });
            }
            $hppPerKg = $wipSum > 0 ? round($totalBiaya / $wipSum, 2) : 0;
            $isFinal = $eRecords->contains(fn($r) => (float)$r->cng_nilai > 0 || (float)$r->tk_total_nilai > 0 || str_contains($r->catatan_txt ?? '', '[HPP FINAL'));

            return [
                'exists'          => true,
                'entity_cd'       => $entityCd,
                'entity_nm'       => $entityCd === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry',
                'produksi_id'     => $first->produksi_id,
                'produksi_no'     => $first->produksi_no,
                'is_hpp_final'    => $isFinal,
                'bf_aktif_count'  => $bfAktif,
                'singkong_qty'    => $singkongQty,
                'singkong_nilai'  => $singkongNilai,
                'minyak_qty'      => $sawitQty + $kelapaQty,
                'minyak_nilai'    => $minyakNilai,
                'cng_mmbtu'       => $cngMmbtu,
                'cng_nilai'       => $cngNilai,
                'tk_jumlah_org'   => $tkJumlah,
                'tk_total_nilai'  => $tkNilai,
                'total_wip_qty'   => $wipSum,
                'rendemen_persen' => $rendemen,
                'total_biaya'     => $totalBiaya,
                'hpp_per_kg'      => $hppPerKg,
            ];
        };

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateObj = Carbon::createFromDate($year, $month, $day);
            $dayOfWeek = $dateObj->dayOfWeek;
            $hariNm = $dayNamesIndo[$dayOfWeek] ?? 'Senin';

            $dayRecords = $records->filter(function ($r) use ($dateObj) {
                return Carbon::parse($r->produksi_tgl)->isSameDay($dateObj);
            });

            if ($dayRecords->isNotEmpty()) {
                // KONSOLIDASI HARIAN (AKUMULASI SHIFT A + B KE DALAM 1 BARIS TANGGAL SESUAI SPREADSHEET EXCEL)
                $daySingkongQty = (float) $dayRecords->sum('singkong_qty');
                $daySingkongNilai = (float) $dayRecords->sum('singkong_nilai');
                $daySawitQty = (float) $dayRecords->sum('minyak_sawit_qty');
                $dayKelapaQty = (float) $dayRecords->sum('minyak_kelapa_qty');
                $dayMinyakNilai = (float) $dayRecords->sum('minyak_nilai');
                $dayMinyakRasio = $daySingkongQty > 0 ? (($daySawitQty + $dayKelapaQty) / $daySingkongQty) * 100 : 0;

                $dayCngMmbtu = (float) $dayRecords->sum('cng_mmbtu');
                $dayCngNm3 = (float) $dayRecords->sum('cng_nm3');
                if ($dayCngNm3 <= 0 && $dayCngMmbtu > 0) {
                    $dayCngNm3 = round($dayCngMmbtu * 27.921, 4);
                }
                $dayCngNilai = (float) $dayRecords->sum('cng_nilai');
                $cngFirstRec = $dayRecords->first();
                $dayCngKursJisdor = (float) ($cngFirstRec->cng_kurs_jisdor > 0 ? $cngFirstRec->cng_kurs_jisdor : 0);
                $dayCngTarifUsd = (float) ($cngFirstRec->cng_tarif_usd > 0 ? $cngFirstRec->cng_tarif_usd : 14.50);
                $dayCngTarif = (float) ($cngFirstRec->cng_tarif > 0 ? $cngFirstRec->cng_tarif : 0);
                if ($dayCngKursJisdor <= 0) {
                    $dayCngKursJisdor = (float) $this->tarifService->getJisdorRate($dateObj->format('Y-m-d'), false);
                    if ($dayCngKursJisdor <= 0) {
                        $dayCngKursJisdor = 18138.00;
                    }
                }
                if ($dayCngTarif <= 0) {
                    $dayCngTarif = round($dayCngTarifUsd * $dayCngKursJisdor, 2);
                }

                $dayBfAktif = (int) $dayRecords->sum('bf_aktif_count');
                $dayCngPerBf = $dayBfAktif > 0 ? round($dayCngMmbtu / $dayBfAktif, 3) : 0;

                // Komparasi Entitas (MFI vs BMB) untuk Audit
                $mfiRecords = $dayRecords->filter(fn($r) => !$isBmbFn($r));
                $bmbRecords = $dayRecords->filter($isBmbFn);
                $mfiSummary = $calcEntityData($mfiRecords, 'MFI');
                $bmbSummary = $calcEntityData($bmbRecords, 'BMB');

                $dayTkJumlah = (int) $dayRecords->sum(function ($r) {
                    return $r->tk_jumlah_org ?: ($r->tk_langsung_org + $r->tk_tidak_langsung_org + $r->tk_training_org);
                });
                $dayTkLangsung = (int) $dayRecords->sum('tk_langsung_org');
                $dayTkTidakLangsung = (int) $dayRecords->sum('tk_tidak_langsung_org');
                $dayTkTraining = (int) $dayRecords->sum('tk_training_org');
                $dayTkTotalNilai = (float) $dayRecords->sum('tk_total_nilai');

                $dayBumbuNilai = (float) $dayRecords->sum('bumbu_nilai');
                $dayBumbuQty = (float) $dayRecords->sum('bumbu_qty');
                $dayKartonBaru = (float) $dayRecords->sum('karton_baru_nilai');
                $dayKartonBaruQty = (float) $dayRecords->sum('karton_baru_qty');
                $dayKartonBekas = (float) $dayRecords->sum('karton_bekas_nilai');
                $dayKartonBekasQty = (float) $dayRecords->sum('karton_bekas_qty');
                $dayPlastikHd = (float) $dayRecords->sum('plastik_hd_nilai');
                $dayPlastikHdQty = (float) $dayRecords->sum('plastik_hd_qty');
                $dayLakbanBesar = (float) $dayRecords->sum('lakban_besar_nilai');
                $dayLakbanBesarQty = (float) $dayRecords->sum('lakban_besar_qty');
                $dayLakbanKecil = (float) $dayRecords->sum('lakban_kecil_nilai');
                $dayLakbanKecilQty = (float) $dayRecords->sum('lakban_kecil_qty');
                $dayTaliRafia = (float) $dayRecords->sum('tali_rafia_nilai');
                $dayTaliRafiaQty = (float) $dayRecords->sum('tali_rafia_qty');

                $dayFotocopy = (float) $dayRecords->sum('fotocopy_nilai');
                $daySarungPlastik = (float) $dayRecords->sum('sarung_tangan_plastik_nilai');
                $daySarungKain = (float) $dayRecords->sum('sarung_tangan_kain_nilai');
                $dayQc = (float) $dayRecords->sum('qc_pengawasan_nilai');
                $dayListrik = (float) $dayRecords->sum('listrik_air_telp_nilai');
                $dayPemeliharaan = (float) $dayRecords->sum('pemeliharaan_mesin_nilai');
                $dayPenyusutan = (float) $dayRecords->sum('penyusutan_mesin_nilai');
                $dayLimbahPadat = (float) $dayRecords->sum('limbah_padat_nilai');
                $dayLimbahKimia = (float) $dayRecords->sum('limbah_kimia_nilai');
                $dayTotalBiaya = (float) $dayRecords->sum('total_biaya_produksi');

                // Output Hasil Produksi WIP (Total Akumulatif)
                $dayIfl = 0;
                $dayAsinBarco = (float) $dayRecords->sum('asin_barco_qty');
                $dayAsinSawit = (float) $dayRecords->sum('asin_sawit_qty');
                $dayNoSalt = (float) $dayRecords->sum('no_salt_qty');
                $dayUcamp = (float) $dayRecords->sum('ucamp_qty');
                $dayBalo = (float) $dayRecords->sum('balo_gelombang_qty');
                $dayBalqi = (float) $dayRecords->sum('balqi_qty');
                $dayBerko = (float) $dayRecords->sum('berko_qty');
                $dayBerkoMe = (float) $dayRecords->sum('berko_me_qty');
                $dayTotalBerko = (float) $dayRecords->sum('total_berko_qty');
                if ($dayTotalBerko <= 0 && ($dayBerko > 0 || $dayBerkoMe > 0)) {
                    $dayTotalBerko = $dayBerko + $dayBerkoMe;
                }

                $dayTotalWip = 0;
                foreach ($dayRecords as $rec) {
                    $recWip = (float) $rec->total_wip_qty;
                    if ($recWip <= 0 && $rec->outputs && $rec->outputs->isNotEmpty()) {
                        $recWip = (float) $rec->outputs->sum('qty_kg');
                    }
                    $dayTotalWip += $recWip;

                    $recIfl = (float) $rec->ifl_qty;
                    if ($recIfl <= 0) {
                        $liniUpper = strtoupper($rec->lini_produksi ?? '');
                        if (str_contains($liniUpper, 'IFL') || str_contains($liniUpper, 'IFM')) {
                            $manualSum = (float) $rec->asin_barco_qty + (float) $rec->asin_sawit_qty + (float) $rec->no_salt_qty + (float) $rec->balo_gelombang_qty + (float) $rec->ucamp_qty + (float) $rec->balqi_qty;
                            if ($manualSum == 0 && $recWip > 0) {
                                $recIfl = max(0, $recWip - (float) $rec->total_berko_qty);
                            }
                        }
                    }
                    $dayIfl += $recIfl;
                }

                if ($dayTotalWip <= 0) {
                    $dayTotalWip = $dayIfl + $dayAsinBarco + $dayAsinSawit + $dayNoSalt + $dayUcamp + $dayBalo + $dayBalqi + $dayTotalBerko;
                }

                $dayBerkoPersen = $dayTotalWip > 0 ? round(($dayTotalBerko / $dayTotalWip) * 100, 2) : 0;
                $dayBerkoBiasaPersen = $dayTotalWip > 0 ? round(($dayBerko / $dayTotalWip) * 100, 2) : 0;
                $dayBerkoMePersen = $dayTotalWip > 0 ? round(($dayBerkoMe / $dayTotalWip) * 100, 2) : 0;
                $dayKulitanQty = (float) $dayRecords->sum(fn($r) => (float) ($r->kulitan_qty > 0 ? $r->kulitan_qty : $r->singkong_qty));
                $dayKupasanQty = (float) $dayRecords->sum(function ($r) {
                    $kulit = (float) ($r->kulitan_qty > 0 ? $r->kulitan_qty : $r->singkong_qty);
                    $kupas = (float) ($r->kupasan_qty ?? 0);
                    // Jika record CAMPUR lama (kupasan_qty belum mencakup konversi kulit), pastikan setara kupas konsisten
                    if ($kulit > 0 && $kupas > 0 && abs($kupas - ($kulit * 0.711)) > 1.0) {
                        return round($kulit * 0.711, 4);
                    }
                    return $kupas > 0 ? $kupas : round($kulit * 0.711, 4);
                });
                if ($dayRecords->count() > 1) {
                    // Multi-SPK pada hari yang sama: hitung rata-rata rendemen dari tiap SPK yang punya input bahan & WIP (jangan jumlahkan WIP mentah ke bahan yang tidak sepadan)
                    $spkRendemenKulitList = [];
                    $spkRendemenKupasList = [];
                    foreach ($dayRecords as $r) {
                        $rKulit = (float) ($r->kulitan_qty > 0 ? $r->kulitan_qty : $r->singkong_qty);
                        $rWip = (float) $r->total_wip_qty;
                        if ($rWip <= 0 && $r->outputs && $r->outputs->isNotEmpty()) {
                            $rWip = (float) $r->outputs->sum('qty_kg');
                        }
                        if ($rKulit > 0 && $rWip > 0) {
                            $spkRendemenKulitList[] = ($rWip / $rKulit) * 100;
                            $rKupas = (float) ($r->kupasan_qty ?? 0);
                            if ($rKupas <= 0 || abs($rKupas - ($rKulit * 0.711)) > 1.0) {
                                $rKupas = round($rKulit * 0.711, 4);
                            }
                            if ($rKupas > 0) {
                                $spkRendemenKupasList[] = ($rWip / $rKupas) * 100;
                            }
                        }
                    }
                    $dayRendemen = !empty($spkRendemenKulitList)
                        ? round(array_sum($spkRendemenKulitList) / count($spkRendemenKulitList), 2)
                        : 0;
                    $dayRendemenKupas = !empty($spkRendemenKupasList)
                        ? round(array_sum($spkRendemenKupasList) / count($spkRendemenKupasList), 2)
                        : 0;
                } else {
                    $dayRendemen = $dayKulitanQty > 0 && $dayTotalWip > 0 ? round(($dayTotalWip / $dayKulitanQty) * 100, 2) : 0;
                    $dayRendemenKupas = $dayKupasanQty > 0 && $dayTotalWip > 0 ? round(($dayTotalWip / $dayKupasanQty) * 100, 2) : 0;
                }
                $dayHpp = $dayTotalWip > 0 && $dayTotalBiaya > 0 ? round($dayTotalBiaya / $dayTotalWip, 2) : 0;

                // Shift Metadata
                $shiftCodes = $dayRecords->pluck('shift_cd')->filter()->unique()->values()->all();
                $shiftCodeStr = !empty($shiftCodes) ? implode(' + ', $shiftCodes) : 'A';
                $shiftCount = $dayRecords->count();
                $firstRec = $dayRecords->first();

                // Lini & Batch Metadata
                $liniList = $dayRecords->pluck('lini_produksi')->filter()->unique()->values()->all();
                $liniStr = !empty($liniList) ? implode(', ', $liniList) : 'Produksi Reguler';

                // Ekstraksi Batch & Akumulasi HPP per Komoditas (Utama vs Berko)
                $mainBatches = [];
                $berkoBatches = [];
                $dayProdukNames = [];
                $dayBahanUtamaItems = [];
                $dayBahanNonSingkongQty = 0.0;
                $dayBahanNonSingkongNilai = 0.0;
                $dayUtamaKg = 0;
                $dayUtamaVal = 0;
                $dayBerkoKg = 0;
                $dayBerkoVal = 0;

                $seenPemakaianIdsForDay = [];
                foreach ($dayRecords as $rec) {
                    $recPakaiId = (int) ($rec->pakai_id ?? 0);
                    if ($rec->pemakaianBahan && $rec->pemakaianBahan->details && ($recPakaiId <= 0 || !in_array($recPakaiId, $seenPemakaianIdsForDay, true))) {
                        if ($recPakaiId > 0) {
                            $seenPemakaianIdsForDay[] = $recPakaiId;
                        }
                        foreach ($rec->pemakaianBahan->details as $pDtl) {
                            $bNm = trim((string) ($pDtl->barang?->barang_nm ?? ''));
                            $bNmU = strtoupper($bNm);
                            $bCdU = strtoupper((string) ($pDtl->barang?->barang_cd ?? ''));
                            $isAux = str_contains($bNmU, 'MINYAK') || str_contains($bNmU, 'BUMBU') || str_contains($bNmU, 'GARAM')
                                || str_contains($bNmU, 'KARTON') || str_contains($bNmU, 'DUS') || str_contains($bNmU, 'PLASTIK')
                                || str_contains($bNmU, 'LAKBAN') || str_contains($bNmU, 'TALI') || str_contains($bNmU, 'SARUNG')
                                || str_starts_with($bCdU, 'BP-') || str_starts_with($bCdU, 'KM-');
                            if (!$isAux && $bNm !== '') {
                                $qOut = (float) ($pDtl->qty_keluar ?? 0);
                                $vOut = (float) ($pDtl->total_nilai ?? 0);
                                $sat = strtoupper((string) ($pDtl->barang?->satuanDasar?->satuan_cd ?? 'KG'));
                                if (!isset($dayBahanUtamaItems[$bNm])) {
                                    $dayBahanUtamaItems[$bNm] = ['nama' => $bNm, 'qty' => 0.0, 'satuan' => $sat, 'nilai' => 0.0];
                                }
                                $dayBahanUtamaItems[$bNm]['qty'] += $qOut;
                                $dayBahanUtamaItems[$bNm]['nilai'] += $vOut;
                                $dayBahanNonSingkongQty += $qOut;
                                $dayBahanNonSingkongNilai += $vOut;
                            }
                        }
                    }

                    if ($rec->outputs && $rec->outputs->isNotEmpty()) {
                        foreach ($rec->outputs as $out) {
                            $bNo = trim($out->batch_no ?? '');
                            $qty = (float) $out->qty_kg;
                            $hpp = (float) $out->hpp_satuan;
                            $val = (float) $out->total_nilai;
                            if ($val <= 0 && $hpp > 0) {
                                $val = $qty * $hpp;
                            }

                            $barangNmUpper = strtoupper($out->barang?->barang_nm ?? '');
                            $barangCdUpper = strtoupper($out->barang?->barang_cd ?? '');
                            $kategoriUpper = strtoupper($out->kategori_output ?? '');

                            $isBerko = str_contains($barangNmUpper, 'BERKO') 
                                || str_contains($barangNmUpper, 'LENGKET') 
                                || str_contains($barangCdUpper, 'BRK') 
                                || str_contains($barangCdUpper, 'LGT') 
                                || str_contains($kategoriUpper, 'BERKO') 
                                || str_contains($kategoriUpper, 'BRK')
                                || str_contains($kategoriUpper, 'LGT')
                                || str_contains($kategoriUpper, 'LENGKET');

                            if ($isBerko) {
                                if (!empty($bNo) && $bNo !== '-') $berkoBatches[] = $bNo;
                                $dayBerkoKg += $qty;
                                $dayBerkoVal += $val;
                            } else {
                                if (!empty($bNo) && $bNo !== '-') $mainBatches[] = $bNo;
                                $oNmClean = trim((string) ($out->barang?->barang_nm ?? ''));
                                if ($oNmClean !== '') $dayProdukNames[] = $oNmClean;
                                $dayUtamaKg += $qty;
                                $dayUtamaVal += $val;
                            }
                        }
                    }

                    // Fallback batch utama dari header jika outputs kosong
                    if (empty($mainBatches) && !empty($rec->batch_wip_no) && $rec->batch_wip_no !== '-') {
                        $mainBatches[] = $rec->batch_wip_no;
                    }

                    // Jika ada produksi Berko pada hari itu tetapi batch di output belum tercatat, ambil dari tanggal fisik
                    if ((float)$rec->total_berko_qty > 0 && empty($berkoBatches)) {
                        $berkoBatches[] = Carbon::parse($rec->produksi_tgl)->format('d m Y');
                    }
                }

                $mainBatches = array_values(array_unique(array_filter($mainBatches)));
                $berkoBatches = array_values(array_unique(array_filter($berkoBatches)));
                $allBatches = array_values(array_unique(array_merge($mainBatches, $berkoBatches)));
                $dayProdukNames = array_values(array_unique(array_filter($dayProdukNames)));
                $dayBahanUtamaQty = $daySingkongQty > 0 ? $daySingkongQty : $dayBahanNonSingkongQty;
                $dayBahanUtamaNilai = $daySingkongNilai > 0 ? $daySingkongNilai : $dayBahanNonSingkongNilai;
                if ($dayRendemen <= 0 && $dayRecords->count() === 1 && $dayBahanUtamaQty > 0 && $dayTotalWip > 0) {
                    $dayRendemen = round(($dayTotalWip / $dayBahanUtamaQty) * 100, 2);
                }

                $dayHppUtama = $dayUtamaKg > 0 && $dayUtamaVal > 0 ? round($dayUtamaVal / $dayUtamaKg, 2) : $dayHpp;
                $dayHppBerko = $dayBerkoKg > 0 && $dayBerkoVal > 0 ? round($dayBerkoVal / $dayBerkoKg, 2) : $dayHpp;
                $hasBerko = ($dayTotalBerko > 0 || $dayBerkoKg > 0);
                $hasDifferentiatedHpp = ($dayBerkoKg > 0 && $dayUtamaKg > 0 && abs($dayHppUtama - $dayHppBerko) > 0.01);

                // Rincian Label Bumbu / Seasoning Harian (Transparansi Audit HPP)
                $dayBumbuNames = [];
                foreach ($dayRecords as $rec) {
                    if ($rec->pemakaianBahan && $rec->pemakaianBahan->details) {
                        foreach ($rec->pemakaianBahan->details as $dtl) {
                            $bNm = $dtl->barang?->barang_nm ?? '';
                            $bCd = $dtl->barang?->barang_cd ?? '';
                            if (str_contains(strtoupper($bNm), 'BUMBU') || str_contains(strtoupper($bNm), 'GARAM') || str_contains(strtoupper($bNm), 'SEASONING') || str_contains(strtoupper($bNm), 'PERENYAH') || str_starts_with(strtoupper($bCd), 'BP-BMB')) {
                                $clean = trim(preg_replace('/^(BUMBU\s+(TABUR\s+)?|BUBUK\s+)/i', '', $bNm));
                                if (!empty($clean)) {
                                    $dayBumbuNames[] = ucwords(strtolower($clean));
                                }
                            }
                        }
                    }
                    if (empty($dayBumbuNames) && $rec->outputs) {
                        foreach ($rec->outputs as $out) {
                            $oNm = strtoupper($out->barang?->barang_nm ?? '');
                            $oCd = strtoupper($out->barang?->barang_cd ?? '');
                            if (str_contains($oNm, 'BARCO') || str_contains($oCd, 'ASB')) {
                                $dayBumbuNames[] = 'Barco';
                            } elseif (str_contains($oNm, 'SAWIT') || str_contains($oCd, 'ASW')) {
                                $dayBumbuNames[] = 'Sawit';
                            } elseif (str_contains($oNm, 'BALQI') || str_contains($oNm, 'BALADO') || str_contains($oCd, 'BLQ') || str_contains($oCd, 'BBB')) {
                                $dayBumbuNames[] = 'Balado';
                            } elseif (str_contains($oNm, 'CHILLI') || str_contains($oCd, 'KCL')) {
                                $dayBumbuNames[] = 'Chilli';
                            }
                        }
                    }
                }
                $dayBumbuNames = array_values(array_unique(array_filter($dayBumbuNames)));
                $dayBumbuLabel = !empty($dayBumbuNames) ? implode(', ', $dayBumbuNames) : null;

                // Status Penetapan HPP per SPK / Shift Harian
                $pakaiUsageCount = $dayRecords->pluck('pakai_id')->filter(fn($id) => (int) $id > 0)->countBy();
                $dayShiftRecords = $dayRecords->map(function ($r) use ($resolveEntityFn, $entityNameMap, $isIfmFn, $pakaiUsageCount) {
                    $isSpkFinal = ((float) $r->cng_nilai > 0 || (float) $r->tk_total_nilai > 0 || str_contains($r->catatan_txt ?? '', '[HPP FINAL') || str_contains($r->catatan_txt ?? '', 'HPP Finance'));
                    $spkWip = (float) ($r->total_wip_qty ?: ($r->outputs ? $r->outputs->sum('qty_kg') : 0));
                    $spkMainBatches = [];
                    $spkBerkoBatches = [];
                    $spkProdukNames = [];
                    $spkUtamaKg = 0.0;
                    $spkUtamaVal = 0.0;
                    $spkBerkoKg = 0.0;
                    $spkBerkoVal = 0.0;

                    if ($r->outputs && $r->outputs->isNotEmpty()) {
                        foreach ($r->outputs as $out) {
                            $bNo = trim((string) ($out->batch_no ?? ''));
                            $qty = (float) $out->qty_kg;
                            $hpp = (float) $out->hpp_satuan;
                            $val = (float) $out->total_nilai;
                            if ($val <= 0 && $hpp > 0) {
                                $val = $qty * $hpp;
                            }

                            $bNmU = strtoupper((string) ($out->barang?->barang_nm ?? ''));
                            $bCdU = strtoupper((string) ($out->barang?->barang_cd ?? ''));
                            $katU = strtoupper((string) ($out->kategori_output ?? ''));
                            $isBrk = str_contains($bNmU, 'BERKO') || str_contains($bNmU, 'LENGKET')
                                || str_contains($bCdU, 'BRK') || str_contains($bCdU, 'LGT')
                                || str_contains($katU, 'BERKO') || str_contains($katU, 'BRK')
                                || str_contains($katU, 'LGT') || str_contains($katU, 'LENGKET');

                            if ($isBrk) {
                                if ($bNo !== '' && $bNo !== '-') $spkBerkoBatches[] = $bNo;
                                $spkBerkoKg += $qty;
                                $spkBerkoVal += $val;
                            } else {
                                if ($bNo !== '' && $bNo !== '-') $spkMainBatches[] = $bNo;
                                $oNmClean = trim((string) ($out->barang?->barang_nm ?? ''));
                                if ($oNmClean !== '') $spkProdukNames[] = $oNmClean;
                                $spkUtamaKg += $qty;
                                $spkUtamaVal += $val;
                            }
                        }
                    }
                    if (empty($spkMainBatches) && !empty($r->batch_wip_no) && $r->batch_wip_no !== '-') {
                        $spkMainBatches[] = $r->batch_wip_no;
                    }

                    $spkMainBatches = array_values(array_unique(array_filter($spkMainBatches)));
                    $spkBerkoBatches = array_values(array_unique(array_filter($spkBerkoBatches)));
                    $spkProdukNames = array_values(array_unique(array_filter($spkProdukNames)));
                    $spkTotalBerko = $spkBerkoKg > 0 ? $spkBerkoKg : (float) $r->total_berko_qty;
                    $spkBerkoPersen = $spkWip > 0 ? round(($spkTotalBerko / $spkWip) * 100, 1) : 0.0;

                    $pakaiId = (int) ($r->pakai_id ?? 0);
                    $sharesBppb = $pakaiId > 0 && ($pakaiUsageCount->get($pakaiId, 0) > 1);

                    $spkBahanQty = (float) $r->singkong_qty;
                    $spkBahanNilai = (float) $r->singkong_nilai;
                    $spkRendemen = ($spkBahanQty > 0 && $spkWip > 0) ? round(($spkWip / $spkBahanQty) * 100, 2) : 0.0;

                    $spkBiaya = $isSpkFinal ? (float) $r->total_biaya_produksi : 0.0;
                    $spkHpp = ($isSpkFinal && $spkWip > 0 && $spkBiaya > 0) ? round($spkBiaya / $spkWip, 2) : ($isSpkFinal ? (float) $r->hpp_per_kg : 0.0);
                    $spkHppUtama = ($isSpkFinal && $spkUtamaKg > 0 && $spkUtamaVal > 0) ? round($spkUtamaVal / $spkUtamaKg, 2) : $spkHpp;
                    $spkHppBerko = ($isSpkFinal && $spkBerkoKg > 0 && $spkBerkoVal > 0) ? round($spkBerkoVal / $spkBerkoKg, 2) : $spkHpp;

                    $spkEntityCd = $resolveEntityFn($r);
                    $spkEntityNm = $entityNameMap[$spkEntityCd]
                        ?? ($r->gudang?->gudang_nm ?: ($spkEntityCd === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry'));

                    return [
                        'produksi_id'            => $r->produksi_id,
                        'produksi_no'            => $r->produksi_no,
                        'pabrik_cd'              => $spkEntityCd,
                        'pabrik_nm'              => $spkEntityNm,
                        'shift_cd'               => $r->shift_cd ?? 'A',
                        'lini_produksi'          => $r->lini_produksi ?? 'Produksi Reguler',
                        'lini_short'             => trim((string) ($r->lini_produksi ?? '')) ?: 'Produksi Reguler',
                        'batch_wip_no'           => $r->batch_wip_no ?? '-',
                        'main_batches'           => $spkMainBatches,
                        'berko_batches'          => $spkBerkoBatches,
                        'produk_names'           => $spkProdukNames,
                        'singkong_qty'           => $spkBahanQty,
                        'singkong_nilai'         => $spkBahanNilai,
                        'bahan_utama_qty'        => $spkBahanQty,
                        'bahan_utama_nilai'      => $spkBahanNilai,
                        'shares_bppb'            => $sharesBppb,
                        'total_berko_qty'        => $spkTotalBerko,
                        'berko_persen'           => $spkBerkoPersen,
                        'rendemen_persen'        => $spkRendemen,
                        'total_biaya'            => $isSpkFinal ? (float) $r->total_biaya_produksi : (float) $r->total_biaya_produksi,
                        'final_total_biaya'      => $spkBiaya,
                        'total_wip'              => $spkWip,
                        'hpp_per_kg'             => $spkHpp,
                        'hpp_utama'              => $spkHppUtama,
                        'hpp_berko'              => $spkHppBerko,
                        'has_berko'              => $spkTotalBerko > 0,
                        'has_differentiated_hpp' => ($isSpkFinal && $spkBerkoKg > 0 && $spkUtamaKg > 0 && abs($spkHppUtama - $spkHppBerko) > 0.01),
                        'is_hpp_final'           => $isSpkFinal,
                        'output_summary'         => $r->outputs && $r->outputs->isNotEmpty()
                            ? $r->outputs->map(fn($o) => ($o->barang?->barang_nm ?? $o->kategori_output) . ' (' . number_format($o->qty_kg, 0, ',', '.') . ' kg)')->implode(', ')
                            : ($r->total_wip_qty > 0 ? number_format($r->total_wip_qty, 0, ',', '.') . ' kg' : 'Produksi WIP'),
                    ];
                });

                $finalizedCount = $dayShiftRecords->where('is_hpp_final', true)->count();
                $pendingCount = $dayShiftRecords->where('is_hpp_final', false)->count();
                $totalSpkCount = $dayShiftRecords->count();

                if ($pendingCount === 0) {
                    $dayHppStatus = 'all_final';
                    $isDayHppFinal = true;
                } elseif ($finalizedCount > 0) {
                    $dayHppStatus = 'partial'; // Sebagian shift/lini sudah ditarik & final, sebagian belum!
                    $isDayHppFinal = false;
                } else {
                    $dayHppStatus = 'none'; // Belum ada dokumen yang difinalisasi
                    $isDayHppFinal = false;
                }

                $pendingSpks = $dayShiftRecords->where('is_hpp_final', false)->values()->toArray();
                $finalizedSpks = $dayShiftRecords->where('is_hpp_final', true)->values()->toArray();
                $dayFinalizedBiayaTotal = (float) $dayShiftRecords->where('is_hpp_final', true)->sum('final_total_biaya');
                $dayFinalizedWipTotal = (float) $dayShiftRecords->where('is_hpp_final', true)->sum('total_wip');
                $dayFinalizedHppPerKg = ($dayFinalizedWipTotal > 0 && $dayFinalizedBiayaTotal > 0)
                    ? round($dayFinalizedBiayaTotal / $dayFinalizedWipTotal, 2)
                    : 0.0;

                $days[] = [
                    'day'                         => $day,
                    'date'                        => $dateObj->format('Y-m-d'),
                    'hari_nm'                     => $hariNm,
                    'has_data'                    => true,
                    'hpp_status'                  => $dayHppStatus,
                    'is_hpp_final'                => $isDayHppFinal,
                    'is_hpp_partial'              => ($dayHppStatus === 'partial'),
                    'finalized_spk_count'         => $finalizedCount,
                    'pending_spk_count'           => $pendingCount,
                    'total_spk_count'             => $totalSpkCount,
                    'finalized_biaya_total'       => $dayFinalizedBiayaTotal,
                    'finalized_wip_total'         => $dayFinalizedWipTotal,
                    'finalized_hpp_per_kg'        => $dayFinalizedHppPerKg,
                    'pending_spks'                => $pendingSpks,
                    'finalized_spks'              => $finalizedSpks,
                    'produksi_id'                 => $firstRec->produksi_id,
                    'produksi_ids'                => $dayRecords->pluck('produksi_id')->toArray(),
                    'produksi_no'                 => $shiftCount > 1 ? ($firstRec->produksi_no . " (+{$shiftCount} Shift)") : $firstRec->produksi_no,
                    'primary_produksi_no'         => $firstRec->produksi_no,
                    'shift_cd'                    => $shiftCodeStr,
                    'shift_count'                 => $shiftCount,
                    'lini_produksi'               => $liniStr,
                    'lini_list'                   => $liniList,
                    'batch_wip_no'                => !empty($allBatches) ? implode(', ', $allBatches) : '-',
                    'batch_list'                  => $allBatches,
                    'main_batches'                => $mainBatches,
                    'berko_batches'               => $berkoBatches,
                    'berko_batch_no'              => !empty($berkoBatches) ? implode(', ', $berkoBatches) : null,
                    'shift_records'               => $dayShiftRecords->values()->toArray(),
                    'singkong_qty'                => $daySingkongQty,
                    'singkong_nilai'              => $daySingkongNilai,
                    'bahan_utama_qty'             => $dayBahanUtamaQty,
                    'bahan_utama_nilai'           => $dayBahanUtamaNilai,
                    'bahan_utama_items'           => array_values($dayBahanUtamaItems),
                    'produk_names'                => $dayProdukNames,
                    'minyak_sawit_qty'            => $daySawitQty,
                    'minyak_kelapa_qty'           => $dayKelapaQty,
                    'minyak_nilai'                => $dayMinyakNilai,
                    'minyak_rasio_persen'         => $dayMinyakRasio,
                    'cng_nm3'                     => $dayCngNm3,
                    'cng_mmbtu'                   => $dayCngMmbtu,
                    'cng_nilai'                   => $dayCngNilai,
                    'bf_aktif_count'              => $dayBfAktif,
                    'cng_per_bf'                  => $dayCngPerBf,
                    'cng_kurs_jisdor'             => $dayCngKursJisdor,
                    'cng_tarif_usd'               => $dayCngTarifUsd,
                    'cng_tarif'                   => $dayCngTarif,
                    'tk_jumlah_org'               => $dayTkJumlah,
                    'tk_langsung_org'             => $dayTkLangsung,
                    'tk_tidak_langsung_org'       => $dayTkTidakLangsung,
                    'tk_training_org'             => $dayTkTraining,
                    'tk_total_nilai'              => $dayTkTotalNilai,
                    'bumbu_qty'                   => $dayBumbuQty,
                    'bumbu_nilai'                 => $dayBumbuNilai,
                    'bumbu_label'                 => $dayBumbuLabel,
                    'karton_baru_qty'             => $dayKartonBaruQty,
                    'karton_baru_nilai'           => $dayKartonBaru,
                    'karton_bekas_qty'            => $dayKartonBekasQty,
                    'karton_bekas_nilai'          => $dayKartonBekas,
                    'plastik_hd_qty'              => $dayPlastikHdQty,
                    'plastik_hd_nilai'            => $dayPlastikHd,
                    'lakban_besar_qty'            => $dayLakbanBesarQty,
                    'lakban_besar_nilai'          => $dayLakbanBesar,
                    'lakban_kecil_qty'            => $dayLakbanKecilQty,
                    'lakban_kecil_nilai'          => $dayLakbanKecil,
                    'tali_rafia_qty'              => $dayTaliRafiaQty,
                    'tali_rafia_nilai'            => $dayTaliRafia,
                    'fotocopy_nilai'              => $dayFotocopy,
                    'sarung_tangan_plastik_nilai' => $daySarungPlastik,
                    'sarung_tangan_kain_nilai'    => $daySarungKain,
                    'qc_pengawasan_nilai'         => $dayQc,
                    'listrik_air_telp_nilai'      => $dayListrik,
                    'pemeliharaan_mesin_nilai'    => $dayPemeliharaan,
                    'penyusutan_mesin_nilai'      => $dayPenyusutan,
                    'limbah_padat_nilai'          => $dayLimbahPadat,
                    'limbah_kimia_nilai'          => $dayLimbahKimia,
                    'total_biaya_produksi'        => $dayTotalBiaya,
                    'ifl_qty'                     => $dayIfl,
                    'asin_barco_qty'              => $dayAsinBarco,
                    'asin_sawit_qty'              => $dayAsinSawit,
                    'no_salt_qty'                 => $dayNoSalt,
                    'ucamp_qty'                   => $dayUcamp,
                    'balo_gelombang_qty'          => $dayBalo,
                    'balqi_qty'                   => $dayBalqi,
                    'berko_qty'                   => $dayBerko,
                    'berko_me_qty'                => $dayBerkoMe,
                    'total_berko_qty'             => $dayTotalBerko,
                    'berko_persen'                => $dayBerkoPersen,
                    'berko_biasa_persen'          => $dayBerkoBiasaPersen,
                    'berko_me_persen'             => $dayBerkoMePersen,
                    'total_wip_qty'               => $dayTotalWip,
                    'rendemen_persen'             => $dayRendemen,
                    'rendemen_kupas_persen'       => $dayRendemenKupas,
                    'singkong_tipe'               => (function () use ($dayRecords, $dayBahanUtamaItems) {
                        $hasKulit = false;
                        $hasKupas = false;
                        foreach ($dayBahanUtamaItems as $bIt) {
                            $nm = strtoupper((string) ($bIt['nama'] ?? ''));
                            if (str_contains($nm, 'SINGKONG')) {
                                if (str_contains($nm, 'KUPAS')) {
                                    $hasKupas = true;
                                } else {
                                    $hasKulit = true;
                                }
                            }
                        }
                        if ($hasKulit && $hasKupas) return 'CAMPUR';
                        if ($hasKupas) return 'KUPAS';
                        if ($hasKulit) return 'KULIT';
                        // Fallback dari kolom kulitan_qty vs kupasan_qty jika tidak ada BPPB
                        $allKupas = $dayRecords->every(fn($r) => (float) ($r->kupasan_qty ?? 0) > 0 && abs((float) $r->singkong_qty - (float) $r->kupasan_qty) < 0.1);
                        return $allKupas ? 'KUPAS' : 'KULIT';
                    })(),
                    'hpp_per_kg'                  => $dayHpp,
                    'hpp_utama'                   => $dayHppUtama,
                    'hpp_berko'                   => $dayHppBerko,
                    'has_berko'                   => $hasBerko,
                    'has_differentiated_hpp'      => $hasDifferentiatedHpp,
                    'day_utama_kg'                => $dayUtamaKg,
                    'day_berko_kg'                => $dayBerkoKg,
                    'entity_summary'              => [
                        'has_mfi'   => $mfiSummary['exists'],
                        'has_bmb'   => $bmbSummary['exists'],
                        'is_multi'  => $dayShiftRecords->pluck('pabrik_cd')->unique()->count() > 1,
                        'entities'  => $dayShiftRecords
                            ->map(fn($sr) => ['code' => $sr['pabrik_cd'], 'name' => $sr['pabrik_nm'] ?? $sr['pabrik_cd']])
                            ->unique('code')
                            ->values()
                            ->all(),
                        'mfi'       => $mfiSummary,
                        'bmb'       => $bmbSummary,
                    ],
                ];
            } else {
                $days[] = [
                    'day'                         => $day,
                    'date'                        => $dateObj->format('Y-m-d'),
                    'hari_nm'                     => $hariNm,
                    'has_data'                    => false,
                    'is_hpp_final'                => false,
                    'has_berko'                   => false,
                    'has_differentiated_hpp'      => false,
                    'hpp_utama'                   => 0,
                    'hpp_berko'                   => 0,
                    'day_utama_kg'                => 0,
                    'day_berko_kg'                => 0,
                    'produksi_id'                 => null,
                    'produksi_ids'                => [],
                    'produksi_no'                 => null,
                    'shift_cd'                    => null,
                    'shift_count'                 => 0,
                    'shift_records'               => [],
                    'lini_produksi'               => null,
                    'lini_list'                   => [],
                    'batch_wip_no'                => null,
                    'batch_list'                  => [],
                    'main_batches'                => [],
                    'berko_batches'               => [],
                    'berko_batch_no'              => null,
                    'primary_produksi_no'         => null,
                    'singkong_qty'                => 0,
                    'singkong_nilai'              => 0,
                    'minyak_sawit_qty'            => 0,
                    'minyak_kelapa_qty'           => 0,
                    'minyak_nilai'                => 0,
                    'minyak_rasio_persen'         => 0,
                    'cng_mmbtu'                   => 0,
                    'cng_nilai'                   => 0,
                    'bf_aktif_count'              => 0,
                    'cng_per_bf'                  => 0,
                    'tk_jumlah_org'               => 0,
                    'tk_langsung_org'             => 0,
                    'tk_tidak_langsung_org'       => 0,
                    'tk_training_org'             => 0,
                    'tk_total_nilai'              => 0,
                    'bumbu_qty'                   => 0,
                    'bumbu_nilai'                 => 0,
                    'bumbu_label'                 => null,
                    'karton_baru_qty'             => 0,
                    'karton_baru_nilai'           => 0,
                    'karton_bekas_qty'            => 0,
                    'karton_bekas_nilai'          => 0,
                    'plastik_hd_qty'              => 0,
                    'plastik_hd_nilai'            => 0,
                    'lakban_besar_qty'            => 0,
                    'lakban_besar_nilai'          => 0,
                    'lakban_kecil_qty'            => 0,
                    'lakban_kecil_nilai'          => 0,
                    'tali_rafia_qty'              => 0,
                    'tali_rafia_nilai'            => 0,
                    'fotocopy_nilai'              => 0,
                    'sarung_tangan_plastik_nilai' => 0,
                    'sarung_tangan_kain_nilai'    => 0,
                    'qc_pengawasan_nilai'         => 0,
                    'listrik_air_telp_nilai'      => 0,
                    'pemeliharaan_mesin_nilai'    => 0,
                    'penyusutan_mesin_nilai'      => 0,
                    'limbah_padat_nilai'          => 0,
                    'limbah_kimia_nilai'          => 0,
                    'total_biaya_produksi'        => 0,
                    'ifl_qty'                     => 0,
                    'asin_barco_qty'              => 0,
                    'asin_sawit_qty'              => 0,
                    'no_salt_qty'                 => 0,
                    'ucamp_qty'                   => 0,
                    'balo_gelombang_qty'          => 0,
                    'balqi_qty'                   => 0,
                    'berko_qty'                   => 0,
                    'berko_me_qty'                => 0,
                    'total_berko_qty'             => 0,
                    'berko_persen'                => 0,
                    'berko_biasa_persen'          => 0,
                    'berko_me_persen'             => 0,
                    'total_wip_qty'               => 0,
                    'rendemen_persen'             => 0,
                    'hpp_per_kg'                  => 0,
                    'entity_summary'              => [
                        'has_mfi'   => false,
                        'has_bmb'   => false,
                        'is_multi'  => false,
                        'mfi'       => $calcEntityData(collect(), 'MFI'),
                        'bmb'       => $calcEntityData(collect(), 'BMB'),
                    ],
                ];
            }
        }

        $activeDays = collect($days)->where('has_data', true);
        $finalizedDaysCount = $activeDays->where('is_hpp_final', true)->count();
        $pendingDaysCount = $activeDays->where('is_hpp_final', false)->count();

        // Sinkronisasi total output WIP & metrik fisik: HANYA mengakumulasi dokumen yang telah ditarik & difinalisasi HPP
        if ($hasFinalized && $finalizedWipSum > 0) {
            $totals['ifl_qty'] = (float) $finalizedRecords->sum('ifl_qty');
            $totals['asin_barco_qty'] = (float) $finalizedRecords->sum('asin_barco_qty');
            $totals['asin_sawit_qty'] = (float) $finalizedRecords->sum('asin_sawit_qty');
            $totals['no_salt_qty'] = (float) $finalizedRecords->sum('no_salt_qty');
            $totals['ucamp_qty'] = (float) $finalizedRecords->sum('ucamp_qty');
            $totals['balo_gelombang_qty'] = (float) $finalizedRecords->sum('balo_gelombang_qty');
            $totals['balqi_qty'] = (float) $finalizedRecords->sum('balqi_qty');
            $totals['berko_qty'] = (float) $finalizedRecords->sum('berko_qty');
            $totals['berko_me_qty'] = (float) $finalizedRecords->sum('berko_me_qty');
            $totals['total_berko_qty'] = (float) $finalizedRecords->sum('total_berko_qty');
            $totals['total_wip_qty'] = (float) $finalizedWipSum;
            $totals['singkong_qty'] = (float) $finalizedRecords->sum('singkong_qty');
            $totals['singkong_nilai'] = (float) $finalizedRecords->sum('singkong_nilai');
            $totals['total_biaya_produksi'] = (float) $finalizedRecords->sum('total_biaya_produksi');
            $totals['berko_persen'] = $totals['total_wip_qty'] > 0
                ? ($totals['total_berko_qty'] / $totals['total_wip_qty']) * 100
                : 0;
            $totals['berko_biasa_persen'] = $totals['total_wip_qty'] > 0
                ? ($totals['berko_qty'] / $totals['total_wip_qty']) * 100
                : 0;
            $totals['berko_me_persen'] = $totals['total_wip_qty'] > 0
                ? ($totals['berko_me_qty'] / $totals['total_wip_qty']) * 100
                : 0;
            $totals['bahan_utama_qty'] = (float) collect($days)
                ->where('has_data', true)
                ->where('is_hpp_final', true)
                ->sum('bahan_utama_qty');
            $totals['rendemen_persen'] = $totals['bahan_utama_qty'] > 0
                ? ($totals['total_wip_qty'] / $totals['bahan_utama_qty']) * 100
                : ($totals['singkong_qty'] > 0 ? ($totals['total_wip_qty'] / $totals['singkong_qty']) * 100 : 0);

            // Hitung terpisah Rendemen Singkong Kulit vs Kupas
            $kulitRecords = $finalizedRecords->filter(function($r) {
                return strtoupper($r->singkong_tipe ?? '') !== 'KUPAS' && (float)($r->kupasan_qty ?? 0) <= 0;
            });
            $kupasRecords = $finalizedRecords->filter(function($r) {
                return strtoupper($r->singkong_tipe ?? '') === 'KUPAS' || (float)($r->kupasan_qty ?? 0) > 0;
            });

            $totals['kulit_singkong_qty'] = (float) $kulitRecords->sum('singkong_qty');
            $totals['kulit_wip_qty'] = (float) $kulitRecords->sum('total_wip_qty');
            $totals['rendemen_kulit_persen'] = $totals['kulit_singkong_qty'] > 0
                ? ($totals['kulit_wip_qty'] / $totals['kulit_singkong_qty']) * 100
                : 0;

            $totals['kupas_singkong_qty'] = (float) $kupasRecords->sum('singkong_qty');
            $totals['kupas_wip_qty'] = (float) $kupasRecords->sum('total_wip_qty');
            $totals['rendemen_kupas_persen'] = $totals['kupas_singkong_qty'] > 0
                ? ($totals['kupas_wip_qty'] / $totals['kupas_singkong_qty']) * 100
                : 0;

            $totals['hpp_per_kg'] = $totals['total_biaya_produksi'] / $finalizedWipSum;
        } else {
            // Ketika belum difinalisasi HPP, seluruh metrik fisik dan finansial belum ditarik
            $totals['ifl_qty'] = 0;
            $totals['asin_barco_qty'] = 0;
            $totals['asin_sawit_qty'] = 0;
            $totals['no_salt_qty'] = 0;
            $totals['ucamp_qty'] = 0;
            $totals['balo_gelombang_qty'] = 0;
            $totals['balqi_qty'] = 0;
            $totals['berko_qty'] = 0;
            $totals['berko_me_qty'] = 0;
            $totals['total_berko_qty'] = 0;
            $totals['total_wip_qty'] = 0;
            $totals['singkong_qty'] = 0;
            $totals['singkong_nilai'] = 0;
            $totals['berko_persen'] = 0;
            $totals['berko_biasa_persen'] = 0;
            $totals['berko_me_persen'] = 0;
            $totals['rendemen_persen'] = 0;
            $totals['kulit_singkong_qty'] = 0;
            $totals['kulit_wip_qty'] = 0;
            $totals['rendemen_kulit_persen'] = 0;
            $totals['kupas_singkong_qty'] = 0;
            $totals['kupas_wip_qty'] = 0;
            $totals['rendemen_kupas_persen'] = 0;
            $totals['total_biaya_produksi'] = 0;
            $totals['hpp_per_kg'] = 0;
        }

        // Agregasi seluruh dokumen SPK yang belum difinalisasi HPP pada bulan ini
        $pendingSpksInMonth = [];
        foreach ($days as $dayItem) {
            if (!empty($dayItem['has_data']) && !empty($dayItem['pending_spks'])) {
                foreach ($dayItem['pending_spks'] as $pSpk) {
                    $pendingSpksInMonth[] = array_merge($pSpk, [
                        'day'            => $dayItem['day'],
                        'date'           => $dayItem['date'],
                        'hari_nm'        => $dayItem['hari_nm'],
                        'is_partial_day' => ($dayItem['hpp_status'] === 'partial'),
                    ]);
                }
            }
        }

        return [
            'year'              => $year,
            'month'             => $month,
            'lokasi_pabrik'     => $lokasiPabrik ? strtoupper($lokasiPabrik) : 'ALL',
            'count_total_hari'  => $countTotalHari,
            'count_barat_hari'  => $countBaratHari,
            'count_timur_hari'  => $countTimurHari,
            'entity_day_counts' => $entityDayCounts,
            'count_mfi_hari'    => $countBaratHari,
            'count_bmb_hari'    => $countTimurHari,
            'records'           => $records,
            'days'              => $days,
            'totals'            => $totals,
            'count'             => $activeDays->count(),
            'total_spk_count'   => $records->count(),
            'finalized_count'   => $finalizedDaysCount,
            'pending_count'     => $pendingDaysCount,
            'is_all_final'      => ($finalizedDaysCount > 0 && $pendingDaysCount === 0),
            'pending_spks'      => $pendingSpksInMonth,
            'has_pending_hpp'   => !empty($pendingSpksInMonth),
            'pending_spk_count' => count($pendingSpksInMonth),
        ];
    }

    /**
     * Mengambil laporan tahunan konsolidasi HPP per Bulan (Januari s/d Desember).
     */
    public function getYearlyReport(int $year, ?string $lokasiPabrik = null, ?string $liniFilter = null, ?string $shiftFilter = null, ?array $allowedLiniIds = null): array
    {
        $allRecords = DatProduksiHdr::with(['gudang', 'pemakaianBahan.details.barang'])
            ->whereYear('produksi_tgl', $year)
            ->where('deleted_st', false)
            ->orderBy('produksi_tgl', 'asc')
            ->get();

        $resolveEntityFn = fn($r): string => \App\Models\MasterData\MstGudang::resolveRecordFilterCode($r->lokasi_pabrik, $r->gudang);
        $isIfmFn = function ($r): bool {
            $u = strtoupper(trim((string) ($r->lini_produksi ?? '')));
            return str_contains($u, 'IFM') || str_contains($u, 'IFL') || str_contains($u, 'INDOFOOD');
        };

        $targetEntityRaw = strtoupper(trim((string) ($lokasiPabrik ?? '')));
        if ($targetEntityRaw !== '' && $targetEntityRaw !== 'ALL') {
            $targetEntity = \App\Models\MasterData\MstGudang::normalizeFilterCode($targetEntityRaw);
            $allRecords = $allRecords->filter(fn($r) => $resolveEntityFn($r) === $targetEntity);
        }

        $wipLiniOpts = \App\Models\MasterData\MstLiniProduksi::getWipFilterOptions();
        if (is_array($allowedLiniIds)) {
            if (empty($allowedLiniIds)) {
                $allRecords = collect();
            } else {
                $allRecords = $allRecords->filter(function ($r) use ($allowedLiniIds, $wipLiniOpts) {
                    if (!empty($r->lini_id)) {
                        return in_array((int) $r->lini_id, $allowedLiniIds, true);
                    }
                    foreach ($wipLiniOpts as $opt) {
                        if (in_array((int) $opt['lini_id'], $allowedLiniIds, true)
                            && \App\Models\MasterData\MstLiniProduksi::matchesLiniFilter($r, $opt['code'], $wipLiniOpts)) {
                            return true;
                        }
                    }
                    return false;
                });
            }
        }
        $liniNorm = strtoupper(trim((string) ($liniFilter ?? '')));
        if ($liniNorm !== '' && $liniNorm !== 'ALL') {
            $allRecords = $allRecords->filter(fn($r) => \App\Models\MasterData\MstLiniProduksi::matchesLiniFilter($r, $liniNorm, $wipLiniOpts));
        }

        $shiftNorm = strtoupper(trim((string) ($shiftFilter ?? '')));
        if (in_array($shiftNorm, ['A', 'B'], true)) {
            $allRecords = $allRecords->filter(function ($r) use ($shiftNorm) {
                $sc = strtoupper(trim((string) ($r->shift_cd ?? '')));
                return $sc === $shiftNorm || str_contains($sc, $shiftNorm);
            });
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $resolveSingkongTipe = function ($r): string {
            if ((float) ($r->kupasan_qty ?? 0) > 0 && abs((float) $r->singkong_qty - (float) $r->kupasan_qty) < 0.1) {
                return 'KUPAS';
            }
            if ($r->pemakaianBahan && $r->pemakaianBahan->details) {
                $hasKupas = false;
                $hasKulit = false;
                foreach ($r->pemakaianBahan->details as $dtl) {
                    if ($dtl->deleted_st) continue;
                    $cd = strtoupper((string) ($dtl->barang?->barang_cd ?? ''));
                    $nm = strtoupper((string) ($dtl->barang?->barang_nm ?? ''));
                    if ($cd === 'BB-SK001' || (str_contains($nm, 'SINGKONG') && str_contains($nm, 'KUPAS'))) {
                        $hasKupas = true;
                    } elseif ($cd === 'BB-SK002' || (str_contains($nm, 'SINGKONG') && str_contains($nm, 'KULIT'))) {
                        $hasKulit = true;
                    }
                }
                if ($hasKupas && !$hasKulit) return 'KUPAS';
                if ($hasKulit && !$hasKupas) return 'KULIT';
                if ($hasKupas) return 'KUPAS';
            }
            return 'KULIT';
        };

        $computeRendemenSplit = function ($records) use ($resolveSingkongTipe): array {
            $kupasSk = 0.0;
            $kupasWip = 0.0;
            $kulitSk = 0.0;
            $kulitWip = 0.0;

            foreach ($records as $rec) {
                $sk = (float) ($rec->singkong_qty ?? 0);
                $wip = (float) ($rec->total_wip_qty ?? 0);
                $tipe = $resolveSingkongTipe($rec);
                if ($tipe === 'KUPAS') {
                    $kupasSk += $sk;
                    $kupasWip += $wip;
                } else {
                    $kulitSk += $sk;
                    $kulitWip += $wip;
                }
            }

            return [
                'kupas_singkong_qty' => round($kupasSk, 2),
                'kulit_singkong_qty' => round($kulitSk, 2),
                'rendemen_kupas'     => $kupasSk > 0 ? round(($kupasWip / $kupasSk) * 100, 2) : null,
                'rendemen_kulit'     => $kulitSk > 0 ? round(($kulitWip / $kulitSk) * 100, 2) : null,
            ];
        };

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthRecords = $allRecords->filter(function ($r) use ($m) {
                return Carbon::parse($r->produksi_tgl)->month === $m;
            });

            $count = $monthRecords->count();

            $finalizedMonthRecords = $monthRecords->filter(function ($r) {
                return ((float) $r->cng_nilai > 0 || (float) $r->tk_total_nilai > 0 || str_contains($r->catatan_txt ?? '', '[HPP FINAL') || str_contains($r->catatan_txt ?? '', 'HPP Finance'));
            });
            $hasFinalizedMonth = $finalizedMonthRecords->isNotEmpty();
            $finalizedWipMonth = (float) $finalizedMonthRecords->sum('total_wip_qty');

            $singkongQty = $hasFinalizedMonth ? (float) $finalizedMonthRecords->sum('singkong_qty') : 0;
            $totalWipQty = $hasFinalizedMonth ? $finalizedWipMonth : 0;

            $singkongNilai = $hasFinalizedMonth ? (float) $finalizedMonthRecords->sum('singkong_nilai') : 0;
            $totalBiaya = $hasFinalizedMonth ? (float) $finalizedMonthRecords->sum('total_biaya_produksi') : 0;
            $minyakNilai = $hasFinalizedMonth ? (float) $finalizedMonthRecords->sum('minyak_nilai') : 0;
            $cngNilai = $hasFinalizedMonth ? (float) $finalizedMonthRecords->sum('cng_nilai') : 0;
            $tkNilai = $hasFinalizedMonth ? (float) $finalizedMonthRecords->sum('tk_total_nilai') : 0;

            $kemasanNilai = $hasFinalizedMonth ? (float) (
                $finalizedMonthRecords->sum('karton_baru_nilai') +
                $finalizedMonthRecords->sum('karton_bekas_nilai') +
                $finalizedMonthRecords->sum('plastik_hd_nilai') +
                $finalizedMonthRecords->sum('lakban_besar_nilai') +
                $finalizedMonthRecords->sum('lakban_kecil_nilai') +
                $finalizedMonthRecords->sum('tali_rafia_nilai')
            ) : 0;

            $fohNilai = $hasFinalizedMonth ? (float) (
                $finalizedMonthRecords->sum('sarung_tangan_plastik_nilai') +
                $finalizedMonthRecords->sum('sarung_tangan_kain_nilai')
            ) : 0;

            $rendemen = ($hasFinalizedMonth && $singkongQty > 0) ? ($totalWipQty / $singkongQty) * 100 : 0;
            $rendSplit = $hasFinalizedMonth ? $computeRendemenSplit($finalizedMonthRecords) : [
                'kupas_singkong_qty' => 0.0,
                'kulit_singkong_qty' => 0.0,
                'rendemen_kupas'     => null,
                'rendemen_kulit'     => null,
            ];
            $hppPerKg = ($hasFinalizedMonth && $finalizedWipMonth > 0) ? ($totalBiaya / $finalizedWipMonth) : 0;

            $months[$m] = [
                'month_num'          => $m,
                'month_name'         => $monthNames[$m],
                'has_data'           => $count > 0,
                'work_days'          => $count,
                'finalized_days'     => $finalizedMonthRecords->count(),
                'singkong_qty'       => $singkongQty,
                'singkong_nilai'     => $singkongNilai,
                'total_wip_qty'      => $totalWipQty,
                'rendemen'           => $rendemen,
                'rendemen_kupas'     => $rendSplit['rendemen_kupas'],
                'rendemen_kulit'     => $rendSplit['rendemen_kulit'],
                'kupas_singkong_qty' => $rendSplit['kupas_singkong_qty'],
                'kulit_singkong_qty' => $rendSplit['kulit_singkong_qty'],
                'minyak_nilai'       => $minyakNilai,
                'cng_nilai'          => $cngNilai,
                'tk_nilai'           => $tkNilai,
                'kemasan_nilai'      => $kemasanNilai,
                'foh_nilai'          => $fohNilai,
                'total_biaya'        => $totalBiaya,
                'hpp_per_kg'         => $hppPerKg,
            ];
        }

        // Grand Total Tahunan: Hanya mengakumulasi dari data yang telah final HPP
        $finalizedAllRecords = $allRecords->filter(function ($r) {
            return ((float) $r->cng_nilai > 0 || (float) $r->tk_total_nilai > 0 || str_contains($r->catatan_txt ?? '', '[HPP FINAL') || str_contains($r->catatan_txt ?? '', 'HPP Finance'));
        });
        $hasFinalizedAll = $finalizedAllRecords->isNotEmpty();
        $finalizedAnnualWip = (float) $finalizedAllRecords->sum('total_wip_qty');

        $annualSingkongQty = $hasFinalizedAll ? (float) $finalizedAllRecords->sum('singkong_qty') : 0;
        $annualSingkongNilai = $hasFinalizedAll ? (float) $finalizedAllRecords->sum('singkong_nilai') : 0;
        $annualWipQty = $hasFinalizedAll ? $finalizedAnnualWip : 0;
        $annualBiaya = $hasFinalizedAll ? (float) $finalizedAllRecords->sum('total_biaya_produksi') : 0;
        $annualWorkDays = $allRecords->count();

        $annualRendemen = ($hasFinalizedAll && $annualSingkongQty > 0) ? ($annualWipQty / $annualSingkongQty) * 100 : 0;
        $annualRendSplit = $hasFinalizedAll ? $computeRendemenSplit($finalizedAllRecords) : [
            'kupas_singkong_qty' => 0.0,
            'kulit_singkong_qty' => 0.0,
            'rendemen_kupas'     => null,
            'rendemen_kulit'     => null,
        ];
        $annualHppPerKg = ($hasFinalizedAll && $finalizedAnnualWip > 0) ? ($annualBiaya / $finalizedAnnualWip) : 0;

        $annualTotals = [
            'total_work_days'    => $annualWorkDays,
            'finalized_days'     => $finalizedAllRecords->count(),
            'singkong_qty'       => $annualSingkongQty,
            'singkong_nilai'     => $annualSingkongNilai,
            'total_wip_qty'      => $annualWipQty,
            'total_biaya'        => $annualBiaya,
            'rendemen'           => $annualRendemen,
            'rendemen_kupas'     => $annualRendSplit['rendemen_kupas'],
            'rendemen_kulit'     => $annualRendSplit['rendemen_kulit'],
            'kupas_singkong_qty' => $annualRendSplit['kupas_singkong_qty'],
            'kulit_singkong_qty' => $annualRendSplit['kulit_singkong_qty'],
            'hpp_per_kg'         => $annualHppPerKg,
        ];

        return [
            'year'          => $year,
            'months'        => $months,
            'annual_totals' => $annualTotals,
            'total_records' => $allRecords->count(),
        ];
    }

    /**
     * Cari nomor karton awal yang disarankan berdasarkan tanggal dan shift.
     * Shift A: default 1 atau melanjutkan max hari itu jika ada.
     * Shift B: otomatis melanjutkan nomor karton akhir dari Shift A hari itu.
     */
    public function getNextKartonAwal(string $tgl, string $shift = 'A'): array
    {
        $shiftUpper = strtoupper(trim($shift));

        // Cari rekaman produksi pada tanggal tersebut
        $records = DatProduksiHdr::whereDate('produksi_tgl', $tgl)
            ->where('deleted_st', false)
            ->whereNotNull('no_karton_akhir')
            ->orderBy('no_karton_akhir', 'desc')
            ->get();

        if ($shiftUpper === 'B') {
            // Cek apakah sudah ada Shift A hari ini
            $shiftA = $records->firstWhere('shift_cd', 'A');
            if ($shiftA && $shiftA->no_karton_akhir > 0) {
                return [
                    'next_no_awal'   => $shiftA->no_karton_akhir + 1,
                    'last_shift'     => 'A',
                    'last_no_akhir'  => $shiftA->no_karton_akhir,
                    'source_desc'    => "Melanjutkan Shift A (Karton {$shiftA->no_karton_awal}-{$shiftA->no_karton_akhir})",
                ];
            }
        }

        // Jika Shift A atau tidak ada Shift A sebelumnya
        $maxAkhir = $records->max('no_karton_akhir');
        if ($maxAkhir && $maxAkhir > 0) {
            return [
                'next_no_awal'  => $maxAkhir + 1,
                'last_shift'    => $records->first()?->shift_cd,
                'last_no_akhir' => $maxAkhir,
                'source_desc'   => "Melanjutkan batch terakhir hari ini (Karton {$maxAkhir})",
            ];
        }

        // Default awal
        return [
            'next_no_awal'  => 1,
            'last_shift'    => null,
            'last_no_akhir' => 0,
            'source_desc'   => "Awal batch baru (Karton 1)",
        ];
    }

    /**
     * Sinkronisasi data tenaga kerja (kehadiran & total upah) dari modul Karyawan (PayrollHarianService)
     * berdasarkan tanggal produksi dan lini produksi (Langsung IFM, Langsung Manual, Langsung Packing).
     */
    public function getLaborDataFromKaryawan(string $tgl, ?string $lini = null): array
    {
        $parsedDate = Carbon::parse($tgl);
        $tglFormatted = $parsedDate->format('d/m/Y');

        $liniRaw = trim((string) ($lini ?? ''));
        $liniUp = strtoupper($liniRaw);

        // Resolve dari Master Lini Produksi agar lini baru (misal Rengginang) otomatis dikenali
        $liniModel = null;
        if ($liniUp !== '') {
            $liniModel = \App\Models\MasterData\MstLiniProduksi::where('deleted_st', false)
                ->where(function ($q) use ($liniUp) {
                    $q->whereRaw('UPPER(TRIM(lini_cd)) = ?', [$liniUp])
                      ->orWhereRaw('UPPER(TRIM(lini_nm)) = ?', [$liniUp]);
                })
                ->first();
        }

        $isPacking = ($liniModel && $liniModel->isFg())
            || str_contains($liniUp, 'PACK')
            || str_contains($liniUp, 'KEMAS');
        $isIfm = ($liniModel && strtoupper((string) $liniModel->tipe_batch) === 'IFM')
            || str_contains($liniUp, 'IFM')
            || str_contains($liniUp, 'IFL')
            || str_contains($liniUp, 'INDOFOOD');

        // Token pencocokan dinamis untuk kolom kelompok_kerja di absensi/payroll
        $matchTokens = [];
        if ($isPacking) {
            $matchTokens = ['PACK', 'KEMAS'];
            $kelompokLabel = 'Langsung Packing';
            $prodLabel = 'Karyawan Langsung Packing';
        } elseif ($isIfm) {
            $matchTokens = ['IFM', 'IFL', 'INDOFOOD'];
            $kelompokLabel = $liniModel?->lini_nm ?: 'Langsung IFM';
            $prodLabel = 'Karyawan Langsung ' . ($liniModel?->lini_cd ?: 'IFM');
        } elseif ($liniUp !== '') {
            $stopWords = ['PRODUKSI', 'LINI', 'WORK', 'IN', 'PROGRESS', 'WIP', 'FINISH', 'GOOD', 'FG'];
            $parts = preg_split('/[\s\-_\/]+/', trim($liniUp . ' ' . strtoupper((string) ($liniModel?->lini_cd ?? '')) . ' ' . strtoupper((string) ($liniModel?->lini_nm ?? ''))));
            $matchTokens = array_values(array_unique(array_filter($parts, fn ($w) => strlen($w) >= 2 && !in_array($w, $stopWords, true))));
            $kelompokLabel = $liniModel?->lini_nm ?: $liniRaw;
            $prodLabel = 'Karyawan Langsung ' . ($liniModel?->lini_nm ?: $liniRaw);
        } else {
            $kelompokLabel = 'Semua Lini Langsung';
            $prodLabel = 'Karyawan Langsung Produksi';
        }

        try {
            $payrollHarian = app(PayrollHarianService::class);
            // Panggil rincian tanpa menyentuh/mengubah kode PayrollHarianService sama sekali
            $rincian = $payrollHarian->rincian($tgl);
            $rows = collect($rincian['rows'] ?? []);

            // 1. Karyawan Langsung Produksi / Pengemasan (cocokkan token lini dari Master Lini Produksi)
            $prodRows = $rows->filter(function ($row) use ($isPacking, $matchTokens) {
                if (empty($row['masuk'])) {
                    return false;
                }
                $kAsli = strtoupper((string) ($row['kelompok_asli'] ?? $row['kelompok'] ?? ''));

                if (str_contains($kAsli, 'TIDAK')) {
                    return false;
                }

                if ($isPacking) {
                    return str_contains($kAsli, 'PACK') || str_contains($kAsli, 'KEMAS');
                }

                // Untuk Dapur / Masak WIP: pastikan bukan packaging
                if (str_contains($kAsli, 'PACK') || str_contains($kAsli, 'KEMAS')) {
                    return false;
                }

                if (!empty($matchTokens)) {
                    foreach ($matchTokens as $tok) {
                        if (str_contains($kAsli, $tok)) {
                            return true;
                        }
                    }
                    return false;
                }

                return true;
            });

            // Fallback: jika kelompok spesifik lini belum dipisah di Absensi/Payroll, ambil pekerja langsung non-packing
            if ($prodRows->count() === 0 && !$isPacking) {
                $prodRows = $rows->filter(function ($row) {
                    if (empty($row['masuk'])) {
                        return false;
                    }
                    $kAsli = strtoupper((string) ($row['kelompok_asli'] ?? $row['kelompok'] ?? ''));
                    return !str_contains($kAsli, 'PACK') && !str_contains($kAsli, 'KEMAS') && !str_contains($kAsli, 'TIDAK');
                });
            }

            // 2. Karyawan Tidak Langsung Pabrik (Mandor, Mekanik, QC, Kebersihan)
            $tidakRows = $rows->filter(function ($row) {
                if (empty($row['masuk'])) {
                    return false;
                }
                $kAsli = strtoupper((string) ($row['kelompok_asli'] ?? $row['kelompok'] ?? ''));
                return str_contains($kAsli, 'TIDAK');
            });

            $langsungOrang = $prodRows->unique('id_absen')->count();
            $langsungBiaya = round((float) $prodRows->sum('total'), 2);

            // Karyawan tidak langsung (mandor, QC, kebersihan) diperlakukan sebagai operasional perusahaan,
            // sehingga untuk HPP Produksi murni hanya menggunakan Biaya Tenaga Kerja Langsung (BTKL).
            $totalOrang = $langsungOrang;
            $totalBiaya = (float) $langsungBiaya;

            if ($totalOrang > 0 || $totalBiaya > 0) {
                return [
                    'tgl'                     => $tgl,
                    'tgl_format'              => $tglFormatted,
                    'is_synced'               => true,
                    'tk_langsung_org'         => $langsungOrang,
                    'tk_langsung_nilai'       => $langsungBiaya,
                    'tk_langsung_label'       => $prodLabel,
                    'tk_tidak_langsung_org'   => 0,
                    'tk_tidak_langsung_nilai' => 0,
                    'tk_tidak_langsung_label' => '',
                    'tk_jumlah_org'           => $totalOrang,
                    'tk_total_nilai'          => $totalBiaya,
                    'kelompok'                => $kelompokLabel,
                    'source'                  => 'payroll_harian',
                    'message'                 => "Data presensi tersinkronisasi ({$prodLabel}: {$langsungOrang} orang / Rp " . number_format($langsungBiaya, 0, ',', '.') . ").",
                ];
            }
        } catch (\Throwable $e) {
            // Graceful fallback jika terjadi exception saat akses PayrollHarianService
        }

        // Fallback jika menggunakan skema tabel dinamis alternatif
        $possibleTables = [
            'dat_absensi', 'dat_presensi', 'dat_kehadiran', 'dat_absensi_karyawan',
            'dat_gaji_karyawan', 'dat_payroll', 'dat_payroll_harian'
        ];

        foreach ($possibleTables as $tableName) {
            if (Schema::hasTable($tableName)) {
                try {
                    $q = DB::table($tableName);
                    $dateCol = Schema::hasColumn($tableName, 'tanggal') ? 'tanggal'
                        : (Schema::hasColumn($tableName, 'tgl') ? 'tgl'
                        : (Schema::hasColumn($tableName, 'presensi_tgl') ? 'presensi_tgl'
                        : (Schema::hasColumn($tableName, 'absensi_tgl') ? 'absensi_tgl' : null)));

                    if ($dateCol) {
                        $records = $q->whereDate($dateCol, $tgl);

                        if (Schema::hasColumn($tableName, 'deleted_st')) {
                            $records->where('deleted_st', false);
                        }

                        if (Schema::hasColumn($tableName, 'status')) {
                            $records->whereIn('status', ['HADIR', 'H', 'MASUK', 'PRESENT']);
                        } elseif (Schema::hasColumn($tableName, 'status_kehadiran')) {
                            $records->whereIn('status_kehadiran', ['HADIR', 'H', 'MASUK', 'PRESENT']);
                        }

                        $count = (int) $records->count();

                        $wageCol = null;
                        foreach (['total_gaji', 'gaji_harian', 'upah', 'nominal_upah', 'nominal_gaji', 'total_upah'] as $col) {
                            if (Schema::hasColumn($tableName, $col)) {
                                $wageCol = $col;
                                break;
                            }
                        }

                        $totalUpah = $wageCol ? (float) $records->sum($wageCol) : 0;

                        if ($count > 0 || $totalUpah > 0) {
                            return [
                                'tgl'                     => $tgl,
                                'tgl_format'              => $tglFormatted,
                                'is_synced'               => true,
                                'tk_langsung_org'         => $count,
                                'tk_langsung_nilai'       => $totalUpah,
                                'tk_langsung_label'       => $prodLabel,
                                'tk_jumlah_org'           => $count,
                                'tk_total_nilai'          => $totalUpah,
                                'kelompok'                => $kelompokLabel,
                                'source'                  => $tableName,
                                'message'                 => "Data presensi tersinkronisasi ({$count} orang hadir, total Rp " . number_format($totalUpah, 0, ',', '.') . ").",
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    // Graceful fallback
                }
            }
        }

        return [
            'tgl'                     => $tgl,
            'tgl_format'              => $tglFormatted,
            'is_synced'               => false,
            'tk_langsung_org'         => 0,
            'tk_langsung_nilai'       => 0,
            'tk_langsung_label'       => $isPacking ? 'Karyawan Langsung Packing' : ($isIfm ? 'Karyawan Langsung IFM' : 'Karyawan Langsung Manual'),
            'tk_tidak_langsung_org'   => 0,
            'tk_tidak_langsung_nilai' => 0,
            'tk_tidak_langsung_label' => 'Karyawan Tidak Langsung (Pendukung)',
            'tk_jumlah_org'           => 0,
            'tk_total_nilai'          => 0,
            'kelompok'                => $kelompokLabel,
            'source'                  => 'none',
            'message'                 => "Data presensi per {$tglFormatted}" . (!empty($lini) ? " [{$kelompokLabel}]" : "") . " belum tersedia di modul Karyawan.",
        ];
    }

    /**
     * Ekstrak & kategorisasi ringkasan biaya bahan dari dokumen Pemakaian Bahan (dat_pakai_hdr).
     */
    public function extractPakaiSummary(int $pakaiId): array
    {
        $pakai = DatPakaiHdr::with(['details.barang.jenisBarang', 'details.barang.satuanDasar', 'gudang', 'gudangTujuan'])->where('pakai_id', $pakaiId)->firstOrFail();

        if (!in_array($pakai->status_st, ['POSTED', 'DRAFT'])) {
            throw new Exception("Dokumen BPPB [{$pakai->pakai_no}] tidak valid untuk diproses (Status: {$pakai->status_st}).");
        }

        $summary = [
            'pakai_id'           => $pakai->pakai_id,
            'pakai_no'           => $pakai->pakai_no,
            'pakai_tgl'          => $pakai->pakai_tgl ? $pakai->pakai_tgl->format('Y-m-d') : null,
            'pakai_tgl_formatted'=> $pakai->pakai_tgl ? $pakai->pakai_tgl->format('d/m/Y') : '-',
            'gudang_nm'          => $pakai->gudang?->gudang_nm ?? 'Gudang Bahan Baku',
            'tujuan_pemakaian'   => $pakai->tujuan_pemakaian,
            'gudang_id'          => $pakai->gudang_id,
            'gudang_tujuan_id'   => $pakai->gudang_tujuan_id,
            'gudang_tujuan_nm'   => $pakai->gudangTujuan?->gudang_nm,
            'lokasi_pabrik'      => $pakai->lokasi_pabrik,
            'total_item_count'   => 0,
            'total_bahan_qty'    => 0,
            'total_bahan_nilai'  => 0,
            'singkong_qty'       => 0,
            'singkong_nilai'     => 0,
            'kulitan_qty'        => 0,
            'kupasan_qty'        => 0,
            'singkong_tipe'      => 'KULIT',
            'konversi_faktor'    => 0.711,
            'minyak_sawit_qty'   => 0,
            'minyak_kelapa_qty'  => 0,
            'minyak_nilai'       => 0,
            'bumbu_qty'          => 0,
            'bumbu_nilai'        => 0,
            'berko_bahan_qty'    => 0,
            'berko_bahan_nilai'  => 0,
            'karton_baru_qty'             => 0,
            'karton_baru_nilai'           => 0,
            'karton_bekas_qty'            => 0,
            'karton_bekas_nilai'          => 0,
            'plastik_hd_qty'              => 0,
            'plastik_hd_nilai'            => 0,
            'lakban_besar_qty'            => 0,
            'lakban_besar_nilai'          => 0,
            'lakban_kecil_qty'            => 0,
            'lakban_kecil_nilai'          => 0,
            'tali_rafia_qty'              => 0,
            'tali_rafia_nilai'            => 0,
            'sarung_tangan_plastik_nilai' => 0,
            'sarung_tangan_plastik_qty'   => 0,
            'sarung_tangan_kain_nilai'    => 0,
            'sarung_tangan_kain_qty'       => 0,
            'varietas_singkong'           => 'STP / MGU',
            'karton_estimasi'             => 0,
        ];

        $varietasList = [];
        $kartonCount = 0;
        $items = [];
        $singkongGrades = [];

        foreach ($pakai->details as $dtl) {
            $barang = $dtl->barang;
            if (!$barang) continue;

            $nm = strtoupper($barang->barang_nm);
            $cd = strtoupper($barang->barang_cd);
            $qty = (float) $dtl->qty_keluar;
            $subtotal = (float) ($dtl->total_harga > 0 ? $dtl->total_harga : ($qty * $dtl->harga_satuan));
            $dtlGrade = !empty($dtl->grade_cd) ? strtoupper(trim($dtl->grade_cd)) : ($barang->grade_cd ?? '-');

            // Deteksi kelompok kategori bahan untuk kemudahan visualisasi manufaktur
            $kategori = 'Bahan Penolong';
            if (str_contains($nm, 'SINGKONG') || str_starts_with($cd, 'BB-SK')) {
                $kategori = 'Bahan Utama';
            } elseif (str_contains($nm, 'MINYAK')) {
                $kategori = 'Minyak';
            } elseif (str_contains($nm, 'BUMBU') || str_contains($nm, 'PERENYAH') || str_contains($nm, 'GARAM') || str_contains($nm, 'MSG') || str_contains($nm, 'SEASONING')) {
                $kategori = 'Bumbu & Perasa';
            } elseif (str_contains($nm, 'KARTON') || str_contains($nm, 'BOX') || str_contains($nm, 'PLASTIK') || str_contains($nm, 'LAKBAN') || str_contains($nm, 'RAFIA')) {
                $kategori = 'Bahan Kemasan';
            } elseif (str_contains($nm, 'SARUNG') || str_contains($nm, 'GLOVE')) {
                $kategori = 'Alat Penolong';
            } elseif (str_contains($nm, 'BERKO') || str_contains($nm, 'LENGKET')) {
                $kategori = 'Rework / BS';
            }

            // Hitung sisa stok fisik on hand barang tersebut di gudang asal BPPB
            $sisaStok = (float) \App\Models\Gudang\DatStokBatch::where('gudang_id', $pakai->gudang_id)
                ->where('barang_id', $dtl->barang_id)
                ->where('sisa_qty', '>', 0)
                ->sum('sisa_qty');

            $summary['total_bahan_qty'] += $qty;
            $summary['total_bahan_nilai'] += $subtotal;

            $items[] = [
                'pakai_tgl'    => $pakai->pakai_tgl ? $pakai->pakai_tgl->format('d/m/Y') : '-',
                'barang_cd'    => $barang->barang_cd,
                'barang_nm'    => $barang->barang_nm,
                'kategori'     => $kategori,
                'grade_cd'     => $dtlGrade,
                'batch_no'     => $dtl->batch_no ?? '-',
                'qty_keluar'   => $qty,
                'satuan_cd'    => $barang->satuanDasar?->satuan_cd ?? 'KG',
                'harga_satuan' => (float) $dtl->harga_satuan,
                'subtotal'     => $subtotal,
                'sisa_stok'    => $sisaStok,
            ];

            if (str_contains($nm, 'BERKO') || str_contains($nm, 'LENGKET') || str_starts_with($cd, 'WIP-BRK') || str_starts_with($cd, 'WIP-LGT') || str_starts_with($cd, 'WIP-B')) {
                $summary['berko_bahan_qty'] += $qty;
                $summary['berko_bahan_nilai'] += $subtotal;
            } elseif (str_contains($nm, 'SINGKONG') || str_starts_with($cd, 'BB-SK') || str_starts_with($cd, 'BRG-RAW')) {
                $summary['singkong_qty'] += $qty;
                $summary['singkong_nilai'] += $subtotal;
                $singkongGrades[$dtlGrade] = ($singkongGrades[$dtlGrade] ?? 0) + $qty;
                if (str_contains($nm, 'TAPE') || str_contains($cd, 'STP')) {
                    $varietasList[] = 'STP';
                } elseif (str_contains($nm, 'MANGGU') || str_contains($cd, 'MGU')) {
                    $varietasList[] = 'MGU';
                }

                // Klasifikasi Fisik: Singkong Kupas vs Singkong Kulit
                if (str_contains($nm, 'KUPAS') || $cd === 'BB-SK001') {
                    $summary['kupasan_qty'] += $qty;
                } else {
                    $summary['kulitan_qty'] += $qty;
                }
            } elseif (str_contains($nm, 'MINYAK')) {
                if (str_contains($nm, 'KELAPA')) {
                    $summary['minyak_kelapa_qty'] += $qty;
                } else {
                    $summary['minyak_sawit_qty'] += $qty;
                }
                $summary['minyak_nilai'] += $subtotal;
            } elseif (str_contains($nm, 'BUMBU') || str_contains($nm, 'PERENYAH') || str_contains($nm, 'GARAM') || str_contains($nm, 'SEASONING') || str_contains($nm, 'MSG') || str_contains($nm, 'GLUTAMAT') || str_contains($nm, 'PENYEDAP') || str_starts_with($cd, 'MSG') || str_starts_with($cd, 'BMB')) {
                $summary['bumbu_qty'] += $qty;
                $summary['bumbu_nilai'] += $subtotal;
            } elseif (str_contains($nm, 'KARTON') || str_contains($nm, 'BOX')) {
                // POIN 28: Amortisasi Karton IFM (Dibagi 5) & Karton Manual (Rp 0)
                if (str_contains($nm, 'REJECT') || str_contains($nm, 'RUSAK') || str_contains($cd, 'REJ') || str_contains($nm, 'MANUAL')) {
                    $subtotal = 0; // Manual karton tidak masuk hitungan HPP
                    $summary['karton_bekas_qty'] += $qty;
                    $summary['karton_bekas_nilai'] += 0;
                } elseif (str_contains($nm, 'PUTERAN') || str_contains($nm, 'BEKAS') || str_contains($cd, 'PUT')) {
                    $summary['karton_bekas_qty'] += $qty;
                    $summary['karton_bekas_nilai'] += $subtotal;
                } else {
                    if (str_contains($nm, 'IFM') || $cd === 'KIF00G-BP1') {
                        $subtotal = round($subtotal / 5, 2); // Khusus IFM baru langsung dibagi 5
                    }
                    $summary['karton_baru_qty'] += $qty;
                    $summary['karton_baru_nilai'] += $subtotal;
                }
                $kartonCount += (int) $qty;
            } elseif (str_contains($nm, 'SARUNG') || str_contains($nm, 'GLOVE') || str_starts_with($cd, 'STP') || str_starts_with($cd, 'STK') || str_starts_with($cd, 'ST-')) {
                if (str_contains($nm, 'KAIN') || str_starts_with($cd, 'STK')) {
                    $summary['sarung_tangan_kain_nilai'] += $subtotal;
                    $summary['sarung_tangan_kain_qty'] += $qty;
                } else {
                    $summary['sarung_tangan_plastik_nilai'] += $subtotal;
                    $summary['sarung_tangan_plastik_qty'] += $qty;
                }
            } elseif (str_contains($nm, 'PLASTIK') || str_contains($nm, 'HD')) {
                $summary['plastik_hd_qty'] += $qty;
                $summary['plastik_hd_nilai'] += $subtotal;
            } elseif (str_contains($nm, 'LAKBAN')) {
                if (str_contains($nm, 'KECIL')) {
                    $summary['lakban_kecil_qty'] += $qty;
                    $summary['lakban_kecil_nilai'] += $subtotal;
                } else {
                    $summary['lakban_besar_qty'] += $qty;
                    $summary['lakban_besar_nilai'] += $subtotal;
                }
            } elseif (str_contains($nm, 'TALI') || str_contains($nm, 'RAFIA')) {
                $summary['tali_rafia_qty'] += $qty;
                $summary['tali_rafia_nilai'] += $subtotal;
            }
        }

        if (!empty($varietasList)) {
            $summary['varietas_singkong'] = implode(' / ', array_unique($varietasList));
        }

        if (!empty($singkongGrades)) {
            $gradeParts = [];
            foreach ($singkongGrades as $gName => $gQty) {
                $gLabel = ($gName !== '-' && !empty($gName)) ? "Grade {$gName}" : "Tanpa Grade";
                $gradeParts[] = "{$gLabel}: " . number_format($gQty, 2, ',', '.') . " kg";
            }
            $summary['singkong_grade_desc'] = implode(' + ', $gradeParts);
            $summary['singkong_grades'] = $singkongGrades;
        } else {
            $summary['singkong_grade_desc'] = '-';
            $summary['singkong_grades'] = [];
        }

        // Konversi dan Sinkronisasi Singkong Kupas vs Singkong Kulit (Standar Pabrik: Faktor 71,1% / 0,711)
        if ($summary['kupasan_qty'] > 0 && $summary['kulitan_qty'] <= 0) {
            $summary['singkong_tipe'] = 'KUPAS';
            // Singkong Kulit Setara = Singkong Kupas / 0.711 (contoh: 16.543 kg / 0.711 = 23.267,23 kg)
            $summary['kulitan_qty'] = round($summary['kupasan_qty'] / 0.711, 4);
        } elseif ($summary['kulitan_qty'] > 0 && $summary['kupasan_qty'] <= 0) {
            $summary['singkong_tipe'] = 'KULIT';
            // Singkong Kupas Setara = Singkong Kulit * 0.711
            $summary['kupasan_qty'] = round($summary['kulitan_qty'] * 0.711, 4);
        } elseif ($summary['kupasan_qty'] > 0 && $summary['kulitan_qty'] > 0) {
            $kulitAsli = $summary['kulitan_qty'];
            $kupasAsli = $summary['kupasan_qty'];
            $summary['singkong_tipe'] = 'CAMPUR';
            $summary['kulitan_qty'] = round($kulitAsli + ($kupasAsli / 0.711), 4);
            $summary['kupasan_qty'] = round($kupasAsli + ($kulitAsli * 0.711), 4);
        } elseif ($summary['singkong_qty'] > 0) {
            $summary['singkong_tipe'] = 'KULIT';
            $summary['kulitan_qty'] = $summary['singkong_qty'];
            $summary['kupasan_qty'] = round($summary['singkong_qty'] * 0.711, 4);
        }

        $summary['karton_estimasi'] = $kartonCount;
        $summary['items'] = $items;
        $summary['total_item_count'] = count($items);

        return $summary;
    }

    /**
     * Hitung seluruh formula turunan (Rasio Minyak, Tenaga Kerja, Total Biaya, Rendemen, HPP/Kg).
     */
    public function calculateFields(array $data): array
    {
        $singkongQty = (float) ($data['singkong_qty'] ?? 0);
        $singkongNilai = (float) ($data['singkong_nilai'] ?? 0);
        $kulitanQty = (float) ($data['kulitan_qty'] ?? 0);
        $kupasanQty = (float) ($data['kupasan_qty'] ?? 0);

        // Konversi dan Sinkronisasi Singkong Kupas vs Singkong Kulit (Standar Pabrik: Faktor 71,1% / 0,711)
        if ($kupasanQty > 0 && $kulitanQty <= 0) {
            $kulitanQty = round($kupasanQty / 0.711, 4);
        } elseif ($kulitanQty > 0 && $kupasanQty <= 0) {
            $kupasanQty = round($kulitanQty * 0.711, 4);
        } elseif ($kulitanQty <= 0 && $kupasanQty <= 0 && $singkongQty > 0) {
            $kulitanQty = $singkongQty;
            $kupasanQty = round($singkongQty * 0.711, 4);
        }
        if ($singkongQty <= 0 && $kupasanQty > 0) {
            $singkongQty = $kupasanQty;
        } elseif ($singkongQty <= 0 && $kulitanQty > 0) {
            $singkongQty = $kulitanQty;
        }

        $minyakSawitQty = (float) ($data['minyak_sawit_qty'] ?? 0);
        $minyakKelapaQty = (float) ($data['minyak_kelapa_qty'] ?? 0);
        $minyakNilai = (float) ($data['minyak_nilai'] ?? 0);
        $minyakRasioPersen = $singkongQty > 0
            ? (($minyakSawitQty + $minyakKelapaQty) / $singkongQty) * 100
            : 0;

        $bumbuNilai = (float) ($data['bumbu_nilai'] ?? 0);
        $kartonBaruNilai = (float) ($data['karton_baru_nilai'] ?? 0);
        $kartonBekasNilai = (float) ($data['karton_bekas_nilai'] ?? 0);
        $plastikHdNilai = (float) ($data['plastik_hd_nilai'] ?? 0);
        $lakbanBesarNilai = (float) ($data['lakban_besar_nilai'] ?? 0);
        $lakbanKecilNilai = (float) ($data['lakban_kecil_nilai'] ?? 0);
        $taliRafiaNilai = (float) ($data['tali_rafia_nilai'] ?? 0);

        $berkoBahanNilai = (float) ($data['berko_bahan_nilai'] ?? 0);
        $totalBahanNilai = $singkongNilai + $berkoBahanNilai + $minyakNilai + $bumbuNilai + $kartonBaruNilai +
            $kartonBekasNilai + $plastikHdNilai + $lakbanBesarNilai + $lakbanKecilNilai + $taliRafiaNilai;

        // Gas CNG (Mendukung Kurs JISDOR & Tarif USD per MMBTU)
        $cngMmbtu = (float) ($data['cng_mmbtu'] ?? 0);
        $cngNm3 = (float) ($data['cng_nm3'] ?? 0);
        if ($cngNm3 <= 0 && $cngMmbtu > 0) {
            $cngNm3 = round($cngMmbtu * 27.921, 4);
        } elseif ($cngNm3 > 0 && $cngMmbtu <= 0) {
            $cngMmbtu = round($cngNm3 / 27.921, 4);
        }
        $cngTarifUsd = (float) ($data['cng_tarif_usd'] ?? 0);
        $cngKursJisdor = (float) ($data['cng_kurs_jisdor'] ?? 0);
        $cngTarif = (float) ($data['cng_tarif'] ?? 0);

        if ($cngTarifUsd > 0 && $cngKursJisdor > 0) {
            $cngTarif = round($cngTarifUsd * $cngKursJisdor, 2);
        } elseif ($cngTarif <= 0) {
            $cngTarif = 226800.00;
        }

        $cngNilai = (float) ($data['cng_nilai'] ?? 0);
        if ($cngNilai <= 0 && $cngMmbtu > 0) {
            $cngNilai = round($cngMmbtu * $cngTarif, 2);
        }

        // Tenaga Kerja (Pencatatan HPP Harian Terpadu Sesuai Arahan Mentor)
        // Jumlah orang dari absensi & total rupiah akumulasi gaji aktual (tiap orang beda jam kerja & gaji)
        $tkJumlah = (int) ($data['tk_jumlah_org'] ?? ($data['tk_langsung_org'] ?? 0));
        if ($tkJumlah === 0 && (!empty($data['tk_tidak_langsung_org']) || !empty($data['tk_training_org']))) {
            $tkJumlah = (int) (($data['tk_langsung_org'] ?? 0) + ($data['tk_tidak_langsung_org'] ?? 0) + ($data['tk_training_org'] ?? 0));
        }
        $tkLangsung = $tkJumlah;
        $tkTidakLangsung = (int) ($data['tk_tidak_langsung_org'] ?? 0);
        $tkTraining = (int) ($data['tk_training_org'] ?? 0);
        $tkTotalNilai = isset($data['tk_total_nilai']) ? (float) $data['tk_total_nilai'] : 0;
        $tkTarif = $tkJumlah > 0 ? round($tkTotalNilai / $tkJumlah, 2) : 0;

        // Overhead Pabrik (FOH)
        $fotocopy = (float) ($data['fotocopy_nilai'] ?? 0);
        $sarungPlastik = (float) ($data['sarung_tangan_plastik_nilai'] ?? 0);
        $sarungKain = (float) ($data['sarung_tangan_kain_nilai'] ?? 0);
        $qc = (float) ($data['qc_pengawasan_nilai'] ?? 0);
        $listrik = (float) ($data['listrik_air_telp_nilai'] ?? 0);
        $pemeliharaan = (float) ($data['pemeliharaan_mesin_nilai'] ?? 0);
        $penyusutan = (float) ($data['penyusutan_mesin_nilai'] ?? 0);
        $limbahPadat = (float) ($data['limbah_padat_nilai'] ?? 0);
        $limbahKimia = (float) ($data['limbah_kimia_nilai'] ?? 0);

        $totalOverheadNilai = $fotocopy + $sarungPlastik + $sarungKain + $qc + $listrik +
            $pemeliharaan + $penyusutan + $limbahPadat + $limbahKimia;

        // Total Biaya Produksi (Kolom Kuning)
        $totalBiayaProduksi = $totalBahanNilai + $cngNilai + $tkTotalNilai + $totalOverheadNilai;

        // Output WIP & Barang Jadi (Tabel Terpadu Sesuai Format Asli Excel Mirasa)
        $iflQty = (float) ($data['ifl_qty'] ?? 0);
        $asinBarcoQty = (float) ($data['asin_barco_qty'] ?? 0);
        $asinSawitQty = (float) ($data['asin_sawit_qty'] ?? 0);
        $noSaltQty = (float) ($data['no_salt_qty'] ?? 0);
        $ucampQty = (float) ($data['ucamp_qty'] ?? 0);
        $baloQty = (float) ($data['balo_gelombang_qty'] ?? 0);
        $balqiQty = (float) ($data['balqi_qty'] ?? 0);
        $berkoQty = (float) ($data['berko_qty'] ?? 0);
        $berkoMeQty = (float) ($data['berko_me_qty'] ?? 0);

        // Ekstraksi dari baris tabel terpadu jika ada
        $totalOutputKg = 0;
        $uncategorizedQty = 0;
        $wasteLengketFromItems = 0;
        if (!empty($data['output_items']) && is_array($data['output_items'])) {
            foreach ($data['output_items'] as $item) {
                $itemKg = (float) ($item['qty_kg'] ?? ($item['qty_hasil'] ?? 0));
                if ($itemKg <= 0) continue;
                $totalOutputKg += $itemKg;

                $barangId = (int) ($item['barang_id'] ?? 0);
                $isMatched = false;
                if ($barangId > 0) {
                    $b = MstBarang::find($barangId);
                    if ($b) {
                        $cd = strtoupper($b->barang_cd);
                        $nm = strtoupper($b->barang_nm);
                        if (str_contains($cd, 'IFL') || str_contains($nm, 'IFL') || str_contains($nm, 'INDOFOOD') || str_contains($cd, 'IFM') || str_contains($cd, 'FCC')) { $iflQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($cd, 'ASB') || str_contains($nm, 'BARCO')) { $asinBarcoQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($cd, 'ASW') || str_contains($nm, 'SAWIT')) { $asinSawitQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($cd, 'NSL') || str_contains($nm, 'NO SALT') || str_contains($nm, 'TAWAR')) { $noSaltQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($cd, 'UCM') || str_contains($nm, 'UCAMP') || str_contains($nm, 'U/CAMP') || str_contains($nm, 'CAMPUR')) { $ucampQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($cd, 'BLQ') || str_contains($nm, 'BALQI') || str_contains($nm, 'BAL Q') || str_contains($nm, 'BAL-Q')) { $balqiQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($nm, 'BALO') || str_contains($nm, 'GELOMBANG')) { $baloQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($cd, 'LGT') || str_contains($nm, 'LENGKET')) { 
                            $berkoMeQty += $itemKg; 
                            $wasteLengketFromItems += $itemKg;
                            $isMatched = true; 
                        }
                        elseif (str_contains($cd, 'BRK-ME') || str_contains($nm, 'BERKO ME')) { $berkoMeQty += $itemKg; $isMatched = true; }
                        elseif (str_contains($cd, 'BRK') || str_contains($nm, 'BERKO')) { $berkoQty += $itemKg; $isMatched = true; }
                    }
                }
                if (!$isMatched) {
                    $uncategorizedQty += $itemKg;
                }
            }
        }

        $totalBerkoQty = $berkoQty + $berkoMeQty;
        $totalManualQty = $asinBarcoQty + $asinSawitQty + $noSaltQty + $ucampQty + $baloQty + $balqiQty;

        // Fallback jika lini IFL/IFM dipilih tapi kolom spesifik belum terisi
        $liniUpper = strtoupper($data['lini_produksi'] ?? '');
        if ($iflQty <= 0 && (str_contains($liniUpper, 'IFL') || str_contains($liniUpper, 'IFM'))) {
            if ($totalManualQty == 0) {
                if ($totalOutputKg > 0) {
                    $iflQty = max(0, $totalOutputKg - $totalBerkoQty);
                } elseif (!empty($data['total_wip_qty']) && (float)$data['total_wip_qty'] > 0) {
                    $iflQty = max(0, (float)$data['total_wip_qty'] - $totalBerkoQty);
                }
            }
        }

        $totalWipQty = $iflQty + $totalManualQty + $totalBerkoQty + $uncategorizedQty;
        $effectiveOutputKg = $totalOutputKg > 0 ? $totalOutputKg : $totalWipQty;
        if ($effectiveOutputKg <= 0 && !empty($data['total_wip_qty']) && (float)$data['total_wip_qty'] > 0) {
            $effectiveOutputKg = (float) $data['total_wip_qty'];
        }
        if ($totalWipQty <= 0 && $effectiveOutputKg > 0) {
            $totalWipQty = $effectiveOutputKg;
        }

        // FOH dialihkan ke Jurnal Keuangan / Beban Periodik (tidak di-injeksi ke HPP produksi harian)
        $totalOverheadNilai = $fotocopy + $sarungPlastik + $sarungKain + $qc + $listrik +
            $pemeliharaan + $penyusutan + $limbahPadat + $limbahKimia;
        $totalBiayaProduksi = $totalBahanNilai + $cngNilai + $tkTotalNilai + $totalOverheadNilai;

        $berkoPersen = $totalWipQty > 0 ? ($totalBerkoQty / $totalWipQty) * 100 : 0;
        $berkoBiasaPersen = $totalWipQty > 0 ? ($berkoQty / $totalWipQty) * 100 : 0;
        $berkoMePersen = $totalWipQty > 0 ? ($berkoMeQty / $totalWipQty) * 100 : 0;

        // Rendemen Singkong Kulit (Standar Acuan Pabrik >= 33.0%)
        // Formula: Output WIP / Berat Singkong Kulit Setara
        $effectiveKulitan = $kulitanQty > 0 ? $kulitanQty : $singkongQty;
        $rendemenKulitPersen = $effectiveKulitan > 0 ? ($effectiveOutputKg / $effectiveKulitan) * 100 : 0;

        // Rendemen Singkong Kupas (Standar Acuan Pabrik 44.0% - 45.0%)
        // Formula: Output WIP / Berat Singkong Kupas Bersih
        $effectiveKupasan = $kupasanQty > 0 ? $kupasanQty : ($effectiveKulitan > 0 ? round($effectiveKulitan * 0.711, 4) : 0);
        $rendemenKupasPersen = $effectiveKupasan > 0 ? ($effectiveOutputKg / $effectiveKupasan) * 100 : 0;

        // Tolok ukur utama rendemen_persen sistem adalah Rendemen Singkong Kulit (Standar Pabrik 33%)
        $rendemenPersen = $rendemenKulitPersen;
        $hppPerKg = $effectiveOutputKg > 0 ? ($totalBiayaProduksi / $effectiveOutputKg) : 0;

        // Metrik Limbah Fisik HACCP (Formulir MFI/HACCP-04/FRM-03/045/VIII/2021)
        // Auto-sinkronisasi dari baris tabel jika form card-3B dilepas
        $wasteLengketQty = (float) ($data['waste_lengket_qty'] ?? 0);
        if ($wasteLengketQty <= 0 && $wasteLengketFromItems > 0) {
            $wasteLengketQty = $wasteLengketFromItems;
        }

        $berkoIflQty = (float) ($data['berko_ifl_qty'] ?? 0);
        $berkoNonIflQty = (float) ($data['berko_non_ifl_qty'] ?? 0);
        if ($berkoIflQty <= 0 && $berkoNonIflQty <= 0 && $totalBerkoQty > 0) {
            if (str_contains($liniUpper, 'IFL') || str_contains($liniUpper, 'IFM')) {
                $berkoIflQty = $totalBerkoQty;
            } else {
                $berkoNonIflQty = $totalBerkoQty;
            }
        }

        $wasteTotalQty = isset($data['waste_total_qty']) && (float) $data['waste_total_qty'] > 0
            ? (float) $data['waste_total_qty']
            : ($wasteLengketQty + $berkoIflQty + $berkoNonIflQty);
        $wasteLengketPersen = $singkongQty > 0 ? ($wasteLengketQty / $singkongQty) * 100 : 0;
        $poIflNo = !empty($data['po_ifl_no']) ? trim($data['po_ifl_no']) : null;
        $poIflRealisasiQty = (float) ($data['po_ifl_realisasi_qty'] ?? 0);
        $poIflTerpenuhiSt = isset($data['po_ifl_terpenuhi_st']) && $data['po_ifl_terpenuhi_st'] !== ''
            ? (bool) $data['po_ifl_terpenuhi_st']
            : null;

        return array_merge($data, [
            'singkong_qty'                => $singkongQty,
            'kulitan_qty'                 => round($kulitanQty, 4),
            'kupasan_qty'                 => round($kupasanQty, 4),
            'singkong_nilai'              => $singkongNilai,
            'minyak_sawit_qty'            => $minyakSawitQty,
            'minyak_kelapa_qty'           => $minyakKelapaQty,
            'minyak_nilai'                => $minyakNilai,
            'minyak_rasio_persen'         => round($minyakRasioPersen, 2),
            'bumbu_qty'                   => (float) ($data['bumbu_qty'] ?? 0),
            'bumbu_nilai'                 => $bumbuNilai,
            'karton_baru_qty'             => (float) ($data['karton_baru_qty'] ?? 0),
            'karton_baru_nilai'           => $kartonBaruNilai,
            'karton_bekas_qty'            => (float) ($data['karton_bekas_qty'] ?? 0),
            'karton_bekas_nilai'          => $kartonBekasNilai,
            'plastik_hd_qty'              => (float) ($data['plastik_hd_qty'] ?? 0),
            'plastik_hd_nilai'            => $plastikHdNilai,
            'lakban_besar_qty'            => (float) ($data['lakban_besar_qty'] ?? 0),
            'lakban_besar_nilai'          => $lakbanBesarNilai,
            'lakban_kecil_qty'            => (float) ($data['lakban_kecil_qty'] ?? 0),
            'lakban_kecil_nilai'          => $lakbanKecilNilai,
            'tali_rafia_qty'              => (float) ($data['tali_rafia_qty'] ?? 0),
            'tali_rafia_nilai'            => $taliRafiaNilai,
            'total_bahan_nilai'           => $totalBahanNilai,
            'cng_nm3'                     => $cngNm3,
            'cng_mmbtu'                   => $cngMmbtu,
            'cng_tarif_usd'               => $cngTarifUsd,
            'cng_kurs_jisdor'             => $cngKursJisdor,
            'cng_tarif'                   => $cngTarif,
            'cng_nilai'                   => $cngNilai,
            'tk_jumlah_org'               => $tkJumlah,
            'tk_langsung_org'             => $tkLangsung,
            'tk_tidak_langsung_org'       => $tkTidakLangsung,
            'tk_training_org'             => $tkTraining,
            'tk_tarif_per_org'            => $tkTarif,
            'tk_total_nilai'              => $tkTotalNilai,
            'fotocopy_nilai'              => $fotocopy,
            'sarung_tangan_plastik_qty'   => (float) ($data['sarung_tangan_plastik_qty'] ?? 0),
            'sarung_tangan_plastik_nilai' => $sarungPlastik,
            'sarung_tangan_kain_qty'      => (float) ($data['sarung_tangan_kain_qty'] ?? 0),
            'sarung_tangan_kain_nilai'    => $sarungKain,
            'qc_pengawasan_nilai'         => $qc,
            'listrik_air_telp_nilai'      => $listrik,
            'pemeliharaan_mesin_nilai'    => $pemeliharaan,
            'penyusutan_mesin_nilai'      => $penyusutan,
            'limbah_padat_nilai'          => $limbahPadat,
            'limbah_kimia_nilai'          => $limbahKimia,
            'total_overhead_nilai'        => $totalOverheadNilai,
            'total_biaya_produksi'        => $totalBiayaProduksi,
            'ifl_qty'                     => $iflQty,
            'asin_barco_qty'              => $asinBarcoQty,
            'asin_sawit_qty'              => $asinSawitQty,
            'no_salt_qty'                 => $noSaltQty,
            'ucamp_qty'                   => $ucampQty,
            'balo_gelombang_qty'          => $baloQty,
            'balqi_qty'                   => $balqiQty,
            'berko_qty'                   => $berkoQty,
            'berko_me_qty'                => $berkoMeQty,
            'total_berko_qty'             => $totalBerkoQty,
            'berko_persen'                => round($berkoPersen, 2),
            'berko_biasa_persen'          => round($berkoBiasaPersen, 2),
            'berko_me_persen'             => round($berkoMePersen, 2),
            'total_wip_qty'               => $totalWipQty,
            'waste_lengket_qty'           => $wasteLengketQty,
            'berko_ifl_qty'               => $berkoIflQty,
            'berko_non_ifl_qty'           => $berkoNonIflQty,
            'waste_total_qty'             => $wasteTotalQty,
            'waste_lengket_persen'        => round($wasteLengketPersen, 2),
            'po_ifl_no'                   => $poIflNo,
            'po_ifl_realisasi_qty'        => $poIflRealisasiQty,
            'po_ifl_terpenuhi_st'         => $poIflTerpenuhiSt,
            'rendemen_persen'             => round($rendemenPersen, 2),
            'rendemen_kulit_persen'       => round($rendemenKulitPersen, 2),
            'rendemen_kupas_persen'       => round($rendemenKupasPersen, 2),
            'hpp_per_kg'                  => round($hppPerKg, 2),
        ]);
    }

    /**
     * Menyimpan data kalkulasi produksi harian & menyuntik stok fisik WIP jika status POSTED.
     */
    public function store(array $data): DatProduksiHdr
    {
        return DB::transaction(function () use ($data) {
            $tgl = $data['produksi_tgl'] ?? date('Y-m-d');
            $dayNamesIndo = [
                0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
            ];
            $data['hari_nm'] = $dayNamesIndo[Carbon::parse($tgl)->dayOfWeek] ?? 'Senin';
            $resolvedEntity = $this->codeGenerator->resolveDocumentEntityCode(
                !empty($data['lokasi_pabrik']) ? $data['lokasi_pabrik'] : ($data['gudang_id'] ?? 'MFI')
            );
            $data['lokasi_pabrik'] = $resolvedEntity;

            if (!isset($data['bf_aktif_count']) || $data['bf_aktif_count'] === '' || $data['bf_aktif_count'] === null) {
                $data['bf_aktif_count'] = null;
            } else {
                $data['bf_aktif_count'] = (int) $data['bf_aktif_count'];
            }

            $prodNo = !empty($data['produksi_no']) ? trim($data['produksi_no']) : null;
            if (
                empty($prodNo)
                || !$this->codeGenerator->matchesDocumentEntity($prodNo, 'PRD', $resolvedEntity)
                || DatProduksiHdr::where('produksi_no', $prodNo)->exists()
            ) {
                $data['produksi_no'] = $this->codeGenerator->generateProduksiNo($tgl, null, $resolvedEntity);
            } else {
                $data['produksi_no'] = $prodNo;
            }

            // Validasi keberadaan Dokumen BPPB (Pengeluaran Bahan Baku Gudang)
            if (!empty($data['pakai_id'])) {
                $pakaiHdr = DatPakaiHdr::find($data['pakai_id']);
                if (!$pakaiHdr || !in_array($pakaiHdr->status_st, ['POSTED', 'DRAFT'])) {
                    throw new Exception("Dokumen BPPB [{$pakaiHdr?->pakai_no}] tidak ditemukan atau status tidak valid untuk diproses.");
                }
                if ((!isset($data['kulitan_qty']) || (float)$data['kulitan_qty'] <= 0) && (!isset($data['kupasan_qty']) || (float)$data['kupasan_qty'] <= 0)) {
                    $bppbSummary = $this->extractPakaiSummary($pakaiHdr->pakai_id);
                    $data['kulitan_qty'] = $bppbSummary['kulitan_qty'] ?? 0;
                    $data['kupasan_qty'] = $bppbSummary['kupasan_qty'] ?? 0;
                    if (empty($data['singkong_tipe'])) {
                        $data['singkong_tipe'] = $bppbSummary['singkong_tipe'] ?? 'KULIT';
                    }
                }
            }

            // Cek apakah produk utama yang dihasilkan adalah standar Indofood IFM / WIP-FCC
            $lini = strtoupper($data['lini_produksi'] ?? 'PRODUKSI IFM');
            $isIfm = false;
            if (!empty($data['output_items']) && is_array($data['output_items'])) {
                $firstItemId = (int) ($data['output_items'][0]['barang_id'] ?? 0);
                if ($firstItemId > 0) {
                    $firstBarang = MstBarang::find($firstItemId);
                    if ($firstBarang) {
                        $bCd = strtoupper($firstBarang->barang_cd ?? '');
                        $bNm = strtoupper($firstBarang->barang_nm ?? '');
                        $isIfm = str_contains($bCd, 'FCC') || str_contains($bCd, 'IFM') || str_contains($bNm, 'WIP-FCC') || (str_contains($bNm, 'IFM') && !str_contains($bNm, 'MANUAL'));
                    }
                }
            }
            if (!$isIfm && !empty($lini) && str_contains(strtoupper($lini), 'IFM')) {
                $isIfm = true;
            }

            // Normalisasi Shift & Karton
            $shift = strtoupper(trim($data['shift_cd'] ?? 'A'));
            $shift = in_array($shift, ['A', 'B']) ? $shift : 'A';
            $qtyKarton = !empty($data['qty_karton']) ? (int) $data['qty_karton'] : 0;
            $hasKartonInput = !empty($data['no_karton_awal']) && (int) $data['no_karton_awal'] > 0;

            if ($isIfm && $hasKartonInput) {
                $noAwal = (int) $data['no_karton_awal'];
                $noAkhir = !empty($data['no_karton_akhir']) ? (int) $data['no_karton_akhir'] : ($qtyKarton > 0 ? ($noAwal + $qtyKarton - 1) : $noAwal);
            } elseif ($isIfm && $qtyKarton > 0) {
                $noAwal = 1;
                $noAkhir = $qtyKarton;
            } else {
                $noAwal = ($isIfm && $qtyKarton > 0 && $hasKartonInput) ? (int) $data['no_karton_awal'] : null;
                $noAkhir = ($isIfm && $qtyKarton > 0 && !empty($data['no_karton_akhir']) && (int) $data['no_karton_akhir'] > 0) ? (int) $data['no_karton_akhir'] : null;
            }

            $data['shift_cd'] = $shift;
            $data['no_karton_awal'] = $noAwal;
            $data['no_karton_akhir'] = $noAkhir;
            $data['qty_karton'] = $qtyKarton;
            $data['jam_produksi'] = !empty($data['jam_produksi']) ? trim($data['jam_produksi']) : date('H:i');
            $data['varietas_singkong'] = !empty($data['varietas_singkong']) ? trim($data['varietas_singkong']) : 'STP / MGU';

            // Opsi Penomoran Batch: Sertakan (Default) vs Tangguhkan (Buffer Stock IFM)
            $isBatchExcluded = (!empty($data['batch_option']) && $data['batch_option'] === 'exclude') 
                || (!empty($data['batch_wip_no']) && in_array(strtoupper(trim($data['batch_wip_no'])), ['BELUM TERBIT', 'PENDING']));

            if ($isBatchExcluded) {
                $data['batch_wip_no'] = 'BELUM TERBIT';
                $data['no_karton_awal'] = null;
                $data['no_karton_akhir'] = null;
            } else {
                // Generate Batch No jika belum ada
                if (empty($data['batch_wip_no'])) {
                    if ($isIfm && $qtyKarton > 0 && !empty($noAwal) && !empty($noAkhir)) {
                        $padAwal = str_pad((string) $noAwal, 4, '0', STR_PAD_LEFT);
                        $padAkhir = str_pad((string) $noAkhir, 4, '0', STR_PAD_LEFT);
                        $data['batch_wip_no'] = "{$shift}{$padAwal} - {$shift}{$padAkhir}";
                    } else {
                        // Barang Jadi Reguler PT Mirasa: Format Tanggal Murni 'd m Y'
                        $baseDate = Carbon::parse($tgl)->format('d m Y');
                        $data['batch_wip_no'] = $baseDate;
                    }
                } else {
                    // Jika bukan IFM karton dan batch_wip_no mengandung suffix -01/-02 dari form lama, bersihkan ke format tanggal murni
                    if (!$isIfm && preg_match('/^\d{2}\s+\d{2}\s+\d{4}-\d+$/', trim($data['batch_wip_no']))) {
                        $data['batch_wip_no'] = preg_replace('/-\d+$/', '', trim($data['batch_wip_no']));
                    }
                }
            }

            // Tanggal Kedaluwarsa Produk (Fallback jika tidak diisi manual oleh operator)
            if (empty($data['exp_date'])) {
                $data['exp_date'] = $isIfm
                    ? Carbon::parse($tgl)->addMonths(6)->toDateString()
                    : Carbon::parse($tgl)->addYear()->subDay()->toDateString();
            }

            // Hitung semua turunan biaya, rendemen, dan HPP/kg
            $calculated = $this->calculateFields($data);
            $calculated['status_cd'] = 'PENDING_VERIF';

            // Simpan Header Produksi Harian
            $produksi = DatProduksiHdr::create($calculated);

            // Mapping Master Barang WIP Sesuai Standar Pabrik
            $wipMap = [
                'IFL'             => ['code' => 'WIP-FCC', 'fallback' => 'WIP-IFL', 'qty' => (float) $produksi->ifl_qty],
                'ASIN_BARCO'      => ['code' => 'WIP-ASB', 'qty' => (float) $produksi->asin_barco_qty],
                'ASIN_SAWIT'      => ['code' => 'WIP-ASW', 'qty' => (float) $produksi->asin_sawit_qty],
                'NO_SALT'         => ['code' => 'WIP-NSL', 'qty' => (float) $produksi->no_salt_qty],
                'BALO_GELOMBANG'  => ['code' => 'WIP-BLQ', 'qty' => (float) $produksi->balo_gelombang_qty],
                'BERKO'           => ['code' => 'WIP-BRK', 'qty' => (float) $produksi->total_berko_qty],
            ];

            $gudangId = (int) $produksi->gudang_id;
            $hppPerKg = (float) $produksi->hpp_per_kg;

            // Hitung Tanggal Kedaluwarsa Sesuai Input Operator / Standar Lini:
            $expiredDate = !empty($produksi->exp_date)
                ? Carbon::parse($produksi->exp_date)->toDateString()
                : ($isIfm
                    ? Carbon::parse($tgl)->addMonths(6)->toDateString()
                    : Carbon::parse($tgl)->addYear()->subDay()->toDateString());

            $hasOutputItems = !empty($data['output_items']) && is_array($data['output_items']) && count(array_filter($data['output_items'], fn($it) => !empty($it['barang_id']))) > 0;

            if (!$hasOutputItems) {
                foreach ($wipMap as $kategori => $info) {
                    if ($info['qty'] <= 0) continue;

                    $barang = MstBarang::where('barang_cd', $info['code'])->first();
                    if (!$barang && !empty($info['fallback'])) {
                        $barang = MstBarang::where('barang_cd', $info['fallback'])->first();
                    }
                    if (!$barang) {
                        $barang = MstBarang::where('barang_nm', 'LIKE', "%{$info['code']}%")->first();
                    }
                    if (!$barang && $kategori === 'IFL') {
                        $barang = MstBarang::where('barang_cd', 'LIKE', '%IFL%')->orWhere('barang_nm', 'LIKE', '%IFL%')->first();
                    }

                    if ($barang) {
                        // Aturan Batch Per Jenis Output:
                        // - Kemasan Karton (FCC/IFL/IFM) → range karton (A0001 - A0243)
                        // - WIP Curah (Berko, Asin, No Salt, dll) → format tanggal urut (DD MM YYYY-01, -02)
                        $isCurahWip = in_array($kategori, ['BERKO', 'ASIN_BARCO', 'ASIN_SAWIT', 'NO_SALT', 'BALO_GELOMBANG']);
                        $baseDate = Carbon::parse($tgl)->format('d m Y');
                        $batchVarian = ($isIfm && !$isCurahWip)
                            ? $produksi->batch_wip_no
                            : $baseDate;

                        $subtotalNilai = round($info['qty'] * $hppPerKg, 2);

                        DatProduksiDtl::create([
                            'produksi_id'     => $produksi->produksi_id,
                            'barang_id'       => $barang->barang_id,
                            'jenis_cd'        => 'WIP',
                            'kategori_output' => $kategori,
                            'qty_hasil'       => $info['qty'],
                            'satuan_cd'       => 'KG',
                            'qty_kg'          => $info['qty'],
                            'batch_no'        => $batchVarian,
                            'hpp_satuan'      => $hppPerKg,
                            'total_nilai'     => $subtotalNilai,
                            'keterangan_txt'  => "Hasil Olahan {$kategori} Produksi {$produksi->produksi_no}",
                            'verif_status'    => 'PENDING',
                        ]);

                        // Jika status POSTED, otomatis tambahkan stok fisik & kartu stok
                        if ($produksi->status_cd === 'POSTED') {
                            $this->stokService->addStock(
                                $gudangId,
                                $barang->barang_id,
                                $batchVarian,
                                $info['qty'],
                                $expiredDate,
                                $produksi->produksi_no,
                                "Hasil Produksi Harian {$produksi->produksi_no} ({$kategori})",
                                $hppPerKg
                            );
                        }
                    }
                }
            }

            // Output Dinamis: Barang Jadi (Finish Good / FG) atau Varian Kustom (Sesuai Blueprint 9.B)
            if (!empty($data['output_items']) && is_array($data['output_items'])) {
                // Proteksi Konsolidasi Backend: Otomatis gabungkan kuantitas jika ada barang_id + grade_cd yang sama dalam 1 dokumen
                $mergedItems = [];
                foreach ($data['output_items'] as $it) {
                    $bId = (int) ($it['barang_id'] ?? 0);
                    if ($bId <= 0) continue;
                    $gKey = strtoupper(trim((string) ($it['grade_cd'] ?? 'RILIS')));
                    if ($gKey === 'KW1' || $gKey === '') {
                        $gKey = 'RILIS';
                    }
                    $mergeKey = "{$bId}|{$gKey}";
                    if (isset($mergedItems[$mergeKey])) {
                        $mergedItems[$mergeKey]['qty_hasil'] = (float)($mergedItems[$mergeKey]['qty_hasil'] ?? 0) + (float)($it['qty_hasil'] ?? 0);
                        $mergedItems[$mergeKey]['qty_kg'] = (float)($mergedItems[$mergeKey]['qty_kg'] ?? 0) + (float)($it['qty_kg'] ?? 0);
                    } else {
                        $mergedItems[$mergeKey] = $it;
                    }
                }
                $outputItemsToProcess = array_values($mergedItems);

                // Hitung total berat item non-afkir agar saat item AFKIR bernilai Rp 0, biaya bahan tidak hilang dari produk utama
                $nonAfkirTotalKg = 0.0;
                $allValidTotalKg = 0.0;
                foreach ($outputItemsToProcess as $preIt) {
                    $pBarangId = (int) ($preIt['barang_id'] ?? 0);
                    $pQtyHasil = (float) ($preIt['qty_hasil'] ?? 0);
                    $pQtyKg = (float) ($preIt['qty_kg'] ?? 0);
                    $pFinalKg = $pQtyKg > 0 ? $pQtyKg : $pQtyHasil;
                    if ($pBarangId <= 0 || $pFinalKg <= 0) {
                        continue;
                    }
                    $pBarang = MstBarang::find($pBarangId);
                    if (!$pBarang) {
                        continue;
                    }
                    $allValidTotalKg += $pFinalKg;
                    $pRawGrade = strtoupper(trim((string) ($preIt['grade_cd'] ?? '')));
                    $pMasterGrade = strtoupper(trim((string) ($pBarang->grade_cd ?? '')));
                    $pCdUpper = strtoupper($pBarang->barang_cd);
                    $pNmUpper = strtoupper($pBarang->barang_nm);
                    $pIsAfkir = str_contains($pCdUpper, 'AFK')
                        || str_contains($pNmUpper, 'AFKIR')
                        || str_contains($pCdUpper, 'RMH')
                        || str_contains($pNmUpper, 'REMAHAN')
                        || $pRawGrade === 'AFKIR'
                        || ($pRawGrade === '' && $pMasterGrade === 'AFKIR');
                    if (!$pIsAfkir) {
                        $nonAfkirTotalKg += $pFinalKg;
                    }
                }
                $effectiveNonAfkirHpp = ($nonAfkirTotalKg > 0 && (float) $produksi->total_biaya_produksi > 0)
                    ? round((float) $produksi->total_biaya_produksi / $nonAfkirTotalKg, 2)
                    : $hppPerKg;
                $createdDtlsForPlug = [];

                foreach ($outputItemsToProcess as $item) {
                    $itemBarangId = (int) ($item['barang_id'] ?? 0);
                    $qtyHasil = (float) ($item['qty_hasil'] ?? 0);
                    $qtyKg = (float) ($item['qty_kg'] ?? 0);

                    if ($itemBarangId <= 0 || ($qtyHasil <= 0 && $qtyKg <= 0)) {
                        continue;
                    }

                    $barang = MstBarang::with(['jenisBarang', 'satuanDasar'])->find($itemBarangId);
                    if (!$barang) continue;

                    $jenisCd = !empty($item['jenis_cd']) ? strtoupper($item['jenis_cd']) : ($barang->jenisBarang->jenis_barang_cd ?? 'FG');
                    $satuanCd = !empty($item['satuan_cd']) ? $item['satuan_cd'] : ($barang->satuanDasar->satuan_cd ?? 'KARTON');

                    // Deteksi produk curah (Berko, Asin Barco/Sawit, No Salt, Balo) vs kemasan karton urut (IFM)
                    $barangCdUpper = strtoupper($barang->barang_cd);
                    $barangNmUpper = strtoupper($barang->barang_nm);
                    $isCurahItem = str_contains($barangCdUpper, 'BRK') || str_contains($barangNmUpper, 'BERKO')
                        || str_contains($barangCdUpper, 'LGT') || str_contains($barangNmUpper, 'LENGKET')
                        || str_contains($barangCdUpper, 'RMH') || str_contains($barangNmUpper, 'REMAHAN')
                        || str_contains($barangCdUpper, 'ASB') || str_contains($barangNmUpper, 'BARCO')
                        || str_contains($barangCdUpper, 'ASW') || str_contains($barangNmUpper, 'SAWIT')
                        || str_contains($barangCdUpper, 'NSL') || str_contains($barangNmUpper, 'NO SALT')
                        || str_contains($barangCdUpper, 'BLQ') || str_contains($barangNmUpper, 'BALO')
                        || ($barangCdUpper !== 'WIP-FCC' && str_starts_with($barangCdUpper, 'WIP-') && !str_contains($barangCdUpper, 'IFL') && !str_contains($barangCdUpper, 'IFM'));

                    $isRowBatchExcluded = !empty($item['batch_no']) && in_array(strtoupper(trim($item['batch_no'])), ['BELUM TERBIT', 'PENDING', 'BUFFER', 'EXCLUDE']);
                    $baseDate = Carbon::parse($tgl)->format('d m Y');
                    if ($isCurahItem) {
                        if ($isRowBatchExcluded || $isBatchExcluded) {
                            $batchItem = 'BELUM TERBIT';
                        } else {
                            // Bersihkan suffix -01/-02 jika terbawa dari form lama
                            $cleanBatch = !empty($item['batch_no']) ? preg_replace('/-\d+$/', '', trim($item['batch_no'])) : '';
                            if (empty($cleanBatch) || $cleanBatch === '-') {
                                $batchItem = $baseDate;
                            } else {
                                $batchItem = $cleanBatch;
                            }
                        }
                    } else {
                        if ($isBatchExcluded || $isRowBatchExcluded) {
                            $batchItem = 'BELUM TERBIT';
                        } else {
                            $batchItem = (!empty($item['batch_no']) && $item['batch_no'] !== '-') ? $item['batch_no'] : $produksi->batch_wip_no;
                        }
                    }

                    $hppItem = isset($item['hpp_satuan']) && (float)$item['hpp_satuan'] > 0 ? (float)$item['hpp_satuan'] : $hppPerKg;

                    $finalQtyHasil = $qtyHasil > 0 ? $qtyHasil : $qtyKg;
                    $finalQtyKg = $qtyKg > 0 ? $qtyKg : $qtyHasil;
                    $subtotalNilai = round($finalQtyKg * $hppItem, 2);
                    $rawGrade = strtoupper(trim((string) ($item['grade_cd'] ?? '')));
                    $masterGrade = strtoupper(trim((string) ($barang->grade_cd ?? '')));

                    $isHold = str_contains(strtoupper($barang->barang_cd), 'HLD')
                        || str_contains(strtoupper($barang->barang_nm), 'HOLD')
                        || $rawGrade === 'HOLD';

                    $isAfkir = str_contains(strtoupper($barang->barang_cd), 'AFK')
                        || str_contains(strtoupper($barang->barang_nm), 'AFKIR')
                        || str_contains(strtoupper($barang->barang_cd), 'RMH')
                        || str_contains(strtoupper($barang->barang_nm), 'REMAHAN')
                        || $rawGrade === 'AFKIR'
                        || ($rawGrade === '' && $masterGrade === 'AFKIR');

                    $isKw2 = !$isHold && !$isAfkir && (
                        $rawGrade === 'KW2'
                        || ($rawGrade === '' && $masterGrade === 'KW2')
                        || ($rawGrade === '' && (
                            str_starts_with(strtoupper($barang->barang_cd), 'WIP-KW')
                            || str_contains(strtoupper($barang->barang_nm), 'KW 2')
                            || str_contains(strtoupper($barang->barang_nm), 'KW2')
                        ))
                    );

                    $itemGradeCd = $isHold ? 'HOLD' : ($isAfkir ? 'AFKIR' : ($isKw2 ? 'KW2' : 'RILIS'));

                    if ($isAfkir && $nonAfkirTotalKg > 0) {
                        $hppItem = 0;
                        $subtotalNilai = 0;
                    } elseif (!isset($item['hpp_satuan']) || (float) $item['hpp_satuan'] <= 0) {
                        $hppItem = $nonAfkirTotalKg > 0 ? $effectiveNonAfkirHpp : $hppPerKg;
                        $subtotalNilai = round($finalQtyKg * $hppItem, 2);
                    }

                    $createdDtl = DatProduksiDtl::create([
                        'produksi_id'     => $produksi->produksi_id,
                        'barang_id'       => $barang->barang_id,
                        'jenis_cd'        => $jenisCd,
                        'kategori_output' => $barang->barang_cd,
                        'qty_hasil'       => $finalQtyHasil,
                        'satuan_cd'       => $satuanCd,
                        'grade_cd'        => $itemGradeCd,
                        'qty_kg'          => $finalQtyKg,
                        'batch_no'        => $batchItem,
                        'hpp_satuan'      => $hppItem,
                        'total_nilai'     => $subtotalNilai,
                        'keterangan_txt'  => $item['keterangan_txt'] ?? "Hasil Produksi {$jenisCd} {$barang->barang_nm} ({$produksi->produksi_no})",
                        'verif_status'    => 'PENDING',
                    ]);
                    $createdDtlsForPlug[] = $createdDtl;

                    if ($produksi->status_cd === 'POSTED') {
                        $this->stokService->addStock(
                            $gudangId,
                            $barang->barang_id,
                            $batchItem,
                            $finalQtyHasil,
                            $expiredDate,
                            $produksi->produksi_no,
                            "Hasil Produksi {$jenisCd} {$produksi->produksi_no}",
                            $hppItem,
                            $itemGradeCd
                        );
                    }
                }

                if (!empty($createdDtlsForPlug) && (float) $produksi->total_biaya_produksi > 0) {
                    $sumCreatedVal = array_reduce($createdDtlsForPlug, fn ($c, $d) => $c + (float) $d->total_nilai, 0.0);
                    $plugResidual = round((float) $produksi->total_biaya_produksi - $sumCreatedVal, 2);
                    if (abs($plugResidual) > 0.001 && abs($plugResidual) <= 500.0) {
                        $plugTarget = collect($createdDtlsForPlug)->first(fn ($d) => (float) $d->total_nilai > 0) ?? $createdDtlsForPlug[0];
                        $plugTarget->total_nilai = round((float) $plugTarget->total_nilai + $plugResidual, 2);
                        $plugTarget->save();
                    }
                }
            }

            // Jika output utama (non-afkir) berstatus BELUM TERBIT, sinkronkan header batch_wip_no
            $firstNonAfkirOut = DatProduksiDtl::where('produksi_id', $produksi->produksi_id)
                ->where('grade_cd', '!=', 'AFKIR')
                ->first();
            if ($firstNonAfkirOut && in_array($firstNonAfkirOut->batch_no, ['BELUM TERBIT', 'PENDING'])) {
                if ($produksi->batch_wip_no !== 'BELUM TERBIT') {
                    $produksi->batch_wip_no = 'BELUM TERBIT';
                    $produksi->save();
                }
            }

            // Sinkronisasi integritas dokumen BPPB
            if (!empty($produksi->pakai_id)) {
                $pakaiHdr = DatPakaiHdr::find($produksi->pakai_id);
                if ($pakaiHdr) {
                    if (!in_array($pakaiHdr->status_st, ['POSTED', 'DRAFT'])) {
                        throw new Exception("Dokumen BPPB [{$pakaiHdr->pakai_no}] berstatus tidak valid.");
                    }
                    // Jika BPPB sebelumnya masih DRAFT, saat produksi berhasil terbit maka status BPPB diaktifkan POSTED
                    if ($pakaiHdr->status_st === 'DRAFT' && $produksi->status_cd === 'POSTED') {
                        $pakaiHdr->update([
                            'status_st'  => 'POSTED',
                            'posted_at'  => now(),
                            'posted_by'  => \Illuminate\Support\Facades\Auth::user()?->name ?? 'SYSTEM PRODUKSI',
                            'updated_by' => \Illuminate\Support\Facades\Auth::user()?->name ?? 'SYSTEM PRODUKSI',
                        ]);
                    }
                }
            }

            return $produksi;
        });
    }

    /**
     * Edit / Tambah Item Output susulan pada dokumen Hasil Produksi (adaptif terhadap status verifikasi gudang).
     * - Item berstatus VERIFIED terkunci (tidak diubah/dihapus agar stok gudang tetap konsisten).
     * - Item belum terverifikasi boleh diubah/dihapus, dan item baru susulan masuk dengan status PENDING.
     * - Ditolak jika HPP dokumen sudah difinalkan oleh Finance.
     */
    public function updateOutputs(int $produksiId, array $data, string $actorName): DatProduksiHdr
    {
        return DB::transaction(function () use ($produksiId, $data, $actorName) {
            $produksi = DatProduksiHdr::where('deleted_st', false)
                ->where('produksi_id', $produksiId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($produksi->is_hpp_final) {
                throw new Exception("Dokumen {$produksi->produksi_no} sudah difinalkan HPP-nya oleh Finance sehingga terkunci. Silakan buat catatan produksi susulan baru.");
            }

            $existingDetails = DatProduksiDtl::where('produksi_id', $produksi->produksi_id)
                ->where('deleted_st', false)
                ->get()
                ->keyBy('output_id');

            $alasan = trim((string) ($data['alasan_revisi'] ?? ''));
            $submittedItems = $data['items'] ?? [];
            $auditChanges = [];

            foreach ($submittedItems as $row) {
                $outputId = !empty($row['output_id']) ? (int) $row['output_id'] : null;
                $isDelete = !empty($row['_delete']);

                if ($outputId && isset($existingDetails[$outputId])) {
                    $detail = $existingDetails[$outputId];
                    $isVerified = strtoupper((string) $detail->verif_status) === 'VERIFIED';

                    // Baris yang sudah diverifikasi Gudang terkunci mutlak
                    if ($isVerified) {
                        continue;
                    }

                    if ($isDelete) {
                        $bName = $detail->barang?->barang_nm ?? ('Barang #' . $detail->barang_id);
                        $detail->update([
                            'deleted_st' => true,
                            'active_st'  => false,
                            'deleted_by' => $actorName,
                        ]);
                        $auditChanges[] = "Hapus {$bName}";
                        continue;
                    }

                    $barangId = (int) ($row['barang_id'] ?? $detail->barang_id);
                    $qtyKg = round((float) ($row['qty_kg'] ?? 0), 4);
                    if ($barangId <= 0 || $qtyKg <= 0) {
                        throw new Exception('Setiap baris output harus memiliki produk dan berat (kg) lebih dari 0.');
                    }

                    $gradeCd = strtoupper(trim((string) ($row['grade_cd'] ?? ($detail->grade_cd ?: 'RILIS'))));
                    if ($gradeCd === 'KW1' || $gradeCd === '') {
                        $gradeCd = 'RILIS';
                    }

                    $barang = MstBarang::with(['jenisBarang', 'satuanDasar'])->findOrFail($barangId);
                    $oldDesc = ($detail->barang?->barang_nm ?? 'Item') . ' ' . number_format((float) $detail->qty_kg, 2, ',', '.') . ' kg';
                    $newDesc = "{$barang->barang_nm} " . number_format($qtyKg, 2, ',', '.') . ' kg';

                    if ((int) $detail->barang_id !== $barangId || round((float) $detail->qty_kg, 4) !== $qtyKg || strtoupper((string) $detail->grade_cd) !== $gradeCd) {
                        $auditChanges[] = "Ubah {$oldDesc} -> {$newDesc} ({$gradeCd})";
                    }

                    $detail->update([
                        'barang_id'   => $barangId,
                        'jenis_cd'    => $barang->jenisBarang?->jenis_barang_cd ?? ($detail->jenis_cd ?: 'WIP'),
                        'grade_cd'    => $gradeCd,
                        'qty_kg'      => $qtyKg,
                        'qty_hasil'   => $qtyKg,
                        'satuan_cd'   => $barang->satuanDasar?->satuan_cd ?? ($detail->satuan_cd ?: 'KG'),
                        'updated_by'  => $actorName,
                    ]);
                } elseif (!$outputId && !$isDelete) {
                    $barangId = (int) ($row['barang_id'] ?? 0);
                    $qtyKg = round((float) ($row['qty_kg'] ?? 0), 4);
                    if ($barangId <= 0 || $qtyKg <= 0) {
                        throw new Exception('Item tambahan harus memiliki produk dan berat (kg) lebih dari 0.');
                    }

                    $gradeCd = strtoupper(trim((string) ($row['grade_cd'] ?? 'RILIS')));
                    if ($gradeCd === 'KW1' || $gradeCd === '') {
                        $gradeCd = 'RILIS';
                    }

                    $barang = MstBarang::with(['jenisBarang', 'satuanDasar'])->findOrFail($barangId);
                    $jenisCd = $barang->jenisBarang?->jenis_barang_cd ?? 'WIP';
                    $satuanCd = $barang->satuanDasar?->satuan_cd ?? 'KG';

                    DatProduksiDtl::create([
                        'produksi_id'     => $produksi->produksi_id,
                        'barang_id'       => $barang->barang_id,
                        'jenis_cd'        => $jenisCd,
                        'kategori_output' => strtoupper(trim((string) ($barang->kategori_output_cd ?: 'WIP'))),
                        'qty_hasil'       => $qtyKg,
                        'satuan_cd'       => $satuanCd,
                        'grade_cd'        => $gradeCd,
                        'qty_kg'          => $qtyKg,
                        'batch_no'        => 'BELUM TERBIT',
                        'hpp_satuan'      => 0,
                        'total_nilai'     => 0,
                        'keterangan_txt'  => "Item susulan ({$alasan})",
                        'verif_status'    => 'PENDING',
                        'created_by'      => $actorName,
                        'deleted_st'      => false,
                        'active_st'       => true,
                    ]);

                    $auditChanges[] = "Tambah {$barang->barang_nm} " . number_format($qtyKg, 2, ',', '.') . " kg ({$gradeCd})";
                }
            }

            $activeOutputs = DatProduksiDtl::where('produksi_id', $produksi->produksi_id)
                ->where('deleted_st', false)
                ->get();

            if ($activeOutputs->isEmpty()) {
                throw new Exception('Dokumen hasil produksi minimal harus memiliki 1 item output aktif.');
            }

            $totalOutputKg = round((float) $activeOutputs->sum(function ($d) {
                return ($d->verif_status === 'VERIFIED' && $d->qty_terima_gudang !== null)
                    ? (float) $d->qty_terima_gudang
                    : (float) $d->qty_kg;
            }), 2);

            $produksi->total_wip_qty = $totalOutputKg;
            if ((float) $produksi->singkong_qty > 0) {
                $produksi->rendemen_persen = round(($totalOutputKg / (float) $produksi->singkong_qty) * 100, 2);
            }

            $summaryTxt = !empty($auditChanges) ? implode('; ', $auditChanges) : 'Pembaruan output produksi';
            $auditLine = '[REVISI OUTPUT - ' . now()->format('d/m/Y H:i') . " oleh {$actorName}]: {$alasan} ({$summaryTxt})";
            $produksi->catatan_txt = trim(($produksi->catatan_txt ? $produksi->catatan_txt . "\n" : '') . $auditLine);
            $produksi->save();

            return $this->syncHeaderVerificationStatus($produksi, $actorName);
        });
    }

    /**
     * Mengambil 1 data produksi harian beserta relasi.
     */
    public function getById(int $id): DatProduksiHdr
    {
        return DatProduksiHdr::with(['pemakaianBahan', 'gudang', 'outputs.barang', 'adjustmentLogs', 'gradeLogs.barang', 'jurnal'])
            ->where('produksi_id', $id)
            ->firstOrFail();
    }

    /**
     * Menerbitkan nomor batch resmi untuk produksi (per-item atau seluruh item Buffer Stock).
     *
     * @param int $produksiId
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function assignBatch(int $produksiId, array $data): array
    {
        return DB::transaction(function () use ($produksiId, $data) {
            $produksi = DatProduksiHdr::with(['outputs.barang', 'gudang'])->findOrFail($produksiId);

            $outputId = !empty($data['output_id']) ? (int) $data['output_id'] : null;

            if ($outputId) {
                $targetOutputs = $produksi->outputs->where('output_id', $outputId);
                if ($targetOutputs->isEmpty()) {
                    throw new Exception("Detail output ID {$outputId} tidak ditemukan pada dokumen ini.");
                }
            } else {
                $targetOutputs = $produksi->outputs->filter(fn($o) => in_array($o->batch_no, ['BELUM TERBIT', 'PENDING']) || empty($o->batch_no));
                if ($targetOutputs->isEmpty()) {
                    $targetOutputs = $produksi->outputs->take(1);
                }
            }

            $gudangId = (int) $produksi->gudang_id;
            $batchType = $data['batch_type'] ?? 'tanggal';
            $firstUpdatedBarangNm = '';
            $firstUpdatedBatchNo = '';
            $newExpDate = null;

            foreach ($targetOutputs as $dtl) {
                $bCd = strtoupper($dtl->barang?->barang_cd ?? '');
                $bNm = strtoupper($dtl->barang?->barang_nm ?? '');
                $isIfmItem = (str_contains($bCd, 'FCC') || str_contains($bCd, 'IFM') || str_contains($bNm, 'IFM')) && (float)$dtl->qty_hasil > 0;

                // Tentukan nomor batch & exp date baru
                if ($batchType === 'custom' && !empty($data['custom_batch_no'])) {
                    $newBatchNo = trim($data['custom_batch_no']);
                    $expDateSource = $data['exp_date_curah'] ?? ($data['exp_date'] ?? null);
                    $newExpDate = !empty($expDateSource) 
                        ? Carbon::parse($expDateSource)->toDateString() 
                        : Carbon::parse($produksi->produksi_tgl)->addMonths(12)->toDateString();
                } elseif ($batchType === 'ifm' || ($isIfmItem && !empty($data['shift_cd']))) {
                    $tglBerangkat = $data['tgl_keberangkatan'] ?? date('Y-m-d');
                    $shift = strtoupper($data['shift_cd'] ?? ($produksi->shift_cd ?: 'A'));
                    $noAwal = (int) ($data['no_karton_awal'] ?? 1);
                    $qtyKarton = (int) ($dtl->qty_hasil > 0 ? $dtl->qty_hasil : ($produksi->qty_karton > 0 ? $produksi->qty_karton : ($data['qty_karton'] ?? 0)));
                    $noAkhir = $qtyKarton > 0 ? ($noAwal + $qtyKarton - 1) : $noAwal;

                    $padAwal = str_pad((string) $noAwal, 4, '0', STR_PAD_LEFT);
                    $padAkhir = str_pad((string) $noAkhir, 4, '0', STR_PAD_LEFT);
                    $newBatchNo = "{$shift}{$padAwal} - {$shift}{$padAkhir}";

                    $expDateSource = $data['exp_date'] ?? null;
                    $newExpDate = !empty($expDateSource) 
                        ? Carbon::parse($expDateSource)->toDateString() 
                        : Carbon::parse($tglBerangkat)->addMonths(6)->toDateString();

                    // Update header shift & karton jika item utama
                    $produksi->shift_cd = $shift;
                    $produksi->no_karton_awal = $noAwal;
                    $produksi->no_karton_akhir = $noAkhir;
                } else {
                    // Default: Format Tanggal PT Mirasa (d m Y)
                    $tglBatch = !empty($data['tgl_batch']) ? $data['tgl_batch'] : ($data['tgl_keberangkatan'] ?? $produksi->produksi_tgl);
                    $newBatchNo = Carbon::parse($tglBatch)->format('d m Y');

                    if ((int)$produksi->qty_karton <= 0) {
                        $produksi->no_karton_awal = null;
                        $produksi->no_karton_akhir = null;
                    }

                    $expDateSource = $data['exp_date_curah'] ?? ($data['exp_date'] ?? null);
                    $newExpDate = !empty($expDateSource) 
                        ? Carbon::parse($expDateSource)->toDateString() 
                        : Carbon::parse($tglBatch)->addMonths(12)->toDateString();
                }

                if (empty($firstUpdatedBarangNm)) {
                    $firstUpdatedBarangNm = $dtl->barang?->barang_nm ?? $dtl->kategori_output;
                    $firstUpdatedBatchNo = $newBatchNo;
                }

                $oldBatch = $dtl->batch_no;

                // 1. Update Detail Produksi
                $dtl->batch_no = $newBatchNo;
                $dtl->updated_by = Auth::id() ?? 1;
                $dtl->save();

                // 2. Update DatStokBatch di Gudang
                $stk = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $dtl->barang_id)
                    ->where('batch_no', $oldBatch)
                    ->first();

                if (!$stk && in_array($oldBatch, ['BELUM TERBIT', 'PENDING'])) {
                    $stk = DatStokBatch::where('gudang_id', $gudangId)
                        ->where('barang_id', $dtl->barang_id)
                        ->whereIn('batch_no', ['BELUM TERBIT', 'PENDING'])
                        ->first();
                }

                if ($stk) {
                    $existingNewBatch = DatStokBatch::where('gudang_id', $gudangId)
                        ->where('barang_id', $dtl->barang_id)
                        ->where('batch_no', $newBatchNo)
                        ->where('grade_cd', $stk->grade_cd)
                        ->where('stok_id', '!=', $stk->stok_id)
                        ->first();

                    if ($existingNewBatch) {
                        $existingNewBatch->qty_awal += $stk->qty_awal;
                        $existingNewBatch->sisa_qty += $stk->sisa_qty;
                        $existingNewBatch->expired_tgl = $newExpDate;
                        $existingNewBatch->save();
                        $stk->delete();
                    } else {
                        $stk->batch_no = $newBatchNo;
                        $stk->expired_tgl = $newExpDate;
                        $stk->save();
                    }
                }

                // 3. Update DatStokLedger
                DatStokLedger::where('dokumen_no', $produksi->produksi_no)
                    ->where('barang_id', $dtl->barang_id)
                    ->whereIn('batch_no', [$oldBatch, 'BELUM TERBIT', 'PENDING'])
                    ->update(['batch_no' => $newBatchNo]);
            }

            // 4. Periksa apakah seluruh detail non-afkir sekarang sudah memiliki nomor batch
            $produksi->load('outputs.barang');
            $hasRemainingPending = $produksi->outputs
                ->where('grade_cd', '!=', 'AFKIR')
                ->contains(fn($o) => in_array($o->batch_no, ['BELUM TERBIT', 'PENDING']) || empty($o->batch_no));

            if (!$hasRemainingPending) {
                // Seluruh produk sudah terbit batch-nya: update header
                $primaryOut = $produksi->outputs->where('grade_cd', '!=', 'AFKIR')->first();
                $produksi->batch_wip_no = $primaryOut?->batch_no ?? $firstUpdatedBatchNo;
                if (!empty($newExpDate)) {
                    $produksi->exp_date = $newExpDate;
                }
            } else {
                // Masih ada produk lain yang belum terbit
                $produksi->batch_wip_no = 'BELUM TERBIT';
            }

            $produksi->updated_by = Auth::id() ?? 1;
            $produksi->save();

            return [
                'barang_nm' => $firstUpdatedBarangNm,
                'batch_no'  => $firstUpdatedBatchNo,
                'produksi'  => $produksi,
            ];
        });
    }

    /**
     * Hapus data produksi harian (Soft Delete) dan sesuaikan stok fisik jika POSTED.
     */
    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $produksi = $this->getById($id);

            // Sesuaikan saldo stok WIP untuk item yang sudah sempat diverifikasi / POSTED
            $outputs = DatProduksiDtl::where('produksi_id', $produksi->produksi_id)
                ->where('deleted_st', false)
                ->get();

            foreach ($outputs as $out) {
                $isVerifiedItem = $out->verif_status === 'VERIFIED'
                    || ($produksi->status_cd === 'POSTED' && empty($out->verif_status));
                if (!$isVerifiedItem) {
                    continue;
                }
                try {
                    $qtyBase = $out->qty_terima_gudang !== null
                        ? (float) $out->qty_terima_gudang
                        : ($out->qty_hasil > 0 ? (float) $out->qty_hasil : (float) $out->qty_kg);
                    if ($qtyBase <= 0) {
                        continue;
                    }
                    $this->stokService->deductStock(
                        (int) $produksi->gudang_id,
                        (int) $out->barang_id,
                        $out->batch_no,
                        $qtyBase,
                        $produksi->produksi_no,
                        "Pembatalan Dokumen Produksi {$produksi->produksi_no}"
                    );
                } catch (Exception $e) {
                    // Lanjutkan jika ada penyesuaian parsial
                }
            }

            // Batalkan Jurnal Umum jika dokumen HPP WIP sudah pernah diterbitkan
            if ($produksi->jurnal_id) {
                $this->jurnalService->batalkanJurnal($produksi->produksi_no, Auth::user());
            }

            DatProduksiDtl::where('produksi_id', $produksi->produksi_id)->delete();
            return $produksi->delete();
        });
    }

    /**
     * Verifikasi penerimaan fisik gudang per-item output WIP (Mendukung koreksi timbangan & revisi per item).
     */
    public function verifikasiItem(int $produksiId, int $outputId, array $payload, string $verifierName): DatProduksiHdr
    {
        return DB::transaction(function () use ($produksiId, $outputId, $payload, $verifierName) {
            $produksi = DatProduksiHdr::where('produksi_id', $produksiId)
                ->where('deleted_st', false)
                ->firstOrFail();

            $detail = DatProduksiDtl::where('produksi_id', $produksi->produksi_id)
                ->where('output_id', $outputId)
                ->where('deleted_st', false)
                ->firstOrFail();

            if ($detail->verif_status === 'VERIFIED') {
                throw new Exception('Item hasil produksi ini sudah diverifikasi oleh gudang sebelumnya.');
            }

            $aksi = strtoupper((string) ($payload['aksi'] ?? 'VERIFIED'));
            $catatan = isset($payload['catatan']) ? trim((string) $payload['catatan']) : null;

            if ($aksi === 'PENDING') {
                $detail->verif_status = 'PENDING';
                $detail->verif_by = null;
                $detail->verif_at = null;
                $detail->verif_catatan = null;
                $detail->save();
            } else {
                $qtySetor = $detail->qty_hasil > 0 ? (float) $detail->qty_hasil : (float) $detail->qty_kg;
                $qtyTerima = array_key_exists('qty_terima', $payload) && $payload['qty_terima'] !== '' && $payload['qty_terima'] !== null
                    ? (float) $payload['qty_terima']
                    : $qtySetor;

                if ($qtyTerima < 0) {
                    throw new Exception('Qty terima gudang tidak boleh bernilai negatif.');
                }

                $selisih = round($qtyTerima - $qtySetor, 4);

                $terbitkanBatch = array_key_exists('terbitkan_batch', $payload) ? (bool) $payload['terbitkan_batch'] : true;
                $batchTglInput = !empty($payload['batch_tgl']) ? (string) $payload['batch_tgl'] : null;
                $expDateInput = !empty($payload['exp_date']) ? (string) $payload['exp_date'] : null;

                $origGrade = strtoupper(trim((string) ($detail->grade_cd ?: 'RILIS')));
                if ($origGrade === 'KW1') $origGrade = 'RILIS';
                $rawGrade = strtoupper(trim((string) ($payload['grade_cd'] ?? $origGrade)));
                if ($rawGrade === 'KW1') $rawGrade = 'RILIS';
                $newGrade = in_array($rawGrade, ['RILIS', 'KW2', 'AFKIR'], true) ? $rawGrade : $origGrade;
                if ($newGrade !== $origGrade) {
                    if (empty($catatan)) {
                        throw new Exception("Catatan wajib diisi karena terdapat penyesuaian Grade ({$origGrade} -> {$newGrade}).");
                    }
                    $prefix = "[Koreksi Grade: {$origGrade} -> {$newGrade}]";
                    if (!str_contains($catatan, $prefix)) {
                        $catatan = "{$prefix} {$catatan}";
                    }
                    $detail->grade_cd = $newGrade;
                }

                $detail->verif_status = 'VERIFIED';
                $detail->qty_terima_gudang = $qtyTerima;
                $detail->selisih_qty = $selisih;
                $detail->verif_by = $verifierName;
                $detail->verif_at = now();
                $detail->verif_catatan = $catatan;
                $detail->batch_no = $terbitkanBatch
                    ? $this->resolveBatchOnVerification($produksi, $detail, $qtyTerima, $batchTglInput)
                    : (!empty($detail->batch_no) ? $detail->batch_no : 'BELUM TERBIT');
                $detail->save();

                $tgl = Carbon::parse($batchTglInput ?: $produksi->produksi_tgl)->toDateString();
                $liniUpper = strtoupper((string) ($produksi->lini_produksi ?? ''));
                $isIfm = str_contains($liniUpper, 'IFM') || str_contains($liniUpper, 'IFL');
                $expiredDate = $expDateInput
                    ? Carbon::parse($expDateInput)->toDateString()
                    : (!empty($produksi->exp_date)
                        ? Carbon::parse($produksi->exp_date)->toDateString()
                        : ($isIfm
                            ? Carbon::parse($tgl)->addMonths(6)->toDateString()
                            : Carbon::parse($tgl)->addYear()->subDay()->toDateString()));

                if ($terbitkanBatch && $expDateInput) {
                    $produksi->exp_date = $expiredDate;
                }

                if ($qtyTerima > 0) {
                    $this->stokService->addStock(
                        (int) $produksi->gudang_id,
                        (int) $detail->barang_id,
                        $detail->batch_no,
                        $qtyTerima,
                        $expiredDate,
                        $produksi->produksi_no,
                        "Verifikasi Gudang WIP {$produksi->produksi_no} ({$detail->kategori_output})",
                        (float) $detail->hpp_satuan,
                        $detail->grade_cd
                    );
                }
            }

            return $this->syncHeaderVerificationStatus($produksi, $verifierName);
        });
    }

    /**
     * Koreksi Grade hasil produksi WIP (baik sebelum maupun sesudah verifikasi gudang).
     * Jika sudah terverifikasi, otomatis memindahkan saldo stok dari grade lama ke grade baru
     * melalui deductStock + addStock agar saldo batch dan kartu stok (ledger) tetap 100% sinkron.
     */
    public function koreksiGradeOutput(
        int $produksiId,
        int $outputId,
        string $newGradeRaw,
        string $alasan,
        string $actorName
    ): array {
        return DB::transaction(function () use ($produksiId, $outputId, $newGradeRaw, $alasan, $actorName) {
            $produksi = DatProduksiHdr::where('produksi_id', $produksiId)
                ->where('deleted_st', false)
                ->firstOrFail();

            $detail = DatProduksiDtl::with('barang')
                ->where('produksi_id', $produksi->produksi_id)
                ->where('output_id', $outputId)
                ->where('deleted_st', false)
                ->firstOrFail();

            $oldGrade = strtoupper(trim((string) ($detail->grade_cd ?: 'RILIS')));
            if ($oldGrade === 'KW1') {
                $oldGrade = 'RILIS';
            }

            $newGrade = strtoupper(trim($newGradeRaw));
            if ($newGrade === 'KW1') {
                $newGrade = 'RILIS';
            }

            if (!in_array($newGrade, ['RILIS', 'KW2', 'AFKIR'], true)) {
                throw new Exception("Grade tujuan '{$newGrade}' tidak valid. Pilih RILIS, KW2, atau AFKIR.");
            }

            if ($newGrade === $oldGrade) {
                throw new Exception("Grade baru sama dengan grade saat ini ({$oldGrade}).");
            }

            $alasanClean = trim($alasan);
            if ($alasanClean === '') {
                throw new Exception('Alasan koreksi grade wajib diisi.');
            }

            $stockMoved = false;
            $qtyMoved = 0.0;

            if ($detail->verif_status === 'VERIFIED') {
                $qtyMove = (float) ($detail->qty_terima_gudang > 0
                    ? $detail->qty_terima_gudang
                    : ($detail->qty_hasil > 0 ? $detail->qty_hasil : $detail->qty_kg));

                if ($qtyMove > 0) {
                    $gudangId = (int) $produksi->gudang_id;
                    $barangId = (int) $detail->barang_id;
                    $batchNo = (string) $detail->batch_no;

                    $oldBatch = DatStokBatch::where('gudang_id', $gudangId)
                        ->where('barang_id', $barangId)
                        ->where('batch_no', $batchNo)
                        ->where('grade_cd', $oldGrade)
                        ->where('deleted_st', false)
                        ->lockForUpdate()
                        ->first();

                    if (!$oldBatch) {
                        throw new Exception("Stok batch '{$batchNo}' dengan grade {$oldGrade} tidak ditemukan di gudang (kemungkinan sudah habis/dihapus).");
                    }

                    if ((float) $oldBatch->sisa_qty + 0.0001 < $qtyMove) {
                        $sisaFmt = number_format((float) $oldBatch->sisa_qty, 2, ',', '.');
                        $qtyFmt = number_format($qtyMove, 2, ',', '.');
                        throw new Exception("Koreksi grade dibatalkan: sisa stok batch '{$batchNo}' (Grade {$oldGrade}) saat ini hanya {$sisaFmt} kg, lebih kecil dari qty terima {$qtyFmt} kg karena sebagian sudah terpakai di transaksi lain.");
                    }

                    $expiredDate = $oldBatch->expired_tgl
                        ? Carbon::parse($oldBatch->expired_tgl)->toDateString()
                        : null;
                    $hppSatuan = (float) ($oldBatch->hpp_satuan > 0 ? $oldBatch->hpp_satuan : $detail->hpp_satuan);
                    $ket = "Koreksi Grade {$oldGrade} -> {$newGrade} ({$produksi->produksi_no}): {$alasanClean}";

                    $this->stokService->deductStock(
                        $gudangId,
                        $barangId,
                        $batchNo,
                        $qtyMove,
                        $produksi->produksi_no,
                        $ket,
                        $oldGrade,
                        false
                    );

                    $this->stokService->addStock(
                        $gudangId,
                        $barangId,
                        $batchNo,
                        $qtyMove,
                        $expiredDate,
                        $produksi->produksi_no,
                        $ket,
                        $hppSatuan,
                        $newGrade
                    );

                    $stockMoved = true;
                    $qtyMoved = $qtyMove;
                }
            }

            $oldLabel = $oldGrade === 'KW2' ? 'KW 2' : $oldGrade;
            $newLabel = $newGrade === 'KW2' ? 'KW 2' : $newGrade;

            $detail->grade_cd = $newGrade;
            $detail->updated_by = Auth::id() ?? 1;
            $detail->save();

            \App\Models\Produksi\DatProduksiGradeLog::create([
                'produksi_id' => $produksi->produksi_id,
                'output_id'   => $detail->output_id,
                'barang_id'   => $detail->barang_id,
                'batch_no'    => $detail->batch_no,
                'grade_lama'  => $oldGrade,
                'grade_baru'  => $newGrade,
                'qty_moved'   => $qtyMoved,
                'stock_moved' => $stockMoved,
                'alasan'      => $alasanClean,
                'created_by'  => Auth::id() ?? 1,
                'actor_name'  => $actorName,
                'created_at'  => now(),
            ]);

            return [
                'barang_nm'   => $detail->barang?->barang_nm ?? $detail->kategori_output,
                'batch_no'    => $detail->batch_no,
                'old_grade'   => $oldLabel,
                'new_grade'   => $newLabel,
                'stock_moved' => $stockMoved,
                'qty_moved'   => $qtyMoved,
            ];
        });
    }

    /**
     * Verifikasi sekaligus semua item output WIP yang masih PENDING/REVISI pada 1 dokumen produksi.
     */
    public function verifikasiSemua(int $produksiId, string $verifierName, ?string $catatan = null, bool $terbitkanBatch = true, ?string $batchTgl = null, ?string $expDate = null, array $items = []): DatProduksiHdr
    {
        return DB::transaction(function () use ($produksiId, $verifierName, $catatan, $terbitkanBatch, $batchTgl, $expDate, $items) {
            $produksi = DatProduksiHdr::where('produksi_id', $produksiId)
                ->where('deleted_st', false)
                ->firstOrFail();

            $pendingItems = DatProduksiDtl::where('produksi_id', $produksi->produksi_id)
                ->where('deleted_st', false)
                ->where('verif_status', '!=', 'VERIFIED')
                ->get();

            if ($pendingItems->isEmpty()) {
                throw new Exception('Seluruh item pada dokumen produksi ini sudah diverifikasi.');
            }

            $tgl = Carbon::parse($batchTgl ?: $produksi->produksi_tgl)->toDateString();
            $liniUpper = strtoupper((string) ($produksi->lini_produksi ?? ''));
            $isIfm = str_contains($liniUpper, 'IFM') || str_contains($liniUpper, 'IFL');
            $expiredDate = !empty($expDate)
                ? Carbon::parse($expDate)->toDateString()
                : (!empty($produksi->exp_date)
                    ? Carbon::parse($produksi->exp_date)->toDateString()
                    : ($isIfm
                        ? Carbon::parse($tgl)->addMonths(6)->toDateString()
                        : Carbon::parse($tgl)->addYear()->subDay()->toDateString()));

            if ($terbitkanBatch && !empty($expDate)) {
                $produksi->exp_date = $expiredDate;
            }

            foreach ($pendingItems as $detail) {
                $qtySetor = $detail->qty_hasil > 0 ? (float) $detail->qty_hasil : (float) $detail->qty_kg;
                $rawTerima = $items[$detail->output_id]['qty_terima'] ?? null;
                $qtyTerima = ($rawTerima !== null && $rawTerima !== '') ? (float) $rawTerima : $qtySetor;
                $selisih = $qtyTerima - $qtySetor;

                $origGrade = strtoupper(trim((string) ($detail->grade_cd ?: 'RILIS')));
                if ($origGrade === 'KW1') $origGrade = 'RILIS';
                $rawGrade = strtoupper(trim((string) ($items[$detail->output_id]['grade_cd'] ?? $origGrade)));
                if ($rawGrade === 'KW1') $rawGrade = 'RILIS';
                $newGrade = in_array($rawGrade, ['RILIS', 'KW2', 'AFKIR'], true) ? $rawGrade : $origGrade;
                $itemCatatan = $catatan;
                if ($newGrade !== $origGrade) {
                    if (empty($catatan)) {
                        throw new Exception("Catatan verifikasi wajib diisi karena terdapat penyesuaian Grade ({$origGrade} -> {$newGrade}).");
                    }
                    $prefix = "[Koreksi Grade: {$origGrade} -> {$newGrade}]";
                    $itemCatatan = str_contains($catatan, $prefix) ? $catatan : "{$prefix} {$catatan}";
                    $detail->grade_cd = $newGrade;
                }

                $detail->verif_status = 'VERIFIED';
                $detail->qty_terima_gudang = $qtyTerima;
                $detail->selisih_qty = $selisih;
                $detail->verif_by = $verifierName;
                $detail->verif_at = now();
                $detail->verif_catatan = $itemCatatan;
                $detail->batch_no = $terbitkanBatch
                    ? $this->resolveBatchOnVerification($produksi, $detail, $qtyTerima, $batchTgl)
                    : (!empty($detail->batch_no) ? $detail->batch_no : 'BELUM TERBIT');
                $detail->save();

                if ($qtyTerima > 0) {
                    $this->stokService->addStock(
                        (int) $produksi->gudang_id,
                        (int) $detail->barang_id,
                        $detail->batch_no,
                        $qtyTerima,
                        $expiredDate,
                        $produksi->produksi_no,
                        "Verifikasi Gudang WIP {$produksi->produksi_no} ({$detail->kategori_output})",
                        (float) $detail->hpp_satuan,
                        $detail->grade_cd
                    );
                }
            }

            return $this->syncHeaderVerificationStatus($produksi, $verifierName);
        });
    }

    /**
     * Terbitkan nomor batch otomatis saat Gudang memverifikasi item WIP jika batch masih BELUM TERBIT / PENDING.
     */
    protected function resolveBatchOnVerification(DatProduksiHdr $produksi, DatProduksiDtl $detail, float $qtyTerima, ?string $batchTgl = null): string
    {
        $currentBatch = trim((string) ($detail->batch_no ?? ''));
        if ($currentBatch !== '' && !in_array(strtoupper($currentBatch), ['BELUM TERBIT', 'PENDING', '-'])) {
            return $currentBatch;
        }

        $detail->loadMissing('barang');
        $bCd = strtoupper($detail->barang?->barang_cd ?? '');
        $bNm = strtoupper($detail->barang?->barang_nm ?? '');
        $satuanCd = strtoupper($detail->satuan_cd ?? '');
        $isKartonUnit = in_array($satuanCd, ['BOX', 'KARTON', 'CTN', 'DOS', 'DUS']);
        $isIfmKarton = (str_contains($bCd, 'FCC') || str_contains($bCd, 'IFM') || str_contains($bNm, 'IFM')) && $isKartonUnit && $qtyTerima > 0;

        $tgl = Carbon::parse($batchTgl ?: $produksi->produksi_tgl)->toDateString();

        if ($isIfmKarton) {
            $shift = strtoupper($produksi->shift_cd ?: 'A');
            $nextSeq = $this->getNextKartonAwal($tgl, $shift);
            $noAwal = (int) ($nextSeq['next_no_awal'] ?? 1);
            $qtyKarton = max(1, (int) round($qtyTerima));
            $noAkhir = $noAwal + $qtyKarton - 1;

            $produksi->no_karton_awal = $noAwal;
            $produksi->no_karton_akhir = $noAkhir;
            $produksi->qty_karton = $qtyKarton;
            $produksi->save();

            $padAwal = str_pad((string) $noAwal, 4, '0', STR_PAD_LEFT);
            $padAkhir = str_pad((string) $noAkhir, 4, '0', STR_PAD_LEFT);
            return "{$shift}{$padAwal} - {$shift}{$padAkhir}";
        }

        return Carbon::parse($tgl)->format('d m Y');
    }

    /**
     * Sinkronisasi status_cd pada DatProduksiHdr berdasarkan status verifikasi per item detail.
     */
    protected function syncHeaderVerificationStatus(DatProduksiHdr $produksi, string $verifierName): DatProduksiHdr
    {
        $details = DatProduksiDtl::where('produksi_id', $produksi->produksi_id)
            ->where('deleted_st', false)
            ->get();

        $totalCount = $details->count();
        $verifiedItems = $details->where('verif_status', 'VERIFIED');
        $verifiedCount = $verifiedItems->count();

        if ($totalCount > 0 && $verifiedCount === $totalCount) {
            $produksi->status_cd = 'POSTED';

            // Sinkronkan total_wip_qty ke angka penerimaan aktual gudang agar HPP mengacu pada stok riil masuk gudang
            $totalTerimaKg = (float) $details->sum(function ($d) {
                $qtySetor = $d->qty_hasil > 0 ? (float) $d->qty_hasil : (float) $d->qty_kg;
                $qtyTerima = $d->qty_terima_gudang !== null ? (float) $d->qty_terima_gudang : $qtySetor;
                $ratio = ($qtySetor > 0 && (float) $d->qty_kg > 0) ? ((float) $d->qty_kg / $qtySetor) : 1;
                return round($qtyTerima * $ratio, 2);
            });
            $produksi->total_wip_qty = round($totalTerimaKg, 2);
        } elseif ($verifiedCount > 0) {
            $produksi->status_cd = 'PARTIAL_VERIF';
        } else {
            $produksi->status_cd = 'PENDING_VERIF';
        }

        if ($verifiedCount > 0 && (empty($produksi->batch_wip_no) || in_array(strtoupper(trim($produksi->batch_wip_no)), ['BELUM TERBIT', 'PENDING', '-']))) {
            $mainVerified = $verifiedItems->first(fn($d) => ($d->grade_cd ?? '') !== 'AFKIR') ?? $verifiedItems->first();
            if ($mainVerified && !empty($mainVerified->batch_no) && !in_array(strtoupper($mainVerified->batch_no), ['BELUM TERBIT', 'PENDING'])) {
                $produksi->batch_wip_no = $mainVerified->batch_no;
            }
        }

        $produksi->updated_by = $verifierName;
        $produksi->save();

        if ($produksi->status_cd === 'POSTED' && !empty($produksi->pakai_id)) {
            $pakaiHdr = DatPakaiHdr::find($produksi->pakai_id);
            if ($pakaiHdr && $pakaiHdr->status_st === 'DRAFT') {
                $pakaiHdr->update([
                    'status_st'   => 'POSTED',
                    'produksi_id' => $pakaiHdr->produksi_id ?: $produksi->produksi_id,
                    'posted_at'   => now(),
                    'posted_by'   => $verifierName,
                    'updated_by'  => $verifierName,
                ]);
            }
        }

        return $produksi->fresh(['outputs.barang', 'gudang', 'pemakaianBahan']);
    }


    /**
     * Mengambil daftar rincian hasil barang produksi (Point 9 - Hasil Barang Produksi)
     * Dilengkapi paginasi, filter lengkap (Gudang, Nama Barang, Kode Barang, Kode Batch, Jenis), dan sisa stok riil on-hand.
     */
    /**
     * Mengambil daftar Dokumen Produksi Header (1 Baris per Dokumen SPK Produksi)
     * lengkap dengan eager-loading rincian hasil output fisik (WIP/FG),
     * kalkulasi akumulasi berat, dan status sisa stok batch.
     */
    public function getDokumenProduksiList(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = DatProduksiHdr::with([
            'gudang',
            'details.barang.satuan',
            'details.barang.jenisBarang',
            'jurnal'
        ])->where('deleted_st', false);

        if (!empty($filters['gudang_id'])) {
            $query->where('gudang_id', $filters['gudang_id']);
        }

        if (!empty($filters['search'])) {
            $search = '%' . trim((string) $filters['search']) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('produksi_no', 'ilike', $search)
                  ->orWhere('batch_wip_no', 'ilike', $search)
                  ->orWhere('lini_produksi', 'ilike', $search)
                  ->orWhere('po_ifl_no', 'ilike', $search)
                  ->orWhereHas('gudang', function ($g) use ($search) {
                      $g->where('gudang_nm', 'ilike', $search)
                        ->orWhere('gudang_cd', 'ilike', $search);
                  })
                  ->orWhereHas('details.barang', function ($b) use ($search) {
                      $b->where('barang_cd', 'ilike', $search)
                        ->orWhere('barang_nm', 'ilike', $search);
                  })
                  ->orWhereHas('details', function ($d) use ($search) {
                      $d->where('batch_no', 'ilike', $search);
                  });
            });
        }

        if (!empty($filters['barang_cd'])) {
            $query->whereHas('details.barang', function ($b) use ($filters) {
                $b->where('barang_cd', 'like', '%' . $filters['barang_cd'] . '%');
            });
        }

        if (!empty($filters['barang_nm'])) {
            $query->whereHas('details.barang', function ($b) use ($filters) {
                $b->where('barang_nm', 'like', '%' . $filters['barang_nm'] . '%');
            });
        }

        if (!empty($filters['batch_no'])) {
            $batchSearch = '%' . $filters['batch_no'] . '%';
            $query->where(function ($q) use ($batchSearch) {
                $q->where('batch_wip_no', 'like', $batchSearch)
                  ->orWhereHas('details', function ($d) use ($batchSearch) {
                      $d->where('batch_no', 'like', $batchSearch);
                  });
            });
        }

        if (!empty($filters['jenis_cd'])) {
            $targetJenis = strtoupper($filters['jenis_cd']);
            $query->whereHas('details', function ($q) use ($targetJenis) {
                if ($targetJenis === 'FG') {
                    $q->where('jenis_cd', 'FG')
                      ->orWhereHas('barang.jenisBarang', fn($j) => $j->where('jenis_barang_cd', 'FG'));
                } elseif ($targetJenis === 'WIP') {
                    $q->where('jenis_cd', 'WIP')
                      ->orWhereNull('jenis_cd')
                      ->orWhereHas('barang.jenisBarang', fn($j) => $j->where('jenis_barang_cd', 'WIP'));
                }
            });
        }

        if (!empty($filters['tgl_dari'])) {
            $query->whereDate('produksi_tgl', '>=', $filters['tgl_dari']);
        }

        if (!empty($filters['tgl_sampai'])) {
            $query->whereDate('produksi_tgl', '<=', $filters['tgl_sampai']);
        }

        if (!empty($filters['status'])) {
            $statusFilter = strtoupper((string) $filters['status']);
            if ($statusFilter === 'BELUM_VERIF') {
                $query->whereIn('status_cd', ['PENDING_VERIF', 'PARTIAL_VERIF']);
            } elseif (in_array($statusFilter, ['PENDING_VERIF', 'PARTIAL_VERIF', 'POSTED'])) {
                $query->where('status_cd', $statusFilter);
            }
        }

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            \App\Models\MasterData\MstGudang::applyProduksiEntityScope($query, (string) $filters['pabrik']);
        }

        if (isset($filters['allowed_lini_ids']) && is_array($filters['allowed_lini_ids'])) {
            $allowedIds = $filters['allowed_lini_ids'];
            if (empty($allowedIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $allowedLinis = \App\Models\MasterData\MstLiniProduksi::whereIn('lini_id', $allowedIds)->get(['lini_id', 'lini_cd', 'lini_nm']);
                $allowedNames = [];
                foreach ($allowedLinis as $al) {
                    $cd = strtoupper(trim((string) $al->lini_cd));
                    $nm = strtoupper(trim((string) $al->lini_nm));
                    if ($cd !== '') $allowedNames[] = $cd;
                    if ($nm !== '') $allowedNames[] = $nm;
                }
                $allowedNames = array_values(array_unique($allowedNames));
                $query->where(function ($q) use ($allowedIds, $allowedNames) {
                    $q->whereIn('lini_id', $allowedIds);
                    if (!empty($allowedNames)) {
                        $q->orWhereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lini_produksi, '')))"), $allowedNames);
                    }
                });
            }
        }

        if (!empty($filters['lini']) && strtoupper((string) $filters['lini']) !== 'ALL') {
            $liniCode = strtoupper(trim((string) $filters['lini']));
            $matchedOpt = collect(\App\Models\MasterData\MstLiniProduksi::getWipFilterOptions())->firstWhere('code', $liniCode);
            $query->where(function ($q) use ($liniCode, $matchedOpt) {
                if ($matchedOpt) {
                    $q->where('lini_id', $matchedOpt['lini_id'])
                      ->orWhere('lini_produksi', 'ilike', '%' . $matchedOpt['code'] . '%')
                      ->orWhere('lini_produksi', 'ilike', '%' . $matchedOpt['name'] . '%');
                    if ($matchedOpt['tipe_batch'] === 'IFM') {
                        $q->orWhere('lini_produksi', 'ilike', '%IFL%')
                          ->orWhere('lini_produksi', 'ilike', '%INDOFOOD%');
                    }
                } else {
                    $q->where('lini_produksi', 'ilike', '%' . $liniCode . '%');
                }
            });
        }

        // Urutkan transaksi produksi dari yang terbaru
        $paginator = $query->orderByDesc('produksi_tgl')
            ->orderByDesc('produksi_id')
            ->paginate($perPage)
            ->withQueryString();

        // Attach live sisa stok on-hand ke seluruh rincian output dokumen
        $allDetails = $paginator->getCollection()->pluck('details')->flatten();
        $this->attachSisaStok($allDetails);

        return $paginator;
    }

    public function getHasilProduksiList(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = DatProduksiDtl::with(['produksi.gudang', 'barang.satuan', 'barang.jenisBarang'])
            ->where('deleted_st', false);

        if (!empty($filters['gudang_id'])) {
            $query->whereHas('produksi', function ($q) use ($filters) {
                $q->where('gudang_id', $filters['gudang_id']);
            });
        }

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            $query->whereHas('produksi', function ($q) use ($filters) {
                \App\Models\MasterData\MstGudang::applyProduksiEntityScope($q, (string) $filters['pabrik']);
            });
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'like', $search)
                  ->orWhereHas('barang', function ($b) use ($search) {
                      $b->where('barang_cd', 'like', $search)
                        ->orWhere('barang_nm', 'like', $search);
                  })
                  ->orWhereHas('produksi', function ($p) use ($search) {
                      $p->where('produksi_no', 'like', $search);
                  });
            });
        }

        // Filter Spesifik Sesuai Blueprint 9.B:
        if (!empty($filters['barang_cd'])) {
            $query->whereHas('barang', function ($b) use ($filters) {
                $b->where('barang_cd', 'like', '%' . $filters['barang_cd'] . '%');
            });
        }

        if (!empty($filters['barang_nm'])) {
            $query->whereHas('barang', function ($b) use ($filters) {
                $b->where('barang_nm', 'like', '%' . $filters['barang_nm'] . '%');
            });
        }

        if (!empty($filters['batch_no'])) {
            $query->where('batch_no', 'like', '%' . $filters['batch_no'] . '%');
        }

        if (!empty($filters['jenis_cd'])) {
            $targetJenis = strtoupper($filters['jenis_cd']);
            if ($targetJenis === 'FG') {
                $query->where(function ($q) {
                    $q->where('jenis_cd', 'FG')
                      ->orWhereHas('barang.jenisBarang', fn($j) => $j->where('jenis_barang_cd', 'FG'));
                });
            } elseif ($targetJenis === 'WIP') {
                $query->where(function ($q) {
                    $q->where('jenis_cd', 'WIP')
                      ->orWhereNull('jenis_cd')
                      ->orWhereHas('barang.jenisBarang', fn($j) => $j->where('jenis_barang_cd', 'WIP'));
                });
            }
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori_output', $filters['kategori']);
        }

        if (!empty($filters['grade_cd'])) {
            $targetGrade = strtoupper($filters['grade_cd']);
            if ($targetGrade === 'KW2') {
                $query->where(function ($q) {
                    $q->where('grade_cd', 'KW2')
                      ->orWhereHas('barang', fn($b) => $b->where('grade_cd', 'KW2'))
                      ->orWhere('kategori_output', 'KW2')
                      ->orWhereHas('produksi', fn($p) => $p->where('lini_produksi', 'ILIKE', '%SORTIR%')->orWhere('lini_produksi', 'ILIKE', '%REWORK%'));
                });
            } elseif (in_array($targetGrade, ['KW1', 'RILIS'], true)) {
                $query->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereIn('grade_cd', ['RILIS', 'KW1'])
                            ->orWhere(function ($sub2) {
                                $sub2->whereNull('grade_cd')
                                     ->whereHas('barang', fn($b) => $b->whereIn('grade_cd', ['RILIS', 'KW1'])->orWhereNull('grade_cd'));
                            });
                    })
                    ->where(function ($sub3) {
                        $sub3->whereNull('grade_cd')->orWhere('grade_cd', '!=', 'KW2');
                    })
                    ->where(function ($sub4) {
                        $sub4->whereNull('kategori_output')->orWhere('kategori_output', '!=', 'KW2');
                    })
                    ->whereDoesntHave('barang', fn($b) => $b->where('grade_cd', 'KW2'))
                    ->whereDoesntHave('produksi', fn($p) => $p->where('lini_produksi', 'ILIKE', '%SORTIR%')->orWhere('lini_produksi', 'ILIKE', '%REWORK%'));
                });
            }
        }

        if (!empty($filters['tgl_dari'])) {
            $query->whereHas('produksi', function ($p) use ($filters) {
                $p->whereDate('produksi_tgl', '>=', $filters['tgl_dari']);
            });
        }

        if (!empty($filters['tgl_sampai'])) {
            $query->whereHas('produksi', function ($p) use ($filters) {
                $p->whereDate('produksi_tgl', '<=', $filters['tgl_sampai']);
            });
        }


        // Urutkan dari produksi terbaru
        $paginator = $query->orderByDesc('output_id')->paginate($perPage)->withQueryString();

        // Attach live sisa stok on hand dari DatStokBatch
        $this->attachSisaStok($paginator->items());

        return $paginator;
    }

    /**
     * Mengambil data transaksi produksi header untuk Formulir HACCP MFI-04 (FORM DATA HASIL PRODUKSI).
     */
    public function getHaccpExportData(array $filters = []): Collection
    {
        $query = DatProduksiHdr::with(['gudang', 'outputs.barang'])
            ->where('deleted_st', false);

        if (!empty($filters['gudang_id'])) {
            $query->where('gudang_id', $filters['gudang_id']);
        }

        if (!empty($filters['tgl_dari'])) {
            $query->whereDate('produksi_tgl', '>=', $filters['tgl_dari']);
        }

        if (!empty($filters['tgl_sampai'])) {
            $query->whereDate('produksi_tgl', '<=', $filters['tgl_sampai']);
        }

        if (!empty($filters['status'])) {
            $statusFilter = strtoupper((string) $filters['status']);
            if ($statusFilter === 'BELUM_VERIF') {
                $query->whereIn('status_cd', ['PENDING_VERIF', 'PARTIAL_VERIF']);
            } elseif (in_array($statusFilter, ['PENDING_VERIF', 'PARTIAL_VERIF', 'POSTED'])) {
                $query->where('status_cd', $statusFilter);
            }
        }

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            \App\Models\MasterData\MstGudang::applyProduksiEntityScope($query, (string) $filters['pabrik']);
        }

        if (isset($filters['allowed_lini_ids']) && is_array($filters['allowed_lini_ids'])) {
            $allowedIds = $filters['allowed_lini_ids'];
            if (empty($allowedIds)) {
                $query->whereRaw('1 = 0');
            } else {
                $allowedLinis = \App\Models\MasterData\MstLiniProduksi::whereIn('lini_id', $allowedIds)->get(['lini_id', 'lini_cd', 'lini_nm']);
                $allowedNames = [];
                foreach ($allowedLinis as $al) {
                    $cd = strtoupper(trim((string) $al->lini_cd));
                    $nm = strtoupper(trim((string) $al->lini_nm));
                    if ($cd !== '') $allowedNames[] = $cd;
                    if ($nm !== '') $allowedNames[] = $nm;
                }
                $allowedNames = array_values(array_unique($allowedNames));
                $query->where(function ($q) use ($allowedIds, $allowedNames) {
                    $q->whereIn('lini_id', $allowedIds);
                    if (!empty($allowedNames)) {
                        $q->orWhereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lini_produksi, '')))"), $allowedNames);
                    }
                });
            }
        }

        if (!empty($filters['lini']) && strtoupper((string) $filters['lini']) !== 'ALL') {
            $liniCode = strtoupper(trim((string) $filters['lini']));
            $matchedOpt = collect(\App\Models\MasterData\MstLiniProduksi::getWipFilterOptions())->firstWhere('code', $liniCode);
            $query->where(function ($q) use ($liniCode, $matchedOpt) {
                if ($matchedOpt) {
                    $q->where('lini_id', $matchedOpt['lini_id'])
                      ->orWhere('lini_produksi', 'ilike', '%' . $matchedOpt['code'] . '%')
                      ->orWhere('lini_produksi', 'ilike', '%' . $matchedOpt['name'] . '%');
                    if ($matchedOpt['tipe_batch'] === 'IFM') {
                        $q->orWhere('lini_produksi', 'ilike', '%IFL%')
                          ->orWhere('lini_produksi', 'ilike', '%INDOFOOD%');
                    }
                } else {
                    $q->where('lini_produksi', 'ilike', '%' . $liniCode . '%');
                }
            });
        }

        if (!empty($filters['batch_no'])) {
            $batchSearch = '%' . $filters['batch_no'] . '%';
            $query->where(function ($q) use ($batchSearch) {
                $q->where('batch_wip_no', 'like', $batchSearch)
                  ->orWhereHas('outputs', function ($o) use ($batchSearch) {
                      $o->where('batch_no', 'like', $batchSearch);
                  });
            });
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('produksi_no', 'like', $search)
                  ->orWhere('batch_wip_no', 'like', $search)
                  ->orWhere('po_ifl_no', 'like', $search)
                  ->orWhere('lini_produksi', 'like', $search);
            });
        }

        return $query->orderBy('produksi_tgl', 'asc')
            ->orderBy('shift_cd', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get();
    }

    /**
     * Mengambil seluruh hasil produksi untuk keperluan Export Excel
     */
    public function getAllHasilProduksi(array $filters = []): Collection
    {
        $query = DatProduksiDtl::with(['produksi.gudang', 'barang.satuan', 'barang.jenisBarang'])
            ->where('deleted_st', false);

        if (!empty($filters['gudang_id'])) {
            $query->whereHas('produksi', function ($q) use ($filters) {
                $q->where('gudang_id', $filters['gudang_id']);
            });
        }

        if (!empty($filters['pabrik']) && strtoupper((string) $filters['pabrik']) !== 'ALL') {
            $query->whereHas('produksi', function ($q) use ($filters) {
                \App\Models\MasterData\MstGudang::applyProduksiEntityScope($q, (string) $filters['pabrik']);
            });
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('batch_no', 'like', $search)
                  ->orWhereHas('barang', function ($b) use ($search) {
                      $b->where('barang_cd', 'like', $search)
                        ->orWhere('barang_nm', 'like', $search);
                  })
                  ->orWhereHas('produksi', function ($p) use ($search) {
                      $p->where('produksi_no', 'like', $search);
                  });
            });
        }

        if (!empty($filters['barang_cd'])) {
            $query->whereHas('barang', function ($b) use ($filters) {
                $b->where('barang_cd', 'like', '%' . $filters['barang_cd'] . '%');
            });
        }

        if (!empty($filters['barang_nm'])) {
            $query->whereHas('barang', function ($b) use ($filters) {
                $b->where('barang_nm', 'like', '%' . $filters['barang_nm'] . '%');
            });
        }

        if (!empty($filters['batch_no'])) {
            $query->where('batch_no', 'like', '%' . $filters['batch_no'] . '%');
        }

        if (!empty($filters['jenis_cd'])) {
            $targetJenis = strtoupper($filters['jenis_cd']);
            if ($targetJenis === 'FG') {
                $query->where(function ($q) {
                    $q->where('jenis_cd', 'FG')
                      ->orWhereHas('barang.jenisBarang', fn($j) => $j->where('jenis_barang_cd', 'FG'));
                });
            } elseif ($targetJenis === 'WIP') {
                $query->where(function ($q) {
                    $q->where('jenis_cd', 'WIP')
                      ->orWhereNull('jenis_cd')
                      ->orWhereHas('barang.jenisBarang', fn($j) => $j->where('jenis_barang_cd', 'WIP'));
                });
            }
        }

        if (!empty($filters['batch_no'])) {
            $query->where('batch_no', 'like', '%' . $filters['batch_no'] . '%');
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori_output', $filters['kategori']);
        }

        if (!empty($filters['grade_cd'])) {
            $targetGrade = strtoupper($filters['grade_cd']);
            if ($targetGrade === 'KW2') {
                $query->where(function ($q) {
                    $q->where('grade_cd', 'KW2')
                      ->orWhereHas('barang', fn($b) => $b->where('grade_cd', 'KW2'))
                      ->orWhere('kategori_output', 'KW2')
                      ->orWhereHas('produksi', fn($p) => $p->where('lini_produksi', 'ILIKE', '%SORTIR%')->orWhere('lini_produksi', 'ILIKE', '%REWORK%'));
                });
            } elseif (in_array($targetGrade, ['KW1', 'RILIS'], true)) {
                $query->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereIn('grade_cd', ['RILIS', 'KW1'])
                            ->orWhere(function ($sub2) {
                                $sub2->whereNull('grade_cd')
                                     ->whereHas('barang', fn($b) => $b->whereIn('grade_cd', ['RILIS', 'KW1'])->orWhereNull('grade_cd'));
                            });
                    })
                    ->where(function ($sub3) {
                        $sub3->whereNull('grade_cd')->orWhere('grade_cd', '!=', 'KW2');
                    })
                    ->where(function ($sub4) {
                        $sub4->whereNull('kategori_output')->orWhere('kategori_output', '!=', 'KW2');
                    })
                    ->whereDoesntHave('barang', fn($b) => $b->where('grade_cd', 'KW2'))
                    ->whereDoesntHave('produksi', fn($p) => $p->where('lini_produksi', 'ILIKE', '%SORTIR%')->orWhere('lini_produksi', 'ILIKE', '%REWORK%'));
                });
            }
        }

        if (!empty($filters['tgl_dari'])) {
            $query->whereHas('produksi', function ($p) use ($filters) {
                $p->whereDate('produksi_tgl', '>=', $filters['tgl_dari']);
            });
        }

        if (!empty($filters['tgl_sampai'])) {
            $query->whereHas('produksi', function ($p) use ($filters) {
                $p->whereDate('produksi_tgl', '<=', $filters['tgl_sampai']);
            });
        }

        $items = $query->orderByDesc('output_id')->get();
        $this->attachSisaStok($items);

        return $items;
    }

    /**
     * Helper privat untuk melampirkan sisa stok on-hand ke item output
     */
    protected function attachSisaStok($items): void
    {
        foreach ($items as $item) {
            $gudangId = $item->produksi?->gudang_id;
            $barangId = $item->barang_id;
            $batchNo  = $item->batch_no;

            if ($gudangId && $barangId && $batchNo) {
                $stokBatch = DatStokBatch::where('gudang_id', $gudangId)
                    ->where('barang_id', $barangId)
                    ->where('batch_no', $batchNo)
                    ->where('deleted_st', false)
                    ->first();

                $item->sisa_stok = $stokBatch ? (float) $stokBatch->sisa_qty : (float) $item->qty_kg;
            } else {
                $item->sisa_stok = (float) $item->qty_kg;
            }
        }
    }

    /**
     * Penyesuaian Biaya Utilitas Bulanan (Listrik, Air & Gas CNG).
     * Memperbarui seluruh transaksi produksi pada bulan & tahun tertentu,
     * lalu menghitung ulang total biaya produksi & HPP/kg secara presisi.
     */
    public function adjustMonthlyUtilities(int $year, int $month, array $payload, string $userId): array
    {
        return DB::transaction(function () use ($year, $month, $payload, $userId) {
            $records = DatProduksiHdr::with('gudang')
                ->whereYear('produksi_tgl', $year)
                ->whereMonth('produksi_tgl', $month)
                ->where('deleted_st', false)
                ->orderBy('produksi_tgl', 'asc')
                ->orderBy('shift_cd', 'asc')
                ->get();

            if ($records->isEmpty()) {
                throw new Exception("Tidak ada catatan produksi pada periode bulan " . $month . " tahun " . $year . " untuk disesuaikan.");
            }

            $count = $records->count();
            $syncedJournalPairs = [];
            $authUser = Auth::user();
            $logUserId = $authUser?->id;
            $logRoleCd = $authUser?->role_cd ?? 'SUPERADMIN';
            $adjTgl = now()->format('Y-m-d');
            $loggedCount = 0;

            $adjustListrik = !empty($payload['adjust_listrik']);
            $adjustCng = !empty($payload['adjust_cng']);

            $alasanClean = trim((string) ($payload['alasan_txt'] ?? ''));
            if ($alasanClean === '') {
                $periodeStr = str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '/' . $year;
                if ($adjustCng && $adjustListrik) {
                    $alasanClean = "Penyesuaian biaya utilitas bulanan (Listrik, Air & Gas CNG) periode {$periodeStr}";
                } elseif ($adjustCng) {
                    $alasanClean = "Penyesuaian & rekonsiliasi tagihan Gas CNG bulanan periode {$periodeStr}";
                } elseif ($adjustListrik) {
                    $alasanClean = "Penyesuaian & alokasi biaya Listrik & Air bulanan periode {$periodeStr}";
                } else {
                    $alasanClean = "Penyesuaian biaya utilitas bulanan periode {$periodeStr}";
                }
            }

            $totalListrik = (float) ($payload['total_listrik_air'] ?? 0);
            $modeListrik = $payload['mode_alokasi_listrik'] ?? 'tarif_per_kg';
            $listrikTarifPerKg = (float) ($payload['listrik_tarif_per_kg'] ?? 223.80);

            $modeCng = $payload['mode_cng'] ?? 'update_tarif';
            $cngTarifBaru = (float) ($payload['cng_tarif_baru'] ?? 0);
            $totalCngTagihan = (float) ($payload['total_cng_tagihan'] ?? 0);

            $totalWipBulanIni = (float) $records->sum('total_wip_qty');
            $totalMmbtuBulanIni = (float) $records->sum('cng_mmbtu');

            // Hitung tarif rata-rata riil CNG jika mode total tagihan
            $effectiveCngTarif = 0;
            if ($adjustCng && $modeCng === 'total_tagihan') {
                if ($totalMmbtuBulanIni > 0) {
                    $effectiveCngTarif = round($totalCngTagihan / $totalMmbtuBulanIni, 2);
                } else {
                    $effectiveCngTarif = 0;
                }
            }

            foreach ($records as $record) {
                $oldListrikAirTelp = (float) $record->listrik_air_telp_nilai;
                $oldCngTarifUsd    = (float) $record->cng_tarif_usd;
                $oldCngKursJisdor  = (float) $record->cng_kurs_jisdor;
                $oldCngTarif       = (float) $record->cng_tarif;
                $oldCngNilai       = (float) $record->cng_nilai;
                $oldTotalOverhead  = (float) $record->total_overhead_nilai;
                $oldTotalBiaya     = (float) $record->total_biaya_produksi;
                $oldHppPerKg       = (float) $record->hpp_per_kg;

                // 1. Alokasi Listrik & Air
                if ($adjustListrik) {
                    if ($modeListrik === 'tarif_per_kg' && $listrikTarifPerKg > 0) {
                        $record->listrik_air_telp_nilai = round($record->total_wip_qty * $listrikTarifPerKg, 2);
                    } elseif ($modeListrik === 'total_tagihan' || $modeListrik === 'proporsional_wip') {
                        $record->listrik_air_telp_nilai = $totalWipBulanIni > 0
                            ? round($totalListrik * ($record->total_wip_qty / $totalWipBulanIni), 2)
                            : round($totalListrik / $count, 2);
                    } elseif ($modeListrik === 'bagi_rata') {
                        $record->listrik_air_telp_nilai = round($totalListrik / $count, 2);
                    }
                }

                // 2. Alokasi Gas CNG
                if ($adjustCng) {
                    if (!empty($payload['cng_tarif_usd'])) {
                        $record->cng_tarif_usd = (float) $payload['cng_tarif_usd'];
                    }
                    if (!empty($payload['cng_kurs_jisdor'])) {
                        $record->cng_kurs_jisdor = (float) $payload['cng_kurs_jisdor'];
                    }

                    if ($modeCng === 'total_tagihan') {
                        if ($totalMmbtuBulanIni > 0) {
                            $record->cng_tarif = $effectiveCngTarif;
                            $record->cng_nilai = round($record->cng_mmbtu * $effectiveCngTarif, 2);
                        } else {
                            $record->cng_nilai = $totalWipBulanIni > 0
                                ? round($totalCngTagihan * ($record->total_wip_qty / $totalWipBulanIni), 2)
                                : round($totalCngTagihan / $count, 2);
                            if ($record->cng_mmbtu > 0) {
                                $record->cng_tarif = round($record->cng_nilai / $record->cng_mmbtu, 2);
                            }
                        }
                    } elseif ($modeCng === 'update_tarif' && $cngTarifBaru > 0) {
                        $record->cng_tarif = $cngTarifBaru;
                        $record->cng_nilai = round($record->cng_mmbtu * $cngTarifBaru, 2);
                    } elseif ($modeCng === 'proporsional_wip') {
                        $record->cng_nilai = $totalWipBulanIni > 0
                            ? round($totalCngTagihan * ($record->total_wip_qty / $totalWipBulanIni), 2)
                            : round($totalCngTagihan / $count, 2);
                        if ($record->cng_mmbtu > 0) {
                            $record->cng_tarif = round($record->cng_nilai / $record->cng_mmbtu, 2);
                        }
                    } elseif ($modeCng === 'bagi_rata') {
                        $record->cng_nilai = round($totalCngTagihan / $count, 2);
                        if ($record->cng_mmbtu > 0) {
                            $record->cng_tarif = round($record->cng_nilai / $record->cng_mmbtu, 2);
                        }
                    }
                }

                // 3. Rekalkulasi Biaya Overhead Pabrik
                $record->total_overhead_nilai = round(
                    (float) $record->fotocopy_nilai +
                    (float) $record->sarung_tangan_plastik_nilai +
                    (float) $record->sarung_tangan_kain_nilai +
                    (float) $record->qc_pengawasan_nilai +
                    (float) $record->listrik_air_telp_nilai +
                    (float) $record->pemeliharaan_mesin_nilai +
                    (float) $record->penyusutan_mesin_nilai +
                    (float) $record->limbah_padat_nilai +
                    (float) $record->limbah_kimia_nilai,
                    2
                );

                // 4. Rekalkulasi Total Biaya Produksi (Bahan + CNG + TK + FOH)
                $record->total_biaya_produksi = round(
                    (float) $record->total_bahan_nilai +
                    (float) $record->cng_nilai +
                    (float) $record->tk_total_nilai +
                    (float) $record->total_overhead_nilai,
                    2
                );

                // 5. Rekalkulasi HPP per Kg
                $effectiveWip = (float) $record->total_wip_qty;
                if ($effectiveWip <= 0) {
                    $detailWip = (float) DatProduksiDtl::where('produksi_id', $record->produksi_id)->where('deleted_st', false)->sum('qty_kg');
                    if ($detailWip > 0) {
                        $effectiveWip = $detailWip;
                        $record->total_wip_qty = $detailWip;
                    }
                }
                $newHppPerKg = $effectiveWip > 0
                    ? round($record->total_biaya_produksi / $effectiveWip, 2)
                    : 0;
                $record->hpp_per_kg = $newHppPerKg;

                $newListrikAirTelp = (float) $record->listrik_air_telp_nilai;
                $newCngTarifUsd    = (float) $record->cng_tarif_usd;
                $newCngKursJisdor  = (float) $record->cng_kurs_jisdor;
                $newCngTarif       = (float) $record->cng_tarif;
                $newCngNilai       = (float) $record->cng_nilai;
                $newTotalOverhead  = (float) $record->total_overhead_nilai;
                $newTotalBiaya     = (float) $record->total_biaya_produksi;
                $selisihBiaya      = round($newTotalBiaya - $oldTotalBiaya, 2);
                $selisihHpp        = round($newHppPerKg - $oldHppPerKg, 2);

                $changedFields = [];
                if (abs($newCngNilai - $oldCngNilai) >= 0.01) {
                    $changedFields['cng_nilai'] = [
                        'label' => 'Biaya Gas Alam (CNG)',
                        'old'   => $oldCngNilai,
                        'new'   => $newCngNilai,
                        'type'  => 'NOMINAL',
                        'group' => 'ENERGI',
                    ];
                }
                if (abs($newCngTarif - $oldCngTarif) >= 0.01) {
                    $changedFields['cng_tarif'] = [
                        'label' => 'Tarif Gas CNG (Rp/MMBTU)',
                        'old'   => $oldCngTarif,
                        'new'   => $newCngTarif,
                        'type'  => 'RATE',
                        'group' => 'ENERGI',
                    ];
                }
                if (abs($newCngKursJisdor - $oldCngKursJisdor) >= 0.01) {
                    $changedFields['cng_kurs_jisdor'] = [
                        'label' => 'Kurs JISDOR BI',
                        'old'   => $oldCngKursJisdor,
                        'new'   => $newCngKursJisdor,
                        'type'  => 'RATE',
                        'group' => 'ENERGI',
                    ];
                }
                if (abs($newCngTarifUsd - $oldCngTarifUsd) >= 0.0001) {
                    $changedFields['cng_tarif_usd'] = [
                        'label' => 'Tarif Kontrak Gas CNG (USD/MMBTU)',
                        'old'   => $oldCngTarifUsd,
                        'new'   => $newCngTarifUsd,
                        'unit'  => 'USD/MMBTU',
                        'type'  => 'RATE',
                        'group' => 'ENERGI',
                    ];
                }
                if (abs($newListrikAirTelp - $oldListrikAirTelp) >= 0.01) {
                    $changedFields['listrik_air_telp_nilai'] = [
                        'label' => 'Listrik PLN, Air & Utilitas',
                        'old'   => $oldListrikAirTelp,
                        'new'   => $newListrikAirTelp,
                        'type'  => 'NOMINAL',
                        'group' => 'OVERHEAD',
                    ];
                }
                if (abs($newTotalOverhead - $oldTotalOverhead) >= 0.01) {
                    $changedFields['total_overhead_nilai'] = [
                        'label' => 'Total Biaya Overhead Pabrik (FOH)',
                        'old'   => $oldTotalOverhead,
                        'new'   => $newTotalOverhead,
                        'type'  => 'NOMINAL',
                        'group' => 'OVERHEAD',
                    ];
                }

                $hasRecordChange = !empty($changedFields) || abs($selisihBiaya) >= 0.01 || abs($selisihHpp) >= 0.01;

                // 6. Sinkronisasi Otomatis ke Detail Output Produksi & Saldo Batch Gudang (pertahankan diferensiasi HPP Utama vs Berko)
                $outputDetails = DatProduksiDtl::with('barang')
                    ->where('produksi_id', $record->produksi_id)
                    ->where('deleted_st', false)
                    ->get();

                $hasDifferentiatedUtilHpp = false;
                if ($outputDetails->count() > 1) {
                    $firstOutHpp = (float) $outputDetails->first()->hpp_satuan;
                    foreach ($outputDetails as $odCheck) {
                        if (abs((float) $odCheck->hpp_satuan - $firstOutHpp) > 1.0) {
                            $hasDifferentiatedUtilHpp = true;
                            break;
                        }
                    }
                }

                if ($hasDifferentiatedUtilHpp) {
                    $primaryOut = $outputDetails->first(function ($o) {
                        $cd = strtoupper($o->barang?->barang_cd ?? $o->kategori_output ?? '');
                        $nm = strtoupper($o->barang?->barang_nm ?? '');
                        return !str_contains($cd, 'BRK') && !str_contains($nm, 'BERKO')
                            && !str_contains($cd, 'LGT') && !str_contains($nm, 'LENGKET')
                            && !str_contains($cd, 'RMH') && !str_contains($nm, 'REMAHAN');
                    }) ?? $outputDetails->first();

                    $otherVal = 0.0;
                    foreach ($outputDetails as $od) {
                        if ($od->output_id !== $primaryOut->output_id) {
                            $q = (float) ($od->qty_kg > 0 ? $od->qty_kg : $od->qty_hasil);
                            $otherVal += round($q * (float) $od->hpp_satuan, 2);
                        }
                    }
                    $primQty = (float) ($primaryOut->qty_kg > 0 ? $primaryOut->qty_kg : $primaryOut->qty_hasil);
                    $primCost = max(0, $newTotalBiaya - $otherVal);
                    $primPrice = $primQty > 0 ? round($primCost / $primQty, 2) : $newHppPerKg;

                    foreach ($outputDetails as $outDtl) {
                        $q = (float) ($outDtl->qty_kg > 0 ? $outDtl->qty_kg : $outDtl->qty_hasil);
                        $targetHpp = ($outDtl->output_id === $primaryOut->output_id) ? $primPrice : (float) $outDtl->hpp_satuan;
                        $newOutTotalNilai = round($q * $targetHpp, 2);
                        $outDtlChanged = abs((float) $outDtl->hpp_satuan - $targetHpp) >= 0.01
                            || abs((float) $outDtl->total_nilai - $newOutTotalNilai) >= 0.01;

                        if ($hasRecordChange || $outDtlChanged) {
                            $outDtl->hpp_satuan = $targetHpp;
                            $outDtl->total_nilai = $newOutTotalNilai;
                            $outDtl->version_no = ((int) ($outDtl->version_no ?? 1)) + 1;
                            $outDtl->updated_by = $userId;
                            $outDtl->save();

                            $this->syncOutputBatchValuation($record, $outDtl, $userId);
                        }
                    }
                } else {
                    foreach ($outputDetails as $outDtl) {
                        $q = (float) ($outDtl->qty_kg > 0 ? $outDtl->qty_kg : $outDtl->qty_hasil);
                        $newOutTotalNilai = round($q * $newHppPerKg, 2);
                        $outDtlChanged = abs((float) $outDtl->hpp_satuan - $newHppPerKg) >= 0.01
                            || abs((float) $outDtl->total_nilai - $newOutTotalNilai) >= 0.01;

                        if ($hasRecordChange || $outDtlChanged) {
                            $outDtl->hpp_satuan = $newHppPerKg;
                            $outDtl->total_nilai = $newOutTotalNilai;
                            $outDtl->version_no = ((int) ($outDtl->version_no ?? 1)) + 1;
                            $outDtl->updated_by = $userId;
                            $outDtl->save();

                            $this->syncOutputBatchValuation($record, $outDtl, $userId);
                        }
                    }
                }

                // 7. Audit Trail & Log Penyesuaian HPP
                if ($hasRecordChange) {
                    $record->version_no = ((int) ($record->version_no ?? 1)) + 1;
                    $record->updated_by = $userId;
                    $record->save();

                    $hasCngChange = isset($changedFields['cng_nilai'])
                        || isset($changedFields['cng_tarif'])
                        || isset($changedFields['cng_kurs_jisdor'])
                        || isset($changedFields['cng_tarif_usd']);
                    $hasListrikChange = isset($changedFields['listrik_air_telp_nilai'])
                        || isset($changedFields['total_overhead_nilai']);

                    if ($hasCngChange && $hasListrikChange) {
                        $kategoriKomponen = 'MULTI';
                    } elseif ($hasCngChange) {
                        $kategoriKomponen = 'ENERGI';
                    } elseif ($hasListrikChange) {
                        $kategoriKomponen = 'OVERHEAD';
                    } elseif ($adjustCng && $adjustListrik) {
                        $kategoriKomponen = 'MULTI';
                    } elseif ($adjustCng) {
                        $kategoriKomponen = 'ENERGI';
                    } else {
                        $kategoriKomponen = 'OVERHEAD';
                    }

                    $adjNo = $this->codeGenerator->generateBeritaAcaraHppNo($adjTgl, null, $record->gudang ?? $record->lokasi_pabrik);
                    DatProduksiAdjustmentLog::create([
                        'adj_no'               => $adjNo,
                        'produksi_id'          => $record->produksi_id,
                        'user_id'              => $logUserId,
                        'adj_tgl'              => $adjTgl,
                        'kategori_komponen'    => $kategoriKomponen,
                        'role_cd'              => $logRoleCd,
                        'total_biaya_sebelum'  => $oldTotalBiaya,
                        'total_biaya_sesudah'  => $newTotalBiaya,
                        'selisih_biaya'        => $selisihBiaya,
                        'hpp_sebelum'          => $oldHppPerKg,
                        'hpp_sesudah'          => $newHppPerKg,
                        'selisih_hpp'          => $selisihHpp,
                        'alasan_txt'           => $alasanClean,
                        'perubahan_field_json' => $changedFields,
                        'created_by'           => $userId,
                        'updated_by'           => $userId,
                        'deleted_st'           => false,
                        'active_st'            => true,
                        'version_no'           => 1,
                    ]);
                    $loggedCount++;
                } elseif ($record->isDirty()) {
                    $record->updated_by = $userId;
                    $record->save();
                }

                if ((bool) $record->is_hpp_final || !empty($record->jurnal_id)) {
                    $tglStr = $record->produksi_tgl ? Carbon::parse($record->produksi_tgl)->format('Y-m-d') : null;
                    if ($tglStr !== null) {
                        $entitasCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($record->lokasi_pabrik, $record->gudang);
                        $syncedJournalPairs[$tglStr . '|' . $entitasCd] = [$tglStr, $entitasCd];
                    }
                }
            }

            foreach ($syncedJournalPairs as [$tglStr, $entitasCd]) {
                $this->syncDailyConsolidatedJournalHppWip($tglStr, $entitasCd, $authUser, $userId);
            }

            return [
                'count'               => $count,
                'logged_count'        => $loggedCount,
                'adjust_listrik'      => $adjustListrik,
                'total_listrik'       => $totalListrik,
                'adjust_cng'          => $adjustCng,
                'effective_cng_tarif' => $modeCng === 'total_tagihan' ? $effectiveCngTarif : $cngTarifBaru,
                'synced_journals'     => count($syncedJournalPairs),
            ];
        });
    }

    /**
     * Penyesuaian Pemakaian Gas CNG Harian & Balancing Bulanan.
     * Mengoreksi MMBTU dan biaya gas per tanggal produksi spesifik
     * dengan mengunci Kurs JISDOR masing-masing tanggal tersebut,
     * lalu memperbarui HPP/kg dan audit trail akuntansi secara presisi.
     */
    public function adjustDailyCng(int $year, int $month, array $dailyAdjustments, string $alasan, string $userId): array
    {
        return DB::transaction(function () use ($year, $month, $dailyAdjustments, $alasan, $userId) {
            $updatedDaysCount = 0;
            $updatedRecordsCount = 0;
            $totalSelisihBiaya = 0;
            $totalSelisihMmbtu = 0;

            if (empty($dailyAdjustments) || !is_array($dailyAdjustments)) {
                throw new Exception("Tidak ada data penyesuaian gas harian yang dikirimkan.");
            }

            $alasanClean = trim($alasan);
            if (empty($alasanClean)) {
                $alasanClean = "Penyesuaian & rekonsiliasi gas CNG harian periode {$month}/{$year}";
            }

            $authUser = Auth::user();
            $syncedJournalPairs = [];

            foreach ($dailyAdjustments as $dateStr => $adj) {
                if (!isset($adj['new_mmbtu']) && !isset($adj['new_nilai'])) {
                    continue;
                }

                $newMmbtu = isset($adj['new_mmbtu']) ? round((float) $adj['new_mmbtu'], 4) : 0;
                $oldMmbtu = isset($adj['old_mmbtu']) ? round((float) $adj['old_mmbtu'], 4) : null;
                $diffMmbtu = $oldMmbtu !== null ? ($newMmbtu - $oldMmbtu) : 0;

                $newNilai = isset($adj['new_nilai']) ? round((float) $adj['new_nilai'], 2) : null;
                $oldNilai = isset($adj['old_nilai']) ? round((float) $adj['old_nilai'], 2) : null;
                $diffNilai = ($newNilai !== null && $oldNilai !== null) ? ($newNilai - $oldNilai) : 0;

                // Ambil semua lembar produksi aktif pada tanggal ini
                $records = DatProduksiHdr::whereDate('produksi_tgl', $dateStr)
                    ->where('deleted_st', false)
                    ->orderBy('shift_cd', 'asc')
                    ->get();

                if ($records->isEmpty()) {
                    continue;
                }

                $dayOldMmbtu = (float) $records->sum('cng_mmbtu');
                if ($oldMmbtu === null) {
                    $diffMmbtu = $newMmbtu - $dayOldMmbtu;
                }

                $dayOldNilai = (float) $records->sum('cng_nilai');
                if ($oldNilai === null && $newNilai !== null) {
                    $diffNilai = $newNilai - $dayOldNilai;
                }

                // Jika tidak ada perubahan kuantitas MMBTU maupun nilai Rupiah, lewati
                if (abs($diffMmbtu) < 0.0001 && abs($diffNilai) < 1 && empty($adj['force_update'])) {
                    continue;
                }

                $updatedDaysCount++;
                $totalSelisihMmbtu += $diffMmbtu;

                // Tentukan Kurs JISDOR & Tarif USD untuk tanggal ini
                $firstRec = $records->first();
                $cngKursJisdor = (float) ($firstRec->cng_kurs_jisdor > 0 ? $firstRec->cng_kurs_jisdor : 0);
                if ($cngKursJisdor <= 0) {
                    $cngKursJisdor = (float) $this->tarifService->getJisdorRate($dateStr, false);
                    if ($cngKursJisdor <= 0) {
                        $cngKursJisdor = 18138.00;
                    }
                }
                $cngTarifUsd = (float) ($firstRec->cng_tarif_usd > 0 ? $firstRec->cng_tarif_usd : 14.50);
                if (!empty($adj['cng_tarif_usd']) && (float) $adj['cng_tarif_usd'] > 0) {
                    $cngTarifUsd = (float) $adj['cng_tarif_usd'];
                }
                if (!empty($adj['cng_kurs_jisdor']) && (float) $adj['cng_kurs_jisdor'] > 0) {
                    $cngKursJisdor = (float) $adj['cng_kurs_jisdor'];
                }

                $cngTarifRp = round($cngTarifUsd * $cngKursJisdor, 2);

                $dayTotalWip = (float) $records->sum('total_wip_qty');
                $recordCount = $records->count();

                // Alokasikan ke masing-masing dokumen produksi pada tanggal tersebut
                foreach ($records as $record) {
                    $recOldBiaya = (float) $record->total_biaya_produksi;
                    $recOldHpp = (float) $record->hpp_per_kg;
                    $recOldMmbtu = (float) $record->cng_mmbtu;
                    $recOldCngNilai = (float) $record->cng_nilai;
                    $oldKursJisdor = (float) $record->cng_kurs_jisdor;
                    $oldCngTarif = (float) $record->cng_tarif;

                    // Alokasi proporsional jika multiple records di hari yang sama
                    $recWip = (float) $record->total_wip_qty;
                    $proportion = ($recordCount === 1) ? 1.0 : ($dayTotalWip > 0 ? ($recWip / $dayTotalWip) : (1 / $recordCount));

                    if ($newNilai !== null && abs($diffNilai) >= 1) {
                        $recNewCngNilai = round($newNilai * $proportion, 2);
                        $recNewMmbtu = $cngTarifRp > 0 ? round($recNewCngNilai / $cngTarifRp, 4) : round($newMmbtu * $proportion, 4);
                    } else {
                        $recNewMmbtu = ($recordCount === 1) ? $newMmbtu : round($newMmbtu * $proportion, 4);
                        $recNewCngNilai = round($recNewMmbtu * $cngTarifRp, 2);
                    }

                    $diffCngNilai = $recNewCngNilai - $recOldCngNilai;
                    $totalSelisihBiaya += $diffCngNilai;

                    // Update field Gas CNG di Header Produksi
                    $record->cng_mmbtu = $recNewMmbtu;
                    $record->cng_nm3 = round($recNewMmbtu * 27.921, 4);
                    $record->cng_tarif_usd = $cngTarifUsd;
                    $record->cng_kurs_jisdor = $cngKursJisdor;
                    $record->cng_tarif = $cngTarifRp;
                    $record->cng_nilai = $recNewCngNilai;

                    // Rekalkulasi Total Biaya Produksi: Bahan + CNG + TK + FOH
                    $recNewTotalBiaya = round(
                        (float) $record->total_bahan_nilai +
                        $recNewCngNilai +
                        (float) $record->tk_total_nilai +
                        (float) $record->total_overhead_nilai,
                        2
                    );
                    $record->total_biaya_produksi = $recNewTotalBiaya;

                    // Rekalkulasi HPP per Kg
                    $effectiveWip = (float) $record->total_wip_qty;
                    if ($effectiveWip <= 0 && $record->outputs && $record->outputs->isNotEmpty()) {
                        $effectiveWip = (float) $record->outputs->sum('qty_kg');
                    }
                    $recNewHpp = $effectiveWip > 0 ? round($recNewTotalBiaya / $effectiveWip, 2) : 0;
                    $record->hpp_per_kg = $recNewHpp;

                    $record->version_no = ((int) $record->version_no) + 1;
                    $record->updated_by = $userId;
                    $record->save();

                    // Sinkronisasi ke Output WIP (DatProduksiDtl) & Saldo Batch Gudang
                    // Pertahankan diferensiasi HPP Utama vs Berko/Lengket/Remahan agar adjust CNG tidak merata-ratakan HPP Berko
                    $outputDetails = DatProduksiDtl::with('barang')
                        ->where('produksi_id', $record->produksi_id)
                        ->where('deleted_st', false)
                        ->get();

                    $hasDifferentiatedCngHpp = false;
                    if ($outputDetails->count() > 1) {
                        $firstOutHpp = (float) $outputDetails->first()->hpp_satuan;
                        foreach ($outputDetails as $odCheck) {
                            if (abs((float) $odCheck->hpp_satuan - $firstOutHpp) > 1.0) {
                                $hasDifferentiatedCngHpp = true;
                                break;
                            }
                        }
                    }

                    if ($hasDifferentiatedCngHpp) {
                        $primaryOut = $outputDetails->first(function ($o) {
                            $cd = strtoupper($o->barang?->barang_cd ?? $o->kategori_output ?? '');
                            $nm = strtoupper($o->barang?->barang_nm ?? '');
                            return !str_contains($cd, 'BRK') && !str_contains($nm, 'BERKO')
                                && !str_contains($cd, 'LGT') && !str_contains($nm, 'LENGKET')
                                && !str_contains($cd, 'RMH') && !str_contains($nm, 'REMAHAN');
                        }) ?? $outputDetails->first();

                        $otherVal = 0.0;
                        foreach ($outputDetails as $od) {
                            if ($od->output_id !== $primaryOut->output_id) {
                                $q = (float) ($od->qty_kg > 0 ? $od->qty_kg : $od->qty_hasil);
                                $otherVal += round($q * (float) $od->hpp_satuan, 2);
                            }
                        }
                        $primQty = (float) ($primaryOut->qty_kg > 0 ? $primaryOut->qty_kg : $primaryOut->qty_hasil);
                        $primCost = max(0, $recNewTotalBiaya - $otherVal);
                        $primPrice = $primQty > 0 ? round($primCost / $primQty, 2) : $recNewHpp;

                        $runningVal = 0.0;
                        foreach ($outputDetails as $outDtl) {
                            $q = (float) ($outDtl->qty_kg > 0 ? $outDtl->qty_kg : $outDtl->qty_hasil);
                            if ($outDtl->output_id === $primaryOut->output_id) {
                                $outDtl->hpp_satuan = $primPrice;
                                $outDtl->total_nilai = round($q * $primPrice, 2);
                            } else {
                                $outDtl->total_nilai = round($q * (float) $outDtl->hpp_satuan, 2);
                            }
                            $runningVal += (float) $outDtl->total_nilai;
                        }

                        $residual = round($recNewTotalBiaya - $runningVal, 2);
                        if (abs($residual) > 0.001 && abs($residual) <= 500.0) {
                            $primaryOut->total_nilai = round((float) $primaryOut->total_nilai + $residual, 2);
                        }

                        foreach ($outputDetails as $outDtl) {
                            $outDtl->version_no = ((int) $outDtl->version_no) + 1;
                            $outDtl->updated_by = $userId;
                            $outDtl->save();

                            $this->syncOutputBatchValuation($record, $outDtl, $userId);
                        }
                    } else {
                        foreach ($outputDetails as $outDtl) {
                            $q = (float) ($outDtl->qty_kg > 0 ? $outDtl->qty_kg : $outDtl->qty_hasil);
                            $outDtl->hpp_satuan = $recNewHpp;
                            $outDtl->total_nilai = round($q * $recNewHpp, 2);
                            $outDtl->version_no = ((int) $outDtl->version_no) + 1;
                            $outDtl->updated_by = $userId;
                            $outDtl->save();

                            $this->syncOutputBatchValuation($record, $outDtl, $userId);
                        }
                    }

                    if ($outputDetails->isEmpty() && !empty($record->batch_wip_no)) {
                        $batchQuery = DatStokBatch::where('batch_no', $record->batch_wip_no)
                            ->where('deleted_st', false);
                        if (!empty($record->gudang_id)) {
                            $batchQuery->where('gudang_id', (int) $record->gudang_id);
                        }
                        $batchQuery->update([
                            'harga_satuan' => $recNewHpp,
                            'updated_by'   => $userId,
                        ]);
                    }

                    // Buat Log Audit Trail Penyesuaian
                    $dailyChangedFields = [
                        'cng_mmbtu' => [
                            'label' => 'Konsumsi Gas Alam (CNG)',
                            'old'   => $recOldMmbtu,
                            'new'   => $recNewMmbtu,
                            'unit'  => 'MMBTU',
                            'type'  => 'QUANTITY',
                            'group' => 'ENERGI',
                        ],
                        'cng_nilai' => [
                            'label' => 'Biaya Gas Alam (CNG)',
                            'old'   => $recOldCngNilai,
                            'new'   => $recNewCngNilai,
                            'type'  => 'NOMINAL',
                            'group' => 'ENERGI',
                        ],
                        'cng_kurs_jisdor' => [
                            'label' => 'Kurs JISDOR BI Tanggal ' . date('d/m/Y', strtotime($dateStr)),
                            'old'   => $oldKursJisdor,
                            'new'   => $cngKursJisdor,
                            'type'  => 'RATE',
                            'group' => 'ENERGI',
                        ],
                    ];
                    if (abs($cngTarifRp - $oldCngTarif) >= 0.01) {
                        $dailyChangedFields['cng_tarif'] = [
                            'label' => 'Tarif Gas CNG (Rp/MMBTU)',
                            'old'   => $oldCngTarif,
                            'new'   => $cngTarifRp,
                            'type'  => 'RATE',
                            'group' => 'ENERGI',
                        ];
                    }

                    $adjNo = $this->codeGenerator->generateBeritaAcaraHppNo(null, null, $record->gudang ?? $record->lokasi_pabrik);
                    DatProduksiAdjustmentLog::create([
                        'adj_no'               => $adjNo,
                        'produksi_id'          => $record->produksi_id,
                        'user_id'              => $authUser?->id,
                        'adj_tgl'              => now()->format('Y-m-d'),
                        'kategori_komponen'    => 'ENERGI',
                        'role_cd'              => $authUser?->role_cd ?? 'SUPERADMIN',
                        'total_biaya_sebelum'  => $recOldBiaya,
                        'total_biaya_sesudah'  => $recNewTotalBiaya,
                        'selisih_biaya'        => $diffCngNilai,
                        'hpp_sebelum'          => $recOldHpp,
                        'hpp_sesudah'          => $recNewHpp,
                        'selisih_hpp'          => $recNewHpp - $recOldHpp,
                        'alasan_txt'           => $alasanClean . (!empty($adj['catatan']) ? " (" . trim($adj['catatan']) . ")" : ""),
                        'perubahan_field_json' => $dailyChangedFields,
                        'created_by'           => $userId,
                        'updated_by'           => $userId,
                        'deleted_st'           => false,
                        'active_st'            => true,
                        'version_no'           => 1,
                    ]);

                    if ((bool) $record->is_hpp_final || !empty($record->jurnal_id)) {
                        $entitasCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($record->lokasi_pabrik, $record->gudang);
                        $syncedJournalPairs[$dateStr . '|' . $entitasCd] = [$dateStr, $entitasCd];
                    }

                    $updatedRecordsCount++;
                }
            }

            foreach ($syncedJournalPairs as [$targetDate, $entitasCd]) {
                $this->syncDailyConsolidatedJournalHppWip($targetDate, $entitasCd, $authUser, $userId);
            }

            return [
                'updated_days'    => $updatedDaysCount,
                'updated_records' => $updatedRecordsCount,
                'selisih_mmbtu'   => round($totalSelisihMmbtu, 4),
                'selisih_biaya'   => round($totalSelisihBiaya, 2),
                'synced_journals' => count($syncedJournalPairs),
            ];
        });
    }

    /**
     * Daftar kolom numerik pada dat_produksi_hdr yang boleh dipulihkan saat rollback ke data awal.
     *
     * @return array<string, true>
     */
    protected function getRestorableProductionColumns(DatProduksiHdr $record): array
    {
        $excluded = [
            'produksi_id',
            'produksi_no',
            'produksi_tgl',
            'hari_nm',
            'pakai_id',
            'gudang_id',
            'lini_id',
            'lini_produksi',
            'lokasi_pabrik',
            'shift_cd',
            'jam_produksi',
            'varietas_singkong',
            'status_cd',
            'batch_wip_no',
            'exp_date',
            'catatan_txt',
            'po_ifl_no',
            'po_ifl_terpenuhi_st',
            'jurnal_id',
            'hpp_finalized_at',
            'hpp_finalized_by',
            'created_by',
            'updated_by',
            'deleted_by',
            'deleted_st',
            'active_st',
        ];

        $attributes = $record->getAttributes();
        $allowed = [];
        foreach (array_diff($record->getFillable(), $excluded) as $col) {
            if (array_key_exists($col, $attributes)) {
                $allowed[$col] = true;
            }
        }

        return $allowed;
    }

    protected function getFieldCompareTolerance(string $fieldKey, string $type = 'NOMINAL'): float
    {
        $keyLower = strtolower($fieldKey);
        $typeUpper = strtoupper($type);

        if (
            $typeUpper === 'QUANTITY'
            || str_contains($keyLower, 'mmbtu')
            || str_contains($keyLower, 'nm3')
            || str_contains($keyLower, 'tarif_usd')
            || str_ends_with($keyLower, '_qty')
        ) {
            return 0.0001;
        }

        return 0.01;
    }

    /**
     * Rekonstruksi baseline data awal (V0) dari log penyesuaian kronologis (adj_id ASC).
     *
     * @param Collection<int, DatProduksiAdjustmentLog> $chronoLogs
     * @return array<string, mixed>
     */
    protected function extractInitialBaseline(DatProduksiHdr $record, Collection $chronoLogs): array
    {
        if ($chronoLogs->isEmpty()) {
            return [
                'has_logs'     => false,
                'has_diff'     => false,
                'total_biaya'  => round((float) $record->total_biaya_produksi, 2),
                'hpp_per_kg'   => round((float) $record->hpp_per_kg, 2),
                'fields'       => [],
                'meta'         => [],
                'output_hpp'   => [],
                'diff_count'   => 0,
                'first_log'    => null,
            ];
        }

        $orderedLogs = $chronoLogs->sortBy('adj_id')->values();
        /** @var DatProduksiAdjustmentLog $firstLog */
        $firstLog = $orderedLogs->first();

        $baselineTotalBiaya = round((float) $firstLog->total_biaya_sebelum, 2);
        $baselineHpp = round((float) $firstLog->hpp_sebelum, 2);

        $validColumns = $this->getRestorableProductionColumns($record);
        $baselineFields = [];
        $baselineMeta = [];
        $baselineOutputHpp = [];
        $baselineOutputMeta = [];

        foreach ($orderedLogs as $log) {
            $changes = is_array($log->perubahan_field_json) ? $log->perubahan_field_json : [];
            foreach ($changes as $fieldKey => $item) {
                $keyStr = (string) $fieldKey;
                if (!is_array($item) || !array_key_exists('old', $item)) {
                    continue;
                }

                $itemType = strtoupper((string) ($item['type'] ?? 'NOMINAL'));
                if ($itemType === 'STOCK_DEDUCTION' || !is_numeric($item['old'])) {
                    continue;
                }

                if (preg_match('/^output_hpp_(\d+)$/', $keyStr, $m)) {
                    $outId = (int) $m[1];
                    if (!isset($baselineOutputHpp[$outId])) {
                        $baselineOutputHpp[$outId] = round((float) $item['old'], 2);
                        $baselineOutputMeta[$outId] = [
                            'label' => (string) ($item['label'] ?? "HPP Satuan Output #{$outId}"),
                            'type'  => 'NOMINAL',
                            'group' => (string) ($item['group'] ?? 'OUTPUT_HPP'),
                        ];
                    }
                    continue;
                }

                if (!isset($validColumns[$keyStr])) {
                    continue;
                }

                // Ambil nilai 'old' dari kemunculan kronologis pertama sebagai kondisi V0.
                if (!isset($baselineFields[$keyStr])) {
                    $baselineFields[$keyStr] = (float) $item['old'];
                    $baselineMeta[$keyStr] = [
                        'label' => (string) ($item['label'] ?? $keyStr),
                        'unit'  => isset($item['unit']) ? (string) $item['unit'] : null,
                        'type'  => (string) ($item['type'] ?? 'NOMINAL'),
                        'group' => (string) ($item['group'] ?? 'MULTI'),
                    ];
                }
            }
        }

        $diffCount = 0;
        foreach ($baselineFields as $fieldKey => $v0Val) {
            $meta = $baselineMeta[$fieldKey] ?? [];
            $tol = $this->getFieldCompareTolerance($fieldKey, (string) ($meta['type'] ?? 'NOMINAL'));
            $currentVal = (float) ($record->$fieldKey ?? 0);
            if (abs($currentVal - $v0Val) >= $tol) {
                $diffCount++;
            }
        }

        $totalDiff = abs((float) $record->total_biaya_produksi - $baselineTotalBiaya) >= 0.01;
        $hppDiff = abs((float) $record->hpp_per_kg - $baselineHpp) >= 0.01;

        $outputHppDiff = false;
        $loadedOutputs = $record->relationLoaded('details')
            ? $record->details
            : ($record->relationLoaded('outputs') ? $record->outputs : collect());
        if (!empty($baselineOutputHpp) && $loadedOutputs->isNotEmpty()) {
            foreach ($loadedOutputs as $dtl) {
                $oid = (int) $dtl->output_id;
                if (isset($baselineOutputHpp[$oid]) && abs((float) $dtl->hpp_satuan - $baselineOutputHpp[$oid]) >= 0.01) {
                    $outputHppDiff = true;
                    $diffCount++;
                }
            }
        }

        $hasDiff = ($diffCount > 0) || $totalDiff || $hppDiff || $outputHppDiff;

        return [
            'has_logs'    => true,
            'has_diff'    => $hasDiff,
            'total_biaya' => $baselineTotalBiaya,
            'hpp_per_kg'  => $baselineHpp,
            'fields'      => $baselineFields,
            'meta'        => $baselineMeta,
            'output_hpp'  => $baselineOutputHpp,
            'output_meta' => $baselineOutputMeta,
            'diff_count'  => $diffCount,
            'first_log'   => $firstLog,
        ];
    }

    /**
     * Ringkasan perbandingan kondisi SPK saat ini terhadap data awal (V0) untuk validasi tampilan tombol rollback.
     *
     * @param Collection<int, DatProduksiAdjustmentLog> $chronoLogs
     * @return array<string, mixed>
     */
    public function getInitialStateComparison(DatProduksiHdr $record, Collection $chronoLogs): array
    {
        $baseline = $this->extractInitialBaseline($record, $chronoLogs);

        return [
            'has_logs'             => (bool) $baseline['has_logs'],
            'can_restore'          => (bool) ($baseline['has_logs'] && $baseline['has_diff']),
            'baseline_total_biaya' => (float) $baseline['total_biaya'],
            'baseline_hpp_per_kg'  => (float) $baseline['hpp_per_kg'],
            'current_total_biaya'  => round((float) $record->total_biaya_produksi, 2),
            'current_hpp_per_kg'   => round((float) $record->hpp_per_kg, 2),
            'diff_field_count'     => (int) $baseline['diff_count'],
        ];
    }

    /**
     * Kembalikan satu dokumen produksi (SPK) ke data awal (V0) sebelum penyesuaian:
     * memulihkan komponen Gas/Utilitas/Biaya, HPP WIP, rincian output WIP, valuasi Stok Batch,
     * dan menyinkronkan ulang Jurnal Umum harian sambil tetap menyimpan seluruh jejak audit.
     */
    public function restoreProductionToInitialState(
        int $produksiId,
        string $reason,
        string $username,
        ?User $userObj = null
    ): array {
        return DB::transaction(function () use ($produksiId, $reason, $username, $userObj) {
            $record = DatProduksiHdr::with(['details', 'gudang'])
                ->where('produksi_id', $produksiId)
                ->where('deleted_st', false)
                ->firstOrFail();

            $logs = DatProduksiAdjustmentLog::where('produksi_id', $produksiId)
                ->where('deleted_st', false)
                ->orderBy('adj_id', 'asc')
                ->get();

            if ($logs->isEmpty()) {
                throw new Exception("Dokumen {$record->produksi_no} belum pernah disesuaikan, sehingga tidak ada data awal yang dapat dipulihkan.");
            }

            $baseline = $this->extractInitialBaseline($record, $logs);
            if (!$baseline['has_diff']) {
                throw new Exception("Data produksi {$record->produksi_no} saat ini sudah berada pada kondisi awal.");
            }

            /** @var DatProduksiAdjustmentLog $firstLog */
            $firstLog = $baseline['first_log'];
            $baselineTotalBiaya = (float) $baseline['total_biaya'];
            $baselineHpp = (float) $baseline['hpp_per_kg'];
            $baselineFields = $baseline['fields'];
            $baselineMeta = $baseline['meta'];
            $baselineOutputHpp = $baseline['output_hpp'];
            $baselineOutputMeta = $baseline['output_meta'] ?? [];

            $oldTotalBiaya = round((float) $record->total_biaya_produksi, 2);
            $oldHppPerKg = round((float) $record->hpp_per_kg, 2);

            $integerColumns = [
                'qty_karton',
                'no_karton_awal',
                'no_karton_akhir',
                'bf_aktif_count',
                'tk_jumlah_org',
                'tk_langsung_org',
                'tk_tidak_langsung_org',
                'tk_training_org',
            ];

            $changedFields = [];
            $kategoriList = [];

            foreach ($baselineFields as $fieldKey => $v0Val) {
                $meta = $baselineMeta[$fieldKey] ?? [];
                $fieldType = (string) ($meta['type'] ?? 'NOMINAL');
                $tol = $this->getFieldCompareTolerance($fieldKey, $fieldType);
                $currentVal = (float) ($record->$fieldKey ?? 0);

                $restoredVal = in_array($fieldKey, $integerColumns, true)
                    ? (int) round($v0Val)
                    : $v0Val;

                $record->$fieldKey = $restoredVal;

                if (abs((float) $restoredVal - $currentVal) >= $tol) {
                    $entry = [
                        'label' => (string) ($meta['label'] ?? $fieldKey),
                        'old'   => $currentVal,
                        'new'   => (float) $restoredVal,
                        'type'  => $fieldType,
                        'group' => (string) ($meta['group'] ?? 'MULTI'),
                    ];
                    if (!empty($meta['unit'])) {
                        $entry['unit'] = $meta['unit'];
                    }
                    $changedFields[$fieldKey] = $entry;
                    $kategoriList[] = strtoupper((string) ($meta['group'] ?? 'MULTI'));
                }
            }

            // Sinkronkan kolom turunan bila komponen induknya dipulihkan tanpa entri eksplisit di log.
            if (isset($baselineFields['cng_mmbtu']) && !isset($baselineFields['cng_nm3'])) {
                $record->cng_nm3 = round((float) $record->cng_mmbtu * 27.921, 4);
            }

            $bahanNilaiCols = [
                'singkong_nilai',
                'minyak_nilai',
                'bumbu_nilai',
                'karton_baru_nilai',
                'karton_bekas_nilai',
                'plastik_hd_nilai',
                'lakban_besar_nilai',
                'lakban_kecil_nilai',
                'tali_rafia_nilai',
            ];
            if (!isset($baselineFields['total_bahan_nilai']) && !empty(array_intersect(array_keys($baselineFields), $bahanNilaiCols))) {
                $record->total_bahan_nilai = round(
                    (float) $record->singkong_nilai
                    + (float) $record->minyak_nilai
                    + (float) $record->bumbu_nilai
                    + (float) $record->karton_baru_nilai
                    + (float) $record->karton_bekas_nilai
                    + (float) $record->plastik_hd_nilai
                    + (float) $record->lakban_besar_nilai
                    + (float) $record->lakban_kecil_nilai
                    + (float) $record->tali_rafia_nilai,
                    2
                );
            }

            $overheadNilaiCols = [
                'fotocopy_nilai',
                'sarung_tangan_plastik_nilai',
                'sarung_tangan_kain_nilai',
                'qc_pengawasan_nilai',
                'listrik_air_telp_nilai',
                'pemeliharaan_mesin_nilai',
                'penyusutan_mesin_nilai',
                'limbah_padat_nilai',
                'limbah_kimia_nilai',
            ];
            if (!isset($baselineFields['total_overhead_nilai']) && !empty(array_intersect(array_keys($baselineFields), $overheadNilaiCols))) {
                $record->total_overhead_nilai = round(
                    (float) $record->fotocopy_nilai
                    + (float) $record->sarung_tangan_plastik_nilai
                    + (float) $record->sarung_tangan_kain_nilai
                    + (float) $record->qc_pengawasan_nilai
                    + (float) $record->listrik_air_telp_nilai
                    + (float) $record->pemeliharaan_mesin_nilai
                    + (float) $record->penyusutan_mesin_nilai
                    + (float) $record->limbah_padat_nilai
                    + (float) $record->limbah_kimia_nilai,
                    2
                );
            }

            if (isset($baselineFields['tk_jumlah_org']) && !isset($baselineFields['tk_langsung_org'])) {
                if ((int) $record->tk_tidak_langsung_org === 0 && (int) $record->tk_training_org === 0) {
                    $record->tk_langsung_org = (int) $record->tk_jumlah_org;
                }
            }

            if (isset($baselineFields['singkong_qty']) || isset($baselineFields['total_wip_qty'])) {
                $effectiveSingkong = (float) ($record->kulitan_qty > 0 ? $record->kulitan_qty : $record->singkong_qty);
                $record->rendemen_persen = $effectiveSingkong > 0
                    ? round(((float) $record->total_wip_qty / $effectiveSingkong) * 100, 2)
                    : 0;
            }

            $record->total_biaya_produksi = $baselineTotalBiaya;
            $record->hpp_per_kg = $baselineHpp;
            $record->version_no = ((int) ($record->version_no ?? 1)) + 1;
            $record->updated_by = $username;
            $record->save();

            // Perbarui detail output WIP (dat_produksi_dtl) dan valuasi stok batch gudang (dat_stok_batch).
            $outputDetails = $record->details;
            $updatedDetailsCount = 0;

            if ($outputDetails && $outputDetails->isNotEmpty()) {
                $hasExplicitBaselineOutputHpp = !empty($baselineOutputHpp);
                $hasDifferentiatedHpp = false;
                if (!$hasExplicitBaselineOutputHpp && $outputDetails->count() > 1) {
                    $firstOutHpp = (float) $outputDetails->first()->hpp_satuan;
                    foreach ($outputDetails as $outDtl) {
                        if (abs((float) $outDtl->hpp_satuan - $firstOutHpp) > 1.0) {
                            $hasDifferentiatedHpp = true;
                            break;
                        }
                    }
                }

                $scaleRatio = ($hasDifferentiatedHpp && $oldTotalBiaya > 0 && $baselineTotalBiaya > 0)
                    ? ($baselineTotalBiaya / $oldTotalBiaya)
                    : null;

                $runningVal = 0.0;
                $anchorOut = null;

                foreach ($outputDetails as $outDtl) {
                    $oid = (int) $outDtl->output_id;
                    $qtyBasis = (float) ($outDtl->qty_kg > 0 ? $outDtl->qty_kg : $outDtl->qty_hasil);
                    $oldOutHpp = round((float) $outDtl->hpp_satuan, 2);

                    if ($hasExplicitBaselineOutputHpp && isset($baselineOutputHpp[$oid])) {
                        $targetOutHpp = $baselineOutputHpp[$oid];
                        if (abs($targetOutHpp - $oldOutHpp) >= 0.01) {
                            $oMeta = $baselineOutputMeta[$oid] ?? [];
                            $changedFields["output_hpp_{$oid}"] = [
                                'label' => (string) ($oMeta['label'] ?? "HPP Satuan Output #{$oid}"),
                                'old'   => $oldOutHpp,
                                'new'   => $targetOutHpp,
                                'type'  => 'NOMINAL',
                                'group' => (string) ($oMeta['group'] ?? 'OUTPUT_HPP'),
                            ];
                            $kategoriList[] = 'OUTPUT_HPP';
                        }
                    } elseif ($scaleRatio !== null) {
                        $targetOutHpp = round($oldOutHpp * $scaleRatio, 2);
                    } else {
                        $targetOutHpp = $baselineHpp;
                    }

                    $outDtl->hpp_satuan = $targetOutHpp;
                    $outDtl->total_nilai = round($qtyBasis * $targetOutHpp, 2);
                    $runningVal += (float) $outDtl->total_nilai;

                    if ($anchorOut === null || $qtyBasis > (float) ($anchorOut->qty_kg ?: $anchorOut->qty_hasil)) {
                        $anchorOut = $outDtl;
                    }
                }

                if (!$hasExplicitBaselineOutputHpp && $anchorOut !== null) {
                    $residual = round($baselineTotalBiaya - $runningVal, 2);
                    if (abs($residual) > 0.001 && abs($residual) <= 500.0) {
                        $anchorOut->total_nilai = round((float) $anchorOut->total_nilai + $residual, 2);
                    }
                }

                foreach ($outputDetails as $outDtl) {
                    $outDtl->version_no = ((int) ($outDtl->version_no ?? 1)) + 1;
                    $outDtl->updated_by = $username;
                    $outDtl->save();
                    $this->syncOutputBatchValuation($record, $outDtl, $username);
                    $updatedDetailsCount++;
                }
            } elseif (!empty($record->batch_wip_no)) {
                $batchQuery = DatStokBatch::where('batch_no', $record->batch_wip_no)
                    ->where('deleted_st', false);
                if (!empty($record->gudang_id)) {
                    $batchQuery->where('gudang_id', (int) $record->gudang_id);
                }
                $batchQuery->update([
                    'harga_satuan' => $baselineHpp,
                    'updated_by'   => $username,
                ]);
            }

            if (empty($changedFields)) {
                $changedFields['total_biaya_produksi'] = [
                    'label' => 'Total Biaya Produksi',
                    'old'   => $oldTotalBiaya,
                    'new'   => $baselineTotalBiaya,
                    'type'  => 'NOMINAL',
                    'group' => strtoupper((string) ($firstLog->kategori_komponen ?: 'MULTI')),
                ];
            }

            $actorUser = $userObj ?? Auth::user();
            $syncedJournal = null;

            if ((bool) $record->is_hpp_final || !empty($record->jurnal_id)) {
                $tglStr = $record->produksi_tgl ? Carbon::parse($record->produksi_tgl)->format('Y-m-d') : null;
                if ($tglStr !== null) {
                    $entitasCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($record->lokasi_pabrik, $record->gudang);
                    $syncedJournal = $this->syncDailyConsolidatedJournalHppWip($tglStr, $entitasCd, $actorUser, $username);
                }
            }

            // Normalisasi kategori agar log pemulihan gas/utilitas tetap muncul di tab Riwayat CNG maupun Tab Audit HPP.
            $normalizedGroups = array_values(array_unique(array_map(function (string $g): string {
                $u = strtoupper(trim($g));
                if (in_array($u, ['FOH', 'UTILITAS'], true)) {
                    return 'OVERHEAD';
                }
                return $u !== '' ? $u : 'MULTI';
            }, $kategoriList)));

            if (count($normalizedGroups) === 1) {
                $kategoriKomponen = $normalizedGroups[0];
            } elseif (count($normalizedGroups) > 1) {
                $kategoriKomponen = 'MULTI';
            } else {
                $kategoriKomponen = strtoupper((string) ($firstLog->kategori_komponen ?: 'MULTI'));
            }

            $adjTgl = now()->format('Y-m-d');
            $adjNo = $this->codeGenerator->generateBeritaAcaraHppNo($adjTgl, null, $record->gudang ?? $record->lokasi_pabrik);

            $reasonClean = trim($reason);
            $alasanTxt = $reasonClean !== ''
                ? '[Kembalikan ke Data Awal] ' . $reasonClean
                : '[Kembalikan ke Data Awal] Pemulihan nilai biaya, HPP WIP, stok batch, dan jurnal ke kondisi awal sebelum penyesuaian.';

            $selisihBiaya = round($baselineTotalBiaya - $oldTotalBiaya, 2);
            $selisihHpp = round($baselineHpp - $oldHppPerKg, 2);

            $log = DatProduksiAdjustmentLog::create([
                'adj_no'               => $adjNo,
                'produksi_id'          => $record->produksi_id,
                'user_id'              => $actorUser?->id,
                'adj_tgl'              => $adjTgl,
                'kategori_komponen'    => $kategoriKomponen,
                'role_cd'              => $actorUser?->role_cd ?? 'SUPERADMIN',
                'total_biaya_sebelum'  => $oldTotalBiaya,
                'total_biaya_sesudah'  => $baselineTotalBiaya,
                'selisih_biaya'        => $selisihBiaya,
                'hpp_sebelum'          => $oldHppPerKg,
                'hpp_sesudah'          => $baselineHpp,
                'selisih_hpp'          => $selisihHpp,
                'alasan_txt'           => $alasanTxt,
                'perubahan_field_json' => $changedFields,
                'created_by'           => $username,
                'updated_by'           => $username,
                'deleted_st'           => false,
                'active_st'            => true,
                'version_no'           => 1,
            ]);

            return [
                'produksi_id'         => (int) $record->produksi_id,
                'produksi_no'         => (string) $record->produksi_no,
                'adj_id'              => (int) $log->adj_id,
                'adj_no'              => (string) $log->adj_no,
                'total_biaya_sebelum' => $oldTotalBiaya,
                'total_biaya_sesudah' => $baselineTotalBiaya,
                'selisih_biaya'       => $selisihBiaya,
                'hpp_sebelum'         => $oldHppPerKg,
                'hpp_sesudah'         => $baselineHpp,
                'selisih_hpp'         => $selisihHpp,
                'restored_fields'     => count($changedFields),
                'updated_details'     => $updatedDetailsCount,
                'journal_synced'      => $syncedJournal !== null,
                'jurnal_no'           => $syncedJournal?->jurnal_no,
            ];
        });
    }

    /**
     * Penyesuaian / Koreksi Biaya Harian Dokumen Tertentu (Audit Trail HPP Standar Akuntansi).
     * Menerapkan prinsip akuntansi: mencatat log berita acara, menghitung selisih,
     * mengupdate lembar kerja, dan mensinkronkan nilai HPP pada kartu stok gudang.
     */
    public function adjustSingleProductionHpp(int $produksiId, array $data, string $userId): DatProduksiAdjustmentLog
    {
        return DB::transaction(function () use ($produksiId, $data, $userId) {
            $produksi = DatProduksiHdr::with(['outputs.barang'])->findOrFail($produksiId);

            $oldTotalBiaya = (float) $produksi->total_biaya_produksi;
            $oldHppPerKg = (float) $produksi->hpp_per_kg;
            $oldTotalWip = (float) $produksi->total_wip_qty;
            $oldSingkongQty = (float) $produksi->singkong_qty;
            $oldRendemen = (float) $produksi->rendemen_persen;

            $alasan = trim($data['alasan_txt'] ?? '');
            if (strlen($alasan) < 5) {
                throw new Exception("Alasan adjustment / dasar dokumen wajib diisi minimal 5 karakter untuk keperluan audit trail akuntansi.");
            }

            // Catat snapshot field lama vs baru
            $changedFields = [];
            $kategoriList = [];

            // 1. KOREKSI KUANTITAS & HPP SATUAN OUTPUT HASIL PRODUKSI (WIP)
            $newTotalWip = $oldTotalWip;
            $hasOutputAdjustment = false;
            $hasExplicitHppAdjustment = false;
            $explicitHppMap = [];
            if (!empty($data['output_items']) && is_array($data['output_items'])) {
                $accumulatedWip = 0;
                foreach ($produksi->outputs as $out) {
                    $outId = $out->output_id;
                    if (isset($data['output_items'][$outId]['qty_kg'])) {
                        $newQtyKg = round((float) $data['output_items'][$outId]['qty_kg'], 4);
                        $oldQtyKg = round((float) $out->qty_kg, 4);
                        $accumulatedWip += $newQtyKg;

                        if (abs($newQtyKg - $oldQtyKg) > 0.0001) {
                            $barangNm = $out->barang?->barang_nm ?? ($out->kategori_output ?? "Output #{$outId}");
                            $changedFields["output_item_{$outId}"] = [
                                'label' => "Output {$barangNm}",
                                'old'   => $oldQtyKg,
                                'new'   => $newQtyKg,
                                'unit'  => 'Kg',
                                'type'  => 'QUANTITY',
                                'group' => 'OUTPUT',
                            ];
                            $kategoriList[] = 'OUTPUT';
                            $hasOutputAdjustment = true;

                            // Update kuantitas output pada baris
                            $diffQty = $newQtyKg - $oldQtyKg;
                            $out->qty_kg = $newQtyKg;
                            $out->qty_hasil = $newQtyKg;
                            $out->version_no = ((int) $out->version_no) + 1;
                            $out->updated_by = $userId;
                            $out->save();

                            // Perbarui kuantitas fisik batch stok gudang jika berstatus POSTED
                            if (!empty($out->batch_no)) {
                                $stokBatch = DatStokBatch::where('barang_id', $out->barang_id)
                                    ->where('batch_no', $out->batch_no)
                                    ->where('deleted_st', false)
                                    ->first();
                                if ($stokBatch) {
                                    $stokBatch->masuk_qty = (float) $stokBatch->masuk_qty + $diffQty;
                                    $stokBatch->sisa_qty = max(0, (float) $stokBatch->sisa_qty + $diffQty);
                                    $stokBatch->updated_by = $userId;
                                    $stokBatch->save();
                                }
                            }
                        }
                    } else {
                        $accumulatedWip += (float) $out->qty_kg;
                    }

                    // Deteksi koreksi langsung HPP Satuan (Rp/kg) per varian WIP
                    if (isset($data['output_items'][$outId]['hpp_satuan']) && $data['output_items'][$outId]['hpp_satuan'] !== '') {
                        $newHppSatuan = round((float) $data['output_items'][$outId]['hpp_satuan'], 2);
                        $oldHppSatuan = round((float) $out->hpp_satuan, 2);
                        $explicitHppMap[$outId] = $newHppSatuan;

                        if (abs($newHppSatuan - $oldHppSatuan) > 0.01) {
                            $barangNm = $out->barang?->barang_nm ?? ($out->kategori_output ?? "Output #{$outId}");
                            $changedFields["output_hpp_{$outId}"] = [
                                'label' => "HPP Satuan {$barangNm}",
                                'old'   => $oldHppSatuan,
                                'new'   => $newHppSatuan,
                                'type'  => 'NOMINAL',
                                'group' => 'OUTPUT_HPP',
                            ];
                            $kategoriList[] = 'OUTPUT_HPP';
                            $hasExplicitHppAdjustment = true;
                        }
                    }
                }
                if ($hasOutputAdjustment || $accumulatedWip > 0) {
                    $newTotalWip = $accumulatedWip;
                }
            } elseif (isset($data['total_wip_qty']) && $data['total_wip_qty'] !== '') {
                $inputTotalWip = round((float) $data['total_wip_qty'], 4);
                if (abs($inputTotalWip - $oldTotalWip) > 0.0001) {
                    $changedFields['total_wip_qty'] = [
                        'label' => 'Total Output Hasil WIP',
                        'old'   => $oldTotalWip,
                        'new'   => $inputTotalWip,
                        'unit'  => 'Kg',
                        'type'  => 'QUANTITY',
                        'group' => 'OUTPUT',
                    ];
                    $kategoriList[] = 'OUTPUT';
                    $newTotalWip = $inputTotalWip;

                    // Jika output tunggal, sinkronkan langsung ke output item
                    if ($produksi->outputs && $produksi->outputs->count() === 1) {
                        $singleOut = $produksi->outputs->first();
                        $diffQty = $newTotalWip - (float) $singleOut->qty_kg;
                        $singleOut->qty_kg = $newTotalWip;
                        $singleOut->qty_hasil = $newTotalWip;
                        $singleOut->version_no = ((int) $singleOut->version_no) + 1;
                        $singleOut->updated_by = $userId;
                        $singleOut->save();

                        if (!empty($singleOut->batch_no)) {
                            $stokBatch = DatStokBatch::where('barang_id', $singleOut->barang_id)
                                ->where('batch_no', $singleOut->batch_no)
                                ->where('deleted_st', false)
                                ->first();
                            if ($stokBatch) {
                                $stokBatch->masuk_qty = (float) $stokBatch->masuk_qty + $diffQty;
                                $stokBatch->sisa_qty = max(0, (float) $stokBatch->sisa_qty + $diffQty);
                                $stokBatch->updated_by = $userId;
                                $stokBatch->save();
                            }
                        }
                    }
                }
            }
            $produksi->total_wip_qty = $newTotalWip;

            // 2. KOREKSI KUANTITAS KOMPONEN BIAYA INPUT (Singkong, Minyak, Bumbu, Kemasan, Energi, Tenaga Kerja, APD)
            $qtyDefinitions = [
                // BBL
                'singkong_qty' => [
                    'label' => 'Kuantitas Singkong Mentah Basah',
                    'unit'  => 'Kg',
                    'group' => 'BBL',
                    'precision' => 4,
                ],
                'minyak_qty' => [
                    'label' => 'Kuantitas Minyak Goreng Terpakai',
                    'unit'  => 'Kg',
                    'group' => 'BBL',
                    'precision' => 4,
                    'target_column' => 'minyak_sawit_qty',
                    'old_val_fn' => function($prod) {
                        return (float) ($prod->minyak_sawit_qty + $prod->minyak_kelapa_qty);
                    }
                ],
                'bumbu_qty' => [
                    'label' => 'Kuantitas Bumbu & Perenyah',
                    'unit'  => 'Kg',
                    'group' => 'BBL',
                    'precision' => 4,
                ],

                // Kemasan & Packing
                'karton_baru_qty' => [
                    'label' => 'Kuantitas Karton Box Baru',
                    'unit'  => 'Pcs Box',
                    'group' => 'KEMASAN',
                    'precision' => 2,
                ],
                'karton_bekas_qty' => [
                    'label' => 'Kuantitas Karton Box Bekas',
                    'unit'  => 'Pcs Box',
                    'group' => 'KEMASAN',
                    'precision' => 2,
                ],
                'plastik_hd_qty' => [
                    'label' => 'Kuantitas Plastik HD / Inner Bag',
                    'unit'  => 'Roll / Kg',
                    'group' => 'KEMASAN',
                    'precision' => 2,
                ],
                'lakban_besar_qty' => [
                    'label' => 'Kuantitas Lakban Coklat Besar',
                    'unit'  => 'Roll',
                    'group' => 'KEMASAN',
                    'precision' => 2,
                ],
                'lakban_kecil_qty' => [
                    'label' => 'Kuantitas Lakban Bening Kecil',
                    'unit'  => 'Roll',
                    'group' => 'KEMASAN',
                    'precision' => 2,
                ],
                'tali_rafia_qty' => [
                    'label' => 'Kuantitas Tali Rafia / Strapping',
                    'unit'  => 'Roll',
                    'group' => 'KEMASAN',
                    'precision' => 2,
                ],

                // Tenaga Kerja & Energi
                'cng_mmbtu' => [
                    'label' => 'Konsumsi Gas Alam (CNG)',
                    'unit'  => 'MMBTU',
                    'group' => 'ENERGI',
                    'precision' => 4,
                ],
                'tk_jumlah_org' => [
                    'label' => 'Jumlah Tenaga Kerja Hadir',
                    'unit'  => 'Orang',
                    'group' => 'BTKL',
                    'precision' => 0,
                ],

                // APD Overhead (FOH)
                'sarung_tangan_plastik_qty' => [
                    'label' => 'Kuantitas Sarung Tangan Plastik',
                    'unit'  => 'Pcs / Box',
                    'group' => 'FOH',
                    'precision' => 2,
                ],
                'sarung_tangan_kain_qty' => [
                    'label' => 'Kuantitas Sarung Tangan Kain',
                    'unit'  => 'Pasang',
                    'group' => 'FOH',
                    'precision' => 2,
                ],
            ];

            foreach ($qtyDefinitions as $qKey => $qDef) {
                if (isset($data[$qKey]) && $data[$qKey] !== '') {
                    $newQty = round((float) $data[$qKey], $qDef['precision'] ?? 2);
                    $oldQty = isset($qDef['old_val_fn'])
                        ? round((float) $qDef['old_val_fn']($produksi), $qDef['precision'] ?? 2)
                        : round((float) ($produksi->$qKey ?? 0), $qDef['precision'] ?? 2);

                    if (abs($newQty - $oldQty) > 0.0001) {
                        $changedFields[$qKey] = [
                            'label' => $qDef['label'],
                            'old'   => $oldQty,
                            'new'   => $newQty,
                            'unit'  => $qDef['unit'],
                            'type'  => 'QUANTITY',
                            'group' => $qDef['group'],
                        ];
                        $targetCol = $qDef['target_column'] ?? $qKey;
                        $produksi->$targetCol = $newQty;
                        if ($qKey === 'tk_jumlah_org') {
                            $produksi->tk_langsung_org = (int) $newQty;
                        }
                        $kategoriList[] = $qDef['group'];
                    }
                }
            }

            if (isset($data['cng_tarif_usd']) && $data['cng_tarif_usd'] !== '') {
                $produksi->cng_tarif_usd = (float) $data['cng_tarif_usd'];
            }
            if (isset($data['cng_kurs_jisdor']) && $data['cng_kurs_jisdor'] !== '') {
                $produksi->cng_kurs_jisdor = (float) $data['cng_kurs_jisdor'];
            }
            if (isset($data['cng_tarif']) && $data['cng_tarif'] !== '') {
                $produksi->cng_tarif = (float) $data['cng_tarif'];
            }

            // Penanganan Alokasi Tambahan Stok Fisik Gudang dari Batch Lain (Universal Multi-Barang)
            $additionalBatches = $data['additional_batches'] ?? [];
            if (!empty($data['singkong_stok_action']) && $data['singkong_stok_action'] === 'deduct_batch' && empty($additionalBatches['singkong'])) {
                $additionalBatches['singkong'] = [
                    'batch_no' => trim($data['additional_batch_no'] ?? ''),
                    'qty'      => (float) ($data['additional_batch_qty'] ?? 0),
                ];
            }

            $componentLabels = [
                'singkong'     => ['label' => 'Singkong Mentah Basah', 'group' => 'BBL', 'unit' => 'Kg'],
                'minyak'       => ['label' => 'Minyak Goreng', 'group' => 'BBL', 'unit' => 'Kg'],
                'bumbu'        => ['label' => 'Bumbu Masak & Perenyah', 'group' => 'BBL', 'unit' => 'Kg'],
                'karton_baru'  => ['label' => 'Karton Box Baru', 'group' => 'KEMASAN', 'unit' => 'Pcs'],
                'karton_bekas' => ['label' => 'Karton Box Bekas', 'group' => 'KEMASAN', 'unit' => 'Pcs'],
                'plastik_hd'   => ['label' => 'Plastik HD / Inner Bag', 'group' => 'KEMASAN', 'unit' => 'Roll'],
                'lakban_besar' => ['label' => 'Lakban Besar', 'group' => 'KEMASAN', 'unit' => 'Roll'],
                'lakban_kecil' => ['label' => 'Lakban Kecil', 'group' => 'KEMASAN', 'unit' => 'Roll'],
                'tali_rafia'   => ['label' => 'Tali Rafia / Strapping', 'group' => 'KEMASAN', 'unit' => 'Roll'],
            ];

            foreach ($additionalBatches as $cKey => $bInfo) {
                $bNo = trim($bInfo['batch_no'] ?? '');
                $bQty = round((float) ($bInfo['qty'] ?? 0), 4);

                if (!empty($bNo) && $bQty > 0) {
                    $stokBatch = DatStokBatch::where('batch_no', $bNo)
                        ->where('deleted_st', false)
                        ->first();

                    $cDef = $componentLabels[$cKey] ?? ['label' => $cKey, 'group' => 'BAHAN', 'unit' => 'Unit'];

                    if (!$stokBatch) {
                        throw new Exception("Nomor batch gudang '{$bNo}' untuk {$cDef['label']} tidak ditemukan di sistem.");
                    }

                    if ((float) $stokBatch->sisa_qty < $bQty) {
                        throw new Exception("Sisa stok gudang untuk {$cDef['label']} (Batch '{$bNo}') tidak mencukupi (Tersedia: " . number_format($stokBatch->sisa_qty, 2) . " {$cDef['unit']}, Diminta: " . number_format($bQty, 2) . " {$cDef['unit']}).");
                    }

                    // Potong stok fisik gudang secara resmi
                    $this->stokService->deductStock(
                        (int) $stokBatch->gudang_id,
                        (int) $stokBatch->barang_id,
                        $bNo,
                        $bQty,
                        $produksi->produksi_no,
                        "Pengambilan Tambahan {$cDef['label']} Produksi: " . $alasan
                    );

                    $changedFields["{$cKey}_additional_batch"] = [
                        'label' => "Potong Stok Gudang ({$cDef['label']})",
                        'old'   => '-',
                        'new'   => "Batch: {$bNo} (-" . number_format($bQty, 2) . " {$cDef['unit']})",
                        'type'  => 'STOCK_DEDUCTION',
                        'group' => $cDef['group']
                    ];
                    $kategoriList[] = $cDef['group'];
                }
            }

            // 3. KOREKSI 20 KOMPONEN NILAI NOMINAL
            $fieldDefinitions = [
                // 1. Biaya Bahan Baku Langsung (BBL)
                'singkong_nilai'              => ['label' => 'Bahan Baku Singkong Mentah', 'group' => 'BBL'],
                'minyak_nilai'                => ['label' => 'Minyak Goreng (Sawit & Kelapa)', 'group' => 'BBL'],
                'bumbu_nilai'                 => ['label' => 'Bumbu Masak & Perenyah', 'group' => 'BBL'],

                // 2. Biaya Kemasan & Pembantu
                'karton_baru_nilai'           => ['label' => 'Karton Box Baru', 'group' => 'KEMASAN'],
                'karton_bekas_nilai'          => ['label' => 'Karton Box Bekas', 'group' => 'KEMASAN'],
                'plastik_hd_nilai'            => ['label' => 'Plastik HD / Inner Bag', 'group' => 'KEMASAN'],
                'lakban_besar_nilai'          => ['label' => 'Lakban Coklat Besar', 'group' => 'KEMASAN'],
                'lakban_kecil_nilai'          => ['label' => 'Lakban Kecil', 'group' => 'KEMASAN'],
                'tali_rafia_nilai'            => ['label' => 'Tali Rafia / Strapping Band', 'group' => 'KEMASAN'],

                // 3. Tenaga Kerja Langsung (BTKL)
                'tk_total_nilai'              => ['label' => 'Upah Tenaga Kerja Langsung (BTKL)', 'group' => 'BTKL'],

                // 4. Biaya Utilitas & Energi
                'cng_nilai'                   => ['label' => 'Bahan Bakar Gas Alam (CNG)', 'group' => 'ENERGI'],
                'listrik_air_telp_nilai'      => ['label' => 'Listrik PLN, Air & Utilitas', 'group' => 'UTILITAS'],

                // 5. Biaya Overhead Pabrik (FOH / BOP)
                'pemeliharaan_mesin_nilai'    => ['label' => 'Pemeliharaan Mesin & Genset', 'group' => 'FOH'],
                'qc_pengawasan_nilai'         => ['label' => 'Pengawasan Mutu (QC)', 'group' => 'FOH'],
                'penyusutan_mesin_nilai'      => ['label' => 'Penyusutan Mesin Pabrik', 'group' => 'FOH'],
                'sarung_tangan_plastik_nilai' => ['label' => 'Sarung Tangan Plastik Operator', 'group' => 'FOH'],
                'sarung_tangan_kain_nilai'    => ['label' => 'Sarung Tangan Kain Operator', 'group' => 'FOH'],
                'fotocopy_nilai'              => ['label' => 'Dokumen & ATK Produksi', 'group' => 'FOH'],
                'limbah_padat_nilai'          => ['label' => 'Pengolahan Limbah Padat', 'group' => 'FOH'],
                'limbah_kimia_nilai'          => ['label' => 'Pengolahan Limbah Kimia Pabrik', 'group' => 'FOH'],
            ];

            // Deteksi perubahan pada seluruh komponen nominal
            foreach ($fieldDefinitions as $fieldKey => $fDef) {
                if (isset($data[$fieldKey])) {
                    $newVal = round((float) $data[$fieldKey], 2);
                    $oldVal = round((float) ($produksi->$fieldKey ?? 0), 2);

                    if (abs($newVal - $oldVal) > 0.01) {
                        $changedFields[$fieldKey] = [
                            'label' => $fDef['label'],
                            'old'   => $oldVal,
                            'new'   => $newVal,
                            'type'  => 'NOMINAL',
                            'group' => $fDef['group'],
                        ];
                        $produksi->$fieldKey = $newVal;
                        $kategoriList[] = $fDef['group'];
                    }
                }
            }

            if (empty($changedFields)) {
                throw new Exception("Tidak ada perubahan nilai nominal biaya maupun kuantitas yang terdeteksi.");
            }

            // 4. REKALKULASI SUB-TOTAL BIAYA & METRIK MANUFAKTUR
            $produksi->total_bahan_nilai = (float) $produksi->singkong_nilai +
                (float) $produksi->minyak_nilai +
                (float) $produksi->bumbu_nilai +
                (float) $produksi->karton_baru_nilai +
                (float) $produksi->karton_bekas_nilai +
                (float) $produksi->plastik_hd_nilai +
                (float) $produksi->lakban_besar_nilai +
                (float) $produksi->lakban_kecil_nilai +
                (float) $produksi->tali_rafia_nilai;

            $produksi->total_overhead_nilai = (float) $produksi->fotocopy_nilai +
                (float) $produksi->sarung_tangan_plastik_nilai +
                (float) $produksi->sarung_tangan_kain_nilai +
                (float) $produksi->qc_pengawasan_nilai +
                (float) $produksi->listrik_air_telp_nilai +
                (float) $produksi->pemeliharaan_mesin_nilai +
                (float) $produksi->penyusutan_mesin_nilai +
                (float) $produksi->limbah_padat_nilai +
                (float) $produksi->limbah_kimia_nilai;

            // Total Biaya Produksi: Bahan + CNG + TK + FOH
            $newTotalBiaya = round(
                (float) $produksi->total_bahan_nilai +
                (float) $produksi->cng_nilai +
                (float) $produksi->tk_total_nilai +
                (float) $produksi->total_overhead_nilai,
                2
            );
            $produksi->total_biaya_produksi = $newTotalBiaya;
            $selisihBiaya = $newTotalBiaya - $oldTotalBiaya;

            // Rekalkulasi Rendemen Singkong (%) konsisten dengan basis kulitan_qty (atau singkong_qty jika kulitan_qty kosong)
            $effectiveSingkong = (float) ($produksi->kulitan_qty > 0 ? $produksi->kulitan_qty : $produksi->singkong_qty);
            $produksi->rendemen_persen = $effectiveSingkong > 0
                ? round(($produksi->total_wip_qty / $effectiveSingkong) * 100, 2)
                : 0;

            // Rekalkulasi HPP per Kg = Total Biaya / Total WIP Qty
            $effectiveWip = (float) $produksi->total_wip_qty;
            if ($effectiveWip <= 0 && $produksi->outputs && $produksi->outputs->isNotEmpty()) {
                $effectiveWip = (float) $produksi->outputs->sum('qty_kg');
            }
            $newHppPerKg = $effectiveWip > 0 ? round($newTotalBiaya / $effectiveWip, 2) : 0;
            $produksi->hpp_per_kg = $newHppPerKg;
            $selisihHpp = $newHppPerKg - $oldHppPerKg;

            // Update version_no & audit
            $produksi->version_no = ((int) $produksi->version_no) + 1;
            $produksi->updated_by = $userId;
            $produksi->save();

            // Generate Nomor Berita Acara Penyesuaian Standar: {seq:3}/BA/{ENT}/{mm}/{yy}
            $adjNo = $this->codeGenerator->generateBeritaAcaraHppNo(null, null, $produksi->gudang ?? $produksi->lokasi_pabrik);

            $kategoriUnique = array_values(array_unique($kategoriList));
            $kategoriStr = count($kategoriUnique) === 1 ? $kategoriUnique[0] : (count($kategoriUnique) > 1 ? 'MULTI' : 'LAINNYA');

            $authUser = \Illuminate\Support\Facades\Auth::user();
            $logUserId = $authUser?->id;
            $logRoleCd = $authUser?->role_cd ?? 'SUPERADMIN';

            // Simpan ke Log Audit Trail Akuntansi
            $log = DatProduksiAdjustmentLog::create([
                'adj_no'               => $adjNo,
                'produksi_id'          => $produksi->produksi_id,
                'user_id'              => $logUserId,
                'adj_tgl'              => now()->format('Y-m-d'),
                'kategori_komponen'    => $kategoriStr,
                'role_cd'              => $logRoleCd,
                'total_biaya_sebelum'  => $oldTotalBiaya,
                'total_biaya_sesudah'  => $newTotalBiaya,
                'selisih_biaya'        => $selisihBiaya,
                'hpp_sebelum'          => $oldHppPerKg,
                'hpp_sesudah'          => $newHppPerKg,
                'selisih_hpp'          => $selisihHpp,
                'alasan_txt'           => $alasan,
                'perubahan_field_json' => $changedFields,
                'created_by'           => $userId,
                'updated_by'           => $userId,
            ]);

            // Sinkronisasi otomatis HPP satuan ke detail output dan kartu stok gudang
            // Jika Finance mengoreksi HPP Satuan secara eksplisit, terapkan langsung (meski ada selisih atas persetujuan user)
            $outputs = $produksi->outputs;
            if ($hasExplicitHppAdjustment && $outputs && $outputs->isNotEmpty()) {
                foreach ($outputs as $out) {
                    $qty = (float) ($out->qty_kg > 0 ? $out->qty_kg : $out->qty_hasil);
                    $hppTarget = $explicitHppMap[$out->output_id] ?? (float) $out->hpp_satuan;
                    $out->hpp_satuan = $hppTarget;
                    $out->total_nilai = round($qty * $hppTarget, 2);
                    $out->updated_by = $userId;
                    $out->save();

                    $this->syncOutputBatchValuation($produksi, $out, $userId);
                }
            } else {
                // Mempertahankan alokasi rasio mutu / by-product costing jika dokumen memiliki produk sampingan (Berko, Lengket, Remahan)
                $hasDifferentiatedHpp = false;
                if ($outputs && $outputs->count() > 1) {
                    $firstHpp = (float) $outputs->first()->hpp_satuan;
                    foreach ($outputs as $out) {
                        if (abs((float) $out->hpp_satuan - $firstHpp) > 1.0) {
                            $hasDifferentiatedHpp = true;
                            break;
                        }
                    }
                }

                if ($hasDifferentiatedHpp) {
                    $primaryOut = $outputs->first(function ($o) {
                        $cd = strtoupper($o->barang?->barang_cd ?? $o->kategori_output ?? '');
                        $nm = strtoupper($o->barang?->barang_nm ?? '');
                        return !str_contains($cd, 'BRK') && !str_contains($nm, 'BERKO')
                            && !str_contains($cd, 'LGT') && !str_contains($nm, 'LENGKET')
                            && !str_contains($cd, 'RMH') && !str_contains($nm, 'REMAHAN');
                    }) ?? $outputs->first();

                    $otherTotalNilai = 0.0;
                    foreach ($outputs as $out) {
                        if ($out->output_id !== $primaryOut->output_id) {
                            $qty = (float) ($out->qty_kg > 0 ? $out->qty_kg : $out->qty_hasil);
                            $otherTotalNilai += round($qty * (float) $out->hpp_satuan, 2);
                        }
                    }

                    $primaryCost = max(0, $newTotalBiaya - $otherTotalNilai);
                    $primaryQty = (float) ($primaryOut->qty_kg > 0 ? $primaryOut->qty_kg : $primaryOut->qty_hasil);
                    $primaryPrice = $primaryQty > 0 ? round($primaryCost / $primaryQty, 2) : 0;

                    $runningVal = 0.0;
                    foreach ($outputs as $out) {
                        if ($out->output_id === $primaryOut->output_id) {
                            $out->hpp_satuan = $primaryPrice;
                            $out->total_nilai = round($primaryQty * $primaryPrice, 2);
                        } else {
                            $qty = (float) ($out->qty_kg > 0 ? $out->qty_kg : $out->qty_hasil);
                            $out->total_nilai = round($qty * (float) $out->hpp_satuan, 2);
                        }
                        $runningVal += (float) $out->total_nilai;
                    }

                    $residual = round($newTotalBiaya - $runningVal, 2);
                    if (abs($residual) > 0.001 && abs($residual) <= 500.0) {
                        $primaryOut->total_nilai = round((float) $primaryOut->total_nilai + $residual, 2);
                    }

                    foreach ($outputs as $out) {
                        $out->updated_by = $userId;
                        $out->save();
                        $this->syncOutputBatchValuation($produksi, $out, $userId);
                    }
                } elseif ($outputs && $outputs->isNotEmpty()) {
                    $runningVal = 0.0;
                    $anchorOut = null;
                    foreach ($outputs as $out) {
                        $qty = (float) ($out->qty_kg > 0 ? $out->qty_kg : $out->qty_hasil);
                        $out->hpp_satuan = $newHppPerKg;
                        $out->total_nilai = round($qty * $newHppPerKg, 2);
                        $runningVal += (float) $out->total_nilai;
                        if ($anchorOut === null || $qty > (float) ($anchorOut->qty_kg ?: $anchorOut->qty_hasil)) {
                            $anchorOut = $out;
                        }
                    }

                    $residual = round($newTotalBiaya - $runningVal, 2);
                    if ($anchorOut && abs($residual) > 0.001 && abs($residual) <= 500.0) {
                        $anchorOut->total_nilai = round((float) $anchorOut->total_nilai + $residual, 2);
                    }

                    foreach ($outputs as $out) {
                        $out->updated_by = $userId;
                        $out->save();
                        $this->syncOutputBatchValuation($produksi, $out, $userId);
                    }
                }
            }

            // Sinkronkan Jurnal Umum jika dokumen HPP WIP sudah pernah diterbitkan
            if ($produksi->jurnal_id) {
                $this->syncJournalHppWip($produksi, $userId);
            }

            return $log;
        });
    }

    /**
     * Menyimpan transaksi Sortir Ulang / Rework KW 2 (Poin 23 & Poin 24).
     * Mendukung pembongkaran batch FG Retur (Karton -> Kg WIP) maupun WIP (Kg -> Kg),
     * memisahkan identitas batch RWK + grade KW2, konversi HPP proporsional Rp/Karton -> Rp/Kg,
     * pemulihan Karton Puteran (KIF00G-PUT), serta pencatatan jurnal selisih rework.
     */
    public function storeRework(array $data): DatProduksiHdr
    {
        return DB::transaction(function () use ($data) {
            $tgl = $data['produksi_tgl'] ?? date('Y-m-d');
            $gudangId = (int) $data['gudang_id'];
            $barangId = (int) $data['barang_id'];
            $batchNo = trim((string) $data['batch_no']);
            $sourceGradeFilter = !empty($data['source_grade_cd']) ? strtoupper(trim((string) $data['source_grade_cd'])) : null;
            $qtyRework = (float) $data['qty_rework'];
            $qtyKw2 = (float) $data['qty_kw2'];
            $qtyLengket = (float) ($data['qty_lengket'] ?? 0);
            $qtyRemahan = (float) ($data['qty_remahan'] ?? 0);
            $dusDibongkar = (int) ($data['dus_dibongkar'] ?? 0);
            $dusPuteran = (int) ($data['dus_puteran'] ?? 0);
            $dusRusak = (int) ($data['dus_rusak'] ?? 0);
            $alasanQc = trim((string) ($data['alasan_qc'] ?? ''));
            $catatan = trim((string) ($data['catatan_txt'] ?? ''));
            if ($alasanQc === '') {
                throw new Exception('Alasan penyortiran & QC wajib diisi.');
            }

            $dayNamesIndo = [
                0 => 'Minggu',
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
            ];

            // 1. Validasi Barang Asal & Barang Curah/WIP Tujuan
            $sourceBarang = MstBarang::with('jenisBarang')->findOrFail($barangId);
            $targetBarangId = !empty($data['target_barang_id']) ? (int) $data['target_barang_id'] : 0;
            $barangKw2 = $targetBarangId > 0
                ? MstBarang::findOrFail($targetBarangId)
                : (MstBarang::where('barang_cd', 'WIP-RMH')->first() ?? MstBarang::first());
            if (!$barangKw2) {
                throw new Exception("Master Barang untuk penampungan curah hasil sortir tidak ditemukan.");
            }

            // 2. Cek Stok Batch Asal (prioritaskan Grade sesuai pilihan / RETUR agar tidak salah memotong Grade A)
            $batchQuery = DatStokBatch::where('gudang_id', $gudangId)
                ->where('barang_id', $barangId)
                ->where('batch_no', $batchNo)
                ->where('deleted_st', false);

            if ($sourceGradeFilter !== null) {
                $batchQuery->whereRaw("UPPER(COALESCE(grade_cd, 'NON-GRADE')) = ?", [$sourceGradeFilter]);
            } else {
                $batchQuery->orderByRaw("CASE WHEN UPPER(COALESCE(grade_cd, '')) = 'RETUR' THEN 0 WHEN UPPER(COALESCE(status_batch, 'RELEASED')) != 'RELEASED' THEN 1 ELSE 2 END");
            }

            $sourceBatch = $batchQuery->lockForUpdate()->first();

            if (!$sourceBatch || (float) $sourceBatch->sisa_qty < $qtyRework) {
                $tersedia = $sourceBatch ? (float) $sourceBatch->sisa_qty : 0;
                $gradeDesc = $sourceGradeFilter ?: ($sourceBatch?->grade_cd ?: '-');
                throw new Exception("Sisa stok batch {$batchNo} (Grade {$gradeDesc}) untuk {$sourceBarang->barang_nm} tidak mencukupi (Tersedia: {$tersedia}, Diminta: {$qtyRework}).");
            }

            $sourceGrade = strtoupper(trim((string) ($sourceBatch->grade_cd ?: 'NON-GRADE')));
            $jenisCdSumber = strtoupper((string) ($sourceBarang->jenisBarang?->jenis_barang_cd ?? ''));
            $isSourceFg = ($jenisCdSumber === 'FG' || $sourceBarang->jenis_barang_id == 4 || str_starts_with(strtoupper((string) $sourceBarang->barang_cd), 'FG-'));

            $totalTimbangKg = round($qtyKw2 + $qtyLengket + $qtyRemahan, 4);
            if ($totalTimbangKg <= 0) {
                throw new Exception("Total hasil timbang sortir (Kg) wajib lebih besar dari 0.");
            }

            if (!$isSourceFg && $totalTimbangKg > $qtyRework + 0.001) {
                throw new Exception("Total hasil sortir ({$totalTimbangKg} Kg) melebihi kuantitas WIP yang disortir ({$qtyRework} Kg).");
            }

            if ($isSourceFg && $dusDibongkar > 0 && ($dusPuteran + $dusRusak) > $dusDibongkar) {
                throw new Exception("Jumlah Dus Puteran ({$dusPuteran}) + Dus Rusak ({$dusRusak}) melebihi total dus yang dibongkar ({$dusDibongkar}).");
            }

            // 3. Hitung HPP Proporsional (Konversi Rp/Karton -> Rp/Kg bila sumber FG)
            $hargaSumber = (float) $sourceBatch->harga_satuan;
            $totalNilaiSumber = round($qtyRework * $hargaSumber, 2);

            if ($isSourceFg) {
                $bomFg = \App\Models\Produksi\MstBomHdr::with(['details.barangMentah.jenisBarang'])
                    ->where('barang_jadi_id', $barangId)
                    ->where('deleted_st', false)
                    ->where('active_st', true)
                    ->where('batch_ukuran_qty', '>', 0)
                    ->first();

                $estimasiBomKg = 0.0;
                if ($bomFg) {
                    $wipKgBom = (float) $bomFg->details
                        ->filter(function ($d) {
                            $cd = strtoupper((string) ($d->barangMentah?->barang_cd ?? ''));
                            $jCd = strtoupper((string) ($d->barangMentah?->jenisBarang?->jenis_barang_cd ?? ''));
                            return $jCd === 'WIP' || str_starts_with($cd, 'WIP');
                        })
                        ->sum('kebutuhan_qty');
                    $estimasiBomKg = round(($wipKgBom / (float) $bomFg->batch_ukuran_qty) * $qtyRework, 4);
                }

                $basisBeratKg = $estimasiBomKg > 0 ? max($totalTimbangKg, $estimasiBomKg) : $totalTimbangKg;
                $hppPerKg = $basisBeratKg > 0 ? round($totalNilaiSumber / $basisBeratKg, 2) : 0.0;
            } else {
                $hppPerKg = round($hargaSumber, 2);
            }

            $nilaiWipMasuk = round($qtyKw2 * $hppPerKg, 2);
            if ($nilaiWipMasuk > $totalNilaiSumber && $totalNilaiSumber > 0) {
                $nilaiWipMasuk = $totalNilaiSumber;
                $hppPerKg = $qtyKw2 > 0 ? round($nilaiWipMasuk / $qtyKw2, 2) : 0.0;
            }
            $kerugianRework = max(0.0, round($totalNilaiSumber - $nilaiWipMasuk, 2));

            // 4. Generate Nomor Dokumen Rework, Batch RWK Baru, & Tanggal Expired Terpendek (HACCP)
            $docNo = $this->codeGenerator->generateProduksiNo($tgl, null, $gudangId);
            $outputBatchNo = 'RWK-' . Carbon::parse($tgl)->format('ymd') . '-' . rand(100, 999);
            if (!empty($data['expired_tgl'])) {
                $expiredDate = Carbon::parse($data['expired_tgl'])->toDateString();
            } elseif ($sourceBatch->expired_tgl) {
                $expiredDate = $sourceBatch->expired_tgl->format('Y-m-d');
            } else {
                $expiredDate = Carbon::parse($tgl)->addMonths(6)->toDateString();
            }

            $traceOriginText = "[Asal: {$sourceBarang->barang_nm} | Batch: {$batchNo} | Grade: {$sourceGrade}]";

            // 5. Potong Stok Barang Asal (spesifik grade sumber agar Grade A utama aman; izinkan status HOLD/RETUR karena memang target sortir)
            $this->stokService->deductStock(
                gudangId: $gudangId,
                barangId: $barangId,
                batchNo: $batchNo,
                qty: $qtyRework,
                dokumenNo: $docNo,
                keterangan: "Rework / Sortir Ulang {$traceOriginText}: {$alasanQc}",
                gradeCd: $sourceBatch->grade_cd,
                validateBatchStatus: false
            );

            // 6. Tambah Stok Hasil Sortir Layak Olah ke Item WIP Tujuan (Identitas terpisah: RWK-... & Grade KW2)
            $this->stokService->addStock(
                gudangId: $gudangId,
                barangId: $barangKw2->barang_id,
                batchNo: $outputBatchNo,
                qty: $qtyKw2,
                expiredTgl: $expiredDate,
                dokumenNo: $docNo,
                keterangan: "Hasil Sortir Rework {$traceOriginText}",
                hargaSatuan: $hppPerKg,
                gradeCd: 'KW2',
                statusBatch: 'RELEASED'
            );

            // 7. Tambah Stok Afkir Lengket jika ada (WIP-LGT)
            $barangLgt = null;
            if ($qtyLengket > 0) {
                $barangLgt = MstBarang::where('barang_cd', 'WIP-LGT')->where('deleted_st', false)->first();
                if ($barangLgt) {
                    $this->stokService->addStock(
                        gudangId: $gudangId,
                        barangId: $barangLgt->barang_id,
                        batchNo: $outputBatchNo,
                        qty: $qtyLengket,
                        expiredTgl: $expiredDate,
                        dokumenNo: $docNo,
                        keterangan: "Afkir Lengket dari Rework {$traceOriginText}",
                        hargaSatuan: 0,
                        gradeCd: 'KW2',
                        statusBatch: 'RELEASED'
                    );
                }
            }

            // 8. Tambah Stok Afkir Remahan jika ada (WIP-RMH)
            $barangRmh = null;
            if ($qtyRemahan > 0) {
                $barangRmh = MstBarang::where('barang_cd', 'WIP-RMH')->where('deleted_st', false)->first();
                if ($barangRmh) {
                    $this->stokService->addStock(
                        gudangId: $gudangId,
                        barangId: $barangRmh->barang_id,
                        batchNo: $outputBatchNo,
                        qty: $qtyRemahan,
                        expiredTgl: $expiredDate,
                        dokumenNo: $docNo,
                        keterangan: "Afkir Remahan dari Rework {$traceOriginText}",
                        hargaSatuan: 0,
                        gradeCd: 'KW2',
                        statusBatch: 'RELEASED'
                    );
                }
            }

            // 9. Kemasan Sirkular: Dus Bekas / Puteran IFM & Afkir Dus Rusak (berdasarkan peran di Master Barang)
            if ($dusPuteran > 0) {
                $barangPuteran = MstBarang::findBySirkularRole('KARTON_BEKAS');
                if ($barangPuteran) {
                    $this->stokService->addStock(
                        gudangId: $gudangId,
                        barangId: $barangPuteran->barang_id,
                        batchNo: 'BKS-' . Carbon::parse($tgl)->format('ymd'),
                        qty: $dusPuteran,
                        expiredTgl: null,
                        dokumenNo: $docNo,
                        keterangan: "Pengembalian Dus Bekas Layak Pakai dari Rework {$traceOriginText}",
                        hargaSatuan: 0,
                        gradeCd: 'A',
                        statusBatch: 'RELEASED'
                    );
                }
            }

            if ($dusRusak > 0) {
                $barangDusRusak = MstBarang::where('barang_cd', 'RSK-KTN01')->where('deleted_st', false)->first();
                if ($barangDusRusak) {
                    $this->stokService->addStock(
                        gudangId: $gudangId,
                        barangId: $barangDusRusak->barang_id,
                        batchNo: 'REJ-' . Carbon::parse($tgl)->format('ymd'),
                        qty: $dusRusak,
                        expiredTgl: null,
                        dokumenNo: $docNo,
                        keterangan: "Afkir Dus Rusak dari Rework {$traceOriginText}",
                        hargaSatuan: 0,
                        gradeCd: 'R',
                        statusBatch: 'RELEASED'
                    );
                }
            }

            // 10. Simpan Header Produksi Rework
            $userId = Auth::user()->user_id ?? 'SYSTEM';
            $headerData = [
                'produksi_no'           => $docNo,
                'produksi_tgl'          => $tgl,
                'hari_nm'               => $dayNamesIndo[Carbon::parse($tgl)->dayOfWeek] ?? 'Senin',
                'gudang_id'             => $gudangId,
                'lini_produksi'         => 'SORTIR & REWORK KW 2',
                'status_cd'             => 'POSTED',
                'batch_wip_no'          => $outputBatchNo,
                'total_wip_qty'         => $qtyKw2,
                'waste_lengket_qty'     => $qtyLengket,
                'waste_total_qty'       => $qtyLengket + $qtyRemahan,
                'hpp_per_kg'            => $hppPerKg,
                'total_biaya_produksi'  => $nilaiWipMasuk,
                'catatan_txt'           => "Sortir Ulang {$traceOriginText} ({$qtyRework} " . ($isSourceFg ? 'Karton' : 'Kg') . " -> {$qtyKw2} Kg {$barangKw2->barang_nm}). Alasan QC: {$alasanQc}." . ($catatan ? " Catatan: {$catatan}" : ""),
                'created_by'            => $userId,
                'active_st'             => true,
                'deleted_st'            => false,
                'version_no'            => 1,
            ];
            $produksiHdr = DatProduksiHdr::create($headerData);

            // 11. Simpan Detail Produksi: Hasil Sortir Layak Olah (KW 2)
            DatProduksiDtl::create([
                'produksi_id'       => $produksiHdr->produksi_id,
                'barang_id'         => $barangKw2->barang_id,
                'jenis_cd'          => 'WIP',
                'kategori_output'   => 'KW2',
                'grade_cd'          => 'KW2',
                'qty_hasil'         => $qtyKw2,
                'satuan_cd'         => 'KG',
                'qty_kg'            => $qtyKw2,
                'batch_no'          => $outputBatchNo,
                'hpp_satuan'        => $hppPerKg,
                'total_nilai'       => $nilaiWipMasuk,
                'verif_status'      => 'VERIFIED',
                'qty_terima_gudang' => $qtyKw2,
                'keterangan_txt'    => "Hasil Sortir Rework {$traceOriginText}",
            ]);

            // Detail Produksi: Lengket (jika ada)
            if ($qtyLengket > 0 && $barangLgt) {
                DatProduksiDtl::create([
                    'produksi_id'       => $produksiHdr->produksi_id,
                    'barang_id'         => $barangLgt->barang_id,
                    'jenis_cd'          => 'WIP',
                    'kategori_output'   => 'LENGKET',
                    'grade_cd'          => 'KW2',
                    'qty_hasil'         => $qtyLengket,
                    'satuan_cd'         => 'KG',
                    'qty_kg'            => $qtyLengket,
                    'batch_no'          => $outputBatchNo,
                    'hpp_satuan'        => 0,
                    'total_nilai'       => 0,
                    'verif_status'      => 'VERIFIED',
                    'qty_terima_gudang' => $qtyLengket,
                    'keterangan_txt'    => "Afkir Lengket dari Rework {$traceOriginText}",
                ]);
            }

            // Detail Produksi: Remahan (jika ada)
            if ($qtyRemahan > 0 && $barangRmh) {
                DatProduksiDtl::create([
                    'produksi_id'       => $produksiHdr->produksi_id,
                    'barang_id'         => $barangRmh->barang_id,
                    'jenis_cd'          => 'WIP',
                    'kategori_output'   => 'REMAHAN',
                    'grade_cd'          => 'KW2',
                    'qty_hasil'         => $qtyRemahan,
                    'satuan_cd'         => 'KG',
                    'qty_kg'            => $qtyRemahan,
                    'batch_no'          => $outputBatchNo,
                    'hpp_satuan'        => 0,
                    'total_nilai'       => 0,
                    'verif_status'      => 'VERIFIED',
                    'qty_terima_gudang' => $qtyRemahan,
                    'keterangan_txt'    => "Afkir Remahan dari Rework {$traceOriginText}",
                ]);
            }

            // 12. Terbitkan Jurnal Akuntansi Rework (Pemindahan FG -> WIP + Selisih Kerugian Susut/Afkir Rework)
            if ($totalNilaiSumber > 0) {
                $akunPersediaan = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_WIP', '1151');
                $akunKerugian = \App\Models\Akuntansi\MstCoa::where('kode_akun', '6110')->value('kode_akun')
                    ?? \App\Models\Akuntansi\MstCoa::where('kode_akun', '5000')->value('kode_akun')
                    ?? $akunPersediaan;

                $ketJurnal = "Sortir Ulang / Rework {$sourceBarang->barang_nm} (Batch {$batchNo} -> {$outputBatchNo})";
                $entries = [];

                if ($nilaiWipMasuk > 0) {
                    $entries[] = [
                        'kode_akun'  => $akunPersediaan,
                        'debet'      => $nilaiWipMasuk,
                        'kredit'     => 0,
                        'keterangan' => "Masuk Stok Curah Hasil Sortir ({$qtyKw2} Kg @ Rp " . number_format($hppPerKg, 0, ',', '.') . ") - Batch {$outputBatchNo}",
                    ];
                }

                if ($kerugianRework > 0) {
                    $entries[] = [
                        'kode_akun'  => $akunKerugian,
                        'debet'      => $kerugianRework,
                        'kredit'     => 0,
                        'keterangan' => "Beban Selisih / Afkir Sortir Ulang {$traceOriginText}",
                    ];
                }

                $entries[] = [
                    'kode_akun'  => $akunPersediaan,
                    'debet'      => 0,
                    'kredit'     => $totalNilaiSumber,
                    'keterangan' => "Pengeluaran Stok Sumber Rework ({$qtyRework} " . ($isSourceFg ? 'Karton' : 'Kg') . ") - Batch {$batchNo}",
                ];

                $jurnal = $this->jurnalService->catatJurnal(
                    'REWORK_SORTIR',
                    Carbon::parse($tgl)->format('Y-m-d'),
                    $docNo,
                    $produksiHdr->produksi_id,
                    $ketJurnal,
                    $entries,
                    Auth::user()
                );

                $produksiHdr->update([
                    'jurnal_id' => $jurnal->jurnal_id,
                ]);
            }

            return $produksiHdr;
        });
    }

    /**
     * Dapatkan format batch standar harian (DD MM YYYY) untuk tanggal produksi.
     */
    public function getNextBatchSequence(string $tgl): string
    {
        return Carbon::parse($tgl)->format('d m Y');
    }

    /**
     * Ekstraksi ringkasan dokumen produksi fisik untuk ditarik ke Formulir Kalkulasi HPP (Finance).
     */
    /**
     * Ekstraksi data 1 dokumen SPK produksi fisik untuk Formulir Kalkulasi HPP (1 SPK = 1 Kalkulasi HPP).
     * Otomatis melindungi agar BPPB yang dipakai bersama lintas shift/lini tidak dihitung ganda.
     */
    public function getProduksiDataForHpp(int $id): array
    {
        $primaryProd = DatProduksiHdr::with([
            'pemakaianBahan.details.barang.satuanDasar',
            'pemakaianBahan.details.barang.jenisBarang',
            'pemakaianBahan.gudang',
            'gudang',
            'outputs.barang.satuanDasar',
            'outputs.barang.jenisBarang',
        ])->findOrFail($id);

        $prodDate = $primaryProd->produksi_tgl ? Carbon::parse($primaryProd->produksi_tgl)->format('Y-m-d') : date('Y-m-d');
        $isBmb = in_array(strtoupper(trim((string)$primaryProd->lokasi_pabrik)), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
        $entitasCode = $isBmb ? 'BMB' : 'MFI';
        $entitasNm = $isBmb ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry';

        // Dokumen reguler lain di tanggal yang sama (untuk info porsi harian, proteksi anti-dobel BPPB, & navigasi cepat)
        $allPlantDocsOnDate = DatProduksiHdr::with([
                'pemakaianBahan.details.barang.satuanDasar',
                'pemakaianBahan.details.barang.jenisBarang',
                'outputs',
            ])
            ->whereDate('produksi_tgl', $prodDate)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->where(function ($q) {
                $q->whereNull('produksi_no')->orWhere('produksi_no', 'not like', 'RWK-%');
            })
            ->orderBy('shift_cd', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get();

        if ($allPlantDocsOnDate->where('produksi_id', $primaryProd->produksi_id)->isEmpty()) {
            $allPlantDocsOnDate->push($primaryProd);
        }

        $sameEntityDocs = $allPlantDocsOnDate->filter(function ($d) use ($isBmb) {
            $dBmb = in_array(strtoupper(trim((string) $d->lokasi_pabrik)), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
            return $dBmb === $isBmb;
        })->values();

        $totalWipEntity = (float) $sameEntityDocs->sum(fn ($d) => (float) ($d->total_wip_qty ?: ($d->outputs ? $d->outputs->sum('qty_kg') : 0)));
        $wipDoc = (float) ($primaryProd->total_wip_qty ?: ($primaryProd->outputs ? $primaryProd->outputs->sum('qty_kg') : 0));
        $wipDailySharePct = $totalWipEntity > 0 ? round(($wipDoc / $totalWipEntity) * 100, 2) : 100.0;

        $totalWipWholePlant = (float) $allPlantDocsOnDate->sum(fn ($d) => (float) ($d->total_wip_qty ?: ($d->outputs ? $d->outputs->sum('qty_kg') : 0)));
        $hasOtherEntity = $allPlantDocsOnDate->contains(function ($d) use ($isBmb) {
            $dBmb = in_array(strtoupper(trim((string)$d->lokasi_pabrik)), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
            return $dBmb !== $isBmb;
        });
        $entityGasRatioPct = ($totalWipWholePlant > 0 && $wipDoc > 0) ? round(($wipDoc / $totalWipWholePlant) * 100, 2) : 100;

        $countMfiDocs = $allPlantDocsOnDate->filter(fn($d) => !in_array(strtoupper(trim((string)$d->lokasi_pabrik)), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']))->count();
        $countBmbDocs = $allPlantDocsOnDate->filter(fn($d) => in_array(strtoupper(trim((string)$d->lokasi_pabrik)), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']))->count();
        $hasBothEntities = ($countMfiDocs > 0 && $countBmbDocs > 0);

        $sameDaySpks = $allPlantDocsOnDate->map(function ($other) use ($primaryProd, $isBmb) {
            $otherIsBmb = in_array(strtoupper(trim((string)$other->lokasi_pabrik)), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
            $otherPabrikCd = $otherIsBmb ? 'BMB' : 'MFI';
            $otherPabrikNm = $otherIsBmb ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry';
            $isFinal = ($other->hpp_finalized_at !== null) || ((float)$other->cng_nilai > 0 || (float)$other->tk_total_nilai > 0 || str_contains($other->catatan_txt ?? '', '[HPP FINAL') || str_contains($other->catatan_txt ?? '', 'HPP Finance'));

            return [
                'produksi_id'     => $other->produksi_id,
                'produksi_no'     => $other->produksi_no,
                'lokasi_pabrik'   => $otherPabrikCd,
                'pabrik_nm'       => $otherPabrikNm,
                'shift_cd'        => $other->shift_cd ?? 'A',
                'lini_produksi'   => $other->lini_produksi ?? 'PRODUKSI MANUAL',
                'total_wip_qty'   => (float) ($other->total_wip_qty ?: ($other->outputs ? $other->outputs->sum('qty_kg') : 0)),
                'hpp_per_kg'      => (float) $other->hpp_per_kg,
                'is_current_doc'  => ((int)$other->produksi_id === (int)$primaryProd->produksi_id),
                'is_same_entity'  => ($otherIsBmb === $isBmb),
                'is_hpp_final'    => $isFinal,
            ];
        })->values()->toArray();

        // Hitung alokasi BPPB KHUSUS untuk $primaryProd (jika BPPB dipakai bersama SPK lain, ambil porsi proporsional WIP agar tidak dobel)
        $bppbPeers = $primaryProd->pakai_id
            ? $allPlantDocsOnDate->where('pakai_id', $primaryProd->pakai_id)->values()
            : collect([$primaryProd]);
        if ($bppbPeers->where('produksi_id', $primaryProd->produksi_id)->isEmpty()) {
            $bppbPeers->push($primaryProd);
        }

        $resolvedBppb = $this->resolveConsolidatedBppbAndMaterials($bppbPeers);
        $docAlloc = $resolvedBppb['per_doc'][$primaryProd->produksi_id] ?? null;
        $isSharedBppb = (bool) ($docAlloc['is_shared_bppb'] ?? false);
        $bppbSharePct = (float) ($docAlloc['bppb_share_pct'] ?? 100.0);
        $bppbShareRatio = $bppbSharePct / 100.0;

        // Tampilkan rincian fisik BPPB apa adanya (utuh sesuai dokumen gudang, tanpa memecah satuan fisik)
        // Porsi alokasi SPK tetap dikirim terpisah di docCats & total_bahan_nilai untuk mencegah double-counting
        $rawItems = $resolvedBppb['pemakaian_items'] ?? [];
        $pemakaianItems = array_map(function ($it) use ($primaryProd, $entitasCode) {
            $it['produksi_id'] = $primaryProd->produksi_id;
            $it['produksi_no'] = $primaryProd->produksi_no;
            $it['lokasi_pabrik'] = $entitasCode;
            return $it;
        }, $rawItems);

        $docCats = $docAlloc['categories'] ?? [
            'singkong_nilai'     => (float) $primaryProd->singkong_nilai,
            'minyak_nilai'       => (float) $primaryProd->minyak_nilai,
            'bumbu_nilai'        => (float) $primaryProd->bumbu_nilai,
            'karton_baru_nilai'  => (float) $primaryProd->karton_baru_nilai,
            'karton_bekas_nilai' => (float) $primaryProd->karton_bekas_nilai,
            'plastik_hd_nilai'   => (float) $primaryProd->plastik_hd_nilai,
            'lakban_besar_nilai' => (float) $primaryProd->lakban_besar_nilai,
            'lakban_kecil_nilai' => (float) $primaryProd->lakban_kecil_nilai,
            'tali_rafia_nilai'   => (float) $primaryProd->tali_rafia_nilai,
            'total_bahan_nilai'  => (float) $primaryProd->total_bahan_nilai,
        ];

        $totalPemakaianNilaiDoc = (float) ($docCats['total_bahan_nilai'] ?? 0);
        $singkongNilai = (float) ($docCats['singkong_nilai'] ?? 0);
        $minyakNilai = (float) ($docCats['minyak_nilai'] ?? 0);
        $bumbuNilai = (float) ($docCats['bumbu_nilai'] ?? 0);
        $totalKartonBaruNilaiDoc = (float) ($docCats['karton_baru_nilai'] ?? 0);
        $totalKartonBekasNilaiDoc = (float) ($docCats['karton_bekas_nilai'] ?? 0);
        $totalPlastikHdNilaiDoc = (float) ($docCats['plastik_hd_nilai'] ?? 0);
        $totalLakbanBesarNilaiDoc = (float) ($docCats['lakban_besar_nilai'] ?? 0);
        $totalLakbanKecilNilaiDoc = (float) ($docCats['lakban_kecil_nilai'] ?? 0);
        $totalTaliRafiaNilaiDoc = (float) ($docCats['tali_rafia_nilai'] ?? 0);

        $outputs = [];
        foreach ($primaryProd->outputs as $out) {
            $barang = $out->barang;
            $outputs[] = [
                'produksi_id'     => $primaryProd->produksi_id,
                'produksi_no'     => $primaryProd->produksi_no,
                'lokasi_pabrik'   => $entitasCode,
                'pabrik_nm'       => $entitasNm,
                'output_id'       => $out->output_id,
                'barang_id'       => $out->barang_id,
                'barang_nm'       => $barang?->barang_nm ?? ($out->kategori_output ?? 'Output WIP'),
                'barang_cd'       => $barang?->barang_cd ?? 'WIP',
                'kategori_output' => $out->kategori_output,
                'grade_cd'        => $out->grade_cd ?? 'RILIS',
                'batch_no'        => $out->batch_no ?: ($primaryProd->batch_wip_no ?: '-'),
                'qty_hasil'       => (float) $out->qty_hasil,
                'satuan_cd'       => $out->satuan_cd ?: ($barang?->satuanDasar?->satuan_nm ?? 'KG'),
                'qty_kg'          => (float) $out->qty_kg,
                'hpp_satuan'      => (float) ($out->hpp_satuan > 0 ? $out->hpp_satuan : $primaryProd->hpp_per_kg),
                'total_nilai'     => (float) $out->total_nilai,
            ];
        }

        $dokumenList = [[
            'produksi_id'     => $primaryProd->produksi_id,
            'produksi_no'     => $primaryProd->produksi_no,
            'lokasi_pabrik'   => $entitasCode,
            'pabrik_nm'       => $entitasNm,
            'shift_cd'        => $primaryProd->shift_cd ?? 'A',
            'lini_produksi'   => $primaryProd->lini_produksi ?? 'PRODUKSI MANUAL',
            'pakai_no'        => $primaryProd->pemakaianBahan?->pakai_no ?? '-',
            'bppb_nilai'      => $totalPemakaianNilaiDoc,
            'bppb_full_nilai' => (float) ($docAlloc['bppb_full_nilai'] ?? $totalPemakaianNilaiDoc),
            'is_shared_bppb'  => $isSharedBppb,
            'bppb_share_pct'  => $bppbSharePct,
            'singkong_qty'    => (float) $primaryProd->singkong_qty,
            'wip_qty'         => $wipDoc,
            'proporsi_persen' => 100.0,
            'ratio'           => 1.0,
            'bf_aktif_count'  => (int) ($primaryProd->bf_aktif_count ?? 0),
        ]];

        // Utilitas Gas CNG (milik dokumen ini)
        $cngMmbtu = (float) $primaryProd->cng_mmbtu;
        $prodCarbon = $primaryProd->produksi_tgl ? Carbon::parse($primaryProd->produksi_tgl)->timezone(config('app.timezone', 'Asia/Jakarta')) : Carbon::today(config('app.timezone', 'Asia/Jakarta'));
        $prodDateStr = $prodCarbon->format('Y-m-d');
        $tarifProdService = app(\App\Services\Produksi\TarifProduksiService::class);
        $jisdorDetail = $tarifProdService->getJisdorRateDetail($prodDateStr, false);
        $prodDateJisdor = (float) $jisdorDetail['rate'];
        $kursEffectiveDateFmt = $jisdorDetail['date'];
        $keteranganAcuan = $jisdorDetail['keterangan_acuan'];

        $tarifMap = $tarifProdService->getTarifMap();
        $masterCngTarifUsd = (float) ($tarifMap['TARIF_CNG_USD'] ?? 15.00);
        $isHppFinalized = ($primaryProd->hpp_finalized_at !== null) || ($primaryProd->cng_nilai > 0 && $primaryProd->jurnal_id !== null);
        $cngTarifUsd = ($isHppFinalized && (float)$primaryProd->cng_tarif_usd > 0)
            ? (float) $primaryProd->cng_tarif_usd
            : $masterCngTarifUsd;

        $cngKursJisdor = (float) ($primaryProd->cng_nilai > 0 && $primaryProd->cng_kurs_jisdor > 0 ? $primaryProd->cng_kurs_jisdor : ($prodDateJisdor ?: 18252.00));
        $cngTarif = (float) ($primaryProd->cng_nilai > 0 && $primaryProd->cng_tarif > 0 ? $primaryProd->cng_tarif : round($cngTarifUsd * $cngKursJisdor, 2));
        $cngNilai = (float) ($primaryProd->cng_nilai > 0 ? $primaryProd->cng_nilai : round($cngMmbtu * $cngTarif));

        // Tenaga Kerja (tepat sesuai lini dokumen SPK ini: Langsung IFM vs Langsung Manual)
        $laborData = $this->getLaborDataFromKaryawan($primaryProd->produksi_tgl, $primaryProd->lini_produksi);
        $tkJumlahOrg = (int) $primaryProd->tk_jumlah_org;
        $tkTotalNilai = (float) $primaryProd->tk_total_nilai;
        $tkLangsungOrg = (int) $primaryProd->tk_langsung_org;
        $tkLangsungNilai = (float) $primaryProd->tk_langsung_nilai;
        $tkTidakLangsungOrg = (int) $primaryProd->tk_tidak_langsung_org;
        $tkTidakLangsungNilai = (float) $primaryProd->tk_tidak_langsung_nilai;
        $tkTarifPerOrg = $tkJumlahOrg > 0 ? round($tkTotalNilai / $tkJumlahOrg) : 0;

        $dayNamesIndo = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];
        $tglCarbon = Carbon::parse($primaryProd->produksi_tgl)->timezone(config('app.timezone', 'Asia/Jakarta'));
        $hariIndo = $dayNamesIndo[$tglCarbon->dayOfWeek] ?? 'Senin';

        $singkongQtyDoc = (float) $primaryProd->singkong_qty;
        if ($singkongQtyDoc <= 0 && ($resolvedBppb['singkong_qty_bppb'] ?? 0) > 0) {
            $singkongQtyDoc = (float) $resolvedBppb['singkong_qty_bppb'];
        }

        $totalKulitanDoc = (float) $primaryProd->kulitan_qty;
        $totalKupasanDoc = (float) $primaryProd->kupasan_qty;
        if ($totalKulitanDoc <= 0) {
            $totalKulitanDoc = $singkongQtyDoc;
        }
        if ($totalKupasanDoc <= 0 && $totalKulitanDoc > 0) {
            $totalKupasanDoc = round($totalKulitanDoc * 0.711, 4);
        }

        // Rendemen Kulit & Kupas untuk SPK ini
        $rendemenPersen = $totalKulitanDoc > 0 ? round(($wipDoc / $totalKulitanDoc) * 100, 2) : 0;
        $rendemenKupasPersen = $totalKupasanDoc > 0 ? round(($wipDoc / $totalKupasanDoc) * 100, 2) : 0;

        $pakaiNoRaw = $primaryProd->pemakaianBahan?->pakai_no ?? '-';
        $pakaiNoDisplay = ($isSharedBppb && $pakaiNoRaw !== '-')
            ? "{$pakaiNoRaw} (Porsi " . number_format($bppbSharePct, 2, ',', '.') . "%)"
            : $pakaiNoRaw;

        return [
            'produksi_id'          => $primaryProd->produksi_id,
            'produksi_no'          => $primaryProd->produksi_no,
            'is_konsolidasi_harian'=> false,
            'dokumen_list'         => $dokumenList,
            'dokumen_count'        => 1,
            'same_entity_count'    => $sameEntityDocs->count(),
            'total_wip_entity'     => $totalWipEntity,
            'wip_daily_share_pct'  => $wipDailySharePct,
            'lokasi_pabrik'        => $entitasCode,
            'entitas_cd'           => $entitasCode,
            'entitas_nm'           => $entitasNm,
            'total_wip_plant_all'  => $totalWipWholePlant,
            'has_other_entity'     => $hasOtherEntity,
            'entity_gas_ratio_pct' => $entityGasRatioPct,
            'produksi_tgl'         => $tglCarbon->format('Y-m-d'),
            'produksi_tgl_fmt'     => $tglCarbon->format('d/m/Y'),
            'hari_nm'              => $hariIndo,
            'shift_cd'             => $primaryProd->shift_cd,
            'lini_produksi'        => $primaryProd->lini_produksi,
            'gudang_id'            => $primaryProd->gudang_id,
            'gudang_nm'            => $primaryProd->gudang?->gudang_nm ?? 'Gudang Utama',
            'pakai_id'                  => $primaryProd->pakai_id,
            'pakai_no'                  => $pakaiNoDisplay,
            'pakai_raw_no'              => $pakaiNoRaw,
            'is_shared_bppb'            => $isSharedBppb,
            'bppb_share_pct'            => $bppbSharePct,
            'bppb_full_nilai'           => (float) ($docAlloc['bppb_full_nilai'] ?? $totalPemakaianNilaiDoc),
            'bppb_allocated_categories' => $docCats,
            'total_bahan_nilai'         => $totalPemakaianNilaiDoc,
            'pemakaian_bppb'            => [
                'pakai_no'    => $pakaiNoDisplay,
                'pakai_raw'   => $pakaiNoRaw,
                'pakai_tgl'   => $tglCarbon->format('d/m/Y'),
                'gudang_nm'   => $primaryProd->pemakaianBahan?->gudang?->gudang_nm ?? 'Gudang Bahan Baku',
                'total_nilai' => (float) ($docAlloc['bppb_full_nilai'] ?? $totalPemakaianNilaiDoc),
                'share_nilai' => $totalPemakaianNilaiDoc,
            ],
            'pemakaian_items'      => $pemakaianItems,
            'outputs'              => $outputs,
            'varietas_singkong'    => $primaryProd->varietas_singkong,
            'qty_karton'           => (int) $primaryProd->qty_karton,
            'batch_wip_no'         => $primaryProd->batch_wip_no,

            // Kuantitas & Biaya Bahan SPK ini
            'singkong_qty'          => $singkongQtyDoc,
            'kulitan_qty'           => $totalKulitanDoc,
            'kupasan_qty'           => $totalKupasanDoc,
            'singkong_nilai'        => $singkongNilai,
            'minyak_sawit_qty'      => round((float) $primaryProd->minyak_sawit_qty, 4),
            'minyak_kelapa_qty'     => round((float) $primaryProd->minyak_kelapa_qty, 4),
            'minyak_nilai'          => $minyakNilai,
            'bumbu_qty'             => round((float) $primaryProd->bumbu_qty, 4),
            'bumbu_nilai'           => $bumbuNilai,
            'total_wip_qty'         => $wipDoc,
            'rendemen_persen'       => $rendemenPersen,
            'rendemen_kupas_persen' => $rendemenKupasPersen,

            // Kemasan
            'karton_baru_qty'      => (float) $primaryProd->karton_baru_qty,
            'karton_baru_nilai'    => $totalKartonBaruNilaiDoc,
            'karton_bekas_qty'     => (float) $primaryProd->karton_bekas_qty,
            'karton_bekas_nilai'   => $totalKartonBekasNilaiDoc,
            'plastik_hd_qty'       => (float) $primaryProd->plastik_hd_qty,
            'plastik_hd_nilai'     => $totalPlastikHdNilaiDoc,
            'lakban_besar_qty'     => (float) $primaryProd->lakban_besar_qty,
            'lakban_besar_nilai'   => $totalLakbanBesarNilaiDoc,
            'lakban_kecil_qty'     => (float) $primaryProd->lakban_kecil_qty,
            'lakban_kecil_nilai'   => $totalLakbanKecilNilaiDoc,
            'tali_rafia_qty'       => (float) $primaryProd->tali_rafia_qty,
            'tali_rafia_nilai'     => $totalTaliRafiaNilaiDoc,

            // Gas CNG
            'cng_mmbtu'            => $cngMmbtu,
            'cng_tarif_usd'        => $cngTarifUsd,
            'cng_kurs_jisdor'      => $cngKursJisdor,
            'cng_kurs_date'        => $kursEffectiveDateFmt,
            'cng_kurs_ket'         => $keteranganAcuan,
            'cng_tarif'            => $cngTarif,
            'cng_nilai'            => $cngNilai,
            'hpp_finalized_at'     => $primaryProd->hpp_finalized_at,
            'hpp_per_kg'           => (float) $primaryProd->hpp_per_kg,

            // Tenaga Kerja
            'tk_jumlah_org'           => $tkJumlahOrg,
            'tk_tarif_per_org'        => $tkTarifPerOrg,
            'tk_total_nilai'          => $tkTotalNilai,
            'tk_langsung_org'         => $tkLangsungOrg,
            'tk_langsung_nilai'       => $tkLangsungNilai,
            'tk_tidak_langsung_org'   => $tkTidakLangsungOrg,
            'tk_tidak_langsung_nilai' => $tkTidakLangsungNilai,
            'labor_sync'              => $laborData,
            'same_day_spks'           => $sameDaySpks,
            'has_both_entities'       => $hasBothEntities,
            'count_mfi_docs'          => $countMfiDocs,
            'count_bmb_docs'          => $countBmbDocs,
        ];
    }

    /**
     * Konsolidasikan item dan biaya BPPB dengan deduplikasi pakai_id.
     * Jika beberapa SPK (lintas shift/lini) terhubung ke 1 dokumen BPPB yang sama,
     * BPPB hanya dihitung 1x pada total harian dan dialokasikan proporsional berdasarkan WIP.
     */
    private function resolveConsolidatedBppbAndMaterials(\Illuminate\Support\Collection $allDocs): array
    {
        $catKeys = [
            'singkong_nilai',
            'minyak_nilai',
            'bumbu_nilai',
            'karton_baru_nilai',
            'karton_bekas_nilai',
            'plastik_hd_nilai',
            'lakban_besar_nilai',
            'lakban_kecil_nilai',
            'tali_rafia_nilai',
        ];
        $emptyCats = array_fill_keys($catKeys, 0.0);

        $totals = $emptyCats;
        $totals['total_bahan_nilai'] = 0.0;
        $singkongQtyBppb = 0.0;
        $pemakaianItems = [];
        $uniqueBppbNos = [];
        $perDoc = [];

        // Kelompokkan dokumen berdasarkan pakai_id agar BPPB bersama hanya dihitung 1 kali
        $bppbGroups = [];
        $noBppbDocs = [];

        foreach ($allDocs as $doc) {
            $hasDetails = $doc->pakai_id
                && $doc->pemakaianBahan
                && $doc->pemakaianBahan->details
                && $doc->pemakaianBahan->details->where('deleted_st', false)->isNotEmpty();

            if ($hasDetails) {
                $bppbGroups[(int) $doc->pakai_id][] = $doc;
            } else {
                $noBppbDocs[] = $doc;
            }
        }

        foreach ($bppbGroups as $pakaiId => $groupDocs) {
            $firstDoc = $groupDocs[0];
            $bppbHdr = $firstDoc->pemakaianBahan;
            $pakaiNo = $bppbHdr?->pakai_no ?: '-';
            if ($pakaiNo !== '-' && !in_array($pakaiNo, $uniqueBppbNos, true)) {
                $uniqueBppbNos[] = $pakaiNo;
            }

            $rawPabrikFirst = strtoupper(trim((string) ($firstDoc->lokasi_pabrik ?? 'MFI')));
            $firstIsBmb = in_array($rawPabrikFirst, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
            $pabrikCd = $firstIsBmb ? 'BMB' : 'MFI';
            $pabrikNm = $firstIsBmb ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry';
            $sharedSpkNos = collect($groupDocs)->pluck('produksi_no')->implode(', ');

            $groupCats = $emptyCats;
            $groupTotal = 0.0;

            foreach ($bppbHdr->details as $dtl) {
                if ($dtl->deleted_st) continue;

                $barang = $dtl->barang;
                $nm = $barang?->barang_nm ?? 'Bahan';
                $cd = $barang?->barang_cd ?? '-';
                $satuan = $barang?->satuanDasar?->satuan_nm ?? ($barang?->satuan?->satuan_nm ?? 'KG');
                $qty = (float) $dtl->qty_keluar;
                $harga = (float) $dtl->harga_satuan;
                $subtotal = (float) $dtl->total_harga;
                if ($subtotal <= 0 && $qty > 0 && $harga > 0) {
                    $subtotal = round($qty * $harga, 2);
                }

                $groupTotal += $subtotal;
                $jb = $barang?->jenisBarang;
                $kategoriBahan = $jb?->jenis_barang_nm ?? ($jb?->jenis_barang_cd ?? 'Bahan Penolong');

                $nmUpper = strtoupper($nm);
                $cdUpper = strtoupper($cd);
                if (str_contains($nmUpper, 'SINGKONG') || str_starts_with($cdUpper, 'BB-SK') || str_contains($cdUpper, 'SNG')) {
                    $groupCats['singkong_nilai'] += $subtotal;
                    $singkongQtyBppb += $qty;
                } elseif (str_contains($nmUpper, 'MINYAK') || str_contains($cdUpper, 'MSW') || str_contains($cdUpper, 'MKL')) {
                    $groupCats['minyak_nilai'] += $subtotal;
                } elseif (str_contains($nmUpper, 'KARTON') && (str_contains($nmUpper, 'BEKAS') || str_contains($cdUpper, 'BKS'))) {
                    $groupCats['karton_bekas_nilai'] += $subtotal;
                } elseif (str_contains($nmUpper, 'KARTON')) {
                    $groupCats['karton_baru_nilai'] += $subtotal;
                } elseif (str_contains($nmUpper, 'PLASTIK')) {
                    $groupCats['plastik_hd_nilai'] += $subtotal;
                } elseif (str_contains($nmUpper, 'LAKBAN') && str_contains($nmUpper, 'BESAR')) {
                    $groupCats['lakban_besar_nilai'] += $subtotal;
                } elseif (str_contains($nmUpper, 'LAKBAN') && (str_contains($nmUpper, 'KECIL') || str_contains($nmUpper, 'BENING') || str_contains($nmUpper, 'COKLAT'))) {
                    $groupCats['lakban_kecil_nilai'] += $subtotal;
                } elseif (str_contains($nmUpper, 'RAFIA') || str_contains($nmUpper, 'TALI')) {
                    $groupCats['tali_rafia_nilai'] += $subtotal;
                } else {
                    $groupCats['bumbu_nilai'] += $subtotal;
                }

                $pemakaianItems[] = [
                    'produksi_id'     => $firstDoc->produksi_id,
                    'produksi_no'     => count($groupDocs) > 1 ? $sharedSpkNos : $firstDoc->produksi_no,
                    'pakai_no'        => $pakaiNo,
                    'lokasi_pabrik'   => $pabrikCd,
                    'pabrik_nm'       => $pabrikNm,
                    'pakaidtl_id'     => $dtl->pakaidtl_id,
                    'barang_id'       => $dtl->barang_id,
                    'barang_nm'       => $nm,
                    'barang_cd'       => $cd,
                    'kategori_bahan'  => $kategoriBahan,
                    'jenis_barang_nm' => $kategoriBahan,
                    'jenis_barang_cd' => $jb?->jenis_barang_cd ?? 'BP',
                    'batch_no'        => $dtl->batch_no ?: '-',
                    'grade_cd'        => $dtl->grade_cd ?: '-',
                    'qty_keluar'      => $qty,
                    'satuan_cd'       => $satuan,
                    'harga_satuan'    => $harga,
                    'subtotal_nilai'  => $subtotal,
                    'keterangan_txt'  => $dtl->keterangan_txt,
                ];
            }

            foreach ($catKeys as $ck) {
                $totals[$ck] += $groupCats[$ck];
            }
            $totals['total_bahan_nilai'] += $groupTotal;

            // Alokasikan nilai BPPB grup ke tiap SPK di grup secara proporsional WIP
            $groupCount = count($groupDocs);
            $groupWips = [];
            $groupWipSum = 0.0;
            foreach ($groupDocs as $gDoc) {
                $w = (float) ($gDoc->total_wip_qty ?: ($gDoc->outputs ? $gDoc->outputs->sum('qty_kg') : 0));
                $groupWips[$gDoc->produksi_id] = $w;
                $groupWipSum += $w;
            }

            $runningCats = $emptyCats;
            foreach ($groupDocs as $gIdx => $gDoc) {
                $isLastInGroup = ($gIdx === $groupCount - 1);
                $shareRatio = $groupWipSum > 0
                    ? ($groupWips[$gDoc->produksi_id] / $groupWipSum)
                    : (1 / max(1, $groupCount));

                $docCats = [];
                foreach ($catKeys as $ck) {
                    if ($isLastInGroup) {
                        $docCats[$ck] = round($groupCats[$ck] - $runningCats[$ck], 2);
                    } else {
                        $val = round($groupCats[$ck] * $shareRatio, 2);
                        $docCats[$ck] = $val;
                        $runningCats[$ck] += $val;
                    }
                }
                $docAllocatedTotal = round(array_sum($docCats), 2);
                $docCats['total_bahan_nilai'] = $docAllocatedTotal;

                $perDoc[$gDoc->produksi_id] = [
                    'bppb_nilai'      => $docAllocatedTotal,
                    'bppb_full_nilai' => round($groupTotal, 2),
                    'is_shared_bppb'  => $groupCount > 1,
                    'bppb_share_pct'  => round($shareRatio * 100, 2),
                    'categories'      => $docCats,
                ];
            }
        }

        foreach ($noBppbDocs as $nDoc) {
            $docCats = [
                'singkong_nilai'     => (float) $nDoc->singkong_nilai,
                'minyak_nilai'       => (float) $nDoc->minyak_nilai,
                'bumbu_nilai'        => (float) $nDoc->bumbu_nilai,
                'karton_baru_nilai'  => (float) $nDoc->karton_baru_nilai,
                'karton_bekas_nilai' => (float) $nDoc->karton_bekas_nilai,
                'plastik_hd_nilai'   => (float) $nDoc->plastik_hd_nilai,
                'lakban_besar_nilai' => (float) $nDoc->lakban_besar_nilai,
                'lakban_kecil_nilai' => (float) $nDoc->lakban_kecil_nilai,
                'tali_rafia_nilai'   => (float) $nDoc->tali_rafia_nilai,
            ];
            $sumCats = round(array_sum($docCats), 2);
            if ($sumCats <= 0 && (float) $nDoc->total_bahan_nilai > 0) {
                $docCats['bumbu_nilai'] = (float) $nDoc->total_bahan_nilai;
                $sumCats = (float) $nDoc->total_bahan_nilai;
            }
            $docCats['total_bahan_nilai'] = $sumCats;

            foreach ($catKeys as $ck) {
                $totals[$ck] += $docCats[$ck];
            }
            $totals['total_bahan_nilai'] += $sumCats;

            $perDoc[$nDoc->produksi_id] = [
                'bppb_nilai'      => $sumCats,
                'bppb_full_nilai' => $sumCats,
                'is_shared_bppb'  => false,
                'bppb_share_pct'  => 100.0,
                'categories'      => $docCats,
            ];
        }

        return [
            'pemakaian_items'   => $pemakaianItems,
            'unique_bppb_nos'   => $uniqueBppbNos,
            'singkong_qty_bppb' => $singkongQtyBppb,
            'totals'            => $totals,
            'per_doc'           => $perDoc,
        ];
    }

    /**
     * Simpan Lembar Kalkulasi HPP Produksi per Dokumen SPK (Tahap 3),
     * lalu otomatis mengakumulasi / memperbarui 1 Jurnal Harian HPP_WIP untuk tanggal & entitas tersebut.
     */
    public function saveHppCalculation(int $produksiId, array $data, string $userId): DatProduksiHdr
    {
        return DB::transaction(function () use ($produksiId, $data, $userId) {
            $primaryProd = DatProduksiHdr::with(['outputs.barang', 'gudang', 'pemakaianBahan.details'])
                ->findOrFail($produksiId);

            $targetDate = $primaryProd->produksi_tgl ? Carbon::parse($primaryProd->produksi_tgl)->format('Y-m-d') : date('Y-m-d');
            $entitasCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($primaryProd->lokasi_pabrik, $primaryProd->gudang);

            $wipDoc = (float) ($primaryProd->total_wip_qty ?: ($primaryProd->outputs ? $primaryProd->outputs->sum('qty_kg') : 0));
            $wipSafe = $wipDoc > 0 ? $wipDoc : 1;

            // Update komponen Bahan dari input form (sudah ter-deduplikasi proporsional jika BPPB berbagi)
            $materialFields = [
                'singkong_nilai', 'minyak_nilai', 'bumbu_nilai',
                'karton_baru_nilai', 'karton_bekas_nilai', 'plastik_hd_nilai',
                'lakban_besar_nilai', 'lakban_kecil_nilai', 'tali_rafia_nilai',
            ];
            foreach ($materialFields as $mf) {
                if (isset($data[$mf])) {
                    $primaryProd->{$mf} = round((float) $data[$mf], 2);
                }
            }
            $docTotalBahan = round(
                (float) $primaryProd->singkong_nilai + (float) $primaryProd->minyak_nilai + (float) $primaryProd->bumbu_nilai +
                (float) $primaryProd->karton_baru_nilai + (float) $primaryProd->karton_bekas_nilai + (float) $primaryProd->plastik_hd_nilai +
                (float) $primaryProd->lakban_besar_nilai + (float) $primaryProd->lakban_kecil_nilai + (float) $primaryProd->tali_rafia_nilai,
                2
            );
            $primaryProd->total_bahan_nilai = $docTotalBahan;

            // Update Utilitas Gas CNG (milik SPK ini)
            $cngMmbtu = (float) ($data['cng_mmbtu'] ?? 0);
            $cngTarifUsd = (float) ($data['cng_tarif_usd'] ?? 14.50);
            $cngKursJisdor = (float) ($data['cng_kurs_jisdor'] ?? 18103.00);
            $cngTarif = (float) ($data['cng_tarif'] ?? round($cngTarifUsd * $cngKursJisdor, 2));
            $docCngNilai = round((float) ($data['cng_nilai'] ?? round($cngMmbtu * $cngTarif)), 2);

            $primaryProd->cng_mmbtu = $cngMmbtu;
            if (isset($data['cng_nm3']) && is_numeric($data['cng_nm3'])) {
                $primaryProd->cng_nm3 = round((float) $data['cng_nm3'], 3);
            }
            $primaryProd->cng_tarif_usd = $cngTarifUsd;
            $primaryProd->cng_kurs_jisdor = $cngKursJisdor;
            $primaryProd->cng_tarif = $cngTarif;
            $primaryProd->cng_nilai = $docCngNilai;

            // Update Tenaga Kerja (milik SPK ini)
            $tkJumlah = (int) ($data['tk_jumlah_org'] ?? 0);
            $tkTotal = round((float) ($data['tk_total_nilai'] ?? 0), 2);
            $primaryProd->tk_jumlah_org = $tkJumlah;
            $primaryProd->tk_total_nilai = $tkTotal;
            $primaryProd->tk_langsung_org = (int) ($data['tk_langsung_org'] ?? $tkJumlah);
            $primaryProd->tk_tidak_langsung_org = (int) ($data['tk_tidak_langsung_org'] ?? 0);
            $primaryProd->tk_tarif_per_org = $tkJumlah > 0 ? round($tkTotal / $tkJumlah, 2) : 0;

            $docTotalBiaya = round($docTotalBahan + $docCngNilai + $tkTotal + (float) ($primaryProd->total_overhead_nilai ?? 0), 2);
            $docHppPerKg = round($docTotalBiaya / $wipSafe, 2);

            $primaryProd->total_biaya_produksi = $docTotalBiaya;
            $primaryProd->hpp_per_kg = $docHppPerKg;
            $primaryProd->hpp_finalized_at = now();
            $primaryProd->hpp_finalized_by = $userId;

            $auditTag = "[HPP FINAL " . date('d/m/Y H:i') . " oleh " . $userId . "]";
            if (!empty($data['catatan_hpp'])) {
                $primaryProd->catatan_txt = trim(($primaryProd->catatan_txt ? $primaryProd->catatan_txt . "\n" : '') . $auditTag . ": " . $data['catatan_hpp']);
            } else {
                $primaryProd->catatan_txt = trim(($primaryProd->catatan_txt ? $primaryProd->catatan_txt . "\n" : '') . $auditTag);
            }
            $primaryProd->updated_by = $userId;
            $primaryProd->version_no = ((int) ($primaryProd->version_no ?? 1)) + 1;
            $primaryProd->save();

            // Update harga satuan pada outputs milik SPK ini + rekonsiliasi penuh dengan Total Biaya & DatStokBatch
            $customOutputPrices = $data['output_hpp'] ?? [];
            if ($primaryProd->outputs && $primaryProd->outputs->isNotEmpty()) {
                $provisionalHpps = [];
                $provisionalSum = 0.0;
                $eligibleQtySum = 0.0;

                foreach ($primaryProd->outputs as $out) {
                    $qtyKg = (float) ($out->qty_kg > 0 ? $out->qty_kg : $out->qty_hasil);
                    $nmUpper = strtoupper((string) ($out->barang?->barang_nm ?? ''));
                    $cdUpper = strtoupper((string) ($out->barang?->barang_cd ?? $out->kategori_output ?? ''));
                    $isPureAfkir = str_contains($cdUpper, 'AFK') || str_contains($nmUpper, 'AFKIR');

                    if (isset($customOutputPrices[$out->output_id]) && is_numeric($customOutputPrices[$out->output_id])) {
                        $itemHpp = max(0.0, (float) $customOutputPrices[$out->output_id]);
                    } else {
                        $itemHpp = ($isPureAfkir && $primaryProd->outputs->count() > 1) ? 0.0 : $docHppPerKg;
                    }

                    $provisionalHpps[$out->output_id] = $itemHpp;
                    $provisionalSum += ($qtyKg * $itemHpp);
                    if (!$isPureAfkir) {
                        $eligibleQtySum += $qtyKg;
                    }
                }

                // Rekonsiliasi proporsional jika input output_hpp belum menyertakan komponen biaya terbaru
                $tolerance = max(150.0, round($docTotalBiaya * 0.002, 2));
                if ($docTotalBiaya > 0 && abs($provisionalSum - $docTotalBiaya) > $tolerance) {
                    if ($provisionalSum > 0) {
                        $scale = $docTotalBiaya / $provisionalSum;
                        foreach ($provisionalHpps as $oid => $hppVal) {
                            $provisionalHpps[$oid] = round($hppVal * $scale, 2);
                        }
                    } else {
                        $baseQty = $eligibleQtySum > 0 ? $eligibleQtySum : $wipSafe;
                        $fallbackHpp = round($docTotalBiaya / $baseQty, 2);
                        foreach ($primaryProd->outputs as $out) {
                            $nmUpper = strtoupper((string) ($out->barang?->barang_nm ?? ''));
                            $cdUpper = strtoupper((string) ($out->barang?->barang_cd ?? $out->kategori_output ?? ''));
                            $isPureAfkir = str_contains($cdUpper, 'AFK') || str_contains($nmUpper, 'AFKIR');
                            $provisionalHpps[$out->output_id] = ($eligibleQtySum > 0 && $isPureAfkir) ? 0.0 : $fallbackHpp;
                        }
                    }
                }

                $runningTotalNilai = 0.0;
                $anchorOut = null;
                $anchorPriority = -1.0;

                foreach ($primaryProd->outputs as $out) {
                    $qtyKg = (float) ($out->qty_kg > 0 ? $out->qty_kg : $out->qty_hasil);
                    $itemHpp = round((float) ($provisionalHpps[$out->output_id] ?? $docHppPerKg), 2);
                    $rowNilai = round($qtyKg * $itemHpp, 2);

                    $out->hpp_satuan = $itemHpp;
                    $out->total_nilai = $rowNilai;
                    $out->updated_by = $userId;
                    $runningTotalNilai += $rowNilai;

                    $cdUpper = strtoupper((string) ($out->barang?->barang_cd ?? $out->kategori_output ?? ''));
                    $nmUpper = strtoupper((string) ($out->barang?->barang_nm ?? ''));
                    $isByProduct = str_contains($cdUpper, 'BRK') || str_contains($nmUpper, 'BERKO')
                        || str_contains($cdUpper, 'LGT') || str_contains($nmUpper, 'LENGKET')
                        || str_contains($cdUpper, 'RMH') || str_contains($nmUpper, 'REMAHAN');
                    $priority = $rowNilai + (!$isByProduct && $rowNilai > 0 ? 1e12 : 0);

                    if ($qtyKg > 0 && $priority > $anchorPriority) {
                        $anchorPriority = $priority;
                        $anchorOut = $out;
                    }
                }

                $residual = round($docTotalBiaya - $runningTotalNilai, 2);
                if ($anchorOut && abs($residual) > 0.001 && abs($residual) <= 500.0) {
                    $anchorOut->total_nilai = round((float) $anchorOut->total_nilai + $residual, 2);
                }

                foreach ($primaryProd->outputs as $out) {
                    $out->save();
                    $this->syncOutputBatchValuation($primaryProd, $out, $userId);
                }
            }

            // Otomatis rekap & perbarui 1 Jurnal HPP_WIP Harian (menjumlahkan seluruh SPK entitas yang sudah final hari ini)
            $this->syncDailyConsolidatedJournalHppWip($targetDate, $entitasCd, Auth::user(), $userId);

            return $primaryProd->fresh();
        });
    }

    /**
     * Terbitkan atau perbarui 1 Jurnal Umum HPP_WIP Harian per entitas dari Master Perusahaan.
     */
    public function syncDailyConsolidatedJournalHppWip(
        string $targetDate,
        bool|string $entityOrIsBmb,
        ?\App\Models\User $userObj = null,
        ?string $userId = null
    ): ?\App\Models\Akuntansi\DatJurnalHdr {
        $userObj = $userObj ?? Auth::user();
        $entitasCd = is_bool($entityOrIsBmb)
            ? ($entityOrIsBmb ? 'BMB' : 'MFI')
            : \App\Models\MasterData\MstGudang::normalizeFilterCode((string) $entityOrIsBmb);

        $docQuery = DatProduksiHdr::with('outputs')
            ->whereDate('produksi_tgl', $targetDate)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->where(function ($q) {
                $q->whereNull('produksi_no')->orWhere('produksi_no', 'not like', 'RWK-%');
            });

        \App\Models\MasterData\MstGudang::applyProduksiEntityScope($docQuery, $entitasCd);

        $finalizedDocs = $docQuery->where(function ($q) {
                $q->whereNotNull('hpp_finalized_at')
                  ->orWhereNotNull('jurnal_id');
            })
            ->orderBy('shift_cd', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get();

        $dailyRefNo = "HPP-WIP-{$entitasCd}-" . date('Ymd', strtotime($targetDate));

        // Batalkan jurnal harian sebelumnya (baik ref deterministik harian maupun ref_no dokumen lama)
        $refsToVoid = [$dailyRefNo];
        $linkedJurnalIds = $finalizedDocs->pluck('jurnal_id')->filter()->unique()->values()->all();
        if (!empty($linkedJurnalIds)) {
            $linkedRefs = \App\Models\Akuntansi\DatJurnalHdr::whereIn('jurnal_id', $linkedJurnalIds)
                ->where('deleted_st', false)
                ->pluck('ref_no')
                ->filter()
                ->all();
            $refsToVoid = array_merge($refsToVoid, $linkedRefs);
        }
        foreach ($finalizedDocs as $d) {
            if (!empty($d->produksi_no)) {
                $refsToVoid[] = $d->produksi_no;
            }
        }
        foreach (array_unique($refsToVoid) as $ref) {
            $this->jurnalService->batalkanJurnal((string) $ref, $userObj);
        }

        if ($finalizedDocs->isEmpty()) {
            return null;
        }

        $dailySingkong = round((float) $finalizedDocs->sum('singkong_nilai'), 2);
        $dailyTotalBahan = round((float) $finalizedDocs->sum('total_bahan_nilai'), 2);
        $dailyPenolong = max(0.0, round($dailyTotalBahan - $dailySingkong, 2));
        $dailyGas = round((float) $finalizedDocs->sum('cng_nilai'), 2);
        $dailyTk = round((float) $finalizedDocs->sum('tk_total_nilai'), 2);
        $dailyOverhead = round((float) $finalizedDocs->sum('total_overhead_nilai'), 2);
        $dailyGrandTotal = round($dailySingkong + $dailyPenolong + $dailyGas + $dailyTk + $dailyOverhead, 2);

        if ($dailyGrandTotal <= 0) {
            foreach ($finalizedDocs as $doc) {
                $doc->update(['jurnal_id' => null]);
            }
            return null;
        }

        $totalWipFinalKg = (float) $finalizedDocs->sum(fn ($d) => (float) ($d->total_wip_qty ?: ($d->outputs ? $d->outputs->sum('qty_kg') : 0)));
        $tglFormat = Carbon::parse($targetDate)->format('d/m/Y');
        $totalKgStr = number_format($totalWipFinalKg, 2, ',', '.');
        $spkListStr = $finalizedDocs->pluck('produksi_no')->implode(', ');
        $spkCount = $finalizedDocs->count();
        $shiftListStr = $finalizedDocs->pluck('shift_cd')->filter()->unique()->implode(', ') ?: '-';
        $liniListStr = $finalizedDocs->pluck('lini_produksi')->filter()->unique()->implode(', ') ?: 'Produksi WIP';

        $keteranganJurnal = $this->pengaturanJurnalService->renderTemplate(
            'HPP_WIP_TEMPLATE_KET',
            'Biaya Produksi & HPP WIP {entitas} ({tgl}) - {jml_spk} SPK ({total_kg} kg WIP) [{no_spk}]',
            [
                'tgl'      => $tglFormat,
                'shift'    => $shiftListStr,
                'total_kg' => $totalKgStr,
                'lini'     => $liniListStr,
                'entitas'  => $entitasCd,
                'jml_spk'  => (string) $spkCount,
                'no_spk'   => $spkListStr,
            ]
        );

        $akunWip = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_WIP', '1151');
        $akunBahanBaku = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_BAHAN', '1150');
        $akunBahanPenolong = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_PENOLONG', '1150');
        $akunGas = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_GAS', '2100');
        $akunTk = $this->pengaturanJurnalService->getCoaKode('HPP_WIP_AKUN_TENAGA_KERJA', '2102');
        $akunOverhead = $this->pengaturanJurnalService->getCoaKode(
            'HPP_WIP_AKUN_OVERHEAD',
            $this->pengaturanJurnalService->getCoaKode('HPP_FG_AKUN_OVERHEAD', $akunGas)
        );

        $entriesMap = [
            'HPP_WIP_AKUN_WIP' => [
                'kode_akun'  => $akunWip,
                'debet'      => $dailyGrandTotal,
                'kredit'     => 0,
                'keterangan' => $keteranganJurnal,
            ],
            'HPP_WIP_AKUN_BAHAN' => ($dailySingkong > 0) ? [
                'kode_akun'  => $akunBahanBaku,
                'debet'      => 0,
                'kredit'     => $dailySingkong,
                'keterangan' => $keteranganJurnal,
            ] : null,
            'HPP_WIP_AKUN_PENOLONG' => ($dailyPenolong > 0) ? [
                'kode_akun'  => $akunBahanPenolong,
                'debet'      => 0,
                'kredit'     => $dailyPenolong,
                'keterangan' => $keteranganJurnal,
            ] : null,
            'HPP_WIP_AKUN_GAS' => ($dailyGas > 0) ? [
                'kode_akun'  => $akunGas,
                'debet'      => 0,
                'kredit'     => $dailyGas,
                'keterangan' => $keteranganJurnal,
            ] : null,
            'HPP_WIP_AKUN_TENAGA_KERJA' => ($dailyTk > 0) ? [
                'kode_akun'  => $akunTk,
                'debet'      => 0,
                'kredit'     => $dailyTk,
                'keterangan' => $keteranganJurnal,
            ] : null,
            'HPP_WIP_AKUN_OVERHEAD' => ($dailyOverhead > 0) ? [
                'kode_akun'  => $akunOverhead,
                'debet'      => 0,
                'kredit'     => $dailyOverhead,
                'keterangan' => $keteranganJurnal,
            ] : null,
        ];

        $entries = $this->pengaturanJurnalService->orderEntries('HPP_WIP', $entriesMap);

        $jurnal = $this->jurnalService->catatJurnal(
            'HPP_WIP',
            $targetDate,
            $dailyRefNo,
            $finalizedDocs->first()->produksi_id,
            $keteranganJurnal,
            $entries,
            $userObj
        );

        foreach ($finalizedDocs as $doc) {
            $doc->update([
                'jurnal_id' => $jurnal->jurnal_id,
            ]);
        }

        return $jurnal;
    }

    /**
     * Sinkronkan Jurnal HPP WIP ketika ada koreksi kuantitas/biaya setelah finalisasi.
     * Mendelegasikan ke rekap 1 jurnal harian per entitas agar Jurnal Umum tetap konsisten 1 entri/hari.
     */
    public function syncJournalHppWip(DatProduksiHdr $produksi, ?string $userId = null): ?\App\Models\Akuntansi\DatJurnalHdr
    {
        $targetDate = $produksi->produksi_tgl ? Carbon::parse($produksi->produksi_tgl)->format('Y-m-d') : date('Y-m-d');
        $entitasCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($produksi->lokasi_pabrik, $produksi->gudang);

        return $this->syncDailyConsolidatedJournalHppWip($targetDate, $entitasCd, Auth::user(), $userId);
    }

    /**
     * Sinkronkan harga_satuan pada DatStokBatch sesuai gudang entitas SPK dan rata-rata tertimbang
     * apabila satu batch harian (DD MM YYYY) diisi oleh lebih dari satu shift/lini di gudang yang sama.
     */
    protected function syncOutputBatchValuation(DatProduksiHdr $produksi, DatProduksiDtl $out, string $userId): void
    {
        $batchNo = trim((string) ($out->batch_no ?? ''));
        if ($batchNo === '' || in_array(strtoupper($batchNo), ['-', 'BELUM TERBIT', 'PENDING'], true) || empty($out->barang_id)) {
            return;
        }

        $gudangId = (int) ($produksi->gudang_id ?? 0);
        $isBmb = in_array(strtoupper(trim((string) $produksi->lokasi_pabrik)), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'], true);

        $peerOutputs = DatProduksiDtl::query()
            ->with('produksi:produksi_id,lokasi_pabrik,gudang_id,deleted_st,status_cd')
            ->where('barang_id', $out->barang_id)
            ->where('batch_no', $batchNo)
            ->where('deleted_st', false)
            ->whereHas('produksi', function ($q) {
                $q->where('deleted_st', false)
                  ->where('status_cd', '!=', 'VOID');
            })
            ->get()
            ->filter(function ($po) use ($isBmb) {
                $pBmb = in_array(strtoupper(trim((string) ($po->produksi?->lokasi_pabrik ?? ''))), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'], true);
                return $pBmb === $isBmb;
            });

        $sumQty = 0.0;
        $sumVal = 0.0;
        foreach ($peerOutputs as $po) {
            $qKg = (float) ($po->qty_kg > 0 ? $po->qty_kg : $po->qty_hasil);
            $hpp = (int) $po->output_id === (int) $out->output_id ? (float) $out->hpp_satuan : (float) $po->hpp_satuan;
            if ($qKg > 0 && $hpp > 0) {
                $sumQty += $qKg;
                $sumVal += ($qKg * $hpp);
            }
        }

        $effectivePrice = $sumQty > 0
            ? round($sumVal / $sumQty, 4)
            : round((float) $out->hpp_satuan, 4);

        $baseQuery = DatStokBatch::where('barang_id', $out->barang_id)
            ->where('batch_no', $batchNo)
            ->where('deleted_st', false);

        if ($gudangId > 0) {
            $updated = (clone $baseQuery)->where('gudang_id', $gudangId)->update([
                'harga_satuan' => $effectivePrice,
                'updated_by'   => $userId,
            ]);
            if ($updated > 0) {
                return;
            }
        }

        // Fallback ke gudang milik entitas yang sama (MFI vs BMB) agar tidak pernah menimpa entitas lain
        $entityGudangIds = DB::table('mst_gudang')
            ->get(['gudang_id', 'gudang_cd', 'gudang_nm'])
            ->filter(function ($g) use ($isBmb) {
                $cd = strtoupper(trim((string) ($g->gudang_cd ?? '')));
                $nm = strtoupper(trim((string) ($g->gudang_nm ?? '')));
                $gIsBmb = str_contains($cd, 'BMB') || str_contains($nm, 'BAHTERA') || str_contains($nm, 'BMB');
                return $gIsBmb === $isBmb;
            })
            ->pluck('gudang_id')
            ->all();

        if (!empty($entityGudangIds)) {
            (clone $baseQuery)->whereIn('gudang_id', $entityGudangIds)->update([
                'harga_satuan' => $effectivePrice,
                'updated_by'   => $userId,
            ]);
        }
    }

    /**
     * Mengambil struktur data HPP Terpadu End-to-End (Hulu ke Hilir)
     * Mengaitkan Dokumen Dapur (SPK Fisik & WIP) dengan seluruh turunan Pengemasan (Finish Goods).
     *
     * @param int    $produksiId
     * @param string $scope 'spk' (1 SPK tunggal) atau 'harian' (konsolidasi seluruh SPK pada tanggal & entitas yang sama)
     * @return array
     */
    public function getHppTerpaduData(int $produksiId, string $scope = 'spk'): array
    {
        $produksi = DatProduksiHdr::with([
            'pemakaianBahan.details.barang.satuanDasar',
            'gudang',
            'outputs.barang.satuanDasar',
            'packagings' => function ($q) {
                $q->where('deleted_st', false)
                  ->where('status_cd', '!=', 'VOID')
                  ->with([
                      'barangJadi.satuanDasar',
                      'gudang',
                      'details.barang.satuanDasar'
                  ])
                  ->orderBy('pack_tgl', 'asc')
                  ->orderBy('pack_id', 'asc');
            }
        ])
        ->where('deleted_st', false)
        ->findOrFail($produksiId);

        $currentPabrikCd = strtoupper(trim((string) ($produksi->lokasi_pabrik ?? 'MFI')));
        $currentIsBmb = in_array($currentPabrikCd, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);

        $allSiblings = DatProduksiHdr::where('produksi_tgl', $produksi->produksi_tgl)
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'VOID')
            ->orderBy('shift_cd', 'asc')
            ->orderBy('produksi_id', 'asc')
            ->get()
            ->filter(function ($s) use ($currentIsBmb) {
                $p = strtoupper(trim((string) ($s->lokasi_pabrik ?? 'MFI')));
                $isBmb = in_array($p, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
                return $isBmb === $currentIsBmb;
            })
            ->values();

        $isDailyScope = ($scope === 'harian') && ($allSiblings->count() > 1);
        $targetDocs = $isDailyScope ? $allSiblings : collect([$produksi]);

        if ($isDailyScope) {
            $targetDocs->load([
                'pemakaianBahan.details.barang.satuanDasar',
                'gudang',
                'outputs.barang.satuanDasar',
                'packagings' => function ($q) {
                    $q->where('deleted_st', false)
                      ->where('status_cd', '!=', 'VOID')
                      ->with([
                          'barangJadi.satuanDasar',
                          'gudang',
                          'details.barang.satuanDasar',
                      ])
                      ->orderBy('pack_tgl', 'asc')
                      ->orderBy('pack_id', 'asc');
                },
            ]);
        }

        // 1. Ekstraksi Bahan Baku Dapur (BPPB) dengan deduplikasi pakai_id bila ada SPK berbagi BPPB
        //    serta konsolidasi baris dengan (barang_cd, batch_no, harga_satuan) yang sama.
        $bahanBakuMap = [];
        $totalBahanNilai = 0.0;
        $seenPakaiIds = [];
        $bppbNumbers = [];

        foreach ($targetDocs as $doc) {
            if ($doc->pemakaianBahan && $doc->pemakaianBahan->details) {
                $pakaiId = (int) ($doc->pakai_id ?? $doc->pemakaianBahan->pakai_id ?? 0);
                if ($pakaiId > 0 && in_array($pakaiId, $seenPakaiIds, true)) {
                    continue;
                }
                if ($pakaiId > 0) {
                    $seenPakaiIds[] = $pakaiId;
                }
                if (!empty($doc->pemakaianBahan->pakai_no)) {
                    $bppbNumbers[] = $doc->pemakaianBahan->pakai_no;
                }

                foreach ($doc->pemakaianBahan->details as $dtl) {
                    if ($dtl->deleted_st) continue;
                    $barangCd = $dtl->barang?->barang_cd ?? '-';
                    $nm = $dtl->barang?->barang_nm ?? 'Bahan';
                    $batchNo = $dtl->batch_no ?? '-';
                    $qty = (float) $dtl->qty_keluar;
                    $harga = (float) $dtl->harga_satuan;
                    $subtotal = (float) ($dtl->total_harga ?: ($qty * $harga));
                    $totalBahanNilai += $subtotal;

                    // Kategori bahan dari jenis barang atau fallback ringan
                    $jenisNm = $dtl->barang?->jenisBarang?->jenis_barang_nm;
                    $kategori = $jenisNm ?: 'Bumbu & Penolong';

                    $groupKey = strtoupper(trim($barangCd)) . '|' . strtoupper(trim($batchNo)) . '|' . number_format($harga, 4, '.', '');
                    if (isset($bahanBakuMap[$groupKey])) {
                        $bahanBakuMap[$groupKey]['qty'] += $qty;
                        $bahanBakuMap[$groupKey]['subtotal'] += $subtotal;
                    } else {
                        $bahanBakuMap[$groupKey] = [
                            'barang_cd'    => $barangCd,
                            'barang_nm'    => $nm,
                            'kategori'     => $kategori,
                            'batch_no'     => $batchNo,
                            'qty'          => $qty,
                            'satuan'       => $dtl->barang?->satuanDasar?->satuan_nm ?? 'kg',
                            'harga_satuan' => $harga,
                            'subtotal'     => $subtotal,
                        ];
                    }
                }
            }
        }
        $bahanBakuItems = array_values($bahanBakuMap);
        $bppbNumbers = array_values(array_unique(array_filter($bppbNumbers)));

        // 2. Operasional Dapur (Gas CNG & Upah Tenaga Kerja Regu)
        $cngNilai = (float) $targetDocs->sum('cng_nilai');
        $upahDapurNilai = (float) $targetDocs->sum('tk_total_nilai');
        $totalDapurNilai = (float) $targetDocs->sum('total_biaya_produksi');
        if ($totalDapurNilai <= 0) {
            $totalDapurNilai = $totalBahanNilai + $cngNilai + $upahDapurNilai;
        }

        // 3. Output Curah Masak Dapur & Pelacakan Pemakaian di Kemasan
        $outputsList = [];
        $totalWipKgProduced = 0.0;
        $uniquePackagingsMap = [];

        foreach ($targetDocs as $doc) {
            foreach ($doc->packagings as $pkg) {
                if (!isset($uniquePackagingsMap[$pkg->pack_id])) {
                    $uniquePackagingsMap[$pkg->pack_id] = $pkg;
                }
            }

            foreach ($doc->outputs as $out) {
                if ($out->deleted_st) continue;
                $outId = $out->output_id;
                $barangId = $out->barang_id;
                $outKg = (float) $out->qty_kg;
                $hppPerKg = (float) ($out->hpp_satuan ?: $doc->hpp_per_kg);
                $subtotalOut = (float) ($out->total_nilai ?: ($outKg * $hppPerKg));
                $totalWipKgProduced += $outKg;

                // Hitung berapa kg output ini yang sudah diambil oleh dokumen pengemasan SPK terkait
                $consumedKg = 0.0;
                $consumedInPackagings = [];

                foreach ($doc->packagings as $pkg) {
                    foreach ($pkg->details as $pDtl) {
                        if ($pDtl->deleted_st) continue;
                        if (strtoupper($pDtl->kategori_bahan) === 'WIP') {
                            if ($pDtl->barang_id == $barangId || $doc->outputs->count() === 1) {
                                $taken = (float) $pDtl->qty_aktual;
                                $consumedKg += $taken;
                                $consumedInPackagings[] = [
                                    'pack_id'  => $pkg->pack_id,
                                    'pack_no'  => $pkg->pack_no,
                                    'fg_nm'    => $pkg->barangJadi?->barang_nm ?? 'Barang Jadi',
                                    'qty_kg'   => $taken,
                                ];
                            }
                        }
                    }
                }

                $remainingKg = max(0, $outKg - $consumedKg);

                $outGrade = strtoupper(trim((string) ($out->grade_cd ?: ($out->barang?->grade_cd ?? ''))));
                $outKat = strtoupper(trim((string) ($out->kategori_output ?? '')));
                $outNm = strtoupper(trim((string) ($out->barang?->barang_nm ?? '')));
                if ($outGrade === '') {
                    $outGrade = ($outKat === 'AFKIR') ? 'AFKIR' : (($outKat === 'HOLD') ? 'HOLD' : (($outKat === 'KW2' || str_contains($outNm, 'KW 2') || str_contains($outNm, 'KW2')) ? 'KW2' : 'RILIS'));
                }

                $outputsList[] = [
                    'output_id'       => $outId,
                    'produksi_id'     => $doc->produksi_id,
                    'spk_no'          => $doc->produksi_no,
                    'shift_cd'        => strtoupper((string) ($doc->shift_cd ?: 'A')),
                    'barang_id'       => $barangId,
                    'barang_nm'       => $out->barang?->barang_nm ?? ($out->kategori_output === 'berko' ? 'Keripik Berko' : 'Keripik Curah Utama'),
                    'kategori_output' => $out->kategori_output,
                    'grade_cd'        => $outGrade,
                    'batch_no'        => $out->batch_no ?? $doc->batch_wip_no,
                    'qty_kg'          => $outKg,
                    'hpp_per_kg'      => $hppPerKg,
                    'subtotal_nilai'  => $subtotalOut,
                    'consumed_kg'     => $consumedKg,
                    'remaining_kg'    => $remainingKg,
                    'consumed_in'     => $consumedInPackagings,
                    'is_fully_packed' => $remainingKg <= 0.05,
                ];
            }
        }

        // 4. Detail Turunan Pengemasan (Packagings) unik
        $packagingBranches = [];
        $totalBiayaKemasKumulatif = 0.0; // Total HPP Barang Jadi (FG) = WIP Terpakai + Tambahan Kemas
        $totalBiayaTambahanKemas = 0.0;  // Murni tambahan biaya tahap 2 (Kemasan + Upah Packing + Lainnya, TANPA WIP)
        $totalWipTerpakaiNilai = 0.0;
        $totalHasilKartonKumulatif = 0.0;
        $totalHasilPcsKumulatif = 0.0;

        foreach ($uniquePackagingsMap as $pkg) {
            $packTotalBiaya = (float) $pkg->total_biaya_produksi;
            $packWipNilai = (float) $pkg->total_biaya_wip;
            $packTambahanNilai = (float) ($pkg->total_biaya_kemasan + $pkg->total_biaya_tenaga_kerja + $pkg->total_biaya_lain);
            if ($packTambahanNilai <= 0 && $packTotalBiaya > $packWipNilai) {
                $packTambahanNilai = $packTotalBiaya - $packWipNilai;
            }

            $totalBiayaKemasKumulatif += $packTotalBiaya;
            $totalBiayaTambahanKemas += $packTambahanNilai;
            $totalWipTerpakaiNilai += $packWipNilai;
            $totalHasilKartonKumulatif += (float) $pkg->hasil_karton_qty;
            $totalHasilPcsKumulatif += (float) $pkg->hasil_pcs_qty;

            // Rincian WIP yang diambil
            $wipTaken = [];
            $kemasanMaterials = [];
            foreach ($pkg->details as $pDtl) {
                if ($pDtl->deleted_st) continue;
                $isWip = strtoupper($pDtl->kategori_bahan) === 'WIP';
                $itemData = [
                    'barang_cd'      => $pDtl->barang?->barang_cd ?? '-',
                    'barang_nm'      => $pDtl->barang?->barang_nm ?? ($isWip ? 'Curah WIP' : 'Bahan Kemas'),
                    'batch_no'       => $pDtl->batch_no ?? '-',
                    'kategori_bahan' => strtoupper((string) ($pDtl->kategori_bahan ?? ($isWip ? 'WIP' : 'KEMASAN'))),
                    'is_kw2'         => strtoupper((string) ($pDtl->barang?->grade_cd ?? '')) === 'KW2'
                        || str_starts_with(strtoupper((string) ($pDtl->batch_no ?? '')), 'RWK-')
                        || str_contains(strtoupper((string) ($pDtl->barang?->barang_nm ?? '')), 'KW 2'),
                    'qty'            => (float) $pDtl->qty_aktual,
                    'satuan'         => $pDtl->satuan_cd ?: ($pDtl->barang?->satuanDasar?->satuan_nm ?? ($isWip ? 'kg' : 'pcs')),
                    'harga_satuan'   => (float) $pDtl->harga_satuan,
                    'subtotal_nilai' => (float) $pDtl->subtotal_nilai,
                ];
                if ($isWip) {
                    $wipTaken[] = $itemData;
                } else {
                    $kemasanMaterials[] = $itemData;
                }
            }

            $packagingBranches[] = [
                'pack_id'                  => $pkg->pack_id,
                'pack_no'                  => $pkg->pack_no,
                'pack_tgl'                 => $pkg->pack_tgl,
                'shift'                    => $pkg->shift,
                'operator_nama'            => $pkg->operator_nama,
                'barang_jadi_cd'           => $pkg->barangJadi?->barang_cd ?? '-',
                'barang_jadi_nm'           => $pkg->barangJadi?->barang_nm ?? 'Produk Jadi (FG)',
                'batch_no'                 => $pkg->batch_no,
                'expired_tgl'              => $pkg->expired_tgl,
                'target_karton_qty'        => (float) $pkg->target_karton_qty,
                'hasil_karton_qty'         => (float) $pkg->hasil_karton_qty,
                'hasil_pack_qty'           => (float) $pkg->hasil_pack_qty,
                'hasil_pcs_qty'            => (float) $pkg->hasil_pcs_qty,
                'total_biaya_wip'          => (float) $pkg->total_biaya_wip,
                'total_biaya_kemasan'      => (float) $pkg->total_biaya_kemasan,
                'total_biaya_tenaga_kerja' => (float) $pkg->total_biaya_tenaga_kerja,
                'total_biaya_lain'         => (float) $pkg->total_biaya_lain,
                'total_biaya_produksi'     => $packTotalBiaya,
                'hpp_per_karton'           => (float) $pkg->hpp_per_karton,
                'hpp_per_pcs'              => (float) $pkg->hpp_per_pcs,
                'is_hpp_final'             => (bool) $pkg->is_hpp_final,
                'wip_taken'                => $wipTaken,
                'kemasan_materials'        => $kemasanMaterials,
                'jumlah_personil'          => (int) $pkg->jumlah_personil,
            ];
        }

        $siblingSpks = $allSiblings->map(function ($s) use ($produksiId, $allSiblings, $isDailyScope) {
            $isFinal = ($s->hpp_finalized_at !== null) || ($s->jurnal_id !== null);
            $pabrikCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($s->lokasi_pabrik, $s->gudang);
            $isBmb = $pabrikCd === 'BMB';
            $rawLini = strtoupper($s->lini_produksi ?? '');
            $isIfm = str_contains($rawLini, 'IFM') || str_contains($rawLini, 'IFL') || str_contains($rawLini, 'INDOFOOD');
            $lineBase = trim((string) ($s->lini_produksi ?? '')) ?: 'Produksi Reguler';

            $sameLineShift = $allSiblings->filter(function ($x) use ($s) {
                return strtoupper($x->lini_produksi ?? '') === strtoupper($s->lini_produksi ?? '')
                    && strtoupper($x->shift_cd ?? '') === strtoupper($s->shift_cd ?? '');
            })->values();

            $lineTitle = $lineBase . ' (Shift ' . strtoupper($s->shift_cd ?: 'A') . ')';
            if ($sameLineShift->count() > 1) {
                $subIdx = $sameLineShift->search(fn($x) => $x->produksi_id === $s->produksi_id);
                $lineTitle = $lineBase . ' (Shift ' . strtoupper($s->shift_cd ?: 'A') . ' #' . ($subIdx + 1) . ')';
            }

            return [
                'produksi_id'          => $s->produksi_id,
                'produksi_no'          => $s->produksi_no,
                'shift_cd'             => $s->shift_cd,
                'lini_produksi'        => $s->lini_produksi ?: 'PRODUKSI MANUAL',
                'line_title'           => $lineTitle,
                'is_ifm'               => $isIfm,
                'lokasi_pabrik'        => $pabrikCd,
                'pabrik_nm'            => trim((string) ($s->gudang?->gudang_nm ?? '')) ?: ($isBmb ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry'),
                'total_wip_qty'        => (float) $s->total_wip_qty,
                'batch_wip_no'         => $s->batch_wip_no,
                'total_biaya_produksi' => (float) $s->total_biaya_produksi,
                'hpp_per_kg'           => (float) $s->hpp_per_kg,
                'is_hpp_final'         => $isFinal,
                'is_current'           => !$isDailyScope && ((int) $s->produksi_id === (int) $produksiId),
            ];
        })->toArray();

        $totalSisaWipNilai = 0.0;
        foreach ($outputsList as $oItem) {
            if (!empty($oItem['remaining_kg']) && $oItem['remaining_kg'] > 0) {
                $totalSisaWipNilai += round($oItem['remaining_kg'] * $oItem['hpp_per_kg'], 2);
            }
        }

        // Hitung rendemen & label gabungan harian saat mode scope=harian
        $rendemenPersen = (float) $produksi->rendemen_persen;
        $rendemenKulit = (float) $produksi->rendemen_kulit_persen;
        $rendemenKupas = (float) $produksi->rendemen_kupas_persen;
        $dailyShiftLabel = strtoupper((string) ($produksi->shift_cd ?: 'A'));
        $dailyLiniLabel = $produksi->lini_produksi ?: 'PRODUKSI MANUAL';

        if ($isDailyScope) {
            $kulitRendList = [];
            $kupasRendList = [];
            foreach ($targetDocs as $td) {
                $rKulit = (float) ($td->kulitan_qty > 0 ? $td->kulitan_qty : $td->singkong_qty);
                $rWip = (float) ($td->total_wip_qty ?: ($td->outputs ? $td->outputs->sum('qty_kg') : 0));
                if ($rKulit > 0 && $rWip > 0) {
                    $kulitRendList[] = ($rWip / $rKulit) * 100;
                    $rKupas = (float) ($td->kupasan_qty ?? 0);
                    if ($rKupas <= 0 || abs($rKupas - ($rKulit * 0.711)) > 1.0) {
                        $rKupas = round($rKulit * 0.711, 4);
                    }
                    if ($rKupas > 0) {
                        $kupasRendList[] = ($rWip / $rKupas) * 100;
                    }
                }
            }
            $rendemenKulit = !empty($kulitRendList) ? round(array_sum($kulitRendList) / count($kulitRendList), 2) : 0.0;
            $rendemenKupas = !empty($kupasRendList) ? round(array_sum($kupasRendList) / count($kupasRendList), 2) : 0.0;
            $rendemenPersen = $rendemenKulit;

            $shiftCodes = $targetDocs->pluck('shift_cd')->map(fn($x) => strtoupper(trim((string) $x)))->filter()->unique()->values()->all();
            $dailyShiftLabel = !empty($shiftCodes) ? implode(' + ', $shiftCodes) : 'A';
            $liniClean = $targetDocs->map(fn($td) => trim((string) ($td->lini_produksi ?? '')) ?: 'Produksi Reguler')->unique()->values()->all();
            $dailyLiniLabel = !empty($liniClean) ? implode(' & ', $liniClean) : 'Produksi Reguler';
        }

        $dailyAllFinal = collect($siblingSpks)->every(fn($s) => !empty($s['is_hpp_final']));
        $dailyWipTotal = (float) collect($siblingSpks)->sum('total_wip_qty');
        $dailyBiayaTotal = (float) collect($siblingSpks)->where('is_hpp_final', true)->sum('total_biaya_produksi');
        $dailyFinalWipTotal = (float) collect($siblingSpks)->where('is_hpp_final', true)->sum('total_wip_qty');
        $dailyAvgHppPerKg = ($dailyFinalWipTotal > 0 && $dailyBiayaTotal > 0)
            ? round($dailyBiayaTotal / $dailyFinalWipTotal, 2)
            : 0.0;

        return [
            'produksi'                     => $produksi,
            'is_daily_scope'               => $isDailyScope,
            'daily_scope_docs_count'       => $allSiblings->count(),
            'daily_shift_label'            => $dailyShiftLabel,
            'daily_lini_label'             => $dailyLiniLabel,
            'daily_all_final'              => $dailyAllFinal,
            'daily_wip_total'              => $dailyWipTotal,
            'daily_avg_hpp_per_kg'         => $dailyAvgHppPerKg,
            'bppb_numbers'                 => $bppbNumbers,
            'bahan_baku_items'             => $bahanBakuItems,
            'total_bahan_nilai'            => $totalBahanNilai,
            'cng_nilai'                    => $cngNilai,
            'upah_dapur_nilai'             => $upahDapurNilai,
            'total_dapur_nilai'            => $totalDapurNilai,
            'total_wip_kg_produced'        => $totalWipKgProduced,
            'rendemen_persen'              => $rendemenPersen,
            'rendemen_kulit_persen'        => $rendemenKulit,
            'rendemen_kupas_persen'        => $rendemenKupas,
            'singkong_tipe'                => $produksi->singkong_tipe,
            'outputs_list'                 => $outputsList,
            'packaging_branches'           => $packagingBranches,
            'packagingBranches'            => $packagingBranches,
            'sibling_spks'                 => $siblingSpks,
            'total_biaya_kemas_kumulatif'  => $totalBiayaKemasKumulatif,
            'total_biaya_tambahan_kemas'   => $totalBiayaTambahanKemas,
            'total_wip_terpakai_nilai'     => $totalWipTerpakaiNilai,
            'total_sisa_wip_nilai'         => $totalSisaWipNilai,
            'total_hasil_karton_kumulatif' => $totalHasilKartonKumulatif,
            'total_hasil_pcs_kumulatif'    => $totalHasilPcsKumulatif,
            'grand_total_biaya_pabrik'     => $totalDapurNilai + $totalBiayaTambahanKemas,
        ];
    }
}

