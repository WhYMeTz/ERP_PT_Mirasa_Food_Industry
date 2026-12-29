@push('styles')
    <link rel="stylesheet" href="{{ asset('css/akuntansi/jurnal/modal-detail-jurnal.css') }}?v={{ file_exists(public_path('css/akuntansi/jurnal/modal-detail-jurnal.css')) ? filemtime(public_path('css/akuntansi/jurnal/modal-detail-jurnal.css')) : time() }}">
@endpush

<div id="modalDetailJurnal"
     class="jurnal-modal-overlay"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalDetailJurnalTitle"
     aria-hidden="true"
     onclick="if (event.target.id === 'modalDetailJurnal') closeModalDetailJurnal();">
    <div class="jurnal-modal-frame" onclick="event.stopPropagation()">
        <div class="jurnal-modal-header">
            <div class="jurnal-modal-title-group">
                <span class="jurnal-modal-icon" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
                <div class="jurnal-modal-heading-wrap">
                    <h2 id="modalDetailJurnalTitle" class="jurnal-modal-title">Rincian Jurnal Umum</h2>
                    <div class="jurnal-modal-title-badges">
                        <span id="modalJurnalNo" class="jurnal-modal-no-badge">-</span>
                        <span id="modalJurnalRevisiBadge" class="jurnal-modal-revisi-badge" hidden>Revisi ke-1</span>
                    </div>
                </div>
            </div>

            <button type="button"
                    class="jurnal-modal-close-btn"
                    onclick="closeModalDetailJurnal()"
                    aria-label="Tutup jendela rincian jurnal">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="jurnal-modal-body">
            <div id="modalJurnalLoading" class="jurnal-modal-state" role="status" aria-live="polite">
                <span class="jurnal-modal-spinner" aria-hidden="true"></span>
                <p class="jurnal-modal-state-text">Memuat rincian jurnal transaksi...</p>
            </div>

            <div id="modalJurnalError" class="jurnal-modal-state jurnal-modal-state-error" role="alert" hidden>
                <div class="jurnal-modal-error-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <p id="modalJurnalErrorMsg" class="jurnal-modal-error-text">Gagal memuat rincian jurnal transaksi.</p>
                <button type="button"
                        class="btn-jurnal-modal-retry"
                        onclick="retryModalDetailJurnal()">
                    Muat Ulang
                </button>
            </div>

            <div id="modalJurnalContent" hidden>
                <div id="modalJurnalTabs" class="jurnal-modal-tabs" role="tablist" aria-label="Tampilan detail jurnal" hidden>
                    <button type="button"
                            id="tabBtnJurnalDetail"
                            class="jurnal-modal-tab-btn is-active"
                            role="tab"
                            aria-selected="true"
                            aria-controls="panelJurnalDetail"
                            onclick="switchJurnalModalTab('detail')">
                        <span>Rincian Jurnal Aktif</span>
                    </button>
                    <button type="button"
                            id="tabBtnJurnalRevisions"
                            class="jurnal-modal-tab-btn"
                            role="tab"
                            aria-selected="false"
                            aria-controls="panelJurnalRevisions"
                            onclick="switchJurnalModalTab('revisions')">
                        <span>Riwayat Revisi Jurnal (<span id="modalJurnalRevisionCount">0</span>)</span>
                    </button>
                </div>

                <div id="panelJurnalDetail" role="tabpanel" aria-labelledby="tabBtnJurnalDetail">
                    <div class="jurnal-meta-grid">
                        <div class="jurnal-meta-cell">
                            <span class="jurnal-meta-label">Tanggal Jurnal</span>
                            <div id="modalJurnalTgl" class="jurnal-meta-value">-</div>
                        </div>
                        <div class="jurnal-meta-cell">
                            <span class="jurnal-meta-label">Tipe Transaksi</span>
                            <div id="modalJurnalTipe" class="jurnal-meta-value">-</div>
                        </div>
                        <div class="jurnal-meta-cell">
                            <span class="jurnal-meta-label">No. Referensi</span>
                            <div id="modalJurnalRef" class="jurnal-meta-value jurnal-meta-mono">-</div>
                        </div>
                        <div class="jurnal-meta-cell">
                            <span class="jurnal-meta-label">Operator</span>
                            <div id="modalJurnalCreatedBy" class="jurnal-meta-value jurnal-meta-muted">-</div>
                        </div>
                    </div>

                    <div class="jurnal-desc-box">
                        <span class="jurnal-desc-label">Keterangan / Memo</span>
                        <p id="modalJurnalKeterangan" class="jurnal-desc-text">-</p>
                    </div>

                    <div class="jurnal-table-card">
                        <div class="jurnal-table-scroll">
                            <table class="jurnal-entry-table">
                                <thead>
                                    <tr>
                                        <th class="jcol-coa">Akun COA</th>
                                        <th class="jcol-ket">Keterangan Baris</th>
                                        <th class="jcol-num">Debet</th>
                                        <th class="jcol-num">Kredit</th>
                                    </tr>
                                </thead>
                                <tbody id="modalJurnalLinesTbody"></tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="jurnal-tfoot-label">Total</td>
                                        <td id="modalJurnalTotalDebet" class="jurnal-tfoot-amount">Rp 0</td>
                                        <td id="modalJurnalTotalKredit" class="jurnal-tfoot-amount">Rp 0</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div id="modalJurnalBalanceBanner" class="jurnal-audit-banner is-balanced">
                        <div class="jurnal-audit-left">
                            <span id="modalJurnalBalanceIcon" class="jurnal-audit-icon" aria-hidden="true">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <span id="modalJurnalBalanceText" class="jurnal-audit-text">Jurnal berpasangan seimbang (Balanced).</span>
                        </div>
                        <span id="modalJurnalBalancePill" class="jurnal-audit-pill">Double Entry Valid</span>
                    </div>
                </div>

                <div id="panelJurnalRevisions" role="tabpanel" aria-labelledby="tabBtnJurnalRevisions" hidden>
                    <div class="jurnal-rev-toolbar">
                        <div class="jurnal-rev-summary-info">
                            <span class="jurnal-rev-summary-title">Riwayat Kronologis Versi Jurnal</span>
                            <span id="modalRevisionSummaryMeta" class="jurnal-rev-summary-meta">-</span>
                        </div>
                        <button type="button"
                                id="btnToggleAllRevisionCoa"
                                class="btn-rev-toggle-all"
                                data-state="collapsed"
                                aria-expanded="false"
                                onclick="toggleAllRevisionCoa()">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            <span id="labelToggleAllRevisionCoa">Buka Semua Rincian COA</span>
                        </button>
                    </div>

                    <div id="modalRevisionList" class="jurnal-rev-list"></div>
                </div>
            </div>
        </div>

        <div class="jurnal-modal-footer">
            <button type="button"
                    class="btn-jurnal-modal-close"
                    onclick="closeModalDetailJurnal()">
                Tutup
            </button>
        </div>
    </div>
</div>
