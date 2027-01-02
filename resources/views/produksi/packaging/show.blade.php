@extends('layouts.app')

@section('title', 'Bukti Serah Terima Pengemasan FG - ' . $header->pack_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-show.css') }}?v={{ filemtime(public_path('css/produksi/produksi-show.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/packaging/packaging-show.css') }}?v={{ filemtime(public_path('css/produksi/packaging/packaging-show.css')) }}">
    @php $pkgPreviewDoc = request()->boolean('preview_doc'); @endphp
    <style>
        .pkg-print-only { display: none; }
        @media {{ $pkgPreviewDoc ? 'all' : 'print' }} {
            @page { size: A4 portrait; margin: 0 !important; }
            html, body, main, .main-content, .content-wrapper, .page-content, .app-main { background: #ffffff !important; color: #000000 !important; font-family: 'Helvetica', 'Arial', sans-serif !important; font-size: 8.5pt !important; line-height: 1.35 !important; margin: 0 !important; padding: 0 !important; padding-top: 0 !important; margin-top: 0 !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            header, nav, footer, .sidebar, .topbar, .app-header, .main-navbar, .no-print, .pkg-web-view { display: none !important; }
            .pkg-print-only { display: block !important; width: 100% !important; box-sizing: border-box !important; margin: 0 !important; padding: 5mm 10mm 16mm 10mm !important; color: #000000 !important; font-family: 'Helvetica', 'Arial', sans-serif !important; }
            .pkg-print-only table.pkg-kop-table { border: 1px solid #000000 !important; border-collapse: collapse !important; }
            .pkg-print-only table.pkg-kop-table > tbody > tr > td { border-top: none !important; border-bottom: none !important; border-left: none !important; border-right: 1px solid #000000 !important; }
            .pkg-print-only table.pkg-kop-table > tbody > tr > td:last-child { border-right: none !important; padding: 0 !important; }
            .packaging-show-container { max-width: 100% !important; padding: 0 !important; margin: 0 !important; box-shadow: none !important; }
            .pkg-kop-divider { border-top: 2px solid #000000; border-bottom: none; height: 0; box-sizing: content-box !important; margin: 6px 0 8px 0; }
            .pkg-doc-banner { text-align: center; margin-bottom: 6px; }
            .pkg-doc-title { font-size: 11pt; font-weight: 800; letter-spacing: 0.8px; color: #000000; text-transform: uppercase; text-decoration: underline; }
            .pkg-doc-sub { display: block; font-size: 8.5pt; font-weight: 700; color: #1e293b; font-family: monospace; margin-top: 2px; letter-spacing: 0.3px; }
            .pkg-print-meta { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 8pt; }
            .pkg-print-meta td { border: 1px solid #94a3b8; padding: 3.5px 6px; vertical-align: top; }
            .pkg-print-meta .pm-lbl { width: 18%; background: #f8fafc; font-weight: 700; color: #0f172a; }
            .pkg-print-meta .pm-val { width: 32%; color: #000000; }
            .pkg-print-sec-title { font-size: 8.5pt; font-weight: 800; color: #000000; text-transform: uppercase; margin: 10px 0 4px 0; letter-spacing: 0.2px; }
            .pkg-print-table { width: 100%; border-collapse: collapse; font-size: 7.5pt; margin-bottom: 8px; }
            .pkg-print-table th { border: 1px solid #000000; background: #f1f5f9; color: #000000; font-weight: 700; padding: 4px 5px; text-align: left; }
            .pkg-print-table td { border: 1px solid #000000; padding: 3.5px 5px; color: #000000; vertical-align: top; }
            .pkg-print-table tfoot td { background: #f8fafc; font-weight: 700; }
            .pkg-print-ttd { width: 100%; margin-top: 22px; margin-bottom: 18px; border-collapse: collapse; page-break-inside: avoid; }
            .pkg-print-ttd td { width: 33.33%; text-align: center; vertical-align: top; padding: 0 6px; border: none; }
            .pkg-ttd-box { border: 1px dashed #64748b; border-radius: 5px; padding: 8px 10px; background: #ffffff; }
            .pkg-print-footer { position: fixed; bottom: 8mm; left: 10mm; right: 10mm; border-top: 1px solid #cbd5e1; padding-top: 4px; font-size: 7pt; color: #94a3b8; display: flex; justify-content: space-between; background: #ffffff; }
        }
    </style>
    @if ($pkgPreviewDoc)
        <style>
            /* Lembar A4 untuk pratinjau pop-up (layout dokumen tetap memakai CSS cetak asli di atas) */
            html, body { background: #f8fafc !important; padding: 18px 16px 28px 16px !important; }
            aside, .sb-sidebar, #sbSidebar { display: none !important; }
            main {
                width: 210mm !important;
                max-width: 100% !important;
                min-height: 297mm !important;
                margin: 0 auto !important;
                padding: 0 !important;
                background: #ffffff !important;
                border: 1px solid #cbd5e1 !important;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08) !important;
                box-sizing: border-box !important;
                position: relative !important;
            }
            .pkg-print-only { min-height: 297mm !important; position: relative !important; padding-bottom: 20mm !important; }
            .pkg-print-footer { position: absolute !important; bottom: 8mm !important; left: 10mm !important; right: 10mm !important; }
        </style>
    @endif
    <style>
        @media print {
            html, body { background: #ffffff !important; padding: 0 !important; }
            main { width: auto !important; min-height: auto !important; border: none !important; box-shadow: none !important; }
            .pkg-print-only { min-height: auto !important; }
            .pkg-print-footer { position: fixed !important; }
        }
    </style>
@endpush

@section('content')
<div class="show-container packaging-show-container">
    @php
        $expCarbon = $header->expired_tgl
            ? ($header->expired_tgl instanceof \Carbon\CarbonInterface ? $header->expired_tgl : Carbon\Carbon::parse($header->expired_tgl))
            : ($header->pack_tgl ? Carbon\Carbon::parse($header->pack_tgl)->addMonths(6) : now()->addMonths(6));
        $expDate = $expCarbon->format('d/m/Y');

        $wipItems = $header->details->filter(fn($d) => strtoupper($d->kategori_bahan) === 'WIP');
        $bumbuItems = $header->details->filter(fn($d) => strtoupper($d->kategori_bahan) === 'BUMBU');
        $kemasanItems = $header->details->filter(fn($d) => !in_array(strtoupper($d->kategori_bahan), ['WIP', 'BUMBU']));

        $totalWipKg = (float) ($header->total_wip_kg ?: $wipItems->sum('qty_aktual'));

        $lko = $header->laporanKemasOperator;
        $dusAfkir = (float) ($lko?->karton_rusak_lembar ?? 0);
        $plastikAfkir = (float) ($lko?->plastik_rusak_pcs ?? 0);
        $lakbanRusak = (float) ($lko?->lakban_rusak_m ?? 0);

        if ($dusAfkir <= 0 && preg_match('/Dus Afkir:\s*([0-9.]+)/i', $header->catatan_txt ?? '', $m)) {
            $dusAfkir = (float) $m[1];
        }
        if ($plastikAfkir <= 0 && preg_match('/Plastik Reject:\s*([0-9.]+)/i', $header->catatan_txt ?? '', $m)) {
            $plastikAfkir = (float) $m[1];
        }
        if ($lakbanRusak <= 0 && preg_match('/Lakban Kusut:\s*([0-9.]+)/i', $header->catatan_txt ?? '', $m)) {
            $lakbanRusak = (float) $m[1];
        }

        $cleanCatatan = trim(preg_replace('/\[Scrap Kemasan IFM\]:[^|]+/i', '', $header->catatan_txt ?? ''));
        $cleanCatatan = trim($cleanCatatan, " \t\n\r\0\x0B|");
    @endphp

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- DOKUMEN CETAK RESMI (STANDAR HACCP / ISO SAMA DENGAN PRODUKSI)    --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    @php
        $printStatusLabel = $header->status_cd === 'VOID'
            ? 'DIBATALKAN (VOID)'
            : ($header->status_cd === 'PENDING_VERIF' ? 'MENUNGGU GUDANG FG' : 'TERVERIFIKASI GUDANG FG');
        $printSelisihKtn = $header->qty_terima_gudang !== null ? (float) ($header->selisih_karton ?? 0) : null;
        $printLeaderName = $header->karyawan?->karyawan_nm ?: ($header->operator_nama ?: ($header->created_by ?: 'Operator Kemas'));
    @endphp
    <div class="pkg-print-only">
        {{-- KOP RESMI PT MIRASA FOOD INDUSTRY (TABEL BERBINGKAI PENUH) --}}
        <table class="pkg-kop-table" style="width: 100%; border-collapse: collapse; border: 1px solid #000000; margin-bottom: 10px; background: #ffffff;">
            <tr>
                <td style="width: 82px; vertical-align: middle; text-align: center; padding: 6px 8px; border-right: 1px solid #000000;">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Cap Payung" style="width: 48px; height: auto; display: block; margin: 0 auto 3px auto;">
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 5pt; font-weight: 800; color: #dc2626; letter-spacing: 0.3px; text-align: center; white-space: nowrap;">ENAK &bull; GURIH &bull; LEZAT</div>
                </td>
                <td style="vertical-align: middle; text-align: left; padding: 6px 12px; border-right: 1px solid #000000;">
                    <div style="font-size: 13pt; font-weight: 800; color: #000000; letter-spacing: 0.5px; font-family: 'Arial', sans-serif; line-height: 1.25; margin-bottom: 2px;">PT. MIRASA FOOD INDUSTRY</div>
                    <div style="font-size: 7.5pt; font-weight: 700; color: #0f172a; line-height: 1.25; margin-bottom: 1px;">Pabrik Pengolahan Aneka Keripik Singkong &amp; Makanan Ringan</div>
                    <div style="font-size: 7pt; color: #334155; line-height: 1.25; margin-bottom: 1px;">Jl. Menur No. 2, Ambartawang, Mungkid, Magelang, Jawa Tengah 56512</div>
                    <div style="font-size: 6.8pt; color: #475569; line-height: 1.25;">Telp: (0293) 3288554, 3288556 &bull; Email: mirasa_food@yahoo.co.id</div>
                </td>
                <td style="width: 245px; padding: 0; vertical-align: stretch;">
                    <table style="width: 100%; height: 100%; border-collapse: collapse; font-size: 6.8pt; background: #ffffff;">
                        <tr>
                            <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 6px; width: 95px; font-weight: 700; background: #f8fafc; white-space: nowrap; text-align: left;">&nbsp;</td>
                            <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 0; width: 10px; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                            <td style="border-bottom: 1px solid #000000; padding: 3px 6px; white-space: nowrap; text-align: left;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 6px; font-weight: 700; background: #f8fafc; white-space: nowrap; text-align: left;">&nbsp;</td>
                            <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 0; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                            <td style="border-bottom: 1px solid #000000; padding: 3px 6px; white-space: nowrap; text-align: left;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 6px; font-weight: 700; background: #f8fafc; white-space: nowrap; text-align: left;">&nbsp;</td>
                            <td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 0; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                            <td style="border-bottom: 1px solid #000000; padding: 3px 6px; white-space: nowrap; text-align: left;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border-right: 1px solid #000000; padding: 3px 6px; font-weight: 700; background: #f8fafc; white-space: nowrap; text-align: left;">&nbsp;</td>
                            <td style="border-right: 1px solid #000000; padding: 3px 0; text-align: center; font-weight: bold; background: #f8fafc;">:</td>
                            <td style="padding: 3px 6px; white-space: nowrap; text-align: left;">&nbsp;</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="pkg-doc-banner">
            <div class="pkg-doc-title">BUKTI HASIL PENGEMASAN</div>
            <div class="pkg-doc-sub">No. Pengemasan: {{ $header->pack_no }}</div>
        </div>

        {{-- INFORMASI PARAMETER DOKUMEN --}}
        <table class="pkg-print-meta">
            <tr>
                <td class="pm-lbl">Produk Jadi (FG)</td>
                <td class="pm-val"><strong>{{ $header->barangJadi?->barang_nm ?? '-' }}</strong> ({{ $header->barangJadi?->barang_cd ?? '-' }})</td>
                <td class="pm-lbl">Batch FG &amp; Exp</td>
                <td class="pm-val"><strong style="font-family: monospace;">{{ $header->batch_no ?: '-' }}</strong> (Exp: {{ $expDate }})</td>
            </tr>
            <tr>
                <td class="pm-lbl">Gudang Tujuan FG</td>
                <td class="pm-val"><strong>{{ $header->gudang?->gudang_nm ?? 'Gudang' }}</strong></td>
                <td class="pm-lbl">Dokumen BPPB / SPK</td>
                <td class="pm-val">
                    {{ $header->pemakaianBahan?->pakai_no ?: '-' }}
                    @if($header->produksi)
                        &bull; SPK: {{ $header->produksi->produksi_no }}
                    @endif
                </td>
            </tr>
            <tr>
                <td class="pm-lbl">Leader &amp; Tim Kemas</td>
                <td class="pm-val">
                    <strong>{{ $printLeaderName }}</strong>
                    @if($header->jumlah_tenaga_kerja || $header->jumlah_mesin_aktif)
                        ({{ $header->jumlah_tenaga_kerja ?? 0 }} Org &bull; {{ $header->jumlah_mesin_aktif ?? 0 }} Mesin)
                    @endif
                </td>
                <td class="pm-lbl">Proses Pengemasan</td>
                <td class="pm-val">{{ $bumbuItems->isNotEmpty() ? 'Packaging + Seasoning' : 'Packaging (Non-Seasoning)' }}</td>
            </tr>
            @if(!empty($cleanCatatan) || !empty($header->verif_catatan))
            <tr>
                <td class="pm-lbl">Catatan</td>
                <td class="pm-val" colspan="3">
                    @if(!empty($cleanCatatan))
                        <div>Operasional: {{ $cleanCatatan }}</div>
                    @endif
                    @if(!empty($header->verif_catatan))
                        <div><strong>Catatan Gudang:</strong> {{ $header->verif_catatan }}</div>
                    @endif
                </td>
            </tr>
            @endif
        </table>

        {{-- TABEL 1: HASIL PENGEMASAN PRODUK JADI (FG) --}}
        <div class="pkg-print-sec-title">1. Hasil Pengemasan Produk Jadi (Finished Goods)</div>
        <table class="pkg-print-table">
            <thead>
                <tr>
                    <th style="width: 28px; text-align: center;">No</th>
                    <th style="width: 85px;">Kode Produk</th>
                    <th>Nama Produk Jadi</th>
                    <th style="width: 72px; text-align: center;">Batch FG</th>
                    <th style="width: 68px; text-align: center;">Exp Date</th>
                    <th style="width: 65px; text-align: right;">Setor</th>
                    <th style="width: 65px; text-align: right;">Terima</th>
                    <th style="width: 58px; text-align: right;">Selisih</th>
                    <th style="width: 55px; text-align: center;">Isi/Ktn</th>
                    <th style="width: 65px; text-align: right;">Total Pcs</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="text-align: center;">1</td>
                    <td style="font-family: monospace;">{{ $header->barangJadi?->barang_cd ?? '-' }}</td>
                    <td><strong>{{ $header->barangJadi?->barang_nm ?? '-' }}</strong></td>
                    <td style="text-align: center; font-family: monospace;">{{ $header->batch_no ?: '-' }}</td>
                    <td style="text-align: center;">{{ $expDate }}</td>
                    <td style="text-align: right; font-weight: 700;">{{ number_format($header->hasil_karton_qty, 0, ',', '.') }} Ktn</td>
                    <td style="text-align: right; font-weight: 700;">{{ $header->qty_terima_gudang !== null ? number_format((float) $header->qty_terima_gudang, 0, ',', '.') . ' Ktn' : '-' }}</td>
                    <td style="text-align: right; font-weight: 700;">
                        @if($printSelisihKtn !== null)
                            {{ abs($printSelisihKtn) > 0.0001 ? (($printSelisihKtn > 0 ? '+' : '') . number_format($printSelisihKtn, 0, ',', '.') . ' Ktn') : '0 Ktn' }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="text-align: center;">{{ number_format($header->isi_per_karton_pcs, 0, ',', '.') }} Pcs</td>
                    <td style="text-align: right; font-weight: 700;">{{ number_format($header->hasil_pcs_qty, 0, ',', '.') }} Pcs</td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align: right;">TOTAL BARANG JADI SIAP JUAL:</td>
                    <td style="text-align: right;">{{ number_format($header->hasil_karton_qty, 0, ',', '.') }} Ktn</td>
                    <td style="text-align: right;">{{ $header->qty_terima_gudang !== null ? number_format((float) $header->qty_terima_gudang, 0, ',', '.') . ' Ktn' : '-' }}</td>
                    <td style="text-align: right;">
                        @if($printSelisihKtn !== null)
                            {{ abs($printSelisihKtn) > 0.0001 ? (($printSelisihKtn > 0 ? '+' : '') . number_format($printSelisihKtn, 0, ',', '.') . ' Ktn') : '0 Ktn' }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="text-align: center;">-</td>
                    <td style="text-align: right;">{{ number_format($header->hasil_pcs_qty, 0, ',', '.') }} Pcs</td>
                </tr>
            </tfoot>
        </table>

        {{-- TABEL 2: RINCIAN KONSUMSI BAHAN WIP, BUMBU & KEMASAN --}}
        <div class="pkg-print-sec-title">2. Rincian Konsumsi Bahan WIP, Bumbu &amp; Material Kemasan</div>
        <table class="pkg-print-table">
            <thead>
                <tr>
                    <th style="width: 28px; text-align: center;">No</th>
                    <th style="width: 90px;">Kode Bahan</th>
                    <th>Nama Bahan &amp; Material</th>
                    <th style="width: 118px; white-space: nowrap;">Kategori</th>
                    <th style="width: 82px; text-align: center;">No. Batch</th>
                    <th style="width: 78px; text-align: right;">Terpakai</th>
                    <th style="width: 55px; text-align: center;">Satuan</th>
                </tr>
            </thead>
            <tbody>
                @php $pRowNo = 1; @endphp
                @foreach($header->details as $dtl)
                    @php
                        $katU = strtoupper((string) ($dtl->kategori_bahan ?? 'KEMASAN'));
                        $katLabel = $katU === 'WIP' ? 'WIP Curah' : ($katU === 'BUMBU' ? 'Bumbu Tabur' : 'Kemasan / Penolong');
                        $satCd = $dtl->barang?->satuanDasar?->satuan_cd ?? ($katU === 'WIP' || $katU === 'BUMBU' ? 'KG' : 'PCS');
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $pRowNo++ }}</td>
                        <td style="font-family: monospace;">{{ $dtl->barang?->barang_cd ?? '-' }}</td>
                        <td>{{ $dtl->barang?->barang_nm ?? '-' }}</td>
                        <td style="white-space: nowrap;">{{ $katLabel }}</td>
                        <td style="text-align: center; font-family: monospace;">{{ $dtl->batch_no ?: '-' }}</td>
                        <td style="text-align: right; font-weight: 700;">{{ number_format((float) $dtl->qty_aktual, fmod((float) $dtl->qty_aktual, 1) === 0.0 ? 0 : 2, ',', '.') }}</td>
                        <td style="text-align: center;">{{ strtoupper($satCd) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- KOLOM TANDA TANGAN RESMI --}}
        <table class="pkg-print-ttd">
            <tr>
                <td>
                    <div class="pkg-ttd-box">
                        <div style="font-size: 7.5pt; color: #334155;">Diserahkan oleh:</div>
                        <div style="font-size: 8.5pt; font-weight: bold; color: #000000; margin-top: 2px;">Leader / Operator Kemas</div>
                        <div style="height: 46px;"></div>
                        <div style="border-bottom: 1px solid #475569; width: 85%; margin: 0 auto;"></div>
                        <div style="font-size: 7.5pt; color: #334155; margin-top: 4px;">{{ $printLeaderName }}</div>
                    </div>
                </td>
                <td>
                    <div class="pkg-ttd-box">
                        <div style="font-size: 7.5pt; color: #334155;">Diterima &amp; Diverifikasi oleh:</div>
                        <div style="font-size: 8.5pt; font-weight: bold; color: #000000; margin-top: 2px;">Petugas Gudang</div>
                        <div style="height: 46px;"></div>
                        <div style="border-bottom: 1px solid #475569; width: 85%; margin: 0 auto;"></div>
                        <div style="font-size: 7.5pt; color: #334155; margin-top: 4px;">{{ $header->verif_by ?: '( ....................................... )' }}</div>
                    </div>
                </td>
                <td>
                    <div class="pkg-ttd-box">
                        <div style="font-size: 7.5pt; color: #334155;">Mengetahui &amp; Menyetujui:</div>
                        <div style="font-size: 8.5pt; font-weight: bold; color: #000000; margin-top: 2px;">Kepala Produksi</div>
                        <div style="height: 46px;"></div>
                        <div style="border-bottom: 1px solid #475569; width: 85%; margin: 0 auto;"></div>
                        <div style="font-size: 7.5pt; color: #64748b; margin-top: 4px;">( ....................................... )</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="pkg-print-footer">
            <span>Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} WIB | Oleh: {{ Auth::user()->name ?? 'Operator' }}</span>
            <span>Dokumen Resmi PT Mirasa Food Industry - Bukti Hasil Pengemasan FG</span>
        </div>
    </div>

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- TAMPILAN WEB DASHBOARD INTERAKTIF (TIDAK IKUT TERCETAK)           --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="pkg-web-view no-print">

    @php
        $showEntCd = \App\Models\MasterData\MstGudang::resolvePackagingEntityCode($header);
    @endphp

    {{-- 1. BREADCRUMB (STANDAR HALAMAN DETAIL ERP) --}}
    <nav class="prd-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('produksi.index') }}">Produksi</a>
        <span class="prd-breadcrumb-sep">/</span>
        <a href="{{ route('produksi.packaging.index') }}">Riwayat Pengemasan</a>
        <span class="prd-breadcrumb-sep">/</span>
        <span class="prd-breadcrumb-current">{{ $header->pack_no }}</span>
    </nav>

    {{-- 2. HEADER BAR (TOMBOL KEMBALI BULAT + NOMOR DOKUMEN + PILLS + AKSI) --}}
    <div class="prd-header-bar no-print">
        <div class="prd-header-title">
            <a href="{{ route('produksi.packaging.index') }}"
               class="prd-back-link"
               aria-label="Kembali ke Riwayat Pengemasan"
               title="Kembali ke Riwayat Pengemasan">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>

            <h1>{{ $header->pack_no }}</h1>

            <div class="prd-header-pills">
                @if ($header->status_cd === 'VOID')
                    <span class="prd-pill prd-pill-rose">VOID (Dibatalkan)</span>
                @elseif ($header->status_cd === 'PENDING_VERIF')
                    <span class="prd-pill prd-pill-sky">Menunggu Verifikasi Gudang</span>
                @else
                    <span class="prd-pill prd-pill-emerald" style="gap: 0.25rem;">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Terverifikasi Gudang</span>
                    </span>
                @endif

                <span class="prd-pill prd-pill-neutral" title="{{ $header->gudang?->gudang_nm ?? $showEntCd }}">{{ $showEntCd }}</span>

                @if($header->shift)
                    <span class="prd-pill prd-pill-neutral">Shift {{ $header->shift }}</span>
                @endif

                <span class="prd-pill prd-pill-neutral">
                    {{ $header->gudang?->gudang_nm ?? 'Gudang Barang Jadi' }}
                </span>
            </div>
        </div>

        <div class="show-actions">
            @if($header->status_cd !== 'VOID')
            <button type="button"
                    onclick="openPenjualanPdfModal('{{ route('produksi.packaging.show', [$header->pack_id, 'preview_doc' => 1]) }}', 'Bukti Hasil Pengemasan FG', '{{ $header->pack_no }}')"
                    class="prd-btn-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Bukti Serah Terima</span>
            </button>
            @endif

            @if($header->status_cd !== 'VOID' && Auth::user()->canCreatePackaging())
                <button type="button" id="btnVoidPackaging" data-pack-id="{{ $header->pack_id }}" data-pack-no="{{ $header->pack_no }}" data-target-nm="{{ $header->barangJadi?->barang_nm ?? '' }}" onclick="openVoidPackagingModal({{ $header->pack_id }}, '{{ $header->pack_no }}', '{{ addslashes($header->barangJadi?->barang_nm ?? '') }}')" class="prd-btn-outline prd-btn-danger-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Batalkan (Void)</span>
                </button>
            @endif
        </div>
    </div>

    {{-- BANNER STATUS VERIFIKASI GUDANG FG (NO-PRINT) --}}
    @if($header->status_cd !== 'VOID')
        @if($header->isPendingVerif())
            <div class="no-print" style="margin-bottom: 1rem; padding: 0.9rem 1.15rem; border-radius: 10px; border: 1px solid #bfdbfe; background: #eff6ff; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                <div style="font-size: 0.84rem; color: #1e40af; line-height: 1.5;">
                    <strong>Menunggu Verifikasi Fisik Gudang</strong>
                    &bull; Stok Barang Jadi (FG) belum masuk ke persediaan gudang sebelum diverifikasi.
                    @if(!empty($header->verif_catatan))
                        <div style="margin-top: 0.25rem;"><strong>Catatan Gudang:</strong> {{ $header->verif_catatan }} <span style="opacity: 0.75;">({{ $header->verif_by }})</span></div>
                    @endif
                </div>
                @if(Auth::user()?->canVerifyPackaging())
                    <button type="button" onclick="openModalVerifPackaging()" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-weight: 700; font-size: 0.82rem; padding: 0.5rem 1rem; border-radius: 8px; white-space: nowrap;">
                        Verifikasi Penerimaan Gudang
                    </button>
                @endif
            </div>
        @endif
    @endif

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- BARIS 1: 4 KARTU METRIK OPERASIONAL FISIK GUDANG                   --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="executive-stat-grid">
        {{-- METRIK 1: HASIL KEMAS SIAP JUAL (KARTON) --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Hasil Kemas Siap Jual</span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        {{ number_format($header->hasil_karton_qty, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Karton</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Target persediaan di gudang barang jadi
            </div>
        </div>

        {{-- METRIK 2: HASIL KEMAS ECERAN (PCS) --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Hasil Kemas Eceran</span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        {{ number_format($header->hasil_pcs_qty, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Pcs</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext" style="display: block; line-height: 1.45;">
                <div>Kemasan retail ({{ number_format($header->isi_per_karton_pcs, 0) }} Pcs/Karton)</div>
                @if($header->tarik_pack_lalu_qty > 0)
                    <div style="color: #334155; font-weight: 600; margin-top: 2px;">Pakai {{ number_format($header->tarik_pack_lalu_qty, 0) }} Pack sisa shift lalu</div>
                @endif
                @if($header->hasil_pack_qty > 0)
                    <div style="color: #334155; font-weight: 600; margin-top: 2px;">+{{ number_format($header->hasil_pack_qty, 0) }} Pack sisa (tersimpan ke buffer)</div>
                @endif
            </div>
        </div>

        {{-- METRIK 3: BAHAN CURAH WIP TERPAKAI --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Curah WIP Terpakai</span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        {{ number_format($totalWipKg, 1, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Berat bersih keripik matang dikemas
            </div>
        </div>

        {{-- METRIK 4: ALUR PERGUDANGAN --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Alur Pergudangan</span>
                    <div class="executive-stat-value" style="font-size: 0.85rem; color: #334155; line-height: 1.35; margin-top: 0.2rem;">
                        <div style="font-weight: 600; color: #475569;">
                            Asal: {{ $header->gudangAsal?->gudang_nm ?? 'Gudang Bahan Kemasan' }}
                        </div>
                        <div style="font-weight: 700; color: #0f172a; margin-top: 2px;">
                            Tujuan: {{ $header->gudang?->gudang_nm ?? 'Gudang Hasil Produksi' }}
                        </div>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Status mutasi stok: Bertambah di gudang FG
            </div>
        </div>
    </div>

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- BARIS 2: 2 PANEL SEJAJAR (PARAMETER OPERASIONAL & BATCH GUDANG FG) --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="meta-cards-grid-2">
        {{-- PANEL 1: PARAMETER OPERASIONAL PENGEMASAN --}}
        <div class="card-enterprise" style="margin-bottom: 0;">
            <div class="card-enterprise-header">
                <div class="card-enterprise-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Parameter Operasional Pengemasan</span>
                </div>
                <span style="font-size: 0.72rem; font-weight: 700; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.18rem 0.55rem; border-radius: 4px;">
                    SOP Pengemasan FG
                </span>
            </div>
            <div style="padding: 1rem 1.25rem;">
                <table class="spec-table">
                    <tr>
                        <td class="label-col">Tanggal Pengemasan</td>
                        <td class="value-col">{{ Carbon\Carbon::parse($header->pack_tgl)->locale('id')->isoFormat('dddd, D MMMM Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Shift &amp; Tim Kemas</td>
                        <td class="value-col">
                            <span class="badge" style="background: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1; font-weight: 700; font-size: 0.75rem; padding: 2px 6px;">Shift {{ $header->shift ?? 'A' }}</span>
                            <span style="font-weight: 600; color: #334155; margin-left: 0.25rem;">
                                Leader: <strong style="color: #0f172a;">{{ $header->karyawan?->karyawan_nm ?: ($header->operator_nama ?: '-') }}</strong>
                            </span>
                            <span style="font-size: 0.725rem; color: #64748b; margin-left: 0.25rem;">({{ $header->jumlah_personil ?: 5 }} Org &bull; {{ $header->jumlah_mesin ?: 2 }} Lini Mesin)</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Target Produk Jadi (FG)</td>
                        <td class="value-col" style="font-weight: 700; color: #0f172a;">
                            {{ $header->barangJadi?->barang_nm ?? '-' }}
                            <span style="font-size: 0.75rem; color: #64748b; font-weight: 600;">({{ $header->barangJadi?->barang_cd ?? '-' }})</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Formula Acuan (BOM)</td>
                        <td class="value-col">
                            {{ $header->bom?->bom_nm ?? 'Tanpa BOM / Manual' }}
                            @if($header->bom)
                                <span style="font-size: 0.725rem; color: #475569; font-weight: 700;">[{{ $header->bom->bom_no }}]</span>
                            @endif
                        </td>
                    </tr>
                    @if($header->produksi)
                    <tr>
                        <td class="label-col">Tiket Asal Produksi (SPK)</td>
                        <td class="value-col">
                            <a href="{{ route('produksi.show', $header->produksi_id) }}" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; color: #0284c7; font-weight: 700;" title="Buka Detail SPK Produksi">
                                <span>{{ $header->produksi->produksi_no }}</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                            <span style="font-size: 0.725rem; color: #64748b; margin-left: 0.25rem;">({{ Carbon\Carbon::parse($header->produksi->produksi_tgl)->format('d/m/Y') }})</span>
                        </td>
                    </tr>
                    @endif
                    @if($header->pemakaian)
                    <tr>
                        <td class="label-col">Bukti Pengeluaran Bahan</td>
                        <td class="value-col">
                            <a href="{{ route('gudang.pemakaian.show', $header->pakai_id) }}" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; color: #0284c7; font-weight: 700;" title="Buka Bukti Pengeluaran Bahan Kemas (BPPB)">
                                <span>{{ $header->pemakaian->pakai_no }}</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                            <span style="font-size: 0.725rem; color: #64748b; font-weight: 600; margin-left: 0.25rem;">(Auto BPPB Gudang)</span>
                        </td>
                    </tr>
                    @endif
                    @if($dusAfkir > 0 || $plastikAfkir > 0 || $lakbanRusak > 0)
                    <tr>
                        <td class="label-col">Afkir / Scrap Kemasan</td>
                        <td class="value-col">
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                @if($dusAfkir > 0)
                                    <span class="badge" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.5rem; border-radius: 4px;">
                                        Dus Afkir: {{ number_format($dusAfkir, 0, ',', '.') }} lbr
                                    </span>
                                @endif
                                @if($plastikAfkir > 0)
                                    <span class="badge" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.5rem; border-radius: 4px;">
                                        Plastik Reject: {{ number_format($plastikAfkir, 0, ',', '.') }} pcs
                                    </span>
                                @endif
                                @if($lakbanRusak > 0)
                                    <span class="badge" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.5rem; border-radius: 4px;">
                                        Lakban Kusut: {{ number_format($lakbanRusak, 1, ',', '.') }} m
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td class="label-col">Catatan Operasional</td>
                        <td class="value-col">{{ $cleanCatatan ?: 'Pengemasan standar finish goods retail snack.' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- PANEL 2: IDENTITAS BATCH & ALUR GUDANG --}}
        <div class="card-enterprise" style="margin-bottom: 0;">
            <div class="card-enterprise-header">
                <div class="card-enterprise-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Identitas Batch &amp; Alur Gudang</span>
                </div>
                <span class="badge-batch-pill">
                    Batch FG: {{ $header->batch_no ?: $header->pack_no }}
                </span>
            </div>
            <div style="padding: 1rem 1.25rem;">
                <table class="spec-table">
                    <tr>
                        <td class="label-col">No. Dokumen Kemas</td>
                        <td class="value-col" style="font-family: monospace; font-weight: 700; color: #0f172a;">
                            {{ $header->pack_no }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">No. Batch Persediaan FG</td>
                        <td class="value-col" style="font-family: monospace; font-weight: 700; color: #0f172a; font-size: 0.95rem;">
                            {{ $header->batch_no ?: '-' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">No. Batch WIP Asal</td>
                        <td class="value-col" style="font-family: monospace; font-weight: 700; color: #0f172a;">
                            {{ $wipItems->pluck('batch_no')->filter()->unique()->implode(', ') ?: ($header->produksi?->batch_no ?: 'Konsumsi Gudang') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Masa Kedaluwarsa (Exp)</td>
                        <td class="value-col" style="color: #0f172a; font-weight: 700;">
                            {{ $expDate }}
                        </td>
                    </tr>
                    @if($header->produksi)
                    <tr>
                        <td class="label-col">Gudang Asal Curah (WIP)</td>
                        <td class="value-col" style="font-weight: 600; color: #475569;">
                            {{ $header->produksi->gudang?->gudang_nm ?? 'Gudang Hasil Produksi' }}
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td class="label-col">Gudang Asal Kemasan</td>
                        <td class="value-col" style="font-weight: 600; color: #475569;">
                            {{ $header->gudangAsal?->gudang_nm ?? 'Gudang Bahan Kemasan' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Gudang Tujuan Simpan FG</td>
                        <td class="value-col" style="font-weight: 700; color: #0f172a;">
                            {{ $header->gudang?->gudang_nm ?? 'Gudang Hasil Produksi (FG)' }}
                        </td>
                    </tr>
                    @php
                        $bumbuShowList = $header->details->filter(fn($d) => strtoupper((string) $d->kategori_bahan) === 'BUMBU' && (float) $d->qty_aktual > 0);
                    @endphp
                    <tr>
                        <td class="label-col">Proses Pengemasan</td>
                        <td class="value-col">
                            @if($bumbuShowList->isNotEmpty())
                                <span style="display: inline-block; font-size: 0.72rem; background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; padding: 2px 8px; border-radius: 999px; font-weight: 700;">
                                    Packaging + Seasoning
                                </span>
                                <span style="font-size: 0.76rem; color: #475569; margin-left: 0.35rem;">
                                    ({{ $bumbuShowList->map(fn($b) => ($b->barang?->barang_nm ?? 'Bumbu') . ' ' . number_format((float) $b->qty_aktual, 1, ',', '.') . ' kg')->implode(', ') }})
                                </span>
                            @else
                                <span style="font-weight: 600; color: #475569;">Packaging (Non-Seasoning)</span>
                            @endif
                        </td>
                    </tr>
                    @if((float) ($header->tarik_pack_lalu_qty ?? 0) > 0)
                        @php
                            $rolloverLog = \App\Models\Produksi\DatPackagingBufferLog::where('pack_id', $header->pack_id)
                                ->where('tipe_transaksi', 'OUT')
                                ->where('deleted_st', false)
                                ->first();
                        @endphp
                        <tr>
                            <td class="label-col">Sisa Pack Lalu Digabung</td>
                            <td class="value-col">
                                <strong style="color: #0f172a;">{{ number_format((float) $header->tarik_pack_lalu_qty, 0, ',', '.') }} Pack</strong>
                                @if($rolloverLog && !empty($rolloverLog->keterangan_txt))
                                    <span style="font-size: 0.75rem; color: #64748b; display: block; margin-top: 2px;">{{ $rolloverLog->keterangan_txt }}</span>
                                @endif
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="label-col">Dicatat Oleh</td>
                        <td class="value-col" style="font-weight: 600;">
                            {{ $header->created_by ?? 'Operator Packing' }}
                            @if($header->created_at)
                                <span style="font-weight: 500; color: #64748b; margin-left: 0.35rem;">({{ $header->created_at->format('d/m/Y H:i') }})</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- TABEL 1: HASIL OUTPUT BARANG JADI SIAP JUAL (FG OUTPUT)            --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="card-enterprise" style="margin-top: 1.5rem; margin-bottom: 1.5rem;">
        <div class="card-enterprise-header">
            <div class="card-enterprise-title">
                <span>1. Hasil Pengemasan Produk Jadi (Finished Goods)</span>
            </div>
            <span style="font-size: 0.775rem; color: #64748b; font-weight: 500;">
                Serah Terima Fisik ke Gudang Barang Jadi
            </span>
        </div>
        <div style="overflow-x: auto;">
            @php
                $qtyTerimaShow = $header->isVerified() ? (float) ($header->qty_terima_gudang ?? $header->hasil_karton_qty) : null;
                $selisihShow = $header->isVerified() ? (float) ($header->selisih_karton ?? 0) : null;
            @endphp
            <table class="table-enterprise">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="width: 115px;">Kode Produk</th>
                        <th>Nama Produk Jadi</th>
                        <th style="width: 115px; text-align: center;">No. Batch FG</th>
                        <th style="width: 110px; text-align: center;">Kedaluwarsa</th>
                        <th style="width: 165px;">Gudang Simpan</th>
                        <th style="width: 105px; text-align: right;">Setor Packing</th>
                        <th style="width: 105px; text-align: right;">Terima Gudang</th>
                        <th style="width: 100px; text-align: right;">Selisih</th>
                        <th style="width: 85px; text-align: right;">Isi / Ktn</th>
                        <th style="width: 115px; text-align: right;">Total (Pcs)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="text-align: center; color: #64748b; font-weight: 600;">1</td>
                        <td style="font-family: monospace; font-weight: 600; color: #334155;">
                            {{ $header->barangJadi?->barang_cd ?? '-' }}
                        </td>
                        <td style="font-weight: 700; color: #0f172a;">
                            {{ $header->barangJadi?->barang_nm ?? '-' }}
                        </td>
                        <td style="font-family: monospace; font-weight: 700; color: #0f172a; text-align: center;">
                            {{ $header->batch_no }}
                        </td>
                        <td style="text-align: center; color: #334155; font-weight: 600;">
                            {{ $expDate }}
                        </td>
                        <td style="color: #334155;">
                            {{ $header->gudang?->gudang_nm ?? 'Gudang Hasil Produksi' }}
                        </td>
                        <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                            {{ number_format($header->hasil_karton_qty, 0, ',', '.') }} Ktn
                        </td>
                        <td style="text-align: right; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;">
                            @if($qtyTerimaShow !== null)
                                {{ number_format($qtyTerimaShow, 0, ',', '.') }} Ktn
                            @else
                                <span style="color: #94a3b8; font-weight: 500; font-size: 0.78rem;">Menunggu Verif</span>
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: 800; font-variant-numeric: tabular-nums;">
                            @if($selisihShow !== null)
                                @if(abs($selisihShow) > 0.0001)
                                    <span style="color: {{ $selisihShow < 0 ? '#dc2626' : '#0369a1' }};">
                                        {{ $selisihShow > 0 ? '+' : '' }}{{ number_format($selisihShow, 0, ',', '.') }} Ktn
                                    </span>
                                @else
                                    <span style="color: #166534; font-weight: 600;">0 Ktn</span>
                                @endif
                            @else
                                <span style="color: #94a3b8; font-weight: 500;">-</span>
                            @endif
                        </td>
                        <td style="text-align: right; color: #64748b; font-variant-numeric: tabular-nums;">
                            {{ number_format($header->isi_per_karton_pcs, 0) }} Pcs
                        </td>
                        <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                            {{ number_format($header->hasil_pcs_qty, 0, ',', '.') }} Pcs
                        </td>
                    </tr>
                </tbody>
                <tfoot style="background: #f8fafc; font-weight: 700; border-top: 1px solid #cbd5e1;">
                    <tr>
                        <td colspan="6" style="padding: 0.75rem 1rem; text-align: right; font-size: 0.8rem; color: #475569; text-transform: uppercase;">
                            Total Barang Jadi Siap Jual:
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-weight: 800; font-variant-numeric: tabular-nums;">
                            {{ number_format($header->hasil_karton_qty, 0, ',', '.') }} Ktn
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-weight: 800; font-variant-numeric: tabular-nums;">
                            {{ $qtyTerimaShow !== null ? number_format($qtyTerimaShow, 0, ',', '.') . ' Ktn' : '-' }}
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: right; font-weight: 800; font-variant-numeric: tabular-nums;">
                            @if($selisihShow !== null)
                                <span style="color: {{ $selisihShow < 0 ? '#dc2626' : ($selisihShow > 0 ? '#0369a1' : '#166534') }};">
                                    {{ $selisihShow > 0 ? '+' : '' }}{{ number_format($selisihShow, 0, ',', '.') }} Ktn
                                </span>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: right; color: #64748b; font-size: 0.8rem;">
                            -
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-weight: 800; font-variant-numeric: tabular-nums;">
                            {{ number_format($header->hasil_pcs_qty, 0, ',', '.') }} Pcs
                        </td>
                    </tr>
                    @if($header->isVerified())
                        <tr style="background: #ffffff; border-top: 1px solid #e2e8f0; font-weight: 500;">
                            <td colspan="11" style="padding: 0.75rem 1rem; font-size: 0.8rem; color: #334155;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                        <span style="font-size: 0.72rem; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; padding: 2px 8px; border-radius: 4px; font-weight: 700;">
                                            Terverifikasi Gudang
                                        </span>
                                        @if(!empty($header->verif_catatan))
                                            <span><strong style="color: #0f172a;">Catatan Gudang:</strong> {{ $header->verif_catatan }}</span>
                                        @endif
                                    </div>
                                    @if(!empty($header->verif_by))
                                        <span style="font-size: 0.75rem; color: #64748b;">
                                            Diverifikasi oleh <strong style="color: #0f172a;">{{ $header->verif_by }}</strong>{{ $header->verif_at ? ' • ' . $header->verif_at->format('d/m/Y H:i') : '' }}
                                        </span>
                                    @endif
                                </div>
                                @if(!empty($header->atasan_reviewed_st))
                                    <div style="margin-top: 0.45rem; padding-top: 0.45rem; border-top: 1px dashed #e2e8f0; color: #166534; font-size: 0.78rem;">
                                        <strong>Ditinjau Atasan ({{ $header->atasan_reviewed_by }}):</strong> {{ $header->atasan_catatan ?: 'Sudah ditinjau.' }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        </div>
    </div>

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- TABEL 2: RINCIAN KONSUMSI BAHAN BAKU & MATERIAL KEMASAN            --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    @php
        $bppbQtyMap = [];
        if ($header->pakai_id) {
            $bppbDtls = \App\Models\Gudang\DatPakaiDtl::where('pakai_id', $header->pakai_id)
                ->where('deleted_st', false)
                ->get(['barang_id', 'qty_keluar']);
            foreach ($bppbDtls as $bd) {
                $bid = (int) $bd->barang_id;
                $bppbQtyMap[$bid] = ($bppbQtyMap[$bid] ?? 0) + (float) $bd->qty_keluar;
            }
        }

        $bufferSisaMap = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
            $bufLogs = \App\Models\Produksi\DatPackagingMaterialBufferLog::where('pack_id', $header->pack_id)
                ->where('tipe_transaksi', 'OUT_PACK')
                ->orderBy('buffer_log_id')
                ->get(['barang_id', 'saldo_akhir']);
            foreach ($bufLogs as $bl) {
                $bufferSisaMap[(int) $bl->barang_id] = (float) $bl->saldo_akhir;
            }
        }
    @endphp
    <div class="card-enterprise" style="margin-bottom: 1.5rem;">
        <div class="card-enterprise-header">
            <div class="card-enterprise-title">
                <span>2. Rincian Konsumsi Bahan Baku &amp; Material Kemasan</span>
            </div>
            <span style="font-size: 0.775rem; color: #64748b; font-weight: 500;">
                Bahan Curah WIP, Bumbu Tabur &amp; Perlengkapan Kemas
            </span>
        </div>
        <div style="overflow-x: auto;">
            <table class="table-enterprise">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="width: 125px;">Kode Bahan</th>
                        <th>Nama Bahan &amp; Spesifikasi</th>
                        <th style="width: 135px; text-align: center;">No. Batch</th>
                        <th style="width: 175px;">Asal SPK / Sumber</th>
                        <th style="width: 115px; text-align: right;">Keluar Gudang</th>
                        <th style="width: 115px; text-align: right;">Aktual Terpakai</th>
                        <th style="width: 115px; text-align: right;">Sisa Ruang Kemas</th>
                        <th style="width: 68px; text-align: center;">Satuan</th>
                        <th style="width: 105px; text-align: right;">Afkir / Reject</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- ── SECTION A: BAHAN CURAH LANGSUNG (WIP) ── --}}
                    <tr class="cost-group-header">
                        <td colspan="10" style="background: #f1f5f9; border-left: 3px solid #0f172a; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 0.55rem 1rem; font-size: 0.76rem; font-weight: 800; color: #0f172a; letter-spacing: 0.03em; text-transform: uppercase;">
                            A. Bahan Curah (WIP &mdash; Keripik Matang)
                        </td>
                    </tr>
                    @php $itemCounter = 1; @endphp
                    @forelse($wipItems as $wip)
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">{{ $itemCounter++ }}</td>
                            <td style="font-family: monospace; font-weight: 600; color: #334155;">
                                {{ $wip->barang?->barang_cd ?? '-' }}
                            </td>
                            <td>
                                <strong style="color: #0f172a;">{{ $wip->barang?->barang_nm }}</strong>
                            </td>
                            <td style="text-align: center; font-family: monospace; font-weight: 700; color: #0f172a;">
                                {{ $wip->batch_no ?: ($header->produksi?->batch_no ?: '-') }}
                            </td>
                            <td>
                                @if($header->produksi)
                                    <a href="{{ route('produksi.show', $header->produksi_id) }}" style="color: #0284c7; font-weight: 600; text-decoration: none;" title="Buka Detail SPK Produksi">
                                        SPK: {{ $header->produksi->produksi_no }}
                                    </a>
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                        @php
                                            $prodGudangNm = $header->produksi->gudang?->gudang_nm;
                                            if ($prodGudangNm) {
                                                $gudangCurahLabel = str_contains(strtoupper($prodGudangNm), 'GUDANG') 
                                                    ? $prodGudangNm 
                                                    : 'Gudang Produksi (' . ($header->produksi->gudang?->gudang_cd ?? 'BMB') . ')';
                                            } else {
                                                $gudangCurahLabel = 'Gudang Hasil Produksi';
                                            }
                                        @endphp
                                        {{ $gudangCurahLabel }}
                                    </div>
                                @else
                                    <span style="color: #64748b; font-size: 0.8rem;">Gudang Hasil Produksi</span>
                                @endif
                            </td>
                            <td style="text-align: right; color: #64748b; font-variant-numeric: tabular-nums;">
                                {{ number_format($bppbQtyMap[(int) $wip->barang_id] ?? $wip->qty_standar, 2, ',', '.') }}
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ number_format($wip->qty_aktual, 2, ',', '.') }}
                            </td>
                            <td style="text-align: right; color: #94a3b8; font-variant-numeric: tabular-nums;">
                                -
                            </td>
                            <td style="text-align: center; color: #475569; font-weight: 600;">
                                {{ $wip->satuan_cd }}
                            </td>
                            <td style="text-align: right; color: #94a3b8;">
                                -
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; color: #94a3b8; padding: 1rem;">Tidak ada data bahan curah tercatat.</td>
                        </tr>
                    @endforelse

                    {{-- ── SECTION B: TAHAP PEMBUMBUAN (SEASONING TABUR) JIKA ADA ── --}}
                    @if($bumbuItems->count() > 0)
                        <tr class="cost-group-header">
                            <td colspan="10" style="background: #f1f5f9; border-left: 3px solid #0f172a; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 0.55rem 1rem; font-size: 0.76rem; font-weight: 800; color: #0f172a; letter-spacing: 0.03em; text-transform: uppercase;">
                                B. Pembumbuan (Seasoning)
                            </td>
                        </tr>
                        @foreach($bumbuItems as $bmb)
                            @php
                                $bmbKeluar = $bppbQtyMap[(int) $bmb->barang_id] ?? (float) $bmb->qty_standar;
                                $bmbSisa = array_key_exists((int) $bmb->barang_id, $bufferSisaMap)
                                    ? $bufferSisaMap[(int) $bmb->barang_id]
                                    : max(0, round($bmbKeluar - (float) $bmb->qty_aktual, 4));
                            @endphp
                            <tr>
                                <td style="text-align: center; color: #64748b; font-weight: 600;">{{ $itemCounter++ }}</td>
                                <td style="font-family: monospace; font-weight: 600; color: #334155;">
                                    {{ $bmb->barang?->barang_cd ?? '-' }}
                                </td>
                                <td>
                                    <strong style="color: #0f172a;">{{ $bmb->barang?->barang_nm }}</strong>
                                </td>
                                <td style="text-align: center; font-family: monospace; font-weight: 600; color: #0f172a;">
                                    {{ $bmb->batch_no ?: '-' }}
                                </td>
                                <td>
                                    <span style="color: #64748b; font-size: 0.8rem;">Gudang Bahan Baku</span>
                                </td>
                                <td style="text-align: right; color: #475569; font-weight: 600; font-variant-numeric: tabular-nums;">
                                    {{ number_format($bmbKeluar, 2, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    {{ number_format($bmb->qty_aktual, 2, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: {{ $bmbSisa > 0 ? '#0369a1' : '#94a3b8' }}; font-variant-numeric: tabular-nums;">
                                    {{ number_format($bmbSisa, 2, ',', '.') }}
                                </td>
                                <td style="text-align: center; color: #475569; font-weight: 600;">
                                    {{ $bmb->satuan_cd }}
                                </td>
                                <td style="text-align: right; color: #94a3b8;">
                                    -
                                </td>
                            </tr>
                        @endforeach
                    @endif

                    {{-- ── SECTION C / B: MATERIAL KEMASAN & PEMBANTU ── --}}
                    <tr class="cost-group-header">
                        <td colspan="10" style="background: #f1f5f9; border-left: 3px solid #0f172a; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 0.55rem 1rem; font-size: 0.76rem; font-weight: 800; color: #0f172a; letter-spacing: 0.03em; text-transform: uppercase;">
                            {{ $bumbuItems->count() > 0 ? 'C.' : 'B.' }} Material Kemasan &amp; Bahan Penolong
                        </td>
                    </tr>
                    @forelse($kemasanItems as $kem)
                        @php
                            $bNm = strtoupper($kem->barang?->barang_nm ?? '');
                            $bCd = strtoupper($kem->barang?->barang_cd ?? '');
                            $isLakban = str_contains($bNm, 'LAKBAN') || strtoupper($kem->kategori_bahan) === 'LAKBAN';
                            $isPlastik = str_contains($bNm, 'PLASTIK') || str_contains($bCd, 'PLS');
                            $isDusPuteran = str_contains($bNm, 'PUTERAN') || str_contains($bCd, 'PUT');
                            $isDusBaru = str_contains($bNm, 'BARU') || str_contains($bNm, 'KARTON') && !$isDusPuteran;
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">{{ $itemCounter++ }}</td>
                            <td style="font-family: monospace; font-weight: 600; color: #334155;">
                                {{ $kem->barang?->barang_cd ?? '-' }}
                            </td>
                            <td>
                                <strong style="color: #0f172a;">{{ $kem->barang?->barang_nm }}</strong>
                                @if($isLakban && ($header->lakban_atas_gr > 0 || $header->lakban_bawah_gr > 0 || $header->lakban_jumlah_gr > 0))
                                    <div style="font-size: 0.725rem; color: #64748b; margin-top: 2px;">
                                        Timbangan Segel: Atas {{ number_format($header->lakban_atas_gr, 0) }}g &bull; Bawah {{ number_format($header->lakban_bawah_gr, 0) }}g (Total {{ number_format($header->lakban_jumlah_gr, 0) }}g)
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: center; font-family: monospace; font-weight: 600; color: #0f172a;">
                                {{ $kem->batch_no ?: '-' }}
                            </td>
                            <td>
                                <span style="color: #64748b; font-size: 0.8rem;">Gudang Bahan Kemas</span>
                            </td>
                            @php
                                $kemKeluar = $bppbQtyMap[(int) $kem->barang_id] ?? (float) $kem->qty_standar;
                                $kemSisa = array_key_exists((int) $kem->barang_id, $bufferSisaMap)
                                    ? $bufferSisaMap[(int) $kem->barang_id]
                                    : max(0, round($kemKeluar - (float) $kem->qty_aktual, 4));
                            @endphp
                            <td style="text-align: right; color: #475569; font-weight: 600; font-variant-numeric: tabular-nums;">
                                {{ number_format($kemKeluar, 2, ',', '.') }}
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ number_format($kem->qty_aktual, 2, ',', '.') }}
                                @if((float) ($kem->qty_rusak ?? 0) > 0)
                                    @php
                                        $kemPakaiJadi = max(0, round((float) $kem->qty_aktual - (float) $kem->qty_rusak, 4));
                                    @endphp
                                    <div style="font-size: 0.68rem; font-weight: 500; color: #64748b; margin-top: 1px;">
                                        {{ number_format($kemPakaiJadi, fmod($kemPakaiJadi, 1) === 0.0 ? 0 : 2, ',', '.') }} jadi + {{ number_format((float) $kem->qty_rusak, fmod((float) $kem->qty_rusak, 1) === 0.0 ? 0 : 2, ',', '.') }} rusak
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 700; color: {{ $kemSisa > 0 ? '#0369a1' : '#94a3b8' }}; font-variant-numeric: tabular-nums;">
                                {{ number_format($kemSisa, 2, ',', '.') }}
                            </td>
                            <td style="text-align: center; color: #475569; font-weight: 600;">
                                {{ $kem->satuan_cd }}
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                @php $kemRusakDb = (float) ($kem->qty_rusak ?? 0); @endphp
                                @if($kemRusakDb > 0)
                                    <span style="color: #b91c1c; font-weight: 700;">{{ number_format($kemRusakDb, fmod($kemRusakDb, 1) === 0.0 ? 0 : 2, ',', '.') }} {{ strtolower((string) $kem->satuan_cd) }}</span>
                                @elseif($isPlastik && $plastikAfkir > 0)
                                    <span style="color: #b91c1c; font-weight: 700;">{{ number_format($plastikAfkir, 0) }} pcs</span>
                                @elseif(($isDusPuteran || $isDusBaru) && $dusAfkir > 0)
                                    <span style="color: #b91c1c; font-weight: 700;">{{ number_format($dusAfkir, 0) }} lbr</span>
                                @elseif($isLakban && $lakbanRusak > 0)
                                    <span style="color: #b91c1c; font-weight: 700;">{{ number_format($lakbanRusak, 1) }} m</span>
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; color: #94a3b8; padding: 1rem;">Tidak ada pemakaian bahan kemas tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot style="background: #f8fafc; font-weight: 700; border-top: 1px solid #cbd5e1;">
                    <tr>
                        <td colspan="6" style="padding: 0.75rem 1rem; text-align: right; font-size: 0.8rem; color: #475569; text-transform: uppercase;">
                            Total Curah (WIP) Terpakai:
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-weight: 800; font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                            {{ number_format($totalWipKg, 2, ',', '.') }}
                        </td>
                        <td style="text-align: right; color: #94a3b8;">-</td>
                        <td style="text-align: center; color: #475569; font-weight: 600;">kg</td>
                        <td style="text-align: right; color: #94a3b8;">-</td>
                    </tr>
                    @if($bumbuItems->count() > 0)
                        @php
                            $totalBumbuSisa = $bumbuItems->sum(function ($bmb) use ($bppbQtyMap, $bufferSisaMap) {
                                if (array_key_exists((int) $bmb->barang_id, $bufferSisaMap)) {
                                    return $bufferSisaMap[(int) $bmb->barang_id];
                                }
                                $keluar = $bppbQtyMap[(int) $bmb->barang_id] ?? (float) $bmb->qty_standar;
                                return max(0, round($keluar - (float) $bmb->qty_aktual, 4));
                            });
                        @endphp
                        <tr>
                            <td colspan="6" style="padding: 0.5rem 1rem; text-align: right; font-size: 0.8rem; color: #475569; text-transform: uppercase;">
                                Total Bumbu Tabur (Seasoning):
                            </td>
                            <td style="padding: 0.5rem 1rem; text-align: right; color: #0f172a; font-weight: 800; font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                {{ number_format($bumbuItems->sum('qty_aktual'), 2, ',', '.') }}
                            </td>
                            <td style="padding: 0.5rem 1rem; text-align: right; color: {{ $totalBumbuSisa > 0 ? '#0369a1' : '#94a3b8' }}; font-weight: 800; font-size: 0.9rem; font-variant-numeric: tabular-nums;">
                                {{ number_format($totalBumbuSisa, 2, ',', '.') }}
                            </td>
                            <td style="text-align: center; color: #475569; font-weight: 600;">kg</td>
                            <td style="text-align: right; color: #94a3b8;">-</td>
                        </tr>
                    @endif
                    @if($dusAfkir > 0 || $plastikAfkir > 0 || $lakbanRusak > 0)
                        <tr>
                            <td colspan="6" style="padding: 0.5rem 1rem; text-align: right; font-size: 0.8rem; color: #b91c1c; text-transform: uppercase;">
                                Total Kemasan Afkir / Rusak:
                            </td>
                            <td colspan="4" style="padding: 0.5rem 1rem; text-align: left; font-size: 0.8rem; color: #b91c1c; font-weight: 700;">
                                @php
                                    $afkirParts = [];
                                    if ($dusAfkir > 0) $afkirParts[] = 'Dus: ' . number_format($dusAfkir, 0) . ' lbr';
                                    if ($plastikAfkir > 0) $afkirParts[] = 'Plastik: ' . number_format($plastikAfkir, 0) . ' pcs';
                                    if ($lakbanRusak > 0) $afkirParts[] = 'Lakban: ' . number_format($lakbanRusak, 1) . ' m';
                                @endphp
                                {{ implode(' • ', $afkirParts) }}
                            </td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        </div>
    </div>

    </div> {{-- /.pkg-web-view --}}

</div>

{{-- MODAL VERIFIKASI PENERIMAAN GUDANG FG --}}
@if($header->status_cd !== 'VOID' && $header->isPendingVerif() && Auth::user()?->canVerifyPackaging())
<div id="modalVerifPackaging" class="no-print" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.55); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 12px; width: 100%; max-width: 470px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); overflow: hidden;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #0f172a;">Verifikasi Penerimaan Gudang</h3>
                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">{{ $header->pack_no }} &bull; {{ $header->barangJadi?->barang_nm ?? '-' }}</div>
            </div>
            <button type="button" onclick="closeModalVerifPackaging()" style="background: none; border: none; font-size: 1.25rem; color: #64748b; cursor: pointer;">&times;</button>
        </div>
        <form id="formVerifPackaging" action="{{ route('produksi.packaging.verifikasi', $header->pack_id) }}" method="POST" style="padding: 1.15rem 1.25rem;">
            @csrf
            <input type="hidden" name="aksi" id="verifPackAksi" value="VERIFIED">

            {{-- STEP 1: INPUT QTY TERIMA, BATCH & CATATAN --}}
            @php
                $packDateCarbon = $header->pack_tgl ? \Carbon\Carbon::parse($header->pack_tgl) : now();
                $prodDateCarbon = $header->produksi?->produksi_tgl
                    ? \Carbon\Carbon::parse($header->produksi->produksi_tgl)
                    : $packDateCarbon;
                $rawBatch = trim((string) ($header->batch_no ?? ''));
                $defaultVerifBatch = ($rawBatch !== '' && !preg_match('/^\d{6}$/', $rawBatch))
                    ? $rawBatch
                    : $packDateCarbon->format('d m Y');
                $defaultVerifExp = $header->expired_tgl
                    ? \Carbon\Carbon::parse($header->expired_tgl)->format('Y-m-d')
                    : ($header->produksi?->exp_date
                        ? \Carbon\Carbon::parse($header->produksi->exp_date)->format('Y-m-d')
                        : $prodDateCarbon->copy()->addMonths(6)->format('Y-m-d'));
            @endphp
            <div id="verifPackStep1">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.85rem;">
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 0.3rem;">Setoran Packing (Terkunci)</label>
                        <input type="text" value="{{ number_format((float) $header->hasil_karton_qty, 0, ',', '.') }} Karton" class="form-control" readonly style="background: #f8fafc; font-weight: 700; color: #334155;">
                    </div>
                    <div>
                        <label for="verifPackQtyTerima" style="display: block; font-size: 0.75rem; font-weight: 700; color: #0f172a; margin-bottom: 0.3rem;">Qty Terima Fisik (Karton) <span style="color:#dc2626;">*</span></label>
                        <input type="number" step="0.01" min="0" name="qty_terima" id="verifPackQtyTerima" value="{{ (float) $header->hasil_karton_qty }}" oninput="updateVerifPackSelisih()" class="form-control" required style="font-weight: 800;">
                    </div>
                </div>

                <div style="margin-bottom: 0.85rem;">
                    @php
                        $activeIds = isset($activeGudangList) ? $activeGudangList->pluck('gudang_id')->all() : [];
                        $defaultGudangId = in_array((int) $header->gudang_id, $activeIds, true) ? (int) $header->gudang_id : '';
                    @endphp
                    <label for="verifPackGudangId" style="display: block; font-size: 0.75rem; font-weight: 700; color: #0f172a; margin-bottom: 0.3rem;">Gudang Penyimpanan Tujuan <span style="color:#dc2626;">*</span></label>
                    <select name="gudang_id" id="verifPackGudangId" class="form-control" required style="font-weight: 600; color: #0f172a;">
                        <option value="">-- Pilih Gudang Simpan --</option>
                        @foreach($activeGudangList ?? [] as $gdg)
                            <option value="{{ $gdg->gudang_id }}" {{ (string) old('gudang_id', $defaultGudangId) === (string) $gdg->gudang_id ? 'selected' : '' }}>
                                {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.85rem;">
                    <div>
                        <label for="verifPackBatchNo" style="display: block; font-size: 0.75rem; font-weight: 700; color: #0f172a; margin-bottom: 0.3rem;">No. Batch FG <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="batch_no" id="verifPackBatchNo" value="{{ old('batch_no', $defaultVerifBatch) }}" class="form-control" required style="font-family: monospace; font-weight: 700; color: #0f172a;">
                    </div>
                    <div>
                        <label for="verifPackExpiredTgl" style="display: block; font-size: 0.75rem; font-weight: 700; color: #0f172a; margin-bottom: 0.3rem;">Tanggal Kadaluarsa <span style="color:#dc2626;">*</span></label>
                        <input type="date" name="expired_tgl" id="verifPackExpiredTgl" value="{{ old('expired_tgl', $defaultVerifExp) }}" class="form-control" required style="font-weight: 600; color: #0f172a;">
                    </div>
                </div>

                <div id="verifPackSelisihBox" style="margin-bottom: 0.85rem; padding: 0.55rem 0.75rem; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.78rem; color: #475569;">
                    Selisih: <strong id="verifPackSelisihVal" style="color: #166534;">0 Karton (Sesuai)</strong>
                </div>

                <div style="margin-bottom: 1rem;">
                    <label for="verifPackCatatan" style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Catatan Gudang (Wajib diisi jika ada selisih)</label>
                    <textarea name="catatan" id="verifPackCatatan" rows="2" class="form-control" placeholder="Contoh: Kurang 2 karton saat hitung fisik di palet, atau dus penyok...">{{ old('catatan', $header->verif_catatan) }}</textarea>
                    <div id="verifPackCatatanErr" style="display: none; margin-top: 0.3rem; font-size: 0.74rem; color: #dc2626; font-weight: 600;"></div>
                </div>

                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                    <button type="button" onclick="closeModalVerifPackaging()" class="btn btn-secondary" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-size: 0.8rem; font-weight: 600;">
                        Batal
                    </button>
                    <button type="button" onclick="goVerifPackStep2('VERIFIED')" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-size: 0.82rem; font-weight: 700;">
                        Verifikasi &amp; Masuk Stok
                    </button>
                </div>
            </div>

            {{-- STEP 2: KONFIRMASI ULANG DI DALAM MODAL YANG SAMA (TIDAK BERTUMPUK) --}}
            <div id="verifPackStep2" style="display: none;">
                <div id="verifPackConfirmBox" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 0.9rem; font-size: 0.8rem; color: #334155; line-height: 1.55;"></div>
                <p id="verifPackConfirmQuestion" style="margin: 0 0 1rem 0; font-size: 0.82rem; color: #475569; line-height: 1.45;"></p>
                <div style="display: flex; justify-content: flex-end; gap: 0.55rem;">
                    <button type="button" onclick="backVerifPackStep1()" class="btn btn-secondary" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-size: 0.8rem; font-weight: 700;">
                        Kembali / Ubah
                    </button>
                    <button type="submit" id="btnVerifPackFinalSubmit" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-size: 0.82rem; font-weight: 700;">
                        Ya, Konfirmasi &amp; Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL PEMBATALAN (VOID) --}}
@if($header->status_cd !== 'VOID')
    @include('produksi.packaging.partials.modal-void')
@endif
@if (!request()->boolean('preview_doc'))
    @include('penjualan.partials.modal-preview-pdf')
@endif
@endsection

@push('scripts')
    <script>
        function openModalVerifPackaging() {
            const m = document.getElementById('modalVerifPackaging');
            if (m) m.style.display = 'flex';
            backVerifPackStep1();
            updateVerifPackSelisih();
        }
        function closeModalVerifPackaging() {
            const m = document.getElementById('modalVerifPackaging');
            if (m) m.style.display = 'none';
            backVerifPackStep1();
        }
        function backVerifPackStep1() {
            const s1 = document.getElementById('verifPackStep1');
            const s2 = document.getElementById('verifPackStep2');
            if (s1) s1.style.display = 'block';
            if (s2) s2.style.display = 'none';
        }
        function updateVerifPackSelisih() {
            const setor = {{ (float) $header->hasil_karton_qty }};
            const input = document.getElementById('verifPackQtyTerima');
            const out = document.getElementById('verifPackSelisihVal');
            if (!input || !out) return;
            const terima = parseFloat(input.value || 0);
            const diff = Math.round((terima - setor) * 100) / 100;
            if (Math.abs(diff) <= 0.0001) {
                out.textContent = '0 Karton (Sesuai)';
                out.style.color = '#166534';
            } else {
                out.textContent = `${diff > 0 ? '+' : ''}${diff.toLocaleString('id-ID', { maximumFractionDigits: 2 })} Karton`;
                out.style.color = diff < 0 ? '#dc2626' : '#0369a1';
            }
        }
        function goVerifPackStep2(aksi) {
            const setor = {{ (float) $header->hasil_karton_qty }};
            const qtyInput = document.getElementById('verifPackQtyTerima');
            const catInput = document.getElementById('verifPackCatatan');
            const errEl = document.getElementById('verifPackCatatanErr');
            const aksiInput = document.getElementById('verifPackAksi');
            const terima = parseFloat(qtyInput?.value || 0);
            const diff = Math.round((terima - setor) * 100) / 100;
            const catatan = (catInput?.value || '').trim();

            if (errEl) errEl.style.display = 'none';

            if (aksi === 'VERIFIED' && (!Number.isFinite(terima) || terima < 0)) {
                qtyInput?.focus();
                return;
            }
            if (aksi === 'VERIFIED' && Math.abs(diff) > 0.0001 && catatan === '') {
                if (errEl) {
                    errEl.textContent = 'Catatan gudang wajib diisi karena terdapat selisih jumlah karton.';
                    errEl.style.display = 'block';
                }
                catInput?.focus();
                return;
            }

            if (aksiInput) aksiInput.value = aksi;

            const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const fmt = v => Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const box = document.getElementById('verifPackConfirmBox');
            const qEl = document.getElementById('verifPackConfirmQuestion');
            const btnFinal = document.getElementById('btnVerifPackFinalSubmit');

            {
                const gudangSel = document.getElementById('verifPackGudangId');
                const gudangVal = (gudangSel?.value || '').trim();
                const gudangLabel = gudangSel?.options?.[gudangSel.selectedIndex]?.text || '-';
                if (!gudangVal) {
                    if (errEl) {
                        errEl.textContent = 'Pilih Gudang Penyimpanan Tujuan terlebih dahulu.';
                        errEl.style.display = 'block';
                    }
                    gudangSel?.focus();
                    return;
                }
                const batchVal = (document.getElementById('verifPackBatchNo')?.value || '').trim();
                const expVal = (document.getElementById('verifPackExpiredTgl')?.value || '').trim();
                const expDisplay = expVal ? expVal.split('-').reverse().join('/') : '-';
                const diffStr = Math.abs(diff) <= 0.0001
                    ? '<strong style="color:#166534;">0 Karton (Sesuai)</strong>'
                    : `<strong style="color:${diff < 0 ? '#dc2626' : '#0369a1'};">${diff > 0 ? '+' : ''}${fmt(diff)} Karton</strong>`;
                const catRow = catatan
                    ? `<div style="margin-top:0.4rem;padding-top:0.4rem;border-top:1px dashed #cbd5e1;"><span style="color:#64748b;">Catatan:</span> <span style="color:#0f172a;">${esc(catatan)}</span></div>`
                    : '';
                if (box) {
                    box.innerHTML = `
                        <div style="display:flex;justify-content:space-between;padding-bottom:0.35rem;margin-bottom:0.35rem;border-bottom:1px dashed #cbd5e1;">
                            <span style="color:#64748b;">Gudang Simpan</span>
                            <strong style="color:#0f172a;">${esc(gudangLabel)}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding-bottom:0.35rem;margin-bottom:0.35rem;border-bottom:1px dashed #cbd5e1;">
                            <span style="color:#64748b;">No. Batch FG</span>
                            <strong style="color:#0f172a;font-family:monospace;">${esc(batchVal || '-')}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding-bottom:0.35rem;margin-bottom:0.35rem;border-bottom:1px dashed #cbd5e1;">
                            <span style="color:#64748b;">Tanggal Kadaluarsa</span>
                            <strong style="color:#0f172a;">${esc(expDisplay)}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding-bottom:0.35rem;margin-bottom:0.35rem;border-bottom:1px dashed #cbd5e1;">
                            <span style="color:#64748b;">Setoran Packing</span>
                            <strong style="color:#0f172a;">${fmt(setor)} Karton</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding-bottom:0.35rem;margin-bottom:0.35rem;border-bottom:1px dashed #cbd5e1;">
                            <span style="color:#64748b;">Qty Masuk Stok FG</span>
                            <strong style="color:#0f172a;">${fmt(terima)} Karton</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;">
                            <span style="color:#64748b;">Selisih</span>
                            ${diffStr}
                        </div>
                        ${catRow}
                    `;
                }
                if (qEl) qEl.textContent = Math.abs(diff) > 0.0001
                    ? 'Stok Gudang akan bertambah sesuai Qty Terima dan selisih otomatis tercatat ke Portal Atasan. Yakin lanjutkan?'
                    : 'Stok Gudang akan bertambah dan status BPPB terkait otomatis selesai. Yakin lanjutkan?';
                if (btnFinal) {
                    btnFinal.textContent = 'Ya, Verifikasi & Masuk Stok';
                    btnFinal.style.background = '#0f172a';
                    btnFinal.style.borderColor = '#0f172a';
                }
            }

            document.getElementById('verifPackStep1').style.display = 'none';
            document.getElementById('verifPackStep2').style.display = 'block';
        }
    </script>
    <script src="{{ asset('js/produksi/packaging/packaging-show.js') }}?v={{ filemtime(public_path('js/produksi/packaging/packaging-show.js')) }}"></script>
@endpush
