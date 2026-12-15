{{-- MODAL PERINGATAN KONFIRMASI SIMPAN DOKUMEN PEMAKAIAN (BPPB) PERIODE BULAN SEBELUMNYA --}}
<div id="modalConfirmPreviousMonth" class="pk-modal-overlay no-print">
    <div class="pk-modal-box is-warning" style="max-width: 540px;">
        <div class="pk-modal-head is-warning">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon is-warning">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong id="mcpmTitle" class="pk-modal-head-title" style="display: block;">Peringatan Dokumen Pengeluaran (BPPB)</strong>
                    <span id="mcpmSubtitle" class="pk-modal-head-sub">Perhatian khusus penomoran dokumen &amp; periode pembukuan pemakaian</span>
                </div>
            </div>
            <button type="button" onclick="closePreviousMonthModal()" class="pk-modal-close-btn" title="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.15rem; font-size: 0.85rem;">
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.45rem; border-bottom: 1px dashed #cbd5e1; margin-bottom: 0.45rem;">
                    <span style="color: #64748b;">Nomor BPPB Diinput:</span>
                    <strong id="mcpmPakaiNo" class="text-mono" style="color: #0f172a; font-size: 0.925rem;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding-bottom: 0.45rem; border-bottom: 1px dashed #cbd5e1; margin-bottom: 0.45rem;">
                    <span style="color: #64748b;">Tanggal Fisik Pengeluaran:</span>
                    <strong id="mcpmPakaiTgl" style="color: #b45309;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding-top: 0.15rem;">
                    <span style="color: #64748b;">Periode Aktif Saat Ini:</span>
                    <strong style="color: #059669;">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('F Y') }}</strong>
                </div>
            </div>

            <div class="pk-modal-warn-box">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <strong style="display: block; font-size: 0.825rem; margin-bottom: 0.25rem;">Perhatian Operasional Gudang &amp; Logistik:</strong>
                    <div id="mcpmAlertContent">
                        {{-- Diisi secara dinamis oleh JavaScript --}}
                    </div>
                </div>
            </div>

            <p id="mcpmQuestion" style="font-size: 0.825rem; color: #475569; margin: 0 0 1.15rem 0; line-height: 1.45; font-weight: 500;">
                Apakah Anda yakin data yang dimasukkan sudah benar dan ingin tetap melanjutkan penyimpanan dokumen pengeluaran ini?
            </p>

            <div class="pk-modal-footer-end">
                <button type="button" onclick="closePreviousMonthModal()" class="btn-modal-outline">
                    Periksa Kembali / Batal
                </button>
                <button type="button" id="btnConfirmSubmitPreviousMonth" class="btn-modal-amber">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Lanjutkan Simpan</span>
                </button>
            </div>
        </div>
    </div>
</div>
