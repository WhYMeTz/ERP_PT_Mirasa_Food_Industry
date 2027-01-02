@extends('layouts.app')

@section('title', 'Detail Dokumen Hasil Produksi - ' . $produksi->produksi_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-show.css') }}?v={{ filemtime(public_path('css/produksi/produksi-show.css')) }}">
    @if (request()->boolean('preview_doc'))
        @php
            $previewPrintCss = '';
            $rawShowCss = @file_get_contents(public_path('css/produksi/produksi-show.css'));
            if ($rawShowCss !== false && ($startPos = strpos($rawShowCss, '@media print')) !== false) {
                $openBrace = strpos($rawShowCss, '{', $startPos);
                if ($openBrace !== false) {
                    $depth = 0;
                    $len = strlen($rawShowCss);
                    $endPos = null;
                    for ($i = $openBrace; $i < $len; $i++) {
                        $ch = $rawShowCss[$i];
                        if ($ch === '{') {
                            $depth++;
                        } elseif ($ch === '}') {
                            $depth--;
                            if ($depth === 0) {
                                $endPos = $i;
                                break;
                            }
                        }
                    }
                    if ($endPos !== null) {
                        $inner = substr($rawShowCss, $openBrace + 1, $endPos - $openBrace - 1);
                        $previewPrintCss = preg_replace('/@page\s*\{[^}]*\}/i', '', $inner) ?? '';
                    }
                }
            }
        @endphp
        <style>
            {!! $previewPrintCss !!}

            /* Wrapper lembar standar A4 (210mm x 297mm) untuk pratinjau pop-up */
            aside, nav, header, footer, .sidebar, .topbar, .app-sidebar, .app-header, .no-print {
                display: none !important;
            }
            html, body {
                background: #f8fafc !important;
                margin: 0 !important;
                padding: 18px 16px 28px 16px !important;
            }
            main {
                width: 210mm !important;
                max-width: 100% !important;
                min-height: 297mm !important;
                margin: 0 auto !important;
                padding: 8mm 10mm 10mm 10mm !important;
                background: #ffffff !important;
                border: 1px solid #cbd5e1 !important;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08) !important;
                box-sizing: border-box !important;
                display: flex !important;
                flex-direction: column !important;
            }
            .show-container {
                display: flex !important;
                flex-direction: column !important;
                flex: 1 1 auto !important;
                width: 100% !important;
            }
            .print-only {
                display: flex !important;
                flex-direction: column !important;
                flex: 1 1 auto !important;
                padding-bottom: 0 !important;
            }
            .footer-note {
                position: static !important;
                margin-top: auto !important;
                padding-top: 6px !important;
            }
            .print-data-table-tight {
                width: 100% !important;
                table-layout: fixed !important;
                border-collapse: collapse !important;
            }
            .print-data-table-tight th {
                padding: 5px 4px !important;
                font-size: 7.2pt !important;
                white-space: nowrap !important;
                letter-spacing: 0 !important;
            }
            .print-data-table-tight td {
                padding: 4px 4px !important;
                font-size: 7.6pt !important;
                word-wrap: break-word !important;
            }
            @media print {
                html, body {
                    background: #ffffff !important;
                    padding: 0 !important;
                }
                main {
                    width: auto !important;
                    max-width: 100% !important;
                    min-height: auto !important;
                    display: block !important;
                    padding: 0 !important;
                    border: none !important;
                    box-shadow: none !important;
                }
                .show-container,
                .print-only {
                    display: block !important;
                }
                .footer-note {
                    position: fixed !important;
                    margin-top: 0 !important;
                }
            }
        </style>
    @endif
@endpush

@section('content')
@php
    $rKulit = $produksi->rendemen_kulit_persen;
    $rKupas = $produksi->rendemen_kupas_persen;
    $rKulitLolos = $rKulit >= 33.0;
    $rKulitWarning = $rKulit >= 30.0;
    $rKulitColor = $rKulitLolos ? '#059669' : ($rKulitWarning ? '#d97706' : '#dc2626');
    $rKulitBg = $rKulitLolos ? '#ecfdf5' : ($rKulitWarning ? '#fef3c7' : '#fee2e2');

    $rKupasLolos = $rKupas >= 44.0;
    $rKupasWarning = $rKupas >= 40.0;
    $rKupasColor = $rKupasLolos ? '#059669' : ($rKupasWarning ? '#d97706' : '#dc2626');
    $rKupasBg = $rKupasLolos ? '#ecfdf5' : ($rKupasWarning ? '#fef3c7' : '#fee2e2');

    $singkongTipeRaw = strtoupper((string) ($produksi->singkong_tipe ?? ''));
    $sQty = (float) ($produksi->singkong_qty ?? 0);
    $kltQty = (float) ($produksi->kulitan_qty ?? 0);
    $kpsQty = (float) ($produksi->kupasan_qty ?? 0);
    $isCampur = ($singkongTipeRaw === 'CAMPUR')
        || ($kltQty > 0 && $kpsQty > 0 && $sQty > 0 && abs($sQty - $kltQty) > 0.5 && abs($sQty - $kpsQty) > 0.5);
    $isKupas = !$isCampur && (
        $singkongTipeRaw === 'KUPAS'
        || ($kpsQty > 0 && abs($sQty - $kpsQty) < 0.1)
    );

    $activeRendemen = $isKupas ? $rKupas : $rKulit;
    $activeRendemenColor = $isKupas ? $rKupasColor : $rKulitColor;
    $activeRendemenBg = $isKupas ? $rKupasBg : $rKulitBg;
    $activeRendemenLolos = $isKupas ? $rKupasLolos : $rKulitLolos;
    $activeRendemenWarning = $isKupas ? $rKupasWarning : $rKulitWarning;

    $isIfm = str_contains(strtoupper($produksi->lini_produksi), 'IFM') || str_contains(strtoupper($produksi->lini_produksi), 'IFL');
    $expDate = !empty($produksi->exp_date)
        ? Carbon\Carbon::parse($produksi->exp_date)->format('d/m/Y')
        : ($isIfm
            ? Carbon\Carbon::parse($produksi->produksi_tgl)->addMonths(6)->format('d/m/Y')
            : Carbon\Carbon::parse($produksi->produksi_tgl)->addYear()->subDay()->format('d/m/Y'));

    $isBmbDoc = in_array(strtoupper($produksi->lokasi_pabrik ?? 'MFI'), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
    $creatorName = is_numeric($produksi->created_by) ? (\App\Models\User::find($produksi->created_by)?->name ?? 'User #' . $produksi->created_by) : ($produksi->created_by ?: 'Admin Gudang');
    $tkTotal = (int) ($produksi->tk_jumlah_org ?? ($produksi->tk_langsung_org + $produksi->tk_tidak_langsung_org + $produksi->tk_training_org));
    $totalBerko = (float) ($produksi->total_berko_qty ?: ($produksi->berko_ifl_qty + $produksi->berko_non_ifl_qty));
    $lengketQty = (float) ($produksi->waste_lengket_qty ?? 0);
@endphp

<div class="show-container">

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- BAGIAN DOKUMEN CETAK RESMI (STANDAR TEMPLATE SISTEM ERP MIRASA)   --}}
    {{-- 100% Mengikuti Standar Format BPPB / LPB (pdf_dokumen.blade.php)  --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="print-only">
        {{-- KOP RESMI HACCP / ISO PT MIRASA FOOD INDUSTRY (TABEL BERBINGKAI PENUH) --}}
        <table class="kop-table" style="width: 100%; border-collapse: collapse; border: 1px solid #000000; margin-bottom: 10px; background: #ffffff;">
            <tr>
                <td class="kop-logo" style="width: 82px; vertical-align: middle; text-align: center; padding: 6px 8px; border-right: 1px solid #000000;">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Cap Payung" style="width: 48px; height: auto; display: block; margin: 0 auto 3px auto;">
                    <div class="kop-slogan" style="font-family: Arial, Helvetica, sans-serif; font-size: 5pt; font-weight: 800; color: #dc2626; letter-spacing: 0.3px; text-align: center; white-space: nowrap;">ENAK &bull; GURIH &bull; LEZAT</div>
                </td>
                <td class="kop-text" style="vertical-align: middle; text-align: left; padding: 6px 12px; border-right: 1px solid #000000;">
                    <div class="kop-company" style="font-size: 13pt; font-weight: 800; color: #000000; letter-spacing: 0.5px; font-family: 'Arial', sans-serif; line-height: 1.25; margin-bottom: 2px;">PT. MIRASA FOOD INDUSTRY</div>
                    <div class="kop-sub-industry" style="font-size: 7.5pt; font-weight: 700; color: #0f172a; line-height: 1.25; margin-bottom: 1px;">Pabrik Pengolahan Aneka Keripik Singkong &amp; Makanan Ringan</div>
                    <div class="kop-address" style="font-size: 7pt; color: #334155; line-height: 1.25; margin-bottom: 1px;">Jl. Menur No. 2, Ambartawang, Mungkid, Magelang, Jawa Tengah 56512</div>
                    <div class="kop-contact" style="font-size: 6.8pt; color: #475569; line-height: 1.25;">Telp: (0293) 3288554, 3288556 &bull; Email: mirasa_food@yahoo.co.id</div>
                </td>
                <td class="kop-doc-control" style="width: 245px; padding: 0; vertical-align: stretch;">
                    <table class="doc-control-box" style="width: 100%; height: 100%; border-collapse: collapse; font-size: 7pt; background: #ffffff;">
                        <tr>
                            <td class="dcb-label" style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 6px; width: 95px; font-weight: 700; color: #000000; background: #f8fafc; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                            <td class="dcb-sep" style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 0; width: 10px; text-align: center; font-weight: bold; background: #f8fafc; font-size: 6.8pt;">:</td>
                            <td class="dcb-val" style="border-bottom: 1px solid #000000; padding: 3px 6px; color: #000000; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td class="dcb-label" style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 6px; font-weight: 700; color: #000000; background: #f8fafc; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                            <td class="dcb-sep" style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 0; text-align: center; font-weight: bold; background: #f8fafc; font-size: 6.8pt;">:</td>
                            <td class="dcb-val" style="border-bottom: 1px solid #000000; padding: 3px 6px; color: #000000; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td class="dcb-label" style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 6px; font-weight: 700; color: #000000; background: #f8fafc; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                            <td class="dcb-sep" style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 3px 0; text-align: center; font-weight: bold; background: #f8fafc; font-size: 6.8pt;">:</td>
                            <td class="dcb-val" style="border-bottom: 1px solid #000000; padding: 3px 6px; color: #000000; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td class="dcb-label" style="border-right: 1px solid #000000; padding: 3px 6px; font-weight: 700; color: #000000; background: #f8fafc; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                            <td class="dcb-sep" style="border-right: 1px solid #000000; padding: 3px 0; text-align: center; font-weight: bold; background: #f8fafc; font-size: 6.8pt;">:</td>
                            <td class="dcb-val" style="padding: 3px 6px; color: #000000; font-size: 6.8pt; white-space: nowrap;">&nbsp;</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="doc-header-banner">
            <div class="doc-main-title">BUKTI HASIL PRODUKSI</div>
            <div class="doc-sub-code">No. Produksi: {{ $produksi->produksi_no }}</div>
        </div>

        {{-- INFORMASI DOKUMEN PARAMETER (RINGKAS, TEPAT GUNA, TANPA DUPLIKASI) --}}
        <table class="meta-table">
            <tr>
                <td class="meta-label">Tanggal Produksi</td>
                <td class="meta-val">
                    <strong>{{ \Carbon\Carbon::parse($produksi->produksi_tgl)->format('d/m/Y') }}</strong>
                    @if(!empty($produksi->shift_cd))
                        <span style="font-size: 7.5pt; color: #475569;">&bull; Shift {{ $produksi->shift_cd }}</span>
                    @endif
                </td>
                <td class="meta-label">Lini Produksi</td>
                <td class="meta-val">
                    <strong>{{ $produksi->lini_produksi ?: '-' }}</strong>
                </td>
            </tr>
            <tr>
                <td class="meta-label">Lokasi &amp; Gudang Simpan</td>
                <td class="meta-val">
                    <strong>{{ $isBmbDoc ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry' }}</strong>
                    &bull; {{ $produksi->gudang?->gudang_nm ?? 'Gudang Utama Pabrik' }}
                </td>
                <td class="meta-label">Estimasi Exp</td>
                <td class="meta-val">
                    <strong>{{ $expDate }}</strong>
                </td>
            </tr>
            <tr>
                <td class="meta-label">No. Batch</td>
                <td class="meta-val">
                    <strong style="font-family: monospace;">{{ in_array($produksi->batch_wip_no, ['BELUM TERBIT', 'PENDING']) ? ($isIfm ? 'Buffer Stock IFM' : 'BELUM TERBIT') : ($produksi->batch_wip_no ?: '-') }}</strong>
                </td>
                <td class="meta-label">{{ $isIfm && (int)$produksi->qty_karton > 0 ? 'Kemasan Karton Box' : 'Bentuk Kemasan' }}</td>
                <td class="meta-val">
                    @if ($isIfm && (int)$produksi->qty_karton > 0 && $produksi->no_karton_awal && $produksi->no_karton_akhir)
                        <span style="font-family: monospace;">No. {{ str_pad($produksi->no_karton_awal, 4, '0', STR_PAD_LEFT) }} s/d {{ str_pad($produksi->no_karton_akhir, 4, '0', STR_PAD_LEFT) }}</span>
                        <strong>({{ $produksi->qty_karton }} Box)</strong>
                    @else
                        WIP Curah (Timbangan Fisik)
                    @endif
                </td>
            </tr>
            <tr>
                <td class="meta-label">Bahan Baku Singkong</td>
                <td class="meta-val">
                    <strong>{{ number_format($produksi->singkong_qty, 0, ',', '.') }} kg</strong>
                    @if($isCampur)
                        <span style="font-size: 7.5pt; color: #475569;">(Campur &bull; Setara Kulit: {{ number_format($kltQty, 0, ',', '.') }} kg &bull; Setara Kupas: {{ number_format($kltQty > 0 ? ($kltQty * 0.711) : $kpsQty, 0, ',', '.') }} kg)</span>
                    @elseif($isKupas)
                        <span style="font-size: 7.5pt; color: #475569;">(Kupas &bull; Setara Kulit: {{ number_format($produksi->kulitan_qty ?: ($produksi->singkong_qty / 0.711), 0, ',', '.') }} kg)</span>
                    @else
                        <span style="font-size: 7.5pt; color: #475569;">(Singkong Kulit)</span>
                    @endif
                </td>
                <td class="meta-label">{{ $isCampur ? 'Rendemen Setara Kulit' : ($isKupas ? 'Rendemen Kupas' : 'Rendemen Kulit') }}</td>
                <td class="meta-val">
                    @if($isCampur)
                        <strong>{{ number_format($rKulit, 2, ',', '.') }}%</strong>
                        <span style="font-size: 7.5pt; color: #475569;">(Setara Kupas: {{ number_format($rKupas, 2, ',', '.') }}%)</span>
                    @elseif($isKupas)
                        <strong>{{ number_format($rKupas, 2, ',', '.') }}%</strong>
                        <span style="font-size: 7.5pt; color: #475569;">(Setara Kulit: {{ number_format($rKulit, 2, ',', '.') }}%)</span>
                    @else
                        <strong>{{ number_format($rKulit, 2, ',', '.') }}%</strong>
                    @endif
                </td>
            </tr>
            @if(!empty($produksi->catatan))
            <tr>
                <td class="meta-label">Catatan Operasional</td>
                <td class="meta-val" colspan="3">{{ $produksi->catatan }}</td>
            </tr>
            @endif
        </table>

        {{-- TABEL RINCIAN HASIL BARANG JADI (STANDAR DATA-TABLE ERP) --}}
        @php
            $sortedOutputs = $produksi->outputs ? $produksi->outputs->sortBy(function($out) {
                $bNm = strtoupper($out->barang?->barang_nm ?? '');
                $bCd = strtoupper($out->barang?->barang_cd ?? '');
                $kat = strtoupper($out->kategori_output ?? '');
                
                $isLengket = str_contains($bNm, 'LENGKET') || str_contains($bCd, 'LGT') || str_contains($kat, 'LGT') || str_contains($kat, 'LENGKET');
                $isBerko = !$isLengket && (str_contains($bNm, 'BERKO') || str_contains($bCd, 'BRK') || str_contains($kat, 'BERKO') || str_contains($kat, 'BRK') || str_contains($kat, 'KW2'));
                $isAfval = str_contains($bNm, 'AFVAL') || str_contains($bNm, 'REMAHAN') || str_contains($kat, 'AFVAL') || str_contains($bCd, 'AFV') || str_contains($kat, 'RMH');
                $isUtama = !$isLengket && !$isBerko && !$isAfval;

                $tier = 1;
                if ($isBerko) $tier = 2;
                elseif ($isLengket) $tier = 3;
                elseif ($isAfval) $tier = 4;

                return sprintf('%d_%010.2f', $tier, 1000000 - (float)$out->qty_kg);
            })->values() : collect();
        @endphp
        <style>
            @media print {
                .print-data-table-tight { width: 100% !important; table-layout: fixed !important; }
                .print-data-table-tight th { padding: 5px 3px !important; font-size: 6.7pt !important; white-space: nowrap !important; letter-spacing: 0 !important; }
                .print-data-table-tight td { padding: 4px 4px !important; font-size: 7.4pt !important; word-wrap: break-word; }
            }
        </style>
        <table class="data-table print-data-table-tight" style="width: 100%; table-layout: fixed;">
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">No</th>
                    <th style="width: 8.5%;">Kode</th>
                    <th style="width: 22.5%;">Nama Barang WIP / Olahan</th>
                    <th style="width: 8.5%;">Kategori</th>
                    <th style="width: 10.5%; text-align: center;">Batch</th>
                    <th style="width: 8%; text-align: right;">Qty</th>
                    <th style="width: 11%; text-align: right;">Berat (Kg)</th>
                    <th style="width: 11.5%; text-align: right;">Terima Gdg</th>
                    <th style="width: 9%; text-align: right;">Selisih</th>
                    <th style="width: 6.5%; text-align: center;">Porsi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sortedOutputs as $idx => $out)
                    @php
                        $totalWip = (float) $produksi->total_wip_qty > 0 ? (float) $produksi->total_wip_qty : 1;
                        $rawPersen = ((float)$out->qty_kg / $totalWip) * 100;
                        $porsiPersenTampil = $rawPersen > 0 && $rawPersen < 0.05 
                            ? number_format($rawPersen, 2, ',', '.') 
                            : number_format($rawPersen, 1, ',', '.');
                        $satuanTampil = $out->satuan_cd ?: ($out->barang?->satuan?->satuan_nm ?? 'KG');
                        $isSatuanKarton = in_array(strtoupper($satuanTampil), ['BOX', 'KARTON', 'CTN', 'DOS', 'DUS', 'BALL', 'BAL']);
                        $qtyKemasanNum = (float) $out->qty_hasil;
                        $qtyKemasanTampil = $isSatuanKarton || fmod($qtyKemasanNum, 1) === 0.0 
                            ? number_format($qtyKemasanNum, 0, ',', '.') 
                            : number_format($qtyKemasanNum, 2, ',', '.');
                        $pVStatus = $out->verif_status ?? 'VERIFIED';
                        $pQtySetor = $out->qty_hasil > 0 ? (float) $out->qty_hasil : (float) $out->qty_kg;
                        $pQtyTerima = $out->qty_terima_gudang !== null ? (float) $out->qty_terima_gudang : $pQtySetor;
                        $pSelisih = (float) ($out->selisih_qty ?? 0);
                    @endphp
                    <tr>
                        <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                        <td style="font-family: monospace; font-weight: bold; color: #0f172a;">{{ $out->barang?->barang_cd ?? '-' }}</td>
                        <td>
                            <strong>{{ $out->barang?->barang_nm ?? '-' }}</strong>
                            @if(!empty($out->verif_catatan))
                                <div style="font-size: 7.5pt; color: #475569; margin-top: 2px;">Catatan: {{ $out->verif_catatan }}</div>
                            @endif
                        </td>
                        <td style="color: #475569;">
                            {{ $out->kategori_output ?: 'Produk Utama' }}
                            @php $outGradeUp = strtoupper((string) ($out->grade_cd ?? '')); @endphp
                            @if($outGradeUp === 'KW2')
                                <span style="display: inline-block; margin-left: 4px; padding: 1px 5px; background: #fef3c7; color: #92400e; border: 1px solid #fde68a; border-radius: 4px; font-size: 6.8pt; font-weight: 700;">KW 2</span>
                            @elseif($outGradeUp === 'HOLD')
                                <span style="display: inline-block; margin-left: 4px; padding: 1px 5px; background: #fffbeb; color: #b45309; border: 1px solid #fcd34d; border-radius: 4px; font-size: 6.8pt; font-weight: 700;">HOLD</span>
                            @elseif($outGradeUp === 'AFKIR')
                                <span style="display: inline-block; margin-left: 4px; padding: 1px 5px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 4px; font-size: 6.8pt; font-weight: 700;">AFKIR</span>
                            @endif
                        </td>
                        <td style="font-family: monospace; text-align: center;">
                            @if(in_array($out->batch_no, ['BELUM TERBIT', 'PENDING']))
                                <span style="display: inline-block; padding: 0.1rem 0.35rem; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; border-radius: 3px; font-size: 7pt; font-weight: 700;">BELUM TERBIT</span>
                            @else
                                {{ $out->batch_no ?: '-' }}
                            @endif
                        </td>
                        <td style="text-align: right;">
                            @if((float) $out->qty_hasil > 0)
                                {{ $qtyKemasanTampil }} {{ $satuanTampil }}
                            @else
                                -
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: bold;">{{ number_format($out->qty_kg, 2, ',', '.') }} kg</td>
                        <td style="text-align: right; font-weight: bold;">
                            @if($pVStatus === 'VERIFIED')
                                {{ number_format($pQtyTerima, 2, ',', '.') }} {{ strtoupper($satuanTampil) === 'KG' ? 'kg' : $satuanTampil }}
                            @else
                                -
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: bold;">
                            @if($pVStatus === 'VERIFIED')
                                @if(abs($pSelisih) > 0.0001)
                                    <span style="color: {{ $pSelisih < 0 ? '#dc2626' : '#0284c7' }};">{{ $pSelisih > 0 ? '+' : '' }}{{ number_format($pSelisih, 2, ',', '.') }}</span>
                                @else
                                    0,00
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td style="text-align: center;">{{ $porsiPersenTampil }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 10px; color: #94a3b8;">
                            Belum ada rincian output timbangan tersimpan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @php
                $pVerifiedOnly = $sortedOutputs->where('verif_status', 'VERIFIED');
                $pHasVerified = $pVerifiedOnly->isNotEmpty();
                $pTotalTerima = $pVerifiedOnly->sum(fn($o) => $o->qty_terima_gudang !== null ? (float) $o->qty_terima_gudang : ($o->qty_hasil > 0 ? (float) $o->qty_hasil : (float) $o->qty_kg));
                $pTotalSelisih = (float) $pVerifiedOnly->sum(fn($o) => (float) ($o->selisih_qty ?? 0));
                $pVerifierLabel = $pVerifiedOnly->pluck('verif_by')->filter()->unique()->implode(', ');
            @endphp
            <tfoot>
                <tr>
                    <td colspan="6" style="text-align: right; font-weight: bold;">TOTAL HASIL PRODUKSI (WIP):</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($produksi->total_wip_qty, 2, ',', '.') }} kg</td>
                    <td style="text-align: right; font-weight: bold;">{{ $pHasVerified ? number_format($pTotalTerima, 2, ',', '.') . ' kg' : '-' }}</td>
                    <td style="text-align: right; font-weight: bold;">
                        @if($pHasVerified)
                            {{ abs($pTotalSelisih) > 0.0001 ? (($pTotalSelisih > 0 ? '+' : '') . number_format($pTotalSelisih, 2, ',', '.')) : '0,00' }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="text-align: center; font-weight: bold;">100.0%</td>
                </tr>
            </tfoot>
        </table>

        {{-- KOLOM TANDA TANGAN (PETUGAS GUDANG & KEPALA PRODUKSI) --}}
        <table class="ttd-table" style="width: 100%; margin-top: 25px; margin-bottom: 25px; border-collapse: collapse; page-break-inside: avoid;">
            <tr>
                <td style="width: 35%; text-align: center; vertical-align: top; padding: 0; border: none;">
                    <div class="ttd-box" style="border: 1px dashed #94a3b8; border-radius: 6px; padding: 8px 12px; background: #ffffff;">
                        <div class="ttd-role">Diterima &amp; Diverifikasi oleh:</div>
                        <div class="ttd-name-title" style="font-size: 9pt; font-weight: bold; color: #0f172a; margin-top: 2px;">Petugas Gudang</div>
                        <div class="ttd-space" style="height: 50px;"></div>
                        <div class="ttd-line" style="border-bottom: 1px solid #475569; width: 85%; margin: 0 auto;"></div>
                        <div class="ttd-date" style="font-size: 7.5pt; color: #334155; margin-top: 4px;">
                            {{ $pVerifierLabel ?: '( ..................................................... )' }}
                        </div>
                    </div>
                </td>
                <td style="width: 30%; border: none;"></td>
                <td style="width: 35%; text-align: center; vertical-align: top; padding: 0; border: none;">
                    <div class="ttd-box" style="border: 1px dashed #94a3b8; border-radius: 6px; padding: 8px 12px; background: #ffffff;">
                        <div class="ttd-role">Mengetahui &amp; Menyetujui:</div>
                        <div class="ttd-name-title" style="font-size: 9pt; font-weight: bold; color: #0f172a; margin-top: 2px;">Kepala Produksi</div>
                        <div class="ttd-space" style="height: 50px;"></div>
                        <div class="ttd-line" style="border-bottom: 1px solid #475569; width: 85%; margin: 0 auto;"></div>
                        <div class="ttd-date" style="font-size: 7.5pt; color: #64748b; margin-top: 4px;">( ..................................................... )</div>
                    </div>
                </td>
            </tr>
        </table>

        {{-- FOOTER INFO STANDAR --}}
        <div class="footer-note">
            <span>Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} WIB | Oleh: {{ Auth::user()->name ?? 'Operator' }}</span>
            <span>Dokumen Resmi PT Mirasa Food Industry - Bukti Hasil Produksi</span>
        </div>
    </div>

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- BAGIAN TAMPILAN WEB DASHBOARD INTERAKTIF (NO-PRINT)               --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="no-print">

        @php
            $isFromRekap = request()->query('from') === 'rekap';
            $rekapBackUrl = $isFromRekap
                ? route('produksi.rekap', [
                    'tahun'  => request()->query('tahun', \Carbon\Carbon::parse($produksi->produksi_tgl)->year),
                    'bulan'  => request()->query('bulan', \Carbon\Carbon::parse($produksi->produksi_tgl)->month),
                    'pabrik' => request()->query('pabrik', $isBmbDoc ? 'BMB' : 'MFI'),
                ])
                : route('produksi.index');
            $pendingOutputs = $produksi->outputs ? $produksi->outputs->filter(fn($o) => in_array($o->batch_no, ['BELUM TERBIT', 'PENDING'])) : collect();
            $hasPendingBatch = $pendingOutputs->isNotEmpty() || in_array($produksi->batch_wip_no, ['BELUM TERBIT', 'PENDING']);
            $allOutputs = $produksi->outputs ?? collect();
            $totalOutputItems = $allOutputs->count();
            $verifiedOutputItems = $allOutputs->where('verif_status', 'VERIFIED')->count();
            $unverifiedOutputItems = $totalOutputItems - $verifiedOutputItems;
        @endphp

        {{-- 1. BREADCRUMB (STANDAR HALAMAN DETAIL ERP) --}}
        <nav class="prd-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('produksi.index') }}">Produksi</a>
            <span class="prd-breadcrumb-sep">/</span>
            <a href="{{ $rekapBackUrl }}">{{ $isFromRekap ? 'Rekapitulasi HPP' : 'Hasil Barang Produksi' }}</a>
            <span class="prd-breadcrumb-sep">/</span>
            <span class="prd-breadcrumb-current">{{ $produksi->produksi_no }}</span>
        </nav>

        {{-- 2. HEADER BAR (TOMBOL KEMBALI BULAT + NOMOR DOKUMEN + PILLS + AKSI) --}}
        <div class="prd-header-bar">
            <div class="prd-header-title">
                <a href="{{ $rekapBackUrl }}"
                   class="prd-back-link"
                   aria-label="{{ $isFromRekap ? 'Kembali ke Rekapitulasi HPP' : 'Kembali ke Hasil Barang Produksi' }}"
                   title="{{ $isFromRekap ? 'Kembali ke Rekapitulasi HPP' : 'Kembali ke Hasil Barang Produksi' }}">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $produksi->produksi_no }}</h1>

                <div class="prd-header-pills">
                    @if($produksi->status_cd === 'PENDING_VERIF')
                        <span id="docStatusBadge" class="prd-pill prd-pill-amber">
                            Menunggu Gudang
                        </span>
                    @elseif($produksi->status_cd === 'PARTIAL_VERIF')
                        <span id="docStatusBadge" class="prd-pill prd-pill-sky">
                            Verifikasi Sebagian ({{ $verifiedOutputItems }}/{{ $totalOutputItems }})
                        </span>
                    @else
                        <span id="docStatusBadge" class="prd-pill prd-pill-emerald">
                            Terverifikasi
                        </span>
                    @endif

                    @if(!empty($produksi->lini_produksi))
                        <span class="prd-pill prd-pill-neutral">{{ $produksi->lini_produksi }}</span>
                    @endif
                    @if(!empty($produksi->shift_cd))
                        <span class="prd-pill prd-pill-neutral">Shift {{ $produksi->shift_cd }}</span>
                    @endif
                    <span class="prd-pill prd-pill-neutral">{{ $isBmbDoc ? 'BMB' : 'MFI' }}</span>
                </div>
            </div>

            <div class="show-actions" style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                @if(Auth::user()?->canCreateProduksi() && !$produksi->is_hpp_final)
                    <a href="{{ route('produksi.edit', $produksi->produksi_id) }}" class="prd-btn-outline">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit / Tambah Item</span>
                    </a>
                @endif
                <button type="button"
                        onclick="openPenjualanPdfModal('{{ route('produksi.show', $produksi->produksi_id) }}?preview_doc=1', 'Bukti Hasil Produksi', '{{ $produksi->produksi_no }}')"
                        class="prd-btn-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Dokumen</span>
                </button>
            </div>
        </div>

    {{-- ALERT NOTIFIKASI SUKSES / ERROR --}}
    @if(session('success'))
        <div class="no-print" style="background: #fff; border: 1px solid #e2e8f0; border-left: 4px solid #059669; border-radius: 8px; padding: 0.75rem 1.15rem; color: #0f172a; margin-bottom: 1rem; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.55rem;">
            <svg width="17" height="17" fill="none" stroke="#059669" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="no-print" style="background: #fff; border: 1px solid #e2e8f0; border-left: 4px solid #dc2626; border-radius: 8px; padding: 0.75rem 1.15rem; color: #991b1b; margin-bottom: 1rem; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.55rem;">
            <svg width="17" height="17" fill="none" stroke="#dc2626" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- ALERT AJAX IN-PAGE --}}
    <div id="ajaxVerifAlert" class="no-print" style="display: none; background: #fff; border: 1px solid #e2e8f0; border-left: 4px solid #059669; border-radius: 8px; padding: 0.75rem 1.15rem; color: #0f172a; margin-bottom: 1rem; font-size: 0.85rem; font-weight: 600; align-items: center; gap: 0.55rem;">
        <svg width="17" height="17" fill="none" stroke="#059669" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span id="ajaxVerifAlertText"></span>
    </div>

    {{-- STATUS VERIFIKASI GUDANG / BUFFER STOCK (TUNGGAL, TIDAK BERTUMPUK) --}}
    @if($totalOutputItems > 0 && ($unverifiedOutputItems > 0 || $produksi->status_cd !== 'POSTED'))
        @php $isPartial = $produksi->status_cd === 'PARTIAL_VERIF'; @endphp
        <div id="verifStatusBanner" class="no-print" style="background: {{ $isPartial ? '#eff6ff' : '#fffbeb' }}; border: 1px solid {{ $isPartial ? '#bfdbfe' : '#fde68a' }}; border-left: 4px solid {{ $isPartial ? '#1d4ed8' : '#b45309' }}; border-radius: 8px; padding: 0.75rem 1.15rem; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.84rem; color: {{ $isPartial ? '#1e3a8a' : '#78350f' }}; line-height: 1.4;">
                <svg width="18" height="18" fill="none" stroke="{{ $isPartial ? '#1d4ed8' : '#b45309' }}" viewBox="0 0 24 24" style="flex-shrink: 0;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div id="verifStatusBannerText">
                    <strong>{{ $isPartial ? 'Verifikasi Gudang Sebagian' : 'Menunggu Verifikasi Gudang' }}</strong>
                    <span>({{ $verifiedOutputItems }}/{{ $totalOutputItems }} item masuk stok)</span>
                    <span style="margin: 0 0.35rem; opacity: 0.45;">&bull;</span>
                    <span>Saldo stok WIP &amp; nomor batch otomatis terbit setelah item diverifikasi.</span>
                </div>
            </div>
            @if(Auth::user()?->canVerifyProduksi() && $unverifiedOutputItems > 0)
                <a href="#rincian-wip-output" style="font-size: 0.78rem; font-weight: 700; color: {{ $isPartial ? '#1e40af' : '#92400e' }}; background: #fff; border: 1px solid {{ $isPartial ? '#93c5fd' : '#f59e0b' }}; padding: 0.32rem 0.75rem; border-radius: 6px; text-decoration: none; white-space: nowrap;">
                    Ke Tabel Verifikasi &darr;
                </a>
            @endif
        </div>
    @elseif($hasPendingBatch)
        <div class="no-print" style="background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #b45309; border-radius: 8px; padding: 0.75rem 1.15rem; color: #78350f; margin-bottom: 1.25rem; font-size: 0.84rem; display: flex; align-items: center; gap: 0.6rem;">
            <svg width="18" height="18" fill="none" stroke="#b45309" viewBox="0 0 24 24" style="flex-shrink: 0;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div><strong>Buffer Stock:</strong> Varian <strong>{{ $pendingOutputs->pluck('barang.barang_nm')->filter()->implode(', ') ?: 'Output Produksi' }}</strong> belum memiliki nomor batch.</div>
        </div>
    @endif

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- BARIS 1: 4 KARTU METRIK OPERASIONAL FISIK (EXECUTIVE STAT GRID)    --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="executive-stat-grid no-print">
        {{-- METRIK 1: INPUT SINGKONG MENTAH --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Input Singkong Masuk</span>
                    <div class="executive-stat-value">
                        {{ number_format($produksi->singkong_qty, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext" style="display: block; line-height: 1.45;">
                @if($isKupas)
                    Singkong Kupas &bull; Setara Kulitan: <strong style="color: #0f172a; white-space: nowrap;">{{ number_format($produksi->kulitan_qty ?: ($produksi->singkong_qty / 0.711), 0, ',', '.') }} kg</strong> <span style="white-space: nowrap;">(÷ 71,1%)</span>
                @else
                    Bahan Baku Singkong Kulit
                @endif
            </div>
        </div>

        {{-- METRIK 2: TOTAL OUTPUT WIP JADI --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Total Output Barang Jadi (WIP)</span>
                    <div class="executive-stat-value">
                        {{ number_format($produksi->total_wip_qty, 2, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if ($produksi->total_berko_qty > 0)
                    Termasuk Berko: <strong style="color: #0f172a;">{{ number_format($produksi->total_berko_qty, 1, ',', '.') }} kg</strong> ({{ number_format($produksi->berko_persen, 1) }}%)
                @elseif ($produksi->qty_karton)
                    {{ number_format($produksi->qty_karton, 0, ',', '.') }} Karton / Box Jadi Tersimpan
                @else
                    Hasil penimbangan fisik tersimpan
                @endif
            </div>
        </div>

        {{-- METRIK 3: RENDEMEN PENGGORENGAN (SESUAI JENIS BAHAN MASUK) --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        {{ $isCampur ? 'Rendemen Setara Kulit (Campur)' : ($isKupas ? 'Rendemen Singkong Kupas' : 'Rendemen Singkong Kulit') }}
                    </span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        {{ number_format($activeRendemen, 2, ',', '.') }}%
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    @if($activeRendemenLolos)
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @elseif($activeRendemenWarning)
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    @else
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/></svg>
                    @endif
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if($isCampur)
                    <span>Target Kulit: &ge;33% &bull; Setara Kupas: <strong>{{ number_format($rKupas, 2, ',', '.') }}%</strong> (Std: 44–45%)</span>
                @elseif($isKupas)
                    <span>Target: 44–45% &bull; Setara Rendemen Kulit: <strong>{{ number_format($rKulit, 2, ',', '.') }}%</strong> (Std: &ge;33%)</span>
                @else
                    <span>Target Standar: <strong>&ge; 33%</strong></span>
                @endif
            </div>
        </div>

        {{-- METRIK 4: TOTAL BERKO --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">Total Berko</span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        {{ number_format($totalBerko, 2, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if($produksi->berko_persen > 0)
                    Porsi: {{ number_format($produksi->berko_persen, 1, ',', '.') }}% dari output
                @else
                    Remah &amp; sortiran sampingan
                @endif
                @if($lengketQty > 0)
                    &bull; Lengket: {{ number_format($lengketQty, 2, ',', '.') }} kg
                @endif
            </div>
        </div>
    </div>

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- BARIS 2: 2 PANEL SEJAJAR (PARAMETER OPERASIONAL & BATCH GUDANG)    --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="meta-cards-grid-2 no-print">

        {{-- PANEL 1: PARAMETER OPERASIONAL & SHIFT --}}
        <div class="card-enterprise" style="margin-bottom: 0;">
            <div class="card-enterprise-header">
                <div class="card-enterprise-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Parameter Operasional Pabrik</span>
                </div>
                @if ($produksi->shift_cd)
                    <span class="badge-shift-pill" style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;">
                        Shift {{ $produksi->shift_cd }}
                    </span>
                @endif
            </div>
            <div style="padding: 1rem 1.25rem;">
                <table class="spec-table">
                    <tr>
                        <td class="label-col">Tanggal Produksi</td>
                        <td class="value-col">{{ Carbon\Carbon::parse($produksi->produksi_tgl)->locale('id')->isoFormat('dddd, D MMMM Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Lokasi Produksi</td>
                        <td class="value-col">
                            <span style="display: inline-flex; align-items: center; gap: 0.35rem; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 0.2rem 0.6rem; border-radius: 4px; font-weight: 700; font-size: 0.775rem;">
                                <span>{{ $isBmbDoc ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry' }}</span>
                            </span>
                            @if(!empty($produksi->bf_aktif_count))
                                <span style="font-size: 0.775rem; color: #64748b; margin-left: 0.4rem; font-weight: 600;">
                                    ({{ $produksi->bf_aktif_count }} BF Aktif)
                                </span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Lini Produksi Pabrik</td>
                        <td class="value-col">{{ $produksi->lini_produksi }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Varietas Singkong (RM)</td>
                        <td class="value-col" style="color: #0f172a; font-weight: 600;">
                            {{ !empty($produksi->varietas_singkong) ? $produksi->varietas_singkong : 'Standar Pabrik (STP / MGU)' }}
                        </td>
                    </tr>
                    @php
                        $singkongDetails = ($produksi->pemakaianBahan && $produksi->pemakaianBahan->details) ? $produksi->pemakaianBahan->details->filter(function($d) {
                            $nm = strtoupper($d->barang?->barang_nm ?? '');
                            $cd = strtoupper($d->barang?->barang_cd ?? '');
                            return str_contains($nm, 'SINGKONG') || str_contains($cd, 'SK00') || str_contains($cd, 'BB-SK');
                        }) : collect([]);

                        $gradeGroups = [];
                        foreach ($singkongDetails as $sk) {
                            $gRaw = trim((string) ($sk->grade_cd ?: ($sk->barang?->grade_cd ?: 'A')));
                            $gName = strtoupper($gRaw);
                            if (!str_starts_with($gName, 'GRADE')) {
                                $gName = 'Grade ' . $gName;
                            }
                            $qtyVal = (float) ($sk->qty_keluar ?: ($sk->qty_satuan ?? 0));
                            $gradeGroups[$gName] = ($gradeGroups[$gName] ?? 0) + $qtyVal;
                        }
                        $isCampuran = count($gradeGroups) > 1;
                    @endphp
                    <tr>
                        <td class="label-col">Input Singkong Masuk</td>
                        <td class="value-col">
                            <span style="font-weight: 700;">{{ number_format($produksi->singkong_qty, 0, ',', '.') }} kg</span>
                            @if($produksi->singkong_tipe === 'KUPAS' || (float)$produksi->kupasan_qty > 0)
                                <span style="font-size: 0.75rem; font-weight: 600; color: #475569; margin-left: 0.35rem;">
                                    (Singkong Kupas &rarr; Setara Kulitan: {{ number_format($produksi->kulitan_qty ?: ($produksi->singkong_qty / 0.711), 0, ',', '.') }} kg / faktor 71,1%)
                                </span>
                            @else
                                <span style="font-size: 0.75rem; font-weight: 600; color: #64748b; margin-left: 0.35rem;">
                                    (Singkong Kulit)
                                </span>
                            @endif
                        </td>
                    </tr>
                    @if($produksi->pemakaianBahan)
                    <tr>
                        <td class="label-col">Dokumen Bahan Baku (BPPB)</td>
                        <td class="value-col">
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                <a href="{{ route('gudang.pemakaian.show', $produksi->pakai_id) }}" style="color: #0284c7; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Lihat Dokumen Pengeluaran Gudang (BPPB)">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    <span>{{ $produksi->pemakaianBahan->pakai_no }}</span>
                                </a>
                                @if($produksi->pemakaianBahan->tujuan_pemakaian)
                                    <span style="font-size: 0.75rem; color: #64748b;">({{ $produksi->pemakaianBahan->tujuan_pemakaian }})</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endif
                    @if($totalBerko > 0 || $lengketQty > 0)
                    <tr>
                        <td class="label-col">Hasil Berko</td>
                        <td class="value-col">
                            <span style="font-weight: 700; color: #0f172a;">{{ number_format($totalBerko, 2, ',', '.') }} kg</span>
                            @if($produksi->berko_persen > 0)
                                <span style="font-size: 0.75rem; color: #64748b; margin-left: 0.25rem;">({{ number_format($produksi->berko_persen, 1, ',', '.') }}%)</span>
                            @endif
                            @if($lengketQty > 0)
                                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                    Lengket: {{ number_format($lengketQty, 2, ',', '.') }} kg
                                </div>
                            @endif
                        </td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>

        {{-- PANEL 2: MANAJEMEN BATCH & GUDANG SIMPAN --}}
        <div class="card-enterprise" style="margin-bottom: 0;">
            <div class="card-enterprise-header">
                <div class="card-enterprise-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Identitas Batch &amp; Gudang Simpan</span>
                </div>
                <span id="docBatchPill" class="badge-batch-pill" style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;">
                    {{ $produksi->batch_wip_no ?: $produksi->produksi_no }}
                </span>
            </div>
            <div style="padding: 1rem 1.25rem;">
                <table class="spec-table">
                    <tr>
                        <td class="label-col">No. Batch Persediaan</td>
                        <td id="docBatchNo" class="value-col" style="font-family: monospace; font-weight: 700;">
                            @if(in_array($produksi->batch_wip_no, ['BELUM TERBIT', 'PENDING']))
                                <span style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 0.2rem 0.55rem; border-radius: 4px; font-size: 0.825rem; font-weight: 700;">
                                    BELUM TERBIT {{ $isIfm ? '(Buffer Stock IFM)' : '' }}
                                </span>
                            @else
                                <span style="color: #0f172a;">{{ $produksi->batch_wip_no ?: '-' }}</span>
                            @endif
                        </td>
                    </tr>
                    @if ($isIfm && (int)$produksi->qty_karton > 0 && $produksi->no_karton_awal && $produksi->no_karton_akhir)
                    <tr>
                        <td class="label-col">Rentang Seri Karton Box</td>
                        <td class="value-col">
                            <span style="font-family: monospace; font-weight: 700;">No. {{ str_pad($produksi->no_karton_awal, 4, '0', STR_PAD_LEFT) }} s/d {{ str_pad($produksi->no_karton_akhir, 4, '0', STR_PAD_LEFT) }} ({{ $produksi->qty_karton }} Box)</span>
                        </td>
                    </tr>
                    @else
                    <tr>
                        <td class="label-col">Bentuk Kemasan</td>
                        <td class="value-col">
                            <span style="color: #475569; font-weight: 600;">WIP Curah (Timbangan Fisik / KG)</span>
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td class="label-col">Estimasi Exp Date</td>
                        <td class="value-col" style="color: #0f172a; font-weight: 700;">
                            {{ $expDate }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Gudang Penyimpanan</td>
                        <td class="value-col">{{ $produksi->gudang?->gudang_nm ?? 'Gudang Utama Pabrik' }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Alur Pengeluaran Stok</td>
                        <td class="value-col" style="color: #64748b; font-weight: 600;">
                            FIFO Persediaan (Gudang WIP &rarr; Kemasan)
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Operator Pencatat</td>
                        <td class="value-col" style="font-weight: 600;">{{ $creatorName }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    {{-- ═════════════════════════════════════════════════════════════════ --}}
    {{-- BARIS 3: RINCIAN HASIL TIMBANGAN BARANG JADI (WIP OUTPUT) FISIK   --}}
    {{-- ═════════════════════════════════════════════════════════════════ --}}
    <div class="print-only print-section-title" style="margin-top: 10px;">III. RINCIAN HASIL TIMBANGAN BARANG JADI (WIP OUTPUT)</div>
    <div id="rincian-wip-output" class="card-enterprise print-card-flush" style="margin-top: 1.5rem;">
        <div class="card-enterprise-header no-print" style="padding: 0.85rem 1.25rem;">
            <div class="card-enterprise-title">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                <span>Rincian Hasil Timbangan Barang Jadi (WIP Output)</span>
                <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 0.75rem; font-weight: 700; border: 1px solid #cbd5e1; padding: 0.15rem 0.5rem; border-radius: 4px; margin-left: 0.5rem;">
                    {{ $produksi->outputs->count() }} Varian Output
                </span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <span style="font-size: 0.825rem; font-weight: 700; color: #0f172a; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.25rem 0.65rem; border-radius: 6px;">
                    Total Berat: {{ number_format($produksi->total_wip_qty, 2, ',', '.') }} kg
                </span>
                @if(Auth::user()?->canVerifyProduksi() && $unverifiedOutputItems > 0)
                    <span id="btnVerifSemuaWrap">
                        <button type="button" onclick="openModalVerifSemuaWip()" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-size: 0.8rem; font-weight: 700; padding: 0.35rem 0.85rem;">
                            ✓ Verifikasi Semua Item (<span id="btnVerifSemuaCount">{{ $unverifiedOutputItems }}</span>)
                        </button>
                    </span>
                @endif
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="table-enterprise print-table-compact">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center; white-space: nowrap;">No</th>
                        <th style="width: 135px; white-space: nowrap;">Kategori Output</th>
                        <th style="white-space: nowrap;">Kode &amp; Nama Barang WIP / Olahan</th>
                        <th style="width: 85px; text-align: center; white-space: nowrap;">Grade</th>
                        <th style="min-width: 170px; text-align: center; white-space: nowrap;">Batch Varian</th>
                        <th style="width: 115px; text-align: right; white-space: nowrap;">Qty Kemasan</th>
                        <th style="width: 135px; text-align: right; white-space: nowrap;">Berat Bersih (Kg)</th>
                        <th class="no-print" style="width: 125px; text-align: right; white-space: nowrap;">Terima Gudang</th>
                        <th class="no-print" style="width: 95px; text-align: right; white-space: nowrap;">Selisih</th>
                        <th style="width: 85px; text-align: center; white-space: nowrap;">Porsi (%)</th>
                        <th class="no-print" style="width: 155px; text-align: center; white-space: nowrap;">Verifikasi Gudang</th>
                    </tr>
                </thead>
                <tbody id="wipOutputTbody">
                    @php
                        $sortedOutputs = $produksi->outputs ? $produksi->outputs->sortBy(function($out) {
                            $bNm = strtoupper($out->barang?->barang_nm ?? '');
                            $bCd = strtoupper($out->barang?->barang_cd ?? '');
                            $kat = strtoupper($out->kategori_output ?? '');
                            
                            $isLengket = str_contains($bNm, 'LENGKET') || str_contains($bCd, 'LGT') || str_contains($kat, 'LGT') || str_contains($kat, 'LENGKET');
                            $isBerko = !$isLengket && (str_contains($bNm, 'BERKO') || str_contains($bCd, 'BRK') || str_contains($kat, 'BERKO') || str_contains($kat, 'BRK') || str_contains($kat, 'KW2'));
                            $isAfval = str_contains($bNm, 'AFVAL') || str_contains($bNm, 'REMAHAN') || str_contains($kat, 'AFVAL') || str_contains($bCd, 'AFV') || str_contains($kat, 'RMH');
                            $isUtama = !$isLengket && !$isBerko && !$isAfval;

                            $tier = 1;
                            if ($isBerko) $tier = 2;
                            elseif ($isLengket) $tier = 3;
                            elseif ($isAfval) $tier = 4;

                            return sprintf('%d_%010.2f', $tier, 1000000 - (float)$out->qty_kg);
                        })->values() : collect();
                    @endphp
                    @forelse ($sortedOutputs as $idx => $out)
                        @php
                            $bNm = strtoupper($out->barang?->barang_nm ?? '');
                            $bCd = strtoupper($out->barang?->barang_cd ?? '');
                            $kat = strtoupper($out->kategori_output ?? '');
                            
                            $isLengket = str_contains($bNm, 'LENGKET') || str_contains($bCd, 'LGT') || str_contains($kat, 'LGT') || str_contains($kat, 'LENGKET');
                            $isBerko = !$isLengket && (str_contains($bNm, 'BERKO') || str_contains($bCd, 'BRK') || str_contains($kat, 'BERKO') || str_contains($kat, 'BRK'));
                            $isAfval = str_contains($bNm, 'AFVAL') || str_contains($bNm, 'REMAHAN') || str_contains($kat, 'AFVAL') || str_contains($bCd, 'AFV');
                            $isUtama = !$isLengket && !$isBerko && !$isAfval;

                            $totalWip = (float) $produksi->total_wip_qty > 0 ? (float) $produksi->total_wip_qty : 1;
                            $rawPersen = ((float)$out->qty_kg / $totalWip) * 100;
                            $porsiPersenTampil = $rawPersen > 0 && $rawPersen < 0.05 
                                ? number_format($rawPersen, 2, ',', '.') 
                                : number_format($rawPersen, 1, ',', '.');
                            $satuanTampil = $out->satuan_cd ?: ($out->barang?->satuan?->satuan_nm ?? 'KG');
                            $hasQtyKemasan = (float) $out->qty_hasil > 0;
                            $isSatuanKarton = in_array(strtoupper($satuanTampil), ['BOX', 'KARTON', 'CTN', 'DOS', 'DUS', 'BALL', 'BAL']);
                            $qtyKemasanNum = (float) $out->qty_hasil;
                            $qtyKemasanTampil = $isSatuanKarton || fmod($qtyKemasanNum, 1) === 0.0 
                                ? number_format($qtyKemasanNum, 0, ',', '.') 
                                : number_format($qtyKemasanNum, 2, ',', '.');
                            $vStatus = $out->verif_status ?? 'VERIFIED';
                            $qtySetorItem = $out->qty_hasil > 0 ? (float) $out->qty_hasil : (float) $out->qty_kg;
                            $qtyTerimaItem = $out->qty_terima_gudang !== null ? (float) $out->qty_terima_gudang : $qtySetorItem;
                            $selisihItem = (float) ($out->selisih_qty ?? 0);
                        @endphp
                        <tr data-output-id="{{ $out->output_id }}">
                            <td style="text-align: center; color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                            <td>
                                @if($isUtama)
                                    <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f1f5f9; color: #1e293b; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                        {{ $out->kategori_output ?: 'Produk Utama' }}
                                    </span>
                                @elseif($isBerko)
                                    <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                        KS Berko
                                    </span>
                                @elseif($isLengket)
                                    <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                        KS Lengket
                                    </span>
                                @else
                                    <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                        Remahan / BS
                                    </span>
                                @endif
                            </td>
                            <td class="cell-nama">
                                <strong style="color: #0f172a; font-family: monospace;">{{ $out->barang?->barang_cd ?? '-' }}</strong> &ndash; 
                                <span style="font-weight: 600; color: #1e293b;">{{ $out->barang?->barang_nm ?? '-' }}</span>
                                <div class="cell-catatan-inline no-print" style="margin-top: 0.3rem; font-size: 0.81rem; color: #475569; line-height: 1.45; {{ empty($out->verif_catatan) ? 'display: none;' : '' }}">
                                    @if(!empty($out->verif_catatan))
                                        <strong style="color: #334155;">Catatan Gudang:</strong> {{ $out->verif_catatan }}
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: center;">
                                @php
                                    $outGradeBadge = strtoupper(trim((string) ($out->grade_cd ?: 'RILIS')));
                                    if ($outGradeBadge === 'KW1') $outGradeBadge = 'RILIS';
                                    $outGradeCss = $outGradeBadge === 'AFKIR'
                                        ? 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;'
                                        : ($outGradeBadge === 'KW2'
                                            ? 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;'
                                            : 'background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;');
                                    $outGradeTxt = $outGradeBadge === 'KW2' ? 'KW 2' : $outGradeBadge;
                                @endphp
                                <div style="display: inline-flex; align-items: center; justify-content: center; gap: 0.3rem; white-space: nowrap;">
                                    <span style="display: inline-block; font-size: 0.7rem; padding: 0.12rem 0.48rem; border-radius: 4px; font-weight: 700; white-space: nowrap; {{ $outGradeCss }}">{{ $outGradeTxt }}</span>
                                    @if(Auth::user()?->canCreateProduksi() || Auth::user()?->canVerifyProduksi())
                                        <button type="button"
                                            onclick="openModalKoreksiGrade({{ $out->output_id }}, '{{ addslashes($out->barang?->barang_nm ?? '') }}', '{{ addslashes($out->batch_no ?: '-') }}', '{{ $outGradeBadge }}', {{ $vStatus === 'VERIFIED' ? 'true' : 'false' }}, '{{ route('produksi.koreksi-grade', ['id' => $produksi->produksi_id, 'outputId' => $out->output_id]) }}')"
                                            class="no-print"
                                            style="display: inline-flex; align-items: center; justify-content: center; padding: 0.14rem 0.28rem; background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer; flex-shrink: 0;"
                                            title="Koreksi grade output">
                                            <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                            <td class="cell-batch" style="font-family: monospace; font-weight: 600; text-align: center;">
                                @php
                                    $isKartonBox = in_array(strtoupper($satuanTampil), ['BOX', 'KARTON', 'CTN', 'DOS', 'DUS']);
                                    $isIfmOut = str_contains($bCd, 'FCC') || str_contains($bCd, 'IFM') || str_contains($bNm, 'IFM');
                                    $konvIfm = (float) ($out->barang?->konversi_qty ?? 0);
                                    $qtyTampilNum = $isKartonBox
                                        ? (float) $out->qty_hasil
                                        : (($isIfmOut && $konvIfm > 1) ? round((float) $out->qty_kg / $konvIfm) : (float) $out->qty_kg);
                                    $bentukItem = ($isKartonBox || $isIfmOut) ? 'karton' : 'curah';
                                @endphp
                                @if(in_array($out->batch_no, ['BELUM TERBIT', 'PENDING']))
                                    @if(Auth::user()?->canCreateProduksi())
                                        <button type="button" 
                                            onclick="openModalAssignBatchItem({{ $out->output_id }}, '{{ addslashes($out->barang?->barang_nm ?? '') }}', '{{ $out->barang?->barang_cd ?? '' }}', '{{ $satuanTampil }}', {{ $qtyTampilNum }}, {{ $isIfmOut ? 'true' : 'false' }}, '{{ $bentukItem }}')" 
                                            class="no-print" 
                                            style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.2rem 0.55rem; background: #fffbeb; color: #b45309; border: 1px solid #f59e0b; border-radius: 4px; font-size: 0.725rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease;"
                                            onmouseover="this.style.background='#fef3c7';"
                                            onmouseout="this.style.background='#fffbeb';"
                                            title="Klik untuk menerbitkan nomor batch">
                                            <span>BELUM TERBIT</span>
                                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        </button>
                                        <span class="print-only" style="display: none;">BELUM TERBIT</span>
                                    @else
                                        <span style="display: inline-block; padding: 0.18rem 0.5rem; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; border-radius: 4px; font-size: 0.725rem; font-weight: 700;">BELUM TERBIT</span>
                                    @endif
                                @else
                                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; white-space: nowrap;">
                                        <span style="color: #475569;">{{ $out->batch_no ?: '-' }}</span>
                                        @if(Auth::user()?->canCreateProduksi() || Auth::user()?->canVerifyProduksi())
                                            <button type="button"
                                                onclick="openModalAssignBatchItem({{ $out->output_id }}, '{{ addslashes($out->barang?->barang_nm ?? '') }}', '{{ $out->barang?->barang_cd ?? '' }}', '{{ $satuanTampil }}', {{ $qtyTampilNum }}, {{ $isIfmOut ? 'true' : 'false' }}, '{{ $bentukItem }}')"
                                                class="no-print"
                                                style="display: inline-flex; align-items: center; justify-content: center; padding: 0.14rem 0.3rem; background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer; flex-shrink: 0;"
                                                title="Edit nomor batch">
                                                <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 600; color: #334155;">
                                @if($hasQtyKemasan)
                                    {{ $qtyKemasanTampil }} {{ $satuanTampil }}
                                @else
                                    <span style="color: #94a3b8; font-size: 0.75rem;">Curah (Kg)</span>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ number_format($out->qty_kg, 2, ',', '.') }} kg
                            </td>
                            <td class="cell-terima no-print" style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                @if($vStatus === 'VERIFIED')
                                    {{ number_format($qtyTerimaItem, 2, ',', '.') }} {{ strtoupper($satuanTampil) === 'KG' ? 'kg' : $satuanTampil }}
                                @else
                                    <span style="color: #94a3b8; font-weight: 500;">-</span>
                                @endif
                            </td>
                            <td class="cell-selisih no-print" style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                @if($vStatus === 'VERIFIED')
                                    @if(abs($selisihItem) > 0.0001)
                                        <span style="color: {{ $selisihItem < 0 ? '#dc2626' : '#0284c7' }};">
                                            {{ $selisihItem > 0 ? '+' : '' }}{{ number_format($selisihItem, 2, ',', '.') }}
                                        </span>
                                    @else
                                        <span style="color: #64748b; font-weight: 600;">0,00</span>
                                    @endif
                                @else
                                    <span style="color: #94a3b8; font-weight: 500;">-</span>
                                @endif
                            </td>
                            <td style="text-align: center; font-weight: 600; color: #475569; font-variant-numeric: tabular-nums;">
                                {{ $porsiPersenTampil }}%
                            </td>
                            <td class="cell-verif no-print" style="text-align: center; vertical-align: middle;">
                                @if($vStatus === 'VERIFIED')
                                    <span style="display: inline-block; padding: 0.18rem 0.55rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 4px; font-size: 0.75rem; font-weight: 700;">
                                        ✓ Terverifikasi
                                    </span>
                                    @if($out->verif_by)
                                        <div style="font-size: 0.73rem; color: #64748b; margin-top: 0.15rem;">{{ $out->verif_by }}</div>
                                    @endif
                                @else
                                    <span style="display: inline-block; padding: 0.18rem 0.55rem; background: #fffbeb; color: #b45309; border: 1px solid #fcd34d; border-radius: 4px; font-size: 0.75rem; font-weight: 700;">
                                        Menunggu Gudang
                                    </span>
                                    @if(Auth::user()?->canVerifyProduksi())
                                        <div style="margin-top: 0.35rem;">
                                            <button type="button"
                                                onclick="openModalVerifWipItem({{ $out->output_id }}, {{ json_encode($out->barang?->barang_nm ?? '-') }}, {{ $qtySetorItem }}, '{{ $satuanTampil }}', '{{ $vStatus }}', '{{ $outGradeBadge }}')"
                                                style="padding: 0.28rem 0.65rem; font-size: 0.76rem; font-weight: 700; background: #0f172a; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                                                Verifikasi / Koreksi
                                            </button>
                                        </div>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 2rem; color: #94a3b8;">
                                Belum ada rincian output timbangan tersimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @php
                    $verifiedOnly = $allOutputs->where('verif_status', 'VERIFIED');
                    $hasAnyVerifiedRow = $verifiedOnly->isNotEmpty();
                    $totalTerimaFooter = $verifiedOnly->sum(fn($o) => $o->qty_terima_gudang !== null ? (float) $o->qty_terima_gudang : ($o->qty_hasil > 0 ? (float) $o->qty_hasil : (float) $o->qty_kg));
                    $totalSelisihFooter = (float) $verifiedOnly->sum(fn($o) => (float) ($o->selisih_qty ?? 0));
                @endphp
                <tfoot style="background: #f8fafc; font-weight: 700; border-top: 2px solid #cbd5e1;">
                    <tr>
                        <td colspan="6" style="padding: 0.75rem 1rem; text-align: right; font-size: 0.78rem; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">
                            TOTAL AKUMULASI OUTPUT:
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-size: 0.95rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            {{ number_format($sortedOutputs->sum('qty_kg') ?: $produksi->total_wip_qty, 2, ',', '.') }} kg
                        </td>
                        <td id="footTotalTerima" class="no-print" style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-size: 0.9rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            @if($hasAnyVerifiedRow)
                                {{ number_format($totalTerimaFooter, 2, ',', '.') }} kg
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td id="footTotalSelisih" class="no-print" style="padding: 0.75rem 1rem; text-align: right; font-size: 0.88rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            @if($hasAnyVerifiedRow)
                                @if(abs($totalSelisihFooter) > 0.0001)
                                    <span style="color: {{ $totalSelisihFooter < 0 ? '#dc2626' : '#0284c7' }};">
                                        {{ $totalSelisihFooter > 0 ? '+' : '' }}{{ number_format($totalSelisihFooter, 2, ',', '.') }}
                                    </span>
                                @else
                                    <span style="color: #64748b;">0,00</span>
                                @endif
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td style="padding: 0.75rem 1rem; text-align: center; color: #475569; font-size: 0.85rem; font-variant-numeric: tabular-nums;">
                            100.0%
                        </td>
                        <td class="no-print"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- RIWAYAT AUDIT KOREKSI GRADE OUTPUT WIP --}}
    @php
        $gradeLogsList = $produksi->gradeLogs ?? collect();
    @endphp
    <div class="card-enterprise no-print" style="margin-top: 1.25rem;">
        <div class="card-enterprise-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div class="card-enterprise-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Riwayat Audit Koreksi Grade</span>
                <span style="font-size: 0.72rem; font-weight: 600; color: #475569; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 0.1rem 0.45rem; border-radius: 4px; margin-left: 0.35rem;">
                    {{ $gradeLogsList->count() }} Koreksi
                </span>
            </div>
        </div>
        <div style="overflow-x: auto;">
            <table class="table-enterprise" style="width: 100%; border-collapse: collapse; font-size: 0.82rem;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                        <th style="padding: 0.65rem 0.9rem; text-align: center; width: 45px; color: #64748b; font-size: 0.7rem; text-transform: uppercase;">No</th>
                        <th style="padding: 0.65rem 0.9rem; text-align: left; width: 145px; color: #64748b; font-size: 0.7rem; text-transform: uppercase;">Waktu</th>
                        <th style="padding: 0.65rem 0.9rem; text-align: left; color: #64748b; font-size: 0.7rem; text-transform: uppercase;">Barang &amp; Batch</th>
                        <th style="padding: 0.65rem 0.9rem; text-align: center; width: 175px; color: #64748b; font-size: 0.7rem; text-transform: uppercase;">Perubahan Grade</th>
                        <th style="padding: 0.65rem 0.9rem; text-align: right; width: 145px; color: #64748b; font-size: 0.7rem; text-transform: uppercase;">Status Stok</th>
                        <th style="padding: 0.65rem 0.9rem; text-align: left; color: #64748b; font-size: 0.7rem; text-transform: uppercase;">Alasan Koreksi</th>
                        <th style="padding: 0.65rem 0.9rem; text-align: left; width: 150px; color: #64748b; font-size: 0.7rem; text-transform: uppercase;">Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $renderGradePill = function (string $g): array {
                            $u = strtoupper(trim($g));
                            if ($u === 'KW1') $u = 'RILIS';
                            $css = $u === 'AFKIR'
                                ? 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;'
                                : ($u === 'KW2'
                                    ? 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;'
                                    : 'background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;');
                            return [$u === 'KW2' ? 'KW 2' : $u, $css];
                        };
                    @endphp
                    @forelse($gradeLogsList as $gl)
                        @php
                            [$oldTxt, $oldCss] = $renderGradePill((string) $gl->grade_lama);
                            [$newTxt, $newCss] = $renderGradePill((string) $gl->grade_baru);
                        @endphp
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.65rem 0.9rem; text-align: center; color: #64748b;">{{ $loop->iteration }}</td>
                            <td style="padding: 0.65rem 0.9rem; color: #334155; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                {{ $gl->created_at ? $gl->created_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td style="padding: 0.65rem 0.9rem;">
                                <div style="font-weight: 700; color: #0f172a;">
                                    <span style="font-family: monospace;">{{ $gl->barang?->barang_cd ?? '-' }}</span> &ndash; {{ $gl->barang?->barang_nm ?? '-' }}
                                </div>
                                <div style="font-size: 0.72rem; color: #64748b; font-family: monospace; margin-top: 0.1rem;">
                                    Batch: {{ $gl->batch_no ?: '-' }}
                                </div>
                            </td>
                            <td style="padding: 0.65rem 0.9rem; text-align: center; white-space: nowrap;">
                                <span style="display: inline-block; font-size: 0.68rem; padding: 0.1rem 0.42rem; border-radius: 4px; font-weight: 700; {{ $oldCss }}">{{ $oldTxt }}</span>
                                <span style="color: #94a3b8; margin: 0 0.25rem; font-weight: 700;">&rarr;</span>
                                <span style="display: inline-block; font-size: 0.68rem; padding: 0.1rem 0.42rem; border-radius: 4px; font-weight: 700; {{ $newCss }}">{{ $newTxt }}</span>
                            </td>
                            <td style="padding: 0.65rem 0.9rem; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                @if($gl->stock_moved)
                                    <div style="font-weight: 700; color: #0f172a;">{{ number_format((float) $gl->qty_moved, 2, ',', '.') }} kg</div>
                                    <div style="font-size: 0.68rem; color: #64748b;">Stok dipindah</div>
                                @else
                                    <span style="font-size: 0.72rem; color: #64748b;">Pra-Verifikasi</span>
                                @endif
                            </td>
                            <td style="padding: 0.65rem 0.9rem; color: #334155; line-height: 1.45;">
                                {{ $gl->alasan }}
                            </td>
                            <td style="padding: 0.65rem 0.9rem; color: #475569; font-weight: 600;">
                                {{ $gl->actor_name ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding: 1.25rem 1rem; text-align: center; color: #94a3b8; font-style: italic; font-size: 0.8rem;">
                                Belum ada riwayat koreksi grade pada dokumen produksi ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- CATATAN OPERASIONAL PABRIK (JIKA ADA) --}}
    @if(!empty($produksi->catatan))
        <div class="card-enterprise" style="margin-top: 1.25rem;">
            <div class="card-enterprise-header">
                <div class="card-enterprise-title">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #64748b;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                    <span>Catatan Operasional Shift</span>
                </div>
            </div>
            <div style="padding: 0.85rem 1.25rem; font-size: 0.85rem; color: #334155; line-height: 1.6;">
                {{ $produksi->catatan }}
            </div>
        </div>
    @endif

    </div> {{-- /no-print web dashboard --}}

</div> {{-- /show-container --}}

@include('produksi.partials.modal-assign-batch')

{{-- MODAL VERIFIKASI ITEM WIP OLEH GUDANG --}}
<div id="modalVerifWipItem" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.55); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 10px; width: 100%; max-width: 440px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); overflow: hidden;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a;">Verifikasi Penerimaan Gudang</h3>
            <button type="button" onclick="closeModalVerifWipItem()" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <form id="formVerifWipItem" method="POST">
            @csrf
            <input type="hidden" name="aksi" id="verifItemAksi" value="VERIFIED">
            <div id="verifItemFormStep">
            <div style="padding: 1.15rem 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;">
                <div>
                    <div style="font-size: 0.75rem; color: #64748b;">Nama Barang / Output WIP</div>
                    <div id="verifItemNama" style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">-</div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Qty Setor Produksi</label>
                        <input type="text" id="verifItemSetor" class="form-control" readonly style="background: #f8fafc; font-weight: 700;">
                    </div>
                    <div>
                        <label for="verifItemTerima" style="display: block; font-size: 0.75rem; font-weight: 600; color: #0f172a; margin-bottom: 0.25rem;">Qty Terima Aktual Gudang</label>
                        <input type="number" step="0.01" min="0" name="qty_terima" id="verifItemTerima" class="form-control" required style="font-weight: 700;">
                    </div>
                </div>
                <div>
                    <label for="verifItemGrade" style="display: block; font-size: 0.75rem; font-weight: 600; color: #0f172a; margin-bottom: 0.25rem;">Grade Penerimaan Gudang</label>
                    <select name="grade_cd" id="verifItemGrade" class="form-control" style="font-weight: 700; font-size: 0.82rem;" onchange="onVerifItemGradeChange()">
                        <option value="RILIS">RILIS (KW 1 / Normal)</option>
                        <option value="KW2">KW 2 (Turun Mutu)</option>
                        <option value="AFKIR">AFKIR (Reject)</option>
                    </select>
                    <div id="verifItemGradeNotice" style="display: none; margin-top: 0.25rem; font-size: 0.72rem; color: #b45309; font-weight: 600;"></div>
                </div>
                <div>
                    <label for="verifItemCatatan" style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Catatan Selisih / Koreksi Grade <span id="verifItemCatatanReqLabel" style="color: #64748b;">(Opsional)</span></label>
                    <textarea name="catatan" id="verifItemCatatan" rows="2" class="form-control" placeholder="Contoh: Timbangan aktual kurang 2 kg / Grade diturunkan ke KW 2 karena..."></textarea>
                    <div id="verifItemCatatanErr" style="display: none; margin-top: 0.25rem; font-size: 0.74rem; color: #dc2626; font-weight: 600;"></div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.7rem 0.85rem; display: flex; flex-direction: column; gap: 0.6rem;">
                    <input type="hidden" name="terbitkan_batch" value="0">
                    <label style="display: flex; align-items: center; gap: 0.5rem; margin: 0; font-size: 0.82rem; font-weight: 700; color: #0f172a; cursor: pointer;">
                        <input type="checkbox" name="terbitkan_batch" id="verifItemTerbitkanBatch" value="1" checked onchange="updateVerifItemBatchHint()" style="width: 16px; height: 16px; accent-color: #0f172a; cursor: pointer;">
                        <span>Sekaligus terbitkan Nomor Batch otomatis</span>
                    </label>
                    @php
                        $verifDefaultTgl = \Carbon\Carbon::parse($produksi->produksi_tgl)->format('Y-m-d');
                        $verifDefaultExp = !empty($produksi->exp_date)
                            ? \Carbon\Carbon::parse($produksi->exp_date)->format('Y-m-d')
                            : \Carbon\Carbon::parse($produksi->produksi_tgl)->addYear()->format('Y-m-d');
                    @endphp
                    <div id="verifItemBatchFields" style="display: flex; flex-direction: column; gap: 0.55rem; padding-top: 0.35rem; border-top: 1px dashed #cbd5e1;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem;">
                            <div>
                                <label for="verifItemBatchTgl" style="display: block; font-size: 0.72rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Tanggal Rilis / Produksi</label>
                                <input type="date" name="batch_tgl" id="verifItemBatchTgl" value="{{ $verifDefaultTgl }}" onchange="onVerifBatchTglChange('Item')" class="form-control" style="font-size: 0.82rem; font-weight: 600;">
                            </div>
                            <div>
                                <label for="verifItemExpDate" style="display: block; font-size: 0.72rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Tanggal Kedaluwarsa (Exp)</label>
                                <input type="date" name="exp_date" id="verifItemExpDate" value="{{ $verifDefaultExp }}" onchange="updateVerifItemBatchHint()" class="form-control" style="font-size: 0.82rem; font-weight: 600;">
                            </div>
                        </div>
                        <div id="verifItemBatchPreviewBox" style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; padding: 0.5rem 0.7rem; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; color: #047857; text-transform: uppercase;">Hasil Kode Batch Resmi:</div>
                                <div id="verifItemBatchCodeText" style="font-family: monospace; font-size: 0.95rem; font-weight: 800; color: #065f46;">{{ \Carbon\Carbon::parse($produksi->produksi_tgl)->format('d m Y') }}</div>
                            </div>
                            <span style="font-size: 0.68rem; font-weight: 600; color: #047857; background: #ffffff; border: 1px solid #a7f3d0; padding: 0.15rem 0.45rem; border-radius: 4px;">Format Tanggal PT Mirasa</span>
                        </div>
                    </div>
                    <div id="verifItemBatchDisabledHint" style="display: none; font-size: 0.74rem; color: #64748b; padding-left: 1.5rem;">
                        Status batch dibiarkan <strong>BELUM TERBIT</strong> (dapat diterbitkan menyusul).
                    </div>
                </div>
            </div>
            <div style="padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" onclick="closeModalVerifWipItem()" class="btn btn-secondary" style="font-size: 0.8rem;">Batal</button>
                <button type="submit" onclick="document.getElementById('verifItemAksi').value='VERIFIED';" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-size: 0.8rem; font-weight: 700;">
                    ✓ Terima ke Stok
                </button>
            </div>
            </div>
            <div id="verifItemConfirmStep" style="display: none;">
                <div style="padding: 1.15rem 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;">
                    <p style="margin: 0; font-size: 0.84rem; color: #334155; line-height: 1.45;">
                        Apakah Anda yakin data berikut telah sesuai untuk diverifikasi masuk ke stok gudang?
                    </p>
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.82rem; border: 1px solid #e2e8f0;">
                        <tbody>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 0.55rem 0.75rem; color: #64748b; background: #f8fafc; width: 42%;">Barang WIP</td>
                                <td id="confirmVerifNama" style="padding: 0.55rem 0.75rem; color: #0f172a; font-weight: 700;">-</td>
                            </tr>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 0.55rem 0.75rem; color: #64748b; background: #f8fafc;">Qty Terima Aktual</td>
                                <td id="confirmVerifQty" style="padding: 0.55rem 0.75rem; color: #0f172a; font-weight: 700; font-variant-numeric: tabular-nums;">-</td>
                            </tr>
                            <tr id="confirmVerifSelisihRow" style="display: none; border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 0.55rem 0.75rem; color: #64748b; background: #f8fafc;">Selisih Timbangan</td>
                                <td id="confirmVerifSelisih" style="padding: 0.55rem 0.75rem; font-weight: 700; font-variant-numeric: tabular-nums;">-</td>
                            </tr>
                            <tr>
                                <td style="padding: 0.55rem 0.75rem; color: #64748b; background: #f8fafc;">No. Batch</td>
                                <td style="padding: 0.55rem 0.75rem;"><span id="confirmVerifBatch" style="font-family: monospace; font-weight: 700; color: #0f172a;">-</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div style="padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <button type="button" onclick="closeConfirmVerifItem()" class="btn btn-secondary" style="font-size: 0.8rem;">Periksa Lagi</button>
                    <button type="button" onclick="proceedConfirmVerifItem()" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-size: 0.8rem; font-weight: 700;">
                        ✓ Ya, Verifikasi &amp; Masuk Stok
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- MODAL KONFIRMASI VERIFIKASI SEMUA ITEM WIP --}}
@if(Auth::user()?->canVerifyProduksi() && $unverifiedOutputItems > 0)
@php
    $pendingVerifList = $allOutputs->where('verif_status', '!=', 'VERIFIED');
    $pendingTotalKg = $pendingVerifList->sum(fn($o) => (float) ($o->qty_kg ?: $o->qty_hasil));
@endphp
<div id="modalVerifSemuaWip" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.55); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 10px; width: 100%; max-width: 560px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); overflow: hidden;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a;">Verifikasi Penerimaan Gudang (Semua Item)</h3>
            <button type="button" onclick="closeModalVerifSemuaWip()" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <form id="formVerifSemuaWip" action="{{ route('produksi.verifikasi-semua', $produksi->produksi_id) }}" method="POST">
            @csrf
            <div style="padding: 1.15rem 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;">
                <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 0.75rem; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 0.75rem; color: #64748b;">Gudang Tujuan</div>
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">{{ $produksi->gudang->gudang_nm ?? '-' }}</div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 0.75rem; color: #64748b;">Jumlah Item</div>
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.9rem;">{{ $pendingVerifList->count() }} Item</div>
                    </div>
                </div>

                <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; max-height: 230px; overflow-y: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #475569; text-align: left;">
                                <th style="padding: 0.55rem 0.75rem; font-weight: 600; font-size: 0.75rem;">Barang WIP</th>
                                <th style="padding: 0.55rem 0.5rem; font-weight: 600; font-size: 0.75rem; width: 22%;">Grade</th>
                                <th style="padding: 0.55rem 0.75rem; font-weight: 600; font-size: 0.75rem; text-align: right; width: 22%;">Qty Setor</th>
                                <th style="padding: 0.55rem 0.75rem; font-weight: 700; font-size: 0.75rem; color: #0f172a; text-align: right; width: 28%;">Qty Terima Aktual</th>
                            </tr>
                        </thead>
                        <tbody id="verifSemuaTbody">
                            @foreach($pendingVerifList as $pv)
                                @php
                                    $pvQty = $pv->qty_hasil > 0 ? (float) $pv->qty_hasil : (float) $pv->qty_kg;
                                    $pvSat = strtoupper(trim($pv->satuan_cd ?: 'KG'));
                                    $pvGrade = strtoupper(trim((string) ($pv->grade_cd ?: 'RILIS')));
                                    if ($pvGrade === 'KW1') $pvGrade = 'RILIS';
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 0.5rem 0.75rem; color: #0f172a; font-weight: 600;">
                                        {{ $pv->barang?->barang_nm ?? '-' }}
                                    </td>
                                    <td style="padding: 0.5rem 0.5rem;">
                                        <select name="items[{{ $pv->output_id }}][grade_cd]" data-orig-grade="{{ $pvGrade }}" onchange="onVerifSemuaGradeChange()" class="form-control verif-semua-grade-select" style="font-size: 0.74rem; font-weight: 700; padding: 0.28rem 0.35rem;">
                                            <option value="RILIS" {{ $pvGrade === 'RILIS' ? 'selected' : '' }}>RILIS</option>
                                            <option value="KW2" {{ $pvGrade === 'KW2' ? 'selected' : '' }}>KW 2</option>
                                            <option value="AFKIR" {{ $pvGrade === 'AFKIR' ? 'selected' : '' }}>AFKIR</option>
                                        </select>
                                    </td>
                                    <td style="padding: 0.5rem 0.75rem; text-align: right;">
                                        <input type="text" class="form-control" readonly value="{{ number_format($pvQty, fmod($pvQty, 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $pvSat }}" style="background: #f8fafc; font-weight: 700; font-size: 0.8rem; text-align: right; padding: 0.3rem 0.5rem;">
                                    </td>
                                    <td style="padding: 0.5rem 0.75rem;">
                                        <div style="display: flex; align-items: center; gap: 0.35rem;">
                                            <input type="number" step="0.01" min="0" name="items[{{ $pv->output_id }}][qty_terima]" value="{{ $pvQty }}" data-satuan="{{ $pvSat }}" oninput="recalcVerifSemuaTotal()" class="form-control verif-semua-qty-terima" required style="font-weight: 700; font-size: 0.82rem; text-align: right; padding: 0.3rem 0.5rem;">
                                            <span style="font-size: 0.72rem; font-weight: 600; color: #64748b; min-width: 24px;">{{ $pvSat }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: #f8fafc; border-top: 1px solid #cbd5e1;">
                                <td colspan="2" style="padding: 0.5rem 0.75rem; font-weight: 700; color: #475569; font-size: 0.76rem;">Total Masuk Stok</td>
                                <td style="padding: 0.5rem 0.75rem; text-align: right; font-weight: 700; color: #64748b; font-variant-numeric: tabular-nums; font-size: 0.78rem;">{{ number_format($pendingTotalKg, 2, ',', '.') }} kg</td>
                                <td id="verifSemuaTotalTerima" style="padding: 0.5rem 0.75rem; text-align: right; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; font-size: 0.82rem;">{{ number_format($pendingTotalKg, 2, ',', '.') }} kg</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div>
                    <label for="verifSemuaCatatan" style="display: block; font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Catatan Selisih / Koreksi Grade <span id="verifSemuaCatatanReqLabel" style="color: #64748b;">(Opsional)</span></label>
                    <textarea name="catatan" id="verifSemuaCatatan" rows="2" class="form-control" placeholder="Contoh: Timbangan fisik sesuai semua / penyesuaian grade item..."></textarea>
                    <div id="verifSemuaCatatanErr" style="display: none; margin-top: 0.25rem; font-size: 0.74rem; color: #dc2626; font-weight: 600;"></div>
                </div>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.7rem 0.85rem; display: flex; flex-direction: column; gap: 0.6rem;">
                    <input type="hidden" name="terbitkan_batch" value="0">
                    <label style="display: flex; align-items: center; gap: 0.5rem; margin: 0; font-size: 0.82rem; font-weight: 700; color: #0f172a; cursor: pointer;">
                        <input type="checkbox" name="terbitkan_batch" id="verifSemuaTerbitkanBatch" value="1" checked onchange="toggleVerifSemuaBatchPreview(this.checked)" style="width: 16px; height: 16px; accent-color: #0f172a; cursor: pointer;">
                        <span>Sekaligus terbitkan Nomor Batch otomatis</span>
                    </label>
                    <div id="verifSemuaBatchFields" style="display: flex; flex-direction: column; gap: 0.55rem; padding-top: 0.35rem; border-top: 1px dashed #cbd5e1;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem;">
                            <div>
                                <label for="verifSemuaBatchTgl" style="display: block; font-size: 0.72rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Tanggal Rilis / Produksi</label>
                                <input type="date" name="batch_tgl" id="verifSemuaBatchTgl" value="{{ $verifDefaultTgl }}" onchange="onVerifBatchTglChange('Semua')" class="form-control" style="font-size: 0.82rem; font-weight: 600;">
                            </div>
                            <div>
                                <label for="verifSemuaExpDate" style="display: block; font-size: 0.72rem; font-weight: 600; color: #475569; margin-bottom: 0.2rem;">Tanggal Kedaluwarsa (Exp)</label>
                                <input type="date" name="exp_date" id="verifSemuaExpDate" value="{{ $verifDefaultExp }}" class="form-control" style="font-size: 0.82rem; font-weight: 600;">
                            </div>
                        </div>
                        <div id="verifSemuaBatchPreviewBox" style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; padding: 0.5rem 0.7rem; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <div>
                                <div style="font-size: 0.68rem; font-weight: 700; color: #047857; text-transform: uppercase;">Hasil Kode Batch Resmi:</div>
                                <div id="verifSemuaBatchCodeText" style="font-family: monospace; font-size: 0.95rem; font-weight: 800; color: #065f46;">{{ \Carbon\Carbon::parse($produksi->produksi_tgl)->format('d m Y') }}</div>
                            </div>
                            <span style="font-size: 0.68rem; font-weight: 600; color: #047857; background: #ffffff; border: 1px solid #a7f3d0; padding: 0.15rem 0.45rem; border-radius: 4px;">Format Tanggal PT Mirasa</span>
                        </div>
                    </div>
                    <div id="verifSemuaBatchDisabledHint" style="display: none; font-size: 0.74rem; color: #64748b; padding-left: 1.5rem;">
                        Status batch dibiarkan <strong>BELUM TERBIT</strong> (dapat diterbitkan menyusul).
                    </div>
                </div>
            </div>
            <div style="padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" onclick="closeModalVerifSemuaWip()" class="btn btn-secondary" style="font-size: 0.8rem;">Batal</button>
                <button type="submit" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-size: 0.8rem; font-weight: 700;">
                    ✓ Terima Semua ke Stok
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@include('produksi.partials.pill-loader')
@if (!request()->boolean('preview_doc'))
    @include('penjualan.partials.modal-preview-pdf')
@endif
@endsection

{{-- MODAL KOREKSI GRADE OUTPUT WIP --}}
@if(Auth::user()?->canCreateProduksi() || Auth::user()?->canVerifyProduksi())
<style>
    #modalKoreksiGrade .form-control.po-input-error,
    #modalKoreksiGrade .form-control.po-input-error:focus,
    #modalKoreksiGrade .po-input-error,
    #modalKoreksiGrade .po-input-error:focus {
        border-color: #dc2626 !important;
        background-color: #fef2f2 !important;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14) !important;
        outline: none !important;
        animation: kgInputShake 0.35s ease-in-out;
    }
    #modalKoreksiGrade .po-field-error-msg {
        display: block;
        font-size: 0.725rem;
        font-weight: 600;
        color: #dc2626;
        margin-top: 0.25rem;
        line-height: 1.35;
        text-align: left;
    }
    @keyframes kgInputShake {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-3px); }
        40%, 80% { transform: translateX(3px); }
    }
</style>
<div id="modalKoreksiGrade" class="no-print" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.55); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 10px; width: 100%; max-width: 460px; box-shadow: 0 20px 50px rgba(0,0,0,0.22); overflow: hidden; border: 1px solid #e2e8f0;">
        <div style="padding: 0.95rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 0.98rem; font-weight: 700; color: #0f172a;">Koreksi Grade Output WIP</h3>
            <button type="button" onclick="closeModalKoreksiGrade()" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #64748b; line-height: 1;">&times;</button>
        </div>
        <form id="formKoreksiGrade" method="POST" novalidate>
            @csrf
            <div style="padding: 1.1rem 1.25rem; display: flex; flex-direction: column; gap: 0.85rem;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.65rem 0.8rem;">
                    <div style="font-size: 0.72rem; color: #64748b;">Produk &amp; Batch</div>
                    <div id="kgBarangNm" style="font-weight: 700; color: #0f172a; font-size: 0.9rem; margin-top: 0.1rem;">-</div>
                    <div style="font-size: 0.74rem; color: #475569; margin-top: 0.15rem;">
                        Batch: <span id="kgBatchNo" style="font-family: monospace; font-weight: 600;">-</span>
                        &bull; Grade Saat Ini: <strong id="kgCurrentGrade">-</strong>
                    </div>
                </div>

                <div id="kgVerifiedNotice" style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.6rem 0.8rem; font-size: 0.76rem; color: #334155; line-height: 1.45;">
                    Item ini sudah <strong>Terverifikasi</strong>. Sistem akan otomatis memindahkan saldo stok gudang dari grade lama ke grade baru beserta catatan mutasi di kartu stok (selama stok belum terpakai).
                </div>

                <div>
                    <label for="kgNewGrade" style="display: block; font-size: 0.78rem; font-weight: 600; color: #0f172a; margin-bottom: 0.3rem;">Grade Baru <span style="color: #dc2626;">*</span></label>
                    <select name="grade_cd" id="kgNewGrade" class="form-control" style="font-weight: 700; font-size: 0.85rem;">
                        <option value="RILIS">RILIS (Normal / Layak)</option>
                        <option value="KW2">KW 2 (Turun Mutu)</option>
                        <option value="AFKIR">AFKIR (Reject / BS)</option>
                    </select>
                </div>

                <div>
                    <label for="kgAlasan" style="display: block; font-size: 0.78rem; font-weight: 600; color: #0f172a; margin-bottom: 0.3rem;">Alasan Koreksi <span style="color: #dc2626;">*</span></label>
                    <textarea name="alasan" id="kgAlasan" rows="2" class="form-control" maxlength="500" placeholder="Contoh: Berko lengket seharusnya tercatat sebagai KW 2, bukan RILIS."></textarea>
                </div>
            </div>
            <div style="padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" onclick="closeModalKoreksiGrade()" class="btn btn-secondary" style="font-size: 0.8rem;">Batal</button>
                <button type="submit" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-size: 0.8rem; font-weight: 700;">Simpan Koreksi Grade</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
    <script>
        const defaultStdBatch = @json(\Carbon\Carbon::parse($produksi->produksi_tgl)->format('d m Y'));

        function formatBatchDateStr(ymd) {
            if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return defaultStdBatch;
            const [y, m, d] = ymd.split('-');
            return `${d} ${m} ${y}`;
        }

        function onVerifBatchTglChange(scope) {
            const tglEl = document.getElementById('verif' + scope + 'BatchTgl');
            const expEl = document.getElementById('verif' + scope + 'ExpDate');
            if (tglEl && expEl && tglEl.value) {
                const dt = new Date(tglEl.value + 'T00:00:00');
                if (!isNaN(dt.getTime())) {
                    dt.setFullYear(dt.getFullYear() + 1);
                    expEl.value = dt.toISOString().slice(0, 10);
                }
            }
            if (scope === 'Item') {
                updateVerifItemBatchHint();
            } else {
                const cb = document.getElementById('verifSemuaTerbitkanBatch');
                toggleVerifSemuaBatchPreview(cb ? cb.checked : true);
            }
        }

        function updateVerifItemBatchHint() {
            const cb = document.getElementById('verifItemTerbitkanBatch');
            const fields = document.getElementById('verifItemBatchFields');
            const disHint = document.getElementById('verifItemBatchDisabledHint');
            const codeEl = document.getElementById('verifItemBatchCodeText');
            const tglEl = document.getElementById('verifItemBatchTgl');
            if (!cb) return;
            if (fields) fields.style.display = cb.checked ? 'flex' : 'none';
            if (disHint) disHint.style.display = cb.checked ? 'none' : 'block';
            if (codeEl) {
                const isIfmKarton = cb.dataset.isIfmKarton === '1';
                codeEl.textContent = isIfmKarton ? 'Karton (Otomatis)' : formatBatchDateStr(tglEl ? tglEl.value : '');
            }
        }

        function toggleVerifSemuaBatchPreview(checked) {
            const fields = document.getElementById('verifSemuaBatchFields');
            const disHint = document.getElementById('verifSemuaBatchDisabledHint');
            const codeEl = document.getElementById('verifSemuaBatchCodeText');
            const tglEl = document.getElementById('verifSemuaBatchTgl');
            if (fields) fields.style.display = checked ? 'flex' : 'none';
            if (disHint) disHint.style.display = checked ? 'none' : 'block';
            if (codeEl) {
                codeEl.textContent = formatBatchDateStr(tglEl ? tglEl.value : '');
            }
        }

        function recalcVerifSemuaTotal() {
            const inputs = document.querySelectorAll('#verifSemuaTbody .verif-semua-qty-terima');
            let total = 0;
            inputs.forEach(inp => {
                const v = parseFloat(inp.value);
                if (!isNaN(v)) total += v;
            });
            const el = document.getElementById('verifSemuaTotalTerima');
            if (el) el.textContent = fmtIdNum(total, 2) + ' kg';
        }

        function onVerifItemGradeChange() {
            const gradeSel = document.getElementById('verifItemGrade');
            const notice = document.getElementById('verifItemGradeNotice');
            const reqLbl = document.getElementById('verifItemCatatanReqLabel');
            const errEl = document.getElementById('verifItemCatatanErr');
            if (!gradeSel) return;
            const orig = (gradeSel.dataset.origGrade || 'RILIS').toUpperCase();
            const cur = (gradeSel.value || 'RILIS').toUpperCase();
            if (errEl) errEl.style.display = 'none';
            if (cur !== orig) {
                if (notice) {
                    notice.textContent = `Penyesuaian Grade (${orig} → ${cur}): wajib sertakan catatan untuk traceability.`;
                    notice.style.display = 'block';
                }
                if (reqLbl) {
                    reqLbl.textContent = '* (Wajib)';
                    reqLbl.style.color = '#dc2626';
                }
            } else {
                if (notice) notice.style.display = 'none';
                if (reqLbl) {
                    reqLbl.textContent = '(Opsional)';
                    reqLbl.style.color = '#64748b';
                }
            }
        }

        function onVerifSemuaGradeChange() {
            const selects = document.querySelectorAll('#verifSemuaTbody .verif-semua-grade-select');
            const hasGradeChange = Array.from(selects).some(s => (s.value || 'RILIS').toUpperCase() !== (s.dataset.origGrade || 'RILIS').toUpperCase());
            const reqLbl = document.getElementById('verifSemuaCatatanReqLabel');
            const errEl = document.getElementById('verifSemuaCatatanErr');
            if (errEl) errEl.style.display = 'none';
            if (reqLbl) {
                reqLbl.textContent = hasGradeChange ? '* (Wajib karena ada koreksi Grade)' : '(Opsional)';
                reqLbl.style.color = hasGradeChange ? '#dc2626' : '#64748b';
            }
        }

        function openModalVerifWipItem(outputId, nama, qtySetor, satuan, status, gradeCd) {
            const modal = document.getElementById('modalVerifWipItem');
            const form = document.getElementById('formVerifWipItem');
            const batchCb = document.getElementById('verifItemTerbitkanBatch');
            const gradeSel = document.getElementById('verifItemGrade');
            form.action = "{{ url('produksi/' . $produksi->produksi_id . '/verifikasi-item') }}/" + outputId;
            document.getElementById('verifItemNama').textContent = nama;
            document.getElementById('verifItemSetor').value = qtySetor + ' ' + satuan;
            document.getElementById('verifItemTerima').value = qtySetor;
            document.getElementById('verifItemCatatan').value = '';
            document.getElementById('verifItemAksi').value = 'VERIFIED';

            if (gradeSel) {
                let g = String(gradeCd || 'RILIS').toUpperCase();
                if (g === 'KW1') g = 'RILIS';
                gradeSel.dataset.origGrade = g;
                gradeSel.value = ['RILIS', 'KW2', 'AFKIR'].includes(g) ? g : 'RILIS';
                onVerifItemGradeChange();
            }

            if (batchCb) {
                batchCb.checked = true;
                const nmUpper = String(nama || '').toUpperCase();
                const satUpper = String(satuan || '').toUpperCase();
                const isKarton = ['BOX', 'KARTON', 'CTN', 'DOS', 'DUS'].includes(satUpper);
                const isIfmKarton = (nmUpper.includes('IFM') || nmUpper.includes('TANPA BUMBU')) && isKarton;
                batchCb.dataset.isIfmKarton = isIfmKarton ? '1' : '0';
                updateVerifItemBatchHint();
            }

            closeConfirmVerifItem();
            modal.style.display = 'flex';
        }
        function closeModalVerifWipItem() {
            closeConfirmVerifItem();
            document.getElementById('modalVerifWipItem').style.display = 'none';
        }
        function openModalVerifSemuaWip() {
            const modal = document.getElementById('modalVerifSemuaWip');
            if (modal) modal.style.display = 'flex';
        }
        function closeModalVerifSemuaWip() {
            const modal = document.getElementById('modalVerifSemuaWip');
            if (modal) modal.style.display = 'none';
        }
        function printProduksiDoc() {
            const origTitle = document.title;
            const now = new Date();
            const pad = n => String(n).padStart(2, '0');
            const stamp = `${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
            document.title = `${origTitle} (${stamp})`;
            window.addEventListener('afterprint', () => { document.title = origTitle; }, { once: true });
            window.print();
            setTimeout(() => { document.title = origTitle; }, 1000);
        }

        if (new URLSearchParams(window.location.search).get('print') === '1') {
            window.addEventListener('load', function () {
                setTimeout(() => { printProduksiDoc(); }, 250);
            });
        }

        function fmtIdNum(val, dec = 2) {
            const num = Number(val || 0);
            return num.toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        }

        function escHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        }

        function applyProduksiVerifResponse(produksi, msg) {
            if (!produksi || !Array.isArray(produksi.outputs)) {
                window.location.reload();
                return;
            }

            const outputs = produksi.outputs;
            let totalCount = outputs.length;
            let verifiedCount = 0;
            let totalTerima = 0;
            let totalSelisih = 0;

            outputs.forEach(out => {
                const tr = document.querySelector(`#wipOutputTbody tr[data-output-id="${out.output_id}"]`);
                const vStatus = out.verif_status || 'VERIFIED';
                const qtySetor = Number(out.qty_hasil) > 0 ? Number(out.qty_hasil) : Number(out.qty_kg || 0);
                const qtyTerima = out.qty_terima_gudang !== null && out.qty_terima_gudang !== undefined ? Number(out.qty_terima_gudang) : qtySetor;
                const selisih = Number(out.selisih_qty || 0);
                const sat = (out.satuan_cd || 'KG').toUpperCase();
                const satLabel = sat === 'KG' ? 'kg' : sat;

                if (vStatus === 'VERIFIED') {
                    verifiedCount++;
                    totalTerima += qtyTerima;
                    totalSelisih += selisih;
                }

                if (!tr) return;

                // Batch cell
                const batchCell = tr.querySelector('.cell-batch');
                if (batchCell) {
                    const bNo = String(out.batch_no || '').trim();
                    if (bNo && !['BELUM TERBIT', 'PENDING'].includes(bNo.toUpperCase())) {
                        batchCell.innerHTML = `<span style="color: #0f172a;">${escHtml(bNo)}</span>`;
                    }
                }

                // Terima cell
                const terimaCell = tr.querySelector('.cell-terima');
                if (terimaCell) {
                    terimaCell.innerHTML = vStatus === 'VERIFIED'
                        ? `${fmtIdNum(qtyTerima)} ${escHtml(satLabel)}`
                        : `<span style="color: #94a3b8; font-weight: 500;">-</span>`;
                }

                // Selisih cell
                const selisihCell = tr.querySelector('.cell-selisih');
                if (selisihCell) {
                    if (vStatus === 'VERIFIED') {
                        if (Math.abs(selisih) > 0.0001) {
                            const clr = selisih < 0 ? '#dc2626' : '#0284c7';
                            selisihCell.innerHTML = `<span style="color: ${clr};">${selisih > 0 ? '+' : ''}${fmtIdNum(selisih)}</span>`;
                        } else {
                            selisihCell.innerHTML = `<span style="color: #64748b; font-weight: 600;">0,00</span>`;
                        }
                    } else {
                        selisihCell.innerHTML = `<span style="color: #94a3b8; font-weight: 500;">-</span>`;
                    }
                }

                // Catatan inline cell
                const catDiv = tr.querySelector('.cell-catatan-inline');
                if (catDiv) {
                    const cat = (out.verif_catatan || '').trim();
                    if (cat) {
                        catDiv.style.display = 'block';
                        catDiv.style.color = '#475569';
                        catDiv.innerHTML = `<strong style="color: #334155;">Catatan Gudang:</strong> ${escHtml(cat)}`;
                    } else {
                        catDiv.style.display = 'none';
                        catDiv.innerHTML = '';
                    }
                }

                // Verifikasi status cell
                const verifCell = tr.querySelector('.cell-verif');
                if (verifCell) {
                    if (vStatus === 'VERIFIED') {
                        verifCell.innerHTML = `
                            <span style="display: inline-block; padding: 0.18rem 0.55rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 4px; font-size: 0.75rem; font-weight: 700;">✓ Terverifikasi</span>
                            ${out.verif_by ? `<div style="font-size: 0.73rem; color: #64748b; margin-top: 0.15rem;">${escHtml(out.verif_by)}</div>` : ''}
                        `;
                    } else {
                        const badgeHtml = `<span style="display: inline-block; padding: 0.18rem 0.55rem; background: #fffbeb; color: #b45309; border: 1px solid #fcd34d; border-radius: 4px; font-size: 0.75rem; font-weight: 700;">Menunggu Gudang</span>`;
                        const itemNm = out.barang ? out.barang.barang_nm : '-';
                        verifCell.innerHTML = `
                            ${badgeHtml}
                            <div style="margin-top: 0.35rem;">
                                <button type="button"
                                    onclick='openModalVerifWipItem(${out.output_id}, ${JSON.stringify(itemNm)}, ${qtySetor}, ${JSON.stringify(sat)}, ${JSON.stringify(vStatus)})'
                                    style="padding: 0.28rem 0.65rem; font-size: 0.76rem; font-weight: 700; background: #0f172a; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                                    Verifikasi / Koreksi
                                </button>
                            </div>
                        `;
                    }
                }
            });

            // Footer totals
            const footTerima = document.getElementById('footTotalTerima');
            const footSelisih = document.getElementById('footTotalSelisih');
            if (footTerima) {
                footTerima.innerHTML = verifiedCount > 0 ? `${fmtIdNum(totalTerima)} kg` : `<span style="color: #94a3b8;">-</span>`;
            }
            if (footSelisih) {
                if (verifiedCount > 0) {
                    if (Math.abs(totalSelisih) > 0.0001) {
                        const clr = totalSelisih < 0 ? '#dc2626' : '#0284c7';
                        footSelisih.innerHTML = `<span style="color: ${clr};">${totalSelisih > 0 ? '+' : ''}${fmtIdNum(totalSelisih)}</span>`;
                    } else {
                        footSelisih.innerHTML = `<span style="color: #64748b;">0,00</span>`;
                    }
                } else {
                    footSelisih.innerHTML = `<span style="color: #94a3b8;">-</span>`;
                }
            }

            // Header status badge
            const docBadge = document.getElementById('docStatusBadge');
            const unverifiedCount = totalCount - verifiedCount;
            if (docBadge) {
                if (produksi.status_cd === 'POSTED') {
                    docBadge.textContent = 'Terverifikasi';
                    docBadge.style.cssText = 'font-size: 0.75rem; font-weight: 700; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 0.2rem 0.6rem; border-radius: 6px;';
                } else if (produksi.status_cd === 'PARTIAL_VERIF') {
                    docBadge.textContent = `Verifikasi Sebagian (${verifiedCount}/${totalCount})`;
                    docBadge.style.cssText = 'font-size: 0.75rem; font-weight: 700; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 0.2rem 0.6rem; border-radius: 6px;';
                } else {
                    docBadge.textContent = 'Menunggu Gudang';
                    docBadge.style.cssText = 'font-size: 0.75rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 0.2rem 0.6rem; border-radius: 6px;';
                }
            }

            // Batch header info
            if (produksi.batch_wip_no && !['BELUM TERBIT', 'PENDING'].includes(String(produksi.batch_wip_no).toUpperCase())) {
                const pill = document.getElementById('docBatchPill');
                const noEl = document.getElementById('docBatchNo');
                if (pill) pill.textContent = produksi.batch_wip_no;
                if (noEl) noEl.innerHTML = `<span style="color: #0f172a;">${escHtml(produksi.batch_wip_no)}</span>`;
            }

            // Verifikasi Semua button
            const verifWrap = document.getElementById('btnVerifSemuaWrap');
            const verifCnt = document.getElementById('btnVerifSemuaCount');
            if (verifWrap) {
                if (unverifiedCount <= 0) {
                    verifWrap.style.display = 'none';
                } else if (verifCnt) {
                    verifCnt.textContent = unverifiedCount;
                }
            }

            // Status banner
            const banner = document.getElementById('verifStatusBanner');
            const bannerTxt = document.getElementById('verifStatusBannerText');
            if (banner) {
                if (produksi.status_cd === 'POSTED' && unverifiedCount <= 0) {
                    banner.style.display = 'none';
                } else if (bannerTxt) {
                    const isPart = produksi.status_cd === 'PARTIAL_VERIF';
                    banner.style.background = isPart ? '#eff6ff' : '#fffbeb';
                    banner.style.borderColor = isPart ? '#bfdbfe' : '#fde68a';
                    banner.style.borderLeftColor = isPart ? '#1d4ed8' : '#b45309';
                    bannerTxt.innerHTML = `<strong>${isPart ? 'Verifikasi Gudang Sebagian' : 'Menunggu Verifikasi Gudang'}</strong> <span>(${verifiedCount}/${totalCount} item masuk stok)</span> <span style="margin: 0 0.35rem; opacity: 0.45;">&bull;</span> <span>Saldo stok WIP &amp; nomor batch otomatis terbit setelah item diverifikasi.</span>`;
                }
            }

            // Success alert
            const alertBox = document.getElementById('ajaxVerifAlert');
            const alertTxt = document.getElementById('ajaxVerifAlertText');
            if (alertBox && alertTxt) {
                alertTxt.textContent = msg || 'Verifikasi berhasil disimpan.';
                alertBox.style.display = 'flex';
            }
        }

        async function submitVerifAjax(form, loadingLabel, onClose) {
            showProdLoading(loadingLabel);
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form)
                });
                const json = await res.json();
                hideProdLoading();
                if (!res.ok || json.status !== 'success') {
                    alert(json.message || 'Gagal memproses verifikasi.');
                    return;
                }
                if (typeof onClose === 'function') onClose();
                applyProduksiVerifResponse(json.data, json.message);
            } catch (err) {
                hideProdLoading();
                alert('Terjadi gangguan koneksi saat memproses verifikasi.');
            }
        }

        function openConfirmVerifItem() {
            const gradeSel = document.getElementById('verifItemGrade');
            const catInput = document.getElementById('verifItemCatatan');
            const errEl = document.getElementById('verifItemCatatanErr');
            if (gradeSel) {
                const origG = (gradeSel.dataset.origGrade || 'RILIS').toUpperCase();
                const curG = (gradeSel.value || 'RILIS').toUpperCase();
                if (curG !== origG && !(catInput?.value || '').trim()) {
                    if (errEl) {
                        errEl.textContent = `Catatan wajib diisi karena ada penyesuaian Grade (${origG} → ${curG}).`;
                        errEl.style.display = 'block';
                    }
                    catInput?.focus();
                    return;
                }
            }
            if (errEl) errEl.style.display = 'none';
            const formStep = document.getElementById('verifItemFormStep');
            const confStep = document.getElementById('verifItemConfirmStep');
            const nama = document.getElementById('verifItemNama')?.textContent || '-';
            const setorRaw = document.getElementById('verifItemSetor')?.value || '0';
            const setorNum = parseFloat(setorRaw) || 0;
            const satuan = setorRaw.replace(/^[\d.,\s]+/, '').trim();
            const terimaNum = parseFloat(document.getElementById('verifItemTerima')?.value || 0);
            const batchChecked = document.getElementById('verifItemTerbitkanBatch')?.checked;
            const batchCode = batchChecked
                ? (document.getElementById('verifItemBatchCodeText')?.textContent || defaultStdBatch)
                : 'BELUM TERBIT';

            document.getElementById('confirmVerifNama').textContent = nama;
            document.getElementById('confirmVerifQty').textContent = `${terimaNum.toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${satuan}`.trim();
            document.getElementById('confirmVerifBatch').textContent = batchCode;

            const selisih = Math.round((terimaNum - setorNum) * 100) / 100;
            const selRow = document.getElementById('confirmVerifSelisihRow');
            const selEl = document.getElementById('confirmVerifSelisih');
            if (selRow && selEl) {
                if (Math.abs(selisih) > 0.0001) {
                    selRow.style.display = 'table-row';
                    selEl.textContent = `${selisih > 0 ? '+' : ''}${selisih.toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${satuan}`.trim();
                    selEl.style.color = selisih < 0 ? '#b91c1c' : '#0369a1';
                } else {
                    selRow.style.display = 'none';
                }
            }
            if (formStep) formStep.style.display = 'none';
            if (confStep) confStep.style.display = 'block';
        }

        function closeConfirmVerifItem() {
            const formStep = document.getElementById('verifItemFormStep');
            const confStep = document.getElementById('verifItemConfirmStep');
            if (confStep) confStep.style.display = 'none';
            if (formStep) formStep.style.display = 'block';
        }

        function proceedConfirmVerifItem() {
            closeConfirmVerifItem();
            const formItem = document.getElementById('formVerifWipItem');
            if (formItem) submitVerifAjax(formItem, 'Memproses Verifikasi', closeModalVerifWipItem);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const formItem = document.getElementById('formVerifWipItem');
            if (formItem) {
                formItem.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const aksi = document.getElementById('verifItemAksi')?.value || 'VERIFIED';
                    if (aksi === 'VERIFIED') {
                        openConfirmVerifItem();
                        return;
                    }
                    submitVerifAjax(this, 'Memproses Verifikasi', closeModalVerifWipItem);
                });
            }
            const formSemua = document.getElementById('formVerifSemuaWip');
            if (formSemua) {
                formSemua.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const selects = document.querySelectorAll('#verifSemuaTbody .verif-semua-grade-select');
                    const hasGradeChange = Array.from(selects).some(s => (s.value || 'RILIS').toUpperCase() !== (s.dataset.origGrade || 'RILIS').toUpperCase());
                    const catEl = document.getElementById('verifSemuaCatatan');
                    const errEl = document.getElementById('verifSemuaCatatanErr');
                    if (hasGradeChange && !(catEl?.value || '').trim()) {
                        if (errEl) {
                            errEl.textContent = 'Catatan wajib diisi karena terdapat penyesuaian Grade pada item.';
                            errEl.style.display = 'block';
                        }
                        catEl?.focus();
                        return;
                    }
                    if (errEl) errEl.style.display = 'none';
                    submitVerifAjax(this, 'Memverifikasi Semua Item', closeModalVerifSemuaWip);
                });
            }
        });
    </script>
    <script>
        function clearKoreksiGradeErrors() {
            const form = document.getElementById('formKoreksiGrade');
            if (!form) return;
            form.querySelectorAll('.po-input-error').forEach(el => el.classList.remove('po-input-error'));
            form.querySelectorAll('.po-field-error-msg').forEach(el => el.remove());
        }

        function setKoreksiGradeFieldError(el, msg) {
            if (!el) return;
            el.classList.add('po-input-error');
            const existing = el.parentElement?.querySelector('.po-field-error-msg');
            if (existing) existing.remove();
            const div = document.createElement('div');
            div.className = 'po-field-error-msg';
            div.textContent = msg;
            el.insertAdjacentElement('afterend', div);
        }

        function openModalKoreksiGrade(outputId, barangNm, batchNo, currentGrade, isVerified, actionUrl) {
            const modal = document.getElementById('modalKoreksiGrade');
            const form = document.getElementById('formKoreksiGrade');
            if (!modal || !form) return;
            clearKoreksiGradeErrors();
            form.action = actionUrl;
            form.dataset.origGrade = (currentGrade || 'RILIS').toUpperCase();
            document.getElementById('kgBarangNm').textContent = barangNm || '-';
            document.getElementById('kgBatchNo').textContent = batchNo || '-';
            document.getElementById('kgCurrentGrade').textContent = currentGrade === 'KW2' ? 'KW 2' : (currentGrade || 'RILIS');
            const select = document.getElementById('kgNewGrade');
            if (select) select.value = currentGrade || 'RILIS';
            const alasan = document.getElementById('kgAlasan');
            if (alasan) alasan.value = '';
            const notice = document.getElementById('kgVerifiedNotice');
            if (notice) notice.style.display = isVerified ? 'block' : 'none';
            modal.style.display = 'flex';
        }

        function closeModalKoreksiGrade() {
            clearKoreksiGradeErrors();
            const modal = document.getElementById('modalKoreksiGrade');
            if (modal) modal.style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', () => {
            const formKg = document.getElementById('formKoreksiGrade');
            if (!formKg) return;

            const selectKg = document.getElementById('kgNewGrade');
            const alasanKg = document.getElementById('kgAlasan');

            [selectKg, alasanKg].forEach(el => {
                if (!el) return;
                const clearSelf = () => {
                    el.classList.remove('po-input-error');
                    const err = el.parentElement?.querySelector('.po-field-error-msg');
                    if (err) err.remove();
                };
                el.addEventListener('input', clearSelf);
                el.addEventListener('change', clearSelf);
            });

            formKg.addEventListener('submit', function(e) {
                clearKoreksiGradeErrors();
                const errors = [];
                let firstErrEl = null;

                const origGrade = (formKg.dataset.origGrade || 'RILIS').toUpperCase();
                const newGrade = (selectKg?.value || '').toUpperCase();
                const alasanVal = (alasanKg?.value || '').trim();

                if (!newGrade) {
                    const msg = 'Grade baru wajib dipilih.';
                    setKoreksiGradeFieldError(selectKg, msg);
                    errors.push(msg);
                    firstErrEl = firstErrEl || selectKg;
                } else if (newGrade === origGrade) {
                    const msg = 'Grade baru harus berbeda dari grade saat ini.';
                    setKoreksiGradeFieldError(selectKg, msg);
                    errors.push(msg);
                    firstErrEl = firstErrEl || selectKg;
                }

                if (alasanVal.length < 3) {
                    const msg = alasanVal.length === 0
                        ? 'Alasan koreksi wajib diisi.'
                        : 'Alasan koreksi minimal 3 karakter.';
                    setKoreksiGradeFieldError(alasanKg, msg);
                    errors.push(msg);
                    firstErrEl = firstErrEl || alasanKg;
                }

                if (errors.length > 0) {
                    e.preventDefault();
                    if (typeof window.showErpToast === 'function') {
                        window.showErpToast({
                            type: 'error',
                            title: `Terdapat ${errors.length} data yang belum lengkap:`,
                            items: errors,
                            duration: 7000
                        });
                    }
                    if (firstErrEl) {
                        firstErrEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        firstErrEl.focus();
                    }
                }
            });
        });

        window.produksiData = {
            id: {{ $produksi->produksi_id }},
            no: "{{ $produksi->produksi_no }}",
            qtyKarton: {{ (int) $produksi->qty_karton }},
            tglProduksi: "{{ $produksi->produksi_tgl ? \Carbon\Carbon::parse($produksi->produksi_tgl)->toDateString() : date('Y-m-d') }}",
            lini: "{{ addslashes($produksi->lini_produksi) }}",
            isIfm: {{ str_contains(strtoupper($produksi->lini_produksi), 'IFM') ? 'true' : 'false' }},
            assignBatchUrl: "{{ route('produksi.assign-batch', $produksi->produksi_id) }}"
        };
    </script>
    <script src="{{ asset('js/produksi/produksi-show.js') }}?v={{ filemtime(public_path('js/produksi/produksi-show.js')) }}"></script>
@endpush
