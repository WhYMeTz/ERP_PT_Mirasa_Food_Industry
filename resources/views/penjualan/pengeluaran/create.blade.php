@extends('layouts.app')

@section('title', 'Buat Dokumen Pengeluaran Barang - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-form.css') }}?v={{ file_exists(public_path('css/gudang/po/po-form.css')) ? filemtime(public_path('css/gudang/po/po-form.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/pengeluaran/pengeluaran-form.css') }}?v={{ filemtime(public_path('css/penjualan/pengeluaran/pengeluaran-form.css')) }}">
@endpush

@section('content')
<div class="sj-form-container">

    {{-- BREADCRUMB STANDAR ERP --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.pengeluaran.index') }}">Komersial &amp; Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.pengeluaran.index') }}">Pengeluaran Barang</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Buat Dokumen Baru</span>
    </nav>

    {{-- PAGE HEADER --}}
    <div class="sj-page-header">
        <div class="sj-title-row" style="gap: 0.65rem;">
            <a href="{{ route('penjualan.pengeluaran.index') }}"
               class="po-back-link"
               aria-label="Kembali ke daftar pengeluaran barang"
               title="Kembali ke Daftar Pengeluaran Barang">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <h1 class="sj-page-title">Buat Dokumen Pengeluaran Barang</h1>
            <span class="badge" style="background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; font-weight: 700; font-size: 0.75rem; padding: 4px 10px; border-radius: 9999px;">
                Pengeluaran Fisik
            </span>
            <span id="erpDraftBadge" class="erp-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                <span class="erp-draft-dot" aria-hidden="true"></span>
                <span>Draft Tersimpan</span>
            </span>
        </div>
        <p class="sj-page-subtitle" style="margin-left: 2.65rem;">
            Alokasi fisik pengeluaran barang via metode FEFO berdasarkan PO Penjualan yang telah disetujui.
        </p>
    </div>

    @include('penjualan.partials.auto-draft-banner', [
        'message' => 'Draft pengisian pengeluaran barang sebelumnya dipulihkan secara otomatis.',
    ])

    @if (isset($errors) && $errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; color: #991b1b;">
            <div style="font-weight: 700; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Terdapat kesalahan pengisian data pengeluaran:
            </div>
            <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.825rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="sjCreateForm" method="POST" action="{{ route('penjualan.pengeluaran.store') }}" novalidate>
        @csrf

        {{-- 2 KOLOM KARTU HEADER --}}
        <div class="sj-grid-2-col">
            
            {{-- KARTU 1: REFERENSI PO PENJUALAN & DATA CUSTOMER --}}
            <div class="sj-card">
                <div class="sj-card-header">
                    <div class="sj-card-header-left">
                        <span class="sj-card-icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <div>
                            <h3 class="sj-card-title">Referensi PO Penjualan</h3>
                            <div class="sj-card-subtitle">Pilih pesanan pelanggan yang siap dikirim</div>
                        </div>
                    </div>
                </div>

                <div class="sj-card-body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.85rem;">
                        <div>
                            <label for="gudang_id" class="sj-form-label">
                                <span>Gudang Asal <span class="req">*</span></span>
                            </label>
                            <select name="gudang_id" id="gudang_id" required class="sj-form-select" style="font-weight: 600;">
                                @foreach (($gudangList ?? []) as $gdg)
                                    <option value="{{ $gdg->gudang_id }}" {{ (int) old('gudang_id', $defaultGudangId ?? 0) === (int) $gdg->gudang_id ? 'selected' : '' }}>
                                        {{ $gdg->display_name ?? $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="soSelect" class="sj-form-label">
                                <span>Pilih PO Penjualan <span class="req">*</span></span>
                                <span style="font-size: 0.7rem; color: #64748b; font-weight: 600;">Approved / Partial</span>
                            </label>
                            <select name="so_id" id="soSelect" required class="sj-form-select" style="font-weight: 600;">
                                <option value="">-- Pilih Dokumen PO Penjualan --</option>
                                @foreach ($readyOrders as $ro)
                                    <option value="{{ $ro->so_id }}" {{ (old('so_id', $selectedSoId) == $ro->so_id) ? 'selected' : '' }}>
                                        {{ $ro->so_no }} — {{ $ro->customer?->customer_nm }} (Tgl: {{ \Carbon\Carbon::parse($ro->so_tgl)->format('d/m/Y') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Customer Info Preview Box --}}
                    @php
                        $hasPrefill = !empty($prefilledData);
                        $pCust = $hasPrefill ? $prefilledData['customer'] : null;
                        $pOrder = $hasPrefill ? $prefilledData['order'] : null;
                        $pKlasifikasi = $pCust?->klasifikasi ?? 'MANUAL';
                    @endphp
                    <div id="customerInfoBox" class="sj-info-box" style="{{ $hasPrefill ? 'display: grid;' : 'display: none;' }}">
                        <div class="sj-info-item" style="grid-column: 1 / -1;">
                            <div class="sj-info-label">Nama Pelanggan / Mitra:</div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span id="custNmText" class="sj-info-value" style="font-size: 0.925rem;">
                                    {{ $pCust?->customer_nm ?? '-' }}
                                </span>
                                @php
                                    $katLabelCreate = match ($pKlasifikasi) {
                                        'IFM'                   => 'IFM',
                                        'MIDI_ALFA', 'IDM_ALFA' => 'Midi / Alfa',
                                        'IDM'                   => 'IDM',
                                        'SALES'                 => 'Sales',
                                        'UMUM'                  => 'Umum',
                                        'TOKO_MITRA'            => 'Toko / Mitra',
                                        default                 => 'Manual',
                                    };
                                    $katStyleCreate = $pKlasifikasi === 'IFM'
                                        ? 'background: #0f172a; color: #ffffff; border: 1px solid #0f172a;'
                                        : 'background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0;';
                                @endphp
                                <span id="custKlasifikasiBadge" style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.675rem; font-weight: 700; {{ $katStyleCreate }}">
                                    {{ $katLabelCreate }}
                                </span>
                            </div>
                        </div>

                        <div class="sj-info-item">
                            <div class="sj-info-label">Alamat Pengiriman:</div>
                            <div id="custAlamatText" class="sj-info-value" style="font-weight: 500; font-size: 0.775rem;">
                                {{ $pCust?->alamat_txt ?? '-' }}
                            </div>
                        </div>

                        <div class="sj-info-item">
                            <div class="sj-info-label">Kota / Wilayah Tujuan:</div>
                            <div id="custWilayahText" class="sj-info-value">
                                {{ $pCust?->wilayah ?? '-' }}
                            </div>
                        </div>

                        <div class="sj-info-item" style="grid-column: 1 / -1; border-top: 1px dashed #e2e8f0; padding-top: 0.45rem;">
                            <div class="sj-info-label">Nomor PO Eksternal Customer:</div>
                            <div id="custPoText" class="sj-info-value" style="font-family: monospace;">
                                {{ $pOrder?->customer_po_no ?: '(Tidak ada PO Ext)' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KARTU 2: PARAMETER DOKUMEN & EKSPEDISI ARMADA (PENGELUARAN GUDANG) --}}
            <div class="sj-card">
                <div class="sj-card-header">
                    <div class="sj-card-header-left">
                        <span class="sj-card-icon emerald">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <div>
                            <h3 class="sj-card-title">Dokumen Surat Jalan &amp; Armada Muat</h3>
                            <div class="sj-card-subtitle">Verifikasi armada truk dan supir pengangkut fisik di dermaga muat</div>
                        </div>
                    </div>
                </div>

                <div class="sj-card-body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                        <div>
                            <label class="sj-form-label" for="pengeluaran_no">
                                <span>No. Surat Jalan Resmi <span class="req">*</span></span>
                            </label>
                            <input type="text" name="pengeluaran_no" id="pengeluaran_no" required
                                   value="{{ old('pengeluaran_no', $defaultSjNo) }}"
                                   class="sj-form-input" style="font-family: monospace; font-weight: 700; background: #f8fafc;">
                        </div>

                        <div>
                            <label class="sj-form-label" for="pengeluaran_tgl">
                                <span>Tanggal Keberangkatan <span class="req">*</span></span>
                            </label>
                            <input type="date" name="pengeluaran_tgl" id="pengeluaran_tgl" required
                                   value="{{ old('pengeluaran_tgl', ($hasPrefill && !empty($prefilledData['order']->tgl_kirim_estimasi)) ? \Carbon\Carbon::parse($prefilledData['order']->tgl_kirim_estimasi)->format('Y-m-d') : date('Y-m-d')) }}"
                                   class="sj-form-input">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                        <div>
                            <label class="sj-form-label" for="supir_nm">
                                <span>Nama Supir / Pengemudi</span>
                            </label>
                            <input type="text" name="supir_nm" id="supir_nm"
                                   value="{{ old('supir_nm', $prefilledData['order']->supir_nm ?? '') }}"
                                   placeholder="Contoh: Yono"
                                   class="sj-form-input">
                        </div>

                        <div>
                            <label class="sj-form-label" for="nopol_kendaraan">
                                <span>No. Polisi Armada Truk</span>
                            </label>
                            <input type="text" name="nopol_kendaraan" id="nopol_kendaraan"
                                   value="{{ old('nopol_kendaraan', $prefilledData['order']->nopol_kendaraan ?? '') }}"
                                   placeholder="Contoh: AA 9526 BK"
                                   class="sj-form-input" style="text-transform: uppercase;">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                        <div>
                            <label class="sj-form-label" for="ekspedisi_nm">
                                <span>Jenis / Nama Ekspedisi</span>
                            </label>
                            <input type="text" name="ekspedisi_nm" id="ekspedisi_nm"
                                   value="{{ old('ekspedisi_nm', 'Truk Box MFI (Internal)') }}"
                                   class="sj-form-input">
                        </div>

                        <div>
                            <label class="sj-form-label" for="catatan_txt">
                                <span>Catatan Muat / Pengiriman</span>
                            </label>
                            <input type="text" name="catatan_txt" id="catatan_txt"
                                   value="{{ old('catatan_txt', $prefilledData['order']->catatan_txt ?? '') }}"
                                   placeholder="Catatan tambahan ekspedisi"
                                   class="sj-form-input">
                        </div>
                    </div>
                </div>
            </div>

        </div>

        @php
            $allZeroStock = false;
            if ($hasPrefill && !empty($prefilledData['items'])) {
                $totalAvail = 0;
                foreach ($prefilledData['items'] as $it) {
                    $totalAvail += (float)($it['stok_fg'] ?? 0);
                }
                $allZeroStock = ($totalAvail <= 0);
            }
        @endphp

        <div id="zeroStockBanner" style="display: {{ $allZeroStock ? 'block' : 'none' }}; background: #fef2f2; border-left: 4px solid #dc2626; padding: 0.85rem 1.15rem; border-radius: 4px; margin-bottom: 1.25rem; font-size: 0.825rem; color: #991b1b; line-height: 1.5;">
            <strong>Perhatian Gudang:</strong> Stok fisik untuk seluruh barang dalam pesanan ini masih <strong>0 (Belum Tersedia)</strong> di gudang.
            Pengeluaran fisik barang belum dapat diproses sampai barang selesai dikemas di modul <strong>Produksi &rarr; Pengemasan</strong>.
        </div>

        {{-- KARTU 3: TABEL RINCIAN PRODUK YANG DIKELUARKAN (FEFO) --}}
        <div class="sj-card">
            <div class="sj-card-header">
                <div class="sj-card-header-left">
                    <span class="sj-card-icon amber">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <div>
                        <h3 class="sj-card-title">Rincian Fisik Barang Jadi yang Dikeluarkan</h3>
                        <div class="sj-card-subtitle">Kuantitas kirim dialokasikan dari stok fisik gudang via metode FEFO</div>
                    </div>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="sj-table">
                    <thead>
                        <tr>
                            <th style="width: 45px; text-align: center;">No.</th>
                            <th>Nama Produk Hasil Produksi</th>
                            <th style="min-width: 310px;">Alokasi Batch Produksi (FEFO) <span class="req">*</span></th>
                            <th style="text-align: right; width: 105px; white-space: nowrap;">Qty Pesan</th>
                            <th style="text-align: right; width: 95px; white-space: nowrap;">Sisa Pesan</th>
                            <th style="text-align: center; width: 135px; white-space: nowrap;">Stok Gudang</th>
                            <th style="text-align: right; width: 155px; white-space: nowrap;">Qty Kirim Hari Ini <span class="req">*</span></th>
                        </tr>
                    </thead>
                    <tbody id="itemsTableBody">
                        @if ($hasPrefill && !empty($prefilledData['items']))
                            @foreach ($prefilledData['items'] as $index => $item)
                                @php
                                    $sisa = $item['sisa_qty'];
                                    $stokFg = $item['stok_fg'];
                                    $isStockOk = $stokFg >= $sisa && $stokFg > 0;
                                    $batches = $item['batches'] ?? [];
                                    $defaultKirim = ($stokFg <= 0) ? 0 : min($sisa, $stokFg);
                                @endphp
                                <tr data-sodtl-id="{{ $item['sodtl_id'] }}"
                                    data-barang-nm="{{ $item['barang_nm'] }}"
                                    data-satuan-nm="{{ $item['satuan_nm'] ?? 'Karton' }}"
                                    data-sisa-pesan="{{ $sisa }}"
                                    data-stok-fg="{{ $stokFg }}"
                                    data-batches='@json($batches)'
                                    data-alloc-mode="AUTO_FIFO"
                                    data-alloc-manual="[]"
                                    data-alloc-reason=""
                                    style="background: {{ $stokFg <= 0 ? '#fef2f2' : '#ffffff' }};">
                                    <td style="text-align: center; color: #94a3b8; font-weight: 600;">
                                        {{ $index + 1 }}
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: #0f172a;">{{ $item['barang_nm'] }}</div>
                                        <div style="font-size: 0.725rem; color: #64748b; font-family: monospace;">Kode: {{ $item['barang_cd'] }}</div>
                                    </td>
                                    <td>
                                        <div class="batch-alloc-summary"></div>
                                    </td>
                                    <td style="text-align: right; color: #475569; font-weight: 600;">
                                        {{ number_format($item['pesan_qty'], 0, ',', '.') }} {{ $item['satuan_nm'] }}
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a;">
                                        {{ number_format($sisa, 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: center;">
                                        @if($stokFg > 0)
                                            <span class="badge-stok {{ $isStockOk ? 'cukup' : 'kurang' }}">
                                                {{ $isStockOk ? '✓ Tersedia' : '⚠ Stok Kurang' }} ({{ number_format($stokFg, 0, ',', '.') }})
                                            </span>
                                        @else
                                            <span style="font-size: 0.75rem; font-weight: 700; color: #dc2626; background: #fee2e2; border: 1px solid #fca5a5; padding: 2px 7px; border-radius: 4px;">
                                                Kosong (0)
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: right;">
                                        <input type="number" step="any" min="0" max="{{ $sisa }}"
                                               value="{{ $defaultKirim }}"
                                               class="input-qty-kirim"
                                               data-sisa="{{ $sisa }}"
                                               data-stok="{{ $stokFg }}"
                                               style="border-color: {{ $stokFg <= 0 ? '#fca5a5' : '#cbd5e1' }};"
                                               required>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                    Silakan pilih dokumen PO Penjualan di atas untuk memuat rincian barang.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- FOOTER SUMMARY BAR --}}
            <div class="sj-table-footer-bar">
                <div class="sj-footer-left">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Sistem otomatis memotong stok fisik sesuai urutan kadaluarsa tertua (FEFO).</span>
                </div>

                <div class="sj-footer-right">
                    <div class="sj-total-display">
                        <div class="sj-total-label">Total Karton Dikirim:</div>
                        <div id="totalKirimQtyDisplay" class="sj-total-val">0 Karton</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- BOTTOM ACTION BAR --}}
        <div class="sj-action-bar" style="justify-content: flex-end;">
            @if ($allZeroStock)
                <button type="button" class="btn-sj-submit" disabled style="background: #e2e8f0; border-color: #cbd5e1; color: #94a3b8; cursor: not-allowed;">
                    <span>Stok Belum Tersedia di Gudang</span>
                </button>
            @else
                <button type="submit" class="btn-sj-submit" id="btnSubmitSj">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Proses Pengeluaran &amp; Terbitkan Surat Jalan</span>
                </button>
            @endif
        </div>

        <div id="batchSubmissionContainer" style="display: none;"></div>
    </form>
</div>

{{-- MODAL KONFIRMASI PENERBITAN SURAT JALAN --}}
<div id="modalKonfirmasiSj" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; width: 100%; max-width: 480px; box-shadow: 0 20px 45px rgba(15, 23, 42, 0.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
            <div>
                <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a;">Konfirmasi Penerbitan Surat Jalan</h4>
                <div style="margin-top: 3px; font-size: 0.78rem; color: #64748b;">
                    Pastikan rincian produk, batch, dan kuantitas kirim sudah sesuai.
                </div>
            </div>
            <button type="button" onclick="window.closeSjConfirmModal()" style="border: none; background: transparent; color: #64748b; font-size: 1.25rem; line-height: 1; cursor: pointer; padding: 2px 6px;">&times;</button>
        </div>

        <div style="padding: 16px 20px;">
            <div id="sjConfirmSummary" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; font-size: 0.8rem; color: #334155;"></div>
            <div style="margin-top: 10px; font-size: 0.75rem; color: #64748b; line-height: 1.45;">
                Stok fisik Gudang FG akan otomatis dipotong sesuai alokasi batch di atas dan dokumen Surat Jalan akan diterbitkan.
            </div>
        </div>

        <div style="padding: 12px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
            <button type="button" onclick="window.closeSjConfirmModal()" style="height: 36px; padding: 0 14px; font-size: 0.8rem; font-weight: 600; color: #475569; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                Periksa Lagi
            </button>
            <button type="button" id="btnConfirmSjSubmit" onclick="window.confirmSjSubmit()" style="height: 36px; padding: 0 16px; font-size: 0.8rem; font-weight: 700; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; border-radius: 8px; cursor: pointer;">
                Ya, Terbitkan Surat Jalan
            </button>
        </div>
    </div>
</div>

{{-- MODAL ATUR ALOKASI BATCH FISIK --}}
<div id="modalAturBatch" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; width: 100%; max-width: 560px; box-shadow: 0 20px 45px rgba(15, 23, 42, 0.2); overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
            <div>
                <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a;">Atur Alokasi Batch Fisik</h4>
                <div style="margin-top: 3px; font-size: 0.78rem; color: #64748b;">
                    <span id="mbBarangNm" style="font-weight: 600; color: #334155;">-</span>
                    &middot; Target Kirim: <strong id="mbTargetQty" style="color: #0f172a;">0 Karton</strong>
                </div>
            </div>
            <button type="button" onclick="window.closeBatchAllocator()" style="border: none; background: transparent; color: #64748b; font-size: 1.25rem; line-height: 1; cursor: pointer; padding: 2px 6px;">&times;</button>
        </div>

        <div style="padding: 16px 20px;">
            <div id="mbSearchWrap" style="display: none; margin-bottom: 10px;">
                <input type="text" id="mbSearchInput" oninput="window.filterModalBatches()" placeholder="Cari nomor batch atau tanggal kadaluarsa..." style="width: 100%; height: 34px; font-size: 0.78rem; padding: 0 10px; border: 1px solid #cbd5e1; border-radius: 6px; color: #0f172a; background: #ffffff;">
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 8px; max-height: 280px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 1;">
                            <th style="padding: 9px 12px; text-align: left; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.03em; color: #64748b; background: #f8fafc;">Batch Produksi</th>
                            <th style="padding: 9px 10px; text-align: left; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.03em; color: #64748b; background: #f8fafc;">Kadaluarsa</th>
                            <th style="padding: 9px 10px; text-align: right; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.03em; color: #64748b; background: #f8fafc;">Sisa Stok</th>
                            <th style="padding: 9px 12px; text-align: right; width: 115px; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.03em; color: #64748b; background: #f8fafc;">Qty Ambil</th>
                        </tr>
                    </thead>
                    <tbody id="mbTableBody"></tbody>
                </table>
            </div>

            <div style="margin-top: 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                <div style="font-size: 0.78rem; color: #475569;">
                    Terpilih: <strong id="mbTotalPicked" style="color: #0f172a;">0</strong> / <span id="mbTargetQty2">0</span> <span id="mbSatuanNm">Karton</span>
                    <span id="mbStatusBadge" style="margin-left: 6px; font-size: 0.72rem; font-weight: 600;"></span>
                </div>
                <button type="button" onclick="window.fillModalFefoAuto()" style="border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 0.73rem; font-weight: 600; padding: 4px 10px; border-radius: 6px; cursor: pointer;">
                    Isi Otomatis FEFO
                </button>
            </div>

            <div id="mbDeviationBox" style="display: none; margin-top: 12px; padding: 10px 12px; background: #fffbeb; border: 1px solid #fde68a; border-left: 3px solid #b45309; border-radius: 8px;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #92400e; margin-bottom: 5px;">
                    Deviasi FEFO: Ada batch kadaluarsa lebih lama yang tidak diambil habis.
                </div>
                <input type="text" id="mbDeviationReason" class="form-control" placeholder="Wajib isi alasan (misal: batch lama terselip/rusak/syarat umur simpan)..." style="width: 100%; height: 34px; font-size: 0.78rem; padding: 0.35rem 0.6rem; background: #ffffff; border: 1px solid #fcd34d; border-radius: 6px;">
            </div>
        </div>

        <div style="padding: 12px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px;">
            <button type="button" onclick="window.closeBatchAllocator()" style="height: 36px; padding: 0 14px; font-size: 0.8rem; font-weight: 600; color: #475569; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                Batal
            </button>
            <button type="button" id="mbBtnApply" onclick="window.applyBatchAllocator()" style="height: 36px; padding: 0 16px; font-size: 0.8rem; font-weight: 600; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; border-radius: 8px; cursor: pointer;">
                Terapkan Alokasi
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        window.sjFormConfig = {
            hasServerErrors: {{ (isset($errors) && $errors->any()) ? 'true' : 'false' }}
        };
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ filemtime(public_path('js/penjualan/auto-draft-helper.js')) }}"></script>
    <script src="{{ asset('js/penjualan/pengeluaran/pengeluaran-create.js') }}?v={{ filemtime(public_path('js/penjualan/pengeluaran/pengeluaran-create.js')) }}"></script>
@endpush
