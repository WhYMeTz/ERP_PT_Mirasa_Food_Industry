@php
    if (empty($logoBase64)) {
        $logoPath = public_path('images/logo.png');
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }
    }

    $fmtPct = fn($val) => rtrim(rtrim(number_format((float) $val, 2, ',', '.'), '0'), ',');

    $subtotalBruto = (float) ($po->subtotal_bruto ?? 0);
    if ($subtotalBruto <= 0) {
        foreach ($po->details as $d) {
            $subtotalBruto += (float) $d->pesan_qty * (float) ($d->harga_nominal ?? 0);
        }
    }

    $calcDiskonItem = (float) ($po->diskon_total ?? 0) > 0
        ? (float) $po->diskon_total
        : (float) $po->details->sum(function ($d) {
            $u = (float) ($d->diskon_nominal ?? 0);
            if ($u <= 0 && (float) ($d->diskon_persen ?? 0) > 0) {
                $u = (float) $d->harga_nominal * ((float) $d->diskon_persen / 100);
            }
            return (float) $d->pesan_qty * $u;
        });

    $calcPotongan = (float) ($po->potongan_nominal ?? 0) > 0
        ? (float) $po->potongan_nominal
        : (float) $po->details->sum(fn($d) => (float) ($d->potongan_nominal ?? 0));

    $totalDiskonPo = $calcDiskonItem + $calcPotongan;
    $uniqueDiscPcts = $po->details->pluck('diskon_persen')->map(fn($v) => round((float) $v, 2))->unique()->values();
    $uniformDiscPct = ($uniqueDiscPcts->count() === 1 && $uniqueDiscPcts->first() > 0) ? $uniqueDiscPcts->first() : null;

    $calcDpp = (float) ($po->dpp_nominal ?? 0) > 0
        ? (float) $po->dpp_nominal
        : max(0, $subtotalBruto - $totalDiskonPo);

    $ppn = (float) ($po->ppn_nominal ?? 0) > 0
        ? (float) $po->ppn_nominal
        : (float) $po->details->sum(fn($d) => ($d->pajak && $d->pajak->sifat_pajak === 'POTONG') ? 0 : (float) ($d->ppn_nominal ?? 0));
    $ppnPersen = (float) ($po->ppn_persen ?? 0);

    $pph = (float) ($po->pph_nominal ?? 0);
    $pphPersen = (float) ($po->pph_persen ?? 0);
    $pphLabel = $po->pph
        ? \App\Models\Gudang\DatPoHdr::formatShortPphName((string) ($po->pph->pajak_cd ?: $po->pph->pajak_nm))
        : 'PPh';

    $legacyPotongItem = $po->details->first(fn($d) => $d->pajak && $d->pajak->sifat_pajak === 'POTONG');
    $hasTambahItem = $po->details->contains(fn($d) => $d->pajak && $d->pajak->sifat_pajak !== 'POTONG');

    if ($pph <= 0 && $pphPersen <= 0 && $legacyPotongItem && !$hasTambahItem) {
        $pph = (float) ($po->ppn_nominal ?? 0) > 0
            ? (float) $po->ppn_nominal
            : (float) $po->details->sum(fn($d) => (float) ($d->ppn_nominal ?? 0));
        $pphPersen = (float) ($legacyPotongItem->pajak->tarif_persen ?? $legacyPotongItem->ppn_persen ?? 0);
        $pphLabel = \App\Models\Gudang\DatPoHdr::formatShortPphName((string) ($legacyPotongItem->pajak->pajak_cd ?: $legacyPotongItem->pajak->pajak_nm));
        $ppn = 0;
        $ppnPersen = 0;
    } else {
        if ($ppnPersen <= 0 && $ppn > 0) {
            $ppnItem = $po->details->first(fn($d) => ($d->pajak && $d->pajak->sifat_pajak !== 'POTONG') || ($d->ppn_tipe ?? '') === 'PPN_11');
            $ppnPersen = (float) ($ppnItem?->pajak?->tarif_persen ?? $ppnItem?->ppn_persen ?? 0);
            if ($ppnPersen <= 0 && $calcDpp > 0) {
                $ppnPersen = round(($ppn / $calcDpp) * 100, 2);
            }
        }
        if ($pphPersen <= 0 && ($pph > 0 || $po->pph)) {
            $pphPersen = (float) ($po->pph?->tarif_persen ?? 0);
            if ($pphPersen <= 0 && $pph > 0 && $calcDpp > 0) {
                $pphPersen = round(($pph / $calcDpp) * 100, 2);
            }
        }
    }

    $hasPpn = ($ppn > 0 || $ppnPersen > 0);
    $hasPph = ($pph > 0 || $pphPersen > 0);
    $grandTotal = (float) ($po->total_tagihan ?? max(0, $calcDpp + ($po->is_harga_termasuk_pajak ? 0 : $ppn) - $pph));

    $tglPo = $po->po_tgl ? \Carbon\Carbon::parse($po->po_tgl)->format('d M Y') : date('d M Y');
    $tglEta = $po->tgl_estimasi_datang ? \Carbon\Carbon::parse($po->tgl_estimasi_datang)->locale('id')->translatedFormat('d F Y') : null;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>PO - {{ $po->po_no }} - PT Mirasa Food Industry</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 12mm 15mm 12mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 9pt;
            color: #000000;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        /* 1. KOP SURAT HACCP */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .kop-table td {
            vertical-align: middle;
            border: none;
        }

        .kop-logo {
            width: 85px;
            text-align: center;
            vertical-align: middle;
            padding: 0 2px;
        }

        .kop-logo img {
            display: inline-block;
            margin: 0 auto;
        }

        .kop-slogan {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 5pt;
            font-weight: 800;
            color: #dc2626;
            margin-top: 2px;
            letter-spacing: 0.01em;
            text-align: center;
            white-space: nowrap;
        }

        .kop-title {
            text-align: left;
            padding-left: 5px;
        }

        .company-name {
            font-size: 13pt;
            font-weight: 800;
            color: #000000;
            letter-spacing: 0.03em;
        }

        .form-name {
            font-size: 11pt;
            font-weight: 700;
            color: #000000;
            margin-top: 3px;
            letter-spacing: 0.02em;
        }

        .kop-meta {
            width: 255px;
            text-align: right;
            vertical-align: top;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }

        .meta-table td {
            padding: 2px 3px;
            vertical-align: top;
        }

        .meta-label {
            width: 95px;
            text-align: left;
            font-weight: 600;
        }

        .meta-sep {
            width: 8px;
            text-align: center;
        }

        .meta-val {
            text-align: left;
            font-weight: 600;
        }

        .kop-divider {
            border: none;
            border-top: 2px solid #000000;
            margin: 4px 0 12px 0;
        }

        /* 2. JUDUL PURCHASE ORDER */
        .doc-title {
            text-align: center;
            font-size: 14pt;
            font-weight: 800;
            letter-spacing: 0.06em;
            margin: 0 0 12px 0;
            color: #000000;
        }

        /* 3. INFO PO & KOTAK SUPPLIER */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .info-table td {
            vertical-align: top;
            padding: 0;
        }

        .po-params-table {
            border-collapse: collapse;
            font-size: 9pt;
        }

        .po-params-table td {
            padding: 2px 4px;
        }

        .po-no-red {
            color: #dc2626;
            font-weight: 800;
            font-size: 10pt;
            font-family: 'Courier New', Courier, monospace;
        }

        .supplier-box {
            border: 1px solid #000000;
            padding: 6px 10px;
            background: #ffffff;
            font-size: 8.5pt;
            line-height: 1.35;
            min-height: 65px;
        }

        /* 4. KOTAK SHIP TO & INVOICE TO */
        .address-row-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .address-box {
            border: 1px solid #000000;
            padding: 6px 10px;
            font-size: 8.5pt;
            line-height: 1.35;
            vertical-align: top;
        }

        /* 5. TABEL ITEM PESANAN */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            margin-bottom: 0;
        }

        .items-table th {
            border: 1px solid #000000;
            background-color: #d1d5db;
            color: #000000;
            font-weight: 800;
            font-size: 8.5pt;
            padding: 5px 4px;
            text-align: center;
        }

        .items-table td {
            border-left: 1px solid #000000;
            border-right: 1px solid #000000;
            border-top: none;
            border-bottom: none;
            padding: 4px 6px;
            font-size: 8.5pt;
            vertical-align: middle;
        }

        .items-table tr.data-row td {
            border-bottom: 1px solid #e5e7eb;
        }

        .items-table tr.blank-row td {
            border-bottom: none;
            height: 18px;
        }

        /* 6. NOTE & TOTAL SECTION */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            border-top: 1px solid #000000;
            margin-bottom: 10px;
        }

        .summary-table td {
            border: 1px solid #000000;
            padding: 5px 8px;
            vertical-align: top;
            font-size: 8.5pt;
        }

        .note-cell {
            width: 62%;
            background: #ffffff;
            line-height: 1.4;
        }

        .total-box-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .total-box-table td {
            border: none;
            padding: 2px 4px;
        }

        /* 7. TERM OF PAYMENT & FRANCO BOX */
        .terms-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            margin-bottom: 12px;
            font-size: 8.5pt;
        }

        .terms-table td {
            border: 1px solid #000000;
            padding: 3px 8px;
        }

        .terms-label {
            width: 140px;
            font-weight: 700;
            border-right: none !important;
        }

        .terms-sep {
            width: 10px;
            text-align: center;
            border-left: none !important;
            border-right: none !important;
        }

        .terms-val {
            border-left: none !important;
        }

        /* 8. SIGNATURE & FOOTNOTE */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .footer-table td {
            border: none;
            vertical-align: top;
        }

        .signature-block {
            text-align: center;
            width: 220px;
            float: right;
        }

        .nb-tax {
            font-size: 8pt;
            color: #000000;
            margin-top: 15px;
        }

        .nb-tax table td {
            border: none;
            padding: 1.5px 0;
            line-height: 1.35;
        }
    </style>
</head>

<body>

    {{-- 1. KOP RESMI HACCP PT MIRASA FOOD INDUSTRY --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo" style="width: 85px; text-align: center; vertical-align: middle;">
                @if (!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" style="width: 50px; height: auto; display: inline-block; margin: 0 auto;" alt="Logo Cap Payung">
                @endif
                <div class="kop-slogan">
                    <nobr>ENAK &bull; GURIH &bull; LEZAT</nobr>
                </div>
            </td>
            <td class="kop-title">
                <div class="company-name">PT MIRASA FOOD INDUSTRY</div>
                <div class="form-name">FORM PERMINTAAN BARANG</div>
            </td>
            <td class="kop-meta">
                <table class="meta-table">
                    <tr>
                        <td class="meta-label">Nomor dokumen</td>
                        <td class="meta-sep">:</td>
                        <td class="meta-val">MFI/HACCP-04/FRM-03/050/VIII/2021</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Terbitan/Tgl</td>
                        <td class="meta-sep">:</td>
                        <td class="meta-val">19-08-2021</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Revisi</td>
                        <td class="meta-sep">:</td>
                        <td class="meta-val">0</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Halaman</td>
                        <td class="meta-sep">:</td>
                        <td class="meta-val">1</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <hr class="kop-divider">

    {{-- 2. JUDUL DOKUMEN --}}
    <div class="doc-title">PURCHASE ORDER</div>

    {{-- 3. PARAMETER PO & KOTAK SUPPLIER --}}
    <table class="info-table">
        <tr>
            {{-- Kiri: Parameter PO --}}
            <td style="width: 48%;">
                <table class="po-params-table">
                    <tr>
                        <td style="width: 65px; font-weight: 600;">Quot No</td>
                        <td style="width: 10px; text-align: center;">:</td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700;">PO No.</td>
                        <td style="text-align: center; font-weight: 700;">:</td>
                        <td><span class="po-no-red">{{ $po->po_no }}</span></td>
                    </tr>
                    <tr>
                        <td style="font-weight: 600;">Tanggal</td>
                        <td style="text-align: center;">:</td>
                        <td><strong>{{ $tglPo }}</strong></td>
                    </tr>
                </table>
            </td>

            {{-- Jarak antar kolom --}}
            <td style="width: 4%;"></td>

            {{-- Kanan: Kotak Supplier --}}
            <td style="width: 48%;">
                <div class="supplier-box">
                    <strong style="font-size: 9.5pt; text-transform: uppercase;">
                        {{ $po->supplier?->supplier_nm ?? '-' }}
                    </strong>
                    <div>{{ $po->supplier?->alamat_txt ?? '-' }}</div>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 3px; font-size: 8.5pt;">
                        <tr>
                            <td style="width: 45px; padding: 0;">Up</td>
                            <td style="width: 8px; padding: 0;">:</td>
                            <td style="padding: 0;">{{ $po->supplier?->kontak_person ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 0;">Telpon</td>
                            <td style="padding: 0;">:</td>
                            <td style="padding: 0;">{{ $po->supplier?->kontak_no ?? $po->supplier?->telepon_no ?? '-' }}
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- 4. KOTAK SHIP TO & INVOICE TO (SIDE BY SIDE) --}}
    <table class="address-row-table">
        <tr>
            <td class="address-box" style="width: 48%;">
                <strong style="text-decoration: underline;">Ship To :</strong><br>
                <strong>PT MIRASA FOOD INDUSTRY</strong><br>
                JL. Munggur No. 2 Kalangan Wetan, Ambartawang<br>
                Mungkid, Magelang, Jawa Tengah<br>
                Telp : 0293 3280554, 3280556
            </td>
            <td style="width: 4%;"></td>
            <td class="address-box" style="width: 48%;">
                <strong style="text-decoration: underline;">Invoice To :</strong><br>
                <strong>PT MIRASA FOOD INDUSTRY</strong><br>
                JL. Munggur No. 2 Kalangan Wetan, Ambartawang<br>
                Mungkid, Magelang, Jawa Tengah<br>
                Telp : 0293 3280554, 3280556<br>
                NPWP : 07.635.700.4-152.000
            </td>
        </tr>
    </table>

    {{-- 5. TABEL RINCIAN ITEM BARANG --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 32px;">No</th>
                <th style="text-align: left; padding-left: 8px;">Description</th>
                <th style="width: 70px; text-align: right; padding-right: 6px;">Qty</th>
                <th style="width: 48px;">Sat</th>
                <th style="width: 105px; text-align: right; padding-right: 6px;">Unit Price</th>
                <th style="width: 120px; text-align: right; padding-right: 8px;">Total Price</th>
            </tr>
        </thead>
        <tbody>
            @php
                $itemCount = count($po->details);
                $totalTargetRows = max(6, $itemCount);
            @endphp

            @foreach ($po->details as $idx => $d)
                @php
                    $qty = (float) $d->pesan_qty;
                    $price = (float) ($d->harga_nominal ?? 0);
                    $diskonPct = (float) ($d->diskon_persen ?? 0);
                    $diskonUnit = (float) ($d->diskon_nominal ?? 0);
                    if ($diskonUnit <= 0 && $diskonPct > 0) {
                        $diskonUnit = $price * ($diskonPct / 100);
                    }
                    $diskonRowNominal = $qty * $diskonUnit;
                    $potNom = (float) ($d->potongan_nominal ?? 0);
                    $lineTotal = (float) ($d->subtotal_netto ?? 0);
                    if ($lineTotal <= 0) {
                        $lineTotal = max(0, ($qty * max(0, $price - $diskonUnit)) - $potNom);
                        if ($lineTotal <= 0 && (float) ($d->subtotal_nominal ?? 0) > 0) {
                            $lineTotal = (float) $d->subtotal_nominal;
                        }
                    }
                    $satuan = $d->barang?->satuanDasar?->satuan_cd ?? 'PCS';
                @endphp
                <tr class="data-row">
                    <td style="text-align: center; font-weight: 600;">{{ $idx + 1 }}</td>
                    <td style="padding-left: 8px;">
                        <strong style="text-transform: uppercase;">{{ $d->barang?->barang_nm ?? '-' }}</strong>
                    </td>
                    <td style="text-align: right; padding-right: 6px; font-weight: 700;">
                        {{ number_format($qty, 0, ',', '.') }}
                    </td>
                    <td style="text-align: center; text-transform: uppercase;">
                        {{ $satuan }}
                    </td>
                    <td style="text-align: right; padding-right: 6px;">
                        <span style="float: left; font-size: 7.5pt;">Rp</span>
                        {{ number_format($price, 0, ',', '.') }}
                    </td>
                    <td style="text-align: right; padding-right: 8px; font-weight: 700;">
                        <span style="float: left; font-size: 7.5pt;">Rp</span>
                        {{ number_format($lineTotal, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach

            {{-- Baris Grid Kosong untuk menjaga tinggi tabel stabil seperti format kertas resmi --}}
            @for ($i = $itemCount; $i < $totalTargetRows; $i++)
                <tr class="blank-row">
                    <td style="text-align: center; color: #9ca3af; font-size: 7.5pt;">{{ $i + 1 }}</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    {{-- 6. NOTE & KOTAK TOTAL / PPN / GRAND TOTAL --}}
    <table class="summary-table">
        <tr>
            <td class="note-cell">
                <strong>NOTE :</strong>
                @if ($po->catatan_txt)
                    <span style="font-weight: 700; color: #000000;">{{ $po->catatan_txt }}</span>
                @elseif ($tglEta)
                    <span style="font-weight: 700; color: #000000;">*Mohon dikirim tanggal {{ $tglEta }}</span>
                @else
                    <span>-</span>
                @endif
            </td>
            <td style="width: 38%; padding: 4px 6px;">
                <table class="total-box-table">
                    @if ($totalDiskonPo > 0)
                        <tr>
                            <td style="font-weight: 700; width: 105px;">Subtotal (Bruto)</td>
                            <td style="width: 15px;">Rp</td>
                            <td style="text-align: right; font-weight: 700;">
                                {{ number_format($subtotalBruto, 0, ',', '.') }}
                            </td>
                        </tr>
                        @if ($calcDiskonItem > 0)
                            <tr>
                                <td style="font-weight: 700; color: #b91c1c;">Diskon{{ $uniformDiscPct ? ' (' . $fmtPct($uniformDiscPct) . '%)' : '' }}</td>
                                <td style="color: #b91c1c;">Rp</td>
                                <td style="text-align: right; font-weight: 700; color: #b91c1c;">
                                    - {{ number_format($calcDiskonItem, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                        @if ($calcPotongan > 0)
                            <tr>
                                <td style="font-weight: 700; color: #b91c1c;">Potongan Harga</td>
                                <td style="color: #b91c1c;">Rp</td>
                                <td style="text-align: right; font-weight: 700; color: #b91c1c;">
                                    - {{ number_format($calcPotongan, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endif
                        <tr style="border-top: 1px dashed #9ca3af;">
                            <td style="font-weight: 700; width: 105px;">Total (DPP)</td>
                            <td style="width: 15px;">Rp</td>
                            <td style="text-align: right; font-weight: 700;">
                                {{ number_format($calcDpp, 0, ',', '.') }}
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td style="font-weight: 700; width: 85px;">Total</td>
                            <td style="width: 15px;">Rp</td>
                            <td style="text-align: right; font-weight: 700;">
                                {{ number_format($calcDpp, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif
                    @if ($hasPpn)
                        <tr>
                            <td style="font-weight: 700;">PPN ({{ $fmtPct($ppnPersen) }}%)</td>
                            <td>Rp</td>
                            <td style="text-align: right; font-weight: 700;">
                                {{ number_format($ppn, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif
                    @if ($hasPph)
                        <tr>
                            <td style="font-weight: 700;">{{ $pphLabel }} ({{ $fmtPct($pphPersen) }}%)</td>
                            <td>Rp</td>
                            <td style="text-align: right; font-weight: 700;">
                                - {{ number_format($pph, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif
                    <tr style="border-top: 1px solid #000000;">
                        <td style="font-weight: 800; font-size: 9pt;">Grand Total</td>
                        <td style="font-weight: 800; font-size: 9pt;">Rp</td>
                        <td style="text-align: right; font-weight: 800; font-size: 9.5pt;">
                            {{ number_format($grandTotal, 0, ',', '.') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- 7. TERM OF PAYMENT, FRANCO, REMARK --}}
    <table class="terms-table">
        <tr>
            <td class="terms-label">Term of Payment</td>
            <td class="terms-sep">:</td>
            <td class="terms-val">
                <strong>
                    @if (!empty($po->term_of_payment))
                        {{ $po->term_of_payment }}
                    @elseif ($po->supplier?->top_hari && $po->supplier->top_hari > 0)
                        Tempo {{ $po->supplier->top_hari }} Hari (Transfer)
                    @else
                        Transfer
                    @endif
                </strong>
            </td>
        </tr>
        <tr>
            <td class="terms-label">Franco</td>
            <td class="terms-sep">:</td>
            <td class="terms-val">Franco Gudang Magelang</td>
        </tr>
        <tr>
            <td class="terms-label">Remark</td>
            <td class="terms-sep">:</td>
            <td class="terms-val">{{ $po->remark_txt ?: '-' }}</td>
        </tr>
    </table>

    {{-- 8. TANDA TANGAN & FOOTNOTE NB FAKTUR PAJAK --}}
    <table class="footer-table">
        <tr>
            {{-- Kiri: Footnote Alamat Kirim, NPWP, Faktur Pajak & Rekening Pembayaran --}}
            <td style="width: 60%; vertical-align: bottom; padding-right: 15px;">
                <div class="nb-tax" style="font-size: 8pt; line-height: 1.35; color: #000000;">
                    <div style="font-weight: 800; font-size: 8.5pt; margin-bottom: 2px;">NB.</div>
                    <div>Barang di kirim ke alamat:</div>
                    <div style="font-weight: 800; font-size: 8.5pt;">PT. MIRASA FOOD INDUSTRY</div>
                    <div>Magelang</div>
                    <div style="margin-top: 4px; font-size: 7.5pt; color: #334155; line-height: 1.35;">
                        NPWP 07.635.700.4-152.000<br>
                        BCA <strong>104-9173332</strong> a.n. PT. MIRASA FOOD INDUSTRY
                    </div>
                </div>
            </td>

            {{-- Kanan: Tanda Tangan Hormat Kami & Stempel Resmi --}}
            <td style="width: 40%; text-align: center; vertical-align: top;">
                <div style="font-size: 9pt; font-weight: 600; margin-bottom: 2px;">
                    Hormat Kami,
                </div>

                @if ($po->isApproved() || in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED']))
                    @php
                        // Prioritaskan approver yang dipilih pada PO, fallback ke approved_by / creator jika null
                        $approverUser = $po->approver;
                        if (!$approverUser && !empty($po->approver_id)) {
                            $approverUser = \App\Models\User::find($po->approver_id);
                        }
                        if (!$approverUser && !empty($po->approved_by)) {
                            $approverUser = \App\Models\User::where('name', $po->approved_by)->first();
                        }
                        $sigFilename = $approverUser?->signature_path ?: 'ttd_stempel_1.png';
                        $ttdImgPath = public_path('images/signatures/' . $sigFilename);
                        if (!file_exists($ttdImgPath)) {
                            $ttdImgPath = public_path('images/signatures/ttd_stempel_1.png');
                        }
                        $ttdBase64 = file_exists($ttdImgPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($ttdImgPath)) : '';
                        $approverDisplayName = $po->approver?->name ?? $approverUser?->name ?? (!empty($po->approved_by) ? $po->approved_by : null) ?? ($po->creator_name ?: 'Habieb Soleh Yoenanto');
                        $approvedDatePdf = $po->approved_at ? \Carbon\Carbon::parse($po->approved_at)->locale('id')->translatedFormat('d M Y') : null;
                    @endphp

                    <div style="margin: 2px auto; text-align: center; min-height: 82px;">
                        @if ($ttdBase64)
                            <img src="{{ $ttdBase64 }}" style="height: 74px; max-width: 145px; object-fit: contain; display: inline-block;">
                        @else
                            <div style="height: 74px;"></div>
                        @endif
                        <div style="margin-top: 2px;">
                            <span style="display: inline-block; border: 1.5px solid #15803d; color: #15803d; background: #f0fdf4; padding: 1px 6px; border-radius: 3px; font-size: 7pt; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase;">
                                APPROVED{{ $approvedDatePdf ? ' • ' . $approvedDatePdf : '' }}
                            </span>
                        </div>
                    </div>

                    <div style="font-size: 9.5pt; font-weight: 800; text-decoration: underline; margin-top: 2px;">
                        {{ $approverDisplayName }}
                    </div>
                    <div style="font-size: 7.5pt; color: #4b5563; font-style: italic;">
                        PT Mirasa Food Industry
                    </div>
                @else
                    <div style="height: 80px;"></div>
                    <div style="font-size: 9.5pt; font-weight: 800; text-decoration: underline; color: #64748b;">
                        {{ $po->approver?->name ?? '.......................................' }}
                    </div>
                    <div style="font-size: 7.5pt; color: #64748b;">
                        PT Mirasa Food Industry
                    </div>
                @endif
            </td>
        </tr>
    </table>

</body>

</html>