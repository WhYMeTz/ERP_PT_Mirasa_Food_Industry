@extends('layouts.app')

@section('title', 'Catat Transfer Antar-Gudang - ERP PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/transfer/transfer-form.css') }}?v={{ file_exists(public_path('css/gudang/transfer/transfer-form.css')) ? filemtime(public_path('css/gudang/transfer/transfer-form.css')) : time() }}">
@endpush

@section('content')
<div class="transfer-full-container">

    {{-- 1. BREADCRUMB --}}
    <nav class="transfer-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('gudang.transfer.index') }}">Gudang &amp; Logistik</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('gudang.transfer.index') }}">Transfer Antar-Gudang</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Catat Transfer</span>
    </nav>

    {{-- 2. TOP HEADER BAR --}}
    <div class="transfer-header-bar">
        <div class="transfer-header-info">
            <div class="transfer-header-title">
                <a href="{{ route('gudang.transfer.index') }}"
                   class="transfer-back-icon"
                   title="Kembali ke Daftar Transfer"
                   aria-label="Kembali ke Daftar Transfer">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1 class="transfer-page-title">Catat Transfer Antar-Gudang</h1>
                <span class="transfer-pill-badge transfer-pill-code">{{ $suggestedNo }}</span>
            </div>
        </div>

        <div class="transfer-header-actions">
            <div class="transfer-summary-pill" aria-live="polite">
                <div class="transfer-summary-pill-col">
                    <span class="transfer-summary-pill-label">Item Transfer</span>
                    <span class="transfer-summary-pill-count" id="topLiveItemCount">0 Item</span>
                </div>
                <div class="transfer-summary-pill-divider"></div>
                <div class="transfer-summary-pill-col">
                    <span class="transfer-summary-pill-label">Total Qty</span>
                    <span class="transfer-summary-pill-val" id="topLiveQtyCount">0,00</span>
                </div>
            </div>

            <a href="{{ route('gudang.transfer.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Kembali ke Daftar</span>
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="transfer-error-box" role="alert">
            <div class="transfer-error-box-inner">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="transfer-error-icon" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <h4 class="transfer-error-title">Perhatian: Ada data yang belum lengkap</h4>
                    <ul class="transfer-error-list">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <div id="transferFormAlert" class="transfer-form-alert" role="alert"></div>

    <form method="POST" action="{{ route('gudang.transfer.store') }}" id="formTransfer" novalidate>
        @csrf

        {{-- 3. CARD 1 (FULL-WIDTH): PARAMETER DOKUMEN & RUTE PENGIRIMAN --}}
        <div class="transfer-toolbar-card">
            <div class="transfer-toolbar-header">
                <div class="transfer-card-title-group">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Parameter Dokumen &amp; Rute Pengiriman</span>
                </div>

                <div class="transfer-toolbar-meta">
                    <div class="transfer-doc-badge">
                        <span>Est. No:</span>
                        <strong>{{ $suggestedNo }}</strong>
                    </div>

                    <div id="transitToggleGroup" class="transfer-transit-toggle" role="radiogroup" aria-label="Metode Pengiriman">
                        <input type="hidden" name="is_transit" id="isTransitHiddenFallback" value="1" disabled>
                        <label class="transfer-transit-option">
                            <input type="radio" name="is_transit" value="0" {{ old('is_transit', '0') == '0' ? 'checked' : '' }}>
                            <span>Langsung Diterima</span>
                        </label>
                        <label class="transfer-transit-option">
                            <input type="radio" name="is_transit" value="1" {{ old('is_transit') == '1' ? 'checked' : '' }}>
                            <span>Kirim (In-Transit)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="transfer-toolbar-grid">
                {{-- Baris 1 --}}
                <div>
                    <label for="gudang_asal_id" class="form-label">
                        Gudang Asal (Pengirim) <span class="text-required">*</span>
                        <span id="batchLoadingNotice" class="batch-loading-notice">(Memuat stok...)</span>
                    </label>
                    <select name="gudang_asal_id" id="gudang_asal_id" class="form-control" required onchange="onGudangAsalChange(this)">
                        <option value="">-- Pilih Gudang Asal --</option>
                        @foreach ($allowedGudangs as $gdg)
                            <option value="{{ $gdg->gudang_id }}"
                                    data-entity="{{ strtoupper(trim((string) ($gdg->entity_cd ?? ''))) }}"
                                    {{ old('gudang_asal_id') == $gdg->gudang_id ? 'selected' : '' }}>
                                {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="gudang_tujuan_id" class="form-label">
                        Gudang Tujuan (Penerima) <span class="text-required">*</span>
                    </label>
                    <select name="gudang_tujuan_id" id="gudang_tujuan_id" class="form-control" required>
                        <option value="">-- Pilih Gudang Tujuan --</option>
                        @foreach ($allGudangs as $gdg)
                            <option value="{{ $gdg->gudang_id }}"
                                    data-entity="{{ strtoupper(trim((string) ($gdg->entity_cd ?? ''))) }}"
                                    {{ old('gudang_tujuan_id') == $gdg->gudang_id ? 'selected' : '' }}>
                                {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }}) - {{ $gdg->tipe_gudang_cd ?? 'Gudang' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="transfer_tgl" class="form-label">
                        Tanggal Mutasi <span class="text-required">*</span>
                    </label>
                    <input type="date" name="transfer_tgl" id="transfer_tgl" value="{{ old('transfer_tgl', date('Y-m-d')) }}" class="form-control" required>
                </div>

                <div>
                    <label for="transfer_no" class="form-label">No. Dokumen Transfer</label>
                    <input type="text" name="transfer_no" id="transfer_no" value="{{ old('transfer_no', $suggestedNo) }}" class="form-control form-control-mono">
                </div>

                {{-- Baris 2 --}}
                <div>
                    <label for="no_surat_jalan" class="form-label">No. Surat Jalan</label>
                    <input type="text" name="no_surat_jalan" id="no_surat_jalan" value="{{ old('no_surat_jalan') }}" class="form-control" placeholder="Contoh: SJ-2026/XI/001">
                </div>

                <div>
                    <label for="sopir_nama" class="form-label">Nama Sopir / Ekspedisi</label>
                    <input type="text" name="sopir_nama" id="sopir_nama" value="{{ old('sopir_nama') }}" class="form-control" placeholder="Nama sopir armada">
                </div>

                <div>
                    <label for="nopol_kendaraan" class="form-label">No. Polisi Armada</label>
                    <input type="text" name="nopol_kendaraan" id="nopol_kendaraan" value="{{ old('nopol_kendaraan') }}" class="form-control" placeholder="Contoh: AA 1234 XY">
                </div>

                <div>
                    <label for="no_segel" class="form-label">No. Segel</label>
                    <input type="text" name="no_segel" id="no_segel" value="{{ old('no_segel') }}" maxlength="60" class="form-control" placeholder="Contoh: SEAL-00124">
                </div>
            </div>

            <div id="crossEntityBanner" class="transfer-cross-entity-banner" role="status" style="display: none;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Transfer Lintas Perusahaan: otomatis tercatat sebagai Pinjaman dengan mode Kirim (In-Transit) — pengirimannya wajib melewati <strong>Konfirmasi Terima</strong> oleh gudang peminjam sebelum stok bertambah, dan batch yang sudah dibayar (Lunas/Sebagian) terkunci.</span>
            </div>
        </div>

        {{-- 4. CARD 2 (FULL-WIDTH): DAFTAR BARANG & BATCH YANG DITRANSFER --}}
        <div class="transfer-table-card">
            <div class="transfer-table-card-header">
                <div class="transfer-table-header-left">
                    <strong class="transfer-table-title">Daftar Barang &amp; Batch yang Ditransfer</strong>
                    <span class="transfer-item-count-badge" id="badgeItemCount">(0 item)</span>
                </div>

                <div class="transfer-table-header-right">
                    <button type="button" class="btn-pill-outline" onclick="openStokPickerModal()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                        <span>Pilih dari Stok Gudang</span>
                    </button>
                    <button type="button" class="btn-pill-dark" onclick="addItemRow()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Baris</span>
                    </button>
                </div>
            </div>

            {{-- FILTER KATEGORI BARANG --}}
            <div class="transfer-category-bar">
                <div class="category-chips-list" id="categoryChipsContainer">
                    <button type="button" class="btn-chip-filter active" data-category="ALL" onclick="onCategoryFilterClick('ALL')">
                        Semua (<span id="countAll">0</span>)
                    </button>
                    <button type="button" class="btn-chip-filter" data-category="BAHAN_BAKU" onclick="onCategoryFilterClick('BAHAN_BAKU')">
                        Bahan Baku (<span id="countBB">0</span>)
                    </button>
                    <button type="button" class="btn-chip-filter" data-category="BAHAN_PENOLONG" onclick="onCategoryFilterClick('BAHAN_PENOLONG')">
                        Bahan Penolong (<span id="countBP">0</span>)
                    </button>
                    <button type="button" class="btn-chip-filter" data-category="WIP" onclick="onCategoryFilterClick('WIP')">
                        Stok WIP (<span id="countWIP">0</span>)
                    </button>
                    <button type="button" class="btn-chip-filter" data-category="FG" onclick="onCategoryFilterClick('FG')">
                        Barang Jadi / FG (<span id="countFG">0</span>)
                    </button>
                </div>
                <div class="category-search-inline">
                    <svg width="14" height="14" fill="none" stroke="#64748b" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" id="inlineSearchFilter" placeholder="Filter cepat barang / batch..." oninput="onInlineSearchChange(this.value)">
                </div>
            </div>

            <div class="transfer-table-scroll">
                <table class="table-item-input">
                    <thead>
                        <tr>
                            <th class="col-item-barang">Barang Asal <span class="text-required">*</span></th>
                            <th class="col-item-batch">Nomor Batch &amp; Grade <span class="text-required">*</span></th>
                            <th class="col-item-sisa">Sisa Stok</th>
                            <th class="col-item-qty">Qty Ditransfer <span class="text-required">*</span></th>
                            <th class="col-item-note">Catatan</th>
                            <th class="col-item-del"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        {{-- Baris dinamis diisi oleh JS --}}
                    </tbody>
                </table>
            </div>

            <div class="transfer-table-bottom-bar">
                <button type="button" class="btn-add-row-wide" onclick="addItemRow()">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Baris Baru</span>
                </button>
            </div>
        </div>

        {{-- 5. BOTTOM 2-COLUMN GRID: CATATAN (KIRI) & RINGKASAN (KANAN) --}}
        <div class="transfer-bottom-grid">
            <div class="transfer-bottom-left">
                <div class="transfer-notes-card">
                    <label for="catatan_txt" class="form-label transfer-notes-label">
                        <span>Catatan / Keterangan Pengiriman</span>
                        <small>Tampil di surat jalan mutasi</small>
                    </label>
                    <textarea name="catatan_txt" id="catatan_txt" rows="4" class="transfer-notes-textarea"
                        placeholder="Tuliskan catatan tujuan kirim, kondisi barang, atau instruksi bongkar muat...">{{ old('catatan_txt') }}</textarea>
                </div>

                <div class="transfer-guide-box">
                    <strong>Standar Operasional:</strong> Pilih <em>Gudang Asal</em> untuk memuat stok aktif per batch, lalu pilih metode <em>Langsung Diterima</em> untuk mutasi instan atau <em>Kirim (In-Transit)</em> jika barang memerlukan konfirmasi penerimaan di gudang tujuan.
                </div>
            </div>

            <div class="transfer-summary-card">
                <div class="transfer-summary-header">
                    Ringkasan Dokumen Transfer
                </div>

                <div class="transfer-summary-row">
                    <span class="transfer-summary-label">Total Item:</span>
                    <strong id="summaryTotalItem" class="transfer-summary-val">0 Item</strong>
                </div>

                <div class="transfer-summary-row">
                    <span class="transfer-summary-label">Total Kuantitas:</span>
                    <strong id="summaryTotalQty" class="transfer-summary-val">0,00</strong>
                </div>

                <div class="transfer-summary-row">
                    <span class="transfer-summary-label">Metode Pengiriman:</span>
                    <span id="summaryMetode" class="transfer-summary-val-text">Langsung Diterima</span>
                </div>

                <div class="transfer-summary-row">
                    <span class="transfer-summary-label">Gudang Rute:</span>
                    <span id="summaryRute" class="transfer-summary-val-text">-</span>
                </div>

                <div class="transfer-action-bar">
                    <a href="{{ route('gudang.transfer.index') }}" class="btn-pill-outline">
                        Batal
                    </a>
                    <button type="submit" id="btnSubmitTransfer" class="btn-pill-dark">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan &amp; Proses Transfer</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

@include('gudang.transfer.partials.modal-stok-picker')
@endsection

@push('scripts')
    <script>
        window.transferConfig = {
            batchesUrl: "{{ route('gudang.transfer.batches') }}",
            canViewHarga: @json((bool) ($canViewHarga ?? false)),
            canViewNilai: @json((bool) ($canViewNilai ?? false))
        };
    </script>
    <script src="{{ asset('js/gudang/transfer/transfer-create.js') }}?v={{ file_exists(public_path('js/gudang/transfer/transfer-create.js')) ? filemtime(public_path('js/gudang/transfer/transfer-create.js')) : time() }}"></script>
@endpush
