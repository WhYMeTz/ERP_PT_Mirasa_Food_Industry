{{-- MODAL KONFIRMASI HAPUS SEMUA BARIS KOMPOSISI BOM --}}
<div id="modalConfirmClearRows"
     class="bom-modal-backdrop"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalConfirmClearRowsTitle"
     onclick="if (event.target === this) closeConfirmClearRowsModal()">
    <div class="bom-modal-dialog">
        <div class="bom-modal-header">
            <div class="bom-modal-icon-danger" aria-hidden="true">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <div>
                <h3 id="modalConfirmClearRowsTitle" class="bom-modal-title">
                    Hapus Semua Baris Komponen?
                </h3>
                <p class="bom-modal-subtitle">
                    Konfirmasi pengosongan seluruh baris komposisi bahan
                </p>
            </div>
        </div>

        <div class="bom-modal-body">
            <p class="bom-modal-text">
                Apakah Anda yakin ingin <strong>menghapus seluruh baris bahan baku dan penolong</strong> yang sudah diinputkan pada tabel komposisi formula resep ini?
            </p>
            <div class="bom-modal-warning-box">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span><strong>Perhatian:</strong> Seluruh item, takaran kebutuhan, dan catatan akan dikosongkan dan direset menjadi 1 baris kosong baru.</span>
            </div>
        </div>

        <div class="bom-modal-footer">
            <button type="button" class="btn-bom-modal-cancel" onclick="closeConfirmClearRowsModal()">
                Batal
            </button>
            <button type="button" class="btn-bom-modal-danger" onclick="executeClearAllRows()">
                Ya, Hapus Semua Baris
            </button>
        </div>
    </div>
</div>
