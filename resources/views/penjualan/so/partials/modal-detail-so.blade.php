{{-- MODAL POPUP DETAIL DOKUMEN PO PENJUALAN (macOS Window Style — Selaras dengan PO Pembelian) --}}
<div id="modalDetailSo" class="modal-backdrop" onclick="if(event.target === this) closeSoDetailModal()" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 10000; align-items: center; justify-content: center; padding: 1.25rem; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);">
    <div class="modal-dialog mac-po-dialog">

        {{-- 1. macOS Window Titlebar --}}
        <div class="mac-po-titlebar">
            <div class="mac-po-traffic" aria-label="Window Controls">
                <button type="button" class="mac-po-dot red" onclick="closeSoDetailModal()" title="Tutup (Esc)">
                    <span class="mac-po-icon">&times;</span>
                </button>
                <button type="button" class="mac-po-dot yellow" onclick="closeSoDetailModal()" title="Minimalkan">
                    <span class="mac-po-icon">&minus;</span>
                </button>
                <button type="button" class="mac-po-dot green" onclick="toggleSoDetailMaximize()" title="Maksimalkan / Normal">
                    <span class="mac-po-icon">&plus;</span>
                </button>
            </div>

            <div class="mac-po-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; color: #475569;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Dokumen PO: <strong id="soDetailNo" style="font-family: monospace; color: #0f172a;">-</strong></span>
                <span id="soDetailStatusBadge" class="mac-po-title-chip">-</span>
            </div>

            <div class="mac-po-actions-right">
                @if (empty($hideFullDetailLink))
                    <a id="btnSoDetailFullHeader" href="#" class="mac-po-btn-full" title="Buka Halaman Rincian Lengkap PO Penjualan">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span>Buka Detail Full</span>
                    </a>
                @endif
                <kbd class="mac-po-kbd">esc</kbd>
            </div>
        </div>

        {{-- 2. macOS Window Body --}}
        <div class="mac-po-body">

            {{-- SPINNER LOADING --}}
            <div id="soDetailLoadingSpinner" style="text-align: center; padding: 4rem 1rem;">
                <div style="display: inline-block; width: 36px; height: 36px; border: 3px solid #e2e8f0; border-top-color: #0f172a; border-radius: 50%; animation: spinPo 0.8s linear infinite;"></div>
                <p style="color: #64748b; font-size: 0.8125rem; margin-top: 0.85rem; font-weight: 600;">Memuat data PO Penjualan...</p>
            </div>

            {{-- CONTENT CONTAINER --}}
            <div id="soDetailContentBody" style="display: none;">

                {{-- BANNER REVISI / PENOLAKAN ATASAN (JIKA ADA) --}}
                <div id="soDetailRejectBanner" style="display: none; background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.15rem;">
                    <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #fee2e2; display: flex; align-items: center; justify-content: center; color: #dc2626; flex-shrink: 0; margin-top: 2px;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                                <strong style="color: #991b1b; font-size: 0.875rem;">Catatan Penolakan / Permintaan Revisi dari Atasan</strong>
                                <span id="soDetailRejectDate" style="font-size: 0.75rem; color: #dc2626; font-weight: 600;">-</span>
                            </div>
                            <div style="margin-top: 0.3rem; font-size: 0.8125rem; color: #7f1d1d;">
                                <strong>Atasan / Reviewer:</strong> <span id="soDetailRejectAuthor">-</span>
                            </div>
                            <div id="soDetailRejectReason" style="margin-top: 0.35rem; padding: 0.5rem 0.75rem; background: #ffffff; border: 1px solid #fca5a5; border-radius: 6px; font-size: 0.8125rem; color: #991b1b; line-height: 1.45;">-</div>
                        </div>
                    </div>
                </div>

                {{-- 1. GRID INFORMASI UTAMA 2x2 (SEJAJAR DENGAN PO PEMBELIAN) --}}
                <div class="mac-po-meta-grid">

                    {{-- Box 1: Mitra Customer --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>Mitra Customer</span>
                            </span>
                            <span id="soDetailCustKlas" class="mac-badge-pill">Customer</span>
                        </div>
                        <div class="mac-po-card-body">
                            <div class="mac-po-entity-title-row">
                                <strong id="soDetailCustNm" class="mac-po-entity-name">-</strong>
                                <span id="soDetailCustCd" class="mac-po-code-chip">-</span>
                            </div>
                            <div class="mac-po-entity-address">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink:0; margin-top:2px; color:#64748b;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span id="soDetailCustAlamat">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Box 2: Pengiriman & Armada --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                <span>Pengiriman &amp; Armada</span>
                            </span>
                            <span class="mac-badge-pill">Outbound</span>
                        </div>
                        <div class="mac-po-kv-list">
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">No. PO Customer:</span>
                                <span class="mac-po-kv-val" id="soDetailPoExt" style="font-family: monospace;">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Supir / Armada:</span>
                                <span class="mac-po-kv-val" id="soDetailArmada">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Ekspedisi:</span>
                                <span class="mac-po-kv-val" id="soDetailEkspedisi">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Box 3: Jadwal & Ketentuan --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Jadwal &amp; Ketentuan</span>
                            </span>
                            <span class="mac-badge-pill">Parameter</span>
                        </div>
                        <div class="mac-po-kv-list">
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Tgl Terbit PO:</span>
                                <span class="mac-po-kv-val" id="soDetailTgl">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Estimasi Kirim:</span>
                                <span class="mac-po-kv-val" id="soDetailEta">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Termin Pembayaran:</span>
                                <span class="mac-po-kv-val" id="soDetailTop">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Dibuat Oleh:</span>
                                <span class="mac-po-kv-val" id="soDetailCreatedBy">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Box 4: Otorisasi & Pajak --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Otorisasi &amp; Pajak</span>
                            </span>
                            <span class="mac-badge-pill">Otoritas</span>
                        </div>
                        <div class="mac-po-kv-list">
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Approver:</span>
                                <span class="mac-po-kv-val" id="soDetailApproverNm">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Tgl Disetujui:</span>
                                <span class="mac-po-kv-val" id="soDetailApprovedAt">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Skema Pajak:</span>
                                <span class="mac-po-kv-val" id="soDetailTaxScheme">-</span>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- 2. PROGRESS PEMENUHAN PENGIRIMAN FISIK --}}
                <div class="mac-po-card" style="margin-bottom: 1.15rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span class="mac-po-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>Pemenuhan Pengeluaran Fisik</span>
                        </span>
                        <span id="soDetailPctText" style="font-size: 0.8125rem; font-weight: 700; color: #0f172a;">0% Terpenuhi</span>
                    </div>
                    <div style="width: 100%; height: 6px; background: #e2e8f0; border-radius: 9999px; overflow: hidden;">
                        <div id="soDetailProgressBar" style="width: 0%; height: 100%; background: #0f172a; border-radius: 9999px; transition: width 0.35s ease;"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.775rem; color: #64748b; margin-top: 0.55rem; flex-wrap: wrap; gap: 0.5rem;">
                        <span>Total Pesan: <strong id="soDetailQtyPesan" style="color: #0f172a;">0</strong></span>
                        <span>Total Dikeluarkan: <strong id="soDetailQtyKirim" style="color: #059669;">0</strong></span>
                        <span>Sisa Belum Keluar: <strong id="soDetailQtySisa" style="color: #0f172a;">0</strong></span>
                    </div>
                </div>

                {{-- 3. TABEL RINCIAN ITEM PRODUK & FINANSIAL --}}
                <div class="mac-po-table-wrap">
                    <div style="padding: 0.75rem 1rem; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                        <span class="mac-po-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>Rincian Item Produk &amp; Finansial</span>
                        </span>
                        <span id="soDetailTableBadgeCount" class="mac-badge-pill">0 Item Terdaftar</span>
                    </div>
                    <div style="overflow-x: auto;">
                        <table class="mac-po-table">
                            <thead>
                                <tr>
                                    <th style="width: 36px; text-align: center;">#</th>
                                    <th style="text-align: left;">Produk &amp; Kode</th>
                                    <th style="width: 155px; text-align: right;">Kuantitas &amp; Realisasi</th>
                                    <th style="width: 125px; text-align: right;">Harga Satuan</th>
                                    <th style="width: 110px; text-align: center;">Pajak</th>
                                    <th style="width: 135px; text-align: right;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="soDetailItemsTbody"></tbody>
                        </table>
                    </div>
                </div>

                {{-- 4. CATATAN & KALKULASI TAGIHAN --}}
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.15rem; margin-bottom: 1.15rem;">
                    <div class="mac-po-card">
                        <span class="mac-po-card-label" style="margin-bottom: 0.5rem;">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                            <span>Catatan &amp; Remark</span>
                        </span>
                        <p id="soDetailCatatan" style="font-size: 0.8125rem; color: #475569; margin: 0; line-height: 1.5; white-space: pre-line;">
                            Tidak ada catatan tambahan untuk dokumen PO ini.
                        </p>
                    </div>

                    <div class="mac-fin-summary-card">
                        <span class="mac-po-card-label" style="margin-bottom: 0.65rem;">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Kalkulasi Tagihan &amp; Finansial</span>
                        </span>

                        <div style="display: flex; flex-direction: column;">
                            <div class="mac-fin-row">
                                <span style="color: #64748b;">Subtotal Bruto:</span>
                                <strong id="soDetailSubtotal" style="color: #0f172a; font-family: monospace;">Rp 0</strong>
                            </div>
                            <div class="mac-fin-row">
                                <span style="color: #64748b;">Diskon:</span>
                                <span id="soDetailDiskon" style="color: #dc2626; font-weight: 600; font-family: monospace;">- Rp 0</span>
                            </div>
                            <div class="mac-fin-row" style="background: #f8fafc; margin: 0.2rem -0.5rem; padding: 0.45rem 0.5rem; border-radius: 6px;">
                                <span style="color: #334155; font-weight: 700;">DPP (Dasar Pengenaan Pajak):</span>
                                <strong id="soDetailDpp" style="color: #0f172a; font-family: monospace;">Rp 0</strong>
                            </div>
                            <div class="mac-fin-row">
                                <span style="color: #64748b;">PPN:</span>
                                <span id="soDetailPpn" style="color: #0f172a; font-weight: 700; font-family: monospace;">Rp 0</span>
                            </div>

                            <div class="mac-fin-total-box">
                                <div>
                                    <span style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; display: block;">
                                        Total Tagihan Resmi PO
                                    </span>
                                    <small style="color: #94a3b8; font-size: 0.7rem;">Sudah termasuk pajak &amp; diskon</small>
                                </div>
                                <strong id="soDetailTotalTagihan" style="color: #0f172a; font-size: 1.2rem; font-family: monospace; font-weight: 800;">
                                    Rp 0
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5. RIWAYAT PENGELUARAN BARANG FISIK (SURAT JALAN) & FAKTUR --}}
                <div style="margin-bottom: 1.15rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.55rem;">
                        <span class="mac-po-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                            <span>Riwayat Pengeluaran Barang Fisik (Surat Jalan)</span>
                        </span>
                        <span id="soDetailSjSummaryBadge" class="mac-badge-pill">Belum Ada Pengeluaran</span>
                    </div>
                    <div id="soDetailSjList" style="display: flex; flex-direction: column; gap: 0.5rem;"></div>
                </div>

                {{-- 6. RIWAYAT PERUBAHAN & AUDIT TRAIL --}}
                <div style="margin-bottom: 0.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.55rem;">
                        <span class="mac-po-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Riwayat Perubahan &amp; Audit Trail</span>
                        </span>
                        <span id="soDetailAuditSummaryBadge" class="mac-badge-pill">Versi Orisinal</span>
                    </div>
                    <div id="soDetailAuditList" style="display: flex; flex-direction: column; gap: 0.5rem;"></div>
                </div>

            </div>
        </div>

        {{-- 3. macOS Window Statusbar / Footer --}}
        <div class="mac-po-statusbar">
            <div>
                <span id="soDetailItemCountInfo" style="font-size: 0.775rem; color: #64748b; font-weight: 600;">
                    Menampilkan 0 produk pesanan
                </span>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <button type="button" class="btn-pill-outline" onclick="closeSoDetailModal()">
                    Tutup
                </button>
                <a id="btnSoDetailPrimaryPdf" href="#" data-pdf-preview target="_blank" class="btn-pill-outline" style="display: none;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span id="btnSoDetailPrimaryPdfLabel">Cetak PDF</span>
                </a>
                @if (empty($hideFullDetailLink))
                    <a id="btnSoDetailFullView" href="#" class="btn-pill-dark">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span>Buka Detail Full</span>
                    </a>
                @endif
            </div>
        </div>

    </div>
</div>
