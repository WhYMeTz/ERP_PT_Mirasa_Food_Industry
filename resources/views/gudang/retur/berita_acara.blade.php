@extends('layouts.app')

@section('title', 'Berita Acara Penolakan Bahan Baku - Retur #' . $retur->retur_no)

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
    $jumlahText = $totalQty > 0 ? number_format((float) $totalQty, 2, ',', '.') . ' KG' : '-';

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
        $alasanReject = 'Kualitas bahan baku tidak sesuai standar mutu yang ditetapkan';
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
            <span style="font-size: 0.9rem; font-weight: 700; color: #0f172a;">Berita Acara Penolakan Bahan Baku</span>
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
                        Form Berita Acara Penolakan<br>Bahan Baku Singkong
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
            <div class="ba-title-main">BERITA ACARA KUALITAS BAHAN BAKU</div>
            <div class="ba-title-no">No. {{ $nomorSurat }}</div>
        </div>

        {{-- PARAGRAF PEMBUKA --}}
        <p style="margin-bottom: 1.25rem; text-align: justify; text-indent: 2.5rem;">
            Pada hari <strong>{{ $hari }}</strong>, <strong>{{ $tglLengkap }}</strong> telah dilakukan pengecekan bahan baku dengan rincian sebagai berikut:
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
            @if ($retur->details->isNotEmpty())
            <tr>
                <td style="vertical-align: top;">Rincian Item</td>
                <td style="text-align: center; vertical-align: top;">:</td>
                <td>
                    @foreach ($retur->details as $dtl)
                        <div style="margin-bottom: 2px;">
                            <strong>{{ $dtl->barang?->barang_nm ?? '-' }}</strong>
                            ({{ number_format((float) $dtl->retur_qty, 2, ',', '.') }} {{ $dtl->barang?->satuanDasar?->satuan_nm ?? 'KG' }}, Batch: {{ $dtl->batch_no }})@if (!empty($dtl->grade_cd)) <span style="display: inline-block; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 0.72rem; font-weight: 700; padding: 0 5px; margin-left: 4px;">Grade {{ $dtl->grade_cd }}</span>@endif
                        </div>
                    @endforeach
                </td>
            </tr>
            @endif
        </table>

        {{-- PARAGRAF PENERANGAN & ALASAN CACAT MUTU --}}
        <p style="margin-bottom: 1.5rem; text-align: justify; text-indent: 2.5rem; line-height: 1.6;">
            Menerangkan bahwa pada {{ $tglLengkap }} bahan baku dari supplier di atas, setelah dilakukan pemeriksaan ternyata memiliki kualitas yang tidak sesuai dengan standar yang telah ditetapkan dengan catatan: <strong style="font-style: italic;">{{ strtoupper($alasanReject) }}.</strong> Demikian berita acara kualitas bahan baku <strong>PT. Mirasa Food Industry</strong> dibuat sesuai keadaan sebenarnya.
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
                <div class="ba-sign-title">Tim Pengecekan / Pembuat Dokumen</div>
                <div class="ba-sign-line">( {{ $pembuatDokumen }} )</div>
            </div>
            <div>
                <div class="ba-sign-title">Direktur / Pimpinan</div>
                <div class="ba-sign-line">( ........................................ )</div>
            </div>
            <div>
                <div class="ba-sign-title">Kepala Produksi</div>
                <div class="ba-sign-line">( ........................................ )</div>
            </div>
            <div>
                <div class="ba-sign-title">Kabag Pembelian</div>
                <div class="ba-sign-line">( ........................................ )</div>
            </div>
        </div>
    </div>
</div>
@endsection
