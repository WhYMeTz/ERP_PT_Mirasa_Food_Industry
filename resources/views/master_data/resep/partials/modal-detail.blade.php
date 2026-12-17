{{-- MODAL POPUP DETAIL FORMULA RESEP (BOM) --}}
<div id="modalDetailResep" class="mac-bom-backdrop" onclick="if(event.target === this) closeResepDetailModal()" style="display: none;">
    <div class="mac-bom-dialog" role="dialog" aria-modal="true" aria-labelledby="resepDetailNo">

        {{-- 1. Window Titlebar --}}
        <div class="mac-bom-titlebar">
            <div class="mac-bom-traffic" aria-label="Kontrol Jendela">
                <button type="button" class="mac-bom-dot red" onclick="closeResepDetailModal()" title="Tutup (Esc)">
                    <span class="mac-bom-icon">&times;</span>
                </button>
                <button type="button" class="mac-bom-dot yellow" onclick="closeResepDetailModal()" title="Minimalkan">
                    <span class="mac-bom-icon">&minus;</span>
                </button>
                <button type="button" class="mac-bom-dot green" onclick="toggleResepDetailMaximize()" title="Maksimalkan / Normal">
                    <span class="mac-bom-icon">&plus;</span>
                </button>
            </div>

            <div class="mac-bom-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Formula Resep: <strong id="resepDetailNo" class="mac-bom-title-no">-</strong></span>
                <span id="resepDetailJenisBadge" class="mac-bom-title-chip" style="display: none;">-</span>
            </div>

            <div class="mac-bom-actions-right">
                <a id="btnResepDetailFullHeader" href="#" class="mac-bom-btn-full" title="Buka Halaman Rincian Lengkap">
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <span>Buka Detail Full</span>
                </a>
                <kbd class="mac-bom-kbd">esc</kbd>
            </div>
        </div>

        {{-- 2. Window Body --}}
        <div class="mac-bom-body">
            {{-- Loading Spinner --}}
            <div id="resepDetailLoadingSpinner" class="mac-bom-loading-state">
                <div class="mac-bom-spinner"></div>
                <p class="mac-bom-loading-text">Memuat formula resep...</p>
            </div>

            {{-- Error State --}}
            <div id="resepDetailErrorState" class="mac-bom-error-state" style="display: none;">
                <div class="mac-bom-error-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h4 class="mac-bom-error-title">Gagal Memuat Formula Resep</h4>
                <p id="resepDetailErrorMessage" class="mac-bom-error-desc">Terjadi kesalahan saat mengambil data resep BOM.</p>
                <button type="button" class="btn-pill-outline" onclick="closeResepDetailModal()">Tutup</button>
            </div>

            {{-- Content Container --}}
            <div id="resepDetailContentBody" style="display: none;">
                <div class="mac-bom-kpi-grid">
                    <div class="mac-bom-kpi-card">
                        <div class="mac-bom-kpi-label">Produk Target</div>
                        <div id="resepDetailProdukNm" class="mac-bom-kpi-value">-</div>
                        <div id="resepDetailProdukCd" class="mac-bom-kpi-footer">-</div>
                    </div>
                    <div class="mac-bom-kpi-card">
                        <div class="mac-bom-kpi-label">Ukuran Batch Standar</div>
                        <div id="resepDetailBatchQty" class="mac-bom-kpi-value tabular-nums">0</div>
                        <div id="resepDetailBatchSatuan" class="mac-bom-kpi-footer">-</div>
                    </div>
                    <div class="mac-bom-kpi-card">
                        <div class="mac-bom-kpi-label">Total Komponen</div>
                        <div id="resepDetailTotalKomponen" class="mac-bom-kpi-value tabular-nums">0 Bahan</div>
                        <div class="mac-bom-kpi-footer">Terdaftar aktif di BOM</div>
                    </div>
                    <div class="mac-bom-kpi-card">
                        <div class="mac-bom-kpi-label">Terakhir Diperbarui</div>
                        <div id="resepDetailUpdatedAt" class="mac-bom-kpi-value tabular-nums" style="font-size: 0.95rem;">-</div>
                        <div class="mac-bom-kpi-footer">Riwayat perubahan formula</div>
                    </div>
                </div>

                <div class="mac-bom-meta-card">
                    <div class="mac-bom-meta-row">
                        <div>
                            <span class="mac-bom-meta-key">Nama Formula:</span>
                            <span id="resepDetailNama" class="mac-bom-meta-val">-</span>
                        </div>
                        <div>
                            <span class="mac-bom-meta-key">Catatan:</span>
                            <span id="resepDetailCatatan" class="mac-bom-meta-val" style="font-weight: 500; color: #475569;">-</span>
                        </div>
                    </div>
                </div>

                <div class="mac-bom-table-wrap">
                    <div class="mac-bom-table-header">
                        <span class="mac-bom-table-title">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span>Komposisi Bahan Baku &amp; Penolong</span>
                        </span>
                        <span id="resepDetailTableCountBadge" class="mac-bom-title-chip">0 Bahan</span>
                    </div>
                    <div class="mac-bom-table-scroll">
                        <table class="mac-bom-table">
                            <thead>
                                <tr>
                                    <th style="width: 45px; text-align: center;">#</th>
                                    <th style="width: 130px;">Kode Bahan</th>
                                    <th>Nama Bahan</th>
                                    <th style="width: 130px; text-align: right;">Takaran Standar</th>
                                    <th style="width: 90px; text-align: center;">Satuan</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="resepDetailItemsBody">
                                {{-- Diisi dinamis oleh JS --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Window Footer --}}
        <div class="mac-bom-footer">
            <button type="button" class="btn-pill-outline" onclick="closeResepDetailModal()">Tutup</button>
            <div class="mac-bom-footer-actions">
                @if (Auth::user()?->canEditMasterResep())
                    <a id="btnResepDetailEditFooter" href="#" class="btn-pill-outline">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit Formula</span>
                    </a>
                @endif
                <a id="btnResepDetailFullFooter" href="#" class="btn-pill-dark">
                    <span>Buka Halaman Lengkap</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            </div>
        </div>
    </div>
</div>
