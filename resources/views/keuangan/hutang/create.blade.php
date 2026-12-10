@extends('layouts.app')

@section('title', 'Buat Faktur Pembelian - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/hutang/hutang-create.css') }}?v={{ filemtime(public_path('css/keuangan/hutang/hutang-create.css')) }}">
@endpush

@php
    $totalUnbilledAll = array_sum($unbilledSupplierSummary ?? []);
    $suppliersWithGrn = $suppliers->filter(fn($s) => ($unbilledSupplierSummary[$s->supplier_id] ?? 0) > 0);
    $initSupp = (old('supplier_id', $selectedSupplierId)) ? $suppliers->firstWhere('supplier_id', old('supplier_id', $selectedSupplierId)) : null;
    $hasInitialOngkir = ((float) old('biaya_ongkir', 0) > 0) || ((float) old('ongkir_tarif_per_kg', 0) > 0);
    $hasInitialManualRetur = ((float) old('total_potongan_retur', 0) > 0);
@endphp

@section('content')
{{-- 1. HEADER WORKSTATION: BREADCRUMB, JUDUL & LIVE KPI --}}
<div class="erp-form-header-row">
    <div class="erp-header-title-group">
        <nav class="erp-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('keuangan.hutang.index') }}">Faktur Pembelian</a>
            <span class="erp-breadcrumb-sep" aria-hidden="true">/</span>
            <span class="erp-breadcrumb-current">Buat Faktur Pembelian</span>
        </nav>
        <div class="erp-page-title-wrap">
            <h1 class="erp-page-title">Buat Faktur Pembelian</h1>
            <span class="erp-status-pill">DRAFT</span>
        </div>
    </div>

    <div class="erp-header-bar">
        <div>
            <div class="erp-header-bar-label">ESTIMASI GRAND TOTAL</div>
            <div class="erp-header-bar-val" id="topLiveGrandTotal">Rp 0</div>
        </div>
        <div class="erp-header-bar-divider" aria-hidden="true"></div>
        <div class="erp-header-bar-meta">
            <div class="erp-header-bar-label">JUMLAH ITEM</div>
            <div class="erp-header-bar-item-count" id="topLiveItemCount">0 Item</div>
        </div>
    </div>
</div>

<form action="{{ route('keuangan.hutang.store') }}" method="POST" id="formCreateHutang">
    @csrf

    {{-- 2. CARD 1: INFORMASI DOKUMEN (PADAT 2 BARIS, GRID 4 KOLOM) --}}
    <div class="ws-card">
        <div class="ws-doc-grid-4">
            {{-- BARIS 1 --}}
            <div>
                <label class="po-field-label">
                    Mitra Supplier <span class="ws-req">*</span>
                </label>
                <input type="hidden" name="supplier_id" id="selectedSupplierIdInput" value="{{ old('supplier_id', $selectedSupplierId) }}" required>

                <div id="supplierPickerBox" class="supplier-picker-wrap">
                    <div id="supplierPlaceholderBox"
                         class="supplier-placeholder-box"
                         onclick="openSupplierModal()"
                         style="display: {{ $initSupp ? 'none' : 'flex' }};">
                        <div class="supplier-placeholder-text">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span>Pilih Mitra Supplier...</span>
                        </div>
                        <span class="supplier-picker-kbd">Cari</span>
                    </div>

                    <div id="supplierActiveCard"
                         class="supplier-active-card"
                         style="display: {{ $initSupp ? 'flex' : 'none' }};">
                        <div class="supplier-active-info">
                            <span id="activeSupplierCode" class="supplier-modal-code">{{ $initSupp?->supplier_cd ?? '-' }}</span>
                            <strong id="activeSupplierName" class="supplier-active-name">{{ $initSupp?->supplier_nm ?? '-' }}</strong>
                            <span id="activeSupplierBadge"
                                  class="badge-grn-count"
                                  style="display: {{ ($unbilledSupplierSummary[$initSupp?->supplier_id ?? 0] ?? 0) > 0 ? 'inline-block' : 'none' }};">
                                {{ $unbilledSupplierSummary[$initSupp?->supplier_id ?? 0] ?? 0 }} GRN
                            </span>
                        </div>
                        <button type="button" onclick="openSupplierModal()" class="btn-supplier-change">
                            Ganti
                        </button>

                        <span id="activeSupplierContact" class="ws-hidden">{{ $initSupp?->kontak_no ?: '-' }}</span>
                        <span id="activeSupplierAddress" class="ws-hidden">{{ $initSupp?->alamat_txt ?: '-' }}</span>
                        <span id="activeSupplierTopBadge" class="ws-hidden">TOP: <span id="activeSupplierTopDays">{{ $initSupp?->top_hari ?? 14 }}</span></span>
                        <span id="topDefaultDaysText" class="ws-hidden">{{ $initSupp?->top_hari ?? 14 }} Hari</span>
                    </div>
                </div>
            </div>

            <div>
                <label for="tglTagihanInput" class="po-field-label">
                    Tanggal Faktur <span class="ws-req">*</span>
                </label>
                <input type="date"
                       id="tglTagihanInput"
                       name="tgl_tagihan"
                       value="{{ old('tgl_tagihan', date('Y-m-d')) }}"
                       class="po-field-input"
                       required>
            </div>

            <div>
                <label for="topHariInput" class="po-field-label">
                    TOP (Hari) <span class="ws-req">*</span>
                </label>
                <div class="ws-input-unit-wrap">
                    <input type="number"
                           id="topHariInput"
                           name="top_hari"
                           value="{{ old('top_hari', $initSupp?->top_hari ?? 14) }}"
                           min="0"
                           max="365"
                           class="po-field-input ws-input-top"
                           required>
                    <span class="ws-input-unit">hr</span>
                </div>
            </div>

            <div>
                <label for="tglJatuhTempoInput" class="po-field-label">
                    Jatuh Tempo <span class="ws-req">*</span>
                </label>
                <input type="date"
                       id="tglJatuhTempoInput"
                       name="tgl_jatuh_tempo"
                       value="{{ old('tgl_jatuh_tempo', date('Y-m-d', strtotime('+' . ($initSupp?->top_hari ?? 14) . ' days'))) }}"
                       class="po-field-input"
                       required>
                <small id="jatuhTempoHelpText" class="ws-field-hint">
                    Tgl Tagihan + <span id="helpTextTopHari">{{ $initSupp?->top_hari ?? 14 }}</span> Hari (TOP)
                </small>
            </div>

            {{-- BARIS 2 --}}
            <div>
                <label for="noFakturSupplierInput" class="po-field-label">
                    No. Faktur Supplier
                </label>
                <input type="text"
                       name="no_faktur_supplier"
                       id="noFakturSupplierInput"
                       value="{{ old('no_faktur_supplier') }}"
                       class="po-field-input ws-mono"
                       placeholder="INV-SUP-2026/099">
            </div>

            <div>
                <label for="noSuratJalanInput" class="po-field-label">
                    No. Surat Jalan
                </label>
                <input type="text"
                       name="no_surat_jalan_supplier"
                       id="noSuratJalanInput"
                       value="{{ old('no_surat_jalan_supplier') }}"
                       class="po-field-input ws-mono"
                       placeholder="Otomatis dari GRN">
            </div>

            <div>
                <label for="noFakturPajakInput" class="po-field-label">
                    No. Faktur Pajak (Coretax)
                </label>
                <input type="text"
                       name="no_faktur_pajak"
                       id="noFakturPajakInput"
                       value="{{ old('no_faktur_pajak') }}"
                       class="po-field-input ws-mono"
                       placeholder="010.000-26.00000001">
            </div>

            <div>
                <label for="noPoInput" class="po-field-label">
                    No. PO
                </label>
                <input type="text"
                       name="po_no"
                       id="noPoInput"
                       value="{{ old('po_no') }}"
                       class="po-field-input ws-mono ws-readonly"
                       placeholder="Otomatis dari GRN"
                       readonly>
            </div>
        </div>
    </div>

    {{-- 3. CARD 2: PILIH GRN YANG DITAGIHKAN --}}
    <div class="ws-card grn-selection-card">
        <div class="ws-card-header">
            <div>
                <h2 class="ws-card-title">Pilih Penerimaan Barang (GRN) yang Ditagihkan</h2>
                <p class="ws-card-subtitle">Centang Surat Jalan di bawah untuk memuat rincian item secara otomatis.</p>
            </div>
            <div class="ws-btn-group">
                <button type="button" class="ws-btn-outline-sm" onclick="selectAllGrn()">Pilih Semua</button>
                <button type="button" class="ws-btn-outline-sm" onclick="clearAllGrn()">Batal Pilih</button>
                <button type="button" id="btnToggleGrnPanel" class="ws-btn-outline-sm ws-btn-toggle-grn" onclick="toggleGrnPanel()" style="display: none;">
                    <span>Lipat Daftar</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </button>
            </div>
        </div>

        <div id="grnCollapsedSummary" class="grn-collapsed-summary" hidden>
            <div class="grn-summary-info">
                <div id="grnSummaryMain" class="grn-summary-main">Belum ada GRN dipilih</div>
                <div id="grnSummaryMeta" class="grn-summary-meta"></div>
            </div>
            <button type="button" class="ws-btn-outline-sm" onclick="toggleGrnPanel(false)">
                Ubah / Gabung GRN
            </button>
        </div>

        <div id="grnPanelBody">
            <div class="grn-toolbar" id="grnToolbar" style="display: none;">
                <div class="grn-search-wrap">
                    <input type="text"
                           id="grnSearchInput"
                           class="po-field-input grn-search-input"
                           placeholder="Cari No. GRN, Surat Jalan, atau Komoditas..."
                           oninput="filterGrnList()">
                </div>

                <div class="grn-filter-group">
                    <span class="grn-filter-label">Periode:</span>
                    <button type="button" class="grn-date-filter-btn active" data-filter="all" data-period="all" onclick="filterGrnByDate('all', this)">Semua</button>
                    <button type="button" class="grn-date-filter-btn" data-filter="today" data-period="today" onclick="filterGrnByDate('today', this)">Hari Ini</button>
                    <button type="button" class="grn-date-filter-btn" data-filter="7days" data-period="7days" onclick="filterGrnByDate('7days', this)">7 Hari</button>
                    <button type="button" class="grn-date-filter-btn" data-filter="month" data-period="month" onclick="filterGrnByDate('month', this)">Bulan Ini</button>
                </div>
            </div>

            <div id="grnLoadingIndicator" class="grn-loading-box" style="display: none;">
                Mengambil data penerimaan barang...
            </div>

            <div id="grnEmptyState" class="grn-empty-box">
                Silakan pilih mitra supplier di atas terlebih dahulu untuk menampilkan daftar GRN yang belum ditagihkan.
            </div>

            <div id="grnTableWrapper" class="grn-table-wrapper" style="display: none;">
                <table class="ws-grn-table">
                    <thead>
                        <tr>
                            <th class="ws-col-check">
                                <input type="checkbox" id="headerMasterCheck" class="ws-checkbox" onchange="toggleMasterCheck(this)">
                            </th>
                            <th class="ws-col-doc">No. Dokumen (GRN / SJ)</th>
                            <th class="ws-col-date">Tanggal Masuk</th>
                            <th>Komoditas &amp; Fisik</th>
                            <th class="ws-col-amount">Estimasi Nilai</th>
                        </tr>
                    </thead>
                    <tbody id="grnTbodyContainer">
                        {{-- Rendered via JS --}}
                    </tbody>
                </table>
            </div>

            <div id="grnStatusBar" class="grn-status-bar" style="display: none;">
                <div>
                    Menampilkan <strong id="grnShownCount">0</strong> penerimaan barang
                </div>
                <div>
                    <strong id="grnSelectedCount">0</strong> GRN dipilih &bull; Total Estimasi: <strong id="grnSelectedTotal">Rp 0</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. CARD 3: RINCIAN ITEM TAGIHAN --}}
    <div class="po-workstation-table-card">
        <div class="po-workstation-table-header">
            <div>
                <h2 class="ws-card-title">Rincian Item Tagihan</h2>
                <p class="ws-card-subtitle">Kuantitas, harga satuan, dan perlakuan pajak disinkronkan dari PO pengadaan.</p>
            </div>

            <label class="ws-tax-toggle-pill">
                <input type="hidden" name="is_harga_termasuk_pajak" value="0">
                <input type="checkbox"
                       id="is_harga_termasuk_pajak"
                       name="is_harga_termasuk_pajak"
                       value="1"
                       class="ws-checkbox"
                       {{ old('is_harga_termasuk_pajak') ? 'checked' : '' }}
                       onchange="onHeaderTaxInclusiveToggle(this)">
                <span id="labelHeaderTaxInc">Harga Termasuk Pajak</span>
                <span class="ws-tax-mode-badge" id="badgeTaxMode">Net</span>
            </label>
        </div>

        <div class="ws-table-scroll">
            <table class="po-workstation-table" id="hutangItemsTable">
                <thead>
                    <tr>
                        <th class="ws-col-idx">#</th>
                        <th class="ws-col-desc">Deskripsi / Komoditas <span class="ws-req">*</span></th>
                        <th class="ws-col-satuan">Satuan</th>
                        <th class="ws-col-qty">Kuantitas Netto <span class="ws-req">*</span></th>
                        <th class="ws-col-price">Harga Satuan (Rp) <span class="ws-req">*</span></th>
                        <th class="ws-col-tax text-center">Pajak</th>
                        <th class="ws-col-netto">Total Netto (Rp)</th>
                    </tr>
                </thead>
                <tbody id="itemsTableBody">
                    <tr id="emptyItemsRow">
                        <td colspan="7" class="ws-empty-items-cell">
                            Centang salah satu atau beberapa Surat Jalan / GRN di atas untuk memuat rincian tagihan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- 5. BOTTOM SECTION: PENYESUAIAN OPSIONAL (KIRI) & RINGKASAN FINANSIAL (KANAN) --}}
    <div class="po-bottom-grid">
        {{-- KOLOM KIRI --}}
        <div class="ws-left-stack">
            {{-- Catatan Faktur --}}
            <div class="po-notes-card">
                <label for="catatan" class="po-field-label">Catatan Faktur</label>
                <textarea name="catatan"
                          id="catatan"
                          rows="2"
                          class="ws-textarea"
                          placeholder="Catatan termin pembayaran, rekening bank supplier, atau keterangan tambahan...">{{ old('catatan') }}</textarea>
            </div>

            {{-- Toggle Opsional Ongkos Kirim / Bongkar Muat --}}
            <div class="po-notes-card ws-optional-card">
                <button type="button"
                        id="btnToggleOngkir"
                        class="ws-optional-toggle-btn"
                        aria-expanded="{{ $hasInitialOngkir ? 'true' : 'false' }}"
                        onclick="toggleOngkirPanel()">
                    <span>{{ $hasInitialOngkir ? '- Sembunyikan Ongkos Kirim / Bongkar Muat' : '+ Tambah Ongkos Kirim / Bongkar Muat' }}</span>
                    <span class="ws-optional-meta">Akun 6112</span>
                </button>

                <div id="boxOngkirPanel" class="ws-optional-body" style="display: {{ $hasInitialOngkir ? 'block' : 'none' }};">
                    <div class="ws-ongkir-mode-row">
                        <label class="ws-radio-pill">
                            <input type="radio" name="ongkir_mode" id="ongkirModeTonase" value="tonase" checked onchange="toggleOngkirMode('tonase')">
                            <span>Hitung Tonase (<span id="spanSatuanTonase">KG</span>) &times; Tarif</span>
                        </label>
                        <label class="ws-radio-pill">
                            <input type="radio" name="ongkir_mode" id="ongkirModeManual" value="manual" onchange="toggleOngkirMode('manual')">
                            <span>Nominal Tetap / Flat</span>
                        </label>
                    </div>

                    <div id="ongkirTonaseBox">
                        <div class="ws-ongkir-grid-2">
                            <div>
                                <label for="tonaseKgInput" class="ws-sub-label">
                                    Kuantitas Netto (<span id="badgeSatuanTonase">KG</span>)
                                </label>
                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       name="tonase_kg"
                                       id="tonaseKgInput"
                                       value="{{ old('tonase_kg', 0) }}"
                                       class="po-field-input ws-num-input"
                                       placeholder="0"
                                       oninput="calculateOngkirFromTonase()">
                            </div>

                            <div>
                                <label for="ongkirTarifPerKgInput" class="ws-sub-label">
                                    Tarif Upah / <span id="spanSatuanTarif">KG</span> (Rp)
                                </label>
                                <input type="number"
                                       step="any"
                                       min="0"
                                       name="ongkir_tarif_per_kg"
                                       id="ongkirTarifPerKgInput"
                                       value="{{ old('ongkir_tarif_per_kg', 0) }}"
                                       class="po-field-input ws-num-input"
                                       placeholder="150"
                                       oninput="calculateOngkirFromTonase()">
                                <span id="badgeSatuanTarif" class="ws-hidden">/ KG</span>
                            </div>
                        </div>

                        <div class="ws-formula-bar">
                            <span>Kalkulasi:</span>
                            <span id="ongkirFormulaText" class="ws-mono-bold">0 KG &times; Rp 0 = Rp 0</span>
                        </div>
                    </div>

                    <div class="ws-ongkir-total-row">
                        <label for="biayaOngkirInput" class="ws-sub-label ws-mb-0">
                            Total Ongkos Angkut (Rp)
                        </label>
                        <input type="number"
                               step="any"
                               min="0"
                               name="biaya_ongkir"
                               id="biayaOngkirInput"
                               value="{{ old('biaya_ongkir', 0) }}"
                               class="po-field-input ws-num-input ws-input-sm-width"
                               placeholder="0">
                    </div>
                </div>
            </div>

            {{-- Kompensasi Retur Credit Note --}}
            <div id="cardReturCreditNote" class="po-notes-card" style="display: none;">
                <div class="ws-card-header ws-mb-sm">
                    <h3 class="ws-card-title">Kompensasi Retur Pembelian (Credit Note)</h3>
                    <span id="badgeReturCount" class="ws-neutral-badge">0 Dokumen Tersedia</span>
                </div>
                <p class="ws-card-subtitle ws-mb-sm">
                    Centang nota kredit retur yang disetujui untuk memotong saldo tagihan:
                </p>
                <div id="returItemsList" class="ws-retur-list">
                    {{-- Rendered via JS --}}
                </div>
            </div>

            {{-- Toggle Opsional Potongan Retur Manual --}}
            <div class="po-notes-card ws-optional-card">
                <button type="button"
                        id="btnToggleManualRetur"
                        class="ws-optional-toggle-btn"
                        aria-expanded="{{ $hasInitialManualRetur ? 'true' : 'false' }}"
                        onclick="toggleManualReturBox()">
                    <span>{{ $hasInitialManualRetur ? '- Sembunyikan Potongan Retur Manual' : '+ Input Potongan Retur Manual (Opsional)' }}</span>
                </button>

                <div id="boxManualRetur" class="ws-manual-retur-box" style="display: {{ $hasInitialManualRetur ? 'flex' : 'none' }};">
                    <div>
                        <span class="ws-sub-label ws-mb-0">Nominal Potongan Manual (Rp)</span>
                        <small class="ws-field-hint">Potongan khusus di luar dokumen retur gudang</small>
                    </div>
                    <input type="number"
                           step="any"
                           min="0"
                           name="total_potongan_retur"
                           id="potonganReturInput"
                           value="{{ old('total_potongan_retur', 0) }}"
                           class="po-field-input ws-num-input ws-input-sm-width"
                           placeholder="0"
                           oninput="recalculateTotals()">
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: RINGKASAN FINANSIAL & SUBMIT --}}
        <div class="po-financial-card">
            <div class="ws-financial-title">Ringkasan Finansial Tagihan</div>

            <div class="po-financial-row">
                <span class="ws-fin-label">Total Kuantitas</span>
                <strong class="ws-fin-val">
                    <span id="summaryTotalQty">0.00</span> Unit
                </strong>
            </div>

            <div class="po-financial-row">
                <span class="ws-fin-label">Subtotal Bruto</span>
                <span id="summaryTotalBruto" class="ws-fin-val">Rp 0</span>
            </div>

            <div class="po-financial-row">
                <div class="ws-fin-inline-ctrl">
                    <span class="ws-fin-label">Diskon Global (-)</span>
                    <div class="ws-inline-pct">
                        <input type="number"
                               step="0.1"
                               min="0"
                               max="100"
                               id="global_diskon_persen"
                               name="diskon_persen"
                               value="{{ old('diskon_persen', 0) }}"
                               oninput="recalculateTotals()"
                               class="po-field-input ws-input-compact ws-num-input"
                               placeholder="0">
                        <span class="ws-pct-sym">%</span>
                    </div>
                </div>
                <span id="summaryTotalDiskon" class="ws-fin-val">Rp 0</span>
            </div>

            <div class="po-financial-row">
                <div class="ws-fin-inline-ctrl">
                    <span class="ws-fin-label">Potongan Mutu (-)</span>
                    <input type="number"
                           step="any"
                           min="0"
                           id="global_potongan_nominal"
                           name="total_potongan_item"
                           value="{{ old('total_potongan_item', 0) }}"
                           oninput="recalculateTotals()"
                           class="po-field-input ws-input-compact ws-input-potongan ws-num-input"
                           placeholder="0">
                </div>
                <span id="summaryTotalPotonganItem" class="ws-fin-val">- Rp 0</span>
            </div>

            <div class="po-financial-row ws-fin-subtotal-row">
                <span class="ws-fin-label-strong">DPP (Netto)</span>
                <span id="summaryTotalDpp" class="ws-fin-val-strong">Rp 0</span>
            </div>

            <div class="po-financial-row">
                <div class="ws-fin-inline-ctrl">
                    <span class="ws-fin-label">Pajak (PPN)</span>
                    <select id="global_pajak_id"
                            name="pajak_id"
                            class="po-field-select ws-select-pajak"
                            onchange="onHeaderPajakChange(this)">
                        <option value="NON_PPN" data-tarif="0" data-sifat="TAMBAH">Non-PPN (0%)</option>
                        @foreach ($pajakList as $pjk)
                            @if(($pjk->sifat_pajak ?? 'TAMBAH') !== 'POTONG')
                                <option value="{{ $pjk->pajak_id }}"
                                        data-code="{{ $pjk->pajak_cd }}"
                                        data-tarif="{{ (float)$pjk->tarif_persen }}"
                                        data-sifat="{{ $pjk->sifat_pajak }}"
                                        {{ (old('pajak_id') == $pjk->pajak_id || (empty(old('pajak_id')) && ($pjk->is_default || (float)$pjk->tarif_persen == 11))) ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} ({{ (float)$pjk->tarif_persen }}%)
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <span id="summaryTotalPpn" class="ws-fin-val">+ Rp 0</span>
            </div>

            <div class="po-financial-row">
                <div class="ws-fin-inline-ctrl">
                    <span class="ws-fin-label">Pajak PPh (-)</span>
                    <select id="global_pph_pajak_id"
                            name="pph_pajak_id"
                            class="po-field-select ws-select-pajak"
                            onchange="onHeaderPphChange(this)">
                        <option value="NON_PPH" data-tarif="0" data-code="NON_PPH">Tanpa PPh (0%)</option>
                        @foreach ($pajakList as $pjk)
                            @if(($pjk->sifat_pajak ?? '') === 'POTONG')
                                <option value="{{ $pjk->pajak_id }}"
                                        data-code="{{ $pjk->pajak_cd }}"
                                        data-tarif="{{ (float)$pjk->tarif_persen }}"
                                        {{ old('pph_pajak_id') == $pjk->pajak_id ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} ({{ (float)$pjk->tarif_persen }}%)
                                </option>
                            @endif
                        @endforeach
                    </select>
                    <input type="hidden" name="pph_jenis" id="inputPphJenis" value="{{ old('pph_jenis', 'NON_PPH') }}">
                    <input type="hidden" name="pph_persen" id="inputPphPersen" value="{{ old('pph_persen', 0) }}">
                    <input type="hidden" name="total_pph" id="inputTotalPph" value="{{ old('total_pph', 0) }}">
                </div>
                <span id="summaryTotalPph" class="ws-fin-val">- Rp 0</span>
            </div>

            <div class="po-financial-row" id="rowSummaryOngkir" style="display: none;">
                <span class="ws-fin-label">+ Ongkos Angkut (6112)</span>
                <strong id="summaryBiayaOngkir" class="ws-fin-val">Rp 0</strong>
            </div>

            <div class="po-financial-row" id="rowSummaryRetur" style="display: none;">
                <span class="ws-fin-label">- Potongan Retur (Credit Note)</span>
                <strong id="summaryPotonganRetur" class="ws-fin-val">- Rp 0</strong>
            </div>

            {{-- Total Tagihan Resmi --}}
            <div class="po-grand-total-box">
                <div>
                    <span class="ws-grand-label">TOTAL TAGIHAN RESMI (FAKTUR)</span>
                    <span class="ws-grand-sub">Termasuk Pajak &amp; Diskon</span>
                </div>
                <div class="po-grand-total-val" id="summaryGrandTotal">Rp 0</div>
            </div>

            {{-- Uang Muka / DP --}}
            <div class="ws-dp-box">
                <div class="ws-dp-header">
                    <label for="uangMukaNominalInput" class="ws-sub-label ws-mb-0">Uang Muka / DP Terbayar (Rp)</label>
                    <span class="ws-neutral-badge">Potong Hutang</span>
                </div>
                <input type="number"
                       step="any"
                       min="0"
                       name="uang_muka_nominal"
                       id="uangMukaNominalInput"
                       value="{{ old('uang_muka_nominal', 0) }}"
                       class="po-field-input ws-num-input"
                       placeholder="0"
                       oninput="recalculateTotals()">
                <div class="po-financial-row ws-dp-summary-row" id="rowSummaryUangMuka" style="display: none;">
                    <span class="ws-fin-label">- DP Terbayar</span>
                    <strong id="summaryUangMukaNominal" class="ws-fin-val">Rp 0</strong>
                </div>
            </div>

            {{-- Sisa Hutang Wajib Bayar --}}
            <div id="boxSummarySisaHutang" class="ws-sisa-hutang-box">
                <div>
                    <div class="ws-sisa-label">SISA HUTANG WAJIB BAYAR</div>
                    <div class="ws-sisa-sub">Setelah dikurangi DP terbayar</div>
                </div>
                <strong id="summarySisaHutang" class="ws-sisa-val">Rp 0</strong>
            </div>

            <div class="po-action-bar">
                <a href="{{ route('keuangan.hutang.index') }}" class="ws-btn-cancel">
                    Batal
                </a>

                <button type="submit" class="ws-btn-submit">
                    Simpan Draft Faktur
                </button>
            </div>
        </div>
    </div>
</form>

{{-- MODAL POP-UP PEMILIH MITRA SUPPLIER --}}
@include('keuangan.hutang.partials.modal-supplier-picker')

@endsection

@push('scripts')
<script>
    window.appConfig = {
        baseUrl: '{{ url('') }}',
        initialTopHari: {{ (int)($initSupp?->top_hari ?? 14) }},
        pajakList: @json($pajakList),
        initialReturs: @json($uncreditedReturs ?? []),
        preselectedTerimaIds: @json($preselectedTerimaIds ?? [])
    };
</script>
<script src="{{ asset('js/keuangan/hutang/hutang-create.js') }}?v={{ filemtime(public_path('js/keuangan/hutang/hutang-create.js')) }}"></script>
@endpush
