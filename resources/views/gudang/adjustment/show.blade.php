@extends('layouts.app')

@section('title', 'Dokumen Adjustment: ' . $header->adj_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/adjustment/adjustment-index.css') }}?v={{ file_exists(public_path('css/gudang/adjustment/adjustment-index.css')) ? filemtime(public_path('css/gudang/adjustment/adjustment-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/adjustment/adjustment-show.css') }}?v={{ file_exists(public_path('css/gudang/adjustment/adjustment-show.css')) ? filemtime(public_path('css/gudang/adjustment/adjustment-show.css')) : time() }}">
@endpush

@section('content')
<div class="adj-show-wrapper">

    {{-- Breadcrumb --}}
    <nav class="adj-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('gudang.adjustment.index') }}">Gudang Bahan &amp; Material</a>
        <span class="adj-breadcrumb-sep">/</span>
        <a href="{{ route('gudang.adjustment.index') }}">Penyesuaian Stok</a>
        <span class="adj-breadcrumb-sep">/</span>
        <span class="adj-breadcrumb-current">{{ $header->adj_no }}</span>
    </nav>

    {{-- Header Dokumen --}}
    <div class="adj-show-header">
        <div>
            <div class="adj-header-kicker">Gudang Bahan &amp; Material</div>
            <div class="adj-show-title-row">
                <h1 class="adj-show-title">Dokumen Adjustment: {{ $header->adj_no }}</h1>
                @if($header->status_cd === 'DRAFT')
                    <span class="adj-pill-dot is-draft"><span class="dot"></span><span>DRAFT</span></span>
                @elseif(in_array($header->status_cd, ['POSTED', 'COMPLETED']))
                    <span class="adj-pill-dot is-posted"><span class="dot"></span><span>{{ $header->status_cd }}</span></span>
                @else
                    <span class="adj-pill-dot is-void"><span class="dot"></span><span>VOID</span></span>
                @endif
            </div>
            <p class="adj-show-subtitle">
                <span>Tanggal: <strong>{{ $header->adj_tgl ? $header->adj_tgl->format('d/m/Y') : '-' }}</strong></span>
                <span>&bull;</span>
                <span>Gudang: <strong>{{ $header->gudang->gudang_nm ?? '-' }}</strong></span>
            </p>
        </div>

        <div class="adj-show-actions no-print">
            <a href="{{ route('gudang.adjustment.worksheet-pdf', $header->adj_id) }}" target="_blank" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Cetak Worksheet</span>
            </a>
            <button type="button" onclick="window.print()" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Berita Acara</span>
            </button>
            @if($header->status_cd === 'DRAFT')
                @if(auth()->user()?->canCreateAdjustment())
                    <a href="{{ route('gudang.adjustment.edit', $header->adj_id) }}" class="btn-pill-outline">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span>Edit Draft</span>
                    </a>
                @endif
                @if(auth()->user()?->canApproveAdjustment())
                    <button type="button" onclick="openApproveModal({{ $header->adj_id }}, '{{ $header->adj_no }}')" class="btn-pill-dark">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Setujui &amp; Posting</span>
                    </button>
                @endif
            @endif
            @if($header->status_cd !== 'VOID' && auth()->user()?->canVoidAdjustment())
                <button type="button" onclick="openVoidModal({{ $header->adj_id }}, '{{ $header->adj_no }}')" class="btn-pill-danger-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                    </svg>
                    <span>Batalkan Dokumen</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 4 KPI Cards Ringkasan --}}
    <div class="adj-show-kpi-grid">
        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Total Komoditas</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value">{{ number_format($header->total_item) }} Item</div>
            <div class="adj-metric-footer">Komoditas dalam berita acara</div>
        </div>

        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Total Selisih Qty</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value {{ (float) $header->total_selisih_qty < 0 ? 'is-deficit' : ((float) $header->total_selisih_qty > 0 ? 'is-surplus' : '') }}">
                {{ (float) $header->total_selisih_qty > 0 ? '+' : '' }}{{ number_format((float) $header->total_selisih_qty, 2, ',', '.') }}
            </div>
            <div class="adj-metric-footer">Akumulasi kuantitas selisih fisik</div>
        </div>

        @if($canViewNilai ?? false)
            <div class="adj-metric-card">
                <div class="adj-metric-top">
                    <div class="adj-metric-header-left">
                        <span class="adj-metric-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                            </svg>
                        </span>
                        <span class="adj-metric-label">Net Dampak Persediaan</span>
                    </div>
                    <span class="adj-metric-dots">&bull;&bull;&bull;</span>
                </div>
                <div class="adj-metric-value {{ (float) $header->total_selisih_nilai < 0 ? 'is-deficit' : ((float) $header->total_selisih_nilai > 0 ? 'is-surplus' : '') }}">
                    {{ (float) $header->total_selisih_nilai < 0 ? '-' : ((float) $header->total_selisih_nilai > 0 ? '+' : '') }}Rp {{ number_format(abs((float) $header->total_selisih_nilai), 0, ',', '.') }}
                </div>
                <div class="adj-metric-footer">Dampak nilai buku persediaan</div>
            </div>
        @endif

        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Referensi Jurnal</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value">
                @if($header->jurnal)
                    <a href="{{ route('keuangan.jurnal.show', $header->jurnal->jurnal_id) }}" class="adj-jurnal-link">
                        {{ $header->jurnal->jurnal_no }}
                    </a>
                @else
                    Belum Posting
                @endif
            </div>
            <div class="adj-metric-footer">Jurnal penyesuaian otomatis</div>
        </div>
    </div>

    {{-- Detail Informasi Berita Acara & Tabel Item --}}
    <div class="adj-show-card">
        <div class="adj-section-heading">
            <h3 class="adj-section-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Ringkasan Berita Acara</span>
            </h3>
        </div>

        <div class="adj-meta-grid">
            <div>
                <span class="adj-meta-label">Nomor Dokumen</span>
                <p class="adj-meta-value is-mono">{{ $header->adj_no }}</p>
            </div>
            <div>
                <span class="adj-meta-label">Tanggal Pelaksanaan</span>
                <p class="adj-meta-value">{{ $header->adj_tgl ? $header->adj_tgl->format('d F Y') : '-' }}</p>
            </div>
            <div>
                <span class="adj-meta-label">Gudang Penyimpanan</span>
                <p class="adj-meta-value">{{ $header->gudang->gudang_nm ?? '-' }}</p>
            </div>
            <div>
                <span class="adj-meta-label">Jenis Dokumen</span>
                <p class="adj-meta-value">{{ str_replace('_', ' ', $header->kategori_adj ?: 'OPNAME_RUTIN') }}</p>
            </div>
            <div>
                <span class="adj-meta-label">Petugas Pencatat</span>
                <p class="adj-meta-value">{{ $header->created_by ?? '-' }}</p>
            </div>
            <div>
                <span class="adj-meta-label">Catatan Dokumen</span>
                <p class="adj-meta-value is-note">{{ $header->catatan_txt ?: '-' }}</p>
            </div>
            @if($header->jurnal)
                <div>
                    <span class="adj-meta-label">Jurnal Akuntansi</span>
                    <p class="adj-meta-value">
                        <a href="{{ route('keuangan.jurnal.show', $header->jurnal->jurnal_id) }}" class="adj-jurnal-link">
                            {{ $header->jurnal->jurnal_no }}
                        </a>
                    </p>
                </div>
            @endif
        </div>

        {{-- Tabel Detail Barang --}}
        <div class="adj-show-table-wrap">
            <table class="adj-show-table">
                <thead>
                    <tr>
                        <th class="is-center">No</th>
                        <th>Nama &amp; Kode Komoditas</th>
                        <th class="is-center">Satuan</th>
                        <th class="is-right">Persediaan Awal</th>
                        <th class="is-right">Persediaan Gudang</th>
                        <th class="is-right">Selisih Qty</th>
                        @if($canViewHarga ?? false)
                            <th class="is-right">@Harga Satuan</th>
                        @endif
                        @if($canViewNilai ?? false)
                            <th class="is-right">Total Selisih (Rp)</th>
                        @endif
                        <th>Keterangan / Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($header->details as $idx => $dtl)
                        @php
                            $barang = $dtl->barang;
                            $satuan = $barang->satuanDasar->satuan_cd ?? 'KG';
                            $stokSistem = (float) $dtl->stok_sistem_qty;
                            $stokFisik = (float) $dtl->stok_fisik_qty;
                            $hargaSatuan = (float) $dtl->harga_satuan;
                            $totalSistemNilai = (float) ($dtl->total_sistem_nilai ?: ($stokSistem * $hargaSatuan));
                            $totalFisikNilai = (float) ($dtl->total_fisik_nilai ?: ($stokFisik * $hargaSatuan));
                            $selisihQty = (float) $dtl->selisih_qty;
                            $selisihNilai = (float) $dtl->total_selisih_nilai;
                            $gradeCd = strtoupper(trim((string) ($dtl->grade_cd ?? '')));
                            $gradeClass = match ($gradeCd) {
                                'A' => 'is-grade-a',
                                'B' => 'is-grade-b',
                                'C', 'REJECT' => 'is-grade-c',
                                default => 'is-match',
                            };
                        @endphp
                        <tr>
                            <td class="adj-show-row-num">{{ $idx + 1 }}</td>
                            <td>
                                <div class="adj-show-item-cell">
                                    <span class="adj-show-item-name">{{ $barang->barang_nm ?? '-' }}</span>
                                    <span class="adj-show-item-sub">
                                        {{ $barang->barang_cd ?? '-' }}
                                        @if($dtl->batch_no)
                                            &bull; Batch: <strong>{{ $dtl->batch_no }}</strong>
                                        @endif
                                        @if($gradeCd !== '' && $gradeCd !== 'NON-GRADE')
                                            <span class="adj-pill-dot {{ $gradeClass }}">
                                                <span class="dot"></span>
                                                <span>Grade {{ $gradeCd }}</span>
                                            </span>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td class="is-center">
                                <span class="adj-unit-pill">{{ $satuan }}</span>
                            </td>
                            <td class="is-right">
                                <div class="adj-num-main">{{ number_format($stokSistem, 2, ',', '.') }}</div>
                                @if($canViewNilai ?? false)
                                    <div class="adj-num-sub">Rp {{ number_format($totalSistemNilai, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="is-right">
                                <div class="adj-num-main">{{ number_format($stokFisik, 2, ',', '.') }}</div>
                                @if($canViewNilai ?? false)
                                    <div class="adj-num-sub">Rp {{ number_format($totalFisikNilai, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="is-right">
                                @if($selisihQty < 0)
                                    <span class="adj-pill-dot is-deficit"><span class="dot"></span><span>{{ number_format($selisihQty, 2, ',', '.') }}</span></span>
                                @elseif($selisihQty > 0)
                                    <span class="adj-pill-dot is-surplus"><span class="dot"></span><span>+{{ number_format($selisihQty, 2, ',', '.') }}</span></span>
                                @else
                                    <span class="adj-pill-dot is-match"><span class="dot"></span><span>0,00</span></span>
                                @endif
                            </td>
                            @if($canViewHarga ?? false)
                                <td class="is-right">
                                    <span class="adj-num-main">Rp {{ number_format($hargaSatuan, 0, ',', '.') }}</span>
                                </td>
                            @endif
                            @if($canViewNilai ?? false)
                                <td class="is-right">
                                    <span class="adj-nilai-diff {{ $selisihNilai < 0 ? 'is-deficit' : ($selisihNilai > 0 ? 'is-surplus' : 'is-match') }}">
                                        {{ $selisihNilai < 0 ? '-' : ($selisihNilai > 0 ? '+' : '') }}Rp {{ number_format(abs($selisihNilai), 0, ',', '.') }}
                                    </span>
                                </td>
                            @endif
                            <td>
                                <span class="adj-catatan-text">{{ $dtl->alasan_txt ?: '-' }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kolom Tanda Tangan Berita Acara Cetak --}}
        <div class="adj-signature-grid">
            <div>
                <p class="adj-signature-role">Dihitung &amp; Dibuat Oleh,</p>
                <div class="adj-signature-space"></div>
                <p class="adj-signature-name">( {{ $header->created_by ?? 'Petugas Gudang' }} )</p>
                <p class="adj-signature-title">Petugas Tim Opname</p>
            </div>
            <div>
                <p class="adj-signature-role">Diverifikasi Oleh,</p>
                <div class="adj-signature-space"></div>
                <p class="adj-signature-name">( ......................................... )</p>
                <p class="adj-signature-title">Kepala Gudang</p>
            </div>
            <div>
                <p class="adj-signature-role">Disetujui Oleh,</p>
                <div class="adj-signature-space"></div>
                <p class="adj-signature-name">( ......................................... )</p>
                <p class="adj-signature-title">Pimpinan / Manajer Operasional</p>
            </div>
        </div>
    </div>

</div>

@include('gudang.adjustment.partials.modal-void')
@include('gudang.adjustment.partials.modal-approve')
@endsection

@push('scripts')
    <script>
        window.adjIndexConfig = {
            voidUrlTemplate: "{{ route('gudang.adjustment.void', ['id' => '__ID__']) }}",
            approveUrlTemplate: "{{ route('gudang.adjustment.approve', ['id' => '__ID__']) }}"
        };
    </script>
    <script src="{{ asset('js/gudang/adjustment/adjustment-index.js') }}?v={{ file_exists(public_path('js/gudang/adjustment/adjustment-index.js')) ? filemtime(public_path('js/gudang/adjustment/adjustment-index.js')) : time() }}"></script>
@endpush
