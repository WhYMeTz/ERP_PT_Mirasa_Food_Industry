@extends('layouts.app')

@php
    $isEdit = $isEdit ?? false;
@endphp

@section('title', $isEdit ? "Edit Retur Pembelian #{$retur->retur_no} - ERP PT Mirasa" : 'Input Retur Pembelian - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/retur/retur-create.css') }}?v={{ file_exists(public_path('css/gudang/retur/retur-create.css')) ? filemtime(public_path('css/gudang/retur/retur-create.css')) : time() }}">
@endpush

@php
    $categoryCounts = [
        'ALL' => $barangList->count(),
        'BAHAN_BAKU' => $barangList->where('kategori_kelompok', 'BAHAN_BAKU')->count(),
        'BAHAN_PENOLONG' => $barangList->where('kategori_kelompok', 'BAHAN_PENOLONG')->count(),
        'KEMASAN' => $barangList->where('kategori_kelompok', 'KEMASAN')->count(),
    ];

    $activeSupplierId = old('supplier_id', $isEdit ? $retur->supplier_id : $selectedPo?->supplier_id);
    $activeSupplier = $activeSupplierId ? $supplierList->firstWhere('supplier_id', $activeSupplierId) : null;
    $defaultSourceType = old('source_type', $isEdit ? ($retur->po_id ? 'PO' : 'NON_PO') : 'PO');
    $defaultTindakanCd = old('tindakan_cd', $isEdit ? $retur->tindakan_cd : 'REPLACE');
    $defaultReturTgl = old('retur_tgl', $isEdit && $retur->retur_tgl ? ($retur->retur_tgl instanceof \Carbon\CarbonInterface ? $retur->retur_tgl->format('Y-m-d') : date('Y-m-d', strtotime((string) $retur->retur_tgl))) : date('Y-m-d'));
@endphp

@section('content')
<div class="po-full-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('gudang.retur.index') }}">Gudang &amp; Logistik</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('gudang.retur.index') }}">Retur Pembelian</a>
        @if ($isEdit)
            <span class="breadcrumb-separator">/</span>
            <a href="{{ route('gudang.retur.show', $retur->retur_id) }}">{{ $retur->retur_no }}</a>
        @endif
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $isEdit ? 'Edit' : 'Baru' }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="po-header-bar">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ $isEdit ? route('gudang.retur.show', $retur->retur_id) : route('gudang.retur.index') }}"
                   class="po-back-link"
                   aria-label="{{ $isEdit ? 'Kembali ke detail retur pembelian' : 'Kembali ke daftar retur pembelian' }}">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>{{ $isEdit ? "Edit Retur Pembelian #{$retur->retur_no}" : 'Input Retur Pembelian' }}</h1>
                <span class="po-pill-badge">{{ $isEdit ? 'Mode Edit' : 'Retur Outbound' }}</span>
                <span class="po-pill-badge po-pill-code" title="Nomor Dokumen Retur">{{ $nextReturNo }}</span>
                <span id="returDraftBadge" class="retur-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                    <span class="retur-draft-dot" aria-hidden="true"></span>
                    <span>Draft Tersimpan</span>
                </span>
            </div>
        </div>

        <div class="po-header-actions">
            <div class="po-live-kpi-widget">
                <div>
                    <div class="po-live-kpi-title">ESTIMASI NILAI RETUR</div>
                    <div class="po-live-kpi-val" id="topLiveGrandTotal">Rp 0</div>
                </div>
                <div style="height: 28px; width: 1px; background: #e2e8f0;"></div>
                <div style="font-size: 0.775rem; line-height: 1.35; color: #475569;">
                    <div>Item: <strong id="topLiveItemCount" style="color: #0f172a; font-family: monospace;">0 Item</strong></div>
                    <div style="font-size: 0.7rem; color: #64748b; font-weight: 600;">Mode Outbound Retur</div>
                </div>
            </div>
        </div>
    </div>

    <div id="returDraftRestoreBanner" class="retur-draft-banner" style="display: none;" role="status">
        <div class="retur-draft-banner-info">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Draft pengisian retur sebelumnya dipulihkan secara otomatis.</span>
        </div>
        <button type="button" class="retur-draft-discard-btn" onclick="discardReturDraft()">
            Buang Draft
        </button>
    </div>

    @if ($errors->any())
        <div role="alert" class="po-alert-banner">
            <div class="po-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Mohon periksa kembali formulir berikut:</span>
            </div>
            <ul class="po-alert-list">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('gudang.retur.update', $retur->retur_id) : route('gudang.retur.store') }}" id="returForm" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="ppn_persen" id="ppnPersenInput" value="{{ old('ppn_persen', $isEdit ? ($retur->ppn_persen ?? 0) : 0) }}">
        <input type="hidden" name="pph_jenis" id="pphJenisInput" value="{{ old('pph_jenis', $isEdit ? ($retur->pph_jenis ?? '') : '') }}">
        <input type="hidden" name="pph_persen" id="pphPersenInput" value="{{ old('pph_persen', $isEdit ? ($retur->pph_persen ?? 0) : 0) }}">

        {{-- 3. TOOLBAR CARD: PARAMETER DOKUMEN RETUR --}}
        <div class="po-toolbar-card">
            <div class="po-mode-toolbar-wrap">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; font-weight: 700; color: #0f172a;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Parameter Dokumen Retur</span>
                </div>

                {{-- Radio Pills: Sumber Asal & Tindakan Retur --}}
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <div class="retur-pill-group" title="Sumber Dokumen Asal">
                        <label class="retur-pill-label {{ $defaultSourceType === 'PO' ? 'active' : '' }}" id="pillSourcePo">
                            <input type="radio" name="source_type" value="PO" {{ $defaultSourceType === 'PO' ? 'checked' : '' }} onchange="onSourceTypeChanged()">
                            <span>Dari PO Terkait</span>
                        </label>
                        <label class="retur-pill-label {{ $defaultSourceType === 'NON_PO' ? 'active' : '' }}" id="pillSourceNonPo">
                            <input type="radio" name="source_type" value="NON_PO" {{ $defaultSourceType === 'NON_PO' ? 'checked' : '' }} onchange="onSourceTypeChanged()">
                            <span>Non-PO (Bebas)</span>
                        </label>
                    </div>

                    <div class="retur-pill-group" title="Kesepakatan Penanganan Retur">
                        <label class="retur-pill-label {{ $defaultTindakanCd === 'REPLACE' ? 'active-success' : '' }}" id="pillTindakanReplace">
                            <input type="radio" name="tindakan_cd" value="REPLACE" {{ $defaultTindakanCd === 'REPLACE' ? 'checked' : '' }} onchange="onTindakanChanged()">
                            <span>Kirim Ulang (Replace)</span>
                        </label>
                        <label class="retur-pill-label {{ $defaultTindakanCd === 'CREDIT_NOTE' ? 'active-amber' : '' }}" id="pillTindakanCredit">
                            <input type="radio" name="tindakan_cd" value="CREDIT_NOTE" {{ $defaultTindakanCd === 'CREDIT_NOTE' ? 'checked' : '' }} onchange="onTindakanChanged()">
                            <span>Potong Tagihan (Credit Note)</span>
                        </label>
                        <label class="retur-pill-label {{ $defaultTindakanCd === 'REFUND_TUNAI' ? 'active-slate' : '' }}" id="pillTindakanRefund">
                            <input type="radio" name="tindakan_cd" value="REFUND_TUNAI" {{ $defaultTindakanCd === 'REFUND_TUNAI' ? 'checked' : '' }} onchange="onTindakanChanged()">
                            <span>Refund Tunai / Transfer</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- GRID 4 KOLOM --}}
            <div class="po-toolbar-grid">
                {{-- [C1] Mitra Supplier --}}
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                        <label id="lblSupplierHeader" for="supplier_search_input" class="po-field-label" style="margin-bottom: 0;">
                            Mitra Supplier <span style="color:#dc2626;">*</span>
                        </label>
                        <a href="javascript:void(0)" id="btnOpenSupplierModalLink" onclick="openSupplierModal()"
                            style="font-size: 0.7rem; color: #0284c7; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 0.2rem;"
                            title="Buka Daftar Master Supplier">
                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            Daftar ({{ $supplierList->count() }})
                        </a>
                    </div>

                    <div id="selected_supplier_card"
                        style="{{ $activeSupplierId ? 'display: flex;' : 'display: none;' }} background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 0.25rem 0.65rem; justify-content: space-between; align-items: center; gap: 0.4rem; height: 38px; box-sizing: border-box;">
                        <div style="display: flex; align-items: center; gap: 0.4rem; min-width: 0;">
                            <span style="background: #22c55e; color: #fff; width: 17px; height: 17px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <div style="min-width: 0; display: flex; align-items: center; gap: 0.3rem;">
                                <strong id="disp_sup_name"
                                    style="color: #14532d; font-size: 0.775rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $activeSupplier?->supplier_nm ?? '' }}</strong>
                                <span id="disp_sup_code" class="badge"
                                    style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 700; font-family: monospace;">{{ $activeSupplier?->supplier_cd ?? '' }}</span>
                                <span id="disp_sup_cat_badge" style="display: none;"></span>
                                <span id="disp_sup_contact" style="display: none;"></span>
                            </div>
                        </div>
                        <span id="supplierLockBadge" class="rt-lock-badge" style="display: none;">Terkunci dari PO</span>
                        <button type="button" id="btnChangeSupplier" onclick="clearSelectedSupplier()" class="btn btn-sm"
                            style="background: #ffffff; border: 1px solid #86efac; color: #15803d; font-size: 0.675rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 3px; cursor: pointer; white-space: nowrap; flex-shrink: 0;">
                            Ganti
                        </button>
                    </div>

                    <div id="supplier_search_wrapper" style="{{ $activeSupplierId ? 'display: none;' : 'display: block;' }} position: relative;">
                        <div style="position: relative; width: 100%;">
                            <input type="text" id="supplier_search_input" class="po-field-input"
                                placeholder="Cari nama / kode supplier mitra..." autocomplete="off"
                                style="padding-left: 1.85rem !important; padding-right: 1.65rem !important;">
                            <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; display: inline-flex;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <span style="position: absolute; right: 0.65rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; display: inline-flex;">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </span>
                        </div>

                        <div id="supplier_dropdown_list"
                            style="display: none; position: absolute; top: calc(100% + 3px); left: 0; right: 0; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 6px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15), 0 8px 10px -6px rgba(0,0,0,0.06); max-height: 280px; overflow-y: auto; z-index: 1050;">
                        </div>
                    </div>

                    <input type="hidden" name="supplier_id" id="supplier_id" value="{{ $activeSupplierId ?? '' }}">
                </div>

                {{-- [C2] Dokumen PO Terkait & Opsional GRN Sumber --}}
                <div id="poSelectGroup">
                    <label for="poSelect" class="po-field-label">
                        Dokumen Purchase Order (PO) <span style="color:#dc2626;">*</span>
                    </label>
                    <select name="po_id" id="poSelect" class="form-control po-field-select" onchange="onPoSelected()">
                        <option value="">-- Pilih Dokumen PO Asal --</option>
                        @foreach ($poList as $po)
                            @php $poBillingBadge = $po->billing_badge ?? 'Belum Faktur'; @endphp
                            <option value="{{ $po->po_id }}"
                                    data-supplier-id="{{ $po->supplier_id }}"
                                    data-gudang-id="{{ $po->gudang_id }}"
                                    data-billing-badge="{{ $poBillingBadge }}"
                                    {{ old('po_id', $selectedPo?->po_id) == $po->po_id ? 'selected' : '' }}>
                                {{ $po->po_no }} - {{ $po->supplier?->supplier_nm }} ({{ $po->po_tgl?->format('d/m/Y') }}) [{{ $poBillingBadge }}]
                            </option>
                        @endforeach
                    </select>

                    <div id="grnSelectGroup" style="display: none; margin-top: 0.5rem;">
                        <label for="terimaSelect" class="po-field-label">
                            No. GRN Sumber (Opsional)
                        </label>
                        <select name="terima_id" id="terimaSelect" class="form-control po-field-select">
                            <option value="">-- Semua GRN pada PO ini --</option>
                        </select>
                    </div>
                </div>

                {{-- [C2-ALT] Ref. GRN Non-PO (Opsional) saat mode Non-PO aktif --}}
                <div id="nonPoGrnSelectGroup" style="display: none;">
                    <label for="nonPoGrnSelect" class="po-field-label">
                        Ref. GRN Non-PO (Opsional)
                    </label>
                    <select id="nonPoGrnSelect" class="form-control po-field-select" onchange="onNonPoGrnSelected()" disabled>
                        <option value="">-- Pilih Manual / Tanpa GRN --</option>
                    </select>
                </div>

                {{-- [C3] Gudang / Cabang Asal Retur --}}
                <div>
                    <label for="gudang_id" class="po-field-label">
                        Gudang / Cabang Asal <span style="color:#dc2626;">*</span>
                    </label>
                    @if (!empty($userGudangId))
                        @php $lockedGdg = $gudangList->firstWhere('gudang_id', $userGudangId); @endphp
                        <input type="text" class="form-control po-field-input" value="{{ $lockedGdg?->gudang_nm }} ({{ $lockedGdg?->gudang_cd }})" disabled style="background: #f8fafc; font-weight: 600;">
                        <input type="hidden" name="gudang_id" id="gudang_id" value="{{ $userGudangId }}">
                    @else
                        <select name="gudang_id" id="gudang_id" class="form-control po-field-select" required onchange="onGudangChanged()">
                            @foreach ($gudangList as $gdg)
                                <option value="{{ $gdg->gudang_id }}" {{ old('gudang_id', $selectedPo?->gudang_id) == $gdg->gudang_id ? 'selected' : '' }}>
                                    {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" id="gudang_id_locked_hidden" value="" disabled>
                    @endif
                </div>

                {{-- [C4] Tanggal Retur & Surat Jalan Asal --}}
                <div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                        <div>
                            <label for="retur_tgl" class="po-field-label">
                                Tgl Retur <span style="color:#dc2626;">*</span>
                            </label>
                            <input type="date" id="retur_tgl" name="retur_tgl" value="{{ $defaultReturTgl }}" class="form-control po-field-input" required>
                        </div>
                        <div>
                            <label for="suratjalan_supplier_no" class="po-field-label">
                                Surat Jalan Asal
                            </label>
                            <input type="text" name="suratjalan_supplier_no" id="suratjalan_supplier_no" value="{{ old('suratjalan_supplier_no', $defaultSj ?? '') }}" placeholder="No SJ GRN" class="form-control po-field-input">
                        </div>
                    </div>
                </div>
            </div>

            <div id="returBillingStatusBox" class="retur-billing-status is-hidden" role="status" aria-live="polite">
                <svg class="retur-billing-status-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="retur-billing-status-text" id="returBillingStatusText"></span>
            </div>
        </div>

        {{-- 4. FULL-WIDTH WORKSTATION TABLE CARD --}}
        <div class="po-workstation-table-card">
            <div class="po-workstation-table-header">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <strong style="font-size: 0.875rem; color: #0f172a; white-space: nowrap;">Rincian Item Fisik yang Diretur</strong>
                    <span style="font-size: 0.725rem; color: #64748b;" id="badgeItemCount">(0 item)</span>

                    {{-- Category Segmented Filter --}}
                    <div id="returCategoryFilterGroup" class="category-segmented-control" role="group" aria-label="Filter Kategori Barang">
                        <button type="button" class="category-segment-btn active" data-category="ALL" onclick="filterBarangCategory('ALL', this)">
                            <span>Semua</span>
                            <span class="category-segment-count">{{ $categoryCounts['ALL'] }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-category="BAHAN_BAKU" onclick="filterBarangCategory('BAHAN_BAKU', this)">
                            <span>Bahan Baku</span>
                            <span class="category-segment-count">{{ $categoryCounts['BAHAN_BAKU'] }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-category="BAHAN_PENOLONG" onclick="filterBarangCategory('BAHAN_PENOLONG', this)">
                            <span>Bahan Penolong</span>
                            <span class="category-segment-count">{{ $categoryCounts['BAHAN_PENOLONG'] }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-category="KEMASAN" onclick="filterBarangCategory('KEMASAN', this)">
                            <span>Kemasan</span>
                            <span class="category-segment-count">{{ $categoryCounts['KEMASAN'] }}</span>
                        </button>
                    </div>

                    <div id="nonPoSupplierTools" class="non-po-supplier-tools" style="display: none;">
                        <label class="supplier-stock-filter-toggle" for="toggleSupplierStockOnly">
                            <input type="checkbox" id="toggleSupplierStockOnly" checked onchange="onToggleSupplierStockOnly()">
                            <span>Hanya stok Non-PO milik supplier</span>
                        </label>
                        <button type="button" id="btnOpenSupplierStockModal" class="btn-supplier-stock-load" onclick="openSupplierStockModal()" style="display: none;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/>
                            </svg>
                            <span>Muat Stok Non-PO Supplier</span>
                        </button>
                    </div>
                </div>

                <div style="display: flex; gap: 0.4rem; align-items: center;">
                    <button type="button" id="btnAddRowHeader" class="btn btn-secondary btn-sm" onclick="addRow()" style="background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a; font-weight: 600; font-size: 0.75rem; border-radius: 6px; padding: 0.3rem 0.7rem;">
                        + Baris Kosong
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm btn-reset-table" onclick="resetReturPage()" style="background: #ffffff; border: 1px solid #cbd5e1; color: #64748b; font-weight: 600; font-size: 0.75rem; border-radius: 6px; padding: 0.3rem 0.7rem;" title="Reset seluruh formulir dan tabel item">
                        Reset
                    </button>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="po-workstation-table" id="itemTable">
                    <thead>
                        <tr>
                            <th style="width: 35px; text-align: center;">No</th>
                            <th style="min-width: 260px;">Barang / Komoditas <span style="color:#dc2626;">*</span></th>
                            <th style="min-width: 200px;">Nomor Batch &amp; Sisa Fisik <span style="color:#dc2626;">*</span></th>
                            <th style="width: 115px; text-align: right;">Qty Retur <span style="color:#dc2626;">*</span></th>
                            <th style="width: 75px; text-align: center;">Satuan</th>
                            <th style="width: 125px; text-align: right;">Harga (Rp)</th>
                            <th style="width: 135px; text-align: right;">Subtotal (Rp)</th>
                            <th style="width: 45px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="itemTableBody">
                        {{-- Baris item dirender secara dinamis oleh JS --}}
                    </tbody>
                    <tfoot>
                        <tr style="background: #f8fafc; font-weight: 700; border-top: 1.5px solid #cbd5e1;">
                            <td colspan="3" style="padding: 0.65rem 0.85rem; font-size: 0.8rem; color: #475569;">
                                Total Baris: <span id="totalItemCount" style="color: #0f172a; font-family: monospace;">0</span> Item
                            </td>
                            <td colspan="3" style="text-align: right; padding: 0.65rem 0.85rem; font-size: 0.8rem; color: #64748b;">
                                Subtotal DPP:
                            </td>
                            <td style="text-align: right; padding: 0.65rem 0.85rem; font-size: 0.95rem; color: #0f172a; font-family: monospace;">
                                <span id="totalNominalText">Rp 0</span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div id="addRowWideWrapper" style="padding: 0.65rem 1.15rem; background: #ffffff; border-top: 1px solid #f1f5f9;">
                <button type="button" id="btnAddRowWide" class="btn-add-row-wide" onclick="addRow()">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Baris Baru</span>
                </button>
            </div>
        </div>

        {{-- 5. BOTTOM SECTION: CATATAN KIRI & FINANCIAL STACK KANAN --}}
        <div class="po-bottom-grid">
            <div class="po-notes-card">
                <label for="alasan_txt" class="po-field-label">
                    Alasan Retur / Penolakan <span style="color:#dc2626;">*</span>
                </label>
                <div id="returReasonChips" class="rt-reason-chips" aria-label="Saran cepat alasan retur"></div>
                <textarea name="alasan_txt" id="alasan_txt" rows="4" class="form-control" required
                    placeholder="Tuliskan alasan retur / penolakan barang atau instruksi penanganan..."
                    style="border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.8125rem; padding: 0.6rem 0.75rem; width: 100%; box-sizing: border-box;">{{ old('alasan_txt', $isEdit ? ($retur->alasan_txt ?? '') : '') }}</textarea>

                <div class="retur-lampiran-box">
                    <div class="retur-lampiran-header">
                        <label for="lampiranInput" class="po-field-label retur-lampiran-label">
                            Bukti Foto / Scan SJ Retur (Opsional)
                        </label>
                        <span class="retur-lampiran-hint">JPG, JPEG, PNG, WEBP, atau PDF (Maks. 5 MB)</span>
                    </div>
                    @if ($isEdit && !empty($retur->lampiran_path))
                        <div class="retur-lampiran-existing" style="font-size: 0.75rem; color: #475569; margin-bottom: 0.35rem;">
                            Lampiran saat ini: <strong>{{ basename($retur->lampiran_path) }}</strong> (biarkan kosong jika tidak ingin mengganti)
                        </div>
                    @endif
                    <input type="file"
                        name="lampiran"
                        id="lampiranInput"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                        class="form-control retur-lampiran-input">
                    <div id="lampiranPreviewInfo" class="retur-lampiran-preview" style="display: none;">
                        <span id="lampiranFileName"></span>
                        <button type="button" id="btnClearLampiranInput" class="retur-lampiran-clear">Hapus pilihan</button>
                    </div>
                </div>
            </div>

            <div class="po-financial-card">
                <div style="font-size: 0.775rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; color: #475569; margin-bottom: 0.65rem;">
                    Ringkasan Finansial Dokumen
                </div>

                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">Total Item Diretur:</span>
                    <strong id="summaryTotalItem" style="font-family: monospace; font-size: 0.95rem; color: #0f172a;">0 Item</strong>
                </div>

                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">Total Fisik Dikembalikan:</span>
                    <strong id="summaryTotalQty" style="font-family: monospace; font-size: 0.95rem; color: #0f172a;">0,00</strong>
                </div>

                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">DPP Retur:</span>
                    <strong id="summaryDpp" style="font-family: monospace; font-size: 0.95rem; color: #0f172a;">Rp 0</strong>
                </div>

                <div class="po-financial-row" id="summaryPpnRow" style="display: none;">
                    <span style="color: #64748b; font-weight: 600;">PPN (+) (<span id="summaryPpnLabel">0</span>%):</span>
                    <strong id="summaryPpn" style="font-family: monospace; font-size: 0.95rem; color: #0f172a;">Rp 0</strong>
                </div>

                <div class="po-financial-row" id="summaryPphRow" style="display: none;">
                    <span id="summaryPphLabel" style="color: #64748b; font-weight: 600;">PPh (-):</span>
                    <strong id="summaryPph" style="font-family: monospace; font-size: 0.95rem; color: #dc2626;">- Rp 0</strong>
                </div>

                <div class="po-grand-total-box">
                    <div>
                        <span style="font-size: 0.725rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; display: block;">
                            TOTAL NILAI RETUR:
                        </span>
                        <span style="font-size: 0.7rem; color: #64748b;">Potong saldo batch otomatis</span>
                    </div>
                    <div class="po-grand-total-val" id="summaryGrandTotal">Rp 0</div>
                </div>

                <div class="po-action-bar">
                    <a href="{{ $isEdit ? route('gudang.retur.show', $retur->retur_id) : route('gudang.retur.index') }}" class="btn-dock-cancel">
                        Batal
                    </a>
                    <button type="submit" id="btnSubmitRetur" class="btn-dock-submit">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>{{ $isEdit ? 'Simpan Perubahan Retur' : 'Terbitkan Dokumen Retur' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    @include('gudang.retur.partials.modal-supplier-retur')
    @include('gudang.retur.partials.modal-confirm-retur')
    @include('gudang.retur.partials.modal-supplier-stock-retur')
</div>

@push('scripts')
    <script>
        window.returConfig = {
            isEdit: {{ $isEdit ? 'true' : 'false' }},
            editReturId: {{ $isEdit ? (int) $retur->retur_id : 'null' }},
            editData: @json($editReturData ?? null),
            masterBarang: @json($barangList),
            suppliers: @json($suppliersJson),
            activeSupplierId: @json($activeSupplierId ? (int) $activeSupplierId : null),
            hasOldServerInput: {{ count(old()) > 0 ? 'true' : 'false' }},
            todayDate: "{{ date('Y-m-d') }}",
            batchesUrl: "{{ route('gudang.retur.batches') }}",
            supplierSummaryUrl: "{{ route('gudang.retur.supplier-summary') }}",
            nonPoGrnsUrl: "{{ route('gudang.retur.non-po-grns') }}",
            grnDataUrl: "{{ url('/gudang/retur/grn-data') }}",
            poDataUrl: "{{ url('/gudang/retur/po-data') }}"
        };
    </script>
    <script src="{{ asset('js/gudang/retur/retur-create.js') }}?v={{ file_exists(public_path('js/gudang/retur/retur-create.js')) ? filemtime(public_path('js/gudang/retur/retur-create.js')) : time() }}"></script>
@endpush
@endsection
