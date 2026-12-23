{{-- MODAL KONFIRMASI NONAKTIFKAN BARANG (DANGER ENTERPRISE) --}}
<div id="modalDeleteBarang" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalDeleteBarangTitle">
    <div class="modal-dialog brg-modal-dialog brg-delete-dialog">
        <div class="brg-delete-header">
            <div class="brg-delete-icon-wrap">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <div class="brg-delete-title-wrap">
                <h2 id="modalDeleteBarangTitle" class="brg-delete-title">Konfirmasi Nonaktifkan Barang</h2>
                <p class="brg-delete-subtitle">Tindakan Kritis &bull; Audit Trail</p>
            </div>
            <button type="button" class="brg-modal-close brg-modal-close-danger" onclick="closeModal('modalDeleteBarang')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formDeleteBarang" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="brg-modal-body">
                <p class="brg-delete-desc">
                    Apakah Anda yakin ingin menonaktifkan master barang berikut?
                </p>
                <div class="brg-delete-target-card">
                    <div id="deleteBarangCd" class="brg-delete-target-code">-</div>
                    <div id="deleteBarangNm" class="brg-delete-target-name">-</div>
                </div>
                <div class="brg-delete-warning">
                    Barang yang dinonaktifkan tidak akan muncul lagi pada pencarian input transaksi baru (PO dan Penerimaan).
                </div>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalDeleteBarang')">Batal</button>
                <button type="submit" class="brg-btn-danger">Ya, Nonaktifkan Barang</button>
            </div>
        </form>
    </div>
</div>
