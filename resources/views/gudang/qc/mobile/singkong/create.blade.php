@extends('layouts.qc-mobile')

@php
    $qc = $qc ?? null;
    $isEdit = !empty($qc?->qc_id);
    $firstDetail = $isEdit ? $qc->details->first() : null;
    $pageTitle = $isEdit ? 'Koreksi Sampling Singkong: ' . $qc->qc_no . ' - PT Mirasa' : 'Sampling Mutu Singkong - PT Mirasa';
@endphp

@section('title', $pageTitle)
@if ($isEdit)
    @section('hide_bottom_nav', '1')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-form.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-create.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/singkong/singkong.css') }}?v={{ filemtime(public_path('css/gudang/qc/singkong/singkong.css')) }}">
@endpush

@section('content')
@php
    $classifyBarang = function ($nm, $cd) {
        $nm = strtoupper($nm ?? '');
        $cd = strtoupper($cd ?? '');
        if (str_contains($nm, 'SINGKONG') || str_starts_with($cd, 'BB-SK') || str_contains($nm, 'UBI') || str_contains($nm, 'OPAK') || str_contains($nm, 'PUYUR') || str_starts_with($cd, 'BB-OP') || str_starts_with($cd, 'BB-PY') || str_starts_with($cd, 'BB-')) {
            return 'SINGKONG';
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

    $backDetailUrl = $isEdit ? route('qc.inbound.show', [$qc->qc_id, 'view' => 'mobile']) : route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'SINGKONG']);
@endphp

<div style="max-width: 880px; margin: 0 auto; padding-bottom: 2rem; width: 100%; box-sizing: border-box;">
    {{-- 1. HEADER CARD MOBILE SINGKONG (MODERN MINIMALIS ENTERPRISE) --}}
    <div class="qc-header-card">
        <div class="qc-header-content">
            <div class="qc-header-main">
                <div class="qc-header-badges">
                    <span class="qc-kicker-badge" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $isEdit ? 'KOREKSI HASIL SAMPLING • SINGKONG' : 'KENDALI MUTU INBOUND • SINGKONG' }}
                    </span>
                    <span id="badgeDocNo" class="qc-doc-badge">
                        No. Dok: MFI/HACCP-04/FRM-03/048/VIII/2021
                    </span>
                </div>
                <h1 id="titleFormHaccp" class="qc-header-title">
                    {{ $isEdit ? 'Koreksi Tiket #' . $qc->qc_no : 'Sampling Mutu Singkong' }}
                </h1>
                <p id="descFormHaccp" class="qc-header-sub">
                    @if ($isEdit)
                        Koreksi Hasil Pengujian Standar HACCP MFI &bull; Dibuat pada {{ $qc->created_at?->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') }} WIB
                    @else
                        Standar HACCP MFI/HACCP-04/FRM-03/048/VIII/2021 &bull; Checklist Kebeterimaan Singkong (Pengujian I &amp; II)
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
                        <span>Batal ke Detail</span>
                    </a>
                @else
                    <a href="{{ route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'SINGKONG']) }}" class="btn-qc-outline primary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        <span>Riwayat Singkong</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- 2. SELECTOR 7 KOMODITAS (HANYA DITAMPILKAN PADA MODE INPUT BARU) --}}
    @if (!$isEdit)
    <div class="qc-komoditas-bar">
        <div class="qc-komoditas-label" style="display: flex; align-items: center; gap: 0.4rem;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            <span>PILIH JENIS BAHAN DATANG:</span>
        </div>
        <div class="qc-komoditas-pills">
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'SINGKONG']) }}" class="komoditas-pill active" id="btnKomoditas_SINGKONG">
                Singkong
            </a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'MINYAK']) }}" class="komoditas-pill" id="btnKomoditas_MINYAK">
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

    {{-- 3. PILIH TAHAP PENGUJIAN QC SINGKONG (PENGUJIAN 1 ATAU PENGUJIAN 2) --}}
    <div id="groupTahapPengujian" class="qc-tahap-card">
        <div class="qc-tahap-header">
            <div class="qc-tahap-title-wrap">
                <div class="qc-tahap-icon-wrap">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                </div>
                <div>
                    <h3 class="qc-tahap-title">Tahap Pengujian Singkong</h3>
                    <p class="qc-tahap-desc">Pilih alur inspeksi penerimaan muatan bak truk</p>
                </div>
            </div>
            <span id="labelTahapBadge" class="qc-tahap-status-badge {{ ($defaultTahap ?? 'PENGUJIAN_1') === 'PENGUJIAN_2' ? 'tahap-2' : 'tahap-1' }}">
                {{ ($defaultTahap ?? 'PENGUJIAN_1') === 'PENGUJIAN_2' ? 'Pengujian 2 (Lanjutan)' : 'Pengujian 1 (Awal)' }}
            </span>
        </div>

        <div class="qc-tahap-grid">
            <button type="button" onclick="selectTahapUji('PENGUJIAN_1')" class="qc-tahap-btn {{ ($defaultTahap ?? 'PENGUJIAN_1') !== 'PENGUJIAN_2' ? 'active' : '' }}" id="btnTahap_1">
                <div class="qc-tahap-btn-icon-box">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h11v8H3V9zm11 2h4l3 3v3h-7v-6z"/></svg>
                </div>
                <div class="qc-tahap-btn-content">
                    <div class="qc-tahap-btn-name">PENGUJIAN 1</div>
                    <div class="qc-tahap-btn-sub">Awal Kedatangan (Setengah Bak 1)</div>
                </div>
            </button>
            <button type="button" onclick="selectTahapUji('PENGUJIAN_2')" class="qc-tahap-btn {{ ($defaultTahap ?? 'PENGUJIAN_1') === 'PENGUJIAN_2' ? 'active' : '' }}" id="btnTahap_2">
                <div class="qc-tahap-btn-icon-box">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                </div>
                <div class="qc-tahap-btn-content">
                    <div class="qc-tahap-btn-name">PENGUJIAN 2</div>
                    <div class="qc-tahap-btn-sub">Lanjutan (Bongkar Tuntas Sisa Bak)</div>
                </div>
            </button>
        </div>

        <div id="descTahapUji" class="qc-tahap-info">
            @if (($defaultTahap ?? 'PENGUJIAN_1') === 'PENGUJIAN_2')
                <strong>Pengujian 2:</strong> Pengujian lanjutan setelah setengah bak diturunkan. Petugas mengambil sampel gabungan ~7 kg dari lapisan dalam/bawah bak untuk verifikasi sebelum bongkar tuntas.
            @else
                <strong>Pengujian 1:</strong> Pengujian awal saat truk singkong tiba di pos penerimaan (sebelum bongkar muatan). Sampel gabungan ~7 kg diambil dari bak belakang, tengah, dan depan.
            @endif
        </div>

        {{-- AUTO-FILL DARI KEDATANGAN PENGUJIAN 1 (KHUSUS PENGUJIAN 2) --}}
        <div id="wrapPendingP1" class="qc-pending-p1-wrap" style="display: {{ ($defaultTahap ?? 'PENGUJIAN_1') === 'PENGUJIAN_2' ? 'block' : 'none' }}; margin-top: 0.85rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.3rem;">
                <label style="font-size: 0.775rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h11v8H3V9zm11 2h4l3 3v3h-7v-6z"/></svg>
                    <span>Pilih Truk Kedatangan Hari Ini (Otomatis Isi Data Armada &amp; PO):</span>
                </label>
                <span style="font-size: 0.7rem; font-weight: 700; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 4px;">
                    {{ isset($pendingPengujian1) ? $pendingPengujian1->count() : 0 }} Truk Siap Uji 2
                </span>
            </div>
            <select id="selectPendingP1" class="form-control" style="font-size: 0.85rem; font-weight: 600;" onchange="onSelectPendingArrival(this)">
                <option value="">-- Input Bebas (Bukan dari Kedatangan Sebelumnya) --</option>
                @if(isset($pendingPengujian1))
                    @foreach($pendingPengujian1 as $p1)
                        @php
                            $firstDtl = $p1->details->first();
                            $p1Data = [
                                'qc_id'        => $p1->qc_id,
                                'qc_no'        => $p1->qc_no,
                                'po_id'        => $p1->po_id,
                                'supplier_id'  => $p1->supplier_id,
                                'gudang_id'    => $p1->gudang_id,
                                'plat'         => $p1->plat_nomor_truk,
                                'sopir'        => $p1->sopir_nama,
                                'sj'           => $p1->surat_jalan_supplier,
                                'do'           => $p1->nomor_do,
                                'batch_no'     => $p1->batch_no,
                                'lokasi_panen' => $p1->lokasi_panen,
                                'umur_singkong'=> $p1->umur_singkong_bln,
                                'tgl_panen'    => $p1->tgl_panen ? $p1->tgl_panen->format('Y-m-d') : null,
                                'nama_jenis'   => $p1->nama_jenis,
                                'sj_qty'       => (float) ($p1->jumlah_surat_jalan ?: ($firstDtl?->qty_timbang_gross ?: $p1->jumlah_di_pabrik)),
                                'pabrik_qty'   => (float) $p1->jumlah_di_pabrik,
                                'barang_id'    => $firstDtl?->barang_id,
                                'grade_cd'     => $firstDtl?->grade_cd ?? 'A',
                                'gross'        => (float) ($firstDtl?->qty_timbang_gross ?? $p1->jumlah_di_pabrik),
                                'refraksi'     => (float) ($firstDtl?->refraksi_persen ?? 0),
                                'reject'       => (float) ($firstDtl?->qty_reject ?? 0),
                                'netto'        => (float) ($firstDtl?->qty_netto_lolos ?? 0),
                            ];
                            $optSjQty = (float) $p1->jumlah_surat_jalan;
                            $optGross = (float) ($firstDtl?->qty_timbang_gross ?? $p1->jumlah_di_pabrik);
                            $optIsFull = ($optSjQty > 0 && $optGross >= $optSjQty);
                            $optSisa = max(0, $optSjQty - $optGross);
                        @endphp
                        <option value="{{ $p1->qc_id }}"
                            data-json="{{ json_encode($p1Data) }}"
                            {{ ($parentQc && $parentQc->qc_id == $p1->qc_id) ? 'selected' : '' }}>
                            #{{ $p1->qc_no }} &bull; {{ $p1->supplier?->supplier_nm }} &bull; Plat {{ $p1->plat_nomor_truk ?: '-' }} 
                            @if($optIsFull)
                                [Sudah Turun Penuh {{ number_format($optGross, 0, ',', '.') }} kg / Sisa 0 kg]
                            @elseif($optSjQty > 0)
                                [SJ: {{ number_format($optSjQty, 0, ',', '.') }} kg &bull; Sisa: {{ number_format($optSisa, 0, ',', '.') }} kg]
                            @else
                                [Uji 1: {{ number_format($optGross, 0, ',', '.') }} kg]
                            @endif
                        </option>
                    @endforeach
                @endif
            </select>

            <div id="bannerSelectedP1" style="display: {{ $parentQc ? 'flex' : 'none' }}; align-items: center; justify-content: space-between; gap: 0.5rem; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.65rem 0.85rem; margin-top: 0.65rem;">
                <div style="font-size: 0.775rem; color: #334155; font-weight: 700; display: flex; align-items: center; gap: 0.35rem;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    <span>Terhubung Kedatangan Pengujian 1: </span>
                    <span id="labelSelectedP1Desc" style="color: #0f172a; font-weight: 800;">
                        @if($parentQc)
                            #{{ $parentQc->qc_no }} &bull; {{ $parentQc->supplier?->supplier_nm }} &bull; Plat {{ $parentQc->plat_nomor_truk ?: '-' }}
                        @endif
                    </span>
                </div>
                <button type="button" onclick="clearSelectedPendingArrival()" style="background: none; border: none; color: #64748b; font-size: 0.75rem; font-weight: 800; cursor: pointer;">
                    Lepas
                </button>
            </div>
        </div>
    </div>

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

    {{-- 4. STEP / TAB SWITCHER FOR MOBILE (3 TAB LENGKAP SINGKONG - MINIMALIS 48PX) --}}
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; margin-bottom: 1rem;" id="qcTabNav">
        <button type="button" class="btn active-tab-btn" id="tabBtn1" onclick="switchQcTab(1, true)" style="border-radius: 10px; font-size: 0.825rem; font-weight: 800; padding: 0.75rem 0.5rem; text-align: center; border: 1.5px solid #0f172a; background: #0f172a; color: #ffffff; cursor: pointer; min-height: 48px; display: flex; align-items: center; justify-content: center; gap: 0.35rem; transition: all 0.15s ease;">
            <span>1. Dokumen &amp; Armada</span>
        </button>
        <button type="button" class="btn" id="tabBtn2" onclick="switchQcTab(2, true)" style="border-radius: 10px; font-size: 0.825rem; font-weight: 700; padding: 0.75rem 0.5rem; text-align: center; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; min-height: 48px; display: flex; align-items: center; justify-content: center; gap: 0.35rem; transition: all 0.15s ease;">
            <span>2. Fisik &amp; Diameter</span>
        </button>
        <button type="button" class="btn" id="tabBtn3" onclick="switchQcTab(3, true)" style="border-radius: 10px; font-size: 0.825rem; font-weight: 700; padding: 0.75rem 0.5rem; text-align: center; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; min-height: 48px; display: flex; align-items: center; justify-content: center; gap: 0.35rem; transition: all 0.15s ease;">
            <span>3. Uji Rasa &amp; Disposisi</span>
        </button>
    </div>

    @php
        $formAction = $isEdit ? route('qc.inbound.update', $qc->qc_id) : route('qc.inbound.store');
    @endphp

    <form action="{{ $formAction }}" method="POST" id="qcForm" style="display: flex; flex-direction: column; gap: 1.25rem;">
        @csrf
        @if ($isEdit)
            @method('PUT')
            <input type="hidden" name="qc_id" id="qcIdInput" value="{{ $qc->qc_id }}">
            <input type="hidden" name="ref" value="{{ request('ref', 'detail') }}">
        @endif
        <input type="hidden" name="form_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="view" value="mobile">
        <input type="hidden" name="kategori_barang" id="kategoriBarangInput" value="SINGKONG">
        <input type="hidden" name="status_uji_goreng" id="statusUjiGorengInput" value="SELESAI">
        <input type="hidden" name="tahap_uji" id="tahapUjiInput" value="{{ old('tahap_uji', $qc->tahap_uji ?? ($defaultTahap ?? 'PENGUJIAN_1')) }}">
        <input type="hidden" name="parent_qc_id" id="parentQcIdInput" value="{{ old('parent_qc_id', $qc->parent_qc_id ?? $parentQc?->qc_id) }}">
        <input type="hidden" name="batch_no" id="batchNoInput" value="{{ old('batch_no', $qc->batch_no ?? $parentQc?->batch_no) }}">

        {{-- ========================================================================= --}}
        {{-- TAHAP 1: DOKUMEN KEDATANGAN, TRANSPORTASI & AUDIT HALAL                    --}}
        {{-- ========================================================================= --}}
        <div id="qcSection1" style="display: flex; flex-direction: column; gap: 1rem;">
            {{-- WIDGET WAKTU INSPEKSI LAPANGAN --}}
            <div class="qc-inspection-bar">
                <div class="inspection-bar-left">
                    <div class="inspection-bar-icon" style="color: #475569;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <div class="inspection-bar-label">{{ $isEdit ? 'Waktu Pengujian Dokumen' : 'Waktu Inspeksi Lapangan' }}</div>
                        <div class="inspection-bar-val" id="textInspectionBarTime">
                            {{ ($isEdit && $qc?->tgl_periksa) ? $qc->tgl_periksa->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') : now()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') }} WIB
                        </div>
                    </div>
                </div>
                <span class="inspection-bar-badge" style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">QC-RM-048</span>
            </div>

            {{-- CARD 1: INFORMASI BAHAN & PENGIRIMAN --}}
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a;">1</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Informasi Bahan &amp; Pengiriman</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">DO / Surat Jalan &amp; Verifikasi Timbangan</span>
                        </div>
                    </div>
                    <span class="card-step-tag" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-weight: 700;">DO / SURAT JALAN</span>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 0.85rem; width: 100%; box-sizing: border-box;">
                    {{-- 1. REFERENSI PO & GUDANG BONGKAR (2 KOLOM SEJAJAR) --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Referensi PO Singkong <span style="font-size: 0.72rem; color: #64748b; font-weight: normal;">(Opsional)</span></label>
                            </div>
                            <select name="po_id" id="poSelect" class="form-control" data-po-sync-url="{{ route('qc.inbound.ajax_open_pos') }}" data-komoditas="SINGKONG" onchange="onPoSelected(this)" style="font-weight: 700; width: 100%; box-sizing: border-box;">
                                <option value="">-- Tanpa PO / Kiriman Langsung --</option>
                                @foreach ($pos as $p)
                                    @php
                                        $poCats = $getPoCommodities($p);
                                        $singkongItems = $p->details->filter(fn($d) => $classifyBarang($d->barang?->barang_nm, $d->barang?->barang_cd) === 'SINGKONG');
                                        $itemNames = $singkongItems->map(fn($d) => $d->barang?->barang_nm)->filter()->unique()->implode(', ');
                                        $totalSisa = $singkongItems->sum(fn($d) => $d->sisa_belum_qc_qty);
                                        $isSelectedPo = old('po_id', $qc->po_id ?? $selectedPo?->po_id) == $p->po_id;
                                        $openReplaceReturs = $p->details->flatMap->returDetails->filter(function ($rd) {
                                            $hdr = $rd->header;
                                            return $hdr && !$hdr->deleted_st && $hdr->status_cd === 'COMPLETED' && $hdr->tindakan_cd === 'REPLACE' && in_array($hdr->replace_status, ['OPEN', 'PARTIAL'], true) && max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0)) > 0.0001;
                                        });
                                        $openReplaceQty = (float) $openReplaceReturs->sum(fn($rd) => max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0)));
                                        $openReplaceReturNos = $openReplaceReturs->map(fn($rd) => $rd->header?->retur_no)->filter()->unique()->values()->all();
                                    @endphp
                                    @if ($singkongItems->isNotEmpty() && ($totalSisa > 0 || $isSelectedPo))
                                    <option value="{{ $p->po_id }}"
                                            data-komoditas="{{ implode(',', $poCats) }}"
                                            data-supplier-id="{{ $p->supplier_id }}"
                                            data-gudang-id="{{ $p->gudang_id }}"
                                            data-search="{{ strtolower($p->po_no . ' ' . ($p->supplier?->supplier_nm ?? '') . ' ' . $itemNames . ' ' . implode(' ', $openReplaceReturNos)) }}"
                                            {{ $isSelectedPo ? 'selected' : '' }}>
                                        {{ $p->po_no }} &bull; {{ $p->supplier?->supplier_nm }} ({{ $itemNames ?: 'Singkong' }} - Sisa: {{ number_format($totalSisa, 0, ',', '.') }})@if($openReplaceQty > 0) [Pengganti Retur: {{ implode(', ', $openReplaceReturNos) }} &bull; Sisa: {{ number_format($openReplaceQty, 0, ',', '.') }}]@endif
                                    </option>
                                    @endif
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

                    {{-- 2. NO. DO (SURAT JALAN) & TANGGAL DATANG (2 KOLOM SEJAJAR) --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">No. DO (Surat Jalan)</label>
                            </div>
                            <input type="text" name="surat_jalan_supplier" class="form-control" placeholder="Contoh: DO-SAM/001" value="{{ old('surat_jalan_supplier', $qc->surat_jalan_supplier ?? '') }}" style="font-weight: 700; width: 100%; box-sizing: border-box;">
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

                    {{-- 3. MITRA VENDOR / SUPPLIER & BAHAN BAKU (SUBCARD KELOMPOK) --}}
                    <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem; display: flex; flex-direction: column; gap: 0.75rem; width: 100%; box-sizing: border-box;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                <label class="qc-field-label" style="font-weight: 800; color: #0f172a;">
                                    Mitra Supplier / Petani Produsen Singkong <span style="color:#ef4444;">*</span>
                                </label>
                                <span id="badgeLockSupplier" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                            </div>
                            <select name="supplier_id" id="supplierSelect" class="form-control" required onchange="onSupplierSelected(this)" style="font-weight: 700; font-size: 0.85rem;">
                                <option value="">-- Pilih Mitra Supplier / Petani Produsen Singkong --</option>
                                @foreach ($suppliers as $s)
                                    @php
                                        $jenisCd = $s->jenisSupplier?->jenis_supplier_cd ?: (str_starts_with($s->supplier_cd, 'SKG-') ? 'RAW' : 'BP');
                                        $isPetani = ($jenisCd === 'RAW' || str_starts_with($s->supplier_cd, 'SKG-'));
                                    @endphp
                                    <option value="{{ $s->supplier_id }}"
                                            data-jenis-cd="{{ $jenisCd }}"
                                            data-is-petani="{{ $isPetani ? '1' : '0' }}"
                                            data-supplier-cd="{{ $s->supplier_cd }}"
                                            data-supplier-nm="{{ $s->supplier_nm }}"
                                            {{ old('supplier_id', $qc->supplier_id ?? $selectedPo?->supplier_id) == $s->supplier_id ? 'selected' : '' }}>
                                        {{ $s->supplier_nm }} ({{ $s->supplier_cd }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @include('gudang.qc.partials.common.retur-replace-field')

                        {{-- SELECTOR ITEM BARANG DARI PO (JIKA PO MEMILIKI MULTI-ITEM) --}}
                        <input type="hidden" name="podtl_id" id="inputSelectedPodtlId" value="{{ old('podtl_id', $firstDetail?->podtl_id) }}">
                        <div id="boxPoItemsSelector" style="display: none; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem; width: 100%; box-sizing: border-box;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.35rem;">
                                <label style="font-size: 0.8rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.4rem;">
                                    <span>Pilih Varian Singkong dalam PO (<span id="countPoItemsBadge">0</span> Item):</span>
                                </label>
                                <span style="font-size: 0.68rem; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 6px;">
                                    1 Dokumen per Item
                                </span>
                            </div>
                            <div id="poItemsCardsList" class="po-items-list-grid">
                                {{-- Di-render secara dinamis oleh JS saat PO dipilih --}}
                            </div>
                        </div>

                        {{-- NAMA BAHAN BAKU (MASTER BARANG SINGKONG SATUAN KILOGRAM) --}}
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                <label class="qc-field-label" style="font-weight: 800; color: #0f172a;">
                                    Nama Bahan Baku <span style="color:#ef4444;">*</span>
                                </label>
                                <span id="badgeLockBarang" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                            </div>
                            <select name="singkong_barang_id" id="singkongBarangSelect" class="form-control" style="font-weight: 700;" onchange="onSingkongBarangChanged(this)">
                                @foreach ($barangs as $b)
                                    @if (stripos($b->barang_nm, 'singkong') !== false || $b->kategori === 'SINGKONG')
                                        @php
                                            $satNm = $b->satuanDasar?->satuan_nm ?? ($b->satuanDasar?->satuan_cd ?? 'Kilogram');
                                            $satCd = strtoupper($b->satuanDasar?->satuan_cd ?? 'KG');
                                            $selectedBarangId = old('singkong_barang_id', $firstDetail?->barang_id);
                                            $isSelectedBarang = $selectedBarangId ? ($selectedBarangId == $b->barang_id) : (stripos($b->barang_cd, 'BB-SK001') !== false || $loop->first);
                                        @endphp
                                        <option value="{{ $b->barang_id }}"
                                                data-nama="{{ $b->barang_nm }}"
                                                data-cd="{{ $b->barang_cd }}"
                                                data-satuan="{{ $satNm }}"
                                                data-satuan-cd="{{ $satCd }}"
                                                {{ $isSelectedBarang ? 'selected' : '' }}>
                                            {{ $b->barang_nm }} ({{ $b->barang_cd }}) &bull; Satuan: {{ $satNm }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group" style="margin-top: 0.5rem; margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Negara Produsen</label>
                            </div>
                            <input type="text" name="negara_produsen" class="form-control" value="{{ old('negara_produsen', $qc->negara_produsen ?? 'Indonesia') }}" style="font-weight: 700;">
                        </div>
                        <input type="hidden" name="nama_produsen" id="namaProdusenInput" value="{{ old('nama_produsen', $qc->nama_produsen ?? '') }}">
                        <input type="hidden" name="nama_jenis" id="namaJenisInput" value="{{ old('nama_jenis', $qc->nama_jenis ?? '') }}">
                    </div>

                    {{-- 4. PLAT TRUK / KENDARAAN & NAMA SOPIR (2 KOLOM SEJAJAR) --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Plat Truk / Kendaraan</label>
                            </div>
                            <input type="text" name="plat_nomor_truk" class="form-control" placeholder="Contoh: B 9876 XYZ" value="{{ old('plat_nomor_truk', $qc->plat_nomor_truk ?? '') }}" style="text-transform: uppercase; font-weight: 800;">
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Nama Pengemudi / Sopir</label>
                            </div>
                            <input type="text" name="sopir_nama" class="form-control" placeholder="Nama sopir pengantar" value="{{ old('sopir_nama', $qc->sopir_nama ?? '') }}">
                        </div>
                    </div>

                    {{-- 5. SUBCARD: KUANTITAS & VERIFIKASI TIMBANGAN --}}
                    <div class="singkong-subcard">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                            <span class="qc-subcard-title" style="margin-bottom: 0;">KUANTITAS &amp; VERIFIKASI TIMBANGAN</span>
                            <div class="satuan-toggle-pills">
                                <div class="btn-satuan-pill active" style="cursor: default;">
                                    <span class="pill-text">KG</span>
                                </div>
                            </div>
                        </div>

                        <div class="qc-grid-2col">
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah Surat Jalan (KG)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0" inputmode="decimal" name="jumlah_surat_jalan" id="inputJumlahSJ" class="form-control" placeholder="16000" value="{{ old('jumlah_surat_jalan', $qc->jumlah_surat_jalan ?? ($parentQc?->jumlah_surat_jalan ?? $parentQc?->details?->first()?->qty_timbang_gross)) }}" oninput="syncQuantityFields('sj')" style="font-weight: 800; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">
                                    <span class="input-suffix-text">KG</span>
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah di Pabrik (KG)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0" inputmode="decimal" name="jumlah_di_pabrik" id="inputJumlahPabrik" class="form-control" placeholder="15985" value="{{ old('jumlah_di_pabrik', $qc->jumlah_di_pabrik ?? ($parentQc ? max(0, (float)($parentQc->jumlah_surat_jalan ?? 0) - (float)($parentQc->details->first()?->qty_timbang_gross ?? 0)) : '')) }}" oninput="syncQuantityFields('pabrik')" style="font-weight: 800; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">
                                    <span class="input-suffix-text">KG</span>
                                </div>
                            </div>
                        </div>

                        {{-- Sampel QC Diambil & Netto Real-Time --}}
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 0.25rem; border-top: 1px dashed #cbd5e1; padding-top: 0.45rem; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="font-size: 0.8rem; font-weight: 800; color: #1e293b;">Sampel QC Diambil:</span>
                                <div class="input-suffix-wrap" style="max-width: 120px;">
                                    <input type="number" step="0.1" min="0.1" inputmode="decimal" name="jumlah_sample_kg" id="inputJumlahSampleKg" class="form-control" placeholder="7.0" value="{{ old('jumlah_sample_kg', $qc->jumlah_sample_kg ?? 7.0) }}" style="text-align: right; font-weight: 900; color: #0f172a; height: 38px !important; min-height: 38px !important; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">
                                    <span class="input-suffix-text">KG</span>
                                </div>
                            </div>
                            <span id="labelSubcardNetto" style="font-size: 0.8rem; font-weight: 800; color: #15803d; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">Netto: 0,00 KG</span>
                        </div>
                    </div>

                    {{-- 6. PARTIAL KHUSUS PANEN SINGKONG --}}
                    @include('gudang.qc.partials.singkong.form-singkong-panen')
                </div>
            </div>

            {{-- CARD 2: STANDAR TRANSPORTASI & JAMINAN HALAL --}}
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a;">2</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Standar Transportasi &amp; Jaminan Halal</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Sistem Jaminan Halal (SJH) &amp; Kebersihan Armada</span>
                        </div>
                    </div>
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #334155;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 0.85rem; width: 100%; box-sizing: border-box;">
                    {{-- ITEM 1: KONDISI TRANSPORTASI (TRUK / BAK SINGKONG) --}}
                    @php
                        $isBebasCemaran = old('bebas_cemaran_st', $qc->bebas_cemaran_st ?? 1);
                    @endphp
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 800; color: #0f172a; margin-bottom: 0.45rem;">
                            1. Kondisi Transportasi (Truk / Bak Terbuka Singkong)
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <label class="transport-radio-card {{ $isBebasCemaran ? 'active' : '' }}" id="cardTransportBebas">
                                <input type="radio" name="bebas_cemaran_st" value="1" {{ $isBebasCemaran ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Tidak ada cemaran, Najis / Kotoran</div>
                                    <div class="transport-card-desc">Bak truk bersih, terpal utuh, tidak berbau busuk/asing</div>
                                </div>
                            </label>

                            <label class="transport-radio-card is-danger {{ !$isBebasCemaran ? 'active' : '' }}" id="cardTransportCemar">
                                <input type="radio" name="bebas_cemaran_st" value="0" {{ !$isBebasCemaran ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Ada cemaran / Kotor / Najis</div>
                                    <div class="transport-card-desc">Ditemukan indikasi kontaminasi, kotoran najis, atau bau menyengat</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- ITEM 2: DIANGKUT BERSAMA DENGAN BARANG HARAM? --}}
                    @php
                        $isAngkutHaram = old('angkut_barang_haram_st', $qc->angkut_barang_haram_st ?? 0);
                    @endphp
                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">2. Apakah barang tersebut diangkut bersama dengan barang haram?</div>
                                <div class="halal-qa-sub">Persyaratan mutlak integrasi logistik halal HACCP MFI</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ !$isAngkutHaram ? 'active' : '' }}" id="btnHaramTidak" onclick="setHalalToggle('angkut_barang_haram', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $isAngkutHaram ? 'active' : '' }}" id="btnHaramYa" onclick="setHalalToggle('angkut_barang_haram', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="angkut_barang_haram_st" id="input_angkut_barang_haram" value="{{ $isAngkutHaram }}">
                        </div>
                        <input type="text" name="komentar_transportasi" class="form-control" placeholder="Komentar transportasi / armada jika ada..." value="{{ old('komentar_transportasi', $qc->komentar_transportasi ?? '') }}" style="font-size: 0.85rem;">
                    </div>
                </div>
            </div>
        </div>

        {{-- ========================================================================= --}}
        {{-- TAHAP 2: PEMERIKSAAN PARAMETER & DIAMETER SINGKONG                        --}}
        {{-- ========================================================================= --}}
        <div id="qcSection2" class="card" style="display: none; border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
            <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <span class="card-step-badge" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a;">2</span>
                    <div>
                        <h2 id="section2Title" style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Tahap 2: Pengujian 1 &bull; Sampling Fisik &amp; Diameter</h2>
                        <span id="section2Sub" style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Standar diameter, kebersihan tanah &amp; kondisi visual singkong</span>
                    </div>
                </div>
            </div>

            {{-- FORM KHUSUS SINGKONG (MULTIPLE ITEMS & PARAMETER FISIK) --}}
            @include('gudang.qc.partials.singkong.form-singkong')
        </div>

        {{-- TAHAP 3: UJI CEPAT RASA FRYER & KESIMPULAN (KHUSUS SINGKONG) --}}
        @include('gudang.qc.partials.singkong.form-singkong-fryer')

        {{-- FLOATING ACTION DOCK UNTUK MOBILE (STICKY THUMB ZONE) --}}
        <div class="qc-form-floating-dock" id="qcFloatingDock">
            <button type="button" class="btn-dock-back" id="dockBtnBack" style="display: none;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span id="dockBackText">Kembali</span>
            </button>
            <button type="button" class="btn-dock-next btn-primary-state" id="dockBtnNext">
                <span id="dockNextText">Lanjut ke 2. Parameter Fisik</span>
                <svg id="dockNextIcon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>

        {{-- FULLSCREEN LOADING OVERLAY --}}
        <div id="qcSubmitOverlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.72); z-index: 999999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div style="background: #ffffff; padding: 1.75rem 2rem; border-radius: 16px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25); max-width: 320px; margin: 1rem; width: 90%;">
                <div style="width: 48px; height: 48px; border: 4px solid #e2e8f0; border-top-color: #0f172a; border-radius: 50%; animation: qcSpin 0.8s linear infinite; margin: 0 auto 1.15rem;"></div>
                <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a; margin-bottom: 0.4rem;" id="overlayTitle">Menyimpan Data QC Singkong...</div>
                <div style="font-size: 0.8rem; color: #64748b; line-height: 1.45;">Sedang memproses inspeksi mutu &amp; meneruskan ke gudang. Mohon tunggu.</div>
            </div>
        </div>
    </form>
</div>

@php
    $rawMaterialsData = $barangs->map(function ($b) {
        $cd = strtoupper($b->barang_cd ?? '');
        $nm = strtoupper($b->barang_nm ?? '');
        $kat = 'LAINNYA';
        if (str_contains($nm, 'SINGKONG') || str_starts_with($cd, 'BB-SK') || str_contains($nm, 'UBI') || str_contains($nm, 'OPAK') || str_contains($nm, 'PUYUR')) {
            $kat = 'SINGKONG';
        }
        return [
            'barang_id' => $b->barang_id,
            'barang_cd' => $b->barang_cd,
            'barang_nm' => $b->barang_nm,
            'kategori'  => $kat,
            'satuan'    => $b->satuanDasar?->satuan_nm ?? 'KG',
        ];
    })->values();

    $poListData = $pos->mapWithKeys(function ($p) use ($getPoCommodities, $classifyBarang) {
        return [
            $p->po_id => [
                'po_id'       => $p->po_id,
                'po_no'       => $p->po_no,
                'supplier_id' => $p->supplier_id,
                'supplier_nm' => $p->supplier?->supplier_nm,
                'gudang_id'   => $p->gudang_id,
                'komoditas'   => $getPoCommodities($p),
                'items'       => $p->details->filter(function ($d) use ($classifyBarang) {
                    return $classifyBarang($d->barang?->barang_nm, $d->barang?->barang_cd) === 'SINGKONG';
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
                    'satuan'         => $d->barang?->satuanDasar?->satuan_nm ?? 'KG',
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
                grade_cd: '{{ $firstDetail->grade_cd ?? "A" }}',
                gross: {{ (float) $firstDetail->qty_timbang_gross }},
                kadar_air: {{ (float) ($firstDetail->kadar_air_persen ?? 12.0) }},
                refraksi_persen: {{ (float) ($firstDetail->refraksi_persen ?? 0.0) }},
                reject: {{ (float) ($firstDetail->qty_reject ?? 0) }},
                netto: {{ (float) ($firstDetail->qty_netto_lolos ?? 0) }},
                status_raw_material: '{{ $firstDetail->status_raw_material ?? "OK" }}',
                kondisi_segar: {{ $firstDetail->kondisi_segar ? 'true' : 'false' }},
                kondisi_busuk: {{ $firstDetail->kondisi_busuk ? 'true' : 'false' }},
                kondisi_layu: {{ $firstDetail->kondisi_layu ? 'true' : 'false' }},
                kondisi_berjamur: {{ $firstDetail->kondisi_berjamur ? 'true' : 'false' }},
                kondisi_basah: {{ $firstDetail->kondisi_basah ? 'true' : 'false' }},
                kondisi_lembek: {{ $firstDetail->kondisi_lembek ? 'true' : 'false' }},
                kondisi_terkelupas: {{ $firstDetail->kondisi_terkelupas ? 'true' : 'false' }},
                diameter_kurang_4cm_persen: {{ (float) ($firstDetail->diameter_kurang_4cm_persen ?? 2.8) }},
                diameter_lebih_4cm_persen: {{ (float) ($firstDetail->diameter_lebih_4cm_persen ?? 97.2) }},
                fryer_aroma: '{{ $firstDetail->fryer_aroma ?? "SEGAR_KHAS" }}',
                fryer_rasa: '{{ $firstDetail->fryer_rasa ?? "TIDAK_PAHIT" }}',
                fryer_tekstur: '{{ $firstDetail->fryer_tekstur ?? "RENYAH" }}',
                fryer_penampakan: '{{ $firstDetail->fryer_penampakan ?? "TIDAK_OILSOAKED" }}',
                defect_breakage_persen: {{ (float) ($firstDetail->defect_breakage_persen ?? 0) }},
                defect_cluster_persen: {{ (float) ($firstDetail->defect_cluster_persen ?? 0) }},
                defect_foldover_persen: {{ (float) ($firstDetail->defect_foldover_persen ?? 0) }},
                defect_oilsoaked_persen: {{ (float) ($firstDetail->defect_oilsoaked_persen ?? 0) }},
                defect_gambos_persen: {{ (float) ($firstDetail->defect_gambos_persen ?? 0) }},
                kesimpulan_qc: '{{ $qc->status_qc === "DITOLAK_TOTAL" ? "TOLAK" : "TERIMA" }}'
            } @else null @endif,
            rawMaterials: {!! json_encode($rawMaterialsData) !!},
            poList: {!! json_encode($poListData) !!},
            stokGradeA: {{ (float) ($stokSingkongA ?? 0) }},
            stokGradeB: {{ (float) ($stokSingkongB ?? 0) }},
            stokTotal: {{ (float) ($stokSingkongTotal ?? (($stokSingkongA ?? 0) + ($stokSingkongB ?? 0))) }},
            initialKomoditas: 'SINGKONG',
            defaultTahap: '{{ old("tahap_uji", $qc->tahap_uji ?? ($defaultTahap ?? "PENGUJIAN_1")) }}',
            hasParentQc: {{ !empty($parentQc) ? 'true' : 'false' }},
            parentQcItem: @if(!empty($parentQc)) {
                gross: {{ (float) ($parentQc->details->first()?->qty_timbang_gross ?? $parentQc->jumlah_di_pabrik) }},
                sj_qty: {{ (float) ($parentQc->jumlah_surat_jalan ?? $parentQc->details->first()?->qty_timbang_gross ?? 0) }},
                barang_id: '{{ $parentQc->details->first()?->barang_id }}',
                grade_cd: '{{ $parentQc->details->first()?->grade_cd ?? "A" }}',
                refraksi_persen: '{{ (float) ($parentQc->details->first()?->refraksi_persen ?? 0) }}',
                reject: {{ (float) ($parentQc->details->first()?->qty_reject ?? 0) }},
                netto: {{ (float) ($parentQc->details->first()?->qty_netto_lolos ?? 0) }},
            } @else null @endif,
        };
        window.appConfig = {
            poListData: {!! json_encode($poListData) !!}
        };
        window.poDataMap = window.qcConfig.poList;
    </script>
    <script src="{{ asset('js/gudang/qc/mobile/qc-create.js') }}?v={{ filemtime(public_path('js/gudang/qc/mobile/qc-create.js')) }}"></script>
    <script src="{{ asset('js/gudang/qc/singkong/singkong.js') }}?v={{ filemtime(public_path('js/gudang/qc/singkong/singkong.js')) }}"></script>
    <script src="{{ asset('js/gudang/qc/mobile/qc-po-sync.js') }}?v={{ filemtime(public_path('js/gudang/qc/mobile/qc-po-sync.js')) }}"></script>
@endpush
@endsection
