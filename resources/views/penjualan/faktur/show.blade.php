@extends('layouts.app')

@section('title', 'Detail Faktur ' . $faktur->faktur_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-show.css') }}?v={{ file_exists(public_path('css/gudang/po/po-show.css')) ? filemtime(public_path('css/gudang/po/po-show.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/faktur/faktur-index.css') }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/faktur/faktur-form.css') }}">
@endpush

@section('content')
@php
    $cust = $faktur->customer;
    $klas = strtoupper((string) ($cust?->klasifikasi ?? 'MANUAL'));
    $klasLabel = match ($klas) {
        'IFM'                   => 'IFM',
        'MIDI_ALFA', 'IDM_ALFA' => 'Midi / Alfa',
        'IDM'                   => 'IDM',
        'TOKO_MITRA'            => 'Toko / Mitra',
        'SALES'                 => 'Sales',
        'UMUM'                  => 'Umum',
        default                 => ucfirst(strtolower(str_replace('_', ' ', $klas))),
    };

    // Gabungkan baris produk dengan barang_id, satuan, dan harga_satuan sama (lintas batch) agar faktur komersial rapi
    $groupedDetails = $faktur->details
        ->groupBy(function ($dtl) {
            return implode('|', [
                (int) $dtl->barang_id,
                strtolower(trim((string) ($dtl->satuan ?: 'Karton'))),
                number_format((float) $dtl->harga_satuan, 2, '.', ''),
            ]);
        })
        ->map(function ($rows) {
            $first = $rows->first();
            return (object) [
                'barang_id'      => $first->barang_id,
                'barang_nm'      => $first->barang_nm ?: ($first->barang?->barang_nm ?: "Barang #{$first->barang_id}"),
                'barang_cd'      => $first->barang?->barang_cd ?: "BRG-{$first->barang_id}",
                'satuan'         => $first->satuan ?: 'Karton',
                'harga_satuan'   => (float) $first->harga_satuan,
                'qty'            => (float) $rows->sum('qty'),
                'diskon_nominal' => (float) $rows->sum('diskon_nominal'),
                'subtotal_netto' => (float) $rows->sum('subtotal_netto'),
                'ppn_nominal'    => (float) $rows->sum('ppn_nominal'),
                'total_nominal'  => (float) $rows->sum('total_nominal'),
                'batch_count'    => $rows->count(),
            ];
        })
        ->values();

    $totalItem = $groupedDetails->count();
    $totalQty = (float) $groupedDetails->sum('qty');
    $totalTagihan = (float) $faktur->total_tagihan;
    $totalDibayar = (float) $faktur->total_dibayar;
    $sisaPiutang = (float) $faktur->sisa_piutang;
    $pctPaid = $totalTagihan > 0 ? min(100, round(($totalDibayar / $totalTagihan) * 100)) : 0;

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };

    $statusBadgeClass = match ($faktur->status_pembayaran) {
        'LUNAS'        => 'po-badge-completed',
        'SEBAGIAN'     => 'po-badge-partial',
        'TAK_TERTAGIH' => 'po-badge-rejected',
        'BATAL'        => 'po-badge-rejected',
        default        => 'po-badge-pending',
    };
    $statusBadgeLabel = match ($faktur->status_pembayaran) {
        'LUNAS'        => 'Lunas',
        'SEBAGIAN'     => 'Sebagian',
        'TAK_TERTAGIH' => 'Piutang Tak Tertagih',
        'BATAL'        => 'Dibatalkan (Void)',
        default        => 'Belum Lunas',
    };
@endphp

<div class="po-show-wrapper">

    {{-- 1. BREADCRUMB STANDAR ERP --}}
    <nav class="po-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.faktur.index') }}">Komersial &amp; Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.faktur.index') }}">Faktur Penjualan &amp; Piutang Usaha</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $faktur->faktur_no }}</span>
    </nav>

    {{-- 2. HEADER BAR (STANDAR MONOKROM OBSIDIAN SLATE — TANPA TOMBOL HITAM) --}}
    <div class="po-header-bar no-print">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('penjualan.faktur.index') }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar faktur penjualan"
                   title="Kembali ke Faktur Penjualan &amp; Piutang Usaha">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1 style="font-family: monospace;">{{ $faktur->faktur_no }}</h1>

                <div class="po-header-pills">
                    <span class="po-badge {{ $statusBadgeClass }}">{{ $statusBadgeLabel }}</span>
                    <span class="po-badge po-badge-draft">{{ $faktur->ppn_tipe === 'PPN_11' ? 'Ber-PPN (11%)' : 'Non-PPN' }}</span>
                </div>
            </div>
        </div>

        <div class="po-header-actions">
            <a href="{{ route('penjualan.faktur.export-pdf', $faktur->faktur_id) }}" data-pdf-preview data-pdf-title="Faktur Penjualan — {{ preg_replace('/-\d+$/', '', $faktur->faktur_no) }}" target="_blank" class="btn-pill-outline">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Faktur (PDF)</span>
            </a>

            @if ($sisaPiutang > 0 && !in_array($faktur->status_pembayaran, ['BATAL', 'TAK_TERTAGIH']))
                <button type="button" class="btn-pill-outline"
                        onclick="openFakturPaymentModal('{{ $faktur->faktur_id }}', '{{ $faktur->faktur_no }}', '{{ addslashes($cust?->customer_nm ?? 'Pelanggan Umum') }}', {{ $totalTagihan }}, {{ $sisaPiutang }})"
                        title="Catat bukti kas masuk (BKM) untuk pelunasan faktur ini">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Catat Pembayaran (BKM)</span>
                </button>

                <button type="button" class="btn-pill-outline"
                        style="color: #be123c; border-color: #fecdd3; background: #fff1f2;"
                        onclick="openMacetModal('{{ $faktur->faktur_id }}', '{{ $faktur->faktur_no }}', '{{ addslashes($cust?->customer_nm ?? 'Pelanggan Umum') }}', {{ $sisaPiutang }})"
                        title="Tandai faktur ini sebagai piutang tak tertagih untuk rekam jejak kredit">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Tandai Tak Tertagih</span>
                </button>
            @endif

            @if ($faktur->status_pembayaran === 'TAK_TERTAGIH')
                <form id="formRestoreMacetFaktur" method="POST" action="{{ route('penjualan.faktur.restore-macet', $faktur->faktur_id) }}" style="margin: 0; display: inline-flex;">
                    @csrf
                    <button type="button" class="btn-pill-outline" onclick="confirmRestoreMacetFaktur()">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Pulihkan ke Tagihan Aktif</span>
                    </button>
                </form>
            @endif

            @if ($faktur->status_pembayaran !== 'BATAL' && $totalDibayar <= 0)
                <button type="button" class="btn-pill-outline"
                        style="color: #b91c1c; border-color: #fecaca; background: #fef2f2;"
                        onclick="openVoidModal('{{ $faktur->faktur_id }}', '{{ $faktur->faktur_no }}')">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Batalkan (Void)</span>
                </button>
            @endif
        </div>
    </div>

    <div class="no-print">
        @if ($faktur->status_pembayaran === 'TAK_TERTAGIH')
            <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; padding: 0.9rem 1.15rem; margin-bottom: 1.25rem; color: #881337;">
                <div style="font-weight: 700; display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Faktur Ini Dinyatakan Sebagai Piutang Tak Tertagih</span>
                </div>
                <div style="font-size: 0.8rem; margin-top: 0.35rem; color: #9f1239; line-height: 1.5;">
                    <div><strong>Tanggal Penetapan:</strong> {{ $faktur->tgl_macet ? \Carbon\Carbon::parse($faktur->tgl_macet)->format('d/m/Y') : '-' }} &bull; <strong>Ditetapkan Oleh:</strong> {{ $faktur->macet_by ?? 'System' }}</div>
                    <div><strong>Alasan Audit:</strong> {{ $faktur->alasan_macet ?: '-' }}</div>
                </div>
            </div>
        @endif

        @if ($faktur->status_pembayaran === 'BATAL')
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 0.9rem 1.15rem; margin-bottom: 1.25rem; color: #991b1b;">
                <div style="font-weight: 700; display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Dokumen Faktur Ini Telah Dibatalkan (VOID)</span>
                </div>
                <div style="font-size: 0.8rem; margin-top: 0.3rem; color: #b91c1c;">
                    Catatan: {!! nl2br(e($faktur->catatan_txt)) !!}
                </div>
            </div>
        @endif

        {{-- 3. 4 KARTU KPI STANDAR --}}
        <div class="po-metrics-grid">
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="po-metric-label">Total Tagihan Faktur</span>
                    </div>
                </div>
                <div class="po-metric-value">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</div>
                <div class="po-metric-footer tabular-nums">{{ $totalItem }} baris item &middot; {{ $formatQty($totalQty) }} karton</div>
            </div>

            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="po-metric-label">Telah Dibayar (BKM)</span>
                    </div>
                    <span class="po-badge {{ $pctPaid >= 100 ? 'po-badge-completed' : 'po-badge-draft' }}">{{ $pctPaid }}%</span>
                </div>
                <div class="po-metric-value {{ $totalDibayar > 0 ? 'po-metric-value-emerald' : '' }}">Rp {{ number_format($totalDibayar, 0, ',', '.') }}</div>
                <div class="po-metric-footer">Akumulasi pelunasan masuk</div>
            </div>

            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="po-metric-label">Sisa Piutang</span>
                    </div>
                    <span class="po-badge {{ $statusBadgeClass }}">{{ $statusBadgeLabel }}</span>
                </div>
                <div class="po-metric-value">Rp {{ number_format($sisaPiutang, 0, ',', '.') }}</div>
                <div class="po-metric-footer">{{ $sisaPiutang > 0 ? 'Menunggu pelunasan customer' : 'Tagihan telah lunas' }}</div>
            </div>

            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <span class="po-metric-label">Jatuh Tempo</span>
                    </div>
                </div>
                <div class="po-metric-value po-metric-value-sm">{{ $faktur->tgl_jatuh_tempo ? \Carbon\Carbon::parse($faktur->tgl_jatuh_tempo)->format('d/m/Y') : '-' }}</div>
                <div class="po-metric-footer tabular-nums">
                    Terbit: <span class="po-metric-footer-strong">{{ \Carbon\Carbon::parse($faktur->faktur_tgl)->format('d/m/Y') }}</span> &middot; TOP: {{ $faktur->top_txt ?: '-' }}
                </div>
            </div>
        </div>

        {{-- 4. WORKSPACE 2 KOLOM (KIRI UTAMA + KANAN SIDEBAR STICKY) --}}
        <div class="po-workspace-grid">

            {{-- LEFT MAIN COLUMN --}}
            <div class="po-main-column">

                {{-- CARD 1: RINCIAN PRODUK & NILAI TAGIHAN KOMERSIAL --}}
                <div class="po-card">
                    <div class="po-card-header">
                        <h3 class="po-card-title">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <span>Rincian Produk &amp; Nilai Tagihan Komersial</span>
                            <span class="po-card-subtitle">({{ $totalItem }} item)</span>
                        </h3>
                    </div>

                    <div class="po-table-responsive">
                        <table class="po-table">
                            <thead>
                                <tr>
                                    <th class="col-no">#</th>
                                    <th>Produk</th>
                                    <th class="col-right">Qty Tagih</th>
                                    <th class="col-right">Harga Satuan</th>
                                    <th class="col-right">Diskon</th>
                                    <th class="col-right">Subtotal Netto</th>
                                    <th class="col-right">PPN</th>
                                    <th class="col-right">Total Item</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($groupedDetails as $idx => $dtl)
                                    @php
                                        $qty = (float) $dtl->qty;
                                        $diskonNom = (float) ($dtl->diskon_nominal ?? 0);
                                        $ppnNom = (float) ($dtl->ppn_nominal ?? 0);
                                        $kodeBrg = $dtl->barang_cd;
                                    @endphp
                                    <tr>
                                        <td class="col-no">{{ $idx + 1 }}</td>
                                        <td>
                                            <span class="po-item-name">{{ $dtl->barang_nm }}</span>
                                            <span class="po-item-code">{{ $kodeBrg }}</span>
                                        </td>
                                        <td class="col-right text-mono">
                                            <span class="po-qty-val">{{ $formatQty($qty) }}</span>
                                            <span class="po-qty-unit">{{ $dtl->satuan ?: 'Karton' }}</span>
                                        </td>
                                        <td class="col-right text-mono">
                                            Rp {{ number_format((float) $dtl->harga_satuan, 0, ',', '.') }}
                                        </td>
                                        <td class="col-right text-mono">
                                            @if ($diskonNom > 0)
                                                <span style="color: #dc2626; font-weight: 600;">- Rp {{ number_format($diskonNom, 0, ',', '.') }}</span>
                                            @else
                                                <span class="po-qty-sisa-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="col-right text-mono" style="font-weight: 600; color: #0f172a;">
                                            Rp {{ number_format((float) $dtl->subtotal_netto, 0, ',', '.') }}
                                        </td>
                                        <td class="col-right text-mono" style="color: #64748b;">
                                            @if ($ppnNom > 0)
                                                Rp {{ number_format($ppnNom, 0, ',', '.') }}
                                            @else
                                                <span class="po-qty-sisa-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="col-right po-subtotal-val">
                                            Rp {{ number_format((float) $dtl->total_nominal, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- RINGKASAN FINANSIAL --}}
                    <div class="po-items-footer-bar">
                        <div class="po-items-footer-meta">
                            <div class="po-footer-meta-title">Ringkasan Tagihan</div>
                            <div class="po-footer-meta-list">
                                <span>{{ $totalItem }} baris item &middot; Total {{ $formatQty($totalQty) }} karton</span>
                                <span>Ketentuan Pajak: <strong>{{ $faktur->ppn_tipe === 'PPN_11' ? 'Ber-PPN (11%)' : 'Non-PPN' }}</strong></span>
                                <span>Seluruh nominal dalam Rupiah (IDR)</span>
                            </div>
                        </div>

                        <div class="po-financial-breakdown">
                            <div class="po-breakdown-row">
                                <span>Subtotal Bruto</span>
                                <strong>Rp {{ number_format((float) $faktur->subtotal_bruto, 0, ',', '.') }}</strong>
                            </div>

                            @if ((float) ($faktur->total_diskon ?? 0) > 0)
                                <div class="po-breakdown-row po-breakdown-row-deduct">
                                    <span>Total Diskon</span>
                                    <strong>- Rp {{ number_format((float) $faktur->total_diskon, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            @if ((float) ($faktur->total_potongan ?? 0) > 0)
                                <div class="po-breakdown-row po-breakdown-row-deduct">
                                    <span>Potongan Tambahan</span>
                                    <strong>- Rp {{ number_format((float) $faktur->total_potongan, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            <div class="po-breakdown-divider"></div>

                            <div class="po-breakdown-row">
                                <span>Dasar Pengenaan Pajak (DPP)</span>
                                <strong>Rp {{ number_format((float) $faktur->dpp_nominal, 0, ',', '.') }}</strong>
                            </div>

                            <div class="po-breakdown-row">
                                <span>PPN ({{ $faktur->ppn_persen }}%)</span>
                                <strong>+ Rp {{ number_format((float) $faktur->ppn_nominal, 0, ',', '.') }}</strong>
                            </div>

                            <div class="po-breakdown-grand-total">
                                <span>Total Tagihan</span>
                                <strong>Rp {{ number_format($totalTagihan, 0, ',', '.') }}</strong>
                            </div>

                            <div class="po-breakdown-row" style="margin-top: 0.45rem;">
                                <span>Telah Dibayar</span>
                                <strong style="color: #059669;">Rp {{ number_format($totalDibayar, 0, ',', '.') }}</strong>
                            </div>

                            <div class="po-breakdown-row" style="font-weight: 800;">
                                <span>Sisa Piutang</span>
                                <strong style="color: {{ $sisaPiutang > 0 ? '#b45309' : '#059669' }};">Rp {{ number_format($sisaPiutang, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($faktur->catatan_txt)
                    <div class="po-card">
                        <div class="po-card-header">
                            <h3 class="po-card-title">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                                <span>Catatan Faktur</span>
                            </h3>
                        </div>
                        <div style="padding: 1rem 1.25rem; font-size: 0.825rem; color: #334155; line-height: 1.55;">
                            {!! nl2br(e($faktur->catatan_txt)) !!}
                        </div>
                    </div>
                @endif

            </div>

            {{-- RIGHT STICKY SIDEBAR --}}
            <aside class="po-side-column">
                <div class="po-side-card">

                    {{-- SEKSI 1: MITRA CUSTOMER --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                            <h4 class="po-side-section-title">Mitra Customer</h4>
                        </div>
                        <span class="po-side-primary-name">{{ $cust?->customer_nm ?: 'Pelanggan Umum' }}</span>
                        <span class="po-side-code">{{ $cust?->customer_cd ?: '-' }} &middot; {{ $klasLabel }}</span>

                        <div class="po-side-dl">
                            @if ($cust?->alamat_txt || $cust?->wilayah)
                                <div class="po-side-dl-row">
                                    <span class="po-side-label">Alamat</span>
                                    <span class="po-side-value" style="text-align: right;">{{ $cust?->alamat_txt ?: $cust?->wilayah }}</span>
                                </div>
                            @endif
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Term of Payment</span>
                                <span class="po-side-value po-side-value-strong">{{ $faktur->top_txt ?: '-' }}</span>
                            </div>
                            @if ($faktur->customer_po_no)
                                <div class="po-side-dl-row">
                                    <span class="po-side-label">PO Customer</span>
                                    <span class="po-side-value text-mono">{{ $faktur->customer_po_no }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- SEKSI 2: REFERENSI SURAT JALAN & PO --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                            <h4 class="po-side-section-title">Referensi Surat Jalan &amp; PO</h4>
                        </div>
                        <div class="po-side-dl">
                            <div class="po-side-dl-row">
                                <span class="po-side-label">No. Surat Jalan</span>
                                <span class="po-side-value text-mono">
                                    @if ($faktur->pengeluaran)
                                        <a href="{{ route('penjualan.pengeluaran.export-pdf', $faktur->pengeluaran->pengeluaran_id) }}" data-pdf-preview data-pdf-title="Surat Jalan — {{ $faktur->pengeluaran->pengeluaran_no }}" target="_blank" rel="noopener" title="Pratinjau PDF Surat Jalan" style="color: #0284c7; font-weight: 700; text-decoration: none;">
                                            {{ $faktur->pengeluaran->pengeluaran_no }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">No. PO Penjualan</span>
                                <span class="po-side-value text-mono">
                                    @if ($faktur->order)
                                        <a href="javascript:void(0)" onclick="openSoDetailModal({{ $faktur->order->so_id }}); return false;" title="Pratinjau Dokumen PO Penjualan" style="color: #0284c7; font-weight: 700; text-decoration: none;">
                                            {{ $faktur->order->so_no }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Tanggal Kirim</span>
                                <span class="po-side-value tabular-nums">
                                    {{ $faktur->pengeluaran ? \Carbon\Carbon::parse($faktur->pengeluaran->pengeluaran_tgl)->format('d/m/Y') : '-' }}
                                </span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Armada / Supir</span>
                                <span class="po-side-value">
                                    {{ $faktur->pengeluaran?->supir_nm ?: '-' }}{{ $faktur->pengeluaran?->nopol_kendaraan ? ' (' . $faktur->pengeluaran->nopol_kendaraan . ')' : '' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 3: METADATA DOKUMEN --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <h4 class="po-side-section-title">Metadata Dokumen</h4>
                        </div>
                        <div class="po-side-dl">
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Petugas / Pembuat</span>
                                <span class="po-side-value po-side-value-strong">{{ $faktur->created_by ?? 'System' }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Waktu Terbit</span>
                                <span class="po-side-value tabular-nums">
                                    {{ $faktur->created_at ? \Carbon\Carbon::parse($faktur->created_at)->format('d/m/Y, H:i') . ' WIB' : \Carbon\Carbon::parse($faktur->faktur_tgl)->format('d/m/Y') }}
                                </span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Versi Dokumen</span>
                                <span class="po-side-value text-mono">v{{ $faktur->version_no ?? 1 }}</span>
                            </div>
                        </div>
                    </div>

                </div>
            </aside>

        </div>
    </div>

</div>

{{-- MODAL VOID, PEMBAYARAN, PIUTANG MACET, KONFIRMASI STANDAR, & QUICK PREVIEW PO --}}
@include('penjualan.faktur.partials.modal-void')
@include('penjualan.faktur.partials.modal-record-payment')
@include('penjualan.faktur.partials.modal-mark-macet')
@include('penjualan.partials.modal-confirm-submit')
@include('penjualan.so.partials.modal-detail-so', ['hideFullDetailLink' => true])
@include('penjualan.partials.modal-preview-pdf')

@endsection

@push('scripts')
    <script src="{{ asset('js/penjualan/so/so-index.js') }}?v={{ file_exists(public_path('js/penjualan/so/so-index.js')) ? filemtime(public_path('js/penjualan/so/so-index.js')) : time() }}"></script>
    <script src="{{ asset('js/penjualan/faktur/faktur-index.js') }}?v={{ file_exists(public_path('js/penjualan/faktur/faktur-index.js')) ? filemtime(public_path('js/penjualan/faktur/faktur-index.js')) : time() }}"></script>
    <script>
        window.confirmRestoreMacetFaktur = function () {
            const form = document.getElementById('formRestoreMacetFaktur');
            if (!form) return;
            window.openErpSubmitConfirm({
                title: 'Pulihkan Faktur ke Tagihan Aktif',
                subtitle: 'Faktur akan dikembalikan dari daftar Piutang Tak Tertagih ke daftar tagihan aktif.',
                confirmLabel: 'Ya, Pulihkan Faktur',
                summaryRows: [
                    { label: 'No. Faktur', value: @json($faktur->faktur_no) },
                    { label: 'Mitra Customer', value: @json($cust?->customer_nm ?? 'Pelanggan Umum') },
                    { label: 'Sisa Piutang Aktif', value: 'Rp {{ number_format($sisaPiutang, 0, ",", ".") }}', highlight: true }
                ],
                note: 'Setelah dipulihkan, faktur ini akan kembali muncul di tab Menunggu Pelunasan dan dapat menerima pencatatan BKM.',
                onConfirm: function () {
                    form.submit();
                }
            });
        };
    </script>
@endpush
