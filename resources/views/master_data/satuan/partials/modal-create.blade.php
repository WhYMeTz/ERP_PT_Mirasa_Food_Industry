{{-- MODAL TAMBAH SATUAN (OBSIDIAN SLATE ENTERPRISE STANDARD) --}}
<div id="modalTambahSatuan" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTambahSatuanTitle">
    <div class="modal-dialog brg-modal-dialog" style="max-width: 480px;">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalTambahSatuanTitle" class="brg-modal-title">Tambah Satuan Baru</h2>
                    <p class="brg-modal-subtitle">Tambahkan unit ukuran standar untuk barang dan transaksi.</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalTambahSatuan')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form id="formCreateSatuan" action="{{ route('master.satuan.store') }}" method="POST" autocomplete="off" novalidate>
            @csrf
            <div class="brg-modal-body">
                <div class="form-group">
                    <label for="create_satuan_cd" class="form-label">Kode Satuan <span style="color:#dc2626;">*</span></label>
                    <input type="text" id="create_satuan_cd" name="satuan_cd" class="form-control" placeholder="Contoh: KG, SAK, DUS, LTR" style="text-transform: uppercase;" autocomplete="off" required>
                    <small style="font-size: 0.74rem; color: #64748b; margin-top: 0.25rem; display: block;">Singkatan standar huruf besar tanpa spasi.</small>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="create_satuan_nm" class="form-label">Nama Satuan <span style="color:#dc2626;">*</span></label>
                    <input type="text" id="create_satuan_nm" name="satuan_nm" class="form-control" placeholder="Contoh: Kilogram, Sak 50Kg, Dus Karton" autocomplete="off" required>
                </div>
            </div>
            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalTambahSatuan')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Satuan</button>
            </div>
        </form>
    </div>
</div>
