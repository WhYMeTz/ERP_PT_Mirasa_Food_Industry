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
                <span style="font-family: monospace; font-size: 0.9rem; font-weight: 700;">{{ $order->so_no }}</span>
            </div>
        </div>
    </div>

    {{-- 1. BREADCRUMB (HARMONIZED WITH PO PEMBELIAN) --}}
    <nav class="po-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.so.index') }}">Komersial &amp; Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.so.index') }}">PO Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $order->so_no }}</span>
    </nav>

    {{-- 2. HEADER BAR (HARMONIZED WITH PO PEMBELIAN) --}}
    <div class="po-header-bar no-print">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('penjualan.so.index') }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar PO penjualan"
                   title="Kembali ke Daftar PO Penjualan">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                {{-- macOS Traffic Lights Accent --}}
                <div class="mac-traffic-dots" aria-label="macOS Window Controls">
                    <span class="mac-dot mac-dot-red" title="ERP PT Mirasa"></span>
                    <span class="mac-dot mac-dot-yellow" title="PO Penjualan Detail"></span>
                    <span class="mac-dot mac-dot-green" title="Active Document"></span>
                </div>

                <h1>{{ $order->so_no }}</h1>

                @if ($statusCd == 'COMPLETED')
                    <span class="po-badge po-badge-completed">Selesai (100%)</span>
                @elseif ($statusCd == 'PARTIAL')
                    <span class="po-badge po-badge-partial">Sebagian Kirim ({{ $pctKirim }}%)</span>
                @elseif ($statusCd == 'PROCESSING')
                    <span class="po-badge po-badge-revision">Diproses</span>
                @elseif ($statusCd == 'APPROVED')
                    <span class="po-badge po-badge-approved">Disetujui</span>
                @elseif ($statusCd == 'DRAFT')
                    <span class="po-badge po-badge-draft">Draft</span>
                @else
                    <span class="po-badge po-badge-rejected">Dibatalkan</span>
                @endif

                <span class="po-badge po-badge-tax">{{ $isOrderPpn ? 'PPN 11%' : 'Non-PPN' }}</span>

                @if ($displayFaktur)
                    <a href="{{ route('penjualan.faktur.show', $displayFaktur->faktur_id) }}" style="text-decoration: none;">
                        <span class="po-badge {{ $displayFaktur->status_pembayaran === 'LUNAS' ? 'po-badge-completed' : 'po-badge-pending' }}">
                            Faktur: {{ preg_replace('/-\d+$/', '', $displayFaktur->faktur_no) }} ({{ $displayFaktur->status_pembayaran === 'LUNAS' ? 'Lunas' : 'Belum Lunas' }})
                        </span>
                    </a>
                @else
                    <span class="po-badge po-badge-draft">Belum Ditagihkan</span>
                @endif
            </div>
        </div>

        <div class="po-header-actions">
            <a href="{{ route('penjualan.so.index') }}" class="btn-pill-outline" title="Kembali ke Daftar PO Penjualan">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar PO</span>
            </a>

            @if ($validSjs->count() > 1)
                <a href="#riwayat-pengiriman" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Riwayat SJ ({{ $validSjs->count() }}x)</span>
                </a>

                @if ($lastSj = $validSjs->last())
                    <a href="{{ route('penjualan.pengeluaran.export-pdf', $lastSj->pengeluaran_id) }}" target="_blank" class="btn-pill-outline" title="Cetak Surat Jalan Trip Terakhir">
                        <span>Cetak SJ Terakhir</span>
                    </a>
                @endif

                @php
                    $fakturToPrint = $activeFaktur ?? $validFakturs->first();
                @endphp
                @if ($fakturToPrint)
                    <a href="{{ route('penjualan.faktur.export-pdf', $fakturToPrint->faktur_id) }}" target="_blank" class="btn-pill-dark" title="Cetak Faktur Penjualan">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Faktur (PDF)</span>
                    </a>
                @endif

                <a href="{{ route('penjualan.retur.create', ['so_id' => $order->so_id]) }}" class="btn-pill-outline" title="Catat pengembalian barang dari pesanan ini">
                    <span>+ Catat Retur</span>
                </a>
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

                <a href="{{ route('penjualan.retur.create', ['so_id' => $order->so_id]) }}" class="btn-pill-outline" title="Catat pengembalian barang dari pesanan ini">
                    <span>+ Catat Retur</span>
                </a>

                <button type="button" class="btn-po-danger" onclick="openVoidDeliveryModal({{ $order->so_id }}, '{{ $order->so_no }}')" title="Batalkan pengiriman dan kembalikan stok fisik ke Gudang FG">
                    Batalkan Pengiriman
                </button>
            @elseif(!in_array($order->status_cd, ['COMPLETED', 'CANCELLED']))
                <a href="{{ route('penjualan.so.edit', $order->so_id) }}" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit PO</span>
                </a>

                <button type="button" class="btn-po-danger" onclick="openCancelSoModal({{ $order->so_id }}, '{{ $order->so_no }}')">
                    Batalkan PO
                </button>
            @endif
        </div>
    </div>

    {{-- 3. KPI METRICS CARDS (4 CARDS HARMONIZED WITH PO PEMBELIAN) --}}
    <div class="po-metrics-grid no-print">
        {{-- KPI 1: Total Nilai Tagihan --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Total Nilai Tagihan</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</div>
            <div class="po-metric-footer">{{ $totalItem }} item produk &bull; {{ number_format($totalPesanQty, 0) }} unit</div>
        </div>

        {{-- KPI 2: Realisasi Pengiriman --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Realisasi Pengiriman</span>
                </div>
                <span class="badge" style="font-size: 0.725rem; font-weight: 700; background: {{ $pctKirim >= 100 ? '#ecfdf5' : ($pctKirim > 0 ? '#fffbeb' : '#f1f5f9') }}; color: {{ $pctKirim >= 100 ? '#059669' : ($pctKirim > 0 ? '#b45309' : '#64748b') }}; padding: 2px 7px; border-radius: 9999px;">{{ $pctKirim }}%</span>
            </div>
            <div class="po-metric-value" style="color: {{ $pctKirim >= 100 ? '#059669' : '#0f172a' }};">{{ number_format($totalKirimQty, 0) }} / {{ number_format($totalPesanQty, 0) }}</div>
            <div class="po-metric-footer">
                <div class="po-progress-bar" style="margin-bottom: 4px;">
                    <div class="po-progress-fill" style="width: {{ min(100, $pctKirim) }}%; background: {{ $pctKirim >= 100 ? '#10b981' : ($pctKirim > 0 ? '#0f172a' : '#cbd5e1') }};"></div>
                </div>
                <span>Karton terkirim dari Gudang FG</span>
            </div>
        </div>

        {{-- KPI 3: Status Faktur & Pelunasan --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Faktur Penjualan</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.25rem;">
                {{ $displayFaktur ? preg_replace('/-\d+$/', '', $displayFaktur->faktur_no) : 'Belum Terbit' }}
            </div>
            <div class="po-metric-footer">
                @if ($displayFaktur)
                    Status: <strong style="color: {{ $displayFaktur->status_pembayaran === 'LUNAS' ? '#059669' : '#b45309' }};">{{ $displayFaktur->status_pembayaran === 'LUNAS' ? 'Lunas' : 'Belum Lunas' }}</strong>
                @else
                    Menunggu penerbitan faktur
                @endif
            </div>
        </div>

        {{-- KPI 4: Tanggal Pesan & Kirim --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Jadwal Pesanan</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.25rem;">{{ \Carbon\Carbon::parse($order->so_tgl)->format('d/m/Y') }}</div>
            <div class="po-metric-footer">
                Kirim:
                <strong style="color: #0f172a;">
                    {{ $order->tgl_kirim_aktual ? $order->tgl_kirim_aktual->format('d/m/Y') : ($order->tgl_kirim_estimasi ? 'Est. ' . $order->tgl_kirim_estimasi->format('d/m/Y') : '-') }}
                </strong>
            </div>
        </div>
    </div>

    {{-- 4. TIGA KARTU INFORMASI DOKUMEN, PELANGGAN & LOGISTIK --}}
    <div class="so-grid-3-col">
        {{-- KARTU 1: DATA PESANAN (PO) --}}
        <div class="po-card">
            <div class="po-card-header">
                <h3 class="po-card-title">Data Pesanan (PO)</h3>
            </div>
            <div class="po-card-body">
                <div class="so-kv-row">
                    <span class="so-kv-label">Nomor PO</span>
                    <span class="so-kv-value font-mono" style="color: #0f172a; font-weight: 700;">{{ $order->so_no }}</span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Tanggal Pesan</span>
                    <span class="so-kv-value">{{ \Carbon\Carbon::parse($order->so_tgl)->translatedFormat('d F Y') }}</span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">No. PO Customer</span>
                    <span class="so-kv-value font-mono">{{ $order->customer_po_no ?: '-' }}</span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Ketentuan Pajak</span>
                    <span class="so-kv-value">{{ $isOrderPpn ? 'Ber-PPN (11%)' : 'Non-PPN' }}</span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Dibuat Oleh</span>
                    <span class="so-kv-value">{{ $order->created_by ?: 'System' }}</span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Gudang Asal</span>
                    <span class="so-kv-value">{{ $namaGdg }}</span>
                </div>
            </div>
        </div>

        {{-- KARTU 2: MITRA CUSTOMER --}}
        <div class="po-card">
            <div class="po-card-header">
                <h3 class="po-card-title">Mitra Customer</h3>
            </div>
            <div class="po-card-body">
                <div style="margin-bottom: 0.65rem;">
                    <div style="font-weight: 700; font-size: 0.95rem; color: #0f172a;">{{ $order->customer?->customer_nm ?: 'Pelanggan Umum' }}</div>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 3px; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                        <span>Kode: <span class="font-mono" style="color: #0f172a; font-weight: 600;">{{ $order->customer?->customer_cd ?: '-' }}</span></span>
                        <span class="po-pill-badge" style="padding: 1px 7px; font-size: 0.7rem;">{{ $klasLabel }}</span>
                    </div>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Alamat</span>
                    <span class="so-kv-value" style="font-size: 0.8rem; font-weight: 500; color: #475569;">{{ $order->customer?->alamat_txt ?: ($order->customer?->wilayah ?: '-') }}</span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Kontak / Telp</span>
                    <span class="so-kv-value">{{ $order->customer?->kontak_no ?: '-' }}</span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Syarat Bayar (TOP)</span>
                    <span class="so-kv-value" style="color: #0f172a; font-weight: 700;">{{ $order->top_txt ?: ($order->customer?->top_txt ?: '-') }}</span>
                </div>
            </div>
        </div>

        {{-- KARTU 3: LOGISTIK & PENGIRIMAN --}}
        <div class="po-card">
            <div class="po-card-header">
                <h3 class="po-card-title">Pengiriman &amp; Faktur</h3>
            </div>
            <div class="po-card-body">
                <div class="so-kv-row">
                    <span class="so-kv-label">Realisasi Kirim</span>
                    <span class="so-kv-value">
                        {{ number_format($totalKirimQty, 0) }} / {{ number_format($totalPesanQty, 0) }} Karton
                        <span style="font-size: 0.75rem; color: {{ $pctKirim >= 100 ? '#15803d' : '#d97706' }};">({{ $pctKirim }}%)</span>
                    </span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Status Mutasi</span>
                    <span class="so-kv-value">
                        @if($order->isCompleted())
                            <span class="po-badge po-badge-completed">Terpotong FEFO</span>
                        @elseif($hasKurangStok)
                            <span class="po-badge po-badge-rejected">Menunggu Produksi (Stok Kurang)</span>
                        @else
                            <span class="po-badge po-badge-pending">Menunggu Kirim</span>
                        @endif
                    </span>
                </div>
                <div class="so-kv-row" style="{{ $validSjs->count() > 1 ? 'align-items: flex-start;' : '' }}">
                    <span class="so-kv-label" style="{{ $validSjs->count() > 1 ? 'padding-top: 2px;' : '' }}">No. Surat Jalan</span>
                    <span class="so-kv-value">
                        @if($validSjs->count() > 1)
                            <div style="display: flex; flex-direction: column; gap: 4px; align-items: flex-end;">
                                @foreach($validSjs as $sIdx => $sj)
                                    <div style="display: flex; align-items: center; gap: 6px; font-size: 0.8rem;">
                                        <span class="po-pill-badge" style="font-size: 0.65rem; padding: 1px 6px;">Trip {{ $sIdx + 1 }}</span>
                                        <a href="{{ route('penjualan.pengeluaran.show', $sj->pengeluaran_id) }}" style="color: #0f172a; font-weight: 700; font-family: monospace; text-decoration: underline;">
                                            {{ $sj->pengeluaran_no }}
                                        </a>
                                        <span style="color: #64748b; font-size: 0.725rem;">({{ number_format($sj->total_qty, 0) }} ctn)</span>
                                    </div>
                                @endforeach
                            </div>
                        @elseif($activeSj)
                            <a href="{{ route('penjualan.pengeluaran.show', $activeSj->pengeluaran_id) }}" style="color: #0f172a; font-weight: 700; font-family: monospace; text-decoration: underline;">
                                {{ $activeSj->pengeluaran_no }}
                            </a>
                        @else
                            <span style="color: #94a3b8;">Belum Terbit</span>
                        @endif
                    </span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Tanggal Kirim</span>
                    <span class="so-kv-value">
                        {{ $order->tgl_kirim_aktual ? $order->tgl_kirim_aktual->translatedFormat('d F Y') : ($order->tgl_kirim_estimasi ? 'Est: ' . $order->tgl_kirim_estimasi->translatedFormat('d F Y') : '-') }}
                    </span>
                </div>
                <div class="so-kv-row">
                    <span class="so-kv-label">Armada / Sopir</span>
                    <span class="so-kv-value" style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <span>{{ $order->supir_nm ?: '-' }} {{ $order->nopol_kendaraan ? "({$order->nopol_kendaraan})" : '' }}</span>
                        <button type="button" onclick="openModalArmada()" class="btn-xs-armada" title="Atur Sopir / Armada">Atur</button>
                    </span>
                </div>
                <div class="so-kv-row" style="{{ $validFakturs->count() > 1 ? 'align-items: flex-start;' : '' }}">
                    <span class="so-kv-label" style="{{ $validFakturs->count() > 1 ? 'padding-top: 2px;' : '' }}">Faktur Penjualan</span>
                    <span class="so-kv-value">
                        @if($validFakturs->count() > 1)
                            <div style="display: flex; flex-direction: column; gap: 4px; align-items: flex-end;">
                                @foreach($validFakturs as $fIdx => $vf)
                                    <div style="display: flex; align-items: center; gap: 6px; font-size: 0.8rem;">
                                        <span class="po-pill-badge" style="font-size: 0.65rem; padding: 1px 6px;">Trip {{ $fIdx + 1 }}</span>
                                        <a href="{{ route('penjualan.faktur.show', $vf->faktur_id) }}" style="color: #0f172a; font-weight: 700; font-family: monospace; text-decoration: underline;">
                                            {{ $vf->faktur_no }}
                                        </a>
                                        <span style="color: #0f172a; font-weight: 700; font-family: monospace; font-size: 0.75rem;">Rp {{ number_format($vf->total_tagihan, 0, ',', '.') }}</span>
                                        <span class="po-badge {{ $vf->status_pembayaran === 'LUNAS' ? 'po-badge-completed' : 'po-badge-pending' }}" style="font-size: 0.65rem; padding: 1px 5px;">
                                            {{ $vf->status_pembayaran === 'LUNAS' ? 'Lunas' : 'Belum' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @elseif($activeFaktur)
                            <a href="{{ route('penjualan.faktur.show', $activeFaktur->faktur_id) }}" style="color: #0f172a; font-weight: 700; font-family: monospace; text-decoration: underline;">
                                {{ $activeFaktur->faktur_no }}
                            </a>
                            <span class="po-badge {{ $activeFaktur->status_pembayaran === 'LUNAS' ? 'po-badge-completed' : 'po-badge-pending' }}" style="font-size: 0.675rem; margin-left: 2px;">
                                {{ $activeFaktur->status_pembayaran === 'LUNAS' ? 'Lunas' : 'Belum Lunas' }}
                            </span>
                        @else
                            <span style="color: #94a3b8;">Belum Terbit</span>
                        @endif
                    </span>
                </div>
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
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="width: 110px; text-align: center;">Kode Barang</th>
                        <th style="min-width: 230px; text-align: left;">Nama Produk / Barang Jadi</th>
                        <th style="width: 145px; text-align: left;">Ketersediaan Stok</th>
                        <th style="width: 85px; text-align: right;">Jumlah</th>
                        <th style="width: 80px; text-align: left;">Satuan</th>
                        <th style="width: 120px; text-align: right;">Harga Satuan</th>
                        <th style="width: 85px; text-align: right;">Diskon (%)</th>
                        <th style="width: 100px; text-align: right;">Potongan</th>
                        <th style="width: 90px; text-align: center;">PPN</th>
                        <th style="width: 130px; text-align: right;">Total Harga</th>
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
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b;">{{ $index + 1 }}</td>
                            <td style="text-align: center;">
                                <span class="po-badge po-badge-tax">
                                    {{ $item->barang?->barang_cd ?: '-' }}
                                </span>
                            </td>
                            <td>
                                <strong style="color: #0f172a; font-size: 0.85rem;">{{ $item->barang?->barang_nm }}</strong>
                            </td>

                            <td style="vertical-align: middle;">
                                @if($order->isCompleted())
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-draft" style="width: fit-content;">TERKIRIM</span>
                                        <span style="font-size: 0.725rem; color: #64748b;">100% Terpenuhi</span>
                                    </div>
                                @elseif($isCukup)
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-completed" style="width: fit-content;">SIAP KIRIM</span>
                                        <span style="font-size: 0.725rem; color: #166534; font-weight: 600;">
                                            Stok: {{ number_format($stokFg, 0) }} ctn
                                        </span>
                                    </div>
                                @elseif($stokFg > 0)
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-pending" style="width: fit-content;">STOK SEBAGIAN</span>
                                        <span style="font-size: 0.725rem; color: #92400e; font-weight: 600;">
                                            Ada {{ number_format($stokFg, 0) }} &bull; <strong style="color: #dc2626;">Kurang {{ number_format($sisaItem - $stokFg, 0) }}</strong>
                                        </span>
                                    </div>
                                @else
                                    <div style="display: flex; flex-direction: column; gap: 2px;">
                                        <span class="po-badge po-badge-rejected" style="width: fit-content;">MENUNGGU PRODUKSI</span>
                                        <span style="font-size: 0.725rem; color: #64748b;">
                                            Stok: 0 ctn (Kurang {{ number_format($sisaItem, 0) }})
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <td style="text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap;">
                                {{ number_format((float) $item->pesan_qty, 0) }}
                            </td>
                            <td style="color: #475569; white-space: nowrap;">
                                {{ $item->satuan ?: ($item->barang?->satuanDasar?->satuan_nm ?? ($item->barang?->satuanDasar?->satuan_cd ?? '-')) }}
                            </td>
                            <td style="text-align: right; color: #475569; font-family: monospace; white-space: nowrap;">
                                Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td style="text-align: right; font-family: monospace; color: {{ $diskonPct > 0 ? '#d97706' : '#94a3b8' }}; white-space: nowrap;">
                                {{ $diskonPct > 0 ? number_format($diskonPct, 1, ',', '.') . '%' : '-' }}
                            </td>
                            <td style="text-align: right; font-family: monospace; color: {{ $potNom > 0 ? '#dc2626' : '#94a3b8' }}; white-space: nowrap;">
                                {{ $potNom > 0 ? 'Rp ' . number_format($potNom, 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                @if ($isPpn)
                                    <span class="po-badge po-badge-tax">PPN 11%</span>
                                @else
                                    <span class="po-badge po-badge-draft">Non PPN</span>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a; font-family: monospace; white-space: nowrap;">
                                Rp {{ number_format($subtotalRow, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right; color: #475569;">
                            Total Kuantitas:
                        </td>
                        <td style="text-align: right; color: #0f172a; font-size: 0.95rem; font-weight: 800; font-family: monospace; white-space: nowrap;">
                            {{ number_format((float) $totalQty, 0, ',', '.') }}
                        </td>
                        <td colspan="6"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- BAGIAN BAWAH: CATATAN & KOTAK RINGKASAN FINANSIAL --}}
        <div class="so-footer-summary">
            {{-- SISI KIRI: CATATAN & AUDIT DOKUMEN --}}
            <div class="so-summary-left">
                @if ($order->catatan_txt)
                    <div class="so-summary-notes">
                        <div class="so-summary-notes-title">Catatan Pesanan:</div>
                        <div class="so-summary-notes-content">{!! nl2br(e($order->catatan_txt)) !!}</div>
                    </div>
                @endif

                <div class="so-audit-trail">
                    <div>Dibuat oleh: <strong>{{ $order->created_by ?: 'System' }}</strong> pada {{ $order->created_dt ? \Carbon\Carbon::parse($order->created_dt)->translatedFormat('d F Y H:i') : ($order->so_tgl ? \Carbon\Carbon::parse($order->so_tgl)->translatedFormat('d F Y') : '-') }}</div>
                    @if ($order->updated_by)
                        <div>Terakhir diubah oleh: <strong>{{ $order->updated_by }}</strong> pada {{ $order->updated_dt ? \Carbon\Carbon::parse($order->updated_dt)->translatedFormat('d F Y H:i') : '-' }}</div>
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

                <div class="so-calc-row total-row">
                    <span>Total Tagihan SO:</span>
                    <span class="so-calc-total-val">Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</span>
                </div>

                @if ($order->total_retur_nominal > 0)
                    <div class="so-calc-row text-danger" style="margin-top: 0.35rem;">
                        <span>Retur Penjualan (Potong):</span>
                        <span>- Rp {{ number_format((float) $order->total_retur_nominal, 0, ',', '.') }}</span>
                    </div>
                    <div class="so-calc-row" style="border-top: 1px dashed #cbd5e1; padding-top: 0.35rem; margin-top: 0.25rem;">
                        <span style="font-weight: 700; color: #0f172a;">Sisa Tagihan Bersih (Net):</span>
                        <span style="font-family: monospace; font-weight: 800; color: #0f172a; font-size: 1.05rem;">Rp {{ number_format((float) $order->net_tagihan, 0, ',', '.') }}</span>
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
                            <th style="min-width: 260px;">Rincian Barang &amp; Batch FEFO</th>
                            <th style="min-width: 150px;">Dokumen Faktur</th>
                            <th style="text-align: right; min-width: 125px;">Nilai Tagihan</th>
                            <th style="text-align: right; min-width: 170px;">Aksi Dokumen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($validSjs as $sIdx => $sj)
                            @php
                                $fk = $sj->faktur ?? $activeFaktur ?? $validFakturs->first();
                            @endphp
                            <tr>
                                <td style="text-align: center;">
                                    <span class="po-pill-badge">Trip {{ $sIdx + 1 }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('penjualan.pengeluaran.show', $sj->pengeluaran_id) }}" style="font-family: monospace; font-weight: 700; color: #0f172a; text-decoration: underline;">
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
                                        <div style="font-size: 0.8rem; padding: 3px 0; border-bottom: 1px dashed #f1f5f9; display: flex; align-items: baseline; justify-content: space-between; gap: 8px;">
                                            <div>
                                                <strong style="color: #0f172a;">{{ $sjd->barang?->barang_nm ?? 'Produk' }}</strong>
                                                @if($sjd->batch_no)
                                                    <span style="color: #64748b; font-size: 0.725rem; font-family: monospace;">({{ $sjd->batch_no }})</span>
                                                @endif
                                            </div>
                                            <div style="font-weight: 700; color: #0f172a; font-family: monospace; white-space: nowrap;">
                                                {{ number_format($sjd->kirim_qty, 0) }} ctn
                                            </div>
                                        </div>
                                    @endforeach
                                </td>
                                <td>
                                    @if ($fk)
                                        <a href="{{ route('penjualan.faktur.show', $fk->faktur_id) }}" style="font-family: monospace; font-weight: 700; color: #0f172a; text-decoration: underline;">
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
                                <td style="text-align: right; font-weight: 700; font-family: monospace; color: #0f172a;">
                                    @if ($fk)
                                        Rp {{ number_format($fk->total_tagihan, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 6px;">
                                        <a href="{{ route('penjualan.pengeluaran.export-pdf', $sj->pengeluaran_id) }}" target="_blank" class="btn-pill-outline" style="padding: 0.25rem 0.65rem; font-size: 0.725rem;" title="Cetak Dokumen Surat Jalan Resmi PDF">
                                            Cetak SJ
                                        </a>
                                        @if ($fk)
                                            <a href="{{ route('penjualan.faktur.export-pdf', $fk->faktur_id) }}" target="_blank" class="btn-pill-dark" style="padding: 0.25rem 0.75rem; font-size: 0.725rem;" title="Cetak Dokumen Faktur Penjualan PDF">
                                                Cetak Faktur
                                            </a>
                                        @endif
                                    </div>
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
                            <th style="text-align: right; width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->returns as $rIdx => $retur)
                            <tr>
                                <td style="text-align: center; color: #64748b;">{{ $rIdx + 1 }}</td>
                                <td style="font-family: monospace; font-weight: 700; color: #dc2626;">
                                    {{ $retur->retur_no }}
                                </td>
                                <td>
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
                                            &bull; <strong>{{ $rdtl->barang?->barang_nm }}</strong>: {{ number_format((float)$rdtl->qty, 0) }} {{ $rdtl->satuan ?: 'karton' }}
                                        </div>
                                    @endforeach
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700;">
                                    {{ number_format((float)$retur->total_qty, 0) }}
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700; color: #0f172a;">
                                    Rp {{ number_format((float)$retur->total_nilai, 0, ',', '.') }}
                                </td>
                                <td style="text-align: center;">
                                    {!! $retur->status_badge !!}
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 0.35rem; justify-content: flex-end; align-items: center;">
                                        <a href="{{ route('penjualan.retur.export-pdf', $retur->retur_id) }}"
                                           target="_blank"
                                           class="btn-pill-outline"
                                           style="font-size: 0.725rem; padding: 0.25rem 0.6rem;"
                                           title="Cetak Berita Acara Retur PDF">
                                            PDF
                                        </a>
                                        @if ((float)$retur->total_qty_dimusnahkan > 0)
                                            <a href="{{ route('penjualan.retur.berita-acara-pemusnahan', $retur->retur_id) }}"
                                               class="btn-po-danger"
                                               style="font-size: 0.725rem; padding: 0.25rem 0.6rem;"
                                               title="Lihat & Cetak Berita Acara Pemusnahan (Scrap Report)">
                                                BAP Musnah
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" style="text-align: right; color: #334155;">
                                Total Retur Terkonfirmasi:
                            </td>
                            <td style="text-align: right; font-family: monospace; color: #0f172a;">
                                {{ number_format((float)$order->total_retur_qty, 0) }}
                            </td>
                            <td style="text-align: right; font-family: monospace; color: #0f172a; font-size: 0.9rem;">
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
