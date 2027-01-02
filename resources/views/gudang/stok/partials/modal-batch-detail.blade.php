{{-- 
    Partial: Dossier & Traceability Batch Modal (Clean Enterprise Minimalist)
    File: resources/views/gudang/stok/partials/modal-batch-detail.blade.php
--}}
<div id="batchDetailModal" class="batch-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="batch-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="bmModalTitle" onclick="event.stopPropagation()">
        {{-- 1. HEADER MODAL --}}
        <div class="batch-modal-header">
            <div class="batch-modal-title-box">
                <span id="bmModalTitle" class="batch-modal-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    <span>Dossier &amp; Traceability Batch</span>
                </span>
                <span class="batch-no-pill">
                    <span id="bmBatchNoText">-</span>
                    <button type="button" class="batch-copy-btn" onclick="copyBatchNumber()" title="Salin nomor batch" aria-label="Salin nomor batch">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                    </button>
                </span>
                <span id="bmGradeBadge" class="batch-status-chip" style="display: none;"></span>
                <span id="bmStatusBadge" class="batch-status-chip" style="display: none;"></span>
            </div>
            <div class="batch-modal-header-actions">
                <kbd class="batch-kbd">esc</kbd>
                <button type="button" class="batch-modal-close-btn" onclick="closeBatchDetailModal()" title="Tutup (Esc)" aria-label="Tutup modal">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- 2. MODAL BODY --}}
        <div class="batch-modal-body">
            {{-- Loading State --}}
            <div id="bmLoadingState" class="batch-state-box">
                <div class="batch-spinner"></div>
                <div class="batch-state-title">Memuat Riwayat Dossier Batch...</div>
                <div class="batch-state-desc">Mengumpulkan data inbound QC, saldo gudang, dan pemakaian bahan</div>
            </div>

            {{-- Error State --}}
            <div id="bmErrorState" class="batch-state-box" style="display: none;">
                <div class="batch-error-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="batch-state-title" id="bmErrorMessage">Gagal memuat rincian batch.</div>
                <button type="button" class="btn-pill-outline" style="margin-top: 1rem;" onclick="retryFetchBatch()">
                    Coba Lagi
                </button>
            </div>

            {{-- Content Wrapper --}}
            <div id="bmContentWrapper" style="display: none;">
                {{-- A. 4 KPI SUMMARY CARDS --}}
                <div class="batch-kpi-grid">
                    {{-- Kolom 1: Barang & SKU --}}
                    <div class="batch-kpi-card">
                        <div class="batch-kpi-label">Komoditas &amp; Jenis</div>
                        <div class="batch-kpi-value batch-kpi-value-sm" id="bmBarangNm">-</div>
                        <div class="batch-kpi-sub">
                            <span id="bmBarangCd" class="batch-code-chip">-</span>
                            <span id="bmJenisNm">-</span>
                        </div>
                    </div>

                    {{-- Kolom 2: Total Sisa Stok --}}
                    <div class="batch-kpi-card">
                        <div class="batch-kpi-label">Sisa Stok Fisik</div>
                        <div class="batch-kpi-value tabular-nums">
                            <span id="bmTotalSisa">0</span>
                            <span id="bmSatuanNm" class="batch-kpi-unit">Unit</span>
                        </div>
                        <div class="batch-kpi-sub" id="bmStatusDesc">
                            Stok Tersedia
                        </div>
                    </div>

                    {{-- Kolom 3: Pemakaian & Gauge --}}
                    <div class="batch-kpi-card">
                        <div class="batch-kpi-label">Rasio Pemakaian</div>
                        <div class="batch-progress-wrapper">
                            <div class="batch-progress-track">
                                <div id="bmProgressBar" class="batch-progress-fill" style="width: 0%;"></div>
                            </div>
                            <div class="batch-progress-meta tabular-nums">
                                <span>Awal: <strong id="bmTotalAwal">0</strong></span>
                                <span>Keluar: <strong id="bmTotalKeluar" class="batch-text-danger">0</strong> (<span id="bmPctTerpakai">0%</span>)</span>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom 4: Asal-Usul (Origin) --}}
                    <div class="batch-kpi-card">
                        <div class="batch-kpi-label" id="bmOriginLabel">Asal Kedatangan</div>
                        <div class="batch-kpi-value batch-kpi-value-sm" id="bmOriginTitle">-</div>
                        <div class="batch-kpi-sub" id="bmOriginSub">-</div>
                    </div>
                </div>

                {{-- B. SEGMENTED TABS & CONTENT PANEL --}}
                <div class="batch-tabs-card">
                    <div class="batch-tabs-header">
                        <div class="batch-segmented-tabs" role="tablist" aria-label="Navigasi Dossier Batch">
                            <button type="button" class="batch-tab-item active" role="tab" aria-selected="true" onclick="switchBatchTab('tabSaldo')">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                                </svg>
                                <span>Saldo Gudang &amp; Grade</span>
                                <span class="batch-tab-badge" id="bmTabCountSaldo">0</span>
                            </button>
                            <button type="button" class="batch-tab-item" role="tab" aria-selected="false" onclick="switchBatchTab('tabInbound')">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span id="bmTabInboundTitle">Asal Penerimaan &amp; QC</span>
                                <span class="batch-tab-badge" id="bmTabCountInbound">0</span>
                            </button>
                            <button type="button" class="batch-tab-item" role="tab" aria-selected="false" onclick="switchBatchTab('tabOutbound')">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span>Riwayat Pemakaian</span>
                                <span class="batch-tab-badge" id="bmTabCountOutbound">0</span>
                            </button>
                            <button type="button" class="batch-tab-item" role="tab" aria-selected="false" onclick="switchBatchTab('tabLedger')">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Kartu Mutasi (Ledger)</span>
                                <span class="batch-tab-badge" id="bmTabCountLedger">0</span>
                            </button>
                        </div>
                    </div>

                    <div class="batch-tabs-body">
                        {{-- TAB 1: Saldo Fisik & Gudang --}}
                        <div id="pane-tabSaldo" class="batch-tab-pane active" role="tabpanel">
                            <div class="batch-section-head">
                                <span class="batch-section-title">Rincian Saldo Batch per Lokasi Gudang &amp; Grade</span>
                                <span class="batch-section-sub">Mendukung multi-grade dalam satu nomor batch</span>
                            </div>

                            <div class="batch-table-scroll">
                                <table class="batch-table">
                                    <thead>
                                        <tr>
                                            <th class="col-center" style="width: 40px;">No</th>
                                            <th>Lokasi Gudang</th>
                                            <th class="col-center" style="width: 110px;">Grade</th>
                                            <th class="col-center">Tgl Expired</th>
                                            <th class="col-right">Qty Awal</th>
                                            <th class="col-right">Terpakai</th>
                                            <th class="col-right">Sisa Qty</th>
                                            @if($canViewHarga ?? false)
                                                <th class="col-right">Harga Satuan</th>
                                            @endif
                                            @if($canViewNilai ?? false)
                                                <th class="col-right">Sisa Nilai</th>
                                            @endif
                                            <th class="col-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bmSaldoTbody"></tbody>
                                </table>
                            </div>
                        </div>

                        {{-- TAB 2: Asal-Usul Kedatangan & QC Masuk --}}
                        <div id="pane-tabInbound" class="batch-tab-pane" role="tabpanel">
                            {{-- Bagian A: Jika Batch Hasil Produksi WIP / FG --}}
                            <div id="bmInboundProduksiBox" style="display: none; margin-bottom: 1.25rem;">
                                <div class="batch-prod-card">
                                    <div class="batch-prod-card-head">
                                        <span class="batch-section-title">
                                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                            </svg>
                                            <span>Diproduksi dari Lembar Kerja Produksi Harian</span>
                                        </span>
                                        <span id="bmProdNoBadge" class="batch-code-chip">-</span>
                                    </div>
                                    <div class="batch-prod-meta-grid">
                                        <div><span class="batch-meta-key">Tgl Produksi:</span> <strong id="bmProdTgl">-</strong></div>
                                        <div><span class="batch-meta-key">Lini:</span> <strong id="bmProdLini">-</strong></div>
                                        <div><span class="batch-meta-key">Varietas Singkong:</span> <strong id="bmProdVarietas">-</strong></div>
                                        <div><span class="batch-meta-key">Rendemen:</span> <strong id="bmProdRendemen">-</strong></div>
                                        @if($canViewHarga ?? false)
                                            <div><span class="batch-meta-key">HPP per Kg:</span> <strong id="bmProdHpp">-</strong></div>
                                        @endif
                                        <div><span class="batch-meta-key">Hasil Output:</span> <strong id="bmProdQtyHasil">-</strong></div>
                                    </div>
                                </div>

                                <div class="batch-section-head">
                                    <span class="batch-section-title">Bahan Baku &amp; Batch yang Digunakan</span>
                                </div>
                                <div class="batch-table-scroll">
                                    <table class="batch-table">
                                        <thead>
                                            <tr>
                                                <th>Nama Bahan Baku</th>
                                                <th>Nomor Batch Bahan</th>
                                                <th class="col-center">Grade</th>
                                                <th class="col-right">Jumlah Terpakai</th>
                                            </tr>
                                        </thead>
                                        <tbody id="bmProdBahanTbody"></tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- Bagian B: Penerimaan dari Supplier (GRN) --}}
                            <div id="bmInboundTerimaBox">
                                <div class="batch-section-head">
                                    <span class="batch-section-title">
                                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Dokumen Penerimaan Barang (Good Receipt)</span>
                                    </span>
                                </div>
                                <div class="batch-table-scroll" style="margin-bottom: 1.25rem;">
                                    <table class="batch-table">
                                        <thead>
                                            <tr>
                                                <th>No. GRN</th>
                                                <th>Tgl Terima</th>
                                                <th>Supplier</th>
                                                <th>No. Surat Jalan</th>
                                                <th>No. PO</th>
                                                <th>Gudang</th>
                                                <th class="col-center">Grade</th>
                                                <th class="col-right">Qty Masuk</th>
                                                @if($canViewHarga ?? false)
                                                    <th class="col-right">Harga Beli</th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody id="bmTerimaTbody"></tbody>
                                    </table>
                                </div>

                                {{-- Bagian C: Hasil Inspeksi QC Masuk --}}
                                <div class="batch-section-head">
                                    <span class="batch-section-title">
                                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Hasil Uji Kualitas Bahan Datang (Incoming QC)</span>
                                    </span>
                                    <span id="bmQcCountBadge" class="batch-status-chip is-muted"><span class="dot"></span><span>0 Tiket QC</span></span>
                                </div>
                                <div id="bmQcCardsContainer"></div>
                            </div>
                        </div>

                        {{-- TAB 3: Riwayat Pemakaian (Outbound) --}}
                        <div id="pane-tabOutbound" class="batch-tab-pane" role="tabpanel">
                            <div class="batch-section-head">
                                <span class="batch-section-title">Daftar Pengeluaran &amp; Pemakaian Bahan Batch</span>
                                <span class="batch-section-sub">Melacak alur pemakaian ke SPK Produksi atau packing</span>
                            </div>

                            <div class="batch-table-scroll">
                                <table class="batch-table">
                                    <thead>
                                        <tr>
                                            <th>No. Pemakaian</th>
                                            <th>Tgl Keluar</th>
                                            <th>Gudang Asal</th>
                                            <th>Tujuan Pemakaian</th>
                                            <th class="col-center">Grade</th>
                                            <th class="col-right">Qty Keluar</th>
                                            @if($canViewNilai ?? false)
                                                <th class="col-right">Total Nilai</th>
                                            @endif
                                            <th>Keterangan / SPK Terkait</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bmPakaiTbody"></tbody>
                                </table>
                            </div>
                        </div>

                        {{-- TAB 4: Kartu Mutasi Stok (Ledger Timeline) --}}
                        <div id="pane-tabLedger" class="batch-tab-pane" role="tabpanel">
                            <div class="batch-section-head">
                                <span class="batch-section-title">Jejak Kronologis Kartu Stok (Audit Trail Saldo Berjalan)</span>
                            </div>
                            <div id="bmLedgerTimeline" class="batch-timeline"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. MODAL FOOTER --}}
        <div class="batch-modal-footer">
            <div>
                <a id="bmBtnLedgerLink" href="#" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Buka Buku Kartu Stok Lengkap</span>
                </a>
            </div>
            <button type="button" class="btn-pill-dark" onclick="closeBatchDetailModal()">
                Tutup
            </button>
        </div>
    </div>
</div>
