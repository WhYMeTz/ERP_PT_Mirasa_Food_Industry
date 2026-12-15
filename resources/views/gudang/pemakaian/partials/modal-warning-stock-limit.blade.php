{{-- MODAL PERINGATAN KUANTITAS MELEBIHI SISA STOK BATCH (STOCK LIMIT EXCEEDED) --}}
<div id="modalWarningStockLimit" class="pk-modal-overlay">
    <div class="pk-modal-box is-danger" style="max-width: 720px;">
        <div class="pk-modal-head is-danger">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon is-danger">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="stockLimitModalTitle" class="pk-modal-head-title">
                        Validasi Stok: Kuantitas Melebihi Saldo Bebas / Bentrok DRAFT
                    </h3>
                    <div id="stockLimitModalSub" class="pk-modal-head-sub">
                        Kuantitas melebihi sisa bebas batch atau batch telah terikat di dokumen DRAFT lain.
                    </div>
                </div>
            </div>
            <button type="button" onclick="closeWarningStockLimitModal()" class="pk-modal-close-btn" title="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <p style="font-size: 0.85rem; color: #334155; margin-top: 0; margin-bottom: 0.75rem; line-height: 1.5;">
                Sistem mendeteksi <strong>kuantitas pengeluaran melebihi sisa bebas atau batch telah terikat di dokumen DRAFT lain</strong>. Anda dapat memecah baris secara <strong>Khusus Grade Sama</strong> atau <strong>Campur (Semua Grade)</strong>:
            </p>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 1rem; max-height: 260px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                    <thead style="background: #f1f5f9; color: #475569; font-weight: 700; border-bottom: 1px solid #cbd5e1;">
                        <tr>
                            <th style="padding: 0.55rem 0.65rem;">Nama Bahan &amp; Baris</th>
                            <th style="padding: 0.55rem 0.65rem; color: #b45309;">Batch Dipilih</th>
                            <th style="padding: 0.55rem 0.65rem; text-align: right;">Diminta</th>
                            <th style="padding: 0.55rem 0.65rem; text-align: right; color: #059669;">Sisa Bebas</th>
                            <th style="padding: 0.55rem 0.65rem; text-align: center;">Pilihan Pemecahan</th>
                        </tr>
                    </thead>
                    <tbody id="stockLimitWarningListBody">
                        {{-- Diisi secara dinamis oleh JS --}}
                    </tbody>
                </table>
            </div>

            <div class="pk-modal-info-box">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <strong>Pilihan Pemecahan Otomatis:</strong>
                    <div style="margin-top: 0.2rem;">
                        &bull; <strong>Pecah Sesuai Grade Asal:</strong> Mengambil sisa kuantitas hanya dari batch sesama grade.<br>
                        &bull; <strong>Pecah Campur (Semua Grade):</strong> Mengambil sisa kuantitas dari batch tertua FIFO yang tersedia di gudang.
                    </div>
                </div>
            </div>

            <div class="pk-modal-footer-actions">
                <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    <button type="button" onclick="applyAutoSplitAllViolations('SAME_GRADE')" class="btn-modal-emerald">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span>Pecah Semua (Sesuai Grade Asal)</span>
                    </button>
                    <button type="button" onclick="applyAutoSplitAllViolations('CAMPUR')" class="btn-modal-amber">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Pecah Semua (Campur / FIFO)</span>
                    </button>
                </div>

                <button type="button" onclick="closeWarningStockLimitModal()" class="btn-modal-outline">
                    Tutup &amp; Koreksi Manual
                </button>
            </div>
        </div>
    </div>
</div>
