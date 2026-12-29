<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Akuntansi\LaporanKeuanganController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Laporan keuangan di Portal Pimpinan (hanya lihat).
 * Memakai service dan periode yang sama dengan menu di ERP.
 */
class ApprovalRingkasanController extends LaporanKeuanganController
{
    public function index(Request $request): View
    {
        return $this->tampil('ringkasan', parent::index($request)->getData());
    }

    public function labaRugi(Request $request): View|JsonResponse
    {
        $dateInfo = $this->resolveDates($request);
        $report = $this->laporanService->getLabaRugi($dateInfo['start_date'], $dateInfo['end_date']);

        return $this->tampil('laba_rugi', compact('dateInfo', 'report'));
    }

    public function neraca(Request $request): View|JsonResponse
    {
        $dateInfo = $this->resolveDates($request);
        $asOfDate = $dateInfo['end_date'];
        $report = $this->laporanService->getNeraca($asOfDate);

        return $this->tampil('neraca', compact('dateInfo', 'asOfDate', 'report'));
    }

    public function neracaSaldo(Request $request): View|JsonResponse
    {
        $dateInfo = $this->resolveDates($request);
        $report = $this->laporanService->getNeracaSaldo($dateInfo['start_date'], $dateInfo['end_date']);

        return $this->tampil('neraca_saldo', compact('dateInfo', 'report'));
    }

    public function arusKas(Request $request): View|JsonResponse
    {
        $dateInfo = $this->resolveDates($request);
        $report = $this->laporanService->getArusKas($dateInfo['start_date'], $dateInfo['end_date']);

        return $this->tampil('arus_kas', compact('dateInfo', 'report'));
    }

    private function tampil(string $tab, array $data): View
    {
        return view('approval.ringkasan.index', $data + ['tab' => $tab]);
    }
}
