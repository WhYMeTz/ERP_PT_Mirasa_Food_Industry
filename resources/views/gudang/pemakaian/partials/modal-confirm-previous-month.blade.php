{{-- MODAL PERINGATAN KONFIRMASI SIMPAN DOKUMEN PEMAKAIAN (BPPB) PERIODE BULAN SEBELUMNYA --}}
<div id="modalConfirmPreviousMonth" class="pk-modal-overlay no-print">
    <div class="pk-modal-box" style="max-width: 540px;" role="dialog" aria-modal="true" aria-labelledby="mcpmTitle">
        <div class="pk-modal-head">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong id="mcpmTitle" class="pk-modal-head-title" style="display: block;">Peringatan Dokumen Pengeluaran (BPPB)</strong>
                    <span id="mcpmSubtitle" class="pk-modal-head-sub">Perhatian khusus penomoran dokumen &amp; periode pembukuan pemakaian</span>
                </div>
            </div>
            <button type="button" onclick="closePreviousMonthModal()" class="pk-modal-close-btn" title="Tutup" aria-label="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <div class="pk-modal-summary">
                <div class="pk-modal-summary-row">
                    <span class="pk-modal-summary-label">Nomor BPPB Diinput</span>
                    <strong id="mcpmPakaiNo" class="pk-modal-code-badge">-</strong>
                </div>
                <div class="pk-modal-summary-row">
                    <span class="pk-modal-summary-label">Tanggal Fisik Pengeluaran</span>
                    <strong id="mcpmPakaiTgl" class="pk-modal-summary-value">-</strong>
                </div>
                <div class="pk-modal-summary-row">
                    <span class="pk-modal-summary-label">Periode Aktif Saat Ini</span>
                    <strong class="pk-modal-summary-value">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('F Y') }}</strong>
                </div>
            </div>

            <div class="pk-modal-note-box">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px; color: #0f172a;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <strong class="pk-modal-note-title">Perhatian Operasional Gudang &amp; Logistik</strong>
                    <div id="mcpmAlertContent">
                        {{-- Diisi secara dinamis oleh JavaScript --}}
                    </div>
                </div>
            </div>

            <p id="mcpmQuestion" style="font-size: 0.825rem; color: #475569; margin: 0 0 1.15rem 0; line-height: 1.5; font-weight: 500;">
                Apakah Anda yakin data yang dimasukkan sudah benar dan ingin tetap melanjutkan penyimpanan dokumen pengeluaran ini?
            </p>

            <div class="pk-modal-footer-end">
                <button type="button" onclick="closePreviousMonthModal()" class="btn-modal-outline">
                    Periksa Kembali / Batal
                </button>
                <button type="button" id="btnConfirmSubmitPreviousMonth" class="btn-modal-dark">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Lanjutkan Simpan</span>
                </button>
            </div>
        </div>
    </div>
</div>
