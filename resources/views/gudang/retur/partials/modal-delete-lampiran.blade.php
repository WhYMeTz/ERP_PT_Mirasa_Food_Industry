{{-- MODAL KONFIRMASI HAPUS LAMPIRAN RETUR --}}
<div id="modalDeleteLampiran" class="modal-overlay rt-modal-overlay" style="display: none;">
    <div class="modal-container rt-modal-container">
        <div class="rt-modal-header rt-modal-header-danger">
            <div class="rt-modal-header-left">
                <div class="rt-modal-icon-danger">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <h3 class="rt-modal-title rt-modal-title-danger">Hapus Lampiran Dokumen</h3>
                    <p class="rt-modal-subtitle-danger">{{ $retur->retur_no }}</p>
                </div>
            </div>
            <button type="button" class="rt-modal-close" onclick="closeDeleteLampiranModal()" aria-label="Tutup">&times;</button>
        </div>

        <form id="formDeleteLampiran" class="rt-modal-form" method="POST" action="{{ route('gudang.retur.lampiran.delete', $retur->retur_id) }}">
            @csrf
            @method('DELETE')
            <div class="rt-modal-body">
                <div class="rt-modal-alert-danger">
                    Lampiran bukti foto atau scan surat jalan retur akan dihapus secara permanen dari penyimpanan dan dicatat dalam riwayat audit.
                </div>
            </div>

            <div class="rt-modal-footer">
                <button type="button" onclick="closeDeleteLampiranModal()" class="btn btn-secondary rt-modal-btn-cancel">
                    Batal
                </button>
                <button type="submit" class="btn btn-danger rt-modal-btn-danger">
                    Hapus Lampiran
                </button>
            </div>
        </form>
    </div>
</div>
