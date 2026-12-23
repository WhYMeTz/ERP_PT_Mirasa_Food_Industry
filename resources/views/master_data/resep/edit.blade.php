@extends('layouts.app')

@section('title', 'Edit Formula Resep (BOM) ' . $bom->bom_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/resep/resep-form.css') }}?v={{ file_exists(public_path('css/master/resep/resep-form.css')) ? filemtime(public_path('css/master/resep/resep-form.css')) : time() }}">
@endpush

@php
    $oldItems = old('items');
    if (is_array($oldItems) && count($oldItems) > 0) {
        $existingItemsData = collect($oldItems)->map(function ($item) {
            return [
                'barang_mentah_id' => $item['barang_mentah_id'] ?? '',
                'kebutuhan_qty'    => $item['kebutuhan_qty'] ?? '',
                'satuan_nm'        => '-',
                'catatan_txt'      => $item['catatan_txt'] ?? '',
            ];
        })->values();
    } else {
        $existingItemsData = $bom->details->map(function ($d) {
            return [
                'barang_mentah_id' => $d->barang_mentah_id,
                'kebutuhan_qty'    => (float) $d->kebutuhan_qty,
                'satuan_nm'        => $d->barangMentah?->satuanDasar?->satuan_nm ?? 'Unit',
                'catatan_txt'      => $d->catatan_txt,
            ];
        })->values();
    }
@endphp

@section('content')
<div class="bom-full-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="bom-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('master.resep.index') }}">Master Data &amp; Produksi</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('master.resep.index') }}">Formula Resep (BOM)</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Edit: {{ $bom->bom_no }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="bom-header-bar">
        <div class="bom-header-info">
            <div class="bom-header-title">
                <a href="{{ route('master.resep.index') }}"
                   class="bom-back-link"
                   aria-label="Kembali ke daftar formula resep">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Edit Formula Resep (BOM)</h1>
                <span class="bom-pill-badge">Standar Produksi</span>
                <span class="bom-pill-badge bom-pill-code">{{ $bom->bom_no }}</span>
            </div>
        </div>

        <div class="bom-header-actions">
            <a href="{{ route('master.resep.show', $bom->bom_id) }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <span>Lihat Dokumen</span>
            </a>
            <a href="{{ route('master.resep.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar Resep</span>
            </a>
        </div>
    </div>

    {{-- FLASH & SERVER VALIDATION BANNERS --}}
    @if (session('success'))
        <div role="alert" class="bom-alert-banner bom-alert-success">
            <div class="bom-alert-body">
                <div class="bom-alert-heading">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Berhasil</span>
                </div>
                <p class="bom-alert-text">{{ session('success') }}</p>
            </div>
            <button type="button" class="bom-alert-close" onclick="this.closest('.bom-alert-banner').remove()" aria-label="Tutup pemberitahuan">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    @endif

    @if (session('warning'))
        <div role="alert" class="bom-alert-banner bom-alert-warning">
            <div class="bom-alert-body">
                <div class="bom-alert-heading">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>Perhatian</span>
                </div>
                <p class="bom-alert-text">{{ session('warning') }}</p>
            </div>
            <button type="button" class="bom-alert-close" onclick="this.closest('.bom-alert-banner').remove()" aria-label="Tutup pemberitahuan">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="bom-alert-banner bom-alert-error">
            <div class="bom-alert-body">
                <div class="bom-alert-heading">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Gagal Memperbarui Formula Resep</span>
                </div>
                <p class="bom-alert-text">{{ session('error') }}</p>
            </div>
            <button type="button" class="bom-alert-close" onclick="this.closest('.bom-alert-banner').remove()" aria-label="Tutup pemberitahuan">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="bom-alert-banner bom-alert-error">
            <div class="bom-alert-body">
                <div class="bom-alert-heading">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>Mohon periksa kembali formulir berikut:</span>
                </div>
                <ul class="bom-alert-list">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="bom-alert-close" onclick="this.closest('.bom-alert-banner').remove()" aria-label="Tutup pemberitahuan">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    @endif

    <form action="{{ route('master.resep.update', $bom->bom_id) }}" method="POST" id="bomForm" novalidate>
        @csrf
        @method('PUT')
        <input type="hidden" name="bom_id" value="{{ $bom->bom_id }}">

        <div id="bomValidationBanner" class="bom-validation-banner" style="display: none;" role="alert"></div>

        {{-- 3. KARTU PARAMETER FORMULA --}}
        <div class="bom-toolbar-card">
            <div class="bom-toolbar-head">
                <div class="bom-toolbar-head-title">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Parameter Formula Resep</span>
                </div>
            </div>

            <div class="bom-toolbar-grid">
                <div class="bom-field-group">
                    <label for="bom_no" class="bom-field-label">
                        Nomor Resep / BOM <span class="bom-required-mark">*</span>
                    </label>
                    <input type="text"
                           id="bom_no"
                           name="bom_no"
                           value="{{ old('bom_no', $bom->bom_no) }}"
                           class="bom-field-input text-mono"
                           style="font-weight: 700;"
                           required>
                    <small class="bom-field-hint">Kode unik identifikasi formula resep standar.</small>
                </div>

                <div class="bom-field-group">
                    <label for="bom_nm" class="bom-field-label">
                        Nama Formula Resep <span class="bom-required-mark">*</span>
                    </label>
                    <input type="text"
                           id="bom_nm"
                           name="bom_nm"
                           value="{{ old('bom_nm', $bom->bom_nm) }}"
                           placeholder="Contoh: Produksi Keripik Singkong Maksi 500 (Per 100 Karton)"
                           class="bom-field-input"
                           required>
                </div>
            </div>

            <div class="bom-toolbar-grid-3">
                <div class="bom-field-group">
                    <div class="bom-field-label-row">
                        <label for="barang_jadi_search" class="bom-field-label">
                            Produk Jadi Target (Output) <span class="bom-required-mark">*</span>
                        </label>
                        <div class="target-type-pills" role="group" aria-label="Filter Tipe Produk Target">
                            <button type="button" class="target-type-pill active" data-target-filter="ALL" onclick="filterTargetProductType('ALL', this)">
                                Semua <span class="target-type-count">{{ $targetTypeCounts['ALL'] ?? $barangJadiList->count() }}</span>
                            </button>
                            <button type="button" class="target-type-pill" data-target-filter="FG" onclick="filterTargetProductType('FG', this)">
                                FG <span class="target-type-count">{{ $targetTypeCounts['FG'] ?? 0 }}</span>
                            </button>
                            <button type="button" class="target-type-pill" data-target-filter="WIP" onclick="filterTargetProductType('WIP', this)">
                                WIP <span class="target-type-count">{{ $targetTypeCounts['WIP'] ?? 0 }}</span>
                            </button>
                        </div>
                    </div>

                    @php
                        $selectedTargetId = old('barang_jadi_id', $bom->barang_jadi_id);
                        $selectedTargetItem = $selectedTargetId
                            ? $barangJadiList->firstWhere('barang_id', $selectedTargetId)
                            : null;
                        $selectedTargetText = $selectedTargetItem
                            ? '[' . $selectedTargetItem->barang_cd . '] ' . $selectedTargetItem->barang_nm . ' (' . ($selectedTargetItem->satuanDasar?->satuan_nm ?? 'Unit') . ')'
                            : '';
                    @endphp

                    <div class="bom-combobox" id="targetProductCombobox" data-combobox="target">
                        <select name="barang_jadi_id"
                                id="barang_jadi_id"
                                class="bom-combobox-native-select"
                                required
                                onchange="onTargetProductChanged(this)">
                            <option value="">-- Pilih Produk Jadi / WIP --</option>
                            @foreach ($barangJadiList as $bj)
                                @php
                                    $bjTargetType = $bj->target_type ?? match (strtoupper(trim((string) ($bj->jenisBarang?->jenis_barang_cd ?? '')))) {
                                        'FG' => 'FG',
                                        'WIP' => 'WIP',
                                        default => 'LAINNYA',
                                    };
                                    $bjJenisCd = $bj->jenis_barang_cd ?? strtoupper(trim((string) ($bj->jenisBarang?->jenis_barang_cd ?? '')));
                                @endphp
                                <option value="{{ $bj->barang_id }}"
                                        data-kode="{{ $bj->barang_cd }}"
                                        data-nama="{{ $bj->barang_nm }}"
                                        data-satuan="{{ $bj->satuanDasar?->satuan_nm }}"
                                        data-jenis="{{ $bjJenisCd }}"
                                        data-target-type="{{ $bjTargetType }}"
                                        {{ $selectedTargetId == $bj->barang_id ? 'selected' : '' }}>
                                    [{{ $bj->barang_cd }}] {{ $bj->barang_nm }} ({{ $bj->satuanDasar?->satuan_nm }})
                                </option>
                            @endforeach
                        </select>
                        <div class="bom-combobox-input-wrap">
                            <input type="text"
                                   id="barang_jadi_search"
                                   class="bom-field-input bom-combobox-search"
                                   value="{{ $selectedTargetText }}"
                                   placeholder="Ketik kode atau nama produk jadi / WIP..."
                                   autocomplete="off"
                                   aria-label="Cari Produk Jadi Target (Output)">
                            <button type="button"
                                    class="bom-combobox-toggle"
                                    tabindex="-1"
                                    aria-label="Buka daftar produk jadi target">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="bom-field-group">
                    <label for="batch_ukuran_qty" class="bom-field-label">
                        Ukuran Batch Standar <span class="bom-required-mark">*</span>
                    </label>
                    <div class="bom-batch-input-wrap">
                        <input type="number"
                               step="0.0001"
                               min="0.0001"
                               name="batch_ukuran_qty"
                               id="batch_ukuran_qty"
                               value="{{ old('batch_ukuran_qty', (float) $bom->batch_ukuran_qty) }}"
                               class="bom-field-input"
                               required>
                        <span id="targetSatuanLabel" class="bom-unit-chip">{{ $bom->barangJadi?->satuanDasar?->satuan_nm ?? 'Unit' }}</span>
                    </div>
                    <small class="bom-field-hint">Basis kalkulasi takaran bahan per 1 batch.</small>
                </div>

                <div class="bom-field-group">
                    <label for="catatan_txt" class="bom-field-label">
                        Catatan Formula (Opsional)
                    </label>
                    <input type="text"
                           id="catatan_txt"
                           name="catatan_txt"
                           value="{{ old('catatan_txt', $bom->catatan_txt) }}"
                           placeholder="Spesifikasi rasa, lini mesin, atau standar QC..."
                           class="bom-field-input">
                </div>
            </div>
        </div>

        {{-- 4. KARTU TABEL KOMPOSISI BAHAN --}}
        <div class="bom-card">
            <div class="bom-card-header">
                <div class="bom-card-header-info">
                    <h2 class="bom-card-title">Komposisi Bahan Baku &amp; Penolong</h2>
                    <p class="bom-card-subtitle">
                        Takaran kebutuhan bahan untuk menghasilkan 1 batch ukuran standar di atas.
                    </p>
                </div>

                <div class="category-segmented-control" role="group" aria-label="Filter Kategori Bahan">
                    <button type="button" class="category-segment-btn active" data-category="ALL" onclick="filterMaterialCategory('ALL', this)">
                        <span>Semua</span>
                        <span class="category-segment-count">{{ $categoryCounts['ALL'] ?? $bahanBakuList->count() }}</span>
                    </button>
                    <button type="button" class="category-segment-btn" data-category="BAHAN_BAKU" onclick="filterMaterialCategory('BAHAN_BAKU', this)">
                        <span>Bahan Baku</span>
                        <span class="category-segment-count">{{ $categoryCounts['BAHAN_BAKU'] ?? 0 }}</span>
                    </button>
                    <button type="button" class="category-segment-btn" data-category="BAHAN_PENOLONG" onclick="filterMaterialCategory('BAHAN_PENOLONG', this)">
                        <span>Penolong</span>
                        <span class="category-segment-count">{{ $categoryCounts['BAHAN_PENOLONG'] ?? 0 }}</span>
                    </button>
                    <button type="button" class="category-segment-btn" data-category="KEMASAN" onclick="filterMaterialCategory('KEMASAN', this)">
                        <span>Kemasan</span>
                        <span class="category-segment-count">{{ $categoryCounts['KEMASAN'] ?? 0 }}</span>
                    </button>
                    <button type="button" class="category-segment-btn" data-category="WIP" onclick="filterMaterialCategory('WIP', this)">
                        <span>WIP</span>
                        <span class="category-segment-count">{{ $categoryCounts['WIP'] ?? 0 }}</span>
                    </button>
                </div>
            </div>

            <div class="bom-card-body">
                <div class="bom-table-wrap">
                    <table class="bom-materials-table" id="materialsTable">
                        <thead>
                            <tr>
                                <th style="width: 48px; text-align: center;">No</th>
                                <th style="width: 38%;">Bahan Baku / Penolong</th>
                                <th style="width: 20%; text-align: right;">Takaran Kebutuhan (Qty)</th>
                                <th style="width: 12%; text-align: center;">Satuan</th>
                                <th style="width: 22%;">Keterangan / Catatan</th>
                                <th style="width: 60px; text-align: center;">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="materialsBody">
                            {{-- Diisi secara dinamis oleh JavaScript --}}
                        </tbody>
                    </table>
                </div>

                <div class="bom-table-footer-actions">
                    <button type="button" class="btn-add-row-dashed" onclick="addMaterialRow()">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Baris Baru</span>
                    </button>

                    <button type="button"
                            class="btn-clear-rows"
                            onclick="openConfirmClearRowsModal()"
                            id="btnOpenClearRows"
                            title="Kosongkan seluruh baris komponen bahan">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Hapus Semua Baris</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- 5. STICKY BOTTOM ACTION BAR --}}
        <div class="bom-bottom-bar">
            <div class="bom-bottom-summary">
                <span class="bom-bottom-stat">Komponen: <strong id="bomComponentCount">{{ $existingItemsData->count() > 0 ? $existingItemsData->count() : 1 }}</strong> Bahan</span>
                <span class="bom-bottom-stat">Basis Batch: <strong id="bomBatchSummary" class="tabular-nums">{{ (float) old('batch_ukuran_qty', $bom->batch_ukuran_qty) }} {{ $bom->barangJadi?->satuanDasar?->satuan_nm ?? 'Unit' }}</strong></span>
            </div>
            <div class="bom-bottom-actions">
                <a href="{{ route('master.resep.show', $bom->bom_id) }}" class="btn-dock-cancel">Batal</a>
                <button type="submit" id="btnSubmitBom" class="btn-dock-submit">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span id="btnSubmitBomText">Simpan Perubahan Resep</span>
                </button>
            </div>
        </div>
    </form>

    @include('master_data.resep.partials.modal-confirm-clear-rows')
</div>
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            bahanBakuList: @json($bahanBakuList),
            initialDetails: @json($existingItemsData)
        };
    </script>
    <script src="{{ asset('js/master/resep/resep-form.js') }}?v={{ file_exists(public_path('js/master/resep/resep-form.js')) ? filemtime(public_path('js/master/resep/resep-form.js')) : time() }}"></script>
@endpush
