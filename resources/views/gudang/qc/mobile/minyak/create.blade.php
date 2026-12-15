@extends('layouts.qc-mobile')

@php
    $qc = $qc ?? null;
    $isEdit = !empty($qc?->qc_id);
    $firstDetail = $isEdit ? $qc->details->first() : null;
    $pageTitle = $isEdit ? 'Koreksi Sampling Minyak: ' . $qc->qc_no . ' - PT Mirasa' : 'Sampling Mutu Minyak Goreng - PT Mirasa';
@endphp

@section('title', $pageTitle)
@if ($isEdit)
    @section('hide_bottom_nav', '1')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-form.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-create.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/minyak/minyak.css') }}?v={{ filemtime(public_path('css/gudang/qc/minyak/minyak.css')) }}">
@endpush

@section('content')
@php
    $classifyBarang = function ($nm, $cd) {
        $nm = strtoupper($nm ?? '');
        $cd = strtoupper($cd ?? '');
        if (str_contains($nm, 'MINYAK') || str_starts_with($cd, 'BP-MY') || str_starts_with($cd, 'MSW') || str_starts_with($cd, 'MKP')) {
            return 'MINYAK';
        }
        return 'LAINNYA';
    };

    $getPoCommodities = function ($p) use ($classifyBarang) {
        $cats = [];
        foreach ($p->details as $d) {
            $cat = $classifyBarang($d->barang?->barang_nm, $d->barang?->barang_cd);
            $cats[] = $cat;
        }
        return array_values(array_unique($cats));
    };

    // Filter PO khusus Minyak (saat Edit, sertakan PO yang sedang terhubung meski sisa 0)
    $minyakPos = $pos->filter(function ($p) use ($getPoCommodities, $classifyBarang, $selectedPo, $qc) {
        if ($selectedPo && $selectedPo->po_id == $p->po_id) return true;
        if ($qc && $qc->po_id == $p->po_id) return true;
        $cats = $getPoCommodities($p);
        if (!in_array('MINYAK', $cats)) return false;
        $minyakItems = $p->details->filter(fn($d) => $classifyBarang($d->barang?->barang_nm, $d->barang?->barang_cd) === 'MINYAK');
        return $minyakItems->some(fn($d) => $d->sisa_belum_qc_qty > 0);
    });

    // Filter Supplier khusus Minyak (Non-Petani / Bahan Penolong)
    $minyakPoSupplierIds = $minyakPos->pluck('supplier_id')->filter()->unique()->toArray();
    $minyakSuppliers = $suppliers->filter(function ($s) use ($selectedPo, $minyakPoSupplierIds, $qc) {
        if ($selectedPo && $selectedPo->supplier_id == $s->supplier_id) return true;
        if ($qc && $qc->supplier_id == $s->supplier_id) return true;
        if (in_array($s->supplier_id, $minyakPoSupplierIds)) return true;
        $cd = strtoupper($s->supplier_cd ?? '');
        $isPetani = str_starts_with($cd, 'SKG-') || ($s->jenisSupplier?->jenis_supplier_cd === 'RAW');
        return !$isPetani;
    });
    if ($minyakSuppliers->isEmpty()) {
        $minyakSuppliers = $suppliers;
    }

    // Filter Master Barang khusus Minyak
    $minyakBarangs = $barangs->filter(function ($b) use ($firstDetail) {
        if ($firstDetail && $firstDetail->barang_id == $b->barang_id) return true;
        $nm = strtoupper($b->barang_nm ?? '');
        $cd = strtoupper($b->barang_cd ?? '');
        return str_contains($nm, 'MINYAK') || str_starts_with($cd, 'BP-MY') || str_starts_with($cd, 'MSW') || str_starts_with($cd, 'MKP');
    });
    if ($minyakBarangs->isEmpty()) {
        $minyakBarangs = $barangs;
    }

    // Deteksi Satuan awal (untuk mode Edit atau Create)
    $satuanRawInit = $firstDetail?->barang?->satuanDasar?->satuan_nm
        ?: ($firstDetail?->barang?->satuanDasar?->satuan_cd ?? 'KG');
    $isLiterInit = (stripos($satuanRawInit, 'liter') !== false || stripos($satuanRawInit, 'ltr') !== false || strtoupper(trim($satuanRawInit)) === 'L');
    if (!$isLiterInit && $isEdit) {
        $namaItemInit = strtoupper(($firstDetail?->barang?->barang_nm ?? '') . ' ' . ($qc->nama_jenis ?? ''));
        if (str_contains($namaItemInit, 'KELAPA') && !str_contains($namaItemInit, 'SAWIT')) {
            $isLiterInit = true;
        }
    }
    $defaultSatuan = old('minyak_satuan', $isLiterInit ? 'Liter' : 'KG');

    $ref = request('ref', 'detail');
    if ($isEdit) {
        $backDetailUrl = ($ref === 'index')
            ? route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'MINYAK'])
            : route('qc.inbound.show', [$qc->qc_id, 'view' => 'mobile']);
        $backDetailLabel = ($ref === 'index') ? 'Batal ke Riwayat' : 'Batal ke Detail';
    } else {
        $backDetailUrl = route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'MINYAK']);
        $backDetailLabel = 'Riwayat Minyak';
    }

    // Nilai Halal & Higiene Transportasi (Adaptif Create / Edit)
    $bebasCemaranVal = (int) old('bebas_cemaran_st', $isEdit ? ($qc->bebas_cemaran_st ? 1 : 0) : 1);
    $angkutHaramVal = (int) old('angkut_barang_haram_st', $isEdit ? ($qc->angkut_barang_haram_st ? 1 : 0) : 0);
    $terdaftarLppomVal = (int) old('terdaftar_lppom_st', $isEdit ? ($qc->terdaftar_lppom_st ? 1 : 0) : 1);
    $adaSertifikatVal = (int) old('ada_sertifikat_halal_st', $isEdit ? ($qc->ada_sertifikat_halal_st ? 1 : 0) : 1);
    $sertifikatBerlakuVal = (int) old('sertifikat_halal_berlaku_st', $isEdit ? ($qc->sertifikat_halal_berlaku_st ? 1 : 0) : 1);
@endphp

<div style="max-width: 880px; margin: 0 auto; padding-bottom: 2rem; width: 100%; box-sizing: border-box;">
    {{-- 1. HEADER CARD MOBILE MINYAK (CLEAN ENTERPRISE) --}}
    <div class="qc-header-card">
        <div class="qc-header-content">
            <div class="qc-header-main">
                <div class="qc-header-badges">
                    <span class="qc-kicker-badge">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $isEdit ? 'KOREKSI HASIL SAMPLING • MINYAK' : 'KENDALI MUTU INBOUND • MINYAK' }}
                    </span>
                    <span id="badgeDocNo" class="qc-doc-badge">
                        No. Dok: MFI/HACCP-04/FRM-03/029/VIII/2021
                    </span>
                </div>
                <h1 id="titleFormHaccp" class="qc-header-title">
                    {{ $isEdit ? 'Koreksi Tiket #' . $qc->qc_no : 'Sampling Mutu Minyak Goreng' }}
                </h1>
                <p id="descFormHaccp" class="qc-header-sub">
                    @if ($isEdit)
                        Koreksi Parameter Mutu Minyak &amp; FFA &bull; Dibuat pada {{ $qc->created_at?->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') }} WIB
                    @else
                        Standar HACCP MFI/HACCP-04/FRM-03/029/VIII/2021 &bull; Pemeriksaan FFA COA, Kebersihan Tangki &amp; Transportasi
                    @endif
                </p>
            </div>
            <div class="qc-header-actions">
                @if (Auth::user()?->isSuperAdmin())
                    <a href="{{ route('qc.inbound.index', ['view' => 'desktop']) }}" class="btn-qc-outline" title="Beralih ke Web ERP Desktop">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Web ERP</span>
                    </a>
                @endif
                @if ($isEdit)
                    <a href="{{ $backDetailUrl }}" class="btn-qc-outline">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>{{ $backDetailLabel }}</span>
                    </a>
                @else
                    <a href="{{ $backDetailUrl }}" class="btn-qc-outline primary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        <span>{{ $backDetailLabel }}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- 2. SELECTOR KOMODITAS (HANYA MODE INPUT BARU) --}}
    @if (!$isEdit)
    <div class="qc-komoditas-bar">
        <div class="qc-komoditas-label" style="display: flex; align-items: center; gap: 0.4rem;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            <span>PILIH JENIS BAHAN DATANG:</span>
        </div>
        <div class="qc-komoditas-pills">
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'SINGKONG']) }}" class="komoditas-pill" id="btnKomoditas_SINGKONG">
                Singkong
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'MINYAK']) }}" class="komoditas-pill active" id="btnKomoditas_MINYAK">
                Minyak
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'PLASTIK']) }}" class="komoditas-pill" id="btnKomoditas_PLASTIK">
                Plastik
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'KARTON']) }}" class="komoditas-pill" id="btnKomoditas_KARTON">
                Karton
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'MSG']) }}" class="komoditas-pill" id="btnKomoditas_MSG">
                MSG
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'GARAM']) }}" class="komoditas-pill" id="btnKomoditas_GARAM">
                Garam
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'PERENYAH']) }}" class="komoditas-pill" id="btnKomoditas_PERENYAH">
                Perenyah
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'BUMBU']) }}" class="komoditas-pill" id="btnKomoditas_BUMBU">
                Bumbu
            </a>
        </div>
    </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="alert alert-error" style="margin-top: 0.5rem; margin-bottom: 1rem; border-radius: 10px; background: #fef2f2; border: 1.5px solid #fecaca; padding: 0.85rem 1rem; color: #991b1b;">
            <div style="font-weight: 800; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.4rem;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Harap periksa isian formulir:</span>
            </div>
            <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.85rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 3. STICKY TAB SWITCHER KHUSUS MINYAK (2 TAB >= 48PX) --}}
    <div class="qc-tab-2col" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem; margin-bottom: 1rem;" id="qcTabNav">
        <button type="button" class="btn active-tab-btn" id="tabBtn1" onclick="switchMinyakTab(1, true)">
            <span>1. Dokumen &amp; Armada</span>
        </button>
        <button type="button" class="btn" id="tabBtn2" onclick="switchMinyakTab(2, true)">
            <span>2. Mutu Minyak &amp; FFA</span>
        </button>
    </div>

    @php
        $formAction = $isEdit ? route('qc.inbound.update', $qc->qc_id) : route('qc.inbound.store');
    @endphp

    <form action="{{ $formAction }}" method="POST" id="qcMinyakForm" style="display: flex; flex-direction: column; gap: 1.25rem;">
        @csrf
        @if ($isEdit)
            @method('PUT')
            <input type="hidden" name="qc_id" id="qcIdInput" value="{{ $qc->qc_id }}">
            <input type="hidden" name="ref" value="{{ $ref }}">
        @endif
        <input type="hidden" name="form_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="view" value="mobile">
        <input type="hidden" name="kategori_barang" id="kategoriBarangInput" value="MINYAK">
        <input type="hidden" name="status_uji_goreng" value="SELESAI">
        <input type="hidden" name="tahap_uji" value="{{ old('tahap_uji', $qc->tahap_uji ?? 'PENGUJIAN_1') }}">
        <input type="hidden" name="batch_no" id="batchNoInput" value="{{ old('batch_no', $qc->batch_no ?? '') }}">

        {{-- ========================================================================= --}}
        {{-- TAHAP 1: DOKUMEN KEDATANGAN, TRANSPORTASI & AUDIT HALAL                    --}}
        {{-- ========================================================================= --}}
        <div id="qcSection1" style="display: flex; flex-direction: column; gap: 1rem;">
            {{-- WIDGET WAKTU INSPEKSI LAPANGAN --}}
            <div class="qc-inspection-bar">
                <div class="inspection-bar-left">
                    <div class="inspection-bar-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <div class="inspection-bar-label">{{ $isEdit ? 'Waktu Pengujian Dokumen' : 'Waktu Inspeksi Lapangan' }}</div>
                        <div class="inspection-bar-val" id="textInspectionBarTime">
                            {{ ($isEdit && $qc?->tgl_periksa) ? $qc->tgl_periksa->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') : now()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') }} WIB
                        </div>
                    </div>
                </div>
                <span class="inspection-bar-badge">QC-RM-042</span>
            </div>

            {{-- CARD 1: INFORMASI BAHAN & PENGIRIMAN --}}
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge">1</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Informasi Bahan &amp; Pengiriman</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">DO / Surat Jalan &amp; Verifikasi Timbangan</span>
                        </div>
                    </div>
                    <span class="card-step-tag">DO / SURAT JALAN</span>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 0.85rem; width: 100%; box-sizing: border-box;">
                    {{-- 1. REFERENSI PO & GUDANG BONGKAR --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Referensi PO Minyak <span style="font-size: 0.72rem; color: #64748b; font-weight: normal;">(Opsional)</span></label>
                            </div>
                            <select name="po_id" id="poSelect" class="form-control" data-po-sync-url="{{ route('qc.inbound.ajax_open_pos') }}" data-komoditas="MINYAK" onchange="onPoSelected(this)" style="font-weight: 700; width: 100%; box-sizing: border-box;">
                                <option value="">-- Tanpa PO / Kiriman Langsung Minyak --</option>
                                @foreach ($minyakPos as $p)
                                    @php
                                        $poCats = $getPoCommodities($p);
                                        $minyakItems = $p->details->filter(fn($d) => $classifyBarang($d->barang?->barang_nm, $d->barang?->barang_cd) === 'MINYAK');
                                        $itemNames = $minyakItems->map(fn($d) => $d->barang?->barang_nm)->filter()->unique()->implode(', ');
                                        $totalSisa = $minyakItems->sum(fn($d) => $d->sisa_belum_qc_qty);
                                        $isSelectedPo = old('po_id', $qc->po_id ?? $selectedPo?->po_id) == $p->po_id;
                                        $openReplaceReturs = $p->details->flatMap->returDetails->filter(function ($rd) {
                                            $hdr = $rd->header;
                                            return $hdr && !$hdr->deleted_st && $hdr->status_cd === 'COMPLETED' && $hdr->tindakan_cd === 'REPLACE' && in_array($hdr->replace_status, ['OPEN', 'PARTIAL'], true) && max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0)) > 0.0001;
                                        });
                                        $openReplaceQty = (float) $openReplaceReturs->sum(fn($rd) => max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0)));
                                        $openReplaceReturNos = $openReplaceReturs->map(fn($rd) => $rd->header?->retur_no)->filter()->unique()->values()->all();
                                    @endphp
                                    <option value="{{ $p->po_id }}"
                                            data-komoditas="{{ implode(',', $poCats) }}"
                                            data-supplier-id="{{ $p->supplier_id }}"
                                            data-gudang-id="{{ $p->gudang_id }}"
                                            data-search="{{ strtolower($p->po_no . ' ' . ($p->supplier?->supplier_nm ?? '') . ' ' . $itemNames . ' ' . implode(' ', $openReplaceReturNos)) }}"
                                            {{ $isSelectedPo ? 'selected' : '' }}>
                                        {{ $p->po_no }} &bull; {{ $p->supplier?->supplier_nm }} ({{ $itemNames ?: 'Item Minyak' }} - Sisa: {{ number_format($totalSisa, 0, ',', '.') }})@if($openReplaceQty > 0) [Pengganti Retur: {{ implode(', ', $openReplaceReturNos) }} &bull; Sisa: {{ number_format($openReplaceQty, 0, ',', '.') }}]@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                <label class="qc-field-label">Gudang Bongkar <span style="color:#ef4444;">*</span></label>
                                <span id="badgeLockGudang" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                            </div>
                            <select name="gudang_id" id="gudangSelect" class="form-control" required style="font-size: 0.85rem; font-weight: 700; width: 100%; box-sizing: border-box;">
                                @foreach ($gudangs as $g)
                                    <option value="{{ $g->gudang_id }}" {{ old('gudang_id', $qc->gudang_id ?? ($selectedPo?->gudang_id ?? auth()->user()?->gudang_id)) == $g->gudang_id ? 'selected' : '' }}>
                                        {{ $g->display_name ?? $g->gudang_nm }} @if(!empty($g->tipe_gudang_cd) && $g->tipe_gudang_cd !== 'Pusat') ({{ $g->tipe_gudang_cd }}) @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- 2. NO. DO (SURAT JALAN) & TANGGAL DATANG (ANTI-OVERFLOW) --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">No. DO (Surat Jalan)</label>
                            </div>
                            <input type="text" name="surat_jalan_supplier" id="inputSuratJalanSupplier" class="form-control" placeholder="Contoh: DO-SAM/001" value="{{ old('surat_jalan_supplier', $qc->surat_jalan_supplier ?? ($qc->nomor_do ?? '')) }}" style="font-weight: 700; width: 100%; box-sizing: border-box;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%; box-sizing: border-box;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center; width: 100%; box-sizing: border-box;">
                                <label class="qc-field-label">Tanggal Datang</label>
                                <button type="button" onclick="setCurrentDateTime()" style="background: none; border: none; color: #334155; font-size: 0.72rem; font-weight: 800; cursor: pointer; padding: 0;">Sekarang</button>
                            </div>
                            <div style="width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden;">
                                <input type="datetime-local" name="tgl_periksa" id="inputTglDatang" class="form-control" data-has-old="{{ (old('tgl_periksa') || ($isEdit && $qc?->tgl_periksa)) ? '1' : '0' }}" value="{{ old('tgl_periksa', $qc?->tgl_periksa ? $qc->tgl_periksa->format('Y-m-d\TH:i') : now()->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" style="font-weight: 700; width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; margin: 0 !important; display: block !important; -webkit-appearance: none; appearance: none;">
                            </div>
                        </div>
                    </div>

                    {{-- 3. MITRA VENDOR / SUPPLIER, PO ITEM SELECTOR & BAHAN BAKU --}}
                    <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem; display: flex; flex-direction: column; gap: 0.75rem; width: 100%; box-sizing: border-box;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                <label class="qc-field-label" style="font-weight: 800; color: #0f172a;">
                                    Mitra Supplier / Produsen Minyak <span style="color:#ef4444;">*</span>
                                </label>
                                <span id="badgeLockSupplier" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                            </div>
                            <select name="supplier_id" id="supplierSelect" class="form-control" required onchange="onSupplierSelected(this)" style="font-weight: 700; font-size: 0.85rem;">
                                <option value="">-- Pilih Mitra Supplier / Produsen Minyak --</option>
                                @foreach ($minyakSuppliers as $s)
                                    @php
                                        $jenisCd = $s->jenisSupplier?->jenis_supplier_cd ?: (str_starts_with($s->supplier_cd, 'SKG-') ? 'RAW' : 'BP');
                                        $isPetani = ($jenisCd === 'RAW' || str_starts_with($s->supplier_cd, 'SKG-'));
                                    @endphp
                                    <option value="{{ $s->supplier_id }}"
                                            data-supplier-nm="{{ $s->supplier_nm }}"
                                            data-supplier-cd="{{ $s->supplier_cd }}"
                                            data-jenis-cd="{{ $jenisCd }}"
                                            data-is-petani="{{ $isPetani ? '1' : '0' }}"
                                            {{ old('supplier_id', $qc->supplier_id ?? $selectedPo?->supplier_id) == $s->supplier_id ? 'selected' : '' }}>
                                        {{ $s->supplier_nm }} ({{ $s->supplier_cd }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @include('gudang.qc.partials.common.retur-replace-field')

                        {{-- SELECTOR ITEM BARANG DARI PO --}}
                        <input type="hidden" name="podtl_id" id="inputSelectedPodtlId" value="{{ old('podtl_id', $firstDetail?->podtl_id) }}">
                        <div id="boxPoItemsSelector" style="display: none; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem; width: 100%; box-sizing: border-box;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.35rem;">
                                <label style="font-size: 0.8rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                                    <span>Item Minyak dalam PO (<span id="countPoItemsBadge">0</span> Item):</span>
                                </label>
                                <span style="font-size: 0.68rem; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 6px;">
                                    1 Dokumen per Item
                                </span>
                            </div>
                            <div id="poItemsCardsList" class="po-items-list-grid">
                                {{-- Di-render secara dinamis oleh JS saat PO dipilih --}}
                            </div>
                        </div>

                        {{-- NAMA BAHAN BAKU --}}
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                <label class="qc-field-label" style="font-weight: 800; color: #0f172a;">
                                    Nama Bahan Baku <span style="color:#ef4444;">*</span>
                                </label>
                                <span id="badgeLockBarang" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                            </div>
                            <select name="minyak_barang_id" id="minyakBarangSelect" class="form-control" style="font-weight: 700;" onchange="if(typeof syncNamaRmFromSelect === 'function') syncNamaRmFromSelect(this); onMinyakBarangChanged(this);">
                                @foreach ($minyakBarangs as $b)
                                    @php
                                        $satNm = $b->satuanDasar?->satuan_nm ?? ($b->satuanDasar?->satuan_cd ?? 'KG');
                                        $satCd = strtoupper($b->satuanDasar?->satuan_cd ?? 'KG');
                                        $selectedBarangId = old('minyak_barang_id', $firstDetail?->barang_id);
                                        $isSelectedBarang = $selectedBarangId ? ($selectedBarangId == $b->barang_id) : (stripos($b->barang_nm, 'sawit') !== false || $loop->first);
                                    @endphp
                                    <option value="{{ $b->barang_id }}"
                                            data-nama="{{ $b->barang_nm }}"
                                            data-satuan="{{ $satNm }}"
                                            data-satuan-cd="{{ $satCd }}"
                                            {{ $isSelectedBarang ? 'selected' : '' }}>
                                        {{ $b->barang_nm }} ({{ $b->barang_cd }}) &bull; Satuan: {{ $satNm }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="minyak_satuan" id="inputMinyakSatuan" value="{{ $defaultSatuan }}">
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Negara Produsen</label>
                            </div>
                            <input type="text" name="negara_produsen" class="form-control" value="{{ old('negara_produsen', $qc->negara_produsen ?? 'Indonesia') }}" style="font-weight: 700;">
                        </div>
                        <input type="hidden" name="nama_produsen" id="namaProdusenInput" value="{{ old('nama_produsen', $qc->nama_produsen ?? ($qc->supplier?->supplier_nm ?? '')) }}">
                    </div>

                    {{-- 4. NAMA JENIS SPESIFIKASI & ARMADA --}}
                    <div class="form-group" style="margin-bottom: 0;">
                        <div class="qc-field-header">
                            <label class="qc-field-label">Nama Jenis (Spesifikasi Fraksi / Grade)</label>
                        </div>
                        <input type="text" name="nama_jenis" id="namaJenisInput" list="listMinyakJenisPage" class="form-control" placeholder="RBD Palm Olein CP8 / Curah Sawit" value="{{ old('nama_jenis', $qc->nama_jenis ?? 'RBD Palm Olein / Curah Sawit') }}" oninput="if (document.getElementById('minyakNamaJenisInput')) document.getElementById('minyakNamaJenisInput').value = this.value;" style="font-weight: 700;">
                        <datalist id="listMinyakJenisPage">
                            <option value="RBD Palm Olein (CP8)">
                            <option value="RBD Palm Olein (CP10)">
                            <option value="Minyak Curah Kelapa Sawit">
                            <option value="Minyak Kelapa (RBD CNO)">
                            <option value="Minyak Sawit Super (Filma)">
                            <option value="Minyak Sawit Jerigen Sania">
                        </datalist>
                    </div>

                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Plat Truk / Tangki</label>
                            </div>
                            <input type="text" name="plat_nomor_truk" class="form-control" placeholder="Contoh: B 9876 XYZ" value="{{ old('plat_nomor_truk', $qc->plat_nomor_truk ?? '') }}" style="text-transform: uppercase; font-weight: 800;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Nama Sopir</label>
                            </div>
                            <input type="text" name="sopir_nama" class="form-control" placeholder="Nama pengemudi" value="{{ old('sopir_nama', $qc->sopir_nama ?? '') }}">
                        </div>
                    </div>

                    {{-- 5. SUBCARD: KUANTITAS & VERIFIKASI TIMBANGAN --}}
                    <div class="minyak-subcard">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                            <span class="qc-subcard-title">KUANTITAS &amp; VERIFIKASI TIMBANGAN</span>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                <div class="satuan-toggle-pills" id="satuanToggleGroup">
                                    <button type="button" class="btn-satuan-pill {{ $defaultSatuan !== 'Liter' ? 'active' : '' }}" id="pillSatuan_KG" onclick="setMinyakSatuan('KG')">
                                        <span class="pill-text">KG</span>
                                    </button>
                                    <button type="button" class="btn-satuan-pill {{ $defaultSatuan === 'Liter' ? 'active' : '' }}" id="pillSatuan_LITER" onclick="setMinyakSatuan('Liter')">
                                        <span class="pill-text">Liter</span>
                                    </button>
                                </div>
                                <span id="badgeSelisihTimbangan" style="display: none; font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 6px;"></span>
                            </div>
                        </div>

                        <div class="qc-grid-2col">
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah Surat Jalan (<span class="label-satuan-text">{{ $defaultSatuan }}</span>)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0" inputmode="decimal" name="jumlah_surat_jalan" id="inputJumlahSJ" class="form-control font-mono" placeholder="16000" value="{{ old('jumlah_surat_jalan', $isEdit ? (float)($qc->jumlah_surat_jalan ?? $firstDetail?->qty_timbang_gross ?? 0) : '') }}" oninput="syncMinyakQuantity('sj')" style="font-weight: 800;">
                                    <span class="input-suffix-text suffix-satuan-text">{{ $defaultSatuan === 'Liter' ? 'L' : 'KG' }}</span>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah di Pabrik (<span class="label-satuan-text">{{ $defaultSatuan }}</span>)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0" inputmode="decimal" name="jumlah_di_pabrik" id="inputJumlahPabrik" class="form-control font-mono" placeholder="15985" value="{{ old('jumlah_di_pabrik', $isEdit ? (float)($qc->jumlah_di_pabrik ?? $firstDetail?->qty_timbang_gross ?? 0) : '') }}" oninput="syncMinyakQuantity('pabrik')" style="font-weight: 800;">
                                    <span class="input-suffix-text suffix-satuan-text">{{ $defaultSatuan === 'Liter' ? 'L' : 'KG' }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Jumlah Sampel QC Diambil & Netto Real-Time --}}
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 0.25rem; border-top: 1px dashed #cbd5e1; padding-top: 0.45rem; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="font-size: 0.8rem; font-weight: 800; color: #1e293b;">Sampel QC Diambil:</span>
                                <div class="input-suffix-wrap" style="max-width: 120px;">
                                    <input type="number" step="1" min="0" inputmode="numeric" name="jumlah_sample_gr" class="form-control font-mono" placeholder="500" value="{{ old('jumlah_sample_gr', $isEdit ? (float)($qc->jumlah_sample_gr ?? 500) : 500) }}" style="text-align: right; font-weight: 900; color: #0f172a; height: 38px !important; min-height: 38px !important;">
                                    <span class="input-suffix-text">gr</span>
                                </div>
                            </div>
                            <span id="labelSubcardNetto" class="font-mono" style="font-size: 0.8rem; font-weight: 800; color: #15803d;">Netto: 0,00 {{ $defaultSatuan }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD 2: HALAL & HIGIENE TRANSPORTASI --}}
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge">2</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Halal &amp; Higiene Transportasi</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Sistem Jaminan Halal (SJH) &amp; CCP Titik Kritis</span>
                        </div>
                    </div>
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #334155;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 0.85rem; width: 100%; box-sizing: border-box;">
                    {{-- ITEM 1: KONDISI TRANSPORTASI --}}
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 800; color: #0f172a; margin-bottom: 0.45rem;">
                            1. Kondisi Transportasi (Truk Tangki / Kontainer)
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <label class="transport-radio-card {{ $bebasCemaranVal == 1 ? 'active' : '' }}" id="cardTransportBebas">
                                <input type="radio" name="bebas_cemaran_st" value="1" {{ $bebasCemaranVal == 1 ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Tidak ada cemaran, Najis / Kotoran</div>
                                    <div class="transport-card-desc">Truk bersih, segel utuh, tidak berbau asing</div>
                                </div>
                            </label>

                            <label class="transport-radio-card is-danger {{ $bebasCemaranVal == 0 ? 'active' : '' }}" id="cardTransportCemar">
                                <input type="radio" name="bebas_cemaran_st" value="0" {{ $bebasCemaranVal == 0 ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Ada cemaran / Kotor / Najis</div>
                                    <div class="transport-card-desc">Ditemukan indikasi kontaminasi pada armada</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- ITEM 2: DIANGKUT BERSAMA DENGAN BARANG HARAM? --}}
                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">2. Apakah barang tersebut diangkut bersama dengan barang haram?</div>
                                <div class="halal-qa-sub">Persyaratan mutlak integrasi logistik halal</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $angkutHaramVal == 0 ? 'active ok' : '' }}" id="btnHaramTidak" onclick="setHalalToggle('angkut_barang_haram', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $angkutHaramVal == 1 ? 'active danger' : '' }}" id="btnHaramYa" onclick="setHalalToggle('angkut_barang_haram', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="angkut_barang_haram_st" id="input_angkut_barang_haram" value="{{ $angkutHaramVal }}">
                        </div>
                        <input type="text" name="komentar_transportasi" class="form-control" placeholder="Komentar : -" value="{{ old('komentar_transportasi', $qc->komentar_transportasi ?? '') }}" style="font-size: 0.85rem;">
                    </div>

                    {{-- ITEM 3: TERDAFTAR & DISETUJUI OLEH LPPOM MUI/BPJPH? --}}
                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">3. Apakah bahan tersebut terdaftar &amp; disetujui oleh LPPOM MUI/BPJPH?</div>
                                <div class="halal-qa-sub">Cek daftar bahan approved list</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $terdaftarLppomVal == 0 ? 'active danger' : '' }}" id="btnLppomTidak" onclick="setHalalToggle('terdaftar_lppom', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $terdaftarLppomVal == 1 ? 'active ok' : '' }}" id="btnLppomYa" onclick="setHalalToggle('terdaftar_lppom', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="terdaftar_lppom_st" id="input_terdaftar_lppom" value="{{ $terdaftarLppomVal }}">
                        </div>
                        <input type="text" name="komentar_lppom" class="form-control" placeholder="Komentar : -" value="{{ old('komentar_lppom', $qc->komentar_lppom ?? '') }}" style="font-size: 0.85rem;">
                    </div>

                    {{-- ITEM 4: MEMPUNYAI SERTIFIKAT HALAL? --}}
                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">4. Apakah barang tersebut mempunyai sertifikat halal?</div>
                                <div class="halal-qa-sub">Dokumen sertifikat halal resmi</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $adaSertifikatVal == 0 ? 'active danger' : '' }}" id="btnSertifikatTidak" onclick="setHalalToggle('ada_sertifikat', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $adaSertifikatVal == 1 ? 'active ok' : '' }}" id="btnSertifikatYa" onclick="setHalalToggle('ada_sertifikat', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="ada_sertifikat_halal_st" id="input_ada_sertifikat" value="{{ $adaSertifikatVal }}">
                        </div>
                        <input type="text" name="komentar_sertifikat" class="form-control" placeholder="Komentar : -" value="{{ old('komentar_sertifikat', $qc->komentar_sertifikat ?? '') }}" style="font-size: 0.85rem;">
                    </div>

                    {{-- ITEM 5: SERTIFIKAT HALAL MASIH BERLAKU? --}}
                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">5. Apakah sertifikat halal barang tersebut masih berlaku?</div>
                                <div class="halal-qa-sub">Validitas status aktif sertifikat</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $sertifikatBerlakuVal == 0 ? 'active danger' : '' }}" id="btnBerlakuTidak" onclick="setHalalToggle('sertifikat_berlaku', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $sertifikatBerlakuVal == 1 ? 'active ok' : '' }}" id="btnBerlakuYa" onclick="setHalalToggle('sertifikat_berlaku', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="sertifikat_halal_berlaku_st" id="input_sertifikat_berlaku" value="{{ $sertifikatBerlakuVal }}">
                        </div>
                        <input type="text" name="komentar_berlaku" class="form-control" placeholder="Komentar : -" value="{{ old('komentar_berlaku', $qc->komentar_berlaku ?? '') }}" style="font-size: 0.85rem;">
                    </div>
                </div>
            </div>
        </div>

        {{-- ========================================================================= --}}
        {{-- TAHAP 2: PEMERIKSAAN PARAMETER & MUTU KHUSUS MINYAK GORENG               --}}
        {{-- ========================================================================= --}}
        <div id="qcSection2" style="display: none; flex-direction: column; gap: 1rem;">
            @include('gudang.qc.partials.minyak.form-minyak')
        </div>

        {{-- FLOATING ACTION DOCK UNTUK MOBILE (STICKY THUMB ZONE) --}}
        <div class="qc-form-floating-dock" id="qcFloatingDock">
            <button type="button" class="btn-dock-back" id="dockBtnBack" style="display: none;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span id="dockBackText">Kembali</span>
            </button>
            <button type="button" class="btn-dock-next btn-primary-state" id="dockBtnNext">
                <span id="dockNextText">Lanjut ke 2. Mutu Minyak &amp; FFA</span>
                <svg id="dockNextIcon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>

        {{-- FULLSCREEN LOADING OVERLAY --}}
        <div id="qcSubmitOverlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.72); z-index: 999999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div style="background: #ffffff; padding: 1.75rem 2rem; border-radius: 16px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25); max-width: 320px; margin: 1rem; width: 90%;">
                <div style="width: 48px; height: 48px; border: 4px solid #e2e8f0; border-top-color: var(--qc-module-accent, #b45309); border-radius: 50%; animation: qcSpin 0.8s linear infinite; margin: 0 auto 1.15rem;"></div>
                <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a; margin-bottom: 0.4rem;" id="overlayTitle">{{ $isEdit ? 'Memperbarui Data QC Minyak...' : 'Menyimpan Data QC Minyak...' }}</div>
                <div style="font-size: 0.8rem; color: #64748b; line-height: 1.45;">Sedang memproses inspeksi mutu minyak &amp; meneruskan ke gudang. Mohon tunggu.</div>
            </div>
        </div>
    </form>
</div>

@php
    $poListData = $minyakPos->mapWithKeys(function ($p) use ($getPoCommodities, $classifyBarang) {
        return [
            $p->po_id => [
                'po_id'       => $p->po_id,
                'po_no'       => $p->po_no,
                'supplier_id' => $p->supplier_id,
                'supplier_nm' => $p->supplier?->supplier_nm,
                'gudang_id'   => $p->gudang_id,
                'komoditas'   => $getPoCommodities($p),
                'items'       => $p->details->filter(function ($d) use ($classifyBarang) {
                    return $classifyBarang($d->barang?->barang_nm, $d->barang?->barang_cd) === 'MINYAK';
                })->map(function ($d) {
                    $pesanQty = (float) $d->pesan_qty;
                    $terimaQty = (float) $d->terima_qty;
                    $qcTestedQty = (float) $d->qc_tested_qty;
                    $sisaBelumQc = max(0, $pesanQty - max($terimaQty, $qcTestedQty));
                    $isSelesaiQc = $sisaBelumQc <= 0 || ($terimaQty >= $pesanQty);
                    $qcStatus = $isSelesaiQc ? 'SELESAI' : ($qcTestedQty > 0 ? 'SEBAGIAN' : 'BELUM');

                    return [
                        'podtl_id'       => $d->podtl_id,
                        'barang_id'      => $d->barang_id,
                        'barang_nm'      => $d->barang?->barang_nm,
                        'satuan'         => $d->barang?->satuanDasar?->satuan_nm ?? ($d->barang?->satuanDasar?->satuan_cd ?? 'KG'),
                        'satuan_cd'      => strtoupper($d->barang?->satuanDasar?->satuan_cd ?? 'KG'),
                        'pesan_qty'      => $pesanQty,
                        'terima_qty'     => $terimaQty,
                        'sisa_qty'       => max(0, $pesanQty - $terimaQty),
                        'qc_tested_qty'  => $qcTestedQty,
                        'sisa_belum_qc'  => $sisaBelumQc,
                        'qc_status'      => $qcStatus,
                        'is_selesai_qc'  => $isSelesaiQc,
                    ];
                })->values(),
            ]
        ];
    });
@endphp

@push('scripts')
    <script>
        window.qcConfig = {
            isEdit: {{ $isEdit ? 'true' : 'false' }},
            editQcId: {{ $isEdit ? $qc->qc_id : 'null' }},
            editQcItem: @if($isEdit && $firstDetail) {
                qcdtl_id: {{ $firstDetail->qcdtl_id }},
                podtl_id: {{ $firstDetail->podtl_id ?: 'null' }},
                barang_id: '{{ $firstDetail->barang_id }}',
                gross: {{ (float) ($firstDetail->qty_timbang_gross ?? 0) }},
                reject: {{ (float) ($firstDetail->qty_reject ?? 0) }},
                netto: {{ (float) ($firstDetail->qty_netto_lolos ?? 0) }},
                status_raw_material: '{{ $firstDetail->status_raw_material ?? "OK" }}',
                tipe_wadah_minyak: '{{ $firstDetail->tipe_wadah_minyak ?? "TANGKI" }}',
                kondisi_tangki_jerigen: '{{ $firstDetail->kondisi_tangki_jerigen ?? "OK" }}',
                ffa_coa: {{ $firstDetail->ffa_coa !== null ? (float) $firstDetail->ffa_coa : 'null' }},
                ffa_qc: {{ $firstDetail->ffa_qc !== null ? (float) $firstDetail->ffa_qc : 'null' }},
                minyak_jernih_st: {{ $firstDetail->minyak_jernih_st ? 'true' : 'false' }},
                tangki_bersih_st: {{ $firstDetail->tangki_bersih_st ? 'true' : 'false' }},
                kesimpulan_qc: '{{ $qc->status_qc === "DITOLAK_TOTAL" ? "TOLAK" : "TERIMA" }}'
            } @else null @endif,
            poList: {!! json_encode($poListData) !!},
            initialKomoditas: 'MINYAK'
        };
        window.appConfig = {
            poListData: {!! json_encode($poListData) !!}
        };
        window.poDataMap = window.qcConfig.poList;
    </script>
    <script src="{{ asset('js/gudang/qc/minyak/minyak.js') }}?v={{ filemtime(public_path('js/gudang/qc/minyak/minyak.js')) }}"></script>
    <script src="{{ asset('js/gudang/qc/minyak/minyak-create.js') }}?v={{ filemtime(public_path('js/gudang/qc/minyak/minyak-create.js')) }}"></script>
    <script src="{{ asset('js/gudang/qc/mobile/qc-po-sync.js') }}?v={{ filemtime(public_path('js/gudang/qc/mobile/qc-po-sync.js')) }}"></script>
@endpush
@endsection
