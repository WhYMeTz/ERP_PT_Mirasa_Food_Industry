@extends('layouts.qc-mobile')

@php
    $qc = $qc ?? null;
    $isEdit = !empty($qc?->qc_id);
    $firstDetail = $isEdit ? $qc->details->first() : null;

    $rawKat = strtoupper($isEdit ? ($qc->kategori_barang ?? 'MSG') : ($initialKomoditas ?? request('kategori_barang', 'MSG')));
    $curKomoditas = in_array($rawKat, ['MSG', 'GARAM', 'PERENYAH', 'BUMBU'])
        ? $rawKat
        : ($isEdit ? 'BAHAN_PENOLONG' : 'MSG');

    $pageTitle = $isEdit
        ? 'Koreksi Sampling ' . ($curKomoditas === 'BAHAN_PENOLONG' ? 'Bahan Penolong' : $curKomoditas) . ': ' . $qc->qc_no . ' - PT Mirasa'
        : 'Sampling Mutu Bahan Penolong - PT Mirasa';
@endphp

@section('title', $pageTitle)
@if ($isEdit)
    @section('hide_bottom_nav', '1')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-form.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-create.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/bahan-penolong/bahan-penolong.css') }}?v={{ filemtime(public_path('css/gudang/qc/bahan-penolong/bahan-penolong.css')) }}">
@endpush

@section('content')
@php
    $classifyBarang = function ($d) {
        $barang = ($d instanceof \App\Models\MasterData\MstBarang) ? $d : ($d?->barang ?? $d);
        if (!$barang) return 'LAINNYA';

        $nm = strtoupper($barang->barang_nm ?? '');
        $cd = strtoupper($barang->barang_cd ?? '');
        $jnsCd = strtoupper($barang->jenisBarang?->jenis_barang_cd ?? '');

        if (
            str_starts_with($cd, 'WIP') || str_starts_with($cd, 'FG-') || str_starts_with($cd, 'BB-') ||
            str_contains($nm, 'MINYAK') || str_contains($nm, 'SINGKONG') || str_contains($nm, 'PUYUR') ||
            str_contains($nm, 'OPAK') || str_contains($nm, 'UBI') || str_contains($nm, 'PLASTIK') ||
            str_contains($nm, 'KARTON') || str_contains($nm, 'BOX') || str_contains($nm, 'DUS')
        ) {
            return 'LAINNYA';
        }

        if (str_contains($nm, 'BUMBU') || str_starts_with($cd, 'BP-BM') || str_starts_with($cd, 'BBL') || str_starts_with($cd, 'BCS') || str_starts_with($cd, 'BCL') || str_starts_with($cd, 'BSS') || str_starts_with($cd, 'BBQ')) {
            return 'BUMBU';
        }

        if (str_contains($nm, 'MSG') || str_contains($nm, 'MONOSODIUM') || str_contains($nm, 'PENYEDAP') || str_starts_with($cd, 'BP-MS') || str_starts_with($cd, 'MSG')) {
            return 'MSG';
        }

        if (str_contains($nm, 'GARAM') || str_contains($nm, 'SALT') || str_starts_with($cd, 'BP-GR') || str_starts_with($cd, 'GRM')) {
            return 'GARAM';
        }

        if (str_contains($nm, 'PERENYAH') || str_starts_with($cd, 'BP-PR') || str_starts_with($cd, 'PRH') || str_contains($nm, 'STPP')) {
            return 'PERENYAH';
        }

        if (str_starts_with($cd, 'BP-') || $jnsCd === 'BP') {
            return 'BAHAN_PENOLONG';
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

    $docNumbers = [
        'MSG'            => 'MFI/HACCP-04/FRM-03/032/VIII/2021',
        'GARAM'          => 'MFI/HACCP-04/FRM-03/033/VIII/2021',
        'PERENYAH'       => 'MFI/HACCP-04/FRM-03/063/IX/2023',
        'BUMBU'          => 'MFI/HACCP-04/FRM-03/032/VIII/2021',
        'BAHAN_PENOLONG' => 'MFI/HACCP-04/FRM-03/032/VIII/2021',
    ];
    $docNo = $docNumbers[$curKomoditas] ?? 'MFI/HACCP-04/FRM-03/032/VIII/2021';

    $docCodes = [
        'MSG'            => 'QC-MSG-032',
        'GARAM'          => 'QC-GRM-033',
        'PERENYAH'       => 'QC-PRY-063',
        'BUMBU'          => 'QC-BMB-032',
        'BAHAN_PENOLONG' => 'QC-BP-032',
    ];
    $docCode = $docCodes[$curKomoditas] ?? 'QC-BP-032';

    $isMatchKomoditas = function ($cat) use ($curKomoditas) {
        if ($curKomoditas === 'BAHAN_PENOLONG') {
            return in_array($cat, ['MSG', 'GARAM', 'PERENYAH', 'BUMBU', 'BAHAN_PENOLONG']);
        }
        return $cat === $curKomoditas;
    };

    // Filter PO khusus komoditas terpilih (saat Edit, sertakan PO yang sedang terhubung meski sisa 0)
    $bpPos = $pos->filter(function ($p) use ($getPoCommodities, $classifyBarang, $isMatchKomoditas, $selectedPo, $qc) {
        if ($selectedPo && $selectedPo->po_id == $p->po_id) return true;
        if ($qc && $qc->po_id == $p->po_id) return true;
        $cats = $getPoCommodities($p);
        $hasMatch = collect($cats)->some(fn($c) => $isMatchKomoditas($c));
        if (!$hasMatch) return false;
        $curDetails = $p->details->filter(fn($d) => $isMatchKomoditas($classifyBarang($d)));
        return $curDetails->some(fn($d) => $d->sisa_belum_qc_qty > 0);
    });

    // Mapping Data PO ke JSON
    $poListData = $bpPos->mapWithKeys(function ($p) use ($getPoCommodities, $classifyBarang, $isMatchKomoditas) {
        $matchedItems = $p->details->filter(fn($d) => $isMatchKomoditas($classifyBarang($d)));
        if ($matchedItems->isEmpty()) {
            $matchedItems = $p->details;
        }

        return [
            $p->po_id => [
                'po_id'       => $p->po_id,
                'po_no'       => $p->po_no,
                'supplier_id' => $p->supplier_id,
                'supplier_nm' => $p->supplier?->supplier_nm,
                'gudang_id'   => $p->gudang_id,
                'komoditas'   => $getPoCommodities($p),
                'items'       => $matchedItems->map(function ($d) {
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

    // Filter Supplier Non-Petani Singkong
    $bpPoSupplierIds = $bpPos->pluck('supplier_id')->filter()->unique()->toArray();
    $bpSuppliers = $suppliers->filter(function ($s) use ($selectedPo, $bpPoSupplierIds, $qc) {
        if ($selectedPo && $selectedPo->supplier_id == $s->supplier_id) return true;
        if ($qc && $qc->supplier_id == $s->supplier_id) return true;
        if (in_array($s->supplier_id, $bpPoSupplierIds)) return true;
        $cd = strtoupper($s->supplier_cd ?? '');
        $isPetani = str_starts_with($cd, 'SKG-') || ($s->jenisSupplier?->jenis_supplier_cd === 'RAW');
        return !$isPetani;
    })->sortByDesc(function ($s) use ($bpPos, $selectedPo, $qc) {
        if ($qc && $qc->supplier_id == $s->supplier_id) return 3;
        if ($selectedPo && $selectedPo->supplier_id == $s->supplier_id) return 2;
        return $bpPos->contains('supplier_id', $s->supplier_id) ? 1 : 0;
    })->values();
    if ($bpSuppliers->isEmpty()) {
        $bpSuppliers = $suppliers;
    }

    // Filter Master Barang
    $filteredBarangs = $barangs->filter(function ($b) use ($classifyBarang, $isMatchKomoditas, $firstDetail) {
        if ($firstDetail && $firstDetail->barang_id == $b->barang_id) return true;
        return $isMatchKomoditas($classifyBarang($b));
    });
    if ($filteredBarangs->isEmpty()) {
        $filteredBarangs = $barangs->filter(function ($b) {
            $nm = strtoupper($b->barang_nm);
            $cd = strtoupper($b->barang_cd);
            return str_contains($nm, 'MSG') || str_contains($nm, 'GARAM') || str_contains($nm, 'PERENYAH') || str_contains($nm, 'BUMBU') || str_starts_with($cd, 'BP-');
        });
    }
    if ($filteredBarangs->isEmpty()) {
        $filteredBarangs = $barangs;
    }

    $ref = request('ref', 'detail');
    if ($isEdit) {
        $backDetailUrl = ($ref === 'index')
            ? route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => $curKomoditas])
            : route('qc.inbound.show', [$qc->qc_id, 'view' => 'mobile']);
        $backDetailLabel = ($ref === 'index') ? 'Batal ke Riwayat' : 'Batal ke Detail';
    } else {
        $backDetailUrl = route('qc.inbound.index', ['view' => 'mobile', 'kategori_barang' => $curKomoditas]);
        $backDetailLabel = 'Riwayat ' . $curKomoditas;
    }

    // Nilai Halal & Higiene Transportasi (Adaptif Create / Edit)
    $bebasCemaranVal = (int) old('bebas_cemaran_st', $isEdit ? ($qc->bebas_cemaran_st ? 1 : 0) : 1);
    $angkutHaramVal = (int) old('angkut_barang_haram_st', $isEdit ? ($qc->angkut_barang_haram_st ? 1 : 0) : 0);
    $terdaftarLppomVal = (int) old('terdaftar_lppom_st', $isEdit ? ($qc->terdaftar_lppom_st ? 1 : 0) : 1);
    $adaSertifikatVal = (int) old('ada_sertifikat_halal_st', $isEdit ? ($qc->ada_sertifikat_halal_st ? 1 : 0) : 1);
    $sertifikatBerlakuVal = (int) old('sertifikat_halal_berlaku_st', $isEdit ? ($qc->sertifikat_halal_berlaku_st ? 1 : 0) : 1);

    // Nilai Tab 2 (Adaptif Create / Edit)
    $statusRawVal = old('bp_status_raw_material', $firstDetail?->status_raw_material ?? 'OK');
    $kemasanKondisiVal = old('bp_kemasan_kondisi', $firstDetail?->kemasan_kondisi ?? 'OK');

    $isiKeringChecked = (bool) old('bp_isi_kering', $isEdit ? ($firstDetail?->isi_kering ?? false) : true);
    $isiBasahChecked = (bool) old('bp_isi_basah', $firstDetail?->isi_basah ?? false);
    $isiGumpalChecked = (bool) old('bp_isi_gumpal', $firstDetail?->isi_gumpal ?? false);
    $isiBerminyakChecked = (bool) old('bp_isi_berminyak', $firstDetail?->isi_berminyak ?? false);

    $kemasanKotorChecked = (bool) old('bp_kemasan_kotor', $firstDetail?->kemasan_kotor ?? false);
    $kemasanApekChecked = (bool) old('bp_kemasan_apek', $firstDetail?->kemasan_apek ?? false);
    $kemasanJamurChecked = (bool) old('bp_kemasan_jamur', $firstDetail?->kemasan_jamur ?? false);
    $kemasanSobekChecked = (bool) old('bp_kemasan_sobek', $firstDetail?->kemasan_sobek ?? false);

    $totalGrossEdit = $isEdit ? (float) $qc->details->sum('qty_timbang_gross') : 0;
    $totalRejectEdit = $isEdit ? (float) $qc->details->sum('qty_reject') : 0;
    $totalNettoEdit = $isEdit ? (float) $qc->details->sum('qty_netto_lolos') : 0;

    $kesimpulanVal = old('bp_kesimpulan', $isEdit ? ($qc->status_qc === 'DITOLAK_TOTAL' ? 'TOLAK' : 'TERIMA') : 'TERIMA');

    $defaultNamaJenis = match($curKomoditas) {
        'MSG'      => 'Monosodium Glutamat Murni 99%',
        'GARAM'    => 'Garam Halus Beryodium K-40',
        'PERENYAH' => 'Perenyah Kerupuk STPP Food Grade',
        'BUMBU'    => 'Bumbu Tabur Balado Spesial',
        default    => 'Bahan Penolong Murni'
    };

    $kickerModClass = match($curKomoditas) {
        'MSG'      => 'kicker-msg',
        'GARAM'    => 'kicker-garam',
        'PERENYAH' => 'kicker-perenyah',
        'BUMBU'    => 'kicker-bumbu',
        default    => '',
    };

    $komoditasDisplay = $curKomoditas === 'BAHAN_PENOLONG' ? 'Bahan Penolong' : $curKomoditas;
@endphp

<div style="max-width: 880px; margin: 0 auto; padding-bottom: 2rem; width: 100%; box-sizing: border-box;">
    {{-- 1. HEADER CARD MOBILE BAHAN PENOLONG (CLEAN ENTERPRISE) --}}
    <div class="qc-header-card">
        <div class="qc-header-content">
            <div class="qc-header-main">
                <div class="qc-header-badges">
                    <span class="qc-kicker-badge {{ $kickerModClass }}" id="badgeKickerKomoditas">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $isEdit ? 'KOREKSI HASIL SAMPLING • ' . $curKomoditas : 'KENDALI MUTU INBOUND • ' . $curKomoditas }}
                    </span>
                    <span id="badgeDocNo" class="qc-doc-badge">
                        No. Dok: {{ $docNo }}
                    </span>
                </div>
                <h1 id="titleFormHaccp" class="qc-header-title">
                    {{ $isEdit ? 'Koreksi Tiket #' . $qc->qc_no : 'Sampling Mutu Bahan Penolong (' . $komoditasDisplay . ')' }}
                </h1>
                <p id="descFormHaccp" class="qc-header-sub">
                    @if ($isEdit)
                        Koreksi Parameter Fisik Kering/Gumpal, Kemasan Zak &amp; Higienitas &bull; Dibuat pada {{ $qc->created_at?->setTimezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') }} WIB
                    @else
                        Standar HACCP {{ $docNo }} &bull; Pemeriksaan Fisik Kering/Gumpal, Kemasan Zak, CoA &amp; Higienitas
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
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'PLASTIK']) }}" class="komoditas-pill" id="btnKomoditas_PLASTIK">Plastik</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'KARTON']) }}" class="komoditas-pill" id="btnKomoditas_KARTON">Karton</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'MSG']) }}" class="komoditas-pill {{ $curKomoditas === 'MSG' ? 'active' : '' }}" id="btnKomoditas_MSG">MSG</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'GARAM']) }}" class="komoditas-pill {{ $curKomoditas === 'GARAM' ? 'active' : '' }}" id="btnKomoditas_GARAM">Garam</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'PERENYAH']) }}" class="komoditas-pill {{ $curKomoditas === 'PERENYAH' ? 'active' : '' }}" id="btnKomoditas_PERENYAH">Perenyah</a>
            <a href="{{ route('qc.inbound.create', ['kategori_barang' => 'BUMBU']) }}" class="komoditas-pill {{ $curKomoditas === 'BUMBU' ? 'active' : '' }}" id="btnKomoditas_BUMBU">Bumbu</a>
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

    {{-- 3. STICKY TAB SWITCHER KHUSUS BAHAN PENOLONG (2 TAB >= 48PX) --}}
    <div class="qc-tab-2col" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem; margin-bottom: 1rem;" id="qcTabNav">
        <button type="button" class="btn active-tab-btn" id="tabBtn1" onclick="switchBpTab(1, false, true)">
            <span>1. Dokumen &amp; Armada</span>
        </button>
        <button type="button" class="btn" id="tabBtn2" onclick="switchBpTab(2, false, true)">
            <span>2. Mutu Bahan &amp; Fisik</span>
        </button>
    </div>

    @php
        $formAction = $isEdit ? route('qc.inbound.update', $qc->qc_id) : route('qc.inbound.store');
    @endphp

    <form action="{{ $formAction }}" method="POST" id="qcBpForm" style="display: flex; flex-direction: column; gap: 1.25rem;">
        @csrf
        @if ($isEdit)
            @method('PUT')
            <input type="hidden" name="qc_id" id="qcIdInput" value="{{ $qc->qc_id }}">
            <input type="hidden" name="ref" value="{{ $ref }}">
        @endif
        <input type="hidden" name="form_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="view" value="mobile">
        <input type="hidden" name="kategori_barang" id="kategoriBarangInput" value="{{ $curKomoditas }}">
        <input type="hidden" name="status_uji_goreng" value="SELESAI">
        <input type="hidden" name="tahap_uji" value="{{ old('tahap_uji', $qc->tahap_uji ?? 'PENGUJIAN_1') }}">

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
                <span class="inspection-bar-badge" id="badgeInspectionDocCode">{{ $docCode }}</span>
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
                                <label class="qc-field-label">Referensi PO {{ $komoditasDisplay }} <span style="font-size: 0.72rem; color: #64748b; font-weight: normal;">(Opsional)</span></label>
                            </div>
                            <select name="po_id" id="poSelect" class="form-control" data-po-sync-url="{{ route('qc.inbound.ajax_open_pos') }}" data-komoditas="{{ $curKomoditas }}" onchange="onPoSelected(this)" style="font-weight: 700; width: 100%; box-sizing: border-box;">
                                @if ($bpPos->isEmpty())
                                    <option value="">-- Tidak Ada PO {{ $komoditasDisplay }} Aktif / Kiriman Langsung --</option>
                                @else
                                    <option value="">-- Tanpa PO / Kiriman Langsung {{ $komoditasDisplay }} --</option>
                                    @foreach ($bpPos as $p)
                                        @php
                                            $poCats = $getPoCommodities($p);
                                            $curDetails = $p->details->filter(fn($d) => $isMatchKomoditas($classifyBarang($d)));
                                            $itemNames = $curDetails->map(fn($d) => $d->barang?->barang_nm)->filter()->unique()->implode(', ');
                                            $totalSisa = $curDetails->sum(fn($d) => $d->sisa_belum_qc_qty);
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
                                                data-supplier-nm="{{ $p->supplier?->supplier_nm }}"
                                                data-gudang-id="{{ $p->gudang_id }}"
                                                data-search="{{ strtolower($p->po_no . ' ' . ($p->supplier?->supplier_nm ?? '') . ' ' . $itemNames . ' ' . implode(' ', $openReplaceReturNos)) }}"
                                                {{ $isSelectedPo ? 'selected' : '' }}>
                                            {{ $p->po_no }} &bull; {{ $p->supplier?->supplier_nm }} ({{ $itemNames ?: $komoditasDisplay }} - Sisa: {{ number_format($totalSisa, 0, ',', '.') }})@if($openReplaceQty > 0) [Pengganti Retur: {{ implode(', ', $openReplaceReturNos) }} &bull; Sisa: {{ number_format($openReplaceQty, 0, ',', '.') }}]@endif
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
                                        {{ $g->display_name ?? $g->gudang_nm }}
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
                            <input type="text" name="surat_jalan_supplier" id="inputNoSJ" class="form-control" placeholder="SJ-BP-4432" value="{{ old('surat_jalan_supplier', $qc->surat_jalan_supplier ?? ($qc->nomor_do ?? '')) }}" style="font-weight: 700; width: 100%; box-sizing: border-box;">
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
                    <div class="bp-subcard">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header" style="display: flex; justify-content: space-between; align-items: center;">
                                <label class="qc-field-label" style="font-weight: 800; color: #0f172a;">
                                    Mitra Supplier / Produsen {{ $komoditasDisplay }} <span style="color:#ef4444;">*</span>
                                </label>
                                <span id="badgeLockSupplier" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                            </div>
                            <select name="supplier_id" id="supplierSelect" class="form-control" required onchange="onSupplierSelected(this)" style="font-weight: 700; font-size: 0.85rem;">
                                <option value="">-- Pilih Mitra Supplier / Produsen {{ $komoditasDisplay }} --</option>
                                @foreach ($bpSuppliers as $s)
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
                                    <span>Item Bahan dalam PO (<span id="countPoItemsBadge">0</span> Item):</span>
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
                                        Nama Bahan Baku {{ $komoditasDisplay }} <span style="color:#ef4444;">*</span>
                                    </label>
                                    <span id="badgeLockBarang" class="badge-po-locked" style="display: none; font-size: 0.7rem; font-weight: 800; color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 6px; border: 1px solid #bbf7d0;">Terkunci dari PO</span>
                                </div>
                                <select name="bp_barang_id" id="bpBarangSelect" class="form-control" style="font-weight: 700;" onchange="onBpBarangChanged(this)" required>
                                    @foreach ($filteredBarangs as $b)
                                        @php
                                            $satNm = $b->satuanDasar?->satuan_nm ?? 'KG';
                                            $satCd = strtoupper($b->satuanDasar?->satuan_cd ?? 'KG');
                                            $selectedBarangId = old('bp_barang_id', $firstDetail?->barang_id);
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
                                    <label class="qc-field-label">Nama Jenis (Spesifikasi / Grade)</label>
                                </div>
                                <input type="text" name="nama_jenis" id="bpNamaJenisInput" list="listBpJenis" class="form-control" placeholder="Contoh: {{ $defaultNamaJenis }}" value="{{ old('nama_jenis', $qc->nama_jenis ?? $defaultNamaJenis) }}" style="font-weight: 700;">
                                <datalist id="listBpJenis">
                                    @if($curKomoditas === 'MSG')
                                        <option value="Monosodium Glutamat Murni 99%">
                                        <option value="MSG Miwon Crystal Mesh 40-60">
                                        <option value="MSG Ajinomoto Food Grade">
                                        <option value="MSG Sasa Kristal Halus">
                                    @elseif($curKomoditas === 'GARAM')
                                        <option value="Garam Halus Beryodium K-40">
                                        <option value="Garam Industri Non-Yodium">
                                        <option value="Garam Kristal Refina 99.5%">
                                        <option value="Garam Dapur Cap Kapal">
                                    @elseif($curKomoditas === 'PERENYAH')
                                        <option value="Perenyah Kerupuk STPP Food Grade">
                                        <option value="Sodium Tripolyphosphate Food Grade">
                                        <option value="Sodium Bicarbonate Pengembang">
                                        <option value="STPP Brataco Chemical Grade A">
                                    @elseif($curKomoditas === 'BUMBU')
                                        <option value="Bumbu Balado Spesial">
                                        <option value="Bumbu Chilli Seasalt Extra Pedas">
                                        <option value="Bumbu Chilli Lemon Segar">
                                        <option value="Bumbu Seasalt Gurih Original">
                                        <option value="Bumbu BBQ Panggang">
                                        <option value="Bumbu Kaldu Rasa Ayam Gurih">
                                    @endif
                                </datalist>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0; width: 100%;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Negara Produsen</label>
                            </div>
                            <input type="text" name="negara_produsen" id="inputNegaraProdusen" class="form-control" value="{{ old('negara_produsen', $qc->negara_produsen ?? 'Indonesia') }}" style="font-weight: 700; width: 100%; box-sizing: border-box;">
                        </div>
                        <input type="hidden" name="nama_produsen" id="inputNamaProdusen" value="{{ old('nama_produsen', $qc->nama_produsen ?? ($qc->supplier?->supplier_nm ?? '')) }}">
                    </div>

                    {{-- 4. ARMADA & SOPIR --}}
                    <div class="qc-grid-2col">
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Plat Truk / Mobil Box</label>
                            </div>
                            <input type="text" name="plat_nomor_truk" id="inputPlatNomor" class="form-control" placeholder="AD 8234 QP" value="{{ old('plat_nomor_truk', $qc->plat_nomor_truk ?? '') }}" style="text-transform: uppercase; font-weight: 800;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Nama Sopir</label>
                            </div>
                            <input type="text" name="sopir_nama" id="inputNamaSupir" class="form-control" placeholder="Nama pengemudi" value="{{ old('sopir_nama', $qc->sopir_nama ?? '') }}">
                        </div>
                    </div>

                    {{-- 5. SUBCARD: KUANTITAS & CONTOH SAMPLE --}}
                    <div class="bp-subcard">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                            <span class="qc-subcard-title">KUANTITAS PENGIRIMAN &amp; CONTOH SAMPLE</span>
                            <span id="labelSubcardNetto" class="font-mono" style="font-size: 0.8rem; font-weight: 800; color: #15803d;">
                                Netto Lolos: {{ $isEdit ? number_format($totalNettoEdit, 2, ',', '.') : '0.00' }} KG
                            </span>
                        </div>

                        <div class="qc-grid-2col">
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah Surat Jalan (KG) <span style="color:#ef4444;">*</span></label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0.01" inputmode="decimal" name="jumlah_surat_jalan" id="inputJumlahSJ" class="form-control font-mono" placeholder="1000.00" value="{{ old('jumlah_surat_jalan', $isEdit ? (float)($qc->jumlah_surat_jalan ?? $totalGrossEdit) : '') }}" style="font-weight: 800;" required>
                                    <span class="input-suffix-text">KG</span>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah di Pabrik (KG)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0" inputmode="decimal" name="jumlah_di_pabrik" id="inputJumlahPabrik" class="form-control font-mono" placeholder="1000.00" value="{{ old('jumlah_di_pabrik', $isEdit ? (float)($qc->jumlah_di_pabrik ?? $totalGrossEdit) : '') }}" style="font-weight: 800;">
                                    <span class="input-suffix-text">KG</span>
                                </div>
                            </div>
                        </div>

                        {{-- Jumlah Sample Diperiksa (Default 200 gr sesuai Dokumen HACCP) --}}
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 0.25rem; border-top: 1px dashed #cbd5e1; padding-top: 0.55rem; flex-wrap: wrap;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="font-size: 0.8rem; font-weight: 800; color: #1e293b;">Sampel QC Diperiksa:</span>
                                <div class="input-suffix-wrap" style="max-width: 120px;">
                                    <input type="number" step="any" min="1" inputmode="decimal" name="jumlah_sample_gr" id="inputJumlahSampleGr" class="form-control font-mono" placeholder="200" value="{{ old('jumlah_sample_gr', $isEdit ? (float)($qc->jumlah_sample_gr ?: ($firstDetail?->jumlah_sample_gr ?: 200)) : 200) }}" style="text-align: right; font-weight: 900; color: #0f172a; height: 38px !important; min-height: 38px !important;">
                                    <span class="input-suffix-text">gr</span>
                                </div>
                            </div>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">
                                Standar HACCP sampling: 200 gram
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
                    <span class="card-step-tag">AUDIT SJH</span>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 0.85rem;">
                    <div>
                        <div style="font-size: 0.85rem; font-weight: 800; color: #0f172a; margin-bottom: 0.55rem;">
                            1. Kondisi Transportasi (Truk Pengangkut) <span style="color:#ef4444;">*</span>
                        </div>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.65rem;">
                            <label class="transport-radio-card {{ $bebasCemaranVal === 1 ? 'active' : '' }}" id="cardTransportClean">
                                <input type="radio" name="bebas_cemaran_st" value="1" {{ $bebasCemaranVal === 1 ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Tidak Ada Cemaran / Kotoran</div>
                                    <div class="transport-card-desc">Bebas bau menyengat, air, oli, najis &amp; cemaran kimia</div>
                                </div>
                            </label>
                            <label class="transport-radio-card is-danger {{ $bebasCemaranVal === 0 ? 'active' : '' }}" id="cardTransportDirty">
                                <input type="radio" name="bebas_cemaran_st" value="0" {{ $bebasCemaranVal === 0 ? 'checked' : '' }} onchange="updateTransportCard(this)">
                                <div class="transport-card-text">
                                    <div class="transport-card-title">Ada Cemaran / Tercemar</div>
                                    <div class="transport-card-desc">Truk basah, berbau tajam, berdebu atau ada ceceran</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Audit Halal Rows --}}
                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">2. Apakah barang diangkut bersama dengan barang haram?</div>
                                <div class="halal-qa-sub">Armada tidak pernah digunakan bersamaan untuk mengangkut barang non-halal</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $angkutHaramVal === 0 ? 'active ok' : '' }}" id="btn_angkut_haram_no" onclick="setHalalToggle('angkut_barang_haram', 0)">Tidak</button>
                                <button type="button" class="segmented-toggle-btn {{ $angkutHaramVal === 1 ? 'active danger' : '' }}" id="btn_angkut_haram_yes" onclick="setHalalToggle('angkut_barang_haram', 1)">Ya</button>
                            </div>
                            <input type="hidden" name="angkut_barang_haram_st" id="input_angkut_barang_haram" value="{{ $angkutHaramVal }}">
                        </div>
                        <input type="text" name="komentar_transportasi" id="inputKomentarTransportasi" class="form-control" placeholder="Komentar transportasi (opsional)..." value="{{ old('komentar_transportasi', $qc->komentar_transportasi ?? '') }}" style="font-size: 0.85rem;">
                    </div>

                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">3. Terdaftar &amp; disetujui oleh LPPOM MUI / BPJPH?</div>
                                <div class="halal-qa-sub">Bahan penolong resmi terdaftar dalam daftar bahan halal yang disetujui</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $terdaftarLppomVal === 1 ? 'active ok' : '' }}" id="btn_lppom_yes" onclick="setHalalToggle('terdaftar_lppom', 1)">Ya</button>
                                <button type="button" class="segmented-toggle-btn {{ $terdaftarLppomVal === 0 ? 'active danger' : '' }}" id="btn_lppom_no" onclick="setHalalToggle('terdaftar_lppom', 0)">Tidak</button>
                            </div>
                            <input type="hidden" name="terdaftar_lppom_st" id="input_terdaftar_lppom" value="{{ $terdaftarLppomVal }}">
                        </div>
                        <input type="text" name="komentar_lppom" id="inputKomentarLppom" class="form-control" placeholder="Komentar LPPOM (opsional)..." value="{{ old('komentar_lppom', $qc->komentar_lppom ?? '') }}" style="font-size: 0.85rem;">
                    </div>

                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">4. Mempunyai sertifikat halal produsen?</div>
                                <div class="halal-qa-sub">Salinan sertifikat halal resmi atau logo halal tertera jelas pada dokumen &amp; kemasan</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $adaSertifikatVal === 1 ? 'active ok' : '' }}" id="btn_sertifikat_yes" onclick="setHalalToggle('ada_sertifikat_halal', 1)">Ada</button>
                                <button type="button" class="segmented-toggle-btn {{ $adaSertifikatVal === 0 ? 'active danger' : '' }}" id="btn_sertifikat_no" onclick="setHalalToggle('ada_sertifikat_halal', 0)">Tidak</button>
                            </div>
                            <input type="hidden" name="ada_sertifikat_halal_st" id="input_ada_sertifikat_halal" value="{{ $adaSertifikatVal }}">
                        </div>
                        <input type="text" name="komentar_sertifikat" id="inputKomentarSertifikat" class="form-control" placeholder="Komentar sertifikat (opsional)..." value="{{ old('komentar_sertifikat', $qc->komentar_sertifikat ?? '') }}" style="font-size: 0.85rem;">
                    </div>

                    <div class="halal-qa-row">
                        <div class="halal-qa-header">
                            <div class="halal-qa-info">
                                <div class="halal-qa-title">5. Sertifikat halal masih berlaku?</div>
                                <div class="halal-qa-sub">Masa aktif sertifikat halal belum kadaluarsa saat kedatangan barang</div>
                            </div>
                            <div class="segmented-toggle">
                                <button type="button" class="segmented-toggle-btn {{ $sertifikatBerlakuVal === 1 ? 'active ok' : '' }}" id="btn_berlaku_yes" onclick="setHalalToggle('sertifikat_halal_berlaku', 1)">Berlaku</button>
                                <button type="button" class="segmented-toggle-btn {{ $sertifikatBerlakuVal === 0 ? 'active danger' : '' }}" id="btn_berlaku_no" onclick="setHalalToggle('sertifikat_halal_berlaku', 0)">Kadaluarsa</button>
                            </div>
                            <input type="hidden" name="sertifikat_halal_berlaku_st" id="input_sertifikat_halal_berlaku" value="{{ $sertifikatBerlakuVal }}">
                        </div>
                        <input type="text" name="komentar_berlaku" id="inputKomentarBerlaku" class="form-control" placeholder="Komentar validitas (opsional)..." value="{{ old('komentar_berlaku', $qc->komentar_berlaku ?? '') }}" style="font-size: 0.85rem;">
                    </div>
                </div>
            </div>
        </div>

        {{-- ========================================================================= --}}
        {{-- TAHAP 2: PEMERIKSAAN KUALITAS BAHAN PENOLONG & DISPOSISI                   --}}
        {{-- ========================================================================= --}}
        <div id="qcSection2" style="display: none; flex-direction: column; gap: 1rem;">
            <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
                <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span class="card-step-badge">2</span>
                        <div>
                            <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Pengujian Mutu Bahan &amp; Fisik</h2>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Analisa kondisi isi, kekeringan, kemasan zak &amp; toleransi reject</span>
                        </div>
                    </div>
                    <span class="card-step-tag">MUTU FISIK</span>
                </div>

                <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 1rem; width: 100%; box-sizing: border-box;">
                    {{-- INFO STRIP ITEM & SPESIFIKASI JENIS --}}
                    <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 0.65rem 0.95rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem;">
                            <span style="font-weight: 800; color: #64748b;">Bahan Baku:</span>
                            <span id="tab2InfoBarang" style="font-weight: 800; color: #0f172a;">-</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem;">
                            <span style="font-weight: 800; color: #64748b;">Jenis:</span>
                            <span id="tab2InfoJenis" style="font-weight: 800; color: var(--qc-module-tint-text, #3730a3);">-</span>
                        </div>
                    </div>

                    {{-- SUBCARD 1: ISI RAW MATERIAL & KEMASAN STATUS --}}
                    <div class="bp-subcard">
                        <span class="qc-subcard-title">STATUS ISI RAW MATERIAL &amp; KONDISI KEMASAN</span>
                        <div class="qc-grid-2col">
                            <div>
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Isi Raw Material</label>
                                </div>
                                <div class="modern-choice-grid">
                                    <button type="button" class="modern-choice-btn {{ $statusRawVal === 'OK' ? 'active ok' : '' }}" id="btnRawOk" onclick="setRawMaterialStatus('OK')">
                                        <span>OK</span>
                                    </button>
                                    <button type="button" class="modern-choice-btn {{ $statusRawVal !== 'OK' ? 'active danger' : '' }}" id="btnRawTdkStd" onclick="setRawMaterialStatus('TDK_STD')">
                                        <span>TDK STD</span>
                                    </button>
                                </div>
                                <input type="hidden" name="bp_status_raw_material" id="inputRawMaterial" value="{{ $statusRawVal }}">
                            </div>

                            <div>
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Kondisi Kemasan</label>
                                </div>
                                <div class="modern-choice-grid">
                                    <button type="button" class="modern-choice-btn {{ $kemasanKondisiVal === 'OK' ? 'active ok' : '' }}" id="btnKemasanOk" onclick="setKemasanKondisi('OK')">
                                        <span>OK</span>
                                    </button>
                                    <button type="button" class="modern-choice-btn {{ $kemasanKondisiVal !== 'OK' ? 'active danger' : '' }}" id="btnKemasanTdkStd" onclick="setKemasanKondisi('TIDAK_STANDARD')">
                                        <span>TDK STD</span>
                                    </button>
                                </div>
                                <input type="hidden" name="bp_kemasan_kondisi" id="inputKemasanKondisi" value="{{ $kemasanKondisiVal }}">
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 2: KONDISI FISIK ISI (2x2 GRID ANTI-COLLAPSE) --}}
                    <div class="bp-subcard">
                        <span class="qc-subcard-title">KONDISI FISIK ISI (RAW MATERIAL)</span>
                        <div class="qc-check-grid modern-checklist-grid">
                            <div class="modern-check-card is-ok {{ $isiKeringChecked ? 'is-checked' : '' }}" id="card_bp_isi_kering" onclick="toggleModernCheck('checkIsiKering')">
                                <div class="modern-check-label">
                                    <span>KERING</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkIsiKering">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_isi_kering" id="checkIsiKering" value="1" style="display:none;" {{ $isiKeringChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card is-danger {{ $isiBasahChecked ? 'is-checked' : '' }}" id="card_bp_isi_basah" onclick="toggleModernCheck('checkIsiBasah')">
                                <div class="modern-check-label">
                                    <span>BASAH</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkIsiBasah">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_isi_basah" id="checkIsiBasah" value="1" style="display:none;" {{ $isiBasahChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card is-warning {{ $isiGumpalChecked ? 'is-checked' : '' }}" id="card_bp_isi_gumpal" onclick="toggleModernCheck('checkIsiGumpal')">
                                <div class="modern-check-label">
                                    <span>GUMPAL</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkIsiGumpal">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_isi_gumpal" id="checkIsiGumpal" value="1" style="display:none;" {{ $isiGumpalChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card is-warning {{ $isiBerminyakChecked ? 'is-checked' : '' }}" id="card_bp_isi_berminyak" onclick="toggleModernCheck('checkIsiBerminyak')">
                                <div class="modern-check-label">
                                    <span>BERMINYAK</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkIsiBerminyak">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_isi_berminyak" id="checkIsiBerminyak" value="1" style="display:none;" {{ $isiBerminyakChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 3: CHECKLIST CACAT KEMASAN / WADAH ZAK (2x2 GRID ANTI-COLLAPSE) --}}
                    <div class="bp-subcard">
                        <span class="qc-subcard-title">KONDISI KEMASAN / WADAH ZAK (KETUK JIKA CACAT)</span>
                        <div class="qc-check-grid modern-checklist-grid">
                            <div class="modern-check-card is-danger {{ $kemasanKotorChecked ? 'is-checked' : '' }}" id="card_bp_kemasan_kotor" onclick="toggleModernCheck('checkKemasanKotor')">
                                <div class="modern-check-label">
                                    <span>KOTOR</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkKemasanKotor">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_kemasan_kotor" id="checkKemasanKotor" value="1" style="display:none;" {{ $kemasanKotorChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card is-danger {{ $kemasanApekChecked ? 'is-checked' : '' }}" id="card_bp_kemasan_apek" onclick="toggleModernCheck('checkKemasanApek')">
                                <div class="modern-check-label">
                                    <span>APEK</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkKemasanApek">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_kemasan_apek" id="checkKemasanApek" value="1" style="display:none;" {{ $kemasanApekChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card is-danger {{ $kemasanJamurChecked ? 'is-checked' : '' }}" id="card_bp_kemasan_jamur" onclick="toggleModernCheck('checkKemasanJamur')">
                                <div class="modern-check-label">
                                    <span>JAMUR</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkKemasanJamur">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_kemasan_jamur" id="checkKemasanJamur" value="1" style="display:none;" {{ $kemasanJamurChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>

                            <div class="modern-check-card is-danger {{ $kemasanSobekChecked ? 'is-checked' : '' }}" id="card_bp_kemasan_sobek" onclick="toggleModernCheck('checkKemasanSobek')">
                                <div class="modern-check-label">
                                    <span>SOBEK</span>
                                </div>
                                <div class="modern-check-indicator" id="indicator_checkKemasanSobek">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <input type="checkbox" name="bp_kemasan_sobek" id="checkKemasanSobek" value="1" style="display:none;" {{ $kemasanSobekChecked ? 'checked' : '' }} onchange="onModernCheckboxChanged(this)">
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 4: HASIL PEMERIKSAAN KUANTITAS --}}
                    <div class="bp-subcard">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem;">
                            <span class="qc-subcard-title">HASIL PEMERIKSAAN KUANTITAS</span>
                            <span id="labelBpNetto" class="font-mono" style="font-size: 0.9rem; font-weight: 900; color: var(--qc-module-tint-text, #3730a3); background: #ffffff; padding: 4px 10px; border-radius: 8px; border: 1.5px solid var(--qc-module-tint-border, #c7d2fe);">
                                {{ $isEdit ? number_format($totalNettoEdit, 2, ',', '.') : '0.00' }} KG
                            </span>
                        </div>

                        <div class="qc-grid-2col">
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label">Jumlah Lolos / Gross (KG) <span style="color:#ef4444;">*</span></label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0" inputmode="decimal" name="bp_qty_gross" id="bpQtyGross" class="form-control font-mono" placeholder="0.00" value="{{ old('bp_qty_gross', $isEdit ? $totalGrossEdit : '') }}" style="font-weight: 800;" required>
                                    <span class="input-suffix-text">KG</span>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <div class="qc-field-header">
                                    <label class="qc-field-label" style="color: #991b1b;">Qty Reject / Rusak (KG)</label>
                                </div>
                                <div class="input-suffix-wrap">
                                    <input type="number" step="0.01" min="0" inputmode="decimal" name="bp_qty_reject" id="bpQtyReject" class="form-control font-mono" placeholder="0.00" value="{{ old('bp_qty_reject', $isEdit ? $totalRejectEdit : 0) }}" style="font-weight: 800; color: #991b1b;">
                                    <span class="input-suffix-text" style="color: #991b1b;">KG</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- SUBCARD 5: KESIMPULAN & KOMENTAR PEMERIKSAAN --}}
                    <div class="bp-subcard">
                        <input type="hidden" name="bp_kesimpulan" id="inputBpKesimpulan" value="{{ $kesimpulanVal }}">
                        <input type="hidden" name="kesimpulan_qc" id="inputKesimpulanQc" value="{{ $kesimpulanVal }}">

                        <div class="qc-disposisi-grid">
                            <div class="qc-disposisi-card {{ $kesimpulanVal !== 'TOLAK' ? 'active terima' : 'terima' }}" id="cardDisposisiTerima" onclick="setKesimpulanBp('TERIMA')">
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
                                        <input type="number" step="any" min="0" name="qty_terima" id="inputQtyTerima" class="qc-disposisi-input font-mono" value="{{ $isEdit ? ($kesimpulanVal === 'TOLAK' ? 0 : $totalNettoEdit) : 0 }}" readonly>
                                        <span class="qc-disposisi-unit">kg</span>
                                    </div>
                                </div>
                            </div>

                            <div class="qc-disposisi-card {{ $kesimpulanVal === 'TOLAK' ? 'active tolak' : 'tolak' }}" id="cardDisposisiTolak" onclick="setKesimpulanBp('TOLAK')">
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
                                        <input type="number" step="any" min="0" name="qty_tolak" id="inputQtyTolak" class="qc-disposisi-input font-mono" value="{{ $isEdit ? ($kesimpulanVal === 'TOLAK' ? $totalGrossEdit : $totalRejectEdit) : 0 }}" readonly>
                                        <span class="qc-disposisi-unit">kg</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <div class="qc-field-header">
                                <label class="qc-field-label">Catatan / Komentar Pengujian</label>
                            </div>
                            <textarea name="bp_komentar" id="inputBpKomentar" rows="3" class="form-control" placeholder="Komentar hasil uji mutu bahan penolong..." style="font-size: 0.85rem; line-height: 1.45;">{{ old('bp_komentar', $firstDetail?->catatan_dtl ?: ($qc->catatan_umum ?? '')) }}</textarea>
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
                                    <option value="Ahmad Farhan, S.T (Ka. Gudang)">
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
                <span id="dockNextText">Lanjut ke 2. Mutu Bahan &amp; Fisik</span>
                <svg id="dockNextIcon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>

        {{-- FULLSCREEN LOADING OVERLAY --}}
        <div id="qcSubmitOverlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.72); z-index: 999999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div style="background: #ffffff; padding: 1.75rem 2rem; border-radius: 16px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25); max-width: 320px; margin: 1rem; width: 90%;">
                <div style="width: 48px; height: 48px; border: 4px solid #e2e8f0; border-top-color: var(--qc-module-accent, #4338ca); border-radius: 50%; animation: qcSpin 0.8s linear infinite; margin: 0 auto 1.15rem;"></div>
                <div style="font-weight: 800; font-size: 1.05rem; color: #0f172a; margin-bottom: 0.4rem;" id="overlayTitle">{{ $isEdit ? 'Memperbarui Data QC Bahan Penolong...' : 'Menyimpan Data QC Bahan Penolong...' }}</div>
                <div style="font-size: 0.8rem; color: #64748b; line-height: 1.45;">Sedang memvalidasi mutu &amp; meneruskan ke gudang. Mohon tunggu.</div>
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
                gross: {{ $totalGrossEdit }},
                reject: {{ $totalRejectEdit }},
                netto: {{ $totalNettoEdit }},
                kesimpulan_qc: '{{ $qc->status_qc === "DITOLAK_TOTAL" ? "TOLAK" : "TERIMA" }}'
            } @else null @endif,
            poDetailsUrl: "{{ url('gudang/qc/inbound/po') }}",
            poList: {!! json_encode($poListData) !!},
            poListData: {!! json_encode($poListData) !!},
            initialKomoditas: '{{ $curKomoditas }}'
        };
        window.appConfig = window.qcConfig;
        window.poDataMap = window.qcConfig.poList;
    </script>
    <script src="{{ asset('js/gudang/qc/bahan-penolong/bahan-penolong-create.js') }}?v={{ filemtime(public_path('js/gudang/qc/bahan-penolong/bahan-penolong-create.js')) }}"></script>
    <script src="{{ asset('js/gudang/qc/mobile/qc-po-sync.js') }}?v={{ filemtime(public_path('js/gudang/qc/mobile/qc-po-sync.js')) }}"></script>
@endpush
@endsection
