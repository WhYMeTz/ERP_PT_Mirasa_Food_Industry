{{-- Modal Pengembalian Barang Pinjaman Lintas Entitas --}}
<div id="modalReturnLoan" class="transfer-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="returnLoanModalTitle">
    <div class="transfer-modal-dialog transfer-modal-dialog-xl">
        <div class="transfer-modal-header">
            <div class="transfer-modal-icon">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                </svg>
            </div>
            <div class="return-modal-header-text">
                <h3 id="returnLoanModalTitle" class="transfer-modal-title">Pengembalian Barang Pinjaman</h3>
                <p class="transfer-modal-subtitle">
                    Dokumen Pinjaman: <span id="returnLoanDocNo" class="transfer-modal-doc-no">-</span>
                </p>
            </div>
            <button type="button" class="return-modal-close-btn" onclick="closeReturnLoanModal()" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formReturnLoan" method="POST" action="" novalidate>
            @csrf
            <div class="transfer-modal-body return-modal-body">
                <div id="returnLoanLoading" class="return-loading-box">
                    <span>Memuat data pinjaman dan stok gudang peminjam...</span>
                </div>

                <div id="returnLoanAlert" class="return-alert-box is-hidden" role="alert"></div>

                <div id="returnLoanContent" class="is-hidden">
                    <div class="return-transit-note">
                        Pengembalian barang akan dikirim dengan status <strong>IN_TRANSIT</strong>. Stok gudang peminjam langsung berkurang dan menunggu konfirmasi terima dari gudang pemilik.
                    </div>

                    {{-- Info Pinjaman Asal --}}
                    <div class="return-info-grid">
                        <div class="return-info-item">
                            <span class="return-info-label">No. Pinjaman Asal</span>
                            <strong id="returnInfoNo" class="return-info-val return-mono">-</strong>
                        </div>
                        <div class="return-info-item">
                            <span class="return-info-label">Rute Pengembalian</span>
                            <strong id="returnInfoRute" class="return-info-val">-</strong>
                        </div>
                        <div id="returnInfoTotalNilaiWrap" class="return-info-item">
                            <span class="return-info-label">Total Nilai Pinjaman</span>
                            <strong id="returnInfoTotalNilai" class="return-info-val return-mono">Rp 0</strong>
                        </div>
                        <div id="returnInfoSisaNilaiWrap" class="return-info-item">
                            <span class="return-info-label">Sisa Nilai Pinjaman</span>
                            <strong id="returnInfoSisaNilai" class="return-info-val return-mono return-val-highlight">Rp 0</strong>
                        </div>
                    </div>

                    {{-- Mode Pengembalian --}}
                    <div class="return-mode-section">
                        <span class="transfer-modal-label">Metode Pengembalian</span>
                        <div class="return-mode-tabs" role="radiogroup" aria-label="Metode Pengembalian">
                            <label class="return-mode-option is-active" data-mode="SAME_ITEM">
                                <input type="radio" name="return_mode" value="SAME_ITEM" checked>
                                <span class="return-mode-title">Kembalikan Barang Sama</span>
                                <span class="return-mode-desc">Mengembalikan barang dengan jenis yang sama seperti pinjaman asal</span>
                            </label>
                            <label class="return-mode-option" data-mode="DIFF_ITEM">
                                <input type="radio" name="return_mode" value="DIFF_ITEM">
                                <span class="return-mode-title">Ganti Beda Barang</span>
                                <span class="return-mode-desc">Mengembalikan dengan barang lain senilai sisa pinjaman</span>
                            </label>
                        </div>
                    </div>

                    {{-- Metadata Pengembalian --}}
                    <div class="return-meta-grid">
                        <div class="transfer-modal-field">
                            <label for="returnTransferTgl" class="transfer-modal-label">Tanggal Pengembalian</label>
                            <input type="date" id="returnTransferTgl" name="transfer_tgl" value="{{ date('Y-m-d') }}" class="return-input-control" required>
                        </div>
                        <div class="transfer-modal-field">
                            <label for="returnSuratJalan" class="transfer-modal-label">No. Surat Jalan (Opsional)</label>
                            <input type="text" id="returnSuratJalan" name="no_surat_jalan" class="return-input-control" placeholder="Contoh: SJ-RET-001" maxlength="100">
                        </div>
                        <div class="transfer-modal-field">
                            <label for="returnCatatan" class="transfer-modal-label">Catatan (Opsional)</label>
                            <input type="text" id="returnCatatan" name="catatan_txt" class="return-input-control" placeholder="Keterangan pengembalian..." maxlength="1000">
                        </div>
                    </div>

                    {{-- Mode SAME_ITEM --}}
                    <div id="returnSameItemSection" class="return-items-section">
                        <div class="return-section-header">
                            <h4 class="return-section-title">Daftar Barang Pinjaman</h4>
                            <span class="return-section-hint">Pilih batch di gudang peminjam dan isi qty yang dikembalikan</span>
                        </div>
                        <div class="return-table-wrap">
                            <table class="return-items-table">
                                <thead>
                                    <tr>
                                        <th>Barang Pinjaman</th>
                                        <th class="cell-right">Sisa Pinjaman</th>
                                        <th>Batch di Gudang Peminjam</th>
                                        <th class="cell-right">Qty Kembali</th>
                                    </tr>
                                </thead>
                                <tbody id="returnSameItemBody"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Mode DIFF_ITEM --}}
                    <div id="returnDiffItemSection" class="return-items-section is-hidden">
                        <div class="return-section-header">
                            <h4 class="return-section-title">Barang Pengganti dari Gudang Peminjam</h4>
                            <button type="button" id="btnAddDiffReturnRow" class="btn-pill-outline btn-sm-add" onclick="addDiffReturnRow()">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span>Tambah Baris</span>
                            </button>
                        </div>
                        <div class="return-table-wrap">
                            <table class="return-items-table">
                                <thead>
                                    <tr>
                                        <th>Barang &amp; Batch Tersedia</th>
                                        <th class="cell-right">Sisa Stok</th>
                                        <th id="returnDiffColHargaHead" class="cell-right">Harga Satuan</th>
                                        <th class="cell-right">Qty Kembali</th>
                                        <th id="returnDiffColSubtotalHead" class="cell-right">Subtotal</th>
                                        <th class="cell-center"></th>
                                    </tr>
                                </thead>
                                <tbody id="returnDiffItemBody"></tbody>
                            </table>
                        </div>

                        <div id="returnDiffSummaryBox" class="return-diff-summary">
                            <div class="return-diff-summary-item">
                                <span>Sisa Nilai Pinjaman:</span>
                                <strong id="returnDiffSisaPinjaman" class="return-mono">Rp 0</strong>
                            </div>
                            <div class="return-diff-summary-item">
                                <span>Total Nilai Pengembalian:</span>
                                <strong id="returnDiffTotalKembali" class="return-mono">Rp 0</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="transfer-modal-footer">
                <button type="button" onclick="closeReturnLoanModal()" class="btn-pill-outline">
                    Batal
                </button>
                <button type="submit" id="btnSubmitReturnLoan" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Kirim Pengembalian</span>
                </button>
            </div>
        </form>
    </div>
</div>
