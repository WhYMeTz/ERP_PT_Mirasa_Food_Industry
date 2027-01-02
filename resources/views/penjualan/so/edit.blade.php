@extends('layouts.app')

@section('title', 'Edit Dokumen PO Penjualan ' . $order->so_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-form.css') }}?v={{ filemtime(public_path('css/gudang/po/po-form.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-workstation.css') }}?v={{ filemtime(public_path('css/gudang/po/po-workstation.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-form.css') }}?v={{ filemtime(public_path('css/penjualan/so/so-form.css')) }}">
@endpush

@section('content')
@php
    $hasAnyDelivered = $order->details->contains(fn($d) => (float) $d->kirim_qty > 0);
@endphp
<div class="po-full-container so-form-container">
    {{-- 1. BREADCRUMB (HARMONIZED WITH PO PEMBELIAN) --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('penjualan.so.index') }}">Komersial &amp; Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('penjualan.so.index') }}">PO Penjualan</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Edit: {{ $order->so_no }}</span>
    </nav>

    {{-- 2. HEADER BAR (HARMONIZED WITH PO PEMBELIAN) --}}
    <div class="po-header-bar">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('penjualan.so.show', $order->so_id) }}"
                   class="po-back-link"
                   aria-label="Kembali ke detail PO penjualan">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Edit PO Penjualan</h1>
                <span class="po-pill-badge po-pill-code">{{ $order->so_no }}</span>
                <span class="po-pill-badge" style="font-size: 0.72rem; background: #f1f5f9; color: #334155; font-weight: 700;">{{ $order->status_cd }}</span>
                <span id="badgeTopIndicator" class="po-pill-badge" style="font-size: 0.7rem;">{{ \App\Models\MasterData\MstPajak::isTaxableCode($order->ppn_tipe) ? \App\Models\MasterData\MstPajak::getActiveSalesPpnLabel() : 'Non-PPN' }}</span>
                {{-- Invisible helper nodes for JS sync --}}
                <span id="topLiveGrandTotal" style="display: none;">Rp {{ number_format((float) ($order->total_tagihan ?? 0), 0, ',', '.') }}</span>
                <span id="topLiveItemCount" style="display: none;">{{ $order->details->count() }} Item</span>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <a href="{{ route('penjualan.so.show', $order->so_id) }}" class="btn btn-sm" style="background: #ffffff; border: 1px solid #cbd5e1; color: #334155; font-weight: 600; font-size: 0.8rem; padding: 0.42rem 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.4rem; text-decoration: none;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                <span>Lihat Dokumen</span>
            </a>
            <a href="{{ route('penjualan.so.index') }}" class="btn btn-sm" style="background: #ffffff; border: 1px solid #cbd5e1; color: #334155; font-weight: 600; font-size: 0.8rem; padding: 0.42rem 0.85rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.4rem; text-decoration: none;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span>Daftar PO</span>
            </a>
        </div>
    </div>

    @if ($hasAnyDelivered)
        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 0.7rem 1rem; margin-bottom: 0.9rem; display: flex; align-items: center; gap: 0.6rem; font-size: 0.8rem; color: #92400e;">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <strong>PO telah memiliki pengiriman gudang (Surat Jalan).</strong> Pelanggan terkunci, item yang sudah dikirim terkunci produknya, dan kuantitasnya tidak boleh lebih kecil dari jumlah yang sudah terkirim fisik.
            </div>
        </div>
    @elseif ($order->status_cd === 'APPROVED')
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 3px solid #0f172a; border-radius: 8px; padding: 0.7rem 1rem; margin-bottom: 0.9rem; display: flex; align-items: center; gap: 0.6rem; font-size: 0.8rem; color: #334155;">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <strong>PO ini sudah disetujui Atasan.</strong> Perubahan item, kuantitas, harga, diskon, atau pelanggan akan otomatis mengajukan <strong>verifikasi ulang ke Atasan</strong>.
            </div>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 8px; padding: 0.85rem 1.15rem; margin-bottom: 0.85rem; color: #991b1b;">
            <div style="font-weight: 700; margin-bottom: 0.25rem; display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Terdapat kesalahan pengisian data pesanan:
            </div>
            <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.8rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('penjualan.so.update', $order->so_id) }}" id="formPo" novalidate>
        @csrf
        @method('PUT')

        {{-- 2. TOOLBAR PARAMETER PESANAN (UNIFIED COMPACT CARD - 4 KOLOM X 3 BARIS SIMETRIS) --}}
        <div class="po-toolbar-card">
            {{-- Baris Atas: Klasifikasi Pelanggan & Status Dokumen --}}
            <div class="po-mode-toolbar-wrap">
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <span style="font-size: 0.725rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">
                        Klasifikasi Pelanggan:
                    </span>
                    <span id="badgeKlasifikasi" style="display: inline-block; background: #e0f2fe; color: #0284c7; font-weight: 700; font-size: 0.725rem; padding: 2px 8px; border-radius: 4px;">
                        {{ $order->customer?->klasifikasi ?? 'Customer Umum' }}
                    </span>
                    <span id="textWilayah" style="font-size: 0.75rem; color: #64748b; font-weight: 600;">• Wilayah: {{ $order->customer?->wilayah ?? '-' }}</span>
                </div>

                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    @php
                        $isHeaderInc = (bool) old('is_harga_termasuk_pajak', $order->is_harga_termasuk_pajak ?? false);
                    @endphp
                    <div style="display: flex; align-items: center; gap: 0.45rem; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 0.25rem 0.65rem;">
                        <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; margin-bottom: 0; user-select: none;">
                            <input type="hidden" name="is_harga_termasuk_pajak" value="0">
                            <input type="checkbox" id="is_harga_termasuk_pajak" name="is_harga_termasuk_pajak" value="1" {{ $isHeaderInc ? 'checked' : '' }} onchange="onSoHeaderTaxInclusiveToggle(this)"
                                style="width: 15px; height: 15px; accent-color: #059669; cursor: pointer;">
                            <span id="lblHeaderTaxInclusive" style="color: #0f172a; font-size: 0.775rem; font-weight: 700;">Harga Termasuk Pajak</span>
                            <span class="badge" id="badgeTaxMode"
                                style="{{ $isHeaderInc ? 'background:#dcfce7; color:#15803d;' : 'background:#e2e8f0; color:#475569;' }} font-size: 0.65rem; font-weight: 700; margin-left: 0.2rem;">
                                {{ $isHeaderInc ? 'Gross' : 'Net' }}
                            </span>
                        </label>
                    </div>
                    <span style="font-size: 0.725rem; color: #64748b;">
                        Status: <strong style="color: #0f172a;">{{ $order->status_cd }}</strong>
                    </span>
                </div>
            </div>

            {{-- GRID UNIFIED 4 KOLOM X 3 BARIS (SIMETRIS, PRESISI & BERURUTAN SECARA ALUR KERJA OPERASIONAL) --}}
            <div class="po-toolbar-grid">
                {{-- [BARIS 1 - IDENTITAS DOKUMEN & MITRA PELANGGAN] --}}
                {{-- [R1-C1] Tanggal Pesanan --}}
                <div>
                    <label for="so_tgl" class="po-field-label">
                        Tanggal Pesanan <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="date" id="so_tgl" name="so_tgl" value="{{ old('so_tgl', $order->so_tgl?->format('Y-m-d')) }}" class="po-field-input" required>
                </div>

                {{-- [R1-C2] Nomor Pesanan (SO) --}}
                <div>
                    <label for="so_no" class="po-field-label" style="display: flex; align-items: center; gap: 6px;">
                        <span>Nomor Pesanan (SO)</span>
                        <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 700; border-radius: 9999px; padding: 2px 8px;">Terkunci</span>
                    </label>
                    <input type="text" id="so_no" name="so_no" value="{{ old('so_no', $order->so_no) }}" readonly class="po-field-input" style="background: #f8fafc; font-family: monospace; color: #0f172a; font-weight: 700; cursor: not-allowed;" required>
                </div>

                {{-- [R1-C3] Pelanggan / Customer (Terkunci dengan Green Locked Card seperti PO Pembelian) --}}
                <div>
                    <label class="po-field-label" style="display: flex; align-items: center; justify-content: space-between; gap: 4px;">
                        <span>Pelanggan / Customer <span style="color: #ef4444;">*</span></span>
                        <span class="badge" style="background: {{ $hasAnyDelivered ? '#fef3c7' : '#dcfce7' }}; color: {{ $hasAnyDelivered ? '#92400e' : '#166534' }}; border: 1px solid {{ $hasAnyDelivered ? '#fde68a' : '#bbf7d0' }}; font-size: 0.625rem; font-weight: 700; border-radius: 9999px; padding: 2px 8px;">
                            {{ $hasAnyDelivered ? 'Terkunci (Ada Pengiriman)' : 'Terkunci' }}
                        </span>
                    </label>
                    <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 0.42rem 0.7rem; display: flex; align-items: center; gap: 0.5rem; min-height: 38px; cursor: not-allowed;">
                        <span style="width: 20px; height: 20px; border-radius: 9999px; background: #16a34a; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <span style="font-weight: 700; color: #0f172a; font-size: 0.825rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            {{ $order->customer?->customer_nm ?? 'Pelanggan Umum' }}
                        </span>
                        @if ($order->customer?->customer_cd)
                            <span style="background: #dcfce7; color: #166534; font-family: monospace; font-size: 0.7rem; font-weight: 700; padding: 1px 7px; border-radius: 9999px; flex-shrink: 0;">
                                {{ $order->customer->customer_cd }}
                            </span>
                        @endif
                    </div>
                    <select name="customer_id" id="customerSelect" required style="display: none;">
                        <option value="">-- Pilih Mitra Pelanggan --</option>
                        @foreach($customers as $cust)
                            <option value="{{ $cust->customer_id }}"
                                    data-code="{{ $cust->customer_cd }}"
                                    data-contact="{{ $cust->kontak_no }}"
                                    data-address="{{ $cust->alamat_txt }}"
                                    data-klasifikasi="{{ $cust->klasifikasi }}"
                                    data-harga-tier="{{ $cust->resolveHargaTier() }}"
                                    data-wilayah="{{ $cust->wilayah }}"
                                    data-kode-pelanggan="{{ $cust->kode_pelanggan }}"
                                    data-top="{{ $cust->top_txt }}"
                                    data-default-ppn="{{ $cust->default_ppn }}"
                                    {{ old('customer_id', $order->customer_id) == $cust->customer_id ? 'selected' : '' }}>
                                {{ $cust->customer_nm }}{{ $cust->wilayah ? ' - ' . $cust->wilayah : '' }} ({{ $cust->customer_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- [R1-C4] Kode Pelanggan --}}
                <div>
                    <label for="customerCdInput" class="po-field-label" style="display: flex; align-items: center; gap: 6px;">
                        <span>Kode Pelanggan</span>
                        <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 700; border-radius: 9999px; padding: 2px 8px;">Terkunci</span>
                    </label>
                    <input type="text" id="customerCdInput" readonly class="po-field-input" value="{{ $order->customer?->customer_cd }}" placeholder="Pilih customer..." style="background: #f8fafc; font-family: monospace; color: #0f172a; font-weight: 700; cursor: not-allowed;">
                </div>

                {{-- [BARIS 2 - KOMERSIAL & PERPAJAKAN FAKTUR] --}}
                {{-- [R2-C1] No. PO / Referensi Nota --}}
                <div>
                    <label for="customer_po_no" id="lblCustomerPoNo" class="po-field-label">
                        No. Referensi PO / Nota
                    </label>
                    <input type="text" id="customer_po_no" name="customer_po_no" value="{{ old('customer_po_no', $order->customer_po_no) }}" placeholder="Contoh: 450123 / J.02.03..." class="po-field-input" style="font-family: monospace;">
                </div>

                {{-- [R2-C2] Syarat Pembayaran (TOP) --}}
                @php
                    $initTopTxt = old('top_txt', $order->top_txt ?: $order->customer?->top_txt);
                    $initVal = 0;
                    $initUnit = 'HARI';
                    if (!empty($initTopTxt)) {
                        $upTop = strtoupper(trim($initTopTxt));
                        if (str_contains($upTop, 'NOTA')) {
                            preg_match('/\d+/', $upTop, $mTop);
                            $initVal = isset($mTop[0]) ? (int)$mTop[0] : 0;
                            $initUnit = 'NOTA';
                        } elseif (preg_match('/\d+/', $upTop, $mTop)) {
                            $initVal = (int)$mTop[0];
                            $initUnit = 'HARI';
                        }
                    }
                @endphp
                <div>
                    <label for="top_val" class="po-field-label">
                        Term of Payment
                    </label>
                    <div style="display: flex; gap: 0.35rem; align-items: stretch;">
                        <input type="number" id="top_val" min="0" max="365" class="po-field-input" 
                               style="width: 75px; text-align: center; font-weight: 700; flex-shrink: 0;" 
                               placeholder="0" value="{{ $initVal }}">
                        <select id="top_unit" class="po-field-select" style="flex: 1;">
                            <option value="HARI" {{ $initUnit === 'HARI' ? 'selected' : '' }}>Hari</option>
                            <option value="NOTA" {{ $initUnit === 'NOTA' ? 'selected' : '' }}>Nota</option>
                        </select>
                    </div>
                    <input type="hidden" id="top_txt" name="top_txt" value="{{ old('top_txt', $initTopTxt ?: ($initVal . ' ' . ($initUnit === 'NOTA' ? 'Nota' : 'Hari'))) }}">
                </div>

                {{-- [R2-C3] Pajak Faktur (PPN) otomatis disinkronkan dari dropdown PPN di Ringkasan Finansial bawah --}}
                <input type="hidden" name="ppn_tipe_header" id="ppnTipeHeader" value="{{ old('ppn_tipe_header', $order->ppn_tipe ?? ($order->ppn_nominal > 0 ? 'PPN_11' : 'NON_PPN')) }}">

                {{-- [R2-C4] Nomor Faktur Penjualan --}}
                <div>
                    <label for="faktur_no" class="po-field-label">
                        <span>Nomor Faktur Penjualan</span>
                        <span id="badgeFakturFormat" class="badge" style="background:#f1f5f9; color:#334155; font-size:0.625rem; margin-left:0.2rem;">Aktif</span>
                    </label>
                    <input type="text" id="faktur_no" name="faktur_no" value="{{ old('faktur_no', $order->faktur_no) }}" placeholder="Pilih status PPN terlebih dahulu..." class="po-field-input" style="font-family: monospace; font-weight: 700;" required>
                </div>

                {{-- [BARIS 3 - LOGISTIK & PENGIRIMAN ARMADA] --}}
                {{-- [R3-C1] Estimasi Pengiriman --}}
                <div>
                    <label for="tgl_kirim_estimasi" class="po-field-label">
                        Estimasi Pengiriman
                    </label>
                    <input type="date" id="tgl_kirim_estimasi" name="tgl_kirim_estimasi" value="{{ old('tgl_kirim_estimasi', $order->tgl_kirim_estimasi?->format('Y-m-d')) }}" class="po-field-input">
                </div>

                {{-- [R3-C2] No. Surat Jalan --}}
                <div>
                    <label for="surat_jalan_no" class="po-field-label" style="display: flex; align-items: center; gap: 6px;">
                        <span>No. Surat Jalan</span>
                        <span class="badge" style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 700; border-radius: 9999px; padding: 2px 8px;">Terkunci</span>
                    </label>
                    <input type="text" id="surat_jalan_no" name="surat_jalan_no" value="{{ old('surat_jalan_no', $order->surat_jalan_no) }}" readonly class="po-field-input" style="background: #f8fafc; font-family: monospace; font-weight: 700; color: #0f172a; cursor: not-allowed;">
                </div>

                {{-- [R3-C3] Nama Supir / Pengemudi --}}
                <div>
                    <label for="supir_nm" class="po-field-label">
                        Supir / Pengemudi <span class="badge" style="background:#f1f5f9; color:#64748b; font-size:0.625rem; margin-left:0.2rem;">Opsional</span>
                    </label>
                    <input type="text" id="supir_nm" name="supir_nm" value="{{ old('supir_nm', $order->supir_nm) }}" placeholder="Nama supir (jika sudah dijadwalkan)..." class="po-field-input">
                </div>

                {{-- [R3-C4] No. Polisi Armada Truk --}}
                <div>
                    <label for="nopol_kendaraan" class="po-field-label">
                        No. Polisi Truk <span class="badge" style="background:#f1f5f9; color:#64748b; font-size:0.625rem; margin-left:0.2rem;">Opsional</span>
                    </label>
                    <input type="text" id="nopol_kendaraan" name="nopol_kendaraan" value="{{ old('nopol_kendaraan', $order->nopol_kendaraan) }}" placeholder="Contoh: AD 8234 KL..." class="po-field-input" style="text-transform: uppercase; font-family: monospace;">
                </div>
            </div>

            {{-- Customer Info Preview Box (Alamat & Kontak) --}}
            <div id="customerInfoBox" class="so-customer-preview" style="{{ $order->customer_id ? 'display: block;' : 'display: none;' }} margin-top: 0.85rem;">
                <div class="so-preview-grid">
                    <div>
                        <span class="so-preview-label">Alamat Pengiriman:</span>
                        <div class="so-preview-value" id="custAddressText">{{ $order->customer?->alamat_txt ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="so-preview-label">Kontak / Telepon:</span>
                        <div class="so-preview-value" id="custContactText">{{ $order->customer?->kontak_no ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="so-preview-label">Ref. Mentor / Wilayah:</span>
                        <div class="so-preview-value" id="custRefText">{{ $order->customer?->kode_pelanggan ?? '-' }} ({{ $order->customer?->wilayah ?? '-' }})</div>
                    </div>
                </div>
            </div>

            {{-- DYNAMIC CUSTOMER TOP & CREDIT WARNING INTERLOCKING CARD --}}
            <div id="customerTopWarningCard" class="so-top-warning-card" style="display: none; margin-top: 0.85rem;"></div>
        </div>

        {{-- 3. KARTU TABEL WORKSTATION PRODUK (FULL-WIDTH 100% EXCEL GRID) --}}
        @php
            $fgCount = $barangs->filter(function($b) {
                $cd = strtoupper($b->jenisBarang?->jenis_barang_cd ?? $b->jenis_barang_cd ?? 'FG');
                return $cd === 'FG' || str_contains($cd, 'JADI') || !str_contains($cd, 'WIP');
            })->count();
            $wipCount = $barangs->filter(function($b) {
                $cd = strtoupper($b->jenisBarang?->jenis_barang_cd ?? $b->jenis_barang_cd ?? '');
                return $cd === 'WIP' || str_contains($cd, 'SETENGAH');
            })->count();
        @endphp
        <div class="po-workstation-table-card">
            {{-- Card Header: Filter Kategori & Hint Baris --}}
            <div style="background: #ffffff; padding: 0.55rem 0.85rem; border-bottom: 1.5px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <strong style="color: #0f172a; font-size: 0.875rem; white-space: nowrap;">Item Produk Pesanan:</strong>
                    <div class="category-segmented-control" role="group" aria-label="Filter Kategori Produk">
                        <button type="button" class="category-segment-btn active" data-filter="ALL" onclick="filterProdukCategory('ALL', this)">
                            <span>Semua Produk</span>
                            <span class="category-segment-count">{{ $barangs->count() }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-filter="FG" onclick="filterProdukCategory('FG', this)">
                            <span>Barang Jadi (FG)</span>
                            <span class="category-segment-count">{{ $fgCount }}</span>
                        </button>
                        <button type="button" class="category-segment-btn" data-filter="WIP" onclick="filterProdukCategory('WIP', this)">
                            <span>Setengah Jadi (WIP)</span>
                            <span class="category-segment-count">{{ $wipCount }}</span>
                        </button>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <span style="font-size: 0.725rem; color: #64748b;">
                        Tekan <kbd style="background:#e2e8f0; padding:1px 4px; border-radius:3px; font-weight:700;">Enter</kbd> untuk baris baru
                    </span>
                </div>
            </div>

            {{-- Tabel Excel Grid Utama (Seragam dengan PO Pembelian) --}}
            <div style="overflow-x: auto;">
                <table class="excel-grid-table" id="itemsTable" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 36px; text-align: center;">#</th>
                            <th style="min-width: 280px; text-align: left;">Produk / Barang Jadi <span style="color:#ef4444;">*</span></th>
                            <th style="width: 110px; text-align: center;">Satuan</th>
                            <th style="width: 105px; text-align: right;">Kuantitas <span style="color:#ef4444;">*</span></th>
                            <th style="width: 145px; text-align: right;">Harga Satuan (Rp) <span style="color:#ef4444;">*</span></th>
                            <th style="width: 90px; text-align: right;">Diskon (%)</th>
                            <th style="width: 140px; text-align: right;">Total (Rp)</th>
                            <th style="width: 48px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        {{-- Baris produk ditambahkan secara dinamis via JavaScript --}}
                    </tbody>
                    <tfoot>
                        <tr style="background: #ffffff; border-top: 1.5px solid #cbd5e1;">
                            <td colspan="3" style="text-align: right; font-weight: 700; font-size: 0.78rem; letter-spacing: 0.03em; color: #334155; padding: 0.65rem 0.75rem;">
                                AKUMULASI:
                            </td>
                            <td style="text-align: right; font-weight: 800; font-family: monospace; font-size: 0.9rem; color: #059669; padding: 0.65rem 0.75rem;" id="tableFooterTotalQty">
                                0
                            </td>
                            <td colspan="2"></td>
                            <td style="text-align: right; font-weight: 800; font-family: monospace; font-size: 0.9rem; color: #0f172a; padding: 0.65rem 0.75rem;" id="tableFooterSubtotal">
                                Rp 0
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Tombol Tambah Baris Lebar & Kosongkan Seluruh Baris --}}
            <div style="padding: 0.55rem 0.85rem; background: #ffffff; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap; border-top: 1px dashed #cbd5e1;">
                <button type="button" class="btn-add-row-wide" id="btnAddRow" style="max-width: 320px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                    <span>Tambah Baris Baru</span>
                </button>

                @if (!$hasAnyDelivered)
                    <button type="button" class="btn btn-sm" onclick="clearAllRows()" id="btnClearAllRows"
                        style="background: #fff1f2; border: 1.5px solid #fecdd3; color: #e11d48; font-weight: 700; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; border-radius: 6px; cursor: pointer; transition: all 0.15s ease;"
                        title="Kosongkan seluruh baris item pesanan">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Hapus Semua Baris</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- 4. BOTTOM SECTION: CATATAN (KIRI) & FINANCIAL STACK (KANAN) --}}
        <div class="po-bottom-grid">
            {{-- Sisi Kiri: Catatan Pesanan & Panduan Alur FEFO --}}
            <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                <div class="po-notes-card">
                    <label for="catatan_txt" class="po-field-label" style="display: flex; align-items: center; justify-content: space-between;">
                        <span>Catatan Pesanan &amp; Instruksi Khusus (NOTE)</span>
                        <small style="font-weight: normal; color: #64748b;">Tampil di Faktur &amp; Surat Jalan</small>
                    </label>
                    <textarea id="catatan_txt" name="catatan_txt" rows="3" class="form-control"
                        placeholder="Instruksi pengiriman, toleransi mutu, catatan tempo pembayaran, dll..."
                        style="border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.8125rem; padding: 0.5rem; width: 100%;">{{ old('catatan_txt', $order->catatan_txt) }}</textarea>
                </div>

                <div class="po-notes-card">
                    <label for="alasan_edit" class="po-field-label" style="display: flex; align-items: center; justify-content: space-between;">
                        <span>Alasan Perubahan / Revisi</span>
                        <small style="font-weight: normal; color: #64748b;">Opsional &bull; Tercatat di Audit Trail</small>
                    </label>
                    <input type="text" id="alasan_edit" name="alasan_edit" value="{{ old('alasan_edit') }}"
                        placeholder="Contoh: Customer menambah pesanan 5 karton / penyesuaian harga..."
                        class="po-field-input" style="width: 100%;">
                </div>
            </div>

            {{-- Sisi Kanan: Financial Stack Ringkasan Finansial Dokumen & Tombol Aksi --}}
            @php
                $detailPotonganSum = (float) ($order->details ? $order->details->sum('potongan_nominal') : 0);
                $headerPotonganOnly = max(0, (float) ($order->potongan_nominal ?? 0) - $detailPotonganSum);
                $currentPpnTipe = old('ppn_tipe_header', $order->ppn_tipe ?? ($order->ppn_nominal > 0 ? 'PPN_11' : 'NON_PPN'));
                $currentPajakId = old('pajak_id', $order->pajak_id ?? null);
                $currentPphId = old('pph_id', $order->pph_id ?? null);
            @endphp
            <div class="po-financial-card">
                <div style="font-size: 0.775rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; color: #475569; margin-bottom: 0.65rem;">
                    Ringkasan Finansial Dokumen
                </div>

                {{-- 1. Total Kuantitas --}}
                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">Total Kuantitas Pesanan:</span>
                    <strong style="color: #0f172a; font-family: monospace; font-size: 0.95rem;">
                        <span id="sideTotalQty">0</span> Karton
                    </strong>
                </div>

                {{-- 2. Subtotal Bruto --}}
                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">Subtotal Bruto:</span>
                    <span id="lblSubtotalBruto" style="font-weight: 700; font-family: monospace; font-size: 0.95rem; color: #1e293b;">Rp 0</span>
                </div>

                {{-- 3. Total Diskon Item --}}
                <div class="po-financial-row">
                    <span style="color: #64748b; font-weight: 600;">Total Diskon Item (-):</span>
                    <span id="lblTotalDiskon" style="font-weight: 700; font-family: monospace; color: #d97706;">- Rp 0</span>
                </div>

                {{-- 4. Potongan Harga (Rp) --}}
                <div class="po-financial-row" style="align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                        <span style="color: #64748b; font-weight: 600;">Potongan (-):</span>
                        <div style="display: inline-flex; align-items: center; gap: 2px;">
                            <input type="number" step="0.01" min="0" max="100" id="headerPotonganPersenInput" name="potongan_persen" value="{{ old('potongan_persen', 0) }}"
                                class="form-control" style="width: 54px; height: 28px; padding: 2px 5px; font-size: 0.78rem; text-align: right; font-weight: 700;"
                                title="Persentase potongan terhadap subtotal netto">
                            <span style="font-size: 0.75rem; color: #64748b; font-weight: 700;">%</span>
                        </div>
                        <input type="number" step="any" min="0" name="potongan_nominal" id="headerPotonganInput" value="{{ old('potongan_nominal', $headerPotonganOnly) }}"
                            class="form-control" style="width: 96px; height: 28px; padding: 2px 6px; font-size: 0.8rem; text-align: right; font-weight: 700;"
                            placeholder="Rp 0">
                    </div>
                    <span id="sideTotalPotongan" style="font-weight: 700; font-family: monospace; color: #dc2626;">- Rp 0</span>
                </div>

                {{-- 5. DPP (Netto) --}}
                <div class="po-financial-row" style="border-top: 1.5px dashed #cbd5e1; padding-top: 0.45rem; margin-top: 0.2rem;">
                    <span style="color: #475569; font-weight: 700;">DPP (Netto):</span>
                    <span id="lblDppNominal" style="font-weight: 700; font-family: monospace; color: #1e293b; font-size: 0.95rem;">Rp 0</span>
                </div>

                {{-- 6. Pajak (PPN) --}}
                <div class="po-financial-row" style="align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <span style="color: #64748b; font-weight: 600;">Pajak (PPN):</span>
                        <select id="global_pajak_id" name="pajak_id" class="form-control"
                            style="width: 148px; height: 28px; padding: 2px 6px; font-size: 0.775rem; font-weight: 700;"
                            onchange="onSoHeaderPajakChange(this)">
                            <option value="" data-tarif="0" data-sifat="TAMBAH">Tanpa PPN (0%)</option>
                            @foreach (($ppnList ?? collect()) as $pjk)
                                @php
                                    $isPjkSelected = ($currentPajakId == $pjk->pajak_id) || (empty($currentPajakId) && $currentPpnTipe === 'PPN_11' && (float) $pjk->tarif_persen == 11);
                                @endphp
                                <option value="{{ $pjk->pajak_id }}" data-tarif="{{ (float) $pjk->tarif_persen }}"
                                    data-sifat="{{ $pjk->sifat_pajak }}" {{ $isPjkSelected ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} (+{{ (float) $pjk->tarif_persen }}%)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <span id="lblTotalPpn" style="font-weight: 700; font-family: monospace; color: #0f172a;">+ Rp 0</span>
                </div>

                {{-- 7. Pajak PPh (-) --}}
                <div class="po-financial-row" style="align-items: center;">
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <span style="color: #64748b; font-weight: 600;">Pajak PPh (-):</span>
                        <select id="global_pph_id" name="pph_id" class="form-control"
                            style="width: 148px; height: 28px; padding: 2px 6px; font-size: 0.775rem; font-weight: 700;"
                            onchange="onSoHeaderPajakChange(this)">
                            <option value="" data-tarif="0" data-sifat="POTONG">Tanpa PPh (0%)</option>
                            @foreach (($pphList ?? collect()) as $pjk)
                                @php
                                    $isPphSelected = ($currentPphId == $pjk->pajak_id);
                                @endphp
                                <option value="{{ $pjk->pajak_id }}" data-tarif="{{ (float) $pjk->tarif_persen }}"
                                    data-sifat="{{ $pjk->sifat_pajak }}" {{ $isPphSelected ? 'selected' : '' }}>
                                    {{ $pjk->pajak_cd }} (-{{ (float) $pjk->tarif_persen }}%)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <span id="lblTotalPph" style="font-weight: 700; font-family: monospace; color: #92400e;">- Rp 0</span>
                </div>

                {{-- 8. Grand Total Emphasized Box --}}
                <div class="po-grand-total-box">
                    <div>
                        <span style="font-size: 0.725rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; display: block;">
                            TOTAL TAGIHAN SO:
                        </span>
                        <span style="font-size: 0.7rem; color: #64748b;">Termasuk Pajak &amp; Potongan</span>
                    </div>
                    <div class="po-grand-total-val" id="lblTotalTagihan">
                        Rp 0
                    </div>
                </div>

                {{-- Soft Guardrail Warning: Harga di Bawah HPP (Non-Blocking) --}}
                <div id="soBelowHppBanner" style="display: none; align-items: flex-start; gap: 0.65rem; padding: 0.75rem 0.9rem; margin-bottom: 0.85rem; background: #fef2f2; border: 1px solid #fecaca; border-left: 3px solid #dc2626; border-radius: 10px; color: #991b1b;">
                    <svg width="17" height="17" fill="none" stroke="#dc2626" viewBox="0 0 24 24" aria-hidden="true" style="flex-shrink: 0; margin-top: 1px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    <div style="font-size: 0.78rem; line-height: 1.45;">
                        <div style="font-weight: 700; color: #7f1d1d;">
                            Perhatian: <span class="hpp-alert-count">0</span> item di bawah standar HPP
                        </div>
                        <div style="color: #991b1b; margin-top: 2px;">
                            Harga jual pada baris bertanda merah berada di bawah standar HPP. PO tetap dapat dilanjutkan dan akan tercatat otomatis untuk tinjauan pimpinan.
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="po-action-bar">
                    <a href="{{ route('penjualan.so.show', $order->so_id) }}" class="btn-dock-cancel">
                        Batal
                    </a>
                    <button type="submit" id="btnSubmitPo" class="btn-dock-submit">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                        <span>Perbarui PO Penjualan</span>
                    </button>
                </div>
            </div>
        </div>

    </form>
</div>
@include('penjualan.partials.modal-confirm-submit')
@endsection

@push('scripts')
    @php
        $existingItems = $order->details->map(function($d) {
            return [
                'barang_id' => $d->barang_id,
                'pesan_qty' => (float)$d->pesan_qty,
                'kirim_qty' => (float)$d->kirim_qty,
                'satuan' => $d->satuan ?: ($d->barang?->satuanDasar?->satuan_nm ?? 'Karton'),
                'harga_satuan' => (float)$d->harga_satuan,
                'diskon_persen' => (float)$d->diskon_persen,
                'potongan_nominal' => (float)$d->potongan_nominal,
                'ppn_tipe' => $d->ppn_tipe,
                'catatan_txt' => $d->catatan_txt
            ];
        });
    @endphp
    <script>
        window.soConfig = {
            barangs: @json($barangs),
            stockMap: @json($stockMap ?? []),
            existingItems: @json($existingItems),
            generateFakturUrl: '{{ route("penjualan.so.ajax.generate-faktur-no") }}',
            generateSoCodeUrl: '{{ route("ajax.generate_code") }}',
            topCheckUrl: '{{ route("penjualan.so.ajax.customer-top-check") }}'
        };
    </script>
    <script src="{{ asset('js/penjualan/so/so-form.js') }}?v={{ filemtime(public_path('js/penjualan/so/so-form.js')) }}"></script>
    <script>
        document.getElementById('so_tgl')?.addEventListener('change', function() {
            const dateVal = this.value;
            if (!dateVal) return;
            fetch(`{{ route('ajax.generate_code') }}?type=so&date=${dateVal}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.code) {
                        document.getElementById('so_no').value = data.code;
                    }
                })
                .catch(err => console.error('Error generating SO code:', err));
        });
    </script>
@endpush