<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatHutangHdr;
use App\Models\Keuangan\DatPengajuanBayarHutang;
use App\Models\User;
use App\Services\Keuangan\KasBankService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApprovalBayarController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(DatPengajuanBayarHutang::bolehSetujui(Auth::user()), 403);

        $tab = strtoupper((string) $request->query('status', 'MENUNGGU'));
        if (!in_array($tab, ['MENUNGGU', 'DISETUJUI', 'DITOLAK'], true)) {
            $tab = 'MENUNGGU';
        }

        $list = DatPengajuanBayarHutang::with(['kasBank', 'pengaju', 'pemroses'])
            ->where('status', $tab)
            ->orderByDesc('pengajuan_id')
            ->paginate(15)
            ->withQueryString();

        $hutangIds = $list->getCollection()
            ->flatMap(fn ($p) => array_column($p->payload['allocations'] ?? [], 'hutang_id'));
        $hutang = DatHutangHdr::with('supplier')->whereIn('hutang_id', $hutangIds)->get()->keyBy('hutang_id');

        $jumlah = DatPengajuanBayarHutang::selectRaw('status, COUNT(*) AS jml')
            ->groupBy('status')->pluck('jml', 'status');

        return view('approval.bayar.bayar', compact('tab', 'list', 'hutang', 'jumlah'));
    }

    public function setujui(int $id, KasBankService $kasBankService)
    {
        abort_unless(DatPengajuanBayarHutang::bolehSetujui(Auth::user()), 403);

        try {
            $bkk = DB::transaction(function () use ($id, $kasBankService) {
                // Kunci baris agar tidak bisa disetujui dua kali
                $p = DatPengajuanBayarHutang::lockForUpdate()->findOrFail($id);
                if ($p->status !== 'MENUNGGU') {
                    throw new Exception('Pengajuan ini sudah diproses.');
                }

                foreach ($p->payload['allocations'] as $a) {
                    $h = DatHutangHdr::where('deleted_st', false)->lockForUpdate()->find($a['hutang_id']);
                    if (!$h || $h->status_cd !== 'POSTED' || (float) $a['nominal_bayar'] > (float) $h->sisa_hutang + 0.01) {
                        throw new Exception('Faktur sudah berubah (dibayar/dibatalkan). Tolak pengajuan ini dan minta diajukan ulang.');
                    }
                }

                // Baru di sini pembayaran asli dijalankan (BKK, saldo kas, sisa hutang)
                $pengaju = User::find($p->diajukan_oleh) ?? Auth::user();
                $bkk = $kasBankService->bayarHutang($p->payload, $pengaju);

                $p->update([
                    'status'        => 'DISETUJUI',
                    'diproses_oleh' => Auth::id(),
                    'diproses_pada' => now(),
                    'bayar_id'      => $bkk->bayar_id,
                ]);

                return $bkk;
            });

            return back()->with('success', "Disetujui. Pembayaran {$bkk->bayar_no} sudah dicatat.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menyetujui: ' . $e->getMessage());
        }
    }

    public function tolak(Request $request, int $id)
    {
        abort_unless(DatPengajuanBayarHutang::bolehSetujui(Auth::user()), 403);
        $data = $request->validate(['alasan' => 'required|string|max:255']);

        $terubah = DatPengajuanBayarHutang::where('pengajuan_id', $id)
            ->where('status', 'MENUNGGU')
            ->update([
                'status'        => 'DITOLAK',
                'alasan_tolak'  => $data['alasan'],
                'diproses_oleh' => Auth::id(),
                'diproses_pada' => now(),
            ]);

        return back()->with($terubah ? 'success' : 'error', $terubah ? 'Pengajuan ditolak.' : 'Pengajuan ini sudah diproses.');
    }
}
