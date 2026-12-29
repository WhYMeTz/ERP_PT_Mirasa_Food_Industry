{{-- Lokasi: resources/views/approval/partials/notif-hutang.blade.php --}}
@php
    $hariIniNotif = now()->startOfDay();
    $notifHutang = \App\Models\Keuangan\DatHutangHdr::with('supplier')
        ->where('deleted_st', false)
        ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
        ->where(fn ($w) => $w->whereNull('status_cd')->orWhere('status_cd', '!=', 'VOID'))
        ->where('sisa_hutang', '>', 0)
        ->whereNotNull('tgl_jatuh_tempo')
        ->where('tgl_jatuh_tempo', '<', $hariIniNotif->copy()->addDays(4))
        ->orderBy('tgl_jatuh_tempo')
        ->get();
@endphp

@if ($notifHutang->isNotEmpty())
<style>
    .nh { position: fixed; top: 18px; right: 22px; z-index: 1000; font-size: .8rem; }
    .nh > summary { list-style: none; cursor: pointer; background: #18181b; color: #fff; border-radius: 999px; padding: .55rem .9rem; font-weight: 700; box-shadow: 0 4px 14px rgba(0,0,0,.18); }
    .nh > summary::-webkit-details-marker { display: none; }
    .nh > summary b { background: #dc2626; border-radius: 999px; padding: 1px 7px; margin-left: 6px; }
    .nh-box { position: absolute; right: 0; margin-top: 8px; width: 340px; max-height: 70vh; overflow-y: auto; background: #fff; border: 1px solid #e4e4e7; border-radius: 14px; box-shadow: 0 12px 32px rgba(0,0,0,.14); }
    .nh-box a { display: block; padding: .7rem .9rem; border-bottom: 1px solid #f4f4f5; color: #18181b; text-decoration: none; }
    .nh-box a:hover { background: #fafafa; }
    .nh-tag { font-weight: 700; font-size: .72rem; }
</style>
<details class="nh">
    <summary>&#128276; Jatuh Tempo <b>{{ $notifHutang->count() }}</b></summary>
    <div class="nh-box">
        @foreach ($notifHutang as $n)
            @php
                $selisih = (int) $hariIniNotif->diffInDays(\Carbon\Carbon::parse($n->tgl_jatuh_tempo)->startOfDay(), false);
                [$label, $warna] = match (true) {
                    $selisih < 0 => ['Telat bayar ' . abs($selisih) . ' hari', '#b91c1c'],
                    $selisih === 0 => ['Jatuh tempo hari ini', '#c2410c'],
                    default => [$selisih . ' hari lagi jatuh tempo', '#92400e'],
                };
            @endphp
            <a href="{{ route('gudang.po.approval_center.hutang', ['tab' => 'hutang', 'q' => $n->hutang_no]) }}">
                <span class="nh-tag" style="color: {{ $warna }}">{{ $label }}</span><br>
                <strong>{{ $n->supplier?->supplier_nm ?: 'Operasional Pabrik' }}</strong><br>
                {{ $n->hutang_no }} &middot; Rp {{ number_format((float) $n->sisa_hutang, 0, ',', '.') }}
            </a>
        @endforeach
    </div>
</details>
@endif
