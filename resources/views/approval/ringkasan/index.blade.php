@extends('layouts.executive')

@section('title', 'Ringkasan Eksekutif - Portal Pimpinan')

@section('content')
@php
    $base = 'gudang.po.approval_center.ringkasan_eksekutif';
    $tabs = [
        'ringkasan'    => ['Ringkasan Eksekutif', $base, null],
        'laba_rugi'    => ['Laba Rugi', $base . '.laba_rugi', 'isi-laba-rugi'],
        'neraca'       => ['Neraca Keuangan', $base . '.neraca', 'isi-neraca'],
        'neraca_saldo' => ['Neraca Saldo (Trial Balance)', $base . '.neraca_saldo', 'isi-neraca-saldo'],
        'arus_kas'     => ['Arus Kas (Cash Flow)', $base . '.arus_kas', 'isi-arus-kas'],
    ];
    [$judul, $rute, $isi] = $tabs[$tab];
    $periode = $dateInfo['preset'] === 'custom'
        ? ['preset' => 'custom', 'start_date' => $dateInfo['start_date'], 'end_date' => $dateInfo['end_date']]
        : ['preset' => $dateInfo['preset']];
    $lebar = in_array($tab, ['neraca', 'neraca_saldo']);
@endphp
{{-- CSS diletakkan di dalam content agar tetap ikut bila konten dimuat via AJAX --}}
<link rel="stylesheet" href="{{ asset('css/akuntansi/laporan/laporan.css') }}">

<style>
    .cetak-saja { display: none; }
    /* Portal hanya lihat: nama akun tidak bisa diklik ke Buku Besar */
    .portal-laporan .accounting-table a { pointer-events: none; cursor: default; }

    @media print {
        @page { size: A4 {{ $lebar ? 'landscape' : 'portrait' }}; margin: 10mm; }
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        .no-print, .exec-sidebar, .exec-top-header-bar, .macos-top-progress-bar, .layar-saja { display: none !important; }
        html, body, .exec-layout-shell, .exec-main-wrapper, #execContentArea {
            display: block !important; margin: 0 !important; padding: 0 !important; width: 100% !important;
            height: auto !important; overflow: visible !important; background: #fff !important;
        }
        .cetak-saja { display: block; text-align: center; margin-bottom: 4mm; }
        .laporan-container { padding: 0 !important; }
        .executive-metric-grid { grid-template-columns: repeat(3, 1fr) !important; gap: 3mm !important; }
        .portal-laporan > div[style*="auto-fit"] { display: block !important; }
        .laporan-container .corporate-sheet { box-shadow: none !important; margin: 4mm 0 0 !important; }
        .portal-laporan > div[style*="auto-fit"] .corporate-sheet { break-inside: avoid; }
        .accounting-table tr { break-inside: avoid; }
        .portal-laporan div[style*="overflow-x"] { overflow: visible !important; }
        #tableNeracaSaldo { font-size: 8pt; }
        #tableNeracaSaldo th { width: auto !important; }
    }
</style>

<div class="laporan-container" style="padding: 0 24px 24px;">
    @if($tab === 'ringkasan')
    <div class="cetak-saja">
        @include('akuntansi.laporan.partials.sheet-header', ['reportTitle' => 'RINGKASAN EKSEKUTIF KEUANGAN'])
    </div>
    @endif
    <div class="layar-saja" style="margin-bottom: 0.85rem;">
        <h1 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0;">📊 {{ $judul }}</h1>
        <p style="font-size: 0.775rem; color: #64748b; margin: 0.2rem 0 0 0;">Periode {{ $dateInfo['label'] }}</p>
    </div>

    <div class="laporan-nav-tabs layar-saja">
        @foreach($tabs as $key => [$nama, $namaRute])
            <a href="{{ route($namaRute, $periode) }}" class="laporan-tab-btn {{ $tab === $key ? 'active' : '' }}">{{ $nama }}</a>
        @endforeach
    </div>

    <div class="laporan-filter-card layar-saja">
        <div class="filter-presets-group">
            @foreach(['this_month' => 'Bulan Ini', 'last_month' => 'Bulan Lalu', 'this_quarter' => 'Kuartal Ini', 'this_year' => 'Tahun Ini'] as $key => $text)
                <a href="{{ route($rute, ['preset' => $key]) }}"
                   class="filter-preset-pill {{ $dateInfo['preset'] === $key ? 'active' : '' }}">{{ $text }}</a>
            @endforeach
        </div>

        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
        <form method="GET" action="{{ route($rute) }}" class="filter-custom-form">
            <input type="hidden" name="preset" value="custom">
            <input type="date" name="start_date" value="{{ $dateInfo['start_date'] }}" class="filter-input-date" required>
            <span>s/d</span>
            <input type="date" name="end_date" value="{{ $dateInfo['end_date'] }}" class="filter-input-date" required>
            <button type="submit" class="btn-filter-action btn-filter-primary">Terapkan</button>
        </form>

        <button type="button" onclick="window.print()" class="btn-filter-action btn-filter-secondary">🖨️ Cetak A4</button>
        </div>
    </div>

    <div class="portal-laporan">
        @if($isi)
            @include('akuntansi.laporan.partials.' . $isi)
        @else
            @include('akuntansi.laporan.partials.ringkasan', ['showLinks' => false])
        @endif
    </div>
</div>
@endsection
