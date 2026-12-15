{{-- MODAL KONFIRMASI HAPUS / BATALKAN PEMAKAIAN BAHAN (BPPB) --}}
<div id="modal-delete-pemakaian" class="pk-modal-backdrop" onclick="if(event.target === this) closeDeletePemakaianModal()" style="display: none;">
    <div class="pk-modal-dialog is-danger" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <div class="pk-modal-header is-danger">
            <div class="pk-modal-header-left">
                <div class="pk-modal-icon-circle is-danger">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 id="deleteModalTitle" class="pk-modal-title">Hapus Dokumen Pemakaian Bahan</h3>
                    <p class="pk-modal-subtitle">Tindakan Kritis &bull; Audit Trail</p>
                </div>
            </div>
            <button type="button" onclick="closeDeletePemakaianModal()" class="pk-modal-close" title="Tutup">&times;</button>
        </div>
        <div class="pk-modal-body">
            <p class="pk-modal-desc">
                Apakah Anda yakin ingin <strong>menghapus / membatalkan</strong> dokumen pengeluaran bahan ini?
            </p>
            <div class="pk-modal-summary-box">
                <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Nomor BPPB / Pemakaian</div>
                <div id="delete-pemakaian-no" style="font-size: 1.05rem; font-weight: 800; color: #0f172a; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; margin-top: 2px;">-</div>
                <div id="delete-pemakaian-tujuan" style="font-size: 0.8125rem; color: #475569; margin-top: 4px;">-</div>
            </div>
            <div class="pk-modal-note-box">
                <svg width="16" height="16" fill="none" stroke="#64748b" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 1px;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <strong>Informasi:</strong> Pembatalan dokumen ini akan secara otomatis mengembalikan (reversal) saldo stok fisik bahan baku ke kartu stok gudang asal.
                </div>
            </div>
            <form id="form-delete-pemakaian" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="pk-modal-actions">
                    <button type="button" onclick="closeDeletePemakaianModal()" class="btn-pill-outline">Batal</button>
                    <button type="submit" class="btn-pk-danger">
                        Ya, Hapus Dokumen Ini
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
