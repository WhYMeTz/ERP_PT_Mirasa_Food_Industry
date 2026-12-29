{{-- Modal Detail Pengajuan Pembayaran Hutang & Alasan Penolakan (Sesuai Standar AGENTS.md) --}}
<div id="modalDetailPengajuanBayar"
     class="modal-backdrop-custom"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalDetailPengajuanTitle"
     style="display: none;">
    <div class="modal-dialog-custom modal-dialog-pengajuan">
        <div id="detailPengajuanHeader" class="modal-header-custom modal-pengajuan-header is-pending">
            <div class="modal-pengajuan-title-wrap">
                <span id="detailPengajuanNoText" class="modal-pengajuan-no">PENGAJUAN #0</span>
                <span id="detailPengajuanStatusBadge" class="pill-status pill-status-pending">
                    <span class="pill-dot"></span>
                    <span id="detailPengajuanStatusText">Menunggu Approval</span>
                </span>
            </div>
            <button type="button"
                    class="modal-close-btn"
                    onclick="closeDetailPengajuanModal()"
                    aria-label="Tutup modal">&times;</button>
        </div>

        <div class="modal-body-custom modal-pengajuan-body">
            <h3 id="modalDetailPengajuanTitle" class="sr-only">Detail Pengajuan Pembayaran Hutang</h3>

            {{-- Kotak Alasan Penolakan (Tampil hanya saat status DITOLAK) --}}
            <div id="detailPengajuanRejectBox" class="pengajuan-reject-box" style="display: none;">
                <div class="pengajuan-reject-head">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Alasan Penolakan</span>
                </div>
                <p id="detailPengajuanAlasanTolak" class="pengajuan-reject-text">-</p>
                <div class="pengajuan-reject-meta">
                    <span>Diproses oleh: <strong id="detailPengajuanPemroses">-</strong></span>
                    <span>&bull;</span>
                    <span id="detailPengajuanDiprosesPada">-</span>
                </div>
            </div>

            {{-- Ringkasan Informasi Pengajuan --}}
            <div class="pengajuan-info-grid">
                <div class="pengajuan-info-item">
                    <span class="pengajuan-info-label">Pengaju</span>
                    <span id="detailPengajuanPengaju" class="pengajuan-info-val">-</span>
                </div>
                <div class="pengajuan-info-item">
                    <span class="pengajuan-info-label">Tanggal Pengajuan</span>
                    <span id="detailPengajuanTglPengajuan" class="pengajuan-info-val">-</span>
                </div>
                <div class="pengajuan-info-item">
                    <span class="pengajuan-info-label">Supplier</span>
                    <span id="detailPengajuanSupplier" class="pengajuan-info-val">-</span>
                </div>
                <div class="pengajuan-info-item">
                    <span class="pengajuan-info-label">Tanggal Bayar</span>
                    <span id="detailPengajuanTglBayar" class="pengajuan-info-val">-</span>
                </div>
                <div class="pengajuan-info-item">
                    <span class="pengajuan-info-label">Kas / Bank &amp; Metode</span>
                    <span id="detailPengajuanKasMetode" class="pengajuan-info-val">-</span>
                </div>
                <div class="pengajuan-info-item">
                    <span class="pengajuan-info-label">No. Referensi</span>
                    <span id="detailPengajuanNoRef" class="pengajuan-info-val pengajuan-mono">-</span>
                </div>
                <div class="pengajuan-info-item pengajuan-info-item--full">
                    <span class="pengajuan-info-label">Catatan</span>
                    <span id="detailPengajuanCatatan" class="pengajuan-info-val">-</span>
                </div>
            </div>

            {{-- Total Bayar & Penyesuaian --}}
            <div class="pengajuan-summary-box">
                <div class="pengajuan-summary-row pengajuan-summary-main">
                    <span>Total Pembayaran Diajukan</span>
                    <strong id="detailPengajuanTotalBayar" class="pengajuan-total-val">Rp 0</strong>
                </div>
                <div id="detailPengajuanAdjustmentsWrap" class="pengajuan-adjustments-wrap" style="display: none;">
                    <div id="detailAdjBiayaAdminRow" class="pengajuan-summary-row pengajuan-summary-sub" style="display: none;">
                        <span>Biaya Admin Bank</span>
                        <span id="detailAdjBiayaAdminVal">Rp 0</span>
                    </div>
                    <div id="detailAdjPotonganRow" class="pengajuan-summary-row pengajuan-summary-sub" style="display: none;">
                        <span>Potongan Pelunasan</span>
                        <span id="detailAdjPotonganVal">Rp 0</span>
                    </div>
                    <div id="detailAdjSelisihRow" class="pengajuan-summary-row pengajuan-summary-sub" style="display: none;">
                        <span>Selisih Pembulatan</span>
                        <span id="detailAdjSelisihVal">Rp 0</span>
                    </div>
                </div>
            </div>

            {{-- Daftar Faktur / Tagihan yang Diajukan --}}
            <div class="pengajuan-alloc-section">
                <div class="pengajuan-alloc-title">
                    Faktur / Tagihan yang Diajukan (<span id="detailPengajuanAllocCount">0</span>)
                </div>
                <div class="pengajuan-alloc-table-wrap">
                    <table class="pengajuan-alloc-table">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th class="col-right">Nominal Alokasi</th>
                            </tr>
                        </thead>
                        <tbody id="detailPengajuanAllocBody">
                            <tr>
                                <td colspan="2" class="pengajuan-alloc-empty">Tidak ada data alokasi tagihan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="modal-footer-custom modal-pengajuan-footer">
            <button type="button" class="btn-pill-outline btn-pill-sm" onclick="closeDetailPengajuanModal()">
                Tutup
            </button>
            <button type="button"
                    id="btnBatalPengajuanModal"
                    class="btn-pill-outline btn-pill-sm"
                    style="display: none; color: #dc2626; border-color: #fecaca;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>Batalkan Pengajuan</span>
            </button>
            <a id="btnEditPengajuanModal"
               href="#"
               class="btn-pill-dark btn-pill-sm"
               style="display: none;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                <span>Edit Pengajuan</span>
            </a>
            <a id="btnAjukanUlangPengajuan"
               href="#"
               class="btn-pill-dark btn-pill-sm"
               style="display: none;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Ajukan Ulang Pembayaran</span>
            </a>
        </div>
    </div>
</div>
