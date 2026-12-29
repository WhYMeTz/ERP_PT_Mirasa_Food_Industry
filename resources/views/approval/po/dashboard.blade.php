@extends('layouts.executive')

@section('title', 'Persetujuan PO & Dashboard Eksekutif - PT Mirasa Food Industry')


@section('content')
<div class="macos-dashboard-container anim-fade-up">
<style>
    .ac-head { display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:.75rem; margin-bottom:1.25rem; }
    .ac-crumb { font-size:.8rem; color:#64748b; margin-bottom:.15rem; }
    .ac-title { font-size:1.75rem; font-weight:800; color:#0f172a; margin:0; letter-spacing:-.02em; }
    .ac-topbar { display:flex; align-items:center; flex-wrap:wrap; gap:.6rem; margin:0; }
    .ac-search { min-height:38px; }
    .file-toolbar-right-actions { margin-left:auto; }
    .file-toolbar-right-actions .ac-topbar { justify-content:flex-end; }
    /* kotak pencarian bawaan layout disembunyikan di halaman ini */
    div:has(> input[placeholder^="Search file"]) { display:none !important; }
    .ac-period { display:inline-flex; align-items:center; gap:.45rem; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:.3rem .6rem; min-height:38px; box-sizing:border-box; font-size:.78rem; color:#64748b; }
    .ac-period svg { flex-shrink:0; }
    .ac-period input[type=date] { border:none; outline:none; background:transparent; font-size:.82rem; color:#0f172a; font-family:inherit; height:28px; }
    .ac-period .ac-sep { color:#94a3b8; }
    .ac-period .ac-reset { font-size:.75rem; font-weight:700; color:#dc2626; text-decoration:none; padding-left:.35rem; border-left:1px solid #e2e8f0; }
    .ac-no-result td { text-align:center; padding:3rem 1rem; color:#94a3b8; font-size:.85rem; }
    .table-search-box input { min-width:240px; }
    .ac-bulk { position:fixed; left:50%; bottom:1.5rem; transform:translate(-50%, 140%); display:flex; align-items:center; gap:.5rem; background:#18181b; color:#fff; border-radius:14px; padding:.55rem .65rem .55rem 1rem; box-shadow:0 12px 32px rgba(0,0,0,.28); z-index:900; transition:transform .2s ease; }
    .ac-bulk.show { transform:translate(-50%, 0); }
    .ac-bulk-count { font-size:.8125rem; font-weight:700; margin-right:.35rem; white-space:nowrap; }
    .ac-bulk button { border:1px solid rgba(255,255,255,.18); background:transparent; color:#fff; border-radius:9px; padding:.45rem .85rem; font-size:.8125rem; font-weight:700; cursor:pointer; font-family:inherit; }
    .ac-bulk button:hover:not(:disabled) { background:rgba(255,255,255,.12); }
    .ac-bulk button:disabled { opacity:.4; cursor:not-allowed; }
    .ac-bulk .ac-bulk-ok { background:#fff; color:#18181b; border-color:#fff; }
    .ac-bulk .ac-bulk-ok:hover:not(:disabled) { background:#e4e4e7; }
    .ac-bulk .ac-bulk-del { color:#fca5a5; }
    .ac-bulk .ac-bulk-x { border:none; padding:.45rem .6rem; font-size:1rem; line-height:1; }
</style>

    {{-- JUDUL HALAMAN --}}
    <div class="ac-head">
    <div>
        <h1 class="ac-title">Persetujuan PO Pembelian</h1>
        <div class="ac-crumb">Pusat Persetujuan &bull; PT Mirasa Food Industry</div>
    </div>
    </div>

    {{-- ==========================================================================
         EXECUTIVE INSIGHTS KPI CARDS (APPLE CARD MINIMALIST STYLE)
         ========================================================================== --}}
    <div class="macos-metrics-grid">
        
        {{-- Card 1: Menunggu Persetujuan --}}
        <a href="{{ route('gudang.po.approval_center', ['status' => 'PENDING_APPROVAL']) }}" class="macos-kpi-card">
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
        <a href="{{ route('gudang.po.approval_center', ['status' => 'REVISION']) }}" class="macos-kpi-card">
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
        <a href="{{ route('gudang.po.approval_center', ['status' => 'HISTORY']) }}" class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Disetujui Bulan Ini</span>
                <span class="kpi-chip green">{{ now()->translatedFormat('F Y') }}</span>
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
                <a href="{{ route('gudang.po.approval_center') }}" 
                   class="btn-tab-pill {{ $statusFilter === 'ALL' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke-width="1.8"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 7v5l3 3"/></svg>
                    <span>Semua Antrean</span>
                </a>

                <a href="{{ route('gudang.po.approval_center', ['status' => 'PENDING_APPROVAL']) }}" 
                   class="btn-tab-pill {{ $statusFilter === 'PENDING_APPROVAL' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-width="1.8"/></svg>
                    <span>Menunggu Persetujuan</span>
                    @if($pendingCount > 0)
                        <span class="tab-badge-pill red">{{ $pendingCount }}</span>
                    @endif
                </a>

                <a href="{{ route('gudang.po.approval_center', ['status' => 'REVISION']) }}" 
                   class="btn-tab-pill {{ $statusFilter === 'REVISION' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Perlu Revisi</span>
                    @if($revisionCount > 0)
                        <span class="tab-badge-pill blue">{{ $revisionCount }}</span>
                    @endif
                </a>

                <a href="{{ route('gudang.po.approval_center', ['status' => 'HISTORY']) }}" 
                   class="btn-tab-pill {{ $statusFilter === 'HISTORY' ? 'active' : '' }}">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Riwayat Selesai</span>
                </a>
            </div>

            <div class="file-toolbar-right-actions">
                <form method="GET" action="{{ route('gudang.po.approval_center') }}" id="acPeriodForm" class="ac-topbar">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <input type="hidden" name="q" id="acQueryHidden" value="{{ request('q') }}">
                    <div class="table-search-box ac-search">
                        <svg width="14" height="14" fill="none" stroke="#94a3b8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" id="tableFilterInput" placeholder="Cari mitra supplier, no. PO, atau nama barang..." value="{{ request('q') }}" autocomplete="off" oninput="filterFileTable(this.value)" onkeydown="if (event.key === 'Enter') event.preventDefault()">
                    </div>
                    <div class="ac-period" title="Periode tanggal PO">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Periode</span>
                        <input type="date" name="date_from" id="acDateFrom" value="{{ request('date_from') }}" aria-label="Dari tanggal">
                        <span class="ac-sep">&ndash;</span>
                        <input type="date" name="date_to" id="acDateTo" value="{{ request('date_to') }}" aria-label="Sampai tanggal">
                        @if(request('q') || request('date_from') || request('date_to'))
                            <a href="{{ route('gudang.po.approval_center', request('status') ? ['status' => request('status')] : []) }}" class="ac-reset">Reset</a>
                        @endif
                    </div>
                </form>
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
                        <tr class="file-row {{ $po->status_cd === 'PENDING_APPROVAL' ? 'pending-highlight' : '' }}" data-search="{{ $searchBlob }}" data-date="{{ $rowDate }}" data-status="{{ $po->status_cd }}" data-po-no="{{ $po->po_no }}">
                            {{-- Checkbox --}}
                            <td style="text-align: center;">
                                <input type="checkbox" class="macos-checkbox" value="{{ $po->po_id }}" onchange="updateSelection()">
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
            <div>
                {{ $poList->appends(request()->query())->links() }}
            </div>
        </div>
        @endif

    </div>

</div>

{{-- Scripts for search & smart action dropdown positioning --}}
@php
    $editTpl = \Illuminate\Support\Facades\Route::has('gudang.po.edit') ? route('gudang.po.edit', '__ID__') : null;
@endphp
{{-- Bilah aksi untuk baris yang diceklis --}}
<div class="ac-bulk" id="acBulkBar" role="toolbar" aria-label="Aksi untuk PO terpilih">
    <span class="ac-bulk-count" id="acBulkCount">0 dipilih</span>
    <button type="button" class="ac-bulk-ok" id="acBulkApprove" onclick="bulkApprovePo()">Setujui Semua</button>
    <button type="button" id="acBulkEdit" onclick="bulkEditPo()">Edit</button>
    <button type="button" class="ac-bulk-del" id="acBulkDelete" onclick="bulkCancelPo()">Batalkan PO</button>
    <button type="button" class="ac-bulk-x" onclick="clearSelection()" title="Batalkan pilihan" aria-label="Batalkan pilihan">&times;</button>
</div>

<script data-spa-run>
    // Filter baris (tidak peduli huruf besar/kecil): mitra supplier, no. PO, nama barang + rentang tanggal
    function applyFileTableFilter() {
        const input = document.getElementById('tableFilterInput');
        const q = (input ? input.value : '').trim().toLowerCase();
        const from = (document.getElementById('acDateFrom') || {}).value || '';
        const to = (document.getElementById('acDateTo') || {}).value || '';
        let visible = 0;
        document.querySelectorAll('#macosFileTable tbody tr.file-row').forEach(row => {
            const okText = !q || (row.dataset.search || row.textContent.toLowerCase()).includes(q);
            const d = row.dataset.date || '';
            const okDate = (!from || d >= from) && (!to || d <= to);
            const show = okText && okDate;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        const tbody = document.querySelector('#macosFileTable tbody');
        let empty = document.getElementById('acNoResult');
        const hasRows = document.querySelector('#macosFileTable tbody tr.file-row');
        if (hasRows && visible === 0) {
            if (!empty) {
                empty = document.createElement('tr');
                empty.id = 'acNoResult';
                empty.className = 'ac-no-result';
                empty.innerHTML = '<td colspan="7">Tidak ada PO yang cocok dengan pencarian / periode ini.</td>';
                tbody.appendChild(empty);
            }
        } else if (empty) {
            empty.remove();
        }
        if (typeof updateSelection === 'function') updateSelection();
    }

    var acTimer;   // var: aman kalau skrip dijalankan ulang
    function filterFileTable() {
        applyFileTableFilter();
        // Sinkronkan ke server (agar mencakup semua halaman) setelah berhenti mengetik
        clearTimeout(acTimer);
        acTimer = setTimeout(() => {
            const input = document.getElementById('tableFilterInput');
            const hidden = document.getElementById('acQueryHidden');
            if (hidden && input && hidden.value !== input.value.trim()) {
                hidden.value = input.value.trim();
                document.getElementById('acPeriodForm').submit();
            }
        }, 600);
    }

    function initAcPage() {
        const from = document.getElementById('acDateFrom');
        const to = document.getElementById('acDateTo');
        [from, to].forEach(el => el && el.addEventListener('change', () => {
            if (from.value && to.value && from.value > to.value) { (el === from ? to : from).value = el.value; }
            applyFileTableFilter();
            document.getElementById('acPeriodForm').submit();
        }));

        applyFileTableFilter();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAcPage);
    } else {
        initAcPage();
    }

    var AC_APPROVE_URL = @json(route('gudang.po.approve_internal', '__ID__'));
    var AC_EDIT_URL    = @json($editTpl);
    var AC_CANCEL_URL  = @json(route('gudang.po.cancel', '__ID__'));
    var AC_CSRF        = @json(csrf_token());

    function acRowsVisible() {
        return Array.from(document.querySelectorAll('.macos-checkbox')).filter(function (cb) {
            var row = cb.closest('tr');
            return row && row.style.display !== 'none';
        });
    }
    function acSelected() {
        return acRowsVisible().filter(function (cb) { return cb.checked; }).map(function (cb) {
            var row = cb.closest('tr');
            return { id: cb.value, status: row.dataset.status, no: row.dataset.poNo };
        });
    }

    function toggleSelectAll(master) {
        // hanya baris yang sedang tampil (hasil pencarian/filter)
        acRowsVisible().forEach(function (cb) { cb.checked = master.checked; });
        updateSelection();
    }

    function updateSelection() {
        document.querySelectorAll('.macos-checkbox').forEach(function (cb) {
            var row = cb.closest('tr');
            if (row) row.classList.toggle('selected', cb.checked);
        });
        var sel = acSelected();
        var pending = sel.filter(function (x) { return x.status === 'PENDING_APPROVAL'; });
        var bar = document.getElementById('acBulkBar');
        if (!bar) return;
        bar.classList.toggle('show', sel.length > 0);
        document.getElementById('acBulkCount').textContent = sel.length + ' dipilih';

        var ok = document.getElementById('acBulkApprove');
        ok.textContent = 'Setujui Semua (' + pending.length + ')';
        ok.disabled = pending.length === 0;
        ok.title = pending.length === 0 ? 'Tidak ada PO berstatus menunggu persetujuan di pilihan ini' : '';

        var edit = document.getElementById('acBulkEdit');
        edit.disabled = sel.length !== 1 || !AC_EDIT_URL;
        edit.title = !AC_EDIT_URL ? 'Rute edit PO belum tersedia' : (sel.length !== 1 ? 'Pilih satu PO untuk diedit' : '');

        var del = document.getElementById('acBulkDelete');
        del.disabled = sel.length === 0;
        del.textContent = sel.length > 1 ? 'Batalkan PO (' + sel.length + ')' : 'Batalkan PO';

        var master = document.getElementById('selectAllCheckbox');
        var vis = acRowsVisible();
        if (master) master.checked = vis.length > 0 && vis.every(function (cb) { return cb.checked; });
    }

    function clearSelection() {
        document.querySelectorAll('.macos-checkbox').forEach(function (cb) { cb.checked = false; });
        updateSelection();
    }

    function bulkEditPo() {
        var sel = acSelected();
        if (sel.length === 1 && AC_EDIT_URL) window.location.href = AC_EDIT_URL.replace('__ID__', sel[0].id);
    }

    async function batalkanPo(daftar) {
        if (!daftar.length) return;
        var nomor = daftar.map(function (x) { return '• ' + x.no; }).join('\n');
        if (!confirm('Batalkan ' + daftar.length + ' PO berikut?\n\n' + nomor + '\n\nStatus PO akan dibatalkan dan tidak diproses lanjut.')) return;

        var btn = document.getElementById('acBulkDelete');
        if (btn) btn.disabled = true;
        var gagal = [];
        for (var i = 0; i < daftar.length; i++) {
            if (btn) btn.textContent = 'Membatalkan ' + (i + 1) + '/' + daftar.length + '...';
            try {
                var res = await fetch(AC_CANCEL_URL.replace('__ID__', daftar[i].id), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': AC_CSRF, 'Accept': 'text/html' },
                    body: new URLSearchParams({ _token: AC_CSRF }),
                    credentials: 'same-origin'
                });
                if (!res.ok) gagal.push(daftar[i].no);
            } catch (e) {
                gagal.push(daftar[i].no);
            }
        }
        if (gagal.length) {
            alert((daftar.length - gagal.length) + ' PO dibatalkan.\nGagal (tidak diizinkan atau terjadi kesalahan): ' + gagal.join(', '));
        }
        window.location.reload();
    }

    function bulkCancelPo() { batalkanPo(acSelected()); }

    // menu ⋮ per baris ("Batalkan PO") memakai alur yang sama
    window.confirmDeletePo = function (id, no) { batalkanPo([{ id: String(id), no: no }]); };

    async function bulkApprovePo() {
        var pending = acSelected().filter(function (x) { return x.status === 'PENDING_APPROVAL'; });
        if (!pending.length) return;
        var daftar = pending.map(function (x) { return '• ' + x.no; }).join('\n');
        if (!confirm('Setujui ' + pending.length + ' PO berikut?\n\n' + daftar + '\n\nTanda tangan digital dan QR-Code akan diterbitkan.')) return;

        var btn = document.getElementById('acBulkApprove');
        btn.disabled = true;
        var gagal = [];
        for (var i = 0; i < pending.length; i++) {
            btn.textContent = 'Memproses ' + (i + 1) + '/' + pending.length + '...';
            try {
                var body = new URLSearchParams({ _token: AC_CSRF });
                var res = await fetch(AC_APPROVE_URL.replace('__ID__', pending[i].id), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': AC_CSRF, 'Accept': 'text/html' },
                    body: body,
                    credentials: 'same-origin'
                });
                if (!res.ok) gagal.push(pending[i].no);
            } catch (e) {
                gagal.push(pending[i].no);
            }
        }
        if (gagal.length) {
            alert('Selesai. ' + (pending.length - gagal.length) + ' PO disetujui.\nGagal: ' + gagal.join(', '));
        }
        window.location.reload();
    }

</script>
@endsection
