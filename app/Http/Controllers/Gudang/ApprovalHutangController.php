<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\DatHutangHdr;
use App\Services\Keuangan\HutangService;
use Illuminate\Http\Request;

class ApprovalHutangController extends Controller
{
    private const BELUM_LUNAS = ['BELUM_LUNAS', 'SEBAGIAN'];

    public function __construct(protected HutangService $hutangService) {}

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'semua');
        if (!in_array($tab, ['semua', 'hutang', 'lunas'], true)) {
            $tab = 'semua';
        }

        $q = trim((string) $request->query('q', ''));

        // Filter tanggal faktur (tgl_tagihan), format Y-m-d
        $tglValid = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : null;
        $dari   = $tglValid($request->query('dari'));
        $sampai = $tglValid($request->query('sampai'));
        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        $hanyaLewat = $tab === 'hutang' && $request->query('tempo') === 'lewat';
        $hariIni = now()->startOfDay();

        // Dasar query: semua faktur supplier sesuai hak akses gudang/entitas user, kecuali yang dihapus / dibatalkan
        $base = DatHutangHdr::query()
            ->where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'DIBATALKAN')
            ->where(fn ($w) => $w->whereNull('status_cd')->orWhere('status_cd', '!=', 'VOID'))
            ->when($dari, fn ($query) => $query->whereDate('tgl_tagihan', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tgl_tagihan', '<=', $sampai))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . mb_strtolower($q) . '%';
                $query->where(function ($w) use ($like) {
                    $w->whereRaw('LOWER(hutang_no) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(no_faktur_supplier, '')) LIKE ?", [$like])
                        ->orWhereHas('supplier', fn ($s) => $s->whereRaw('LOWER(supplier_nm) LIKE ?', [$like]));
                });
            });

        $this->hutangService->applyGudangScope($base, $request->user());

        // Faktur dengan sisa 0 (mis. tertutup uang muka) dianggap lunas
        $belumLunas = (clone $base)->whereIn('status_pembayaran', self::BELUM_LUNAS)->where('sisa_hutang', '>', 0);
        $lunas = (clone $base)->where(fn ($w) => $w->where('status_pembayaran', 'LUNAS')->orWhere('sisa_hutang', '<=', 0));
        $lewatTempo = (clone $belumLunas)->where('tgl_jatuh_tempo', '<', $hariIni);

        // "Sudah dibayar" = total tagihan - sisa hutang (uang muka tidak terhitung dobel)
        $ringkasan = [
            'total_tagihan' => (float) (clone $base)->sum('total_tagihan'),
            'total_dibayar' => (float) (clone $base)->sum('total_tagihan')
                - (float) (clone $base)->sum('sisa_hutang'),
            'sisa_hutang' => (float) (clone $belumLunas)->sum('sisa_hutang'),
            'lewat_tempo' => (float) (clone $lewatTempo)->sum('sisa_hutang'),
            'jumlah_lewat' => (clone $lewatTempo)->count(),
        ];

        $jumlahTab = [
            'semua' => (clone $base)->count(),
            'hutang' => (clone $belumLunas)->count(),
            'lunas' => (clone $lunas)->count(),
        ];

        $list = match (true) {
            $hanyaLewat => clone $lewatTempo,
            $tab === 'hutang' => clone $belumLunas,
            $tab === 'lunas' => clone $lunas,
            default => clone $base,
        };

        // Hutang: yang paling mendesak di atas. Lainnya: faktur terbaru di atas.
        $tab === 'hutang'
            ? $list->orderBy('tgl_jatuh_tempo')
            : $list->orderByDesc('tgl_tagihan');

        $hutangList = $list
            ->with(['supplier', 'bayarDetails.header.kasBank'])
            ->paginate(15)
            ->withQueryString();

        return view('approval.hutang.hutang', compact(
            'tab', 'q', 'dari', 'sampai', 'hanyaLewat', 'ringkasan', 'jumlahTab', 'hutangList'
        ));
    }
}
