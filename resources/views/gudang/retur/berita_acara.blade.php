@extends('layouts.app')

@section('title', 'Berita Acara Penolakan - Retur #' . $retur->retur_no)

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

    $details = $retur->details ?? collect();
    $isSingkong = false;
    foreach ($details as $dtlItem) {
        $nmBarang = (string) ($dtlItem->barang?->barang_nm ?? '');
        if ($nmBarang !== '' && stripos($nmBarang, 'SINGKONG') !== false) {
            $isSingkong = true;
            break;
        }
    }

    if ($isSingkong) {
        $formSubTitle = 'Bahan Baku Singkong';
        $judulObjek = 'BAHAN BAKU SINGKONG';
        $kalimatObjek = 'bahan baku singkong';
        $labelAsal = 'Asal singkong';
    } else {
        $firstDetail = $details->first();
        $rawKategori = trim((string) (
            $firstDetail?->barang?->kategori
            ?? $firstDetail?->barang?->jenisBarang?->jenis_barang_nm
            ?? $firstDetail?->barang?->jenis_cd
            ?? ''
        ));

        $kategoriMap = [
            'BAHAN_BAKU'     => 'Bahan Baku',
            'BAHAN_PENOLONG' => 'Bahan Penolong',
            'KEMASAN'        => 'Kemasan',
        ];
        $upperKat = strtoupper(str_replace(' ', '_', $rawKategori));
        $mappedKategori = $kategoriMap[$upperKat] ?? ($rawKategori !== '' ? ucwords(strtolower(str_replace('_', ' ', $rawKategori))) : '');

        if ($details->count() === 1 && !empty($firstDetail?->barang?->barang_nm)) {
            $objekNama = trim((string) $firstDetail->barang->barang_nm);
        } elseif ($mappedKategori !== '') {
            $objekNama = $mappedKategori;
        } else {
            $objekNama = 'Barang';
        }

        $formSubTitle = ucwords(strtolower($objekNama));
        $judulObjek = strtoupper($objekNama);
        $kalimatObjek = strtolower($objekNama);
        $labelAsal = 'Asal barang';
    }

    $jumlahParts = [];
    if ($details->count() === 1) {
        $dtlSingle = $details->first();
        $qtyVal = (float) ($dtlSingle->retur_qty ?? 0);
        $qtyFormatted = number_format($qtyVal, fmod($qtyVal, 1.0) !== 0.0 ? 2 : 0, ',', '.');
        $satuanLabel = $dtlSingle->satuan_cd
            ?? $dtlSingle->barang?->satuanDasar?->satuan_nm
            ?? $dtlSingle->barang?->satuan_cd
            ?? 'Unit';
        $namaItem = trim((string) ($dtlSingle->barang?->barang_nm ?? ''));
        $jumlahText = $qtyFormatted . ' ' . $satuanLabel . ($namaItem !== '' ? ' (' . $namaItem . ')' : '');
    } else {
        foreach ($details as $dtlItem) {
            $qtyVal = (float) ($dtlItem->retur_qty ?? 0);
            if ($qtyVal <= 0) {
                continue;
            }
            $qtyFormatted = number_format($qtyVal, fmod($qtyVal, 1.0) !== 0.0 ? 2 : 0, ',', '.');
            $satuanLabel = $dtlItem->satuan_cd
                ?? $dtlItem->barang?->satuanDasar?->satuan_nm
                ?? $dtlItem->barang?->satuan_cd
                ?? 'Unit';
            $namaItem = trim((string) ($dtlItem->barang?->barang_nm ?? 'Item'));
            $jumlahParts[] = $namaItem . ': ' . $qtyFormatted . ' ' . $satuanLabel;
        }
        $jumlahText = !empty($jumlahParts) ? implode(', ', $jumlahParts) : '-';
    }

    $asalLokasi = $retur->terima?->qcInbound?->lokasi_panen
        ?: ($retur->supplier?->alamat ?: ($retur->gudang?->gudang_nm ?: '-'));

    $noPlat = $retur->terima?->qcInbound?->plat_nomor_truk
        ?: ($retur->terima?->suratjalan_no ?: ($retur->suratjalan_supplier_no ?: '-'));

    $supplierNama = $retur->supplier?->supplier_nm ?? '-';

    $rawAlasanHeader = trim((string) ($retur->alasan_txt ?? ''));
    if ($rawAlasanHeader !== '') {
        $rawAlasanHeader = trim((string) preg_replace('/\s*\[VOID[^\]]*\].*$/is', '', $rawAlasanHeader));
    }

    $alasanReject = $rawAlasanHeader !== ''
        ? $rawAlasanHeader
        : trim((string) $details->pluck('alasan_reject')->filter()->unique()->implode(', '));
    if ($alasanReject === '') {
        $alasanReject = 'Kualitas atau kondisi barang tidak sesuai standar mutu yang ditetapkan';
    }

    $upperAlasan = strtoupper($alasanReject);
    $nonSamplingKeywords = [
        'SALAH KIRIM',
        'KEMASAN',
        'BOCOR',
        'SOBEK',
        'PENYOK',
        'EXPIRED',
        'KADALUWARSA',
        'LABEL',
        'CETAKAN',
        'TIDAK SESUAI PESANAN',
        'KURANG',
    ];
    $isNonSampling = false;
    foreach ($nonSamplingKeywords as $kw) {
        if (str_contains($upperAlasan, $kw)) {
            $isNonSampling = true;
            break;
        }
    }
@endphp

<div class="ba-wrapper">
    <div class="no-print ba-toolbar">
        <div class="ba-toolbar-left">
            <a href="{{ route('gudang.retur.show', $retur->retur_id) }}" class="ba-btn-back">
                &larr; Kembali ke Surat Jalan Retur
            </a>
            <span class="ba-toolbar-divider">|</span>
            <span class="ba-toolbar-title">Berita Acara Penolakan {{ $formSubTitle }}</span>
        </div>
        <div>
            <button type="button" onclick="window.print()" class="ba-btn-print">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Berita Acara (A4)</span>
            </button>
        </div>
    </div>

    <div class="ba-sheet">
        @if ($retur->status_cd === 'CANCELLED')
            <div class="ba-void-watermark" aria-hidden="true">DIBATALKAN / VOID</div>
        @endif

        <table class="ba-kop-table">
            <tr>
                <td rowspan="5" class="ba-kop-logo-cell">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo PT Mirasa" class="ba-kop-logo">
                    <div class="ba-kop-tagline">ENAK-GURIH-LEZAT</div>
                </td>
                <td colspan="2" class="ba-kop-company-cell">
                    PT. MIRASA FOOD INDUSTRY
                </td>
            </tr>
            <tr>
                <td rowspan="4" class="ba-kop-form-cell">
                    Form Berita Acara Penolakan<br>
                    {{ $formSubTitle }}
                </td>
                <td class="ba-kop-doc-row">No. Dokumen : MFI/HACCP-04/FRM-03/041/VIII/2021</td>
            </tr>
            <tr>
                <td class="ba-kop-doc-row">Revisi : 0</td>
            </tr>
            <tr>
                <td class="ba-kop-doc-row">Tanggal Terbit : 19-08-2021</td>
            </tr>
            <tr>
                <td class="ba-kop-doc-row">Halaman : 1 / 1</td>
            </tr>
        </table>

        <div class="ba-title-block">
            <div class="ba-title-main">BERITA ACARA KUALITAS {{ $judulObjek }}</div>
            <div class="ba-title-no">No. {{ $nomorSurat }}</div>
        </div>

        <p class="ba-paragraph">
            Pada hari {{ $hari }}, {{ $tglLengkap }} telah dilakukan pengecekan {{ $kalimatObjek }} dengan rincian sebagai berikut:
        </p>

        <table class="ba-detail-table">
            <tr>
                <td class="ba-detail-label">Nama supplier</td>
                <td class="ba-detail-colon">:</td>
                <td class="ba-detail-value">{{ strtoupper($supplierNama) }}</td>
            </tr>
            <tr>
                <td class="ba-detail-label">{{ $labelAsal }}</td>
                <td class="ba-detail-colon">:</td>
                <td class="ba-detail-value">{{ strtoupper($asalLokasi) }}</td>
            </tr>
            <tr>
                <td class="ba-detail-label">Jumlah</td>
                <td class="ba-detail-colon">:</td>
                <td class="ba-detail-value">{{ $jumlahText }}</td>
            </tr>
            <tr>
                <td class="ba-detail-label">No Plat</td>
                <td class="ba-detail-colon">:</td>
                <td class="ba-detail-value">{{ strtoupper($noPlat) }}</td>
            </tr>
        </table>

        <p class="ba-paragraph ba-paragraph-reason">
            @if ($isNonSampling)
                Menerangkan bahwa pada {{ $tglLengkap }} {{ $kalimatObjek }} dari supplier di atas, setelah dilakukan pemeriksaan penerimaan ternyata tidak sesuai dengan ketentuan pengiriman / penerimaan &rarr; <span class="ba-reject-reason">{{ strtoupper($alasanReject) }}</span>. Demikian berita acara penolakan {{ $kalimatObjek }} PT. Mirasa Food Industry, keterangan tersebut dibuat apa adanya.
            @else
                Menerangkan bahwa pada {{ $tglLengkap }} {{ $kalimatObjek }} dari supplier di atas, setelah dilakukan sampling ternyata memiliki kualitas yang tidak sesuai dengan standar yang telah ditetapkan &rarr; <span class="ba-reject-reason">{{ strtoupper($alasanReject) }}</span>. Demikian berita acara kualitas {{ $kalimatObjek }} PT. Mirasa Food Industry, keterangan tersebut dibuat apa adanya.
            @endif
        </p>

        <p class="ba-thanks">
            Terimakasih.
        </p>

        <div class="ba-date-row">
            Magelang, {{ $tglLengkap }}
        </div>

        <div class="ba-sign-grid">
            <div class="ba-sign-col">
                <div class="ba-sign-title">Tim Pengecekan Bahan Baku</div>
                <div class="ba-sign-space"></div>
                <div class="ba-sign-name"><u>Siti Astiyanti</u></div>
            </div>
            <div class="ba-sign-col">
                <div class="ba-sign-title">Direktur</div>
                <div class="ba-sign-space"></div>
                <div class="ba-sign-name"><u>Habieb Soleh Y.</u></div>
            </div>
            <div class="ba-sign-col">
                <div class="ba-sign-title">Kepala Produksi</div>
                <div class="ba-sign-space"></div>
                <div class="ba-sign-name"><u>Raden Rahmat</u></div>
            </div>
            <div class="ba-sign-col">
                <div class="ba-sign-title">Kabag Pembelian</div>
                <div class="ba-sign-space"></div>
                <div class="ba-sign-name"><u>Mei Nur Rahmawati</u></div>
            </div>
        </div>
    </div>
</div>
@endsection
