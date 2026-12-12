@extends('layouts.app')

@section('title', 'Tagihan Gas Bulanan (CNG) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/hutang/hutang-create.css') }}?v={{ filemtime(public_path('css/keuangan/hutang/hutang-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/keuangan/hutang/tagihan-gas.css') }}?v={{ file_exists(public_path('css/keuangan/hutang/tagihan-gas.css')) ? filemtime(public_path('css/keuangan/hutang/tagihan-gas.css')) : time() }}">
@endpush

@php
    $isEdit = isset($hutang);
    $mainGasDtl = $isEdit ? $hutang->details->first(fn($d) => !str_starts_with((string) $d->deskripsi, '[REKONSILIASI]')) : null;

    try {
        $periodeLabel = \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('M Y');
    } catch (\Throwable $e) {
        $periodeLabel = $periode;
    }
    $dailyCount = count($gasSummary['daily_details'] ?? []);

    $suppliersList = $suppliers->map(function ($supp) {
        return [
            'id' => $supp->supplier_id,
            'kode' => $supp->supplier_cd ?? '',
            'nama' => $supp->supplier_nm ?? '',
            'kategori' => $supp->jenisSupplier?->jenis_supplier_cd ?? 'OTHER',
            'kategori_nama' => $supp->jenisSupplier?->jenis_supplier_nm ?? 'Lainnya',
            'telp' => $supp->kontak_no ?? '-',
            'alamat' => $supp->alamat_txt ?? '',
            'top_hari' => (int) ($supp->top_hari ?? 14),
        ];
    })->values();

    $selectedPabrik = old('lokasi_pabrik', $pabrik ?? 'MFI');
    $oldSupplierId = old('supplier_id', $isEdit ? $hutang->supplier_id : null);
    $initialSupplier = null;
    if ($oldSupplierId) {
        $initialSupplier = $suppliers->firstWhere('supplier_id', $oldSupplierId);
    } elseif ($suppliers->count() === 1) {
        $initialSupplier = $suppliers->first();
    }

    $initialSupplierId = $initialSupplier?->supplier_id ?? '';
    $initialSupplierLabel = $initialSupplier ? ($initialSupplier->supplier_nm ?? '') : '';
    $editTopHari = ($isEdit && $hutang->tgl_tagihan && $hutang->tgl_jatuh_tempo)
        ? max(0, \Carbon\Carbon::parse($hutang->tgl_tagihan)->diffInDays(\Carbon\Carbon::parse($hutang->tgl_jatuh_tempo), false))
        : ($initialSupplier ? ($initialSupplier->top_hari ?? 14) : 14);
    $initialTopHari = (int) old('top_hari', $editTopHari);

    $defaultTarifUsd = ($gasSummary['avg_tarif_usd'] ?? 0) > 0
        ? (float) $gasSummary['avg_tarif_usd']
        : (float) ($gasSummary['today_tarif_usd'] ?? 14.5);
    $defaultKursJisdor = round(($gasSummary['avg_kurs_jisdor'] ?? 0) > 0
        ? (float) $gasSummary['avg_kurs_jisdor']
        : (float) (($gasSummary['today_kurs_jisdor'] ?? 0) > 0 ? $gasSummary['today_kurs_jisdor'] : 16000));
    $initialTarifUsd = old('tarif_usd', $defaultTarifUsd);
    $initialKursJisdor = old('kurs_jisdor', $defaultKursJisdor);
    $initialTarifEfektif = round((float) $initialTarifUsd * (float) $initialKursJisdor);

    $ppnOptions = ($pajakList ?? collect())->where('sifat_pajak', 'TAMBAH')->values();
    $pphOptions = ($pajakList ?? collect())->where('sifat_pajak', 'POTONG')->values();
    $defaultPpnObj = $ppnOptions->firstWhere('is_default', true)
        ?? $ppnOptions->first(fn ($p) => (float) $p->tarif_persen === 11.0)
        ?? $ppnOptions->first();

    $editPpnTipe = $isEdit ? ($mainGasDtl?->ppn_tipe ?? 'NON_PPN') : null;
    $editPpnId = $isEdit
        ? (is_numeric($editPpnTipe) ? (string) $editPpnTipe : ($editPpnTipe === 'NON_PPN' ? 'NON_PPN' : ($defaultPpnObj?->pajak_id ?? 'NON_PPN')))
        : ($defaultPpnObj?->pajak_id ?? 'NON_PPN');
    $selectedPpnPajakId = (string) old('ppn_pajak_id', $editPpnId);

    $editPphId = 'NON_PPH';
    if ($isEdit && !empty($hutang->pph_jenis) && $hutang->pph_jenis !== 'NON_PPH') {
        $matchedPph = $pphOptions->firstWhere('pajak_cd', $hutang->pph_jenis);
        $editPphId = $matchedPph ? (string) $matchedPph->pajak_id : 'NON_PPH';
    }
    $selectedPphPajakId = (string) old('pph_pajak_id', $editPphId);

    $initDppVendor = old('dpp_vendor', $isEdit ? round((float) $hutang->total_bruto) : round($gasSummary['estimasi_biaya']));
    $initTotalTagihan = old('total_tagihan', $isEdit ? round((float) $hutang->total_tagihan) : round($gasSummary['estimasi_biaya']));
    $initTglTagihan = old('tgl_tagihan', $isEdit && $hutang->tgl_tagihan ? $hutang->tgl_tagihan->format('Y-m-d') : date('Y-m-d'));
    $initTglTempo = old('tgl_jatuh_tempo', $isEdit && $hutang->tgl_jatuh_tempo ? $hutang->tgl_jatuh_tempo->format('Y-m-d') : date('Y-m-d', strtotime('+' . $initialTopHari . ' days')));
@endphp

@section('content')
<div class="gas-page-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="erp-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('keuangan.hutang.index') }}">Keuangan</a>
        <span class="erp-breadcrumb-sep" aria-hidden="true">/</span>
        <a href="{{ route('keuangan.hutang.index') }}">Faktur Pembelian</a>
        <span class="erp-breadcrumb-sep" aria-hidden="true">/</span>
        <span class="erp-breadcrumb-current">{{ $isEdit ? 'Edit' : 'Baru' }}</span>
    </nav>

    {{-- 2. HEADER WORKSTATION + LIVE KPI BAR --}}
    <div class="erp-form-header-row">
        <div class="erp-header-title-group">
            <div class="erp-page-title-wrap">
                <a href="{{ route('keuangan.hutang.index') }}"
                   class="erp-back-link"
                   aria-label="Kembali ke daftar faktur pembelian">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1 class="erp-page-title">{{ $isEdit ? 'Edit Tagihan Gas Bulanan (CNG)' : 'Tagihan Gas Bulanan (CNG)' }}</h1>
                <span class="erp-pill-badge">{{ strtoupper(\Carbon\Carbon::parse($periode . '-01')->translatedFormat('M Y')) }}</span>
                <span class="erp-pill-badge erp-pill-code" title="Nomor Faktur Pembelian">{{ $isEdit ? $hutang->hutang_no : ($previewHutangNo ?? 'FP-NEW') }}</span>
                <div id="gasDraftBadge" class="gas-draft-badge is-hidden" title="Perubahan formulir otomatis disimpan ke browser">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    <span id="gasDraftBadgeText">Draft Tersimpan</span>
                    <button type="button" class="btn-gas-draft-discard-inline" onclick="discardGasDraft()">
                        Buang
                    </button>
                </div>
            </div>
        </div>

        <div class="gas-header-right">
            <div class="erp-header-bar">
                <div>
                    <div class="erp-header-bar-label">ESTIMASI TOTAL TAGIHAN</div>
                    <div class="erp-header-bar-val tabular-nums" id="headerTotalTagihanDisplay">
                        Rp {{ number_format((float) $initTotalTagihan, 0, ',', '.') }}
                    </div>
                </div>
                <div class="erp-header-bar-divider" aria-hidden="true"></div>
                <div class="erp-header-bar-meta">
                    <div class="erp-header-bar-label">SELISIH REKONSILIASI</div>
                    <div class="erp-header-bar-item-count tabular-nums" id="headerSelisihStatusDisplay">Rp 0</div>
                </div>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="gas-alert-banner">
            <div class="gas-alert-title">Mohon periksa kembali formulir berikut:</div>
            <ul class="gas-alert-list">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="gas-alert-banner">
            <div class="gas-alert-title">{{ session('error') }}</div>
        </div>
    @endif

    <div id="gasDraftRestoreBanner" class="gas-draft-restore-banner is-hidden" role="status">
        <div class="gas-draft-banner-content">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span id="gasDraftRestoreText">Draft pengisian Tagihan Gas dipulihkan otomatis.</span>
        </div>
        <div class="gas-draft-banner-actions">
            <button type="button" class="btn-gas-draft-discard" onclick="discardGasDraft()">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Buang Draft</span>
            </button>
            <button type="button" class="btn-gas-draft-dismiss" onclick="dismissGasDraftBanner()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    </div>

    <form action="{{ $isEdit ? route('keuangan.hutang.update', $hutang->hutang_id) : route('keuangan.hutang.store_gas') }}" method="POST" id="formTagihanGas" enctype="multipart/form-data" autocomplete="off" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- 2. CARD 1: INFORMASI DOKUMEN (GRID 4 KOLOM x 2 BARIS) --}}
        <div class="ws-card">
            <div class="ws-doc-grid-4">
                {{-- BARIS 1 --}}
                <div class="gas-field-group">
                    <div class="gas-label-row">
                        <label for="supplier_input" class="po-field-label">
                            Vendor Gas <span class="ws-req">*</span>
                        </label>
                        <button type="button"
                                class="btn-gas-daftar-vendor"
                                onclick="openSupplierGasModal()"
                                title="Buka Daftar Vendor Gas">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Daftar ({{ count($suppliers) }})</span>
                        </button>
                    </div>
                    <div class="smart-autocomplete-wrapper" id="smartSupplierContainer">
                        <div class="input-with-icon">
                            <span class="input-icon" aria-hidden="true">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input type="text"
                                   id="supplier_input"
                                   class="po-field-input with-icon-input with-chevron-input"
                                   value="{{ $initialSupplierLabel }}"
                                   placeholder="Cari nama vendor gas..."
                                   autocomplete="off"
                                   role="combobox"
                                   aria-autocomplete="list"
                                   aria-expanded="false"
                                   aria-controls="supplierDropdown">
                            <button type="button"
                                    id="btnClearSupplier"
                                    class="btn-clear-input btn-clear-with-chevron{{ $initialSupplier ? '' : ' is-hidden' }}"
                                    title="Reset vendor gas"
                                    aria-label="Reset vendor gas">
                                &times;
                            </button>
                            <span class="input-chevron-icon" aria-hidden="true">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                        </div>

                        <input type="hidden" name="supplier_id" id="supplier_id" value="{{ $initialSupplierId }}" required>

                        <div class="autocomplete-dropdown is-hidden" id="supplierDropdown" role="listbox">
                            <div class="autocomplete-section-title">Daftar Vendor Gas:</div>
                            <div class="autocomplete-list" id="supplierSuggestionsList"></div>
                        </div>
                    </div>
                </div>

                <div class="gas-field-group">
                    <label for="inputLokasiPabrik" class="po-field-label">
                        Pabrik <span class="ws-req">*</span>
                    </label>
                    <select name="lokasi_pabrik" id="inputLokasiPabrik" class="po-field-input" required>
                        <option value="MFI" {{ $selectedPabrik === 'MFI' ? 'selected' : '' }}>Pabrik MFI (Barat)</option>
                        <option value="BMB" {{ $selectedPabrik === 'BMB' ? 'selected' : '' }}>Pabrik BMB (Timur)</option>
                    </select>
                </div>

                <div class="gas-field-group">
                    <label for="inputPeriodeBulan" class="po-field-label">
                        Bulan Pemakaian <span class="ws-req">*</span>
                    </label>
                    <input type="month"
                           name="periode_bulan"
                           id="inputPeriodeBulan"
                           value="{{ old('periode_bulan', $periode) }}"
                           class="po-field-input tabular-nums"
                           required>
                </div>

                <div class="gas-field-group">
                    <label for="inputTglTagihan" class="po-field-label">
                        Tanggal Tagihan <span class="ws-req">*</span>
                    </label>
                    <input type="date"
                           name="tgl_tagihan"
                           id="inputTglTagihan"
                           value="{{ $initTglTagihan }}"
                           class="po-field-input tabular-nums"
                           required>
                </div>

                {{-- BARIS 2 --}}
                <div class="gas-field-group">
                    <label for="inputNoFaktur" class="po-field-label">
                        No. Faktur Supplier
                    </label>
                    <input type="text"
                           name="no_faktur_supplier"
                           id="inputNoFaktur"
                           value="{{ old('no_faktur_supplier', $isEdit ? $hutang->no_faktur_supplier : '') }}"
                           placeholder="INV/PGN/2026/XI/0091"
                           class="po-field-input ws-mono tabular-nums"
                           autocomplete="off">
                </div>

                <div class="gas-field-group">
                    <label for="inputNoSuratJalan" class="po-field-label">
                        No. Surat Jalan
                    </label>
                    <input type="text"
                           name="no_surat_jalan_supplier"
                           id="inputNoSuratJalan"
                           value="{{ old('no_surat_jalan_supplier', $isEdit ? $hutang->no_surat_jalan_supplier : '') }}"
                           placeholder="CNG-MFI-160"
                           class="po-field-input ws-mono tabular-nums"
                           autocomplete="off">
                </div>

                <div class="gas-field-group">
                    <label for="inputNoFakturPajak" class="po-field-label">
                        No. Faktur Pajak (Coretax)
                    </label>
                    <input type="text"
                           name="no_faktur_pajak"
                           id="inputNoFakturPajak"
                           value="{{ old('no_faktur_pajak', $isEdit ? $hutang->no_faktur_pajak : '') }}"
                           placeholder="08002600069060416"
                           class="po-field-input ws-mono tabular-nums"
                           autocomplete="off">
                </div>

                <div class="gas-field-group">
                    <label for="inputTglJatuhTempo" class="po-field-label">
                        TOP (Hari) &amp; Jatuh Tempo <span class="ws-req">*</span>
                    </label>
                    <div class="gas-top-due-split">
                        <div class="gas-input-suffix-wrap gas-top-compact">
                            <input type="number"
                                   id="inputTopHari"
                                   name="top_hari"
                                   min="0"
                                   max="180"
                                   value="{{ $initialTopHari }}"
                                   class="po-field-input gas-input-with-suffix-sm tabular-nums"
                                   placeholder="14"
                                   title="Tempo (Hari)">
                            <span class="gas-input-suffix">hr</span>
                        </div>
                        <input type="date"
                               name="tgl_jatuh_tempo"
                               id="inputTglJatuhTempo"
                               value="{{ $initTglTempo }}"
                               class="po-field-input tabular-nums"
                               required>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. CARD 2: PARAMETER PEMAKAIAN & TARIF GAS VENDOR --}}
        <div class="ws-card">
            <div class="ws-card-header">
                <div>
                    <h2 class="ws-card-title">Parameter Pemakaian &amp; Tarif Gas Vendor</h2>
                    <p class="ws-card-subtitle">Input volume, tarif USD, dan kurs JISDOR untuk kalkulasi tagihan bruto serta perbandingan akrual pabrik.</p>
                </div>
            </div>

            {{-- Baris 1: Grid 5 Kolom --}}
            <div class="gas-param-grid-5">
                <div class="gas-field-group">
                    <label for="inputNm3Vendor" class="po-field-label">
                        Meteran Vendor (Nm³)
                    </label>
                    <div class="gas-input-suffix-wrap">
                        <input type="number"
                               step="0.001"
                               min="0"
                               name="cng_nm3_vendor"
                               id="inputNm3Vendor"
                               value="{{ old('cng_nm3_vendor', round($gasSummary['total_cng_nm3'] ?? 0, 3)) }}"
                               class="po-field-input gas-input-with-suffix gas-input-num tabular-nums"
                               placeholder="0.000">
                        <span class="gas-input-suffix">Nm³</span>
                    </div>
                </div>

                <div class="gas-field-group">
                    <label for="inputMmbtuVendor" class="po-field-label">
                        Pemakaian Vendor (MMBTU) <span class="ws-req">*</span>
                    </label>
                    <div class="gas-input-suffix-wrap">
                        <input type="number"
                               step="0.0001"
                               min="0"
                               name="cng_mmbtu_vendor"
                               id="inputMmbtuVendor"
                               value="{{ old('cng_mmbtu_vendor', $isEdit && $mainGasDtl ? (float) $mainGasDtl->qty : $gasSummary['total_cng_mmbtu']) }}"
                               class="po-field-input gas-input-with-suffix-wide gas-input-num tabular-nums"
                               placeholder="0.0000"
                               required>
                        <span class="gas-input-suffix">MMBTU</span>
                    </div>
                </div>

                <div class="gas-field-group">
                    <label for="inputTarifUsd" class="po-field-label">
                        Tarif (USD/MMBTU)
                    </label>
                    <div class="gas-input-prefix-wrap">
                        <span class="gas-input-prefix">$</span>
                        <input type="number"
                               step="0.01"
                               min="0"
                               name="tarif_usd"
                               id="inputTarifUsd"
                               value="{{ $initialTarifUsd }}"
                               class="po-field-input gas-input-with-prefix gas-input-num tabular-nums"
                               placeholder="0.00">
                    </div>
                </div>

                <div class="gas-field-group">
                    <div class="gas-rate-label-row">
                        <label for="inputKursJisdor" class="po-field-label">
                            Kurs JISDOR (Rp)
                        </label>
                        <div class="gas-rate-actions">
                            <button type="button"
                                    id="btnSyncJisdor"
                                    class="btn-gas-mini"
                                    onclick="syncJisdorRate()">
                                Sync
                            </button>
                            <a href="https://www.bi.go.id/id/statistik/informasi-kurs/jisdor/default.aspx"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn-gas-mini">
                                Web BI
                            </a>
                        </div>
                    </div>
                    <div class="gas-input-prefix-wrap">
                        <span class="gas-input-prefix">Rp</span>
                        <input type="number"
                               step="1"
                               min="0"
                               name="kurs_jisdor"
                               id="inputKursJisdor"
                               value="{{ $initialKursJisdor }}"
                               class="po-field-input gas-input-with-prefix gas-input-num tabular-nums"
                               placeholder="0">
                    </div>
                    <div id="jisdorStatusHint" class="gas-rate-status-hint tabular-nums"></div>
                </div>

                <div class="gas-field-group">
                    <label for="inputTarifEfektifDisplay" class="po-field-label">
                        Tarif Efektif (Rp/MMBTU)
                    </label>
                    <div class="gas-input-prefix-wrap">
                        <span class="gas-input-prefix">Rp</span>
                        <input type="text"
                               id="inputTarifEfektifDisplay"
                               value="{{ number_format($initialTarifEfektif, 0, ',', '.') }}"
                               class="po-field-input gas-input-with-prefix gas-input-num tabular-nums"
                               placeholder="0">
                        <input type="hidden"
                               id="inputTarifEfektif"
                               value="{{ $initialTarifEfektif }}">
                    </div>
                </div>
            </div>

            {{-- Baris 2: Nilai Tagihan Bruto (Kiri) + Strip Acuan Pemakaian Pabrik (Kanan) --}}
            <div class="gas-param-row-2">
                <div class="gas-field-group">
                    <div class="gas-label-row">
                        <label for="inputDppDisplay" class="po-field-label">
                            Nilai Tagihan Bruto / DPP Awal (Rp) <span class="ws-req">*</span>
                        </label>
                        <button type="button"
                                class="btn-gas-copy-estimate"
                                id="btnSalinPabrik"
                                onclick="useFactoryEstimate()">
                            Samakan Estimasi Pabrik
                        </button>
                    </div>
                    <div class="gas-input-money-wrap">
                        <span class="gas-money-prefix">Rp</span>
                        <input type="text"
                               id="inputDppDisplay"
                               class="po-field-input gas-input-money gas-input-num tabular-nums"
                               placeholder="0"
                               required>
                        <input type="hidden"
                               name="dpp_vendor"
                               id="inputDppVendor"
                               value="{{ $initDppVendor }}">
                    </div>
                </div>

                <div class="gas-factory-strip">
                    <div class="gas-factory-strip-head">
                        <span class="gas-factory-strip-title">Acuan Pemakaian Pabrik ({{ $selectedPabrik }})</span>
                        <button type="button"
                                class="btn-gas-rincian"
                                onclick="openModalRincianHarian()">
                            Lihat Rincian Harian ({{ $dailyCount }})
                        </button>
                    </div>
                    <div class="gas-factory-metrics">
                        <div class="gas-factory-metric-item">
                            <span class="gas-factory-metric-label">Total MMBTU</span>
                            <strong class="gas-factory-metric-val tabular-nums">{{ number_format($gasSummary['total_cng_mmbtu'], 4) }} MMBTU</strong>
                        </div>
                        <div class="gas-factory-metric-item">
                            <span class="gas-factory-metric-label">Estimasi Nm³</span>
                            <strong class="gas-factory-metric-val tabular-nums">{{ number_format($gasSummary['total_cng_nm3'], 2) }} Nm³</strong>
                        </div>
                        <div class="gas-factory-metric-item">
                            <span class="gas-factory-metric-label">Estimasi Akrual Pabrik</span>
                            <strong class="gas-factory-metric-val tabular-nums">Rp {{ number_format($gasSummary['estimasi_biaya'], 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. AREA BAWAH (1.15fr : 1fr) --}}
        <div class="po-bottom-grid">
            {{-- KOLOM KIRI --}}
            <div class="ws-left-stack">
                {{-- Card Status Rekonsiliasi Live --}}
                <div class="po-notes-card">
                    <div class="gas-recon-header">
                        <span class="gas-recon-title">Status Rekonsiliasi Live</span>
                        <span class="gas-recon-pill is-match" id="reconStatusBox">
                            <span id="totalStatusNote">Cocok</span>
                        </span>
                    </div>

                    <div class="gas-metric-list gas-recon-metrics">
                        <div class="gas-metric-row">
                            <span class="gas-metric-label">Selisih MMBTU (Vendor vs Pabrik)</span>
                            <span class="gas-metric-val tabular-nums" id="noteSelisihMmbtu">0,0000 MMBTU</span>
                        </div>
                        <div class="gas-metric-row">
                            <span class="gas-metric-label">Selisih DPP (Netto vs Akrual Pabrik)</span>
                            <span class="gas-metric-val tabular-nums" id="diffDppVal">Rp 0</span>
                        </div>
                    </div>
                </div>

                {{-- Card Catatan Tagihan --}}
                <div class="po-notes-card">
                    <label for="inputCatatan" class="po-field-label">Catatan Tagihan</label>
                    <textarea name="catatan"
                              id="inputCatatan"
                              rows="3"
                              class="ws-textarea"
                              placeholder="Catatan termin pembayaran, nomor referensi, atau keterangan meteran...">{{ old('catatan', $isEdit ? $hutang->catatan : "Tagihan Utilitas Gas Periode {$periode}") }}</textarea>
                </div>

                {{-- Lampiran Dokumen Pendukung --}}
                <div class="po-notes-card">
                    <div class="ws-lampiran-header">
                        <label for="lampiranGasInput" class="po-field-label ws-mb-0">
                            Lampiran Dokumen (Invoice / Faktur Pajak / SJ)
                        </label>
                        <span class="ws-field-hint">PDF / JPG / PNG, maks. 5 MB</span>
                    </div>
                    <input type="file"
                           name="lampiran"
                           id="lampiranGasInput"
                           accept=".pdf,.jpg,.jpeg,.png"
                           class="po-field-input ws-file-input">
                    @if (!empty($isEdit) && !empty($hutang?->lampiran_path))
                        <input type="hidden" name="remove_lampiran" id="inputRemoveLampiran" value="0">
                        <div class="ws-lampiran-existing" id="existingLampiranBox">
                            <span>File saat ini:</span>
                            <a href="{{ asset('storage/' . $hutang->lampiran_path) }}" target="_blank" rel="noopener" id="existingLampiranLink" class="ws-lampiran-link">
                                Lihat Lampiran Saat Ini
                            </a>
                            <span id="lampiranRemoveBadge" class="ws-lampiran-remove-badge is-hidden">Akan dihapus</span>
                            <button type="button" id="btnRemoveLampiran" class="ws-lampiran-remove-btn">
                                Hapus Lampiran
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            {{-- KOLOM KANAN: RINGKASAN FINANSIAL --}}
            <div class="po-financial-card">
                <div class="ws-financial-title">Ringkasan Finansial Tagihan</div>

                <div class="po-financial-row">
                    <span class="ws-fin-label">Subtotal Bruto (DPP Awal)</span>
                    <span id="summaryDppBrutoVal" class="ws-fin-val tabular-nums">
                        Rp {{ number_format(round($gasSummary['estimasi_biaya']), 0, ',', '.') }}
                    </span>
                </div>

                <div class="po-financial-row">
                    <div class="ws-fin-inline-ctrl">
                        <span class="ws-fin-label">Diskon Global (%)</span>
                        <div class="ws-inline-pct">
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   name="diskon_persen"
                                   id="inputDiskonPersen"
                                   value="{{ old('diskon_persen', $isEdit && $mainGasDtl ? (float) $mainGasDtl->diskon_persen : 0) }}"
                                   class="po-field-input ws-input-compact ws-num-input tabular-nums"
                                   placeholder="0">
                            <span class="ws-pct-sym">%</span>
                        </div>
                        <input type="hidden"
                               name="total_diskon"
                               id="inputTotalDiskon"
                               value="{{ old('total_diskon', $isEdit ? (float) $hutang->total_diskon : 0) }}">
                    </div>
                    <span id="diskonNominalHint" class="ws-fin-val tabular-nums">- Rp 0</span>
                </div>

                <div class="po-financial-row">
                    <div class="ws-fin-inline-ctrl">
                        <span class="ws-fin-label">Potongan Harga (Rp)</span>
                        <div class="gas-inline-money">
                            <input type="text"
                                   id="inputPotonganDisplay"
                                   value="{{ (float) old('total_potongan_item', $isEdit ? $hutang->total_potongan_item : 0) > 0 ? number_format((float) old('total_potongan_item', $isEdit ? $hutang->total_potongan_item : 0), 0, ',', '.') : '0' }}"
                                   class="po-field-input ws-input-compact ws-input-potongan ws-num-input tabular-nums"
                                   placeholder="0">
                            <input type="hidden"
                                   name="total_potongan_item"
                                   id="inputTotalPotonganItem"
                                   value="{{ old('total_potongan_item', $isEdit ? (float) $hutang->total_potongan_item : 0) }}">
                        </div>
                    </div>
                    <span id="summaryPotonganVal" class="ws-fin-val tabular-nums">- Rp 0</span>
                </div>

                <div class="po-financial-row ws-fin-subtotal-row">
                    <span class="ws-fin-label-strong">DPP (Netto)</span>
                    <span id="dppNetoDisplay" class="ws-fin-val-strong tabular-nums">
                        Rp {{ number_format(round($gasSummary['estimasi_biaya']), 0, ',', '.') }}
                    </span>
                </div>

                {{-- Pajak PPN (+) dari Master Pajak --}}
                <div class="po-financial-row">
                    <div class="ws-fin-inline-ctrl">
                        <span class="ws-fin-label">Pajak (PPN)</span>
                        <select name="ppn_pajak_id"
                                id="selectPpnPajak"
                                class="po-field-select ws-select-pajak">
                            @foreach ($ppnOptions as $pjk)
                                <option value="{{ $pjk->pajak_id }}"
                                        data-code="{{ $pjk->pajak_cd }}"
                                        data-tarif="{{ (float) $pjk->tarif_persen }}"
                                        data-sifat="{{ $pjk->sifat_pajak }}"
                                        {{ $selectedPpnPajakId === (string) $pjk->pajak_id ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} ({{ (float) $pjk->tarif_persen }}%)
                                </option>
                            @endforeach
                            <option value="NON_PPN"
                                    data-code="NON_PPN"
                                    data-tarif="0"
                                    data-sifat="TAMBAH"
                                    {{ $selectedPpnPajakId === 'NON_PPN' ? 'selected' : '' }}>
                                Non-PPN (0%)
                            </option>
                        </select>
                        <input type="hidden" name="ppn_persen" id="inputPpnPersen" value="{{ old('ppn_persen', 11) }}">
                        <input type="hidden" name="ppn_mode" id="inputPpnMode" value="{{ old('ppn_mode', '11') }}">
                        <input type="hidden" name="total_ppn" id="inputTotalPpn" value="{{ old('total_ppn', $isEdit ? (float) $hutang->total_ppn : 0) }}">
                    </div>
                    <span id="summaryTotalPpn" class="ws-fin-val tabular-nums">{{ (float) old('total_ppn', 0) > 0 ? '+ Rp ' . number_format((float) old('total_ppn', 0), 0, ',', '.') : '+ Rp 0' }}</span>
                </div>

                {{-- Pajak PPh (-) dari Master Pajak --}}
                <div class="po-financial-row">
                    <div class="ws-fin-inline-ctrl">
                        <span class="ws-fin-label">Pajak (PPh)</span>
                        <select name="pph_pajak_id"
                                id="selectPphPajak"
                                class="po-field-select ws-select-pajak">
                            <option value="NON_PPH"
                                    data-code="NON_PPH"
                                    data-tarif="0"
                                    data-sifat="POTONG"
                                    {{ $selectedPphPajakId === 'NON_PPH' ? 'selected' : '' }}>
                                Tanpa PPh (0%)
                            </option>
                            @foreach ($pphOptions as $pjk)
                                <option value="{{ $pjk->pajak_id }}"
                                        data-code="{{ $pjk->pajak_cd }}"
                                        data-tarif="{{ (float) $pjk->tarif_persen }}"
                                        data-sifat="{{ $pjk->sifat_pajak }}"
                                        {{ $selectedPphPajakId === (string) $pjk->pajak_id ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} ({{ (float) $pjk->tarif_persen }}%)
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="pph_persen" id="inputPphPersen" value="{{ old('pph_persen', $isEdit ? (float) $hutang->pph_persen : 0) }}">
                        <input type="hidden" name="pph_jenis" id="inputPphJenis" value="{{ old('pph_jenis', $isEdit ? ($hutang->pph_jenis ?: 'NON_PPH') : 'NON_PPH') }}">
                        <input type="hidden" name="total_pph" id="inputTotalPph" value="{{ old('total_pph', $isEdit ? (float) $hutang->total_pph : 0) }}">
                    </div>
                    <span id="summaryTotalPph" class="ws-fin-val tabular-nums">{{ (float) old('total_pph', 0) > 0 ? '- Rp ' . number_format((float) old('total_pph', 0), 0, ',', '.') : '- Rp 0' }}</span>
                </div>

                {{-- Grand Total Box --}}
                <div class="po-grand-total-box">
                    <div>
                        <span class="ws-grand-label">TOTAL TAGIHAN RESMI (FAKTUR)</span>
                        <span class="ws-grand-sub">Termasuk Pajak &amp; Diskon</span>
                    </div>
                    <div class="po-grand-total-val tabular-nums" id="totalTagihanDisplay">
                        Rp {{ number_format((float) $initTotalTagihan, 0, ',', '.') }}
                    </div>
                    <input type="hidden"
                           name="total_tagihan"
                           id="inputTotalTagihan"
                           value="{{ $initTotalTagihan }}">
                </div>

                {{-- Action Bar --}}
                <div class="po-action-bar">
                    <a href="{{ $isEdit ? route('keuangan.hutang.show', $hutang->hutang_id) : route('keuangan.hutang.index') }}" class="ws-btn-cancel">
                        Batal
                    </a>
                    <button type="button" class="ws-btn-submit" onclick="openModalConfirmGas()">
                        {{ $isEdit ? 'Simpan Perubahan Draft' : 'Simpan Tagihan Gas' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- MODALS PARTIALS --}}
@include('keuangan.hutang.partials.modal-supplier-gas')
@include('keuangan.hutang.partials.modal-rincian-harian-gas')
@include('keuangan.hutang.partials.modal-confirm-gas')
@endsection

@push('scripts')
    <script>
        window.gasConfig = {
            totalMmbtuPabrik: {{ (float) ($gasSummary['total_cng_mmbtu'] ?? 0) }},
            totalNm3Pabrik: {{ (float) ($gasSummary['total_cng_nm3'] ?? 0) }},
            totalEstimasiAkrual: {{ (float) ($gasSummary['estimasi_biaya'] ?? 0) }},
            avgKursJisdor: {{ (float) ($gasSummary['avg_kurs_jisdor'] ?? 0) }},
            avgTarifUsd: {{ (float) ($gasSummary['avg_tarif_usd'] ?? 0) }},
            todayTarifUsd: {{ (float) ($gasSummary['today_tarif_usd'] ?? 14.5) }},
            todayKursJisdor: {{ (float) ($gasSummary['today_kurs_jisdor'] ?? 0) }},
            todayTarifMmbtu: {{ (float) ($gasSummary['today_tarif_mmbtu'] ?? $gasSummary['tarif_mmbtu'] ?? 0) }},
            jisdorUrl: '{{ route('produksi.kurs-jisdor') }}',
            createGasUrl: '{{ route('keuangan.hutang.create_gas') }}',
            periodeBulan: '{{ $periode }}',
            lokasiPabrik: '{{ $selectedPabrik }}',
            isEditMode: {{ $isEdit ? 'true' : 'false' }},
            hasOldServerInput: {{ ($isEdit || $errors->any() || old('supplier_id') || old('no_faktur_supplier') || old('dpp_vendor')) ? 'true' : 'false' }},
            baseUrl: '{{ url('') }}',
            suppliers: @json($suppliersList)
        };
    </script>
    <script src="{{ asset('js/keuangan/hutang/tagihan-gas.js') }}?v={{ file_exists(public_path('js/keuangan/hutang/tagihan-gas.js')) ? filemtime(public_path('js/keuangan/hutang/tagihan-gas.js')) : time() }}"></script>
@endpush
