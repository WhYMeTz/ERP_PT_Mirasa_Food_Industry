@extends('layouts.app')

@section('title', 'Modul Pengemasan & HPP Barang Jadi (Packaging) - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-index.css') }}?v={{ filemtime(public_path('css/produksi/produksi-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/packaging/packaging-index.css') }}?v={{ filemtime(public_path('css/produksi/packaging/packaging-index.css')) }}">
    <style>
        .pck-metrics-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 1024px) {
            .pck-metrics-grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 560px) {
            .pck-metrics-grid-4 {
                grid-template-columns: 1fr;
            }
        }
        .pck-fs-chip {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .pck-fs-chip.ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .pck-fs-chip.empty { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }
        .pck-fs-chip.amber { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    </style>
@endpush

@section('content')
<div class="packaging-index-container">
    {{-- Header Halaman (Seragam dengan Pencatatan Hasil Produksi) --}}
    <div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Produksi</div>
            <h1 style="font-size: 1.625rem; font-weight: 700; color: #0f172a; margin: 0; letter-spacing: -0.025em; line-height: 1.25;">
                Riwayat Pengemasan Barang Jadi (FG)
            </h1>
            <p style="margin: 0.35rem 0 0 0; font-size: 0.8125rem; color: #64748b; line-height: 1.45;">
                Monitoring hasil pengemasan (FG) dari Form Packaging, verifikasi penerimaan gudang, dan histori konversi WIP.
            </p>
        </div>

        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            @if(($activeTab ?? 'riwayat') === 'riwayat')
                <a id="btnExportPackagingExcel"
                   href="{{ route('produksi.packaging.export-excel', request()->all()) }}"
                   class="btn-pill-outline"
                   title="Download data riwayat pengemasan format Excel (.xlsx)">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Export Excel</span>
                </a>

                @if(Auth::user()->canCreateProduksi() || Auth::user()->canCreatePackaging())
                    <button type="button"
                            onclick="document.getElementById('modal-import-packaging').style.display='flex'"
                            class="btn-pill-outline"
                            title="Import data riwayat pengemasan dari berkas Excel">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Import Excel</span>
                    </button>
                @endif
            @endif
        </div>
    </div>

    @php
        $tabPabrikParam = (($pabrikFilter ?? 'ALL') !== 'ALL') ? ['pabrik' => $pabrikFilter] : [];
    @endphp

@if(($activeTab ?? 'riwayat') === 'floor_stock')
    @php
        $fsMetrics = $floorStockData['metrics'] ?? ['active_material_items' => 0, 'total_material_items' => 0, 'active_pack_items' => 0, 'total_pack_saldo' => 0, 'total_logs' => 0];
        $fsMaterials = $floorStockData['materials'] ?? collect();
        $fsPacks = $floorStockData['packBuffers'] ?? collect();
    @endphp

    {{-- 4 KARTU METRIK BUFFER RUANG KEMAS (STANDAR PEMAKAIAN BAHAN / HASIL PRODUKSI) --}}
    <div class="pck-metrics-grid-4">
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="prd-metric-label">Bahan Kemas / Bumbu Aktif</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format((int) $fsMetrics['active_material_items'], 0, ',', '.') }}
                <span class="prd-metric-unit">Item</span>
            </div>
            <div class="prd-metric-footer">Dari {{ number_format((int) $fsMetrics['total_material_items'], 0, ',', '.') }} item BPPB pernah masuk ruang kemas</div>
        </div>

        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    </span>
                    <span class="prd-metric-label">Sisa Pack Eceran (FG)</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format((float) $fsMetrics['total_pack_saldo'], 0, ',', '.') }}
                <span class="prd-metric-unit">Pack</span>
            </div>
            <div class="prd-metric-footer">{{ number_format((int) $fsMetrics['active_pack_items'], 0, ',', '.') }} produk FG memiliki sisa belum utuh 1 karton</div>
        </div>

        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                    <span class="prd-metric-label">Total Item Terpantau</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format((int) ($fsMetrics['total_material_items'] + $fsPacks->count()), 0, ',', '.') }}
                <span class="prd-metric-unit">Baris</span>
            </div>
            <div class="prd-metric-footer">Akumulasi bahan kemas/bumbu &amp; pack eceran</div>
        </div>

        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="prd-metric-label">Total Mutasi Tercatat</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format((int) $fsMetrics['total_logs'], 0, ',', '.') }}
                <span class="prd-metric-unit">Log</span>
            </div>
            <div class="prd-metric-footer">Masuk dari BPPB, pemakaian packing &amp; pembatalan</div>
        </div>
    </div>

    {{-- CONTROL BAR & FILTER FLOOR STOCK (SWITCHER DI BAWAH KPI) --}}
    <div class="card" style="margin-bottom: 1.25rem;">
        <div class="po-control-bar">
            <div class="po-tabs-row">
                <div class="po-status-pills" role="tablist">
                    <a href="{{ route('produksi.packaging.index', $tabPabrikParam) }}" class="po-status-tab">
                        <span>Riwayat Pengemasan</span>
                        <span class="badge-count">{{ number_format((int) ($statusCounts['ALL'] ?? 0), 0, ',', '.') }}</span>
                    </a>
                    <a href="{{ route('produksi.packaging.index', array_merge(['tab' => 'floor_stock'], $tabPabrikParam)) }}" class="po-status-tab active">
                        <span>Buffer Ruang Kemas</span>
                        <span class="badge-count">{{ number_format((int) ($floorStockBadgeCount ?? 0), 0, ',', '.') }}</span>
                    </a>
                </div>
            </div>
            <form id="floorStockFilterForm" method="GET" action="{{ route('produksi.packaging.index') }}" class="po-filter-form" style="width: 100%;">
                <input type="hidden" name="tab" value="floor_stock">

                <div class="po-search-wrapper" style="flex: 1; min-width: 220px;">
                    <span class="po-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           id="fsSearchInput"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari kode/nama bahan, batch, produk FG, atau no. dokumen..."
                           class="po-search-input"
                           oninput="clearTimeout(window.__fsSearchTmr); window.__fsSearchTmr = setTimeout(() => this.form.submit(), 400);">
                </div>

                <select name="pabrik" class="po-select-control" onchange="this.form.submit()" aria-label="Filter lokasi pabrik" title="Lokasi / Entitas Pabrik">
                    <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi</option>
                    @foreach(($entitasOptions ?? []) as $ent)
                        <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                            {{ $ent['label'] }}
                        </option>
                    @endforeach
                </select>

                <select name="saldo_status" class="po-select-control" onchange="this.form.submit()" aria-label="Filter status saldo">
                    <option value="" {{ ($saldoStatus ?? '') === '' || ($saldoStatus ?? '') === 'ADA' ? 'selected' : '' }}>Masih Ada Sisa</option>
                    <option value="ALL" {{ ($saldoStatus ?? '') === 'ALL' ? 'selected' : '' }}>Semua Saldo</option>
                    <option value="HABIS" {{ ($saldoStatus ?? '') === 'HABIS' ? 'selected' : '' }}>Sudah Habis</option>
                </select>

                <div class="po-date-range-group" title="Rentang Tanggal BPPB / Aktivitas Terakhir">
                    <input type="date" name="tgl_dari" id="fsFilterTglDari" class="po-date-input" value="{{ $filters['tgl_dari'] ?? '' }}" onchange="this.form.submit()" title="Tanggal Dari" aria-label="Tanggal Dari">
                    <span class="po-date-sep">s/d</span>
                    <input type="date" name="tgl_sampai" id="fsFilterTglSampai" class="po-date-input" value="{{ $filters['tgl_sampai'] ?? '' }}" onchange="this.form.submit()" title="Tanggal Sampai" aria-label="Tanggal Sampai">
                </div>

                <x-btn-reset :href="route('produksi.packaging.index', ['tab' => 'floor_stock'])" auto-hide />
            </form>
        </div>
    </div>

    {{-- TABEL 1: SISA BAHAN KEMAS & BUMBU DI RUANG KEMAS (BPPB) --}}
    <div class="card" style="margin-bottom: 1.5rem; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 8px;">
        <div style="padding: 0.9rem 1.25rem; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <div>
                <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">1. Sisa Bahan Kemas &amp; Bumbu di Ruang Kemas (Sisa BPPB)</div>
                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">Saldo fisik plastik, bumbu tabur, karton, dan lakban yang sudah keluar dari gudang via BPPB dan siap dipakai lintas shift.</div>
            </div>
            <span class="pck-fs-chip ok">{{ $fsMaterials->filter(fn($m) => $m['saldo'] > 0.0001)->count() }} Item Tersisa</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse; margin: 0; font-size: 0.85rem;">
                <thead style="background: #f8fafc; color: #475569; font-weight: 700; border-bottom: 1px solid #e2e8f0;">
                    <tr>
                        <th style="padding: 0.7rem 0.75rem; width: 48px; text-align: center;">NO</th>
                        <th style="padding: 0.7rem 1rem; text-align: left;">KODE &amp; NAMA BAHAN</th>
                        <th style="padding: 0.7rem 1rem; text-align: left;">NO. BATCH &amp; EXP</th>
                        <th style="padding: 0.7rem 1rem; text-align: right;">SALDO RUANG KEMAS</th>
                        <th style="padding: 0.7rem 1rem; text-align: center;">SATUAN</th>
                        <th style="padding: 0.7rem 1rem; text-align: left;">ASAL BPPB &amp; UMUR SISA</th>
                        <th style="padding: 0.7rem 1rem; text-align: left;">AKTIVITAS TERAKHIR</th>
                        <th style="padding: 0.7rem 1rem; text-align: center;">STATUS</th>
                        <th style="padding: 0.7rem 1rem; text-align: center; width: 100px; white-space: nowrap;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($fsMaterials as $mIdx => $mat)
                        @php
                            $hasSaldo = $mat['saldo'] > 0.0001;
                            $fmtSaldo = rtrim(rtrim(number_format((float) $mat['saldo'], 2, ',', '.'), '0'), ',') ?: '0';
                            $umurHari = $mat['umur_hari'] ?? null;
                            $umurLabel = $umurHari === null ? null : ($umurHari === 0 ? 'Hari ini' : ($umurHari . ' hari'));
                        @endphp
                        <tr style="background: {{ $mIdx % 2 === 1 ? '#f8fafc' : '#ffffff' }}; border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.7rem 0.75rem; text-align: center; color: #64748b;">{{ $mIdx + 1 }}</td>
                            <td style="padding: 0.7rem 1rem;">
                                @php $matEntCd = $mat['entity_cd'] ?? 'MFI'; @endphp
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <span style="font-weight: 700; color: #0f172a;">{{ $mat['barang_nm'] }}</span>
                                    <span style="font-size: 0.66rem; padding: 1px 5px; border-radius: 4px; font-weight: 700; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;" title="{{ $mat['gudang_nm'] ?? $matEntCd }}">{{ $matEntCd }}</span>
                                </div>
                                <div style="font-size: 0.73rem; color: #64748b;">
                                    <span style="font-family: monospace;">{{ $mat['barang_cd'] }}</span>
                                    &bull; {{ $mat['kategori_nm'] }}
                                </div>
                            </td>
                            <td style="padding: 0.7rem 1rem;">
                                <div style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; font-size: 0.8rem; color: #0f172a;">
                                    {{ $mat['batch_no'] ?? '-' }}
                                </div>
                                @if(!empty($mat['expired_tgl']))
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">Exp: {{ $mat['expired_tgl'] }}</div>
                                @endif
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: right; font-weight: 800; font-size: 0.92rem; color: {{ $hasSaldo ? '#0f172a' : '#94a3b8' }}; font-variant-numeric: tabular-nums;">
                                {{ $fmtSaldo }}
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: center; font-weight: 600; color: #475569;">{{ $mat['satuan'] }}</td>
                            <td style="padding: 0.7rem 1rem;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; font-size: 0.78rem; font-weight: 600; color: #334155;">
                                    <span>Sejak {{ $mat['origin_tgl'] ?? '-' }}</span>
                                    @if($umurLabel)
                                        <span style="font-size: 0.68rem; font-weight: 700; padding: 1px 6px; border-radius: 9999px; {{ $umurHari >= 7 ? 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;' : 'background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;' }}">
                                            {{ $umurLabel }}
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                    @if(!empty($mat['origin_ref_url']))
                                        <a href="{{ $mat['origin_ref_url'] }}" style="color: #0284c7; font-weight: 600; text-decoration: none; font-family: monospace;">{{ $mat['origin_ref_no'] }}</a>
                                    @else
                                        <span style="font-family: monospace;">{{ $mat['origin_ref_no'] ?? '-' }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="padding: 0.7rem 1rem;">
                                <div style="font-size: 0.78rem; font-weight: 600; color: #334155;">{{ $mat['last_tgl'] }} &bull; {{ $mat['last_tipe'] }}</div>
                                <div style="font-size: 0.72rem; color: #64748b;">
                                    @if($mat['last_ref_url'])
                                        <a href="{{ $mat['last_ref_url'] }}" style="color: #0284c7; font-weight: 600; text-decoration: none; font-family: monospace;">{{ $mat['last_ref_no'] }}</a>
                                    @else
                                        {{ $mat['last_ref_no'] }}
                                    @endif
                                </div>
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: center;">
                                <span class="pck-fs-chip {{ $hasSaldo ? 'ok' : 'empty' }}">
                                    {{ $hasSaldo ? 'Ada Sisa' : 'Habis' }}
                                </span>
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: center; white-space: nowrap;">
                                @php $fsMenuId = 'fs-mat-aksi-' . $mIdx . '-' . $mat['barang_id']; @endphp
                                <div class="action-dropdown-wrapper" style="display: inline-block; position: relative;">
                                    <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $fsMenuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $fsMenuId }}" class="action-dropdown-menu">
                                        <a href="{{ route('produksi.packaging.floor-stock-ledger', array_filter(['jenis' => 'material', 'barang_id' => $mat['barang_id'], 'batch_no' => $mat['batch_no'] ?? null, 'pabrik' => $mat['entity_cd'] ?? 'MFI'])) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>Kartu Stok</span>
                                        </a>
                                        @if($hasSaldo && (Auth::user()?->canCreatePackaging() || Auth::user()?->canCreateProduksi() || Auth::user()?->canVerifyProduksi()))
                                            <div class="action-dropdown-divider"></div>
                                            <button type="button"
                                                    class="action-dropdown-item"
                                                    onclick="openModalDisposeSisa({{ $mat['barang_id'] }}, '{{ addslashes($mat['barang_nm']) }}', '{{ $mat['entity_cd'] ?? 'MFI' }}', {{ (float) $mat['saldo'] }}, '{{ addslashes($mat['satuan']) }}', '{{ addslashes($mat['batch_no'] ?? '') }}', '{{ $mat['origin_pakai_id'] ?? '' }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                <span>Tindak Lanjut Sisa</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 2.25rem 1rem; color: #94a3b8;">
                                Belum ada catatan sisa bahan kemas / bumbu di ruang kemas untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- TABEL 2: SISA ECERAN PACK PER PRODUK JADI (FG) --}}
    <div class="card" style="margin-bottom: 1.5rem; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 8px;">
        <div style="padding: 0.9rem 1.25rem; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <div>
                <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">2. Sisa Eceran Pack per Produk Jadi (FG)</div>
                <div style="font-size: 0.76rem; color: #64748b; margin-top: 2px;">Bungkus eceran di luar karton utuh yang disimpan di ruang kemas untuk digabungkan ke target karton pada pengemasan berikutnya.</div>
            </div>
            <span class="pck-fs-chip amber">{{ $fsPacks->filter(fn($p) => $p['saldo_pack'] > 0.0001)->count() }} Produk Ada Sisa</span>
        </div>
        <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse; margin: 0; font-size: 0.85rem;">
                <thead style="background: #f8fafc; color: #475569; font-weight: 700; border-bottom: 1px solid #e2e8f0;">
                    <tr>
                        <th style="padding: 0.7rem 0.75rem; width: 48px; text-align: center;">NO</th>
                        <th style="padding: 0.7rem 1rem; text-align: left;">KODE &amp; PRODUK JADI (FG)</th>
                        <th style="padding: 0.7rem 1rem; text-align: center;">ISI / KARTON</th>
                        <th style="padding: 0.7rem 1rem; text-align: right;">SALDO SISA PACK</th>
                        <th style="padding: 0.7rem 1rem; text-align: left;">DOKUMEN &amp; SHIFT TERAKHIR</th>
                        <th style="padding: 0.7rem 1rem; text-align: center;">STATUS</th>
                        <th style="padding: 0.7rem 1rem; text-align: center; width: 140px;">KARTU STOK</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($fsPacks as $pIdx => $pk)
                        @php
                            $hasPack = $pk['saldo_pack'] > 0.0001;
                            $fmtPack = rtrim(rtrim(number_format((float) $pk['saldo_pack'], 2, ',', '.'), '0'), ',') ?: '0';
                        @endphp
                        <tr style="background: {{ $pIdx % 2 === 1 ? '#f8fafc' : '#ffffff' }}; border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.7rem 0.75rem; text-align: center; color: #64748b;">{{ $pIdx + 1 }}</td>
                            <td style="padding: 0.7rem 1rem;">
                                @php
                                    $pkEntCd = $pk['entity_cd'] ?? 'MFI';
                                    $pkEntStyle = $pkEntCd === 'BMB'
                                        ? 'background: #ede9fe; color: #6d28d9; border: 1px solid #c4b5fd;'
                                        : ($pkEntCd === 'MFI'
                                            ? 'background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc;'
                                            : 'background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;');
                                @endphp
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <span style="font-weight: 700; color: #0f172a;">{{ $pk['barang_nm'] }}</span>
                                    <span style="font-size: 0.66rem; padding: 1px 5px; border-radius: 4px; font-weight: 800; {{ $pkEntStyle }}" title="{{ $pk['gudang_nm'] ?? $pkEntCd }}">{{ $pkEntCd }}</span>
                                </div>
                                <div style="font-size: 0.73rem; color: #64748b; font-family: monospace;">{{ $pk['barang_cd'] }}</div>
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: center; color: #475569;">
                                {{ $pk['isi_per_karton'] > 0 ? ($pk['isi_per_karton'] . ' Pcs') : '-' }}
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: right; font-weight: 800; font-size: 0.92rem; color: {{ $hasPack ? '#b45309' : '#94a3b8' }}; font-variant-numeric: tabular-nums;">
                                {{ $fmtPack }} Pack
                            </td>
                            <td style="padding: 0.7rem 1rem;">
                                <div style="font-size: 0.78rem; font-weight: 600; color: #334155;">{{ $pk['last_tgl'] }} &bull; Shift {{ $pk['last_shift'] }}</div>
                                <div style="font-size: 0.72rem; color: #64748b;">
                                    @if($pk['last_ref_url'])
                                        <a href="{{ $pk['last_ref_url'] }}" style="color: #0284c7; font-weight: 600; text-decoration: none;">{{ $pk['last_ref_no'] }}</a>
                                    @else
                                        {{ $pk['last_ref_no'] }}
                                    @endif
                                </div>
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: center;">
                                <span class="pck-fs-chip {{ $hasPack ? 'amber' : 'empty' }}">
                                    {{ $hasPack ? 'Menunggu Gabung' : 'Habis' }}
                                </span>
                            </td>
                            <td style="padding: 0.7rem 1rem; text-align: center;">
                                <a href="{{ route('produksi.packaging.floor-stock-ledger', ['jenis' => 'pack', 'barang_id' => $pk['barang_jadi_id'], 'pabrik' => $pk['entity_cd'] ?? 'MFI']) }}"
                                   class="btn-action-trigger"
                                   style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                                    <span>Kartu Stok</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2.25rem 1rem; color: #94a3b8;">
                                Belum ada catatan sisa pack eceran di ruang kemas untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@else
    {{-- 4 KARTU METRIK EKSEKUTIF (100% SERAGAM DENGAN HASIL PRODUKSI & PEMAKAIAN BAHAN) --}}
    <div class="pck-metrics-grid-4" id="packagingMetricGrid">
        {{-- METRIK 1: TOTAL DOKUMEN --}}
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="prd-metric-label">Total Dokumen</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format($metrics['total_dokumen'], 0, ',', '.') }}
            </div>
            <div class="prd-metric-footer">Siklus pengemasan tercatat</div>
        </div>

        {{-- METRIK 2: HASIL KEMAS FINISH GOOD --}}
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="prd-metric-label">Hasil Kemas (FG)</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format($metrics['total_karton'], 0, ',', '.') }}
                <span class="prd-metric-unit">Karton</span>
            </div>
            <div class="prd-metric-footer">Siap jual di gudang barang jadi</div>
        </div>

        {{-- METRIK 3: TOTAL CURAH (WIP) TERPAKAI --}}
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                    </span>
                    <span class="prd-metric-label">Curah WIP Terpakai</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format($metrics['total_wip_kg'] ?? 0, 1, ',', '.') }}
                <span class="prd-metric-unit">Kg</span>
            </div>
            <div class="prd-metric-footer">Keripik curah terkonversi</div>
        </div>

        {{-- METRIK 4: TOTAL HASIL ECERAN (PCS) --}}
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    </span>
                    <span class="prd-metric-label">Hasil Kemas (Eceran)</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format($metrics['total_pcs'] ?? 0, 0, ',', '.') }}
                <span class="prd-metric-unit">Pcs</span>
            </div>
            <div class="prd-metric-footer">Akumulasi unit pack kecil</div>
        </div>
    </div>

    {{-- Filter Toolbar (PO-Style Status Pills + Live Smart Search + Rentang Tanggal — Seragam dengan Hasil Produksi) --}}
    @php
        $sc = $statusCounts ?? ['ALL' => 0, 'PENDING_VERIF' => 0, 'POSTED' => 0, 'VOID' => 0];
        $curStatus = $filters['status_cd'] ?? '';
        $todayStr = date('Y-m-d');
        $sevenDaysAgoStr = date('Y-m-d', strtotime('-6 days'));
        $monthStartStr = date('Y-m-01');
        $monthEndStr = date('Y-m-t');
        $fDari = $filters['tgl_dari'] ?? '';
        $fSampai = $filters['tgl_sampai'] ?? '';
        $curPeriode = 'all';
        if ($fDari === $todayStr && $fSampai === $todayStr) {
            $curPeriode = 'today';
        } elseif ($fDari === $sevenDaysAgoStr && $fSampai === $todayStr) {
            $curPeriode = '7d';
        } elseif ($fDari === $monthStartStr && $fSampai === $monthEndStr) {
            $curPeriode = 'month';
        } elseif ($fDari !== '' || $fSampai !== '') {
            $curPeriode = 'custom';
        }
        $baseStatusQuery = array_filter([
            'search'     => $filters['search'] ?? null,
            'pabrik'     => (($pabrikFilter ?? 'ALL') !== 'ALL') ? $pabrikFilter : null,
            'tgl_dari'   => $fDari ?: null,
            'tgl_sampai' => $fSampai ?: null,
        ]);
    @endphp
    <div class="card" style="margin-bottom: 1.25rem; overflow: visible;">
        <div class="po-control-bar" style="overflow: visible;">
            {{-- Switcher Utama (Kiri) & Status Pills (Kanan) — Semua di Bawah KPI --}}
            <div class="po-tabs-row" style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <div class="po-status-pills" role="tablist">
                    <a href="{{ route('produksi.packaging.index', $tabPabrikParam) }}" class="po-status-tab active">
                        <span>Riwayat Pengemasan</span>
                        <span class="badge-count">{{ number_format((int) ($statusCounts['ALL'] ?? 0), 0, ',', '.') }}</span>
                    </a>
                    <a href="{{ route('produksi.packaging.index', array_merge(['tab' => 'floor_stock'], $tabPabrikParam)) }}" class="po-status-tab">
                        <span>Buffer Ruang Kemas</span>
                        <span class="badge-count">{{ number_format((int) ($floorStockBadgeCount ?? 0), 0, ',', '.') }}</span>
                    </a>
                </div>

                <div class="po-status-pills" id="packagingStatusPills">
                    @foreach([
                        ['key' => '',              'label' => 'Semua',            'count' => $sc['ALL'] ?? 0,           'badgeClass' => ''],
                        ['key' => 'PENDING_VERIF', 'label' => 'Belum Verifikasi', 'count' => $sc['PENDING_VERIF'] ?? 0, 'badgeClass' => (($sc['PENDING_VERIF'] ?? 0) > 0 ? 'badge-amber-alert' : 'badge-amber')],
                        ['key' => 'POSTED',        'label' => 'Terverifikasi',    'count' => $sc['POSTED'] ?? 0,        'badgeClass' => ''],
                    ] as $stPill)
                        @php
                            $isStActive = $curStatus === $stPill['key'];
                            $pillParams = $stPill['key'] === '' ? $baseStatusQuery : array_merge($baseStatusQuery, ['status_cd' => $stPill['key']]);
                        @endphp
                        <a href="{{ route('produksi.packaging.index', $pillParams) }}"
                           class="po-status-tab {{ $isStActive ? 'active' : '' }}">
                            <span>{{ $stPill['label'] }}</span>
                            <span class="badge-count {{ $stPill['badgeClass'] }}">{{ number_format((int) $stPill['count'], 0, ',', '.') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Filter Form Row --}}
            <form method="GET" action="{{ route('produksi.packaging.index') }}" id="packagingFilterForm" class="po-filter-form">
                <input type="hidden" id="pckFilterStatus" name="status_cd" value="{{ $curStatus }}">

                <div class="po-search-wrapper pck-smart-search-wrap" style="position: relative;">
                    <span class="po-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           id="pckSmartSearchInput"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           autocomplete="off"
                           placeholder="Cari No. PCK, Batch, Produk FG, WIP, atau SPK..."
                           class="po-search-input">
                    <div id="pckSmartSearchList" style="display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 3px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 12px 24px rgba(15, 23, 42, 0.14); max-height: 240px; overflow-y: auto; z-index: 60;"></div>
                </div>

                <select name="pabrik" id="pckFilterPabrik" class="po-select-control" title="Lokasi / Entitas Pabrik">
                    <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi</option>
                    @foreach(($entitasOptions ?? []) as $ent)
                        <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                            {{ $ent['label'] }}
                        </option>
                    @endforeach
                </select>

                <select class="po-select-control" id="pckQuickPeriode" onchange="applyPackagingQuickPeriode(this.value)" title="Periode Cepat">
                    <option value="all" {{ $curPeriode === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="today" {{ $curPeriode === 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="7d" {{ $curPeriode === '7d' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    <option value="month" {{ $curPeriode === 'month' ? 'selected' : '' }}>Bulan Ini</option>
                    @if($curPeriode === 'custom')
                        <option value="custom" selected>Rentang Kustom</option>
                    @endif
                </select>

                <div class="po-date-range-group" title="Rentang Tanggal Pengemasan">
                    <input type="date" name="tgl_dari" id="pckFilterTglDari" class="po-date-input" value="{{ $fDari }}" title="Tanggal Dari" aria-label="Tanggal Dari">
                    <span class="po-date-sep">s/d</span>
                    <input type="date" name="tgl_sampai" id="pckFilterTglSampai" class="po-date-input" value="{{ $fSampai }}" title="Tanggal Sampai" aria-label="Tanggal Sampai">
                </div>

                <x-btn-reset :href="route('produksi.packaging.index')" auto-hide />
            </form>
        </div>
    </div>

    {{-- TABEL DATA HASIL PENGEMASAN (IDENTIK DENGAN TABEL HASIL PRODUKSI) --}}
    <div id="packagingTableWrapper" class="card" style="margin-bottom: 1.5rem; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 8px;">
        <div style="overflow-x: auto;">
            <table class="table" style="width: 100%; border-collapse: collapse; margin: 0; font-size: 0.85rem;">
                <thead style="background: #f8fafc; color: #475569; font-weight: 700; border-bottom: 1px solid #e2e8f0; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">
                    <tr>
                        <th style="padding: 0.75rem 0.65rem; width: 46px; text-align: center;">No</th>
                        <th style="padding: 0.75rem 0.9rem; min-width: 175px; text-align: left;">Nomor Pengemasan</th>
                        <th style="padding: 0.75rem 0.9rem; min-width: 195px; text-align: left;">Produk Jadi (FG)</th>
                        <th style="padding: 0.75rem 0.9rem; min-width: 245px; text-align: left;">Bahan WIP &amp; Bumbu</th>
                        <th style="padding: 0.75rem 0.9rem; width: 118px; text-align: right;">Setor</th>
                        <th style="padding: 0.75rem 0.9rem; width: 122px; text-align: right;">Terima</th>
                        <th style="padding: 0.75rem 0.75rem; width: 165px; text-align: center;">Status</th>
                        <th style="padding: 0.75rem 0.9rem; text-align: center; width: 88px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dataList as $index => $row)
                        @php
                            $menuId = 'actionMenu_' . $row->pack_id;
                            $isEven = ($index % 2 === 1);
                            $rowBg = $isEven ? '#f8fafc' : '#ffffff';
                            $wipList = $row->details->filter(fn($d) => strtoupper((string) $d->kategori_bahan) === 'WIP')->values();
                            $bumbuList = $row->details->filter(fn($d) => strtoupper((string) $d->kategori_bahan) === 'BUMBU' && (float) $d->qty_aktual > 0)->values();
                            $isFinal = $row->isHppFinal();
                            $rowEntityCd = \App\Models\MasterData\MstGudang::resolvePackagingEntityCode($row);
                            $rowEntityNm = collect($entitasOptions ?? [])->firstWhere('code', $rowEntityCd)['name'] ?? ($row->gudang?->gudang_nm ?? $rowEntityCd);
                            $primaryWip = $wipList->first();
                            $wipTooltip = $wipList->map(function ($w) {
                                $nm = $w->barang?->barang_nm ?? 'WIP Curah';
                                $qty = number_format((float) $w->qty_aktual, 1, ',', '.') . ' kg';
                                return $nm . ' (' . $qty . ')' . ($w->batch_no ? ' [' . $w->batch_no . ']' : '');
                            })->implode(' | ');
                            $bumbuSummary = $bumbuList->map(function ($b) {
                                return ($b->barang?->barang_nm ?? 'Bumbu') . ' (' . number_format((float) $b->qty_aktual, 1, ',', '.') . ' kg)';
                            })->implode(', ');
                            $setorSubParts = [];
                            if ((float) $row->hasil_pcs_qty > 0) {
                                $setorSubParts[] = number_format((float) $row->hasil_pcs_qty, 0, ',', '.') . ' Pcs';
                            }
                            if ((float) $row->hasil_pack_qty > 0) {
                                $setorSubParts[] = '+' . number_format((float) $row->hasil_pack_qty, 0, ',', '.') . ' Pack Sisa';
                            }
                            if ((float) $row->tarik_pack_lalu_qty > 0) {
                                $setorSubParts[] = 'Pakai ' . number_format((float) $row->tarik_pack_lalu_qty, 0, ',', '.') . ' Pack lalu';
                            }
                        @endphp
                        <tr class="prod-main-row" style="background: {{ $rowBg }}; border-bottom: 1px solid #e2e8f0; transition: background 0.15s ease;">
                            {{-- 1. No --}}
                            <td style="padding: 0.7rem 0.65rem; text-align: center; color: #64748b; font-size: 0.82rem; vertical-align: middle;">
                                {{ $dataList->firstItem() + $index }}
                            </td>

                            {{-- 2. Dokumen (Maks 2 Baris) --}}
                            <td style="padding: 0.7rem 0.9rem; vertical-align: middle;">
                                <div>
                                    <a href="{{ route('produksi.packaging.show', $row->pack_id) }}"
                                       style="font-weight: 700; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.84rem; color: {{ $row->status_cd === 'VOID' ? '#94a3b8; text-decoration: line-through;' : '#0f172a; text-decoration: none;' }}">
                                        {{ $row->pack_no }}
                                    </a>
                                </div>
                                <div style="margin-top: 2px; font-size: 0.74rem; color: #64748b; white-space: nowrap;" title="{{ $rowEntityNm }}">
                                    <span>{{ date('d/m/Y', strtotime($row->pack_tgl)) }}</span>
                                    @if($row->shift)
                                        <span>&bull; Shift {{ $row->shift }}</span>
                                    @endif
                                    @if($rowEntityCd)
                                        <span>&bull; {{ $rowEntityCd }}</span>
                                    @endif
                                </div>
                            </td>

                            {{-- 3. Produk Jadi (FG) (Maks 2 Baris) --}}
                            <td style="padding: 0.7rem 0.9rem; vertical-align: middle;" title="{{ $row->gudang?->gudang_nm ?? 'Gudang FG' }}">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.84rem; line-height: 1.3;">
                                    {{ $row->barangJadi?->barang_nm ?? '-' }}
                                </div>
                                <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px; white-space: nowrap;">
                                    <span>{{ $row->barangJadi?->barang_cd ?? '-' }}</span>
                                    @if($row->batch_no)
                                        <span>&bull; Batch <span style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: #334155;">{{ $row->batch_no }}</span></span>
                                    @endif
                                </div>
                            </td>

                            {{-- 4. Bahan WIP & Bumbu (Maks 2 Baris) --}}
                            <td style="padding: 0.7rem 0.9rem; vertical-align: middle;" title="{{ $wipTooltip }}">
                                <div style="font-size: 0.82rem; font-weight: 600; color: #0f172a; line-height: 1.3;">
                                    @if($primaryWip)
                                        <span>{{ $primaryWip->barang?->barang_nm ?? 'WIP Curah' }}</span>
                                        <span style="font-weight: 500; color: #475569;">({{ number_format((float) $primaryWip->qty_aktual, 1, ',', '.') }} kg)</span>
                                        @if($wipList->count() > 1)
                                            <span style="font-size: 0.72rem; font-weight: 600; color: #64748b;">+{{ $wipList->count() - 1 }} WIP</span>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8;">-</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px; line-height: 1.35;">
                                    @if($bumbuSummary !== '')
                                        <span style="color: #334155;">+ {{ $bumbuSummary }}</span>
                                        <span>&bull;</span>
                                    @endif
                                    @if($row->produksi)
                                        <a href="{{ route('produksi.show', $row->produksi->produksi_id) }}"
                                           style="color: #475569; text-decoration: none; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;"
                                           onmouseover="this.style.textDecoration='underline'; this.style.color='#0f172a';"
                                           onmouseout="this.style.textDecoration='none'; this.style.color='#475569';"
                                           title="Lihat Dokumen Hasil Masak Dapur">
                                            SPK {{ $row->produksi->produksi_no }}
                                        </a>
                                    @else
                                        <span>Konsumsi Gudang</span>
                                    @endif
                                </div>
                            </td>

                            {{-- 5. Setor Packing (Rata Kanan, Tanpa Noise 0 Pcs) --}}
                            <td style="padding: 0.7rem 0.9rem; text-align: right; vertical-align: middle; font-variant-numeric: tabular-nums;">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.86rem; white-space: nowrap;">
                                    {{ number_format((float) $row->hasil_karton_qty, 0, ',', '.') }} <span style="font-size: 0.72rem; font-weight: 600; color: #64748b;">Ktn</span>
                                </div>
                                @if(!empty($setorSubParts))
                                    <div style="font-size: 0.71rem; color: #64748b; margin-top: 2px; white-space: nowrap;">
                                        {{ implode(' • ', $setorSubParts) }}
                                    </div>
                                @endif
                            </td>

                            {{-- 6. Terima Gudang (Rata Kanan) --}}
                            <td style="padding: 0.7rem 0.9rem; text-align: right; vertical-align: middle; font-variant-numeric: tabular-nums;">
                                @if($row->status_cd === 'VOID')
                                    <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                @elseif($row->isVerified() && $row->qty_terima_gudang !== null)
                                    @php $selKtn = (float) ($row->selisih_karton ?? 0); @endphp
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.86rem; white-space: nowrap;">
                                        {{ number_format((float) $row->qty_terima_gudang, 0, ',', '.') }} <span style="font-size: 0.72rem; font-weight: 600; color: #64748b;">Ktn</span>
                                    </div>
                                    @if(abs($selKtn) > 0.0001)
                                        <div style="font-size: 0.71rem; font-weight: 700; color: {{ $selKtn < 0 ? '#dc2626' : '#334155' }}; margin-top: 2px; white-space: nowrap;">
                                            Selisih {{ $selKtn > 0 ? '+' : '' }}{{ number_format($selKtn, 0, ',', '.') }} Ktn
                                        </div>
                                    @else
                                        <div style="font-size: 0.71rem; font-weight: 600; color: #166534; margin-top: 2px;">
                                            Sesuai
                                        </div>
                                    @endif
                                @else
                                    <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">Menunggu</span>
                                @endif
                            </td>

                            {{-- 7. Status --}}
                            <td style="padding: 0.7rem 0.75rem; text-align: center; vertical-align: middle;">
                                @php
                                    $pckStatusUp = strtoupper((string) ($row->status_cd ?? ''));
                                    $pckVerifUp = strtoupper((string) ($row->verif_status ?? ''));
                                @endphp
                                @if(in_array($pckStatusUp, ['VOID', 'CANCELLED'], true))
                                    <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.72rem; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 0.18rem 0.6rem; border-radius: 9999px; font-weight: 700; white-space: nowrap;">
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #dc2626;"></span>
                                        <span>Dibatalkan</span>
                                    </span>
                                @else
                                    @php
                                        $ktnFmt = rtrim(rtrim(number_format((float) $row->hasil_karton_qty, 2, ',', '.'), '0'), ',') ?: '0';
                                        $stepSetorState = $pckStatusUp === 'DRAFT' ? 'active' : 'done';
                                        $isPckVerifiedFull = $pckStatusUp === 'POSTED' || $row->isVerified();
                                        $isPckVerifiedPartial = !$isPckVerifiedFull && ($pckStatusUp === 'PARTIAL_VERIF' || $pckVerifUp === 'PARTIAL');
                                        $stepVerifState = $isPckVerifiedFull ? 'done' : ($isPckVerifiedPartial ? 'active' : 'pending');
                                        $stepHppState = $isFinal ? 'done' : 'pending';

                                        $pckSteps = [
                                            [
                                                'label' => 'Setor Kemas',
                                                'short_label' => 'Setor',
                                                'icon' => 'box',
                                                'state' => $stepSetorState,
                                                'tooltip' => $stepSetorState === 'done' ? 'Setor: Hasil kemas sudah disetor' : 'Setor: Masih draft',
                                            ],
                                            [
                                                'label' => 'Verifikasi Gudang',
                                                'short_label' => 'Verif',
                                                'icon' => 'clipboard',
                                                'state' => $stepVerifState,
                                                'tooltip' => match ($stepVerifState) {
                                                    'done' => 'Verif: Sudah diverifikasi gudang penuh',
                                                    'active' => 'Verif: Verifikasi gudang sebagian',
                                                    default => 'Verif: Menunggu verifikasi gudang',
                                                },
                                            ],
                                            [
                                                'label' => 'HPP Final',
                                                'short_label' => 'HPP',
                                                'icon' => 'check',
                                                'state' => $stepHppState,
                                                'tooltip' => $stepHppState === 'done' ? 'HPP: Kalkulasi HPP FG sudah final' : 'HPP: Belum difinalisasi',
                                            ],
                                        ];

                                        $pckSubtext = match (true) {
                                            $pckStatusUp === 'DRAFT' => 'Draft • ' . $ktnFmt . ' Ktn',
                                            $isPckVerifiedPartial => 'Verif Sebagian • ' . $ktnFmt . ' Ktn',
                                            $isPckVerifiedFull && $isFinal => 'Terverifikasi • HPP Final',
                                            $isPckVerifiedFull => 'Terverifikasi • ' . $ktnFmt . ' Ktn',
                                            default => 'Menunggu Gudang • ' . $ktnFmt . ' Ktn',
                                        };
                                    @endphp
                                    <x-row-stepper :steps="$pckSteps" :subtext="$pckSubtext" align="center" />
                                @endif
                            </td>

                            {{-- 8. Aksi Dropdown --}}
                            <td style="padding: 0.7rem 0.9rem; text-align: center; vertical-align: middle; position: relative;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('produksi.packaging.show', $row->pack_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Lihat Bukti Hasil Kemas</span>
                                    </a>

                                    @if($row->status_cd !== 'VOID')
                                    <a href="{{ route('produksi.packaging.show', [$row->pack_id, 'preview_doc' => 1]) }}"
                                       data-pdf-preview
                                       data-pdf-title="Bukti Hasil Pengemasan FG"
                                       data-pdf-docno="{{ $row->pack_no }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak Dokumen</span>
                                    </a>
                                    @endif

                                    @if($row->status_cd === 'POSTED')
                                        @if(!$isFinal && (Auth::user()->canCreateProduksi() || Auth::user()->canCreatePackaging()))
                                            <div class="action-dropdown-divider"></div>
                                            <button type="button" class="action-dropdown-item danger-item" 
                                                    onclick="openVoidPackagingModal({{ $row->pack_id }}, '{{ $row->pack_no }}', '{{ addslashes($row->barangJadi?->barang_nm ?? '') }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Batalkan (Void)</span>
                                            </button>
                                        @elseif($isFinal)
                                            <div class="action-dropdown-divider"></div>
                                            <div style="padding: 0.35rem 0.75rem; font-size: 0.7rem; color: #64748b; background: #f8fafc; display: flex; align-items: center; gap: 5px;">
                                                <svg width="12" height="12" fill="none" stroke="#059669" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                <span>Terkunci (HPP Final)</span>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                                    <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <span style="font-weight: 600; font-size: 0.95rem; color: #64748b;">Belum ada dokumen pengemasan yang tercatat</span>
                                    <span style="font-size: 0.8rem; color: #94a3b8;">Data pengemasan akan otomatis muncul di sini setelah operator mengirim laporan melalui menu <strong>Form Packaging</strong>.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination (Model Modern Monokrom Seragam Portal Pimpinan & Hasil Produksi) --}}
        @if($dataList->total() > 0)
            @php
                $curPerPage = (int) ($perPage ?? request('per_page', 10));
                $baseQuery = request()->except(['page', 'per_page']);
                $curPage = $dataList->currentPage();
                $lastPg = $dataList->lastPage();
                $pgStart = max(1, $curPage - 1);
                $pgEnd = min($lastPg, $curPage + 1);
                if ($curPage <= 2) {
                    $pgEnd = min($lastPg, 4);
                }
                if ($curPage >= $lastPg - 1) {
                    $pgStart = max(1, $lastPg - 3);
                }
            @endphp
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 0.85rem 1.25rem; background: #ffffff; border-top: 1px solid #e2e8f0;">
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; font-size: 0.8125rem; color: #64748b;">
                    <span>
                        Menampilkan <strong style="color: #0f172a;">{{ $dataList->firstItem() ?? 0 }}&ndash;{{ $dataList->lastItem() ?? 0 }}</strong> dari <strong style="color: #0f172a;">{{ number_format($dataList->total(), 0, ',', '.') }}</strong> dokumen
                    </span>
                    <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                        <span>Baris:</span>
                        <select aria-label="Jumlah baris per halaman" onchange="window.location.href = this.value" style="height: 30px; padding: 0 0.55rem; font-size: 0.8rem; font-weight: 700; color: #0f172a; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 7px; cursor: pointer; outline: none;">
                            @foreach ([10, 25, 50] as $optPerPage)
                                <option value="{{ request()->url() . '?' . http_build_query(array_merge($baseQuery, ['per_page' => $optPerPage, 'page' => 1])) }}" {{ $curPerPage === $optPerPage ? 'selected' : '' }}>
                                    {{ $optPerPage }}
                                </option>
                            @endforeach
                        </select>
                    </span>
                </div>

                <div style="display: inline-flex; align-items: center; gap: 0.3rem;">
                    @if ($dataList->onFirstPage())
                        <span aria-disabled="true" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #f1f5f9; background: #ffffff; color: #cbd5e1; font-size: 0.85rem; cursor: not-allowed;">&lsaquo;</span>
                    @else
                        <a href="{{ $dataList->appends(request()->query())->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.85rem; text-decoration: none;">&lsaquo;</a>
                    @endif

                    @if ($pgStart > 1)
                        <a href="{{ $dataList->appends(request()->query())->url(1) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">1</a>
                        @if ($pgStart > 2)
                            <span style="padding: 0 0.25rem; color: #94a3b8; font-size: 0.8rem;">&hellip;</span>
                        @endif
                    @endif

                    @for ($pg = $pgStart; $pg <= $pgEnd; $pg++)
                        @if ($pg == $curPage)
                            <span style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.8rem; font-weight: 700;">{{ $pg }}</span>
                        @else
                            <a href="{{ $dataList->appends(request()->query())->url($pg) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">{{ $pg }}</a>
                        @endif
                    @endfor

                    @if ($pgEnd < $lastPg)
                        @if ($pgEnd < $lastPg - 1)
                            <span style="padding: 0 0.25rem; color: #94a3b8; font-size: 0.8rem;">&hellip;</span>
                        @endif
                        <a href="{{ $dataList->appends(request()->query())->url($lastPg) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">{{ $lastPg }}</a>
                    @endif

                    @if ($dataList->hasMorePages())
                        <a href="{{ $dataList->appends(request()->query())->nextPageUrl() }}" rel="next" aria-label="Berikutnya" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.85rem; text-decoration: none;">&rsaquo;</a>
                    @else
                        <span aria-disabled="true" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #f1f5f9; background: #ffffff; color: #cbd5e1; font-size: 0.85rem; cursor: not-allowed;">&rsaquo;</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

{{-- MODAL VOID DANGER --}}
@include('produksi.packaging.partials.modal-void')

{{-- MODAL FINALISASI HPP & PERINGATAN HPP PRODUKSI --}}
@include('produksi.packaging.partials.modal-finalize-hpp')
@include('produksi.packaging.partials.modal-warning-prod-hpp')
@include('produksi.packaging.partials.modal-import')
@endif
{{-- MODAL TINDAK LANJUT SISA BAHAN RUANG KEMAS --}}
@if(Auth::user()?->canCreatePackaging() || Auth::user()?->canCreateProduksi() || Auth::user()?->canVerifyProduksi())
<style>
    #modalDisposeSisa .form-control.po-input-error,
    #modalDisposeSisa .form-control.po-input-error:focus {
        border-color: #dc2626 !important;
        background-color: #fef2f2 !important;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14) !important;
        outline: none !important;
    }
    #modalDisposeSisa .po-field-error-msg {
        display: block;
        font-size: 0.725rem;
        font-weight: 600;
        color: #dc2626;
        margin-top: 0.25rem;
    }
    #modalDisposeSisa .ds-aksi-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.55rem;
    }
    #modalDisposeSisa .ds-aksi-card {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 0.65rem 0.75rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        cursor: pointer;
        text-align: left;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    #modalDisposeSisa .ds-aksi-card:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    #modalDisposeSisa .ds-aksi-card.is-active {
        border-color: #0f172a;
        background: #f8fafc;
        box-shadow: 0 0 0 1px #0f172a;
    }
    #modalDisposeSisa .ds-aksi-card.is-active-danger {
        border-color: #dc2626;
        background: #fef2f2;
        box-shadow: 0 0 0 1px #dc2626;
    }
    #modalDisposeSisa .ds-input {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.52rem 0.75rem;
        font-size: 0.85rem;
        color: #0f172a;
        background: #ffffff;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    #modalDisposeSisa .ds-input:focus {
        outline: none;
        border-color: #0f172a;
        box-shadow: 0 0 0 1px #0f172a;
    }
    #modalDisposeSisa .ds-input.po-input-error {
        border-color: #dc2626 !important;
        background: #fffafa !important;
        box-shadow: 0 0 0 1px #dc2626 !important;
    }
</style>
<div id="modalDisposeSisa"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalDisposeSisaTitle"
     style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.58); backdrop-filter: blur(3px); z-index: 9999; align-items: center; justify-content: center; padding: 1.25rem;"
     onclick="if (event.target === this) closeModalDisposeSisa();">
    <div style="background: #ffffff; border-radius: 12px; width: 100%; max-width: 520px; box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.24); overflow: hidden; border: 1px solid #e2e8f0; display: flex; flex-direction: column;">
        {{-- HEADER MODAL (OBSIDIAN SLATE) --}}
        <div style="padding: 1.05rem 1.35rem; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem; min-width: 0;">
                <div style="width: 38px; height: 38px; border-radius: 9px; background: #f8fafc; border: 1px solid #e2e8f0; color: #0f172a; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </div>
                <div style="min-width: 0;">
                    <h3 id="modalDisposeSisaTitle" style="margin: 0; font-size: 0.96rem; font-weight: 800; color: #0f172a; line-height: 1.3;">
                        Tindak Lanjut Sisa Bahan
                    </h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.76rem; color: #64748b; line-height: 1.35;">
                        Retur ke gudang atau penghapusan sisa ruang kemas per batch
                    </p>
                </div>
            </div>
            <button type="button"
                    onclick="closeModalDisposeSisa()"
                    aria-label="Tutup modal"
                    style="width: 32px; height: 32px; border-radius: 7px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; font-size: 1.2rem; line-height: 1;">
                &times;
            </button>
        </div>

        <form id="formDisposeSisa" action="{{ route('produksi.packaging.floor-stock.dispose') }}" method="POST" novalidate>
            @csrf
            <input type="hidden" name="barang_id" id="dsBarangId">
            <input type="hidden" name="entity_cd" id="dsEntityCd">
            <input type="hidden" name="pakai_id" id="dsPakaiId">
            <input type="hidden" name="batch_no" id="dsBatchNo">
            <input type="hidden" name="aksi" id="dsAksi" value="RETUR_GUDANG">
            <input type="hidden" name="pabrik_redirect" value="{{ ($pabrikFilter ?? 'ALL') !== 'ALL' ? $pabrikFilter : '' }}">

            <div style="padding: 1.25rem 1.35rem; display: flex; flex-direction: column; gap: 1rem;">
                {{-- RINGKASAN ITEM & BATCH TERKUNCI --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 0.85rem 1rem; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                    <div style="min-width: 0;">
                        <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">
                            Bahan Kemas &bull; <span id="dsEntityTxt">-</span>
                        </div>
                        <div id="dsBarangNm" style="font-weight: 800; color: #0f172a; font-size: 0.92rem; margin-top: 2px; line-height: 1.3;">-</div>
                        <div id="dsBatchMeta" style="font-size: 0.74rem; color: #475569; margin-top: 4px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; line-height: 1.4;">-</div>
                    </div>
                    <div style="text-align: right; flex-shrink: 0;">
                        <div style="font-size: 0.7rem; font-weight: 600; color: #64748b;">Saldo Tersedia</div>
                        <div id="dsMaxSaldoTxt" style="font-weight: 800; color: #0f172a; font-size: 0.98rem; margin-top: 2px; font-variant-numeric: tabular-nums; white-space: nowrap;">-</div>
                    </div>
                </div>

                {{-- PILIHAN JENIS TINDAK LANJUT (2-CARD SEGMENTED) --}}
                <div>
                    <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #1e293b; margin-bottom: 0.4rem;">
                        Jenis Tindak Lanjut <span style="color: #dc2626;">*</span>
                    </label>
                    <div class="ds-aksi-grid">
                        <button type="button" id="dsAksiBtnRetur" class="ds-aksi-card is-active" onclick="selectDisposeAksi('RETUR_GUDANG')">
                            <span style="font-size: 0.82rem; font-weight: 700; color: #0f172a;">Kembalikan ke Gudang</span>
                            <span style="font-size: 0.71rem; color: #64748b; line-height: 1.35;">Tambah balik ke stok gudang pada batch asal</span>
                        </button>
                        <button type="button" id="dsAksiBtnAfkir" class="ds-aksi-card" onclick="selectDisposeAksi('AFKIR')">
                            <span style="font-size: 0.82rem; font-weight: 700; color: #0f172a;">Afkir / Hapus Sisa</span>
                            <span style="font-size: 0.71rem; color: #64748b; line-height: 1.35;">Kosongkan saldo tanpa kembali ke gudang</span>
                        </button>
                    </div>
                </div>

                {{-- QTY DITINDAKLANJUTI --}}
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <label for="dsQty" style="font-size: 0.78rem; font-weight: 700; color: #1e293b; margin: 0;">
                            Qty Ditindaklanjuti (<span id="dsSatuanLbl">-</span>) <span style="color: #dc2626;">*</span>
                        </label>
                        <button type="button"
                                onclick="fillDisposeMaxQty()"
                                style="background: none; border: none; padding: 0; font-size: 0.72rem; font-weight: 700; color: #0f766e; cursor: pointer; text-decoration: underline; text-underline-offset: 2px;">
                            Gunakan Semua
                        </button>
                    </div>
                    <input type="number" step="any" min="0.01" name="qty" id="dsQty" class="ds-input" style="font-weight: 700; font-variant-numeric: tabular-nums;" placeholder="0">
                </div>

                {{-- ALASAN --}}
                <div>
                    <label for="dsAlasan" style="display: block; font-size: 0.78rem; font-weight: 700; color: #1e293b; margin-bottom: 0.35rem;">
                        Alasan / Keterangan <span style="color: #dc2626;">*</span>
                    </label>
                    <textarea name="alasan" id="dsAlasan" rows="2" class="ds-input" maxlength="500" placeholder="Contoh: Sisa karton tidak terpakai dikembalikan ke gudang / sisa roll pendek diafkirkan."></textarea>
                </div>
            </div>

            {{-- FOOTER MODAL --}}
            <div style="padding: 0.85rem 1.35rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; gap: 0.6rem;">
                <button type="button"
                        onclick="closeModalDisposeSisa()"
                        style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; border-radius: 7px; padding: 0.5rem 1rem; font-size: 0.82rem; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="submit"
                        id="dsSubmitBtn"
                        style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a; border-radius: 7px; padding: 0.5rem 1.15rem; font-size: 0.82rem; font-weight: 700; cursor: pointer;">
                    Simpan Tindak Lanjut
                </button>
            </div>
        </form>
    </div>
</div>
<script>
    window.__pckFloorStockBatchMap = @json(
        ($fsMaterials ?? collect())->mapWithKeys(function ($m) {
            $bKey = trim((string) ($m['batch_no'] ?? ''));
            return [(($m['entity_cd'] ?? 'MFI') . ':' . $m['barang_id'] . ':' . $bKey) => ($m['batch_options'] ?? [])];
        })->all()
    );

    function selectDisposeAksi(aksi) {
        const input = document.getElementById('dsAksi');
        const btnRetur = document.getElementById('dsAksiBtnRetur');
        const btnAfkir = document.getElementById('dsAksiBtnAfkir');
        if (input) input.value = aksi;
        if (btnRetur) {
            btnRetur.classList.toggle('is-active', aksi === 'RETUR_GUDANG');
        }
        if (btnAfkir) {
            btnAfkir.classList.toggle('is-active-danger', aksi === 'AFKIR');
        }
    }
    function fillDisposeMaxQty() {
        const form = document.getElementById('formDisposeSisa');
        const qtyEl = document.getElementById('dsQty');
        if (!form || !qtyEl) return;
        qtyEl.value = form.dataset.maxSaldo || '';
        qtyEl.dispatchEvent(new Event('input'));
    }
    function populateDisposeBatchInfo(entityCd, barangId, rowBatchNo, rowPakaiId) {
        const batchInput = document.getElementById('dsBatchNo');
        const pakaiInput = document.getElementById('dsPakaiId');
        const metaEl = document.getElementById('dsBatchMeta');
        const cleanBatch = (rowBatchNo || '').trim();
        const key = `${entityCd || 'MFI'}:${barangId}:${cleanBatch}`;
        const list = (window.__pckFloorStockBatchMap && window.__pckFloorStockBatchMap[key]) ? window.__pckFloorStockBatchMap[key] : [];
        const first = list.length > 0 ? list[0] : null;

        const resolvedBatch = first ? (first.batch_no || cleanBatch) : cleanBatch;
        const resolvedPakai = first ? (first.pakai_id || rowPakaiId || '') : (rowPakaiId || '');

        if (batchInput) batchInput.value = resolvedBatch;
        if (pakaiInput) pakaiInput.value = resolvedPakai;

        if (metaEl) {
            const parts = [];
            parts.push(`Batch: ${resolvedBatch || 'Otomatis'}`);
            if (first && first.pakai_no && first.pakai_no !== '-') parts.push(`BPPB: ${first.pakai_no}`);
            if (first && first.expired_tgl) parts.push(`Exp: ${first.expired_tgl}`);
            metaEl.textContent = parts.join(' • ');
        }
    }
    function clearDisposeSisaErrors() {
        const form = document.getElementById('formDisposeSisa');
        if (!form) return;
        form.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
        form.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());
    }
    function setDisposeFieldError(el, msg) {
        if (!el) return;
        el.classList.add('po-input-error');
        const ex = el.parentElement?.querySelector('.po-field-error-msg');
        if (ex) ex.remove();
        const d = document.createElement('div');
        d.className = 'po-field-error-msg';
        d.textContent = msg;
        el.insertAdjacentElement('afterend', d);
    }
    function openModalDisposeSisa(barangId, barangNm, entityCd, maxSaldo, satuan, batchNo, pakaiId) {
        clearDisposeSisaErrors();
        const modal = document.getElementById('modalDisposeSisa');
        const form = document.getElementById('formDisposeSisa');
        const submitBtn = document.getElementById('dsSubmitBtn');
        if (!modal || !form) return;
        const ent = entityCd || 'MFI';
        form.dataset.maxSaldo = String(maxSaldo);
        document.getElementById('dsBarangId').value = barangId;
        document.getElementById('dsEntityCd').value = ent;
        document.getElementById('dsBarangNm').textContent = barangNm || '-';
        document.getElementById('dsEntityTxt').textContent = ent;
        document.getElementById('dsMaxSaldoTxt').textContent = `${Number(maxSaldo).toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${satuan}`;
        document.getElementById('dsSatuanLbl').textContent = satuan || '-';
        document.getElementById('dsQty').value = maxSaldo;
        document.getElementById('dsAlasan').value = '';
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.textContent = 'Simpan Tindak Lanjut';
        }
        selectDisposeAksi('RETUR_GUDANG');
        populateDisposeBatchInfo(ent, barangId, batchNo || '', pakaiId || '');
        modal.style.display = 'flex';
    }
    function closeModalDisposeSisa() {
        clearDisposeSisaErrors();
        const modal = document.getElementById('modalDisposeSisa');
        if (modal) modal.style.display = 'none';
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modal = document.getElementById('modalDisposeSisa');
            if (modal && modal.style.display === 'flex') closeModalDisposeSisa();
        }
    });
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('formDisposeSisa');
        if (!form) return;
        const qtyEl = document.getElementById('dsQty');
        const alasanEl = document.getElementById('dsAlasan');
        const submitBtn = document.getElementById('dsSubmitBtn');
        [qtyEl, alasanEl].forEach(el => {
            if (!el) return;
            el.addEventListener('input', () => {
                el.classList.remove('po-input-error');
                const err = el.parentElement?.querySelector('.po-field-error-msg');
                if (err) err.remove();
            });
        });
        form.addEventListener('submit', function(e) {
            clearDisposeSisaErrors();
            const errors = [];
            let firstEl = null;
            const maxSaldo = parseFloat(form.dataset.maxSaldo || '0') || 0;
            const qty = parseFloat(qtyEl?.value || '0');
            const alasan = (alasanEl?.value || '').trim();
            if (!Number.isFinite(qty) || qty <= 0) {
                const msg = 'Qty ditindaklanjuti harus lebih besar dari 0.';
                setDisposeFieldError(qtyEl, msg);
                errors.push(msg);
                firstEl = firstEl || qtyEl;
            } else if (qty > maxSaldo + 0.0001) {
                const msg = `Qty tidak boleh melebihi saldo tersedia (${maxSaldo.toLocaleString('id-ID', { maximumFractionDigits: 2 })}).`;
                setDisposeFieldError(qtyEl, msg);
                errors.push(msg);
                firstEl = firstEl || qtyEl;
            }
            if (alasan.length < 3) {
                const msg = alasan.length === 0 ? 'Alasan wajib diisi.' : 'Alasan minimal 3 karakter.';
                setDisposeFieldError(alasanEl, msg);
                errors.push(msg);
                firstEl = firstEl || alasanEl;
            }
            if (errors.length > 0) {
                e.preventDefault();
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({ type: 'error', title: `Terdapat ${errors.length} data yang belum lengkap:`, items: errors, duration: 7000 });
                }
                if (firstEl) {
                    firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstEl.focus();
                }
                return;
            }
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.75';
                submitBtn.textContent = 'Menyimpan...';
            }
        });
    });
</script>
@endif

@include('penjualan.partials.modal-preview-pdf')
@endsection

@push('scripts')
    @if(($activeTab ?? 'riwayat') !== 'floor_stock')
    <script>
        function applyPackagingQuickPeriode(val) {
            const dari = document.getElementById('pckFilterTglDari');
            const sampai = document.getElementById('pckFilterTglSampai');
            if (!dari || !sampai) return;
            if (val === 'all') {
                dari.value = '';
                sampai.value = '';
            } else if (val === 'today') {
                dari.value = '{{ $todayStr }}';
                sampai.value = '{{ $todayStr }}';
            } else if (val === '7d') {
                dari.value = '{{ $sevenDaysAgoStr }}';
                sampai.value = '{{ $todayStr }}';
            } else if (val === 'month') {
                dari.value = '{{ $monthStartStr }}';
                sampai.value = '{{ $monthEndStr }}';
            }
            if (val !== 'custom' && typeof window.runPackagingLiveFilter === 'function') {
                window.runPackagingLiveFilter();
            }
        }

        (function() {
            const fgItems = [
                @foreach($barangJadiList as $b)
                    { nm: @json($b->barang_nm), cd: @json($b->barang_cd) },
                @endforeach
            ];

            const inputEl = document.getElementById('pckSmartSearchInput');
            const listEl = document.getElementById('pckSmartSearchList');
            const pabrikEl = document.getElementById('pckFilterPabrik');
            const tglDariEl = document.getElementById('pckFilterTglDari');
            const tglSampaiEl = document.getElementById('pckFilterTglSampai');
            const statusEl = document.getElementById('pckFilterStatus');
            const formEl = document.getElementById('packagingFilterForm');
            const tableWrap = document.getElementById('packagingTableWrapper');
            const metricGrid = document.getElementById('packagingMetricGrid');
            const switcherBar = document.getElementById('packagingSwitcherBar');
            const pillsWrap = document.getElementById('packagingStatusPills');
            const exportBtn = document.getElementById('btnExportPackagingExcel');
            const baseIndexUrl = @json(route('produksi.packaging.index'));
            const baseExportUrl = @json(route('produksi.packaging.export-excel'));
            if (!inputEl || !listEl || !tableWrap) return;

            const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            let filterTimer = null;
            let activeController = null;

            async function runLiveFilter() {
                const params = new URLSearchParams();
                if (inputEl.value.trim() !== '') params.set('search', inputEl.value.trim());
                if (pabrikEl && pabrikEl.value && pabrikEl.value !== 'ALL') params.set('pabrik', pabrikEl.value);
                if (tglDariEl && tglDariEl.value) params.set('tgl_dari', tglDariEl.value);
                if (tglSampaiEl && tglSampaiEl.value) params.set('tgl_sampai', tglSampaiEl.value);
                if (statusEl && statusEl.value) params.set('status_cd', statusEl.value);

                const qs = params.toString();
                const fetchUrl = qs ? `${baseIndexUrl}?${qs}` : baseIndexUrl;
                if (exportBtn) {
                    exportBtn.href = qs ? `${baseExportUrl}?${qs}` : baseExportUrl;
                }
                window.history.replaceState({}, '', fetchUrl);

                if (activeController) activeController.abort();
                activeController = new AbortController();

                tableWrap.style.opacity = '0.55';
                try {
                    const res = await fetch(fetchUrl, {
                        signal: activeController.signal,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextWrap = doc.getElementById('packagingTableWrapper');
                    const nextMetrics = doc.getElementById('packagingMetricGrid');
                    const nextSwitcher = doc.getElementById('packagingSwitcherBar');
                    const nextPills = doc.getElementById('packagingStatusPills');
                    if (nextWrap) tableWrap.innerHTML = nextWrap.innerHTML;
                    if (metricGrid && nextMetrics) metricGrid.innerHTML = nextMetrics.innerHTML;
                    if (switcherBar && nextSwitcher) switcherBar.innerHTML = nextSwitcher.innerHTML;
                    if (pillsWrap && nextPills) pillsWrap.innerHTML = nextPills.innerHTML;
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        console.warn('Live filter packaging gagal:', err);
                    }
                } finally {
                    tableWrap.style.opacity = '1';
                }
            }

            window.runPackagingLiveFilter = runLiveFilter;

            function scheduleLiveFilter() {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(runLiveFilter, 250);
            }

            function renderSuggestions(query) {
                const q = (query || '').trim();
                const terms = q.toLowerCase().split(/\s+/).filter(Boolean);
                const matches = fgItems.filter(it => {
                    if (terms.length === 0) return true;
                    const hay = (it.nm + ' ' + it.cd).toLowerCase();
                    return terms.every(t => hay.includes(t));
                }).slice(0, 10);

                if (matches.length === 0) {
                    listEl.style.display = 'none';
                    return;
                }

                listEl.innerHTML = matches.map(it => `
                    <div data-val="${esc(it.nm)}" style="padding: 0.55rem 0.8rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; font-size: 0.82rem; color: #0f172a;">
                        <span style="font-weight: 600;">${esc(it.nm)}</span>
                        <span style="font-size: 0.72rem; color: #64748b; font-family: monospace; white-space: nowrap;">${esc(it.cd)}</span>
                    </div>
                `).join('');

                listEl.querySelectorAll('[data-val]').forEach(el => {
                    el.addEventListener('mouseenter', () => { el.style.background = '#f8fafc'; });
                    el.addEventListener('mouseleave', () => { el.style.background = '#ffffff'; });
                    el.addEventListener('click', () => {
                        inputEl.value = el.getAttribute('data-val');
                        listEl.style.display = 'none';
                        runLiveFilter();
                    });
                });

                listEl.style.display = 'block';
            }

            inputEl.addEventListener('focus', () => renderSuggestions(inputEl.value));
            inputEl.addEventListener('input', () => {
                renderSuggestions(inputEl.value);
                scheduleLiveFilter();
            });
            if (pabrikEl) pabrikEl.addEventListener('change', runLiveFilter);
            if (tglDariEl) tglDariEl.addEventListener('change', runLiveFilter);
            if (tglSampaiEl) tglSampaiEl.addEventListener('change', runLiveFilter);
            if (formEl) {
                formEl.addEventListener('submit', (e) => {
                    e.preventDefault();
                    listEl.style.display = 'none';
                    runLiveFilter();
                });
            }
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.pck-smart-search-wrap')) {
                    listEl.style.display = 'none';
                }
            });
        })();
    </script>
    <script src="{{ asset('js/produksi/packaging/packaging-index.js') }}"></script>
    @endif
@endpush
