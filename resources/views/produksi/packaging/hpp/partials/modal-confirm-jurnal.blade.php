{{-- Modal Konfirmasi & Preview Jurnal Otomatis HPP FG --}}
<div id="modalConfirmJurnalHppFg" class="hpp-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalConfirmJurnalHppFgTitle">
    <div class="hpp-modal-dialog">
        <div class="hpp-modal-header">
            <div>
                <h3 id="modalConfirmJurnalHppFgTitle" class="hpp-modal-title">Konfirmasi Finalisasi &amp; Preview Jurnal HPP FG</h3>
                <p class="hpp-modal-subtitle">Periksa ringkasan dokumen pengemasan dan entri jurnal akuntansi otomatis sebelum menerbitkan jurnal.</p>
            </div>
            <button type="button" id="btnCloseModalHppFg" class="hpp-modal-close" aria-label="Tutup">&times;</button>
        </div>

        <div class="hpp-modal-body">
            <div id="modalFgDocTabsWrap" class="hpp-modal-doc-tabs-wrap" style="display: none;">
                <div id="modalFgDocTabs" class="hpp-modal-doc-tabs" role="tablist" aria-label="Pilih Dokumen Pengemasan"></div>
            </div>

            <div class="hpp-modal-summary">
                <div class="hpp-modal-summary-item">
                    <span class="hpp-modal-summary-label">No. Dokumen Kemas</span>
                    <span class="hpp-modal-summary-value" id="modalFgPackNo">-</span>
                </div>
                <div class="hpp-modal-summary-item">
                    <span class="hpp-modal-summary-label">Produk Jadi (FG)</span>
                    <span class="hpp-modal-summary-value" id="modalFgProdukNm">-</span>
                </div>
                <div class="hpp-modal-summary-item">
                    <span class="hpp-modal-summary-label">Tanggal Pelaksanaan</span>
                    <span class="hpp-modal-summary-value" id="modalFgTanggal">-</span>
                </div>
                <div class="hpp-modal-summary-item">
                    <span class="hpp-modal-summary-label">Total HPP FG</span>
                    <span class="hpp-modal-summary-value" id="modalFgTotalHpp">Rp 0</span>
                </div>
                <div class="hpp-modal-summary-item hpp-modal-summary-full">
                    <span class="hpp-modal-summary-label">Keterangan Jurnal</span>
                    <span class="hpp-modal-summary-value hpp-modal-summary-ket" id="modalFgKeteranganJurnal">-</span>
                </div>
            </div>

            <div id="modalFgQuotaWarning" class="hpp-modal-warning" style="display: none;"></div>

            <div>
                <div class="hpp-modal-section-label">Preview Entri Jurnal Otomatis (HPP_FG)</div>
                <div class="hpp-modal-table-wrap">
                    <table class="hpp-modal-table">
                        <thead>
                            <tr>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th>Keterangan</th>
                                <th class="text-right">Debet</th>
                                <th class="text-right">Kredit</th>
                            </tr>
                        </thead>
                        <tbody id="modalFgJurnalBody"></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">
                                    <span>Total Jurnal</span>
                                    <span id="modalFgBalanceBadge" class="hpp-modal-badge-balanced">Balanced</span>
                                </td>
                                <td class="text-right" id="modalFgTotalDebet">Rp 0</td>
                                <td class="text-right" id="modalFgTotalKredit">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div id="modalFgNotesBox" class="hpp-modal-notes">
                <ul id="modalFgNotesList">
                    <li>1 Jurnal HPP_FG terpisah akan diterbitkan otomatis untuk setiap dokumen pengemasan.</li>
                </ul>
            </div>
        </div>

        <div class="hpp-modal-footer">
            <button type="button" id="btnCancelModalHppFg" class="hpp-modal-btn-secondary">Periksa Kembali</button>
            <button type="button" id="btnConfirmModalHppFg" class="hpp-modal-btn-primary">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Ya, Simpan &amp; Terbitkan Jurnal</span>
            </button>
        </div>
    </div>
</div>
