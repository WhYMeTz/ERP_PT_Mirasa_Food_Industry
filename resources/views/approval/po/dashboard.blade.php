@extends('layouts.executive')

@section('title', 'Persetujuan PO & Dashboard Eksekutif - PT Mirasa Food Industry')

@push('styles')
<style>
    .file-toolbar-right-actions { display:flex; align-items:center; justify-content:flex-end; gap:.6rem; flex-wrap:wrap; }
    .ac-page-title h1 { margin:0; font-size:1.35rem; font-weight:800; color:#0f172a; line-height:1.2; letter-spacing:-.01em; }
    .ac-page-title p { margin:.15rem 0 0; font-size:.8rem; color:#64748b; }
    .macos-pagination-wrap { display:flex !important; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; padding:1rem .25rem; }
    .ac-pager { display:inline-flex; align-items:center; gap:.3rem; }
    .ac-pg { display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:34px; padding:0 .7rem; border:1px solid #e2e8f0; border-radius:8px; background:#fff; color:#334155; font-size:.8rem; font-weight:600; text-decoration:none; box-sizing:border-box; transition:background .15s, border-color .15s; }
    a.ac-pg:hover { background:#f1f5f9; border-color:#cbd5e1; }
    .ac-pg.active { background:#18181b; border-color:#18181b; color:#fff; }
    .ac-pg.disabled { color:#cbd5e1; background:#f8fafc; cursor:not-allowed; }
    .ac-pg.dots { border:none; background:transparent; min-width:auto; padding:0 .2rem; }
    .acp-wrap { position:relative; }
    .acp-trigger { display:inline-flex; align-items:center; gap:.45rem; height:38px; padding:0 .85rem; background:#fff; border:1.5px solid #18181b; border-radius:10px; font-size:.82rem; font-weight:700; color:#18181b; cursor:pointer; font-family:inherit; white-space:nowrap; }
    .acp-trigger:hover { background:#f8fafc; }
    .acp-pop { position:absolute; right:0; top:calc(100% + 8px); z-index:60; width:max-content; max-width:calc(100vw - 2rem); background:#fff; border:1px solid #e2e8f0; border-radius:14px; box-shadow:0 20px 40px -8px rgba(15,23,42,.18), 0 6px 14px -6px rgba(15,23,42,.1); overflow:hidden; }
    .acp-pop[hidden] { display:none; }
    .acp-body { display:flex; }
    .acp-presets { display:flex; flex-direction:column; gap:.15rem; padding:.75rem; width:170px; border-right:1px solid #eef2f7; background:#fff; }
    .acp-presets button { text-align:left; padding:.55rem .75rem; border:none; background:transparent; border-radius:8px; font-size:.82rem; color:#475569; cursor:pointer; font-family:inherit; }
    .acp-presets button:hover { background:#f1f5f9; }
    .acp-presets button.active { background:#0f172a; color:#fff; font-weight:700; }
    .acp-cal { padding:.9rem 1rem .6rem; width:322px; box-sizing:border-box; }
    .acp-cal-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:.6rem; font-size:.88rem; color:#0f172a; }
    .acp-nav { width:30px; height:30px; border:1px solid #e2e8f0; background:#fff; border-radius:8px; cursor:pointer; font-size:1.1rem; line-height:1; color:#475569; }
    .acp-nav:hover { background:#f1f5f9; }
    .acp-dow, .acp-grid { display:grid; grid-template-columns:repeat(7, 1fr); }
    .acp-dow span { text-align:center; font-size:.7rem; font-weight:700; color:#94a3b8; padding:.3rem 0; }
    .acp-day { height:36px; border:none; background:transparent; font-size:.82rem; color:#1e293b; cursor:pointer; font-family:inherit; border-radius:0; }
    .acp-day.other { color:#cbd5e1; }
    .acp-day:hover:not(.edge) { background:#f1f5f9; }
    .acp-day.inrange { background:#eef2f7; }
    .acp-day.edge { background:#0f172a; color:#fff; font-weight:700; border-radius:8px; }
    .acp-day.range-start { border-top-right-radius:0; border-bottom-right-radius:0; }
    .acp-day.range-end { border-top-left-radius:0; border-bottom-left-radius:0; }
    .acp-day.today:not(.edge) { font-weight:800; box-shadow:inset 0 0 0 1.5px #cbd5e1; border-radius:8px; }
    .acp-foot { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.7rem 1rem; border-top:1px solid #eef2f7; }
    .acp-range { font-size:.78rem; color:#64748b; font-weight:600; }
    .acp-foot-btns { display:flex; align-items:center; gap:.5rem; }
    .acp-btn-ghost { border:none; background:transparent; color:#64748b; font-size:.8rem; font-weight:700; cursor:pointer; padding:.45rem .6rem; font-family:inherit; }
    .acp-btn-ghost:hover { color:#0f172a; }
    .acp-btn-primary { border:none; background:#0f172a; color:#fff; font-size:.8rem; font-weight:700; padding:.5rem 1rem; border-radius:8px; cursor:pointer; font-family:inherit; }
    .acp-btn-primary:hover { background:#1e293b; }
    @media (max-width: 640px) { .acp-body { flex-direction:column; } .acp-presets { width:auto; flex-direction:row; flex-wrap:wrap; border-right:none; border-bottom:1px solid #eef2f7; } .acp-cal { width:100%; } }
    .ac-inline-form { margin:0; display:inline-flex; }
    .ac-period { display:inline-flex; align-items:center; gap:.45rem; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:0 .65rem; height:38px; box-sizing:border-box; white-space:nowrap; font-size:.78rem; color:#64748b; }
    .ac-period svg { flex-shrink:0; }
    .ac-period input[type=date] { border:none; outline:none; background:transparent; font-size:.82rem; color:#0f172a; font-family:inherit; height:28px; }
    .ac-period .ac-sep { color:#94a3b8; }
    .ac-period .ac-reset { font-size:.75rem; font-weight:700; color:#dc2626; text-decoration:none; padding-left:.35rem; border-left:1px solid #e2e8f0; }
    .ac-no-result td { text-align:center; padding:3rem 1rem; color:#94a3b8; font-size:.85rem; }
    .table-search-box input { min-width:230px; }
</style>
@endpush

@section('content')
@php
    $acpFrom = request('date_from'); $acpTo = request('date_to');
    $acpToday = now()->startOfDay();
    $acpPresets = [
        'Hari Ini'         => [$acpToday->toDateString(), $acpToday->toDateString()],
        '7 Hari Terakhir'  => [$acpToday->copy()->subDays(6)->toDateString(), $acpToday->toDateString()],
        '30 Hari Terakhir' => [$acpToday->copy()->subDays(29)->toDateString(), $acpToday->toDateString()],
        'Bulan Ini'        => [$acpToday->copy()->startOfMonth()->toDateString(), $acpToday->toDateString()],
        'Bulan Lalu'       => [$acpToday->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $acpToday->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
    ];
    $acpLabel = 'Semua Tanggal';
    if ($acpFrom || $acpTo) {
        $acpLabel = ($acpFrom ? \Carbon\Carbon::parse($acpFrom)->translatedFormat('d M Y') : '...') . ' - ' . ($acpTo ? \Carbon\Carbon::parse($acpTo)->translatedFormat('d M Y') : '...');
        foreach ($acpPresets as $nm => [$pf, $pt]) {
            if ($pf === $acpFrom && $pt === $acpTo) { $acpLabel = $nm; break; }
        }
    }
    $periodQs = array_filter(request()->only(['date_from', 'date_to', 'q']), fn ($v) => $v !== null && $v !== '');
@endphp
<div class="macos-dashboard-container anim-fade-up">


    {{-- ==========================================================================
         EXECUTIVE INSIGHTS KPI CARDS (APPLE CARD MINIMALIST STYLE)
         ========================================================================== --}}
    <div class="macos-metrics-grid">
        
        {{-- Card 1: Menunggu Persetujuan --}}
        <a href="{{ route('gudang.po.approval_center', ['status' => 'PENDING_APPROVAL'] + $periodQs) }}" class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Menunggu Persetujuan</span>
                @if($pendingCount > 0)
                    <span class="kpi-chip red">Perlu Tindakan</span>
                @else
                    <span class="kpi-chip green">Semua Aman</span>
                @endif
            </div>
            <div class="kpi-value-big" style="{{ $pendingCount > 0 ? 'color: #dc2626;' : '' }}">
                {{ $pendingCount }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Dokumen</span>
            </div>
            <div class="kpi-sub-text">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Estimasi nilai: <strong>Rp {{ number_format($pendingTotalRp, 0, ',', '.') }}</strong></span>
            </div>
        </a>

        {{-- Card 2: Total Nilai Anggaran Pending --}}
        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Anggaran Belum Cair</span>
                <span class="kpi-chip neutral">Budget Pending</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                Rp {{ number_format($pendingTotalRp, 0, ',', '.') }}
            </div>
            <div class="kpi-sub-text">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <span>Akumulasi dari {{ $pendingCount }} pengadaan bahan baku</span>
            </div>
        </div>

        {{-- Card 3: Dokumen Perlu Revisi --}}
        <a href="{{ route('gudang.po.approval_center', ['status' => 'REVISION'] + $periodQs) }}" class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Perlu Revisi</span>
                <span class="kpi-chip {{ $revisionCount > 0 ? 'blue' : 'neutral' }}">{{ $revisionCount }} PO</span>
            </div>
            <div class="kpi-value-big" style="{{ $revisionCount > 0 ? 'color: #2563eb;' : '' }}">
                {{ $revisionCount }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Dokumen</span>
            </div>
            <div class="kpi-sub-text">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Dikembalikan ke staf untuk koreksi harga/qty</span>
            </div>
        </a>

        {{-- Card 4: Disetujui Bulan Ini --}}
        <a href="{{ route('gudang.po.approval_center', ['status' => 'HISTORY'] + $periodQs) }}" class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">{{ $periodActive ? 'Disetujui Periode Ini' : 'Disetujui Bulan Ini' }}</span>
                <span class="kpi-chip green">{{ $periodLabel }}</span>
            </div>
            <div class="kpi-value-big" style="color: #059669;">
                {{ $approvedThisMonthCount }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">PO Sah</span>
            </div>
            <div class="kpi-sub-text">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Realisasi belanja: <strong>Rp {{ number_format($approvedThisMonthRp, 0, ',', '.') }}</strong></span>
            </div>
        </a>

    </div>

    {{-- ==========================================================================
         3. MAIN DOCUMENT TABLE ("ANTREAN PERSETUJUAN PO")
         ========================================================================== --}}
    <div class="macos-content-section">
        
        {{-- Section Title & Filter Tabs Toolbar --}}
        <div class="your-file-toolbar">
            <div class="file-toolbar-left-tabs">
                <a href="{{ route('gudang.po.approval_center', $periodQs) }}" 
                   class="btn-tab-pill {{ $statusFilter === 'ALL' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="1.8"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 7v5l3 3"/></svg>
                    <span>Semua Antrean</span>
                </a>

                <a href="{{ route('gudang.po.approval_center', ['status' => 'PENDING_APPROVAL'] + $periodQs) }}" 
                   class="btn-tab-pill {{ $statusFilter === 'PENDING_APPROVAL' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-width="1.8"/></svg>
                    <span>Menunggu Persetujuan</span>
                    @if($pendingCount > 0)
                        <span class="tab-badge-pill red">{{ $pendingCount }}</span>
                    @endif
                </a>

                <a href="{{ route('gudang.po.approval_center', ['status' => 'REVISION'] + $periodQs) }}" 
                   class="btn-tab-pill {{ $statusFilter === 'REVISION' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Perlu Revisi</span>
                    @if($revisionCount > 0)
                        <span class="tab-badge-pill blue">{{ $revisionCount }}</span>
                    @endif
                </a>

                <a href="{{ route('gudang.po.approval_center', ['status' => 'HISTORY'] + $periodQs) }}" 
                   class="btn-tab-pill {{ $statusFilter === 'HISTORY' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Riwayat Selesai</span>
                </a>
            </div>

            <div class="file-toolbar-right-actions">
            {{-- PERIODE (rentang tanggal PO) - sejajar dengan tab antrean --}}
            {{-- PERIODE: pilih rentang tanggal PO (preset + kalender) --}}
            <form method="GET" action="{{ route('gudang.po.approval_center') }}" id="acPeriodForm" class="ac-inline-form">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <input type="hidden" name="q" id="acQueryHidden" value="{{ request('q') }}">
                <input type="hidden" name="date_from" id="acDateFrom" value="{{ request('date_from') }}">
                <input type="hidden" name="date_to" id="acDateTo" value="{{ request('date_to') }}">

                <div class="acp-wrap" id="acpWrap">
                    <button type="button" class="acp-trigger" id="acpTrigger" aria-haspopup="dialog" aria-expanded="false">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span id="acpTriggerLabel">{{ $acpLabel }}</span>
                    </button>

                    <div class="acp-pop" id="acpPop" role="dialog" aria-label="Pilih periode" hidden>
                        <div class="acp-body">
                            <div class="acp-presets" id="acpPresets">
                                <button type="button" data-preset="all">Semua Tanggal</button>
                                <button type="button" data-preset="today">Hari Ini</button>
                                <button type="button" data-preset="7d">7 Hari Terakhir</button>
                                <button type="button" data-preset="30d">30 Hari Terakhir</button>
                                <button type="button" data-preset="month">Bulan Ini</button>
                                <button type="button" data-preset="lastmonth">Bulan Lalu</button>
                            </div>
                            <div class="acp-cal">
                                <div class="acp-cal-head">
                                    <button type="button" class="acp-nav" id="acpPrev" aria-label="Bulan sebelumnya">&lsaquo;</button>
                                    <strong id="acpMonthLabel">-</strong>
                                    <button type="button" class="acp-nav" id="acpNext" aria-label="Bulan berikutnya">&rsaquo;</button>
                                </div>
                                <div class="acp-dow"><span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span></div>
                                <div class="acp-grid" id="acpGrid"></div>
                            </div>
                        </div>
                        <div class="acp-foot">
                            <span class="acp-range" id="acpRangeText">Semua tanggal</span>
                            <div class="acp-foot-btns">
                                <button type="button" class="acp-btn-ghost" id="acpThisMonth">Bulan Ini</button>
                                <button type="button" class="acp-btn-primary" id="acpApply">Terapkan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
                <div class="table-search-box">
                    <svg width="14" height="14" fill="none" stroke="#94a3b8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" id="tableFilterInput" placeholder="Cari mitra supplier, no. PO, atau nama barang..." value="{{ request('q') }}" autocomplete="off" oninput="filterFileTable(this.value)">
                </div>
            </div>
        </div>

        {{-- Table Container --}}
        <div class="file-table-container">
            <table class="macos-file-table" id="macosFileTable">
                <thead>
                    <tr>
                        <th style="width: 44px; text-align: center;">
                            <input type="checkbox" class="macos-checkbox-head" id="selectAllCheckbox" onclick="toggleSelectAll(this)">
                        </th>
                        <th style="width: 30%;">Nomor PO &amp; Komoditas</th>
                        <th style="width: 22%;">Mitra Supplier &amp; Tgl</th>
                        <th style="width: 16%;">Diajukan Oleh</th>
                        <th style="width: 15%;">Total Anggaran</th>
                        <th style="width: 10%; text-align: center;">Status</th>
                        <th style="width: 7%; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($poList as $index => $po)
                        @php
                            $firstDetail = $po->details->first();
                            $commodityDesc = $firstDetail ? ($firstDetail->barang?->barang_nm ?? $firstDetail->barang_nm ?? 'Bahan Pokok') : 'Pengadaan Pabrik';
                            if ($po->details->count() > 1) {
                                $commodityDesc .= ' (+' . ($po->details->count() - 1) . ' item lain)';
                            }
                            $creatorName = $po->creator_name;
                            $formattedDate = \Carbon\Carbon::parse($po->po_tgl ?? $po->created_at)->translatedFormat('d M Y');
                            $nominalStr = 'Rp ' . number_format($po->total_tagihan ?? 0, 0, ',', '.');
                            $supplierNm = $po->supplier?->supplier_nm ?? 'Supplier Terdaftar';
                            $menuId = 'actionMenu_' . $po->po_id;
                            $barangNames = $po->details->map(fn($d) => ($d->barang?->barang_nm ?? $d->barang_nm ?? '') . ' ' . ($d->barang?->barang_cd ?? ''))->implode(' ');
                            $searchBlob = mb_strtolower($po->po_no . ' ' . $supplierNm . ' ' . $barangNames);
                            $rowDate = \Carbon\Carbon::parse($po->po_tgl ?? $po->created_at)->format('Y-m-d');
                        @endphp
                        <tr class="file-row {{ $po->status_cd === 'PENDING_APPROVAL' ? 'pending-highlight' : '' }}" data-search="{{ $searchBlob }}" data-date="{{ $rowDate }}">
                            {{-- Checkbox --}}
                            <td style="text-align: center;">
                                <input type="checkbox" class="macos-checkbox" value="{{ $po->po_id }}">
                            </td>

                            {{-- Nomor Dokumen & Komoditas --}}
                            <td>
                                <div class="file-name-cell">
                                    <div class="doc-icon-wrap {{ $po->status_cd === 'PENDING_APPROVAL' ? 'red' : ($po->status_cd === 'REVISION' ? 'blue' : 'gray') }}">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </div>
                                    <div style="min-width: 0;">
                                        <a href="{{ route('gudang.po.review', $po->po_id) }}" class="file-title-link">
                                            {{ $po->po_no }}
                                        </a>
                                        <div class="commodity-sub-label" title="{{ $commodityDesc }}">
                                            {{ Str::limit($commodityDesc, 38) }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Mitra Supplier & Tanggal --}}
                            <td>
                                <div class="supplier-cell-wrap">
                                    <span class="supplier-name-text">{{ Str::limit($supplierNm, 26) }}</span>
                                    <span class="supplier-date-sub">{{ $formattedDate }}</span>
                                </div>
                            </td>

                            {{-- Diajukan Oleh --}}
                            <td>
                                <div class="shared-by-cell">
                                    <div class="shared-avatar">
                                        {{ strtoupper(substr($creatorName, 0, 1)) }}
                                    </div>
                                    <span class="shared-name">{{ Str::limit($creatorName, 22) }}</span>
                                </div>
                            </td>

                            {{-- Total Anggaran --}}
                            <td>
                                <span class="file-nominal-bold">{{ $nominalStr }}</span>
                                <div style="font-size: 0.7rem; color: #94a3b8;">{{ $po->details->count() }} item barang</div>
                            </td>

                            {{-- Status Badge --}}
                            <td style="text-align: center;">
                                @if($po->status_cd === 'PENDING_APPROVAL')
                                    <span class="status-chip-clean chip-pending">Pending</span>
                                @elseif($po->status_cd === 'REVISION')
                                    <span class="status-chip-clean chip-revision">Revisi</span>
                                @elseif(in_array($po->status_cd, ['APPROVED', 'COMPLETED', 'PARTIAL', 'ORDERED']))
                                    <span class="status-chip-clean chip-approved">Disetujui</span>
                                @elseif($po->status_cd === 'REJECTED')
                                    <span class="status-chip-clean chip-rejected">Ditolak</span>
                                @else
                                    <span class="status-chip-clean chip-default">{{ $po->status_cd }}</span>
                                @endif
                            </td>

                            {{-- Action Menu (Titik 3) --}}
                            <td style="text-align: right; position: relative;">
                                <div style="display: inline-flex; align-items: center; justify-content: flex-end;">
                                    <button type="button" 
                                            class="btn-row-action-dots" 
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')"
                                            title="Menu Tindakan">
                                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" style="pointer-events: none;"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                                    </button>
                                </div>

                                {{-- Dropdown Floating Menu --}}
                                <div id="{{ $menuId }}" class="action-dropdown-menu macos-action-popup">
                                    <a href="{{ route('gudang.po.review', $po->po_id) }}" class="action-dropdown-item {{ $po->status_cd === 'PENDING_APPROVAL' ? 'pending-action-item' : '' }}">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        <span>{{ $po->status_cd === 'PENDING_APPROVAL' ? 'Tinjau & Setujui' : 'Lihat Detail PO' }}</span>
                                    </a>
                                    <a href="{{ route('gudang.po.export-pdf', $po->po_id) }}" target="_blank" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        <span>Download PDF</span>
                                    </a>
                                    <div style="height: 1px; background: #f4f4f5; margin: 4px 0;"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="confirmDeletePo('{{ $po->po_id }}', '{{ $po->po_no }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Batalkan PO</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 4.5rem 1rem;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.75rem;">
                                    <svg width="52" height="52" fill="none" stroke="#d4d4d8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <div style="font-weight: 700; color: #18181b; font-size: 0.95rem;">Tidak Ada Antrean Persetujuan</div>
                                    <div style="font-size: 0.8125rem; color: #71717a;">Semua dokumen PO pada filter ini sudah selesai ditindaklanjuti.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($poList->hasPages())
        <div class="macos-pagination-wrap">
            <span class="pagination-summary">
                Menampilkan {{ $poList->firstItem() ?? 0 }} - {{ $poList->lastItem() ?? 0 }} dari {{ $poList->total() }} dokumen PO
            </span>
            @php
                $acCur  = $poList->currentPage();
                $acLast = $poList->lastPage();
                $acFrom = max(1, $acCur - 2);
                $acTo   = min($acLast, $acCur + 2);
                $acUrl  = fn ($page) => $poList->appends(request()->query())->url($page);
            @endphp
            <nav class="ac-pager" aria-label="Navigasi halaman">
                @if($poList->onFirstPage())
                    <span class="ac-pg disabled">&lsaquo; Prev</span>
                @else
                    <a class="ac-pg" href="{{ $acUrl($acCur - 1) }}" rel="prev">&lsaquo; Prev</a>
                @endif

                @if($acFrom > 1)
                    <a class="ac-pg" href="{{ $acUrl(1) }}">1</a>
                    @if($acFrom > 2)<span class="ac-pg dots">&hellip;</span>@endif
                @endif

                @for($pg = $acFrom; $pg <= $acTo; $pg++)
                    @if($pg === $acCur)
                        <span class="ac-pg active">{{ $pg }}</span>
                    @else
                        <a class="ac-pg" href="{{ $acUrl($pg) }}">{{ $pg }}</a>
                    @endif
                @endfor

                @if($acTo < $acLast)
                    @if($acTo < $acLast - 1)<span class="ac-pg dots">&hellip;</span>@endif
                    <a class="ac-pg" href="{{ $acUrl($acLast) }}">{{ $acLast }}</a>
                @endif

                @if($poList->hasMorePages())
                    <a class="ac-pg" href="{{ $acUrl($acCur + 1) }}" rel="next">Next &rsaquo;</a>
                @else
                    <span class="ac-pg disabled">Next &rsaquo;</span>
                @endif
            </nav>
        </div>
        @endif

    </div>

</div>

{{-- Scripts for search & smart action dropdown positioning --}}
<script>
(function () {
    'use strict';
    // Satu kali pasang di document (event delegation) supaya tetap jalan walau konten halaman
    // di-render ulang oleh layout (auto refresh / navigasi parsial).
    if (window.__acPeriodBound) { try { window.__acRefresh && window.__acRefresh(); } catch (e) {} return; }
    window.__acPeriodBound = true;

    var BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var BLN_S = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    var PRESETS = ['all','today','7d','30d','month','lastmonth'];
    var LABELS = { all: 'Semua Tanggal', today: 'Hari Ini', '7d': '7 Hari Terakhir', '30d': '30 Hari Terakhir', month: 'Bulan Ini', lastmonth: 'Bulan Lalu' };
    var $ = function (id) { return document.getElementById(id); };

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function parse(s) { if (!s) return null; var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
    function human(d) { return pad(d.getDate()) + ' ' + BLN_S[d.getMonth()] + ' ' + d.getFullYear(); }
    function todayDate() { var t = new Date(); return new Date(t.getFullYear(), t.getMonth(), t.getDate()); }

    var selFrom = null, selTo = null, view = null, loaded = false;

    function loadFromHidden() {
        var f = $('acDateFrom'), t = $('acDateTo');
        selFrom = f ? parse(f.value) : null;
        selTo = t ? parse(t.value) : null;
        var base = selFrom || todayDate();
        view = new Date(base.getFullYear(), base.getMonth(), 1);
        loaded = true;
    }

    function rangeFor(key) {
        var t = todayDate(), y = t.getFullYear(), m = t.getMonth();
        switch (key) {
            case 'all': return [null, null];
            case 'today': return [t, t];
            case '7d': return [new Date(y, m, t.getDate() - 6), t];
            case '30d': return [new Date(y, m, t.getDate() - 29), t];
            case 'month': return [new Date(y, m, 1), t];
            case 'lastmonth': return [new Date(y, m - 1, 1), new Date(y, m, 0)];
        }
    }
    function detectPreset(from, to) {
        var f = from ? ymd(from) : '', t = to ? ymd(to) : '', found = null;
        PRESETS.forEach(function (k) {
            var r = rangeFor(k), rf = r[0] ? ymd(r[0]) : '', rt = r[1] ? ymd(r[1]) : '';
            if (!found && rf === f && rt === t) found = k;
        });
        return found;
    }
    function rangeText() {
        if (!selFrom && !selTo) return 'Semua tanggal';
        if (selFrom && !selTo) return human(selFrom) + ' \u2013 ...';
        if (!selFrom && selTo) return '... \u2013 ' + human(selTo);
        return human(selFrom) + ' \u2013 ' + human(selTo);
    }

    function render() {
        var grid = $('acpGrid'); if (!grid) return;
        if (!loaded) loadFromHidden();
        $('acpMonthLabel').textContent = BULAN[view.getMonth()] + ' ' + view.getFullYear();
        var first = new Date(view.getFullYear(), view.getMonth(), 1);
        var start = new Date(first); start.setDate(1 - first.getDay());
        var today = todayDate(), html = '';
        for (var i = 0; i < 42; i++) {
            var d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
            var cls = 'acp-day';
            if (d.getMonth() !== view.getMonth()) cls += ' other';
            if (+d === +today) cls += ' today';
            var isS = selFrom && +d === +selFrom, isE = selTo && +d === +selTo;
            if (isS || isE) cls += ' edge';
            if (selFrom && selTo && d > selFrom && d < selTo) cls += ' inrange';
            if (isS && selTo && +selFrom !== +selTo) cls += ' range-start';
            if (isE && selFrom && +selFrom !== +selTo) cls += ' range-end';
            html += '<button type="button" class="' + cls + '" data-d="' + ymd(d) + '">' + d.getDate() + '</button>';
        }
        grid.innerHTML = html;
        $('acpRangeText').textContent = rangeText();
        var k = detectPreset(selFrom, selTo);
        var btns = document.querySelectorAll('#acpPresets button');
        for (var j = 0; j < btns.length; j++) btns[j].classList.toggle('active', btns[j].getAttribute('data-preset') === k);
    }

    function setOpen(open) {
        var pop = $('acpPop'), tr = $('acpTrigger'); if (!pop) return;
        if (open) { loadFromHidden(); render(); }
        pop.hidden = !open;
        if (tr) tr.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function apply() {
        $('acDateFrom').value = selFrom ? ymd(selFrom) : '';
        $('acDateTo').value = selTo ? ymd(selTo) : (selFrom ? ymd(selFrom) : '');
        $('acPeriodForm').submit();
    }

    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!t.closest) return;
        var pop = $('acpPop'); if (!pop) return;

        if (t.closest('#acpTrigger')) { setOpen(pop.hidden); return; }

        if (t.closest('#acpPop')) {
            var day = t.closest('.acp-day');
            if (day) {
                var d = parse(day.getAttribute('data-d'));
                if (!selFrom || (selFrom && selTo)) { selFrom = d; selTo = null; }
                else if (d < selFrom) { selTo = selFrom; selFrom = d; }
                else { selTo = d; }
                render(); return;
            }
            var pre = t.closest('#acpPresets button');
            if (pre) {
                var r = rangeFor(pre.getAttribute('data-preset'));
                selFrom = r[0]; selTo = r[1];
                if (selFrom) view = new Date(selFrom.getFullYear(), selFrom.getMonth(), 1);
                render(); return;
            }
            if (t.closest('#acpPrev')) { view = new Date(view.getFullYear(), view.getMonth() - 1, 1); render(); return; }
            if (t.closest('#acpNext')) { view = new Date(view.getFullYear(), view.getMonth() + 1, 1); render(); return; }
            if (t.closest('#acpThisMonth')) { var m = rangeFor('month'); selFrom = m[0]; selTo = m[1]; view = new Date(selFrom.getFullYear(), selFrom.getMonth(), 1); render(); return; }
            if (t.closest('#acpApply')) { apply(); return; }
            return;
        }
        if (!pop.hidden) setOpen(false); // klik di luar popup
    });
    document.addEventListener('keydown', function (e) {
        var pop = $('acpPop');
        if (e.key === 'Escape' && pop && !pop.hidden) setOpen(false);
    });

    // ---------- Filter baris tabel (huruf besar/kecil diabaikan) ----------
    function applyFileTableFilter() {
        var input = $('tableFilterInput');
        var q = (input ? input.value : '').trim().toLowerCase();
        var f = $('acDateFrom'), t = $('acDateTo');
        var from = f ? f.value : '', to = t ? t.value : '';
        var rows = document.querySelectorAll('#macosFileTable tbody tr.file-row'), visible = 0;
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var okText = !q || (row.getAttribute('data-search') || row.textContent.toLowerCase()).indexOf(q) !== -1;
            var d = row.getAttribute('data-date') || '';
            var show = okText && (!from || d >= from) && (!to || d <= to);
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        }
        var tbody = document.querySelector('#macosFileTable tbody'), empty = $('acNoResult');
        if (tbody && rows.length && visible === 0) {
            if (!empty) {
                empty = document.createElement('tr');
                empty.id = 'acNoResult'; empty.className = 'ac-no-result';
                empty.innerHTML = '<td colspan="7">Tidak ada PO yang cocok dengan pencarian / periode ini.</td>';
                tbody.appendChild(empty);
            }
        } else if (empty) { empty.remove(); }
    }

    var timer;
    window.filterFileTable = function () {
        applyFileTableFilter();
        clearTimeout(timer);
        timer = setTimeout(function () {
            var input = $('tableFilterInput'), hidden = $('acQueryHidden');
            if (input && hidden && hidden.value !== input.value.trim()) {
                hidden.value = input.value.trim();
                $('acPeriodForm').submit();
            }
        }, 600);
    };

    // ---------- Ganti kotak "Search file, supplier, or PO number..." di header layout dengan judul ----------
    function replaceTopSearch() {
        var topSearch = document.querySelector('input[placeholder^="Search file"]');
        if (!topSearch || !$('acpPop')) return;
        var wrap = topSearch.closest('[class*="search"]') || topSearch.parentElement;
        // Pengaman: jangan pernah mengganti elemen besar yang membungkus konten halaman
        if (!wrap || wrap === document.body || wrap.contains($('acpPop')) || wrap.contains(document.querySelector('.macos-dashboard-container'))) { wrap = topSearch; }
        var title = document.createElement('div');
        title.className = 'ac-page-title';
        title.innerHTML = '<h1>Persetujuan PO Pembelian</h1><p>Antrean &amp; dashboard persetujuan pengadaan bahan baku</p>';
        wrap.replaceWith(title);
    }

    window.__acRefresh = function () { loaded = false; replaceTopSearch(); applyFileTableFilter(); };
    window.__acRefresh();
    // Layout bisa membangun header belakangan / me-render ulang: pantau sampai judul terpasang
    if (window.MutationObserver) {
        var obs = new MutationObserver(function () {
            if (document.querySelector('input[placeholder^="Search file"]')) replaceTopSearch();
        });
        obs.observe(document.body, { childList: true, subtree: true });
    }
    document.addEventListener('DOMContentLoaded', window.__acRefresh);
})();
</script>

@push('scripts')
<script>
    function toggleSelectAll(masterCheckbox) {
        const checkboxes = document.querySelectorAll('.macos-checkbox');
        checkboxes.forEach(cb => {
            cb.checked = masterCheckbox.checked;
            const row = cb.closest('tr');
            if (row) {
                row.classList.toggle('selected', masterCheckbox.checked);
            }
        });
    }
</script>
@endpush
@endsection