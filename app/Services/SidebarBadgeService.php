<?php

namespace App\Services;

use App\Models\Gudang\DatPakaiHdr;
use App\Models\Gudang\DatPoHdr;
use App\Models\Gudang\DatQcInboundHdr;
use App\Models\Gudang\DatTerimaHdr;
use App\Models\Keuangan\DatHutangDtl;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Keuangan\DatKasKeluarHdr;
use App\Models\Keuangan\DatKasMasukHdr;
use App\Models\Penjualan\DatFakturHdr;
use App\Models\Penjualan\DatSoHdr;
use App\Models\Produksi\DatLaporanKemasOperator;
use App\Models\Produksi\DatPackagingHdr;
use App\Models\Produksi\DatProduksiHdr;

class SidebarBadgeService
{
    /**
     * Hitung seluruh antrean dokumen yang belum selesai untuk badge sidebar.
     */
    public static function getCounts(): array
    {
        $billedTerimaIds = DatHutangDtl::where('deleted_st', false)
            ->whereNotNull('terima_id')
            ->pluck('terima_id');

        $bkkDraftJurnal = DatKasKeluarHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id')
            ->count();

        $bkmDraftJurnal = DatKasMasukHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id')
            ->count();

        $fakturDraftJurnal = DatHutangHdr::where('deleted_st', false)
            ->where('status_cd', 'DRAFT')
            ->whereNull('jurnal_id')
            ->count();

        $hppProduksiPending = DatProduksiHdr::where('deleted_st', false)
            ->whereRaw('COALESCE(cng_nilai, 0) <= 0')
            ->whereRaw('COALESCE(tk_total_nilai, 0) <= 0')
            ->whereRaw("COALESCE(catatan_txt, '') NOT LIKE '%[HPP FINAL%'")
            ->whereRaw("COALESCE(catatan_txt, '') NOT LIKE '%HPP Finance%'")
            ->count();

        $hppPackagingPending = DatPackagingHdr::where('deleted_st', false)
            ->where('status_cd', 'POSTED')
            ->where('is_hpp_final', false)
            ->count();

        return [
            'po_pending_approval' => DatPoHdr::where('deleted_st', false)
                ->where('status_cd', 'PENDING_APPROVAL')
                ->count(),
            'unbilled_grn' => DatTerimaHdr::where('deleted_st', false)
                ->where('status_cd', 'COMPLETED')
                ->whereNotIn('terima_id', $billedTerimaIds)
                ->count(),
            'qc_pending' => DatQcInboundHdr::where('deleted_st', false)
                ->where(fn ($q) => $q->whereIn('status_qc', ['SIAP_GUDANG', 'PASSED'])->orWhere('status_uji_goreng', 'MENUNGGU_LAB'))
                ->count(),
            'grn_pending_po' => DatPoHdr::where('deleted_st', false)
                ->whereIn('status_cd', ['APPROVED', 'ORDERED', 'PARTIAL'])
                ->count(),
            'spk_draft' => DatPakaiHdr::where('deleted_st', false)
                ->where('status_st', 'DRAFT')
                ->count(),
            'wip_pending' => DatProduksiHdr::where('deleted_st', false)
                ->whereIn('status_cd', ['DRAFT', 'PENDING_VERIF', 'PARTIAL_VERIF'])
                ->count(),
            'kemas_operator_submitted' => DatPackagingHdr::where('deleted_st', false)
                ->where('status_cd', 'PENDING_VERIF')
                ->count(),
            'hpp_pending' => $hppProduksiPending + $hppPackagingPending,
            'so_pending_ship' => DatSoHdr::where('deleted_st', false)
                ->whereIn('status_cd', ['APPROVED', 'PROCESSING', 'PARTIAL'])
                ->count(),
            'piutang_unpaid' => DatFakturHdr::where('deleted_st', false)
                ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
                ->count(),
            'hutang_unpaid' => DatHutangHdr::where('deleted_st', false)
                ->where('status_cd', '!=', 'DIBATALKAN')
                ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
                ->count(),
            'bkk_draft_jurnal' => $bkkDraftJurnal,
            'bkm_draft_jurnal' => $bkmDraftJurnal,
            'faktur_draft_jurnal' => $fakturDraftJurnal,
            'total_pending_jurnal' => $bkkDraftJurnal + $bkmDraftJurnal + $fakturDraftJurnal,
        ];
    }
}
