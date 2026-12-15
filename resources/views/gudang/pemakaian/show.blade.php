@extends('layouts.app')

@section('title', 'Detail Dokumen Pemakaian Bahan ' . $pakai->pakai_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/pemakaian/pemakaian-show.css') }}?v={{ file_exists(public_path('css/gudang/pemakaian/pemakaian-show.css')) ? filemtime(public_path('css/gudang/pemakaian/pemakaian-show.css')) : time() }}">
@endpush

@section('content')
@php
    $pakaiBadge = $pakai->status_badge;
    $grandQty = (float) $pakai->details->sum('qty_keluar');
    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };
@endphp

<div class="pk-show-wrapper">

    {{-- PRINT-ONLY HEADER --}}
    <div class="print-only" style="margin-bottom: 1.5rem; border-bottom: 2px solid #0f172a; padding-bottom: 0.75rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0;">PT. MIRASA FOOD INDUSTRY</h2>
                <p style="font-size: 0.75rem; color: #475569; margin: 0.2rem 0 0 0;">
                    Pabrik Pengolahan F&amp;B Singkong &bull; Jl. Munggur No. 2 Ambartawang, Magelang
                </p>
            </div>
            <div style="text-align: right;">
                <strong style="font-size: 1.05rem; color: #0f172a; display: block;">BUKTI PEMAKAIAN BAHAN (OUTBOUND)</strong>
                <span class="text-mono" style="font-size: 0.9rem; font-weight: 700;">{{ $pakai->pakai_no }}</span>
            </div>
        </div>
    </div>

    {{-- 1. BREADCRUMB --}}
    <nav class="pk-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('gudang.pemakaian.index') }}">Gudang &amp; Logistik</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('gudang.pemakaian.index') }}">Pemakaian Bahan</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $pakai->pakai_no }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="pk-header-bar no-print">
        <div class="pk-header-info">
            <div class="pk-header-title">
                <a href="{{ route('gudang.pemakaian.index') }}"
                   class="pk-back-link"
                   aria-label="Kembali ke daftar pemakaian bahan"
                   title="Kembali ke Daftar BPPB">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $pakai->pakai_no }}</h1>

                <div class="pk-header-pills">
                    <span class="pk-badge {{ $pakai->isSelesaiProduksi() ? 'pk-badge-emerald' : 'pk-badge-amber' }}">
                        {{ $pakaiBadge['label'] }}
                    </span>
                    <span class="pk-badge pk-badge-neutral">
                        {{ $pakai->tujuan_pemakaian }}
                    </span>
                    @if($pakai->targetBarangJadi)
                        <span class="pk-badge pk-badge-amber">
                            Produk FG: {{ $pakai->targetBarangJadi->barang_nm }}
                        </span>
                    @endif
                    @if($pakai->gudangTujuan)
                        <span class="pk-badge pk-badge-sky">
                            Lokasi: {{ $pakai->gudangTujuan->gudang_nm }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="pk-header-actions">
            <a href="{{ route('gudang.pemakaian.export-pdf', $pakai->pakai_id) }}" target="_blank" class="btn-pill-outline" title="Cetak Dokumen PDF Resmi">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Cetak PDF</span>
            </a>

            <button type="button" onclick="window.print()" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Print</span>
            </button>

            @if(!$pakai->isSelesaiProduksi())
                @if(Auth::user()?->canEditPemakaian())
                    <a href="{{ route('gudang.pemakaian.edit', $pakai->pakai_id) }}" class="btn-pill-outline">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span>Edit Dokumen</span>
                    </a>
                @endif
                @if(Auth::user()?->canDeletePemakaian())
                    <button type="button" onclick="openDeletePemakaianModal({{ $pakai->pakai_id }}, '{{ $pakai->pakai_no }}', '{{ addslashes($pakai->tujuan_pemakaian ?? '') }}')" class="btn-pill-outline btn-pill-danger-outline">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Hapus</span>
                    </button>
                @endif
            @endif

            @if(Auth::user()?->canCreatePemakaian())
                <a href="{{ route('gudang.pemakaian.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Pengeluaran Baru</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 3. OPERATIONAL STATUS BANNERS --}}
    <div class="no-print">
        @if(!$pakai->isSelesaiProduksi())
            <div class="pk-alert-banner pk-alert-warning">
                <div class="pk-alert-inner">
                    <div class="pk-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="pk-alert-title">Status Dokumen: {{ $pakai->status_label }} (Stok Fisik Telah Dipotong)</h4>
                        <p class="pk-alert-desc">
                            Bahan telah dikeluarkan dari gudang secara real-time dan saat ini berada di lini kerja {{ $pakai->isPackagingTujuan() ? 'packaging' : 'produksi' }}. Dokumen akan otomatis berstatus <strong>{{ $pakai->isPackagingTujuan() ? 'SELESAI PACKAGING' : 'SELESAI PRODUKSI' }}</strong> setelah laporan hasil dicatatkan.
                        </p>
                    </div>
                </div>
            </div>
        @else
            <div class="pk-alert-banner pk-alert-success">
                <div class="pk-alert-inner">
                    <div class="pk-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="pk-alert-title">Dokumen Telah Selesai Diproduksi</h4>
                        <p class="pk-alert-desc">
                            Bahan telah tuntas diproses dan dicatatkan ke dalam Laporan Hasil Produksi.
                        </p>
                    </div>
                </div>
                @if($pakai->produksi)
                    <div class="pk-alert-actions">
                        <a href="{{ route('produksi.show', $pakai->produksi->produksi_id) }}" class="btn-pill-dark">
                            <span>Lihat Produksi {{ $pakai->produksi->produksi_no }}</span>
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- 4. KPI METRICS CARDS (4 CLEAN CARDS) --}}
    <div class="pk-metrics-grid no-print">
        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Total Fisik Keluar</span>
                </div>
            </div>
            <div class="pk-metric-value">{{ $formatQty($grandQty) }}</div>
            <div class="pk-metric-footer tabular-nums">{{ $pakai->details->count() }} baris alokasi batch</div>
        </div>

        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Tanggal &amp; Shift</span>
                </div>
            </div>
            <div class="pk-metric-value">{{ \Carbon\Carbon::parse($pakai->pakai_tgl)->format('d/m/Y') }}</div>
            <div class="pk-metric-footer">Shift {{ $pakai->shift_cd ?? 'A' }}</div>
        </div>

        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Gudang Asal</span>
                </div>
            </div>
            <div class="pk-metric-value pk-metric-value-sm">{{ $pakai->gudang?->gudang_nm ?? '-' }}</div>
            <div class="pk-metric-footer text-mono">{{ $pakai->gudang?->gudang_cd ?? '-' }}</div>
        </div>

        <div class="pk-metric-card">
            <div class="pk-metric-top">
                <div class="pk-metric-header-left">
                    <span class="pk-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <span class="pk-metric-label">Lini Produksi Tujuan</span>
                </div>
            </div>
            <div class="pk-metric-value pk-metric-value-sm">{{ $pakai->tujuan_pemakaian ?? '-' }}</div>
            <div class="pk-metric-footer">{{ $pakai->gudangTujuan?->gudang_nm ?? 'Lokasi Pabrik' }}</div>
        </div>
    </div>

    {{-- 5. WORKSPACE GRID --}}
    <div class="pk-workspace-grid">
        <div class="pk-main-column">
            {{-- CARD 1: RINCIAN PENGELUARAN BAHAN --}}
            <div class="pk-card">
                <div class="pk-card-header">
                    <h2 class="pk-card-title">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>Rincian Pengeluaran Bahan</span>
                        <span class="pk-card-subtitle">({{ $pakai->details->count() }} item)</span>
                    </h2>
                    <span class="pk-card-subtitle">
                        {{ $pakai->gudang?->gudang_nm }}
                        @if($pakai->gudangTujuan)
                            &rarr; {{ $pakai->gudangTujuan->gudang_nm }}
                        @endif
                    </span>
                </div>

                <div class="pk-table-responsive">
                    <table class="pk-table">
                        <thead>
                            <tr>
                                <th class="col-no">#</th>
                                <th>Kode Batch &amp; Grade</th>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Jenis</th>
                                <th>Keterangan / SPK</th>
                                <th class="col-right">Qty Keluar</th>
                                <th>Satuan</th>
                                <th class="col-right">Sisa Gudang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pakai->details as $index => $dtl)
                                <tr>
                                    <td class="col-no">{{ $index + 1 }}</td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                            <span class="pk-batch-pill">{{ $dtl->batch_no }}</span>
                                            @if(!empty($dtl->grade_cd))
                                                @php
                                                    $gradeBadgeClass = ($dtl->grade_cd === 'A') ? 'pk-badge-emerald' : (($dtl->grade_cd === 'B') ? 'pk-badge-amber' : 'pk-badge-rose');
                                                @endphp
                                                <span class="pk-badge {{ $gradeBadgeClass }}">
                                                    Grade {{ $dtl->grade_cd }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-mono" style="color: #475569; font-weight: 600;">
                                        {{ $dtl->barang?->barang_cd }}
                                    </td>
                                    <td style="font-weight: 600; color: #0f172a;">
                                        {{ $dtl->barang?->barang_nm }}
                                    </td>
                                    <td>
                                        <span class="pk-badge pk-badge-neutral">
                                            {{ $dtl->barang?->jenisBarang?->jenis_barang_cd ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $dtl->keterangan_txt ?? $pakai->tujuan_pemakaian }}
                                    </td>
                                    <td class="col-right text-mono" style="font-weight: 700; color: #0f172a;">
                                        {{ number_format((float) $dtl->qty_keluar, 2, ',', '.') }}
                                    </td>
                                    <td style="color: #64748b;">
                                        {{ $dtl->barang?->satuanDasar?->satuan_nm }}
                                    </td>
                                    <td class="col-right text-mono" style="font-weight: 600; color: {{ ($dtl->sisa_gudang_qty ?? 0) > 0 ? '#059669' : '#dc2626' }};">
                                        {{ number_format((float) ($dtl->sisa_gudang_qty ?? 0), 2, ',', '.') }}
                                        @if (!empty($dtl->batch_no) && isset($dtl->sisa_batch_qty))
                                            <div style="font-size: 0.7rem; color: #64748b; font-weight: 500;">
                                                Batch: {{ number_format((float) $dtl->sisa_batch_qty, 2, ',', '.') }}
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6" class="col-right" style="padding: 0.85rem 1rem; color: #475569;">
                                    Total Akumulasi Fisik:
                                </td>
                                <td class="col-right text-mono" style="color: #0f172a; font-size: 1rem; padding: 0.85rem 0.75rem;">
                                    {{ number_format($grandQty, 2, ',', '.') }}
                                </td>
                                <td colspan="2" style="color: #64748b; font-size: 0.775rem;">
                                    Total Kuantitas Fisik Keluar
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- CARD 2: RIWAYAT KOREKSI VERIFIKASI KEUANGAN --}}
            @include('gudang.pemakaian.partials.card-revisi-history')

            {{-- CARD 3: TANDA TANGAN BUKTI PENGELUARAN (BPPB) --}}
            <div class="pk-card">
                <div class="pk-card-header">
                    <h3 class="pk-card-title">Otorisasi Bukti Pengeluaran Bahan (BPPB)</h3>
                </div>
                <div style="padding: 1.15rem 1.25rem;">
                    <div class="pk-signature-grid">
                        <div class="pk-signature-box">
                            <span style="color: #64748b; font-size: 0.775rem; display: block;">Diserahkan Oleh:</span>
                            <strong style="color: #0f172a; display: block; margin-top: 0.2rem;">Petugas Gudang</strong>
                            <div style="height: 50px;"></div>
                            <div style="border-bottom: 1px solid #94a3b8; width: 80%; margin: 0 auto;"></div>
                            <span style="color: #64748b; font-size: 0.725rem; margin-top: 0.25rem; display: block;">Nama &amp; Tanggal</span>
                        </div>

                        <div class="pk-signature-box">
                            <span style="color: #64748b; font-size: 0.775rem; display: block;">Diterima Oleh:</span>
                            <strong style="color: #0f172a; display: block; margin-top: 0.2rem;">Mandor / Staf Produksi</strong>
                            <div style="height: 50px;"></div>
                            <div style="border-bottom: 1px solid #94a3b8; width: 80%; margin: 0 auto;"></div>
                            <span style="color: #64748b; font-size: 0.725rem; margin-top: 0.25rem; display: block;">Nama &amp; Tanggal</span>
                        </div>

                        <div class="pk-signature-box">
                            <span style="color: #64748b; font-size: 0.775rem; display: block;">Mengetahui:</span>
                            <strong style="color: #0f172a; display: block; margin-top: 0.2rem;">Kepala Pabrik / Gudang</strong>
                            <div style="height: 50px;"></div>
                            <div style="border-bottom: 1px solid #94a3b8; width: 80%; margin: 0 auto;"></div>
                            <span style="color: #64748b; font-size: 0.725rem; margin-top: 0.25rem; display: block;">Nama &amp; Tanda Tangan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT STICKY SIDEBAR --}}
        <aside class="pk-side-column no-print">
            <div class="pk-side-card">
                <div class="pk-side-section">
                    <div class="pk-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                        </svg>
                        <h4 class="pk-side-section-title">Gudang &amp; Tujuan</h4>
                    </div>
                    <span class="pk-side-primary-name">{{ $pakai->gudang?->gudang_nm ?? '-' }}</span>
                    <span class="pk-side-code">{{ $pakai->gudang?->gudang_cd ?? '-' }}</span>

                    <div class="pk-side-dl">
                        <div class="pk-side-dl-row">
                            <span class="pk-side-label">Pabrik Tujuan</span>
                            <span class="pk-side-value pk-side-value-strong">{{ $pakai->gudangTujuan?->gudang_nm ?? '-' }}</span>
                        </div>
                        <div class="pk-side-dl-row">
                            <span class="pk-side-label">Lini Produksi</span>
                            <span class="pk-side-value pk-side-value-strong">{{ $pakai->tujuan_pemakaian ?? '-' }}</span>
                        </div>
                        @if($pakai->targetBarangJadi)
                            <div class="pk-side-dl-row">
                                <span class="pk-side-label">Target Produk FG</span>
                                <span class="pk-side-value pk-side-value-strong">{{ $pakai->targetBarangJadi->barang_nm }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="pk-side-section">
                    <div class="pk-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h4 class="pk-side-section-title">Metadata Dokumen</h4>
                    </div>
                    <div class="pk-side-dl">
                        <div class="pk-side-dl-row">
                            <span class="pk-side-label">No. BPPB</span>
                            <span class="pk-side-value text-mono pk-side-value-strong">{{ $pakai->pakai_no }}</span>
                        </div>
                        <div class="pk-side-dl-row">
                            <span class="pk-side-label">Tanggal</span>
                            <span class="pk-side-value tabular-nums">{{ \Carbon\Carbon::parse($pakai->pakai_tgl)->format('d/m/Y') }}</span>
                        </div>
                        <div class="pk-side-dl-row">
                            <span class="pk-side-label">Shift</span>
                            <span class="pk-side-value">Shift {{ $pakai->shift_cd ?? 'A' }}</span>
                        </div>
                        <div class="pk-side-dl-row">
                            <span class="pk-side-label">Dibuat Oleh</span>
                            <span class="pk-side-value pk-side-value-strong">{{ $pakai->creator_name }}</span>
                        </div>
                        @if($pakai->produksi)
                            <div class="pk-side-dl-row">
                                <span class="pk-side-label">Lembar Produksi</span>
                                <span class="pk-side-value">
                                    <a href="{{ route('produksi.show', $pakai->produksi->produksi_id) }}" class="text-mono" style="color: #059669; font-weight: 700; text-decoration: none;">
                                        {{ $pakai->produksi->produksi_no }}
                                    </a>
                                </span>
                            </div>
                        @endif
                        @if(!empty($pakai->catatan_txt))
                            <div style="margin-top: 0.35rem; padding-top: 0.45rem; border-top: 1px dashed #e2e8f0;">
                                <span class="pk-side-label" style="display: block; margin-bottom: 0.2rem;">Catatan</span>
                                <span style="font-size: 0.785rem; color: #334155; line-height: 1.4;">{{ $pakai->catatan_txt }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </aside>
    </div>

    {{-- MODALS PARTIALS (DELETE CONFIRM) --}}
    @include('gudang.pemakaian.partials.modal-delete-confirm')
</div>
@endsection
