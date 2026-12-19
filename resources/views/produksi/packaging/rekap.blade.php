@extends('layouts.app')

@section('title', 'Buku Rekapitulasi HPP Pengemasan (Packaging) - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-index.css') }}?v={{ filemtime(public_path('css/produksi/produksi-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/packaging/packaging-index.css') }}?v={{ filemtime(public_path('css/produksi/packaging/packaging-index.css')) }}">
@endpush

@section('content')
<div class="hpp-hub-header">
    <div>
        <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Produksi</div>
        <h1 class="hpp-hub-title">
            Buku Rekapitulasi HPP Pabrik
        </h1>
        <p class="hpp-hub-subtitle">
            Pusat audit biaya manufaktur olahan dapur (WIP curah) dan pengemasan produk jadi (FG).
        </p>
    </div>

    <div class="hpp-hub-actions">
        <a href="{{ route('produksi.packaging.export-rekap-pdf', ['tahun' => $year, 'bulan' => $month, 'barang_jadi_id' => $barangJadiId ?? null, 'pabrik' => $pabrikFilter ?? 'ALL', 'shift' => $shiftFilter ?? 'ALL']) }}" 
           target="_blank" 
           class="hpp-btn-mono" 
           title="Buka &amp; Cetak Dokumen Rekapitulasi HPP Packaging PDF Resmi">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            <span>Cetak PDF</span>
        </a>

        <a href="{{ route('produksi.packaging.export-rekap-excel', ['tahun' => $year, 'bulan' => $month, 'barang_jadi_id' => $barangJadiId ?? null, 'pabrik' => $pabrikFilter ?? 'ALL', 'shift' => $shiftFilter ?? 'ALL']) }}" 
           class="hpp-btn-mono" 
           title="Download Rekapitulasi HPP Packaging format Excel (.xlsx)">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>Export Excel</span>
        </a>

        @if(Auth::user()->canCreateProduksi() || Auth::user()->canCreatePackaging())
            <a href="{{ route('produksi.packaging.hpp.create') }}" 
               class="hpp-btn-primary-mono" 
               title="Buka Formulir Kalkulasi Lembar HPP Pengemasan Barang Jadi (FG)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Kalkulasi HPP Kemas</span>
            </a>
        @endif
    </div>
</div>



{{-- ═════════════════════════════════════════════════════════════
     MASTER SEGMENTED TABS: DUA PILAR BIAYA PABRIK (DAPUR & KEMAS)
     ═════════════════════════════════════════════════════════════ --}}
<div class="hpp-master-nav">
    <a href="{{ route('produksi.rekap', ['mode' => $mode, 'tahun' => $year, 'bulan' => $month, 'pabrik' => $pabrikFilter ?? 'MFI']) }}" class="hpp-master-tab">
        <div class="hpp-master-tab-icon">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>
        <div class="hpp-master-tab-content">
            <span class="hpp-master-tab-title">HPP Olahan Dapur</span>
            <span class="hpp-master-tab-desc">WIP Masak Curah • Singkong, Gas CNG, Upah Regu &amp; Rendemen</span>
        </div>
        <span class="hpp-master-tab-tag">WIP Curah (Rp/Kg)</span>
    </a>

    <a href="{{ route('produksi.packaging.rekap', ['mode' => $mode, 'tahun' => $year, 'bulan' => $month, 'barang_jadi_id' => $barangJadiId ?? null, 'pabrik' => $pabrikFilter ?? 'MFI']) }}" class="hpp-master-tab active">
        <div class="hpp-master-tab-icon">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
        </div>
        <div class="hpp-master-tab-content">
            <span class="hpp-master-tab-title">HPP Pengemasan</span>
            <span class="hpp-master-tab-desc">Barang Jadi (FG) • Curah ke Karton, Dus, Plastik &amp; Borongan</span>
        </div>
        <span class="hpp-master-tab-tag">Produk Jadi (Karton/Pcs)</span>
    </a>
</div>

{{-- ═════════════════════════════════════════════════════════════
     SUB-TOOLBAR: MODE VIEW (HARIAN VS TREN BULANAN) + FILTER PRODUK & KALENDER
     ═════════════════════════════════════════════════════════════ --}}
<div class="hpp-sub-toolbar">
    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
        <div class="hpp-view-segmented">
            <a href="{{ route('produksi.packaging.rekap', ['mode' => 'harian', 'tahun' => $year, 'bulan' => $month, 'barang_jadi_id' => $barangJadiId ?? null, 'pabrik' => $pabrikFilter ?? 'MFI', 'shift' => $shiftFilter ?? 'ALL']) }}" 
               class="hpp-view-btn {{ $mode === 'harian' ? 'active' : '' }}">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Harian</span>
            </a>
            <a href="{{ route('produksi.packaging.rekap', ['mode' => 'bulanan', 'tahun' => $year, 'barang_jadi_id' => $barangJadiId ?? null, 'pabrik' => $pabrikFilter ?? 'MFI', 'shift' => $shiftFilter ?? 'ALL']) }}" 
               class="hpp-view-btn {{ $mode === 'bulanan' ? 'active' : '' }}">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Tren Tahunan</span>
            </a>
        </div>

        @if($mode === 'harian' && !empty($report))
            @php
                $tbPendingDays = (int) ($report['pending_count'] ?? 0);
                $initStatusHpp = in_array(request('status_hpp'), ['pending', 'final'], true) ? request('status_hpp') : 'all';
            @endphp
            <span class="hpp-toolbar-divider"></span>
            <div class="hpp-pill-group" id="hppStatusFilterGroup">
                <button type="button" class="hpp-pill-tab {{ $initStatusHpp === 'all' ? 'active' : '' }}" data-hpp-status="all" onclick="filterCompactHppStatus('all', this)">
                    <span>Semua</span>
                </button>
                <button type="button" class="hpp-pill-tab {{ $initStatusHpp === 'pending' ? 'active' : '' }}" data-hpp-status="pending" onclick="filterCompactHppStatus('pending', this)">
                    <span>Belum Final</span>
                    @if($tbPendingDays > 0)
                        <span class="hpp-pill-count is-pending">{{ $tbPendingDays }}</span>
                    @endif
                </button>
                <button type="button" class="hpp-pill-tab {{ $initStatusHpp === 'final' ? 'active' : '' }}" data-hpp-status="final" onclick="filterCompactHppStatus('final', this)">
                    <span>Sudah Final</span>
                </button>
            </div>
        @endif
    </div>

    <div>
        <form action="{{ route('produksi.packaging.rekap') }}" method="GET" class="hpp-filter-form">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <input type="hidden" name="status_hpp" id="hppStatusInput" value="{{ in_array(request('status_hpp'), ['pending', 'final'], true) ? request('status_hpp') : 'all' }}">
            @if(($shiftFilter ?? 'ALL') !== 'ALL')
                <input type="hidden" name="shift" value="{{ $shiftFilter }}">
            @endif
            <select name="pabrik" class="hpp-select-control" onchange="this.form.submit()" title="Pilih Entitas Perusahaan">
                @foreach(($entitasOptions ?? []) as $ent)
                    <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'MFI') === $ent['code'] ? 'selected' : '' }}>
                        {{ $ent['label'] }}
                    </option>
                @endforeach
            </select>

            <select name="barang_jadi_id" class="hpp-select-control" style="max-width: 195px;" onchange="this.form.submit()">
                <option value="">Semua Produk FG</option>
                @foreach ($barangJadiList as $b)
                    <option value="{{ $b->barang_id }}" {{ $b->barang_id == $barangJadiId ? 'selected' : '' }}>
                        {{ $b->barang_nm }}
                    </option>
                @endforeach
            </select>

            @if($mode === 'harian')
                <select name="bulan" class="hpp-select-control" onchange="this.form.submit()">
                    @foreach ($monthsList as $num => $nm)
                        <option value="{{ $num }}" {{ $num == $month ? 'selected' : '' }}>{{ $nm }}</option>
                    @endforeach
                </select>
            @endif

            <select name="tahun" class="hpp-select-control" onchange="this.form.submit()">
                @foreach ($yearsList as $yr)
                    <option value="{{ $yr }}" {{ $yr == $year ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>

@if ($mode === 'harian')
    {{-- 4 KARTU METRIK EKSEKUTIF PACKAGING --}}
    @php
        $tot = $report['totals'];
        $finalizedCount = $report['finalized_count'] ?? 0;
        $pendingCount = $report['pending_count'] ?? 0;
        $totalWorkDays = $report['count'] ?? 0;
    @endphp
    <div class="executive-stat-grid">
        {{-- METRIK 1: TOTAL BIAYA PENGEMASAN --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        Total Biaya Pengemasan
                    </span>
                    <div class="executive-stat-value">
                        @if($finalizedCount > 0)
                            Rp {{ number_format($tot['total_biaya_produksi'], 0, ',', '.') }}
                        @else
                            <span style="color: #64748b; font-size: 1.25rem;">Rp 0</span>
                        @endif
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if($finalizedCount > 0 && $pendingCount > 0)
                    <span style="color: #475569; font-weight: 600;">Akumulasi {{ $finalizedCount }} Hari Final ({{ $pendingCount }} Hari Belum Final)</span>
                @elseif($finalizedCount > 0)
                    WIP + Kemasan + Upah Kemas ({{ $finalizedCount }} Hari)
                @else
                    <span style="color: #64748b; font-weight: 500;">Menunggu finalisasi HPP (0 dari {{ $totalWorkDays }} Dokumen)</span>
                @endif
            </div>
        </div>

        {{-- METRIK 2: HASIL KEMAS FINISH GOOD --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        Hasil Kemas (Finish Good)
                    </span>
                    <div class="executive-stat-value">
                        @if($finalizedCount > 0)
                            {{ number_format($tot['total_karton'], 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Karton</span>
                        @else
                            <span style="color: #64748b; font-size: 1.25rem;">0 Karton</span>
                        @endif
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if($finalizedCount > 0)
                    Setara {{ number_format($tot['total_pcs'], 0, ',', '.') }} Pcs siap didistribusikan
                @else
                    <span style="color: #64748b; font-weight: 500;">Menunggu penarikan lembar HPP ({{ $totalWorkDays }} Dokumen Fisik)</span>
                @endif
            </div>
        </div>

        {{-- METRIK 3: BIAYA KEMASAN PER KARTON --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        Beban Kemas / Karton
                    </span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        @if($finalizedCount > 0)
                            Rp {{ number_format($tot['biaya_kemas_per_karton'], 0, ',', '.') }}
                        @else
                            <span style="color: #64748b; font-size: 1.25rem;">Rp 0</span>
                        @endif
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if($finalizedCount > 0)
                    Rata-rata Dus Box, Plastik &amp; Lakban
                @else
                    <span style="color: #64748b; font-weight: 500;">Belum dihitung (menunggu HPP)</span>
                @endif
            </div>
        </div>

        {{-- METRIK 4: HPP RIIL PER KARTON & PCS --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        HPP Riil Barang Jadi (FG)
                    </span>
                    <div class="executive-stat-value" style="font-family: monospace; color: #0f172a;">
                        @if($finalizedCount > 0)
                            Rp {{ number_format($tot['rata_hpp_karton'], 0, ',', '.') }}
                        @else
                            <span style="color: #64748b; font-size: 1.15rem; font-weight: 700;">Belum Ditetapkan</span>
                        @endif
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if($finalizedCount > 0)
                    <span style="color: #0f172a; font-weight: 700;">Setara Rp {{ number_format($tot['rata_hpp_pcs'], 0, ',', '.') }} / Pcs</span>
                @else
                    <span style="color: #64748b; font-weight: 500;">Menunggu penarikan &amp; penetapan HPP</span>
                @endif
            </div>
        </div>
    </div>

    {{-- DUAL-VIEW CONTAINER UNTUK PACKAGING --}}
    <div id="compact-view-container">
        @include('produksi.partials.table-rekap-packaging-compact')
    </div>

    <div id="spreadsheet-view-container" style="display: none;">
        @include('produksi.partials.table-rekap-packaging-spreadsheet')
    </div>

{{-- ═════════════════════════════════════════════════════════════
     TAMPILAN 2: REKAPITULASI BULANAN (TREN 12 BULAN DALAM 1 TAHUN)
     ═════════════════════════════════════════════════════════════ --}}
@else
    {{-- BARIS KONTROL TAHUN --}}
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 1.25rem;">
        <div style="display: flex; flex-direction: column; min-width: 0; flex: 1;">
            <span style="font-weight: 800; font-size: 1.15rem; color: #0f172a; letter-spacing: -0.01em; white-space: nowrap;">
                Konsolidasi Tren Pengemasan &amp; HPP Tahunan
            </span>
            <span style="font-size: 0.825rem; color: #64748b; line-height: 1.4; white-space: nowrap; margin-top: 0.15rem;">
                Perbandingan akumulasi biaya, output, dan tren beban HPP antar bulan sepanjang tahun.
            </span>
        </div>

        <div style="display: flex; gap: 0.35rem; align-items: center; flex-shrink: 0; flex-wrap: nowrap;">
            {{-- Filter Tahun --}}
            <form action="{{ route('produksi.packaging.rekap') }}" method="GET" style="display: flex; gap: 0.2rem; align-items: center; background: #ffffff; padding: 0.15rem 0.35rem; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 2px rgba(0,0,0,0.02); margin: 0;">
                <input type="hidden" name="mode" value="bulanan">
                
                <select name="barang_jadi_id" class="form-control" style="font-size: 0.8125rem; padding: 0.15rem 0.35rem; height: 30px; border: none; font-weight: 700; color: #1e293b; min-width: 150px; cursor: pointer; background: transparent;" onchange="this.form.submit()">
                    <option value="">-- Semua Produk FG --</option>
                    @foreach ($barangJadiList as $b)
                        <option value="{{ $b->barang_id }}" {{ $b->barang_id == $barangJadiId ? 'selected' : '' }}>
                            {{ $b->barang_nm }}
                        </option>
                    @endforeach
                </select>

                <select name="tahun" class="form-control" style="font-size: 0.8125rem; padding: 0.15rem 0.5rem 0.15rem 0.35rem; height: 30px; border: none; font-weight: 700; color: #1e293b; min-width: 95px; cursor: pointer; background: transparent;" onchange="this.form.submit()">
                    @foreach ($yearsList as $yr)
                        <option value="{{ $yr }}" {{ $yr == $year ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                    @endforeach
                </select>
            </form>

            <button type="button" 
                    onclick="window.print()" 
                    class="btn btn-secondary" 
                    style="background: #ffffff; border: 1.5px solid #dc2626; color: #dc2626; font-size: 0.8125rem; font-weight: 700; padding: 0.42rem 0.75rem; box-shadow: 0 1px 2px rgba(0,0,0,0.03); display: inline-flex; align-items: center; gap: 0.35rem; transition: all 0.15s ease-in-out; white-space: nowrap;" 
                    onmouseover="this.style.background='#fef2f2'" 
                    onmouseout="this.style.background='#ffffff'" 
                    title="Cetak atau simpan PDF laporan konsolidasi tahunan">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>Cetak Laporan (PDF)</span>
            </button>
        </div>
    </div>

    {{-- 4 KARTU METRIK TAHUNAN PACKAGING --}}
    @php
        $anPck = $yearlyReport['totals'];
    @endphp
    <div class="executive-stat-grid">
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">Total Biaya Kemas (Tahun {{ $year }})</span>
                    <div class="executive-stat-value">Rp {{ number_format($anPck['annual_biaya'], 0, ',', '.') }}</div>
                </div>
                <div class="executive-stat-icon-box" style="background: #e0f2fe; color: #0284c7;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">Akumulasi Biaya Kemas 1 Tahun Fiskal</div>
        </div>

        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">Total Output Finish Good</span>
                    <div class="executive-stat-value">{{ number_format($anPck['annual_karton'], 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Karton</span></div>
                </div>
                <div class="executive-stat-icon-box" style="background: #ecfdf5; color: #059669;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">Setara {{ number_format($anPck['annual_pcs'], 0, ',', '.') }} Pcs terkemas</div>
        </div>

        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #d97706;">Total Biaya Kemasan Box &amp; Plastik</span>
                    <div class="executive-stat-value" style="color: #d97706;">Rp {{ number_format($anPck['annual_kemasan'], 0, ',', '.') }}</div>
                </div>
                <div class="executive-stat-icon-box" style="background: #fef3c7; color: #d97706;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">Bahan Pembungkus &amp; Packing Setahun</div>
        </div>

        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #059669;">Rata-Rata HPP per Karton</span>
                    <div class="executive-stat-value" style="font-family: monospace;">Rp {{ number_format($anPck['annual_hpp_karton'], 0, ',', '.') }}</div>
                </div>
                <div class="executive-stat-icon-box" style="background: #d1fae5; color: #059669;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext"><span style="color: #059669; font-weight: 700;">Setara Rp {{ number_format($anPck['annual_hpp_pcs'], 0, ',', '.') }} / Pcs</span></div>
        </div>
    </div>

    {{-- TABEL KONSOLIDASI 12 BULAN PACKAGING --}}
    @include('produksi.partials.table-rekap-packaging-bulanan')

@endif

{{-- MODAL VOID DANGER --}}
@include('produksi.packaging.partials.modal-void')

@endsection

@push('scripts')
    <script src="{{ asset('js/produksi/produksi-index.js') }}?v={{ filemtime(public_path('js/produksi/produksi-index.js')) }}"></script>
    <script src="{{ asset('js/produksi/packaging/packaging-index.js') }}"></script>
@endpush
