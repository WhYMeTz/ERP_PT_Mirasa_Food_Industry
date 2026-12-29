<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Penjualan\DatFakturHdr;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalPiutangController extends Controller
{
    /**
     * Monitoring piutang usaha per customer (hanya lihat)
     */
    public function index(Request $request): View
    {
        $status = $request->input('status') === 'BELUM' ? 'BELUM' : 'LUNAS';

        $rekap = DatFakturHdr::with('customer')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('tgl_jatuh_tempo')
            ->get()
            ->groupBy('customer_id')
            ->map(function ($fakturs) {
                $terbuka = $fakturs->filter(fn ($f) => (float) $f->sisa_piutang > 0 && $f->status_pembayaran !== 'LUNAS');

                return (object) [
                    'nama'          => $fakturs->first()->customer?->customer_nm ?? '-',
                    'fakturs'       => $fakturs,
                    'total_tagihan' => (float) $fakturs->sum('total_tagihan'),
                    'total_dibayar' => (float) $fakturs->sum('total_dibayar'),
                    'sisa'          => (float) $terbuka->sum('sisa_piutang'),
                    'jumlah_telat'  => $terbuka->filter(
                        fn ($f) => $f->tgl_jatuh_tempo && $f->tgl_jatuh_tempo->copy()->startOfDay()->lt(today())
                    )->count(),
                ];
            });

        $belumBayar = $rekap->filter(fn ($r) => $r->sisa > 0)->sortByDesc('sisa')->values();
        $sudahLunas = $rekap->filter(fn ($r) => $r->sisa <= 0)->sortBy('nama')->values();

        return view('gudang.po.piutang_usaha', [
            'status'     => $status,
            'daftar'     => $status === 'LUNAS' ? $sudahLunas : $belumBayar,
            'jmlBelum'   => $belumBayar->count(),
            'jmlLunas'   => $sudahLunas->count(),
            'totalSisa'  => $belumBayar->sum('sisa'),
        ]);
    }
}
