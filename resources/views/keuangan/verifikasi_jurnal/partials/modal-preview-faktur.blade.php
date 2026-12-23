{{-- Modal Review & Posting Jurnal Faktur Pembelian --}}
<div id="modalPreviewFaktur" class="vj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalPreviewFakturTitle">
    <div class="vj-modal-dialog vj-modal-lg">
        <div class="vj-modal-header">
            <div>
                <h3 id="modalPreviewFakturTitle" class="vj-modal-title">Review &amp; Posting Jurnal Faktur Pembelian</h3>
                <p id="previewFakturSubtitle" class="vj-modal-subtitle">Memuat pratinjau ayat jurnal...</p>
            </div>
            <button type="button" class="vj-modal-close" onclick="closeFakturPreviewModal()" aria-label="Tutup modal">&times;</button>
        </div>

        <div class="vj-modal-body">
            <div id="previewFakturLoading" class="vj-modal-loading">
                Memuat pratinjau jurnal faktur pembelian...
            </div>

            <div id="previewFakturError" class="vj-modal-error vj-hidden"></div>

            <div id="previewFakturContent" class="vj-hidden">
                <div class="vj-faktur-meta-grid">
                    <div>
                        <span class="vj-faktur-meta-label">No. Dokumen</span>
                        <strong id="pf_hutang_no" class="vj-faktur-meta-val font-mono">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Supplier</span>
                        <strong id="pf_supplier_nm" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. PO</span>
                        <strong id="pf_po_no" class="vj-faktur-meta-val font-mono">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. GRN</span>
                        <strong id="pf_grn_nos" class="vj-faktur-meta-val font-mono">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. Surat Jalan</span>
                        <strong id="pf_surat_jalan" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. Faktur Supplier</span>
                        <strong id="pf_faktur_supplier" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. Faktur Pajak</span>
                        <strong id="pf_faktur_pajak" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Tgl Tagihan</span>
                        <strong id="pf_tgl_tagihan" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Tgl Jatuh Tempo</span>
                        <strong id="pf_tgl_jatuh_tempo" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div id="pf_lampiran_wrap">
                        <span class="vj-faktur-meta-label">Lampiran</span>
                        <a id="pf_lampiran_link" href="#" target="_blank" rel="noopener" class="vj-btn vj-btn-secondary vj-btn-sm vj-hidden">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                            </svg>
                            <span>Lihat Lampiran</span>
                        </a>
                        <span id="pf_lampiran_empty" class="vj-faktur-meta-sub">Tidak ada lampiran</span>
                    </div>
                </div>

                {{-- Strip Ringkasan Komponen Biaya --}}
                <div class="vj-faktur-cost-strip">
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">DPP / Bruto</span>
                        <strong id="pf_comp_dpp" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">PPN</span>
                        <strong id="pf_comp_ppn" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">PPh</span>
                        <strong id="pf_comp_pph" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">Ongkir</span>
                        <strong id="pf_comp_ongkir" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item">
                        <span class="vj-cost-label">DP / Retur</span>
                        <strong id="pf_comp_dp_retur" class="vj-cost-val">Rp 0</strong>
                    </div>
                    <div class="vj-cost-item vj-cost-item-total">
                        <span class="vj-cost-label">Total Tagihan</span>
                        <strong id="pf_total_tagihan" class="vj-cost-val">Rp 0</strong>
                    </div>
                </div>

                {{-- Tab Switcher Ringan: Entri Jurnal vs Rincian Barang --}}
                <div class="vj-modal-tabs" role="tablist">
                    <button type="button"
                            id="pf_tab_jurnal"
                            class="vj-modal-tab-btn active"
                            role="tab"
                            aria-selected="true"
                            onclick="switchFakturPreviewTab('jurnal')">
                        <span>Entri Jurnal</span>
                        <span id="pf_count_jurnal" class="vj-modal-tab-badge">0</span>
                    </button>
                    <button type="button"
                            id="pf_tab_items"
                            class="vj-modal-tab-btn"
                            role="tab"
                            aria-selected="false"
                            onclick="switchFakturPreviewTab('items')">
                        <span>Rincian Barang</span>
                        <span id="pf_count_items" class="vj-modal-tab-badge">0</span>
                    </button>
                </div>

                {{-- Panel 1: Entri Jurnal --}}
                <div id="pf_panel_jurnal">
                    <div class="vj-faktur-date-row">
                        <label for="pf_tgl_jurnal" class="vj-filter-label">Tanggal Jurnal Umum</label>
                        <input type="date" id="pf_tgl_jurnal" class="vj-filter-input vj-faktur-date-input">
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
                            <tbody id="pf_lines_tbody"></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-right">Total Debet / Kredit:</td>
                                    <td id="pf_total_debet" class="text-right">Rp 0</td>
                                    <td id="pf_total_kredit" class="text-right">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="vj-preview-toolbar">
                        <button type="button" id="btnAddFakturLine" class="vj-btn vj-btn-secondary vj-btn-sm" onclick="addFakturPreviewLine()">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Baris Penyesuaian</span>
                        </button>

                        <div id="pf_balance_status" class="vj-balance-checker">
                            <span class="vj-balance-dot"></span>
                            <span class="vj-balance-text">SEIMBANG (Rp 0)</span>
                        </div>
                    </div>
                </div>

                {{-- Panel 2: Rincian Barang Faktur --}}
                <div id="pf_panel_items" class="vj-hidden">
                    <div class="vj-table-scroll">
                        <table class="vj-preview-table">
                            <thead>
                                <tr>
                                    <th class="text-center vj-pf-col-no">No</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th>No. GRN</th>
                                    <th class="text-center">Qty &amp; Satuan</th>
                                    <th class="text-right">Harga Satuan</th>
                                    <th class="text-right">Subtotal (Rp)</th>
                                </tr>
                            </thead>
                            <tbody id="pf_items_tbody">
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
                <a id="btnEditFakturDraft" href="#" class="vj-btn vj-btn-secondary vj-hidden">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Edit Faktur Draft</span>
                </a>
            </div>
            <div class="vj-modal-footer-right">
                <button type="button" class="vj-btn vj-btn-secondary" onclick="closeFakturPreviewModal()">Batal</button>
                <button type="button" id="btnSubmitFakturVerify" class="vj-btn vj-btn-primary" onclick="submitFakturVerification()">
                    Konfirmasi &amp; Posting Jurnal
                </button>
            </div>
        </div>
    </div>
</div>
