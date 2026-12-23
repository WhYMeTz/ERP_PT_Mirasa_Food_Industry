@extends('layouts.app')

@section('title', 'Penjualan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-index.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-index.css')) ? filemtime(public_path('css/penjualan/so/so-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/faktur/faktur-index.css') }}?v={{ filemtime(public_path('css/penjualan/faktur/faktur-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/faktur/faktur-form.css') }}">
@endpush

@section('content')
<div class="fk-index-container">

    {{-- HEADER HALAMAN FAKTUR --}}
    <div class="fk-header-row">
        <div>
            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Komersial &amp; Penjualan</div>
            <h1 class="fk-page-title">Faktur Penjualan &amp; Piutang Usaha</h1>
            <p class="fk-page-subtitle">
                Monitoring status tagihan piutang customer (AR), pencatatan pembayaran pelunasan, dan rekonsiliasi faktur PO Penjualan.
            </p>
        </div>
    </div>

    {{-- 4 KARTU KPI STANDAR MONOKROM OBSIDIAN SLATE (SELARAS PENJUALAN LANGSUNG & PO PENJUALAN) --}}
    <div class="po-metrics-grid so-metrics-grid-4" style="margin-bottom: 1.5rem;">
        {{-- KARTU 1: TOTAL FAKTUR --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="po-metric-label">Total Dokumen Faktur</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($metrics['total_dokumen'], 0, ',', '.') }}</div>
            <div class="po-metric-footer">Akumulasi faktur komersial diterbitkan</div>
        </div>

        {{-- KARTU 2: TOTAL OMZET PENJUALAN --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="po-metric-label">Total Tagihan (Omzet)</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($metrics['total_omzet'], 0, ',', '.') }}</div>
            <div class="po-metric-footer">Nilai bruto piutang penjualan</div>
        </div>

        {{-- KARTU 3: SISA PIUTANG AKTIF (KLIK BUKA TAB MENUNGGU PELUNASAN) --}}
        <div class="po-metric-card" onclick="switchFakturTab('belum_lunas')" style="cursor: pointer;" title="Klik untuk melihat daftar faktur yang belum lunas">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="po-metric-label">Sisa Piutang Berjalan</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($metrics['total_piutang'], 0, ',', '.') }}</div>
            <div class="po-metric-footer">Tagihan belum lunas &bull; Klik buka tab</div>
        </div>

        {{-- KARTU 4: FAKTUR BELUM LUNAS --}}
        <div class="po-metric-card" onclick="switchFakturTab('belum_lunas')" style="cursor: pointer;" title="Klik untuk membuka Tab Menunggu Pelunasan">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="po-metric-label">Menunggu Pelunasan</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">
                {{ number_format($metrics['count_belum_lunas'], 0, ',', '.') }}
                <span style="font-size: 0.9rem; font-weight: 600; color: #64748b;">Faktur</span>
            </div>
            <div class="po-metric-footer">
                @if (($metrics['count_overdue'] ?? 0) > 0)
                    <strong style="color: #0f172a;">{{ number_format($metrics['count_overdue'], 0, ',', '.') }} lewat jatuh tempo</strong> &bull;
                @endif
                {{ number_format($metrics['count_lunas'], 0, ',', '.') }} Faktur telah lunas
            </div>
        </div>
    </div>

    {{-- MAIN UNIFIED CARD: TAB SWITCHER + FILTER BAR + TABEL DATA (SELARAS PENERIMAAN GRN) --}}
    @php $activeTab = $tab ?? 'belum_lunas'; @endphp
    <div class="fk-main-card">
        <div class="fk-control-bar">
            {{-- Row 1: Tab Switcher & Total Counter --}}
            <div class="fk-tabs-row">
                <div class="fk-switcher-pills">
                    <button type="button"
                            id="fkTabBtnBelumLunas"
                            onclick="switchFakturTab('belum_lunas')"
                            class="fk-switcher-tab {{ $activeTab === 'belum_lunas' ? 'active' : '' }}">
                        <span>Menunggu Pelunasan</span>
                        @if (($metrics['count_belum_lunas'] ?? 0) > 0)
                            <span class="fk-tab-badge">{{ number_format($metrics['count_belum_lunas'], 0, ',', '.') }}</span>
                        @endif
                    </button>

                    <button type="button"
                            id="fkTabBtnTakTertagih"
                            onclick="switchFakturTab('tak_tertagih')"
                            class="fk-switcher-tab {{ $activeTab === 'tak_tertagih' ? 'active' : '' }}">
                        <span>Tak Tertagih</span>
                        <span class="fk-tab-badge">{{ number_format($metrics['count_tak_tertagih'] ?? 0, 0, ',', '.') }}</span>
                    </button>

                    <button type="button"
                            id="fkTabBtnSemua"
                            onclick="switchFakturTab('semua')"
                            class="fk-switcher-tab {{ $activeTab === 'semua' ? 'active' : '' }}">
                        <span>Semua Faktur</span>
                        <span class="fk-tab-badge">{{ number_format($metrics['total_dokumen'], 0, ',', '.') }}</span>
                    </button>
                </div>

                <div class="fk-total-badge">
                    Total: <strong id="fkTotalCountValue">{{ number_format($fakturList->total(), 0, ',', '.') }}</strong> faktur
                </div>
            </div>

            {{-- Row 2: Search & Filter Bar (Smart Live Search tanpa tombol Filter) --}}
            <form id="fkFilterForm" method="GET" action="{{ route('penjualan.faktur.index') }}" class="fk-filter-form" onsubmit="return false;">
                <input type="hidden" id="fkActiveTabInput" name="tab" value="{{ $activeTab }}">

                <div class="fk-search-wrapper">
                    <span class="fk-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" id="search" name="search" class="fk-search-input" autocomplete="off"
                           placeholder="Cari No. Faktur, No. PO, Customer, atau No. SJ..."
                           value="{{ $search }}">
                </div>

                <div class="fk-date-range-group">
                    <input type="date" id="date_from" name="date_from" class="fk-date-input"
                           title="Dari Tanggal Faktur" aria-label="Dari Tanggal Faktur" value="{{ $dateFrom }}">
                    <span class="fk-date-sep">s/d</span>
                    <input type="date" id="date_to" name="date_to" class="fk-date-input"
                           title="Sampai Tanggal Faktur" aria-label="Sampai Tanggal Faktur" value="{{ $dateTo }}">
                </div>

                <div id="fkStatusFilterWrap" style="{{ $activeTab !== 'semua' ? 'display: none;' : '' }}">
                    <select id="status" name="status" class="fk-select-control" aria-label="Status Pembayaran">
                        <option value="">Semua Status</option>
                        <option value="BELUM_LUNAS" {{ $status === 'BELUM_LUNAS' ? 'selected' : '' }}>Belum Lunas</option>
                        <option value="SEBAGIAN" {{ $status === 'SEBAGIAN' ? 'selected' : '' }}>Sebagian</option>
                        <option value="LUNAS" {{ $status === 'LUNAS' ? 'selected' : '' }}>Lunas</option>
                        <option value="TAK_TERTAGIH" {{ $status === 'TAK_TERTAGIH' ? 'selected' : '' }}>Piutang Tak Tertagih</option>
                        <option value="BATAL" {{ $status === 'BATAL' ? 'selected' : '' }}>Dibatalkan (Void)</option>
                    </select>
                </div>

                <button type="button" id="btnResetFkFilter" class="btn-fk-reset">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Reset</span>
                </button>
            </form>
        </div>

        {{-- TABEL DATA FAKTUR PENJUALAN --}}
        <div id="fkTableCardContainer" class="fk-table-card">
        <div class="fk-table-responsive">
            <table class="fk-table">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No.</th>
                        <th>Dokumen Faktur</th>
                        <th>Mitra Customer</th>
                        <th>Referensi (SJ &amp; SO)</th>
                        <th style="text-align: right;">Total Tagihan</th>
                        <th style="text-align: right;">Sisa Piutang</th>
                        <th style="text-align: center;">Status &amp; Tempo</th>
                        <th style="text-align: center; width: 90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fakturList as $idx => $faktur)
                        @php
                            $order = $faktur->order;
                            $sj = $faktur->pengeluaran;
                            $customer = $faktur->customer;
                            $menuId = 'actionMenuFk_' . $faktur->faktur_id;
                            
                            $todayCarbon = \Carbon\Carbon::today();
                            $tglTempo = $faktur->tgl_jatuh_tempo ? \Carbon\Carbon::parse($faktur->tgl_jatuh_tempo) : null;
                            $diffDays = $tglTempo ? $todayCarbon->diffInDays($tglTempo, false) : 0;
                        @endphp
                        <tr>
                            {{-- 1. No. Urut --}}
                            <td style="text-align: center; color: #94a3b8; font-weight: 600; font-size: 0.775rem;">
                                {{ $fakturList->firstItem() + $idx }}
                            </td>

                            {{-- 2. Dokumen Faktur & Tgl Terbit --}}
                            <td>
                                <a href="{{ route('penjualan.faktur.show', $faktur->faktur_id) }}" class="fk-link-faktur">
                                    {{ $faktur->faktur_no }}
                                </a>
                                <div class="fk-subtext">
                                    {{ \Carbon\Carbon::parse($faktur->faktur_tgl)->translatedFormat('d M Y') }}
                                </div>
                            </td>

                            {{-- 3. Mitra Customer & TOP --}}
                            <td>
                                <div class="fk-customer-name">
                                    {{ $customer?->customer_nm ?: 'Pelanggan Umum' }}
                                </div>
                                <div class="fk-subtext">
                                    <span>TOP: {{ $faktur->top_txt ?: '-' }}</span>
                                </div>
                            </td>

                            {{-- 4. Referensi Surat Jalan & SO/PO --}}
                            <td>
                                @if ($sj)
                                    <a href="{{ route('penjualan.pengeluaran.export-pdf', $sj->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Surat Jalan — {{ $sj->pengeluaran_no }}" target="_blank" rel="noopener" title="Pratinjau PDF Surat Jalan" class="fk-link-ref">
                                        {{ $sj->pengeluaran_no }}
                                    </a>
                                @else
                                    <span style="color: #94a3b8;">—</span>
                                @endif
                                <div class="fk-subtext">
                                    @if ($order)
                                        <button type="button" onclick="openSoDetailModal({{ $order->so_id }})" title="Pratinjau Dokumen PO Penjualan" class="fk-link-sub" style="background: none; border: none; padding: 0; font-family: inherit; font-size: inherit; cursor: pointer;">SO: {{ $order->so_no }}</button>
                                    @endif
                                    @if ($faktur->customer_po_no)
                                        <span style="color: #cbd5e1;">&bull;</span>
                                        <span>PO: {{ $faktur->customer_po_no }}</span>
                                    @endif
                                </div>
                            </td>

                            {{-- 5. Total Tagihan (Omzet) --}}
                            <td style="text-align: right;">
                                <div class="fk-amount-main">
                                    Rp {{ number_format($faktur->total_tagihan, 0, ',', '.') }}
                                </div>
                                <div class="fk-subtext">
                                    @if ($faktur->ppn_nominal > 0)
                                        <span class="tag-tax ppn">PPN 11%</span>
                                    @else
                                        <span class="tag-tax non">Non-PPN</span>
                                    @endif
                                </div>
                            </td>

                            {{-- 6. Sisa Piutang --}}
                            <td style="text-align: right;">
                                @if ($faktur->status_pembayaran === 'LUNAS')
                                    <div class="fk-amount-sisa lunas">Rp 0</div>
                                    <div class="fk-subtext emerald">Lunas</div>
                                @elseif ($faktur->status_pembayaran === 'TAK_TERTAGIH')
                                    <div class="fk-amount-sisa macet">
                                        Rp {{ number_format($faktur->sisa_piutang, 0, ',', '.') }}
                                    </div>
                                    <div class="fk-subtext danger" style="font-weight: 700;">Tak Tertagih</div>
                                @elseif ($faktur->status_pembayaran === 'SEBAGIAN')
                                    <div class="fk-amount-sisa sebagian">
                                        Rp {{ number_format($faktur->sisa_piutang, 0, ',', '.') }}
                                    </div>
                                    <div class="fk-subtext emerald">
                                        Dibayar: Rp {{ number_format($faktur->total_dibayar, 0, ',', '.') }}
                                    </div>
                                @elseif ($diffDays < 0 && $faktur->status_pembayaran === 'BELUM_LUNAS')
                                    <div class="fk-amount-sisa overdue">
                                        Rp {{ number_format($faktur->sisa_piutang, 0, ',', '.') }}
                                    </div>
                                    <div class="fk-subtext danger">Tertunggak</div>
                                @else
                                    <div class="fk-amount-sisa">
                                        Rp {{ number_format($faktur->sisa_piutang, 0, ',', '.') }}
                                    </div>
                                    <div class="fk-subtext">Belum Bayar</div>
                                @endif
                            </td>

                            {{-- 7. Status & Jatuh Tempo --}}
                            <td style="text-align: center;">
                                @if ($faktur->status_pembayaran === 'LUNAS')
                                    <span class="badge-status lunas">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                        Lunas
                                    </span>
                                    <div class="fk-subtext emerald">Lengkap</div>
                                @elseif ($faktur->status_pembayaran === 'TAK_TERTAGIH')
                                    <span class="badge-status macet">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                        Piutang Tak Tertagih
                                    </span>
                                    <div class="fk-subtext danger" title="{{ $faktur->alasan_macet }}" style="max-width: 130px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0 auto;">
                                        {{ $faktur->alasan_macet ?: 'Tak Tertagih' }}
                                    </div>
                                @elseif ($faktur->status_pembayaran === 'BATAL')
                                    <span class="badge-status batal">
                                        Batal (Void)
                                    </span>
                                @elseif ($faktur->status_pembayaran === 'SEBAGIAN')
                                    <span class="badge-status sebagian">
                                        <svg width="10" height="10" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                        Sebagian
                                    </span>
                                    @if ($tglTempo)
                                        <div class="fk-subtext">Tempo: {{ $tglTempo->translatedFormat('d M Y') }}</div>
                                    @endif
                                @else
                                    {{-- BELUM LUNAS --}}
                                    @if ($tglTempo)
                                        @if ($diffDays < 0)
                                            <span class="badge-status overdue">
                                                Lewat {{ abs($diffDays) }} Hari
                                            </span>
                                            <div class="fk-subtext danger">Tempo: {{ $tglTempo->translatedFormat('d M Y') }}</div>
                                        @elseif ($diffDays <= 3)
                                            <span class="badge-status tempo-dekat">
                                                Tempo H-{{ $diffDays > 0 ? $diffDays : '0' }}
                                            </span>
                                            <div class="fk-subtext amber">Tempo: {{ $tglTempo->translatedFormat('d M Y') }}</div>
                                        @else
                                            <span class="badge-status belum-lunas">
                                                Belum Lunas
                                            </span>
                                            <div class="fk-subtext">Tempo: {{ $tglTempo->translatedFormat('d M Y') }}</div>
                                        @endif
                                    @else
                                        <span class="badge-status belum-lunas">
                                            Belum Lunas
                                        </span>
                                        <div class="fk-subtext">—</div>
                                    @endif
                                @endif
                            </td>

                            {{-- 8. Tombol Aksi (Smart Action Dropdown Standard Wajib) --}}
                            <td style="text-align: center;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    {{-- 1. Lihat Detail Faktur --}}
                                    <a href="{{ route('penjualan.faktur.show', $faktur->faktur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Faktur</span>
                                    </a>

                                    {{-- 2. Cetak Faktur PDF --}}
                                    <a href="{{ route('penjualan.faktur.export-pdf', $faktur->faktur_id) }}" data-pdf-preview data-pdf-title="Faktur Penjualan — {{ preg_replace('/-\d+$/', '', $faktur->faktur_no) }}" target="_blank" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak Faktur (PDF)</span>
                                    </a>

                                    {{-- 3. Catat Pembayaran (BKM) jika masih ada sisa piutang aktif --}}
                                    @if ($faktur->sisa_piutang > 0 && !in_array($faktur->status_pembayaran, ['BATAL', 'TAK_TERTAGIH']))
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button"
                                                class="action-dropdown-item"
                                                style="color: #0f172a; font-weight: 600;"
                                                onclick="if(typeof closeAllActionDropdowns==='function') closeAllActionDropdowns(); openFakturPaymentModal('{{ $faktur->faktur_id }}', '{{ $faktur->faktur_no }}', '{{ addslashes($customer?->customer_nm ?? 'Pelanggan Umum') }}', {{ (float) $faktur->total_tagihan }}, {{ (float) $faktur->sisa_piutang }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            <span>Catat Pembayaran (BKM)</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin: 0 auto 0.75rem auto; display: block; color: #cbd5e1;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span style="font-weight: 600; font-size: 0.95rem; color: #334155;">Belum ada dokumen Penjualan.</span>
                                <p style="font-size: 0.8125rem; color: #94a3b8; margin: 0.35rem 0 0 0;">
                                    Faktur dibuat setelah Surat Jalan pengiriman fisik diterbitkan oleh bagian Gudang FG.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Standar ERP --}}
        @include('penjualan.partials.pagination-modern', [
            'paginator' => $fakturList,
            'unit' => 'faktur',
        ])
        </div>
    </div>

</div>

{{-- MODAL VOID, PEMBAYARAN FAKTUR, PIUTANG MACET, & QUICK PREVIEW PO --}}
@include('penjualan.faktur.partials.modal-void')
@include('penjualan.faktur.partials.modal-record-payment')
@include('penjualan.faktur.partials.modal-mark-macet')
@include('penjualan.so.partials.modal-detail-so', ['hideFullDetailLink' => true])
@include('penjualan.partials.modal-preview-pdf')

@endsection

@push('scripts')
    <script src="{{ asset('js/penjualan/so/so-index.js') }}?v={{ file_exists(public_path('js/penjualan/so/so-index.js')) ? filemtime(public_path('js/penjualan/so/so-index.js')) : time() }}"></script>
    <script src="{{ asset('js/penjualan/faktur/faktur-index.js') }}?v={{ file_exists(public_path('js/penjualan/faktur/faktur-index.js')) ? filemtime(public_path('js/penjualan/faktur/faktur-index.js')) : time() }}"></script>
@endpush
