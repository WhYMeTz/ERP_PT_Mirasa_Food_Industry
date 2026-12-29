{{-- Pratinjau Dokumen PO Penjualan (gaya sama dengan PO Pembelian) --}}
@php
    // Nomor dokumen & tanggal terbit resmi form PO Penjualan
    $noDokumen = 'MFI/HACCP-04/FRM-03/050/VIII/2021';
    $tglTerbit = '19-08-2021';

    $rpSo  = fn ($v) => number_format((float) $v, 0, ',', '.');
    $cust  = $so->customer;

    // Resolusi dinamis Approver & File Tanda Tangan sesuai yang meng-approve dari Portal Pimpinan
    $approverUser = null;
    $approverDisplayName = '( .................... )';
    $sigFilename = null;

    if ($isApprovedState) {
        if (!empty($so->approved_by)) {
            $approverUser = \App\Models\User::where('name', $so->approved_by)->first();
            $approverDisplayName = $approverUser?->name ?? $so->approved_by;
        }
        $sigFilename = $approverUser?->signature_path ?: 'ttd_stempel_1.png';
    }
@endphp

<style>
    #modalSoDocument { display:none !important; }
    #modalSoDocument.so-open { display:flex !important; position:fixed; inset:0; z-index:9999; align-items:center; justify-content:center; opacity:1 !important; visibility:visible !important; pointer-events:auto !important; }
    #modalSoDocument.so-open .macos-doc-modal-window { opacity:1 !important; transform:none !important; }
    #soPrintArea { display:none; }
    @media print {
        body.so-printing > *:not(#soPrintArea) { display:none !important; }
        body.so-printing #soPrintArea { display:block !important; }
        body.so-printing #soPrintArea .modal-a4-paper-sheet { box-shadow:none !important; margin:0 auto !important; transform:none !important; }
    }
</style>

<div id="modalSoDocument" class="macos-doc-modal-backdrop" role="dialog" aria-modal="true" onclick="if (event.target === this) closeSoDoc()">
    <div class="macos-doc-modal-window">
        <div class="macos-doc-modal-header">
            <div class="mac-traffic-lights">
                <button type="button" class="mac-traffic-dot red" onclick="closeSoDoc()" title="Tutup (Esc)"><span class="mac-traffic-icon">&times;</span></button>
                <button type="button" class="mac-traffic-dot yellow" onclick="closeSoDoc()" title="Minimalkan"><span class="mac-traffic-icon">&minus;</span></button>
                <button type="button" class="mac-traffic-dot green" onclick="zoomSoDoc(0)" title="Reset 100%"><span class="mac-traffic-icon">&plus;</span></button>
            </div>
            <div class="mac-window-title-center">
                <span class="mac-window-filename">{{ $so->so_no }} &mdash; Dokumen Resmi</span>
                @if($isApprovedState)
                    <span class="modal-status-chip chip-approved">✓ Sah &amp; Berstempel</span>
                @else
                    <span class="modal-status-chip chip-pending">● Draft Pengajuan</span>
                @endif
            </div>
            <div class="modal-header-actions">
                <div class="mac-segmented-control">
                    <button type="button" class="btn-mac-seg" onclick="zoomSoDoc(-10)" title="Perkecil">&minus;</button>
                    <button type="button" class="btn-mac-seg btn-mac-seg-label" id="soZoomLabel" onclick="zoomSoDoc(0)">100%</button>
                    <button type="button" class="btn-mac-seg" onclick="zoomSoDoc(10)" title="Perbesar">&plus;</button>
                </div>
                <div class="modal-tool-divider"></div>
                <button type="button" class="btn-modal-mac-action btn-mac-primary" onclick="printSoDoc()">Print / Simpan PDF</button>
            </div>
        </div>

        <div class="macos-doc-modal-body">
            <div class="modal-a4-paper-sheet" id="modalA4Paper">
                {{-- 1. KOP RESMI HACCP PT MIRASA FOOD INDUSTRY --}}
                <table class="kop-table">
                    <tr>
                        <td class="kop-logo">
                            <img src="{{ asset('images/logo.png') }}"
                                style="width: 54px; height: auto; display: block; margin: 0 auto;"
                                alt="Logo Cap Payung">
                            <div
                                style="font-size: 5.5pt; font-weight: 800; color: #dc2626; margin-top: 2px; letter-spacing: 0.02em; text-align: center;">
                                ENAK &bull; GURIH &bull; LEZAT
                            </div>
                        </td>
                        <td class="kop-title">
                            <div class="company-name">PT MIRASA FOOD INDUSTRY</div>
                            <div class="form-name">FORM PO PENJUALAN</div>
                        </td>
                        <td class="kop-meta">
                            <table class="meta-table">
                                <tr>
                                    <td class="meta-label">Nomor dokumen</td>
                                    <td class="meta-sep">:</td>
                                    <td class="meta-val">{{ $noDokumen }}</td>
                                </tr>
                                <tr>
                                    <td class="meta-label">Terbitan/Tgl</td>
                                    <td class="meta-sep">:</td>
                                    <td class="meta-val">{{ $tglTerbit }}</td>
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

                <div class="doc-title">PO PENJUALAN</div>

                <table class="info-table">
                    <tr>
                        <td style="width: 48%;">
                            <table class="po-params-table">
                                <tr><td style="width: 80px; font-weight: 700;">No.</td><td style="width: 10px;">:</td><td><span class="po-no-red">{{ $so->so_no }}</span></td></tr>
                                <tr><td style="font-weight: 600;">Tanggal</td><td>:</td><td><strong>{{ $tglSo }}</strong></td></tr>
                                <tr><td style="font-weight: 600;">No. PO Cust.</td><td>:</td><td>{{ $so->customer_po_no ?: '-' }}</td></tr>
                            </table>
                        </td>
                        <td style="width: 4%;"></td>
                        <td style="width: 48%;">
                            <div class="supplier-box">
                                <strong style="font-size: 9.5pt; text-transform: uppercase;">{{ $cust?->customer_nm ?? 'Pelanggan Umum' }}</strong>
                                <div>{{ $cust?->alamat_txt ?? $cust?->alamat ?? '-' }}</div>
                                <div>Kode : {{ $cust?->customer_cd ?? '-' }}</div>
                                <div>Telpon : {{ $cust?->telp_no ?? $cust?->kontak_no ?? '-' }}</div>
                            </div>
                        </td>
                    </tr>
                </table>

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
                        @foreach($so->details as $d)
                            <tr class="data-row">
                                <td style="text-align: center; font-weight: 700;">{{ $loop->iteration }}</td>
                                <td style="font-weight: 700; text-transform: uppercase;">{{ $d->barang?->barang_nm ?? '-' }}</td>
                                <td style="text-align: right; font-weight: 700;">{{ number_format((float) $d->pesan_qty, fmod((float) $d->pesan_qty, 1) == 0 ? 0 : 2, ',', '.') }}</td>
                                <td style="text-align: center;">{{ $d->satuan ?: ($d->barang?->satuanDasar?->satuan_cd ?? '-') }}</td>
                                <td style="text-align: right;">Rp {{ $rpSo($d->harga_satuan) }}</td>
                                <td style="text-align: right; font-weight: 700;">Rp {{ $rpSo($d->subtotal_tagihan) }}</td>
                            </tr>
                        @endforeach
                        @for($i = count($so->details); $i < 6; $i++)
                            <tr class="blank-row">
                                <td style="text-align: center; color: #cbd5e1;">{{ $i + 1 }}</td>
                                <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>

                <table class="summary-table">
                    <tr>
                        <td class="note-cell">
                            <strong>NOTE :</strong>
                            <span style="font-weight: 700;">{{ $so->catatan_txt ?: '*Estimasi kirim: ' . $tglEta }}</span>
                        </td>
                        <td style="width: 38%; padding: 4px 6px;">
                            <table class="total-box-table">
                                <tr><td style="font-weight: 700; width: 85px;">Total</td><td style="width: 15px;">Rp</td><td style="text-align: right; font-weight: 700;">{{ $rpSo($so->subtotal_bruto) }}</td></tr>
                                @if($totalDiskon > 0)
                                    <tr><td style="font-weight: 700;">Diskon</td><td>Rp</td><td style="text-align: right; font-weight: 700;">-{{ $rpSo($totalDiskon) }}</td></tr>
                                @endif
                                <tr><td style="font-weight: 700;">PPN</td><td>Rp</td><td style="text-align: right; font-weight: 700;">{{ $rpSo($so->ppn_nominal) }}</td></tr>
                                <tr style="border-top: 1px solid #000;"><td style="font-weight: 800;">Grand Total</td><td style="font-weight: 800;">Rp</td><td style="text-align: right; font-weight: 800;">{{ $rpSo($so->total_tagihan) }}</td></tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <table class="terms-table">
                    <tr><td class="terms-label">Term of Payment</td><td class="terms-sep">:</td><td class="terms-val"><strong>{{ $so->top_txt ?: ($cust?->top_txt ?: 'Tunai / Standar') }}</strong></td></tr>
                    <tr><td class="terms-label">Estimasi Kirim</td><td class="terms-sep">:</td><td class="terms-val">{{ $tglEta }}</td></tr>
                    <tr><td class="terms-label">Supir / Nopol</td><td class="terms-sep">:</td><td class="terms-val">{{ ($so->supir_nm || $so->nopol_kendaraan) ? ($so->supir_nm ?: '-') . ' / ' . ($so->nopol_kendaraan ?: '-') : 'Belum dijadwalkan' }}</td></tr>
                </table>

                {{-- 8. TANDA TANGAN & FOOTNOTE NB FAKTUR PAJAK --}}
                <table class="footer-table">
                    <tr>
                        {{-- Kiri: Footnote Alamat Kirim, NPWP, Faktur Pajak & Rekening Pembayaran --}}
                        <td style="width: 60%; vertical-align: bottom; padding-right: 15px;">
                            <div class="nb-tax"
                                style="font-size: 8.5pt; line-height: 1.35; color: #000000; margin-top: 10px;">
                                <div style="font-weight: 800; font-size: 9pt; margin-bottom: 2px;">NB.</div>
                                <div>Barang di kirim ke alamat:</div>
                                <div style="font-weight: 800; font-size: 9pt;">PT. MIRASA FOOD INDUSTRY</div>
                                <div>Magelang</div>
                                <div style="margin-top: 5px; font-size: 8pt; color: #334155; line-height: 1.35;">
                                    (NPWP 07.635.700.4-152.000)<br>
                                    BCA <strong>104-9173332</strong> a.n. PT. MIRASA FOOD INDUSTRY
                                    (NPWP 07.635.700.4-152.000)<br>
                                </div>
                            </div>
                        </td>

                        {{-- Kanan: Tanda Tangan Hormat Kami & Stempel Resmi (Dinamis Sesuai Approver) --}}
                        <td style="width: 40%; text-align: center; vertical-align: top;">
                            <div style="font-size: 9pt; font-weight: 700; margin-bottom: 2px;">
                                Hormat Kami,
                            </div>

                            @if ($isApprovedState)
                                {{-- Jika sudah diapprove: Otomatis memunculkan tanda tangan & cap stempel basah approver --}}
                                <div
                                    style="margin: 2px auto; text-align: center; height: 80px; display: flex; align-items: center; justify-content: center;">
                                    <img src="{{ asset('images/signatures/' . $sigFilename) }}"
                                        onerror="this.style.display='none'"
                                        style="height: 78px; max-width: 150px; object-fit: contain; display: inline-block;"
                                        alt="Tanda Tangan &amp; Cap Resmi">
                                </div>
                            @else
                                {{-- Jika belum diapprove: Ruang kosong 80px siap tanda tangan --}}
                                <div style="height: 80px;"></div>
                            @endif

                            <div
                                style="font-size: 9.5pt; font-weight: 800; text-decoration: underline; color: #1e3a8a; margin-top: 2px;">
                                {{ $approverDisplayName }}
                            </div>
                            <div style="font-size: 7.5pt; color: #4b5563;">
                                PT Mirasa Food Industry
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<script data-spa-run>
(function () {
    var zoom = 100;
    var modal = document.getElementById('modalSoDocument');
    var paper = modal.querySelector('.modal-a4-paper-sheet');

    window.openSoDoc  = function () { modal.classList.add('so-open'); };
    window.closeSoDoc = function () { modal.classList.remove('so-open'); };
    window.zoomSoDoc  = function (step) {
        zoom = step === 0 ? 100 : Math.min(160, Math.max(60, zoom + step));
        paper.style.zoom = zoom / 100;
        document.getElementById('soZoomLabel').textContent = zoom + '%';
    };
    window.printSoDoc = function () {
        var area = document.createElement('div');
        area.id = 'soPrintArea';
        var copy = paper.cloneNode(true);
        copy.style.zoom = 1;
        area.appendChild(copy);
        document.body.appendChild(area);
        document.body.classList.add('so-printing');
        window.addEventListener('afterprint', function () {
            area.remove();
            document.body.classList.remove('so-printing');
        }, { once: true });
        window.print();
    };
    // dibuka dari menu "Download PDF" di daftar PO (?dokumen=1)
    if (/[?&]dokumen=1\b/.test(window.location.search)) { window.openSoDoc(); }
    if (!window.soDocEscBound) {
        window.soDocEscBound = true;
        document.addEventListener('keydown', function (e) {
            var m = document.getElementById('modalSoDocument');
            if (e.key === 'Escape' && m) m.classList.remove('so-open');
        });
    }
})();
</script>
