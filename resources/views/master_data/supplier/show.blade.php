@extends('layouts.app')

@section('title', 'Detail Supplier ' . $supplier->supplier_cd . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/supplier/supplier-show.css') }}?v={{ file_exists(public_path('css/master/supplier/supplier-show.css')) ? filemtime(public_path('css/master/supplier/supplier-show.css')) : time() }}">
@endpush

@section('content')
@php
    $canEdit = Auth::user()?->canEditMasterSupplier();
    $canDelete = Auth::user()?->canDeleteMasterSupplier();
    $bankRekDisplay = collect([$supplier->bank_nm, $supplier->rekening_no])->filter()->implode(' - ');
@endphp

<div class="sup-show-wrapper">
    {{-- 1. BREADCRUMB --}}
    <nav class="sup-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('master.supplier.index') }}">Master Data</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('master.supplier.index') }}">Master Supplier</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $supplier->supplier_cd }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="sup-show-header">
        <div>
            <div class="sup-show-kicker">DETAIL MASTER SUPPLIER</div>
            <div class="sup-show-title-row">
                <a href="{{ route('master.supplier.index') }}" class="erp-back-link" aria-label="Kembali ke daftar supplier">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>{{ $supplier->supplier_nm }}</h1>
                <div class="sup-show-pills">
                    <span class="sup-pill sup-pill-code">{{ $supplier->supplier_cd }}</span>
                    @if ($supplier->active_st)
                        <span class="sup-pill sup-pill-active">
                            <span class="sup-status-dot"></span>
                            <span>Aktif</span>
                        </span>
                    @else
                        <span class="sup-pill sup-pill-inactive">
                            <span class="sup-status-dot"></span>
                            <span>Nonaktif</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="sup-show-actions">
            @if ($canEdit)
                <a href="{{ route('master.supplier.edit', $supplier->supplier_id) }}" class="btn-show-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Edit Supplier</span>
                </a>
            @endif

            @if ($canDelete)
                <button type="button"
                        class="btn-show-danger"
                        onclick='openDeleteSupplierModal({{ $supplier->supplier_id }}, @json($supplier->supplier_cd), @json($supplier->supplier_nm))'>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 3. 4 RINGKASAN METRIK (IDENTIK DENGAN POPUP DETAIL) --}}
    <div class="sup-summary-grid">
        <div class="sup-summary-card">
            <div class="sup-summary-label">Total PO</div>
            <div class="sup-summary-value tabular-nums">{{ number_format($stats['total_po'], 0, ',', '.') }} PO</div>
            <div class="sup-summary-sub tabular-nums">Rp {{ number_format($stats['total_nilai_po'], 0, ',', '.') }}</div>
        </div>

        <div class="sup-summary-card">
            <div class="sup-summary-label">Total Tagihan Hutang</div>
            <div class="sup-summary-value tabular-nums">Rp {{ number_format($stats['total_tagihan'], 0, ',', '.') }}</div>
            <div class="sup-summary-sub tabular-nums">{{ number_format($stats['total_faktur'], 0, ',', '.') }} faktur</div>
        </div>

        <div class="sup-summary-card">
            <div class="sup-summary-label">Sisa Hutang Aktif</div>
            <div class="sup-summary-value tabular-nums">Rp {{ number_format($stats['sisa_hutang'], 0, ',', '.') }}</div>
            <div class="sup-summary-sub">TOP standar: {{ $supplier->top_hari ?? 14 }} hari</div>
        </div>

        <div class="sup-summary-card">
            <div class="sup-summary-label">Kode Batch Singkat</div>
            <div class="sup-summary-value text-mono">{{ $batchCodePreview }}</div>
            <div class="sup-summary-sub">Singkatan otomatis batch</div>
        </div>
    </div>

    {{-- 4. KARTU PROFIL & KONTAK/BANK (2 KOLOM) --}}
    <div class="sup-detail-grid">
        <div class="sup-card">
            <div class="sup-card-header">
                <span class="sup-card-label">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Profil &amp; Klasifikasi</span>
                </span>
                <span class="sup-card-badge">Master</span>
            </div>
            <div class="sup-card-body">
                <div class="sup-kv-rows">
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Kode Supplier</span>
                        <span class="sup-kv-val text-mono">{{ $supplier->supplier_cd }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Nama Supplier</span>
                        <span class="sup-kv-val">{{ $supplier->supplier_nm }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Jenis Supplier</span>
                        <span class="sup-kv-val">{{ $supplier->jenisSupplier?->jenis_supplier_nm ?? '-' }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Kota / Kabupaten</span>
                        <span class="sup-kv-val">{{ $supplier->kota_nm ?: '-' }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Alamat</span>
                        <span class="sup-kv-val">{{ $supplier->alamat_txt ?: '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="sup-card">
            <div class="sup-card-header">
                <span class="sup-card-label">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                    <span>Kontak, Pajak &amp; Rekening Pembayaran</span>
                </span>
                <span class="sup-card-badge">Administrasi</span>
            </div>
            <div class="sup-card-body">
                <div class="sup-kv-rows">
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">PIC / Contact Person</span>
                        <span class="sup-kv-val">{{ $supplier->cp_nm ?: '-' }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Telepon / WhatsApp</span>
                        <span class="sup-kv-val">{{ $supplier->kontak_no ?: '-' }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Email</span>
                        <span class="sup-kv-val">{{ $supplier->email ?: '-' }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">NPWP</span>
                        <span class="sup-kv-val text-mono">{{ $supplier->npwp_no ?: '-' }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Bank &amp; Rekening</span>
                        <span class="sup-kv-val">{{ $bankRekDisplay !== '' ? $bankRekDisplay : '-' }}</span>
                    </div>
                    <div class="sup-kv-row">
                        <span class="sup-kv-key">Term of Payment (TOP)</span>
                        <span class="sup-kv-val">{{ $supplier->top_hari ?? 14 }} hari</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. META BAR PEMBUAT & PENGUBAH --}}
    <div class="sup-show-meta-bar">
        <div>
            <span class="sup-show-meta-label">Dibuat oleh:</span>
            <strong>{{ $auditMeta['created_by_nm'] ?? 'SYSTEM' }}</strong>
            <span class="sup-show-meta-time">{{ $auditMeta['created_at_fmt'] ?? '-' }}</span>
        </div>
        <div>
            <span class="sup-show-meta-label">Diubah terakhir:</span>
            <strong>{{ $auditMeta['updated_by_nm'] ?? 'SYSTEM' }}</strong>
            <span class="sup-show-meta-time">{{ $auditMeta['updated_at_fmt'] ?? '-' }}</span>
        </div>
    </div>

    {{-- 6. RIWAYAT PO TERBARU (MAKS 10) --}}
    <div class="sup-card">
        <div class="sup-card-header">
            <span class="sup-card-label">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <span>Riwayat PO Terbaru</span>
            </span>
            <span class="sup-card-badge">{{ $recentPosFormatted->count() }} PO</span>
        </div>

        @if ($recentPosFormatted->isEmpty())
            <div class="sup-empty-inline">Belum ada transaksi Purchase Order untuk supplier ini.</div>
        @else
            <div class="sup-history-table-wrap">
                <table class="sup-history-table">
                    <thead>
                        <tr>
                            <th>No. PO</th>
                            <th>Tanggal PO</th>
                            <th>Status</th>
                            <th style="text-align: right;">Total Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPosFormatted as $po)
                            <tr>
                                <td>
                                    <a href="{{ $po['show_url'] }}" class="sup-doc-link">
                                        {{ $po['po_no'] }}
                                    </a>
                                </td>
                                <td>{{ $po['po_tgl_fmt'] }}</td>
                                <td><span class="sup-status-chip">{{ $po['status_cd'] }}</span></td>
                                <td style="text-align: right;" class="tabular-nums">
                                    Rp {{ number_format($po['total_nominal'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- 7. RIWAYAT AUDIT & PERUBAHAN DATA (IDENTIK DENGAN POPUP) --}}
    <div class="sup-card">
        <div class="sup-card-header">
            <span class="sup-card-label">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Riwayat Audit &amp; Perubahan Data</span>
            </span>
            <span class="sup-card-badge">{{ $auditLogs->count() }} Aktivitas</span>
        </div>

        @if ($auditLogs->isEmpty())
            <div class="sup-empty-inline">Belum ada catatan audit perubahan.</div>
        @else
            <div class="sup-audit-list">
                @foreach ($auditLogs as $log)
                    @php
                        $aksi = strtoupper((string) ($log['aksi'] ?? 'UPDATE'));
                        $badgeClass = $aksi === 'CREATE' ? 'is-create' : ($aksi === 'DELETE' ? 'is-delete' : 'is-update');
                        $changes = is_array($log['perubahan_json'] ?? null) ? $log['perubahan_json'] : [];
                    @endphp
                    <div class="sup-audit-item">
                        <div class="sup-audit-item-head">
                            <div class="sup-audit-head-left">
                                <span class="sup-audit-badge {{ $badgeClass }}">{{ $aksi }}</span>
                                <span class="sup-audit-user">{{ $log['user_nm'] ?: 'SYSTEM' }}</span>
                            </div>
                            <span class="sup-audit-time">{{ $log['created_at_fmt'] ?? '-' }}</span>
                        </div>

                        @if (!empty($log['keterangan']))
                            <div class="sup-audit-desc">{{ $log['keterangan'] }}</div>
                        @endif

                        @if (!empty($changes))
                            <div class="sup-audit-changes">
                                @foreach ($changes as $fieldKey => $diff)
                                    @if (is_array($diff))
                                        <span class="sup-audit-change-pill">
                                            <span class="sup-audit-change-label">{{ $diff['label'] ?? $fieldKey }}:</span>
                                            <span class="sup-audit-old">{{ isset($diff['lama']) && $diff['lama'] !== '' ? $diff['lama'] : '-' }}</span>
                                            <span>-&gt;</span>
                                            <span class="sup-audit-new">{{ isset($diff['baru']) && $diff['baru'] !== '' ? $diff['baru'] : '-' }}</span>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@include('master_data.supplier.partials.modal-delete')
@endsection

@push('scripts')
<script>
    window.supplierShowConfig = {
        baseUrl: "{{ url('master-supplier') }}"
    };
</script>
<script src="{{ asset('js/master/supplier/supplier-show.js') }}?v={{ file_exists(public_path('js/master/supplier/supplier-show.js')) ? filemtime(public_path('js/master/supplier/supplier-show.js')) : time() }}"></script>
@endpush
