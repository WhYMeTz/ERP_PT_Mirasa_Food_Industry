{{-- MODAL POPUP DETAIL DOKUMEN PEMAKAIAN BAHAN / BPPB (Clean Enterprise Minimalist) --}}
<div id="modalDetailPemakaian" class="modal-backdrop mac-po-backdrop" onclick="if(event.target === this) closePakaiDetailModal()" style="display: none;">
    <div class="modal-dialog mac-po-dialog" role="dialog" aria-modal="true" aria-labelledby="pakaiDetailNo">

        {{-- 1. Window Titlebar --}}
        <div class="mac-po-titlebar">
            <div class="mac-po-traffic" aria-label="Kontrol Jendela">
                <button type="button" class="mac-po-dot red" onclick="closePakaiDetailModal()" title="Tutup (Esc)">
                    <span class="mac-po-icon">&times;</span>
                </button>
                <button type="button" class="mac-po-dot yellow" onclick="closePakaiDetailModal()" title="Minimalkan">
                    <span class="mac-po-icon">&minus;</span>
                </button>
                <button type="button" class="mac-po-dot green" onclick="togglePakaiDetailMaximize()" title="Maksimalkan / Normal">
                    <span class="mac-po-icon">&plus;</span>
                </button>
            </div>

            <div class="mac-po-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Dokumen BPPB: <strong id="pakaiDetailNo" class="mac-po-title-no">-</strong></span>
                <span id="pakaiDetailStatusBadge" class="mac-po-title-chip">-</span>
                <span id="pakaiDetailRevisiBadge" class="pk-revisi-chip">Versi Orisinal</span>
                <span id="pakaiDetailFifoBadge" class="pk-fifo-chip" style="display: none;">Override FIFO</span>
            </div>

            <div class="mac-po-actions-right">
                <a id="btnPakaiDetailFullHeader" href="#" class="mac-po-btn-full" title="Buka Lembar Kerja Penuh Dokumen BPPB">
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Buka Detail Full</span>
                </a>
                <kbd class="mac-po-kbd">esc</kbd>
            </div>
        </div>

        {{-- 2. Window Body --}}
        <div class="mac-po-body">

            {{-- Loading Spinner --}}
            <div id="pakaiDetailLoadingSpinner" class="mac-po-loading-state">
                <div class="mac-po-spinner"></div>
                <p class="mac-po-loading-text">Memuat rincian dokumen pengeluaran &amp; kalkulasi bahan...</p>
            </div>

            {{-- Error State --}}
            <div id="pakaiDetailErrorState" class="mac-po-error-state" style="display: none;">
                <div class="mac-po-error-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h4 class="mac-po-error-title">Gagal Memuat Dokumen BPPB</h4>
                <p id="pakaiDetailErrorMessage" class="mac-po-error-desc">Terjadi kesalahan saat mengambil rincian dokumen pengeluaran.</p>
                <button type="button" class="btn-pill-outline" onclick="closePakaiDetailModal()">Tutup</button>
            </div>

            {{-- Content Container --}}
            <div id="pakaiDetailContentBody" style="display: none;">

                {{-- Alert Override FIFO (tampil bila ada) --}}
                <div id="pakaiDetailFifoAlert" class="pk-fifo-alert" style="display: none;">
                    <div class="pk-fifo-alert-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="pk-fifo-alert-title">Override FIFO Terdeteksi</span>
                        <p id="pakaiDetailFifoReason" class="pk-fifo-alert-desc">-</p>
                    </div>
                </div>

                {{-- A. 2 KPI Summary Cards --}}
                <div class="mac-pk-kpi-grid">
                    <div class="mac-po-kpi-card">
                        <div class="mac-po-kpi-top">
                            <span class="mac-po-kpi-label">Total Kuantitas Fisik Keluar</span>
                            <span class="mac-badge-pill">FIFO Batch</span>
                        </div>
                        <div id="pakaiDetailTotalQty" class="mac-po-kpi-value">0,00 Kg</div>
                        <div class="mac-po-kpi-footer">Akumulasi fisik barang keluar dari gudang asal</div>
                    </div>

                    <div class="mac-po-kpi-card">
                        <div class="mac-po-kpi-top">
                            <span class="mac-po-kpi-label">Total Rincian Bahan</span>
                            <span class="mac-badge-pill">Item Fisik</span>
                        </div>
                        <div id="pakaiDetailCountItems" class="mac-po-kpi-value">0 Bahan Fisik</div>
                        <div class="mac-po-kpi-footer">Jumlah baris alokasi batch pada dokumen BPPB ini</div>
                    </div>
                </div>

                {{-- B. Grid Informasi Utama (2x2) --}}
                <div class="mac-po-meta-grid">

                    {{-- Box 1: Gudang Asal Pengeluaran --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                                <span>Gudang Asal Barang</span>
                            </span>
                            <span class="mac-badge-pill">Sumber</span>
                        </div>
                        <div class="mac-po-card-body">
                            <div class="mac-po-entity-title-row">
                                <strong id="pakaiDetailGudangNm" class="mac-po-entity-name">-</strong>
                                <span id="pakaiDetailGudangCd" class="mac-po-code-chip">-</span>
                            </div>
                            <div class="mac-po-entity-address" id="pakaiDetailGudangLokasi">
                                Pusat Penyimpanan Bahan Baku &amp; Penolong
                            </div>
                        </div>
                    </div>

                    {{-- Box 2: Tujuan Pemakaian / Lini Kerja & Gudang Tujuan --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>Tujuan / Lini Kerja (WIP)</span>
                            </span>
                            <span class="mac-badge-pill">Lantai Pabrik</span>
                        </div>
                        <div class="mac-po-card-body">
                            <div class="mac-po-entity-title-row">
                                <strong id="pakaiDetailTujuan" class="mac-po-entity-name">-</strong>
                            </div>
                            <div id="pakaiDetailGudangTujuan" class="mac-po-entity-subnote" style="display: none;">
                                -
                            </div>
                            <div class="mac-po-entity-address" id="pakaiDetailCatatan" style="margin-top: 4px;">
                                Catatan: -
                            </div>
                        </div>
                    </div>

                    {{-- Box 3: Parameter Tanggal, Operator & Audit Trail --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Jadwal &amp; Jejak Audit</span>
                            </span>
                            <span class="mac-badge-pill">Audit Trail</span>
                        </div>
                        <div class="mac-po-kv-list">
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Tgl Pemakaian</span>
                                <span class="mac-po-kv-val" id="pakaiDetailTgl">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Shift</span>
                                <span class="mac-po-kv-val" id="pakaiDetailShift">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Dibuat Oleh</span>
                                <span class="mac-po-kv-val pk-audit-val">
                                    <span id="pakaiDetailCreator">-</span>
                                    <span id="pakaiDetailWaktu" class="pk-audit-sub">-</span>
                                </span>
                            </div>
                            <div class="mac-po-kv-row" id="pakaiDetailUpdaterRow" style="display: none;">
                                <span class="mac-po-kv-key">Diubah Oleh</span>
                                <span class="mac-po-kv-val pk-audit-val">
                                    <span id="pakaiDetailUpdater">-</span>
                                    <span id="pakaiDetailUpdatedAt" class="pk-audit-sub">-</span>
                                </span>
                            </div>
                            <div class="mac-po-kv-row" id="pakaiDetailPosterRow" style="display: none;">
                                <span class="mac-po-kv-key">Diposting Oleh</span>
                                <span class="mac-po-kv-val pk-audit-val">
                                    <span id="pakaiDetailPoster">-</span>
                                    <span id="pakaiDetailPostedAt" class="pk-audit-sub">-</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Box 4: Status Operasional & Traceability --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Status &amp; Traceability</span>
                            </span>
                            <span class="mac-badge-pill">Lintas Modul</span>
                        </div>
                        <div class="mac-po-kv-list">
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Status Dokumen</span>
                                <span class="mac-po-kv-val" id="pakaiDetailStatusText">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Stok Gudang</span>
                                <span class="mac-po-kv-val" id="pakaiDetailStokEffect">Fisik Terpotong</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Hasil Produksi</span>
                                <span class="mac-po-kv-val" id="pakaiDetailProduksiStatus">-</span>
                            </div>
                            <div class="mac-po-kv-row" id="pakaiDetailProduksiRow" style="display: none;">
                                <span class="mac-po-kv-key">Tiket Produksi</span>
                                <span class="mac-po-kv-val">
                                    <a id="pakaiDetailProduksiLink" href="#" class="pk-trace-link">-</a>
                                </span>
                            </div>
                            <div class="mac-po-kv-row" id="pakaiDetailPackagingRow" style="display: none;">
                                <span class="mac-po-kv-key">Tiket Packaging</span>
                                <span class="mac-po-kv-val">
                                    <a id="pakaiDetailPackagingLink" href="#" class="pk-trace-link">-</a>
                                </span>
                            </div>
                            <div class="mac-po-kv-row" id="pakaiDetailTargetFgRow" style="display: none;">
                                <span class="mac-po-kv-key">Target FG</span>
                                <span class="mac-po-kv-val" id="pakaiDetailTargetFgVal">-</span>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- C. Tabbed Audit & Rincian Bahan Baku (FIFO) --}}
                <div class="mac-po-table-wrap">
                    <div class="pk-popup-tabs-header">
                        <div class="pk-popup-tabs" role="tablist" aria-label="Rincian dan Riwayat Revisi BPPB">
                            <button type="button"
                                    class="pk-popup-tab-btn active"
                                    role="tab"
                                    aria-selected="true"
                                    data-popup-tab="items"
                                    onclick="switchPakaiPopupTab('items')">
                                <span>Rincian Bahan</span>
                                <span id="pakaiPopupTabCountItems" class="pk-popup-tab-count">0</span>
                            </button>
                            <button type="button"
                                    class="pk-popup-tab-btn"
                                    role="tab"
                                    aria-selected="false"
                                    data-popup-tab="revisi"
                                    onclick="switchPakaiPopupTab('revisi')">
                                <span>Riwayat Revisi</span>
                                <span id="pakaiPopupTabCountRevisi" class="pk-popup-tab-count">0</span>
                            </button>
                            <button type="button"
                                    id="pakaiPopupTabBtnOutput"
                                    class="pk-popup-tab-btn"
                                    role="tab"
                                    aria-selected="false"
                                    data-popup-tab="output"
                                    onclick="switchPakaiPopupTab('output')">
                                <span>Hasil Output</span>
                                <span id="pakaiPopupTabCountOutput" class="pk-popup-tab-count">0</span>
                            </button>
                        </div>
                        <span id="pakaiDetailTableBadgeCount" class="mac-badge-pill">0 Item Terdaftar</span>
                    </div>

                    {{-- Panel 1: Rincian Bahan --}}
                    <div id="pakaiPopupPaneItems" class="pk-popup-pane active" role="tabpanel">
                        <div class="mac-po-table-scroll">
                            <table class="mac-po-table">
                                <thead>
                                    <tr>
                                        <th class="col-no">#</th>
                                        <th>Bahan Produksi</th>
                                        <th>Batch &amp; Grade (FIFO)</th>
                                        <th class="col-right col-qty">Qty Keluar</th>
                                        <th class="col-right col-ledger">Kartu Stok</th>
                                    </tr>
                                </thead>
                                <tbody id="pakaiDetailItemsTbody">
                                    {{-- Diisi dinamis via JavaScript --}}
                                </tbody>
                                <tfoot id="pakaiDetailItemsTfoot" style="display: none;">
                                    <tr>
                                        <td colspan="3" class="pk-tfoot-label">Total Kuantitas Fisik:</td>
                                        <td id="pakaiDetailFootQty" class="col-right pk-tfoot-qty">0,00 Kg</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Panel 2: Riwayat Revisi --}}
                    <div id="pakaiPopupPaneRevisi" class="pk-popup-pane" role="tabpanel">
                        <div id="pakaiPopupRevisiEmpty" class="pk-popup-empty">
                            <strong>Dokumen masih versi orisinal</strong>
                            <span>Pengeluaran bahan ini belum pernah mengalami perubahan atau koreksi sejak dicatat.</span>
                        </div>
                        <div id="pakaiPopupRevisiTableWrap" class="mac-po-table-scroll" style="display: none;">
                            <table class="mac-po-table">
                                <thead>
                                    <tr>
                                        <th class="col-no">#</th>
                                        <th>No. Revisi &amp; Waktu</th>
                                        <th>Pengoreksi</th>
                                        <th>Kategori</th>
                                        <th>Catatan &amp; Rincian Perubahan</th>
                                    </tr>
                                </thead>
                                <tbody id="pakaiPopupRevisiTbody">
                                    {{-- Diisi dinamis via JavaScript --}}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Panel 3: Audit Hasil Output Fisik & Verifikasi Gudang --}}
                    <div id="pakaiPopupPaneOutput" class="pk-popup-pane" role="tabpanel">
                        <div id="pakaiPopupOutputEmpty" class="pk-popup-empty">
                            <strong>Belum ada output produksi atau pengemasan</strong>
                            <span>Dokumen BPPB ini belum memiliki laporan hasil output WIP maupun produk jadi (FG) yang tercatat.</span>
                        </div>
                        <div id="pakaiDetailOutputContainer" class="pk-popup-output-wrap" style="display: none;">
                            {{-- Diisi dinamis via JavaScript --}}
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- 3. Window Statusbar / Footer --}}
        <div class="mac-po-statusbar">
            <div>
                <span id="pakaiDetailFooterCount" class="mac-po-footer-count">
                    Menampilkan 0 bahan fisik
                </span>
            </div>
            <div class="mac-po-statusbar-actions">
                <button type="button" class="btn-pill-outline" onclick="closePakaiDetailModal()">
                    Tutup
                </button>
                <a id="btnPakaiDetailPdf" href="#" target="_blank" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Cetak PDF</span>
                </a>
                <a id="btnPakaiDetailFullView" href="#" class="btn-pill-dark">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Buka Detail Full</span>
                </a>
            </div>
        </div>

    </div>
</div>
