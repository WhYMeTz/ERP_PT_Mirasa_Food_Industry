@extends('layouts.qc-mobile')

@php
    $qc = $qc ?? null;
    $isEdit = !empty($qc?->qc_id);
    $firstDetail = $isEdit ? $qc->details->first() : null;
    $pageTitle = $isEdit ? 'Koreksi Sampling Plastik: ' . $qc->qc_no . ' - PT Mirasa' : 'Sampling Mutu Plastik Kemasan - PT Mirasa';
@endphp

@section('title', $pageTitle)
@if ($isEdit)
    @section('hide_bottom_nav', '1')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-form.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-create.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/plastik/plastik.css') }}?v={{ filemtime(public_path('css/gudang/qc/plastik/plastik.css')) }}">
@endpush

@section('content')
@php
    $classifyBarang = function ($d) {
        $barang = $d?->barang ?? $d;
        if (!$barang) return 'LAINNYA';

        $nm = strtoupper($barang->barang_nm ?? '');
        $cd = strtoupper($barang->barang_cd ?? '');
        $jnsCd = strtoupper($barang->jenisBarang?->jenis_barang_cd ?? '');

        if (
            str_contains($nm, 'KARTON') || str_contains($nm, 'DUS') || str_contains($nm, 'BOX') ||
            str_contains($nm, 'MINYAK') || str_contains($nm, 'SINGKONG') || str_contains($nm, 'PUYUR') ||
            str_contains($nm, 'OPAK') || str_contains($nm, 'UBI') || str_contains($nm, 'BUMBU') ||
            str_contains($nm, 'MSG') || str_contains($nm, 'GARAM') || str_contains($nm, 'PERENYAH') ||
            str_contains($nm, 'LAKBAN') || str_contains($nm, 'RAFIA') || str_contains($nm, 'SARUNG TANGAN')
        ) {
            return 'LAINNYA';
        }

        if (
            str_contains($nm, 'PLASTIK') ||
            str_contains($nm, 'KEMASAN') ||
            str_contains($nm, 'OPP') ||
            str_contains($nm, 'ROLL') ||
            str_contains($nm, 'POUCH') ||
            str_contains($nm, 'STANDING') ||
            str_starts_with($cd, 'BP-PL') ||
            str_starts_with($cd, 'BP-KM') ||
            str_starts_with($cd, 'PHD') ||
            str_starts_with($cd, 'PEA') ||
            str_starts_with($cd, 'PEC') ||
            str_starts_with($cd, 'PNG') ||
            str_starts_with($cd, 'RXX') ||
            str_starts_with($cd, 'RMX') ||
            $jnsCd === 'PACK'
        ) {
            return 'PLASTIK';
        }

        return 'LAINNYA';
    };

    $getPoCommodities = function ($p) use ($classifyBarang) {
        $cats = [];
        foreach ($p->details as $d) {
            $cats[] = $classifyBarang($d);
        }
        return array_values(array_unique($cats));
    };

    // Filter PO khusus Plastik Kemasan (saat Edit, sertakan PO yang sedang terhubung meski sisa 0)
    $plastikPos = $pos->filter(function ($p) use ($getPoCommodities, $classifyBarang, $selectedPo, $qc) {
        if ($selectedPo && $selectedPo->po_id == $p->po_id) return true;
        if ($qc && $qc->po_id == $p->po_id) return true;
        $cats = $getPoCommodities($p);
        if (!in_array('PLASTIK', $cats)) return false;
        $plastikItems = $p->details->filter(fn($d) => $classifyBarang($d) === 'PLASTIK');
        return $plastikItems->some(fn($d) => $d->sisa_belum_qc_qty > 0);
    });

    // Mapping Data PO ke JSON
    $poListData = $plastikPos->mapWithKeys(function ($p) use ($getPoCommodities, $classifyBarang) {
        $plastikItems = $p->details->filter(fn($d) => $classifyBarang($d) === 'PLASTIK');
        if ($plastikItems->isEmpty()) {
            $plastikItems = $p->details;
        }

        return [
            $p->po_id => [
                'po_id'       => $p->po_id,
                'po_no'       => $p->po_no,
                'supplier_id' => $p->supplier_id,
                'supplier_nm' => $p->supplier?->supplier_nm,
                'gudang_id'   => $p->gudang_id,
                'komoditas'   => $getPoCommodities($p),
                'items'       => $plastikItems->map(function ($d) {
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
                        'satuan'         => $d->barang?->satuanDasar?->satuan_nm ?? ($d->barang?->satuanDasar?->satuan_cd ?? 'PCS'),
                        'satuan_cd'      => strtoupper($d->barang?->satuanDasar?->satuan_cd ?? 'PCS'),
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

    // Filter Supplier khusus Plastik
    $plastikPoSupplierIds = $plastikPos->pluck('supplier_id')->filter()->unique()->toArray();
    $plastikSuppliers = $suppliers->filter(function ($s) use ($selectedPo, $plastikPoSupplierIds, $qc) {
        if ($selectedPo && $selectedPo->supplier_id == $s->supplier_id) return true;
        if ($qc && $qc->supplier_id == $s->supplier_id) return true;
        if (in_array($s->supplier_id, $plastikPoSupplierIds)) return true;
        $cd = strtoupper($s->supplier_cd ?? '');
        $isPetani = str_starts_with($cd, 'SKG-') || ($s->jenisSupplier?->jenis_supplier_cd === 'RAW');
        return !$isPetani;
    });
    if ($plastikSuppliers->isEmpty()) {
        $plastikSuppliers = $suppliers;
    }

    // Filter Master Barang Plastik
    $plastikBarangs = $barangs->filter(function ($b) use ($firstDetail, $classifyBarang) {
        if ($firstDetail && $firstDetail->barang_id == $b->barang_id) return true;
        return $classifyBarang($b) === 'PLASTIK'
            || stripos($b->barang_nm ?? '', 'pp') !== false;
    });
    if ($plastikBarangs->isEmpty()) {
        $plastikBarangs = $barangs;
    }

    // Deteksi Satuan awal
    $satuanRawInit = $firstDetail?->satuan
        ?: ($firstDetail?->barang?->satuanDasar?->satuan_nm
            ?: ($firstDetail?->barang?->satuanDasar?->satuan_cd ?? ($qc?->satuan ?? 'PCS')));
    $defaultSatuan = strtoupper(trim((string) old('satuan', $satuanRawInit))) === 'KG' ? 'KG' : 'PCS';

    $ref = request('ref', 'detail');
    if ($isEdit) {
        $backDetailUrl = ($ref === 'index')
            ? route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'PLASTIK'])
            : route('qc.inbound.show', [$qc->qc_id, 'view' => 'mobile']);
        $backDetailLabel = ($ref === 'index') ? 'Batal ke Riwayat' : 'Batal ke Detail';
    } else {
        $backDetailUrl = route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => 'PLASTIK']);
        $backDetailLabel = 'Riwayat Plastik';
    }

    // Nilai Halal & Higiene Transportasi (Adaptif Create / Edit)
    $bebasCemaranVal = (int) old('bebas_cemaran_st', $isEdit ? ($qc->bebas_cemaran_st ? 1 : 0) : 1);
    $angkutHaramVal = (int) old('angkut_barang_haram_st', $isEdit ? ($qc->angkut_barang_haram_st ? 1 : 0) : 0);
    $terdaftarLppomVal = (int) old('terdaftar_lppom_st', $isEdit ? ($qc->terdaftar_lppom_st ? 1 : 0) : 1);
    $adaSertifikatVal = (int) old('ada_sertifikat_halal_st', $isEdit ? ($qc->ada_sertifikat_halal_st ? 1 : 0) : 1);
    $sertifikatBerlakuVal = (int) old('sertifikat_halal_berlaku_st', $isEdit ? ($qc->sertifikat_halal_berlaku_st ? 1 : 0) : 1);

    // Nilai Tab 2 (Adaptif Create / Edit)
    $statusRawVal = old('plastik_status_raw_material', $firstDetail?->status_raw_material ?? 'OK');
    $kemasanKondisiVal = old('plastik_kemasan_kondisi', $firstDetail?->kemasan_kondisi ?? 'OK');
    $kotorChecked = (bool) old('plastik_kemasan_kotor', $firstDetail?->kemasan_kotor ?? false);
    $apekChecked = (bool) old('plastik_kemasan_apek', $firstDetail?->kemasan_apek ?? false);
    $basahChecked = (bool) old('plastik_kemasan_basah', $firstDetail?->kemasan_basah ?? false);
    $sobekChecked = (bool) old('plastik_kemasan_sobek', $firstDetail?->kemasan_sobek ?? false);
    $kesimpulanVal = old('plastik_kesimpulan', $isEdit ? ($qc->status_qc === 'DITOLAK_TOTAL' ? 'TOLAK' : 'TERIMA') : 'TERIMA');
    $grossVal = old('plastik_qty_gross', $isEdit ? (float)($firstDetail?->qty_timbang_gross ?? ($qc->jumlah_di_pabrik ?? 0)) : '');
    $rejectVal = old('plastik_qty_reject', $isEdit ? (float)($firstDetail?->qty_reject ?? 0) : 0);
@endphp

<div style="max-width: 880px; margin: 0 auto; padding-bottom: 2rem; width: 100%; box-sizing: border-box;">
    {{-- 1. HEADER CARD MOBILE PLASTIK (CLEAN ENTERPRISE) --}}
    <div class="qc-header-card">
        <div class="qc-header-content">
            <div class="qc-header-main">
                <div class="qc-header-badges">
                    <span class="qc-kicker-badge">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $isEdit ? 'KOREKSI HASIL SAMPLING • PLASTIK' : 'KENDALI MUTU INBOUND • PLASTIK' }}
                    </span>
                    <span id="badgeDocNo" class="qc-doc-badge">
                        No. Dok: MFI/HACCP-04/FRM-03/030/VIII/2021
                    </span>
                </div>
                <h1 id="titleFormHaccp" class="qc-header-title">
                    {{ $isEdit ? 'Koreksi Tiket #' . $qc->qc_no : 'Sampling Mutu Plastik Kemasan' }}
                </h1>
                <p id="descFormHaccp" class="qc-header-sub">
                    @if ($isEdit)
                        Koreksi Parameter Ketebalan, Keutuhan Seal &amp; Kebersihan &bull; Dibuat pada {{ $qc->created_at?->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') }} WIB
                    @else
                        Standar HACCP MFI/HACCP-04/FRM-03/030/VIII/2021 &bull; Pemeriksaan Ketebalan, Keutuhan, Cacat Cetak &amp; Kebersihan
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

    {{-- PERINGATAN JIKA TIKET SUDAH DITARIK KE GRN --}}
    @if ($isEdit && $qc->terima)
        <div style="background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 12px; padding: 0.75rem 1rem; margin-bottom: 1rem; display: flex; gap: 0.65rem; align-items: flex-start;">
            <svg width="18" height="18" fill="none" stroke="#0369a1" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div style="font-size: 0.78rem; color: #0c4a6e; line-height: 1.4;">
                <strong>Perhatian:</strong> Tiket ini sudah ditarik ke Penerimaan Gudang (GRN <strong>#{{ $qc->terima->terima_no }}</strong>).
                Setiap revisi netto atau kuantitas reject akan menyinkronkan stok gudang secara otomatis.
            </div>
        </div>
    @endif

    {{-- 2. SELECTOR KOMODITAS (HANYA MODE INPUT BARU) --}}
    @if (!$isEdit)
    <div class="qc-komoditas-bar">
        <div class="qc-komoditas-label" style="display: flex; align-items: center; gap: 0.4rem;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            <span>PILIH JENIS BAHAN DATANG:</span>
        </div>
        <div class="qc-komoditas-pills">
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'SINGKONG']) }}" class="komoditas-pill" id="btnKomoditas_SINGKONG">Singkong</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'MINYAK']) }}" class="komoditas-pill" id="btnKomoditas_MINYAK">Minyak</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'PLASTIK']) }}" class="komoditas-pill active" id="btnKomoditas_PLASTIK">Plastik</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'KARTON']) }}" class="komoditas-pill" id="btnKomoditas_KARTON">Karton</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'MSG']) }}" class="komoditas-pill" id="btnKomoditas_MSG">MSG</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'GARAM']) }}" class="komoditas-pill" id="btnKomoditas_GARAM">Garam</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'PERENYAH']) }}" class="komoditas-pill" id="btnKomoditas_PERENYAH">Perenyah</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'BUMBU']) }}" class="komoditas-pill" id="btnKomoditas_BUMBU">Bumbu</a>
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

    {{-- 3. STICKY TAB SWITCHER KHUSUS PLASTIK (2 TAB >= 48PX) --}}
    <div class="qc-tab-2col" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem; margin-bottom: 1rem;" id="qcTabNav">
        <button type="button" class="btn active-tab-btn" id="tabBtn1" onclick="switchPlastikTab(1, false, true)">
            <span>1. Dokumen &amp; Armada</span>
        </button>
        <button type="button" class="btn" id="tabBtn2" onclick="switchPlastikTab(2, false, true)">
            <span>2. Mutu Plastik Kemasan</span>
        </button>
    </div>

    @php
        $formAction = $isEdit ? route('qc.inbound.update', $qc->qc_id) : route('qc.inbound.store');
    @endphp

    <form action="{{ $formAction }}" method="POST" id="qcPlastikForm" style="display: flex; flex-direction: column; gap: 1.25rem;">
        @csrf
        @if ($isEdit)
            @method('PUT')
            <input type="hidden" name="qc_id" id="qcIdInput" value="{{ $qc->qc_id }}">
            <input type="hidden" name="ref" value="{{ $ref }}">
        @endif
        <input type="hidden" name="form_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="view" value="mobile">
        <input type="hidden" name="kategori_barang" id="kategoriBarangInput" value="PLASTIK">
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
                <span class="inspection-bar-badge">QC-RM-030</span>
            </div>

            {{-- CARD 1: INFORMASI BAHAN & PENGIRIMAN --}}
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge">1</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Informasi Bahan &amp; Pengiriman</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">DO / Surat Jalan &amp; Verifikasi Kuantitas</span>
                        </div>
                    </div>
                    <span class="card-step-tag">DO / SURAT JALAN</span>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 0.85rem; width: 100%; box-sizing: border-box;">
                    {{-- 1. REFERENSI PO & GUDANG BONGKAR --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Referensi PO Plastik Kemasan <span style="font-size: 0.72rem; color: #64748b; font-weight: normal;">(Opsional)</span></label>
                            </div>
                            <select name="po_id" id="poSelect" class="form-control" data-po-sync-url="{{ route('qc.inbound.ajax_open_pos') }}" data-komoditas="PLASTIK" onchange="onPoSelected(this)" style="font-weight: 700; width: 100%; box-sizing: border-box;">
                                @if ($plastikPos->isEmpty())
                                    <option value="">-- Tidak Ada PO Plastik Aktif / Kiriman Langsung --</option>
                                @else
                                    <option value="">-- Tanpa PO / Kiriman Langsung Plastik --</option>
                                    @foreach ($plastikPos as $p)
                                        @php
                                            $poCats = $getPoCommodities($p);
                                            $plastikItems = $p->details->filter(fn($d) => $classifyBarang($d) === 'PLASTIK');
                                            $itemNames = $plastikItems->map(fn($d) => $d->barang?->barang_nm)->filter()->unique()->implode(', ');
                                            $totalSisa = $plastikItems->sum(fn($d) => $d->sisa_belum_qc_qty);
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
                                            {{ $p->po_no }} &bull; {{ $p->supplier?->supplier_nm }} ({{ $itemNames ?: 'Item Kemasan' }} - Sisa: {{ number_format($totalSisa, 0, ',', '.') }})@if($openReplaceQty > 0) [Pengganti Retur: {{ implode(', ', $openReplaceReturNos) }} &bull; Sisa: {{ number_format($openReplaceQty, 0, ',', '.') }}]@endif
                                        </option>
                                    @endforeach
                                @endif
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
                                <label class="qc-field-label">No. DO / Surat Jalan</label>
                            </div>
                            <input type="text" name="surat_jalan_supplier" id="inputNoSJ" class="form-control" placeholder="SJ-PL-2026/099" value="{{ old('surat_jalan_supplier', $qc->surat_jalan_supplier ?? ($qc->nomor_do ?? '')) }}" style="font-weight: 700; width: 100%; box-sizing: border-box;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0; min-width: 0; width: 100%; box-sizing: border-box;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center; width: 100%; box-sizing: border-box;">
                                <label class="qc-field-label">Tanggal Datang</label>
                                <button type="button" onclick="setCurrentDateTime()" style="background: none; border: none; color: #334155; font-size: 0.72rem; font-weight: 800; cursor: pointer; padding: 0;">Sekarang</button>
                            </div>
                            <div style="width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden;">
                                <input type="datetime-local" name="tgl_periksa" id="inputTglDatang" class="form-control" value="{{ old('tgl_periksa', $qc?->tgl_periksa ? $qc->tgl_periksa->format('Y-m-d\TH:i') : now()->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" style="font-weight: 700; width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; margin: 0 !important; display: block !important; -webkit-appearance: none; appearance: none;">
                            </div>
                        </div>
                    </div>

                    {{-- 3. MITRA VENDOR / SUPPLIER, PO ITEM SELECTOR & BAHAN BAKU --}}
                    <div class="plastik-subcard">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                <label class="qc-field-label" style="font-weight: 800; color: #0f172a;">
                                    Mitra Supplier / Produsen Kemasan <span style="color:#ef4444;">*</span>
                                </label>
                                <span id="badgeLockSupplier" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                            </div>
                            <select name="supplier_id" id="supplierSelect" class="form-control" required onchange="onSupplierSelected(this)" style="font-weight: 700; font-size: 0.85rem;">
                                <option value="">-- Pilih Mitra Supplier / Produsen Kemasan --</option>
                                @foreach ($plastikSuppliers as $s)
                                    <option value="{{ $s->supplier_id }}"
                                            data-supplier-cd="{{ $s->supplier_cd }}"
                                            data-supplier-nm="{{ $s->supplier_nm }}"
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
                                    <span>Item Kemasan dalam PO (<span id="countPoItemsBadge">0</span> Item):</span>
                                </label>
                                <span style="font-size: 0.68rem; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 6px;">
                                    1 Dokumen per Item
                                </span>
                            </div>
                            <div id="poItemsCardsList" class="po-items-list-grid">
                                {{-- Di-render secara dinamis oleh JS saat PO dipilih --}}
                            </div>
                        </div>

                        {{-- NAMA BAHAN BAKU & NAMA JENIS --}}
                        <div class="qc-grid-2col">
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                    <label class="qc-field-label" style="font-weight: 800; color: #0f172a;">
                                        Nama Bahan Baku Kemasan <span style="color:#ef4444;">*</span>
                                    </label>
                                    <span id="badgeLockBarang" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                                </div>
                                <select name="plastik_barang_id" id="plastikBarangSelect" class="form-control" style="font-weight: 700;" onchange="onPlastikBarangChanged(this)" required>
                                    @foreach ($plastikBarangs as $b)
                                        @php
                                            $satNm = $b->satuanDasar?->satuan_nm ?? ($b->satuanDasar?->satuan_cd ?? 'PCS');
                                            $satCd = strtoupper($b->satuanDasar?->satuan_cd ?? 'PCS');
                                            $selectedBarangId = old('plastik_barang_id', $firstDetail?->barang_id);
                                            $isSelectedBarang = $selectedBarangId ? ($selectedBarangId == $b->barang_id) : $loop->first;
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
                            </div>

                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Nama Jenis (Spesifikasi Kemasan)</label>
                                </div>
                                <input type="text" name="nama_jenis" id="plastikNamaJenisInput" list="listPlastikJenis" class="form-control" placeholder="Contoh: Plastik OPP Roll 250g (Tebal 0.08mm)" value="{{ old('nama_jenis', $qc->nama_jenis ?? 'Plastik Kemasan Keripik Cap Payung 250g') }}" style="font-weight: 700;">
                                <datalist id="listPlastikJenis">
                                    <option value="Plastik Kemasan Keripik Cap Payung 250g">
                                    <option value="Plastik OPP Roll 250g (Tebal 0.08mm)">
                                    <option value="Plastik OPP Roll 500g">
                                    <option value="Standing Pouch Cap Payung 250g">
                                    <option value="Standing Pouch Zipper 500g Metalized">
                                    <option value="Plastik PP Tebal 0.08mm Seal Rapi">
                                </datalist>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Negara Produsen</label>
                            </div>
                            <input type="text" name="negara_produsen" class="form-control" value="{{ old('negara_produsen', $qc->negara_produsen ?? 'Indonesia') }}" style="font-weight: 700;">
                        </div>
                        <input type="hidden" name="nama_produsen" id="namaProdusenInput" value="{{ old('nama_produsen', $qc->nama_produsen ?? ($qc->supplier?->supplier_nm ?? '')) }}">
                    </div>

                    {{-- 4. ARMADA & SOPIR --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Plat Truk / Mobil Box</label>
                            </div>
                            <input type="text" name="plat_nomor_truk" id="inputPlatNomor" class="form-control" placeholder="B 9123 KDA" value="{{ old('plat_nomor_truk', $qc->plat_nomor_truk ?? '') }}" style="text-transform: uppercase; font-weight: 800;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Nama Sopir</label>
                            </div>
                            <input type="text" name="sopir_nama" id="inputNamaSupir" class="form-control" placeholder="Nama pengemudi" value="{{ old('sopir_nama', $qc->sopir_nama ?? '') }}">
                        </div>
                    </div>

                    {{-- 5. SUBCARD: KUANTITAS & VERIFIKASI PENGIRIMAN --}}
                    <div class="plastik-subcard">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                            <span class="qc-subcard-title">KUANTITAS &amp; VERIFIKASI PENGIRIMAN</span>
                            <div class="satuan-toggle-pills" id="satuanToggleGroupPlastik">
                                <button type="button" class="btn-satuan-pill {{ $defaultSatuan !== 'KG' ? 'active' : '' }}" id="pillSatuan_PCS" onclick="setPlastikSatuan('PCS')">
                                    <span class="pill-text">PCS</span>
                                </button>
                                <button type="button" class="btn-satuan-pill {{ $defaultSatuan === 'KG' ? 'active' : '' }}" id="pillSatuan_KG" onclick="setPlastikSatuan('KG')">
                                    <span class="pill-text">KG</span>
                                </button>
                            </div>
                            <input type="hidden" name="satuan" id="inputPlastikSatuan" value="{{ $defaultSatuan }}">
                        </div>

                        <div class="qc-grid-2col">
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah Surat Jalan (<span class="label-satuan-plastik">{{ $defaultSatuan }}</span>) <span style="color:#ef4444;">*</span></label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="{{ $defaultSatuan === 'KG' ? '0.01' : '1' }}" min="0.01" inputmode="decimal" name="jumlah_surat_jalan" id="inputJumlahSJ" class="form-control font-mono" placeholder="50000" value="{{ old('jumlah_surat_jalan', $isEdit ? (float)($qc->jumlah_surat_jalan ?? ($firstDetail?->qty_timbang_gross ?? 0)) : '') }}" style="font-weight: 800;" required>
                                    <span class="input-suffix-text suffix-satuan-plastik">{{ $defaultSatuan }}</span>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah di Pabrik (<span class="label-satuan-plastik">{{ $defaultSatuan }}</span>)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="{{ $defaultSatuan === 'KG' ? '0.01' : '1' }}" min="0" inputmode="decimal" name="jumlah_di_pabrik" id="inputJumlahPabrik" class="form-control font-mono" placeholder="50000" value="{{ old('jumlah_di_pabrik', $isEdit ? (float)($qc->jumlah_di_pabrik ?? ($firstDetail?->qty_timbang_gross ?? 0)) : '') }}" style="font-weight: 800;">
                                    <span class="input-suffix-text suffix-satuan-plastik">{{ $defaultSatuan }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- Sampel QC Diperiksa & Netto Real-Time --}}
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 0.25rem; border-top: 1px dashed #cbd5e1; padding-top: 0.55rem; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="font-size: 0.8rem; font-weight: 800; color: #1e293b;">Sampel QC Diperiksa:</span>
                                <div class="input-suffix-wrap" style="max-width: 120px;">
                                    <input type="number" step="1" min="1" inputmode="numeric" name="jumlah_sample_pcs" id="inputJumlahSamplePcs" class="form-control font-mono" placeholder="10" value="{{ old('jumlah_sample_pcs', $isEdit ? (int)($qc->jumlah_sample_pcs ?? 10) : 10) }}" style="text-align: right; font-weight: 900; color: #0f172a; height: 38px !important; min-height: 38px !important;">
                                    <span class="input-suffix-text">PCS</span>
                                </div>
                            </div>
                            <span id="labelSubcardNetto" class="font-mono" style="font-size: 0.8rem; font-weight: 800; color: #15803d;">
                                Netto Lolos: 0 {{ $defaultSatuan === 'KG' ? 'Kg' : 'Pcs' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD 2: STANDAR TRANSPORTASI & JAMINAN HALAL --}}
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge">2</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Halal &amp; Higiene Transportasi</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Sistem Jaminan Halal (SJH) &amp; Kebersihan Armada Pengangkut</span>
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
                            1. Kondisi Transportasi (Truk / Box Kemasan)
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <label class="transport-radio-card {{ $bebasCemaranVal == 1 ? 'active' : '' }}" id="cardTransportBebas">
                                <input type="radio" name="bebas_cemaran_st" value="1" {{ $bebasCemaranVal == 1 ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Tidak ada cemaran, Najis / Kotoran</div>
                                    <div class="transport-card-desc">Bak mobil box bersih, kering, bebas bau asing &amp; bebas zat kimia</div>
                                </div>
                            </label>
                            <label class="transport-radio-card is-danger {{ $bebasCemaranVal == 0 ? 'active' : '' }}" id="cardTransportCemar">
                                <input type="radio" name="bebas_cemaran_st" value="0" {{ $bebasCemaranVal == 0 ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Ada cemaran / Kotor / Najis</div>
                                    <div class="transport-card-desc">Ditemukan indikasi kontaminasi, basah kotoran, atau bau menyengat</div>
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
                                <button type="button" class="segmented-toggle-btn {{ $adaSertifikatVal == 0 ? 'active danger' : '' }}" id="btnSertifikatTidak" onclick="setHalalToggle('ada_sertifikat_halal', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $adaSertifikatVal == 1 ? 'active ok' : '' }}" id="btnSertifikatYa" onclick="setHalalToggle('ada_sertifikat_halal', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="ada_sertifikat_halal_st" id="input_ada_sertifikat_halal" value="{{ $adaSertifikatVal }}">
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
                                <button type="button" class="segmented-toggle-btn {{ $sertifikatBerlakuVal == 0 ? 'active danger' : '' }}" id="btnBerlakuTidak" onclick="setHalalToggle('sertifikat_halal_berlaku', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $sertifikatBerlakuVal == 1 ? 'active ok' : '' }}" id="btnBerlakuYa" onclick="setHalalToggle('sertifikat_halal_berlaku', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="sertifikat_halal_berlaku_st" id="input_sertifikat_halal_berlaku" value="{{ $sertifikatBerlakuVal }}">
                        </div>
                        <input type="text" name="komentar_berlaku" class="form-control" placeholder="Komentar : -" value="{{ old('komentar_berlaku', $qc->komentar_berlaku ?? '') }}" style="font-size: 0.85rem;">
                    </div>
                </div>
            </div>
        </div>

        {{-- ========================================================================= --}}
        {{-- TAHAP 2: PEMERIKSAAN KUALITAS PLASTIK KEMASAN                            --}}
        {{-- ========================================================================= --}}
        <div id="qcSection2" style="display: none; flex-direction: column; gap: 1rem;">
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge">3</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Pengujian Mutu Plastik Kemasan</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Analisa mikrometer ketebalan, keutuhan seal, cacat kemasan &amp; kuantitas</span>
                        </div>
                    </div>
                    <span class="card-step-tag">MUTU FISIK</span>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 0.95rem; width: 100%; box-sizing: border-box;">
                    {{-- INFO STRIP ITEM & SPESIFIKASI JENIS --}}
                    <div style="background: var(--qc-module-tint, #f0f9ff); border: 1px solid var(--qc-module-tint-border, #bae6fd); border-radius: 10px; padding: 0.65rem 0.9rem; display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem;">
                            <span style="font-weight: 800; color: var(--qc-module-tint-text, #0369a1);">Bahan Baku:</span>
                            <span id="tab2InfoBarang" style="font-weight: 700; color: #0f172a;">-</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.8rem;">
                            <span style="font-weight: 800; color: var(--qc-module-tint-text, #0369a1);">Nama Jenis:</span>
                            <span id="tab2InfoJenis" style="font-weight: 800; color: #0f172a;">-</span>
                        </div>
                    </div>

                    {{-- SUBCARD 1: ISI RAW MATERIAL & KEMASAN STATUS --}}
                    <div class="plastik-subcard">
                        <span class="qc-subcard-title">2. ISI RAW MATERIAL &amp; WADAH KEMASAN</span>
                        <div class="qc-grid-2col">
                            <div>
                                <label class="qc-field-label" style="display: block; margin-bottom: 0.45rem;">Isi Raw Material :</label>
                                <div class="modern-choice-grid">
                                    <button type="button" class="modern-choice-btn {{ $statusRawVal === 'OK' ? 'active ok' : '' }}" id="btnRawOk" onclick="setRawMaterialStatus('OK')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>OK</span>
                                    </button>
                                    <button type="button" class="modern-choice-btn {{ $statusRawVal === 'TDK_STD' ? 'active danger' : '' }}" id="btnRawTdkStd" onclick="setRawMaterialStatus('TDK_STD')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                        <span>TDK STD</span>
                                    </button>
                                </div>
                                <input type="hidden" name="plastik_status_raw_material" id="inputRawMaterial" value="{{ $statusRawVal }}">
                            </div>

                            <div>
                                <label class="qc-field-label" style="display: block; margin-bottom: 0.45rem;">Kemasan :</label>
                                <div class="modern-choice-grid">
                                    <button type="button" class="modern-choice-btn {{ $kemasanKondisiVal === 'OK' ? 'active ok' : '' }}" id="btnKemasanOk" onclick="setKemasanKondisi('OK')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>OK</span>
                                    </button>
                                    <button type="button" class="modern-choice-btn {{ $kemasanKondisiVal === 'TIDAK_STANDARD' ? 'active danger' : '' }}" id="btnKemasanTdkStd" onclick="setKemasanKondisi('TIDAK_STANDARD')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                        <span>TIDAK STANDARD</span>
                                    </button>
                                </div>
                                <input type="hidden" name="plastik_kemasan_kondisi" id="inputKemasanKondisi" value="{{ $kemasanKondisiVal }}">
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 2: CHECKLIST CACAT KEMASAN (2 KOLOM ANTI-COLLAPSE) --}}
                    <div class="plastik-subcard">
                        <span class="qc-subcard-title">KONDISI KEMASAN (Centang jika ditemukan cacat)</span>
                        <div class="modern-checklist-grid">
                            <div class="modern-check-card {{ $kotorChecked ? 'is-checked' : '' }}" onclick="toggleModernCheck('checkCacatKotor')">
                                <div class="modern-check-label">
                                    <span>KOTOR</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkCacatKotor">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="plastik_kemasan_kotor" id="checkCacatKotor" value="1" style="display:none;" {{ $kotorChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card {{ $apekChecked ? 'is-checked' : '' }}" onclick="toggleModernCheck('checkCacatApek')">
                                <div class="modern-check-label">
                                    <span>APEK</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkCacatApek">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="plastik_kemasan_apek" id="checkCacatApek" value="1" style="display:none;" {{ $apekChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card {{ $basahChecked ? 'is-checked' : '' }}" onclick="toggleModernCheck('checkCacatBasah')">
                                <div class="modern-check-label">
                                    <span>BASAH</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkCacatBasah">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="plastik_kemasan_basah" id="checkCacatBasah" value="1" style="display:none;" {{ $basahChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card {{ $sobekChecked ? 'is-checked' : '' }}" onclick="toggleModernCheck('checkCacatSobek')">
                                <div class="modern-check-label">
                                    <span>SOBEK</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkCacatSobek">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="plastik_kemasan_sobek" id="checkCacatSobek" value="1" style="display:none;" {{ $sobekChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 3: ANALISA PARAMETER MIKROMETER --}}
                    <div class="plastik-subcard">
                        <span class="qc-subcard-title">ANALISA PARAMETER KETEBALAN &amp; KEUTUHAN</span>

                        <div class="param-analysis-wrap">
                            {{-- 1. KETEBALAN --}}
                            <div class="param-item-card">
                                <div class="param-item-header">
                                    <span class="param-item-name">KETEBALAN MIKROMETER</span>
                                    <div class="param-std-badge">
                                        <span>Standar:</span>
                                        <input type="text" name="plastik_ketebalan_standar" id="inputKetebalanStandar" value="{{ old('plastik_ketebalan_standar', $firstDetail?->ketebalan_standar ?? '0.08 mm') }}" style="width: 75px; border: none; background: transparent; font-weight: 800; font-size: 0.75rem; color: inherit; text-align: right; padding: 0;" title="Standar Ketebalan">
                                    </div>
                                </div>
                                <div class="param-chip-row">
                                    <button type="button" class="param-chip-btn" onclick="setParamValue('inputKetebalanAnalisa', '0.08 mm')">0.08 mm</button>
                                    <button type="button" class="param-chip-btn" onclick="setParamValue('inputKetebalanAnalisa', '0.085 mm')">0.085 mm</button>
                                    <button type="button" class="param-chip-btn" onclick="setParamValue('inputKetebalanAnalisa', '0.075 mm')">0.075 mm</button>
                                    <button type="button" class="param-chip-btn" onclick="setParamValue('inputKetebalanAnalisa', '0.09 mm')">0.09 mm</button>
                                </div>
                                <input type="text" name="plastik_ketebalan_analisa" id="inputKetebalanAnalisa" class="form-control param-input-spacious" placeholder="Contoh: 0.08 mm" value="{{ old('plastik_ketebalan_analisa', $firstDetail?->ketebalan_analisa ?? '') }}">
                            </div>

                            {{-- 2. KEUTUHAN --}}
                            <div class="param-item-card">
                                <div class="param-item-header">
                                    <span class="param-item-name">KEUTUHAN SEAL &amp; FISIK</span>
                                    <div class="param-std-badge">
                                        <span>Standar:</span>
                                        <input type="text" name="plastik_keutuhan_standar" id="inputKeutuhanStandar" value="{{ old('plastik_keutuhan_standar', $firstDetail?->keutuhan_standar ?? 'Tidak Sobek') }}" readonly style="width: 85px; border: none; background: transparent; font-weight: 800; font-size: 0.75rem; color: inherit; text-align: right; padding: 0;" title="Standar Keutuhan">
                                    </div>
                                </div>
                                <div class="param-chip-row">
                                    <button type="button" class="param-chip-btn" onclick="setParamValue('inputKeutuhanAnalisa', 'Tidak Sobek')">Tidak Sobek</button>
                                    <button type="button" class="param-chip-btn" onclick="setParamValue('inputKeutuhanAnalisa', 'Sobek')">Sobek</button>
                                    <button type="button" class="param-chip-btn" onclick="setParamValue('inputKeutuhanAnalisa', 'Seal Kurang Rapat')">Seal Kurang Rapat</button>
                                </div>
                                <input type="text" name="plastik_keutuhan_analisa" id="inputKeutuhanAnalisa" class="form-control param-input-spacious" placeholder="Contoh: Tidak Sobek" value="{{ old('plastik_keutuhan_analisa', $firstDetail?->keutuhan_analisa ?? 'Tidak Sobek') }}">
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 4: HASIL PEMERIKSAAN KUANTITAS --}}
                    <div class="plastik-subcard">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                            <span class="qc-subcard-title">HASIL PEMERIKSAAN KUANTITAS</span>
                            <span id="labelPlastikNetto" class="font-mono" style="font-size: 0.9rem; font-weight: 900; color: var(--qc-module-tint-text, #0369a1); background: #ffffff; padding: 4px 10px; border-radius: 8px; border: 1.5px solid var(--qc-module-tint-border, #bae6fd);">
                                0 {{ $defaultSatuan === 'KG' ? 'Kg' : 'Pcs' }}
                            </span>
                        </div>

                        <div class="qc-grid-2col">
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah Lolos (<span class="label-satuan-plastik">{{ $defaultSatuan }}</span>) <span style="color:#ef4444;">*</span></label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="{{ $defaultSatuan === 'KG' ? '0.01' : '1' }}" min="0" inputmode="decimal" name="plastik_qty_gross" id="plastikQtyGross" class="form-control font-mono" placeholder="0" value="{{ $grossVal }}" style="font-weight: 800;" required>
                                    <span class="input-suffix-text suffix-satuan-plastik">{{ $defaultSatuan }}</span>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label" style="color: #dc2626;">Qty Reject / Cacat (<span class="label-satuan-plastik">{{ $defaultSatuan }}</span>)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="{{ $defaultSatuan === 'KG' ? '0.01' : '1' }}" min="0" inputmode="decimal" name="plastik_qty_reject" id="plastikQtyReject" class="form-control font-mono" placeholder="0" value="{{ $rejectVal }}" style="font-weight: 800;">
                                    <span class="input-suffix-text suffix-satuan-plastik">{{ $defaultSatuan }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 5: KESIMPULAN & KOMENTAR PEMERIKSAAN --}}
                    <div class="plastik-subcard">
                        <input type="hidden" name="plastik_kesimpulan" id="inputPlastikKesimpulan" value="{{ $kesimpulanVal }}">
                        <input type="hidden" name="kesimpulan_qc" id="inputKesimpulanQc" value="{{ $kesimpulanVal }}">

                        <div class="qc-disposisi-grid">
                            <div class="qc-disposisi-card {{ $kesimpulanVal !== 'TOLAK' ? 'active terima' : '' }}" id="cardDisposisiTerima" onclick="setKesimpulanPlastik('TERIMA')">
                                <div class="qc-disposisi-head">
                                    <div class="qc-disposisi-title-wrap">
                                        <span class="qc-disposisi-radio-icon"></span>
                                        <span class="qc-disposisi-title">TERIMA</span>
                                    </div>
                                    <span class="qc-disposisi-status-badge">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                </div>
                                <div class="qc-disposisi-qty-wrap">
                                    <span class="qc-disposisi-qty-label">Kuantitas Diterima:</span>
                                    <div class="qc-disposisi-input-box">
                                        <input type="number" step="any" min="0" name="qty_terima" id="inputQtyTerima" class="qc-disposisi-input font-mono" value="{{ $isEdit ? (float)($firstDetail?->qty_netto_lolos ?? 0) : 0 }}" readonly>
                                        <span class="qc-disposisi-unit unit-label-disposisi-plastik">{{ strtolower($defaultSatuan) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="qc-disposisi-card {{ $kesimpulanVal === 'TOLAK' ? 'active tolak' : 'tolak' }}" id="cardDisposisiTolak" onclick="setKesimpulanPlastik('TOLAK')">
                                <div class="qc-disposisi-head">
                                    <div class="qc-disposisi-title-wrap">
                                        <span class="qc-disposisi-radio-icon"></span>
                                        <span class="qc-disposisi-title">TOLAK</span>
                                    </div>
                                    <span class="qc-disposisi-status-badge">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </div>
                                <div class="qc-disposisi-qty-wrap">
                                    <span class="qc-disposisi-qty-label">Kuantitas Ditolak:</span>
                                    <div class="qc-disposisi-input-box">
                                        <input type="number" step="any" min="0" name="qty_tolak" id="inputQtyTolak" class="qc-disposisi-input font-mono" value="{{ $isEdit ? (float)($firstDetail?->qty_reject ?? 0) : 0 }}" readonly>
                                        <span class="qc-disposisi-unit unit-label-disposisi-plastik">{{ strtolower($defaultSatuan) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Catatan / Komentar Pengujian</label>
                            </div>
                            <textarea name="plastik_komentar" id="inputPlastikKomentar" rows="3" class="form-control" placeholder="Catatan kondisi kualitas plastik kemasan..." style="font-size: 0.85rem; line-height: 1.45;">{{ old('plastik_komentar', $firstDetail?->catatan_dtl ?: ($qc->catatan_umum ?? '')) }}</textarea>
                        </div>
                    </div>

                    {{-- SUBCARD 6: OTORISASI & PEMERIKSA --}}
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <div class="qc-auth-card">
                            <div class="qc-auth-header">
                                <div>
                                    <div class="qc-auth-title">Petugas QC Raw Material</div>
                                    <div class="qc-auth-sub">Pemeriksa kedatangan langsung</div>
                                </div>
                                <span class="qc-auth-badge verified">Terverifikasi ID</span>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Nama Petugas QC</label>
                                </div>
                                <input type="text" name="petugas_qc_nama" id="inputPetugasQc" class="form-control" placeholder="Nama Petugas QC" value="{{ old('petugas_qc_nama', $qc->petugas_qc_nama ?? (auth()->user()?->name ?? 'Petugas QC')) }}" style="font-weight: 800; color: #0f172a;">
                            </div>
                        </div>

                        <div class="qc-auth-card">
                            <div class="qc-auth-header">
                                <div>
                                    <div class="qc-auth-title">QC Supervisor / Lab Head</div>
                                    <div class="qc-auth-sub">Peninjau &amp; Persetujuan Rilis Bahan</div>
                                </div>
                                <span class="qc-auth-badge pending">Menunggu Review</span>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Tugaskan Supervisor Peninjau</label>
                                </div>
                                <input type="text" name="qc_supervisor_nama" id="inputSupervisorQc" list="listSupervisorQc" class="form-control" placeholder="Pilih atau ketik nama Supervisor..." value="{{ old('qc_supervisor_nama', $qc->qc_supervisor_nama ?? 'Hendrawan, S.TP (SPV QC Shift Pagi)') }}" style="font-weight: 800; color: #0f172a;">
                                <datalist id="listSupervisorQc">
                                    <option value="Hendrawan, S.TP (SPV QC Shift Pagi)">
                                    <option value="Rina Wijaya, S.Si (Supervisor QC Lab)">
                                    <option value="Dedi (QC Bahan Baku)">
                                    <option value="Bambang (Produksi Magelang)">
                                    <option value="Super Administrator">
                                </datalist>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- FLOATING ACTION DOCK UNTUK MOBILE (STICKY THUMB ZONE) --}}
        <div class="qc-form-floating-dock" id="qcFloatingDock">
            <button type="button" class="btn-dock-back" id="dockBtnBack" style="display: none;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span id="dockBackText">Kembali</span>
            </button>
            <button type="button" class="btn-dock-next btn-primary-state" id="dockBtnNext">
                <span id="dockNextText">Lanjut ke 2. Mutu Plastik Kemasan</span>
                <svg id="dockNextIcon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>

        {{-- FULLSCREEN LOADING OVERLAY --}}
        <div id="qcSubmitOverlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.72); z-index: 999999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div style="background: #ffffff; padding: 1.75rem 2rem; border-radius: 16px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25); max-width: 320px; margin: 1rem; width: 90%;">
                <div style="width: 48px; height: 48px; border: 4px solid #e2e8f0; border-top-color: var(--qc-module-accent, #0369a1); border-radius: 50%; animation: qcSpin 0.8s linear infinite; margin: 0 auto 1.15rem;"></div>
                <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a; margin-bottom: 0.4rem;" id="overlayTitle">{{ $isEdit ? 'Memperbarui Data QC Plastik...' : 'Menyimpan Data QC Plastik...' }}</div>
                <div style="font-size: 0.8rem; color: #64748b; line-height: 1.45;">Sedang memvalidasi parameter mutu &amp; meneruskan ke gudang. Mohon tunggu.</div>
            </div>
        </div>
    </form>
</div>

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
                satuan: '{{ $defaultSatuan }}',
                kesimpulan_qc: '{{ $qc->status_qc === "DITOLAK_TOTAL" ? "TOLAK" : "TERIMA" }}'
            } @else null @endif,
            poDetailsUrl: "{{ url('gudang/qc/inbound/po') }}",
            poList: {!! json_encode($poListData) !!},
            poListData: {!! json_encode($poListData) !!},
            initialKomoditas: 'PLASTIK'
        };
        window.appConfig = window.qcConfig;
        window.poDataMap = window.qcConfig.poList;
    </script>
    <script src="{{ asset('js/gudang/qc/plastik/plastik-create.js') }}?v={{ filemtime(public_path('js/gudang/qc/plastik/plastik-create.js')) }}"></script>
    <script src="{{ asset('js/gudang/qc/mobile/qc-po-sync.js') }}?v={{ filemtime(public_path('js/gudang/qc/mobile/qc-po-sync.js')) }}"></script>
@endpush
@endsection
