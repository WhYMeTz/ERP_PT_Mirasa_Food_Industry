@extends('layouts.app')

@section('title', 'Input Sortir Ulang & Rework - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-workstation.css') }}?v={{ filemtime(public_path('css/gudang/po/po-workstation.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/retur/retur-create.css') }}?v={{ filemtime(public_path('css/penjualan/retur/retur-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/rework-create.css') }}?v={{ filemtime(public_path('css/produksi/rework-create.css')) }}">
@endpush

@section('content')
<div class="po-full-container">
    {{-- 1. BREADCRUMB (SELARAS WORKSTATION LAINNYA) --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('produksi.index') }}">Produksi</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('produksi.rework.index') }}">Sortir Ulang &amp; Rework</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Baru</span>
    </nav>

    {{-- 2. HEADER BAR + LIVE KPI WIDGET --}}
    <div class="po-header-bar">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('produksi.rework.index') }}" class="po-back-link" aria-label="Kembali ke daftar sortir ulang">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Input Sortir Ulang &amp; Rework</h1>
                <span class="po-pill-badge">Sortir &amp; Rework</span>
                <span class="po-pill-badge po-pill-code" title="Estimasi Nomor Dokumen Rework">
                    {{ $nextReworkNo ?? 'AUTO' }}
                </span>
                <span id="erpDraftBadge" class="erp-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                    <span class="erp-draft-dot" aria-hidden="true"></span>
                    <span>Draft Tersimpan</span>
                </span>
            </div>
        </div>

        <div class="po-header-actions">
            <div class="po-live-kpi-widget">
                <div>
                    <div class="po-live-kpi-title">CURAH LAYAK OLAH</div>
                    <div class="po-live-kpi-val" id="topLiveKw2">0,00 Kg</div>
                </div>
                <div style="height: 28px; width: 1px; background: #e2e8f0;"></div>
                <div style="font-size: 0.775rem; line-height: 1.35; color: #475569;">
                    <div>Est. HPP: <strong id="topLiveHppKg" style="color: #0f172a; font-variant-numeric: tabular-nums;">Rp 0/Kg</strong></div>
                    <div id="topLiveSourceLabel" style="font-size: 0.7rem; color: #64748b; font-weight: 600;">Belum pilih batch</div>
                </div>
            </div>
        </div>
    </div>

    {{-- AUTO-DRAFT BANNER --}}
    @include('penjualan.partials.auto-draft-banner', [
        'message' => 'Draft pengisian sortir ulang & rework sebelumnya dipulihkan secara otomatis.'
    ])

    @if(session('error'))
        <div role="alert" class="po-alert-banner">
            <div class="po-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="po-alert-banner">
            <div class="po-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Mohon periksa kembali isian formulir berikut:</span>
            </div>
            <ul class="po-alert-list">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="formRework" method="POST" action="{{ route('produksi.rework.store') }}" novalidate>
        @csrf
        <input type="hidden" name="barang_id" id="reworkBarangId" value="{{ old('barang_id', $preselect['barang_id'] ?? '') }}">
        <input type="hidden" name="batch_no" id="reworkBatchNo" value="{{ old('batch_no', $preselect['batch_no'] ?? '') }}">
        <input type="hidden" name="source_grade_cd" id="reworkSourceGrade" value="{{ old('source_grade_cd', $preselect['grade_cd'] ?? '') }}">

        {{-- 3. TOOLBAR CARD: PARAMETER DOKUMEN SORTIR & PILIH BATCH SUMBER --}}
        <div class="po-toolbar-card">
            <div class="po-mode-toolbar-wrap">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; font-weight: 700; color: #0f172a;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Parameter Sumber &amp; Tujuan Sortir</span>
                </div>

                {{-- Filter Kategori Batch (Segmented Switcher Selaras PO Penjualan) --}}
                <div class="rwk-seg-pills" id="batchFilterPills" role="group" aria-label="Filter jenis batch sumber">
                    <button type="button" class="rwk-seg-btn is-active" data-filter="ALL" onclick="setBatchFilter('ALL')">
                        <span>Semua Stok</span>
                        <span class="rwk-seg-badge" id="pillCountAll">0</span>
                    </button>
                    <button type="button" class="rwk-seg-btn" data-filter="RETUR" onclick="setBatchFilter('RETUR')">
                        <span>Retur / Hold</span>
                        <span class="rwk-seg-badge" id="pillCountRetur">0</span>
                    </button>
                    <button type="button" class="rwk-seg-btn" data-filter="FG" onclick="setBatchFilter('FG')">
                        <span>Barang Jadi</span>
                        <span class="rwk-seg-badge" id="pillCountFg">0</span>
                    </button>
                    <button type="button" class="rwk-seg-btn" data-filter="WIP" onclick="setBatchFilter('WIP')">
                        <span>Curah WIP</span>
                        <span class="rwk-seg-badge" id="pillCountWip">0</span>
                    </button>
                </div>
            </div>

            {{-- BARIS 1: SUMBER BATCH (LEBAR PENUH) & ITEM WIP TUJUAN --}}
            <div class="rwk-toolbar-row-1">
                {{-- Searchable Batch / Dokumen Retur Picker --}}
                <div class="rwk-picker-wrap rwk-field-col" id="batchPickerWrap">
                    <div class="rwk-label-row">
                        <label class="po-field-label" for="batchSearchInput">
                            Batch / Barang Sumber <span style="color: #dc2626;">*</span>
                        </label>
                    </div>
                    <div class="rwk-picker-search-box" id="batchSearchBox">
                        <span class="rwk-picker-search-icon" aria-hidden="true">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text"
                               id="batchSearchInput"
                               class="po-field-input rwk-picker-search-input"
                               placeholder="Klik atau ketik No. Retur, Customer, Produk..."
                               autocomplete="off"
                               aria-autocomplete="list"
                               aria-controls="batchPickerDropdown">
                        <span class="rwk-picker-count-pill" id="batchCountPill">0</span>
                        <div id="batchPickerDropdown" class="rwk-picker-dropdown" role="listbox" style="display: none;"></div>
                    </div>

                    <div id="batchSelectedCard" class="rwk-selected-card" style="display: none;">
                        <div class="rwk-selected-main">
                            <span style="background: #22c55e; color: #ffffff; width: 17px; height: 17px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <div class="rwk-selected-text">
                                <strong id="batchSelectedTitle">-</strong>
                                <span id="batchSelectedMeta" style="color: #047857; margin-left: 0.25rem;"></span>
                            </div>
                        </div>
                        <button type="button" class="rwk-change-btn" onclick="clearSelectedBatch()">Ganti</button>
                    </div>
                </div>

                {{-- Simpan Ke Item WIP Tujuan --}}
                <div class="rwk-field-col">
                    <div class="rwk-label-row">
                        <label class="po-field-label" for="targetBarangId">
                            Simpan Ke Item WIP <span style="color: #dc2626;">*</span>
                        </label>
                    </div>
                    @php
                        $primaryWipCodes = ['WIP-ASB', 'WIP-ASW', 'WIP-BRK', 'WIP-FCC'];
                        $primaryWipTargets = $wipTargets->filter(fn($wt) => in_array(strtoupper((string) $wt->barang_cd), $primaryWipCodes, true));
                        $otherWipTargets = $wipTargets->reject(fn($wt) => in_array(strtoupper((string) $wt->barang_cd), $primaryWipCodes, true));
                        $wipTargetsJson = $wipTargets->map(fn($wt) => [
                            'barang_id' => (int) $wt->barang_id,
                            'barang_cd' => (string) $wt->barang_cd,
                            'barang_nm' => (string) $wt->barang_nm,
                        ])->values();
                    @endphp
                    <select name="target_barang_id" id="targetBarangId" class="po-field-select" required>
                        <option value="">-- Pilih WIP Tujuan --</option>
                        @if($primaryWipTargets->isNotEmpty())
                            <optgroup label="Pilihan Utama / Disarankan">
                                @foreach($primaryWipTargets as $wt)
                                    <option value="{{ $wt->barang_id }}" {{ (string) old('target_barang_id') === (string) $wt->barang_id ? 'selected' : '' }}>
                                        {{ $wt->barang_nm }} ({{ $wt->barang_cd }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($otherWipTargets->isNotEmpty())
                            <optgroup label="Item WIP Layak Olah Lainnya">
                                @foreach($otherWipTargets as $wt)
                                    <option value="{{ $wt->barang_id }}" {{ (string) old('target_barang_id') === (string) $wt->barang_id ? 'selected' : '' }}>
                                        {{ $wt->barang_nm }} ({{ $wt->barang_cd }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <div id="wipRecHint" style="display: none; font-size: 0.71rem; color: #047857; font-weight: 600; margin-top: 0.28rem;"></div>
                </div>
            </div>

            {{-- BARIS 2: 4 KOLOM SIMETRIS (GUDANG, TANGGAL SORTIR, KADALUARSA, QTY DIBONGKAR) --}}
            <div class="rwk-toolbar-row-2">
                <div class="rwk-field-col">
                    <div class="rwk-label-row">
                        <label class="po-field-label" for="gudangId">
                            Gudang <span style="color: #dc2626;">*</span>
                        </label>
                    </div>
                    <select name="gudang_id" id="gudangId" class="po-field-select" required onchange="loadBatchesForWarehouse()">
                        <option value="">-- Pilih Gudang --</option>
                        @foreach($gudangList as $g)
                            <option value="{{ $g->gudang_id }}" {{ (string) old('gudang_id', $defaultGudangId ?? '') === (string) $g->gudang_id ? 'selected' : '' }}>
                                {{ $g->gudang_nm }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="rwk-field-col">
                    <div class="rwk-label-row">
                        <label class="po-field-label" for="produksiTgl">
                            Tanggal Sortir <span style="color: #dc2626;">*</span>
                        </label>
                    </div>
                    <input type="date" name="produksi_tgl" id="produksiTgl" class="po-field-input" value="{{ old('produksi_tgl', date('Y-m-d')) }}" required>
                </div>

                <div class="rwk-field-col">
                    <div class="rwk-label-row">
                        <label class="po-field-label" for="expiredTglInput">Kadaluarsa (HACCP)</label>
                    </div>
                    <input type="date" name="expired_tgl" id="expiredTglInput" class="po-field-input" value="{{ old('expired_tgl') }}" title="Mengikuti tanggal kadaluarsa batch asal">
                </div>

                <div class="rwk-field-col">
                    <div class="rwk-label-row">
                        <label class="po-field-label" for="reworkQty">
                            Qty Dibongkar <span style="color: #dc2626;">*</span>
                        </label>
                    </div>
                    <div class="rwk-unit-input-wrap" id="reworkQtyWrap">
                        <input type="number" step="0.01" min="0.01" name="qty_rework" id="reworkQty" class="rwk-unit-input" placeholder="0.00" value="{{ old('qty_rework') }}" required oninput="syncCartonFromQty(); calculateAllocation();">
                        <span id="reworkSatuanLabel" class="rwk-unit-suffix">KG</span>
                    </div>
                </div>
            </div>

            {{-- SUBTLE BATCH STATUS BAR (SELARAS returBillingStatusBox) --}}
            <div id="batchSummaryBar" class="rt-billing-bar is-neutral" style="display: none;" role="status" aria-live="polite">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span id="batchSummaryText">-</span>
            </div>
        </div>

        {{-- 4. FULL-WIDTH WORKSTATION TABLE CARD (SELARAS TABEL EXCEL PO & RETUR) --}}
        <div class="po-workstation-table-card">
            <div class="po-workstation-table-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <strong style="font-size: 0.875rem; color: #0f172a;">Rincian Hasil Timbang Sortir (Kg)</strong>
                    <span style="font-size: 0.725rem; color: #64748b;">(3 klasifikasi output)</span>
                </div>
                <span style="font-size: 0.75rem; color: #64748b;">
                    Masukkan berat bersih layak olah ulang (<strong>Kg</strong>) dan afkir bila ada.
                </span>
            </div>

            <div style="overflow-x: auto;">
                <table class="excel-grid-table rt-excel-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: center;">No</th>
                            <th style="text-align: left;">Klasifikasi Hasil Timbang</th>
                            <th style="width: 195px; text-align: left;">Identitas Stok Tujuan</th>
                            <th style="width: 75px; text-align: center;">Satuan</th>
                            <th style="width: 165px; text-align: right;">Hasil Timbang (Kg)</th>
                            <th style="width: 90px; text-align: right;">Porsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">1</td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.825rem;">
                                    Keripik Curah Layak Kemas Ulang <span style="color:#dc2626;">*</span>
                                </div>
                                <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                    Tersimpan terpisah di item WIP pilihan di atas untuk proses Packaging / dicampur Berko.
                                </div>
                            </td>
                            <td>
                                <span class="rwk-mono-chip">Batch RWK &bull; Grade KW2</span>
                            </td>
                            <td style="text-align: center; color: #475569; font-size: 0.78rem; font-weight: 600;">KG</td>
                            <td>
                                <input type="number" step="0.01" min="0.01" name="qty_kw2" id="qtyKw2"
                                       class="rt-qty-input" style="width: 100%; max-width: 145px;"
                                       placeholder="0.00" value="{{ old('qty_kw2') }}" required oninput="calculateAllocation()">
                            </td>
                            <td class="rt-num-cell" style="font-weight: 700; color: #0f172a;" id="pctKw2Display">0.0%</td>
                        </tr>
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">2</td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.825rem;">Afkir Keripik Lengket (Berko)</div>
                                <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">Keripik lengket / karamelisasi yang dipisahkan saat sortir (opsional).</div>
                            </td>
                            <td>
                                <span class="rwk-mono-chip">KS BERKO LENGKET</span>
                            </td>
                            <td style="text-align: center; color: #475569; font-size: 0.78rem; font-weight: 600;">KG</td>
                            <td>
                                <input type="number" step="0.01" min="0" name="qty_lengket" id="qtyLengket"
                                       class="rt-qty-input" style="width: 100%; max-width: 145px;"
                                       placeholder="0.00" value="{{ old('qty_lengket', 0) }}" oninput="calculateAllocation()">
                            </td>
                            <td class="rt-num-cell" style="color: #475569; font-weight: 600;" id="pctLengketDisplay">0.0%</td>
                        </tr>
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">3</td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.825rem;">Afkir Remahan / Hancur</div>
                                <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">Serpihan hancur / melempem yang tidak layak kemas ulang (opsional).</div>
                            </td>
                            <td>
                                <span class="rwk-mono-chip">KS REMAHAN</span>
                            </td>
                            <td style="text-align: center; color: #475569; font-size: 0.78rem; font-weight: 600;">KG</td>
                            <td>
                                <input type="number" step="0.01" min="0" name="qty_remahan" id="qtyRemahan"
                                       class="rt-qty-input" style="width: 100%; max-width: 145px;"
                                       placeholder="0.00" value="{{ old('qty_remahan', 0) }}" oninput="calculateAllocation()">
                            </td>
                            <td class="rt-num-cell" style="color: #475569; font-weight: 600;" id="pctRemahanDisplay">0.0%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- SUB-PANEL PEMULIHAN KARTON IFM (OTOMATIS TAMPIL JIKA SUMBER FG) --}}
            <div id="cardPemulihanKarton" class="rwk-karton-panel" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <strong style="font-size: 0.8125rem; color: #0f172a;">Pemulihan Karton Bekas IFM (Opsional)</strong>
                        <span style="font-size: 0.74rem; color: #64748b; margin-left: 0.4rem;">
                            Dus utuh masuk <strong>Karton Bekas (Rp 0)</strong> untuk dipakai kemas ulang.
                        </span>
                    </div>
                    <span id="kartonBalanceNotice" style="display: none; font-size: 0.75rem; font-weight: 600;"></span>
                </div>
                <div class="rwk-karton-grid">
                    <div class="rwk-field-col">
                        <div class="rwk-label-row">
                            <label class="po-field-label" for="dusDibongkar">Total Dus Dibongkar</label>
                        </div>
                        <div class="rwk-unit-input-wrap">
                            <input type="number" min="0" name="dus_dibongkar" id="dusDibongkar" class="rwk-unit-input" placeholder="0" value="{{ old('dus_dibongkar', 0) }}">
                            <span class="rwk-unit-suffix">PCS</span>
                        </div>
                    </div>
                    <div class="rwk-field-col">
                        <div class="rwk-label-row">
                            <label class="po-field-label" for="dusPuteran">Dus Layak Puteran</label>
                        </div>
                        <div class="rwk-unit-input-wrap">
                            <input type="number" min="0" name="dus_puteran" id="dusPuteran" class="rwk-unit-input" placeholder="0" value="{{ old('dus_puteran', 0) }}">
                            <span class="rwk-unit-suffix">PCS</span>
                        </div>
                    </div>
                    <div class="rwk-field-col">
                        <div class="rwk-label-row">
                            <label class="po-field-label" for="dusRusak">Dus Rusak / Robek</label>
                        </div>
                        <div class="rwk-unit-input-wrap">
                            <input type="number" min="0" name="dus_rusak" id="dusRusak" class="rwk-unit-input" placeholder="0" value="{{ old('dus_rusak', 0) }}">
                            <span class="rwk-unit-suffix">PCS</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rt-table-footer-bar">
                <span id="balanceStatusText">Pilih batch sumber dan masukkan hasil timbang (Kg).</span>
                <span>Total Timbang: <strong id="totalOutputFooter">0.00 KG</strong></span>
            </div>
        </div>

        {{-- 5. DUA KARTU BAWAH (SELARAS 100% DENGAN RETUR PENJUALAN) --}}
        <div class="rt-bottom-cards-grid">
            <div class="rt-bottom-card">
                <div class="rwk-field-col">
                    <label class="rt-bottom-card-label" for="alasanQc">
                        Alasan Penyortiran &amp; QC <span style="color: #dc2626;">*</span>
                    </label>

                    <div class="rt-quick-chips" role="group" aria-label="Pilihan cepat alasan penyortiran">
                        <button type="button" class="rt-quick-chip" onclick="applyQuickAlasanRework(this)">Kemasan Retur Rusak / Penyok</button>
                        <button type="button" class="rt-quick-chip" onclick="applyQuickAlasanRework(this)">Produk Remuk / Melempem</button>
                        <button type="button" class="rt-quick-chip" onclick="applyQuickAlasanRework(this)">Persentase Lengket Tinggi</button>
                        <button type="button" class="rt-quick-chip" onclick="applyQuickAlasanRework(this)">Reject QC Buyer / IFM</button>
                        <button type="button" class="rt-quick-chip" onclick="applyQuickAlasanRework(this)">Kemasan Bocor Saat Handling</button>
                        <button type="button" class="rt-quick-chip" onclick="applyQuickAlasanRework(this)">Kadar Air Tinggi / Kurang Kering</button>
                        <button type="button" class="rt-quick-chip" onclick="applyQuickAlasanRework(this)">Kadaluarsa / Sortir Ulang</button>
                    </div>

                    <textarea name="alasan_qc" id="alasanQc" rows="4" class="rt-alasan-textarea" required
                              placeholder="Tuliskan alasan penyortiran / catatan teknis QC atau klik pilihan cepat di atas...">{{ old('alasan_qc') }}</textarea>
                </div>
            </div>

            <div class="rt-bottom-card rt-summary-card">
                <div class="rt-summary-heading">RINGKASAN KONVERSI &amp; DAMPAK ERP</div>

                <div class="rt-summary-rows">
                    <div class="rt-summary-row">
                        <span>Bahan Sumber Dibongkar:</span>
                        <strong id="dispQtySumber">0</strong>
                    </div>
                    <div class="rt-summary-row">
                        <span>Masuk Stok Curah (RWK • KW2):</span>
                        <strong id="dispQtyKw2" style="color: #059669;">0,00 Kg</strong>
                    </div>
                    <div class="rt-summary-row">
                        <span>Total Afkir / Susut Rework:</span>
                        <strong id="dispQtyAfkir" style="color: #dc2626;">0,00 Kg</strong>
                    </div>
                </div>

                <div class="rt-total-framed-box">
                    <div>
                        <div class="rt-total-framed-title">ESTIMASI HPP CURAH / KG:</div>
                        <div class="rt-total-framed-sub" id="dispReworkLossSub">
                            Selisih afkir &amp; kemasan dicatat ke beban rework
                        </div>
                    </div>
                    <div class="rt-total-framed-val" id="dispHppPerKg">Rp 0</div>
                </div>

                <div class="rt-card-actions">
                    <a href="{{ route('produksi.rework.index') }}" class="btn-rt-outline">Batal</a>
                    <button type="submit" id="btnSubmit" class="btn-rt-dark">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M5 13l4 4L19 7"/></svg>
                        <span>Simpan Dokumen Sortir</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            ajaxBatchesUrl: "{{ route('produksi.ajax-batches-rework') }}",
            oldBarangId: "{{ old('barang_id', $preselect['barang_id'] ?? '') }}",
            oldBatchNo: "{{ old('batch_no', $preselect['batch_no'] ?? '') }}",
            oldGradeCd: "{{ old('source_grade_cd', $preselect['grade_cd'] ?? '') }}",
            wipTargets: @json($wipTargetsJson)
        };
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ filemtime(public_path('js/penjualan/auto-draft-helper.js')) }}"></script>
    <script src="{{ asset('js/produksi/rework-create.js') }}?v={{ filemtime(public_path('js/produksi/rework-create.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.initErpAutoDraft === 'function') {
                window.initErpAutoDraft({
                    formId: 'formRework',
                    storageKey: 'erp_mirasa_draft_rework_create_v1',
                    bannerId: 'erpDraftRestoreBanner',
                    skipRestore: {{ ($errors->any() || session('error') || !empty($preselect['barang_id'])) ? 'true' : 'false' }},
                    onRestore: function (draft) {
                        const f = draft && draft.fields ? draft.fields : {};
                        if (window.appConfig && f.barang_id && f.batch_no) {
                            window.appConfig.oldBarangId = f.barang_id;
                            window.appConfig.oldBatchNo = f.batch_no;
                            window.appConfig.oldGradeCd = f.source_grade_cd || '';
                        }
                        const dusEl = document.getElementById('dusDibongkar');
                        if (dusEl && (parseInt(dusEl.value || '0', 10) || 0) <= 0 && typeof window.syncCartonFromQty === 'function') {
                            window.syncCartonFromQty();
                        }
                        if (typeof window.calculateAllocation === 'function') {
                            window.calculateAllocation();
                        }
                    }
                });
            }
        });
    </script>
@endpush
