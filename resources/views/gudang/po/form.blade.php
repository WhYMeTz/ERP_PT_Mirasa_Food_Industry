@extends('layouts.app')

@section('title', $isEdit ? ('Edit Purchase Order ' . $po->po_no . ' - ERP PT Mirasa') : 'Buat Purchase Order Baru - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-form.css') }}?v={{ filemtime(public_path('css/gudang/po/po-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-workstation.css') }}?v={{ filemtime(public_path('css/gudang/po/po-workstation.css')) }}">
@endpush

@php
    $sourcePo = $isEdit ? $po : (!empty($duplicatePo) ? $duplicatePo : null);
    $firstDetail = $sourcePo ? $sourcePo->details->first() : null;
    $firstDetailPajak = $firstDetail?->pajak;
    $isLegacyPphInDetail = $firstDetailPajak && $firstDetailPajak->sifat_pajak === 'POTONG';
    $defaultPajakId = $isLegacyPphInDetail ? null : $firstDetail?->pajak_id;
    $defaultPphId = $sourcePo?->pph_id ?: ($isLegacyPphInDetail ? $firstDetailPajak->pajak_id : null);
    $currentDiskonPersen = old('diskon_persen', $sourcePo ? (float) ($firstDetail?->diskon_persen ?? 0) : 0);
    $currentPotonganNominal = old('potongan_nominal', $sourcePo ? (float) ($sourcePo->potongan_nominal ?? 0) : 0);
    $currentPajakId = old('pajak_id', $sourcePo ? $defaultPajakId : null);
    $currentPphId = old('pph_id', $sourcePo ? $defaultPphId : null);
    $ppnOptions = isset($ppnList) ? $ppnList : $pajakList->where('sifat_pajak', 'TAMBAH')->values();
    $pphOptions = isset($pphList) ? $pphList : $pajakList->where('sifat_pajak', 'POTONG')->values();
    $isHeaderInc = (bool) old('is_harga_termasuk_pajak', $sourcePo ? $sourcePo->is_harga_termasuk_pajak : false);
    $initialItemCount = ($sourcePo && $sourcePo->details->count() > 0) ? $sourcePo->details->count() : 1;

    $supplierOptionsHtml = '<option value="">-- Pilih Supplier Mitra --</option>';
    if (isset($jenisSupplierList) && $jenisSupplierList->count() > 0) {
        foreach ($jenisSupplierList as $js) {
            $subs = $supplierList->filter(fn($s) => $s->jenis_supplier_id == $js->jenis_supplier_id);
            if ($subs->count() > 0) {
                $supplierOptionsHtml .= '<optgroup label="' . htmlspecialchars($js->jenis_supplier_nm) . '">';
                foreach ($subs as $s) {
                    $supplierOptionsHtml .= '<option value="' . $s->supplier_id . '" data-category="' . ($js->jenis_supplier_cd ?? 'OTHER') . '">' . htmlspecialchars($s->supplier_nm . ' (' . $s->supplier_cd . ')') . '</option>';
                }
                $supplierOptionsHtml .= '</optgroup>';
            }
        }
    }
    $others = $supplierList->whereNull('jenis_supplier_id');
    if ($others->count() > 0) {
        $supplierOptionsHtml .= '<optgroup label="Lainnya">';
        foreach ($others as $s) {
            $supplierOptionsHtml .= '<option value="' . $s->supplier_id . '" data-category="OTHER">' . htmlspecialchars($s->supplier_nm . ' (' . $s->supplier_cd . ')') . '</option>';
        }
        $supplierOptionsHtml .= '</optgroup>';
    }

    $safetyStockJson = collect();
    if (!$isEdit && !empty($belowMinimumList)) {
        $safetyStockJson = $belowMinimumList->map(function ($bm) {
            $catCd = $bm->jenisBarang?->jenis_barang_cd ?? 'OTHER';
            $category = match (true) {
                in_array($catCd, ['RAW', 'BB']) => 'BB',
                in_array($catCd, ['SUPP', 'BUMBU', 'BP']) && !preg_match('/(PLASTIK|KARTON|ROLL|LAKBAN|SARUNG|RAFIA)/i', $bm->barang_nm) => 'BUMBU',
                in_array($catCd, ['PACK']) || (in_array($catCd, ['BP']) && preg_match('/(PLASTIK|KARTON|ROLL|LAKBAN|SARUNG|RAFIA)/i', $bm->barang_nm)) => 'PACK',
                default => 'OTHER',
            };
            return [
                'id' => (int) $bm->barang_id,
                'code' => $bm->barang_cd ?? '',
                'name' => $bm->barang_nm,
                'category' => $category,
                'categoryName' => $bm->jenisBarang?->jenis_barang_nm ?? 'Komoditas',
                'currentStock' => (float) ($bm->current_stock ?? 0),
                'minStock' => (float) ($bm->batas_minimum_qty ?? 0),
                'deficitQty' => (float) ($bm->selisih_kurang ?? max(0, (float) ($bm->batas_minimum_qty ?? 0) - (float) ($bm->current_stock ?? 0))),
                'defaultPrice' => (float) ($bm->harga_beli_standar ?? 0),
                'satuan' => $bm->satuanDasar?->satuan_nm ?? ($bm->satuanDasar?->satuan_cd ?? '-'),
                'satuanCd' => $bm->satuanDasar?->satuan_cd ?? '-',
            ];
        })->values();
    }

    $activeSupplierId = $sourcePo ? old('supplier_id', $sourcePo->supplier_id) : old('supplier_id');
@endphp

@section('content')
<div class="po-full-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('gudang.po.index') }}">Purchase Order</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $isEdit ? ('Edit: ' . $po->po_no) : 'Baru' }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="po-header-bar">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('gudang.po.index') }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar purchase order">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>{{ $isEdit ? 'Edit Purchase Order' : 'Input Purchase Order' }}</h1>
                @if(!$isEdit)
                    <span class="po-pill-badge">Pengadaan Pabrik</span>
                    <span class="po-pill-badge po-pill-code" title="Nomor PO Terjadwal">{{ $nextPoNo ?? 'PO-NEW' }}</span>
                @else
                    <span class="po-pill-badge po-pill-code">{{ $po->po_no }}</span>
                    @if ($po->status_cd == 'REVISION')
                        <span class="po-pill-badge" style="background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe;">
                            Perlu Revisi Atasan
                        </span>
                    @elseif ($po->status_cd == 'REJECTED')
                        <span class="po-pill-badge" style="background:#fee2e2; color:#b91c1c; border-color:#fecaca;">
                            Ditolak Atasan
                        </span>
                    @else
                        <span class="po-pill-badge">{{ $po->status_cd }}</span>
                    @endif
                @endif
                <span id="topLiveGrandTotal" style="display: none;">Rp 0</span>
                <span id="topLiveItemCount" style="display: none;">{{ $initialItemCount }} Item</span>
            </div>
        </div>

        <div class="po-header-actions">
            @if($isEdit)
                <a href="{{ route('gudang.po.show', $po->po_id) }}" class="btn-header-secondary">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <span>Lihat Dokumen</span>
                </a>
            @endif
            <a href="{{ route('gudang.po.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar PO</span>
            </a>
        </div>
    </div>

    {{-- BANNER ARAHAN REVISI / PENOLAKAN ATASAN (EDIT MODE) --}}
    @if($isEdit && $po->status_cd == 'REVISION')
        <div style="margin-bottom: 1rem; background: #eff6ff; border: 1.5px solid #bfdbfe; border-left: 5px solid #2563eb; border-radius: 8px; padding: 0.95rem 1.15rem; box-shadow: 0 1px 3px rgba(37,99,235,0.06);">
            <div style="display: flex; gap: 0.75rem; align-items: flex-start;">
                <div style="width: 32px; height: 32px; border-radius: 6px; background: #dbeafe; color: #1d4ed8; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
                <div style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #1e40af;">
                            Catatan &amp; Arahan Revisi dari Atasan ({{ $po->rejected_by ?? ($po->approver?->name ?? 'Atasan Peninjau') }})
                        </h4>
                        <span style="font-size: 0.75rem; color: #3b82f6; font-weight: 600;">
                            {{ $po->rejected_at ? \Carbon\Carbon::parse($po->rejected_at)->translatedFormat('d F Y H:i') : '' }}
                        </span>
                    </div>
                    <div style="margin-top: 0.45rem; background: #ffffff; border: 1.5px solid #bfdbfe; border-radius: 6px; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #1e3a8a; font-weight: 700; line-height: 1.45;">
                        &ldquo;{{ $po->reject_reason ?? 'Mohon periksa dan sesuaikan kembali kuantitas serta harga penawaran.' }}&rdquo;
                    </div>
                    <div style="margin-top: 0.4rem; font-size: 0.785rem; color: #2563eb;">
                        &bull; Silakan sesuaikan jumlah kuantitas, harga, atau rincian item di bawah ini. Setelah Anda klik tombol <strong>Simpan &amp; Ajukan Ulang</strong>, dokumen ini akan otomatis dikirimkan kembali ke antrean persetujuan atasan.
                    </div>
                </div>
            </div>
        </div>
    @elseif($isEdit && $po->status_cd == 'REJECTED')
        <div style="margin-bottom: 1rem; background: #fef2f2; border: 1.5px solid #fecaca; border-left: 5px solid #ef4444; border-radius: 8px; padding: 0.95rem 1.15rem;">
            <div style="display: flex; gap: 0.75rem; align-items: flex-start;">
                <div style="width: 32px; height: 32px; border-radius: 6px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin: 0; font-size: 0.95rem; font-weight: 800; color: #991b1b;">
                        Dokumen Ditolak oleh Atasan ({{ $po->rejected_by ?? 'Atasan' }})
                    </h4>
                    <div style="margin-top: 0.45rem; background: #ffffff; border: 1px solid #fecaca; border-radius: 6px; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #991b1b; font-weight: 700;">
                        &ldquo;{{ $po->reject_reason ?? 'Tidak ada catatan tambahan.' }}&rdquo;
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($isEdit && $hasAnyReceived)
        <div style="margin-bottom: 0.75rem; background: #fffbeb; border: 1.5px solid #fde68a; color: #92400e; border-radius: 6px; padding: 0.5rem 0.85rem; display: flex; gap: 0.5rem; align-items: center; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div style="font-size: 0.775rem; line-height: 1.35;">
                <strong>PO telah memiliki penerimaan gudang.</strong> Item yang sudah diterima terkunci nama komoditasnya dan kuantitasnya tidak boleh lebih kecil dari jumlah yang sudah diterima fisik.
            </div>
        </div>
    @endif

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

    <form action="{{ $isEdit ? route('gudang.po.update', $po->po_id) : route('gudang.po.store') }}" method="POST" id="formPo" novalidate>
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        @if(!$isEdit)
            {{-- Banner Pemulihan Draf Otomatis --}}
            <div id="poDraftRestoreBanner" class="po-draft-restore-banner" style="display: none;">
                <div class="po-draft-banner-content">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="poDraftRestoreText">Draf penginputan Purchase Order dipulihkan otomatis.</span>
                </div>
                <div class="po-draft-banner-actions">
                    <button type="button" class="btn-draft-discard" onclick="discardPoCreateDraft()" title="Hapus draf dan kosongkan formulir kembali">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Buang Draf</span>
                    </button>
                    <button type="button" class="btn-draft-dismiss" onclick="dismissPoDraftBanner()" title="Tutup pemberitahuan ini">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <div id="poValidationBanner" class="po-validation-banner" style="display: none;"></div>

        {{-- 3. TOOLBAR CARD: PARAMETER DOKUMEN PO --}}
        <div class="po-toolbar-card">
            <div class="po-mode-toolbar-wrap">
                @if(!$isEdit)
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 0.725rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">
                            Mode Alur PO:
                        </span>
                        <div class="po-mode-pills">
                            <button type="button" id="btnModeSingle" onclick="setPoMode('single')" class="po-mode-btn active">
                                Satu Supplier (Standar 1 PO)
                            </button>
                            <button type="button" id="btnModeMulti" onclick="setPoMode('multi')" class="po-mode-btn" style="display: none;">
                                Multi-Supplier (Auto-Split PO)
                            </button>
                        </div>
                    </div>
                @else
                    <div style="font-size: 0.775rem; font-weight: 700; color: #334155; display: flex; align-items: center; gap: 0.35rem;">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Informasi Header Dokumen Pengadaan</span>
                    </div>
                @endif

                <div style="display: flex; align-items: center; gap: 0.45rem; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 0.25rem 0.65rem;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; margin-bottom: 0; user-select: none;">
                        <input type="hidden" name="is_harga_termasuk_pajak" value="0">
                        <input type="checkbox" id="is_harga_termasuk_pajak" name="is_harga_termasuk_pajak" value="1" {{ $isHeaderInc ? 'checked' : '' }} onchange="onHeaderTaxInclusiveToggle(this)"
                            style="width: 15px; height: 15px; accent-color: #059669; cursor: pointer;">
                        <span id="lblHeaderTaxInclusive" style="color: #0f172a; font-size: 0.775rem; font-weight: 700;">Harga Termasuk Pajak</span>
                        <span class="badge" id="badgeTaxMode"
                            style="{{ $isHeaderInc ? 'background:#dcfce7; color:#15803d;' : 'background:#e2e8f0; color:#475569;' }} font-size: 0.65rem; font-weight: 700; margin-left: 0.2rem;">
                            {{ $isHeaderInc ? 'Gross' : 'Net' }}
                        </span>
                    </label>
                </div>
            </div>

            <div class="po-toolbar-grid">
                {{-- [R1-C1] Nomor PO --}}
                <div>
                    <label for="po_no" class="po-field-label">
                        {{ $isEdit ? 'Nomor PO Resmi' : 'Nomor PO' }} <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="text" id="po_no" name="po_no"
                        value="{{ old('po_no', $isEdit ? $po->po_no : ($nextPoNo ?? '')) }}"
                        class="po-field-input" style="font-family: monospace; font-weight: 700; text-align: left;" required>
                    <small id="po_no_help" class="po-no-help-text" style="display: none;"></small>
                </div>

                {{-- [R1-C2] Tanggal PO --}}
                <div>
                    <label for="po_tgl" class="po-field-label">
                        Tanggal PO <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="date" id="po_tgl" name="po_tgl"
                        value="{{ old('po_tgl', $isEdit && $po->po_tgl ? \Carbon\Carbon::parse($po->po_tgl)->format('Y-m-d') : date('Y-m-d')) }}"
                        class="po-field-input" required>
                </div>

                {{-- [R1-C3] Supplier Mitra --}}
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                        <label id="lblSupplierHeader" class="po-field-label" style="margin-bottom: 0;">
                            Supplier Mitra <span id="reqSupplierHeader" style="color:#ef4444;">*</span>
                        </label>
                        @if(!$isEdit || !$hasAnyReceived)
                            <a href="javascript:void(0)" onclick="openSupplierModal()"
                                style="font-size: 0.7rem; color: #0284c7; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 0.2rem;"
                                title="Buka Daftar Master Supplier">
                                <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                Daftar ({{ $supplierList->count() }})
                            </a>
                        @else
                            <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.65rem; font-weight: 700; padding: 1px 5px; border: 1px solid #fde68a;">
                                Terkunci (Ada Penerimaan)
                            </span>
                        @endif
                    </div>

                    <div id="selected_supplier_card"
                        style="{{ $activeSupplierId ? 'display: flex;' : 'display: none;' }} background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 6px; padding: 0.25rem 0.65rem; justify-content: space-between; align-items: center; gap: 0.4rem; height: 36px; box-sizing: border-box;">
                        <div style="display: flex; align-items: center; gap: 0.4rem; min-width: 0;">
                            <span style="background: #22c55e; color: #fff; width: 17px; height: 17px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <div style="min-width: 0; display: flex; align-items: center; gap: 0.3rem;">
                                <strong id="disp_sup_name"
                                    style="color: #14532d; font-size: 0.775rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $isEdit ? ($po->supplier?->supplier_nm ?? '') : '' }}</strong>
                                <span id="disp_sup_code" class="badge"
                                    style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 700; font-family: monospace;">{{ $isEdit ? ($po->supplier?->supplier_cd ?? '') : '' }}</span>
                                <span id="disp_sup_cat_badge" style="display: none;"></span>
                                <span id="disp_sup_contact" style="display: none;"></span>
                            </div>
                        </div>
                        @if(!$isEdit || !$hasAnyReceived)
                            <button type="button" onclick="clearSelectedSupplier()" class="btn btn-sm"
                                style="background: #ffffff; border: 1px solid #86efac; color: #15803d; font-size: 0.675rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 3px; cursor: pointer; white-space: nowrap; flex-shrink: 0;">
                                Ganti
                            </button>
                        @endif
                    </div>

                    @if(!$isEdit || !$hasAnyReceived)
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
                    @endif

                    <select id="supplier_id" name="supplier_id" style="display: none;">
                        <option value="">-- Pilih Supplier Mitra --</option>
                        @foreach ($supplierList as $sup)
                            <option value="{{ $sup->supplier_id }}" {{ $activeSupplierId == $sup->supplier_id ? 'selected' : '' }}>
                                {{ $sup->supplier_nm }} ({{ $sup->supplier_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- [R1-C4] Gudang Tujuan Masuk --}}
                <div>
                    <label for="gudang_id" class="po-field-label">
                        Gudang Tujuan Masuk <span style="color:#ef4444;">*</span>
                        @if (!empty($isGudangLocked))
                            <span class="badge" style="background:#dcfce7; color:#15803d; font-size:0.625rem; margin-left: 0.2rem;">Terkunci</span>
                        @endif
                    </label>
                    @if (!empty($isGudangLocked))
                        @php
                            $lockedGudangId = $isEdit ? $po->gudang_id : $assignedGudangId;
                        @endphp
                        <input type="hidden" name="gudang_id" value="{{ $lockedGudangId }}">
                        <select id="gudang_id" class="po-field-select" disabled style="background: #f8fafc; cursor: not-allowed;">
                            @if($isEdit && $hasAnyReceived)
                                <option>{{ $po->gudang?->gudang_nm ?? 'Gudang' }} (Terkunci)</option>
                            @else
                                @foreach ($gudangList as $gdg)
                                    <option value="{{ $gdg->gudang_id }}" {{ $lockedGudangId == $gdg->gudang_id ? 'selected' : '' }}>
                                        {{ $gdg->display_name ?? $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    @else
                        <select id="gudang_id" name="gudang_id" class="po-field-select" required>
                            <option value="">-- Pilih Gudang Masuk --</option>
                            @foreach ($gudangList as $gdg)
                                <option value="{{ $gdg->gudang_id }}" {{ old('gudang_id', $sourcePo ? $sourcePo->gudang_id : ($assignedGudangId ?? '')) == $gdg->gudang_id ? 'selected' : '' }}>
                                    {{ $gdg->display_name ?? $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                {{-- [R2-C1] Penyetuju PO --}}
                <div>
                    <label for="approver_id" class="po-field-label">
                        Penyetuju (Approver) <span style="color:#ef4444;">*</span>
                    </label>
                    <select id="approver_id" name="approver_id" class="po-field-select" required>
                        <option value="">-- Pilih Atasan Penyetuju --</option>
                        @foreach ($approverList as $appr)
                            <option value="{{ $appr->id }}" {{ old('approver_id', $sourcePo ? $sourcePo->approver_id : '') == $appr->id ? 'selected' : '' }}>
                                {{ $appr->name }} [{{ $appr->role_cd }}]
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- [R2-C2] Term of Payment --}}
                <div>
                    <label for="term_of_payment" class="po-field-label">
                        Term of Payment (TOP)
                    </label>
                    <input type="text" id="term_of_payment" name="term_of_payment" class="po-field-input"
                        value="{{ old('term_of_payment', $sourcePo ? ($sourcePo->term_of_payment ?? ($sourcePo->supplier?->top_hari ? 'Tempo ' . $sourcePo->supplier->top_hari . ' Hari (Transfer)' : 'Transfer')) : 'Transfer') }}"
                        placeholder="Contoh: Transfer / Tempo 30 Hari">
                </div>

                {{-- [R2-C3] Catatan Khusus (Remark) --}}
                <div>
                    <label for="remark_txt" class="po-field-label">
                        Catatan Khusus (Remark)
                    </label>
                    <input type="text" id="remark_txt" name="remark_txt" class="po-field-input"
                        value="{{ old('remark_txt', $isEdit ? $po->remark_txt : '') }}"
                        placeholder="Contoh: Kadar air standar pabrik, kemasan rapi">
                    @if($sourcePo)
                        <input type="hidden" id="franco_txt" name="franco_txt" value="{{ old('franco_txt', $sourcePo->franco_txt ?? 'Pabrik PT Mirasa Food Industry') }}">
                    @endif
                </div>

                {{-- [R2-C4] Estimasi Kedatangan --}}
                <div>
                    <label for="tgl_estimasi_datang" class="po-field-label">
                        Estimasi Kedatangan
                    </label>
                    <input type="date" id="tgl_estimasi_datang" name="tgl_estimasi_datang"
                        value="{{ old('tgl_estimasi_datang', $isEdit && $po->tgl_estimasi_datang ? \Carbon\Carbon::parse($po->tgl_estimasi_datang)->format('Y-m-d') : '') }}"
                        class="po-field-input">
                </div>
            </div>
        </div>

        {{-- 4. KARTU TABEL WORKSTATION FULL-WIDTH --}}
        <div class="po-workstation-table-card">
            <div style="background: #ffffff; padding: 0.55rem 0.85rem; border-bottom: 1.5px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <strong style="color: #0f172a; font-size: 0.875rem; white-space: nowrap;">Item Pesanan:</strong>
                    <span style="font-size: 0.725rem; color: #64748b;" id="badgeItemCount">({{ $initialItemCount }} item)</span>

                    {{-- Category Segmented Filter --}}
                    <div class="category-segmented-control" role="group" aria-label="Filter Kategori Barang" style="padding: 2px;">
                        <button type="button" class="category-segment-btn active" data-category="ALL"
                            onclick="filterBarangCategory('ALL', this)"
                            style="padding: 0.2rem 0.55rem; font-size: 0.725rem;">
                            <span>Semua</span>
                            <span class="category-segment-count">{{ $categoryCounts['ALL'] ?? $barangList->count() }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-category="BB"
                            onclick="filterBarangCategory('BB', this)"
                            style="padding: 0.2rem 0.55rem; font-size: 0.725rem;">
                            <span>Bahan Baku</span>
                            <span class="category-segment-count">{{ $categoryCounts['BB'] ?? 0 }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-category="BUMBU"
                            onclick="filterBarangCategory('BUMBU', this)"
                            style="padding: 0.2rem 0.55rem; font-size: 0.725rem;">
                            <span>Bumbu &amp; Penolong</span>
                            <span class="category-segment-count">{{ $categoryCounts['BUMBU'] ?? 0 }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-category="PACK"
                            onclick="filterBarangCategory('PACK', this)"
                            style="padding: 0.2rem 0.55rem; font-size: 0.725rem;">
                            <span>Kemasan</span>
                            <span class="category-segment-count">{{ $categoryCounts['PACK'] ?? 0 }}</span>
                        </button>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    @if (!$isEdit && !empty($belowMinimumList) && $belowMinimumList->count() > 0)
                        <button type="button" onclick="openSafetyStockModal()" id="btnToggleSafetyStock" class="btn btn-sm"
                            style="background: #fffbeb; color: #b45309; border: 1.5px solid #fde68a; font-weight: 700; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 6px; cursor: pointer; box-shadow: 0 1px 2px rgba(245, 158, 11, 0.12);">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span id="safetyStockCountText">Stok Kritis ({{ $belowMinimumList->count() }})</span>
                        </button>
                    @endif

                    <span style="font-size: 0.725rem; color: #64748b;">
                        Tekan <kbd style="background:#e2e8f0; padding:1px 4px; border-radius:3px; font-weight:700;">Enter</kbd> untuk baris baru
                    </span>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="excel-grid-table" id="poItemsTable" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 35px; text-align: center;">#</th>
                            <th style="min-width: 300px;">Barang / Komoditas <span style="color:#ef4444;">*</span></th>
                            <th class="col-supplier" style="display: none; min-width: 220px;">
                                Supplier Mitra <span style="color:#ef4444;">*</span>
                            </th>
                            <th style="width: 85px; text-align: center;">Satuan</th>
                            <th style="width: 125px; text-align: right;">Kuantitas <span style="color:#ef4444;">*</span></th>
                            <th style="width: 165px; text-align: right;">Harga Satuan (Rp) <span style="color:#ef4444;">*</span></th>
                            <th style="width: 155px; text-align: right;">Total (Rp)</th>
                            <th style="width: 45px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="itemsContainer">
                        @if($isEdit)
                            @foreach ($po->details as $idx => $dtl)
                                @php
                                    $isItemReceived = (float) $dtl->terima_qty > 0;
                                    $satuanLabel = $dtl->barang?->satuanDasar?->satuan_cd ?? ($dtl->barang?->satuanDasar?->satuan_nm ?? 'KG');
                                @endphp
                                <tr class="item-row" data-index="{{ $idx }}">
                                    <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f8fafc;">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td>
                                        <input type="hidden" name="items[{{ $idx }}][podtl_id]" value="{{ $dtl->podtl_id }}">
                                        @if(!empty($dtl->catatan_txt))
                                            <input type="hidden" name="items[{{ $idx }}][catatan_txt]" value="{{ $dtl->catatan_txt }}">
                                        @endif
                                        @if($isItemReceived)
                                            <input type="hidden" name="items[{{ $idx }}][barang_id]" class="item-barang-id" value="{{ $dtl->barang_id }}">
                                            <div style="font-weight: 700; color: #1e293b; font-size: 0.8rem;">
                                                {{ $dtl->barang?->barang_nm }} <span style="color:#64748b; font-size:0.725rem;">({{ $dtl->barang?->barang_cd }})</span>
                                            </div>
                                            <div style="margin-top: 2px;">
                                                <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 0.675rem; font-weight: 700; padding: 1px 5px;">
                                                    Diterima: {{ (float) $dtl->terima_qty }} {{ $satuanLabel }}
                                                </span>
                                            </div>
                                        @else
                                            <div class="barang-combobox" data-combobox>
                                                <input type="hidden" name="items[{{ $idx }}][barang_id]" class="item-barang-id" value="{{ $dtl->barang_id }}">
                                                <div class="barang-combobox-input-wrap">
                                                    <input type="text" class="form-control item-barang-search"
                                                        value="{{ $dtl->barang ? $dtl->barang->barang_nm . ' (' . $dtl->barang->barang_cd . ')' : '' }}"
                                                        placeholder="Cari nama atau kode barang..." autocomplete="off">
                                                    <button type="button" class="barang-combobox-toggle" tabindex="-1" aria-label="Buka daftar barang">
                                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                    </button>
                                                </div>
                                                <div class="row-barang-hint" style="font-size: 0.68rem; margin-top: 2px; color: #64748b; {{ $dtl->barang?->barang_cd ? 'display: block;' : 'display: none;' }}">
                                                    @if($dtl->barang?->barang_cd)
                                                        <span style="font-family: monospace; font-weight: 600; color: #0284c7;">{{ $dtl->barang->barang_cd }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="col-supplier" style="display: none;">
                                        <select name="items[{{ $idx }}][supplier_id]" class="form-control item-supplier" onchange="calculateGrandTotal()">
                                            {!! $supplierOptionsHtml !!}
                                        </select>
                                        <div class="row-supplier-hint" style="font-size: 0.68rem; margin-top: 2px; display: none;"></div>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="row-satuan" style="font-weight: 600; color: #475569; font-size: 0.8rem;">{{ $satuanLabel }}</span>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="{{ $isItemReceived ? (float) $dtl->terima_qty : 0.0001 }}"
                                            name="items[{{ $idx }}][pesan_qty]" class="form-control item-qty"
                                            value="{{ (float) $dtl->pesan_qty }}" oninput="calculateSubtotal(this)"
                                            style="text-align: right; font-weight: 700;" required>
                                        @if($isItemReceived)
                                            <div style="font-size: 0.65rem; color: #b45309; font-weight: 600; text-align: right; margin-top: 1px;">Min: {{ (float) $dtl->terima_qty }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0"
                                            name="items[{{ $idx }}][harga_nominal]" class="form-control item-harga"
                                            value="{{ (float) $dtl->harga_nominal }}" oninput="calculateSubtotal(this)"
                                            placeholder="0" style="text-align: right; font-weight: 600;" required>
                                        <label style="display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 0.7rem; color: #475569; margin-top: 3px; cursor: pointer; user-select: none;"
                                            title="Centang jika harga satuan barang ini sudah termasuk PPN (Gross / Include)">
                                            <input type="hidden" name="items[{{ $idx }}][is_harga_termasuk_pajak]" value="0">
                                            <input type="checkbox" name="items[{{ $idx }}][is_harga_termasuk_pajak]" value="1"
                                                class="item-include-tax" onchange="onRowTaxInclusiveChange(this)"
                                                style="accent-color: #059669; width: 12px; height: 12px; cursor: pointer;"
                                                {{ ($dtl->is_harga_termasuk_pajak || $po->is_harga_termasuk_pajak) ? 'checked' : '' }}>
                                            <span style="font-weight: 600;">Termasuk (Inc)</span>
                                        </label>
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; font-family: monospace;" class="row-subtotal">
                                        Rp {{ number_format((float) ($dtl->subtotal_tagihan ?? ($dtl->pesan_qty * $dtl->harga_nominal)), 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: center;">
                                        @if($isItemReceived)
                                            <button type="button" class="btn btn-sm btn-secondary" disabled
                                                style="padding: 0.2rem 0.4rem; font-size: 0.75rem; border-radius: 4px; opacity: 0.6; cursor: not-allowed;"
                                                title="Item sudah diterima di gudang, tidak dapat dihapus.">
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            </button>
                                        @else
                                            <button type="button" onclick="removeRow(this)" class="btn btn-danger btn-sm"
                                                style="padding: 0.2rem 0.45rem; font-size: 0.8rem;" title="Hapus Baris">&times;</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @elseif(!empty($duplicatePo) && $duplicatePo->details->count() > 0)
                            @foreach ($duplicatePo->details as $idx => $dtl)
                                @php
                                    $satuanLabel = $dtl->barang?->satuanDasar?->satuan_cd ?? ($dtl->barang?->satuanDasar?->satuan_nm ?? 'KG');
                                @endphp
                                <tr class="item-row" data-index="{{ $idx }}">
                                    <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f8fafc;">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td>
                                        <input type="hidden" name="items[{{ $idx }}][podtl_id]" value="">
                                        <div class="barang-combobox" data-combobox>
                                            <input type="hidden" name="items[{{ $idx }}][barang_id]" class="item-barang-id" value="{{ $dtl->barang_id }}">
                                            <div class="barang-combobox-input-wrap">
                                                <input type="text" class="form-control item-barang-search"
                                                    value="{{ $dtl->barang ? $dtl->barang->barang_nm . ' (' . $dtl->barang->barang_cd . ')' : '' }}"
                                                    placeholder="Cari nama atau kode barang..." autocomplete="off">
                                                <button type="button" class="barang-combobox-toggle" tabindex="-1" aria-label="Buka daftar barang">
                                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                </button>
                                            </div>
                                            <div class="row-barang-hint" style="font-size: 0.68rem; margin-top: 2px; color: #64748b; {{ $dtl->barang?->barang_cd ? 'display: block;' : 'display: none;' }}">
                                                @if($dtl->barang?->barang_cd)
                                                    <span style="font-family: monospace; font-weight: 600; color: #0284c7;">{{ $dtl->barang->barang_cd }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="col-supplier" style="display: none;">
                                        <select name="items[{{ $idx }}][supplier_id]" class="form-control item-supplier" onchange="calculateGrandTotal()">
                                            {!! $supplierOptionsHtml !!}
                                        </select>
                                        <div class="row-supplier-hint" style="font-size: 0.68rem; margin-top: 2px; display: none;"></div>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="row-satuan" style="font-weight: 600; color: #475569; font-size: 0.8rem;">{{ $satuanLabel }}</span>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0.0001"
                                            name="items[{{ $idx }}][pesan_qty]" class="form-control item-qty"
                                            value="{{ (float) $dtl->pesan_qty }}" oninput="calculateSubtotal(this)"
                                            style="text-align: right; font-weight: 700;" required>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0"
                                            name="items[{{ $idx }}][harga_nominal]" class="form-control item-harga"
                                            value="{{ (float) $dtl->harga_nominal }}" oninput="calculateSubtotal(this)"
                                            placeholder="0" style="text-align: right; font-weight: 600;" required>
                                        <label style="display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 0.7rem; color: #475569; margin-top: 3px; cursor: pointer; user-select: none;"
                                            title="Centang jika harga satuan barang ini sudah termasuk PPN (Gross / Include)">
                                            <input type="hidden" name="items[{{ $idx }}][is_harga_termasuk_pajak]" value="0">
                                            <input type="checkbox" name="items[{{ $idx }}][is_harga_termasuk_pajak]" value="1"
                                                class="item-include-tax" onchange="onRowTaxInclusiveChange(this)"
                                                style="accent-color: #059669; width: 12px; height: 12px; cursor: pointer;"
                                                {{ ($dtl->is_harga_termasuk_pajak || $duplicatePo->is_harga_termasuk_pajak) ? 'checked' : '' }}>
                                            <span style="font-weight: 600;">Termasuk (Inc)</span>
                                        </label>
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; font-family: monospace;" class="row-subtotal">
                                        Rp {{ number_format((float) ($dtl->subtotal_tagihan ?? ($dtl->pesan_qty * $dtl->harga_nominal)), 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: center;">
                                        <button type="button" onclick="removeRow(this)" class="btn btn-danger btn-sm"
                                            style="padding: 0.2rem 0.45rem; font-size: 0.8rem;" title="Hapus Baris">&times;</button>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr class="item-row" data-index="0">
                                <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f8fafc;">1</td>
                                <td>
                                    <input type="hidden" name="items[0][podtl_id]" value="">
                                    <div class="barang-combobox" data-combobox>
                                        <input type="hidden" name="items[0][barang_id]" class="item-barang-id" value="">
                                        <div class="barang-combobox-input-wrap">
                                            <input type="text" class="form-control item-barang-search" value=""
                                                placeholder="Cari nama atau kode barang..." autocomplete="off">
                                            <button type="button" class="barang-combobox-toggle" tabindex="-1" aria-label="Buka daftar barang">
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>
                                        </div>
                                        <div class="row-barang-hint" style="font-size: 0.68rem; margin-top: 2px; color: #64748b; display: none;"></div>
                                    </div>
                                </td>
                                <td class="col-supplier" style="display: none;">
                                    <select name="items[0][supplier_id]" class="form-control item-supplier" onchange="calculateGrandTotal()">
                                        {!! $supplierOptionsHtml !!}
                                    </select>
                                    <div class="row-supplier-hint" style="font-size: 0.68rem; margin-top: 2px; display: none;"></div>
                                </td>
                                <td style="text-align: center;">
                                    <span class="row-satuan" style="font-weight: 600; color: #475569; font-size: 0.8rem;">-</span>
                                </td>
                                <td>
                                    <input type="number" step="any" min="0.0001" name="items[0][pesan_qty]"
                                        class="form-control item-qty" value="1" oninput="calculateSubtotal(this)"
                                        style="text-align: right; font-weight: 700;" required>
                                </td>
                                <td>
                                    <input type="number" step="any" min="0" name="items[0][harga_nominal]"
                                        class="form-control item-harga" value="0" oninput="calculateSubtotal(this)"
                                        placeholder="0" style="text-align: right; font-weight: 600;">
                                    <label style="display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 0.7rem; color: #475569; margin-top: 3px; cursor: pointer; user-select: none;"
                                        title="Centang jika harga satuan barang ini sudah termasuk PPN (Gross / Include)">
                                        <input type="hidden" name="items[0][is_harga_termasuk_pajak]" value="0">
                                        <input type="checkbox" name="items[0][is_harga_termasuk_pajak]" value="1"
                                            class="item-include-tax" onchange="onRowTaxInclusiveChange(this)"
                                            style="accent-color: #059669; width: 12px; height: 12px; cursor: pointer;"
                                            {{ old('items.0.is_harga_termasuk_pajak', old('is_harga_termasuk_pajak')) ? 'checked' : '' }}>
                                        <span style="font-weight: 600;">Termasuk (Inc)</span>
                                    </label>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; font-family: monospace;" class="row-subtotal">
                                    Rp 0
                                </td>
                                <td style="text-align: center;">
                                    <button type="button" onclick="removeRow(this)" class="btn btn-danger btn-sm"
                                        style="padding: 0.2rem 0.45rem; font-size: 0.8rem;" title="Hapus Baris">&times;</button>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr style="border-top: 2px solid #cbd5e1; font-weight: 700; background: #f8fafc;">
                            <td colspan="2" style="padding: 0.55rem 0.75rem; text-align: right; color: #475569; font-size: 0.8rem; text-transform: uppercase;">
                                Akumulasi:
                            </td>
                            <td class="col-supplier" style="display: none;"></td>
                            <td></td>
                            <td id="totalQtyDisplay" style="text-align: right; font-family: monospace; font-size: 0.95rem; color: #047857; padding-right: 0.65rem;">
                                {{ $isEdit ? number_format((float) $po->total_qty, 2, '.', '') : '1.00' }}
                            </td>
                            <td></td>
                            <td id="totalSubtotalDisplay" style="text-align: right; padding: 0.55rem 0.65rem; font-size: 0.95rem; color: #0f172a; font-family: monospace;">
                                {{ $isEdit ? ('Rp ' . number_format((float) $po->subtotal_bruto, 0, ',', '.')) : 'Rp 0' }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                @include('gudang.po.partials.item-row-template')
            </div>

            {{-- Tombol Tambah Baris Baru & Hapus Semua Baris --}}
            <div style="padding: 0.55rem 0.85rem; background: #ffffff; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" class="btn-add-row-wide" onclick="addRow(true)" style="max-width: 320px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Baris Baru</span>
                </button>

                @if(!$isEdit)
                    <button type="button" class="btn btn-sm" onclick="openConfirmClearRowsModal()" id="btnOpenClearRows"
                        style="background: #fff1f2; border: 1.5px solid #fecdd3; color: #e11d48; font-weight: 700; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; border-radius: 6px; cursor: pointer; transition: all 0.15s ease;"
                        title="Kosongkan seluruh baris item pesanan">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Hapus Semua Baris</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- 5. BOTTOM SECTION: CATATAN (KIRI) & FINANCIAL STACK (KANAN) --}}
        <div class="po-bottom-grid">
            <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                <div class="po-notes-card">
                    <label for="catatan_txt" class="po-field-label" style="display: flex; align-items: center; justify-content: space-between;">
                        <span>Catatan &amp; Instruksi Pengadaan (NOTE)</span>
                        <small style="font-weight: normal; color: #64748b;">Tampil di dokumen PO resmi</small>
                    </label>
                    <textarea id="catatan_txt" name="catatan_txt" rows="3" class="form-control"
                        placeholder="Tuliskan catatan khusus pengiriman, instruksi armada bongkar muat, atau ketentuan kualitas..."
                        style="border: 1.5px solid #cbd5e1; border-radius: 5px; font-size: 0.8125rem; padding: 0.5rem;">{{ old('catatan_txt', $isEdit ? $po->catatan_txt : '') }}</textarea>

                    @if(!$isEdit)
                        <div id="sideAutoSplitBox"
                            style="display: none; margin-top: 0.65rem; padding: 0.6rem 0.85rem; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 5px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                <strong style="color: #14532d; font-size: 0.75rem;">Estimasi Penerbitan Dokumen:</strong>
                                <span id="sidePoCountBadge" class="badge"
                                    style="background: #dcfce7; color: #166534; font-weight: 700; font-size: 0.7rem;">1 Dokumen PO</span>
                            </div>
                            <div id="sidePoSupplierList" style="font-size: 0.725rem; color: #15803d; line-height: 1.4;"></div>
                        </div>
                    @endif
                </div>

                @if($isEdit)
                    <div class="po-notes-card" style="border-left: 4px solid #0f172a; background: #f8fafc;">
                        <label for="alasan_edit" class="po-field-label" style="display: flex; align-items: center; justify-content: space-between; color: #0f172a;">
                            <span style="font-weight: 800;">Alasan / Catatan Revisi PO (Audit Trail)</span>
                            <small style="color: #64748b; font-weight: 600;">Tercatat pada riwayat edit</small>
                        </label>
                        <input type="text" id="alasan_edit" name="alasan_edit" class="form-control"
                            placeholder="Contoh: Penyesuaian kuantitas pesanan, perubahan harga negosiasi supplier, dll..."
                            style="border: 1.5px solid #cbd5e1; border-radius: 5px; font-size: 0.825rem; padding: 0.5rem; background: #ffffff;"
                            value="{{ old('alasan_edit') }}">
                    </div>
                @endif

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.5rem 0.85rem; font-size: 0.725rem; color: #64748b; line-height: 1.4;">
                    <strong style="color: #334155;">Panduan Input:</strong> Tekan <kbd style="background:#e2e8f0; padding:1px 3px; border-radius:3px; font-weight:700;">Enter</kbd> pada kuantitas/harga untuk langsung baris baru.
                    @if($isEdit)
                        Item yang sudah diterima terkunci nama komoditasnya.
                    @endif
                </div>
            </div>

            <div class="po-financial-card">
                <div style="font-size: 0.775rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; color: #475569; margin-bottom: 0.65rem;">
                    Ringkasan Finansial Dokumen
                </div>

                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">Total Kuantitas:</span>
                    <strong style="color: #0284c7; font-family: monospace; font-size: 0.95rem;">
                        <span id="sideTotalQty">{{ $isEdit ? number_format((float) $po->total_qty, 2, '.', '') : '1.00' }}</span> Unit
                    </strong>
                </div>

                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">Subtotal Bruto:</span>
                    <span id="sideSubtotalBruto" style="font-weight: 700; font-family: monospace; font-size: 0.95rem; color: #1e293b;">
                        {{ $isEdit ? ('Rp ' . number_format((float) $po->subtotal_bruto, 0, ',', '.')) : 'Rp 0' }}
                    </span>
                </div>

                <div class="po-financial-row" style="align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <span style="color: #64748b; font-weight: 600;">Diskon Global (-):</span>
                        <div style="display: inline-flex; align-items: center; gap: 2px;">
                            <input type="number" step="0.1" min="0" max="100" id="global_diskon_persen" name="diskon_persen"
                                value="{{ $currentDiskonPersen }}" oninput="calculateGrandTotal()" class="form-control"
                                style="width: 58px; height: 28px; padding: 2px 6px; font-size: 0.8rem; text-align: right; font-weight: 700;"
                                placeholder="0">
                            <span style="font-size: 0.75rem; color: #64748b; font-weight: 700;">%</span>
                        </div>
                    </div>
                    <span id="sideTotalDiskon" style="font-weight: 700; font-family: monospace; color: #d97706;">
                        {{ $isEdit ? ('Rp ' . number_format((float) $po->diskon_total, 0, ',', '.')) : 'Rp 0' }}
                    </span>
                </div>

                <div class="po-financial-row" style="align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <span style="color: #64748b; font-weight: 600;">Potongan (-):</span>
                        <input type="number" step="any" min="0" id="global_potongan_nominal" name="potongan_nominal"
                            value="{{ $currentPotonganNominal }}" oninput="calculateGrandTotal()" class="form-control"
                            style="width: 105px; height: 28px; padding: 2px 8px; font-size: 0.8rem; text-align: right; font-weight: 700;"
                            placeholder="Rp 0">
                    </div>
                    <span id="sideTotalPotongan" style="font-weight: 700; font-family: monospace; color: #dc2626;">
                        {{ $isEdit ? ('Rp ' . number_format((float) $po->potongan_nominal, 0, ',', '.')) : 'Rp 0' }}
                    </span>
                </div>

                <div class="po-financial-row" style="border-top: 1.5px dashed #cbd5e1; padding-top: 0.45rem; margin-top: 0.2rem;">
                    <span style="color: #475569; font-weight: 700;">DPP (Netto):</span>
                    <span id="sideTotalDpp" style="font-weight: 700; font-family: monospace; color: #1e293b; font-size: 0.95rem;">
                        {{ $isEdit ? ('Rp ' . number_format((float) $po->dpp_nominal, 0, ',', '.')) : 'Rp 0' }}
                    </span>
                </div>

                <div class="po-financial-row" style="align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <span style="color: #64748b; font-weight: 600;">PPN (Tambah):</span>
                        <select id="global_pajak_id" name="pajak_id" class="form-control"
                            style="width: 148px; height: 28px; padding: 2px 6px; font-size: 0.775rem; font-weight: 700;"
                            onchange="onHeaderPajakChange(this)">
                            <option value="" data-tarif="0" data-sifat="TAMBAH">Tanpa PPN (0%)</option>
                            @foreach ($ppnOptions as $pjk)
                                @php
                                    $isPjkSelected = $sourcePo
                                        ? ($currentPajakId == $pjk->pajak_id || (empty($currentPajakId) && !$isLegacyPphInDetail && $sourcePo->ppn_tipe == 'PPN_11' && (float) $pjk->tarif_persen == 11))
                                        : ($currentPajakId == $pjk->pajak_id || (empty($currentPajakId) && $pjk->is_default));
                                @endphp
                                <option value="{{ $pjk->pajak_id }}" data-tarif="{{ (float) $pjk->tarif_persen }}"
                                    data-sifat="{{ $pjk->sifat_pajak }}" {{ $isPjkSelected ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} (+{{ (float) $pjk->tarif_persen }}%)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <span id="sideTotalPpn" style="font-weight: 700; font-family: monospace; color: #0f172a;">
                        {{ $isEdit ? ('Rp ' . number_format((float) $po->ppn_nominal, 0, ',', '.')) : 'Rp 0' }}
                    </span>
                </div>

                <div class="po-financial-row" style="align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <span style="color: #64748b; font-weight: 600;">PPh (Potong):</span>
                        <select id="global_pph_id" name="pph_id" class="form-control"
                            style="width: 148px; height: 28px; padding: 2px 6px; font-size: 0.775rem; font-weight: 700;"
                            onchange="onHeaderPajakChange(this)">
                            <option value="" data-tarif="0" data-sifat="POTONG">Tanpa PPh (0%)</option>
                            @foreach ($pphOptions as $pjk)
                                @php
                                    $isPphSelected = ($currentPphId == $pjk->pajak_id);
                                @endphp
                                <option value="{{ $pjk->pajak_id }}" data-tarif="{{ (float) $pjk->tarif_persen }}"
                                    data-sifat="{{ $pjk->sifat_pajak }}" {{ $isPphSelected ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} (-{{ (float) $pjk->tarif_persen }}%)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <span id="sideTotalPph" style="font-weight: 700; font-family: monospace; color: #92400e;">
                        {{ ($isEdit && (float) ($po->pph_nominal ?? 0) > 0) ? ('-Rp ' . number_format((float) $po->pph_nominal, 0, ',', '.')) : 'Rp 0' }}
                    </span>
                </div>

                <div class="po-grand-total-box">
                    <div>
                        <span style="font-size: 0.725rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; display: block;">
                            {{ $isEdit ? 'Total Kesepakatan Tagihan:' : 'TOTAL ESTIMASI PO:' }}
                        </span>
                        <span style="font-size: 0.7rem; color: #64748b;">Termasuk Pajak &amp; Diskon</span>
                    </div>
                    <div class="po-grand-total-val" id="sideGrandTotal">
                        {{ $isEdit ? ('Rp ' . number_format((float) $po->total_tagihan, 0, ',', '.')) : 'Rp 0' }}
                    </div>
                </div>

                <span id="sideTotalItems" style="display: none;">{{ $initialItemCount }}</span>

                <div class="po-action-bar">
                    <a href="{{ $isEdit ? route('gudang.po.show', $po->po_id) : route('gudang.po.index') }}" class="btn-dock-cancel">
                        Batal
                    </a>
                    <button type="submit" id="btnSubmitPo" class="btn-dock-submit">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span id="btnSubmitPoText">
                            @if($isEdit)
                                {{ $po->status_cd == 'REVISION' ? 'Simpan & Ajukan Ulang ke Atasan' : 'Simpan Perubahan PO' }}
                            @else
                                Simpan &amp; Terbitkan PO
                            @endif
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    @include('gudang.po.partials.modal-supplier-picker')
    @include('gudang.po.partials.modal-confirm-previous-month')
    @include('gudang.po.partials.modal-confirm-manual-no')
    @if(!$isEdit)
        @include('gudang.po.partials.modal-safety-stock')
        @include('gudang.po.partials.modal-confirm-clear-rows')
    @endif
</div>

@push('scripts')
    <script>
        window.poFormConfig = {
            mode: @json($isEdit ? 'edit' : 'create'),
            poId: @json($isEdit ? $po->po_id : null),
            originalPoTgl: @json($isEdit && $po->po_tgl ? \Carbon\Carbon::parse($po->po_tgl)->format('Y-m-d') : null),
            originalPoNo: @json($isEdit ? $po->po_no : null),
            initialRowIndex: @json($initialItemCount),
            activeSupplierId: @json($activeSupplierId ? (int) $activeSupplierId : null),
            oldHasMultiSupplier: @json(!$isEdit && (bool) (old('items.0.supplier_id') || old('items.1.supplier_id'))),
            poShowUrl: @json($isEdit ? route('gudang.po.show', $po->po_id) : null),
            currentServerYearMonth: '{{ date('Y-m') }}',
            poCheckNoUrl: '{{ route('gudang.po.ajax_check_no') }}',
            suppliers: @json($suppliersJson),
            barangs: @json($barangsJson),
            safetyStock: @json($safetyStockJson)
        };
    </script>
    <script src="{{ asset('js/gudang/po/po-form.js') }}?v={{ filemtime(public_path('js/gudang/po/po-form.js')) }}"></script>
@endpush
@endsection
