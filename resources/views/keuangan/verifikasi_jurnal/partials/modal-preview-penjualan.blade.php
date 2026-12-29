{{-- Modal Preview & Verifikasi Jurnal Faktur Penjualan --}}
<div id="modalPreviewPenjualan" class="vj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalPreviewPenjualanTitle">
    <div class="vj-modal-dialog vj-modal-lg">
        <div class="vj-modal-header">
            <div>
                <h3 id="modalPreviewPenjualanTitle" class="vj-modal-title">Preview &amp; Verifikasi Jurnal Faktur Penjualan</h3>
                <p id="previewPenjualanSubtitle" class="vj-modal-subtitle">Memuat pratinjau ayat jurnal...</p>
            </div>
            <button type="button" class="vj-modal-close" onclick="closePenjualanPreviewModal()" aria-label="Tutup modal">&times;</button>
        </div>

        <div class="vj-modal-body">
            <div id="previewPenjualanLoading" class="vj-modal-loading">
                Memuat pratinjau jurnal faktur penjualan...
            </div>

            <div id="previewPenjualanError" class="vj-modal-error vj-hidden"></div>

            <div id="previewPenjualanContent" class="vj-hidden">
                <div class="vj-faktur-meta-grid">
                    <div>
                        <span class="vj-faktur-meta-label">No. Faktur</span>
                        <strong id="pp_faktur_no" class="vj-faktur-meta-val font-mono">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Customer</span>
                        <strong id="pp_customer_nm" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. SO</span>
                        <strong id="pp_so_no" class="vj-faktur-meta-val font-mono">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">PO Customer</span>
                        <strong id="pp_customer_po_no" class="vj-faktur-meta-val font-mono">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. Surat Jalan</span>
                        <strong id="pp_pengeluaran_no" class="vj-faktur-meta-val font-mono">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Tgl Faktur</span>
                        <strong id="pp_faktur_tgl" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Tgl Jatuh Tempo</span>
                        <strong id="pp_tgl_jatuh_tempo" class="vj-faktur-meta-val">-</strong>
                    </div>
                </div>

                {{-- Strip Ringkasan Komponen Nilai --}}
                <div class="vj-faktur-cost-strip">
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">Bruto</span>
                        <strong id="pp_comp_bruto" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">Diskon / Potongan</span>
                        <strong id="pp_comp_diskon" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">DPP</span>
                        <strong id="pp_comp_dpp" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">PPN Keluaran</span>
                        <strong id="pp_comp_ppn" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">HPP FG</span>
                        <strong id="pp_comp_hpp" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item vj-cost-item-total">
                        <span class="vj-cost-label">Total Tagihan</span>
                        <strong id="pp_total_tagihan" class="vj-cost-val">Rp 0</strong>
                    </div>
                </div>

                {{-- Tab Switcher: Entri Jurnal vs Rincian Barang --}}
                <div class="vj-modal-tabs" role="tablist">
                    <button type="button"
                            id="pp_tab_jurnal"
                            class="vj-modal-tab-btn active"
                            role="tab"
                            aria-selected="true"
                            onclick="switchPenjualanPreviewTab('jurnal')">
                        <span>Entri Jurnal</span>
                        <span id="pp_count_jurnal" class="vj-modal-tab-badge">0</span>
                    </button>
                    <button type="button"
                            id="pp_tab_items"
                            class="vj-modal-tab-btn"
                            role="tab"
                            aria-selected="false"
                            onclick="switchPenjualanPreviewTab('items')">
                        <span>Rincian Barang</span>
                        <span id="pp_count_items" class="vj-modal-tab-badge">0</span>
                    </button>
                </div>

                {{-- Panel 1: Entri Jurnal --}}
                <div id="pp_panel_jurnal">
                    <div class="vj-faktur-date-row">
                        <label for="pp_tgl_jurnal" class="vj-filter-label">Tanggal Jurnal Umum</label>
                        <input type="date" id="pp_tgl_jurnal" class="vj-filter-input vj-faktur-date-input">
                    </div>

                    <div class="vj-table-scroll">
                        <table class="vj-preview-table">
                            <thead>
                                <tr>
                                    <th class="vj-pf-col-coa">Akun COA</th>
                                    <th class="vj-pf-col-ket">Keterangan</th>
                                    <th class="text-right vj-pf-col-amt">Debet (Rp)</th>
                                    <th class="text-right vj-pf-col-amt">Kredit (Rp)</th>
                                    <th class="text-center vj-pf-col-act">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="pp_lines_tbody"></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-right">Total Debet / Kredit:</td>
                                    <td id="pp_total_debet" class="text-right">Rp 0</td>
                                    <td id="pp_total_kredit" class="text-right">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="vj-preview-toolbar">
                        <button type="button" id="btnAddPenjualanLine" class="vj-btn vj-btn-secondary vj-btn-sm" onclick="addPenjualanPreviewLine()">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Baris Penyesuaian</span>
                        </button>

                        <div id="pp_balance_status" class="vj-balance-checker">
                            <span class="vj-balance-dot"></span>
                            <span class="vj-balance-text">SEIMBANG (Rp 0)</span>
                        </div>
                    </div>
                </div>

                {{-- Panel 2: Rincian Barang Faktur --}}
                <div id="pp_panel_items" class="vj-hidden">
                    <div class="vj-table-scroll">
                        <table class="vj-preview-table">
                            <thead>
                                <tr>
                                    <th class="text-center vj-pf-col-no">No</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="text-center">Qty &amp; Satuan</th>
                                    <th class="text-right">Harga Satuan</th>
                                    <th class="text-right">Diskon</th>
                                    <th class="text-right">Subtotal (Rp)</th>
                                </tr>
                            </thead>
                            <tbody id="pp_items_tbody">
                                <tr>
                                    <td colspan="7" class="text-center vj-empty-cell">Tidak ada rincian barang.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="vj-modal-footer vj-modal-footer-split">
            <div class="vj-modal-footer-left">
                <a id="btnDetailPenjualanFaktur" href="#" class="vj-btn vj-btn-secondary vj-hidden">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <span>Lihat Faktur</span>
                </a>
            </div>
            <div class="vj-modal-footer-right">
                <button type="button" class="vj-btn vj-btn-secondary" onclick="closePenjualanPreviewModal()">Batal</button>
                <button type="button" id="btnSubmitPenjualanVerify" class="vj-btn vj-btn-primary" onclick="submitPenjualanVerification()">
                    Konfirmasi &amp; Posting Jurnal
                </button>
            </div>
        </div>
    </div>
</div>
