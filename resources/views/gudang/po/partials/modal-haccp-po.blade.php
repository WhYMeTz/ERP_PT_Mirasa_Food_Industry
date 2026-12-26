{{-- MODAL POPUP PRATINJAU DOKUMEN HACCP RESMI (PURCHASE ORDER RESMI PT MIRASA) --}}
@php
    $_haccpFmtPct = fn($val) => rtrim(rtrim(number_format((float) $val, 2, ',', '.'), '0'), ',');
    $_haccpSubtotalBruto = 0;
    $_haccpDiskonItem = 0;
    $_haccpPotongan = 0;
    $_haccpTotalDiskon = 0;
    $_haccpUniformDiscPct = null;
    $_haccpDpp = 0;
    $_haccpPpn = 0;
    $_haccpPpnPersen = 0;
    $_haccpPph = 0;
    $_haccpPphPersen = 0;
    $_haccpPphLabel = 'PPh';
    $_haccpHasPpn = false;
    $_haccpHasPph = false;
    $_haccpGrandTotal = 0;

    if (isset($po) && $po) {
        $_haccpSubtotalBruto = (float) ($po->subtotal_bruto ?? 0);
        if ($_haccpSubtotalBruto <= 0) {
            foreach ($po->details ?? [] as $_d) {
                $_haccpSubtotalBruto += (float) ($_d->pesan_qty ?? 0) * (float) ($_d->harga_nominal ?? 0);
            }
        }
        $_haccpDiskonItem = (float) ($po->diskon_total ?? 0) > 0
            ? (float) $po->diskon_total
            : (float) collect($po->details ?? [])->sum(function ($d) {
                $u = (float) ($d->diskon_nominal ?? 0);
                if ($u <= 0 && (float) ($d->diskon_persen ?? 0) > 0) {
                    $u = (float) $d->harga_nominal * ((float) $d->diskon_persen / 100);
                }
                return (float) ($d->pesan_qty ?? 0) * $u;
            });
        $_haccpPotongan = (float) ($po->potongan_nominal ?? 0) > 0
            ? (float) $po->potongan_nominal
            : (float) collect($po->details ?? [])->sum(fn($d) => (float) ($d->potongan_nominal ?? 0));
        $_haccpTotalDiskon = $_haccpDiskonItem + $_haccpPotongan;

        $_haccpUniquePcts = collect($po->details ?? [])->pluck('diskon_persen')->map(fn($v) => round((float) $v, 2))->unique()->values();
        $_haccpUniformDiscPct = ($_haccpUniquePcts->count() === 1 && $_haccpUniquePcts->first() > 0) ? $_haccpUniquePcts->first() : null;

        $_haccpDpp = (float) ($po->dpp_nominal ?? 0) > 0
            ? (float) $po->dpp_nominal
            : max(0, $_haccpSubtotalBruto - $_haccpTotalDiskon);

        $_haccpPpn = (float) ($po->ppn_nominal ?? 0) > 0
            ? (float) $po->ppn_nominal
            : (float) collect($po->details ?? [])->sum(fn($d) => ($d->pajak && $d->pajak->sifat_pajak === 'POTONG') ? 0 : (float) ($d->ppn_nominal ?? 0));
        $_haccpPpnPersen = (float) ($po->ppn_persen ?? 0);

        $_haccpPph = (float) ($po->pph_nominal ?? 0);
        $_haccpPphPersen = (float) ($po->pph_persen ?? 0);
        $_haccpPphLabel = $po->pph
            ? \App\Models\Gudang\DatPoHdr::formatShortPphName((string) ($po->pph->pajak_cd ?: $po->pph->pajak_nm))
            : 'PPh';

        $_legacyPotongItem = collect($po->details ?? [])->first(fn($d) => $d->pajak && $d->pajak->sifat_pajak === 'POTONG');
        $_hasTambahItem = collect($po->details ?? [])->contains(fn($d) => $d->pajak && $d->pajak->sifat_pajak !== 'POTONG');

        if ($_haccpPph <= 0 && $_haccpPphPersen <= 0 && $_legacyPotongItem && !$_hasTambahItem) {
            $_haccpPph = (float) ($po->ppn_nominal ?? 0) > 0
                ? (float) $po->ppn_nominal
                : (float) collect($po->details ?? [])->sum(fn($d) => (float) ($d->ppn_nominal ?? 0));
            $_haccpPphPersen = (float) ($_legacyPotongItem->pajak->tarif_persen ?? $_legacyPotongItem->ppn_persen ?? 0);
            $_haccpPphLabel = \App\Models\Gudang\DatPoHdr::formatShortPphName((string) ($_legacyPotongItem->pajak->pajak_cd ?: $_legacyPotongItem->pajak->pajak_nm));
            $_haccpPpn = 0;
            $_haccpPpnPersen = 0;
        } else {
            if ($_haccpPpnPersen <= 0 && $_haccpPpn > 0) {
                $_ppnItem = collect($po->details ?? [])->first(fn($d) => ($d->pajak && $d->pajak->sifat_pajak !== 'POTONG') || ($d->ppn_tipe ?? '') === 'PPN_11');
                $_haccpPpnPersen = (float) ($_ppnItem?->pajak?->tarif_persen ?? $_ppnItem?->ppn_persen ?? 0);
                if ($_haccpPpnPersen <= 0 && $_haccpDpp > 0) {
                    $_haccpPpnPersen = round(($_haccpPpn / $_haccpDpp) * 100, 2);
                }
            }
            if ($_haccpPphPersen <= 0 && ($_haccpPph > 0 || $po->pph)) {
                $_haccpPphPersen = (float) ($po->pph?->tarif_persen ?? 0);
                if ($_haccpPphPersen <= 0 && $_haccpPph > 0 && $_haccpDpp > 0) {
                    $_haccpPphPersen = round(($_haccpPph / $_haccpDpp) * 100, 2);
                }
            }
        }

        $_haccpHasPpn = ($_haccpPpn > 0 || $_haccpPpnPersen > 0);
        $_haccpHasPph = ($_haccpPph > 0 || $_haccpPphPersen > 0);
        $_haccpGrandTotal = (float) ($po->total_tagihan ?? max(0, $_haccpDpp + ($po->is_harga_termasuk_pajak ? 0 : $_haccpPpn) - $_haccpPph));
    }
@endphp
<div id="modalHaccpPo" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.7); z-index: 10050; align-items: center; justify-content: center; padding: 1.25rem; backdrop-filter: blur(4px);">
    <div class="modal-dialog" style="background: #ffffff; border-radius: 12px; max-width: 920px; width: 100%; height: 92vh; max-height: 94vh; display: flex; flex-direction: column; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden; border: 1px solid #cbd5e1; animation: modalZoomHaccp 0.18s ease-out;">
        
        {{-- HEADER TOOLBAR MODAL --}}
        <div class="modal-header no-print" style="padding: 0.85rem 1.25rem; background: #ffffff; color: #0f172a; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #f8fafc; color: #0f172a; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.3; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span>Form Permintaan Barang (Purchase Order)</span>
                        <span id="haccpModalPoNo" style="font-family: monospace; color: #0f172a; background: #f8fafc; border: 1px solid #e2e8f0; padding: 0.1rem 0.45rem; border-radius: 4px; font-size: 0.9rem; font-weight: 800;">-</span>
                    </h3>
                    <p style="margin: 0; font-size: 0.75rem; color: #64748b;">
                        Dokumen Resmi PT Mirasa Food Industry &bull; Dok: MFI/HACCP-04/FRM-03/050/VIII/2021
                    </p>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" onclick="printHaccpDocument()" class="btn btn-secondary btn-sm" style="background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a; font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.75rem; border-radius: 6px;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak / Print</span>
                </button>
                <a id="btnHaccpDownloadPdf" href="#" target="_blank" class="btn btn-primary btn-sm" style="background: #0f172a; border: 1px solid #0f172a; color: #ffffff; font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.75rem; border-radius: 6px;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Download PDF</span>
                </a>
                <button type="button" onclick="closePoHaccpModal()" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #475569; font-size: 1.25rem; font-weight: 700; line-height: 1;" title="Tutup Popup (Esc)">
                    &times;
                </button>
            </div>
        </div>

        {{-- BODY MODAL: KERTAS DOKUMEN --}}
        <div class="modal-body" style="flex: 1; padding: 1.5rem 1.5rem 2rem 1.5rem; overflow-y: auto; background: #f8fafc; display: flex; justify-content: center; align-items: flex-start;">
            
            {{-- SPINNER LOADING --}}
            <div id="haccpLoadingSpinner" style="text-align: center; padding: 5rem 1rem; color: #475569;">
                <div style="display: inline-block; width: 40px; height: 40px; border: 3px solid #e2e8f0; border-top-color: #0f172a; border-radius: 50%; animation: spinHaccp 0.8s linear infinite;"></div>
                <p style="font-size: 0.85rem; font-weight: 600; margin-top: 1rem; color: #64748b;">Mempersiapkan lembar formulir Purchase Order...</p>
            </div>

            {{-- LEMBAR KERTAS PO MIRASA --}}
            <div id="haccpPaperSheet" class="haccp-paper-sheet" style="display: none; background: #ffffff; width: 100%; max-width: 800px; height: auto !important; min-height: auto; overflow: visible; padding: 32px 40px 40px 40px; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #cbd5e1; color: #000000; font-family: 'Helvetica', 'Arial', sans-serif; box-sizing: border-box; position: relative;">
                
                {{-- 1. KOP SURAT HACCP --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px;">
                    <tr>
                        <td style="width: 85px; vertical-align: middle; text-align: center; padding: 2px 4px; overflow: visible;">
                            <img src="{{ asset('images/logo-cap-payung.jpg') }}" style="height: 60px; width: auto; max-width: 100%; object-fit: contain; display: block; margin: 0 auto;" alt="Logo Cap Payung">
                            <div style="font-family: Arial, Helvetica, sans-serif; font-size: 5pt; font-weight: 800; color: #dc2626; margin-top: 2px; letter-spacing: 0.01em; text-align: center; white-space: nowrap;">
                                <nobr>ENAK &bull; GURIH &bull; LEZAT</nobr>
                            </div>
                        </td>
                        <td style="vertical-align: middle; padding-left: 5px;">
                            <div style="font-size: 13pt; font-weight: 800; color: #000000; letter-spacing: 0.03em;">PT MIRASA FOOD INDUSTRY</div>
                            <div style="font-size: 11pt; font-weight: 700; color: #000000; margin-top: 3px;">FORM PERMINTAAN BARANG</div>
                        </td>
                        <td style="width: 255px; vertical-align: top;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 8pt;">
                                <tr>
                                    <td style="width: 95px; font-weight: 600; padding: 2px 3px;">Nomor dokumen</td>
                                    <td style="width: 8px; text-align: center; padding: 2px 3px;">:</td>
                                    <td style="font-weight: 600; padding: 2px 3px;">MFI/HACCP-04/FRM-03/050/VIII/2021</td>
                                </tr>
                                <tr>
                                    <td style="font-weight: 600; padding: 2px 3px;">Terbitan/Tgl</td>
                                    <td style="text-align: center; padding: 2px 3px;">:</td>
                                    <td style="font-weight: 600; padding: 2px 3px;">19-08-2021</td>
                                </tr>
                                <tr>
                                    <td style="font-weight: 600; padding: 2px 3px;">Revisi</td>
                                    <td style="text-align: center; padding: 2px 3px;">:</td>
                                    <td style="font-weight: 600; padding: 2px 3px;">0</td>
                                </tr>
                                <tr>
                                    <td style="font-weight: 600; padding: 2px 3px;">Halaman</td>
                                    <td style="text-align: center; padding: 2px 3px;">:</td>
                                    <td style="font-weight: 600; padding: 2px 3px;">1</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <hr style="border: none; border-top: 2px solid #000000; margin: 4px 0 12px 0;">

                {{-- 2. JUDUL DOKUMEN --}}
                <div style="text-align: center; font-size: 14pt; font-weight: 800; letter-spacing: 0.06em; margin-bottom: 12px; color: #000000;">
                    PURCHASE ORDER
                </div>

                {{-- 3. PARAMETER PO & KOTAK SUPPLIER --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
                    <tr>
                        <td style="width: 48%; vertical-align: top;">
                            <table style="border-collapse: collapse; font-size: 9pt;">
                                <tr>
                                    <td style="width: 65px; font-weight: 600; padding: 2px 4px;">Quot No</td>
                                    <td style="width: 10px; text-align: center; padding: 2px 4px;">:</td>
                                    <td style="padding: 2px 4px;">-</td>
                                </tr>
                                <tr>
                                    <td style="font-weight: 700; padding: 2px 4px;">PO No.</td>
                                    <td style="text-align: center; font-weight: 700; padding: 2px 4px;">:</td>
                                    <td style="padding: 2px 4px;">
                                        <span id="haccpSheetPoNo" style="color: #dc2626; font-weight: 800; font-size: 10pt; font-family: 'Courier New', Courier, monospace;">-</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-weight: 600; padding: 2px 4px;">Tanggal</td>
                                    <td style="text-align: center; padding: 2px 4px;">:</td>
                                    <td style="padding: 2px 4px; font-weight: 700;" id="haccpSheetTgl">-</td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 4%;"></td>
                        <td style="width: 48%; vertical-align: top;">
                            <div style="border: 1px solid #000000; padding: 6px 10px; background: #ffffff; font-size: 8.5pt; line-height: 1.35; min-height: 65px;">
                                <strong id="haccpSheetSupplierNm" style="font-size: 9.5pt; text-transform: uppercase;">-</strong>
                                <div id="haccpSheetSupplierAlamat">-</div>
                                <table style="width: 100%; border-collapse: collapse; margin-top: 3px; font-size: 8.5pt;">
                                    <tr>
                                        <td style="width: 45px; padding: 0;">Up</td>
                                        <td style="width: 8px; padding: 0;">:</td>
                                        <td style="padding: 0;" id="haccpSheetSupplierUp">-</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 0;">Telpon</td>
                                        <td style="padding: 0;">:</td>
                                        <td style="padding: 0;" id="haccpSheetSupplierTelp">-</td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                    </tr>
                </table>

                {{-- 4. KOTAK SHIP TO & INVOICE TO --}}
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
                    <tr>
                        <td style="width: 48%; border: 1px solid #000000; padding: 6px 10px; font-size: 8.5pt; line-height: 1.35; vertical-align: top;">
                            <strong style="text-decoration: underline;">Ship To :</strong><br>
                            <strong>PT MIRASA FOOD INDUSTRY</strong><br>
                            JL. Munggur No. 2 Kalangan Wetan, Ambartawang<br>
                            Mungkid, Magelang, Jawa Tengah<br>
                            Telp : 0293 3280554, 3280556
                        </td>
                        <td style="width: 4%;"></td>
                        <td style="width: 48%; border: 1px solid #000000; padding: 6px 10px; font-size: 8.5pt; line-height: 1.35; vertical-align: top;">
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
                <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; margin-bottom: 0;">
                    <thead>
                        <tr style="background-color: #d1d5db; color: #000000; font-size: 8.5pt;">
                            <th style="width: 32px; border: 1px solid #000000; padding: 5px 4px; text-align: center;">No</th>
                            <th style="border: 1px solid #000000; padding: 5px 8px; text-align: left;">Description</th>
                            <th style="width: 70px; border: 1px solid #000000; padding: 5px 6px; text-align: right;">Qty</th>
                            <th style="width: 48px; border: 1px solid #000000; padding: 5px 4px; text-align: center;">Sat</th>
                            <th style="width: 105px; border: 1px solid #000000; padding: 5px 6px; text-align: right;">Unit Price</th>
                            <th style="width: 120px; border: 1px solid #000000; padding: 5px 8px; text-align: right;">Total Price</th>
                        </tr>
                    </thead>
                    <tbody id="haccpSheetItemsBody">
                        {{-- Diisi secara dinamis via JS --}}
                    </tbody>
                </table>

                {{-- 6. NOTE & TOTAL SECTION --}}
                <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; border-top: 1px solid #000000; margin-bottom: 10px;">
                    <tr>
                        <td style="width: 62%; border: 1px solid #000000; padding: 5px 8px; vertical-align: top; font-size: 8.5pt; line-height: 1.4;">
                            <strong>NOTE :</strong>
                            <span id="haccpSheetNoteEta" style="font-weight: 700; color: #000000;">*Mohon dikirim sesuai tanggal estimasi</span>
                            <div id="haccpSheetCatatan" style="margin-top: 2px; font-size: 8pt; color: #374151;"></div>
                        </td>
                        <td style="width: 38%; border: 1px solid #000000; padding: 4px 6px; vertical-align: top; font-size: 8.5pt;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt;">
                                <tr id="haccpSheetBrutoRow" style="{{ $_haccpTotalDiskon > 0 ? '' : 'display: none;' }}">
                                    <td style="font-weight: 700; width: 105px; padding: 2px 4px;">Subtotal (Bruto)</td>
                                    <td style="width: 15px; padding: 2px 4px;">Rp</td>
                                    <td style="text-align: right; font-weight: 700; padding: 2px 4px;" id="haccpSheetBruto">{{ isset($po) && $po ? number_format($_haccpSubtotalBruto, 0, ',', '.') : '0' }}</td>
                                </tr>
                                <tr id="haccpSheetDiskonRow" style="{{ $_haccpDiskonItem > 0 ? '' : 'display: none;' }}">
                                    <td style="font-weight: 700; color: #b91c1c; padding: 2px 4px;" id="haccpSheetDiskonLabel">{{ $_haccpUniformDiscPct ? 'Diskon (' . $_haccpFmtPct($_haccpUniformDiscPct) . '%)' : 'Diskon' }}</td>
                                    <td style="color: #b91c1c; padding: 2px 4px;">Rp</td>
                                    <td style="text-align: right; font-weight: 700; color: #b91c1c; padding: 2px 4px;" id="haccpSheetDiskon">{{ $_haccpDiskonItem > 0 ? '- ' . number_format($_haccpDiskonItem, 0, ',', '.') : '0' }}</td>
                                </tr>
                                <tr id="haccpSheetPotonganRow" style="{{ $_haccpPotongan > 0 ? '' : 'display: none;' }}">
                                    <td style="font-weight: 700; color: #b91c1c; padding: 2px 4px;">Potongan Harga</td>
                                    <td style="color: #b91c1c; padding: 2px 4px;">Rp</td>
                                    <td style="text-align: right; font-weight: 700; color: #b91c1c; padding: 2px 4px;" id="haccpSheetPotongan">{{ $_haccpPotongan > 0 ? '- ' . number_format($_haccpPotongan, 0, ',', '.') : '0' }}</td>
                                </tr>
                                <tr id="haccpSheetDppRow" style="{{ $_haccpTotalDiskon > 0 ? 'border-top: 1px dashed #9ca3af;' : '' }}">
                                    <td style="font-weight: 700; width: 105px; padding: 2px 4px;" id="haccpSheetSubtotalLabel">{{ $_haccpTotalDiskon > 0 ? 'Total (DPP)' : 'Total' }}</td>
                                    <td style="width: 15px; padding: 2px 4px;">Rp</td>
                                    <td style="text-align: right; font-weight: 700; padding: 2px 4px;" id="haccpSheetSubtotal">{{ isset($po) && $po ? number_format($_haccpDpp, 0, ',', '.') : '0' }}</td>
                                </tr>
                                <tr id="haccpSheetPpnRow" style="{{ $_haccpHasPpn ? '' : 'display: none;' }}">
                                    <td style="font-weight: 700; padding: 2px 4px;" id="haccpSheetPpnLabel">{{ $_haccpHasPpn ? 'PPN (' . $_haccpFmtPct($_haccpPpnPersen) . '%)' : 'PPN' }}</td>
                                    <td style="padding: 2px 4px;">Rp</td>
                                    <td style="text-align: right; font-weight: 700; padding: 2px 4px;" id="haccpSheetPpn">{{ $_haccpHasPpn ? number_format($_haccpPpn, 0, ',', '.') : '0' }}</td>
                                </tr>
                                <tr id="haccpSheetPphRow" style="{{ $_haccpHasPph ? '' : 'display: none;' }}">
                                    <td style="font-weight: 700; padding: 2px 4px;" id="haccpSheetPphLabel">{{ $_haccpHasPph ? $_haccpPphLabel . ' (' . $_haccpFmtPct($_haccpPphPersen) . '%)' : 'PPh' }}</td>
                                    <td style="padding: 2px 4px;">Rp</td>
                                    <td style="text-align: right; font-weight: 700; padding: 2px 4px;" id="haccpSheetPph">{{ $_haccpHasPph ? '- ' . number_format($_haccpPph, 0, ',', '.') : '0' }}</td>
                                </tr>
                                <tr style="border-top: 1px solid #000000;">
                                    <td style="font-weight: 800; font-size: 9pt; padding: 2px 4px;">Grand Total</td>
                                    <td style="font-weight: 800; font-size: 9pt; padding: 2px 4px;">Rp</td>
                                    <td style="text-align: right; font-weight: 800; font-size: 9.5pt; padding: 2px 4px;" id="haccpSheetGrandTotal">{{ isset($po) && $po ? number_format($_haccpGrandTotal, 0, ',', '.') : '0' }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                {{-- 7. TERM OF PAYMENT & FRANCO BOX --}}
                <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; margin-bottom: 12px; font-size: 8.5pt;">
                    <tr>
                        <td style="width: 140px; font-weight: 700; border: 1px solid #000000; padding: 3px 8px;">Term of Payment</td>
                        <td style="width: 10px; text-align: center; border: 1px solid #000000; padding: 3px 2px;">:</td>
                        <td style="border: 1px solid #000000; padding: 3px 8px;" id="haccpSheetTop">Transfer</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; border: 1px solid #000000; padding: 3px 8px;">Franco</td>
                        <td style="text-align: center; border: 1px solid #000000; padding: 3px 2px;">:</td>
                        <td style="border: 1px solid #000000; padding: 3px 8px;">Franco Gudang Magelang</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; border: 1px solid #000000; padding: 3px 8px;">Remark</td>
                        <td style="text-align: center; border: 1px solid #000000; padding: 3px 2px;">:</td>
                        <td style="border: 1px solid #000000; padding: 3px 8px;" id="haccpSheetRemark">-</td>
                    </tr>
                </table>

                {{-- 8. TANDA TANGAN & FOOTNOTE NB FAKTUR PAJAK --}}
                <table style="width: 100%; border-collapse: collapse; margin-top: 6px;">
                    <tr>
                        <td style="width: 60%; vertical-align: bottom;">
                            <div style="font-size: 8pt; line-height: 1.35; color: #000000; margin-top: 15px;">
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
                        <td style="width: 40%; text-align: center; vertical-align: top;">
                            <div style="font-size: 9pt; font-weight: 600; margin-bottom: 4px;">Hormat Kami,</div>
                            <div id="haccpSheetStampArea" style="min-height: 82px; display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 2px auto;"></div>
                            <div style="font-size: 9.5pt; font-weight: 800; text-decoration: underline; margin-top: 4px;" id="haccpSheetApprover">
                                -
                            </div>
                            <div style="font-size: 7.5pt; color: #4b5563;">PT Mirasa Food Industry</div>
                        </td>
                    </tr>
                </table>

            </div>
        </div>

        {{-- FOOTER MODAL --}}
        <div class="modal-footer no-print" style="padding: 0.75rem 1.25rem; background: #ffffff; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closePoHaccpModal()" style="background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155; font-weight: 600; padding: 0.4rem 0.9rem; border-radius: 6px;">
                Tutup Dokumen
            </button>
        </div>
    </div>
</div>

<style>
#haccpPrintRoot {
    display: none;
}
.haccp-paper-sheet,
#haccpPaperSheet {
    height: auto !important;
    min-height: auto;
    overflow: visible;
}
@keyframes spinHaccp {
    to { transform: rotate(360deg); }
}
@keyframes modalZoomHaccp {
    from {
        opacity: 0;
        transform: scale(0.97);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}
@media print {
    @page {
        size: A4 portrait;
        margin: 8mm 10mm;
    }

    body.printing-haccp-modal {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        min-height: 0 !important;
        height: auto !important;
        overflow: visible !important;
        display: block !important;
    }

    body.printing-haccp-modal > *:not(#haccpPrintRoot) {
        display: none !important;
    }

    body.printing-haccp-modal #haccpPrintRoot {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    #haccpPrintRoot #haccpPaperSheet {
        display: block !important;
        position: static !important;
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        margin: 0 !important;
        padding: 4mm 6mm !important;
        border: none !important;
        box-shadow: none !important;
        background: #ffffff !important;
        overflow: visible !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #haccpPrintRoot #haccpPaperSheet hr {
        margin: 3px 0 8px 0 !important;
    }

    #haccpPrintRoot #haccpPaperSheet img {
        max-height: none !important;
        overflow: visible !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>
