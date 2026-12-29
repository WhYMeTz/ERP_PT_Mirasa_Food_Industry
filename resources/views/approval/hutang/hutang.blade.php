{{-- Lokasi: resources/views/approval/hutang/hutang.blade.php --}}
{{-- Sesuaikan @extends dengan lokasi file executive.blade.php Anda --}}
@extends('layouts.executive')

@section('title', 'Pengeluaran & Hutang - Portal Eksekutif')

@php
    $dari = $dari ?? null; $sampai = $sampai ?? null;
    $adaFilter = $dari || $sampai;
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $tgl = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '-';
    $tabs = ['semua' => 'Semua Pembayaran', 'hutang' => 'Hutang Bayar', 'lunas' => 'Hutang Lunas'];
@endphp


@section('content')
<style>
    .eh-wrap { padding: 1.5rem; color: #18181b; }
    .eh-wrap h1 { margin: 0; font-size: 1.6rem; font-weight: 800; }
    .eh-sub, .eh-muted { color: #71717a; font-size: .78rem; }
    .eh-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin: 1.25rem 0; }
    .eh-card { background: #fff; border: 1px solid #e4e4e7; border-radius: 16px; padding: 1.1rem 1.25rem; }
    .eh-card span { display: block; font-size: .72rem; font-weight: 700; color: #71717a; text-transform: uppercase; }
    .eh-card strong { display: block; font-size: 1.45rem; margin-top: .4rem; }
    .eh-bar { display: flex; justify-content: space-between; gap: .75rem; flex-wrap: wrap; margin-bottom: .75rem; }
    .eh-tabs { display: flex; gap: .25rem; background: #f4f4f5; padding: 4px; border-radius: 12px; flex-wrap: wrap; }
    .eh-tabs a { padding: .5rem .9rem; border-radius: 9px; font-size: .82rem; font-weight: 700; color: #52525b; text-decoration: none; }
    .eh-tabs a.active { background: #18181b; color: #fff; }
    .eh-search { border: 1px solid #e4e4e7; border-radius: 10px; padding: .5rem .8rem; min-width: 260px; font: inherit; font-size: .82rem; }
    .eh-panel { background: #fff; border: 1px solid #e4e4e7; border-radius: 16px; overflow-x: auto; margin-bottom: 1rem; }
    .eh-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .eh-table th, .eh-table td { padding: .75rem .9rem; border-bottom: 1px solid #f4f4f5; text-align: left; vertical-align: top; }
    .eh-table th { font-size: .72rem; color: #71717a; }
    .eh-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .eh-badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .7rem; font-weight: 700; white-space: nowrap; }
    .eh-ok { background: #dcfce7; color: #166534; }
    .eh-warn { background: #fef3c7; color: #92400e; }
    .eh-bad { background: #fee2e2; color: #b91c1c; }
    .eh-red { color: #b91c1c; }
    .eh-wrap summary { cursor: pointer; color: #0369a1; font-size: .75rem; margin-top: .25rem; }
    .eh-bar { align-items: center; }
    .eh-filters { display: flex; gap: .5rem; align-items: center; flex-wrap: wrap; margin: 0; }
    .eh-input { border: 1px solid #e4e4e7; border-radius: 10px; padding: .5rem .7rem; font: inherit; font-size: .82rem; background: #fff; min-height: 38px; box-sizing: border-box; }
    .eh-sep { color: #a1a1aa; font-size: .78rem; }
    .eh-chip { padding: .4rem .7rem; border: 1px solid #e4e4e7; border-radius: 999px; font-size: .75rem; font-weight: 700; color: #52525b; text-decoration: none; background: #fff; }
    .eh-chip:hover { background: #f4f4f5; }
    .eh-chip.reset { color: #b91c1c; border-color: #fecaca; }
</style>
<div class="eh-wrap">
    <h1>Pengeluaran &amp; Hutang</h1>
    <div class="eh-sub">Pantau tagihan supplier, tempo pembayaran, dan pelunasan</div>

    <div class="eh-cards">
        <div class="eh-card">
            <span>Harus Dibayar</span>
            <strong>{{ $rp($ringkasan['sisa_hutang']) }}</strong>
            <div class="eh-muted">{{ $jumlahTab['hutang'] }} faktur belum lunas</div>
        </div>
        <div class="eh-card">
            <span>Lewat Jatuh Tempo</span>
            <strong class="{{ $ringkasan['jumlah_lewat'] ? 'eh-red' : '' }}">{{ $rp($ringkasan['lewat_tempo']) }}</strong>
            <div class="eh-muted">
                <a href="{{ route('gudang.po.approval_center.hutang', ['tab' => 'hutang', 'tempo' => 'lewat']) }}">{{ $ringkasan['jumlah_lewat'] }} faktur terlambat</a>
            </div>
        </div>
        <div class="eh-card">
            <span>Sudah Dibayar</span>
            <strong>{{ $rp($ringkasan['total_dibayar']) }}</strong>
            <div class="eh-muted">Termasuk uang muka, {{ ($dari || $sampai) ? 'sesuai tanggal faktur terpilih' : 'seluruh periode' }}</div>
        </div>
        <div class="eh-card">
            <span>Total Tagihan Supplier</span>
            <strong>{{ $rp($ringkasan['total_tagihan']) }}</strong>
            <div class="eh-muted">{{ $jumlahTab['semua'] }} faktur, {{ $jumlahTab['lunas'] }} lunas</div>
        </div>
    </div>

    <div class="eh-bar">
        <nav class="eh-tabs">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('gudang.po.approval_center.hutang', array_filter(['tab' => $key, 'q' => $q, 'dari' => $dari, 'sampai' => $sampai])) }}"
                   class="{{ $tab === $key ? 'active' : '' }}">{{ $label }} ({{ $jumlahTab[$key] }})</a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('gudang.po.approval_center.hutang') }}" class="eh-filters">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if ($hanyaLewat)<input type="hidden" name="tempo" value="lewat">@endif

            <input type="date" name="dari" value="{{ $dari }}" class="eh-input" onchange="this.form.submit()" aria-label="Tanggal faktur dari" title="Tanggal faktur dari">
            <span class="eh-sep">s/d</span>
            <input type="date" name="sampai" value="{{ $sampai }}" class="eh-input" onchange="this.form.submit()" aria-label="Tanggal faktur sampai" title="Tanggal faktur sampai">

            <input type="search" name="q" value="{{ $q }}" class="eh-search" placeholder="Cari supplier / no. faktur, lalu Enter">
            @if ($adaFilter)
                <a class="eh-chip reset" href="{{ route('gudang.po.approval_center.hutang', array_filter(['tab' => $tab, 'q' => $q])) }}">Reset Filter</a>
            @endif
        </form>
    </div>

    @if ($hanyaLewat)
        <p class="eh-muted">
            Hanya menampilkan faktur yang lewat jatuh tempo.
            <a href="{{ route('gudang.po.approval_center.hutang', ['tab' => 'hutang']) }}">Tampilkan semua hutang</a>
        </p>
    @endif

    <div class="eh-panel">
        <table class="eh-table">
            <thead>
                <tr>
                    <th>No. Faktur</th>
                    <th>Supplier</th>
                    <th>TOP &amp; Jatuh Tempo</th>
                    <th class="num">Total Tagihan</th>
                    <th class="num">Sudah Dibayar</th>
                    <th class="num">Sisa Hutang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hutangList as $h)
                    @php
                        $lunas = $h->status_pembayaran === 'LUNAS' || (float) $h->sisa_hutang <= 0;
                        $tempo = $h->tgl_jatuh_tempo ? \Carbon\Carbon::parse($h->tgl_jatuh_tempo)->startOfDay() : null;
                        $top = ($tempo && $h->tgl_tagihan)
                            ? (int) \Carbon\Carbon::parse($h->tgl_tagihan)->startOfDay()->diffInDays($tempo)
                            : null;
                        $sisaHari = $tempo ? (int) now()->startOfDay()->diffInDays($tempo, false) : null;
                        $dibayar = max(0, (float) $h->total_tagihan - (float) $h->sisa_hutang);
                        $pembayaran = $h->bayarDetails->filter(fn ($d) => $d->header && $d->header->status_cd !== 'VOID');
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $h->hutang_no }}</strong>
                            <div class="eh-muted">{{ $tgl($h->tgl_tagihan) }}</div>
                            @if ($h->status_cd === 'DRAFT')
                                <span class="eh-badge eh-warn">Menunggu verifikasi</span>
                            @endif
                        </td>
                        <td>{{ $h->supplier?->supplier_nm ?: 'Operasional Pabrik' }}</td>
                        <td>
                            <strong>{{ $top !== null ? $top . ' hari' : '-' }}</strong>
                            <div class="eh-muted">{{ $tgl($tempo) }}</div>
                            @if (!$lunas && $sisaHari !== null)
                                <span class="eh-badge {{ $sisaHari < 0 ? 'eh-bad' : ($sisaHari <= 7 ? 'eh-warn' : 'eh-ok') }}">
                                    {{ $sisaHari < 0 ? 'Lewat ' . abs($sisaHari) . ' hari' : ($sisaHari === 0 ? 'Hari ini' : $sisaHari . ' hari lagi') }}
                                </span>
                            @endif
                        </td>
                        <td class="num">{{ $rp($h->total_tagihan) }}</td>
                        <td class="num">
                            {{ $rp($dibayar) }}
                            @if ($pembayaran->isNotEmpty() || $h->uang_muka_nominal > 0)
                                <details>
                                    <summary>Riwayat</summary>
                                    @if ($h->uang_muka_nominal > 0)
                                        <div class="eh-muted">Uang muka: {{ $rp($h->uang_muka_nominal) }}</div>
                                    @endif
                                    @foreach ($pembayaran as $d)
                                        <div class="eh-muted">
                                            {{ $tgl($d->header->tgl_bayar) }} &middot; {{ $d->header->bayar_no }}<br>
                                            {{ $d->header->kasBank?->nama_akun ?? '-' }}: {{ $rp($d->nominal_bayar) }}
                                        </div>
                                    @endforeach
                                </details>
                            @endif
                        </td>
                        <td class="num"><strong>{{ $rp($h->sisa_hutang) }}</strong></td>
                        <td>
                            <span class="eh-badge {{ $lunas ? 'eh-ok' : ($dibayar > 0 ? 'eh-warn' : 'eh-bad') }}">
                                {{ $lunas ? 'Lunas' : ($dibayar > 0 ? 'Sebagian' : 'Belum Bayar') }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="eh-muted">{{ $adaFilter || $q !== '' ? 'Tidak ada faktur yang cocok dengan filter.' : 'Tidak ada data.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($hutangList->hasPages())
        <div class="eh-bar eh-muted">
            <span>Menampilkan {{ $hutangList->firstItem() }}–{{ $hutangList->lastItem() }} dari {{ $hutangList->total() }} faktur</span>
            <span>
                @if ($hutangList->previousPageUrl())
                    <a href="{{ $hutangList->previousPageUrl() }}">&larr; Sebelumnya</a>
                @endif
                &nbsp; Hal {{ $hutangList->currentPage() }} / {{ $hutangList->lastPage() }} &nbsp;
                @if ($hutangList->nextPageUrl())
                    <a href="{{ $hutangList->nextPageUrl() }}">Berikutnya &rarr;</a>
                @endif
            </span>
        </div>
    @endif
</div>
@endsection
