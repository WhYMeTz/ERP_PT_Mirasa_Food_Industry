@extends('layouts.executive')

@section('title', 'Stok Bahan Gudang - Portal Pimpinan')

@section('content')
<style>
    .sb-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
    .sb-card { background: #fff; border: 1px solid #e4e4e7; border-radius: 16px; padding: 1.25rem; }
    .sb-card small { color: #71717a; text-transform: uppercase; font-weight: 600; }
    .sb-kpi .sb-card strong { display: block; font-size: 1.5rem; margin-top: .5rem; }
    .sb-tabs { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem; align-items: center; }
    .sb-tab { padding: .45rem .9rem; border: 1px solid #e4e4e7; border-radius: 10px; background: #fff; color: #52525b; text-decoration: none; font-size: .85rem; }
    .sb-tab.on { background: #18181b; color: #fff; }
    .sb-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
    .sb-table th, .sb-table td { padding: .75rem 1rem; border-bottom: 1px solid #f4f4f5; text-align: left; vertical-align: top; }
    .sb-table .num { text-align: right; white-space: nowrap; }
    .sb-badge { padding: .2rem .6rem; border-radius: 999px; font-size: .75rem; font-weight: 700; }
</style>

<div class="sb-kpi">
    <div class="sb-card"><small>Nilai Persediaan</small><strong>Rp {{ number_format($kpi['total_nilai'], 0, ',', '.') }}</strong></div>
    <div class="sb-card"><small>SKU Ada Stok</small><strong>{{ $kpi['sku_tersedia'] }} / {{ $kpi['total_sku'] }}</strong></div>
    <div class="sb-card"><small>Stok Menipis</small><strong style="color:#b45309;">{{ $kpi['sku_menipis'] }}</strong></div>
    <div class="sb-card"><small>Batch Aktif</small><strong style="color:#047857;">{{ $kpi['batch_aktif'] }}</strong></div>
</div>

<div class="sb-tabs">
    @foreach (['' => 'Semua', 'tersedia' => 'Ada Stok', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $key => $label)
        <a class="sb-tab {{ (string) $status === $key ? 'on' : '' }}" href="{{ route('gudang.po.approval_center.stok_bahan', array_filter(['status' => $key, 'search' => $search])) }}">{{ $label }}</a>
    @endforeach
    <form method="GET" action="{{ route('gudang.po.approval_center.stok_bahan') }}" style="margin-left:auto;">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="text" name="search" value="{{ $search }}" class="sb-tab" placeholder="Cari barang, lalu Enter">
    </form>
</div>

<div class="sb-card" style="padding:0; overflow-x:auto;">
    <table class="sb-table">
        <thead>
            <tr><th>Barang</th><th>Jenis</th><th class="num">Sisa Stok</th><th class="num">Batas Min</th><th>Batch</th><th class="num">Nilai</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                @php
                    $sisa = (float) $item->total_sisa_qty;
                    [$label, $bg, $fg] = $sisa <= 0 ? ['Habis', '#fee2e2', '#b91c1c']
                        : ($sisa <= (float) $item->batas_minimum_qty ? ['Menipis', '#fef3c7', '#b45309'] : ['Aman', '#dcfce7', '#15803d']);
                    $satuan = $item->satuanDasar->satuan_nm ?? '';
                @endphp
                <tr>
                    <td><strong>{{ $item->barang_nm }}</strong><br><span style="color:#a1a1aa;">{{ $item->barang_cd }}</span></td>
                    <td>{{ $item->jenisBarang->jenis_barang_nm ?? '-' }}</td>
                    <td class="num"><strong>{{ number_format($sisa, 2, ',', '.') }}</strong> {{ $satuan }}</td>
                    <td class="num">{{ number_format((float) $item->batas_minimum_qty, 2, ',', '.') }}</td>
                    <td>
                        @if ($item->active_batch_count > 0)
                            <details>
                                <summary>{{ $item->active_batch_count }} batch</summary>
                                @foreach ($item->stokBatches->where('sisa_qty', '>', 0) as $batch)
                                    <div>{{ $batch->batch_no }}: {{ number_format((float) $batch->sisa_qty, 2, ',', '.') }} ({{ $batch->gudang->gudang_nm ?? '-' }})</div>
                                @endforeach
                            </details>
                        @else
                            -
                        @endif
                    </td>
                    <td class="num">Rp {{ number_format((float) $item->total_sisa_nilai, 0, ',', '.') }}</td>
                    <td><span class="sb-badge" style="background:{{ $bg }}; color:{{ $fg }};">{{ $label }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center; color:#a1a1aa;">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($items->hasPages())
    <div class="sb-tabs" style="margin-top:1rem; justify-content:flex-end;">
        <span style="margin-right:auto; color:#71717a; font-size:.85rem;">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} barang</span>
        @if (!$items->onFirstPage())
            <a class="sb-tab" href="{{ $items->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
        @endif
        <span class="sb-tab on">{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
        @if ($items->hasMorePages())
            <a class="sb-tab" href="{{ $items->nextPageUrl() }}">Berikutnya &rsaquo;</a>
        @endif
    </div>
@endif
@endsection
