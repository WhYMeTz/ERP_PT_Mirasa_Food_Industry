@extends('layouts.app')

@section('title', 'Detail Resep ' . $bom->bom_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/resep/resep-show.css') }}?v={{ file_exists(public_path('css/master/resep/resep-show.css')) ? filemtime(public_path('css/master/resep/resep-show.css')) : time() }}">
@endpush

@section('content')
@php
    $satuanTarget = $bom->barangJadi?->satuanDasar?->satuan_nm ?? 'Unit';
    $jenisCd = strtoupper((string) ($bom->barangJadi?->jenisBarang?->jenis_barang_cd ?? ''));
    $rawMaterialsData = $bom->details->map(function ($d) {
        return [
            'nama'     => $d->barangMentah?->barang_nm ?? '-',
            'kode'     => $d->barangMentah?->barang_cd ?? '-',
            'qty_base' => (float) $d->kebutuhan_qty,
            'satuan'   => $d->barangMentah?->satuanDasar?->satuan_nm ?? 'Unit',
        ];
    })->values();
@endphp

<div class="bom-show-wrapper">

    {{-- 1. BREADCRUMB --}}
    <nav class="bom-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('master.resep.index') }}">Master Data &amp; Produksi</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('master.resep.index') }}">Formula Resep (BOM)</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $bom->bom_no }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="bom-header-bar no-print">
        <div>
            <div class="bom-header-title-wrap">
                <a href="{{ route('master.resep.index') }}"
                   class="bom-back-link"
                   aria-label="Kembali ke daftar formula resep"
                   title="Kembali ke Daftar Resep">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1 class="text-mono">{{ $bom->bom_no }}</h1>
                <div class="bom-header-pills">
                    <span class="bom-badge bom-badge-active">Aktif</span>
                    @if ($jenisCd)
                        <span class="bom-badge bom-badge-neutral">{{ $jenisCd }}</span>
                    @endif
                </div>
            </div>
            <p class="bom-header-subtitle">{{ $bom->bom_nm }}</p>
        </div>

        <div class="bom-header-actions">
            <button type="button" class="btn-pill-outline" onclick="window.print()">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Standar Resep</span>
            </button>
            @if (Auth::user()?->canEditMasterResep())
                <a href="{{ route('master.resep.edit', $bom->bom_id) }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Edit Formula</span>
                </a>
            @endif
        </div>
    </div>

    {{-- KOP SURAT PRINT --}}
    <div class="print-header">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 800; margin: 0; color: #000;">PT MIRASA FOOD INDUSTRY</h2>
                <p style="margin: 0; font-size: 0.85rem; color: #333;">Pabrik Pengolahan F&amp;B Singkong &bull; Ambartawang, Magelang</p>
            </div>
            <div style="text-align: right;">
                <h3 style="font-size: 1rem; font-weight: 700; margin: 0;">FORMULA RESEP PRODUKSI (BOM)</h3>
                <p style="margin: 0; font-size: 0.85rem; font-family: monospace;">{{ $bom->bom_no }}</p>
            </div>
        </div>
    </div>

    {{-- 3. 4 KPI SUMMARY CARDS --}}
    <div class="bom-kpi-grid">
        <div class="bom-kpi-card">
            <div class="bom-kpi-label">Produk Target (Output)</div>
            <div class="bom-kpi-value">{{ $bom->barangJadi?->barang_nm ?? '-' }}</div>
            <div class="bom-kpi-footer text-mono">Kode: {{ $bom->barangJadi?->barang_cd ?? '-' }}</div>
        </div>
        <div class="bom-kpi-card">
            <div class="bom-kpi-label">Ukuran Batch Standar</div>
            <div class="bom-kpi-value tabular-nums">{{ number_format((float) $bom->batch_ukuran_qty, 0, ',', '.') }} {{ $satuanTarget }}</div>
            <div class="bom-kpi-footer">Basis kalkulasi kebutuhan bahan</div>
        </div>
        <div class="bom-kpi-card">
            <div class="bom-kpi-label">Total Komponen</div>
            <div class="bom-kpi-value tabular-nums">{{ $bom->details->count() }} Bahan</div>
            <div class="bom-kpi-footer">Bahan baku &amp; penolong aktif</div>
        </div>
        <div class="bom-kpi-card">
            <div class="bom-kpi-label">Terakhir Diperbarui</div>
            <div class="bom-kpi-value tabular-nums" style="font-size: 1rem;">
                {{ $bom->updated_at ? $bom->updated_at->format('d/m/Y H:i') : '-' }}
            </div>
            <div class="bom-kpi-footer">Dibuat: {{ $bom->created_at ? $bom->created_at->format('d/m/Y') : '-' }}</div>
        </div>
    </div>

    {{-- 4. SPESIFIKASI & CATATAN --}}
    <div class="bom-card">
        <div class="bom-card-header">
            <h2 class="bom-card-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Spesifikasi Formula</span>
            </h2>
            <span class="bom-badge bom-badge-neutral">Standard BOM</span>
        </div>
        <div class="bom-card-body">
            <div class="bom-meta-grid">
                <div>
                    <span class="bom-meta-label">Nomor Dokumen</span>
                    <span class="bom-meta-value text-mono">{{ $bom->bom_no }}</span>
                </div>
                <div>
                    <span class="bom-meta-label">Nama Formula Resep</span>
                    <span class="bom-meta-value">{{ $bom->bom_nm }}</span>
                </div>
                <div>
                    <span class="bom-meta-label">Jenis Produk Output</span>
                    <span class="bom-meta-value">{{ $bom->barangJadi?->jenisBarang?->jenis_barang_nm ?? '-' }}</span>
                </div>
                <div>
                    <span class="bom-meta-label">Catatan Khusus / QC</span>
                    <span class="bom-meta-value" style="font-weight: 500; color: #334155;">{{ $bom->catatan_txt ?: '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. TABEL KOMPOSISI BAHAN --}}
    <div class="bom-card">
        <div class="bom-card-header">
            <h2 class="bom-card-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <span>Daftar Komposisi Bahan (Per {{ number_format((float) $bom->batch_ukuran_qty, 0, ',', '.') }} {{ $satuanTarget }})</span>
            </h2>
            <span class="bom-badge bom-badge-neutral tabular-nums">{{ $bom->details->count() }} Komponen</span>
        </div>
        <div class="bom-table-scroll">
            <table class="bom-table">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="width: 140px;">Kode Bahan</th>
                        <th>Nama Bahan Baku / Penolong</th>
                        <th style="width: 160px;">Kategori</th>
                        <th style="width: 160px; text-align: right;">Takaran Standar</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bom->details as $idx => $dtl)
                        <tr>
                            <td style="text-align: center; color: #64748b;" class="tabular-nums">{{ $idx + 1 }}</td>
                            <td class="text-mono" style="font-weight: 600; color: #0f172a;">
                                {{ $dtl->barangMentah?->barang_cd ?? '-' }}
                            </td>
                            <td style="font-weight: 600; color: #0f172a;">
                                {{ $dtl->barangMentah?->barang_nm ?? '-' }}
                            </td>
                            <td style="color: #64748b;">
                                {{ $dtl->barangMentah?->jenisBarang?->jenis_barang_nm ?? '-' }}
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a;" class="tabular-nums">
                                {{ number_format((float) $dtl->kebutuhan_qty, 2, ',', '.') }}
                                <span style="color: #64748b; font-weight: 500; font-size: 0.75rem;">{{ $dtl->barangMentah?->satuanDasar?->satuan_nm }}</span>
                            </td>
                            <td style="color: #64748b;">
                                {{ $dtl->catatan_txt ?: '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 6. WIDGET SIMULATOR INTERAKTIF --}}
    <div class="bom-card no-print">
        <div class="bom-card-header">
            <div>
                <h2 class="bom-card-title">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    <span>Simulasi Kebutuhan Bahan Produksi</span>
                </h2>
                <p class="bom-card-subtitle">Hitung kebutuhan bahan secara proporsional berdasarkan target kuantitas produksi.</p>
            </div>
        </div>
        <div class="bom-card-body">
            <div class="bom-sim-controls">
                <label for="simTargetQty" class="bom-sim-label">Target Produksi:</label>
                <div class="bom-sim-input-group">
                    <input type="number" id="simTargetQty" value="{{ (float) $bom->batch_ukuran_qty }}" min="1" step="1" class="bom-sim-input tabular-nums">
                    <span class="bom-sim-unit">{{ $satuanTarget }}</span>
                </div>
            </div>

            <div class="bom-table-scroll">
                <table class="bom-table">
                    <thead>
                        <tr>
                            <th>Nama Bahan</th>
                            <th style="text-align: right;">Takaran Standar (Per {{ number_format((float) $bom->batch_ukuran_qty, 0, ',', '.') }})</th>
                            <th style="text-align: right;">Total Kebutuhan</th>
                            <th>Satuan</th>
                        </tr>
                    </thead>
                    <tbody id="simTableBody">
                        {{-- Live updated via resep-show.js --}}
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
    <script>
        window.resepShowConfig = {
            batchBase: {{ (float) $bom->batch_ukuran_qty }},
            rawMaterials: @json($rawMaterialsData)
        };
    </script>
    <script src="{{ asset('js/master/resep/resep-show.js') }}?v={{ file_exists(public_path('js/master/resep/resep-show.js')) ? filemtime(public_path('js/master/resep/resep-show.js')) : time() }}"></script>
@endpush
