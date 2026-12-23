{{-- MODAL KONFIRMASI HAPUS SEMUA BARIS PEMAKAIAN BAHAN --}}
<div id="modalConfirmClearRowsPemakaian"
     class="pk-modal-overlay no-print"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalConfirmClearRowsPemakaianTitle"
     onclick="if (event.target === this) closeConfirmClearRowsModal()">
    <div class="pk-modal-box is-danger" style="max-width: 460px;">
        <div class="pk-modal-head is-danger">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon is-danger" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <strong id="modalConfirmClearRowsPemakaianTitle" class="pk-modal-head-title" style="display: block;">
                        Hapus Semua Baris Bahan?
                    </strong>
                    <span class="pk-modal-head-sub">
                        Konfirmasi pengosongan seluruh rincian bahan pemakaian
                    </span>
                </div>
            </div>
            <button type="button" onclick="closeConfirmClearRowsModal()" class="pk-modal-close-btn" title="Tutup" aria-label="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <p style="margin: 0 0 0.85rem 0; font-size: 0.85rem; color: #334155; line-height: 1.5;">
                Apakah Anda yakin ingin <strong>menghapus seluruh baris bahan dan alokasi batch</strong> yang sudah diinputkan pada tabel pemakaian ini?
            </p>

            <div class="pk-modal-warn-box">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>
                    <strong>Perhatian:</strong> Seluruh item bahan, pilihan batch FIFO, dan kuantitas keluar akan dikosongkan dan direset menjadi 1 baris kosong baru.
                </span>
            </div>

            <div class="pk-modal-footer-end">
                <button type="button" class="btn-modal-outline" onclick="closeConfirmClearRowsModal()">
                    Batal
                </button>
                <button type="button" class="btn-modal-danger" onclick="executeClearAllRows()">
                    Ya, Kosongkan Semua
                </button>
            </div>
        </div>
    </div>
</div>
