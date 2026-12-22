@extends('layouts.app')

@section('title', 'Detail Dokumen Pemakaian Bahan ' . $pakai->pakai_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/pemakaian/pemakaian-show.css') }}?v={{ file_exists(public_path('css/gudang/pemakaian/pemakaian-show.css')) ? filemtime(public_path('css/gudang/pemakaian/pemakaian-show.css')) : time() }}">
@endpush

@section('content')
@php
    $pakaiBadge = $pakai->status_badge;
    $grandQty = (float) $pakai->details->sum('qty_keluar');
    $fifoOverrideReason = $pakai->fifo_override_reason;
    $catatanClean = $pakai->catatan_clean;
    $revisiCount = $pakai->revisiLogs ? $pakai->revisiLogs->count() : 0;
    $versionNo = (int) ($pakai->version_no ?? 1);
    $bufferLogs = $pakai->relationLoaded('bufferLogs') ? $pakai->bufferLogs : collect();
    $relatedDocs = [];
    if ($pakai->produksi) {
        $relatedDocs[] = [
            'jenis'  => 'Tiket Produksi',
            'no'     => $pakai->produksi->produksi_no,
            'status' => $pakai->produksi->status_cd ?? '-',
            'url'    => route('produksi.show', $pakai->produksi->produksi_id),
            'btn'    => 'Lihat Produksi',
        ];
    }
    if ($pakai->produksiTerkait && (!$pakai->produksi || $pakai->produksiTerkait->produksi_id !== $pakai->produksi->produksi_id)) {
        $relatedDocs[] = [
            'jenis'  => 'Produksi Terkait',
            'no'     => $pakai->produksiTerkait->produksi_no,
            'status' => $pakai->produksiTerkait->status_cd ?? '-',
            'url'    => route('produksi.show', $pakai->produksiTerkait->produksi_id),
            'btn'    => 'Lihat Produksi',
        ];
    }
    if ($pakai->packaging) {
        $relatedDocs[] = [
            'jenis'  => 'Tiket Packaging',
            'no'     => $pakai->packaging->pack_no,
            'status' => $pakai->packaging->status_cd ?? '-',
            'url'    => route('produksi.packaging.show', $pakai->packaging->pack_id),
            'btn'    => 'Lihat Packaging',
        ];
    }
    $relatedDocsCount = count($relatedDocs);
    $produksiOutputDocs = collect([$pakai->produksi, $pakai->produksiTerkait])
        ->filter()
        ->unique('produksi_id')
        ->values();
    $packagingOutputDoc = $pakai->packaging;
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

        @if($fifoOverrideReason)
            <div class="pk-alert-banner pk-alert-fifo">
                <div class="pk-alert-inner">
                    <div class="pk-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="pk-alert-title">Override FIFO Terdeteksi (Audit Pengambilan Batch)</h4>
                        <p class="pk-alert-desc">{{ $fifoOverrideReason }}</p>
                    </div>
                </div>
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
            {{-- CARD 1: TABBED WORKSPACE (RINCIAN BAHAN / RIWAYAT REVISI / BUFFER RUANG KEMAS / DOKUMEN TERKAIT) --}}
            <div class="pk-card">
                <div class="pk-tabs-header no-print">
                    <div class="pk-segmented-tabs" role="tablist" aria-label="Workspace Dokumen Pemakaian Bahan">
                        <button type="button"
                                class="pk-tab-btn active"
                                role="tab"
                                aria-selected="true"
                                data-tab-target="items">
                            <span>Rincian Bahan</span>
                            <span class="pk-tab-count">{{ $pakai->details->count() }}</span>
                        </button>
                        <button type="button"
                                class="pk-tab-btn"
                                role="tab"
                                aria-selected="false"
                                data-tab-target="revisi">
                            <span>Riwayat Revisi</span>
                            <span class="pk-tab-count">{{ $revisiCount }}</span>
                        </button>
                        <button type="button"
                                class="pk-tab-btn"
                                role="tab"
                                aria-selected="false"
                                data-tab-target="buffer">
                            <span>Buffer Ruang Kemas</span>
                            <span class="pk-tab-count">{{ $bufferLogs->count() }}</span>
                        </button>
                        <button type="button"
                                class="pk-tab-btn"
                                role="tab"
                                aria-selected="false"
                                data-tab-target="related">
                            <span>Dokumen Terkait</span>
                            <span class="pk-tab-count">{{ $relatedDocsCount }}</span>
                        </button>
                    </div>

                    <span class="pk-card-subtitle">
                        {{ $pakai->gudang?->gudang_nm }}
                        @if($pakai->gudangTujuan)
                            &rarr; {{ $pakai->gudangTujuan->gudang_nm }}
                        @endif
                    </span>
                </div>

                {{-- TAB PANEL 1: RINCIAN BAHAN --}}
                <div class="pk-tab-panel active" data-tab-panel="items" role="tabpanel">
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
                                    <th class="col-center no-print">Kartu Stok</th>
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
                                                        $gBadge = \App\Models\MasterData\MstBarang::resolveGradeBadge($dtl->grade_cd);
                                                        $gradeBadgeClass = match ($gBadge['tone']) {
                                                            'a'      => 'pk-badge-emerald',
                                                            'b'      => 'pk-badge-amber',
                                                            'reject' => 'pk-badge-rose',
                                                            default  => 'pk-badge-neutral',
                                                        };
                                                    @endphp
                                                    <span class="pk-badge {{ $gradeBadgeClass }}">
                                                        {{ $gBadge['label'] }}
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
                                        <td class="col-center no-print">
                                            <a href="{{ route('gudang.stok.ledger', ['barang_id' => $dtl->barang_id, 'gudang_id' => $pakai->gudang_id, 'search' => $dtl->batch_no]) }}"
                                               class="pk-ledger-link"
                                               title="Buka Kartu Stok Buku Besar">
                                                Kartu Stok &rarr;
                                            </a>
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
                                    <td colspan="3" style="color: #64748b; font-size: 0.775rem;">
                                        Total Kuantitas Fisik Keluar
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- TAB PANEL 2: RIWAYAT REVISI --}}
                <div class="pk-tab-panel no-print" data-tab-panel="revisi" role="tabpanel">
                    @include('gudang.pemakaian.partials.revisi-history-content')
                </div>

                {{-- TAB PANEL 3: BUFFER RUANG KEMAS --}}
                <div class="pk-tab-panel no-print" data-tab-panel="buffer" role="tabpanel">
                    @if($bufferLogs->isNotEmpty())
                        <div class="pk-table-responsive">
                            <table class="pk-table">
                                <thead>
                                    <tr>
                                        <th class="col-no">#</th>
                                        <th>Tipe Mutasi</th>
                                        <th>Material Kemasan</th>
                                        <th>Dokumen Referensi</th>
                                        <th class="col-right">Qty Mutasi</th>
                                        <th class="col-right">Saldo Sisa</th>
                                        <th>Waktu Pencatatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bufferLogs as $bIdx => $bLog)
                                        @php
                                            $tipeUpper = strtoupper((string) ($bLog->tipe_transaksi ?? ''));
                                            $tipeClass = in_array($tipeUpper, ['IN_BPPB', 'VOID_IN'], true) ? 'pk-badge-emerald' : 'pk-badge-amber';
                                            $tipeLabel = match ($tipeUpper) {
                                                'IN_BPPB'   => 'Masuk dari BPPB',
                                                'OUT_PACK'  => 'Dipakai Pengemasan',
                                                'OUT_RETUR' => 'Retur ke Gudang',
                                                'OUT_AFKIR' => 'Afkir / Dihapuskan',
                                                'VOID_IN'   => 'Kembali (Batal Kemas)',
                                                'VOID_OUT'  => 'Batal BPPB',
                                                default     => ($tipeUpper ?: '-'),
                                            };
                                        @endphp
                                        <tr>
                                            <td class="col-no">{{ $bIdx + 1 }}</td>
                                            <td>
                                                <span class="pk-badge {{ $tipeClass }}">
                                                    {{ $tipeLabel }}
                                                </span>
                                            </td>
                                            <td style="font-weight: 600; color: #0f172a;">
                                                {{ $bLog->barang?->barang_nm ?? ('Barang #' . $bLog->barang_id) }}
                                            </td>
                                            <td>
                                                @if($bLog->packaging)
                                                    <a href="{{ route('produksi.packaging.show', $bLog->packaging->pack_id) }}" class="pk-link-code text-mono" style="font-size: 0.78rem;">
                                                        {{ $bLog->packaging->pack_no }} &rarr;
                                                    </a>
                                                @elseif($tipeUpper === 'IN_BPPB')
                                                    <span class="text-mono" style="font-size: 0.76rem; color: #64748b;">{{ $pakai->pakai_no }}</span>
                                                @else
                                                    <span style="color: #94a3b8;">-</span>
                                                @endif
                                            </td>
                                            <td class="col-right text-mono" style="font-weight: 700;">
                                                {{ $formatQty($bLog->qty) }} {{ $bLog->satuan_cd ?? $bLog->barang?->satuanDasar?->satuan_cd ?? '' }}
                                            </td>
                                            <td class="col-right text-mono">
                                                {{ $formatQty($bLog->saldo_akhir) }}
                                            </td>
                                            <td class="tabular-nums" style="color: #475569; font-size: 0.775rem;">
                                                {{ $bLog->created_at ? $bLog->created_at->format('d/m/Y H:i') : ($bLog->transaksi_tgl ? \Carbon\Carbon::parse($bLog->transaksi_tgl)->format('d/m/Y') : '-') }}
                                                @if($bLog->created_at) WIB @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="pk-empty-compact">
                            <div class="pk-empty-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                            </div>
                            <div>
                                <span class="pk-empty-title">Belum ada mutasi sisa bahan ruang kemas</span>
                                <p class="pk-empty-desc">Riwayat masuk dari BPPB dan pemakaian pengemasan akan tampil otomatis saat dokumen pengemasan diproses.</p>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- TAB PANEL 4: DOKUMEN TERKAIT --}}
                <div class="pk-tab-panel no-print" data-tab-panel="related" role="tabpanel">
                    @if($relatedDocsCount > 0)
                        <div class="pk-table-responsive">
                            <table class="pk-table">
                                <thead>
                                    <tr>
                                        <th class="col-no">#</th>
                                        <th>Jenis Dokumen</th>
                                        <th>Nomor Dokumen</th>
                                        <th>Status</th>
                                        <th class="col-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($relatedDocs as $rIdx => $doc)
                                        <tr>
                                            <td class="col-no">{{ $rIdx + 1 }}</td>
                                            <td style="font-weight: 600; color: #0f172a;">{{ $doc['jenis'] }}</td>
                                            <td>
                                                <a href="{{ $doc['url'] }}" class="pk-link-code text-mono">{{ $doc['no'] }}</a>
                                            </td>
                                            <td>
                                                <span class="pk-badge pk-badge-neutral">{{ $doc['status'] }}</span>
                                            </td>
                                            <td class="col-right">
                                                <a href="{{ $doc['url'] }}" class="btn-table-sm">
                                                    <span>{{ $doc['btn'] }}</span>
                                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if($produksiOutputDocs->isNotEmpty() || $packagingOutputDoc)
                            <div class="pk-output-audit-section">
                                <div class="pk-output-audit-heading">
                                    <h4>Audit Hasil Output Fisik &amp; Verifikasi Gudang</h4>
                                    <span class="pk-badge pk-badge-neutral">Tanpa Nilai HPP</span>
                                </div>

                                @foreach($produksiOutputDocs as $prodDoc)
                                    @php
                                        $prodDetails = $prodDoc->details ?? collect();
                                    @endphp
                                    <div class="pk-output-audit-card">
                                        <div class="pk-output-audit-card-head">
                                            <div class="pk-output-audit-title-group">
                                                <span class="pk-output-type-pill">WIP</span>
                                                <a href="{{ route('produksi.show', $prodDoc->produksi_id) }}" class="pk-link-code text-mono">{{ $prodDoc->produksi_no }}</a>
                                                <span class="pk-badge pk-badge-neutral">{{ $prodDoc->status_cd ?? '-' }}</span>
                                            </div>
                                            <a href="{{ route('produksi.show', $prodDoc->produksi_id) }}" class="btn-table-sm">
                                                <span>Buka Produksi</span>
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                        </div>

                                        <div class="pk-output-summary-grid">
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Total WIP Kg</span>
                                                <strong class="pk-output-summary-val tabular-nums">{{ $formatQty($prodDoc->total_wip_qty ?? 0) }} Kg</strong>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Rendemen %</span>
                                                <strong class="pk-output-summary-val tabular-nums">{{ number_format((float) ($prodDoc->rendemen_persen ?? 0), 2, ',', '.') }}%</strong>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Batch WIP</span>
                                                <strong class="pk-output-summary-val text-mono">{{ $prodDoc->batch_wip_no ?? '-' }}</strong>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Status</span>
                                                <strong class="pk-output-summary-val">{{ $prodDoc->status_cd ?? '-' }}</strong>
                                            </div>
                                        </div>

                                        <div class="pk-table-responsive">
                                            <table class="pk-table">
                                                <thead>
                                                    <tr>
                                                        <th>Produk / Varian</th>
                                                        <th>Batch &amp; Grade</th>
                                                        <th class="col-right">Qty Output</th>
                                                        <th>Verifikasi Gudang</th>
                                                        <th class="col-right">Diterima Gudang</th>
                                                        <th class="col-right">Selisih</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($prodDetails as $dtl)
                                                        @php
                                                            $verifStatus = strtoupper((string) ($dtl->verif_status ?? 'PENDING'));
                                                            $isVerif = in_array($verifStatus, ['VERIFIED', 'SESUAI', 'DITERIMA'], true);
                                                            $selisihQty = $dtl->selisih_qty !== null ? (float) $dtl->selisih_qty : null;
                                                        @endphp
                                                        <tr>
                                                            <td>
                                                                <strong style="color: #0f172a; display: block;">{{ $dtl->barang?->barang_nm ?? '-' }}</strong>
                                                                <span class="text-mono" style="font-size: 0.725rem; color: #64748b;">
                                                                    {{ $dtl->barang?->barang_cd ?? '-' }}
                                                                    @if(!empty($dtl->kategori_output))
                                                                        &bull; {{ $dtl->kategori_output }}
                                                                    @endif
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="text-mono" style="font-weight: 600; color: #0f172a; display: block;">{{ $dtl->batch_no ?? '-' }}</span>
                                                                <span style="font-size: 0.725rem; color: #64748b;">{{ \App\Models\MasterData\MstBarang::resolveGradeBadge($dtl->grade_cd)['label'] }}</span>
                                                            </td>
                                                            <td class="col-right tabular-nums">
                                                                <strong style="color: #0f172a;">{{ $formatQty($dtl->qty_kg ?? 0) }} Kg</strong>
                                                                @if((float) ($dtl->qty_hasil ?? 0) > 0 && strtoupper((string) ($dtl->satuan_cd ?? '')) !== 'KG')
                                                                    <span style="display: block; font-size: 0.725rem; color: #64748b;">{{ $formatQty($dtl->qty_hasil) }} {{ $dtl->satuan_cd }}</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <span class="pk-verif-badge {{ $isVerif ? 'is-verified' : 'is-pending' }}">{{ $verifStatus }}</span>
                                                            </td>
                                                            <td class="col-right tabular-nums">
                                                                {{ $dtl->qty_terima_gudang !== null ? $formatQty($dtl->qty_terima_gudang) . ' Kg' : '-' }}
                                                            </td>
                                                            <td class="col-right tabular-nums {{ $selisihQty !== null && abs($selisihQty) > 0.0001 ? 'pk-selisih-highlight' : '' }}">
                                                                @if($selisihQty !== null)
                                                                    {{ $selisihQty > 0 ? '+' : '' }}{{ $formatQty($selisihQty) }} Kg
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="6" style="text-align: center; color: #64748b; padding: 1.25rem;">
                                                                Belum ada rincian output item pada tiket produksi ini.
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach

                                @if($packagingOutputDoc)
                                    @php
                                        $packVerifStatus = strtoupper((string) ($packagingOutputDoc->verif_status ?? 'PENDING'));
                                        $isPackVerif = in_array($packVerifStatus, ['VERIFIED', 'SESUAI', 'DITERIMA'], true);
                                        $packSelisih = $packagingOutputDoc->selisih_karton !== null ? (float) $packagingOutputDoc->selisih_karton : null;
                                        $packSatuan = $packagingOutputDoc->satuan_hasil ?? 'Karton';
                                    @endphp
                                    <div class="pk-output-audit-card">
                                        <div class="pk-output-audit-card-head">
                                            <div class="pk-output-audit-title-group">
                                                <span class="pk-output-type-pill is-fg">FG</span>
                                                <a href="{{ route('produksi.packaging.show', $packagingOutputDoc->pack_id) }}" class="pk-link-code text-mono">{{ $packagingOutputDoc->pack_no }}</a>
                                                <span class="pk-badge pk-badge-neutral">{{ $packagingOutputDoc->status_cd ?? '-' }}</span>
                                            </div>
                                            <a href="{{ route('produksi.packaging.show', $packagingOutputDoc->pack_id) }}" class="btn-table-sm">
                                                <span>Buka Packaging</span>
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </a>
                                        </div>

                                        <div class="pk-output-summary-grid pk-output-summary-grid-pack">
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Produk FG</span>
                                                <strong class="pk-output-summary-val">{{ $packagingOutputDoc->barangJadi?->barang_nm ?? ($pakai->targetBarangJadi?->barang_nm ?? '-') }}</strong>
                                                <span class="text-mono" style="font-size: 0.725rem; color: #64748b;">{{ $packagingOutputDoc->barangJadi?->barang_cd ?? ($pakai->targetBarangJadi?->barang_cd ?? '-') }}</span>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Target vs Hasil Karton</span>
                                                <strong class="pk-output-summary-val tabular-nums">{{ $formatQty($packagingOutputDoc->target_karton_qty ?? 0) }} / {{ $formatQty($packagingOutputDoc->hasil_karton_qty ?? 0) }} {{ $packSatuan }}</strong>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Pack / Pcs</span>
                                                <strong class="pk-output-summary-val tabular-nums">{{ $formatQty($packagingOutputDoc->hasil_pack_qty ?? 0) }} Pack / {{ $formatQty($packagingOutputDoc->hasil_pcs_qty ?? 0) }} Pcs</strong>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Batch Output</span>
                                                <strong class="pk-output-summary-val text-mono">{{ $packagingOutputDoc->batch_no ?? '-' }}</strong>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Verifikasi Gudang</span>
                                                <div>
                                                    <span class="pk-verif-badge {{ $isPackVerif ? 'is-verified' : 'is-pending' }}">{{ $packVerifStatus }}</span>
                                                </div>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Diterima Gudang</span>
                                                <strong class="pk-output-summary-val tabular-nums">
                                                    {{ $packagingOutputDoc->qty_terima_gudang !== null ? $formatQty($packagingOutputDoc->qty_terima_gudang) . ' ' . $packSatuan : '-' }}
                                                </strong>
                                            </div>
                                            <div class="pk-output-summary-item">
                                                <span class="pk-output-summary-label">Selisih Karton</span>
                                                <strong class="pk-output-summary-val tabular-nums {{ $packSelisih !== null && abs($packSelisih) > 0.0001 ? 'pk-selisih-highlight' : '' }}">
                                                    @if($packSelisih !== null)
                                                        {{ $packSelisih > 0 ? '+' : '' }}{{ $formatQty($packSelisih) }} {{ $packSatuan }}
                                                    @else
                                                        -
                                                    @endif
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    @else
                        <div class="pk-empty-compact">
                            <div class="pk-empty-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                </svg>
                            </div>
                            <div>
                                <span class="pk-empty-title">Belum ada dokumen produksi atau packaging terkait</span>
                                <p class="pk-empty-desc">Dokumen BPPB ini belum tertaut ke Tiket Produksi maupun Tiket Packaging.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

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
                            <span class="pk-side-label">Versi Dokumen</span>
                            <span class="pk-side-value">
                                @if($revisiCount > 0)
                                    <span class="pk-badge pk-badge-amber">Revisi {{ $revisiCount }}x (v{{ $versionNo }})</span>
                                @else
                                    <span class="pk-badge pk-badge-neutral">Versi Orisinal</span>
                                @endif
                            </span>
                        </div>
                        <div class="pk-side-dl-row">
                            <span class="pk-side-label">Dibuat Oleh</span>
                            <span class="pk-side-value pk-side-value-strong">
                                {{ $pakai->creator_name }}
                                @if($pakai->created_at)
                                    <span class="pk-side-meta-sub">{{ $pakai->created_at->format('d/m/Y H:i') }} WIB</span>
                                @endif
                            </span>
                        </div>
                        @if($pakai->updater_name || $pakai->updated_at)
                            <div class="pk-side-dl-row">
                                <span class="pk-side-label">Terakhir Diubah</span>
                                <span class="pk-side-value">
                                    {{ $pakai->updater_name ?? '-' }}
                                    @if($pakai->updated_at)
                                        <span class="pk-side-meta-sub">{{ $pakai->updated_at->format('d/m/Y H:i') }} WIB</span>
                                    @endif
                                </span>
                            </div>
                        @endif
                        @if($pakai->posted_at || $pakai->poster_name)
                            <div class="pk-side-dl-row">
                                <span class="pk-side-label">Diposting Oleh</span>
                                <span class="pk-side-value">
                                    {{ $pakai->poster_name ?? 'Sistem' }}
                                    @if($pakai->posted_at)
                                        <span class="pk-side-meta-sub">{{ $pakai->posted_at->format('d/m/Y H:i') }} WIB</span>
                                    @endif
                                </span>
                            </div>
                        @endif
                        @if($pakai->produksi)
                            <div class="pk-side-dl-row">
                                <span class="pk-side-label">Tiket Produksi</span>
                                <span class="pk-side-value">
                                    <a href="{{ route('produksi.show', $pakai->produksi->produksi_id) }}" class="pk-side-link">
                                        {{ $pakai->produksi->produksi_no }} &rarr;
                                    </a>
                                </span>
                            </div>
                        @endif
                        @if($pakai->produksiTerkait && (!$pakai->produksi || $pakai->produksiTerkait->produksi_id !== $pakai->produksi->produksi_id))
                            <div class="pk-side-dl-row">
                                <span class="pk-side-label">Produksi Terkait</span>
                                <span class="pk-side-value">
                                    <a href="{{ route('produksi.show', $pakai->produksiTerkait->produksi_id) }}" class="pk-side-link">
                                        {{ $pakai->produksiTerkait->produksi_no }} &rarr;
                                    </a>
                                </span>
                            </div>
                        @endif
                        @if($pakai->packaging)
                            <div class="pk-side-dl-row">
                                <span class="pk-side-label">Tiket Packaging</span>
                                <span class="pk-side-value">
                                    <a href="{{ route('produksi.packaging.show', $pakai->packaging->pack_id) }}" class="pk-side-link">
                                        {{ $pakai->packaging->pack_no }} &rarr;
                                    </a>
                                </span>
                            </div>
                        @endif
                        @if($fifoOverrideReason)
                            <div class="pk-fifo-note">
                                <span class="pk-fifo-note-title">Override FIFO</span>
                                <span class="pk-fifo-note-desc">{{ $fifoOverrideReason }}</span>
                            </div>
                        @endif
                        @if(!empty($catatanClean))
                            <div style="margin-top: 0.35rem; padding-top: 0.45rem; border-top: 1px dashed #e2e8f0;">
                                <span class="pk-side-label" style="display: block; margin-bottom: 0.2rem;">Catatan</span>
                                <span style="font-size: 0.785rem; color: #334155; line-height: 1.4;">{{ $catatanClean }}</span>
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

@push('scripts')
    <script src="{{ asset('js/gudang/pemakaian/pemakaian-show.js') }}?v={{ file_exists(public_path('js/gudang/pemakaian/pemakaian-show.js')) ? filemtime(public_path('js/gudang/pemakaian/pemakaian-show.js')) : time() }}"></script>
@endpush
