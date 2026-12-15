{{-- MODAL PERINGATAN FIFO: MEMILIH BATCH LEBIH BARU PADAHAL ADA BATCH LEBIH LAMA --}}
<div id="modalWarningFifo" class="pk-modal-overlay">
    <div class="pk-modal-box is-warning" style="max-width: 620px;">
        <div class="pk-modal-head is-warning">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon is-warning">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="pk-modal-head-title">Peringatan Urutan FIFO (First-In First-Out)</h3>
                    <div class="pk-modal-head-sub">Terdapat Pemilihan Batch Baru Padahal Masih Ada Batch Terlama</div>
                </div>
            </div>
            <button type="button" onclick="closeWarningFifoModal()" class="pk-modal-close-btn" title="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <p style="font-size: 0.85rem; color: #334155; margin-top: 0; margin-bottom: 0.75rem; line-height: 1.5;">
                Sistem mendeteksi Anda memilih <strong>batch yang lebih baru</strong> pada bahan berikut, padahal masih tersedia <strong>batch paling lama</strong> yang seharusnya diprioritaskan untuk diproduksi:
            </p>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 1rem; max-height: 240px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                    <thead style="background: #f1f5f9; color: #475569; font-weight: 700; border-bottom: 1px solid #cbd5e1;">
                        <tr>
                            <th style="padding: 0.5rem 0.65rem;">Nama Bahan &amp; Grade</th>
                            <th style="padding: 0.5rem 0.65rem; color: #b45309;">Batch Dipilih (Baru)</th>
                            <th style="padding: 0.5rem 0.65rem; color: #059669;">Batch Tertua (Harus Dipakai)</th>
                        </tr>
                    </thead>
                    <tbody id="fifoWarningListBody">
                        {{-- Diisi secara dinamis oleh JS --}}
                    </tbody>
                </table>
            </div>

            <div class="pk-modal-warn-box">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <strong>Risiko Mutu Operasional:</strong> Bahan baku singkong dan bahan pangan memiliki masa simpan terbatas. Melompati batch tertua dapat menyebabkan <strong>bahan lama mengendap, susut, atau membusuk</strong> di bak/gudang penampungan.
                </div>
            </div>

            <div id="overrideReasonContainer" style="margin-bottom: 1.15rem;">
                <label for="override_reason_input" style="display: block; font-size: 0.8rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
                    Alasan Melompati Batch Tertua (Wajib diisi jika tetap ingin melanjutkan):
                </label>
                <input type="text" id="override_reason_input" placeholder="Contoh: Batch lama sedang karantina / permintaan formula khusus kepala produksi" class="toolbar-input" style="height: 36px !important; min-height: 36px !important; font-size: 0.825rem !important;">
                <div id="overrideReasonError" style="display: none; margin-top: 0.35rem; font-size: 0.775rem; font-weight: 600; color: #dc2626;"></div>
            </div>

            <div class="pk-modal-footer-actions">
                <button type="button" onclick="applyFixAllToOldestBatch()" class="btn-modal-emerald">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Perbaiki Otomatis ke Batch Tertua</span>
                </button>

                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <button type="button" onclick="closeWarningFifoModal()" class="btn-modal-outline">
                        Batal &amp; Cek Ulang
                    </button>
                    <button type="button" onclick="proceedOverrideFifoSubmit()" class="btn-modal-amber">
                        Tetap Simpan (Override FIFO)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
