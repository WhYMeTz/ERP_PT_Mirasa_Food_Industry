@extends('layouts.app')

@php
    $isEdit = $isEdit ?? false;
    $pakai = $pakai ?? null;
    $existingItems = $existingItems ?? [];

    $initTujuanVal = (string) old('tujuan_pemakaian', $isEdit ? ($pakai->tujuan_pemakaian ?? '') : 'PRODUKSI BERKO');
    $initIsPack = \App\Models\MasterData\MstLiniProduksi::isPackagingTujuanName(
        $initTujuanVal,
        old('tujuan_pemakaian') ? null : ($isEdit && $pakai?->lini_id ? (int) $pakai->lini_id : null)
    );
    $initPakaiNo = old('pakai_no', $isEdit ? $pakai->pakai_no : $autoNo);
    $initPakaiTgl = old('pakai_tgl', $isEdit && $pakai?->pakai_tgl ? $pakai->pakai_tgl->format('Y-m-d') : date('Y-m-d'));
    $initShiftCd = strtoupper((string) old('shift_cd', $isEdit ? ($pakai->shift_cd ?? 'A') : 'A'));
    $initGudangId = old('gudang_id', $isEdit ? $pakai->gudang_id : $userGudangId);
    $initGudangTujuanId = old('gudang_tujuan_id', $isEdit ? $pakai->gudang_tujuan_id : '');
    $initLokasiPabrik = old('lokasi_pabrik', $isEdit ? ($pakai->lokasi_pabrik ?? 'MFI') : 'MFI');
    $initTargetFgId = old('target_barang_jadi_id', $isEdit ? $pakai->target_barang_jadi_id : '');
    $initCatatanTxt = old('catatan_txt', $isEdit ? ($pakai->catatan_txt ?? '') : '');
@endphp

@section('title', $isEdit ? 'Edit Pemakaian Bahan #' . $pakai->pakai_no . ' - ERP PT Mirasa' : 'Catat Pemakaian Bahan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/pemakaian/pemakaian-form.css') }}?v={{ filemtime(public_path('css/gudang/pemakaian/pemakaian-form.css')) }}">
@endpush

@section('content')
<div class="pk-full-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="pk-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('gudang.pemakaian.index') }}">Gudang &amp; Logistik</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('gudang.pemakaian.index') }}">Pemakaian Bahan</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $isEdit ? 'Edit Pemakaian Bahan' : 'Catat Pemakaian (BPPB)' }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="pk-header-bar">
        <div class="pk-header-info">
            @if($isEdit)
                @php
                    $revisiCount = $pakai->revisiLogs ? $pakai->revisiLogs->count() : 0;
                    $versionNo = (int) ($pakai->version_no ?? 1);
                    $isOriginalVersion = $versionNo <= 1 && $revisiCount === 0;
                    $lastUpdatedAt = $pakai->updated_dt ?? $pakai->updated_at;
                @endphp
            @endif
            <div class="pk-header-title">
                <a href="{{ $isEdit ? route('gudang.pemakaian.show', $pakai->pakai_id) : route('gudang.pemakaian.index') }}"
                   class="pk-back-link"
                   aria-label="{{ $isEdit ? 'Kembali ke detail dokumen pemakaian' : 'Kembali ke daftar pemakaian bahan' }}">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>{{ $isEdit ? 'Edit Pemakaian Bahan (BPPB)' : 'Form Pemakaian Bahan (BPPB)' }}</h1>
                <span class="pk-pill-badge pk-pill-code">{{ $initPakaiNo }}</span>
                @if($isEdit)
                    <span id="pemakaianStatusBadge" class="pk-pill-badge" style="background: #fffbeb; color: #b45309; border-color: #fde68a;" title="Stok fisik gudang langsung dipotong">
                        {{ $pakai->status_badge['label'] }}
                    </span>
                    <span class="pk-pill-badge {{ $isOriginalVersion ? 'pk-pill-version' : 'pk-pill-version-revised' }}">
                        {{ $isOriginalVersion ? 'Versi Orisinal' : 'Revisi ' . max(1, $versionNo - 1) . 'x' }}
                    </span>
                @else
                    <span id="pemakaianStatusBadge" class="pk-pill-badge" title="Stok fisik gudang langsung dipotong saat disimpan">
                        {{ $initIsPack ? 'PROSES PACKAGING' : 'PROSES PRODUKSI' }}
                    </span>
                @endif
            </div>
            @if($isEdit && (!empty($pakai->updated_by) || !empty($lastUpdatedAt)))
                <div class="pk-header-audit-meta">
                    Terakhir diubah oleh <strong>{{ $pakai->updater_name ?? $pakai->updated_by ?? '-' }}</strong>
                    @if($lastUpdatedAt)
                        pada <span class="tabular-nums">{{ \Carbon\Carbon::parse($lastUpdatedAt)->format('d/m/Y H:i') }} WIB</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="pk-header-actions">
            {{-- WIDGET TOTAL LIVE WORKSTATION (FLOATING OTOMATIS SAAT SCROLL) --}}
            <div id="liveTotalWidgetWrapper" style="min-height: 48px; display: flex; align-items: center;">
                <div id="liveTotalWidget" class="live-kpi-widget">
                    <div>
                        <div class="live-kpi-label">Total Fisik Keluar</div>
                        <div class="live-kpi-value-wrap">
                            <span id="sideTotalQtyLarge" class="live-kpi-value">0,00</span>
                            <span class="live-kpi-unit">Kg</span>
                        </div>
                    </div>
                    <div class="live-kpi-divider"></div>
                    <div id="sideGradeBreakdown" class="live-kpi-grades">
                        <span style="font-size: 0.72rem; color: #94a3b8;">Belum ada alokasi</span>
                    </div>
                    <div class="live-kpi-divider"></div>
                    <div class="live-kpi-items">
                        <strong id="sideTotalItems">0</strong> Baris
                    </div>
                    <span id="sideTotalQty" style="display:none;">0,00</span>
                    <span id="sideGudangName" style="display:none;">-</span>
                    <span id="sideTujuanName" style="display:none;">-</span>
                </div>
            </div>

            @if($isEdit)
                <a href="{{ route('gudang.pemakaian.show', $pakai->pakai_id) }}" class="btn-header-secondary">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <span>Lihat Dokumen</span>
                </a>
            @endif

            <a href="{{ route('gudang.pemakaian.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar BPPB</span>
            </a>
        </div>
    </div>

    <form action="{{ $isEdit ? route('gudang.pemakaian.update', $pakai->pakai_id) : route('gudang.pemakaian.store') }}" method="POST" id="pemakaianForm" novalidate>
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        @if(!$isEdit)
            {{-- BADGE STATUS AUTO-SAVE & PULIHKAN DRAFT --}}
            <div id="draftAutoSaveBadge" class="pk-draft-restore-banner" style="display: none;">
                <div class="pk-draft-banner-content">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    <span id="draftAutoSaveText">Draft tersimpan otomatis di browser. Layar aman di-refresh kapan saja.</span>
                </div>
                <button type="button" onclick="window.pemakaianApp.clearAndResetDraft()" class="btn-draft-discard" title="Kosongkan draft tersimpan dan mulai form baru">
                    Kosongkan Draft &amp; Mulai Baru
                </button>
            </div>
        @endif

        <div id="pemakaianValidationBanner" class="pk-validation-banner" style="display: none;"></div>

        {{-- PANEL TOOLBAR TERPADU (INFO DOKUMEN & RESEP BOM) --}}
        <div class="pk-toolbar-card">
            {{-- BAR MODE OPERASI (SEGMENTED SWITCHER) --}}
            <div class="pk-mode-bar" role="group" aria-label="Mode Pemakaian Bahan">
                <span class="pk-mode-bar-label">Mode Operasi</span>
                <div class="pk-segmented-control" id="pemakaianModeSwitcher">
                    <button type="button"
                            id="btnModeWip"
                            class="pk-segmented-btn {{ !$initIsPack ? 'active' : '' }}"
                            data-mode="WIP"
                            aria-pressed="{{ !$initIsPack ? 'true' : 'false' }}"
                            onclick="window.setPemakaianMode('WIP')">
                        Produksi (WIP)
                    </button>
                    <button type="button"
                            id="btnModeFg"
                            class="pk-segmented-btn {{ $initIsPack ? 'active' : '' }}"
                            data-mode="FG"
                            aria-pressed="{{ $initIsPack ? 'true' : 'false' }}"
                            onclick="window.setPemakaianMode('FG')">
                        Pengemasan (FG)
                    </button>
                </div>
            </div>

            {{-- BARIS 1 (4 KOLOM): NO BPPB, TANGGAL, SHIFT, GUDANG ASAL --}}
            <div class="toolbar-form-grid-4">
                <div class="toolbar-field-col">
                    <label for="pakai_no" class="toolbar-label">
                        <span>No. BPPB</span> <span style="color:#dc2626;">*</span>
                    </label>
                    <input type="text" id="pakai_no" name="pakai_no" value="{{ $initPakaiNo }}" class="toolbar-input text-mono" required>
                    <small id="pakai_no_help" class="toolbar-help-text" style="display: none;"></small>
                </div>

                <div class="toolbar-field-col">
                    <label for="pakai_tgl" class="toolbar-label">
                        <span>Tanggal Produksi</span> <span style="color:#dc2626;">*</span>
                    </label>
                    <input type="date" id="pakai_tgl" name="pakai_tgl" value="{{ $initPakaiTgl }}" class="toolbar-input" required>
                </div>

                <div class="toolbar-field-col">
                    <label for="shift_cd" class="toolbar-label">
                        <span>Shift</span> <span style="color:#dc2626;">*</span>
                    </label>
                    <select name="shift_cd" id="shift_cd" class="toolbar-select" required>
                        <option value="A" {{ $initShiftCd === 'A' ? 'selected' : '' }}>Shift A</option>
                        <option value="B" {{ $initShiftCd === 'B' ? 'selected' : '' }}>Shift B</option>
                    </select>
                </div>

                <div class="toolbar-field-col">
                    <label for="gudang_id" class="toolbar-label">
                        <span>Gudang Asal Barang</span> <span style="color:#dc2626;">*</span>
                    </label>
                    @if (!$isEdit && $userGudangId)
                        @php $lockedGdg = $gudangList->firstWhere('gudang_id', $userGudangId); @endphp
                        <input type="text" class="toolbar-input" value="{{ $lockedGdg?->display_name }} ({{ $lockedGdg?->gudang_cd }})" disabled>
                        <input type="hidden" name="gudang_id" id="gudang_id" value="{{ $userGudangId }}">
                    @else
                        <select name="gudang_id" id="gudang_id" class="toolbar-select" required onchange="onGudangChanged()">
                            <option value="">-- Pilih Gudang Asal --</option>
                            @foreach ($gudangList as $gdg)
                                <option value="{{ $gdg->gudang_id }}" {{ $initGudangId == $gdg->gudang_id ? 'selected' : '' }}>
                                    {{ $gdg->display_name }} ({{ $gdg->gudang_cd }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            {{-- BARIS 2 (3 KOLOM): PABRIK TUJUAN, TUJUAN LINI PRODUKSI, TARGET PRODUK FG --}}
            <div class="toolbar-form-grid-3">
                <div class="toolbar-field-col">
                    <label for="gudang_tujuan_id" class="toolbar-label">
                        <span>Pabrik Tujuan</span> <span style="color:#dc2626;">*</span>
                    </label>
                    <select name="gudang_tujuan_id" id="gudang_tujuan_id" class="toolbar-select" required onchange="onGudangTujuanChanged(this)">
                        <option value="">-- Pilih Pabrik Tujuan --</option>
                        @foreach ($allGudangs as $gdgTujuan)
                            @php
                                $gdgPabrik = \App\Models\MasterData\MstGudang::resolveEntityFilterCode($gdgTujuan);
                            @endphp
                            <option value="{{ $gdgTujuan->gudang_id }}" data-pabrik="{{ $gdgPabrik }}" {{ $initGudangTujuanId == $gdgTujuan->gudang_id ? 'selected' : '' }}>
                                {{ $gdgTujuan->gudang_nm }} [{{ $gdgTujuan->gudang_cd }}]
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="lokasi_pabrik" id="lokasi_pabrik" value="{{ $initLokasiPabrik }}">
                </div>

                <div class="toolbar-field-col">
                    <label for="tujuan_pemakaian" class="toolbar-label">
                        <span>Tujuan Lini Produksi</span> <span style="color:#dc2626;">*</span>
                    </label>
                    <select name="tujuan_pemakaian" id="tujuan_pemakaian" class="toolbar-select" required onchange="updateSidebarInfo()">
                        <option value="">-- Pilih Lini Produksi --</option>
                        @php
                            $wipLini = $liniList->filter(fn($l) => str_contains(strtoupper($l->kategori_lini ?? ''), 'WIP'));
                            $fgLini = $liniList->filter(fn($l) => !str_contains(strtoupper($l->kategori_lini ?? ''), 'WIP'));
                        @endphp
                        @if($wipLini->isNotEmpty())
                            <optgroup label="Lini Produksi WIP (Setengah Jadi)" data-mode="WIP">
                                @foreach($wipLini as $lini)
                                    <option value="{{ $lini->lini_nm }}" data-mode="WIP" data-is-packaging="0" {{ $initTujuanVal === $lini->lini_nm ? 'selected' : '' }}>
                                        {{ $lini->lini_nm }} {{ $lini->keterangan ? '('.$lini->keterangan.')' : '' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($fgLini->isNotEmpty())
                            <optgroup label="Lini Pengemasan / FG" data-mode="FG">
                                @foreach($fgLini as $lini)
                                    <option value="{{ $lini->lini_nm }}" data-mode="FG" data-is-packaging="1" {{ $initTujuanVal === $lini->lini_nm ? 'selected' : '' }}>
                                        {{ $lini->lini_nm }} {{ $lini->keterangan ? '('.$lini->keterangan.')' : '' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($isEdit && !empty($pakai->tujuan_pemakaian) && !$liniList->contains('lini_nm', $pakai->tujuan_pemakaian))
                            @php
                                $histIsPack = \App\Models\MasterData\MstLiniProduksi::isPackagingTujuanName($pakai->tujuan_pemakaian, $pakai->lini_id ? (int) $pakai->lini_id : null);
                            @endphp
                            <option value="{{ $pakai->tujuan_pemakaian }}" data-mode="{{ $histIsPack ? 'FG' : 'WIP' }}" data-is-packaging="{{ $histIsPack ? '1' : '0' }}" {{ $initTujuanVal === $pakai->tujuan_pemakaian ? 'selected' : '' }}>{{ $pakai->tujuan_pemakaian }} (Historis)</option>
                        @endif
                    </select>
                </div>

                <div id="targetFgWrapper" class="toolbar-field-col" style="display: {{ $initIsPack ? 'flex' : 'none' }};">
                    <label for="target_barang_jadi_id" class="toolbar-label">
                        <span>Target Produk FG</span> <span style="color:#dc2626;">*</span>
                    </label>
                    <select name="target_barang_jadi_id" id="target_barang_jadi_id" class="toolbar-select" {{ $initIsPack ? 'required' : '' }}>
                        <option value="">-- Pilih Target Produk FG --</option>
                        @foreach ($fgBarangList ?? [] as $fg)
                            <option value="{{ $fg->barang_id }}" {{ $initTargetFgId == $fg->barang_id ? 'selected' : '' }}>
                                {{ $fg->barang_nm }} ({{ $fg->barang_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- BARIS 3: RESEP BOM & AUTO-FIFO + CATATAN --}}
            <div class="pk-bom-toolbar-row">
                <div class="pk-bom-label-pill">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                    <span>Resep BOM</span>
                </div>

                <div class="pk-bom-select-wrap">
                    <select id="bom_select" name="bom_id" class="toolbar-select">
                        <option value="">-- Pilih Formula Resep Standar --</option>
                        @foreach ($bomList as $bom)
                            @php
                                $bomTargetUnit = $bom->barangJadi?->satuanDasar?->satuan_nm ?? 'Ktn';
                            @endphp
                            <option value="{{ $bom->bom_id }}"
                                    data-nomor="{{ $bom->bom_no }}"
                                    data-nama="{{ $bom->bom_nm }}"
                                    data-batch="{{ (float) $bom->batch_ukuran_qty }}"
                                    data-barang-jadi-id="{{ $bom->barang_jadi_id ?? '' }}"
                                    data-jenis-bom="{{ strtoupper((string) ($bom->barangJadi?->jenisBarang?->jenis_barang_cd ?? '')) }}"
                                    data-satuan-target="{{ $bomTargetUnit }}">
                                [{{ $bom->bom_no }}] {{ $bom->bom_nm }} (Basis: {{ number_format($bom->batch_ukuran_qty, 0, ',', '.') }} {{ $bomTargetUnit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pk-bom-target-wrap">
                    <input type="number" id="target_produksi_qty" value="100" min="1" step="1" class="toolbar-input pk-bom-target-input" title="Target Produksi">
                    <span id="bomTargetUnitLabel" class="pk-bom-target-unit">Ktn</span>
                </div>

                <input type="hidden" id="bom_grade_filter" value="">
                <div class="grade-pill-group" style="display: flex; gap: 0.3rem; align-items: center;">
                    <button type="button" class="btn-chip active" id="btnBomGradeAll" onclick="setBomGradeFilter(this, '')" style="height: 38px;">Campur</button>
                    <button type="button" class="btn-chip btn-chip-grade-a" id="btnBomGradeA" onclick="setBomGradeFilter(this, 'A')" style="height: 38px;">Grade A</button>
                    <button type="button" class="btn-chip btn-chip-grade-b" id="btnBomGradeB" onclick="setBomGradeFilter(this, 'B')" style="height: 38px;">Grade B</button>
                </div>

                <button type="button" id="btnTarikResep" class="btn-pk-primary" onclick="tarikBahanResepFifo()">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span id="btnTarikText">Muat FIFO</span>
                </button>

                <button type="button" class="btn-pk-secondary" onclick="resetItemsTable()" title="Kosongkan Baris">
                    Reset
                </button>

                <div class="pk-bom-notes-wrap">
                    <input type="text" id="catatan_txt" name="catatan_txt" value="{{ $initCatatanTxt }}" placeholder="Catatan shift / operator (opsional)..." class="toolbar-input">
                </div>
            </div>

            <div id="resepFeedback" style="margin-top: 0.75rem; display: none;"></div>
        </div>

        {{-- TABEL RINCIAN FISIK BAHAN --}}
        <div class="pk-card">
            <div class="pk-card-header">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <h2 class="pk-card-title">Rincian Fisik Bahan Dikeluarkan &amp; Alokasi Batch</h2>
                    <span class="pk-kbd-hint">
                        Tekan <kbd>Enter</kbd> untuk baris baru
                    </span>
                </div>
                <div class="pk-quick-add-group">
                    <span class="pk-quick-add-label">Tambah Cepat:</span>
                    <button type="button" data-mode-cat="WIP" class="pk-quick-btn" onclick="addRow('WIP')" style="display: {{ $initIsPack ? 'inline-flex' : 'none' }};">
                        <span class="pk-dot pk-dot-wip"></span>WIP Curah
                    </button>
                    <button type="button" data-mode-cat="BAHAN_BAKU" class="pk-quick-btn" onclick="addRow('BAHAN_BAKU')" style="display: {{ $initIsPack ? 'none' : 'inline-flex' }};">
                        <span class="pk-dot pk-dot-bb"></span>Bahan Baku
                    </button>
                    <button type="button" class="pk-quick-btn" onclick="addRow('BAHAN_PENOLONG')">
                        <span class="pk-dot pk-dot-penolong"></span>Bumbu / Penolong
                    </button>
                    <button type="button" class="pk-quick-btn" onclick="addRow('KEMASAN')">
                        <span class="pk-dot pk-dot-kemasan"></span>Kemasan
                    </button>
                    <button type="button" class="pk-quick-btn-primary" onclick="addRow('')">
                        + Baris Umum
                    </button>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="excel-grid-table" id="itemsTable">
                    <thead>
                        <tr>
                            <th style="width: 45px; text-align: center;">No</th>
                            <th style="min-width: 280px;">Kategori &amp; Nama Bahan Produksi <span style="color:#dc2626;">*</span></th>
                            <th style="min-width: 320px;">Pilihan Grade &amp; Batch (FIFO) <span style="color:#dc2626;">*</span></th>
                            <th style="width: 175px; text-align: center;">Sisa di Gudang</th>
                            <th style="width: 165px; text-align: right;">Qty Keluar <span style="color:#dc2626;">*</span></th>
                            <th style="width: 85px; text-align: center;">Satuan</th>
                            <th style="width: 50px; text-align: center;">Hapus</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        {{-- Row Template rendered via JS --}}
                    </tbody>
                    <tfoot>
                        <tr class="pk-tfoot-row">
                            <td colspan="4" class="pk-tfoot-label">
                                Total Akumulasi Fisik:
                                <span id="footGradeBreakdown" class="pk-tfoot-grades"></span>
                            </td>
                            <td class="pk-tfoot-total" id="grandTotalQty">0,00</td>
                            <td class="pk-tfoot-unit">Total Fisik</td>
                            <td style="background: #f8fafc;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="pk-table-footer-actions">
                <button type="button" class="btn-add-row-dashed" onclick="addRow('')">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Baris Baru</span>
                </button>

                <button type="button"
                        class="btn-clear-rows"
                        onclick="openConfirmClearRowsModal()"
                        id="btnOpenClearRowsPemakaian"
                        title="Kosongkan seluruh baris bahan pada tabel">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus Semua Baris</span>
                </button>
            </div>
        </div>

        @if($isEdit)
            {{-- RIWAYAT REVISI & AUDIT TRAIL --}}
            <div class="pk-revisi-form-wrap">
                @include('gudang.pemakaian.partials.card-revisi-history')
            </div>
        @endif

        {{-- STICKY BOTTOM ACTION BAR --}}
        <div class="pk-bottom-bar">
            <div class="pk-bottom-info">
                <div class="pk-bottom-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <strong class="pk-bottom-title">{{ $initIsPack ? 'Dokumen Pengeluaran Bahan & WIP Pengemasan (FG)' : 'Dokumen Pengeluaran Bahan Baku Produksi' }}</strong>
                    <span class="pk-bottom-desc">Stok fisik langsung terpotong saat disimpan &amp; status berubah otomatis setelah laporan produksi diinput.</span>
                </div>
            </div>

            <div class="pk-bottom-summary">
                <span class="pk-bottom-summary-label">Total Fisik:</span>
                <span class="pk-bottom-summary-val" id="botBarTotalQty">0,00 Kg</span>
            </div>

            <div class="pk-bottom-actions">
                <a href="{{ $isEdit ? route('gudang.pemakaian.show', $pakai->pakai_id) : route('gudang.pemakaian.index') }}" class="btn-dock-cancel">
                    Batal &amp; Kembali
                </a>
                <button type="submit" id="btnSubmitPemakaian" class="btn-dock-submit">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ $isEdit ? 'Simpan Perubahan Pemakaian' : 'Simpan Pemakaian Bahan' }}</span>
                </button>
            </div>
        </div>
    </form>

    @include('gudang.pemakaian.partials.modal-warning-stock-limit')
    @include('gudang.pemakaian.partials.modal-warning-fifo')
    @include('gudang.pemakaian.partials.modal-warning-grade-shortage')
    @include('gudang.pemakaian.partials.modal-confirm-previous-month')
    @include('gudang.pemakaian.partials.modal-warning-duplicate')
    @include('gudang.pemakaian.partials.modal-confirm-clear-rows')
</div>
@endsection

@push('scripts')
<script>
    window.currentServerYearMonth = '{{ date('Y-m') }}';
    window.originalPakaiNo = @json($initPakaiNo);
    window.originalPakaiTgl = '{{ $initPakaiTgl }}';
    window.hasOldServerInput = {{ ((isset($errors) && $errors->any()) || old('pakai_no')) ? 'true' : 'false' }};
    window.appConfig = {
        isEdit: {{ $isEdit ? 'true' : 'false' }},
        pakaiId: {{ $isEdit && $pakai ? (int) $pakai->pakai_id : 'null' }},
        existingItems: @json($existingItems),
        skipRestore: {{ $isEdit ? 'true' : 'false' }},
        barangList: @json($barangList),
        batchesUrl: "{{ route('gudang.pemakaian.batches', [], false) }}",
        alokasiResepUrl: "{{ route('gudang.pemakaian.alokasi-resep', [], false) }}",
        checkDuplicateUrl: "{{ route('gudang.pemakaian.check-duplicate', [], false) }}"
    };
</script>
<script src="{{ asset('js/gudang/pemakaian/pemakaian-create.js') }}?v={{ filemtime(public_path('js/gudang/pemakaian/pemakaian-create.js')) }}"></script>
@endpush
