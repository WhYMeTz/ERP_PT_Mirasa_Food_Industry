@extends('layouts.app')

@section('title', 'Penerimaan Karton Balikan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/kemasan_sirkular/sirkular-index.css') }}?v={{ filemtime(public_path('css/gudang/kemasan_sirkular/sirkular-index.css')) }}">
@endpush

@section('content')
<div class="sirkular-container">
    {{-- HEADER (STANDAR OBSIDIAN SLATE MONOKROM) --}}
    <div class="sirkular-header">
        <div class="sirkular-title-group">
            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Logistik &amp; Inbound Warehouse</div>
            <h1 style="margin: 0; font-size: 1.5rem; font-weight: 700; color: #0f172a; letter-spacing: -0.02em;">
                Penerimaan Karton Balikan
            </h1>
            <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #64748b;">Pencatatan &amp; sortir fisik kardus balikan, palet, serta rekonsiliasi Surat Jalan Pengiriman (DO).</p>
        </div>
    </div>

    {{-- BARIS KPI METRIK CEPAT (MONOKROM OBSIDIAN SLATE) --}}
    @php
        $totalDokumen = $list->total();
        $sumKembali = $list->sum('total_kembali_qty');
        $sumMulus = $list->sum('total_mulus_qty');
        $sumRusak = $list->sum('total_rusak_qty');
    @endphp
    <div class="sirkular-kpi-bar">
        <div class="sirkular-kpi-card">
            <div class="sirkular-kpi-top">
                <div class="sirkular-kpi-header-left">
                    <span class="sirkular-kpi-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="sirkular-kpi-label">Total Dokumen</span>
                </div>
                <span class="sirkular-kpi-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-kpi-val">{{ number_format($totalDokumen, 0, ',', '.') }}</div>
            <div class="sirkular-kpi-footer">Total dokumen karton balikan tercatat</div>
        </div>
        <div class="sirkular-kpi-card">
            <div class="sirkular-kpi-top">
                <div class="sirkular-kpi-header-left">
                    <span class="sirkular-kpi-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="sirkular-kpi-label">Fisik Kardus Kembali</span>
                </div>
                <span class="sirkular-kpi-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-kpi-val">{{ number_format($sumKembali, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Box</span></div>
            <div class="sirkular-kpi-footer">Total fisik kardus diterima di gudang</div>
        </div>
        <div class="sirkular-kpi-card">
            <div class="sirkular-kpi-top">
                <div class="sirkular-kpi-header-left">
                    <span class="sirkular-kpi-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="sirkular-kpi-label">Layak Pakai Ulang</span>
                </div>
                <span class="sirkular-kpi-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-kpi-val">{{ number_format($sumMulus, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Box</span></div>
            <div class="sirkular-kpi-footer">Karton bekas kondisi layak pakai</div>
        </div>
        <div class="sirkular-kpi-card">
            <div class="sirkular-kpi-top">
                <div class="sirkular-kpi-header-left">
                    <span class="sirkular-kpi-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </span>
                    <span class="sirkular-kpi-label">Reject / Rusak</span>
                </div>
                <span class="sirkular-kpi-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-kpi-val">{{ number_format($sumRusak, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Box</span></div>
            <div class="sirkular-kpi-footer">Karton afkir / rusak dari hasil sortir</div>
        </div>
    </div>

    {{-- 3. MAIN CARD & CONTROL BAR (STANDAR GRN / PO ENTERPRISE) --}}
    @php
        $isSaldoTab = ($activeTab ?? request('tab', 'riwayat')) === 'saldo';
    @endphp
    <div class="sirkular-table-card">
        <div class="sirkular-control-bar">
            {{-- Row 1: Switcher Pills & Total Counter --}}
            <div class="sirkular-tabs-row">
                <div class="sirkular-switcher-pills">
                    <button type="button" id="tabBtnRiwayat" onclick="switchSirkularTab('riwayat')" class="sirkular-switcher-tab {{ !$isSaldoTab ? 'active' : '' }}">
                        Riwayat Penerimaan
                    </button>
                    <button type="button" id="tabBtnSaldo" onclick="switchSirkularTab('saldo')" class="sirkular-switcher-tab {{ $isSaldoTab ? 'active' : '' }}">
                        Rekap per Customer
                    </button>
                </div>

                <div class="sirkular-total-badge">
                    Total: <strong id="sirkularTotalCount">{{ number_format($isSaldoTab ? $saldoPerCustomer->total() : $list->total(), 0, ',', '.') }}</strong>
                    <span id="sirkularTotalUnit">{{ $isSaldoTab ? 'customer' : 'dokumen' }}</span>
                </div>
            </div>

            {{-- Row 2: Search & Filter Form (seragam untuk kedua tab) --}}
            <form id="sirkularFilterForm" method="GET" action="{{ route('gudang.kemasan-sirkular.index') }}" class="sirkular-filter-bar">
                <input type="hidden" name="per_page" value="{{ $perPage ?? 15 }}">
                <input type="hidden" name="tab" id="sirkularActiveTabInput" value="{{ $isSaldoTab ? 'saldo' : 'riwayat' }}">
                <div class="sirkular-search-wrapper">
                    <span class="sirkular-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" id="sirkularSearchInput" name="search" value="{{ request('search') }}" class="sirkular-search-input" placeholder="Cari No. Dokumen, Surat Jalan, Nopol, Sopir...">
                </div>
                <select name="customer_id" class="sirkular-select-control" onchange="this.form.submit()">
                    <option value="">Semua Customer / Mitra</option>
                    @foreach($customerList as $c)
                        <option value="{{ $c->customer_id }}" {{ request('customer_id') == $c->customer_id ? 'selected' : '' }}>
                            {{ $c->customer_nm }}
                        </option>
                    @endforeach
                </select>
                <div class="sirkular-date-group">
                    <input type="date" name="tgl_mulai" value="{{ request('tgl_mulai') }}" class="sirkular-date-input" title="Tanggal Mulai" onchange="this.form.submit()">
                    <span class="sirkular-date-sep">s/d</span>
                    <input type="date" name="tgl_selesai" value="{{ request('tgl_selesai') }}" class="sirkular-date-input" title="Tanggal Selesai" onchange="this.form.submit()">
                </div>
                <a href="{{ route('gudang.kemasan-sirkular.index') }}" class="sirkular-btn-reset">
                    Reset
                </a>
            </form>
        </div>

        {{-- TAB 1: RIWAYAT PENERIMAAN --}}
        <div id="tabPanelRiwayat" style="{{ $isSaldoTab ? 'display: none;' : '' }}">

        <div style="overflow-x: auto;">
            <table class="sirkular-table">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No.</th>
                        <th style="min-width: 170px;">Dokumen Penerimaan</th>
                        <th style="min-width: 200px;">Customer &amp; Ref Pengiriman</th>
                        <th style="min-width: 170px;">Ekspedisi &amp; Armada</th>
                        <th style="width: 85px; text-align: right;">Terkirim</th>
                        <th style="width: 85px; text-align: right;">Kembali</th>
                        <th style="width: 140px; text-align: right;">Sortir Layak (Bekas)</th>
                        <th style="width: 120px; text-align: right;">Sortir Rusak (Afkir)</th>
                        <th style="width: 100px; text-align: center;">Status</th>
                        <th style="width: 85px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($list as $idx => $row)
                        @php
                            $menuId = 'menu_sirkular_' . $row->kemasan_sirkular_id;
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600; font-size: 0.875rem;">
                                {{ $list->firstItem() + $idx }}
                            </td>
                            <td>
                                <a href="{{ route('gudang.kemasan-sirkular.show', $row->kemasan_sirkular_id) }}" style="color: #0f172a; font-family: monospace; font-size: 0.92rem; font-weight: 700; text-decoration: none;">{{ $row->sirkular_no }}</a>
                                <div style="font-size: 0.8rem; color: #64748b; margin-top: 3px;">
                                    {{ \Carbon\Carbon::parse($row->sirkular_tgl)->format('d/m/Y') }} &bull; {{ $row->gudang?->gudang_nm }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #1e293b; font-size: 0.875rem;">{{ $row->customer?->customer_nm ?? 'Mitra Umum' }}</div>
                                @php
                                    $rowDos = $row->pengeluarans && $row->pengeluarans->isNotEmpty()
                                        ? $row->pengeluarans
                                        : ($row->pengeluaran ? collect([$row->pengeluaran]) : collect());
                                @endphp
                                @if($rowDos->isNotEmpty())
                                    <div style="font-size: 0.78rem; color: #334155; margin-top: 3px; font-family: monospace;">
                                        DO: <strong>{{ $rowDos->pluck('pengeluaran_no')->implode(', ') }}</strong>
                                    </div>
                                @else
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 3px; font-style: italic;">
                                        Akumulatif / Tanpa DO
                                    </div>
                                @endif
                                @if($row->surat_jalan_customer_no)
                                    <div style="font-size: 0.775rem; color: #64748b; margin-top: 2px;">
                                        SJ Balik: {{ $row->surat_jalan_customer_no }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.875rem;">{{ $row->supir_nm ?: '-' }}</div>
                                <div style="font-size: 0.8125rem; color: #64748b; margin-top: 3px;">
                                    {{ $row->nopol_kendaraan ?: 'Tanpa Nopol' }} {{ $row->ekspedisi_nm ? "({$row->ekspedisi_nm})" : '' }}
                                </div>
                            </td>
                            <td class="td-num td-bold" style="font-size: 0.95rem; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ number_format($row->total_kirim_qty, 0, ',', '.') }}
                            </td>
                            <td class="td-num td-bold" style="font-size: 0.95rem; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ number_format($row->total_kembali_qty, 0, ',', '.') }}
                            </td>
                            <td class="td-num td-mulus" style="font-size: 0.95rem; font-weight: 700; color: #059669; font-variant-numeric: tabular-nums;">
                                {{ number_format($row->total_mulus_qty + $row->total_bmg_qty, 0, ',', '.') }}
                            </td>
                            <td class="td-num td-rusak" style="font-size: 0.95rem; font-weight: 700; color: #dc2626; font-variant-numeric: tabular-nums;">
                                {{ number_format($row->total_rusak_qty + $row->total_afkir_siklus_qty, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center;">
                                @if($row->status_cd === 'VOID')
                                    <span class="badge-status-void">DIBATALKAN</span>
                                @else
                                    <span class="badge-status-completed">SELESAI</span>
                                @endif
                            </td>
                            <td style="text-align: center; position: relative;">
                                {{-- SMART ACTION DROPDOWN STANDAR PO --}}
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('gudang.kemasan-sirkular.show', $row->kemasan_sirkular_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail</span>
                                    </a>
                                    <a href="{{ route('gudang.kemasan-sirkular.pdf', $row->kemasan_sirkular_id) }}" target="_blank" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak PDF</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                Belum ada riwayat penerimaan karton balikan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($list->total() > 0)
            @php
                $curPerPage = (int) ($perPage ?? request('per_page', 15));
                $paginationQuery = request()->except(['page']);
                $currentPage = $list->currentPage();
                $lastPage = $list->lastPage();
                $start = max(1, $currentPage - 1);
                $end = min($lastPage, $currentPage + 1);
                if ($currentPage <= 2) { $end = min($lastPage, 4); }
                if ($currentPage >= $lastPage - 1) { $start = max(1, $lastPage - 3); }
            @endphp
            <div class="sirkular-pagination-container">
                <div class="sirkular-pagination-info">
                    <span>
                        Menampilkan <strong>{{ $list->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $list->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($list->total(), 0, ',', '.') }}</strong> dokumen
                    </span>
                    <div class="sirkular-per-page-selector">
                        <span>Baris:</span>
                        <select class="sirkular-per-page-control" onchange="changeSirkularPerPage(this.value)">
                            @foreach ([10, 15, 20, 25, 50, 100] as $size)
                                <option value="{{ $size }}" {{ $curPerPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="sirkular-pagination-nav">
                    @if ($list->onFirstPage())
                        <span class="sirkular-page-btn disabled" aria-disabled="true">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            <span>Prev</span>
                        </span>
                    @else
                        <a href="{{ $list->appends($paginationQuery)->previousPageUrl() }}" class="sirkular-page-btn" rel="prev">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            <span>Prev</span>
                        </a>
                    @endif

                    <div class="sirkular-page-numbers">
                        @if ($start > 1)
                            <a href="{{ $list->appends($paginationQuery)->url(1) }}" class="sirkular-page-number">1</a>
                            @if ($start > 2)
                                <span class="sirkular-page-dots">&hellip;</span>
                            @endif
                        @endif

                        @for ($page = $start; $page <= $end; $page++)
                            @if ($page == $currentPage)
                                <span class="sirkular-page-number active">{{ $page }}</span>
                            @else
                                <a href="{{ $list->appends($paginationQuery)->url($page) }}" class="sirkular-page-number">{{ $page }}</a>
                            @endif
                        @endfor

                        @if ($end < $lastPage)
                            @if ($end < $lastPage - 1)
                                <span class="sirkular-page-dots">&hellip;</span>
                            @endif
                            <a href="{{ $list->appends($paginationQuery)->url($lastPage) }}" class="sirkular-page-number">{{ $lastPage }}</a>
                        @endif
                    </div>

                    @if ($list->hasMorePages())
                        <a href="{{ $list->appends($paginationQuery)->nextPageUrl() }}" class="sirkular-page-btn" rel="next">
                            <span>Next</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @else
                        <span class="sirkular-page-btn disabled" aria-disabled="true">
                            <span>Next</span>
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    @endif

                    @if ($lastPage > 1)
                        <div class="sirkular-page-jump">
                            <span>Ke:</span>
                            <input type="number" id="sirkularJumpPageInput" class="sirkular-jump-input" min="1" max="{{ $lastPage }}" value="{{ $currentPage }}"
                                   onchange="jumpToSirkularPage({{ $lastPage }})"
                                   onkeydown="if(event.key==='Enter'){event.preventDefault();jumpToSirkularPage({{ $lastPage }});}">
                            <span>/ {{ $lastPage }}</span>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        </div>

        {{-- TAB 2: REKAP PENERIMAAN KARTON BALIKAN PER CUSTOMER --}}
        <div id="tabPanelSaldo" style="{{ $isSaldoTab ? '' : 'display: none;' }}">
            <div style="overflow-x: auto;">
                <table class="sirkular-table">
                    <thead>
                        <tr>
                            <th style="width: 45px; text-align: center;">No.</th>
                            <th style="min-width: 220px;">Customer / Mitra</th>
                            <th style="width: 110px; text-align: right;">Jml Dokumen</th>
                            <th style="width: 120px; text-align: right;">Total Kirim</th>
                            <th style="width: 120px; text-align: right;">Total Kembali</th>
                            <th style="width: 115px; text-align: right;">Layak (Bekas)</th>
                            <th style="width: 115px; text-align: right;">Rusak (Afkir)</th>
                            <th style="width: 130px; text-align: right;">Selisih Kurang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($saldoPerCustomer as $sIdx => $sc)
                            <tr>
                                <td style="text-align: center; color: #64748b; font-weight: 600;">{{ $saldoPerCustomer->firstItem() + $sIdx }}</td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;">{{ $sc->customer_nm }}</div>
                                    <div style="font-size: 0.75rem; color: #64748b; font-family: monospace;">
                                        {{ $sc->customer_cd }}
                                        @if ($sc->last_balikan_tgl)
                                            &bull; Balikan terakhir: {{ \Carbon\Carbon::parse($sc->last_balikan_tgl)->format('d/m/Y') }}
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; color: #475569; font-weight: 600;">
                                    {{ number_format($sc->total_balikan_doc, 0, ',', '.') }} Dok
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                    {{ number_format($sc->total_kirim_qty, 0, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                    {{ number_format($sc->total_kembali_qty, 0, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 600; color: #059669;">
                                    {{ number_format($sc->total_layak_qty, 0, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 600; color: {{ $sc->total_rusak_qty > 0 ? '#dc2626' : '#64748b' }};">
                                    {{ number_format($sc->total_rusak_qty, 0, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 800; color: {{ $sc->total_selisih_qty > 0 ? '#dc2626' : '#0f172a' }};">
                                    {{ number_format($sc->total_selisih_qty, 0, ',', '.') }} Box
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                    Belum ada riwayat penerimaan karton balikan per customer.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($saldoPerCustomer->total() > 0)
                @php
                    $rekapPerPage = (int) ($perPage ?? request('per_page', 15));
                    $rekapQuery = array_merge(request()->except(['rekap_page']), ['tab' => 'saldo']);
                    $rekapCurPage = $saldoPerCustomer->currentPage();
                    $rekapLastPage = $saldoPerCustomer->lastPage();
                    $rStart = max(1, $rekapCurPage - 1);
                    $rEnd = min($rekapLastPage, $rekapCurPage + 1);
                    if ($rekapCurPage <= 2) { $rEnd = min($rekapLastPage, 4); }
                    if ($rekapCurPage >= $rekapLastPage - 1) { $rStart = max(1, $rekapLastPage - 3); }
                @endphp
                <div class="sirkular-pagination-container">
                    <div class="sirkular-pagination-info">
                        <span>
                            Menampilkan <strong>{{ $saldoPerCustomer->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $saldoPerCustomer->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($saldoPerCustomer->total(), 0, ',', '.') }}</strong> customer
                        </span>
                        <div class="sirkular-per-page-selector">
                            <span>Baris:</span>
                            <select class="sirkular-per-page-control" onchange="changeSirkularPerPage(this.value, 'saldo')">
                                @foreach ([10, 15, 20, 25, 50, 100] as $size)
                                    <option value="{{ $size }}" {{ $rekapPerPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="sirkular-pagination-nav">
                        @if ($saldoPerCustomer->onFirstPage())
                            <span class="sirkular-page-btn disabled" aria-disabled="true">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Prev</span>
                            </span>
                        @else
                            <a href="{{ $saldoPerCustomer->appends($rekapQuery)->previousPageUrl() }}" class="sirkular-page-btn" rel="prev">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Prev</span>
                            </a>
                        @endif

                        <div class="sirkular-page-numbers">
                            @if ($rStart > 1)
                                <a href="{{ $saldoPerCustomer->appends($rekapQuery)->url(1) }}" class="sirkular-page-number">1</a>
                                @if ($rStart > 2)
                                    <span class="sirkular-page-dots">&hellip;</span>
                                @endif
                            @endif

                            @for ($page = $rStart; $page <= $rEnd; $page++)
                                @if ($page == $rekapCurPage)
                                    <span class="sirkular-page-number active">{{ $page }}</span>
                                @else
                                    <a href="{{ $saldoPerCustomer->appends($rekapQuery)->url($page) }}" class="sirkular-page-number">{{ $page }}</a>
                                @endif
                            @endfor

                            @if ($rEnd < $rekapLastPage)
                                @if ($rEnd < $rekapLastPage - 1)
                                    <span class="sirkular-page-dots">&hellip;</span>
                                @endif
                                <a href="{{ $saldoPerCustomer->appends($rekapQuery)->url($rekapLastPage) }}" class="sirkular-page-number">{{ $rekapLastPage }}</a>
                            @endif
                        </div>

                        @if ($saldoPerCustomer->hasMorePages())
                            <a href="{{ $saldoPerCustomer->appends($rekapQuery)->nextPageUrl() }}" class="sirkular-page-btn" rel="next">
                                <span>Next</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @else
                            <span class="sirkular-page-btn disabled" aria-disabled="true">
                                <span>Next</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </span>
                        @endif

                        @if ($rekapLastPage > 1)
                            <div class="sirkular-page-jump">
                                <span>Ke:</span>
                                <input type="number" id="sirkularRekapJumpPageInput" class="sirkular-jump-input" min="1" max="{{ $rekapLastPage }}" value="{{ $rekapCurPage }}"
                                       onchange="jumpToSirkularRekapPage({{ $rekapLastPage }})"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();jumpToSirkularRekapPage({{ $rekapLastPage }});}">
                                <span>/ {{ $rekapLastPage }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    function switchSirkularTab(tab) {
        const isRiwayat = tab === 'riwayat';
        const pRiwayat = document.getElementById('tabPanelRiwayat');
        const pSaldo = document.getElementById('tabPanelSaldo');
        const bRiwayat = document.getElementById('tabBtnRiwayat');
        const bSaldo = document.getElementById('tabBtnSaldo');
        const totalCount = document.getElementById('sirkularTotalCount');
        const totalUnit = document.getElementById('sirkularTotalUnit');
        const tabInput = document.getElementById('sirkularActiveTabInput');

        if (pRiwayat) pRiwayat.style.display = isRiwayat ? 'block' : 'none';
        if (pSaldo) pSaldo.style.display = isRiwayat ? 'none' : 'block';

        if (bRiwayat) bRiwayat.classList.toggle('active', isRiwayat);
        if (bSaldo) bSaldo.classList.toggle('active', !isRiwayat);
        if (tabInput) tabInput.value = isRiwayat ? 'riwayat' : 'saldo';

        if (totalCount) totalCount.textContent = isRiwayat ? '{{ number_format($list->total(), 0, ",", ".") }}' : '{{ number_format($saldoPerCustomer->total(), 0, ",", ".") }}';
        if (totalUnit) totalUnit.textContent = isRiwayat ? 'dokumen' : 'customer';

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', isRiwayat ? 'riwayat' : 'saldo');
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}
    }

    function changeSirkularPerPage(val, tabOverride) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.set('page', '1');
        url.searchParams.set('rekap_page', '1');
        if (tabOverride) url.searchParams.set('tab', tabOverride);
        window.location.href = url.toString();
    }

    function jumpToSirkularPage(maxPage) {
        const inp = document.getElementById('sirkularJumpPageInput');
        if (!inp) return;
        let p = parseInt(inp.value, 10) || 1;
        p = Math.max(1, Math.min(maxPage, p));
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(p));
        url.searchParams.set('tab', 'riwayat');
        window.location.href = url.toString();
    }

    function jumpToSirkularRekapPage(maxPage) {
        const inp = document.getElementById('sirkularRekapJumpPageInput');
        if (!inp) return;
        let p = parseInt(inp.value, 10) || 1;
        p = Math.max(1, Math.min(maxPage, p));
        const url = new URL(window.location.href);
        url.searchParams.set('rekap_page', String(p));
        url.searchParams.set('tab', 'saldo');
        window.location.href = url.toString();
    }
</script>
    <script src="{{ asset('js/gudang/kemasan_sirkular/sirkular-index.js') }}?v={{ filemtime(public_path('js/gudang/kemasan_sirkular/sirkular-index.js')) }}"></script>
    <script>
        (function () {
            const inp = document.getElementById('sirkularSearchInput');
            const form = document.getElementById('sirkularFilterForm');
            if (!inp || !form) return;
            let timer = null;
            inp.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => form.submit(), 400);
            });
        })();
    </script>
@endpush
@endsection

