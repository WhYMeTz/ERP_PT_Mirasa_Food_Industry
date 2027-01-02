@extends('layouts.app')

@php
    $isEdit = $isEdit ?? false;
    $adjustment = $adjustment ?? null;
    $nextAdjNo = $nextAdjNo ?? ($adjustment?->adj_no ?? '');
    $initialItems = old('items');
    if ($initialItems === null && $isEdit && $adjustment) {
        $initialItems = $adjustment->details->map(function ($dtl) {
            return [
                'barang_id'       => $dtl->barang_id,
                'batch_no'        => $dtl->batch_no,
                'grade_cd'        => $dtl->grade_cd,
                'expired_tgl'     => $dtl->expired_tgl ? $dtl->expired_tgl->format('Y-m-d') : '',
                'stok_sistem_qty' => (float) $dtl->stok_sistem_qty,
                'harga_satuan'    => (float) $dtl->harga_satuan,
                'stok_fisik_qty'  => (float) $dtl->stok_fisik_qty,
                'alasan_txt'      => $dtl->alasan_txt,
            ];
        })->values()->toArray();
    }
    $initialItemCount = is_array($initialItems) && count($initialItems) > 0 ? count($initialItems) : 1;
    $selectedGudang = old('gudang_id', $adjustment?->gudang_id);
    $selectedKategori = old('kategori_adj', $adjustment?->kategori_adj ?? 'OPNAME_RUTIN');
@endphp

@section('title', ($isEdit ? 'Edit Draft Stok Opname: ' . $adjustment->adj_no : 'Buat Dokumen Stok Opname') . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/adjustment/adjustment-index.css') }}?v={{ file_exists(public_path('css/gudang/adjustment/adjustment-index.css')) ? filemtime(public_path('css/gudang/adjustment/adjustment-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/adjustment/adjustment-form.css') }}?v={{ file_exists(public_path('css/gudang/adjustment/adjustment-form.css')) ? filemtime(public_path('css/gudang/adjustment/adjustment-form.css')) : time() }}">
@endpush

@section('content')
<div class="adj-full-container">

    {{-- 1. BREADCRUMB --}}
    <nav class="adj-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('gudang.adjustment.index') }}">Gudang &amp; Stok</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('gudang.adjustment.index') }}">Stok Opname</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $isEdit ? ('Edit: ' . $adjustment->adj_no) : 'Buat Dokumen Opname' }}</span>
    </nav>

    {{-- 2. TOP HEADER BAR --}}
    <div class="adj-header-bar">
        <div class="adj-header-info">
            <div class="adj-header-title">
                <a href="{{ route('gudang.adjustment.index') }}"
                   class="adj-back-link"
                   aria-label="Kembali ke daftar stok opname">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>{{ $isEdit ? 'Edit Draft Stok Opname' : 'Buat Dokumen Stok Opname' }}</h1>
                <span class="adj-pill-badge">Opname Fisik Gudang</span>
                @if($isEdit)
                    <span class="adj-pill-badge adj-pill-code">{{ $adjustment->adj_no }}</span>
                    <span class="adj-pill-badge">{{ $adjustment->status_cd }}</span>
                @else
                    <span class="adj-pill-badge adj-pill-code">{{ $nextAdjNo }}</span>
                @endif
            </div>
        </div>

        <div class="adj-header-actions">
            <div class="adj-summary-pill" aria-live="polite">
                <div class="adj-summary-pill-col">
                    <span class="adj-summary-pill-label">Item Opname</span>
                    <span class="adj-summary-pill-count" id="topLiveItemCount">0 Item</span>
                </div>
                @if($canViewNilai ?? false)
                    <div class="adj-summary-pill-divider"></div>
                    <div class="adj-summary-pill-col">
                        <span class="adj-summary-pill-label">Net Selisih Nilai</span>
                        <span class="adj-summary-pill-val" id="topLiveNetValue">Rp 0</span>
                    </div>
                @endif
            </div>

            @if($isEdit)
                <a href="{{ route('gudang.adjustment.show', $adjustment->adj_id) }}" class="btn-header-secondary">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <span>Lihat Dokumen</span>
                </a>
            @endif

            <a href="{{ route('gudang.adjustment.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar Opname</span>
            </a>
        </div>
    </div>

    @if(session('error'))
        <div role="alert" class="adj-alert-banner">
            <div class="adj-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="adj-alert-banner">
            <div class="adj-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Mohon periksa kembali formulir berikut:</span>
            </div>
            <ul class="adj-alert-list">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div id="adjFormAlert" role="alert" class="adj-alert-banner" style="display: none;"></div>

    {{-- Form Start --}}
    <form method="POST" action="{{ $isEdit ? route('gudang.adjustment.update', $adjustment->adj_id) : route('gudang.adjustment.store') }}" id="adjForm" novalidate>
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        {{-- 3. CARD 1: PARAMETER DOKUMEN OPNAME --}}
        <div class="adj-toolbar-card">
            <div class="adj-mode-toolbar-wrap">
                <div class="adj-card-title-group">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Parameter Dokumen Opname</span>
                </div>

                <div class="adj-doc-badge">
                    <span>Est. No:</span>
                    <strong>{{ $isEdit ? $adjustment->adj_no : $nextAdjNo }}</strong>
                </div>
            </div>

            <div class="adj-toolbar-grid">
                <div>
                    <label for="adjGudangSelect" class="adj-field-label">
                        Gudang Lokasi <span class="adj-required">*</span>
                    </label>
                    <select name="gudang_id" id="adjGudangSelect" class="adj-field-select" required onchange="onGudangChanged(this.value)">
                        <option value="" {{ $selectedGudang ? '' : 'selected' }} disabled>-- Pilih Gudang Lokasi --</option>
                        @foreach($gudangList as $g)
                            <option value="{{ $g->gudang_id }}" {{ $selectedGudang == $g->gudang_id ? 'selected' : '' }}>
                                {{ $g->display_name ?? $g->gudang_nm }} ({{ $g->gudang_cd }})
                            </option>
                        @endforeach
                    </select>
                    <small id="gudangInfoBadge" class="adj-field-hint">
                        Pilih gudang untuk memuat daftar komoditas yang tersimpan.
                    </small>
                </div>

                <div>
                    <label for="adj_tgl" class="adj-field-label">
                        Tanggal Opname <span class="adj-required">*</span>
                    </label>
                    <input type="date" name="adj_tgl" id="adj_tgl" class="adj-field-input"
                           value="{{ old('adj_tgl', $adjustment?->adj_tgl ? $adjustment->adj_tgl->format('Y-m-d') : date('Y-m-d')) }}" required>
                    <small class="adj-field-hint">Tanggal pelaksanaan hitung fisik gudang.</small>
                </div>

                <div>
                    <label for="kategori_adj" class="adj-field-label">
                        Kategori Opname <span class="adj-required">*</span>
                    </label>
                    <select name="kategori_adj" id="kategori_adj" class="adj-field-select" required>
                        <option value="OPNAME_RUTIN" {{ $selectedKategori === 'OPNAME_RUTIN' ? 'selected' : '' }}>Opname Rutin</option>
                        <option value="KOREKSI_SELISIH" {{ $selectedKategori === 'KOREKSI_SELISIH' ? 'selected' : '' }}>Koreksi Selisih Stok</option>
                        <option value="BARANG_RUSAK" {{ $selectedKategori === 'BARANG_RUSAK' ? 'selected' : '' }}>Barang Rusak / Afkir</option>
                        <option value="LAINNYA" {{ $selectedKategori === 'LAINNYA' ? 'selected' : '' }}>Penyesuaian Lainnya</option>
                    </select>
                    <small class="adj-field-hint">Klasifikasi tujuan penyesuaian stok.</small>
                </div>
            </div>
        </div>

        {{-- 4. CARD 2: RINCIAN ITEM & HITUNG FISIK --}}
        <div class="adj-workstation-table-card">
            <div class="adj-table-card-header">
                <div class="adj-table-header-left">
                    <strong class="adj-table-title">Rincian Item &amp; Hitung Fisik</strong>
                    <span class="adj-item-count-badge" id="badgeItemCount">({{ $initialItemCount }} baris)</span>

                    <div class="adj-bulk-controls">
                        <select id="bulkKategoriSelect" class="adj-bulk-select" aria-label="Filter Kategori Komoditas">
                            <option value="">Semua Kategori / Jenis</option>
                            @foreach(($jenisBarangList ?? collect()) as $j)
                                <option value="{{ $j->jenis_barang_cd }}">{{ $j->jenis_barang_nm }} ({{ $j->jenis_barang_cd }})</option>
                            @endforeach
                        </select>
                        <button type="button" id="btnLoadBulkStok" class="adj-btn-bulk-load">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Muat Stok Gudang</span>
                        </button>
                        <button type="button" id="btnSyncFisikSistem" class="adj-btn-bulk-sync">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Samakan Fisik = Sistem</span>
                        </button>
                    </div>
                </div>

                <div class="adj-table-header-right">
                    <span id="bulkLoadStatus" class="adj-bulk-status"></span>
                    <span class="adj-card-header-sub">
                        Tekan <kbd class="adj-kbd">Tab</kbd> untuk berpindah kolom
                    </span>
                    <button type="button" onclick="addAdjustmentRow()" class="btn-header-add">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Baris</span>
                    </button>
                </div>
            </div>

            <div class="excel-table-scroll">
                <table class="excel-grid-table" id="adjItemsTable">
                    <thead>
                        <tr>
                            <th style="width: 36px; text-align: center;">No</th>
                            <th class="col-adj-barang" style="text-align: left;">Komoditas / Bahan <span class="adj-required">*</span></th>
                            <th class="col-adj-batch-grade" style="text-align: left;">Batch &amp; Grade</th>
                            <th style="width: 56px; text-align: center;">Satuan</th>
                            <th style="width: 88px; text-align: right;">Stok Sistem</th>
                            <th class="is-highlight" style="width: 100px; text-align: right;">Fisik Aktual <span class="adj-required">*</span></th>
                            <th style="width: 85px; text-align: right;">Selisih Qty</th>
                            @if($canViewHarga ?? false)
                                <th style="width: 100px; text-align: right;">Harga / Unit</th>
                            @endif
                            @if($canViewNilai ?? false)
                                <th style="width: 110px; text-align: right;">Total Fisik (Rp)</th>
                                <th class="is-highlight" style="width: 110px; text-align: right;">Nilai Selisih (Rp)</th>
                            @endif
                            <th style="width: 42px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="adjItemsTbody">
                        {{-- Baris diisi oleh adjustment-form.js --}}
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="adj-tfoot-label">Akumulasi:</td>
                            <td id="tfootTotalSistemDisplay" class="adj-tfoot-val" title="Total Stok Sistem">0,00</td>
                            <td id="tfootTotalFisikDisplay" class="adj-tfoot-val is-fisik" title="Total Fisik Aktual">0,00</td>
                            <td id="tfootTotalSelisihDisplay" class="adj-tfoot-val" title="Total Selisih Qty">0,00</td>
                            @if($canViewHarga ?? false)
                                <td></td>
                            @endif
                            @if($canViewNilai ?? false)
                                <td id="tfootTotalFisikNilaiDisplay" class="adj-tfoot-val" title="Total Nilai Fisik">Rp 0</td>
                                <td id="tfootTotalSelisihNilaiDisplay" class="adj-tfoot-val" title="Total Nilai Selisih">Rp 0</td>
                            @endif
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="adj-table-bottom-bar">
                <button type="button" class="btn-add-row-wide" onclick="addAdjustmentRow()">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Baris Baru</span>
                </button>
            </div>
        </div>

        {{-- 5. BOTTOM 2-COLUMN GRID: CATATAN (KIRI) & RINGKASAN (KANAN) --}}
        <div class="adj-bottom-grid">
            <div class="adj-bottom-left">
                <div class="adj-notes-card">
                    <label for="catatan_txt" class="adj-field-label adj-notes-label">
                        <span>Catatan / Alasan Opname</span>
                        <small>Tampil di berita acara opname</small>
                    </label>
                    <textarea id="catatan_txt" name="catatan_txt" rows="4" class="adj-notes-textarea"
                        placeholder="Tuliskan berita acara, lokasi rak, kondisi barang, atau keterangan audit fisik gudang...">{{ old('catatan_txt', $adjustment?->catatan_txt) }}</textarea>
                </div>

                <div class="adj-guide-box">
                    <strong>Standar Operasional:</strong> Gunakan tombol <em>Muat Stok Gudang</em> untuk menarik seluruh stok aktif per batch/grade, lalu sesuaikan kolom <em>Fisik Aktual</em>. Simpan sebagai <em>Draft</em> bila penghitungan belum selesai.
                </div>
            </div>

            <div class="adj-financial-card">
                <div class="adj-financial-header">
                    Ringkasan Dokumen Opname
                </div>

                <div class="adj-financial-row">
                    <span class="adj-fin-label">Total Item:</span>
                    <strong id="summaryTotalItem" class="adj-fin-val">0 Komoditas</strong>
                </div>

                <div class="adj-financial-row">
                    <span class="adj-fin-label">Total Surplus (+):</span>
                    <span id="summarySurplus" class="adj-fin-val is-surplus">0 Item</span>
                </div>

                <div class="adj-financial-row">
                    <span class="adj-fin-label">Total Defisit (-):</span>
                    <span id="summaryDefisit" class="adj-fin-val is-defisit">0 Item</span>
                </div>

                <div class="adj-financial-row">
                    <span class="adj-fin-label">Total Selisih Qty:</span>
                    <span id="summarySelisihQty" class="adj-fin-val">0</span>
                </div>

                @if($canViewNilai ?? false)
                    <div class="adj-grand-total-box">
                        <div>
                            <span class="adj-grand-label">Net Selisih Nilai:</span>
                            <span class="adj-grand-sub">Dampak valuasi persediaan</span>
                        </div>
                        <div class="adj-grand-total-val" id="summarySelisihNilai">Rp 0</div>
                    </div>
                @endif

                <div class="adj-action-bar">
                    <a href="{{ route('gudang.adjustment.index') }}" class="btn-dock-cancel">
                        Batal
                    </a>
                    <div class="adj-action-submit-group">
                        <input type="hidden" name="save_as_draft" id="adjSaveAsDraftHidden" value="0" disabled>
                        <button type="submit" id="btnSaveDraftAdj" name="save_as_draft" value="1" class="btn-dock-secondary">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Simpan Draft (Worksheet)</span>
                        </button>
                        <button type="submit" id="btnSubmitAdj" name="save_as_draft" value="0" class="btn-dock-submit">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Simpan &amp; Posting Adjustment</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>
@endsection

@push('scripts')
    <script>
        window.adjConfig = {
            ajaxItemInfoUrl: "{{ route('gudang.adjustment.ajax-item-info') }}",
            ajaxBarangByGudangUrl: "{{ route('gudang.adjustment.ajax-barang-by-gudang') }}",
            ajaxBulkStokUrl: "{{ route('gudang.adjustment.ajax_bulk_stok') }}",
            isEdit: @json((bool) $isEdit),
            initialItems: @json($initialItems ?? []),
            canViewHarga: @json((bool) ($canViewHarga ?? false)),
            canViewNilai: @json((bool) ($canViewNilai ?? false))
        };
    </script>
    <script src="{{ asset('js/gudang/adjustment/adjustment-form.js') }}?v={{ file_exists(public_path('js/gudang/adjustment/adjustment-form.js')) ? filemtime(public_path('js/gudang/adjustment/adjustment-form.js')) : time() }}"></script>
@endpush
