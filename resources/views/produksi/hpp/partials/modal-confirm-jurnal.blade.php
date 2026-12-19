{{-- Modal Konfirmasi & Preview Jurnal Otomatis HPP WIP --}}
<div id="modalConfirmJurnalHppWip" class="hpp-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalConfirmJurnalHppWipTitle">
    <div class="hpp-modal-dialog">
        <div class="hpp-modal-header">
            <div>
                <h3 id="modalConfirmJurnalHppWipTitle" class="hpp-modal-title">Konfirmasi Finalisasi &amp; Preview Jurnal HPP WIP</h3>
                <p class="hpp-modal-subtitle">Periksa ringkasan dokumen dan entri jurnal akuntansi otomatis sebelum menerbitkan jurnal.</p>
            </div>
            <button type="button" id="btnCloseModalHppWip" class="hpp-modal-close" aria-label="Tutup">&times;</button>
        </div>

        <div class="hpp-modal-body">
            <div class="hpp-modal-summary">
                <div class="hpp-modal-summary-item">
                    <span class="hpp-modal-summary-label">No. Dokumen SPK</span>
                    <span class="hpp-modal-summary-value" id="modalWipProduksiNo">-</span>
                </div>
                <div class="hpp-modal-summary-item">
                    <span class="hpp-modal-summary-label">Tanggal Produksi</span>
                    <span class="hpp-modal-summary-value" id="modalWipTanggal">-</span>
                </div>
                <div class="hpp-modal-summary-item">
                    <span class="hpp-modal-summary-label">Total Biaya Produksi</span>
                    <span class="hpp-modal-summary-value" id="modalWipTotalBiaya">Rp 0</span>
                </div>
                <div class="hpp-modal-summary-item hpp-modal-summary-full">
                    <span class="hpp-modal-summary-label">Keterangan Jurnal</span>
                    <span class="hpp-modal-summary-value hpp-modal-summary-ket" id="modalWipKeteranganJurnal">-</span>
                </div>
            </div>

            <div id="modalWipAutoBalanceWarning" class="hpp-modal-warning" style="display: none;"></div>

            <div>
                <div class="hpp-modal-section-label">Preview Entri Jurnal Otomatis (HPP_WIP)</div>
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
                        <tbody id="modalWipJurnalBody"></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">
                                    <span>Total Jurnal</span>
                                    <span id="modalWipBalanceBadge" class="hpp-modal-badge-balanced">Balanced</span>
                                </td>
                                <td class="text-right" id="modalWipTotalDebet">Rp 0</td>
                                <td class="text-right" id="modalWipTotalKredit">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div id="modalWipNotesBox" class="hpp-modal-notes" style="display: none;">
                <ul id="modalWipNotesList"></ul>
            </div>
        </div>

        <div class="hpp-modal-footer">
            <button type="button" id="btnCancelModalHppWip" class="hpp-modal-btn-secondary">Periksa Kembali</button>
            <button type="button" id="btnConfirmModalHppWip" class="hpp-modal-btn-primary">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Ya, Simpan &amp; Terbitkan Jurnal</span>
            </button>
        </div>
    </div>
</div>
