<div id="modalDetailKasBank" class="kb-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalDetailTitle">
    <div class="kb-modal-dialog kb-modal-dialog--lg">
        <div class="kb-modal-header">
            <div class="kb-modal-title-wrap">
                <div class="kb-modal-icon-badge kb-badge-dark" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <div>
                    <h2 id="modalDetailTitle" class="kb-modal-title">Detail Rekening Kas &amp; Bank</h2>
                    <div class="kb-detail-subhead">
                        <span id="detail_kode_badge" class="kb-code-badge">-</span>
                        <span id="detail_tipe_badge" class="kb-type-badge kb-type-bank">-</span>
                    </div>
                </div>
            </div>
            <button type="button" class="kb-btn-close-modal" onclick="closeModal('modalDetailKasBank')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="kb-modal-body">
            <div class="kb-detail-balance-grid">
                <div class="kb-detail-stat-card">
                    <span class="kb-detail-stat-label">Saldo Awal</span>
                    <div id="detail_saldo_awal" class="kb-detail-stat-value font-mono">Rp 0</div>
                </div>
                <div class="kb-detail-stat-card kb-detail-stat-card--primary">
                    <span class="kb-detail-stat-label">Saldo Berjalan</span>
                    <div id="detail_saldo_berjalan" class="kb-detail-stat-value kb-detail-stat-value--primary font-mono">Rp 0</div>
                </div>
                <div class="kb-detail-stat-card">
                    <span class="kb-detail-stat-label">Total Mutasi</span>
                    <div id="detail_total_mutasi" class="kb-detail-stat-value font-mono">0 Transaksi</div>
                    <div id="detail_mutasi_flow" class="kb-detail-stat-sub font-mono">-</div>
                </div>
            </div>

            <div class="kb-detail-section">
                <div class="kb-detail-section-title">Akun COA Akuntansi Terhubung</div>
                <div id="detail_coa_card" class="kb-detail-coa-card">
                    <div class="kb-detail-coa-main">
                        <span id="detail_coa_code" class="kb-coa-code">-</span>
                        <span id="detail_coa_name" class="kb-detail-coa-name">-</span>
                    </div>
                    <span id="detail_coa_meta" class="kb-detail-coa-meta">-</span>
                </div>
            </div>

            <div class="kb-detail-section">
                <div class="kb-detail-section-title">Informasi Rekening</div>
                <dl class="kb-detail-dl">
                    <div class="kb-detail-dl-item">
                        <dt>Nama Rekening</dt>
                        <dd id="detail_nama_akun">-</dd>
                    </div>
                    <div class="kb-detail-dl-item">
                        <dt>Nama Bank / Unit</dt>
                        <dd id="detail_bank_nama">-</dd>
                    </div>
                    <div class="kb-detail-dl-item">
                        <dt>Nomor Rekening</dt>
                        <dd id="detail_nomor_rekening" class="font-mono">-</dd>
                    </div>
                    <div class="kb-detail-dl-item">
                        <dt>Atas Nama</dt>
                        <dd id="detail_atas_nama">-</dd>
                    </div>
                    <div class="kb-detail-dl-item">
                        <dt>Kantor Cabang</dt>
                        <dd id="detail_cabang">-</dd>
                    </div>
                    <div class="kb-detail-dl-item">
                        <dt>Terakhir Diperbarui</dt>
                        <dd id="detail_updated_at" class="font-mono">-</dd>
                    </div>
                    <div class="kb-detail-dl-item kb-detail-dl-item--full">
                        <dt>Keterangan</dt>
                        <dd id="detail_keterangan">-</dd>
                    </div>
                </dl>
            </div>

            <div class="kb-detail-section">
                <div class="kb-detail-section-head">
                    <span class="kb-detail-section-title">Riwayat Mutasi Terbaru</span>
                    <span class="kb-detail-section-note">5 transaksi terakhir</span>
                </div>
                <div class="kb-detail-table-wrap">
                    <table class="kb-detail-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Referensi &amp; Uraian</th>
                                <th>Arah</th>
                                <th class="text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody id="detail_recent_mutasi_body">
                            <tr>
                                <td colspan="4" class="kb-detail-empty">Memuat riwayat mutasi...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="kb-modal-footer kb-modal-footer--split">
            <div class="kb-modal-footer-links">
                <a id="detail_link_rk" href="{{ route('keuangan.kas_bank.rekening_koran') }}" class="kb-btn-modal-link">
                    Rekening Koran
                </a>
                <a id="detail_link_mutasi" href="{{ route('keuangan.kas_bank.mutasi') }}" class="kb-btn-modal-link">
                    Semua Mutasi
                </a>
            </div>
            <div class="kb-modal-footer-actions">
                @if (Auth::user()->canManageKasBank())
                    <button type="button" id="detail_btn_edit" class="kb-btn-modal-submit">Edit Rekening</button>
                @endif
                <button type="button" class="kb-btn-modal-cancel" onclick="closeModal('modalDetailKasBank')">Tutup</button>
            </div>
        </div>
    </div>
</div>
