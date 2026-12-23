<div id="modalDeleteKasBank" class="kb-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalDeleteTitle">
    <div class="kb-modal-dialog kb-modal-dialog--danger">
        <div class="kb-modal-header kb-modal-header--danger">
            <div class="kb-modal-title-wrap">
                <div class="kb-modal-icon-badge kb-badge-danger" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <h2 id="modalDeleteTitle" class="kb-modal-title kb-modal-title--danger">Hapus Rekening Kas &amp; Bank</h2>
            </div>
            <button type="button" class="kb-btn-close-modal" onclick="closeModal('modalDeleteKasBank')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formDeleteKasBank" action="" method="POST">
            @csrf
            @method('DELETE')
            <div class="kb-modal-body">
                <p class="kb-delete-lead">
                    Apakah Anda yakin ingin menghapus atau menonaktifkan rekening berikut?
                </p>

                <div class="kb-summary-box">
                    <div class="kb-summary-label">Kode Akun</div>
                    <div id="delete_kode_akun" class="kb-summary-code font-mono">-</div>

                    <div class="kb-summary-label">Nama Rekening</div>
                    <div id="delete_nama_akun" class="kb-summary-name">-</div>
                </div>

                <div class="kb-delete-warning" role="note">
                    <strong>Kebijakan Audit Keuangan:</strong> Rekening tanpa riwayat transaksi akan dihapus dari daftar aktif. Rekening yang sudah memiliki mutasi atau pembayaran akan dinonaktifkan (diarsipkan) agar histori laporan keuangan tetap utuh.
                </div>
            </div>

            <div class="kb-modal-footer">
                <button type="button" class="kb-btn-modal-cancel" onclick="closeModal('modalDeleteKasBank')">Batal</button>
                <button type="submit" class="kb-btn-modal-danger">Ya, Hapus / Nonaktifkan</button>
            </div>
        </form>
    </div>
</div>
