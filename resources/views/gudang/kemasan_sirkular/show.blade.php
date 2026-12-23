@extends('layouts.app')

@section('title', 'Detail Penerimaan Karton Balikan ' . $kemasan->sirkular_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-show.css') }}?v={{ filemtime(public_path('css/produksi/produksi-show.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/kemasan_sirkular/sirkular-show.css') }}?v={{ filemtime(public_path('css/gudang/kemasan_sirkular/sirkular-show.css')) }}">
@endpush

@section('content')
<div class="sirkular-show-container">

    {{-- 1. BREADCRUMB (STANDAR HALAMAN DETAIL ERP) --}}
    <nav class="prd-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('gudang.kemasan-sirkular.index') }}">Logistik &amp; Inbound</a>
        <span class="prd-breadcrumb-sep">/</span>
        <a href="{{ route('gudang.kemasan-sirkular.index') }}">Penerimaan Karton Balikan</a>
        <span class="prd-breadcrumb-sep">/</span>
        <span class="prd-breadcrumb-current">{{ $kemasan->sirkular_no }}</span>
    </nav>

    {{-- 2. HEADER DOKUMEN & TOMBOL AKSI OPERASIONAL --}}
    <div class="prd-header-bar no-print">
        <div>
            <div class="prd-header-title">
                <a href="{{ route('gudang.kemasan-sirkular.index') }}"
                   class="prd-back-link"
                   aria-label="Kembali ke Riwayat Karton Balikan"
                   title="Kembali ke Riwayat Karton Balikan">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $kemasan->sirkular_no }}</h1>

                <div class="prd-header-pills">
                    @if ($kemasan->status_cd === 'VOID')
                        <span class="prd-pill prd-pill-rose">Dibatalkan (Void)</span>
                    @else
                        <span class="prd-pill prd-pill-emerald">Selesai Diterima</span>
                    @endif
                    <span class="prd-pill prd-pill-neutral">
                        {{ \Carbon\Carbon::parse($kemasan->sirkular_tgl)->translatedFormat('d M Y') }}
                    </span>
                    <span class="prd-pill prd-pill-neutral">
                        {{ $kemasan->gudang?->gudang_nm ?? '-' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="show-actions">
            <a href="{{ route('gudang.kemasan-sirkular.pdf', $kemasan->kemasan_sirkular_id) }}" target="_blank" class="prd-btn-outline" title="Cetak Lembar Serah Terima Resmi (PDF)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Lembar Serah Terima</span>
            </a>

            @if ($kemasan->pengeluaran)
                <a href="{{ route('penjualan.pengeluaran.show', $kemasan->pengeluaran_id) }}" class="prd-btn-outline" title="Buka Detail Surat Jalan Terkait">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Lihat Surat Jalan ({{ $kemasan->pengeluaran->pengeluaran_no }})</span>
                </a>
            @endif

            @if ($kemasan->status_cd !== 'VOID')
                <button type="button" class="prd-btn-outline prd-btn-danger-outline" onclick="openModalVoid()" title="Batalkan Dokumen dan Tarik Kembali Stok">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Batalkan (Void)</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 3. 4 KARTU KPI RINGKAS MONOKROM --}}
    @php
        $kpiLayak = (float) ($kemasan->total_mulus_qty ?? 0) + (float) ($kemasan->total_bmg_qty ?? 0);
        $kpiRusak = (float) ($kemasan->total_rusak_qty ?? 0) + (float) ($kemasan->total_afkir_siklus_qty ?? 0);
    @endphp
    <div class="sirkular-metrics-grid no-print">
        <div class="sirkular-metric-card">
            <div class="sirkular-metric-top">
                <div class="sirkular-metric-header-left">
                    <span class="sirkular-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="sirkular-metric-label">Total Kirim (DO)</span>
                </div>
                <span class="sirkular-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-metric-value">{{ number_format($kemasan->total_kirim_qty, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Box</span></div>
            <div class="sirkular-metric-footer">Muatan tercatat pada pengiriman awal</div>
        </div>
        <div class="sirkular-metric-card">
            <div class="sirkular-metric-top">
                <div class="sirkular-metric-header-left">
                    <span class="sirkular-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="sirkular-metric-label">Total Fisik Diterima</span>
                </div>
                <span class="sirkular-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-metric-value">{{ number_format($kemasan->total_kembali_qty, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Box</span></div>
            <div class="sirkular-metric-footer">Selisih DO: <strong style="color: {{ $kemasan->total_selisih_qty > 0 ? '#dc2626' : '#0f172a' }};">{{ number_format($kemasan->total_selisih_qty, 0, ',', '.') }} Box</strong></div>
        </div>
        <div class="sirkular-metric-card">
            <div class="sirkular-metric-top">
                <div class="sirkular-metric-header-left">
                    <span class="sirkular-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="sirkular-metric-label">Sortir Layak (Bekas)</span>
                </div>
                <span class="sirkular-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-metric-value">{{ number_format($kpiLayak, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Box</span></div>
            <div class="sirkular-metric-footer">Masuk stok karton layak pakai ulang</div>
        </div>
        <div class="sirkular-metric-card">
            <div class="sirkular-metric-top">
                <div class="sirkular-metric-header-left">
                    <span class="sirkular-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </span>
                    <span class="sirkular-metric-label">Sortir Rusak (Afkir)</span>
                </div>
                <span class="sirkular-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sirkular-metric-value">{{ number_format($kpiRusak, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Box</span></div>
            <div class="sirkular-metric-footer">Dicatat pada batch reject / rusak</div>
        </div>
    </div>

    {{-- DUA KOLOM KARTU INFORMASI DOKUMEN & LOGISTIK --}}
    <div class="sirkular-grid-2-col">

        {{-- KARTU 1: PENGIRIM & DOKUMEN REFERENSI --}}
        <div class="sirkular-card">
            <div class="sirkular-card-header">
                <div class="sirkular-card-header-left">
                    <span class="sirkular-card-icon" style="background: #f1f5f9; color: #475569;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </span>
                    <div>
                        <h3 class="sirkular-card-title">Tujuan Pengiriman &amp; Dokumen Referensi</h3>
                        <div class="sirkular-card-subtitle">Identitas pelanggan dan bukti serah terima</div>
                    </div>
                </div>
            </div>

            <div class="sirkular-card-body">
                <table class="sirkular-kv-table">
                    <tr>
                        <td class="sirkular-kv-label">Customer / Pengirim:</td>
                        <td class="sirkular-kv-value">
                            {{ $kemasan->customer?->customer_nm ?? '-' }}
                            @if ($kemasan->customer?->customer_cd)
                                <span style="display: inline-block; margin-left: 0.35rem; font-size: 0.7rem; font-weight: 700; font-family: monospace; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 1px 6px; border-radius: 4px;">
                                    {{ $kemasan->customer->customer_cd }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="sirkular-kv-label">Ref. Surat Jalan DO Mirasa:</td>
                        <td class="sirkular-kv-value">
                            @php
                                $linkedDos = $kemasan->pengeluarans && $kemasan->pengeluarans->isNotEmpty()
                                    ? $kemasan->pengeluarans
                                    : ($kemasan->pengeluaran ? collect([$kemasan->pengeluaran]) : collect());
                            @endphp
                            @if ($linkedDos->isNotEmpty())
                                @foreach ($linkedDos as $ldo)
                                    <a href="{{ route('penjualan.pengeluaran.show', $ldo->pengeluaran_id) }}" style="display: inline-block; margin-right: 0.45rem; color: #0f172a; font-family: monospace; font-weight: 700; text-decoration: underline;">
                                        {{ $ldo->pengeluaran_no }}
                                    </a>
                                @endforeach
                                <span style="font-weight: 500; font-size: 0.75rem; color: #64748b;">
                                    (Total DO: {{ number_format($kemasan->total_kirim_qty, 0, ',', '.') }} Box)
                                </span>
                            @else
                                <span style="color: #94a3b8; font-weight: normal; font-style: italic;">Akumulatif / Tanpa Referensi DO</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="sirkular-kv-label">Bukti Tanda Terima Fisik:</td>
                        <td class="sirkular-kv-value" style="font-family: ui-monospace, monospace;">
                            {{ $kemasan->surat_jalan_customer_no ?: '(Tidak ada dokumen fisik)' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="sirkular-kv-label">Gudang Penyimpanan:</td>
                        <td class="sirkular-kv-value" style="color: #0f172a;">
                            {{ $kemasan->gudang?->gudang_nm ?? '-' }}
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- KARTU 2: LOGISTIK ARMADA & STATUS POSTING --}}
        <div class="sirkular-card">
            <div class="sirkular-card-header">
                <div class="sirkular-card-header-left">
                    <span class="sirkular-card-icon" style="background: #f1f5f9; color: #475569;">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    </span>
                    <div>
                        <h3 class="sirkular-card-title">Data Logistik Armada &amp; Administrasi</h3>
                        <div class="sirkular-card-subtitle">Supir, armada truk, dan status kartu stok</div>
                    </div>
                </div>
            </div>

            <div class="sirkular-card-body">
                <table class="sirkular-kv-table">
                    <tr>
                        <td class="sirkular-kv-label">Tanggal Masuk Fisik:</td>
                        <td class="sirkular-kv-value">
                            {{ \Carbon\Carbon::parse($kemasan->sirkular_tgl)->translatedFormat('l, d F Y') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="sirkular-kv-label">Nama Supir / Driver:</td>
                        <td class="sirkular-kv-value">
                            {{ $kemasan->supir_nm ?: 'Belum Dicatat' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="sirkular-kv-label">No. Polisi Armada:</td>
                        <td class="sirkular-kv-value" style="font-family: ui-monospace, monospace; color: #0f172a;">
                            {{ $kemasan->nopol_kendaraan ?: '-' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="sirkular-kv-label">Ekspedisi / Armada:</td>
                        <td class="sirkular-kv-value" style="color: #334155;">
                            {{ $kemasan->ekspedisi_nm ?: 'Armada Internal PT Mirasa' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="sirkular-kv-label">Status Posting Stok:</td>
                        <td class="sirkular-kv-value">
                            @if ($kemasan->status_cd === 'VOID')
                                <span class="prd-pill prd-pill-rose">Rollback (Batal)</span>
                            @else
                                <span class="prd-pill prd-pill-emerald">Tercatat di Kartu Stok</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>

    </div>

    {{-- KARTU 3: RINCIAN TABEL SORTIR KEMASAN & BATCH --}}
    <div class="sirkular-card">
        <div class="sirkular-card-header">
            <div class="sirkular-card-header-left">
                <span class="sirkular-card-icon" style="background: #f1f5f9; color: #475569;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </span>
                <div>
                    <h3 class="sirkular-card-title">Rincian Fisik Balikan &amp; Alokasi Batch Stok</h3>
                    <div class="sirkular-card-subtitle">Pemisahan karton layak pakai ulang (bekas), reject fisik, dan pelacakan batch</div>
                </div>
            </div>
        </div>

        <div class="sirkular-table-wrap">
            <table class="sirkular-table">
                <thead>
                    <tr>
                        <th class="cell-center" style="width: 45px;">No.</th>
                        <th>Nama Kemasan / Dus</th>
                        <th class="cell-num" style="width: 110px;">Qty Kirim</th>
                        <th class="cell-num" style="width: 140px;">Sortir Layak (Pcs)</th>
                        <th class="cell-num" style="width: 140px;">Sortir Rusak (Pcs)</th>
                        <th class="cell-num" style="width: 120px;">Total Diterima</th>
                        <th class="cell-num" style="width: 100px;">Selisih DO</th>
                        <th style="min-width: 200px;">Keterangan Fisik</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kemasan->details as $index => $dtl)
                        @php
                            $puteranTotal = (float) $dtl->mulus_qty + (float) $dtl->bmg_qty;
                            $rejectTotal = (float) $dtl->rusak_qty + (float) $dtl->afkir_siklus_qty;
                        @endphp
                        <tr>
                            <td class="cell-center" style="color: #94a3b8; font-weight: 600;">
                                {{ $index + 1 }}
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a;">
                                    {{ $dtl->barangMulus?->barang_nm ?? ($dtl->barangAsal?->barang_nm ?? 'KARTON POLOS IFM') }}
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 3px; margin-top: 4px; align-items: flex-start;">
                                    @if ($dtl->batch_no_mulus)
                                        <span class="batch-chip-mulus">
                                            Layak: {{ $dtl->batch_no_mulus }}
                                        </span>
                                    @endif
                                    @if ($dtl->batch_no_rusak)
                                        <span class="batch-chip-reject">
                                            Reject: {{ $dtl->batch_no_rusak }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="cell-num" style="color: #0f172a;">
                                {{ number_format($dtl->kirim_qty, 0, ',', '.') }}
                            </td>
                            <td class="cell-num" style="color: #059669;">
                                {{ number_format($puteranTotal, 0, ',', '.') }}
                            </td>
                            <td class="cell-num" style="color: {{ $rejectTotal > 0 ? '#dc2626' : '#64748b' }};">
                                {{ number_format($rejectTotal, 0, ',', '.') }}
                            </td>
                            <td class="cell-num" style="color: #0f172a; background: #f8fafc;">
                                {{ number_format($dtl->kembali_qty, 0, ',', '.') }}
                            </td>
                            <td class="cell-num" style="color: {{ $dtl->selisih_qty > 0 ? '#dc2626' : '#64748b' }};">
                                {{ number_format($dtl->selisih_qty, 0, ',', '.') }}
                            </td>
                            <td style="color: #475569; font-size: 0.8125rem;">
                                {{ $dtl->catatan_txt ?: 'Kondisi fisik bersih dan layak pakai ulang.' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="cell-center" style="padding: 2.5rem; color: #64748b;">
                                Tidak ada rincian kemasan tercatat pada dokumen ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- TABLE FOOTER SUMMARY BAR (STANDAR MIRASA ERP) --}}
        <div class="sirkular-table-footer-bar">
            <div class="sirkular-footer-left">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Dokumen ini resmi menambah saldo fisik di kartu stok Gudang Penyimpanan.</span>
            </div>

            <div class="sirkular-footer-right">
                <div class="sirkular-summary-item">
                    <div class="sirkular-summary-label">Total Kirim (DO):</div>
                    <div class="sirkular-summary-value" style="color: #0f172a;">{{ number_format($kemasan->total_kirim_qty, 0, ',', '.') }} Box</div>
                </div>

                <div class="sirkular-summary-item">
                    <div class="sirkular-summary-label">Total Diterima:</div>
                    <div class="sirkular-summary-value" style="color: #0f172a;">{{ number_format($kemasan->total_kembali_qty, 0, ',', '.') }} Box</div>
                </div>

                <div class="sirkular-summary-item">
                    <div class="sirkular-summary-label">Selisih:</div>
                    <div class="sirkular-summary-value" style="color: {{ $kemasan->total_selisih_qty > 0 ? '#dc2626' : '#475569' }};">
                        {{ number_format($kemasan->total_selisih_qty, 0, ',', '.') }} Box
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CATATAN OPERASIONAL LAPANGAN (JIKA ADA) --}}
    @if ($kemasan->catatan_txt)
        <div class="sirkular-card">
            <div class="sirkular-card-body">
                <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 0.25rem;">
                    Catatan Pemeriksaan Lapangan:
                </div>
                <div style="font-size: 0.85rem; color: #1e293b; line-height: 1.45;">
                    {{ $kemasan->catatan_txt }}
                </div>
            </div>
        </div>
    @endif

</div>

{{-- MODAL VOID / PEMBATALAN DOKUMEN PENERIMAAN --}}
@if ($kemasan->status_cd !== 'VOID')
<div id="modalVoid" class="sirkular-modal-backdrop">
    <div class="sirkular-modal-content">
        <div class="sirkular-modal-header">
            <div class="sirkular-modal-icon">!</div>
            <div>
                <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #991b1b;">Batalkan Dokumen Penerimaan (Void)</h4>
                <div style="font-size: 0.75rem; color: #b91c1c; margin-top: 2px;">Tindakan ini akan membatalkan dan menarik mutasi stok gudang.</div>
            </div>
        </div>

        <form action="{{ route('gudang.kemasan-sirkular.void', $kemasan->kemasan_sirkular_id) }}" method="POST">
            @csrf
            <div class="sirkular-modal-body">
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 0.75rem 1rem; margin-bottom: 1rem; font-size: 0.8125rem; color: #92400e; line-height: 1.45;">
                    Dokumen <strong style="font-family: monospace;">{{ $kemasan->sirkular_no }}</strong> akan ditandai sebagai <strong>VOID</strong>. Seluruh saldo stok kemasan bekas maupun reject yang telah bertambah akan di-<em>rollback</em> otomatis.
                </div>

                <label for="alasan_batal" style="display: block; font-weight: 700; font-size: 0.8125rem; color: #334155; margin-bottom: 0.35rem;">
                    Alasan Pembatalan Dokumen <span style="color: #ef4444;">*</span>
                </label>
                <textarea name="alasan_batal" id="alasan_batal" rows="3" class="form-control" required placeholder="Tuliskan alasan pembatalan dokumen ini secara jelas..." style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 0.6rem; font-size: 0.85rem; font-family: inherit; box-sizing: border-box;"></textarea>
            </div>

            <div class="sirkular-modal-footer">
                <button type="button" onclick="closeModalVoid()" class="btn-enterprise-sec">Batal &bull; Tutup</button>
                <button type="submit" class="btn btn-danger" style="background: #dc2626; color: #ffffff; border: none; font-size: 0.825rem; padding: 0.5rem 1.25rem; font-weight: 700; border-radius: 6px; cursor: pointer;">Ya, Batalkan Dokumen</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
    <script src="{{ asset('js/gudang/kemasan_sirkular/sirkular-show.js') }}?v={{ time() }}"></script>
@endpush

@endsection
