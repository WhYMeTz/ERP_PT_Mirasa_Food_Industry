{{-- resources/views/approval/so/pdf_so.blade.php : PDF resmi PO Penjualan (DomPDF) --}}
@php
    $rp     = fn ($v) => number_format((float) $v, 0, ',', '.');
    $cust   = $so->customer;
    $tglSo  = $so->so_tgl ? $so->so_tgl->translatedFormat('d F Y') : '-';
    $tglEta = $so->tgl_kirim_estimasi ? $so->tgl_kirim_estimasi->translatedFormat('d F Y') : 'Sesuai Jadwal';
    $diskon = (float) $so->diskon_total + (float) $so->potongan_nominal;
    $jmlDetail = count($so->details);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>PO Penjualan {{ $so->so_no }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; color: #111; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .b { font-weight: bold; }
        .r { text-align: right; }
        .c { text-align: center; }
        .red { color: #c0392b; }
        .kop td { padding: 0; }
        .garis { border-top: 2px solid #111; margin: 6px 0 10px; }
        .judul { text-align: center; font-size: 13pt; font-weight: bold; letter-spacing: 1px; margin: 4px 0 10px; }
        .box { border: 1px solid #111; padding: 6px 8px; }
        .items th { background: #e5e7eb; border: 1px solid #111; padding: 4px 6px; font-size: 8pt; }
        .items td { border-left: 1px solid #111; border-right: 1px solid #111; padding: 4px 6px; }
        .items tr.last td { border-bottom: 1px solid #111; }
        .items tr.blank td { height: 17px; color: #bbb; }
        .sum td { border: 1px solid #111; }
        .terms td { border: 1px solid #111; padding: 4px 6px; }
        .meta td { font-size: 7.5pt; padding: 1px 0; }
    </style>
</head>
<body>

    {{-- KOP --}}
    <table class="kop">
        <tr>
            <td style="width: 70px;">
                @if($logoUri)<img src="{{ $logoUri }}" style="height: 56px;" alt="Logo">@endif
            </td>
            <td style="vertical-align: middle;">
                <div class="b" style="font-size: 13pt; letter-spacing: 1px;">PT MIRASA FOOD INDUSTRY</div>
                <div class="b" style="font-size: 10pt;">FORM PO PENJUALAN</div>
            </td>
            <td style="width: 215px;">
                <table class="meta">
                    <tr><td class="b" style="width: 78px;">Nomor dokumen</td><td style="width: 8px;">:</td><td class="b">MFI/HACCP-04/FRM-03/050/VIII/2021</td></tr>
                    <tr><td class="b">Terbitan/Tgl</td><td>:</td><td class="b">19-08-2021</td></tr>
                    <tr><td class="b">Revisi</td><td>:</td><td class="b">0</td></tr>
                    <tr><td class="b">Halaman</td><td>:</td><td class="b">1</td></tr>
                </table>
            </td>
        </tr>
    </table>
    <div class="garis"></div>

    <div class="judul">PO PENJUALAN</div>

    {{-- NOMOR & PELANGGAN --}}
    <table>
        <tr>
            <td style="width: 52%;">
                <table>
                    <tr><td class="b" style="width: 78px;">No.</td><td style="width: 10px;">:</td><td class="b red">{{ $so->so_no }}</td></tr>
                    <tr><td class="b">Tanggal</td><td>:</td><td class="b">{{ $tglSo }}</td></tr>
                    <tr><td class="b">No. PO Cust.</td><td>:</td><td>{{ $so->customer_po_no ?: '-' }}</td></tr>
                </table>
            </td>
            <td style="width: 48%;">
                <div class="box">
                    <div class="b" style="font-size: 9.5pt; text-transform: uppercase;">{{ $cust?->customer_nm ?? 'Pelanggan Umum' }}</div>
                    <div>{{ $cust?->alamat_txt ?? $cust?->alamat ?? '-' }}</div>
                    <div>Kode : {{ $cust?->customer_cd ?? '-' }}</div>
                    <div>Telpon : {{ $cust?->telp_no ?? $cust?->kontak_no ?? '-' }}</div>
                </div>
            </td>
        </tr>
    </table>

    {{-- RINCIAN BARANG --}}
    <table class="items" style="margin-top: 12px;">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th style="text-align: left;">Description</th>
                <th style="width: 58px;" class="r">Qty</th>
                <th style="width: 52px;">Sat</th>
                <th style="width: 88px;" class="r">Unit Price</th>
                <th style="width: 100px;" class="r">Total Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach($so->details as $d)
                <tr class="{{ $loop->last && $jmlDetail >= 6 ? 'last' : '' }}">
                    <td class="c b">{{ $loop->iteration }}</td>
                    <td class="b" style="text-transform: uppercase;">{{ $d->barang?->barang_nm ?? '-' }}</td>
                    <td class="r b">{{ number_format((float) $d->pesan_qty, fmod((float) $d->pesan_qty, 1) == 0 ? 0 : 2, ',', '.') }}</td>
                    <td class="c">{{ $d->satuan ?: ($d->barang?->satuanDasar?->satuan_cd ?? '-') }}</td>
                    <td class="r">Rp {{ $rp($d->harga_satuan) }}</td>
                    <td class="r b">Rp {{ $rp($d->subtotal_tagihan) }}</td>
                </tr>
            @endforeach
            @for($i = $jmlDetail; $i < 6; $i++)
                <tr class="blank {{ $i === 5 ? 'last' : '' }}">
                    <td class="c">{{ $i + 1 }}</td><td></td><td></td><td></td><td></td><td></td>
                </tr>
            @endfor
        </tbody>
    </table>

    {{-- CATATAN & TOTAL --}}
    <table class="sum">
        <tr>
            <td style="width: 60%; padding: 5px 7px;">
                <span class="b">NOTE :</span>
                <span class="b">{{ $so->catatan_txt ?: '*Estimasi kirim: ' . $tglEta }}</span>
            </td>
            <td style="padding: 3px 7px;">
                <table>
                    <tr><td class="b" style="width: 64px;">Total</td><td style="width: 18px;">Rp</td><td class="r b">{{ $rp($so->subtotal_bruto) }}</td></tr>
                    @if($diskon > 0)
                        <tr><td class="b">Diskon</td><td>Rp</td><td class="r b">-{{ $rp($diskon) }}</td></tr>
                    @endif
                    <tr><td class="b">PPN</td><td>Rp</td><td class="r b">{{ $rp($so->ppn_nominal) }}</td></tr>
                    <tr><td class="b" style="border-top: 1px solid #111;">Grand Total</td><td class="b" style="border-top: 1px solid #111;">Rp</td><td class="r b" style="border-top: 1px solid #111;">{{ $rp($so->total_tagihan) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- SYARAT --}}
    <table class="terms" style="margin-top: 10px;">
        <tr><td class="b" style="width: 110px;">Term of Payment</td><td style="width: 10px;">:</td><td class="b">{{ $so->top_txt ?: ($cust?->top_txt ?: 'Tunai / Standar') }}</td></tr>
        <tr><td class="b">Estimasi Kirim</td><td>:</td><td>{{ $tglEta }}</td></tr>
        <tr><td class="b">Supir / Nopol</td><td>:</td><td>{{ ($so->supir_nm || $so->nopol_kendaraan) ? ($so->supir_nm ?: '-') . ' / ' . ($so->nopol_kendaraan ?: '-') : 'Belum dijadwalkan' }}</td></tr>
    </table>

    {{-- TANDA TANGAN: tanda tangan & stempel hanya muncul setelah dokumen disetujui --}}
    <table style="margin-top: 22px; page-break-inside: avoid;">
        <tr>
            <td class="c" style="width: 50%;">
                <div class="b">Pemesan,</div>
                <div style="height: 82px;"></div>
                <div class="b">( {{ $cust?->customer_nm ?? '....................' }} )</div>
            </td>
            <td class="c" style="width: 50%;">
                <div class="b">Hormat Kami,</div>
                <div style="height: 82px;">
                    @if($disetujui && $ttdDataUri)
                        <img src="{{ $ttdDataUri }}" style="height: 80px;" alt="Tanda tangan dan stempel">
                    @endif
                </div>
                <div class="b" style="text-decoration: underline;">{{ $disetujui && $namaApprover ? $namaApprover : '( .................... )' }}</div>
                <div style="font-size: 7pt; color: #555;">PT Mirasa Food Industry</div>
            </td>
        </tr>
    </table>

</body>
</html>
