{{-- Modal Detail Cepat Transfer Antar-Gudang --}}
<div id="modalDetailTransfer" class="transfer-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="detailTransferModalTitle">
    <div class="transfer-modal-dialog transfer-modal-dialog-xl">
        <div class="detail-modal-header">
            <div class="detail-modal-header-left">
                <div class="detail-modal-kicker">Gudang &amp; Logistik / Detail Dokumen Transfer</div>
                <div class="detail-modal-title-row">
                    <h3 id="detailTransferModalTitle" class="detail-modal-title">
                        <span id="detailModalTransferNo">-</span>
                    </h3>
                    <div id="detailModalStatusBadge"></div>
                    <div id="detailModalTypeBadge"></div>
                </div>
            </div>

            <div class="detail-modal-header-actions">
                <a id="detailModalFullScreenBtn" href="#" class="btn-pill-outline detail-btn-sm">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                    </svg>
                    <span>Layar Penuh</span>
                </a>
                <button type="button" class="detail-modal-close-btn" onclick="closeTransferDetailModal()" aria-label="Tutup modal detail">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="detail-modal-body">
            <div id="detailModalLoading" class="detail-modal-state">
                <div class="detail-modal-spinner" aria-hidden="true"></div>
                <span>Memuat detail dokumen transfer...</span>
            </div>

            <div id="detailModalError" class="detail-modal-state detail-modal-error is-hidden">
                <span id="detailModalErrorText">Gagal memuat detail dokumen transfer.</span>
            </div>

            <div id="detailModalContent" class="detail-modal-content is-hidden">
                {{-- 1. INFO DOKUMEN & RUTE GUDANG --}}
                <div class="detail-info-grid">
                    <div class="detail-info-card">
                        <div class="detail-section-label">Rute &amp; Identitas Dokumen</div>
                        <div class="detail-meta-list">
                            <div class="detail-meta-row">
                                <span class="detail-meta-key">Tanggal Mutasi</span>
                                <span id="detailValTanggal" class="detail-meta-val">-</span>
                            </div>
                            <div class="detail-meta-row">
                                <span class="detail-meta-key">Gudang Asal</span>
                                <span id="detailValGudangAsal" class="detail-meta-val">-</span>
                            </div>
                            <div class="detail-meta-row">
                                <span class="detail-meta-key">Gudang Tujuan</span>
                                <span id="detailValGudangTujuan" class="detail-meta-val">-</span>
                            </div>
                            <div id="detailRowParentPinjaman" class="detail-meta-row is-hidden">
                                <span class="detail-meta-key">Ref. Pinjaman</span>
                                <span id="detailValParentPinjaman" class="detail-meta-val">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="detail-info-card">
                        <div class="detail-section-label">Logistik &amp; Surat Jalan</div>
                        <div class="detail-meta-list">
                            <div class="detail-meta-row">
                                <span class="detail-meta-key">No. Surat Jalan</span>
                                <span id="detailValSuratJalan" class="detail-meta-val detail-mono">-</span>
                            </div>
                            <div class="detail-meta-row">
                                <span class="detail-meta-key">No. Segel</span>
                                <span id="detailValNoSegel" class="detail-meta-val detail-mono">-</span>
                            </div>
                            <div class="detail-meta-row">
                                <span class="detail-meta-key">Sopir / Nopol</span>
                                <span id="detailValArmada" class="detail-meta-val">-</span>
                            </div>
                            <div class="detail-meta-row">
                                <span class="detail-meta-key">Catatan</span>
                                <span id="detailValCatatan" class="detail-meta-val">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. PROGRES PINJAMAN (KHUSUS PINJAMAN) --}}
                <div id="detailModalLoanSection" class="detail-section-box is-hidden">
                    <div class="detail-section-head">
                        <span class="detail-section-label">Progres Pinjaman Lintas Perusahaan</span>
                        <span id="detailLoanStatusBadge"></span>
                    </div>
                    <div class="detail-loan-metrics">
                        <div id="detailLoanTotalNilaiWrap" class="detail-loan-metric">
                            <span class="detail-loan-metric-label">Total Nilai Pinjaman</span>
                            <strong id="detailLoanTotalNilai" class="detail-loan-metric-val detail-mono">Rp 0</strong>
                        </div>
                        <div id="detailLoanKembaliNilaiWrap" class="detail-loan-metric">
                            <span class="detail-loan-metric-label">Total Dikembalikan</span>
                            <strong id="detailLoanKembaliNilai" class="detail-loan-metric-val detail-mono">Rp 0</strong>
                        </div>
                        <div id="detailLoanSisaNilaiWrap" class="detail-loan-metric">
                            <span class="detail-loan-metric-label">Sisa Nilai Pinjaman</span>
                            <strong id="detailLoanSisaNilai" class="detail-loan-metric-val detail-mono">Rp 0</strong>
                        </div>
                        <div class="detail-loan-metric">
                            <span class="detail-loan-metric-label">Progres Qty</span>
                            <strong id="detailLoanQtyProgress" class="detail-loan-metric-val detail-mono">0 / 0</strong>
                        </div>
                    </div>
                </div>

                {{-- 3. TABEL ITEM TRANSFER --}}
                <div class="detail-section-box">
                    <div class="detail-section-head">
                        <span class="detail-section-label">Rincian Item Transfer</span>
                        <span id="detailItemCountLabel" class="detail-count-pill">0 item</span>
                    </div>
                    <div class="detail-table-wrap">
                        <table class="detail-items-table">
                            <thead>
                                <tr>
                                    <th class="cell-center">No</th>
                                    <th>Barang</th>
                                    <th>Batch &amp; Grade</th>
                                    <th class="cell-center">Kadaluarsa</th>
                                    <th class="cell-right">Qty Kirim</th>
                                    <th class="cell-right">Qty Terima</th>
                                    <th class="cell-right">Selisih</th>
                                    <th id="detailColReturnedHead" class="cell-right is-hidden">Dikembalikan</th>
                                </tr>
                            </thead>
                            <tbody id="detailModalItemsBody"></tbody>
                        </table>
                    </div>
                </div>

                {{-- 4. AUDIT TRAIL & RIWAYAT PENGEMBALIAN --}}
                <div class="detail-section-box">
                    <div class="detail-section-head">
                        <span class="detail-section-label">Audit Trail Dokumen</span>
                    </div>
                    <div id="detailModalAuditGrid" class="detail-audit-grid"></div>

                    <div id="detailModalReturnHistoryWrap" class="detail-return-history is-hidden">
                        <div class="detail-subsection-label">Riwayat Pengembalian Barang</div>
                        <div class="detail-table-wrap">
                            <table class="detail-items-table">
                                <thead>
                                    <tr>
                                        <th>No. Pengembalian</th>
                                        <th>Tanggal</th>
                                        <th>Mode</th>
                                        <th class="cell-right">Total Qty</th>
                                        <th id="detailReturnColNilaiHead" class="cell-right">Total Nilai</th>
                                        <th class="cell-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="detailModalReturnHistoryBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- 5. RINGKASAN JURNAL --}}
                <div id="detailModalJurnalSection" class="detail-section-box is-hidden">
                    <div class="detail-section-head">
                        <span class="detail-section-label">Ringkasan Jurnal Akuntansi</span>
                    </div>
                    <div class="detail-table-wrap">
                        <table class="detail-items-table">
                            <thead>
                                <tr>
                                    <th>No. Jurnal</th>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th id="detailJurnalColDebetHead" class="cell-right">Debet</th>
                                    <th id="detailJurnalColKreditHead" class="cell-right">Kredit</th>
                                </tr>
                            </thead>
                            <tbody id="detailModalJurnalBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="detail-modal-footer">
            <div class="detail-footer-left">
                <button type="button" onclick="closeTransferDetailModal()" class="btn-pill-outline">
                    Tutup
                </button>
                <a id="detailModalPdfBtn" href="#" target="_blank" class="btn-pill-outline is-hidden">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    <span>Cetak Surat Jalan</span>
                </a>
            </div>
            <div class="detail-footer-right">
                <button type="button" id="detailModalReturnBtn" class="btn-pill-outline is-hidden">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                    </svg>
                    <span>Kembalikan Barang</span>
                </button>
                <button type="button" id="detailModalReceiveBtn" class="btn-pill-dark is-hidden">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Konfirmasi Terima Barang</span>
                </button>
            </div>
        </div>
    </div>
</div>
