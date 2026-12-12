@extends('layouts.app')

@section('title', 'Surat Jalan Retur ' . $retur->retur_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/retur/retur-show.css') }}?v={{ file_exists(public_path('css/gudang/retur/retur-show.css')) ? filemtime(public_path('css/gudang/retur/retur-show.css')) : time() }}">
@endpush

@section('content')
@php
    $canVoid = $retur->status_cd === 'COMPLETED' && empty($retur->hutang_id) && Auth::user()?->canDeleteRetur();
    $dppNominal = (float) ($retur->dpp_nominal ?? 0);
    $ppnPersen = (float) ($retur->ppn_persen ?? 0);
    $ppnNominal = (float) ($retur->ppn_nominal ?? 0);
    $totalNominal = (float) ($retur->total_nominal ?? 0);
    if ($dppNominal <= 0 && $totalNominal > 0) {
        $dppNominal = $totalNominal - $ppnNominal;
    }
@endphp

{{-- KOP SURAT CETAK (PRINT-ONLY) --}}
<div class="print-only retur-print-kop">
    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
        <div>
            <h2 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0;">PT. MIRASA FOOD INDUSTRY</h2>
            <p style="font-size: 0.75rem; color: #475569; margin: 0.2rem 0 0 0;">
                Pabrik Pengolahan F&amp;B Singkong &bull; Jl. Munggur No. 2 Ambartawang, Magelang
            </p>
        </div>
        <div style="text-align: right;">
            <strong style="font-size: 1.05rem; color: #0f172a; display: block;">SURAT JALAN PENGEMBALIAN BARANG (RETUR)</strong>
            <span style="font-family: monospace; font-size: 0.95rem; font-weight: 700;">{{ $retur->retur_no }}</span>
        </div>
    </div>
</div>

{{-- HEADER WEB VIEW --}}
<div class="no-print retur-show-header">
    <div>
        <a href="{{ route('gudang.retur.index') }}" class="retur-back-link">
            &larr; Kembali ke Daftar Retur
        </a>
        <div class="retur-show-title-row">
            <h1 class="retur-show-title">{{ $retur->retur_no }}</h1>
            @if ($retur->status_cd === 'CANCELLED')
                <span class="retur-badge retur-badge-cancelled">CANCELLED</span>
            @else
                <span class="retur-badge retur-badge-completed">COMPLETED</span>
            @endif

            @if ($retur->tindakan_cd === 'REPLACE')
                <span class="retur-badge retur-badge-neutral">Ganti Barang Baru (Replace)</span>
            @elseif ($retur->tindakan_cd === 'REFUND_TUNAI')
                <span class="retur-badge retur-badge-neutral">Refund Tunai / Transfer</span>
            @else
                <span class="retur-badge retur-badge-neutral">Potong Tagihan (Credit Note)</span>
            @endif
        </div>
    </div>

    <div class="retur-show-actions">
        <a href="{{ route('gudang.retur.berita_acara', $retur->retur_id) }}" class="retur-btn-neutral">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>Cetak Berita Acara Retur</span>
        </a>
        <button type="button" onclick="window.print()" class="retur-btn-neutral">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            <span>Cetak Surat Jalan Retur</span>
        </button>
        @if ($canVoid)
            <button type="button" onclick="openVoidReturModal({{ $retur->retur_id }}, '{{ e($retur->retur_no) }}')" class="retur-btn-danger">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>Batalkan / Void Retur</span>
            </button>
        @endif
        @if (Auth::user()?->canCreateRetur())
            <a href="{{ route('gudang.retur.create') }}" class="retur-btn-primary">
                <span>+ Buat Retur Baru</span>
            </a>
        @endif
    </div>
</div>

{{-- INFORMASI SUPPLIER & KESEPAKATAN RETUR --}}
<div class="retur-show-grid">
    <div class="retur-card">
        <div class="retur-card-header">
            Detail Pihak Supplier &amp; Gudang Asal
        </div>
        <div class="retur-card-body">
            <div class="retur-info-two-col">
                <div>
                    <span class="retur-field-caption">Mitra Supplier Tujuan</span>
                    <strong style="font-size: 1rem; color: #0f172a;">{{ $retur->supplier?->supplier_nm ?? '-' }}</strong>
                    <p style="color: #64748b; font-size: 0.825rem; margin-top: 0.25rem; margin-bottom: 0; line-height: 1.5;">
                        Kode: {{ $retur->supplier?->supplier_cd ?? '-' }}<br>
                        Alamat: {{ $retur->supplier?->alamat_txt ?? '-' }}<br>
                        Kontak: {{ $retur->supplier?->kontak_no ?? '-' }}
                    </p>
                </div>
                <div>
                    <span class="retur-field-caption">Gudang Asal Pengeluaran</span>
                    <strong style="font-size: 1rem; color: #0f172a;">{{ $retur->gudang?->gudang_nm ?? '-' }}</strong>
                    <p style="color: #64748b; font-size: 0.825rem; margin-top: 0.25rem; margin-bottom: 0; line-height: 1.5;">
                        Kode Gudang: {{ $retur->gudang?->gudang_cd ?? '-' }}<br>
                        Tanggal Keluar: <strong>{{ $retur->retur_tgl ? $retur->retur_tgl->format('d F Y') : '-' }}</strong>
                    </p>
                </div>
            </div>

            @if ($retur->alasan_txt)
                <div style="margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid #f1f5f9;">
                    <span class="retur-field-caption">Catatan / Alasan Retur</span>
                    <p style="color: #0f172a; font-size: 0.875rem; margin-top: 0.2rem; margin-bottom: 0; font-weight: 500; white-space: pre-line;">{{ $retur->alasan_txt }}</p>
                </div>
            @endif
        </div>
    </div>

    <div class="retur-card">
        <div class="retur-card-header">
            Status, Referensi &amp; Audit
        </div>
        <div class="retur-card-body retur-meta-stack">
            <div>
                <span class="retur-field-caption">Referensi Purchase Order (PO)</span>
                @if ($retur->po)
                    <a href="{{ route('gudang.po.show', $retur->po_id) }}" class="retur-link-doc">
                        {{ $retur->po->po_no }}
                    </a>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem;">
                        Status PO: <span class="retur-badge retur-badge-neutral">{{ $retur->po->status_cd }}</span>
                    </div>
                @else
                    <span style="color: #475569; font-weight: 600; font-size: 0.85rem;">Non-PO (Pembelian Langsung / Bebas)</span>
                @endif
            </div>

            @if (!empty($retur->terima_id))
                <div>
                    <span class="retur-field-caption">GRN Asal</span>
                    <a href="{{ route('gudang.terima.show', $retur->terima_id) }}" class="retur-link-doc">
                        {{ $retur->penerimaan?->terima_no ?? ('GRN #' . $retur->terima_id) }}
                    </a>
                </div>
            @endif

            @if (!empty($retur->hutang_id))
                <div>
                    <span class="retur-field-caption">Faktur Pembelian (Potong Hutang)</span>
                    <a href="{{ route('keuangan.hutang.show', $retur->hutang_id) }}" class="retur-link-doc">
                        {{ $retur->hutang?->hutang_no ?? ('Faktur #' . $retur->hutang_id) }}
                    </a>
                </div>
            @elseif ($retur->tindakan_cd === 'CREDIT_NOTE' && $retur->status_cd !== 'CANCELLED')
                <div>
                    <span class="retur-field-caption">Status Kompensasi Hutang</span>
                    <span class="retur-badge retur-badge-neutral">Belum Diklaim ke Faktur</span>
                </div>
            @endif

            @if ($retur->suratjalan_supplier_no)
                <div>
                    <span class="retur-field-caption">No SJ Asal Supplier</span>
                    <strong style="color: #0f172a; font-size: 0.875rem;">{{ $retur->suratjalan_supplier_no }}</strong>
                </div>
            @endif

            <div style="padding-top: 0.6rem; border-top: 1px solid #f1f5f9;">
                <span class="retur-field-caption">Kesepakatan Retur</span>
                @if ($retur->tindakan_cd === 'REPLACE')
                    <div style="color: #0f172a; font-weight: 700; font-size: 0.85rem;">
                        Supplier Mengirim Ulang (Replace)
                    </div>
                    <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem; margin-bottom: 0;">
                        Kuota PO dibuka kembali agar barang pengganti dapat diterima di form Barang Masuk.
                    </p>
                @elseif ($retur->tindakan_cd === 'REFUND_TUNAI')
                    <div style="color: #0f172a; font-weight: 700; font-size: 0.85rem;">
                        Refund Tunai / Transfer Supplier
                    </div>
                    <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem; margin-bottom: 0;">
                        Pengembalian dana langsung dari supplier tanpa memotong faktur hutang.
                    </p>
                @else
                    <div style="color: #0f172a; font-weight: 700; font-size: 0.85rem;">
                        Potong Tagihan Pembayaran (Credit Note)
                    </div>
                    <p style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem; margin-bottom: 0;">
                        Nilai retur ini memotong kewajiban pembayaran faktur supplier.
                    </p>
                @endif
            </div>

            <div class="retur-audit-box">
                <div>Dibuat oleh: <strong style="color: #0f172a;">{{ $retur->created_by ?? '-' }}</strong></div>
                <div>Waktu dibuat: <strong style="color: #0f172a;">{{ $retur->created_at ? $retur->created_at->format('d/m/Y H:i') : '-' }}</strong></div>
                <div>Diperbarui oleh: <strong style="color: #0f172a;">{{ $retur->updated_by ?? '-' }}</strong></div>
            </div>
        </div>
    </div>
</div>

{{-- TABEL RINCIAN ITEM RETUR --}}
<div class="retur-card" style="margin-bottom: 1.25rem;">
    <div class="retur-card-header">
        Rincian Barang yang Dikeluarkan &amp; Dikembalikan ke Supplier
    </div>
    <div style="overflow-x: auto;">
        <table class="retur-detail-table">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">No</th>
                    <th>Nama Barang &amp; Kode</th>
                    <th style="width: 170px;">Nomor Batch</th>
                    <th style="width: 130px; text-align: right;">Qty Retur</th>
                    <th style="width: 95px;">Satuan</th>
                    <th style="width: 140px; text-align: right;">Harga Satuan</th>
                    <th style="width: 150px; text-align: right;">Subtotal Nilai</th>
                    <th style="min-width: 200px;">Alasan Kerusakan / Reject</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($retur->details as $index => $item)
                    <tr>
                        <td style="text-align: center; color: #64748b;">{{ $index + 1 }}</td>
                        <td>
                            <strong style="color: #0f172a; font-size: 0.9rem;">{{ $item->barang?->barang_nm ?? '-' }}</strong>
                            <div style="font-size: 0.75rem; color: #64748b; font-family: monospace;">{{ $item->barang?->barang_cd ?? '-' }}</div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                <span class="retur-badge retur-badge-neutral" style="font-family: monospace;">
                                    {{ $item->batch_no }}
                                </span>
                                @if (!empty($item->grade_cd))
                                    <span class="retur-badge retur-badge-neutral" style="font-weight: 700; color: #0f172a; border: 1px solid #cbd5e1;">
                                        Grade {{ $item->grade_cd }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td style="text-align: right; font-weight: 700; font-size: 0.95rem; color: #0f172a; font-family: monospace;">
                            {{ number_format((float) $item->retur_qty, 2, ',', '.') }}
                        </td>
                        <td>
                            <span class="retur-badge retur-badge-neutral">
                                {{ $item->barang?->satuanDasar?->satuan_nm ?? '-' }}
                            </span>
                        </td>
                        <td style="text-align: right; color: #475569; font-size: 0.85rem; font-family: monospace;">
                            Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                        </td>
                        <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.9rem; font-family: monospace;">
                            Rp {{ number_format((float) $item->subtotal_nominal, 0, ',', '.') }}
                        </td>
                        <td>
                            @if ($item->alasan_reject)
                                <div style="color: #0f172a; font-weight: 600; font-size: 0.825rem;">
                                    {{ $item->alasan_reject }}
                                </div>
                            @endif
                            @if ($item->catatan_txt)
                                <div style="color: #64748b; font-size: 0.75rem; margin-top: 2px;">
                                    {{ $item->catatan_txt }}
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" style="text-align: right; font-size: 0.85rem; color: #475569; font-weight: 600;">
                        DPP Retur:
                    </td>
                    <td style="text-align: right; font-size: 0.9rem; color: #0f172a; font-weight: 700; font-family: monospace;">
                        Rp {{ number_format($dppNominal, 0, ',', '.') }}
                    </td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="6" style="text-align: right; font-size: 0.85rem; color: #475569; font-weight: 600;">
                        PPN ({{ number_format($ppnPersen, 2, ',', '.') }}%):
                    </td>
                    <td style="text-align: right; font-size: 0.9rem; color: #0f172a; font-weight: 700; font-family: monospace;">
                        Rp {{ number_format($ppnNominal, 0, ',', '.') }}
                    </td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="6" style="text-align: right; padding: 0.85rem 0.9rem; font-size: 0.95rem; color: #0f172a; font-weight: 800;">
                        TOTAL NILAI RETUR:
                    </td>
                    <td style="text-align: right; padding: 0.85rem 0.9rem; font-size: 1.15rem; color: #0f172a; font-weight: 800; font-family: monospace;">
                        Rp {{ number_format($totalNominal, 0, ',', '.') }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- AREA TANDA TANGAN --}}
<div class="retur-sign-card">
    <div style="font-size: 0.85rem; color: #64748b; margin-bottom: 1.25rem; text-align: center;">
        Dokumen ini sah sebagai tanda pengembalian fisik barang cacat/rusak dari Gudang PT. Mirasa Food Industry kepada Supplier.
    </div>
    <div class="retur-sign-grid">
        <div>
            <div class="retur-sign-role">Yang Mengeluarkan (Gudang/QC)</div>
            <div class="retur-sign-line">( {{ $retur->created_by ?? 'Petugas Gudang' }} )</div>
        </div>
        <div>
            <div class="retur-sign-role">Yang Membawa / Ekspedisi Supplier</div>
            <div class="retur-sign-line">( Sopir / Driver Supplier )</div>
        </div>
        <div>
            <div class="retur-sign-role">Mengetahui (Purchasing / Manager)</div>
            <div class="retur-sign-line">( Kepala Bagian )</div>
        </div>
    </div>
</div>

@include('gudang.retur.partials.modal-void-retur')
@endsection

@push('scripts')
    <script>
        window.returShowConfig = {
            voidBaseUrl: "{{ url('/gudang/retur') }}"
        };
    </script>
    <script src="{{ asset('js/gudang/retur/retur-show.js') }}?v={{ file_exists(public_path('js/gudang/retur/retur-show.js')) ? filemtime(public_path('js/gudang/retur/retur-show.js')) : time() }}"></script>
@endpush
