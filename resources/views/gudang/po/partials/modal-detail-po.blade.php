{{-- MODAL POPUP DETAIL DOKUMEN PURCHASE ORDER (Clean Enterprise Minimalist) --}}
<div id="modalDetailPo" class="modal-backdrop mac-po-backdrop" onclick="if(event.target === this) closePoDetailModal()" style="display: none;">
    <div class="modal-dialog mac-po-dialog" role="dialog" aria-modal="true" aria-labelledby="poDetailNo">

        {{-- 1. Window Titlebar --}}
        <div class="mac-po-titlebar">
            <div class="mac-po-traffic" aria-label="Kontrol Jendela">
                <button type="button" class="mac-po-dot red" onclick="closePoDetailModal()" title="Tutup (Esc)">
                    <span class="mac-po-icon">&times;</span>
                </button>
                <button type="button" class="mac-po-dot yellow" onclick="closePoDetailModal()" title="Minimalkan">
                    <span class="mac-po-icon">&minus;</span>
                </button>
                <button type="button" class="mac-po-dot green" onclick="togglePoDetailMaximize()" title="Maksimalkan / Normal">
                    <span class="mac-po-icon">&plus;</span>
                </button>
            </div>

            <div class="mac-po-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Dokumen PO: <strong id="poDetailNo" class="mac-po-title-no">-</strong></span>
                <span id="poDetailStatusBadge" class="mac-po-title-chip">-</span>
                <span id="poDetailQcBadge" class="mac-po-title-chip" style="display: none;">-</span>
                <span id="poDetailRevBadge" class="mac-po-title-chip" style="display: none;">-</span>
                <span id="poDetailReturBadge" class="mac-po-title-chip" style="display: none;">-</span>
            </div>

            <div class="mac-po-actions-right">
                <a id="btnPoDetailFullHeader" href="#" class="mac-po-btn-full" title="Buka Halaman Rincian Lengkap PO">
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Buka Detail Full</span>
                </a>
                <kbd class="mac-po-kbd">esc</kbd>
            </div>
        </div>

        {{-- 2. Window Body --}}
        <div class="mac-po-body">

            {{-- Loading Spinner --}}
            <div id="poDetailLoadingSpinner" class="mac-po-loading-state">
                <div class="mac-po-spinner"></div>
                <p class="mac-po-loading-text">Memuat data Purchase Order...</p>
            </div>

            {{-- Error State --}}
            <div id="poDetailErrorState" class="mac-po-error-state" style="display: none;">
                <div class="mac-po-error-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h4 class="mac-po-error-title">Gagal Memuat Dokumen PO</h4>
                <p id="poDetailErrorMessage" class="mac-po-error-desc">Terjadi kesalahan saat mengambil data Purchase Order.</p>
                <button type="button" class="btn-pill-outline" onclick="closePoDetailModal()">Tutup</button>
            </div>

            {{-- Content Container --}}
            <div id="poDetailContentBody" style="display: none;">

                {{-- 0. Progress Tracker Bar 4-Tahap (atau Banner CANCELLED / REJECTED) --}}
                <div id="poDetailProgressTracker" class="mac-po-progress-tracker-wrap"></div>

                {{-- A. Operational Status Banner (CLOSED / PENDING / REVISION) --}}
                <div id="poDetailStatusBanner" style="display: none;"></div>

                {{-- B. 4 KPI Summary Cards --}}
                <div class="mac-po-kpi-grid">
                    <div class="mac-po-kpi-card">
                        <div class="mac-po-kpi-top">
                            <span class="mac-po-kpi-label">Total Nilai Tagihan</span>
                        </div>
                        <div id="poDetailKpiTotal" class="mac-po-kpi-value tabular-nums">Rp 0</div>
                        <div id="poDetailKpiItems" class="mac-po-kpi-footer tabular-nums">0 item bahan &middot; 0 kuantitas</div>
                    </div>

                    <div class="mac-po-kpi-card">
                        <div class="mac-po-kpi-top">
                            <span class="mac-po-kpi-label">Realisasi Masuk</span>
                            <span id="poDetailPctText" class="mac-po-title-chip tabular-nums">0%</span>
                        </div>
                        <div id="poDetailKpiRealisasi" class="mac-po-kpi-value tabular-nums">Rp 0</div>
                        <div class="mac-po-kpi-footer">
                            <div class="mac-po-progress-track">
                                <div id="poDetailProgressBar" class="mac-po-progress-fill" style="width: 0%;"></div>
                            </div>
                            <span class="tabular-nums">Diterima fisik: <strong id="poDetailQtyTerima">0</strong> unit</span>
                        </div>
                    </div>

                    <div class="mac-po-kpi-card">
                        <div class="mac-po-kpi-top">
                            <span id="poDetailKpiSisaLabel" class="mac-po-kpi-label">Sisa Belum Tiba</span>
                        </div>
                        <div id="poDetailQtySisa" class="mac-po-kpi-value tabular-nums">0</div>
                        <div id="poDetailKpiSisaSub" class="mac-po-kpi-footer">Menunggu pengiriman supplier</div>
                    </div>

                    <div class="mac-po-kpi-card">
                        <div class="mac-po-kpi-top">
                            <span class="mac-po-kpi-label">Tanggal PO &amp; ETA</span>
                            <span id="poDetailLateEtaBadge" class="mac-po-badge mac-po-badge-danger" style="display: none;">Lewat ETA</span>
                        </div>
                        <div id="poDetailKpiTgl" class="mac-po-kpi-value mac-po-kpi-value-sm tabular-nums">-</div>
                        <div class="mac-po-kpi-footer tabular-nums">
                            Estimasi tiba: <strong id="poDetailKpiEta">-</strong>
                        </div>
                    </div>
                </div>

                {{-- C. Grid Informasi Utama (2x2) --}}
                <div class="mac-po-meta-grid">

                    {{-- Box 1: Mitra Supplier & TOP --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>Mitra Supplier &amp; TOP</span>
                            </span>
                            <span class="mac-badge-pill">Pemasok</span>
                        </div>
                        <div class="mac-po-card-body">
                            <div class="mac-po-entity-title-row">
                                <strong id="poDetailSupplierNm" class="mac-po-entity-name">-</strong>
                                <span id="poDetailSupplierCd" class="mac-po-code-chip"></span>
                            </div>
                            <div class="mac-po-entity-address">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span id="poDetailSupplierAlamat">-</span>
                            </div>
                            <div class="mac-po-kv-list mac-po-kv-compact">
                                <div class="mac-po-kv-row">
                                    <span class="mac-po-kv-key">Kontak</span>
                                    <span class="mac-po-kv-val" id="poDetailSupplierKontak">-</span>
                                </div>
                                <div class="mac-po-kv-row">
                                    <span class="mac-po-kv-key">Term of Payment</span>
                                    <span class="mac-po-kv-val" id="poDetailTopHeader">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Box 2: Lokasi Gudang Penerima --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                                <span>Gudang Tujuan</span>
                            </span>
                            <span class="mac-badge-pill">Inbound</span>
                        </div>
                        <div class="mac-po-card-body">
                            <div class="mac-po-entity-title-row">
                                <strong id="poDetailGudangNm" class="mac-po-entity-name">-</strong>
                                <span id="poDetailGudangCd" class="mac-po-code-chip"></span>
                            </div>
                            <div class="mac-po-entity-address">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span id="poDetailGudangAlamat">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Box 3: Jadwal & Metadata Pembuat --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Jadwal &amp; Ketentuan</span>
                            </span>
                            <span class="mac-badge-pill">Parameter</span>
                        </div>
                        <div class="mac-po-kv-list">
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Tgl Terbit PO</span>
                                <span class="mac-po-kv-val tabular-nums" id="poDetailTgl">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Estimasi Tiba (ETA)</span>
                                <span class="mac-po-kv-val tabular-nums" id="poDetailEta">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Dibuat Oleh</span>
                                <span class="mac-po-kv-val" id="poDetailCreatedBy">-</span>
                            </div>
                            <div id="poDetailRevisiRow" class="mac-po-kv-row" style="display: none;">
                                <span class="mac-po-kv-key">Total Revisi</span>
                                <span class="mac-po-kv-val" id="poDetailRevisiText">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Box 4: Otorisasi, Pajak & Status Email Supplier --}}
                    <div class="mac-po-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Otorisasi &amp; Pengiriman</span>
                            </span>
                            <span class="mac-badge-pill">Otoritas</span>
                        </div>
                        <div class="mac-po-kv-list">
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Approver</span>
                                <span class="mac-po-kv-val" id="poDetailApproverNm">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Tanggal Approve</span>
                                <span class="mac-po-kv-val tabular-nums" id="poDetailApprovedAt">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Skema Pajak</span>
                                <span class="mac-po-kv-val" id="poDetailTaxSchemeHeader">-</span>
                            </div>
                            <div class="mac-po-kv-row">
                                <span class="mac-po-kv-key">Email Supplier</span>
                                <span class="mac-po-kv-val" id="poDetailEmailSupplierStatus">-</span>
                            </div>
                            <div id="poDetailEmailSupplierTargetRow" class="mac-po-kv-row" style="display: none;">
                                <span class="mac-po-kv-key">Tujuan Email</span>
                                <span class="mac-po-kv-val" id="poDetailEmailSupplierTarget">-</span>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- D. Tabel Rincian Barang yang Dipesan (8 Kolom Setara show.blade.php) --}}
                <div class="mac-po-table-wrap">
                    <div class="mac-po-table-header">
                        <span class="mac-po-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>Rincian Barang yang Dipesan</span>
                        </span>
                        <span id="poDetailTableBadgeCount" class="mac-badge-pill">0 Item</span>
                    </div>
                    <div class="mac-po-table-scroll">
                        <table class="mac-po-table">
                            <thead>
                                <tr>
                                    <th class="col-no">#</th>
                                    <th>Komoditas / Bahan Baku</th>
                                    <th class="col-right">Pesan</th>
                                    <th class="col-right">Diterima</th>
                                    <th id="poDetailThSisa" class="col-right">Sisa</th>
                                    <th class="col-right">Harga Satuan</th>
                                    <th class="col-center">Pajak</th>
                                    <th class="col-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="poDetailItemsTbody"></tbody>
                        </table>
                    </div>
                </div>

                {{-- E. Financial Summary & Catatan (2 Kolom) --}}
                <div class="mac-po-fin-grid">

                    {{-- Kolom Kiri: Skema Pajak & Catatan Dokumen --}}
                    <div class="mac-po-fin-left">
                        <div class="mac-po-card">
                            <div class="mac-po-card-header">
                                <span class="mac-po-card-label">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span>Skema Perpajakan &amp; TOP</span>
                                </span>
                            </div>
                            <div class="mac-po-kv-list">
                                <div class="mac-po-kv-row">
                                    <span class="mac-po-kv-key">Perlakuan Pajak</span>
                                    <span class="mac-po-kv-val" id="poDetailTaxTreatment">-</span>
                                </div>
                                <div class="mac-po-kv-row">
                                    <span class="mac-po-kv-key">Jenis Pajak</span>
                                    <span class="mac-po-kv-val" id="poDetailTaxName">-</span>
                                </div>
                                <div class="mac-po-kv-row">
                                    <span class="mac-po-kv-key">Tarif Pajak</span>
                                    <span class="mac-po-kv-val" id="poDetailTaxRate">-</span>
                                </div>
                                <div class="mac-po-kv-row">
                                    <span class="mac-po-kv-key">Termin Pembayaran</span>
                                    <span class="mac-po-kv-val" id="poDetailTopVal">-</span>
                                </div>
                            </div>
                        </div>

                        <div class="mac-po-card">
                            <div class="mac-po-card-header">
                                <span class="mac-po-card-label">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                                    <span>Catatan / Instruksi PO</span>
                                </span>
                            </div>
                            <div class="mac-po-notes-stack">
                                <div>
                                    <span class="mac-po-note-label">Catatan Dokumen (Note)</span>
                                    <p id="poDetailCatatan" class="mac-po-note-text">Tidak ada catatan khusus.</p>
                                </div>
                                <div class="mac-po-note-divider">
                                    <span class="mac-po-note-label">Catatan Tambahan (Remark)</span>
                                    <p id="poDetailRemark" class="mac-po-note-text">-</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: Kalkulasi Tagihan & Finansial --}}
                    <div class="mac-fin-summary-card">
                        <div class="mac-po-card-header">
                            <span class="mac-po-card-label">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Kalkulasi Tagihan &amp; Finansial</span>
                            </span>
                        </div>

                        <div class="mac-fin-rows">
                            <div id="poDetailSubtotalBrutoRow" class="mac-fin-row" style="display: none;">
                                <span class="mac-fin-key">Subtotal (Bruto)</span>
                                <strong id="poDetailSubtotalBruto" class="mac-fin-val tabular-nums">Rp 0</strong>
                            </div>
                            <div id="poDetailDiskonRow" class="mac-fin-row" style="display: none;">
                                <div>
                                    <span id="poDetailDiskonLabel" class="mac-fin-key">Diskon</span>
                                    <small id="poDetailDiskonPercentNote" class="mac-fin-sub"></small>
                                </div>
                                <span id="poDetailDiskon" class="mac-fin-val mac-fin-deduct tabular-nums">Rp 0</span>
                            </div>
                            <div id="poDetailPotonganRow" class="mac-fin-row" style="display: none;">
                                <span class="mac-fin-key">Potongan Harga</span>
                                <span id="poDetailPotongan" class="mac-fin-val mac-fin-deduct tabular-nums">Rp 0</span>
                            </div>
                            <div class="mac-fin-row mac-fin-row-highlight">
                                <span id="poDetailDppLabel" class="mac-fin-key-strong">Total (DPP)</span>
                                <strong id="poDetailDpp" class="mac-fin-val tabular-nums">Rp 0</strong>
                            </div>
                            <div id="poDetailPpnRow" class="mac-fin-row">
                                <div>
                                    <span id="poDetailPpnLabel" class="mac-fin-key">PPN</span>
                                    <small id="poDetailPpnSubNote" class="mac-fin-sub"></small>
                                </div>
                                <span id="poDetailPpn" class="mac-fin-val tabular-nums">Rp 0</span>
                            </div>
                            <div id="poDetailPphRow" class="mac-fin-row" style="display: none;">
                                <div>
                                    <span id="poDetailPphLabel" class="mac-fin-key">PPh</span>
                                    <small id="poDetailPphSubNote" class="mac-fin-sub"></small>
                                </div>
                                <span id="poDetailPph" class="mac-fin-val mac-fin-deduct tabular-nums">- Rp 0</span>
                            </div>
                            <div id="poDetailNoTaxRow" class="mac-fin-row" style="display: none;">
                                <span class="mac-fin-key">Pajak</span>
                                <span class="mac-fin-val tabular-nums">Rp 0</span>
                            </div>

                            <div class="mac-fin-total-box">
                                <div>
                                    <span class="mac-fin-total-label">Total Tagihan PO</span>
                                    <small class="mac-fin-total-sub">Seluruh nominal dalam Rupiah (IDR)</small>
                                </div>
                                <strong id="poDetailTotalTagihan" class="mac-fin-total-val tabular-nums">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- F. Tab Terpadu Riwayat Dokumen PO (4 Segmented Tabs Setara show.blade.php) --}}
                <div class="mac-po-table-wrap mac-po-tabs-card">
                    <div class="mac-po-tabs-header">
                        <div class="mac-po-segmented-tabs" role="tablist" aria-label="Riwayat Dokumen PO">
                            <button type="button" class="mac-po-tab-btn active" role="tab" aria-selected="true" data-po-modal-tab="grn">
                                <span>Kedatangan GRN</span>
                                <span id="poDetailGrnCount" class="mac-po-tab-count">0</span>
                            </button>
                            <button type="button" class="mac-po-tab-btn" role="tab" aria-selected="false" data-po-modal-tab="qc">
                                <span>Uji Mutu QC</span>
                                <span id="poDetailQcCount" class="mac-po-tab-count">0</span>
                            </button>
                            <button type="button" class="mac-po-tab-btn" role="tab" aria-selected="false" data-po-modal-tab="revisi">
                                <span>Riwayat Revisi</span>
                                <span id="poDetailRevisiCount" class="mac-po-tab-count">0</span>
                            </button>
                            <button type="button" class="mac-po-tab-btn" role="tab" aria-selected="false" data-po-modal-tab="retur">
                                <span>Retur Pembelian</span>
                                <span id="poDetailReturCount" class="mac-po-tab-count">0</span>
                            </button>
                        </div>

                        <a id="btnPoDetailQcQueue" href="{{ route('qc.inbound.index') }}" class="mac-po-btn-full">
                            <span>Antrean QC</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                    <div id="poDetailTabPanelGrn" class="mac-po-tab-panel active" data-po-modal-panel="grn" role="tabpanel">
                        <div id="poDetailGrnList"></div>
                    </div>

                    <div id="poDetailTabPanelQc" class="mac-po-tab-panel" data-po-modal-panel="qc" role="tabpanel">
                        <div id="poDetailQcList"></div>
                    </div>

                    <div id="poDetailTabPanelRevisi" class="mac-po-tab-panel" data-po-modal-panel="revisi" role="tabpanel">
                        <div id="poDetailRevisiList"></div>
                    </div>

                    <div id="poDetailTabPanelRetur" class="mac-po-tab-panel" data-po-modal-panel="retur" role="tabpanel">
                        <div id="poDetailReturList"></div>
                    </div>
                </div>

            </div>
        </div>

        {{-- 3. Window Statusbar / Footer --}}
        <div class="mac-po-statusbar">
            <div>
                <span id="poDetailItemCountInfo" class="mac-po-footer-info">Menampilkan 0 komoditas</span>
            </div>
            <div class="mac-po-footer-actions">
                <button type="button" class="btn-pill-outline" onclick="closePoDetailModal()">
                    Tutup
                </button>
                <a id="btnPoDetailBeritaAcara" href="#" target="_blank" class="btn-pill-outline mac-po-btn-danger-outline" style="display: none;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Berita Acara</span>
                </a>
                <a id="btnPoDetailTerima" href="#" class="btn-pill-outline" style="display: none;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Catat Terima</span>
                </a>
                <a id="btnPoDetailEdit" href="#" class="btn-pill-outline" style="display: none;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit PO</span>
                </a>
                <button type="button" id="btnPoDetailOpenHaccp" onclick="closePoDetailModal(); openPoHaccpModal(window.currentActivePoId)" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Form HACCP</span>
                </button>
                <a id="btnPoDetailPdf" href="#" target="_blank" class="btn-pill-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Cetak PDF</span>
                </a>
                <a id="btnPoDetailFullView" href="#" class="btn-pill-dark">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Buka Detail Full</span>
                </a>
            </div>
        </div>

    </div>
</div>
