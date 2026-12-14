@extends('layouts.app')

@section('title', 'Detail Penjualan Langsung ' . $order->so_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-show.css') }}?v={{ file_exists(public_path('css/gudang/po/po-show.css')) ? filemtime(public_path('css/gudang/po/po-show.css')) : time() }}">
@endpush

@section('content')
@php
    $firstPengeluaran = $order->pengeluaran ? $order->pengeluaran->first() : null;
    $pengeluaranDetailsBySodtl = $order->pengeluaran
        ? $order->pengeluaran->flatMap(fn ($p) => $p->details ?? collect())->groupBy('sodtl_id')
        : collect();
    $firstFaktur = $order->faktur;

    $isSales = str_contains(strtoupper($order->customer_po_no ?? ''), 'SALES')
        || str_contains(strtoupper($order->catatan_txt ?? ''), 'SALES KELILING');
    $metodeBayar = strtoupper((string) ($order->top_txt ?: 'TUNAI'));

    $totalItem = $order->details->count();
    $totalQty = (float) $order->details->sum('pesan_qty');
    $totalPotonganShow = (float) ($order->diskon_total ?? 0) + (float) ($order->potongan_nominal ?? 0);

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };
@endphp

<div class="po-show-wrapper">

    {{-- 1. BREADCRUMB --}}
    <nav class="po-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.langsung.index') }}">Komersial &amp; Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.langsung.index') }}">Penjualan Langsung</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $order->so_no }}</span>
    </nav>

    {{-- 2. HEADER BAR (STANDAR MONOKROM OBSIDIAN SLATE) --}}
    <div class="po-header-bar no-print">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('penjualan.langsung.index') }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar penjualan langsung"
                   title="Kembali ke Daftar Penjualan Langsung">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $order->so_no }}</h1>

                <div class="po-header-pills">
                    <span class="po-badge po-badge-completed">Dikeluarkan (100%)</span>
                    <span class="po-badge po-badge-completed">Lunas</span>
                    <span class="po-badge po-badge-draft">{{ ucfirst(strtolower($metodeBayar)) }}</span>
                </div>
            </div>
        </div>

        <div class="po-header-actions">
            <button type="button"
                    onclick="openNotaPdfModal('{{ route('penjualan.langsung.cetak-nota', $order->so_id) }}', '{{ $order->so_no }}')"
                    class="btn-pill-outline"
                    title="Pratinjau &amp; Cetak Nota Penjualan (PDF)">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Nota Penjualan</span>
            </button>
        </div>
    </div>

    <div class="no-print">
        @if (session('success'))
            <div class="po-alert-banner po-alert-success">
                <div class="po-alert-inner">
                    <div class="po-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="po-alert-title">{{ session('success') }}</h4>
                    </div>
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
                        <span class="po-metric-label">Total Nilai Transaksi</span>
                    </div>
                </div>
                <div class="po-metric-value">Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</div>
                <div class="po-metric-footer tabular-nums">{{ $totalItem }} item produk &middot; {{ $formatQty($totalQty) }} karton</div>
            </div>

            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="po-metric-label">Status Pembayaran</span>
                    </div>
                    <span class="po-badge po-badge-completed">Lunas</span>
                </div>
                <div class="po-metric-value po-metric-value-emerald">{{ ucfirst(strtolower($metodeBayar)) }}</div>
                <div class="po-metric-footer">Pelunasan langsung saat transaksi</div>
            </div>

            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </span>
                        <span class="po-metric-label">Realisasi Stok Gudang</span>
                    </div>
                    <span class="po-badge po-badge-completed">100%</span>
                </div>
                <div class="po-metric-value">{{ $formatQty($totalQty) }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">ctn</span></div>
                <div class="po-metric-footer">Terpotong FEFO dari Gudang FG</div>
            </div>

            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <span class="po-metric-label">Tanggal Transaksi</span>
                    </div>
                </div>
                <div class="po-metric-value po-metric-value-sm">{{ \Carbon\Carbon::parse($order->so_tgl)->format('d/m/Y') }}</div>
                <div class="po-metric-footer tabular-nums">
                    Rekam: <span class="po-metric-footer-strong">{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') . ' WIB' : '-' }}</span>
                </div>
            </div>
        </div>

        {{-- 4. WORKSPACE 2 KOLOM (KIRI UTAMA + KANAN SIDEBAR STICKY) --}}
        <div class="po-workspace-grid">

            {{-- LEFT MAIN COLUMN --}}
            <div class="po-main-column">

                {{-- CARD 1: RINCIAN ITEM PRODUK TERJUAL + KALKULASI --}}
                <div class="po-card">
                    <div class="po-card-header">
                        <h3 class="po-card-title">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>Rincian Item Produk Terjual</span>
                            <span class="po-card-subtitle">({{ $totalItem }} item)</span>
                        </h3>
                    </div>

                    <div class="po-table-responsive">
                        <table class="po-table">
                            <thead>
                                <tr>
                                    <th class="col-no">#</th>
                                    <th>Produk Jadi (FG)</th>
                                    <th class="col-right">Qty Terjual</th>
                                    <th class="col-right">Harga Satuan</th>
                                    <th class="col-center">Diskon</th>
                                    <th class="col-right">Subtotal Netto</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->details as $idx => $item)
                                    @php
                                        $satuanTxt = $item->satuan ?: ($item->barang?->satuanDasar?->satuan_nm ?? 'Karton');
                                    @endphp
                                    <tr>
                                        <td class="col-no">{{ $idx + 1 }}</td>
                                        @php
                                            $itemBatches = $pengeluaranDetailsBySodtl->get($item->sodtl_id, collect());
                                        @endphp
                                        <td>
                                            <span class="po-item-name">{{ $item->barang->barang_nm ?? "Barang #{$item->barang_id}" }}</span>
                                            <span class="po-item-code">{{ $item->barang->barang_cd ?? '-' }}</span>
                                            @if ($itemBatches->isNotEmpty())
                                                <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 5px;">
                                                    @foreach ($itemBatches as $bDtl)
                                                        @php
                                                            $bExp = $bDtl->expired_tgl;
                                                        @endphp
                                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #f8fafc; border: 1px solid #e2e8f0; color: #334155; font-size: 0.68rem; font-weight: 600; padding: 1px 7px; border-radius: 9999px; font-family: monospace;">
                                                            Batch: {{ $bDtl->batch_no ?: '-' }} ({{ $formatQty($bDtl->kirim_qty) }} {{ $satuanTxt }}@if($bExp) &middot; Exp {{ \Carbon\Carbon::parse($bExp)->format('d/m/Y') }}@endif)
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="col-right text-mono">
                                            <span class="po-qty-val">{{ $formatQty($item->pesan_qty ?? 0) }}</span>
                                            <span class="po-qty-unit">{{ $satuanTxt }}</span>
                                        </td>
                                        <td class="col-right text-mono">
                                            Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                                        </td>
                                        <td class="col-center">
                                            @if ((float) ($item->diskon_persen ?? 0) > 0)
                                                <span class="po-badge po-badge-pending">{{ number_format($item->diskon_persen, 1) }}%</span>
                                            @else
                                                <span class="po-qty-sisa-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="col-right po-subtotal-val">
                                            Rp {{ number_format((float) $item->subtotal_netto, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- RINGKASAN FINANSIAL --}}
                    <div class="po-items-footer-bar">
                        <div class="po-items-footer-meta">
                            <div class="po-footer-meta-title">Ringkasan Transaksi</div>
                            <div class="po-footer-meta-list">
                                <span>{{ $totalItem }} baris item &middot; Total {{ $formatQty($totalQty) }} karton</span>
                                <span>Status Pembayaran: <strong style="color: #059669;">LUNAS ({{ $metodeBayar }})</strong></span>
                                <span>Seluruh nominal dalam Rupiah (IDR)</span>
                            </div>
                        </div>

                        <div class="po-financial-breakdown">
                            <div class="po-breakdown-row">
                                <span>Subtotal Bruto</span>
                                <strong>Rp {{ number_format((float) $order->subtotal_bruto, 0, ',', '.') }}</strong>
                            </div>

                            @if ($totalPotonganShow > 0)
                                <div class="po-breakdown-row po-breakdown-row-deduct">
                                    <span>Potongan &amp; Diskon</span>
                                    <strong>- Rp {{ number_format($totalPotonganShow, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            @if ((float) ($order->ppn_nominal ?? 0) > 0)
                                <div class="po-breakdown-divider"></div>
                                <div class="po-breakdown-row">
                                    <span>Dasar Pengenaan Pajak (DPP)</span>
                                    <strong>Rp {{ number_format((float) $order->dpp_nominal, 0, ',', '.') }}</strong>
                                </div>
                                <div class="po-breakdown-row">
                                    <span>PPN ({{ $order->ppn_persen }}%)</span>
                                    <strong>+ Rp {{ number_format((float) $order->ppn_nominal, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            <div class="po-breakdown-grand-total">
                                <span>Total Tagihan</span>
                                <strong>Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CARD 2: RINGKASAN PEMBAYARAN & CATATAN --}}
                @php
                    $rawLog = $firstFaktur?->catatan_txt ?? '';
                    $uangDiterimaTxt = 'Rp ' . number_format((float) $order->total_tagihan, 0, ',', '.');
                    $kembalianTxt = 'Rp 0';
                    if (preg_match('/Uang Diterima:\s*(Rp\s*[0-9\.]+)/i', $rawLog, $mTerima)) {
                        $uangDiterimaTxt = rtrim(trim($mTerima[1]), ',.');
                    }

                    // Bersihkan prefix sistem otomatis "[UMUM PABRIK] Pembeli: ... | Gudang: ..." agar hanya catatan asli user yang tampil
                    $cleanCatatan = trim((string) ($order->catatan_txt ?? ''));
                    if (preg_match('/^\[[^\]]+\]\s*Pembeli:[^|]+\|\s*Gudang:[^|\n]+(?:\s*\|\s*)?(.*)$/is', $cleanCatatan, $mNote)) {
                        $cleanCatatan = trim($mNote[1] ?? '');
                    }
                @endphp
                <div class="po-card">
                    <div class="po-card-header">
                        <h3 class="po-card-title">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Ringkasan Pembayaran &amp; Catatan</span>
                        </h3>
                        <span class="po-badge po-badge-completed">Lunas &middot; {{ ucfirst(strtolower($metodeBayar)) }}</span>
                    </div>
                    <div style="padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 0.9rem;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.65rem 0.85rem;">
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Metode Pembayaran</div>
                                <div style="font-size: 0.9rem; font-weight: 700; color: #0f172a; margin-top: 2px;">{{ ucfirst(strtolower($metodeBayar)) }}</div>
                            </div>
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.65rem 0.85rem;">
                                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Uang Diterima</div>
                                <div style="font-size: 0.9rem; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; margin-top: 2px;">{{ $uangDiterimaTxt }}</div>
                            </div>
                        </div>

                        @if ($cleanCatatan !== '')
                            <div style="border-top: 1px solid #f1f5f9; padding-top: 0.75rem;">
                                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 0.25rem;">Catatan Tambahan</div>
                                <div style="font-size: 0.825rem; color: #334155; line-height: 1.5;">{{ $cleanCatatan }}</div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            {{-- RIGHT STICKY SIDEBAR --}}
            <aside class="po-side-column">
                <div class="po-side-card">

                    {{-- SEKSI 1: INFORMASI PELANGGAN & JALUR --}}
                    @php
                        $custNmShow = trim((string) ($order->customer->customer_nm ?? 'Pelanggan Umum'));
                        $pembeliNmShow = trim((string) ($order->supir_nm ?? ''));
                        $showPembeliRow = $pembeliNmShow !== '' && $pembeliNmShow !== '-' && strcasecmp($pembeliNmShow, $custNmShow) !== 0;
                    @endphp
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <h4 class="po-side-section-title">Informasi Pelanggan &amp; Jalur</h4>
                        </div>
                        <span class="po-side-primary-name">{{ $custNmShow }}</span>
                        <span class="po-side-code">{{ $isSales ? 'Penjualan Sales' : 'Umum Pabrik' }}</span>

                        @if ($showPembeliRow || $isSales)
                            <div class="po-side-dl">
                                @if ($showPembeliRow)
                                    <div class="po-side-dl-row">
                                        <span class="po-side-label">{{ $isSales ? 'Sales / Toko' : 'Nama Pembeli' }}</span>
                                        <span class="po-side-value po-side-value-strong">{{ $pembeliNmShow }}</span>
                                    </div>
                                @endif
                                @if ($isSales)
                                    <div class="po-side-dl-row">
                                        <span class="po-side-label">Armada Sales</span>
                                        <span class="po-side-value">{{ $order->nopol_kendaraan ?: '-' }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- SEKSI 2: GUDANG & STOK KELUAR --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <h4 class="po-side-section-title">Gudang &amp; Stok Keluar</h4>
                        </div>
                        <span class="po-side-primary-name">{{ $firstPengeluaran?->gudang?->gudang_nm ?? 'PT Mirasa Food Industry' }}</span>
                        <span class="po-side-code">Gudang Barang Jadi (FG)</span>

                        <div class="po-side-dl">
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Pemotongan Stok</span>
                                <span class="po-side-value">
                                    <span class="po-badge po-badge-completed">FEFO Terpotong</span>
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
                                <span class="po-side-value po-side-value-strong">{{ $order->created_by ?? 'Admin Penjualan' }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Waktu Transaksi</span>
                                <span class="po-side-value tabular-nums">
                                    {{ \Carbon\Carbon::parse($order->so_tgl)->format('d/m/Y') }}{{ $order->created_at ? ', ' . \Carbon\Carbon::parse($order->created_at)->format('H:i') . ' WIB' : '' }}
                                </span>
                            </div>
                        </div>
                    </div>

                </div>
            </aside>

        </div>
    </div>

</div>

@include('penjualan.langsung.partials.modal-preview-nota')
@endsection
