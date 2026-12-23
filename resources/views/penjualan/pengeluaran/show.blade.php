@extends('layouts.app')

@section('title', 'Detail Pengeluaran Barang ' . $pengeluaran->pengeluaran_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-show.css') }}?v={{ file_exists(public_path('css/gudang/po/po-show.css')) ? filemtime(public_path('css/gudang/po/po-show.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/pengeluaran/pengeluaran-form.css') }}?v={{ filemtime(public_path('css/penjualan/pengeluaran/pengeluaran-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/pengeluaran/pengeluaran-index.css') }}">
@endpush

@section('content')
<div class="sj-form-container">

    {{-- BREADCRUMB STANDAR ERP --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.pengeluaran.index') }}">Komersial &amp; Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.pengeluaran.index') }}">Pengeluaran Barang</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $pengeluaran->pengeluaran_no }}</span>
    </nav>

    {{-- PAGE HEADER & TOMBOL AKSI UTAMA --}}
    @php
        $canVoid = $pengeluaran->status_cd !== 'BATAL' && (Auth::user()?->canVoidPengeluaran() ?? false);
        $isVoidLocked = $pengeluaran->faktur && (float) $pengeluaran->faktur->total_dibayar > 0;
    @endphp
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div class="sj-title-row" style="gap: 0.65rem;">
                <a href="{{ route('penjualan.pengeluaran.index') }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar pengeluaran barang"
                   title="Kembali ke Daftar Pengeluaran Barang">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <h1 class="sj-page-title" style="font-family: monospace;">{{ $pengeluaran->pengeluaran_no }}</h1>
                @if ($pengeluaran->status_cd === 'BATAL')
                    <span class="badge-status batal">
                        <svg width="8" height="8" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                        Dibatalkan (Void)
                    </span>
                @else
                    <span class="badge-status dikeluarkan">
                        <svg width="8" height="8" fill="currentColor" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                        Dikeluarkan
                    </span>
                @endif
            </div>
            <p class="sj-page-subtitle" style="margin-left: 2.65rem;">
                @if ($pengeluaran->isSample())
                    Bukti Pengeluaran Sampel/Promosi internal, dicatat pada {{ \Carbon\Carbon::parse($pengeluaran->pengeluaran_tgl)->locale('id')->translatedFormat('d F Y') }} oleh {{ $pengeluaran->created_by ?? 'System' }}.
                @else
                    Diterbitkan pada {{ \Carbon\Carbon::parse($pengeluaran->pengeluaran_tgl)->locale('id')->translatedFormat('d F Y') }} oleh {{ $pengeluaran->created_by ?? 'System' }}.
                @endif
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
            {{-- Tombol Utama: Cetak PDF Surat Jalan / Bukti Sampel (Standar Putih Outline) --}}
            <a href="{{ route('penjualan.pengeluaran.export-pdf', $pengeluaran->pengeluaran_id) }}" data-pdf-preview data-pdf-title="{{ $pengeluaran->isSample() ? 'Bukti Pengeluaran Sampel' : 'Surat Jalan' }} — {{ $pengeluaran->pengeluaran_no }}" target="_blank" class="btn-pill-outline">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>{{ $pengeluaran->isSample() ? 'Cetak Bukti Sampel' : 'Cetak Surat Jalan' }}</span>
            </a>

            @if (!$pengeluaran->isSample() && $pengeluaran->status_cd !== 'BATAL')
                <a href="{{ route('penjualan.pengeluaran.picking-list', $pengeluaran->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Daftar Muat Barang — {{ $pengeluaran->pengeluaran_no }}" target="_blank" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>Cetak Daftar Muat</span>
                </a>
            @endif

            @if ($canVoid)
                @if ($isVoidLocked)
                    <span class="btn-pill-outline" style="background: #f8fafc; color: #94a3b8; cursor: not-allowed;" title="Terkunci karena Faktur sudah memiliki pembayaran piutang.">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Terkunci (Ada Pembayaran)</span>
                    </span>
                @else
                    <button type="button" class="btn-pill-danger" onclick="openVoidModal('{{ $pengeluaran->pengeluaran_id }}', '{{ $pengeluaran->pengeluaran_no }}')">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>{{ $pengeluaran->isSample() ? 'Batalkan (Void)' : 'Batalkan (Void SJ)' }}</span>
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if ($pengeluaran->status_cd === 'BATAL')
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; color: #991b1b;">
            <div style="font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                Dokumen Surat Jalan Ini Telah Dibatalkan (Void)
            </div>
            <div style="font-size: 0.825rem; margin-top: 0.35rem; color: #7f1d1d;">
                Seluruh kuantitas fisik barang telah dikembalikan ke stok gudang. Catatan: {{ $pengeluaran->catatan_txt ?? '-' }}
            </div>
        </div>
    @endif

    {{-- 2 KOLOM KARTU INFORMASI --}}
    <div class="sj-grid-2-col">
        
        {{-- KARTU 1: DATA TUJUAN & CUSTOMER --}}
        <div class="sj-card">
            <div class="sj-card-header">
                <div class="sj-card-header-left">
                    <span class="sj-card-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </span>
                    <div>
                        <h3 class="sj-card-title">Tujuan Pengiriman &amp; Mitra Pembeli</h3>
                        <div class="sj-card-subtitle">Identitas pelanggan dan referensi order</div>
                    </div>
                </div>
            </div>

            <div class="sj-card-body">
                @php
                    $customer = $pengeluaran->customer;
                    $order = $pengeluaran->order;
                    $klasifikasi = $customer?->klasifikasi ?? 'MANUAL';
                @endphp
                @if ($pengeluaran->isSample())
                    <table style="width: 100%; font-size: 0.825rem; border-collapse: collapse;">
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="width: 155px; padding: 0.48rem 0; color: #64748b; font-weight: 600;">Jenis Pengeluaran</td>
                            <td style="padding: 0.48rem 0;">
                                <span style="background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; font-weight: 700; font-size: 0.72rem; padding: 2px 8px; border-radius: 4px;">
                                    SAMPEL / PROMOSI
                                </span>
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Penerima / Mitra</td>
                            <td style="padding: 0.48rem 0; font-weight: 700; color: #0f172a;">
                                {{ $pengeluaran->penerima_nm }}
                                @if($customer)
                                    <span style="font-size: 0.75rem; color: #64748b; font-weight: normal;">(Customer: {{ $customer->customer_nm }})</span>
                                @endif
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Keperluan / Tujuan</td>
                            <td style="padding: 0.48rem 0; font-weight: 600; color: #334155;">
                                {{ $pengeluaran->keperluan_txt ?: 'Sampel Promosi' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Disetujui Oleh</td>
                            <td style="padding: 0.48rem 0; font-weight: 600; color: #0f172a;">
                                {{ $pengeluaran->otorisasi_oleh ?: '-' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Status Komersial</td>
                            <td style="padding: 0.48rem 0; font-weight: 600; color: #334155;">
                                Bebas Biaya / FOC (Tanpa Tagihan Faktur)
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Gudang Asal</td>
                            <td style="padding: 0.48rem 0; font-weight: 600; color: #0f172a;">
                                {{ $pengeluaran->gudang?->gudang_nm ?? 'Gudang Pusat (MFI)' }}
                            </td>
                        </tr>
                    </table>
                @else
                    <table style="width: 100%; font-size: 0.825rem; border-collapse: collapse;">
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="width: 155px; padding: 0.48rem 0; color: #64748b; font-weight: 600;">Pelanggan</td>
                            <td style="padding: 0.48rem 0; font-weight: 700; color: #0f172a;">
                                {{ $customer?->customer_nm ?? '-' }}
                                @php
                                    $katLabelShow = match ($klasifikasi) {
                                        'IFM'                   => 'IFM',
                                        'MIDI_ALFA', 'IDM_ALFA' => 'Midi / Alfa',
                                        'IDM'                   => 'IDM',
                                        'SALES'                 => 'Sales',
                                        'UMUM'                  => 'Umum',
                                        'TOKO_MITRA'            => 'Toko / Mitra',
                                        default                 => 'Manual',
                                    };
                                    $katStyleShow = 'background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0;';
                                @endphp
                                <span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.675rem; font-weight: 700; margin-left: 0.4rem; {{ $katStyleShow }}">
                                    {{ $katLabelShow }}
                                </span>
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Alamat Pengiriman</td>
                            <td style="padding: 0.48rem 0; color: #334155;">
                                {{ $customer?->alamat_txt ?: '-' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Wilayah / Kota</td>
                            <td style="padding: 0.48rem 0; font-weight: 600; color: #0f172a;">
                                {{ $customer?->wilayah ?: '-' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">No. PO Penjualan</td>
                            <td style="padding: 0.48rem 0; font-family: monospace; font-weight: 700; color: #0f172a;">
                                {{ $order?->so_no ?? '-' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">No. PO Eksternal</td>
                            <td style="padding: 0.48rem 0; font-family: monospace; font-weight: 600; color: #334155;">
                                {{ $order?->customer_po_no ?: '(Tidak ada)' }}
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Gudang Asal</td>
                            <td style="padding: 0.48rem 0; font-weight: 600; color: #0f172a;">
                                {{ $pengeluaran->gudang?->gudang_nm ?? 'Gudang Pusat (MFI)' }}
                            </td>
                        </tr>
                    </table>
                @endif
            </div>
        </div>

        {{-- KARTU 2: DATA LOGISTIK ATAU DATA PENGELUARAN INTERNAL --}}
        <div class="sj-card">
            @if ($pengeluaran->isSample())
                <div class="sj-card-header">
                    <div class="sj-card-header-left">
                        <span class="sj-card-icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <div>
                            <h3 class="sj-card-title">Informasi Pengeluaran Internal</h3>
                            <div class="sj-card-subtitle">Administrasi fisik stok dan otorisasi</div>
                        </div>
                    </div>
                </div>

                <div class="sj-card-body">
                    <table style="width: 100%; font-size: 0.825rem; border-collapse: collapse;">
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="width: 155px; padding: 0.48rem 0; color: #64748b; font-weight: 600;">Tanggal Pengeluaran</td>
                            <td style="padding: 0.48rem 0; font-weight: 700; color: #0f172a;">
                                {{ \Carbon\Carbon::parse($pengeluaran->pengeluaran_tgl)->locale('id')->translatedFormat('l, d F Y') }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Dicatat Oleh</td>
                            <td style="padding: 0.48rem 0; font-weight: 700; color: #0f172a;">
                                {{ $pengeluaran->created_by ?: 'Petugas Gudang' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Disetujui Oleh</td>
                            <td style="padding: 0.48rem 0; font-weight: 700; color: #0f172a;">
                                {{ $pengeluaran->otorisasi_oleh ?: 'Manajemen' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Catatan Tambahan</td>
                            <td style="padding: 0.48rem 0; color: #334155;">
                                {{ $pengeluaran->catatan_txt ?: '-' }}
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Total Karton Keluar</td>
                            <td style="padding: 0.48rem 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">
                                {{ number_format($pengeluaran->total_qty, 0, ',', '.') }} Karton
                            </td>
                        </tr>
                    </table>
                </div>
            @else
                <div class="sj-card-header">
                    <div class="sj-card-header-left">
                        <span class="sj-card-icon">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </span>
                        <div>
                            <h3 class="sj-card-title">Data Logistik &amp; Ekspedisi Armada</h3>
                            <div class="sj-card-subtitle">Supir, armada truk, dan tanggal keberangkatan</div>
                        </div>
                    </div>
                </div>

                <div class="sj-card-body">
                    <table style="width: 100%; font-size: 0.825rem; border-collapse: collapse;">
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="width: 155px; padding: 0.48rem 0; color: #64748b; font-weight: 600;">Tanggal Berangkat</td>
                            <td style="padding: 0.48rem 0; font-weight: 700; color: #0f172a;">
                                {{ \Carbon\Carbon::parse($pengeluaran->pengeluaran_tgl)->locale('id')->translatedFormat('l, d F Y') }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Nama Supir</td>
                            <td style="padding: 0.48rem 0; font-weight: 700; color: #0f172a;">
                                {{ $pengeluaran->supir_nm ?: 'Belum Dicatat' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">No. Polisi Armada</td>
                            <td style="padding: 0.48rem 0; font-family: monospace; font-weight: 700; color: #334155;">
                                {{ $pengeluaran->nopol_kendaraan ?: '-' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Ekspedisi / Armada</td>
                            <td style="padding: 0.48rem 0; color: #334155;">
                                {{ $pengeluaran->ekspedisi_nm ?: 'Armada Internal PT Mirasa' }}
                            </td>
                        </tr>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Catatan / Instruksi</td>
                            <td style="padding: 0.48rem 0; color: #334155;">
                                {{ $pengeluaran->catatan_txt ?: '-' }}
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 0.48rem 0; color: #64748b; font-weight: 600;">Total Karton Keluar</td>
                            <td style="padding: 0.48rem 0; font-size: 0.95rem; font-weight: 800; color: #0f172a;">
                                {{ number_format($pengeluaran->total_qty, 0, ',', '.') }} Karton
                            </td>
                        </tr>
                    </table>
                </div>
            @endif
        </div>

    </div>

    {{-- KARTU 3: TABEL DETAIL BARANG KELUAR & ALOKASI BATCH FEFO --}}
    <div class="sj-card">
        <div class="sj-card-header">
            <div class="sj-card-header-left">
                <span class="sj-card-icon amber">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </span>
                <div>
                    <h3 class="sj-card-title">Rincian Fisik Barang &amp; Traceability Batch (FEFO)</h3>
                    <div class="sj-card-subtitle">Nomor lot produksi hasil pabrik yang termuat di armada ini</div>
                </div>
            </div>
        </div>

        @php
            $groupedDetails = $pengeluaran->details->groupBy('barang_id');
        @endphp

        <div style="overflow-x: auto;">
            <table class="sj-table" style="table-layout: auto; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 48px; text-align: center;">No.</th>
                        <th style="width: 115px;">Kode</th>
                        <th style="min-width: 170px;">Nama Produk</th>
                        <th style="width: 115px; text-align: right; border-right: 1px solid #e2e8f0; padding-right: 1.1rem;">Total</th>
                        <th style="width: 145px; padding-left: 1.1rem;">No. Batch</th>
                        <th style="width: 145px;">Kadaluarsa</th>
                        <th style="width: 105px; text-align: right;">Qty Batch</th>
                        @if ($pengeluaran->status_cd !== 'BATAL')
                            <th style="width: 120px; text-align: center;">Koreksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groupedDetails as $barangId => $batchRows)
                        @php
                            $rowCount = $batchRows->count();
                            $firstRow = $batchRows->first();
                            $totalProdukQty = (float) $batchRows->sum('kirim_qty');
                            $satuanNm = $firstRow->barang?->satuanDasar?->satuan_nm ?? 'Karton';
                            $unitShort = strtolower($satuanNm) === 'karton' ? 'ctn' : strtolower($satuanNm);
                        @endphp
                        @foreach ($batchRows as $bIdx => $dtl)
                            @php
                                $isFirst = $bIdx === 0;
                                $isLastInGroup = $bIdx === ($rowCount - 1);
                                $rowBorder = $isLastInGroup ? '1px solid #e2e8f0' : '1px dashed #e2e8f0';
                                $expCarbon = $dtl->expired_tgl ? \Carbon\Carbon::parse($dtl->expired_tgl) : null;
                                $isExpired = $expCarbon ? $expCarbon->isPast() : false;
                            @endphp
                            <tr>
                                @if ($isFirst)
                                    <td rowspan="{{ $rowCount }}" style="text-align: center; color: #94a3b8; font-weight: 600; vertical-align: middle; border-bottom: 1px solid #e2e8f0;">
                                        {{ $loop->parent->iteration }}
                                    </td>
                                    <td rowspan="{{ $rowCount }}" style="font-family: monospace; font-size: 0.8rem; font-weight: 600; color: #475569; vertical-align: middle; border-bottom: 1px solid #e2e8f0; white-space: nowrap;">
                                        {{ $firstRow->barang?->barang_cd ?? '-' }}
                                    </td>
                                    <td rowspan="{{ $rowCount }}" style="font-weight: 700; color: #0f172a; vertical-align: middle; border-bottom: 1px solid #e2e8f0;">
                                        {{ $firstRow->barang?->barang_nm ?? '-' }}
                                    </td>
                                    <td rowspan="{{ $rowCount }}" style="text-align: right; font-weight: 800; font-size: 0.9rem; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap; vertical-align: middle; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; padding-right: 1.1rem;">
                                        {{ number_format($totalProdukQty, 0, ',', '.') }} <span style="font-size: 0.76rem; font-weight: 600; color: #64748b;">{{ $satuanNm }}</span>
                                    </td>
                                @endif
                                <td style="padding-left: 1.1rem; border-bottom: {{ $rowBorder }};">
                                    <span style="font-family: monospace; font-weight: 700; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 0.18rem 0.5rem; border-radius: 5px; color: #0f172a; font-size: 0.8rem; white-space: nowrap;">
                                        {{ $dtl->batch_no ?: 'NON-BATCH' }}
                                    </span>
                                    @if (!empty($dtl->catatan_txt))
                                        <div style="font-size: 0.71rem; color: #64748b; margin-top: 4px;">
                                            {{ $dtl->catatan_txt }}
                                        </div>
                                    @endif
                                </td>
                                <td style="font-size: 0.8rem; color: {{ $isExpired ? '#dc2626' : '#334155' }}; font-variant-numeric: tabular-nums; white-space: nowrap; border-bottom: {{ $rowBorder }};">
                                    @if ($expCarbon)
                                        <strong>{{ $expCarbon->format('d/m/Y') }}</strong>
                                    @else
                                        <span style="color: #94a3b8;">-</span>
                                    @endif
                                </td>
                                <td style="text-align: right; font-weight: 700; font-size: 0.85rem; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap; border-bottom: {{ $rowBorder }};">
                                    {{ number_format($dtl->kirim_qty, 0, ',', '.') }} <span style="font-size: 0.75rem; font-weight: 500; color: #64748b;">{{ $unitShort }}</span>
                                </td>
                                @if ($pengeluaran->status_cd !== 'BATAL')
                                    <td style="text-align: center; border-bottom: {{ $rowBorder }};">
                                        <button type="button"
                                                onclick="openKoreksiBatchModal({{ $dtl->pengeluaran_dtl_id }}, {{ (int) $dtl->barang_id }}, '{{ addslashes($dtl->barang?->barang_nm ?? 'Produk') }}', '{{ addslashes($dtl->batch_no ?: 'NON-BATCH') }}', {{ (float) $dtl->kirim_qty }})"
                                                style="display: inline-flex; align-items: center; gap: 4px; padding: 0.28rem 0.75rem; font-size: 0.74rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 9999px; cursor: pointer; white-space: nowrap;">
                                            <span>Tukar Batch</span>
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="{{ $pengeluaran->status_cd !== 'BATAL' ? 8 : 7 }}" style="text-align: center; padding: 2rem; color: #64748b;">
                                Tidak ada rincian barang tercatat pada dokumen ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Summary --}}
        <div class="sj-table-footer-bar">
            <div class="sj-footer-left">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Dokumen ini resmi mengurangi saldo fisik di kartu stok gudang.</span>
            </div>

            <div class="sj-footer-right">
                <div class="sj-total-display">
                    <div class="sj-total-label">Total Muatan:</div>
                    <div class="sj-total-val">{{ number_format($pengeluaran->total_qty, 0, ',', '.') }} Karton</div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- MODAL KOREKSI / TUKAR BATCH AKTUAL (TRACEABILITY TANPA VOID FAKTUR) --}}
@if ($pengeluaran->status_cd !== 'BATAL')
<div id="modalKoreksiBatch" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; width: 100%; max-width: 480px; box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.15); overflow: hidden;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a;">Koreksi / Tukar Batch Aktual</h3>
                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">{{ $pengeluaran->pengeluaran_no }} &bull; Tanpa mengubah Faktur &amp; Piutang</div>
            </div>
            <button type="button" onclick="closeKoreksiBatchModal()" style="background: none; border: none; font-size: 1.25rem; color: #64748b; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <form method="POST" action="{{ route('penjualan.pengeluaran.correct-batch', $pengeluaran->pengeluaran_id) }}" style="padding: 1.15rem 1.25rem;">
            @csrf
            <input type="hidden" name="pengeluaran_dtl_id" id="kb_dtl_id">

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.7rem 0.9rem; margin-bottom: 0.95rem; font-size: 0.8rem;">
                <div style="font-weight: 700; color: #0f172a;" id="kb_barang_nm">-</div>
                <div style="color: #475569; margin-top: 3px;">
                    Batch Tercatat: <strong id="kb_old_batch" style="color: #0f172a;">-</strong> &bull;
                    Qty Tercatat: <strong id="kb_max_qty" style="color: #0f172a;">0</strong> Karton
                </div>
            </div>

            <div style="margin-bottom: 0.85rem;">
                <label for="kb_new_batch" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Batch Fisik Aktual yang Terbawa <span style="color: #dc2626;">*</span></label>
                <select name="new_batch_no" id="kb_new_batch" required style="width: 100%; height: 38px; padding: 0 0.65rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.825rem; color: #0f172a; background: #ffffff;">
                    <option value="">-- Pilih Batch Fisik Aktual --</option>
                </select>
            </div>

            <div style="margin-bottom: 0.85rem;">
                <label for="kb_qty_swap" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Jumlah Karton yang Tertukar <span style="color: #dc2626;">*</span></label>
                <input type="number" step="any" min="1" name="qty_swap" id="kb_qty_swap" required style="width: 100%; height: 38px; padding: 0 0.65rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem; font-weight: 700; color: #0f172a;">
                <div style="font-size: 0.72rem; color: #64748b; margin-top: 3px;">Bisa sebagian (misal 1 dari 10 karton tersisip batch lain) atau seluruhnya.</div>
            </div>

            <div style="margin-bottom: 1rem;">
                <label for="kb_reason" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Alasan Koreksi (Jejak Audit) <span style="color: #dc2626;">*</span></label>
                <textarea name="reason" id="kb_reason" rows="2" required placeholder="Contoh: 1 karton batch lama tersisip saat muat, fisik yang terbawa batch baru..." style="width: 100%; padding: 0.5rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8125rem; color: #0f172a;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.55rem; border-top: 1px solid #f1f5f9; padding-top: 0.85rem;">
                <button type="button" onclick="closeKoreksiBatchModal()" style="padding: 0.45rem 0.9rem; font-size: 0.8rem; font-weight: 600; color: #334155; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" style="padding: 0.45rem 1rem; font-size: 0.8rem; font-weight: 700; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; border-radius: 6px; cursor: pointer;">
                    Simpan Koreksi Batch
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL VOID / PEMBATALAN SURAT JALAN (Hanya untuk Supervisor / Pengguna Berwenang) --}}
@if (Auth::user()?->canVoidPengeluaran() ?? false)
    @include('penjualan.pengeluaran.partials.modal-void')
@endif
@include('penjualan.partials.modal-preview-pdf')

@endsection

@push('scripts')
    <script>
        const AVAILABLE_FG_BATCHES_MAP = @json($availableBatchesMap ?? []);

        function openKoreksiBatchModal(dtlId, barangId, barangNm, oldBatch, maxQty) {
            document.getElementById('kb_dtl_id').value = dtlId;
            document.getElementById('kb_barang_nm').textContent = barangNm;
            document.getElementById('kb_old_batch').textContent = oldBatch;
            document.getElementById('kb_max_qty').textContent = new Intl.NumberFormat('id-ID').format(maxQty);

            const qtyInput = document.getElementById('kb_qty_swap');
            qtyInput.max = maxQty;
            qtyInput.value = maxQty >= 1 ? 1 : maxQty;

            const sel = document.getElementById('kb_new_batch');
            sel.innerHTML = '<option value="">-- Pilih Batch Fisik Aktual --</option>';
            const batches = AVAILABLE_FG_BATCHES_MAP[barangId] || [];
            let countAvail = 0;
            batches.forEach(b => {
                if (b.batch_no === oldBatch) return;
                const opt = document.createElement('option');
                opt.value = b.batch_no;
                opt.textContent = `Batch ${b.batch_no} (Exp: ${b.expired_fmt} | Sisa: ${new Intl.NumberFormat('id-ID').format(b.sisa_qty)} ctn)`;
                sel.appendChild(opt);
                countAvail++;
            });

            if (countAvail === 0) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.disabled = true;
                opt.textContent = 'Tidak ada batch lain yang memiliki sisa stok di Gudang FG';
                sel.appendChild(opt);
            }

            document.getElementById('kb_reason').value = '';
            document.getElementById('modalKoreksiBatch').style.display = 'flex';
        }

        function closeKoreksiBatchModal() {
            const modal = document.getElementById('modalKoreksiBatch');
            if (modal) modal.style.display = 'none';
        }
    </script>
    <script src="{{ asset('js/penjualan/pengeluaran/pengeluaran-index.js') }}"></script>
@endpush
