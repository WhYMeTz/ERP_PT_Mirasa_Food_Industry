<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Services\Gudang\StokService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalStokController extends Controller
{
    // Tampilan stok bahan (hanya baca) di Portal Pimpinan, mencakup semua gudang
    public function index(Request $request, StokService $stokService): View
    {
        abort_unless($request->user()->canApprovePo(), 403);

        $search = $request->input('search');
        $status = $request->input('status');

        $items = $stokService->getStokSummaryByBarang(25, null, $search, $status, null, 'bahan')->withQueryString();
        $kpi = $stokService->getStokKpiMetrics(null, 'bahan');

        return view('approval.stok.stok-bahan', compact('items', 'kpi', 'search', 'status'));
    }
}
