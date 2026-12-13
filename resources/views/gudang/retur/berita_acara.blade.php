@extends('layouts.app')

@section('title', 'Berita Acara Penolakan / Retur Barang - Retur #' . $retur->retur_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/retur/retur-berita-acara.css') }}?v={{ file_exists(public_path('css/gudang/retur/retur-berita-acara.css')) ? filemtime(public_path('css/gudang/retur/retur-berita-acara.css')) : time() }}">
@endpush

@section('content')
@php
    \Carbon\Carbon::setLocale('id');
    $tgl = $retur->retur_tgl ? \Carbon\Carbon::parse($retur->retur_tgl) : now();
    $hari = $tgl->translatedFormat('l');
    $tglLengkap = $tgl->translatedFormat('d F Y');

    $noUrut = str_pad($retur->retur_id, 2, '0', STR_PAD_LEFT);
    $bulanStr = $tgl->format('m');
    $tahunStr = $tgl->format('Y');
    $nomorSurat = "{$noUrut}/MFI/{$bulanStr}/{$tahunStr}";

    $totalQty = $retur->details->sum('retur_qty');
    $unitGroups = [];
    foreach ($retur->details as $dtlItem) {
        $satuanLabel = $dtlItem->satuan_cd
            ?? $dtlItem->barang?->satuanDasar?->satuan_nm
            ?? $dtlItem->barang?->satuan_cd
            ?? 'Unit';
        if (!isset($unitGroups[$satuanLabel])) {
            $unitGroups[$satuanLabel] = 0.0;
        }
        $unitGroups[$satuanLabel] += (float) $dtlItem->retur_qty;
    }
    $jumlahParts = [];
    foreach ($unitGroups as $satuanLabel => $qtySum) {
        if ($qtySum > 0) {
            $jumlahParts[] = number_format($qtySum, 2, ',', '.') . ' ' . $satuanLabel;
        }
    }
    $jumlahText = !empty($jumlahParts) ? implode(' + ', $jumlahParts) : '-';

    $dppNominal = (float) ($retur->dpp_nominal ?? 0);
    $ppnPersen = (float) ($retur->ppn_persen ?? 0);
    $ppnNominal = (float) ($retur->ppn_nominal ?? 0);
    $pphJenis = $retur->pph_jenis ?? null;
    $pphPersen = (float) ($retur->pph_persen ?? 0);
    $pphNominal = (float) ($retur->pph_nominal ?? 0);
    $totalNominal = (float) ($retur->total_nominal ?? 0);
    if ($dppNominal <= 0 && $totalNominal > 0) {
        $dppNominal = max(0, $totalNominal - $ppnNominal + $pphNominal);
    }

    $asalLokasi = $retur->gudang?->gudang_nm ?? '-';
    $noPlat = $retur->suratjalan_supplier_no ?: '-';
    if ($retur->terima) {
        $noPlat = $retur->terima->suratjalan_no ?: $noPlat;
        if ($retur->terima->qcInbound) {
            $asalLokasi = $retur->terima->qcInbound->lokasi_panen ?: $asalLokasi;
            $noPlat = $retur->terima->qcInbound->plat_nomor_truk ?: $noPlat;
        }
    }

    $supplierNama = $retur->supplier?->supplier_nm ?? '-';
    $pembuatDokumen = $retur->created_by ?? 'Petugas Gudang';

    $alasanReject = $retur->alasan_txt ?: $retur->details->pluck('alasan_reject')->filter()->implode(', ');
    if (empty($alasanReject)) {
        $alasanReject = 'Kualitas atau kondisi barang tidak sesuai standar mutu yang ditetapkan';
    }
@endphp

<div class="ba-wrapper">
    {{-- TOP ACTION / TOOLBAR --}}
    <div class="no-print ba-toolbar">
        <div class="ba-toolbar-left">
            <a href="{{ route('gudang.retur.show', $retur->retur_id) }}" class="ba-btn-back">
                &larr; Kembali ke Surat Jalan Retur
            </a>
            <span style="font-size: 0.875rem; color: #cbd5e1;">|</span>
            <span style="font-size: 0.9rem; font-weight: 700; color: #0f172a;">Berita Acara Penolakan / Retur Barang</span>
        </div>
        <div>
            <button type="button" onclick="window.print()" class="ba-btn-print">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Berita Acara (A4)</span>
            </button>
        </div>
    </div>

    {{-- OFFICIAL DOCUMENT SHEET --}}
    <div class="card ba-sheet">
        @if ($retur->status_cd === 'CANCELLED')
            <div class="ba-void-watermark" aria-hidden="true">DIBATALKAN / VOID</div>
        @endif

        {{-- KOP SURAT BERITA ACARA --}}
        <table class="ba-kop-table">
            <tr>
                <td class="ba-kop-logo-cell">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo PT Mirasa" class="ba-kop-logo">
                    <div class="ba-kop-tagline">ENAK-GURIH-LEZAT</div>
                </td>
                <td class="ba-kop-title-cell">
                    <div class="ba-kop-company">PT. MIRASA FOOD INDUSTRY</div>
                    <div class="ba-kop-form-name">
                        Form Berita Acara Penolakan /<br>Retur Barang
                    </div>
                </td>
                <td class="ba-kop-doc-cell">
                    <table class="ba-kop-doc-inner">
                        <tr>
                            <td><strong>No. Dokumen</strong> : MFI/HACCP-04/FRM-03/041/VIII/2021</td>
                        </tr>
                        <tr>
                            <td><strong>Revisi</strong> : 0</td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Terbit</strong> : 19-08-2021</td>
                        </tr>
                        <tr>
                            <td><strong>No. Retur</strong> : {{ $retur->retur_no }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- JUDUL BERITA ACARA --}}
        <div class="ba-title-block">
            <div class="ba-title-main">BERITA ACARA PENOLAKAN / RETUR BARANG</div>
            <div class="ba-title-no">No. {{ $nomorSurat }}</div>
        </div>

        {{-- PARAGRAF PEMBUKA --}}
        <p style="margin-bottom: 1.25rem; text-align: justify; text-indent: 2.5rem;">
            Pada hari <strong>{{ $hari }}</strong>, <strong>{{ $tglLengkap }}</strong> telah dilakukan pengecekan dan pengembalian barang dengan rincian sebagai berikut:
        </p>

        {{-- TABEL RINCIAN --}}
        <table class="ba-detail-table">
            <tr>
                <td style="width: 150px;">Nama Supplier</td>
                <td style="width: 15px; text-align: center;">:</td>
                <td style="font-weight: 700;">{{ strtoupper($supplierNama) }}</td>
            </tr>
            <tr>
                <td>Lokasi / Gudang</td>
                <td style="text-align: center;">:</td>
                <td style="font-weight: 700;">{{ strtoupper($asalLokasi) }}</td>
            </tr>
            <tr>
                <td>Jumlah Retur</td>
                <td style="text-align: center;">:</td>
                <td style="font-weight: 700;">{{ $jumlahText }}</td>
            </tr>
            <tr>
                <td>No. Plat / Surat Jalan</td>
                <td style="text-align: center;">:</td>
                <td style="font-weight: 700;">{{ strtoupper($noPlat) }}</td>
            </tr>
        </table>

        @if ($retur->details->isNotEmpty())
            <table class="ba-item-table">
                <thead>
                    <tr>
                        <th style="width: 34px; text-align: center;">No</th>
                        <th>Nama Barang</th>
                        <th style="width: 125px;">Batch / Grade</th>
                        <th style="width: 110px; text-align: right;">Qty &amp; Satuan</th>
                        <th>Alasan Reject / Cacat</th>
                        <th style="width: 120px; text-align: right;">Nilai (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($retur->details as $idx => $dtl)
                        @php
                            $satuanItem = $dtl->satuan_cd ?? $dtl->barang?->satuanDasar?->satuan_nm ?? $dtl->barang?->satuan_cd ?? '-';
                            $alasanItem = $dtl->alasan_reject ?? $dtl->alasan_cd ?? $dtl->alasan_text ?? $dtl->catatan_txt ?? '-';
                            if (!empty($dtl->alasan_reject) && !empty($dtl->catatan_txt)) {
                                $alasanItem = $dtl->alasan_reject . ' (' . $dtl->catatan_txt . ')';
                            }
                        @endphp
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $dtl->barang?->barang_nm ?? '-' }}</strong>
                                @if (!empty($dtl->barang?->barang_cd))
                                    <div style="font-size: 8.5pt; color: #475569;">{{ $dtl->barang->barang_cd }}</div>
                                @endif
                            </td>
                            <td>
                                {{ $dtl->batch_no ?: '-' }}
                                @if (!empty($dtl->grade_cd))
                                    <span class="ba-grade-tag">Grade {{ $dtl->grade_cd }}</span>
                                @endif
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <strong>{{ number_format((float) $dtl->retur_qty, 2, ',', '.') }}</strong> {{ $satuanItem }}
                            </td>
                            <td>{{ $alasanItem }}</td>
                            <td style="text-align: right; white-space: nowrap;">
                                Rp {{ number_format((float) ($dtl->subtotal_nominal ?? 0), 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="ba-finance-wrap">
            <table class="ba-finance-table">
                <tr>
                    <td>DPP</td>
                    <td style="text-align: right;">Rp {{ number_format(round($dppNominal), 0, ',', '.') }}</td>
                </tr>
                @if ($ppnNominal > 0 || $ppnPersen > 0)
                    <tr>
                        <td>PPN (+) ({{ number_format($ppnPersen, 2, ',', '.') }}%)</td>
                        <td style="text-align: right;">Rp {{ number_format(round($ppnNominal), 0, ',', '.') }}</td>
                    </tr>
                @endif
                @if ($pphNominal > 0 || $pphPersen > 0)
                    <tr>
                        <td>{{ $pphJenis ? strtoupper($pphJenis) : 'PPh' }} (-) ({{ number_format($pphPersen, 2, ',', '.') }}%)</td>
                        <td style="text-align: right;">- Rp {{ number_format(round($pphNominal), 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr class="ba-finance-total">
                    <td>Total Nilai Retur</td>
                    <td style="text-align: right;">Rp {{ number_format(round($totalNominal), 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>

        {{-- PARAGRAF PENERANGAN & ALASAN CACAT MUTU --}}
        <p style="margin-bottom: 1.5rem; text-align: justify; text-indent: 2.5rem; line-height: 1.6;">
            Menerangkan bahwa pada {{ $tglLengkap }} barang dari supplier di atas, setelah dilakukan pemeriksaan ternyata memiliki kualitas atau kondisi yang tidak sesuai dengan standar yang telah ditetapkan dengan catatan: <strong style="font-style: italic;">{{ strtoupper($alasanReject) }}.</strong> Demikian berita acara penolakan / retur barang <strong>PT. Mirasa Food Industry</strong> dibuat sesuai keadaan sebenarnya.
        </p>

        <p style="margin-bottom: 2rem;">
            Terima kasih.
        </p>

        {{-- TANGGAL SURAT --}}
        <div style="text-align: center; margin-bottom: 2.25rem; margin-left: 100px;">
            {{ $retur->gudang?->gudang_nm ?? 'Gudang' }}, {{ $tglLengkap }}
        </div>

        {{-- TANDA TANGAN --}}
        <div class="ba-sign-grid">
            <div>
                <div class="ba-sign-title">Gudang / QC</div>
                <div class="ba-sign-line">( {{ $pembuatDokumen }} )</div>
            </div>
            <div>
                <div class="ba-sign-title">Supplier / Ekspedisi</div>
                <div class="ba-sign-line">( ........................................ )</div>
            </div>
            <div>
                <div class="ba-sign-title">Pembelian / Keuangan</div>
                <div class="ba-sign-line">( ........................................ )</div>
            </div>
        </div>
    </div>
</div>
@endsection
