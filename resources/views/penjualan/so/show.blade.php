@extends('layouts.app')

@section('title', 'Detail PO Penjualan ' . $order->so_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-show.css') }}?v={{ file_exists(public_path('css/gudang/po/po-show.css')) ? filemtime(public_path('css/gudang/po/po-show.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-show.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-show.css')) ? filemtime(public_path('css/penjualan/so/so-show.css')) : time() }}">
@endpush

@section('content')
<div class="po-show-wrapper so-show-container">

    @php
        $custNmUpper = strtoupper($order->customer?->customer_nm ?? '');
        $custCdUpper = strtoupper($order->customer?->customer_cd ?? '');
        $klasifikasi = $order->customer?->klasifikasi;
        $isOrderIfm = $klasifikasi === 'IFM' || str_contains($custNmUpper, 'INDOFOOD') || str_contains($custNmUpper, 'IFM') || str_contains($custNmUpper, 'FORTUNA') || str_contains($custCdUpper, 'IFM') || str_contains($custCdUpper, 'INDOFOOD');
        $isOrderIdm = $klasifikasi === 'IDM' || str_contains($custCdUpper, 'IDM') || str_contains($custCdUpper, 'DC-YOGYA') || str_contains($custNmUpper, 'INDOMARET');
        $isOrderAlfa = $klasifikasi === 'MIDI_ALFA' || $klasifikasi === 'IDM_ALFA' || str_contains($custNmUpper, 'ALFA') || str_contains($custNmUpper, 'SUMBER ALFARIA') || str_contains($custNmUpper, 'MIDI') || str_contains($custCdUpper, 'MIDI') || str_contains($custCdUpper, 'ALFA');
        $isOrderPpn = $order->ppn_nominal > 0 || $order->ppn_tipe === 'PPN_11';

        $validSjs = $order->pengeluaran ? $order->pengeluaran->where('status_cd', '!=', 'BATAL')->values() : collect();
        $activeSj = $validSjs->first();
        $validFakturs = \App\Models\Penjualan\DatFakturHdr::where('so_id', $order->so_id)->where('deleted_st', false)->where('status_pembayaran', '!=', 'BATAL')->orderBy('faktur_id')->get();
        $activeFaktur = $validFakturs->first();
        $displayFaktur = $activeFaktur ?? $validFakturs->first();
        $namaGdg = $activeSj?->gudang?->gudang_nm ?? 'PT Mirasa Food Industry';

        $totalItem = $order->details->count();
        $totalQty = (float) ($order->total_pesan_qty ?: $order->details->sum('pesan_qty'));
        $totalPesanQty = $totalQty;
        $totalKirimQty = (float) $order->total_kirim_qty;
        $pctKirim = $order->persentase_kirim;
        $statusCd = $order->status_cd;

        $klas = $order->customer?->klasifikasi;
        $klasLabel = match($klas) {
            'IFM' => 'Indofood (IFM)',
            'IDM' => 'Modern Trade (IDM)',
            'MIDI_ALFA', 'IDM_ALFA' => 'Modern Trade (Midi/Alfa)',
            'MANUAL' => 'Manual (Sales/Toko)',
            default => 'Customer'
        };

        $hasKurangStok = false;
        foreach ($order->details as $d) {
            $s = max(0, (float)$d->pesan_qty - (float)$d->kirim_qty);
            $stk = (float)($stockMap[$d->barang_id] ?? 0);
            if ($s > $stk) {
                $hasKurangStok = true;
                break;
            }
        }
    @endphp

    {{-- PRINT-ONLY HEADER --}}
    <div class="print-only" style="margin-bottom: 1.5rem; border-bottom: 2px solid #0f172a; padding-bottom: 0.75rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0;">PT. MIRASA FOOD INDUSTRY</h2>
                <p style="font-size: 0.75rem; color: #475569; margin: 0.2rem 0 0 0;">
                    Pabrik Pengolahan F&B Singkong &bull; Jl. Munggur No. 2 Ambartawang, Magelang
                </p>
            </div>
            <div style="text-align: right;">
                <strong style="font-size: 1.1rem; color: #0f172a; display: block;">PURCHASE ORDER PENJUALAN (SO)</strong>
                <span style="font-variant-numeric: tabular-nums; font-size: 0.9rem; font-weight: 700;">{{ $order->so_no }}</span>
            </div>
        </div>
    </div>

    {{-- 1. HEADER NAVIGASI & AKSI (HARMONIZED WITH PRODUKSI SHOW) --}}
    <div class="so-show-header no-print">
        <div>
            <a href="{{ route('penjualan.so.index') }}" class="so-back-nav">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Daftar PO Penjualan</span>
            </a>
            <div class="so-doc-title-row">
                <h1 class="so-doc-title">{{ $order->so_no }}</h1>

                @if ($statusCd == 'COMPLETED')
                    <span class="po-badge po-badge-completed">Selesai (100%)</span>
                @elseif ($statusCd == 'PARTIAL')
                    <span class="po-badge po-badge-partial">Sebagian Kirim ({{ $pctKirim }}%)</span>
                @elseif ($statusCd == 'PROCESSING')
                    <span class="po-badge po-badge-revision">Diproses</span>
                @elseif ($statusCd == 'PENDING_APPROVAL')
                    <span class="po-badge po-badge-pending">Menunggu Verifikasi Atasan</span>
                @elseif ($statusCd == 'REVISION')
                    <span class="po-badge po-badge-revision">Perlu Revisi</span>
                @elseif ($statusCd == 'REJECTED')
                    <span class="po-badge po-badge-rejected">Ditolak Atasan</span>
                @elseif ($statusCd == 'APPROVED')
                    <span class="po-badge po-badge-approved">Disetujui Atasan</span>
                @elseif ($statusCd == 'DRAFT')
                    <span class="po-badge po-badge-draft">Draft</span>
                @else
                    <span class="po-badge po-badge-rejected">Dibatalkan</span>
                @endif

                <span class="po-badge po-badge-tax">{{ $isOrderPpn ? 'PPN 11%' : 'Non-PPN' }}</span>
            </div>
        </div>

        <div class="po-header-actions">
            @if ($validSjs->count() > 1)
                @php
                    $fakturToPrint = $activeFaktur ?? $validFakturs->first();
                @endphp
                @if ($fakturToPrint)
                    <a href="{{ route('penjualan.faktur.export-pdf', $fakturToPrint->faktur_id) }}" target="_blank" class="btn-pill-dark" title="Cetak Faktur Penjualan">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Faktur (PDF)</span>
                    </a>
                @endif
            @elseif ($activeSj)
                <a href="{{ route('penjualan.pengeluaran.export-pdf', $activeSj->pengeluaran_id) }}" target="_blank" class="btn-pill-outline" title="Cetak Surat Jalan Resmi Dokumen PDF">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Surat Jalan</span>
                </a>

                @if ($activeFaktur)
                    <a href="{{ route('penjualan.faktur.export-pdf', $activeFaktur->faktur_id) }}" target="_blank" class="btn-pill-dark" title="Cetak Faktur Penjualan Resmi PDF">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Faktur (PDF)</span>
                    </a>
                @else
                    <a href="{{ route('penjualan.faktur.create', ['pengeluaran_id' => $activeSj->pengeluaran_id]) }}" class="btn-pill-dark" title="Terbitkan Faktur Penjualan dari Surat Jalan Ini">
                        <span>+ Terbitkan Faktur</span>
                    </a>
                @endif

                <button type="button" class="btn-pill-outline" style="color: #b91c1c; border-color: #fecaca; background: #ffffff;" onclick="openVoidDeliveryModal({{ $order->so_id }}, '{{ $order->so_no }}')" title="Batalkan pengiriman dan kembalikan stok fisik ke Gudang FG">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Batalkan Pengiriman</span>
                </button>
            @elseif(!in_array($order->status_cd, ['COMPLETED', 'CANCELLED', 'REJECTED']))
                @if($order->status_cd === 'REVISION')
                    <form method="POST" action="{{ route('penjualan.so.resubmit', $order->so_id) }}" style="margin: 0; display: inline;">
                        @csrf
                        <button type="submit" class="btn-pill-dark">
                            <span>Ajukan Ulang ke Atasan</span>
                        </button>
                    </form>
                @endif

                <a href="{{ route('penjualan.so.edit', $order->so_id) }}" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit PO</span>
                </a>

                <button type="button" class="btn-pill-outline" style="color: #b91c1c; border-color: #fecaca; background: #ffffff;" onclick="openCancelSoModal({{ $order->so_id }}, '{{ $order->so_no }}')">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Batalkan PO</span>
                </button>
            @endif
        </div>
    </div>

    {{-- BANNER STATUS VERIFIKASI ATASAN (STANDAR ENTERPRISE MONOKROM PRODUKSI SHOW) --}}
    @if(in_array($statusCd, ['PENDING_APPROVAL', 'REVISION', 'REJECTED'], true) || ($order->approved_by && $order->approved_at))
        @php
            $accentColor = match ($statusCd) {
                'PENDING_APPROVAL' => '#0f172a',
                'REVISION'         => '#b45309',
                'REJECTED'         => '#dc2626',
                default            => '#059669',
            };
        @endphp
        <div class="no-print" style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 3px solid {{ $accentColor }}; border-radius: 8px; padding: 0.75rem 1.1rem; margin-bottom: 1.25rem; font-size: 0.825rem; color: #334155; line-height: 1.5; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);">
            @if($statusCd === 'PENDING_APPROVAL')
                <strong style="color: #0f172a;">Menunggu Verifikasi Atasan</strong> &bull; PO Penjualan ini belum dapat diproses ke Pengeluaran Barang (Surat Jalan) Gudang FG sebelum disetujui di Portal Atasan.
            @elseif($statusCd === 'REVISION')
                <strong style="color: #b45309;">Perlu Revisi dari Atasan</strong> <span style="color: #64748b;">({{ $order->approved_by ?: 'Pimpinan' }}{{ $order->approved_at ? ', ' . $order->approved_at->format('d/m/Y H:i') : '' }})</span>:
                <div style="margin-top: 0.2rem; color: #334155;">{{ $order->approval_notes ?: 'Silakan periksa kembali rincian pesanan lalu klik Edit PO atau Ajukan Ulang ke Atasan.' }}</div>
            @elseif($statusCd === 'REJECTED')
                <strong style="color: #b91c1c;">Ditolak oleh Atasan</strong> <span style="color: #64748b;">({{ $order->approved_by ?: 'Pimpinan' }}{{ $order->approved_at ? ', ' . $order->approved_at->format('d/m/Y H:i') : '' }})</span>:
                <div style="margin-top: 0.2rem; color: #334155;">Alasan: {{ $order->approval_notes ?: '-' }}</div>
            @else
                <strong style="color: #047857;">Disetujui oleh {{ $order->approved_by }}</strong> <span style="color: #64748b;">({{ $order->approved_at->format('d/m/Y H:i') }})</span>
                @if($order->approval_notes)
                    &bull; <span>Catatan: {{ $order->approval_notes }}</span>
                @endif
            @endif
        </div>
    @endif

    {{-- 2. KPI METRICS CARDS (4 KARTU STANDAR PRODUKSI SHOW) --}}
    <div class="so-stat-grid no-print">
        {{-- KPI 1: Total Nilai Tagihan --}}
        <div class="so-stat-card">
            <div class="so-stat-card-top">
                <div>
                    <span class="so-stat-label">Total Nilai Tagihan</span>
                    <div class="so-stat-value">Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</div>
                </div>
                <div class="so-stat-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="so-stat-subtext">{{ $totalItem }} item produk &bull; {{ number_format($totalPesanQty, 0) }} karton</div>
        </div>

        {{-- KPI 2: Realisasi Pengiriman --}}
        <div class="so-stat-card">
            <div class="so-stat-card-top">
                <div>
                    <span class="so-stat-label">Realisasi Pengiriman</span>
                    <div class="so-stat-value" style="color: {{ $pctKirim >= 100 ? '#059669' : '#0f172a' }};">
                        {{ number_format($totalKirimQty, 0) }} / {{ number_format($totalPesanQty, 0) }}
                        <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">ctn</span>
                    </div>
                </div>
                <div class="so-stat-icon" style="{{ $pctKirim >= 100 ? 'background: #ecfdf5; color: #059669;' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="so-stat-subtext">
                <div class="po-progress-bar" style="margin-bottom: 5px;">
                    <div class="po-progress-fill" style="width: {{ min(100, $pctKirim) }}%; background: {{ $pctKirim >= 100 ? '#059669' : ($pctKirim > 0 ? '#0f172a' : '#cbd5e1') }};"></div>
                </div>
                <span>Terkirim {{ $pctKirim }}% dari Gudang FG</span>
            </div>
        </div>

        {{-- KPI 3: Status Faktur & Pelunasan --}}
        <div class="so-stat-card">
            <div class="so-stat-card-top">
                <div>
                    <span class="so-stat-label">Faktur Penjualan</span>
                    <div class="so-stat-value" style="font-size: 1.25rem;">
                        @if ($displayFaktur)
                            <a href="{{ route('penjualan.faktur.show', $displayFaktur->faktur_id) }}" style="color: #0f172a; text-decoration: none;" title="Buka Detail Faktur">
                                {{ preg_replace('/-\d+$/', '', $displayFaktur->faktur_no) }}
                            </a>
                        @else
                            Belum Terbit
                        @endif
                    </div>
                </div>
                <div class="so-stat-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div class="so-stat-subtext">
                @if ($displayFaktur)
                    Status: <strong style="color: {{ $displayFaktur->status_pembayaran === 'LUNAS' ? '#059669' : '#b45309' }};">{{ $displayFaktur->status_pembayaran === 'LUNAS' ? 'Lunas' : 'Belum Lunas' }}</strong>
                @else
                    Menunggu penerbitan faktur
                @endif
            </div>
        </div>

        {{-- KPI 4: Tanggal Pesan & Kirim --}}
        <div class="so-stat-card">
            <div class="so-stat-card-top">
                <div>
                    <span class="so-stat-label">Jadwal Pesanan</span>
                    <div class="so-stat-value" style="font-size: 1.25rem;">{{ \Carbon\Carbon::parse($order->so_tgl)->format('d/m/Y') }}</div>
                </div>
                <div class="so-stat-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <div class="so-stat-subtext">
                Kirim:
                <strong style="color: #0f172a;">
                    {{ $order->tgl_kirim_aktual ? $order->tgl_kirim_aktual->format('d/m/Y') : ($order->tgl_kirim_estimasi ? 'Est. ' . $order->tgl_kirim_estimasi->format('d/m/Y') : '-') }}
                </strong>
            </div>
        </div>
    </div>

    {{-- 3. DUA PANEL METADATA (STANDAR PRODUKSI SHOW: .spec-table RATA KIRI) --}}
    <div class="so-meta-grid-2 no-print">
        {{-- PANEL 1: PELANGGAN & REFERENSI PO --}}
        <div class="po-card" style="margin-bottom: 0;">
            <div class="po-card-header">
                <h3 class="po-card-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Pelanggan &amp; Referensi PO</span>
                </h3>
                <span class="po-pill-badge" style="padding: 2px 8px; font-size: 0.725rem;">{{ $klasLabel }}</span>
            </div>
            <div style="padding: 0.85rem 1.25rem;">
                <table class="so-spec-table">
                    <tr>
                        <td class="label-col">Nama Customer</td>
                        <td class="value-col">
                            <span style="font-weight: 700; color: #0f172a;">{{ $order->customer?->customer_nm ?: 'Pelanggan Umum' }}</span>
                            <div style="font-size: 0.75rem; font-weight: 500; color: #64748b; margin-top: 2px;">
                                {{ $order->customer?->customer_cd ?: '-' }}
                                @if($order->customer?->wilayah) &bull; {{ $order->customer->wilayah }} @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Alamat &amp; Kontak</td>
                        <td class="value-col" style="font-weight: 500; color: #334155;">
                            {{ $order->customer?->alamat_txt ?: ($order->customer?->wilayah ?: '-') }}
                            @if($order->customer?->kontak_no)
                                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">Telp: {{ $order->customer->kontak_no }}</div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">No. PO Customer</td>
                        <td class="value-col" style="font-weight: 700;">{{ $order->customer_po_no ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Syarat Bayar (TOP)</td>
                        <td class="value-col" style="font-weight: 700;">{{ $order->top_txt ?: ($order->customer?->top_txt ?: '-') }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- PANEL 2: LOGISTIK & PENGIRIMAN --}}
        <div class="po-card" style="margin-bottom: 0;">
            <div class="po-card-header">
                <h3 class="po-card-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                    <span>Pengiriman &amp; Armada</span>
                </h3>
                @if($order->isCompleted())
                    <span class="po-badge po-badge-completed">Terpotong FEFO</span>
                @elseif($hasKurangStok)
                    <span class="po-badge po-badge-rejected">Stok Kurang</span>
                @else
                    <span class="po-badge po-badge-pending">Menunggu Kirim</span>
                @endif
            </div>
            <div style="padding: 0.85rem 1.25rem;">
                <table class="so-spec-table">
                    <tr>
                        <td class="label-col">Gudang Asal</td>
                        <td class="value-col">{{ $namaGdg }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">No. Surat Jalan</td>
                        <td class="value-col">
                            @if($validSjs->count() > 1)
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    @foreach($validSjs as $sIdx => $sj)
                                        <div style="display: flex; align-items: center; gap: 6px; font-size: 0.8rem;">
                                            <span class="po-pill-badge" style="font-size: 0.68rem; padding: 1px 6px;">Trip {{ $sIdx + 1 }}</span>
                                            <a href="{{ route('penjualan.pengeluaran.show', $sj->pengeluaran_id) }}" style="color: #0284c7; font-weight: 700; text-decoration: none;">
                                                {{ $sj->pengeluaran_no }}
                                            </a>
                                            <span style="color: #64748b; font-size: 0.74rem; font-weight: 500;">({{ number_format($sj->total_qty, 0) }} ctn)</span>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif($activeSj)
                                <a href="{{ route('penjualan.pengeluaran.show', $activeSj->pengeluaran_id) }}" style="color: #0284c7; font-weight: 700; text-decoration: none;">
                                    {{ $activeSj->pengeluaran_no }}
                                </a>
                            @else
                                <span style="color: #94a3b8; font-weight: 500;">Belum Terbit</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Armada &amp; Sopir</td>
                        <td class="value-col">
                            <div style="display: inline-flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <span>{{ $order->supir_nm ?: '-' }} {{ $order->nopol_kendaraan ? "({$order->nopol_kendaraan})" : '' }}</span>
                                <button type="button" onclick="openModalArmada()" class="btn-xs-armada" title="Atur Sopir / Armada">Atur</button>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Dibuat Oleh</td>
                        <td class="value-col" style="font-weight: 500; color: #334155;">{{ $order->created_by ?: 'System' }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    {{-- 5. KARTU TABEL RINCIAN BARANG --}}
    <div class="po-card" style="margin-bottom: 1.5rem;">
        <div class="po-card-header">
            <h3 class="po-card-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <span>Rincian Barang yang Dipesan</span>
                <span class="po-card-subtitle">({{ $totalItem }} Item Produk Jadi)</span>
            </h3>
        </div>

        <div class="po-table-responsive">
            <table class="po-table">
                <thead>
                    <tr>
                        <th style="width: 44px; text-align: center;">No</th>
                        <th style="min-width: 220px; text-align: left;">Produk Jadi (FG)</th>
                        <th style="width: 155px; text-align: left;">Status Stok</th>
                        <th style="width: 110px; text-align: right;">Kuantitas</th>
                        <th style="width: 125px; text-align: right;">Harga Satuan</th>
                        <th style="width: 130px; text-align: right;">Diskon / Potongan</th>
                        <th style="width: 145px; text-align: right;">Total Harga</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->details as $index => $item)
                        @php
                            $diskonPct = (float) ($item->diskon_persen ?? 0);
                            $potNom = (float) ($item->potongan_nominal ?? 0);
                            $isPpn = ($item->ppn_tipe ?? '') === 'PPN_11';
                            $subtotalRow = (float) ($item->subtotal_tagihan ?: $item->subtotal_nominal);
                            $stokFg = (float) ($stockMap[$item->barang_id] ?? 0);
                            $sisaItem = max(0, (float)$item->pesan_qty - (float)$item->kirim_qty);
                            $isCukup = ($stokFg >= $sisaItem && $stokFg > 0);
                            $satuanTxt = $item->satuan ?: ($item->barang?->satuanDasar?->satuan_nm ?? ($item->barang?->satuanDasar?->satuan_cd ?? 'Karton'));
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b;">{{ $index + 1 }}</td>
                            <td>
                                <strong style="color: #0f172a; font-size: 0.85rem; display: block;">{{ $item->barang?->barang_nm }}</strong>
                                <span style="font-size: 0.72rem; color: #64748b; font-variant-numeric: tabular-nums;">{{ $item->barang?->barang_cd ?: '-' }}</span>
                            </td>

                            <td style="vertical-align: middle;">
                                @if($order->isCompleted())
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-draft" style="width: fit-content;">Terkirim</span>
                                        <span style="font-size: 0.72rem; color: #64748b;">100% Terpenuhi</span>
                                    </div>
                                @elseif($isCukup)
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-completed" style="width: fit-content;">Siap Kirim</span>
                                        <span style="font-size: 0.72rem; color: #166534; font-weight: 600;">
                                            Stok: {{ number_format($stokFg, 0) }} ctn
                                        </span>
                                    </div>
                                @elseif($stokFg > 0)
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-pending" style="width: fit-content;">Stok Sebagian</span>
                                        <span style="font-size: 0.72rem; color: #92400e; font-weight: 600;">
                                            Ada {{ number_format($stokFg, 0) }} &bull; <strong style="color: #dc2626;">Kurang {{ number_format($sisaItem - $stokFg, 0) }}</strong>
                                        </span>
                                    </div>
                                @else
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-rejected" style="width: fit-content;">Menunggu Produksi</span>
                                        <span style="font-size: 0.72rem; color: #64748b;">
                                            Stok: 0 ctn (Kurang {{ number_format($sisaItem, 0) }})
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <td style="text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ number_format((float) $item->pesan_qty, 0) }} <span style="font-weight: 500; color: #64748b; font-size: 0.78rem;">{{ $satuanTxt }}</span>
                            </td>
                            <td style="text-align: right; color: #334155; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                @if($diskonPct > 0 || $potNom > 0)
                                    @if($diskonPct > 0)
                                        <div style="color: #b45309; font-weight: 600;">{{ number_format($diskonPct, 1, ',', '.') }}%</div>
                                    @endif
                                    @if($potNom > 0)
                                        <div style="color: #dc2626; font-size: 0.74rem;">- Rp {{ number_format($potNom, 0, ',', '.') }}</div>
                                    @endif
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                <div style="font-weight: 700; color: #0f172a;">Rp {{ number_format($subtotalRow, 0, ',', '.') }}</div>
                                <div style="font-size: 0.7rem; color: #64748b;">{{ $isPpn ? 'Termasuk PPN 11%' : 'Non-PPN' }}</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #f8fafc;">
                        <td colspan="3" style="text-align: right; color: #475569; font-weight: 600;">Total Kuantitas:</td>
                        <td style="text-align: right; color: #0f172a; font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            {{ number_format((float) $totalQty, 0, ',', '.') }} <span style="font-weight: 600; color: #64748b; font-size: 0.76rem;">Unit</span>
                        </td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- BAGIAN BAWAH: CATATAN & KOTAK RINGKASAN FINANSIAL --}}
        @php
            $updatedByDisplay = $order->updated_by;
            if (is_numeric($updatedByDisplay)) {
                $updatedByDisplay = \App\Models\User::where('id', (int) $updatedByDisplay)->value('name') ?: $updatedByDisplay;
            }
            $updatedTimestamp = $order->updated_dt ?: $order->updated_at;
        @endphp
        <div class="so-footer-summary">
            {{-- SISI KIRI: CATATAN & AUDIT DOKUMEN --}}
            <div class="so-summary-left">
                @if ($order->catatan_txt)
                    <div class="so-summary-notes" style="border: 1px solid #e2e8f0; border-left: 1px solid #e2e8f0; background: #f8fafc; border-radius: 8px;">
                        <div class="so-summary-notes-title" style="color: #475569;">Catatan Pesanan</div>
                        <div class="so-summary-notes-content" style="color: #0f172a;">{!! nl2br(e($order->catatan_txt)) !!}</div>
                    </div>
                @endif

                <div class="so-audit-trail">
                    <div>Dibuat oleh: <strong>{{ $order->created_by ?: 'System' }}</strong> pada {{ $order->created_dt ? \Carbon\Carbon::parse($order->created_dt)->translatedFormat('d F Y H:i') : ($order->so_tgl ? \Carbon\Carbon::parse($order->so_tgl)->translatedFormat('d F Y') : '-') }}</div>
                    @if ($updatedByDisplay)
                        <div>Terakhir diubah oleh: <strong>{{ $updatedByDisplay }}</strong>{{ $updatedTimestamp ? ' pada ' . \Carbon\Carbon::parse($updatedTimestamp)->translatedFormat('d F Y H:i') : '' }}</div>
                    @endif
                    <div>Versi Dokumen: v{{ $order->version_no ?? 1 }}</div>
                </div>
            </div>

            {{-- SISI KANAN: KOTAK PERHITUNGAN TOTAL FINANSIAL --}}
            <div class="so-calc-box">
                <div class="so-calc-row">
                    <span class="so-calc-label">Subtotal Nilai Bruto:</span>
                    <span class="so-calc-value">Rp {{ number_format((float) $order->subtotal_bruto, 0, ',', '.') }}</span>
                </div>

                @if ($order->diskon_total > 0)
                    <div class="so-calc-row">
                        <span class="so-calc-label">Akumulasi Diskon:</span>
                        <span class="so-calc-value text-amber">- Rp {{ number_format((float) $order->diskon_total, 0, ',', '.') }}</span>
                    </div>
                @endif

                @if ($order->potongan_nominal > 0)
                    <div class="so-calc-row">
                        <span class="so-calc-label">Potongan Tambahan:</span>
                        <span class="so-calc-value text-danger">- Rp {{ number_format((float) $order->potongan_nominal, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="so-calc-row so-calc-divider">
                    <span class="so-calc-label font-semibold">Dasar Pengenaan Pajak (DPP):</span>
                    <span class="so-calc-value font-semibold">Rp {{ number_format((float) $order->dpp_nominal, 0, ',', '.') }}</span>
                </div>

                <div class="so-calc-row">
                    <span class="so-calc-label">PPN (11%):</span>
                    <span class="so-calc-value">+ Rp {{ number_format((float) $order->ppn_nominal, 0, ',', '.') }}</span>
                </div>

                <div class="so-calc-row total-row" style="border-top: 1px solid #cbd5e1;">
                    <span>Total Tagihan PO:</span>
                    <span class="so-calc-total-val">Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</span>
                </div>

                @if ($order->total_retur_nominal > 0)
                    <div class="so-calc-row text-danger" style="margin-top: 0.35rem;">
                        <span>Retur Penjualan (Potong):</span>
                        <span>- Rp {{ number_format((float) $order->total_retur_nominal, 0, ',', '.') }}</span>
                    </div>
                    <div class="so-calc-row" style="border-top: 1px dashed #cbd5e1; padding-top: 0.35rem; margin-top: 0.25rem;">
                        <span style="font-weight: 700; color: #0f172a;">Sisa Tagihan Bersih (Net):</span>
                        <span style="font-variant-numeric: tabular-nums; font-weight: 800; color: #0f172a; font-size: 1.05rem;">Rp {{ number_format((float) $order->net_tagihan, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- 6. KARTU RIWAYAT PENGIRIMAN FISIK (SURAT JALAN) & DOKUMEN FAKTUR --}}
    @if($validSjs->count() > 0)
        <div class="po-card" id="riwayat-pengiriman" style="margin-bottom: 1.5rem;">
            <div class="po-card-header">
                <h3 class="po-card-title">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                    <span>Riwayat Pengiriman Fisik (Surat Jalan) &amp; Faktur Penjualan</span>
                    <span class="po-card-subtitle">({{ $validSjs->count() }}x Trip Pengiriman)</span>
                </h3>
                <span class="po-pill-badge">{{ $validSjs->count() }} Kali Pengiriman Terpisah</span>
            </div>

            <div class="po-table-responsive">
                <table class="po-table">
                    <thead>
                        <tr>
                            <th style="text-align: center; width: 65px;">Trip</th>
                            <th style="min-width: 150px;">No. Surat Jalan</th>
                            <th style="min-width: 115px;">Tanggal Kirim</th>
                            <th style="min-width: 150px;">Supir &amp; Armada</th>
                            <th style="min-width: 220px;">Rincian Barang &amp; Batch FEFO</th>
                            <th style="min-width: 145px;">Dokumen Faktur</th>
                            <th style="text-align: right; min-width: 120px;">Nilai Tagihan</th>
                            <th style="text-align: center; width: 115px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($validSjs as $sIdx => $sj)
                            @php
                                $sjFaktur = ($sj->faktur && !$sj->faktur->deleted_st) ? $sj->faktur : null;
                                $fk = $sjFaktur ?? $activeFaktur ?? $validFakturs->first();
                                $tripNilai = 0;
                                if ($sjFaktur) {
                                    $tripNilai = (float) $sjFaktur->total_tagihan;
                                } else {
                                    foreach ($sj->details as $sjd) {
                                        $soDtl = $order->details->firstWhere('barang_id', $sjd->barang_id);
                                        if ($soDtl && (float) $soDtl->pesan_qty > 0) {
                                            $rowTotal = (float) ($soDtl->subtotal_tagihan ?: $soDtl->subtotal_nominal);
                                            $tripNilai += (float) $sjd->kirim_qty * ($rowTotal / (float) $soDtl->pesan_qty);
                                        }
                                    }
                                }
                            @endphp
                            <tr>
                                <td style="text-align: center;">
                                    <span class="po-pill-badge">Trip {{ $sIdx + 1 }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('penjualan.pengeluaran.show', $sj->pengeluaran_id) }}" style="font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a; text-decoration: underline;">
                                        {{ $sj->pengeluaran_no }}
                                    </a>
                                    <div style="font-size: 0.725rem; color: #64748b; margin-top: 2px;">
                                        Total: <strong style="color: #0f172a;">{{ number_format($sj->total_qty, 0) }} Karton</strong>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #334155;">
                                        {{ $sj->pengeluaran_tgl ? \Carbon\Carbon::parse($sj->pengeluaran_tgl)->translatedFormat('d F Y') : '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #0f172a;">
                                        {{ $sj->supir_nm ?: '-' }}
                                    </div>
                                    <div style="font-size: 0.725rem; color: #64748b;">
                                        {{ $sj->nopol_kendaraan ?: ($sj->ekspedisi_nm ?: 'Armada Internal') }}
                                    </div>
                                </td>
                                <td>
                                    @foreach ($sj->details as $sjd)
                                        <div style="font-size: 0.8rem; padding: 3px 0; {{ !$loop->last ? 'border-bottom: 1px dashed #f1f5f9; margin-bottom: 2px;' : '' }}">
                                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <strong style="color: #0f172a;">{{ $sjd->barang?->barang_nm ?? 'Produk' }}</strong>
                                                <span style="display: inline-block; background: #f1f5f9; color: #334155; font-size: 0.72rem; font-weight: 700; padding: 1px 6px; border-radius: 4px; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                                    {{ number_format($sjd->kirim_qty, 0) }} ctn
                                                </span>
                                            </div>
                                            @if($sjd->batch_no)
                                                <div style="color: #64748b; font-size: 0.72rem; margin-top: 2px; font-variant-numeric: tabular-nums;">
                                                    Batch: {{ $sjd->batch_no }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td>
                                    @if ($fk)
                                        <a href="{{ route('penjualan.faktur.show', $fk->faktur_id) }}" style="font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a; text-decoration: underline;">
                                            {{ preg_replace('/-\d+$/', '', $fk->faktur_no) }}
                                        </a>
                                        <div style="margin-top: 3px;">
                                            <span class="po-badge {{ $fk->status_pembayaran === 'LUNAS' ? 'po-badge-completed' : 'po-badge-pending' }}" style="font-size: 0.675rem;">
                                                {{ $fk->status_pembayaran === 'LUNAS' ? 'Lunas' : 'Belum Lunas' }}
                                            </span>
                                        </div>
                                    @else
                                        <span style="color: #94a3b8; font-style: italic; font-size: 0.775rem;">Belum Terbit</span>
                                    @endif
                                </td>
                                <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; color: #0f172a;">
                                    @if ($tripNilai > 0)
                                        Rp {{ number_format($tripNilai, 0, ',', '.') }}
                                    @elseif ($fk)
                                        Rp {{ number_format($fk->total_tagihan, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    @if ($validFakturs->count() > 1 && $sjFaktur)
                                        <button type="button"
                                                class="btn-action-trigger"
                                                style="padding: 0.3rem 0.65rem; font-size: 0.775rem; border-width: 1px;"
                                                onclick="toggleSmartActionDropdown(this, event, 'sj-action-menu-{{ $sj->pengeluaran_id }}')">
                                            <span>Aksi</span>
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                        <div id="sj-action-menu-{{ $sj->pengeluaran_id }}" class="action-dropdown-menu" style="width: 215px;">
                                            <a href="{{ route('penjualan.pengeluaran.export-pdf', $sj->pengeluaran_id) }}" target="_blank" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                <span>Cetak Surat Jalan (PDF)</span>
                                            </a>
                                            <div style="border-top: 1px solid #f1f5f9; margin: 0.25rem 0;"></div>
                                            <a href="{{ route('penjualan.faktur.export-pdf', $sjFaktur->faktur_id) }}" target="_blank" class="action-dropdown-item" style="font-weight: 600;">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                <span>Cetak Faktur (PDF)</span>
                                            </a>
                                        </div>
                                    @else
                                        <a href="{{ route('penjualan.pengeluaran.export-pdf', $sj->pengeluaran_id) }}"
                                           target="_blank"
                                           class="btn-pill-outline"
                                           style="padding: 0.32rem 0.75rem; font-size: 0.75rem; border-radius: 6px; justify-content: center;"
                                           title="Cetak Surat Jalan (PDF)">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>Cetak SJ</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- 7. KARTU RETUR PENJUALAN (JIKA ADA RETUR) --}}
    @if($order->returns && $order->returns->count() > 0)
        <div class="po-card" id="retur-penjualan" style="margin-bottom: 1.5rem;">
            <div class="po-card-header">
                <h3 class="po-card-title">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                    <span>Riwayat Retur Penjualan</span>
                    <span class="po-card-subtitle">(Barang fisik kembali ke gudang)</span>
                </h3>
            </div>

            <div class="po-table-responsive">
                <table class="po-table">
                    <thead>
                        <tr>
                            <th style="text-align: center; width: 45px;">No</th>
                            <th>No. Retur</th>
                            <th>Tanggal</th>
                            <th>Gudang Masuk</th>
                            <th>Tindakan</th>
                            <th>Rincian Barang</th>
                            <th style="text-align: right; width: 80px;">Total Qty</th>
                            <th style="text-align: right; width: 120px;">Total Nilai</th>
                            <th style="text-align: center; width: 100px;">Status</th>
                            <th style="text-align: right; width: 95px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->returns as $rIdx => $retur)
                            <tr>
                                <td style="text-align: center; color: #64748b;">{{ $rIdx + 1 }}</td>
                                <td style="font-variant-numeric: tabular-nums; font-weight: 700; color: #dc2626;">
                                    {{ $retur->retur_no }}
                                </td>
                                <td style="font-variant-numeric: tabular-nums;">
                                    {{ $retur->retur_tgl ? \Carbon\Carbon::parse($retur->retur_tgl)->format('d/m/Y') : '-' }}
                                </td>
                                <td>
                                    {{ $retur->gudang?->gudang_nm ?? '-' }}
                                </td>
                                <td>
                                    <span class="po-badge po-badge-rejected">
                                        {{ $retur->tindakan_cd === 'POTONG_TAGIHAN' ? 'Potong Tagihan' : 'Ganti Barang' }}
                                    </span>
                                </td>
                                <td>
                                    @foreach($retur->details as $rdtl)
                                        <div style="font-size: 0.775rem; color: #334155; margin-bottom: 2px;">
                                            &bull; <strong>{{ $rdtl->barang?->barang_nm }}</strong>: {{ number_format((float)$rdtl->qty_retur, 0) }} {{ $rdtl->orderDetail?->satuan_cd ?: 'Karton' }}
                                        </div>
                                    @endforeach
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                    {{ number_format((float)$retur->total_qty, 0) }}
                                </td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                    Rp {{ number_format((float)$retur->total_nilai, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center;">
                                    {!! $retur->status_badge !!}
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <button type="button"
                                            class="btn-action-trigger"
                                            style="padding: 0.3rem 0.65rem; font-size: 0.775rem; border-width: 1px;"
                                            onclick="toggleSmartActionDropdown(this, event, 'retur-action-menu-{{ $retur->retur_id }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="retur-action-menu-{{ $retur->retur_id }}" class="action-dropdown-menu" style="width: 235px;">
                                        <a href="{{ route('penjualan.retur.export-pdf', $retur->retur_id) }}" target="_blank" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>Cetak Berita Acara Retur (PDF)</span>
                                        </a>
                                        @if ((float)$retur->total_qty_dimusnahkan > 0)
                                            <div style="border-top: 1px solid #f1f5f9; margin: 0.25rem 0;"></div>
                                            <a href="{{ route('penjualan.retur.berita-acara-pemusnahan', $retur->retur_id) }}" class="action-dropdown-item danger-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Berita Acara Pemusnahan (BAP)</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" style="text-align: right; color: #334155; font-weight: 600;">
                                Total Retur Terkonfirmasi:
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                {{ number_format((float)$order->total_retur_qty, 0) }}
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a; font-size: 0.875rem;">
                                Rp {{ number_format((float)$order->total_retur_nominal, 0, ',', '.') }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

</div>

{{-- MODAL DIALOGS LENGKAP --}}
@include('penjualan.so.partials.modal-void-delivery')
@include('penjualan.so.partials.modal-cancel-so')
@include('penjualan.so.partials.modal-update-armada')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            autoOpenPdf: @json(session('auto_open_pdf'))
        };
    </script>
    <script src="{{ asset('js/penjualan/so/so-show.js') }}"></script>
@endpush
