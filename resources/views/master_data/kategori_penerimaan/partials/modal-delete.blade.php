<div id="modalDeleteKategori" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalDeleteTitle">
    <div class="modal-dialog modal-dialog-danger">
        <div class="modal-header modal-header-danger">
            <div class="modal-title-wrap">
                <div class="modal-icon-badge badge-danger" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h2 id="modalDeleteTitle" class="modal-title modal-title-danger">Hapus Kategori Kas Masuk</h2>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeModal('modalDeleteKategori')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="" method="POST" id="formDeleteKategori">
            @csrf
            @method('DELETE')
            <div class="modal-body">
                <p class="delete-confirm-lead">
                    Apakah Anda yakin ingin menghapus data master kategori penerimaan berikut?
                </p>

                <div class="delete-summary-box">
                    <div class="delete-summary-label">Kode Kategori</div>
                    <div id="delete_kategori_kode" class="delete-summary-code font-mono">-</div>

                    <div class="delete-summary-label">Nama Kategori</div>
                    <div id="delete_kategori_nama" class="delete-summary-name">-</div>
                </div>

                <div class="delete-warning-box" role="note">
                    Kategori ini akan dinonaktifkan dari daftar pilihan baru. Riwayat Bukti Kas Masuk yang telah tercatat sebelumnya tetap tersimpan untuk kebutuhan audit pembukuan.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('modalDeleteKategori')">
                    Batal
                </button>
                <button type="submit" class="btn-modal-danger">
                    Ya, Hapus Data
                </button>
            </div>
        </form>
    </div>
</div>
