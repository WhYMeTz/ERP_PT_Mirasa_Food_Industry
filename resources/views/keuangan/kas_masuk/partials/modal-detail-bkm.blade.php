<div id="modalDetailBkm" class="bkm-modal-backdrop mac-bkm-backdrop" data-modal-backdrop="detail">
    <div class="mac-bkm-dialog" role="dialog" aria-modal="true" aria-labelledby="bkmDetailTitleHeading">

        <div class="mac-bkm-titlebar">
            <div class="mac-bkm-traffic" aria-label="Kontrol Jendela">
                <button type="button" class="mac-bkm-dot red" onclick="closeBkmDetailModal()" aria-label="Tutup pratinjau BKM" title="Tutup (Esc)">
                    <span class="mac-bkm-icon" aria-hidden="true">&times;</span>
                </button>
                <button type="button" class="mac-bkm-dot yellow" onclick="closeBkmDetailModal()" aria-label="Minimalkan pratinjau BKM" title="Minimalkan">
                    <span class="mac-bkm-icon" aria-hidden="true">&minus;</span>
                </button>
                <button type="button" class="mac-bkm-dot green" onclick="toggleBkmDetailMaximize()" aria-label="Ubah ukuran pratinjau BKM" title="Maksimalkan / Normal">
                    <span class="mac-bkm-icon" aria-hidden="true">&plus;</span>
                </button>
            </div>

            <div class="mac-bkm-title" id="bkmDetailTitleHeading">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Dokumen BKM: <strong id="bkmDetailNo" class="mac-bkm-title-no">-</strong></span>
                <span id="bkmDetailStatusBadge" class="mac-bkm-title-chip">-</span>
            </div>

            <div class="mac-bkm-actions-right">
                <a id="btnBkmDetailFullHeader" href="#" class="mac-bkm-btn-full" title="Buka halaman voucher lengkap">
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <span>Buka Detail Full</span>
                </a>
                <kbd class="mac-bkm-kbd">esc</kbd>
            </div>
        </div>

        <div class="mac-bkm-body">

            <div id="bkmDetailLoadingSpinner" class="mac-bkm-loading-state" role="status" aria-live="polite">
                <div class="mac-bkm-spinner" aria-hidden="true"></div>
                <p class="mac-bkm-loading-text">Memuat rincian Bukti Kas Masuk...</p>
            </div>

            <div id="bkmDetailErrorState" class="mac-bkm-error-state is-hidden" role="alert">
                <div class="mac-bkm-error-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h4 class="mac-bkm-error-title">Gagal Memuat Dokumen BKM</h4>
                <p id="bkmDetailErrorMessage" class="mac-bkm-error-desc">Terjadi kesalahan saat mengambil data Bukti Kas Masuk.</p>
                <button type="button" class="btn-pill-outline" onclick="closeBkmDetailModal()">Tutup</button>
            </div>

            <div id="bkmDetailContentBody" class="is-hidden">

                <div id="bkmDetailStatusBanner" class="is-hidden"></div>

                <div class="mac-bkm-kpi-grid">
                    <div class="mac-bkm-kpi-card">
                        <span class="mac-bkm-kpi-label">Total Kas Diterima</span>
                        <div id="bkmDetailKpiTotal" class="mac-bkm-kpi-value tabular-nums">Rp 0</div>
                        <div id="bkmDetailKpiItems" class="mac-bkm-kpi-footer tabular-nums">0 baris rincian</div>
                    </div>

                    <div class="mac-bkm-kpi-card">
                        <span class="mac-bkm-kpi-label">Tanggal &amp; Metode</span>
                        <div id="bkmDetailKpiTgl" class="mac-bkm-kpi-value mac-bkm-kpi-value-sm tabular-nums">-</div>
                        <div id="bkmDetailKpiMetode" class="mac-bkm-kpi-footer">-</div>
                    </div>

                    <div class="mac-bkm-kpi-card">
                        <span class="mac-bkm-kpi-label">Kategori &amp; COA Kredit</span>
                        <div id="bkmDetailKpiKategori" class="mac-bkm-kpi-value mac-bkm-kpi-value-sm">-</div>
                        <div id="bkmDetailKpiCoa" class="mac-bkm-kpi-footer">-</div>
                    </div>

                    <div class="mac-bkm-kpi-card">
                        <span class="mac-bkm-kpi-label">Referensi Jurnal GL</span>
                        <div id="bkmDetailKpiJurnal" class="mac-bkm-kpi-value mac-bkm-kpi-value-sm tabular-nums">-</div>
                        <div id="bkmDetailKpiCreator" class="mac-bkm-kpi-footer">-</div>
                    </div>
                </div>

                <div class="mac-bkm-meta-grid">
                    <div class="mac-bkm-card">
                        <div class="mac-bkm-card-header">
                            <span class="mac-bkm-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span>Penyetor &amp; Sumber Dana</span>
                            </span>
                            <span class="mac-badge-pill">Sumber</span>
                        </div>
                        <div class="mac-bkm-kv-list">
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">Nama Penyetor</span>
                                <span class="mac-bkm-kv-val" id="bkmDetailPenyetor">-</span>
                            </div>
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">Relasi Master</span>
                                <span class="mac-bkm-kv-val" id="bkmDetailRelasi">-</span>
                            </div>
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">Kategori Penerimaan</span>
                                <span class="mac-bkm-kv-val" id="bkmDetailKategori">-</span>
                            </div>
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">No. Referensi Bank</span>
                                <span class="mac-bkm-kv-val mac-bkm-mono" id="bkmDetailRefBank">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="mac-bkm-card">
                        <div class="mac-bkm-card-header">
                            <span class="mac-bkm-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                <span>Rekening Tujuan &amp; Pembukuan</span>
                            </span>
                            <span class="mac-badge-pill">Kas / Bank</span>
                        </div>
                        <div class="mac-bkm-kv-list">
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">Akun Kas / Bank</span>
                                <span class="mac-bkm-kv-val" id="bkmDetailKasBank">-</span>
                            </div>
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">No. Rekening</span>
                                <span class="mac-bkm-kv-val mac-bkm-mono" id="bkmDetailNoRek">-</span>
                            </div>
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">Pos COA Kredit</span>
                                <span class="mac-bkm-kv-val" id="bkmDetailCoaFull">-</span>
                            </div>
                            <div class="mac-bkm-kv-row">
                                <span class="mac-bkm-kv-key">Dicatat Oleh</span>
                                <span class="mac-bkm-kv-val" id="bkmDetailCreatedBy">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mac-bkm-table-wrap">
                    <div class="mac-bkm-table-header">
                        <span class="mac-bkm-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span>Rincian Item Penerimaan</span>
                        </span>
                        <span id="bkmDetailTableBadgeCount" class="mac-badge-pill">0 Item</span>
                    </div>
                    <div class="mac-bkm-table-scroll">
                        <table class="mac-bkm-table">
                            <thead>
                                <tr>
                                    <th class="col-no">#</th>
                                    <th>Uraian Penerimaan</th>
                                    <th class="col-right">Qty</th>
                                    <th class="col-center">Satuan</th>
                                    <th class="col-right">Harga Satuan</th>
                                    <th class="col-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody id="bkmDetailItemsTbody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="mac-bkm-note-card">
                    <div class="mac-bkm-note-block">
                        <span class="mac-bkm-note-label">Terbilang</span>
                        <p id="bkmDetailTerbilang" class="mac-bkm-note-terbilang">-</p>
                    </div>
                    <div class="mac-bkm-note-block mac-bkm-note-divider">
                        <span class="mac-bkm-note-label">Catatan Dokumen</span>
                        <p id="bkmDetailCatatan" class="mac-bkm-note-text">Tidak ada catatan tambahan.</p>
                    </div>
                </div>

            </div>
        </div>

        <div class="mac-bkm-statusbar">
            <span id="bkmDetailFooterInfo" class="mac-bkm-footer-info">Menampilkan 0 rincian</span>
            <div class="mac-bkm-footer-actions">
                <button type="button" class="btn-pill-outline" onclick="closeBkmDetailModal()">Tutup</button>
                <button type="button" id="btnBkmDetailVoid" class="btn-pill-outline mac-bkm-btn-danger-outline is-hidden">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Batalkan / Void</span>
                </button>
                <a id="btnBkmDetailPrint" href="#" target="_blank" rel="noopener" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Kuitansi</span>
                </a>
                <a id="btnBkmDetailFullView" href="#" class="btn-pill-dark">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <span>Buka Detail Full</span>
                </a>
            </div>
        </div>

    </div>
</div>
