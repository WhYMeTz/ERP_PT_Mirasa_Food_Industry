{{-- MODAL POPUP DETAIL MASTER SUPPLIER (Harmonized with PO Detail Modal) --}}
<div id="modalDetailSupplier" class="sup-modal-backdrop mac-sup-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalDetailSupplierTitle">
    <div class="sup-modal-dialog mac-sup-dialog">

        {{-- 1. Window Header --}}
        <div class="mac-sup-header">
            <div class="mac-sup-header-left">
                <div class="mac-sup-kicker">DETAIL MASTER SUPPLIER</div>
                <div class="mac-sup-title-row">
                    <h3 id="modalDetailSupplierTitle" class="mac-sup-title">Detail Supplier</h3>
                    <span id="supDetailCodeBadge" class="mac-sup-code-pill">-</span>
                    <span id="supDetailStatusBadge" class="sup-badge-status is-active">
                        <span class="sup-status-dot"></span>
                        <span>Aktif</span>
                    </span>
                </div>
            </div>

            <div class="mac-sup-header-actions">
                <a id="supDetailFullPageLink" href="#" class="mac-sup-btn-full" title="Buka Halaman Detail Lengkap">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <span>Layar Penuh</span>
                </a>
                <button type="button" class="mac-sup-close-btn" onclick="closeSupModal('modalDetailSupplier')" aria-label="Tutup">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- 2. Window Body --}}
        <div class="mac-sup-body">
            <div id="supDetailLoading" class="mac-sup-loading-state is-hidden">
                <div class="mac-sup-spinner"></div>
                <p class="mac-sup-loading-text">Memuat detail supplier...</p>
            </div>

            <div id="supDetailError" class="mac-sup-error-state is-hidden" role="alert">
                <div class="mac-sup-error-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h4 class="mac-sup-error-title">Gagal Memuat Detail Supplier</h4>
                <p class="mac-sup-error-desc">Terjadi kesalahan saat mengambil data master supplier.</p>
                <button type="button" class="btn-pill-outline" onclick="closeSupModal('modalDetailSupplier')">Tutup</button>
            </div>

            <div id="supDetailContent" class="mac-sup-content">
                {{-- A. 4 Ringkasan Metrik --}}
                <div class="mac-sup-kpi-grid">
                    <div class="mac-sup-kpi-card">
                        <div class="mac-sup-kpi-top">
                            <span class="mac-sup-kpi-label">Total PO</span>
                        </div>
                        <div class="mac-sup-kpi-value tabular-nums" id="supDetailStatTotalPo">0 PO</div>
                        <div class="mac-sup-kpi-footer tabular-nums" id="supDetailStatNilaiPo">Rp 0</div>
                    </div>

                    <div class="mac-sup-kpi-card">
                        <div class="mac-sup-kpi-top">
                            <span class="mac-sup-kpi-label">Total Tagihan Hutang</span>
                        </div>
                        <div class="mac-sup-kpi-value tabular-nums" id="supDetailStatTotalTagihan">Rp 0</div>
                        <div class="mac-sup-kpi-footer tabular-nums" id="supDetailStatTotalFaktur">0 faktur</div>
                    </div>

                    <div class="mac-sup-kpi-card">
                        <div class="mac-sup-kpi-top">
                            <span class="mac-sup-kpi-label">Sisa Hutang Aktif</span>
                        </div>
                        <div class="mac-sup-kpi-value tabular-nums" id="supDetailStatSisaHutang">Rp 0</div>
                        <div class="mac-sup-kpi-footer" id="supDetailStatTopSub">TOP standar: 14 hari</div>
                    </div>

                    <div class="mac-sup-kpi-card">
                        <div class="mac-sup-kpi-top">
                            <span class="mac-sup-kpi-label">Kode Batch Singkat</span>
                        </div>
                        <div class="mac-sup-kpi-value sup-m-mono" id="supDetailBatchPreview">-</div>
                        <div class="mac-sup-kpi-footer">Singkatan otomatis batch</div>
                    </div>
                </div>

                {{-- B. Grid Kartu Info (2 Kolom) --}}
                <div class="mac-sup-meta-grid">
                    {{-- Kartu 1: Profil & Klasifikasi --}}
                    <div class="mac-sup-card">
                        <div class="mac-sup-card-header">
                            <span class="mac-sup-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span>Profil &amp; Klasifikasi</span>
                            </span>
                            <span class="mac-sup-badge-pill">Master</span>
                        </div>
                        <div class="mac-sup-kv-list">
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Kode Supplier</span>
                                <span class="mac-sup-kv-val sup-m-mono" id="supDetailCd">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Nama Supplier</span>
                                <span class="mac-sup-kv-val" id="supDetailNm">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Jenis Supplier</span>
                                <span class="mac-sup-kv-val" id="supDetailJenis">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Kota / Kabupaten</span>
                                <span class="mac-sup-kv-val" id="supDetailKota">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Alamat</span>
                                <span class="mac-sup-kv-val" id="supDetailAlamat">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Kartu 2: Kontak, Pajak & Rekening Pembayaran --}}
                    <div class="mac-sup-card">
                        <div class="mac-sup-card-header">
                            <span class="mac-sup-card-label">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                <span>Kontak, Pajak &amp; Rekening Pembayaran</span>
                            </span>
                            <span class="mac-sup-badge-pill">Administrasi</span>
                        </div>
                        <div class="mac-sup-kv-list">
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">PIC / Contact Person</span>
                                <span class="mac-sup-kv-val" id="supDetailCp">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Telepon / WhatsApp</span>
                                <span class="mac-sup-kv-val" id="supDetailKontak">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Email</span>
                                <span class="mac-sup-kv-val" id="supDetailEmail">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">NPWP</span>
                                <span class="mac-sup-kv-val sup-m-mono" id="supDetailNpwp">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Bank &amp; Rekening</span>
                                <span class="mac-sup-kv-val" id="supDetailBankRek">-</span>
                            </div>
                            <div class="mac-sup-kv-row">
                                <span class="mac-sup-kv-key">Term of Payment (TOP)</span>
                                <span class="mac-sup-kv-val" id="supDetailTop">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Meta Bar Pembuat & Pengubah --}}
                <div class="mac-sup-meta-bar">
                    <div>
                        <span class="mac-sup-meta-label">Dibuat oleh:</span>
                        <strong id="supDetailCreatedBy">-</strong>
                        <span id="supDetailCreatedAt" class="mac-sup-meta-time">-</span>
                    </div>
                    <div>
                        <span class="mac-sup-meta-label">Diubah terakhir:</span>
                        <strong id="supDetailUpdatedBy">-</strong>
                        <span id="supDetailUpdatedAt" class="mac-sup-meta-time">-</span>
                    </div>
                </div>

                {{-- C. Tabel Riwayat PO Terbaru --}}
                <div class="mac-sup-table-wrap">
                    <div class="mac-sup-table-header">
                        <span class="mac-sup-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <span>Riwayat PO Terbaru</span>
                        </span>
                        <span id="supDetailPoCountBadge" class="mac-sup-badge-pill">Maks. 10</span>
                    </div>
                    <div class="mac-sup-table-scroll">
                        <table class="mac-sup-table">
                            <thead>
                                <tr>
                                    <th>No. PO</th>
                                    <th>Tanggal PO</th>
                                    <th>Status</th>
                                    <th class="col-right">Total Nominal</th>
                                </tr>
                            </thead>
                            <tbody id="supDetailRecentPosBody">
                                <tr>
                                    <td colspan="4" class="sup-detail-empty-cell">Belum ada transaksi Purchase Order.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- D. Riwayat Audit & Perubahan Data --}}
                <div class="mac-sup-table-wrap">
                    <div class="mac-sup-table-header">
                        <span class="mac-sup-card-label">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Riwayat Audit &amp; Perubahan Data</span>
                        </span>
                        <span id="supDetailAuditCountBadge" class="mac-sup-badge-pill">0 Aktivitas</span>
                    </div>
                    <div id="supDetailAuditList" class="mac-sup-audit-list">
                        <div class="sup-detail-empty-cell">Belum ada catatan audit perubahan.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Window Statusbar / Footer --}}
        <div class="mac-sup-statusbar">
            <div>
                <span id="supDetailFooterInfo" class="mac-sup-footer-info">Data Master Supplier</span>
            </div>
            <div class="mac-sup-footer-actions">
                <button type="button" class="btn-pill-outline" onclick="closeSupModal('modalDetailSupplier')">
                    Tutup
                </button>
                @if (Auth::user()?->canDeleteMasterSupplier())
                    <button type="button" id="btnDetailDeleteSupplier" class="btn-pill-danger-outline">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Hapus</span>
                    </button>
                @endif
                @if (Auth::user()?->canEditMasterSupplier())
                    <button type="button" id="btnDetailEditSupplier" class="btn-pill-dark">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span>Edit Supplier</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
