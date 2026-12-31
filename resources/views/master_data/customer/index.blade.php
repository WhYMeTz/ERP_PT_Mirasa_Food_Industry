@extends('layouts.app')

@section('title', 'Master Data Customer - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/master/customer/customer-index.css') }}?v={{ filemtime(public_path('css/master/customer/customer-index.css')) }}">
@endpush

@section('content')
<div class="brg-page-wrapper">
    {{-- 1. TOP HEADER (OBSIDIAN SLATE STANDARD) --}}
    <div class="brg-top-header">
        <div>
            <div class="brg-header-kicker">Master &amp; Sistem</div>
            <h1 class="brg-header-title">Master Data Customer</h1>
            <p class="brg-header-subtitle">Kelola data klien B2B, mitra pembeli modern trade, sales, dan jaringan toko.</p>
        </div>
        <div class="brg-header-actions">
            @include('master_data.customer.partials.import-export')
            @if (Auth::user()?->canCreateMasterCustomer())
                <button type="button" onclick="openModal('modalTambahCustomer')" class="cust-btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Customer Baru</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS (4 KOLOM MONOKROMATIK) --}}
    <div class="brg-metrics-grid">
        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Total Customer Aktif</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($customerStats['total'] ?? $customers->total(), 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Seluruh mitra pembeli terdaftar</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Corporate &amp; Modern Trade</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($customerStats['corporate'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">IFM (Indofood), Midi/Alfa, dan IDM</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Sales, Toko &amp; Umum</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($customerStats['retail_sales'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Jaringan sales, toko mitra, dan umum</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Cakupan Wilayah</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($customerStats['wilayah'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Kota / rute pengiriman aktif</div>
        </div>
    </div>

@php
    $curKlasifikasi = strtoupper(trim((string) ($klasifikasi ?? '')));
    $curFakturLayout = strtoupper(trim((string) ($fakturLayout ?? '')));
@endphp

<div class="card">
    <div class="cust-control-bar">
        {{-- Filter Bar 1 Baris: Pencarian + Dropdown Kategori Customer + Dropdown Layout Faktur + Reset --}}
        <form action="{{ route('master.customer.index') }}" method="GET" id="custFilterForm" class="cust-filter-form">
            <div class="cust-search-wrapper">
                <span class="cust-search-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       id="custSearchInput"
                       name="search"
                       value="{{ $search ?? '' }}"
                       autocomplete="off"
                       placeholder="Cari kode, nama customer, wilayah, atau kontak..."
                       class="cust-search-input">
            </div>

            <select name="klasifikasi" id="custKlasifikasiInput" class="cust-select-control" title="Filter berdasarkan Kategori Customer">
                <option value="" {{ $curKlasifikasi === '' ? 'selected' : '' }}>
                    Semua Kategori ({{ number_format($klasifikasiCounts['ALL'] ?? 0, 0, ',', '.') }})
                </option>
                @foreach($klasifikasiOptions ?? [] as $katKey => $katLabel)
                    <option value="{{ $katKey }}" {{ $curKlasifikasi === $katKey ? 'selected' : '' }}>
                        {{ $katLabel }} ({{ number_format($klasifikasiCounts[$katKey] ?? 0, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>

            <select name="faktur_layout" id="custFakturLayoutSelect" class="cust-select-control" title="Filter berdasarkan Layout Faktur PDF">
                <option value="">Semua Layout Faktur</option>
                @foreach($fakturLayoutOptions ?? [] as $layoutKey => $layoutLabel)
                    <option value="{{ $layoutKey }}" {{ $curFakturLayout === $layoutKey ? 'selected' : '' }}>
                        {{ $layoutLabel }}
                    </option>
                @endforeach
            </select>

            <x-btn-reset :href="route('master.customer.index')" auto-hide />

            <span id="custTotalCountBadge" style="color: #64748b; font-size: 0.8125rem; margin-left: auto; white-space: nowrap;">
                Total: <strong style="color: #0f172a;">{{ $customers->total() }}</strong> customer
            </span>
        </form>
    </div>

    <div id="custTableRegion">
    <div style="overflow-x: auto;">
        <table style="width: 100%; table-layout: auto;">
            <thead>
                <tr>
                    <th style="width: 42px; text-align: center; padding: 0.75rem 0.5rem;">No</th>
                    <th style="min-width: 230px; padding: 0.75rem 0.85rem;">Customer &amp; Kategori</th>
                    <th style="min-width: 215px; padding: 0.75rem 0.75rem;">Template Dokumen</th>
                    <th style="min-width: 120px; padding: 0.75rem 0.75rem;">Wilayah / Rute</th>
                    <th style="min-width: 185px; padding: 0.75rem 0.75rem;">Alamat</th>
                    <th style="min-width: 135px; padding: 0.75rem 0.75rem;">TOP &amp; Kontak</th>
                    <th style="width: 90px; text-align: center; padding: 0.75rem 0.65rem;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $index => $item)
                    <tr>
                        <td style="text-align: center; padding: 0.85rem 0.5rem; color: #94a3b8; font-size: 0.8rem; font-variant-numeric: tabular-nums;">{{ $customers->firstItem() + $index }}</td>

                        {{-- 1. Customer & Kategori --}}
                        <td style="padding: 0.85rem 0.85rem;">
                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                <span style="font-weight: 700; color: #0f172a; font-size: 0.84rem; line-height: 1.3;">{{ $item->customer_nm }}</span>
                                <span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 600; white-space: nowrap; background: #f1f5f9; color: #475569;">{{ $item->getKlasifikasiLabel() }}</span>
                            </div>
                            <div style="font-size: 0.72rem; color: #64748b; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; margin-top: 3px;">
                                <strong style="color: #475569;">{{ $item->customer_cd }}</strong>@if(!empty($item->kode_pelanggan)) &bull; Ref: {{ $item->kode_pelanggan }}@endif
                            </div>
                        </td>

                        {{-- 2. Template Dokumen (Faktur & Surat Jalan — klik langsung buka modal pratinjau PDF) --}}
                        <td style="padding: 0.85rem 0.85rem; white-space: nowrap;">
                            @php
                                $fakturPreviewTitle = 'Pratinjau ' . $item->getEffectiveFakturLayoutLabel() . ': ' . $item->customer_nm;
                                $sjPreviewTitle = 'Pratinjau ' . $item->getEffectiveSuratJalanLayoutLabel() . ': ' . $item->customer_nm;
                                $isDualTaxFaktur = $item->supportsDualTaxPreview();
                                $isDualTaxSj = $item->supportsDualTaxSjPreview();
                                $defaultTaxMode = in_array(strtoupper(trim((string) ($item->default_ppn ?? ''))), ['PPN_11', 'PPN_12'], true) ? 'ppn' : 'non_ppn';
                            @endphp
                            <div class="cust-doc-row">
                                <span class="cust-doc-key">Faktur</span>
                                <a href="{{ route('master.customer.preview-faktur', $item->customer_id) }}"
                                   onclick="event.preventDefault(); openCustomerDocPdfModal(this.href, {{ json_encode($fakturPreviewTitle) }}, {{ json_encode(['dualTax' => $isDualTaxFaktur, 'defaultTipe' => $defaultTaxMode]) }});"
                                   class="cust-doc-link"
                                   title="{{ $isDualTaxFaktur ? 'Klik untuk pratinjau PDF Faktur (PM.A & PM.B)' : 'Klik untuk pratinjau PDF Faktur' }}">
                                    <span>{{ $item->getEffectiveFakturLayoutLabel() }}</span>
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                            </div>
                            <div class="cust-doc-row" style="margin-top: 2px;">
                                <span class="cust-doc-key">Surat Jalan</span>
                                <a href="{{ route('master.customer.preview-surat-jalan', $item->customer_id) }}"
                                   onclick="event.preventDefault(); openCustomerDocPdfModal(this.href, {{ json_encode($sjPreviewTitle) }}, {{ json_encode(['dualTax' => $isDualTaxSj, 'defaultTipe' => $defaultTaxMode]) }});"
                                   class="cust-doc-link"
                                   title="{{ $isDualTaxSj ? 'Klik untuk pratinjau PDF Surat Jalan (PM.A & PM.B)' : 'Klik untuk pratinjau PDF Surat Jalan' }}">
                                    <span>{{ $item->getEffectiveSuratJalanLayoutLabel() }}</span>
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                            </div>
                        </td>

                        {{-- 3. Wilayah / Rute --}}
                        <td style="padding: 0.85rem 0.75rem; font-size: 0.79rem; font-weight: 600; color: #0f172a; white-space: nowrap;">
                            {{ !empty($item->wilayah) ? $item->wilayah : '-' }}
                        </td>

                        {{-- 4. Alamat --}}
                        <td style="padding: 0.85rem 0.75rem; font-size: 0.74rem; color: #475569; line-height: 1.4; max-width: 220px;">
                            @if(!empty($item->alamat_txt))
                                <div>{{ $item->alamat_txt }}</div>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>

                        {{-- 4. TOP & Kontak --}}
                        <td style="padding: 0.85rem 0.85rem; white-space: nowrap;">
                            <div style="font-size: 0.78rem; color: #334155;">
                                <span style="color: #94a3b8; font-size: 0.71rem; font-weight: 600;">TOP:</span>
                                <strong style="color: #0f172a;">{{ !empty($item->top_txt) ? $item->top_txt : '-' }}</strong>
                            </div>
                            @if(!empty($item->kontak_no))
                                <div style="font-size: 0.73rem; color: #475569; margin-top: 2px;">{{ $item->kontak_no }}</div>
                            @endif
                            @if(!empty($item->fax_no))
                                <div style="font-size: 0.7rem; color: #94a3b8;">Fax. {{ $item->fax_no }}</div>
                            @endif
                        </td>

                        {{-- 5. Aksi --}}
                        <td style="text-align: center; vertical-align: middle; padding: 0.85rem 0.65rem;">
                            @if (Auth::user()?->canEditMasterCustomer() || Auth::user()?->canDeleteMasterCustomer())
                                <button type="button" 
                                    class="btn-action-trigger" 
                                    onclick="toggleSmartActionDropdown(this, event, 'action-menu-{{ $item->customer_id }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div id="action-menu-{{ $item->customer_id }}" class="action-dropdown-menu">
                                    <a href="{{ route('master.customer.preview-faktur', $item->customer_id) }}"
                                       onclick="event.preventDefault(); closeAllActionDropdowns(); openCustomerDocPdfModal(this.href, {{ json_encode($fakturPreviewTitle) }});"
                                       class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Layout Faktur (PDF)</span>
                                    </a>
                                    <a href="{{ route('master.customer.preview-surat-jalan', $item->customer_id) }}"
                                       onclick="event.preventDefault(); closeAllActionDropdowns(); openCustomerDocPdfModal(this.href, {{ json_encode($sjPreviewTitle) }});"
                                       class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Lihat Layout Surat Jalan (PDF)</span>
                                    </a>
                                    @if (Auth::user()?->canEditMasterCustomer())
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" 
                                            class="action-dropdown-item" 
                                            onclick="closeAllActionDropdowns(); editCustomer({{ $item->customer_id }}, {{ json_encode($item->customer_cd) }}, {{ json_encode($item->customer_nm) }}, {{ json_encode($item->kontak_no ?? '') }}, {{ json_encode($item->alamat_txt ?? '') }}, {{ json_encode($item->klasifikasi ?? 'MANUAL') }}, {{ json_encode($item->wilayah ?? '') }}, {{ json_encode($item->kode_pelanggan ?? '') }}, {{ json_encode($item->top_txt ?? '') }}, {{ json_encode($item->default_ppn ?? 'NON_PPN') }}, {{ json_encode($item->fax_no ?? '') }}, {{ json_encode($item->resolveHargaTier()) }}, {{ json_encode($item->resolveEffectiveFakturLayoutCd()) }}, {{ json_encode($item->resolveEffectiveSuratJalanLayoutCd()) }}, {{ json_encode($item->resolveEffectiveFakturFormatCd()) }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Data Customer</span>
                                        </button>
                                    @endif

                                    @if (Auth::user()?->canDeleteMasterCustomer())
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" 
                                            class="action-dropdown-item danger-item" 
                                            onclick="closeAllActionDropdowns(); openDeleteCustomerModal({{ $item->customer_id }}, '{{ addslashes($item->customer_cd) }}', '{{ addslashes($item->customer_nm) }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus / Nonaktifkan</span>
                                        </button>
                                    @endif
                                </div>
                            @else
                                <span style="font-size: 0.75rem; color: #94a3b8;">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                            Tidak ada data customer yang cocok dengan filter aktif.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($customers->hasPages())
        <div style="padding: 1rem 1.5rem; border-top: 1px solid #f1f5f9;">
            {{ $customers->withQueryString()->links() }}
        </div>
    @endif
    </div>
</div>
</div>

{{-- MODALS --}}
@include('master_data.customer.partials.modal-create')
@include('master_data.customer.partials.modal-edit')
@include('master_data.customer.partials.modal-delete')
@include('master_data.customer.partials.modal-preview-dokumen')

@push('scripts')
<script>
    window.masterCustomerConfig = {
        baseUrl: "{{ url('master-customer') }}",
        csrfToken: "{{ csrf_token() }}"
    };
</script>
<script src="{{ asset('js/master/customer/customer-index.js') }}?v={{ filemtime(public_path('js/master/customer/customer-index.js')) }}"></script>
@endpush
@endsection
