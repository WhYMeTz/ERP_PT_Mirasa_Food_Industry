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

            <div id="previewFakturError" class="vj-modal-error" style="display: none;"></div>

            <div id="previewFakturContent" style="display: none;">
                <div class="vj-faktur-meta-grid">
                    <div>
                        <span class="vj-faktur-meta-label">No. Dokumen</span>
                        <strong id="pf_hutang_no" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Supplier</span>
                        <strong id="pf_supplier_nm" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">No. PO / Faktur Supplier</span>
                        <strong id="pf_ref_doc" class="vj-faktur-meta-val">-</strong>
                    </div>
                    <div>
                        <span class="vj-faktur-meta-label">Total Tagihan</span>
                        <strong id="pf_total_tagihan" class="vj-faktur-meta-val">Rp 0</strong>
                    </div>
                    <div id="pf_lampiran_wrap">
                        <span class="vj-faktur-meta-label">Lampiran Dokumen</span>
                        <a id="pf_lampiran_link" href="#" target="_blank" rel="noopener" class="vj-btn vj-btn-secondary vj-btn-sm" style="display: none;">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                            </svg>
                            <span>Lihat Lampiran</span>
                        </a>
                        <span id="pf_lampiran_empty" class="vj-faktur-meta-sub">Tidak ada lampiran</span>
                    </div>
                </div>

                <div class="vj-faktur-date-row">
                    <label for="pf_tgl_jurnal" class="vj-filter-label">Tanggal Jurnal Umum</label>
                    <input type="date" id="pf_tgl_jurnal" class="vj-filter-input vj-faktur-date-input">
                </div>

                <div class="vj-table-scroll">
                    <table class="vj-preview-table">
                        <thead>
                            <tr>
                                <th style="width: 240px; min-width: 220px;">Akun COA</th>
                                <th style="min-width: 360px;">Keterangan</th>
                                <th class="text-right" style="width: 140px;">Debet (Rp)</th>
                                <th class="text-right" style="width: 140px;">Kredit (Rp)</th>
                                <th class="text-center" style="width: 56px;">Aksi</th>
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
        </div>

        <div class="vj-modal-footer">
            <button type="button" class="vj-btn vj-btn-secondary" onclick="closeFakturPreviewModal()">Batal</button>
            <button type="button" id="btnSubmitFakturVerify" class="vj-btn vj-btn-primary" onclick="submitFakturVerification()">
                Konfirmasi &amp; Posting Jurnal
            </button>
        </div>
    </div>
</div>
