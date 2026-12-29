@extends('layouts.app')

@section('title', 'Detail Faktur Pembelian ' . $hutang->hutang_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/hutang/hutang-show.css') }}?v={{ file_exists(public_path('css/keuangan/hutang/hutang-show.css')) ? filemtime(public_path('css/keuangan/hutang/hutang-show.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/akuntansi/jurnal/modal-detail-jurnal.css') }}?v={{ file_exists(public_path('css/akuntansi/jurnal/modal-detail-jurnal.css')) ? filemtime(public_path('css/akuntansi/jurnal/modal-detail-jurnal.css')) : time() }}">
@endpush

@section('content')
@php
    $isDraft = ($hutang->status_cd ?? 'POSTED') === 'DRAFT';
    $isPosted = $hutang->status_cd === 'POSTED';
    $isCancelled = $hutang->status_pembayaran === 'DIBATALKAN';
    $isGas = $hutang->tipe_hutang === 'GAS_UTILITAS';
    $isOverdue = $hutang->isOverdue();

    $overdueDays = $isOverdue && $hutang->tgl_jatuh_tempo
        ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($hutang->tgl_jatuh_tempo)->startOfDay())
        : 0;

    $totalTagihan = (float) $hutang->total_tagihan;
    $totalDibayar = (float) $hutang->total_dibayar;
    $sisaHutang = (float) $hutang->sisa_hutang;
    $uangMuka = (float) ($hutang->uang_muka_nominal ?? 0);

    $pctPaid = $totalTagihan > 0
        ? min(100, round((($totalDibayar + $uangMuka) / $totalTagihan) * 100, 1))
        : ($hutang->status_pembayaran === 'LUNAS' ? 100 : 0);

    $dppNetto = max(0, (float) $hutang->total_bruto - (float) $hutang->total_diskon - (float) $hutang->total_potongan_item - (float) $hutang->total_potongan_retur);
    $ppnPct = ($dppNetto > 0 && (float) $hutang->total_ppn > 0)
        ? round(((float) $hutang->total_ppn / $dppNetto) * 100, 1)
        : 0;

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };

    $itemDetails = $hutang->details->filter(fn ($d) => strtoupper((string) $d->satuan) !== 'REKAP')->values();
    $rekapDetail = $hutang->details->first(fn ($d) => strtoupper((string) $d->satuan) === 'REKAP');
@endphp

<div class="ht-show-wrapper">

    {{-- 1. BREADCRUMB --}}
    <nav class="ht-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('keuangan.hutang.index') }}">Keuangan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('keuangan.hutang.index') }}">Faktur Pembelian</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $hutang->hutang_no }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="ht-header-bar no-print">
        <div class="ht-header-info">
            <div class="ht-header-title">
                <a href="{{ route('keuangan.hutang.index') }}"
                   class="ht-back-link"
                   aria-label="Kembali ke daftar faktur pembelian"
                   title="Kembali ke Daftar Faktur Pembelian">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $hutang->hutang_no }}</h1>

                <div class="ht-header-pills">
                    {{-- Status Dokumen --}}
                    @if ($isDraft)
                        <span class="ht-badge ht-badge-draft">DRAFT</span>
                    @else
                        <span class="ht-badge ht-badge-posted">POSTED</span>
                    @endif

                    {{-- Status Pembayaran --}}
                    @if ($isCancelled)
                        <span class="ht-badge ht-badge-neutral">Dibatalkan</span>
                    @elseif ($hutang->status_pembayaran === 'LUNAS')
                        <span class="ht-badge ht-badge-paid">Lunas</span>
                    @elseif ($isOverdue)
                        <span class="ht-badge ht-badge-overdue">Overdue</span>
                    @elseif ($hutang->status_pembayaran === 'SEBAGIAN')
                        <span class="ht-badge ht-badge-partial">Parsial</span>
                    @else
                        <span class="ht-badge ht-badge-unpaid">Belum Dibayar</span>
                    @endif

                    {{-- Tipe Faktur --}}
                    <span class="ht-badge ht-badge-sky">
                        {{ $isGas ? 'Tagihan Gas (CNG)' : 'Faktur Pembelian GRN' }}
                    </span>

                    {{-- Pabrik & Periode (jika Gas) --}}
                    @if ($isGas && ($hutang->lokasi_pabrik || $hutang->periode_bulan))
                        <span class="ht-badge ht-badge-neutral">
                            {{ $hutang->lokasi_pabrik ?: 'Pabrik' }}{{ $hutang->periode_bulan ? ' - ' . $hutang->periode_bulan : '' }}
                        </span>
                    @endif

                    {{-- Revisi (hanya jika version_no > 1) --}}
                    @if (($hutang->version_no ?? 1) > 1)
                        <span class="ht-badge ht-badge-neutral">Rev {{ $hutang->version_no }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="ht-header-actions">
            @if ($isDraft && Auth::user()->canCreateHutang())
                <a href="{{ route('keuangan.hutang.edit', $hutang->hutang_id) }}" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Draft</span>
                </a>
            @endif

            @if (!empty($hutang->lampiran_path))
                <a href="{{ asset('storage/' . $hutang->lampiran_path) }}" target="_blank" rel="noopener" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                    <span>Lihat Lampiran</span>
                </a>
            @endif

            @if ($hutang->status_pembayaran !== 'LUNAS' && !$isCancelled && Auth::user()->canCreateHutang())
                <button type="button" onclick="openEditTempoModal()" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Sesuaikan Tempo / Faktur</span>
                </button>
            @endif

            <button type="button" onclick="window.print()" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak</span>
            </button>

            @if ($isDraft && $totalDibayar <= 0 && Auth::user()->canDeleteHutang())
                <button type="button"
                        onclick="openDeleteHutangModal('{{ $hutang->hutang_id }}', '{{ $hutang->hutang_no }}', 'Rp {{ number_format(round($totalTagihan), 0, ',', '.') }}')"
                        class="btn-pill-danger">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Hapus Draft</span>
                </button>
            @endif
        </div>
    </div>

    {{-- DRAFT WARNING BANNER --}}
    @if ($isDraft)
        <div class="ht-alert-banner no-print" role="status">
            <div class="ht-alert-inner">
                <div class="ht-alert-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h4 class="ht-alert-title">Faktur Pembelian Masih Berstatus DRAFT</h4>
                    <p class="ht-alert-desc">
                        Jurnal hutang belum diterbitkan dan pembayaran (BKK) belum dapat dilakukan sebelum faktur diverifikasi oleh tim Akuntansi.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- 3. 4 KPI METRIC CARDS --}}
    <div class="ht-metrics-grid">
        {{-- KPI 1: Total Tagihan Resmi --}}
        <div class="ht-metric-card">
            <div class="ht-metric-top">
                <div class="ht-metric-header-left">
                    <span class="ht-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="ht-metric-label">Total Tagihan Resmi</span>
                </div>
            </div>
            <div class="ht-metric-value">Rp {{ number_format(round($totalTagihan), 0, ',', '.') }}</div>
            <div class="ht-metric-footer tabular-nums">
                Bruto Rp {{ number_format(round($hutang->total_bruto), 0, ',', '.') }} &middot; DPP Rp {{ number_format(round($dppNetto), 0, ',', '.') }} &middot; {{ $itemDetails->count() }} baris
            </div>
        </div>

        {{-- KPI 2: Total Terbayar --}}
        <div class="ht-metric-card">
            <div class="ht-metric-top">
                <div class="ht-metric-header-left">
                    <span class="ht-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="ht-metric-label">Total Terbayar</span>
                </div>
                <span class="ht-badge tabular-nums {{ $pctPaid >= 100 ? 'ht-badge-paid' : ($pctPaid > 0 ? 'ht-badge-partial' : 'ht-badge-neutral') }}">{{ $pctPaid }}%</span>
            </div>
            <div class="ht-metric-value {{ $pctPaid >= 100 ? 'ht-metric-value-emerald' : '' }}">Rp {{ number_format(round($totalDibayar), 0, ',', '.') }}</div>
            <div class="ht-metric-footer">
                <div class="ht-progress-bar">
                    <div class="ht-progress-fill {{ $pctPaid >= 100 ? 'ht-progress-fill-emerald' : ($pctPaid > 0 ? 'ht-progress-fill-dark' : 'ht-progress-fill-muted') }}" style="width: {{ min(100, $pctPaid) }}%;"></div>
                </div>
                <span class="tabular-nums">
                    {{ $hutang->bayarDetails->count() }} transaksi BKK{{ $uangMuka > 0 ? ' · DP Rp ' . number_format(round($uangMuka), 0, ',', '.') : '' }}
                </span>
            </div>
        </div>

        {{-- KPI 3: Sisa Kewajiban Hutang --}}
        <div class="ht-metric-card">
            <div class="ht-metric-top">
                <div class="ht-metric-header-left">
                    <span class="ht-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </span>
                    <span class="ht-metric-label">Sisa Kewajiban Hutang</span>
                </div>
            </div>
            <div class="ht-metric-value {{ $sisaHutang > 0 ? 'ht-metric-value-rose' : 'ht-metric-value-emerald' }}">
                Rp {{ number_format(round($sisaHutang), 0, ',', '.') }}
            </div>
            <div class="ht-metric-footer">
                @if ($isCancelled)
                    Dokumen faktur dibatalkan
                @elseif ($sisaHutang <= 0)
                    <span class="ht-metric-value-emerald">Kewajiban lunas seluruhnya</span>
                @elseif ($isDraft)
                    Menunggu verifikasi jurnal akuntansi
                @else
                    <span class="ht-metric-footer-danger">Menunggu pelunasan BKK</span>
                @endif
            </div>
        </div>

        {{-- KPI 4: Jatuh Tempo & Umur --}}
        <div class="ht-metric-card">
            <div class="ht-metric-top">
                <div class="ht-metric-header-left">
                    <span class="ht-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="ht-metric-label">Jatuh Tempo &amp; Umur</span>
                </div>
                @if ($isOverdue)
                    <span class="ht-badge ht-badge-overdue tabular-nums">Overdue {{ $overdueDays }} hari</span>
                @endif
            </div>
            <div class="ht-metric-value ht-metric-value-sm">
                {{ $hutang->tgl_jatuh_tempo ? \Carbon\Carbon::parse($hutang->tgl_jatuh_tempo)->format('d/m/Y') : '-' }}
            </div>
            <div class="ht-metric-footer tabular-nums">
                Tgl tagihan:
                <span class="ht-metric-footer-strong">
                    {{ $hutang->tgl_tagihan ? \Carbon\Carbon::parse($hutang->tgl_tagihan)->format('d/m/Y') : '-' }}
                </span>
            </div>
        </div>
    </div>

    {{-- 4. WORKSPACE GRID 2 KOLOM --}}
    <div class="ht-workspace-grid">

        {{-- KOLOM KIRI --}}
        <div class="ht-main-column">

            {{-- CARD 1: RINCIAN ITEM & BREAKDOWN FINANSIAL TERINTEGRASI --}}
            <div class="ht-card">
                <div class="ht-card-header">
                    <h3 class="ht-card-title">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <span>Rincian Item Tagihan</span>
                        <span class="ht-card-subtitle">({{ $itemDetails->count() }} baris)</span>
                    </h3>
                </div>

                <div class="ht-table-responsive">
                    <table class="ht-table">
                        <thead>
                            <tr>
                                <th class="col-no">#</th>
                                <th>Barang / Deskripsi</th>
                                <th class="col-right">Qty</th>
                                <th class="col-center">Satuan</th>
                                <th class="col-right">Harga Satuan</th>
                                <th class="col-right">Diskon / Pot.</th>
                                <th class="col-right">PPN</th>
                                <th class="col-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($itemDetails as $idx => $dtl)
                                @php
                                    $itemName = $dtl->barang?->barang_nm ?: ($dtl->deskripsi ?: 'Item Tagihan');
                                    $showDeskripsiSub = $dtl->barang && $dtl->deskripsi && $dtl->deskripsi !== $dtl->barang->barang_nm;
                                    $isGasOrRekap = $isGas || str_contains(strtoupper((string) $dtl->deskripsi), 'REKAP');
                                @endphp
                                <tr>
                                    <td class="col-no">{{ $idx + 1 }}</td>
                                    <td>
                                        <span class="ht-item-name">{{ $itemName }}</span>
                                        @if ($showDeskripsiSub)
                                            <div class="ht-cell-sub">{{ $dtl->deskripsi }}</div>
                                        @endif
                                        @if ($dtl->terima)
                                            <div class="ht-item-ref">
                                                GRN: <a href="{{ route('gudang.terima.show', $dtl->terima_id) }}" target="_blank">{{ $dtl->terima->terima_no }}</a>
                                                &middot; SJ: {{ $dtl->terima->suratjalan_no ?: '-' }}
                                            </div>
                                        @endif
                                        @if (!empty($dtl->catatan) && ($isGasOrRekap || $dtl->catatan))
                                            <div class="ht-catatan-box">{{ $dtl->catatan }}</div>
                                        @endif
                                    </td>
                                    <td class="col-right">
                                        <span class="ht-qty-val">{{ $formatQty($dtl->qty) }}</span>
                                    </td>
                                    <td class="col-center">{{ $dtl->satuan ?: ($dtl->barang?->satuanDasar?->satuan_cd ?? '-') }}</td>
                                    <td class="col-right text-mono">
                                        Rp {{ number_format(round($dtl->harga_satuan), 0, ',', '.') }}
                                    </td>
                                    <td class="col-right text-mono">
                                        @if ((float) $dtl->diskon_nominal > 0 || (float) $dtl->potongan_nominal > 0)
                                            @if ((float) $dtl->diskon_nominal > 0)
                                                <div>- Rp {{ number_format(round($dtl->diskon_nominal), 0, ',', '.') }}</div>
                                                @if ((float) $dtl->diskon_persen > 0)
                                                    <div class="ht-cell-sub">Diskon {{ floatval($dtl->diskon_persen) }}%</div>
                                                @endif
                                            @endif
                                            @if ((float) $dtl->potongan_nominal > 0)
                                                <div class="ht-cell-sub">Pot. Mutu - Rp {{ number_format(round($dtl->potongan_nominal), 0, ',', '.') }}</div>
                                            @endif
                                        @else
                                            <span class="ht-cell-sub">-</span>
                                        @endif
                                    </td>
                                    <td class="col-right text-mono">
                                        @if ((float) $dtl->ppn_nominal > 0)
                                            <div>Rp {{ number_format(round($dtl->ppn_nominal), 0, ',', '.') }}</div>
                                            @if ($dtl->ppn_tipe === 'PPN_INCLUDE')
                                                <div class="ht-cell-sub">Include</div>
                                            @elseif ($dtl->ppn_tipe === 'PPN_11')
                                                <div class="ht-cell-sub">Exclude 11%</div>
                                            @endif
                                        @else
                                            <span class="ht-cell-sub">Non PPN</span>
                                        @endif
                                    </td>
                                    <td class="col-right ht-subtotal-val">
                                        Rp {{ number_format(round($dtl->total_netto), 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($rekapDetail)
                    @php
                        $rekapCatatan = trim((string) ($rekapDetail->catatan ?? ''));
                        $rekapParts = array_values(array_filter(
                            array_map('trim', explode('|', $rekapCatatan)),
                            static fn ($p) => $p !== ''
                        ));
                        $isStructuredRekap = count($rekapParts) >= 3
                            && str_contains(strtolower($rekapParts[0]), 'akrual')
                            && str_contains(strtolower($rekapParts[1]), 'invoice')
                            && str_contains(strtolower($rekapParts[2]), 'varians');

                        $akrualVal = '';
                        $akrualSub = '';
                        $invoiceVal = '';
                        $invoiceSub = '';
                        $variansVal = '';
                        $isZeroVarians = true;

                        if ($isStructuredRekap) {
                            $akrualRaw = trim((string) preg_replace('/^Akrual\s+Produksi\s*:\s*/i', '', $rekapParts[0]));
                            if (preg_match('/\(([^)]+)\)/', $akrualRaw, $mmbtuMatch)) {
                                $akrualSub = trim($mmbtuMatch[1]);
                                $akrualVal = trim((string) preg_replace('/\s*\([^)]+\)/', '', $akrualRaw));
                            } else {
                                $akrualVal = $akrualRaw;
                            }

                            $invoiceVal = trim((string) preg_replace('/^Invoice\s+DPP\s+Neto\s*:\s*/i', '', $rekapParts[1]));
                            $firstGasItem = $itemDetails->first();
                            if ($firstGasItem && (float) $firstGasItem->qty > 0) {
                                $invoiceSub = $formatQty($firstGasItem->qty) . ' ' . ($firstGasItem->satuan ?: 'MMBTU');
                            } else {
                                $invoiceSub = 'Tagihan vendor';
                            }

                            $variansVal = trim((string) preg_replace('/^Varians\s*:\s*/i', '', $rekapParts[2]));
                            $cleanVarians = str_replace(',', '.', (string) preg_replace('/[^0-9,\-]/', '', $variansVal));
                            $isZeroVarians = abs((float) $cleanVarians) < 0.0001;
                        }

                        $cleanRekapTitle = trim((string) preg_replace('/^\s*\[REKONSILIASI\]\s*/i', '', (string) ($rekapDetail->deskripsi ?? '')));
                    @endphp

                    <div class="ht-rekap-box">
                        <div class="ht-rekap-header">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Rekonsiliasi Akrual Pabrik vs Tagihan Vendor{{ !empty($hutang->periode_bulan) ? ' (' . $hutang->periode_bulan . ')' : '' }}</span>
                        </div>

                        @if ($isStructuredRekap)
                            <div class="ht-rekap-grid">
                                <div class="ht-rekap-metric">
                                    <div class="ht-rekap-metric-label">Akrual Produksi (Pabrik)</div>
                                    <div class="ht-rekap-metric-val">{{ $akrualVal }}</div>
                                    @if ($akrualSub !== '')
                                        <div class="ht-rekap-metric-sub">{{ $akrualSub }}</div>
                                    @endif
                                </div>

                                <div class="ht-rekap-metric">
                                    <div class="ht-rekap-metric-label">Invoice DPP Neto (Vendor)</div>
                                    <div class="ht-rekap-metric-val">{{ $invoiceVal }}</div>
                                    @if ($invoiceSub !== '')
                                        <div class="ht-rekap-metric-sub">{{ $invoiceSub }}</div>
                                    @endif
                                </div>

                                <div class="ht-rekap-metric {{ $isZeroVarians ? 'is-match' : 'is-diff' }}">
                                    <div class="ht-rekap-metric-head">
                                        <span class="ht-rekap-metric-label">Selisih / Varians Biaya</span>
                                        <span class="ht-rekap-status-badge {{ $isZeroVarians ? 'is-match' : 'is-diff' }}">
                                            {{ $isZeroVarians ? 'Sesuai Estimasi' : 'Ada Selisih' }}
                                        </span>
                                    </div>
                                    <div class="ht-rekap-metric-val">{{ $variansVal }}</div>
                                    <div class="ht-rekap-metric-sub">
                                        {{ $isZeroVarians ? 'Tidak ada selisih akrual dan tagihan' : 'Selisih tagihan terhadap akrual pabrik' }}
                                    </div>
                                </div>
                            </div>
                        @else
                            @if ($cleanRekapTitle !== '')
                                <div class="ht-rekap-title">{{ $cleanRekapTitle }}</div>
                            @endif
                            @if ($rekapCatatan !== '')
                                <div class="ht-rekap-note">{{ $rekapCatatan }}</div>
                            @endif
                        @endif
                    </div>
                @endif

                {{-- BREAKDOWN FINANSIAL TERINTEGRASI --}}
                <div class="ht-items-footer-bar">
                    <div class="ht-items-footer-meta">
                        <div class="ht-footer-meta-title">Ringkasan Dokumen</div>
                        <div class="ht-footer-meta-list">
                            <span>{{ $itemDetails->count() }} baris item tagihan</span>
                            <span>Tipe: {{ $isGas ? 'Tagihan Gas (CNG)' : 'Faktur Pembelian GRN' }}</span>
                            <span>Seluruh nominal dalam Rupiah (IDR)</span>
                        </div>
                    </div>

                    <div class="ht-financial-breakdown">
                        <div class="ht-breakdown-row">
                            <span>Total Bruto</span>
                            <strong>Rp {{ number_format(round($hutang->total_bruto), 0, ',', '.') }}</strong>
                        </div>

                        @if ((float) $hutang->total_diskon > 0)
                            <div class="ht-breakdown-row ht-breakdown-row-deduct">
                                <span>Diskon Global (-)</span>
                                <strong>- Rp {{ number_format(round($hutang->total_diskon), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        @if ((float) $hutang->total_potongan_item > 0)
                            <div class="ht-breakdown-row ht-breakdown-row-deduct">
                                <span>Potongan Mutu Item (-)</span>
                                <strong>- Rp {{ number_format(round($hutang->total_potongan_item), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        @if ((float) $hutang->total_potongan_retur > 0)
                            <div class="ht-breakdown-row ht-breakdown-row-deduct">
                                <span>Potongan Retur (-)</span>
                                <strong>- Rp {{ number_format(round($hutang->total_potongan_retur), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        <div class="ht-breakdown-divider"></div>

                        <div class="ht-breakdown-row">
                            <span>DPP (Netto)</span>
                            <strong>Rp {{ number_format(round($dppNetto), 0, ',', '.') }}</strong>
                        </div>

                        @if ((float) $hutang->total_ppn > 0)
                            <div class="ht-breakdown-row">
                                <span>PPN (+){{ $ppnPct > 0 ? ' (' . $ppnPct . '%)' : '' }}</span>
                                <strong>+ Rp {{ number_format(round($hutang->total_ppn), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        @if ((float) ($hutang->total_pph ?? 0) > 0)
                            <div class="ht-breakdown-row ht-breakdown-row-deduct">
                                <span>PPh (-){{ $hutang->pph_jenis ? ' (' . str_replace('_', ' ', $hutang->pph_jenis) . (($hutang->pph_persen ?? 0) > 0 ? ' ' . (float) $hutang->pph_persen . '%' : '') . ')' : '' }}</span>
                                <strong>- Rp {{ number_format(round($hutang->total_pph), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        @if ((float) $hutang->biaya_ongkir > 0)
                            <div class="ht-breakdown-row">
                                <span>
                                    Ongkos Angkut (+)
                                    @if ((float) $hutang->tonase_kg > 0 && (float) $hutang->ongkir_tarif_per_kg > 0)
                                        ({{ $formatQty($hutang->tonase_kg) }} KG &times; Rp {{ number_format(round($hutang->ongkir_tarif_per_kg), 0, ',', '.') }})
                                    @endif
                                </span>
                                <strong>+ Rp {{ number_format(round($hutang->biaya_ongkir), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        <div class="ht-breakdown-grand-total">
                            <span>Total Tagihan Resmi</span>
                            <strong>Rp {{ number_format(round($totalTagihan), 0, ',', '.') }}</strong>
                        </div>

                        @if ($uangMuka > 0)
                            <div class="ht-breakdown-row ht-breakdown-row-paid">
                                <span>Uang Muka / DP (-)</span>
                                <strong>- Rp {{ number_format(round($uangMuka), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        @if ($totalDibayar > 0)
                            <div class="ht-breakdown-row ht-breakdown-row-paid">
                                <span>Total Terbayar (-)</span>
                                <strong>- Rp {{ number_format(round($totalDibayar), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        <div class="ht-breakdown-sisa {{ $sisaHutang > 0 ? 'ht-breakdown-sisa--due' : 'ht-breakdown-sisa--clear' }}">
                            <span>Sisa Hutang</span>
                            <strong>Rp {{ number_format(round($sisaHutang), 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD 2: SEGMENTED TABS (RIWAYAT PEMBAYARAN BKK & JURNAL DOUBLE-ENTRY) --}}
            <div class="ht-card">
                <div class="ht-tabs-header">
                    <div class="ht-segmented-tabs" role="tablist" aria-label="Riwayat Pembayaran dan Jurnal">
                        <button type="button"
                                class="ht-tab-btn active"
                                role="tab"
                                aria-selected="true"
                                data-tab-target="bkk">
                            <span>Riwayat Pembayaran BKK</span>
                            <span class="ht-tab-count">{{ $hutang->bayarDetails->count() }}</span>
                        </button>
                        <button type="button"
                                class="ht-tab-btn"
                                role="tab"
                                aria-selected="false"
                                data-tab-target="jurnal">
                            <span>Jurnal Double-Entry</span>
                            <span class="ht-tab-count">{{ $jurnal ? 'POSTED' : 'Belum Terbit' }}</span>
                        </button>
                        <button type="button"
                                class="ht-tab-btn"
                                role="tab"
                                aria-selected="false"
                                data-tab-target="audit">
                            <span>Riwayat Audit</span>
                            <span class="ht-tab-count">{{ $auditLogs->count() }}</span>
                        </button>
                    </div>
                </div>

                {{-- TAB PANEL 1: RIWAYAT PEMBAYARAN BKK --}}
                <div class="ht-tab-panel active" data-tab-panel="bkk" role="tabpanel">
                    @if ($hutang->bayarDetails->isNotEmpty())
                        <div class="ht-table-responsive">
                            <table class="ht-table">
                                <thead>
                                    <tr>
                                        <th>No. BKK &amp; Tgl</th>
                                        <th>Sumber Dana</th>
                                        <th>Metode &amp; Referensi</th>
                                        <th class="col-right">Nominal Bayar</th>
                                        <th class="col-right">Sisa Setelahnya</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($hutang->bayarDetails as $bdtl)
                                        @php $bkk = $bdtl->header; @endphp
                                        <tr>
                                            <td>
                                                @if ($bkk)
                                                    <a href="{{ route('keuangan.bayar.show', $bkk->bayar_id) }}" class="ht-link-code">
                                                        {{ $bkk->bayar_no }}
                                                    </a>
                                                    <div class="ht-cell-sub">
                                                        {{ $bkk->tgl_bayar ? \Carbon\Carbon::parse($bkk->tgl_bayar)->format('d/m/Y') : '-' }}
                                                    </div>
                                                @else
                                                    <span>-</span>
                                                @endif
                                            </td>
                                            <td>{{ $bkk?->kasBank?->nama_akun ?: '-' }}</td>
                                            <td>
                                                <div>{{ $bkk?->metode_bayar ?: '-' }}</div>
                                                @if (!empty($bkk?->no_referensi_bank))
                                                    <div class="ht-cell-sub">Ref: {{ $bkk->no_referensi_bank }}</div>
                                                @endif
                                            </td>
                                            <td class="col-right text-mono ht-metric-value-emerald">
                                                <strong>Rp {{ number_format(round($bdtl->nominal_bayar), 0, ',', '.') }}</strong>
                                            </td>
                                            <td class="col-right text-mono">
                                                Rp {{ number_format(round($bdtl->sisa_hutang_sesudah), 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="ht-empty-compact">
                            <div class="ht-empty-icon">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            </div>
                            <div>
                                <span class="ht-empty-title">Belum ada riwayat pembayaran BKK</span>
                                <p class="ht-empty-desc">Transaksi pelunasan atau cicilan faktur melalui Bukti Kas Keluar akan tercatat di sini.</p>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- TAB PANEL 2: JURNAL DOUBLE-ENTRY --}}
                <div class="ht-tab-panel" data-tab-panel="jurnal" role="tabpanel">
                    @if ($jurnal)
                        <div class="ht-jurnal-bar">
                            <div>
                                No. Jurnal: <strong class="text-mono">{{ $jurnal->jurnal_no }}</strong>
                                &middot; Tgl: {{ $jurnal->tgl_jurnal ? \Carbon\Carbon::parse($jurnal->tgl_jurnal)->format('d/m/Y') : '-' }}
                            </div>
                            <div class="ht-jurnal-bar-actions">
                                <span class="ht-badge ht-badge-posted">BALANCED</span>
                                <button type="button" onclick="openModalDetailJurnal({{ $jurnal->jurnal_id }})" class="btn-table-sm no-print">
                                    Pop-up Audit Jurnal
                                </button>
                            </div>
                        </div>

                        <div class="ht-table-responsive">
                            <table class="ht-table">
                                <thead>
                                    <tr>
                                        <th>Kode &amp; Nama Akun (COA)</th>
                                        <th>Keterangan Baris</th>
                                        <th class="col-right">Debet (Rp)</th>
                                        <th class="col-right">Kredit (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($jurnal->details as $jdtl)
                                        <tr>
                                            <td>
                                                <span class="coa-code-pill">{{ $jdtl->coa?->kode_akun ?? '-' }}</span>
                                                <strong class="ht-side-value-strong">{{ $jdtl->coa?->nama_akun ?? '-' }}</strong>
                                            </td>
                                            <td>{{ $jdtl->keterangan ?: '-' }}</td>
                                            <td class="col-right text-mono">
                                                {{ (float) $jdtl->debet > 0 ? 'Rp ' . number_format(round($jdtl->debet), 0, ',', '.') : '-' }}
                                            </td>
                                            <td class="col-right text-mono">
                                                {{ (float) $jdtl->kredit > 0 ? 'Rp ' . number_format(round($jdtl->kredit), 0, ',', '.') : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="col-right">Total Keseimbangan Jurnal:</td>
                                        <td class="col-right text-mono">Rp {{ number_format(round($jurnal->total_debet), 0, ',', '.') }}</td>
                                        <td class="col-right text-mono">Rp {{ number_format(round($jurnal->total_kredit), 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @else
                        <div class="ht-empty-compact">
                            <div class="ht-empty-icon">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <span class="ht-empty-title">Jurnal akuntansi belum terbit</span>
                                <p class="ht-empty-desc">Jurnal double-entry akan terbentuk otomatis setelah faktur diverifikasi oleh tim Akuntansi.</p>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- TAB PANEL 3: RIWAYAT AUDIT --}}
                <div class="ht-tab-panel" data-tab-panel="audit" role="tabpanel">
                    @if ($auditLogs->isNotEmpty())
                        <div class="ht-audit-list">
                            @foreach ($auditLogs as $log)
                                @php
                                    $aksiLabel = match ($log->aksi) {
                                        'CREATED'      => 'Dibuat',
                                        'EDITED'       => 'Diedit',
                                        'ADJUST_TEMPO' => 'Penyesuaian',
                                        'VERIFIED'     => 'Diverifikasi',
                                        'VOIDED'       => 'Dibatalkan',
                                        default        => $log->aksi ?: 'Aktivitas',
                                    };
                                    $aksiClass = match ($log->aksi) {
                                        'CREATED'      => 'ht-audit-badge-created',
                                        'EDITED'       => 'ht-audit-badge-edited',
                                        'ADJUST_TEMPO' => 'ht-audit-badge-adjust',
                                        'VERIFIED'     => 'ht-audit-badge-verified',
                                        'VOIDED'       => 'ht-audit-badge-voided',
                                        default        => 'ht-audit-badge-neutral',
                                    };
                                    $changes = is_array($log->changes_json) ? $log->changes_json : [];
                                @endphp
                                <div class="ht-audit-item">
                                    <div class="ht-audit-header">
                                        <div class="ht-audit-meta">
                                            <span class="ht-audit-badge {{ $aksiClass }}">{{ $aksiLabel }}</span>
                                            <span class="ht-audit-user">{{ $log->user_name ?: 'SYSTEM' }}</span>
                                        </div>
                                        <span class="ht-audit-time">
                                            {{ $log->created_at ? $log->created_at->format('d M Y H:i') : '-' }}
                                        </span>
                                    </div>
                                    @if (!empty($log->catatan))
                                        <div class="ht-audit-note">{{ $log->catatan }}</div>
                                    @endif
                                    @if (!empty($changes))
                                        <div class="ht-audit-changes">
                                            @foreach ($changes as $diff)
                                                <div class="ht-audit-change-row">
                                                    <span class="ht-audit-field">{{ $diff['label'] ?? ($diff['field'] ?? '-') }}:</span>
                                                    <span class="ht-audit-old">{{ $diff['old'] ?? '-' }}</span>
                                                    <span class="ht-audit-arrow">&rarr;</span>
                                                    <span class="ht-audit-new">{{ $diff['new'] ?? '-' }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="ht-empty-compact">
                            <div class="ht-empty-icon">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <span class="ht-empty-title">Belum ada riwayat audit</span>
                                <p class="ht-empty-desc">Setiap pembuatan, perubahan draft, penyesuaian tempo, verifikasi, dan pembatalan faktur akan tercatat di sini.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        {{-- KOLOM KANAN: 1 STICKY SIDEBAR CARD BER-DIVIDER RAPI --}}
        <aside class="ht-side-column">
            <div class="ht-side-card">

                {{-- SEKSI 1: SUPPLIER & REFERENSI DOKUMEN --}}
                <div class="ht-side-section">
                    <div class="ht-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <h4 class="ht-side-section-title">Supplier &amp; Referensi Dokumen</h4>
                    </div>
                    <span class="ht-side-primary-name">{{ $hutang->supplier?->supplier_nm ?: 'Operasional Pabrik' }}</span>
                    @if ($hutang->supplier?->supplier_cd)
                        <span class="ht-side-code">{{ $hutang->supplier->supplier_cd }}</span>
                    @endif

                    <div class="ht-side-dl">
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">No. Faktur Supplier</span>
                            <span class="ht-side-value ht-side-value-strong text-mono">{{ $hutang->no_faktur_supplier ?: '-' }}</span>
                        </div>
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">No. SJ Supplier</span>
                            <span class="ht-side-value text-mono">{{ $hutang->no_surat_jalan_supplier ?: '-' }}</span>
                        </div>
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">No. Faktur Pajak</span>
                            <span class="ht-side-value text-mono">{{ $hutang->no_faktur_pajak ?: '-' }}</span>
                        </div>
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">No. PO</span>
                            <span class="ht-side-value">
                                @if (!empty($hutang->po_no) && !empty($poId))
                                    <a href="{{ route('gudang.po.show', $poId) }}" class="ht-side-link">{{ $hutang->po_no }}</a>
                                @else
                                    <span class="text-mono">{{ $hutang->po_no ?: '-' }}</span>
                                @endif
                            </span>
                        </div>
                        @if ($hutang->gudang)
                            <div class="ht-side-dl-row">
                                <span class="ht-side-label">Gudang</span>
                                <span class="ht-side-value">{{ $hutang->gudang->gudang_nm }}</span>
                            </div>
                        @endif
                        @if ($isGas)
                            <div class="ht-side-dl-row">
                                <span class="ht-side-label">Pabrik &amp; Periode</span>
                                <span class="ht-side-value ht-side-value-strong">
                                    {{ $hutang->lokasi_pabrik ?: '-' }}{{ $hutang->periode_bulan ? ' / ' . $hutang->periode_bulan : '' }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- SEKSI 2: LAMPIRAN & CATATAN --}}
                <div class="ht-side-section">
                    <div class="ht-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        <h4 class="ht-side-section-title">Lampiran &amp; Catatan</h4>
                    </div>

                    @if (!empty($hutang->lampiran_path))
                        <div style="margin-bottom: 0.75rem;">
                            <a href="{{ asset('storage/' . $hutang->lampiran_path) }}" target="_blank" rel="noopener" class="btn-pill-outline btn-full-width">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                <span>Buka File Lampiran</span>
                            </a>
                        </div>
                    @endif

                    <span class="ht-side-label">Catatan Dokumen</span>
                    @if (!empty($hutang->catatan))
                        <p class="ht-side-note">{{ $hutang->catatan }}</p>
                    @else
                        <span class="ht-side-note-muted">Tidak ada catatan tambahan.</span>
                    @endif
                </div>

                {{-- SEKSI 3: METADATA & AUDIT TRAIL (4 BARIS PADAT) --}}
                <div class="ht-side-section">
                    <div class="ht-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h4 class="ht-side-section-title">Metadata &amp; Audit Trail</h4>
                    </div>

                    <div class="ht-side-dl">
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">Dibuat oleh</span>
                            <span class="ht-side-value tabular-nums">
                                <span class="ht-side-value-strong">{{ $hutang->creator_name }}</span>
                                <div class="ht-cell-sub">{{ $hutang->created_dt ? \Carbon\Carbon::parse($hutang->created_dt)->format('d/m/Y H:i') : ($hutang->created_at ? \Carbon\Carbon::parse($hutang->created_at)->format('d/m/Y H:i') : '-') }}</div>
                            </span>
                        </div>
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">Diubah terakhir</span>
                            <span class="ht-side-value tabular-nums">
                                <span>{{ $hutang->updater_name }}</span>
                                <div class="ht-cell-sub">{{ $hutang->updated_dt ? \Carbon\Carbon::parse($hutang->updated_dt)->format('d/m/Y H:i') : ($hutang->updated_at ? \Carbon\Carbon::parse($hutang->updated_at)->format('d/m/Y H:i') : '-') }}</div>
                            </span>
                        </div>
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">Diverifikasi Akuntansi</span>
                            <span class="ht-side-value tabular-nums">
                                @if ($isPosted)
                                    <span class="ht-side-value-strong">{{ $hutang->verifier_name }}</span>
                                    <div class="ht-cell-sub">{{ $hutang->verified_at ? \Carbon\Carbon::parse($hutang->verified_at)->format('d/m/Y H:i') : '-' }}</div>
                                @else
                                    <span>Belum Diverifikasi</span>
                                @endif
                            </span>
                        </div>
                        <div class="ht-side-dl-row">
                            <span class="ht-side-label">Versi Dokumen</span>
                            <span class="ht-side-value tabular-nums">v{{ $hutang->version_no ?? 1 }}</span>
                        </div>
                    </div>
                </div>

                {{-- SEKSI 4: AKSI CEPAT --}}
                <div class="ht-side-section no-print">
                    <div class="ht-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <h4 class="ht-side-section-title">Aksi Cepat</h4>
                    </div>

                    @if ($isDraft)
                        <div class="ht-side-info-box">
                            Pembayaran BKK terkunci selama faktur berstatus DRAFT. Menunggu verifikasi Akuntansi untuk menerbitkan jurnal.
                        </div>
                    @elseif ($hutang->status_pembayaran === 'LUNAS')
                        <div class="ht-side-info-box">
                            Tagihan faktur ini telah lunas seluruhnya.
                        </div>
                    @elseif ($isPosted && $sisaHutang > 0)
                        <div class="ht-side-info-box">
                            Pelunasan faktur dilakukan oleh bagian Kasir melalui modul Pembayaran Hutang (BKK).
                        </div>
                    @else
                        <div class="ht-side-info-box">
                            Tidak ada aksi pembayaran yang tersedia.
                        </div>
                    @endif
                </div>

            </div>
        </aside>

    </div>

</div>

@include('keuangan.hutang.partials.modal-delete-hutang')
@include('keuangan.hutang.partials.modal-edit-tempo')
@include('akuntansi.jurnal.partials.modal-detail-jurnal')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            baseUrl: @json(url(''))
        };
    </script>
    <script src="{{ asset('js/keuangan/hutang/hutang-show.js') }}?v={{ file_exists(public_path('js/keuangan/hutang/hutang-show.js')) ? filemtime(public_path('js/keuangan/hutang/hutang-show.js')) : time() }}"></script>
    <script src="{{ asset('js/keuangan/hutang/hutang-index.js') }}?v={{ file_exists(public_path('js/keuangan/hutang/hutang-index.js')) ? filemtime(public_path('js/keuangan/hutang/hutang-index.js')) : time() }}"></script>
@endpush
