@extends('layouts.app')

@php
    $isEdit = $isEdit ?? false;
    $editRetur = $editRetur ?? null;
    $defaultReturTgl = old(
        'retur_tgl',
        $isEdit && $editRetur?->retur_tgl
            ? ($editRetur->retur_tgl instanceof \Carbon\CarbonInterface ? $editRetur->retur_tgl->format('Y-m-d') : date('Y-m-d', strtotime((string) $editRetur->retur_tgl)))
            : date('Y-m-d')
    );
    $defaultTindakan = old(
        'tindakan_cd',
        $isEdit && $editRetur
            ? $editRetur->tindakan_cd
            : (($selectedSo && ($selectedSoIsLunas ?? false)) ? 'TUKAR_GULING' : 'POTONG_TAGIHAN')
    );
    $activeSoId = old('so_id', $selectedSo?->so_id ?? '');
    $activeSoObj = $selectedSo ?: ($activeSoId ? $eligibleSos->firstWhere('so_id', (int) $activeSoId) : null);
    $detectChannel = static function (?string $soNo): string {
        $no = (string) ($soNo ?? '');
        if (str_contains($no, '/PJL/')) {
            return 'DIRECT';
        }
        if (str_contains($no, '/JBP/')) {
            return 'BAHAN_PENOLONG';
        }
        return 'PO';
    };
    $defaultChannel = old('source_channel', $activeSoObj ? $detectChannel($activeSoObj->so_no) : 'PO');
    $fakturPayStatusBySo = $fakturPayStatusBySo ?? [];
    $eligibleSosJson = $eligibleSos->map(function ($so) use ($detectChannel, $fakturPayStatusBySo) {
        return [
            'so_id'          => (int) $so->so_id,
            'so_no'          => (string) $so->so_no,
            'channel'        => $detectChannel($so->so_no),
            'customer_nm'    => (string) ($so->customer?->customer_nm ?: 'Pelanggan Umum'),
            'so_tgl'         => $so->so_tgl ? \Carbon\Carbon::parse($so->so_tgl)->format('d/m/Y') : '-',
            'faktur_no'      => (string) ($so->faktur_no ?: ''),
            'surat_jalan_no' => (string) ($so->surat_jalan_no ?: ''),
            'status_cd'      => (string) ($so->status_cd ?? ''),
            'pay_status'     => (string) ($fakturPayStatusBySo[$so->so_id] ?? 'BELUM_FAKTUR'),
        ];
    })->values();
    $initialChannelCount = $eligibleSosJson->where('channel', $defaultChannel)->count();
@endphp

@section('title', $isEdit ? "Edit Retur Penjualan {$editRetur->retur_no} - ERP PT Mirasa" : 'Input Retur Penjualan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-workstation.css') }}?v={{ filemtime(public_path('css/gudang/po/po-workstation.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/retur/retur-create.css') }}?v={{ filemtime(public_path('css/penjualan/retur/retur-create.css')) }}">
@endpush

@section('content')
<div class="po-full-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.so.index') }}">Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.retur.index') }}">Retur Penjualan</a>
        @if ($isEdit && $editRetur)
            <span class="breadcrumb-separator">/</span>
            <span>{{ $editRetur->retur_no }}</span>
        @endif
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $isEdit ? 'Edit' : 'Baru' }}</span>
    </nav>

    {{-- 2. HEADER BAR (SELARAS PO & RETUR PEMBELIAN) --}}
    <div class="po-header-bar">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ $isEdit ? route('penjualan.retur.index') : ($selectedSo ? route('penjualan.so.show', $selectedSo->so_id) : route('penjualan.retur.index')) }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar retur penjualan">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>{{ $isEdit ? "Edit Retur Penjualan #{$editRetur->retur_no}" : 'Input Retur Penjualan' }}</h1>
                <span class="po-pill-badge">{{ $isEdit ? 'Mode Edit' : 'Retur Customer' }}</span>
                <span class="po-pill-badge po-pill-code" title="{{ $isEdit ? 'Nomor Dokumen Retur' : 'Estimasi Nomor Dokumen Retur' }}">
                    {{ $isEdit && $editRetur ? $editRetur->retur_no : ($nextReturNo ?? '-') }}
                </span>
                @if (!$isEdit)
                    <span id="returDraftBadge" class="rt-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                        <span class="rt-draft-dot" aria-hidden="true"></span>
                        <span>Draft Tersimpan</span>
                    </span>
                @endif
            </div>
        </div>

        <div class="po-header-actions">
            <div class="po-live-kpi-widget">
                <div>
                    <div class="po-live-kpi-title">ESTIMASI NILAI RETUR</div>
                    <div class="po-live-kpi-val" id="topLiveReturTotal">Rp 0</div>
                </div>
                <div style="height: 28px; width: 1px; background: #e2e8f0;"></div>
                <div style="font-size: 0.775rem; line-height: 1.35; color: #475569;">
                    <div>Qty: <strong id="topLiveQtyRetur" style="color: #0f172a; font-variant-numeric: tabular-nums;">0 Karton</strong></div>
                    <div id="topLiveChannelLabel" style="font-size: 0.7rem; color: #64748b; font-weight: 600;">
                        {{ $defaultChannel === 'DIRECT' ? 'Retur Penjualan Langsung' : ($defaultChannel === 'BAHAN_PENOLONG' ? 'Retur Bahan Penolong' : 'Retur PO Penjualan') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (!$isEdit)
        <div id="returDraftRestoreBanner" class="rt-draft-banner" style="display: none;" role="status">
            <div class="rt-draft-banner-info">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Draft pengisian retur sebelumnya dipulihkan secara otomatis.</span>
            </div>
            <button type="button" class="rt-draft-discard-btn" onclick="discardReturPenjualanDraft()">
                Buang Draft
            </button>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="po-alert-banner">
            <div class="po-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div role="alert" class="po-alert-banner">
            <div class="po-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Mohon periksa kembali isian formulir berikut:</span>
            </div>
            <ul class="po-alert-list">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $isEdit ? route('penjualan.retur.update', $editRetur->retur_id) : route('penjualan.retur.store') }}" method="POST" id="returCreateForm" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- 3. TOOLBAR CARD: PARAMETER DOKUMEN RETUR --}}
        <div class="po-toolbar-card">
            <div class="po-mode-toolbar-wrap">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; font-weight: 700; color: #0f172a;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Parameter Dokumen Retur</span>
                </div>

                {{-- Segmented Radio Pills: Sumber Saluran & 3 Metode Penyelesaian (Selaras Retur Pembelian) --}}
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <div class="rt-pill-group" id="sourceChannelPillGroup" role="radiogroup" aria-label="Sumber Saluran Penjualan">
                        <label class="rt-pill-label {{ $defaultChannel === 'PO' ? 'is-active' : '' }} {{ ($isEdit && $defaultChannel !== 'PO') ? 'is-disabled' : '' }}">
                            <input type="radio" name="source_channel" value="PO" {{ $defaultChannel === 'PO' ? 'checked' : '' }} {{ ($isEdit && $defaultChannel !== 'PO') ? 'disabled' : '' }}>
                            <span>PO Penjualan</span>
                        </label>
                        <label class="rt-pill-label {{ $defaultChannel === 'DIRECT' ? 'is-active' : '' }} {{ ($isEdit && $defaultChannel !== 'DIRECT') ? 'is-disabled' : '' }}">
                            <input type="radio" name="source_channel" value="DIRECT" {{ $defaultChannel === 'DIRECT' ? 'checked' : '' }} {{ ($isEdit && $defaultChannel !== 'DIRECT') ? 'disabled' : '' }}>
                            <span>Penjualan Langsung</span>
                        </label>
                        <label class="rt-pill-label {{ $defaultChannel === 'BAHAN_PENOLONG' ? 'is-active' : '' }} {{ ($isEdit && $defaultChannel !== 'BAHAN_PENOLONG') ? 'is-disabled' : '' }}">
                            <input type="radio" name="source_channel" value="BAHAN_PENOLONG" {{ $defaultChannel === 'BAHAN_PENOLONG' ? 'checked' : '' }} {{ ($isEdit && $defaultChannel !== 'BAHAN_PENOLONG') ? 'disabled' : '' }}>
                            <span>Bahan Penolong</span>
                        </label>
                    </div>

                    <div class="rt-pill-group" id="tindakanPillGroup" role="radiogroup" aria-label="Tindakan Komersial Retur">
                        <label class="rt-pill-label {{ $defaultTindakan === 'TUKAR_GULING' ? 'is-active' : '' }}" id="pillTukarGuling">
                            <input type="radio" name="tindakan_cd" value="TUKAR_GULING" {{ $defaultTindakan === 'TUKAR_GULING' ? 'checked' : '' }}>
                            <span>Kirim Ulang (Replace)</span>
                        </label>
                        <label class="rt-pill-label {{ $defaultTindakan === 'POTONG_TAGIHAN' ? 'is-active' : '' }} {{ ($selectedSo && ($selectedSoIsLunas ?? false)) ? 'is-disabled' : '' }}" id="pillPotongTagihan">
                            <input type="radio" name="tindakan_cd" value="POTONG_TAGIHAN"
                                   {{ $defaultTindakan === 'POTONG_TAGIHAN' ? 'checked' : '' }}
                                   {{ ($selectedSo && ($selectedSoIsLunas ?? false)) ? 'disabled' : '' }}>
                            <span>Potong Tagihan (Credit Note)</span>
                        </label>
                        <label class="rt-pill-label {{ $defaultTindakan === 'REFUND_TUNAI' ? 'is-active' : '' }} {{ ($selectedSo && !($selectedSoCanRefund ?? true)) ? 'is-disabled' : '' }}" id="pillRefundTunai">
                            <input type="radio" name="tindakan_cd" value="REFUND_TUNAI"
                                   {{ $defaultTindakan === 'REFUND_TUNAI' ? 'checked' : '' }}
                                   {{ ($selectedSo && !($selectedSoCanRefund ?? true)) ? 'disabled' : '' }}>
                            <span>Refund Tunai / Transfer</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- GRID 4 KOLOM (SELARAS WORKSTATION PO/RETUR PEMBELIAN) --}}
            <div class="rt-toolbar-grid">
                {{-- [C1] Searchable SO Picker --}}
                <div class="rt-so-picker-wrap" id="soPickerWrap">
                    <label class="po-field-label" for="soSearchInput" id="soPickerFieldLabel">
                        @if ($defaultChannel === 'DIRECT')
                            Dokumen Penjualan Langsung (PJL)
                        @elseif ($defaultChannel === 'BAHAN_PENOLONG')
                            Dokumen Bahan Penolong (JBP)
                        @else
                            Dokumen PO Penjualan (SO Terkirim)
                        @endif
                        <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="hidden" name="so_id" id="so_id" value="{{ $activeSoId }}">

                    <div id="soPickerSearchWrap" class="rt-so-search-box" style="{{ $activeSoObj ? 'display: none;' : '' }}">
                        <span class="rt-so-search-icon" aria-hidden="true">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text"
                               id="soSearchInput"
                               class="po-field-input rt-so-search-input"
                               placeholder="Cari No. Dokumen, Customer, Faktur, Tanggal..."
                               autocomplete="off"
                               aria-autocomplete="list"
                               aria-controls="soPickerDropdown">
                        <span class="rt-so-count-pill" id="soPickerCountPill">{{ $initialChannelCount }} Dok</span>
                        <div id="soPickerDropdown" class="rt-so-dropdown" role="listbox" style="display: none;"></div>
                    </div>

                    <div id="soSelectedCard" class="rt-so-selected-card" style="{{ $activeSoObj ? 'display: flex;' : 'display: none;' }}">
                        <div class="rt-so-selected-main">
                            <span style="background: #22c55e; color: #ffffff; width: 17px; height: 17px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <div class="rt-so-selected-text">
                                <strong id="soSelectedNo">{{ $activeSoObj?->so_no ?: '-' }}</strong>
                                <span id="soSelectedMeta">
                                    @if ($activeSoObj)
                                        &mdash; {{ $activeSoObj->customer?->customer_nm ?: 'Pelanggan Umum' }} ({{ $activeSoObj->so_tgl ? \Carbon\Carbon::parse($activeSoObj->so_tgl)->format('d/m/Y') : '-' }})
                                    @endif
                                </span>
                            </div>
                        </div>
                        @if ($isEdit)
                            <span class="rt-so-lock-tag">Terkunci</span>
                        @else
                            <button type="button" id="btnChangeSo" class="rt-so-change-btn" onclick="clearSelectedSo()">Ganti</button>
                        @endif
                    </div>
                </div>

                {{-- [C2] Referensi SJ & Faktur --}}
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div>
                        <label class="po-field-label" for="infoSjNo">Surat Jalan</label>
                        <input type="text" class="po-field-input rt-readonly-input" readonly id="infoSjNo"
                               value="{{ $selectedSo?->surat_jalan_no ?: ($selectedSo?->pengeluaran?->first()?->pengeluaran_no ?: '-') }}">
                    </div>
                    <div>
                        <label class="po-field-label" for="infoFakturNo">No. Faktur</label>
                        <input type="text" class="po-field-input rt-readonly-input" readonly id="infoFakturNo"
                               value="{{ $selectedSo?->faktur_no ?: ($selectedSo?->faktur?->faktur_no ?: '-') }}">
                    </div>
                </div>

                {{-- [C3] Gudang Penerima Masuk --}}
                <div>
                    <label class="po-field-label" for="gudang_id">
                        Gudang Penerima <span style="color: #dc2626;">*</span>
                    </label>
                    <select name="gudang_id" id="gudang_id" class="po-field-select" required>
                        @foreach ($gudangs as $gdg)
                            <option value="{{ $gdg->gudang_id }}" {{ old('gudang_id', $defaultGudangId) == $gdg->gudang_id ? 'selected' : '' }}>
                                {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- [C4] Tanggal Retur --}}
                <div>
                    <label class="po-field-label" for="retur_tgl">
                        Tanggal Retur <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="date" name="retur_tgl" id="retur_tgl" class="po-field-input" value="{{ $defaultReturTgl }}" required>
                </div>
            </div>

            {{-- SUBTLE STATUS BAR PIUTANG SO (SELARAS returBillingStatusBox) --}}
            <div id="returBillingStatusBox"
                 class="rt-billing-bar {{ $selectedSo ? (($selectedSoIsLunas ?? false) ? 'is-warning' : 'is-neutral') : 'is-hidden' }}"
                 role="status" aria-live="polite">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span id="returBillingStatusText">
                    @if ($selectedSo)
                        @if ($selectedSoIsLunas ?? false)
                            Faktur <strong>{{ $selectedSo->so_no }}</strong> sudah <strong>LUNAS</strong> (terbayar Rp {{ number_format((float) ($selectedSoTotalDibayar ?? 0), 0, ',', '.') }}). Metode Potong Tagihan dinonaktifkan — gunakan <strong>Kirim Ulang (Replace)</strong> atau <strong>Refund Tunai / Transfer</strong>.
                        @elseif (!($selectedSoCanRefund ?? true))
                            Pelanggan: <strong>{{ $selectedSo->customer?->customer_nm ?: '-' }}</strong> &bull; Sisa Piutang: <strong>Rp {{ number_format((float) ($selectedSoSisaPiutang ?? 0), 0, ',', '.') }}</strong> &bull; Belum ada pembayaran masuk (Rp 0), sehingga <strong>Refund Tunai</strong> dinonaktifkan.
                        @else
                            Pelanggan: <strong>{{ $selectedSo->customer?->customer_nm ?: '-' }}</strong> &bull; Sisa Piutang: <strong>Rp {{ number_format((float) ($selectedSoSisaPiutang ?? 0), 0, ',', '.') }}</strong> &bull; Dana Tersedia untuk Refund: <strong>Rp {{ number_format((float) ($selectedSoTotalDibayar ?? 0), 0, ',', '.') }}</strong>.
                        @endif
                    @endif
                </span>
            </div>
        </div>

        {{-- 4. FULL-WIDTH WORKSTATION TABLE CARD --}}
        <div class="po-workstation-table-card">
            <div class="po-workstation-table-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <strong style="font-size: 0.875rem; color: #0f172a;">Rincian Barang &amp; Disposisi Fisik</strong>
                    <span style="font-size: 0.725rem; color: #64748b;" id="badgeItemCount">({{ count($itemsData ?? []) }} item)</span>
                </div>
                <span style="font-size: 0.75rem; color: #64748b;">
                    Tentukan kuantitas retur dan disposisi fisik (<strong>Masuk Stok</strong> atau <strong>Dimusnahkan</strong>).
                </span>
            </div>

            <div style="overflow-x: auto;">
                <table class="excel-grid-table rt-excel-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 38px; text-align: center;">No</th>
                            <th style="min-width: 210px; text-align: left;" id="colProductHeader">
                                {{ $defaultChannel === 'BAHAN_PENOLONG' ? 'Bahan Penolong / Bumbu & Batch' : 'Produk Jadi (FG) & Batch' }}
                            </th>
                            <th style="width: 80px; text-align: right;">Dikirim</th>
                            <th style="width: 96px; text-align: right;">Bisa Diretur</th>
                            <th style="width: 105px; text-align: right;">Qty Retur <span style="color:#dc2626;">*</span></th>
                            <th style="width: 72px; text-align: center;">Satuan</th>
                            <th style="width: 112px; text-align: right;">Harga Satuan</th>
                            <th style="width: 215px; text-align: left;">Disposisi Fisik</th>
                            <th style="width: 125px; text-align: right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="returItemsTbody">
                        @if ($selectedSo && count($itemsData) > 0)
                            @foreach ($itemsData as $idx => $item)
                                @php
                                    $initQty = old("items.{$idx}.qty_retur", $item['init_qty_retur'] ?? 0);
                                    $initPerlakuan = old("items.{$idx}.perlakuan_cd", $item['init_perlakuan_cd'] ?? 'MASUK_PERSEDIAAN');
                                    $initSubtotal = round(((float) $initQty) * ((float) $item['effective_price']));
                                @endphp
                                <tr class="retur-item-row" data-sodtl-id="{{ $item['sodtl_id'] }}" data-price="{{ $item['effective_price'] }}" data-max="{{ $item['max_returnable'] }}">
                                    <td style="text-align: center; color: #64748b; font-weight: 600;">{{ $idx + 1 }}</td>
                                    <td>
                                        <div style="font-weight: 600; color: #0f172a; font-size: 0.825rem;">{{ $item['barang_nm'] }}</div>
                                        <div style="display: flex; align-items: center; gap: 0.45rem; margin-top: 4px; flex-wrap: wrap;">
                                            <span style="font-size: 0.7rem; color: #64748b; font-weight: 600;">{{ $item['barang_cd'] }}</span>
                                            <input type="hidden" name="items[{{ $idx }}][sodtl_id]" value="{{ $item['sodtl_id'] }}">
                                            <input type="text" name="items[{{ $idx }}][batch_no]"
                                                   class="rt-batch-input"
                                                   value="{{ old("items.{$idx}.batch_no", $item['batch_no'] ?? '') }}"
                                                   placeholder="No. Batch"
                                                   title="Nomor Batch / Kode Produksi">
                                        </div>
                                    </td>
                                    <td class="rt-num-cell" style="color: #475569;">{{ number_format($item['kirim_qty'], 0, ',', '.') }}</td>
                                    <td class="rt-num-cell" style="color: #059669; font-weight: 700;">{{ number_format($item['max_returnable'], 0, ',', '.') }}</td>
                                    <td>
                                        <input type="number" step="any" min="0" max="{{ $item['max_returnable'] }}"
                                               name="items[{{ $idx }}][qty_retur]"
                                               class="rt-qty-input qty-retur-input"
                                               value="{{ $initQty }}"
                                               data-idx="{{ $idx }}">
                                    </td>
                                    <td style="text-align: center; color: #475569; font-size: 0.78rem;">{{ $item['satuan_nm'] }}</td>
                                    <td class="rt-num-cell" style="color: #475569;">{{ $item['formatted_price'] }}</td>
                                    <td>
                                        <div class="rt-disp-segment">
                                            <label class="rt-disp-pill {{ $initPerlakuan === 'MASUK_PERSEDIAAN' ? 'is-simpan' : '' }}">
                                                <input type="radio" name="items[{{ $idx }}][perlakuan_cd]" value="MASUK_PERSEDIAAN" {{ $initPerlakuan === 'MASUK_PERSEDIAAN' ? 'checked' : '' }} class="disposisi-radio" data-idx="{{ $idx }}">
                                                <span>Masuk Stok</span>
                                            </label>
                                            <label class="rt-disp-pill {{ $initPerlakuan === 'DIMUSNAHKAN' ? 'is-musnah' : '' }}">
                                                <input type="radio" name="items[{{ $idx }}][perlakuan_cd]" value="DIMUSNAHKAN" {{ $initPerlakuan === 'DIMUSNAHKAN' ? 'checked' : '' }} class="disposisi-radio" data-idx="{{ $idx }}">
                                                <span>Musnahkan</span>
                                            </label>
                                        </div>
                                    </td>
                                    <td class="rt-num-cell row-subtotal" style="font-weight: 700; color: #0f172a;">
                                        Rp {{ number_format($initSubtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 2.5rem 1rem; color: #94a3b8; font-size: 0.825rem;">
                                    Pilih Dokumen Pesanan (SO Terkirim) pada panel di atas untuk memuat rincian barang yang dapat diretur.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- TABLE FOOTER BAR (SELARAS RETUR PEMBELIAN) --}}
            <div class="rt-table-footer-bar">
                <span>Total Baris Aktif: <strong id="footerItemCount">0 Item</strong></span>
                <span>Subtotal Retur: <strong id="footerSubtotalVal">Rp 0</strong></span>
            </div>
        </div>

        {{-- 5. DUA KARTU BAWAH: ALASAN + QUICK CHIPS (KIRI) & RINGKASAN FINANSIAL + AKSI (KANAN) --}}
        <div class="rt-bottom-cards-grid">
            {{-- KARTU KIRI: ALASAN RETUR / PENOLAKAN --}}
            <div class="rt-bottom-card">
                <label class="rt-bottom-card-label" for="alasan_txt">Alasan Retur / Penolakan <span style="color: #dc2626;">*</span></label>

                <div class="rt-quick-chips" role="group" aria-label="Pilihan cepat alasan retur">
                    <button type="button" class="rt-quick-chip" onclick="applyQuickAlasan(this)">Kemasan Rusak / Penyok</button>
                    <button type="button" class="rt-quick-chip" onclick="applyQuickAlasan(this)">Produk Remuk / Melempem</button>
                    <button type="button" class="rt-quick-chip" onclick="applyQuickAlasan(this)">Kadaluarsa / Expired</button>
                    <button type="button" class="rt-quick-chip" onclick="applyQuickAlasan(this)">Salah Kirim Varian</button>
                    <button type="button" class="rt-quick-chip" onclick="applyQuickAlasan(this)">Reject QC Customer</button>
                    <button type="button" class="rt-quick-chip" onclick="applyQuickAlasan(this)">Jumlah Lebih Kirim</button>
                </div>

                <textarea name="alasan_txt" id="alasan_txt" rows="4" class="rt-alasan-textarea" required
                          placeholder="Tuliskan alasan retur / penolakan barang atau instruksi penanganan...">{{ old('alasan_txt', $isEdit ? ($editRetur->alasan_txt ?? '') : '') }}</textarea>

                <div id="musnahWarningBanner" style="display: none; margin-top: 0.75rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 0.65rem 0.85rem; color: #991b1b; font-size: 0.775rem; line-height: 1.45;">
                    <strong>Pemusnahan Barang (<span id="countMusnahText">0</span> unit):</strong>
                    Barang yang ditandai <em>Musnahkan</em> tidak dikembalikan ke stok gudang, dan sistem akan otomatis menyiapkan <strong>Berita Acara Pemusnahan</strong> setelah disimpan.
                </div>
            </div>

            {{-- KARTU KANAN: RINGKASAN FINANSIAL DOKUMEN + TOMBOL AKSI --}}
            <div class="rt-bottom-card rt-summary-card">
                <div class="rt-summary-heading">RINGKASAN FINANSIAL DOKUMEN</div>

                <div class="rt-summary-rows">
                    <div class="rt-summary-row">
                        <span>Total Kuantitas Retur:</span>
                        <strong id="dispTotQtyRetur">0 Karton</strong>
                    </div>
                    <div class="rt-summary-row">
                        <span>Disimpan ke Gudang (Sortir):</span>
                        <strong id="dispTotQtyMasuk" style="color: #059669;">0 Karton</strong>
                    </div>
                    <div class="rt-summary-row">
                        <span>Dimusnahkan (Afkir):</span>
                        <strong id="dispTotQtyMusnah" style="color: #dc2626;">0 Karton</strong>
                    </div>
                </div>

                <div class="rt-total-framed-box">
                    <div>
                        <div class="rt-total-framed-title">TOTAL NILAI RETUR:</div>
                        <div class="rt-total-framed-sub" id="totalActionSubtext">
                            @if ($defaultTindakan === 'TUKAR_GULING')
                                Buka antrean kirim barang pengganti otomatis
                            @elseif ($defaultTindakan === 'REFUND_TUNAI')
                                Menunggu pencairan dana refund (BKK)
                            @else
                                Potong tagihan faktur / piutang otomatis
                            @endif
                        </div>
                    </div>
                    <div class="rt-total-framed-val" id="dispTotNilai">Rp 0</div>
                </div>

                <div class="rt-card-actions">
                    <a href="{{ $isEdit ? route('penjualan.retur.index') : ($selectedSo ? route('penjualan.so.show', $selectedSo->so_id) : route('penjualan.retur.index')) }}" class="btn-rt-outline">
                        Batal
                    </a>
                    <button type="button" id="btnTriggerSaveRetur" onclick="validateAndConfirmRetur()" class="btn-rt-dark">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ $isEdit ? 'Simpan Perubahan Retur' : 'Terbitkan Dokumen Retur' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

@include('penjualan.partials.modal-confirm-submit')
@endsection

@push('scripts')
    <script>
        window.returEligibleSos = @json($eligibleSosJson);
        window.returIsEditMode = {{ $isEdit ? 'true' : 'false' }};
        window.activeReturChannel = @json($defaultChannel);
        window.currentSoSisaPiutang = {{ $selectedSo ? (float) ($selectedSoSisaPiutang ?? 0) : 'null' }};
        window.currentSoIsLunas = {{ ($selectedSo && ($selectedSoIsLunas ?? false)) ? 'true' : 'false' }};
        window.currentSoTotalDibayar = {{ $selectedSo ? (float) ($selectedSoTotalDibayar ?? 0) : 'null' }};
        window.currentSoCanRefund = {{ (!$selectedSo || ($selectedSoCanRefund ?? true)) ? 'true' : 'false' }};
    </script>
    <script src="{{ asset('js/penjualan/retur/retur-create.js') }}?v={{ filemtime(public_path('js/penjualan/retur/retur-create.js')) }}"></script>
    <script>
        window.validateAndConfirmRetur = function () {
            const form = document.getElementById('returCreateForm');
            if (!form) return;

            const soHidden = document.getElementById('so_id');
            const soSearchInput = document.getElementById('soSearchInput');
            const tglInput = form.querySelector('input[name="retur_tgl"]');
            const gdgSelect = form.querySelector('select[name="gudang_id"]');
            const tindakanGroup = document.getElementById('tindakanPillGroup');
            const alasanInput = document.getElementById('alasan_txt');

            const clearErr = (el) => {
                if (!el) return;
                el.classList.remove('po-input-error');
                const container = el.closest('.rt-so-picker-wrap') || el.parentElement;
                const prev = container?.querySelector('.po-field-error-msg');
                if (prev) prev.remove();
            };
            const errors = [];
            let firstErrorEl = null;
            const addErr = (el, msg) => {
                errors.push(msg);
                if (!el) return;
                if (!firstErrorEl) firstErrorEl = el;
                el.classList.add('po-input-error');
                const container = el.closest('.rt-so-picker-wrap') || el.parentElement;
                if (container && !container.querySelector('.po-field-error-msg')) {
                    const err = document.createElement('div');
                    err.className = 'po-field-error-msg';
                    err.textContent = msg;
                    container.appendChild(err);
                }
                const autoClear = () => {
                    clearErr(el);
                    el.removeEventListener('input', autoClear);
                    el.removeEventListener('change', autoClear);
                };
                el.addEventListener('input', autoClear);
                el.addEventListener('change', autoClear);
            };

            [soSearchInput, tglInput, gdgSelect, tindakanGroup, alasanInput].forEach(clearErr);

            if (soHidden && !soHidden.value) {
                addErr(soSearchInput || soHidden, 'Dokumen Pesanan (SO / PJL / JBP) wajib dipilih.');
            }
            if (tglInput && !tglInput.value) {
                addErr(tglInput, 'Tanggal Retur wajib diisi.');
            }
            if (gdgSelect && !gdgSelect.value) {
                addErr(gdgSelect, 'Gudang Penerima wajib dipilih.');
            }

            const rows = form.querySelectorAll('.retur-item-row');
            let totalQty = 0;
            let totalNilai = 0;
            rows.forEach(row => {
                const qty = parseFloat(row.querySelector('.qty-retur-input')?.value || 0);
                const price = parseFloat(row.dataset.price || 0);
                if (qty > 0) {
                    totalQty += qty;
                    totalNilai += qty * price;
                }
            });
            if (soHidden?.value && totalQty <= 0) {
                const firstQtyInput = form.querySelector('.qty-retur-input');
                addErr(firstQtyInput, 'Minimal 1 item harus memiliki Qty Retur lebih dari 0.');
            }

            if (alasanInput && alasanInput.value.trim().length < 3) {
                addErr(alasanInput, 'Alasan Retur / Penolakan wajib diisi (minimal 3 karakter).');
            }

            const selectedRadio = form.querySelector('input[name="tindakan_cd"]:checked');
            const tindakanVal = selectedRadio ? selectedRadio.value : 'POTONG_TAGIHAN';

            if (soHidden?.value && totalQty > 0 && tindakanVal === 'POTONG_TAGIHAN' && window.currentSoSisaPiutang !== null) {
                if (window.currentSoIsLunas || window.currentSoSisaPiutang <= 0.01) {
                    addErr(tindakanGroup, 'Faktur sudah LUNAS. Pilih Kirim Ulang (Replace) atau Refund Tunai / Transfer.');
                } else if (totalNilai > window.currentSoSisaPiutang + 0.01) {
                    addErr(
                        tindakanGroup,
                        `Nilai retur (Rp ${Math.round(totalNilai).toLocaleString('id-ID')}) melebihi sisa piutang (Rp ${Math.round(window.currentSoSisaPiutang).toLocaleString('id-ID')}).`
                    );
                }
            }

            if (soHidden?.value && totalQty > 0 && tindakanVal === 'REFUND_TUNAI' && window.currentSoTotalDibayar !== null) {
                if (!window.currentSoCanRefund || window.currentSoTotalDibayar <= 0.01) {
                    addErr(tindakanGroup, 'Faktur belum memiliki pembayaran masuk (Rp 0). Pilih Potong Tagihan atau Kirim Ulang.');
                } else if (totalNilai > window.currentSoTotalDibayar + 0.01) {
                    addErr(
                        tindakanGroup,
                        `Nilai retur (Rp ${Math.round(totalNilai).toLocaleString('id-ID')}) melebihi dana tersedia untuk refund (Rp ${Math.round(window.currentSoTotalDibayar).toLocaleString('id-ID')}).`
                    );
                }
            }

            if (errors.length > 0) {
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Terdapat ' + errors.length + ' data yang belum lengkap:',
                        items: errors,
                        duration: 7000
                    });
                }
                if (firstErrorEl) {
                    firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { firstErrorEl.focus(); } catch (err) {}
                }
                return;
            }

            const soLabel = document.getElementById('soSelectedNo')?.textContent?.trim() || 'SO Terpilih';
            const totalNilaiTxt = document.getElementById('dispTotNilai')?.textContent?.trim() || 'Rp 0';
            const qtyMasukTxt = document.getElementById('dispTotQtyMasuk')?.textContent?.trim() || '0 Karton';
            const qtyMusnahTxt = document.getElementById('dispTotQtyMusnah')?.textContent?.trim() || '0 Karton';
            const tindakanMap = {
                POTONG_TAGIHAN: 'Potong Tagihan (Credit Note)',
                TUKAR_GULING: 'Kirim Ulang (Replace)',
                REFUND_TUNAI: 'Refund Tunai / Transfer',
            };
            const noteMap = {
                POTONG_TAGIHAN: 'Stok gudang dan saldo piutang faktur akan langsung dikurangi setelah dokumen retur disimpan.',
                TUKAR_GULING: 'Antrean pengiriman barang pengganti akan otomatis dibuka di modul Pengeluaran Barang tanpa menerbitkan faktur ganda.',
                REFUND_TUNAI: 'Dokumen retur akan tercatat menunggu pencairan dana Refund Tunai (BKK) oleh bagian Keuangan.',
            };

            window.openErpSubmitConfirm({
                title: '{{ $isEdit ? 'Konfirmasi Simpan Perubahan Retur' : 'Konfirmasi Simpan Retur Penjualan' }}',
                subtitle: 'Pastikan kuantitas retur, disposisi fisik barang, dan metode penyelesaian komersial sudah sesuai.',
                confirmLabel: '{{ $isEdit ? 'Ya, Perbarui Retur' : 'Ya, Simpan Retur' }}',
                summaryRows: [
                    { label: 'Dokumen SO', value: soLabel },
                    { label: 'Tindakan Komersial', value: tindakanMap[tindakanVal] || tindakanVal },
                    { label: 'Total Qty Diretur', value: `${totalQty.toLocaleString('id-ID')} Karton` },
                    { label: 'Disimpan ke Gudang', value: qtyMasukTxt },
                    { label: 'Dimusnahkan', value: qtyMusnahTxt },
                    { label: 'Total Nilai Retur', value: totalNilaiTxt, highlight: true }
                ],
                note: noteMap[tindakanVal] || 'Dokumen retur akan diproses secara atomik.',
                onConfirm: function () {
                    if (typeof clearReturPenjualanDraftStorage === 'function') {
                        clearReturPenjualanDraftStorage();
                    }
                    form.submit();
                }
            });
        };
    </script>
@endpush
