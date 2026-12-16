@php
    $tglCarbon = \Carbon\Carbon::parse($header->pack_tgl)->locale('id');
    $pabrikLabel = !empty($isBmb) ? 'CV. Bahtera Mandiri Bersama (BMB)' : 'PT. Mirasa Food Industry (MFI)';

    $totBiaya = (float) $header->total_biaya_produksi;
    $biayaWip = (float) $header->total_biaya_wip;
    $biayaKemasan = (float) $header->total_biaya_kemasan;
    $biayaBtkl = (float) $header->total_biaya_tenaga_kerja;

    $wipItems = $header->details->filter(fn ($d) => !$d->deleted_st && strtoupper((string) $d->kategori_bahan) === 'WIP');
    $kemasanItems = $header->details->filter(fn ($d) => !$d->deleted_st && strtoupper((string) $d->kategori_bahan) !== 'WIP');

    $fgIsKw2 = strtoupper((string) ($header->barangJadi?->grade_cd ?? '')) === 'KW2'
        || str_contains(strtoupper((string) ($header->barangJadi?->barang_nm ?? '')), 'KW 2')
        || $wipItems->contains(fn ($w) => strtoupper((string) ($w->barang?->grade_cd ?? '')) === 'KW2' || str_starts_with(strtoupper((string) ($w->batch_no ?? '')), 'RWK-'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar HPP Pengemasan - {{ $header->pack_no }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 11mm 13mm 14mm 13mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 8.2pt;
            color: #1e293b;
            line-height: 1.32;
            margin: 0;
            padding: 0;
        }

        .kop-table {
            width: 100%;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 7px;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .kop-logo { width: 64px; vertical-align: middle; text-align: center; }
        .kop-slogan { font-size: 5.5pt; font-weight: bold; color: #dc2626; letter-spacing: 0.3px; margin-top: 2px; white-space: nowrap; }
        .kop-text { padding-left: 10px; vertical-align: middle; text-align: left; }
        .kop-company { font-size: 12.5pt; font-weight: bold; color: #0f172a; letter-spacing: 0.4px; }
        .kop-sub { font-size: 7.2pt; color: #475569; margin-top: 2px; }
        .kop-title-box { text-align: right; vertical-align: middle; }
        .doc-title { font-size: 11.5pt; font-weight: bold; color: #0f172a; text-transform: uppercase; letter-spacing: 0.4px; }
        .doc-number { font-size: 9pt; font-family: monospace; font-weight: bold; color: #0284c7; margin-top: 2px; }
        .doc-sub-meta { font-size: 7pt; color: #64748b; margin-top: 2px; }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 8pt;
        }
        .meta-table td {
            padding: 4.5px 7px;
            vertical-align: top;
            border-bottom: 1px solid #e2e8f0;
        }
        .meta-label { font-weight: bold; color: #475569; width: 17%; }
        .meta-val { color: #0f172a; width: 33%; }

        .metrics-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .metric-box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 8px; width: 25%; vertical-align: top; }
        .metric-box.highlight { background: #f1f5f9; border-color: #0f172a; }
        .metric-title { font-size: 6.8pt; font-weight: bold; text-transform: uppercase; color: #475569; }
        .metric-value { font-size: 10.2pt; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .metric-sub { font-size: 6.8pt; color: #64748b; margin-top: 2px; }

        .section-title {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin: 12px 0 5px 0;
            border-left: 3.5px solid #0f172a;
            padding: 2px 0 2px 7px;
            text-transform: uppercase;
            background: #f8fafc;
        }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 5px 6px;
            font-size: 7.4pt;
            border: 1px solid #334155;
            text-transform: uppercase;
        }
        table.data-table td {
            padding: 4.5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 7.7pt;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) td { background-color: #f8fafc; }
        table.data-table tfoot td { background-color: #f1f5f9 !important; border-top: 1.2px solid #94a3b8; font-size: 7.9pt; }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 6.5pt; font-weight: bold; border: 1px solid #cbd5e1; background: #f1f5f9; color: #334155; }
        .badge-kw2 { background: #fffbeb; color: #b45309; border-color: #fde68a; }

        .ttd-table { width: 100%; margin-top: 20px; border-collapse: collapse; page-break-inside: avoid; }
        .ttd-table td { width: 33.33%; text-align: center; vertical-align: top; padding: 0 8px; }
        .ttd-box { border: 1px dashed #94a3b8; border-radius: 4px; padding: 7px 6px; background: #ffffff; }
        .ttd-role { font-size: 7.2pt; color: #64748b; }
        .ttd-title { font-size: 8pt; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .ttd-space { height: 42px; }
        .ttd-line { font-size: 7.5pt; color: #334155; border-top: 1px solid #cbd5e1; padding-top: 3px; margin: 0 12px; }

        .footer-meta {
            margin-top: 10px;
            font-size: 6.8pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
            text-align: right;
        }
    </style>
</head>
<body>

    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" style="width: 50px; height: auto;" alt="Logo MFI">
                @endif
                <div class="kop-slogan">ENAK - GURIH - LEZAT</div>
            </td>
            <td class="kop-text">
                <div class="kop-company">{{ strtoupper($pabrikLabel) }}</div>
                <div class="kop-sub">Industri Pengolahan Makanan Ringan &amp; Keripik Tradisional Modern</div>
                <div class="kop-sub">Dukuh Krajan RT 02/RW 01, Gatak, Delanggu, Klaten, Jawa Tengah</div>
            </td>
            <td class="kop-title-box">
                <div class="doc-title">LEMBAR HPP PENGEMASAN (FG)</div>
                <div class="doc-number">{{ $header->pack_no }}</div>
                <div class="doc-sub-meta">Status HPP: {{ $header->isHppFinal() ? 'HPP FINAL' : 'BELUM FINAL' }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Tanggal Kemas</td>
            <td class="meta-val">{{ $tglCarbon->translatedFormat('l, d F Y') }}</td>
            <td class="meta-label">Produk Jadi (FG)</td>
            <td class="meta-val">
                <strong>{{ $header->barangJadi?->barang_nm ?? '-' }}</strong> ({{ $header->barangJadi?->barang_cd ?? '-' }})
                @if($fgIsKw2)<span class="badge badge-kw2" style="margin-left: 3px;">KW 2</span>@endif
            </td>
        </tr>
        <tr>
            <td class="meta-label">Shift &amp; Operator</td>
            <td class="meta-val">Shift {{ strtoupper($header->shift ?: 'A') }} &bull; {{ $header->operator_nama ?: '-' }}</td>
            <td class="meta-label">Batch FG / Exp</td>
            <td class="meta-val"><strong>{{ $header->batch_no ?: '-' }}</strong> ({{ $header->expired_tgl ? \Carbon\Carbon::parse($header->expired_tgl)->format('d/m/Y') : '-' }})</td>
        </tr>
        <tr>
            <td class="meta-label">Gudang Tujuan</td>
            <td class="meta-val">{{ $header->gudang?->gudang_nm ?? $pabrikLabel }}</td>
            <td class="meta-label">Ref. SPK Produksi</td>
            <td class="meta-val">{{ $header->produksi?->produksi_no ?: '-' }}</td>
        </tr>
    </table>

    <table class="metrics-table">
        <tr>
            <td class="metric-box highlight">
                <div class="metric-title">Total Biaya Pengemasan</div>
                <div class="metric-value">Rp {{ number_format($totBiaya, 0, ',', '.') }}</div>
                <div class="metric-sub">WIP + Kemasan + Upah Packing</div>
            </td>
            <td class="metric-box">
                <div class="metric-title">Output Barang Jadi</div>
                <div class="metric-value">{{ number_format((float) $header->hasil_karton_qty, 0, ',', '.') }} Karton</div>
                <div class="metric-sub">{{ number_format((float) $header->hasil_pcs_qty, 0, ',', '.') }} Pcs ({{ number_format((float) $header->isi_per_karton_pcs, 0) }} pcs/ktn)</div>
            </td>
            <td class="metric-box">
                <div class="metric-title">HPP per Karton</div>
                <div class="metric-value">Rp {{ number_format((float) $header->hpp_per_karton, 0, ',', '.') }}</div>
                <div class="metric-sub">Harga pokok per karton siap jual</div>
            </td>
            <td class="metric-box">
                <div class="metric-title">HPP per Pcs</div>
                <div class="metric-value">Rp {{ number_format((float) $header->hpp_per_pcs, 2, ',', '.') }}</div>
                <div class="metric-sub">Harga pokok per bungkus retail</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rincian Struktur Biaya Pengemasan Barang Jadi (FG)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 32%;">Komponen Biaya</th>
                <th style="width: 15%;">Kategori</th>
                <th style="width: 14%;">No. Batch</th>
                <th style="width: 11%;" class="text-right">Qty Terpakai</th>
                <th style="width: 11%;" class="text-right">Harga Satuan</th>
                <th style="width: 13%;" class="text-right">Subtotal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php $rowNo = 1; @endphp
            @foreach($wipItems as $wip)
                @php
                    $wipIsKw2 = strtoupper((string) ($wip->barang?->grade_cd ?? '')) === 'KW2'
                        || str_starts_with(strtoupper((string) ($wip->batch_no ?? '')), 'RWK-')
                        || str_contains(strtoupper((string) ($wip->barang?->barang_nm ?? '')), 'KW 2');
                @endphp
                <tr>
                    <td class="text-center">{{ $rowNo++ }}</td>
                    <td>
                        <strong>{{ $wip->barang?->barang_nm ?? 'Keripik Curah WIP' }}</strong>
                        @if($wipIsKw2)<span class="badge badge-kw2" style="margin-left: 3px;">KW 2</span>@endif
                        <div style="font-size: 6.5pt; color: #64748b;">{{ $wip->barang?->barang_cd ?? '-' }}</div>
                    </td>
                    <td>Curah WIP</td>
                    <td style="font-family: monospace;">{{ $wip->batch_no ?: '-' }}</td>
                    <td class="text-right">{{ number_format((float) $wip->qty_aktual, 2, ',', '.') }} {{ $wip->satuan_cd }}</td>
                    <td class="text-right">Rp {{ number_format((float) $wip->harga_satuan, 2, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format((float) $wip->subtotal_nilai, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @foreach($kemasanItems as $kem)
                @php
                    $kemKat = strtoupper((string) ($kem->kategori_bahan ?? ''));
                    $kemNmUpper = strtoupper((string) ($kem->barang?->barang_nm ?? ''));
                    $isSeasoningKem = in_array($kemKat, ['BUMBU', 'SEASONING'], true) || str_contains($kemNmUpper, 'SEASONING') || str_contains($kemNmUpper, 'BUMBU');
                @endphp
                <tr>
                    <td class="text-center">{{ $rowNo++ }}</td>
                    <td>
                        <strong>{{ $kem->barang?->barang_nm ?? 'Bahan Kemas' }}</strong>
                        <div style="font-size: 6.5pt; color: #64748b;">{{ $kem->barang?->barang_cd ?? '-' }}</div>
                    </td>
                    <td>{{ $isSeasoningKem ? 'Bumbu / Seasoning' : 'Bahan Kemas' }}</td>
                    <td style="font-family: monospace;">{{ $kem->batch_no ?: '-' }}</td>
                    <td class="text-right">{{ number_format((float) $kem->qty_aktual, 2, ',', '.') }} {{ $kem->satuan_cd }}</td>
                    <td class="text-right">Rp {{ number_format((float) $kem->harga_satuan, 0, ',', '.') }}</td>
                    <td class="text-right font-bold">Rp {{ number_format((float) $kem->subtotal_nilai, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right">Subtotal Bahan Curah (WIP):</td>
                <td class="text-right font-bold">Rp {{ number_format($biayaWip, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="6" class="text-right">(+) Subtotal Bahan Kemasan &amp; Bumbu:</td>
                <td class="text-right font-bold">Rp {{ number_format($biayaKemasan, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="6" class="text-right">(+) Upah Tenaga Kerja Packing ({{ $header->jumlah_personil ?: 0 }} Orang):</td>
                <td class="text-right font-bold">Rp {{ number_format($biayaBtkl, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="6" class="text-right font-bold" style="color: #0f172a;">= TOTAL HPP BARANG JADI (FG):</td>
                <td class="text-right font-bold" style="color: #0f172a;">Rp {{ number_format($totBiaya, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    @if(isset($adjustmentLogs) && $adjustmentLogs->count() > 0)
        <div class="section-title">Riwayat Revisi / Adjustment HPP FG ({{ $adjustmentLogs->count() }} Revisi)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 18%;">No. Berita Acara</th>
                    <th style="width: 12%;">Komponen</th>
                    <th style="width: 18%;" class="text-right">Biaya Total Revisi</th>
                    <th style="width: 16%;" class="text-right">HPP / Karton</th>
                    <th style="width: 22%;">Alasan &amp; Perubahan</th>
                    <th style="width: 14%;">Operator</th>
                </tr>
            </thead>
            <tbody>
                @foreach($adjustmentLogs as $log)
                    @php
                        $selisihBiaya = (float) ($log->selisih_biaya ?? ((float)$log->total_biaya_sesudah - (float)($log->total_biaya_sebelum ?? 0)));
                        $rawChanges = is_array($log->perubahan_field_json) ? $log->perubahan_field_json : [];
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $log->adj_no }}</strong>
                            <div style="font-size: 6.6pt; color: #64748b;">{{ \Carbon\Carbon::parse($log->adj_tgl)->format('d/m/Y') }}</div>
                        </td>
                        <td>{{ $log->kategori_komponen ?: 'MULTI' }}</td>
                        <td class="text-right">
                            <strong>Rp {{ number_format((float) $log->total_biaya_sesudah, 0, ',', '.') }}</strong>
                            <div style="font-size: 6.5pt; color: #64748b;">Selisih: {{ $selisihBiaya >= 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }}</div>
                        </td>
                        <td class="text-right font-bold">Rp {{ number_format((float) ($log->hpp_karton_sesudah ?? 0), 0, ',', '.') }}</td>
                        <td>
                            <div>{{ $log->alasan_txt ?? '-' }}</div>
                            @foreach($rawChanges as $fKey => $fVal)
                                @php
                                    $oldV = (float) ($fVal['old_subtotal'] ?? $fVal['old'] ?? 0);
                                    $newV = (float) ($fVal['new_subtotal'] ?? $fVal['new'] ?? 0);
                                @endphp
                                @if(abs($newV - $oldV) >= 1)
                                    <div style="font-size: 6.6pt; color: #475569;">&bull; {{ $fVal['label'] ?? $fKey }}: {{ number_format($oldV, 0, ',', '.') }} &rarr; {{ number_format($newV, 0, ',', '.') }}</div>
                                @endif
                            @endforeach
                        </td>
                        <td>{{ $log->created_by ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="ttd-table">
        <tr>
            <td>
                <div class="ttd-box">
                    <div class="ttd-role">Disiapkan Oleh,</div>
                    <div class="ttd-title">Admin Pengemasan / Packing</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line">( .................................... )</div>
                </div>
            </td>
            <td>
                <div class="ttd-box">
                    <div class="ttd-role">Diverifikasi Oleh,</div>
                    <div class="ttd-title">Finance &amp; Akuntansi HPP</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line">( .................................... )</div>
                </div>
            </td>
            <td>
                <div class="ttd-box">
                    <div class="ttd-role">Mengetahui,</div>
                    <div class="ttd-title">Pimpinan / Manajemen</div>
                    <div class="ttd-space"></div>
                    <div class="ttd-line">( .................................... )</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-meta">
        Dicetak resmi dari ERP PT Mirasa Food Industry &bull; Oleh: {{ $printedBy }} &bull; Tanggal Cetak: {{ $printedAt }} WIB
    </div>
</body>
</html>
